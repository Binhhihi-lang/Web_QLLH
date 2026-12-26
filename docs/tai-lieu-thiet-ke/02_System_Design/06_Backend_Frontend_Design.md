# 06 — THIẾT KẾ KIẾN TRÚC ĐỊNH HƯỚNG BACKEND & FRONTEND

**Dự án:** Hệ thống Quản lý Lớp học Đại học (QLLH)  
**Mục đích tài liệu:** Xác lập kiến trúc định hướng (Architectural Blueprint), nguyên tắc phân tầng, cấu trúc tổ chức mã nguồn và quy chuẩn phối hợp giữa Backend (Laravel) và Frontend (Angular) trước khi triển khai lập trình.

---

## Chương 1. Kiến trúc tổng thể

### 1.1. Kiến trúc Client – Server (Decoupled SPA & Headless REST API)

Hệ thống QLLH được định hướng xây dựng theo kiến trúc **Client – Server tách biệt hoàn toàn (Decoupled Architecture)**, chia làm hai khối độc lập về mã nguồn, vòng đời biên dịch và môi trường thực thi:

```
┌────────────────────────────────────────┐           ┌────────────────────────────────────────┐           ┌────────────────────────┐
│            CLIENT TIER                 │           │           APPLICATION TIER             │           │       DATA TIER        │
│    Trình duyệt (Angular SPA)           │  HTTPS /  │      Máy chủ Web (Laravel API)         │   PDO /   │   Hệ quản trị CSDL     │
│ ────────────────────────────────────── │   JSON    │ ────────────────────────────────────── │    SQL    │      (MySQL 8.4)       │
│ • Hiển thị giao diện (Presentation)    │ ────────► │ • Xác thực & Phân quyền (Auth/RBAC)    │ ────────► │ • Lưu trữ quan hệ      │
│ • Quản lý trạng thái màn hình (Signals)│ ◄──────── │ • Kiểm tra hợp lệ dữ liệu (Validation) │ ◄──────── │ • Ràng buộc khóa ngoại │
│ • Điều hướng phía trình duyệt (Router) │  RESTful  │ • Xử lý quy tắc nghiệp vụ (Services)   │   ACID    │ • Giao dịch nguyên tử  │
└────────────────────────────────────────┘           └────────────────────────────────────────┘           └────────────────────────┘
```

- **Định hướng thiết kế:**
  - **Không trộn lẫn giao diện vào Backend:** Máy chủ Laravel hoạt động ở chế độ *Headless API* (không kết xuất HTML/Blade), chỉ tiếp nhận yêu cầu, thực thi nghiệp vụ và trả dữ liệu JSON.
  - **Không đặt logic nghiệp vụ cốt lõi ở Frontend:** Ứng dụng Angular SPA tập trung vào trải nghiệm tương tác, hiển thị dữ liệu và kiểm tra sơ bộ biểu mẫu; mọi quyết định nghiệp vụ (kiểm tra trùng lịch, sĩ số, quy đổi điểm, phân quyền dữ liệu) đều phải được thẩm định và quyết định tại Backend.

### 1.2. Giao tiếp Angular – Laravel qua REST API

Hai khối Frontend và Backend giao tiếp duy nhất thông qua giao thức **HTTP/HTTPS** theo chuẩn kiến trúc **RESTful API**:

1. **Tính phi trạng thái (Stateless Communication):** Máy chủ không lưu phiên làm việc (`Session`) trong bộ nhớ RAM giữa các lần gọi. Mỗi yêu cầu từ Angular gửi lên đều phải tự mang theo thông tin định danh thông qua `Authorization: Bearer <token>`.
2. **Định danh tài nguyên bằng danh từ và phương thức chuẩn HTTP:**
   - `GET`: Truy vấn danh sách hoặc chi tiết tài nguyên.
   - `POST`: Khởi tạo tài nguyên mới hoặc kích hoạt một hành động nghiệp vụ (như đăng nhập, chốt điểm, mở lớp).
   - `PUT / PATCH`: Cập nhật toàn phần hoặc một phần trạng thái tài nguyên.
   - `DELETE`: Xóa tài nguyên (ưu tiên cơ chế xóa mềm `Soft Delete` đối với dữ liệu danh mục và học vụ).
3. **Định dạng trao đổi thống nhất:** Toàn bộ dữ liệu gửi đi và trả về đều sử dụng định dạng `application/json` (ngoại trừ luồng tải tệp tin đa phương tiện dùng `multipart/form-data`) và tuân thủ một khung phong bì JSON (JSON Envelope) cố định.

### 1.3. Công nghệ sử dụng

| Tầng hệ thống | Công nghệ lựa chọn | Lý do lựa chọn theo định hướng kiến trúc |
|---|---|---|
| **Frontend (Client Tier)** | **Angular 22 (Standalone + Signals)**, TypeScript, Angular Material 22, TailwindCSS 3 | Nạp trễ theo tuyến đường (Lazy Loading), quản lý trạng thái bằng Signals, directive `*appCoQuyen`; triển khai Cloudflare Workers (Prod) / Nginx (Staging). |
| **Reverse Proxy & Runtime** | **Nginx + PHP-FPM 32 workers + PHP 8.4 OPcache** | Phân tải song song 32 worker PHP, nén gzip, giữ bytecode trong RAM — thay thế hoàn toàn `php artisan serve` đơn luồng. |
| **Backend (Application Tier)** | **Laravel 13**, Eloquent ORM, Laravel Sanctum, **RBAC (`CheckQuyen`) + Policy Data Scope** | Đường ống Middleware (Rate Limit 2 lớp → Auth → RBAC), FormRequest Validation, Policy theo sở hữu & `khoa_id`, Service Transaction. |
| **Bộ nhớ đệm (Cache Tier)** | **Redis 7 (Staging) / Upstash Redis TLS (Prod)** qua `phpredis` | Cache danh sách lớp mở (`X-Cache: HIT/MISS`, 8s), metadata buổi học/CTĐT (60s), tập quyền RBAC (10 phút), có cơ chế fallback an toàn về DB. |
| **Cơ sở dữ liệu (Data Tier)** | **MySQL 8.4 (InnoDB · UTF8mb4)** | Toàn vẹn quan hệ (Foreign Keys), giao dịch ACID, **Atomic Conditional Update** trên `lop_hoc_phan.si_so_hien_tai` chống overbooking, khóa học kỳ khi xếp lịch thi. |
| **Lưu trữ đa phương tiện** | **Cloudinary Cloud Storage** | Tách biệt lưu trữ tệp ảnh tĩnh khỏi máy chủ ứng dụng, hỗ trợ nén và phân phối qua CDN. |

---

## Chương 2. Thiết kế Backend – Laravel

### 2.1. Kiến trúc phân tầng: Middleware → FormRequest → Controller → Service → Model

Để tránh tình trạng mã nguồn phình to tại Controller (*Fat Controller*) hoặc nhồi nhét quy tắc nghiệp vụ vào lớp dữ liệu (*Fat Model*), Backend được định hướng theo **Kiến trúc Phân tầng hướng Dịch vụ (Service-Oriented Layered Architecture)** gồm 5 tầng tuần tự:

| Tầng | Thành phần | Trách nhiệm được phép | Điều cấm trong thiết kế |
|---|---|---|---|
| **1. Middleware** | `Http/Middleware` | Kiểm tra xác thực Token, ngôn ngữ, trạng thái bắt buộc đổi mật khẩu và phân quyền theo vai trò ở mức đường dẫn. | Không xử lý logic nghiệp vụ hoặc biến đổi dữ liệu đầu ra của từng chức năng. |
| **2. FormRequest** | `Http/Requests` | Khai báo quy tắc kiểm tra dữ liệu đầu vào (`rules`), thông điệp lỗi tiếng Việt (`messages`) và ràng buộc chéo giữa các trường. | Không thực hiện ghi dữ liệu xuống CSDL trong tầng kiểm tra. |
| **3. Controller** | `Http/Controllers/Api` | **Controller mỏng (Thin Controller):** Nhận dữ liệu hợp lệ từ FormRequest, gọi Policy kiểm quyền, gọi Service xử lý và trả về JSON qua Resource. | Cấm viết truy vấn SQL/Eloquent phức tạp, công thức tính toán hoặc mở Transaction trực tiếp trong Controller. |
| **4. Service** | `Services` | **Tầng nghiệp vụ trung tâm:** Thực thi quy tắc nghiệp vụ (Business Rules), điều phối giao dịch `DB::transaction`, gọi nhiều Model, ghi nhật ký và phát thông báo. | Không phụ thuộc trực tiếp vào đối tượng giao diện HTTP (`JsonResponse`). |
| **5. Model** | `Models` | Định nghĩa ánh xạ bảng CSDL, danh sách cột cho phép gán (`$fillable`), ép kiểu (`casts`), mối quan hệ (`Relationships`) và phạm vi truy vấn (`Scopes`). | Không gọi ngược lên tầng Service hoặc Controller. |

### 2.2. Sơ đồ luồng xử lý Request tại Backend

Mọi yêu cầu API khi đi vào hệ thống Backend đều tuân theo luồng xử lý một chiều như sau:

```mermaid
flowchart LR
    REQ["HTTP Request\n(JSON + Bearer Token)"] --> MW["1. Middleware\n(Sanctum & CheckQuyen RBAC)"]
    MW -->|Hợp lệ| FR["2. FormRequest\n(Kiểm tra dữ liệu)"]
    FR -->|Dữ liệu sạch| CTRL["3. Controller\n(Điều phối & Policy Data Scope)"]
    CTRL -->|Ủy quyền| SVC["4. Service\n(Nghiệp vụ, Cache & Transaction)"]
    SVC -->|Truy vấn / Lưu| MDL["5. Eloquent Model\n(MySQL / Redis Cache)"]
    MDL --> SVC
    SVC --> CTRL
    CTRL --> RES["6. API Resource\n(JSON Envelope)"]
```

### 2.3. Cấu trúc thư mục Backend định hướng

Cấu trúc thư mục trong `backend/app/` được tổ chức ánh xạ trực tiếp với các tầng kiến trúc đã xác lập:

```
backend/
├── app/
│   ├── Exceptions/          # Định nghĩa lớp ngoại lệ nghiệp vụ dùng chung (LoiNghiepVu)
│   ├── Http/
│   │   ├── Controllers/Api/ # Các lớp REST Controller mỏng chia theo từng tài nguyên nghiệp vụ
│   │   ├── Middleware/      # Các chốt chặn kiểm tra Token, vai trò (RBAC) và trạng thái tài khoản
│   │   ├── Requests/        # Các lớp FormRequest kiểm tra hợp lệ dữ liệu đầu vào theo phân hệ
│   │   └── Resources/       # Các lớp JsonResource chuẩn hóa dữ liệu Model trước khi trả về Frontend
│   ├── Models/              # Các lớp Eloquent Model đại diện cho các bảng trong CSDL
│   ├── Notifications/       # Định nghĩa cấu trúc thông báo lưu trữ trong hệ thống
│   ├── Policies/            # Các lớp Policy kiểm tra quyền thao tác trên từng bản ghi cụ thể
│   ├── Providers/           # Đăng ký cấu hình dịch vụ và quy tắc phân quyền toàn cục (Gate)
│   └── Services/            # Các lớp Service chứa toàn bộ thuật toán nghiệp vụ và DB Transaction
├── bootstrap/
│   └── app.php              # Điểm đăng ký Routing, Middleware alias và bộ bắt Exception tập trung
├── database/
│   ├── migrations/          # Quản lý phiên bản lược đồ CSDL (Bảng, Cột, Khóa ngoại, Chỉ mục)
│   └── seeders/             # Khởi tạo dữ liệu danh mục nền tảng và tài khoản mặc định
└── routes/
    └── api.php              # Khai báo toàn bộ các tuyến đường REST API của hệ thống
```

### 2.4. Authentication và Authorization (Sanctum, RBAC, Policy)

Hệ thống bảo mật Backend được thiết kế theo cơ chế **Xác thực Token kết hợp Phân quyền 2 lớp**:

1. **Authentication (Xác thực bằng Laravel Sanctum):**
   - Khi người dùng đăng nhập thành công theo đúng cổng vai trò, hệ thống sinh một **Personal Access Token** có thời hạn và trả về cho Frontend.
   - Các yêu cầu tiếp theo được Middleware `auth:sanctum` xác thực thông qua bảng `personal_access_tokens`.
2. **Authorization Lớp 1 — RBAC động & Single Source of Truth (`user_role`):**
   - Sử dụng 4 bảng RBAC (`roles`, `permissions`, `role_permission`, `user_role` kèm cột `khoa_id` nullable). `user_role` là nguồn chân lý duy nhất (chỉ fallback sang `users.vai_tro` khi chưa có bản ghi `user_role`).
   - Route API dùng Middleware `CheckQuyen` (`quyen:<ma_quyen>`) đọc từ Redis Cache + memoize theo request; khi Admin đổi vai trò user hoặc sửa quyền của Role, hệ thống xóa cache và **thu hồi toàn bộ Sanctum token** của tài khoản bị ảnh hưởng (trừ Admin đang thao tác).
3. **Authorization Lớp 2 — Phân quyền sở hữu & Data Scope theo Khoa (Policy):**
   - Giải quyết kiểm soát dữ liệu ngang hàng: `TRUONG_KHOA` chỉ xem được dữ liệu trong `pham_vi_khoa_ids`; Giảng viên chỉ thao tác lớp mình phụ trách khi có đúng quyền (`attendance.manage`, `grades.edit`, `grades.lock`); Sinh viên chỉ xem dữ liệu của chính mình.
   - `LopHocPhanPolicy`, `DiemDanhPolicy`, `DiemPolicy` kiểm tra rõ vai trò & quyền (không để fallthrough sang nhánh sinh viên); `ADMIN` được cấp quyền ưu tiên qua `Gate::before`.
   - Phía Angular, 19 màn hình Đào tạo & Học vụ kiểm tra trực tiếp `auth.coQuyen(...)`, Header & trang `/tai-khoan` hiển thị `ten_vai_tro_rbac` theo vai trò RBAC hiện tại.

### 2.5. Xử lý nghiệp vụ và Database Transaction

Tầng `Service` tuân thủ 3 nguyên tắc đảm bảo an toàn dữ liệu trong môi trường đa người dùng:

1. **Giao dịch nguyên tử (`DB::transaction`):** Mọi thao tác nghiệp vụ có ghi dữ liệu vào từ 2 bảng trở lên (như tạo tài khoản kèm hồ sơ, mở lớp hàng loạt, đăng ký học phần, chốt điểm kèm lưu lịch sử) bắt buộc bọc trong khối Transaction để đảm bảo tính toàn vẹn (thành công toàn bộ hoặc hủy bỏ toàn bộ).
2. **Chống tranh chấp tài nguyên (Atomic Conditional Update & Khóa học kỳ):**
   - **Đăng ký học phần (Phase 3):** dùng cột `lop_hoc_phan.si_so_hien_tai` kết hợp **Atomic Conditional Update** (`UPDATE ... SET si_so_hien_tai = si_so_hien_tai + 1 WHERE id = ? AND si_so_hien_tai < si_so_toi_da`) giúp giữ khóa `< 2 ms`, kết hợp **Redis Cache** (`CacheLopHocPhanService`) giảm tải đọc danh sách lớp.
   - **Xếp lịch thi tự động 5.000 SV:** khóa mức Học kỳ (`HocKy::lockForUpdate()`) kết hợp thuật toán **Bitset + DSATUR + Best-Fit Decreasing** (`XepLichThiTuDongService`) chạy trong 1 transaction.
3. **Kiểm toán và Xóa mềm (`Audit Log & Soft Deletes`):** Dữ liệu quan trọng khi bị xóa chỉ đánh dấu thời điểm xóa (`deleted_at`) để có thể khôi phục từ Thùng rác; các thao tác nhạy cảm đều được Service ghi vết trạng thái cũ/mới vào bảng nhật ký hệ thống.

### 2.6. Chuẩn hóa API Response và Exception

- **Chuẩn hóa phản hồi:** Controller không trả dữ liệu thô từ bảng CSDL mà biến đổi qua lớp `API Resource` và bọc trong phong bì JSON thống nhất (`success`, `message`, `data`, `meta`).
- **Tập trung hóa xử lý ngoại lệ:** Khi phát hiện vi phạm quy tắc nghiệp vụ (ví dụ: học kỳ đã đóng, lớp đã đầy, trùng lịch học, quá thời hạn điểm danh, điểm đã khóa), tầng Service chủ động ném ngoại lệ nghiệp vụ **`LoiNghiepVu`** kèm mã lỗi định danh (`ma_loi`) và mã trạng thái HTTP (`409 Conflict` / `400 Bad Request` / `403 Forbidden`). Bộ xử lý ngoại lệ trung tâm tại `bootstrap/app.php` sẽ tự động bắt và định dạng thành JSON lỗi chuẩn trả về cho Frontend.

### 2.7. Hiệu năng, chịu tải & hạ tầng (cập nhật v2.0 — 2026-12-18)

- **Nâng cấp hạ tầng runtime:** Đã thay `php artisan serve` bằng **Nginx + PHP-FPM 32 workers + OPcache + `phpredis`** trong `backend/Dockerfile` và `docker-compose.staging.yml`; Production triển khai trên **Cloudflare Workers (FE) + Render Docker (BE) + Aiven MySQL 8.4 + Upstash Redis (TLS, `REDIS_CACHE_DB=0`)**.
- **Số đo chịu tải ĐKHP (Phase 3):** k6 `tools/load-test/enroll-stress.js` trên Docker Staging (200 VU ĐKHP đồng thời vào lớp 50 chỗ + 20 VU duyệt lớp): đạt **314,79 req/s**, đúng **50** HTTP `201` + **150** HTTP `409`, **0** lỗi `5xx`/deadlock, `X-Cache: HIT` **98,9%**, `browse p(95) = 92,66 ms`.
- **Số đo Xếp lịch thi tự động:** Benchmark **5.000 SV × 120 môn** đạt **120/120 môn**, **0** SV trùng giờ, **0** phòng trùng trong **67,64 ms**.
- **Rate limit:** Đã bật limiter toàn cục `api` (`120 req/phút` theo `user('sanctum')?->id` hoặc IP) và limiter `dang-nhap` 2 lớp (tài khoản `5/phút` prod + trần IP `100/phút` prod).
- **Seed local:** `php artisan migrate:fresh --seed` cần `php -d memory_limit=512M`. Xem chi tiết kiến trúc v2.0 và số đo đầy đủ tại [09-kien-truc-he-thong.md](../../09-kien-truc-he-thong.md).

---

## Chương 3. Thiết kế Frontend – Angular

### 3.1. Kiến trúc Feature-based (Modular Single Page Application)

Frontend được định hướng xây dựng theo kiến trúc **Phân tách theo Phân hệ Nghiệp vụ (Feature-based Architecture)** kết hợp **Standalone Components**:

- Thay vì gom toàn bộ các màn hình vào một khối duy nhất, ứng dụng được chia nhỏ thành các phân hệ nghiệp vụ độc lập (Xác thực, Dashboard, Đào tạo, Học vụ, Thông báo, Hệ thống).
- Mỗi phân hệ được nạp trễ (**Lazy Loading**) thông qua bộ định tuyến: trình duyệt chỉ tải mã nguồn của phân hệ nào khi người dùng thực sự truy cập vào phân hệ đó, giúp tối ưu tốc độ khởi động ứng dụng.

### 3.2. Cấu trúc 3 khối: Core, Shared, Features

Để đảm bảo tính đóng gói và khả năng tái sử dụng, mã nguồn Frontend được chia thành 3 khối kiến trúc với chiều phụ thuộc một chiều nghiêm ngặt (`Features ──► Shared ──► Core`):

```
┌──────────────────────────────────────────────────────────────────────┐
│                         FEATURES (Các phân hệ)                       │
│    Các màn hình nghiệp vụ cụ thể (Đào tạo, Học vụ, Hệ thống...)      │
└──────────────────┬────────────────────────────────┬──────────────────┘
                   │ Sử dụng UI chung               │ Gọi hạ tầng & API
                   ▼                                ▼
┌──────────────────────────────────┐ ┌─────────────────────────────────┐
│      SHARED (Dùng chung)         │ │        CORE (Hạ tầng lõi)       │
│ • UI Components (Button, Table,  │ │ • AuthService, Guards           │
│   Dropdown tìm kiếm, Pagination) │ │ • HTTP Interceptors             │
│ • Pipes định dạng hiển thị       │ │ • MainLayout, Models, Services  │
└──────────────────────────────────┘ └─────────────────────────────────┘
```

1. **Khối `Core` (Hạ tầng đơn bản - Singleton Infrastructure):** Chứa các thành phần chỉ khởi tạo một lần duy nhất trong suốt vòng đời ứng dụng (`providedIn: 'root'`), bao gồm quản lý phiên đăng nhập, các dịch vụ gọi API (`HTTP Services`), khung bố cục trang (`MainLayout`), các mô hình kiểu dữ liệu (`TypeScript Interfaces`), `Guards` và `Interceptors`.
2. **Khối `Shared` (Thư viện giao diện tái sử dụng):** Chứa các thành phần UI thuần hiển thị (*Presentational Components* như bảng dữ liệu, nút bấm, hộp thoại xác nhận, thanh phân trang, ô chọn có tìm kiếm, bộ chọn ảnh đại diện) và các `Pipes` định dạng. Khối `Shared` hoàn toàn không chứa trạng thái nghiệp vụ của riêng màn hình nào.
3. **Khối `Features` (Các màn hình nghiệp vụ):** Chứa các trang chức năng (*Smart/Container Components*), kết hợp các dịch vụ từ `Core` và các thành phần giao diện từ `Shared` để phục vụ từng bài toán nghiệp vụ cụ thể.

### 3.3. Thiết kế Component và Service

- **Nguyên tắc phân tách Component và Service:**
  - **Component (Tầng hiển thị):** Chỉ đảm nhận việc liên kết dữ liệu lên giao diện HTML (Template Binding), lắng nghe thao tác của người dùng (click, nhập liệu, lọc, chuyển trang) và quản lý trạng thái hiển thị cục bộ.
  - **Service (Tầng giao tiếp dữ liệu):** Đóng gói toàn bộ các lời gọi `HttpClient` tới các endpoint REST API tương ứng của Backend. Component không gọi trực tiếp đường dẫn URL thô mà luôn thông qua phương thức có kiểu dữ liệu rõ ràng của Service.

### 3.4. Routing, Guard và Interceptor

1. **Routing (Định tuyến phân cấp & Nạp trễ):**
   - Bảng định tuyến gốc (`app.routes.ts`) tách biệt nhóm đường dẫn công khai (các cổng đăng nhập theo vai trò) và nhóm đường dẫn nội bộ đặt bên trong khung `MainLayout`.
   - Các phân hệ lớn được tách thành các tệp định tuyến con (`dao-tao.routes.ts`, `hoc-vu.routes.ts`, `he-thong.routes.ts`) và nạp trễ qua `loadChildren` / `loadComponent`.
2. **Route Guards (Chốt chặn bảo vệ tuyến đường phía Client):**
   - `authGuard`: Kiểm tra trạng thái đăng nhập trước khi cho phép vào trang nội bộ.
   - `guestGuard`: Chuyển hướng người dùng đã đăng nhập khỏi màn hình đăng nhập.
   - `mustChangePasswordGuard`: Bắt buộc người dùng hoàn tất đổi mật khẩu lần đầu trước khi sử dụng hệ thống.
   - `roleGuard`: Kiểm tra vai trò của tài khoản có nằm trong danh sách `roles` được phép truy cập tuyến đường đó hay không.
3. **HTTP Interceptors (Đánh chặn yêu cầu/phản hồi HTTP):**
   - Tự động đính kèm `Authorization: Bearer <token>` vào mọi yêu cầu gửi tới Backend.
   - Đánh chặn tập trung các phản hồi lỗi toàn cục (như `401 Unauthorized` khi hết hạn phiên để tự động đăng xuất và điều hướng về trang đăng nhập).

### 3.5. Quản lý trạng thái bằng Signals

Hệ thống Frontend định hướng sử dụng **Angular Signals** làm cơ chế quản lý trạng thái phản ứng chính thay cho cách tiếp cận biến thường kết hợp kiểm tra toàn cây DOM:

- **`signal()` (Trạng thái gốc):** Khai báo các biến trạng thái có khả năng phát tín hiệu khi thay đổi (như `danhSachBanGhi`, `dangTai`, `boLocHienTai`, `trangHienTai`, `thongBaoLoi`).
- **`computed()` (Trạng thái dẫn xuất tự động):** Tính toán các giá trị phụ thuộc từ một hoặc nhiều `signal` gốc (ví dụ: tổng số mục được chọn, trạng thái bật/tắt nút thao tác theo điều kiện quyền và trạng thái học kỳ). Giá trị `computed` được tự động ghi nhớ đệm (memoized) và chỉ tính lại khi `signal` nguồn thay đổi.
- **Luồng cập nhật một chiều:** `Người dùng thao tác ──► Gọi hàm trong Component ──► Gọi HTTP Service ──► Nhận JSON từ Backend ──► Cập nhật signal.set(...) ──► Giao diện tự động kết xuất lại đúng vùng DOM thay đổi`.

### 3.6. Cấu trúc thư mục Frontend định hướng

```
frontend/
├── public/
│   └── images/                  # Tài nguyên hình ảnh tĩnh của ứng dụng
├── src/
│   ├── _tokens.scss             # Hệ thống biến thiết kế (Design Tokens: màu sắc, khoảng cách, cỡ chữ, bo góc)
│   ├── styles.scss              # Phong cách giao diện toàn cục, cấu hình Material & TailwindCSS
│   ├── main.ts                  # Điểm khởi chạy ứng dụng Angular
│   └── app/
│       ├── app.config.ts        # Cấu hình Providers toàn cục (Router, HttpClient, Interceptors)
│       ├── app.routes.ts        # Bảng định tuyến gốc của ứng dụng
│       ├── core/                # [KHỐI 1: CORE] Hạ tầng đơn bản
│       │   ├── auth/            # AuthService, authInterceptor và các Route Guards
│       │   ├── layout/          # Khung bố cục chính (Header, Sidebar menu động, Vùng nội dung)
│       │   ├── models/          # Các kiểu dữ liệu TypeScript (Interfaces / Types) khớp hợp đồng API
│       │   ├── services/        # Các lớp HTTP Service giao tiếp với Backend theo miền nghiệp vụ
│       │   └── utils/           # Các hàm tiện ích xử lý chuỗi, chuẩn hóa tìm kiếm tiếng Việt
│       ├── shared/              # [KHỐI 2: SHARED] Thành phần giao diện tái sử dụng
│       │   ├── ui/              # Các Presentational UI Components (Button, Table, Modal, Pagination, Select...)
│       │   └── pipes/           # Các Pipes định dạng ngày tháng, tiền tệ, văn bản
│       ├── features/            # [KHỐI 3: FEATURES] Các phân hệ nghiệp vụ nạp trễ
│       │   ├── auth/            # Các màn hình Đăng nhập, Đổi mật khẩu, Hồ sơ cá nhân
│       │   ├── dashboard/       # Các màn hình Tổng quan theo từng vai trò (Admin, Giảng viên, Sinh viên)
│       │   ├── dao-tao/         # Các màn hình Quản lý danh mục đào tạo, nhân sự, chương trình đào tạo
│       │   ├── hoc-vu/          # Các màn hình Lớp học phần, Lịch học, Lịch thi, Đăng ký, Điểm danh, Điểm
│       │   ├── thong-bao/       # Màn hình Danh sách và chi tiết thông báo người dùng
│       │   └── he-thong/        # Các màn hình Quản trị tài khoản, Menu, Cấu hình, Thùng rác, Nhật ký
│       └── routes/              # Các tệp khai báo định tuyến con theo từng phân hệ
```

### 3.7. Thông báo trong ứng dụng & polling

- **Backend:** dùng Laravel Notification, `via()` chỉ trả `['database']` để sau này thêm broadcast không phải viết lại. Endpoint nhẹ `GET /api/notifications/unread-count` phục vụ polling.
- **Frontend:** `NotificationService` tách riêng; chu kỳ polling cấu hình được (mặc định **30 giây**); **dừng khi tab ẩn** (`document.visibilityState === 'hidden'`) và chạy lại khi tab hiện; hiện toast khi số chưa đọc **tăng** so với lần trước.
- Không dùng WebSocket; badge trên header và trang `/thong-bao` (phân trang tới 100 dòng) dùng chung nguồn dữ liệu.

### 3.8. Tiện ích dùng chung mới

- `shared/utils/bo-loc-url.ts`: giữ bộ lọc danh sách trên URL, dùng thống nhất cho các màn danh sách.
- `shared/utils/tong-tin-chi.ts`: tính tổng tín chỉ/tín chỉ tối thiểu ở FE khớp `App\Support\TongTinChiToiThieu`.
- `shared/ui/chon-tim-kiem.ts`, `search-input.ts`, `pagination`: bộ lọc tìm kiếm không dấu và phân trang dùng chung.

---

## Chương 4. Cơ chế phối hợp Backend – Frontend

### 4.1. Quy trình gửi và xử lý một HTTP Request (End-to-End Lifecycle)

Một thao tác của người dùng từ giao diện Angular xuống tới cơ sở dữ liệu MySQL và quay trở lại màn hình đi qua **8 bước phối hợp** giữa hai hệ thống:

```mermaid
sequenceDiagram
    autonumber
    actor User as Người dùng
    participant Comp as Angular Component (Signals)
    participant FeSvc as Angular HTTP Service
    participant Inter as HTTP Interceptor
    participant BeMw as Laravel Middleware & FormRequest
    participant Ctrl as Laravel Controller & Policy
    participant BeSvc as Laravel Business Service
    participant DB as MySQL Database

    User->>Comp: Thao tác trên giao diện (Lọc / Lưu biểu mẫu)
    Comp->>Comp: Bật trạng thái dangTai.set(true)
    Comp->>FeSvc: Gọi phương thức nghiệp vụ (truyền DTO / Params)
    FeSvc->>Inter: Phát yêu cầu qua HttpClient
    Inter->>BeMw: Đính kèm Header Authorization: Bearer token
    BeMw->>Ctrl: Xác thực Token, kiểm tra vai trò & validate dữ liệu
    Ctrl->>BeSvc: Kiểm tra Policy đạt -> Gọi Service xử lý
    BeSvc->>DB: Thực thi truy vấn / DB::transaction()
    DB-->>BeSvc: Trả kết quả bản ghi
    BeSvc-->>Ctrl: Trả đối tượng Model / dữ liệu nghiệp vụ
    Ctrl-->>Inter: Kết xuất JSON Envelope (HTTP 200/201 hoặc 4xx)
    Inter-->>FeSvc: Chuyển dữ liệu JSON (hoặc bắt lỗi 401 toàn cục)
    FeSvc-->>Comp: Trả kết quả qua Observable
    Comp->>Comp: Cập nhật signal dữ liệu & dangTai.set(false)
    Comp-->>User: Giao diện tự động cập nhật
```

### 4.2. Quy trình Authentication (Xác thực liên tầng)

1. **Bước 1 — Gửi thông tin đăng nhập theo cổng vai trò:** Người dùng truy cập cổng đăng nhập tương ứng (`/dang-nhap/sinh-vien`, `/dang-nhap/giang-vien` hoặc `/dang-nhap/admin`). Frontend gửi `email`, `password` kèm định danh cổng `vai_tro_cong` tới `POST /api/auth/login`.
2. **Bước 2 — Thẩm định tại Backend:** Laravel kiểm tra thông tin đăng nhập, kiểm tra trạng thái tài khoản đang hoạt động (`ACTIVE`) và đối chiếu vai trò thực tế của tài khoản với cổng đăng nhập. Nếu hợp lệ, Laravel Sanctum phát hành chuỗi `access_token` kèm thông tin hồ sơ người dùng và cờ `force_password_change`.
3. **Bước 3 — Lưu trữ phiên tại Frontend:** `AuthService` lưu `access_token` và thông tin người dùng vào bộ nhớ trình duyệt, đồng thời cập nhật `currentUser` Signal. Nếu `force_password_change = true`, `mustChangePasswordGuard` lập tức điều hướng người dùng sang trang đổi mật khẩu bắt buộc.
4. **Bước 4 — Duy trì và kết thúc phiên:** Mọi yêu cầu sau đó đều được `authInterceptor` tự động gắn Bearer Token. Khi người dùng xác nhận đăng xuất, Frontend gọi `POST /api/auth/logout` để Backend xóa Token hiện tại trong bảng `personal_access_tokens`, sau đó xóa bộ nhớ trình duyệt và quay về trang đăng nhập.

### 4.3. Quy trình Authorization (Phân quyền đồng bộ Frontend – Backend)

Để đảm bảo vừa mang lại trải nghiệm giao diện mượt mà vừa bảo mật tuyệt đối, quy trình phân quyền được phối hợp đồng bộ ở cả hai phía:

| Cấp độ kiểm soát | Phía Frontend (Angular) — *Mục đích: Trải nghiệm UI/UX* | Phía Backend (Laravel) — *Mục đích: Bảo mật & Toàn vẹn dữ liệu* |
|---|---|---|
| **1. Điều hướng Menu & Trang** | Tải danh sách menu theo vai trò từ API; dùng `roleGuard` ẩn và chặn điều hướng tới các màn hình không thuộc vai trò. | Middleware `vai.tro` chặn trực tiếp trên mọi API endpoint và trả lỗi `403 FORBIDDEN` nếu gọi trái vai trò. |
| **2. Thao tác trên Giao diện** | Dùng `computed()` Signal kiểm tra vai trò và trạng thái bản ghi để ẩn/khóa các nút thao tác không hợp lệ (ví dụ: ẩn nút Mở khóa điểm nếu không phải Admin). | Các lớp `Policy` (`Gate::authorize`) kiểm tra quyền sở hữu đối tượng trước khi cho phép Service thực thi. |
| **3. Ràng buộc Trạng thái Nghiệp vụ** | Hiển thị cảnh báo trực quan khi học kỳ đã đóng hoặc điểm đã chốt. | Tầng `Service` kiểm tra lại toàn bộ điều kiện trạng thái trong Transaction và ném `LoiNghiepVu` (`409 Conflict`) nếu vi phạm. |

### 4.4. Quy chuẩn Request và Response JSON (Hợp đồng giao tiếp chuẩn)

Để Frontend và Backend làm việc độc lập nhưng ráp nối chính xác, toàn bộ API trong hệ thống tuân thủ quy chuẩn dữ liệu JSON sau:

#### (1) Quy chuẩn Request từ Frontend gửi lên Backend
- **Headers chuẩn:**
  - `Accept: application/json`
  - `Content-Type: application/json` (hoặc `multipart/form-data` khi tải tệp)
  - `Authorization: Bearer <access_token>` (đối với các API yêu cầu xác thực)
- **Tham số truy vấn danh sách (Query Parameters):** Thống nhất tên tham số cho tìm kiếm và phân trang: `?search=<tu_khoa>&page=<so_trang>&per_page=<so_ban_ghi>`.

#### (2) Quy chuẩn Response thành công (`HTTP 200 OK` / `201 Created`)
- **Phản hồi đơn lẻ hoặc danh sách không phân trang:**
  ```json
  {
    "success": true,
    "message": "Thông điệp thông báo kết quả bằng tiếng Việt",
    "data": { ... }
  }
  ```
- **Phản hồi danh sách có phân trang:**
  ```json
  {
    "success": true,
    "message": "Lấy danh sách dữ liệu thành công.",
    "data": [ ... ],
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 120,
      "last_page": 8
    }
  }
  ```

#### (3) Quy chuẩn Response lỗi (`HTTP 400 / 401 / 403 / 404 / 409 / 422`)
Mọi phản hồi thất bại đều trả về cờ `success: false`, kèm mã lỗi định danh `ma_loi` (để Frontend có thể xử lý điều hướng hoặc hiển thị theo ngữ cảnh) và thông điệp `message` tiếng Việt:

```json
{
  "success": false,
  "ma_loi": "VALIDATION_ERROR | UNAUTHENTICATED | FORBIDDEN | ROLE_MISMATCH | SEMESTER_CLOSED | SECTION_FULL | ATTENDANCE_EDIT_EXPIRED | GRADE_LOCKED",
  "message": "Thông báo lỗi rõ ràng bằng tiếng Việt hiển thị cho người dùng.",
  "errors": {
    "ten_truong": [
      "Chi tiết lỗi kiểm tra dữ liệu của trường cụ thể (nếu là lỗi 422)."
    ]
  }
}
```
