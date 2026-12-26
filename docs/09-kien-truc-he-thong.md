# 09 — Kiến trúc hệ thống QLLH

**Phiên bản:** 2.2 · **Cập nhật gần nhất:** 2026-12-25 · **Nhánh gốc:** `chore/don-dep-truoc-production` (dựa trên `develop` `e8f4a5f`)
> **Lưu ý đọc tài liệu:** Phần **§1–§2** và **§13** phản ánh **kiến trúc triển khai thực tế v2.0** (đã tích hợp Nginx + PHP-FPM 32 workers + OPcache, Redis / Upstash TLS, RBAC + Data Scope, Xếp lịch thi tự động 5.000 SV và Tối ưu chịu tải ĐKHP Phase 3). Các mục **§3–§10** giữ nguyên ảnh chụp lịch sử đo ngày 2026-11-09 và **§11–§12** là mốc cập nhật 2026-11-26 / 2026-12-13 để tiện đối chiếu quá trình tiến hóa kiến trúc khi viết báo cáo.

---

## 1. Tóm tắt một trang (v2.0 — 2026-12-18)

**QLLH** là hệ thống quản lý lớp học đại học theo học chế tín chỉ: quản trị danh mục đào tạo & CTĐT 8 kỳ, mở lớp học phần, đăng ký học phần chịu tải cao, điểm danh, nhập/chốt/mở khóa điểm, xếp lịch học – xếp lịch thi tự động cho 5.000 sinh viên, thông báo trong ứng dụng, phân quyền RBAC + Data Scope theo Khoa và dashboard theo vai trò.

| Hạng mục | Hiện trạng thực tế v2.0 (2026-12-18) | So với bản 1.0 (2026-11-09) |
|---|---|---|
| **Stack ứng dụng** | **Laravel 13 · PHP 8.4 (PHP-FPM + OPcache)** · **Nginx** · **Redis 7 / Upstash TLS** · **MySQL 8.4** · **Angular 22** (Standalone + Signals) · Material 22 · Tailwind 3 | Nâng PHP 8.3 → 8.4, bỏ `artisan serve`, thêm Nginx + PHP-FPM 32 workers + OPcache + Redis |
| **Thành phần Backend** | **27** Controller · **23** Service · **26** Model · **6** Policy · **5** Middleware · **50** Migration | +3 Controller, +5 Service, +5 Model, +1 Policy, +1 Middleware (`CheckQuyen`), +14 Migration |
| **Phân quyền & Bảo mật** | **RBAC 4 bảng** (`roles`, `permissions`, `role_permission`, `user_role`) + **6 vai trò** (`ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA`, `GIANG_VIEN`, `SINH_VIEN`) + **Data Scope theo `khoa_id`** + **Rate limit 2 lớp** (`api` 120/phút, `dang-nhap` 5/phút prod) | Mở rộng từ 3 vai trò cứng sang RBAC động + phân quyền phạm vi Khoa |
| **Hiệu năng & Chịu tải** | **Redis Cache** (`X-Cache: HIT/MISS`, TTL 8s/60s, tự fallback về DB) + cột `lop_hoc_phan.si_so_hien_tai` **Atomic Conditional Update** + Nginx/PHP-FPM 32 workers (`k6` Staging: **314,79 req/s**, **0** lỗi 5xx, **0** vượt sĩ số, `HIT` 98,9%) | Thay `lockForUpdate()` dài + `COUNT(*)` mỗi lần đăng ký |
| **Thuật toán nổi bật** | **Xếp lịch thi tự động 5.000 SV** (`Bitset + DSATUR + Best-Fit Decreasing`, luồng `PREVIEW` → `APPLY`, khóa học kỳ): benchmark 5.000 SV × 120 môn chạy **67,64 ms**, **0** SV trùng giờ, **0** phòng trùng | Mới bổ sung (Phase 2) |
| **Hạ tầng Deploy** | **Staging:** 1 file `docker-compose.staging.yml` (Nginx FE + Nginx/PHP-FPM BE + MySQL 8.4 + Redis 7). **Production Free Tier:** Cloudflare Workers (FE) + Render Docker (BE) + Aiven MySQL 8.4 + Upstash Redis (TLS) | Đã hoàn thiện cấu hình production `render.yaml` & `wrangler.jsonc` |

Kết luận một câu: kiến trúc **đã nâng cấp hoàn chỉnh lên chuẩn production cho giai đoạn 1A (Phase 1–3)** — tách lớp sạch, có phân quyền RBAC + Data Scope, cache Redis chịu tải kèm fallback an toàn, cân bằng tải tầng worker bằng Nginx + PHP-FPM, sẵn sàng mở rộng sang Phase 4 (Redis Lua Script + Queue Worker) khi cần vượt mốc 5.000 sinh viên bấm cùng một giây.

---

## 2. Sơ đồ kiến trúc tổng thể (v2.0)

```mermaid
flowchart LR
  subgraph CLIENT["Tầng Khách (Client Tier)"]
    BR["Trình duyệt Web\nAngular 22 SPA · Signals\n390 / 768 / 1440 px"]
  end

  subgraph EDGE["Tầng Biên & Reverse Proxy"]
    FE["Static Hosting / Reverse Proxy\nProduction: Cloudflare Workers\nStaging: Nginx :4200 (/api -> backend)"]
    NGX["Nginx Reverse Proxy (:8000)\nGzip · FastCGI Buffer\nPhân tải request -> PHP-FPM pool"]
  end

  subgraph APP["Tầng Ứng dụng (Laravel 13 · PHP 8.4)"]
    FPM["PHP-FPM Pool (32 workers)\nOPcache bật · max_requests=500"]
    MW["Chuỗi Bảo vệ API\nRate Limit 2 lớp -> auth:sanctum\n-> tai.khoan.hoat.dong -> doi.mat.khau\n-> RBAC CheckQuyen + Policy Data Scope"]
    SVC["23 Domain Services\nĐKHP Atomic Update · Cache Service\nXếp lịch thi Bitset+DSATUR · Điểm/Điểm danh"]
  end

  subgraph DATA["Tầng Dữ liệu & Dịch vụ ngoài"]
    REDIS[("Redis 7 (Staging)\nUpstash Redis TLS (Prod)\nCache lớp mở 8s · Metadata 60s\nCache quyền RBAC 10m · Fallback an toàn")]
    MYSQL[("MySQL 8.4 InnoDB\nAiven TLS (:26257) / Docker (:3307)\n26+ bảng · Atomic Update · FK & Unique")]
    CLD["Cloudinary\nLưu trữ ảnh đại diện"]
  end

  BR -->|"HTTPS 443\nTải SPA tĩnh"| FE
  BR -->|"HTTPS /api/*\nJSON + Bearer Sanctum"| NGX
  FE -.->|"Staging: proxy_pass /api/*"| NGX
  NGX -->|"FastCGI 127.0.0.1:9000\nĐiều phối 32 workers"| FPM
  FPM --> MW --> SVC
  SVC -->|"phpredis (tcp / tls)\nX-Cache HIT/MISS"| REDIS
  SVC -->|"PDO over TLS / TCP\nTransaction + Atomic Update"| MYSQL
  SVC -.->|"HTTPS API"| CLD
```

### Bảng giao tiếp các chặng kết nối

| Chặng | Giao thức | Cổng | Xác thực & Bảo vệ | Ghi chú triển khai |
|---|---|---|---|---|
| **Trình duyệt → Edge FE** | HTTPS (Prod) / HTTP (Staging) | 443 / 4200 | Tài nguyên tĩnh công khai | Prod dùng Cloudflare Workers ([wrangler.jsonc](../frontend/wrangler.jsonc)); Staging dùng [nginx.staging.conf](../nginx.staging.conf) |
| **Trình duyệt → Nginx BE** | HTTPS `/api/*` | 443 (Render) / 8000 (Docker) | **Bearer Sanctum** (hạn 7 ngày) + **Rate Limit** (`120 req/phút/user`, login `5/phút` prod) | Production đi trực tiếp `https://<render-app>/api/*` qua CORS (`CORS_ALLOWED_ORIGINS`); Staging đi qua proxy `/api/` của Nginx FE |
| **Nginx BE → PHP-FPM** | FastCGI nội bộ container | `127.0.0.1:9000` | Tin cậy nội bộ container | Phân tải đồng thời tới tối đa **32 PHP-FPM workers** (`pm = dynamic`, `OPcache` 128 MB) — xem [php-fpm-pool.conf](../backend/docker/php-fpm-pool.conf) |
| **Laravel → Redis** | `phpredis` (TCP Staging / **TLS Upstash**) | 6379 | Password + ACL `default` (Upstash) | **Lưu ý Upstash:** chỉ hỗ trợ DB `0` → bắt buộc cấu hình `REDIS_CACHE_DB=0`, `REDIS_SCHEME=tls`, `REDIS_USERNAME=default`. Khi Redis lỗi, `CacheLopHocPhanService` tự fallback về DB (`X-Cache: MISS`) |
| **Laravel → MySQL 8.4** | PDO MySQL qua TLS (Aiven) / TCP (Docker) | 26257 (Aiven) / 3307 (Docker) | User/Password trong `.env` / Render Env | InnoDB, `utf8mb4_0900_ai_ci`, `max_connections=300` (Staging) |
| **Laravel → Cloudinary** | HTTPS | 443 | API Key/Secret (`CLOUDINARY_*`) | Tùy chọn; nếu chưa cấu hình chỉ trả `503 UPLOAD_NOT_CONFIGURED` ở endpoint upload avatar |

---

## 3. Kiến trúc backend

### 3.1. Luồng xử lý một request

```mermaid
flowchart TD
  R["routes/api.php<br/>136 route · 24 nhóm prefix"]
  M0["Nhóm middleware api<br/>SetApiLocale"]
  M1["auth:sanctum<br/>Bearer token, hạn 7 ngày"]
  M2["doi.mat.khau<br/>YeuCauDoiMatKhau"]
  M3["vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN<br/>CheckVaiTro"]
  C["Controller · 24 file<br/>mỏng: validate + gọi service"]
  G{"Policy · 5 lớp<br/>Gate.authorize"}
  S["Service · 18 lớp<br/>nghiệp vụ + DB.transaction"]
  MO["Eloquent Model · 21<br/>quan hệ + scope"]
  DB[("MySQL<br/>21 bảng nghiệp vụ")]
  L["LoiNghiepVu<br/>ma_loi + HTTP status + errors"]
  RES["Resource · 17<br/>định hình JSON"]
  ENV["Envelope<br/>success · message · data"]

  R --> M0 --> M1 --> M2 --> M3 --> C
  C --> G
  G -->|"cho phép"| S
  G -->|"từ chối"| X["403 FORBIDDEN"]
  S --> MO --> DB
  S -->|"ném"| L
  C -->|"bọc kết quả"| RES --> ENV
  L --> ENV
```

**Bốn điểm kiến trúc đáng chú ý:**

1. **Phân quyền hai lớp.** `vai.tro` chặn theo *vai trò* ở route (thô); Policy chặn theo *đối tượng* ở controller (mịn — ví dụ giảng viên chỉ sửa lớp mình dạy). `Gate::before` cho `ADMIN` bỏ qua mọi Policy đúng FR-01.04.
2. **Envelope thống nhất.** Mọi lỗi được chuẩn hoá ở `bootstrap/app.php:56-160`: `ValidationException` → 422 `VALIDATION_ERROR`, `AuthenticationException` → 401, `AuthorizationException` → 403, `ModelNotFoundException` → 404, `TooManyRequestsHttpException` → 429. `LoiNghiepVu` tự render lỗi nghiệp vụ có `ma_loi` (mặc định 409).
3. **Controller mỏng thật.** Tổng 2.618 dòng cho 24 controller (trung bình 109 dòng); khối lớn nhất `OptionController` 224 dòng là truy vấn dropdown, không chứa nghiệp vụ.
4. **Transaction ở service, không ở controller** — ngoại lệ: `HocKyController:96`, `HoSoController:38`, `MenuController:70` tự mở transaction (xem ghi nhận **G5**).

### 3.2. Sơ đồ lớp theo miền

```mermaid
classDiagram
  direction LR

  %% ---------- Miền 1: Người dùng và phân quyền ----------
  class User {
    +bigint id
    +string email
    +string vai_tro
    +boolean must_change_password
    +boolean trang_thai
  }
  class SinhVien {
    +bigint id
    +string ma_sv
    +string ho_ten
    +bigint user_id
    +bigint lop_hanh_chinh_id
  }
  class GiangVien {
    +bigint id
    +string ma_gv
    +string ho_ten
    +bigint nganh_id
    +bigint user_id
  }
  class LopHocPhanPolicy {
    +xem()
    +nhapDiem()
    +chotDiem()
    +moKhoaDiem()
  }

  User "1" --> "0..1" SinhVien : "có hồ sơ"
  User "1" --> "0..1" GiangVien : "có hồ sơ"
  User ..> LopHocPhanPolicy : "kiểm quyền"

  %% ---------- Miền 2: Đào tạo ----------
  class Khoa {
    +bigint id
    +string ma_khoa
    +string ten_khoa
    +boolean trang_thai
  }
  class Nganh {
    +bigint id
    +string ma_nganh
    +string ten_nganh
    +bigint khoa_id
  }
  class MonHoc {
    +bigint id
    +string ma_mon
    +string ten_mon
    +tinyint so_tin_chi
    +bigint khoa_id
  }
  class LopHanhChinh {
    +bigint id
    +string ma_lop
    +string khoa_hoc
    +smallint nam_nhap_hoc
    +bigint nganh_id
  }
  class HocKy {
    +bigint id
    +string ma_hoc_ky
    +string nam_hoc
    +tinyint ky_thu
    +string trang_thai
  }
  class PhongHoc {
    +bigint id
    +string ma_phong
    +smallint suc_chua
    +boolean trang_thai
  }
  class TietHoc {
    +bigint id
    +tinyint so_tiet
    +string ca
    +time gio_bat_dau
  }

  Khoa "1" --> "0..*" Nganh : "có"
  Khoa "1" --> "0..*" MonHoc : "quản lý"
  Nganh "1" --> "0..*" GiangVien : "thuộc"
  Nganh "1" --> "0..*" LopHanhChinh : "thuộc"
  LopHanhChinh "1" --> "0..*" SinhVien : "chứa"

  %% ---------- Miền 3: Học vụ ----------
  class LopHocPhan {
    +bigint id
    +string ma_lop_hp
    +smallint si_so_toi_da
    +tinyint nam_thu
    +string trang_thai
    +datetime chot_diem_luc
  }
  class BuoiHoc {
    +bigint id
    +date ngay_hoc
    +tinyint tiet_bat_dau
    +string trang_thai
    +string hinh_thuc
  }
  class DangKyHocPhan {
    +bigint id
    +string trang_thai
    +datetime dang_ky_luc
    +datetime huy_luc
  }
  class DiemDanh {
    +bigint id
    +string trang_thai
    +datetime diem_danh_luc
  }
  class Diem {
    +bigint id
    +decimal diem_tong_ket
    +string diem_chu
    +decimal diem_he_4
    +string ket_qua
  }
  class LichSuDiem {
    +bigint id
    +string truong
    +string gia_tri_cu
    +string gia_tri_moi
  }
  class LichThi {
    +bigint id
    +date ngay_thi
    +tinyint tiet_bat_dau
    +string dot_thi
  }
  class QuyDoiDiem {
    +bigint id
    +json trong_so
    +json bang_quy_doi
    +int so_ngay_sua_diem_danh
  }

  MonHoc "1" --> "0..*" LopHocPhan : "mở thành"
  HocKy "1" --> "0..*" LopHocPhan : "thuộc"
  GiangVien "1" --> "0..*" LopHocPhan : "phụ trách"
  LopHocPhan "1" --> "0..*" BuoiHoc : "có"
  LopHocPhan "1" --> "0..*" DangKyHocPhan : "nhận"
  SinhVien "1" --> "0..*" DangKyHocPhan : "đăng ký"
  PhongHoc "1" --> "0..*" BuoiHoc : "dùng"
  PhongHoc "1" --> "0..*" LichThi : "dùng"
  HocKy "1" --> "0..*" LichThi : "chứa"
  MonHoc "1" --> "0..*" LichThi : "thi"
  BuoiHoc "1" --> "0..*" DiemDanh : "chứa"
  DangKyHocPhan "1" --> "0..*" DiemDanh : "được điểm danh"
  DangKyHocPhan "1" --> "0..1" Diem : "có"
  Diem "1" --> "0..*" LichSuDiem : "ghi lịch sử"
  HocKy "1" --> "0..1" QuyDoiDiem : "cấu hình"
  QuyDoiDiem "1" --> "0..*" Diem : "áp dụng"
  BuoiHoc "0..1" --> "0..*" BuoiHoc : "dạy bù cho"
```

**Ghi chú đọc sơ đồ**

- Bản số lấy từ quan hệ thật trong `backend/app/Models/*.php` (`hasOne`, `hasMany`, `belongsTo`), không suy đoán.
- `buoi_hoc.buoi_goc_id` là quan hệ **tự thân**: một buổi dạy bù trỏ về buổi gốc đã huỷ.
- `tiet_hoc` **không có khoá ngoại** — đó là khung tiết cấu hình dùng chung, buổi học và ca thi lưu bản sao `tiet_bat_dau/tiet_ket_thuc` + `gio_bat_dau/gio_ket_thuc`.
- `dang_ky_hoc_phan` là bảng nối n-n giữa `sinh_vien` và `lop_hoc_phan`, nhưng **mang trạng thái** (`ACTIVE`/`CANCELLED`) nên là thực thể đầy đủ chứ không phải bảng nối thuần.
- `quy_doi_diem` là 0..1 theo học kỳ (`hoc_ky_id` unique).

### 3.3. 18 Service và việc mỗi service làm

| # | Service | Việc |
|---|---|---|
| 1 | `CloudinaryService` | Upload / xoá ảnh đại diện lên Cloudinary; DB chỉ giữ `avatar_url` + `avatar_public_id` (ADR-019) |
| 2 | `DangKyHocPhanService` | Đăng ký, huỷ, đăng ký hàng loạt; kiểm sĩ số, trùng môn trong kỳ, trùng lịch, năm thứ (BR-23/BR-27), khoá dòng bằng `lockForUpdate` |
| 3 | `DashboardService` | Số liệu 3 dashboard: ADMIN (4 thẻ, tỷ lệ lấp đầy 4 kỳ, lớp sắp mở, đăng ký gần đây), GIANG_VIEN và SINH_VIEN theo học kỳ chọn |
| 4 | `QuanLyBuoiHocService` | Sinh lịch hàng tuần, thêm/sửa/huỷ/mở lại/xoá buổi học; gọi `ScheduleService` trong cùng transaction, khoá phòng |
| 5 | `QuanLyCauHinhService` | Đọc/ghi `cau_hinh` (trọng số điểm, bảng quy đổi), danh sách học kỳ áp dụng |
| 6 | `QuanLyDiemDanhService` | Danh sách điểm danh theo buổi, lưu hàng loạt, điểm danh của tôi, thống kê chuyên cần |
| 7 | `QuanLyDiemService` | Nhập điểm đơn, lịch sử sửa điểm, điểm của tôi, GPA/CPA, tính điểm tổng kết + điểm chữ + hệ 4 |
| 8 | `QuanLyHoSoService` | CRUD hồ sơ sinh viên / giảng viên / lớp hành chính; khoá–kích hoạt đơn lẻ và hàng loạt; xoá hàng loạt |
| 9 | `QuanLyHocKyService` | Tạo, sửa, xoá, chuyển trạng thái học kỳ; vòng đời chỉ tiến, một kỳ ONGOING (ADR-017) |
| 10 | `QuanLyKhoaNganhService` | CRUD khoa / ngành; chặn xoá khi còn bản ghi con (ADR-020) |
| 11 | `QuanLyLichThiService` | CRUD ca thi; xung đột chỉ xét phòng thi, dùng chung khung tiết |
| 12 | `QuanLyLopHocPhanService` | CRUD lớp học phần, bảng điểm, nhập điểm hàng loạt, chốt/mở khoá điểm, thống kê chuyên cần |
| 13 | `QuanLyMonHocService` | Xoá, khoá/mở hàng loạt môn học |
| 14 | `QuanLyNguoiDungService` | CRUD tài khoản, khoá (thu hồi toàn bộ token — BR-30), đặt lại mật khẩu, đổi trạng thái hàng loạt |
| 15 | `QuanLyNhatKyService` | Danh sách / chi tiết nhật ký, danh mục lọc cho dropdown |
| 16 | `QuanLyPhongHocService` | Xoá, khoá/mở hàng loạt phòng học |
| 17 | `ScheduleService` | Lõi phát hiện trùng lịch dùng chung: phòng, giảng viên, sinh viên, và ca thi; **chỉ đọc** |
| 18 | `ThungRacService` | Liệt kê và khôi phục bản ghi xoá mềm theo loại thực thể (map type → model) |

---

## 4. Kiến trúc frontend

### 4.1. Luồng điều hướng và nạp mã

```mermaid
flowchart TD
  APP["app.config.ts<br/>provideRouter · provideHttpClient"]
  RT["app.routes.ts<br/>gộp route, không khai màn cụ thể"]
  LOGIN["3 cổng đăng nhập ngoài layout<br/>/dang-nhap/admin · giang-vien · sinh-vien"]
  LAYOUT["MainLayout<br/>sidebar + header + footer<br/>authGuard + authChildGuard"]
  DASH["/dashboard<br/>3 khai báo cùng path<br/>vaiTroCanMatch theo vai trò"]
  R1["routes/dao-tao.routes.ts<br/>31 loadComponent"]
  R2["routes/hoc-vu.routes.ts<br/>21 loadComponent"]
  R3["routes/he-thong.routes.ts<br/>10 loadComponent"]
  F1["features/dao-tao/**<br/>25 component"]
  F2["features/hoc-vu/**<br/>22 component"]
  F3["features/he-thong/**<br/>4 component"]
  UI["shared/ui<br/>15 component + 1 service"]
  SVC["core/services · 12 service HTTP"]
  IC["authInterceptor<br/>gắn Bearer + bắt 401 → xoá phiên"]
  BE["Laravel API<br/>/api/*"]

  APP --> RT
  RT --> LOGIN
  RT --> LAYOUT
  LAYOUT --> DASH
  LAYOUT --> R1 --> F1
  LAYOUT --> R2 --> F2
  LAYOUT --> R3 --> F3
  F1 --> UI
  F2 --> UI
  F3 --> UI
  DASH --> SVC
  F1 --> SVC
  F2 --> SVC
  F3 --> SVC
  SVC --> IC -->|"HTTP/JSON"| BE
```

| Cơ chế | File | Vì sao quan trọng |
|---|---|---|
| Lazy `loadComponent` | 74 khai báo: 62 ở `routes/*.routes.ts` (đào tạo 31 · học vụ 21 · hệ thống 10) + 12 ở `app.routes.ts` | Toàn bộ màn nghiệp vụ nằm ngoài bundle initial; initial chỉ 588 kB dù có 85 component |
| `roleGuard` (canActivate) | `core/auth/auth.guard.ts` | Chặn theo `data.roles`; cũng chặn khi `must_change_password` |
| `vaiTroCanMatch` (canMatch) | `core/auth/vai-tro-can-match.guard.ts` | Chọn component **trước khi** router chốt route — cần cho `/dashboard` ba vai trò dùng chung một path |
| `authInterceptor` | `core/auth/auth.interceptor.ts` | Gắn `Authorization` cho mọi request bắt đầu bằng `apiBaseUrl`; 401 → `xoaPhien()` + chuyển `/dang-nhap?returnUrl=` |
| `laTrangChuaLamGuard` | `core/auth/trang-chua-lam.guard.ts` | URL có trong menu nhưng chưa có màn → trang "chưa làm" **trong** layout, không rơi 404 |

### 4.2. Thư mục `frontend/src/app/` (số file đo thật)

| Thư mục | Vai trò | Số file |
|---|---|---|
| `core/auth/` | `auth.service`, guard (`authGuard`, `roleGuard`, `guestGuard`, `vaiTroCanMatch`), interceptor | 8 |
| `core/services/` | HTTP client theo resource (12 service + 6 spec) | 18 |
| `core/models/` | Kiểu dữ liệu khớp hợp đồng API | 3 |
| `core/layout/` | `main-layout`, `sidebar`, `header`, `footer` | 6 |
| `core/mock/` + `mock/registry/` + `mock/data/` | Mock backend cho lúc BE chưa có (đang tắt: `useMock: false`) | 22 |
| `core/utils/` | `menu-vai-tro`, `menu-url`, `chuan-hoa-tim-kiem` + spec | 7 |
| `shared/ui/` | Component dùng chung (xem §4.3) | 18 |
| `shared/pipes/` | `ngayVn` — định dạng dd/mm/yyyy | 1 |
| `routes/` | 3 nhóm route + 3 file menu + 3 spec | 8 |
| `features/dao-tao/` | Sinh viên, giảng viên, lớp hành chính, môn, học kỳ, phòng, khoa, ngành | 48 |
| `features/hoc-vu/` | Lớp học phần, đăng ký, lịch học, lịch thi, điểm danh, điểm, menu | 31 |
| `features/dashboard/` | 7 component (3 dashboard + 4 biểu đồ/thẻ) + model + hàm tính toán + spec | 20 |
| `features/he-thong/` | Cấu hình, người dùng, nhật ký | 7 |
| `features/auth/`, `tai-khoan/`, `thung-rac/`, `not-found/`, `style-guide/` | Đăng nhập, hồ sơ, thùng rác, 404, trang mẫu token | 13 |
| Gốc `app/` | `app.ts`, `app.config.ts`, `app.routes.ts` + spec | 7 |

### 4.3. `shared/ui/` — 18 file, nhưng **15 component**

| Loại | Danh sách |
|---|---|
| Component (15) | `app-alert` · `app-button` · `app-card` · `chon-tim-kiem` · `confirm-dialog` · `dang-xay-dung` · `data-table` · `date-input` · `empty-state` · `form-field` · `loading` · `page-header` · `pagination` · `search-input` · `status-badge` |
| Service (1) | `app-toast` (`app-toast.service.ts`) |
| Spec (2) | `design-system.spec.ts` · `shared-components.spec.ts` |

> **Lưu ý đếm:** thư mục có 18 **file**, gồm 15 component + 1 service + 2 file test. Khi cần đếm component dùng chung, con số đúng là **15**.

---

## 5. Luồng nghiệp vụ then chốt

### 5.1. Đăng nhập và phân quyền

```mermaid
sequenceDiagram
  autonumber
  actor U as Người dùng
  participant FE as LoginPage
  participant AS as AuthService
  participant IC as authInterceptor
  participant API as AuthController
  participant DB as MySQL

  U->>FE: nhập email hoặc mã SV + mật khẩu
  FE->>AS: dangNhap(taiKhoan, password, ghiNho, loaiTaiKhoan)
  AS->>API: POST /api/auth/login
  Note over API: throttle 5 lần mỗi phút
  API->>DB: users WHERE email hoặc WHERE ma_sv và vai_tro = SINH_VIEN
  DB-->>API: User
  alt sai mật khẩu
    API-->>AS: 401 AUTH_INVALID
  else tài khoản bị khoá trang_thai = false
    API-->>AS: 403 ACCOUNT_LOCKED
  else hợp lệ
    API->>DB: INSERT personal_access_tokens, hạn 7 ngày
    API-->>AS: token + het_han_luc + nguoi_dung
    AS->>AS: lưu localStorage qllh_access_token
    AS-->>FE: NguoiDung
    FE->>FE: điều hướng /dashboard
    Note over FE: authGuard kiểm token,<br/>vaiTroCanMatch chọn component theo vai_tro    FE->>IC: request sau đó
    IC->>API: thêm Authorization: Bearer
    alt token hết hạn hoặc bị thu hồi
      API-->>IC: 401 UNAUTHENTICATED
      IC->>AS: xoaPhien()
      IC->>FE: chuyển /dang-nhap?returnUrl=
    end
  end
```

**Ba lớp bảo vệ, không lớp nào thay được lớp khác**

| Lớp | Ở đâu | Bắt được gì | Không bắt được gì |
|---|---|---|---|
| `auth:sanctum` | Route | Không có / sai / hết hạn token | Token hợp lệ nhưng sai vai trò |
| `doi.mat.khau` | Route | `must_change_password = true` gọi endpoint khác 3 route cho phép | Người dùng vai trò khác |
| `vai.tro:x,y` | Route | Vai trò không nằm trong danh sách | Cùng vai trò nhưng không sở hữu đối tượng (GV A sửa lớp GV B) |
| Policy + `Gate::authorize` | Controller | Sở hữu đối tượng cụ thể | — (ADMIN bỏ qua qua `Gate::before`) |

### 5.2. Đăng ký học phần: sĩ số + trùng lịch

```mermaid
sequenceDiagram
  autonumber
  actor SV as Sinh viên
  participant FE as Màn đăng ký học phần
  participant CT as DangKyHocPhanController
  participant SVC as DangKyHocPhanService
  participant DB as MySQL

  SV->>FE: bấm Đăng ký lớp học phần
  FE->>CT: POST /api/me/enrollments
  Note over CT: middleware vai.tro:SINH_VIEN
  CT->>SVC: dangKy(sinhVien, lop)
  SVC->>DB: BEGIN
  SVC->>DB: SELECT lop_hoc_phan FOR UPDATE
  SVC->>DB: SELECT sinh_vien FOR UPDATE
  SVC->>SVC: kiemTraDieuKienDangKy — SV hoạt động, kỳ chưa CLOSED,<br/>trong đợt đăng ký, đúng năm thứ BR-23  SVC->>DB: đếm đăng ký ACTIVE của lớp
  alt đã đủ sĩ số
    SVC-->>CT: 409 SECTION_FULL
    SVC->>DB: ROLLBACK
  else còn chỗ
    SVC->>DB: đã đăng ký cùng môn trong kỳ chưa
    alt trùng môn
      SVC-->>CT: 409 DUPLICATE_SUBJECT_IN_SEMESTER
    else không trùng
      SVC->>DB: các buổi SCHEDULED của lớp mới
      SVC->>DB: các buổi SCHEDULED của lớp SV đang học ACTIVE
      SVC->>SVC: so chồng giờ theo từng ngày
      alt có buổi chồng giờ
        SVC-->>CT: 409 SCHEDULE_CONFLICT kèm errors.trung_lich
      else không chồng
        SVC->>DB: INSERT hoặc UPDATE dang_ky_hoc_phan = ACTIVE
        SVC->>DB: COMMIT
        SVC-->>CT: DangKyHocPhan
        CT-->>FE: 200 success + dữ liệu đăng ký
      end
    end
  end
```

**Vì sao thiết kế này chống được ghi đè sĩ số**

| Cơ chế | Tác dụng | Chỗ code |
|---|---|---|
| `DB::transaction` | Toàn bộ kiểm tra + ghi là một đơn vị; lỗi giữa đường không để lại bản ghi dở | `DangKyHocPhanService.php:63` |
| `lockForUpdate()` trên lớp và sinh viên | Hai request đồng thời cho cùng lớp bị tuần tự hoá; người sau thấy số đăng ký đã tăng | `:64-65` |
| Sĩ số **không lưu cột** | Không có cột để lệch; luôn đếm `dang_ky_hoc_phan` trạng thái ACTIVE | `LopHocPhan::siSoHienTai()` |
| Unique `(sinh_vien_id, lop_hoc_phan_id)` | Chốt chặn cuối ở tầng DB nếu logic trên có khe hở | Migration `2026_10_21_001800` |

> **Nợ kỹ thuật đã xác nhận (phát hiện S4):** phần kiểm tra trùng lịch ở luồng này dùng `DangKyHocPhanService::kiemTraTrungLich` (private, `:211-261`) — một bản cài **thứ hai** của cùng luật BR-06/BR-22. `ScheduleService::timTrungLichDangKy` tồn tại nhưng **chỉ test gọi**, không có chỗ dùng thật. Hai bản luật có thể trôi khác nhau.

---

## 6. Sơ đồ dữ liệu

**Đo trên DB thật (`QLLopHoc`, MySQL 8.4.11):** 30 bảng = **21 bảng nghiệp vụ** + 9 bảng hệ thống (`cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `personal_access_tokens`, `sessions`).

> Tài liệu cũ ghi 23 bảng. Con số đúng là **21 bảng nghiệp vụ**; nếu tính thêm `personal_access_tokens` và `sessions` thì thành 23 — nhưng hai bảng đó thuộc hạ tầng framework, không phải mô hình nghiệp vụ. Sơ đồ dưới chỉ vẽ bảng nghiệp vụ.

```mermaid
erDiagram
  %% ---------- Miền: Người dùng và phân quyền ----------
  users {
    bigint id PK
    string email UK
    string vai_tro
    boolean trang_thai
    boolean must_change_password
    datetime deleted_at
    bigint deleted_by FK
    bigint restored_by FK
  }
  sinh_vien {
    bigint id PK
    string ma_sv UK
    string ho_ten
    bigint user_id FK,UK
    bigint lop_hanh_chinh_id FK
    datetime deleted_at
  }
  giang_vien {
    bigint id PK
    string ma_gv UK
    string ho_ten
    bigint user_id FK,UK
    bigint nganh_id FK
    datetime deleted_at
  }

  %% ---------- Miền: Đào tạo ----------
  khoa {
    bigint id PK
    string ma_khoa UK
    string ten_khoa
    datetime deleted_at
  }
  nganh {
    bigint id PK
    string ma_nganh UK
    string ten_nganh
    bigint khoa_id FK
    datetime deleted_at
  }
  mon_hoc {
    bigint id PK
    string ma_mon UK
    string ten_mon
    tinyint so_tin_chi
    bigint khoa_id FK
    datetime deleted_at
  }
  lop_hanh_chinh {
    bigint id PK
    string ma_lop UK
    string khoa_hoc
    smallint nam_nhap_hoc
    bigint nganh_id FK
    datetime deleted_at
  }
  hoc_ky {
    bigint id PK
    varchar ma_hoc_ky UK
    string nam_hoc
    tinyint ky_thu
    string trang_thai
    datetime mo_dang_ky_luc
    datetime deleted_at
  }
  phong_hoc {
    bigint id PK
    string ma_phong UK
    string ten_phong
    smallint suc_chua
    datetime deleted_at
  }
  tiet_hoc {
    bigint id PK
    tinyint so_tiet UK
    string ca
    time gio_bat_dau
    time gio_ket_thuc
  }

  %% ---------- Miền: Học vụ ----------
  lop_hoc_phan {
    bigint id PK
    string ma_lop_hp
    bigint mon_hoc_id FK
    bigint hoc_ky_id FK
    bigint giang_vien_id FK
    smallint si_so_toi_da
    tinyint nam_thu
    string trang_thai
    datetime chot_diem_luc
    datetime deleted_at
  }
  buoi_hoc {
    bigint id PK
    bigint lop_hoc_phan_id FK
    date ngay_hoc
    tinyint tiet_bat_dau
    bigint phong_hoc_id FK
    bigint buoi_goc_id FK
    string trang_thai
    string hinh_thuc
    datetime deleted_at
  }
  dang_ky_hoc_phan {
    bigint id PK
    bigint sinh_vien_id FK
    bigint lop_hoc_phan_id FK
    string trang_thai
    datetime dang_ky_luc
    datetime huy_luc
  }
  diem_danh {
    bigint id PK
    bigint buoi_hoc_id FK
    bigint dang_ky_hoc_phan_id FK
    string trang_thai
    datetime diem_danh_luc
  }
  diem {
    bigint id PK
    bigint dang_ky_hoc_phan_id FK,UK
    decimal diem_tong_ket
    string diem_chu
    decimal diem_he_4
    string ket_qua
    bigint quy_doi_diem_id FK
  }
  lich_su_diem {
    bigint id PK
    bigint diem_id FK
    string truong
    string gia_tri_cu
    string gia_tri_moi
    bigint nguoi_sua_id FK
    datetime thoi_diem
  }
  quy_doi_diem {
    bigint id PK
    bigint hoc_ky_id FK,UK
    json trong_so
    json bang_quy_doi
    int so_ngay_sua_diem_danh
  }
  lich_thi {
    bigint id PK
    bigint hoc_ky_id FK
    bigint mon_hoc_id FK
    bigint phong_hoc_id FK
    date ngay_thi
    tinyint tiet_bat_dau
    string dot_thi
    datetime deleted_at
  }

  %% ---------- Miền: Hệ thống nghiệp vụ ----------
  cau_hinh {
    bigint id PK
    string khoa UK
    json gia_tri
    text mo_ta
  }
  nhat_ky {
    bigint id PK
    string hanh_dong
    string doi_tuong_loai
    bigint doi_tuong_id
    bigint nguoi_thuc_hien_id FK
    datetime thoi_diem
  }
  menu {
    bigint id PK
    string ten
    string url
    string vi_tri
    json vai_tro
    int thu_tu
    datetime deleted_at
  }

  %% ---------- Quan hệ (khoá ngoại thật trong DB) ----------
  users ||--o| sinh_vien : "1-1 hồ sơ"
  users ||--o| giang_vien : "1-1 hồ sơ"
  khoa ||--o{ nganh : "1-n"
  khoa ||--o{ mon_hoc : "1-n"
  nganh ||--o{ giang_vien : "1-n"
  nganh ||--o{ lop_hanh_chinh : "1-n"
  lop_hanh_chinh ||--o{ sinh_vien : "1-n"
  mon_hoc ||--o{ lop_hoc_phan : "1-n"
  hoc_ky ||--o{ lop_hoc_phan : "1-n"
  giang_vien ||--o{ lop_hoc_phan : "1-n"
  lop_hoc_phan ||--o{ buoi_hoc : "1-n"
  lop_hoc_phan ||--o{ dang_ky_hoc_phan : "1-n"
  sinh_vien ||--o{ dang_ky_hoc_phan : "1-n"
  phong_hoc ||--o{ buoi_hoc : "1-n"
  phong_hoc ||--o{ lich_thi : "1-n"
  hoc_ky ||--o{ lich_thi : "1-n"
  mon_hoc ||--o{ lich_thi : "1-n"
  buoi_hoc ||--o{ buoi_hoc : "dạy bù"
  buoi_hoc ||--o{ diem_danh : "1-n"
  dang_ky_hoc_phan ||--o{ diem_danh : "1-n"
  dang_ky_hoc_phan ||--o| diem : "1-1"
  diem ||--o{ lich_su_diem : "1-n"
  hoc_ky ||--o| quy_doi_diem : "1-1"
  quy_doi_diem ||--o{ diem : "1-n"
```

### 6.1. Ràng buộc cần nhớ

| Loại | Số lượng | Ghi chú |
|---|---|---|
| Khoá ngoại (DB thật) | **54** | 24 khoá **nghiệp vụ** (vẽ ở sơ đồ trên) + 30 khoá **kiểm toán** trỏ `users.id`: `deleted_by`, `restored_by`, `dang_ky_boi`, `huy_boi`, `diem_danh_boi`, `chot_diem_boi`, `nguoi_sua_id`, `nguoi_thuc_hien_id` |
| Unique (ngoài PK) | **22** | Gồm 5 unique **ghép**: `lop_hoc_phan(hoc_ky_id, ma_lop_hp)`, `dang_ky_hoc_phan(sinh_vien_id, lop_hoc_phan_id)`, `diem_danh(buoi_hoc_id, dang_ky_hoc_phan_id)`, `hoc_ky(nam_hoc, ky_thu)`, `nganh(khoa_id, ten_nganh)` |
| Index thường | **82** | Nhiều index sinh tự động từ khoá ngoại; index ghép đáng chú ý: `buoi_hoc(lop_hoc_phan_id, ngay_hoc)`, `buoi_hoc(phong_hoc_id, ngay_hoc)`, `dang_ky_hoc_phan(lop_hoc_phan_id, trang_thai)`, `dang_ky_hoc_phan(sinh_vien_id, trang_thai)`, `lich_su_diem(diem_id, thoi_diem)`, `lich_thi(hoc_ky_id, ngay_thi)` |
| Bảng xoá mềm | **13** | `users`, `sinh_vien`, `giang_vien`, `khoa`, `nganh`, `lop_hanh_chinh`, `mon_hoc`, `hoc_ky`, `phong_hoc`, `lop_hoc_phan`, `buoi_hoc`, `menu`, `lich_thi` |
| Không xoá mềm | 8 | `dang_ky_hoc_phan` (dùng `CANCELLED`), `diem_danh`, `diem`, `lich_su_diem`, `nhat_ky`, `cau_hinh`, `quy_doi_diem`, `tiet_hoc` |

Unique index **không** bao gồm `deleted_at` → bản ghi đã xoá mềm vẫn chiếm mã (BR-01). Đây là quyết định có chủ đích, không phải thiếu sót.

### 6.2. Dữ liệu đang có (đo trên DB Aiven ngày 2026-11-09)

| Bảng | Số dòng | Bảng | Số dòng |
|---|---:|---|---:|
| `users` | 555 | `sinh_vien` | 501 |
| `giang_vien` | 51 | `lop_hanh_chinh` | 20 |
| `nganh` | 5 | `khoa` | 1 |
| `mon_hoc` | 30 | `hoc_ky` | 3 |
| `phong_hoc` | 25 | `tiet_hoc` | 15 |
| `lop_hoc_phan` | 120 | `buoi_hoc` | 2.040 |
| `dang_ky_hoc_phan` | 7.028 | `diem_danh` | 86.443 |
| `diem` | 2.999 | `quy_doi_diem` | 1 |
| `menu` | 23 | `cau_hinh` | 3 |
| `nhat_ky` | 5 | `lich_thi` | **0** |
| `lich_su_diem` | **0** | | |

`diem_danh` 86.443 dòng là bảng lớn nhất — mọi tối ưu đọc điểm danh phải bắt đầu từ đây.

---

## 7. Chỉ số sức khoẻ

### 7.1. Backend

| Chỉ số | Số đo | Cách đo | Đánh giá |
|---|---:|---|---|
| Route API | 136 | `php artisan route:list --path=api --json` | GET 58 · POST 30 · PUT 18 · DELETE 17 · PATCH 13 |
| Controller | 24 | `ls app/Http/Controllers/Api/` | Trung bình 109 dòng/controller |
| Service | 18 | `ls app/Services/` | |
| Model | 21 | `ls app/Models/` | |
| Resource | 17 | `ls app/Http/Resources/` | |
| FormRequest | 26 | `find app/Http/Requests -name '*.php'` | |
| Policy | 5 | `ls app/Policies/` | LichThiPolicy tự phát hiện, không cần đăng ký |
| Middleware | 4 | `ls app/Http/Middleware/` | 3 alias + `SetApiLocale` |
| Migration | 36 | `ls database/migrations/` | |
| PHPUnit | **302 test**: 286 pass · **4 fail** · 12 skip | `php artisan test` | 1.725 assert · 13,5 s · SQLite memory |
| Pint | **fail** 15 file | `vendor/bin/pint --test` | Lỗi style, không lỗi logic |

12 test **skip** là các test cần MySQL/Docker thật (`MySQLThucTeTest`); chạy được bằng `composer test:mysql`.

### 7.2. Frontend

| Chỉ số | Số đo | Cách đo | Đánh giá |
|---|---:|---|---|
| Component standalone | **85** | `grep -rl "@Component"` trừ spec | 100% `standalone: true` |
| `ChangeDetectionStrategy.OnPush` | **4 / 85** (4,7%) | `grep -rl` | Chỉ 4 component dashboard mới (`the-so-lieu`, `bieu-do-tron`, `bieu-do-cot-diem`, `chon-hoc-ky`) |
| `@defer` | **0** | `grep -rn "@defer" --include="*.html"` | Không có block trì hoãn nào |
| File dùng `signal()` | 64 | `grep -rl "signal("` trừ spec | Signals đã dùng rộng, nhưng chưa kèm OnPush nên lợi ích bị chặn |
| Bundle initial | **588,46 kB** (146,74 kB transfer) | `npx ng build --configuration production` | **Vượt budget cảnh báo 500 kB đúng 88,45 kB** |
| Chunk lớn nhất | `main` 343,79 kB + `chunk` 167,42 kB | cùng lệnh trên | |
| Vitest | **415 test / 73 file**: 415 pass · 0 fail | `npx ng test --watch=false` | Đo lại 10:20 — suite đã xanh |
| File TS app | 211 (74 spec) | `find` | |
| Service HTTP | 12 | `ls core/services` | `lop-hoc-phan` nhiều nhất: 15 lời gọi |
| Route lazy | 74 khai báo `loadComponent` | `grep` trong `app.routes.ts` + `routes/*.routes.ts` | |

Basic auth: không dùng. Xác thực 100% Bearer token.

### 7.3. Cơ sở dữ liệu

| Chỉ số | Số đo | Đánh giá |
|---|---:|---|
| Bảng nghiệp vụ | 21 | + 9 bảng hệ thống = 30 |
| Engine | InnoDB 30/30 | `information_schema.TABLES` |
| Phiên bản | MySQL **8.4.11** | `SELECT VERSION()` |
| Index thường (ngoài PK) | 82 | Nhiều index sinh từ FK |
| Unique (ngoài PK) | 22 | 5 unique ghép |
| Khoá ngoại | 54 | 24 nghiệp vụ + 30 kiểm toán |
| Bảng xoá mềm | 13 | |
| Index đề xuất chưa tạo | 3 | `docs/03-data-model.md` §5.7 — cho dashboard TEACHER/STUDENT |

### 7.4. Tài liệu

| Chỉ số | Số đo | Ghi chú |
|---|---:|---|
| Dòng Markdown trong `docs/` | 6.319 | Không tính file 09 này (tự nó 872 dòng) |
| `openapi.yaml` | 103 path / 151 operation | Máy đọc |
| Postman | 74 request | Chưa cập nhật sau đợt lịch học/lịch thi |
| ADR | 22 | `docs/07-decisions.md` (ADR-001 → ADR-022) |

---

## 8. Phát hiện kiến trúc

Ba mức: **P** = chặn deploy (không được lên staging/production khi còn), **S** = nên sửa trước đợt sau, **G** = ghi nhận, không cấp bách.

### 8.1. Chặn deploy (3)

| Mã | Vị trí | Vấn đề | Đề xuất |
|---|---|---|---|
| **P1** | `frontend/angular.json:35-56` · `frontend/src/environments/environment.prod.ts:3` | `angular.json` **không khai `fileReplacements`**, nên `ng build --configuration production` vẫn biên dịch `environment.ts`. Bundle production đo được chứa `apiBaseUrl: http://localhost:8000/api` (chuỗi nằm trong `dist/frontend/browser/chunk-DLMK2nu8.js`). Deploy lên staging là **mọi lời gọi API trắng**, trong khi `environment.prod.ts` khai đúng `/api` là file chết. | Thêm `fileReplacements` cho configuration `production`: thay `src/environments/environment.ts` bằng `environment.prod.ts`. Đồng thời đặt `useMock: false` ở file prod. Kiểm lại bằng `grep localhost dist/**/*.js` phải ra 0. |
| **P2** | `backend/tests/Feature/DashboardVaiTroTest.php:233, 422, 578, 882` | **Bộ test backend chưa xanh**: PHPUnit 302 test còn **4 fail**, cả bốn đều thuộc dashboard ba vai trò — chọn kỳ mặc định, hạn sửa điểm danh, kiểu số `1` vs `1.0`, và ngân sách truy vấn. Phía frontend đã xanh trong lúc rà soát (415/415 lúc 10:23); trước đó có 1 fail ở `dashboard-sinh-vien.spec.ts:265`. Theo "định nghĩa xong" của dự án, không đợt nào hoàn tất khi test đỏ. | Sửa 4 test hoặc sửa code cho khớp; không nới assert để test xanh giả. Riêng test ngân sách truy vấn (P3) phải sửa **code**, không nới ngưỡng. |
| **P3** | `backend/app/Services/DashboardService.php:395-524` · gọi `QuanLyDiemService::gpaCuaToi` | **Dashboard sinh viên dùng 18 truy vấn, ngân sách 8** (test `test_dashboard_student_toi_da_8_truy_van` fail: *"Dashboard student dùng 18 truy vấn, vượt ngân sách 8"*). Nguyên nhân: `layThongKeSinhVien` gọi `gpaCuaToi()` mà hàm này gọi lại `diemCuaToi()`, cộng thêm chuỗi truy vấn chọn học kỳ, đăng ký, điểm danh, thời khoá biểu. Vượt gấp 2,25 lần ngưỡng UC-16 AC-3 (< 500 ms). | Gộp: (a) truyền `$hocKy` đã chọn xuống `gpaCuaToi` để không chọn kỳ hai lần; (b) tính CPA bằng **một** truy vấn join `dang_ky_hoc_phan → lop_hoc_phan → diem` thay vì tải cả collection rồi gộp trong PHP; (c) tái dùng `$dangKys` đã tải cho phần chuyên cần. Mục tiêu: ≤ 8. |

### 8.2. Nên sửa (15)

| Mã | Vị trí | Vấn đề | Đề xuất |
|---|---|---|---|
| **S1** | `backend/routes/api.php:80-88` và `:115-124` | **6 route `/api/semesters` khai hai lần**. Laravel gộp theo method+uri nên tổng route vẫn 136, nhưng middleware **cộng dồn**: `POST /api/semesters` chạy `CheckVaiTro` **hai lần** với hai danh sách khác nhau (`route:list -v` hiện 5 middleware). Đọc route rất dễ hiểu sai. | Xoá block `:115-124`, giữ block `:80-88` (đã khai `name()`). Kiểm: `route:list -v` mỗi route semesters chỉ còn 1 `CheckVaiTro`. |
| **S2** | `backend/routes/api.php:279-281` và `:106` | Hai route **thừa, không theo hợp đồng**: `GET /api/user` trả `User` trần **không bọc envelope** (route debug mẫu của Laravel); `GET /api/audit-logs` là alias của `GET /api/logs`, cùng `NhatKyController@index`. | Xoá `/api/user`. Giữ một trong `/logs` và `/audit-logs` (đề xuất giữ `/logs` vì FE đang gọi đường đó). |
| **S3** | `backend/app/Services/DangKyHocPhanService.php:211-261` so với `ScheduleService.php:211-234` | **Hai bản cài cùng một luật** chống trùng lịch. Bản trong `DangKyHocPhanService` là bản chạy thật; `ScheduleService::timTrungLichDangKy` **chỉ có test gọi** (không nơi nào trong `app/` dùng). Sửa một bên là bên kia trôi. | Cho `DangKyHocPhanService` gọi `ScheduleService::timTrungLichDangKy`, xoá `kiemTraTrungLich` private. Hoặc ngược lại — nhưng chỉ giữ **một** bản. |
| **S4** | `backend/app/Services/QuanLyDiemDanhService.php:307-310` | **N+1**: trong `foreach ($dangKys)` truy vấn `DiemDanh` riêng cho từng đăng ký. Sinh viên 8 học phần → 8 truy vấn điểm danh, mỗi truy vấn quét bảng 86.443 dòng. | Thay bằng **một** truy vấn gộp `whereIn('dang_ky_hoc_phan_id', $ids)` rồi nhóm trong PHP — đúng cách `DashboardService::thongKeChuyenCanTheoDangKy` đã làm. |
| **S5** | `backend/` toàn bộ | `vendor/bin/pint --test` **fail 15 file**: `DashboardService`, `QuanLyDiemService`, `QuanLyCauHinhService`, `HocKyController`, `OptionController`, `ThungRacController`, `ThungRacService`, `CauHinhController`, `DiemController`, `DashboardController`, `NhapDiemDonRequest`, migration `2026_10_30_000200`, `DashboardTest`, `DashboardVaiTroTest`, `ThungRacTest`. | Chạy `vendor/bin/pint` (chỉ định dạng, không đổi hành vi) rồi commit cùng đợt. Không trộn vào commit tính năng. |
| **S6** | `frontend/angular.json:36-41` | Bundle initial **588,46 kB vượt budget cảnh báo 500 kB 88,45 kB**; ngưỡng lỗi 1 MB nên build vẫn xanh và cảnh báo dễ bị bỏ qua. | Không nâng budget. Cắt thật: `@defer` cho biểu đồ dashboard, tách `Material` chỉ import module cần, kiểm `main` 343,79 kB xem có gì kéo vào sớm. Đo lại bằng `ng build`. |
| **S7** | Toàn bộ `frontend/src/app/` | **OnPush 4/85 component**, **`@defer` 0**. 81 component còn lại chạy change detection mặc định, quét lại cây mỗi sự kiện — chi phí này hiện chưa lộ vì màn nhỏ, nhưng là rào cản chính của mục tiêu Lighthouse ≥ 90. | Bật OnPush cho toàn bộ component mới; chuyển dần 85 component. Điều kiện tiên quyết: đã dùng signals (64 file) nên chuyển được mà không phải viết lại. |
| **S8** | `frontend/src/index.html:15,18` | **Hai stylesheet Google Fonts chặn render**: 4 độ đậm × 2 họ chữ + `Material Icons` (font icon cả bộ, dù chỉ dùng vài chục glyph). Không self-host, không `preload` font file. | Self-host font (tải woff2 vào `public/fonts`), `font-display: swap`; thay Material Icons bằng SVG icon hoặc subset. Đo lại LCP. |
| **S9** | `frontend/src/environments/environment.prod.ts:4` | File production đặt `useMock: true`. Hiện vô hại vì file này **chưa được dùng** (P1), nhưng sửa P1 xong là bật mock interceptor ở production → API thật không bao giờ được gọi. | Đặt `useMock: false` trong cùng lượt sửa P1. |
| **S10** | `backend/dt.json` · `backend/tests/Feature/TmpDebugTest.php` · `frontend/src/app/features/dashboard/dbg4.spec.ts` | **Rác debug chưa commit** nằm trong cây làm việc và **không có trong `.gitignore`**. `TmpDebugTest` chạy cùng suite; `dbg4.spec.ts` có test `"ai xoa queue"` in vết. | Xoá cả ba. Nếu cần giữ mẫu đo, đặt dưới `tools/` và thêm vào `.gitignore`. |
| **S11** | `backend/bootstrap/app.php:37` · `app/Http/Middleware/CheckTaiKhoanHoatDong.php` | Middleware `CheckTaiKhoanHoatDong` được đăng ký alias `tai.khoan.hoat.dong` nhưng **không route nào dùng** → code chết. Hệ quả: việc khoá tài khoản chỉ dựa vào thu hồi token ở `QuanLyNguoiDungService`; nếu có đường nào đổi `users.trang_thai` mà quên thu hồi, token cũ vẫn sống tới 7 ngày. | Gắn `tai.khoan.hoat.dong` vào nhóm middleware chung (sau `auth:sanctum`) để mọi request kiểm `trang_thai` — rẻ, một truy vấn đã có sẵn từ `auth`. Hoặc xoá middleware và ghi rõ BR-30 chỉ xử lý ở service. |
| **S12** | `docs/03-data-model.md` | **Tài liệu trôi khỏi DB**: thiếu hẳn bảng `tiet_hoc` và `lich_thi`; bảng `buoi_hoc` (§3.9) thiếu cột `tiet_bat_dau`, `tiet_ket_thuc`, `hinh_thuc`, `buoi_goc_id`; danh sách xoá mềm (§4) ghi 10 bảng trong khi DB có **13** (thiếu `khoa`, `nganh`, `lich_thi`); §6 thứ tự migration dừng ở `2026_10_30_000200` — thiếu **7** file về sau (`2026_11_04`→`2026_11_08`). | Bổ sung §3.20 `tiet_hoc`, §3.21 `lich_thi`, cập nhật §3.9, §4, §6. Việc này thuộc `qllh-analyst`, không phải backend. |
| **S13** | `docs/04-api-contract.md:1630` | Bảng §18 ghi `dashboard` "Đặc tả 3 · Đã code **1**" và tổng "code **134**". Đo lại: dashboard đã code **3** route, tổng **136**. Tài liệu đang tự báo thiếu hai endpoint đã có. | Cập nhật cột "Đã code" của `dashboard` thành 3, tổng thành 136, và ghi lại ngày đo 2026-11-09. |
| **S14** | `docs/03-data-model.md:482,515` | **Trùng số mục**: `### 3.15` xuất hiện hai lần (`cau_hinh` và `nhat_ky`). Mọi tham chiếu "§3.15" đều nhập nhằng. | Đánh số lại `nhat_ky` thành 3.16 và dồn các mục sau; hoặc dùng 3.15a/3.15b nếu muốn giữ số cũ trong tham chiếu. |
| **S15** | `docker-compose.staging.yml:60` | **`APP_KEY` hardcode giá trị mặc định trong repo**: `APP_KEY: ${APP_KEY:-base64:QUhk...}`. Ai đọc repo cũng có khoá mã hoá của staging; biến không được đặt thì hệ thống vẫn chạy với khoá công khai. | Đổi thành `${APP_KEY:?APP_KEY bắt buộc}` để compose **từ chối chạy** khi thiếu; phát khoá mới qua secret/`.env` không commit. |

### 8.3. Ghi nhận (5)

| Mã | Vị trí | Ghi nhận | Hướng xử lý |
|---|---|---|---|
| **G1** | `frontend/src/app/core/auth/auth.service.ts:42` | Token Sanctum (hạn 7 ngày, không cơ chế refresh) lưu trong `localStorage`. XSS là mất phiên 7 ngày. Đổi mật khẩu có thu hồi token khác; khoá tài khoản cũng thu hồi (BR-30) — nên rủi ro đã được giảm ở phía server. | Chấp nhận cho đồ án. Nếu siết: chuyển sang cookie `httpOnly` + `SameSite`, bật `supports_credentials` và `SANCTUM_STATEFUL_DOMAINS`. Đây là đổi hợp đồng auth → **chờ user chốt**. |
| **G2** | `backend/app/Providers/AppServiceProvider.php:37` | `Gate::before` cho `ADMIN` bỏ qua **mọi** Policy. Đúng FR-01.04, nhưng nghĩa là Policy chỉ bảo vệ `GIANG_VIEN`/`SINH_VIEN`. Thêm vai trò mới (ví dụ `TRUONG_KHOA`) sẽ mặc định **không** bị Policy chặn nếu quên sửa `Gate::before`. | Giữ nguyên. Ghi thành luật trong ADR: mọi vai trò mới phải rà lại `Gate::before` và bảng phân quyền `docs/01`. |
| **G3** | 47/85 component không có `.spec.ts`; 28 file test PHPUnit (25 Feature + 1 Unit + 2 file hỗ trợ) cho 24 controller | Độ phủ test **không đều**: tầng service/route có test dày (302 test), tầng component nhiều màn chưa có test riêng (`features/hoc-vu/diem-danh/*`, `lop-hoc-phan/danh-sach`, toàn bộ `shared/ui` trừ hai file gộp). | Trước deploy không cần phủ hết. Ưu tiên viết test cho 3 màn có ghi dữ liệu: điểm danh, nhập điểm, đăng ký. |
| **G4** | `backend/app/Notifications/ThongBaoNghiepVu.php`, `ThongBaoController.php`, migration `notifications` | Đã triển khai thông báo trong ứng dụng: database channel, API danh sách/đếm/đánh dấu đọc, FE polling 30 giây dừng khi tab ẩn, toast khi có mục mới; đã gắn các sự kiện điểm, lịch học, phân công giảng viên và đăng ký thay sinh viên. | Trước khi chạy môi trường cần áp dụng migration. Không gửi email hoặc broadcast trong phạm vi hiện tại. |
| **G5** | `HocKyController.php:96` · `HoSoController.php:38` · `MenuController.php:70` | Ba controller **tự mở `DB::transaction`** và ghi dữ liệu, lệch quy ước "controller mỏng, nghiệp vụ ở service" mà 18 service còn lại đang theo. Không phải lỗi chức năng, nhưng làm mờ ranh giới tầng. | Khi chạm ba module này, chuyển logic vào service tương ứng. Không refactor riêng lẻ vì không có số đo lỗi. |

---

## 9. Đề xuất ưu tiên — 5 việc làm trước

> Phụ lục tái lập mọi số liệu: §10 *Cách đo lại*.

| Thứ tự | Việc | Lý do một dòng |
|---|---|---|
| **1** | Sửa `fileReplacements` production + đặt `useMock: false` (P1, S9) | Bản build hiện tại trỏ `localhost:8000` — deploy là hệ thống chết, mọi việc khác vô nghĩa. Sửa mất khoảng 5 dòng. |
| **2** | Sửa 4 test backend đỏ, trong đó **giảm dashboard sinh viên 18 → ≤ 8 truy vấn** bằng code chứ không nới ngưỡng (P2, P3) | Test đỏ chặn "định nghĩa xong"; 18 truy vấn trên bảng `diem_danh` 86k dòng là rủi ro hiệu năng thật khi có nhiều sinh viên vào cùng lúc. |
| **3** | Xoá 6 route `semesters` trùng + 2 route thừa (`/user`, `/audit-logs`) (S1, S2) | Giảm bề mặt tấn công và làm `route:list` đọc được; hiện một route chạy middleware hai lần, dễ hiểu sai khi phân quyền. |
| **4** | Hợp nhất luật chống trùng lịch về một chỗ, sửa N+1 điểm danh (S3, S4) | Hai bản cài cùng luật BR-06/BR-22 sẽ trôi khác nhau; N+1 điểm danh là truy vấn nặng nhất hệ thống. |
| **5** | Chạy `pint` + cập nhật `docs/03` (bảng `tiet_hoc`/`lich_thi`, 13 bảng xoá mềm, §6) và `docs/04` §18 (136 route) (S5, S12, S13, S14) | Cổng chất lượng phải xanh trước khi bàn giao, và tài liệu lệch DB là nguồn lỗi cho người làm sau. |

**Không làm ngay (đã cân nhắc và loại):** chuyển sang cookie `httpOnly` (G1) và refactor 3 controller tự transaction (G5) — cả hai đổi hợp đồng hoặc không có số đo lỗi, phải chờ user chốt. Tối ưu Lighthouse (S6, S7, S8) làm **sau** khi 5 việc trên xong, vì cần build production đúng mới đo được.

---

## 10. Cách đo lại

Mọi số trong tài liệu này tái lập được bằng các lệnh sau (chỉ đọc, không ghi DB):

```powershell
# Backend
cd backend
php artisan route:list --path=api --json          # 136 route
php artisan test                                  # 302 test
vendor/bin/pint --test                            # style

# Frontend
cd frontend
npx ng build --configuration production           # bundle initial
npx ng test --watch=false                         # Vitest

# DB (chỉ đọc)
php tools/do-hieu-nang.php                        # sẵn có trong repo
```

Truy vấn DB dùng trong tài liệu này (đều `SELECT`, không ghi):

```sql
SELECT VERSION();
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE();
SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
 WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY';
SELECT TABLE_NAME FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'deleted_at';
```

> **Lưu ý an toàn:** DB trong `backend/.env` là **Aiven thật** (`QLLopHoc`). Không chạy `migrate`, `db:wipe`, `migrate:fresh`, seeder trên đó.

---

## 11. Cập nhật kiến trúc & Đánh giá tối ưu (2026-11-26)

### 11.1. Luồng xử lý 1 HTTP Request & Điểm chặn qua Middleware / Policy

1. **Tầng Middleware (`backend/bootstrap/app.php` & `routes/api.php`):**
   - `SetApiLocale` (nhóm `api`): đặt ngôn ngữ trả về (`vi`).
   - `throttle:api` (nhóm `api`, mọi request): 120 request/phút theo user hoặc IP (**429 TOO_MANY_REQUESTS**).
   - `throttle:dang-nhap` (trên `POST /api/auth/login`): 5 lần/phút/IP ở production, 60 lần/phút ở môi trường khác — chống brute-force nhưng không chặn bộ Newman.
   - `auth:sanctum`: xác thực Bearer token 7 ngày (**401 UNAUTHENTICATED** nếu thiếu/hết hạn).
   - `tai.khoan.hoat.dong` (`CheckTaiKhoanHoatDong`): kiểm tra `trang_thai` / `deleted_at` khi dùng trực tiếp (hoặc thu hồi token khi Admin khóa tài khoản — **403 ACCOUNT_LOCKED**).
   - `doi.mat.khau` (`YeuCauDoiMatKhau`): khi `must_change_password = true`, chỉ cho phép đi qua `/api/auth/me`, `/api/auth/change-password`, `/api/auth/logout`; các API khác trả **403 MUST_CHANGE_PASSWORD**.
   - `vai.tro:...` (`CheckVaiTro`): phân quyền thô ở route (so `$nguoiDung->vai_tro` với danh sách vai trò cho phép, sai → **403 FORBIDDEN**).
2. **Tầng Validation (`FormRequest`):** Validate dữ liệu đầu vào trước khi vào Controller (`ValidationException` → **422 VALIDATION_ERROR**).
3. **Tầng Phân quyền đối tượng (`Policy` & `Gate::before`):**
   - `AppServiceProvider::boot()` đăng ký `Gate::before` cho `ADMIN` bỏ qua mọi Policy (`FR-01.04`), bảo vệ chi tiết mức bản ghi qua 6 lớp Policy (`LopHocPhanPolicy`, `SinhVienPolicy`, `LopHanhChinhPolicy`, `DiemPolicy`, `DiemDanhPolicy`, `LichThiPolicy`). Từ chối → `AuthorizationException` → **403 FORBIDDEN**.
4. **Tầng Nghiệp vụ (`Service` + `DB::transaction` + `LoiNghiepVu`):** Thực thi toàn bộ quy tắc trạng thái (khóa kỳ `CLOSED`, khóa điểm `daChotDiem()`, trùng lịch, sĩ số), ném `LoiNghiepVu` (409/422) khi vi phạm.
5. **Tầng Phản hồi (`Resource` + `ApiResponseTrait`):** Chuẩn hóa JSON envelope `{ success, message, data, meta?, links? }`.

### 11.2. Tóm tắt đánh giá tối ưu DB, Kiến trúc BE & FE

- **Cơ sở dữ liệu (MySQL 8.4.11, 21 bảng nghiệp vụ, InnoDB):** Tốt ở khía cạnh toàn vẹn (`54` khóa ngoại, `22` unique gồm `5` unique ghép, `82` index, soft-delete đồng bộ 13 bảng). Điểm cần tối ưu thêm khi tăng tải: bổ sung `3` index còn thiếu cho dashboard (`docs/03-data-model.md` §5.7), gom query để giảm số truy vấn cho dashboard sinh viên (P3) và bỏ N+1 khi đọc chuyên cần từ bảng `diem_danh` 86k dòng (S4).
- **Kiến trúc Backend (Laravel 13 REST + Controller mỏng + Service + Policy + Resource):** Ranh giới phân tầng rõ ràng, dễ bảo trì và mở rộng module mới nhờ `LoiNghiepVu`, `ApiResponseTrait`, và phân quyền hai lớp. Điểm kỹ thuật cần xử lý theo lộ trình mục §9: dọn route trùng ở `/semesters` (S1), gộp logic trùng lịch về một nơi dùng `ScheduleService` (S3), chuyển transaction rải rác ở 3 controller về Service (G5).
- **Kiến trúc Frontend (Angular 22 Standalone + Signals + Route-based Lazy Loading):** Tổ chức sạch theo `core/` (auth, interceptors, guards, layout, mock), `shared/ui/` (component tái sử dụng + `AppToastService`), `features/` và `routes/` tách nhóm sở hữu nên dễ bảo trì & phát triển song song. Điểm cần tối ưu thêm về hiệu năng runtime: bật `ChangeDetectionStrategy.OnPush` rộng rãi (mới `4/85` component), tách bundle Material / dùng `@defer` (đưa initial bundle từ ~588 kB về dưới budget 500 kB), và cấu hình `fileReplacements` cho `environment.prod.ts` (P1, S6–S9).

---

## 12. Cập nhật kiến trúc & số đo (2026-12-13)

### 12.1. Phạm vi mới so với bản 2026-11
- Phân loại học phần `mon_hoc.loai_hoc_phan` (`LY_THUYET`/`THUC_HANH`/`DO_AN`/`THUC_TAP`); Đồ án/Thực tập chỉ nhập `diem_tong_ket`; Thực tập không có lịch/phòng.
- Cảnh báo cấm thi theo `cau_hinh` `diem.ty_le_vang_cam_thi` (mặc định 20%, chỉ tính vắng không phép).
- CTĐT K71 theo tín chỉ tối thiểu, nhóm tự chọn (`chuong_trinh_mon.loai_mon`, `nhom_tu_chon`, `to_hop_tu_chon`).
- Thông báo lưu DB + FE polling 30 giây (dừng khi tab ẩn); endpoint `/api/notifications/unread-count`.
- Chặn đăng ký: `SUBJECT_IN_PROGRESS`, `SUBJECT_ALREADY_PASSED` (đã xong CTĐT), `UNRESOLVED_DEBT_FOR_THESIS`.
- Quy tắc chi tiết: `docs/14`; số hiệu BR: `docs/01` §6 (BR-35…BR-39).

### 12.2. Số đo hiện tại
| Hạng mục | Số đo |
|---|---|
| Route | **156** (151 `/api/*` + `/up`, Sanctum, storage) |
| Dữ liệu seed local | 5.455 users · 5.401 SV · 223 môn · 1.878 lớp HP · 83.519 đăng ký · 76.965 điểm · **1.407.583 điểm danh** |
| PHPUnit | **385 test · 373 pass · 12 skip · 2.532 assertion** (~197 s, SQLite in-memory) |
| Frontend spec | 83 file `.spec.ts` — **495 test pass** (Vitest, 2026-12-13) |
| Postman | **268 request · 475 assertion · 512 test-script — 0 fail** (Newman 2026-12-13). Một số ca phụ thuộc dữ liệu (vòng đời chốt điểm, đăng ký hộ, sửa điểm danh buổi đã DONE) tự skip khi thiếu tiền đề; các mã lỗi tương ứng đã được PHPUnit phủ |
| `/api/me/grades` | **10 query**, ~459 ms với MySQL Docker local; ~2,1 s khi DB Aiven ở xa |
| RTT DB | 285 ms/query (Aiven) → 36,7 ms/query (Docker local; ~30 ms là port-forward Docker Desktop) |

### 12.3. Phát hiện & khuyến nghị
- **Không có N+1** trong `/api/me/grades`; 10 query là cố định, không phụ thuộc 1,4 triệu dòng điểm danh. Nút thắt là số lượt đi-về × độ trễ mạng.
- **Rate limit:** đã bật limiter toàn cục `api` (120 request/phút theo user/IP) và limiter `dang-nhap` 2 lớp: lớp tài khoản (`5/phút` theo `tài khoản|IP` ở production, `60/phút` ở môi trường khác) chống brute-force từng tài khoản, kết hợp lớp IP trần (`100/phút/IP` ở production, `300/phút/IP` ở môi trường khác) chống quét mật khẩu hàng loạt mà vẫn đủ chỗ cho sinh viên dùng chung Wi-Fi/NAT trường. Đã đo: 65 lần sai mật khẩu → 60×401 rồi 5×429; 10 request hợp lệ giảm `X-RateLimit-Remaining` 119→110.
- **Backfill ngày nhập điểm (`hoc_ky.ngay_bat_dau_nhap_diem`):** bổ sung migration `2026_12_13_000100_backfill_ngay_bat_dau_nhap_diem_on_hoc_ky` điền sẵn giá trị `max(ngay_bat_dau, ngay_ket_thuc - 30 ngày)` cho các học kỳ cũ còn `null`, tránh lỗi `409 GRADE_ENTRY_NOT_OPEN`.
- **Chưa load test:** k6 v2.4.0 có trên máy; script smoke/load đặt tại `tools/k6/` (xem mục 12.4).
- **Hạ tầng production:** đặt DB cùng region với app và thay `php artisan serve` bằng PHP-FPM + nginx; cold start `/up` đo được 19,4 s trên gói free.
- **Test API:** collection Newman đã tự lưu token, tự khôi phục mật khẩu demo, dùng fixture mã/ngày duy nhất và chạy lại nhiều lần không cần sửa tay; kết quả 0 fail ghi ở mục 12.2.

### 12.4. Load test k6 (2026-12-13, `php artisan serve`)

Script: `tools/k6/smoke.js`, `tools/k6/load.js` (dùng 3 tài khoản ADMIN để không chạm limiter 120/phút/user).

| Kịch bản | Request | Failed | p95 | Ghi chú |
|---|---|---|---|---|
| Smoke (1 VU) | 4 | 0 | 1,01 s | login + `/auth/me` + options + sections |
| Load 1 req/s × 20 s | 23 | 0 | 859 ms | ổn định ở mức tuần tự |
| Load 5 req/s × 30 s | 85 (drop 69) | 0 | **17,87 s** | `artisan serve` đơn luồng: request xếp hàng, không phải lỗi query |

Kết luận: ở 1 req/s độ trễ dưới 1 s; từ 5 req/s server dev đơn luồng bão hòa và p95 tăng vọt. Đây là bằng chứng định lượng cho khuyến nghị production dùng PHP-FPM + nginx (hoặc Octane) thay `php artisan serve`.

---

## 13. Kiến trúc Nâng cấp v2.0 (2026-12-14 → 2026-12-18)

Từ PR #5 (`450a7b7`), hệ thống QLLH đã hoàn tất **Phase 1–3** trong [15-ke-hoach-nang-cap-rbac-xep-lich-thi-va-chiu-tai.md](15-ke-hoach-nang-cap-rbac-xep-lich-thi-va-chiu-tai.md), nâng cấp đồng bộ từ tầng runtime/hạ tầng đến phân quyền, thuật toán xếp lịch thi và khả năng chịu tải ĐKHP.

### 13.1. Kiến trúc Runtime, Reverse Proxy & Cân bằng tải Worker

Thay cho `php artisan serve` đơn luồng (bão hòa từ 5 req/s ở §12.4), container Backend ([backend/Dockerfile](../backend/Dockerfile)) chạy mô hình **Nginx + PHP-FPM Multi-Worker + OPcache + `phpredis`**:

| Thành phần | Cấu hình thực tế | Vai trò kiến trúc |
|---|---|---|
| **Nginx Reverse Proxy** (`backend/docker/nginx.conf.template`) | `gzip on` (≥ 1 KB), `client_max_body_size 10m`, `fastcgi_pass 127.0.0.1:9000`, `fastcgi_read_timeout 60s` | Tiếp nhận kết nối đồng thời lớn, nén JSON, phân phối request xuống pool PHP-FPM |
| **PHP-FPM Worker Pool** (`backend/docker/php-fpm-pool.conf`) | `pm = dynamic`, `pm.max_children = 32`, `start_servers = 6`, `min_spare = 4`, `max_spare = 12`, `max_requests = 500` | Xử lý song song tối đa 32 request PHP cùng lúc; tự tái chế worker sau 500 request chống rò rỉ bộ nhớ |
| **PHP OPcache** (`backend/docker/opcache.ini`) | `memory_consumption = 128 MB`, `max_accelerated_files = 20000`, `validate_timestamps = 0` | Nạp sẵn bytecode PHP trong RAM, bỏ chi phí biên dịch lại file trên mỗi request |
| **Laravel Boot Cache** (`backend/docker-entrypoint.sh`) | Tự chạy `migrate --force`, `config:cache`, `route:cache` ở `production`/`staging` | Giảm thời gian khởi tạo framework cho mỗi request API |
| **MySQL 8.4 Staging** (`docker-compose.staging.yml`) | `utf8mb4_0900_ai_ci`, `sql-require-primary-key=ON`, `max-connections=300` | Đáp ứng burst đồng thời từ 32 PHP-FPM workers mà không cạn connection pool |

> **Ghi chú về Load Balancing:** Hiện tại cân bằng tải đang thực hiện ở **tầng worker nội bộ container** (Nginx phân tải sang 32 PHP-FPM workers). Khi cần mở rộng ngang (Horizontal Scaling) nhiều node Backend, chỉ cần đặt Load Balancer (Nginx upstream / Cloudflare / Railway / Caddy) phía trước nhiều container Backend cùng nối chung 1 cụm MySQL + 1 cụm Redis vì toàn bộ API là **Stateless** (Bearer token + Redis cache dùng chung).

### 13.2. Kiến trúc Cache Redis & Tích hợp Upstash TLS

Tầng cache tập trung tại [CacheLopHocPhanService.php](../backend/app/Services/CacheLopHocPhanService.php) và cache quyền RBAC tại `User::danhSachQuyen()`:

```mermaid
flowchart TD
  REQ["Request API\nGET /api/sections hoặc kiểm tra quyền RBAC"] --> TRY{"Đọc Redis Cache\n(phpredis tcp/tls)"}
  TRY -->|"Tìm thấy key"| HIT["Trả kết quả ngay\nHeader X-Cache: HIT"]
  TRY -->|"Không có key"| MISS["Truy vấn MySQL"]
  MISS --> WRITE["Ghi ngược vào Redis\n(Sections 8s · Metadata 60s · Quyền 10m)"]
  WRITE --> RES_M["Trả kết quả\nHeader X-Cache: MISS"]
  TRY -->|"Redis mất kết nối / lỗi mạng"| FB["Bắt Throwable — Fallback an toàn\nTruy vấn MySQL trực tiếp, không trả 500"]
  FB --> RES_M
  MUT["Thao tác ghi: ĐKHP · Hủy ĐK · Sửa lớp · Đổi quyền"] --> INV["Invalidate cache liên quan\n(tăng version key / xóa key quyền)"]
```

- **Các nhóm dữ liệu đang cache trên Redis:**
  1. Danh sách lớp học phần mở (`GET /api/sections`, `GET /api/options/sections`): TTL `SECTIONS_CACHE_TTL=8` giây, tự invalidate ngay khi có đăng ký/hủy/sửa/hủy lớp.
  2. Metadata buổi học của lớp (`qllh:lop:{id}:buoi_hoc`) và môn trong CTĐT (`qllh:ctdt:{hash}`): TTL `METADATA_CACHE_TTL=60` giây.
  3. Tập mã quyền RBAC của từng người dùng (`user:{id}:permissions`): TTL 10 phút, tự xóa khi Admin thay đổi vai trò hoặc ma trận quyền.
- **Lưu ý quan trọng khi nối Upstash Redis trên Render:**
  - `backend/config/cache.php` dùng connection `cache`, trong khi `backend/config/database.php` đặt mặc định `REDIS_CACHE_DB=1`. **Upstash Redis chỉ hỗ trợ DB `0` (`SELECT 0`)**, nên trên Render **bắt buộc** khai báo thêm `REDIS_CACHE_DB=0`, `REDIS_USERNAME=default`, `REDIS_SCHEME=tls` và chuyển `CACHE_STORE=redis`.
  - Vì cơ chế fallback an toàn không làm API lỗi 500 khi sai cấu hình Redis, cần xác nhận kết nối Upstash thành công bằng cách gọi `GET /api/sections?...` 2 lần trong 8 giây và kiểm tra lần 2 trả header **`X-Cache: HIT`**.

### 13.3. Kiến trúc Phân quyền RBAC & Data Scope theo Khoa (chốt v2.2 — 2026-12-25)

Mở rộng theo mô hình **Multi-role RBAC chuẩn** với **`user_role` là nguồn chân lý duy nhất (Single Source of Truth)**:
- **4 bảng RBAC** (`2026_12_14_000100_create_rbac_tables.php`): `roles`, `permissions`, `role_permission`, `user_role` (có cột `khoa_id` nullable để giới hạn phạm vi dữ liệu theo Khoa).
- **Single Source of Truth & Memoization:** `User::danhSachMaVaiTroRbac()` / `danhSachMaQuyen()` chỉ fallback sang `users.vai_tro` khi tài khoản chưa có bản ghi nào trong `user_role`; kết quả được cache Redis 10 phút và memoize theo vòng đời request. Gỡ vai trò cũ (`GIANG_VIEN`) chuyển sang `PHONG_DAO_TAO` sẽ lập tức mất toàn bộ quyền, menu và cổng đăng nhập cũ.
- **Thu hồi phiên tức thì:** Đổi vai trò user (`PUT /api/rbac/users/{user}/roles`) hoặc cập nhật `permission_ids` của Role (`PUT /api/rbac/roles/{role}`) tự động xóa cache và **thu hồi toàn bộ Sanctum token** của các tài khoản bị ảnh hưởng (trừ chính Admin đang thao tác).
- **6 vai trò chuẩn** (`RbacSeeder`, `catalog.manage` ghi rõ bao gồm cả **Giảng viên**): `ADMIN`, `GIANG_VIEN`, `SINH_VIEN` (3 vai trò hệ thống gốc) + `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA` (3 vai trò vận hành).
- **Ràng buộc an toàn biên (QuanLyPhanQuyenService + UI `/phan-quyen`):**
  - Tài khoản `GIANG_VIEN` có thể kiêm nhiệm `ADMIN` / `PHONG_DAO_TAO` / `PHONG_KHAO_THI` / `TRUONG_KHOA` và lập tức có đầy đủ quyền API, Policy, Menu, Frontend Route Guard và đăng nhập cổng Quản trị.
  - **Chặn leo thang quyền Sinh viên:** tài khoản `SINH_VIEN` bị chặn không cho gán bất kỳ vai trò quản trị/nghiệp vụ nào (`422 STUDENT_ROLE_RESTRICTED`).
  - **Phạm vi Khoa (`khoa_id`):** bắt buộc chọn Khoa khi gán `TRUONG_KHOA` (`422 FACULTY_SCOPE_REQUIRED`); khóa và chuẩn hóa `khoa_id = null` cho các vai trò toàn trường (`ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `GIANG_VIEN`, `SINH_VIEN`).
  - **Chống tự khóa hệ thống:** chặn `assignments = []` (`422`), chặn tự gỡ quyền `ADMIN`/`roles.manage` của chính mình và chặn gỡ `ADMIN` cuối cùng (`409 ADMIN_LOCKOUT_PREVENTED`), khóa gỡ quyền của vai trò hệ thống `ADMIN` (`409 SYSTEM_ROLE_LOCKED`).
- **Chuỗi kiểm soát quyền 3 lớp:**
  1. Middleware `quyen:<ma_quyen>` ([CheckQuyen.php](../backend/app/Http/Middleware/CheckQuyen.php)) và `CheckVaiTro` đọc từ `danhSachMaVaiTroRbac()` / `danhSachMaQuyen()` (Redis Cache + memoize) → chặn `403` ngay ở cổng route; các route `GET` danh mục/lịch/cấu hình dùng chung mở cho mọi tài khoản đã đăng nhập.
  2. Policy + `Gate::before` (cho `ADMIN`) kiểm tra quyền sở hữu đối tượng, quyền hành động (`attendance.manage`, `grades.edit`), **Data Scope theo `khoa_id`** cho `TRUONG_KHOA`, và chặn fallthrough sang nhánh sinh viên (`LopHocPhanPolicy`, `DiemDanhPolicy`, `DiemPolicy`).
  3. Frontend đồng bộ `quyen`, `vai_tro_rbac`, `ten_vai_tro_rbac`, `pham_vi_khoa_ids` từ `/api/auth/login` và `/api/auth/me`; 19 màn hình Đào tạo & Học vụ kiểm tra trực tiếp `auth.coQuyen(...)`; Header & `/tai-khoan` hiển thị đúng `ten_vai_tro_rbac` và form hồ sơ theo `ho_so.loai`.
- **Nhật ký nghiệp vụ & Docker Staging (2026-12-25):**
  - `GET /api/logs` trả thêm `doi_tuong_ten` (batch-resolve `withTrashed()`, không N+1) và Việt hóa trạng thái; màn `/nhat-ky` bỏ `Mã #ID` và thay JSON thô bằng bảng so sánh 3 cột tiếng Việt.
  - `docker-compose.staging.yml` tách tiền tố `STAGING_*` cho biến DB/Redis để không bị file `.env` Aiven ở thư mục gốc ghi đè.

```mermaid
flowchart TD
  REQ["Request API / Đăng nhập"] --> SRC["Đọc user_role\n(fallback users.vai_tro nếu rỗng)"]
  SRC --> CACHE["Redis Cache (10 phút)\n+ Memoize theo Request"]
  CACHE --> PORTAL{"Cổng & Middleware\nCheckVaiTro / CheckQuyen"}
  PORTAL -->|Thiếu vai trò/quyền| DENY["403 FORBIDDEN /\nROLE_MISMATCH"]
  PORTAL -->|Đạt| POL["Policy & Data Scope\n(khoa_id / sở hữu lớp / quyền ghi)"]
  POL -->|Không hợp lệ| DENY
  POL -->|Hợp lệ| OK["Thực thi Service & Ghi Nhật ký\n(doi_tuong_ten tiếng Việt)"]
```

### 13.4. Kiến trúc Xếp lịch thi tự động 5.000 Sinh viên

Triển khai tại [XepLichThiTuDongService.php](../backend/app/Services/XepLichThiTuDongService.php) + khóa học kỳ tại `QuanLyLichThiService`:
1. **Khóa mức Học kỳ (`HocKy::lockForUpdate()`):** chặn hoàn toàn race condition khi 2 cán bộ khảo thí cùng xếp lịch 2 môn ở 2 phòng khác nhau tại cùng thời điểm.
2. **Nén Bitset (`625 bytes/môn` cho 5.000 SV):** dựng đồ thị xung đột bằng phép `Bitwise AND` trong RAM thay vì SQL `JOIN`.
3. **Tô màu đồ thị DSATUR + Best-Fit Decreasing:** đảm bảo ràng buộc cứng (**0 SV trùng giờ thi**, **0 phòng trùng ca**, **0 trùng buổi học**) và ràng buộc mềm (giảm thi 2 môn/ngày), tự tách nhiều phòng cùng ca nếu lớp đông vượt sức chứa phòng lớn nhất.
4. **Luồng `PREVIEW` → `APPLY`:** cho xem trước kết quả và thống kê trước khi ghi toàn bộ trong 1 transaction.
5. **Số đo thực tế:** Benchmark **5.000 SV × 120 môn** (30.000 đăng ký, 319 ca/phòng) đạt **120/120 môn**, **0 SV trùng giờ**, **0 phòng trùng** trong **67,64 ms**; API `PREVIEW` trên Staging kỳ `2026-2` đạt `200 OK` trong **46 ms** (36/36 môn).

### 13.5. Kiến trúc Đăng ký học phần chịu tải (Phase 3 hiện tại & định hướng Phase 4)

| Giai đoạn | Cơ chế chống vượt sĩ số & đọc danh sách | Năng lực & Số đo thực tế | Trạng thái |
|---|---|---|---|
| **Trước nâng cấp** | `php artisan serve` + `lockForUpdate()` suốt ~15 câu SQL + `COUNT(*)` | Bão hòa từ **5 req/s** (`p95 = 17,87 s`) | Đã thay thế |
| **Phase 3 (Hiện tại — 1A)** | Nginx + PHP-FPM 32 workers + **Redis Cache** (`X-Cache`) + cột `si_so_hien_tai` **Atomic Conditional Update** + Rate Limit tách theo `user('sanctum')` | Đo thực tế k6 `enroll-stress.js` trên Docker Staging (2026-12-18, cùng 1 IP ảo, 20 VU duyệt lớp + burst ĐKHP vào lớp 50 chỗ): **200 VU** → `409,09 req/s`, `browse p95 = 73,04 ms`, `enroll p95 = 1,07 s`, `HIT 99,55%`; **500 VU** → `332,35 req/s`, `enroll p95 = 1,77 s`, `HIT 98,62%`; **1.000 VU** → `347,15 req/s`, `50` HTTP `201`, `950` HTTP `409`, `0` lỗi `429`/`5xx`, `browse p95 = 127,77 ms`, `enroll p95 = 3,00 s`, `HIT 98,83%`, MySQL khớp tuyệt đối `si_so_hien_tai = 50` & `active_rows = 50` | **Đã hoàn thành & kiểm chứng 1.000 VU** |
| **Phase 4 (Định hướng — 1B)** | **Redis Lua Script** giữ slot nguyên tử trong RAM (`< 1 ms`, trả `202 Accepted`) + **Laravel Queue Worker** ghi MySQL bất đồng bộ & hoàn slot nếu trùng lịch | Mục tiêu **> 5.000 SV bấm cùng 1 giây**, `p(95) < 500 ms` | Chưa triển khai (mở rộng tương lai) |

### 13.6. Kiểm kê thành phần Backend thực tế (đo 2026-12-18)

| Thành phần | Số lượng | Thành phần mới bổ sung từ v1.0 → v2.0 |
|---|---:|---|
| **Controller API** | **27** | `ChuongTrinhDaoTaoController`, `PhanQuyenController`, `ThongBaoController` |
| **Service** | **23** | `CacheLopHocPhanService`, `QuanLyChuongTrinhService`, `QuanLyPhanQuyenService`, `ThongBaoService`, `XepLichThiTuDongService` |
| **Eloquent Model** | **26** | `ChuongTrinhDaoTao`, `ChuongTrinhMon`, `Role`, `Permission`, `UserRole` |
| **Policy** | **6** | Bổ sung `LichThiPolicy` (và cập nhật Data Scope theo Khoa trên `LopHocPhanPolicy`, `LichThiPolicy`) |
| **Middleware** | **5** | Bổ sung `CheckQuyen` (`quyen:...`) và kích hoạt `CheckTaiKhoanHoatDong` |
| **Migration** | **50** | Bổ sung CTĐT, thông báo, loại học phần, backfill ngày nhập điểm, 4 bảng RBAC, cột `si_so_hien_tai` |
| **Artisan Command (Load/Ops)** | **2** | `qllh:chuan-bi-tai-dkhp` (tạo/dọn fixture stress test k6), `qllh:dong-bo-si-so-lop` (đối soát `si_so_hien_tai`) |

### 13.7. Sơ đồ luồng triển khai thực tế (Cloud vs Docker Compose / VPS)

Dự án có **2 mô hình triển khai** với vai trò Nginx và Docker khác nhau rõ rệt:

#### Cách 1: Cloud tách rời (Production Free Tier — Cloudflare Workers + Render)

FE và BE nằm ở **2 nền tảng/tên miền khác nhau**. **Không có Nginx ở FE**; trình duyệt gọi thẳng URL Backend trên Render (cần cấu hình `CORS_ALLOWED_ORIGINS` ở BE và `environment.apiBaseUrl` ở FE).

```mermaid
flowchart LR
  B["Trình duyệt người dùng"] -->|"Tải HTML, JS, CSS (SPA tĩnh)"| CF["Cloudflare Workers (FE)\nclassroom-hub.nhom4.workers.dev"]
  B -->|"Gọi thẳng /api/* (CORS)\nhttps://qllh-backend.onrender.com"| R["Render (HTTPS)\nDocker runtime (backend/Dockerfile)"]
  subgraph BE_CLOUD["Container Backend trên Render"]
    NB1["Nginx thứ 2 (Backend)\nnginx.conf.template"] -->|"fastcgi_pass 127.0.0.1:9000"| PHP1["PHP-FPM 32 workers\nLaravel 13 + OPcache"]
  end
  R --> NB1
  PHP1 -->|"PDO TLS :26257"| AIVEN[("Aiven MySQL 8.4")]
  PHP1 -->|"phpredis TLS DB 0"| UPSTASH[("Upstash Redis")]
  PHP1 -.->|"HTTPS (tùy chọn)"| CLD1["Cloudinary"]
```

- **Vì sao cách 1 vẫn cần Docker cho Backend?** Render không có sẵn runtime PHP native, nên bắt buộc dùng `runtime: docker` ([render.yaml](../render.yaml)) để đóng gói trọn bộ `php:8.4-fpm-alpine`, Composer, extension (`pdo_mysql`, `redis`, `opcache`, `gd`, `zip`, `mbstring`, `pcntl`, `bcmath`), Nginx và PHP-FPM từ [backend/Dockerfile](../backend/Dockerfile) — đồng nhất môi trường với máy local/staging.

#### Cách 2: Docker Compose trọn gói (Staging Local / VPS)

Cả **4 thành phần** chạy chung **1 mạng nội bộ Docker** ([docker-compose.staging.yml](../docker-compose.staging.yml)). Lúc này **Nginx ở FE** đóng vai trò **Reverse Proxy** chuyển `/api/*` sang `http://backend:8000`, nên FE chỉ gọi đường dẫn tương đối `/api/*` và **không cần CORS**.

```mermaid
flowchart LR
  B["Trình duyệt người dùng"] -->|"HTTP :4200 (Staging)\nhoặc HTTPS :443 (VPS)"| NF["Nginx thứ 1 (Frontend)\nfrontend/nginx.conf"]
  subgraph DOCKER_NET["Mạng nội bộ Docker Compose"]
    NF -->|"File tĩnh .html, .js, .css\nSPA fallback -> index.html"| DIST["Thư mục build Angular"]
    NF -->|"Reverse Proxy /api/*\nhttp://backend:8000"| NB2["Nginx thứ 2 (Backend)\nnginx.conf.template"]
    NB2 -->|"fastcgi_pass 127.0.0.1:9000"| PHP2["PHP-FPM 32 workers\nLaravel 13 + OPcache"]
    PHP2 -->|"TCP :3306"| MYSQL2[("MySQL 8.4\n(mysql_staging_data)")]
    PHP2 -->|"TCP :6379"| REDIS2[("Redis 7")]
  end
```

- **Lưu ý cổng `8000:8000` khi lên VPS:** Ở staging local có mở `ports: "8000:8000"` để tiện test/debug API trực tiếp (vd Postman). Khi triển khai lên **VPS production**, nên **bỏ map cổng `8000` (cũng như MySQL `3307` và Redis `6379`) ra ngoài Internet** — chỉ mở cổng `80`/`443` ở cửa trước Nginx; bên trong mạng Docker, Nginx FE vẫn gọi được `http://backend:8000` bình thường.

#### Bảng so sánh nhanh 2 mô hình

| Tiêu chí | Cách 1: Cloud tách rời (Render + Workers) | Cách 2: Docker Compose (Staging / VPS) |
|---|---|---|
| **Phục vụ file tĩnh FE** | Cloudflare Workers (`wrangler.jsonc`) | Container Nginx Frontend (`frontend/nginx.conf`) |
| **Reverse Proxy `/api/*`** | Không có (FE gọi thẳng URL Render) | Nginx FE chuyển tiếp `/api/*` → `http://backend:8000` |
| **Nginx Backend + PHP-FPM** | Có (trong container Docker trên Render) | Có (trong container `backend`) |
| **Cấu hình CORS** | Bắt buộc (`CORS_ALLOWED_ORIGINS`) | Không cần (cùng origin với trình duyệt) |
| **Phạm vi dùng Docker** | Chỉ đóng gói **Backend** | Đóng gói cả **4 service** (FE, BE, MySQL, Redis) |
| **Database & Redis** | Aiven MySQL (TLS) + Upstash Redis (TLS, DB `0`) | Container MySQL 8.4 + Redis 7 trong mạng Docker |
| **Cập nhật code** | Push Git tự deploy (`autoDeploy: true`) | Build lại service đổi (`docker compose up -d --build <service>`) |

---


