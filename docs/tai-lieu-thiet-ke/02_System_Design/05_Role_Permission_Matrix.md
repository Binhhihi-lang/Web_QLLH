# 05 — MA TRẬN PHÂN QUYỀN & BẢO MẬT (ROLE & PERMISSION MATRIX)

**Hệ thống:** Quản lý Lớp học (QLLH) — Cập nhật v2.2 (2026-12-25)  
**Cơ chế:** Phân quyền đa tầng gồm **(1) Cổng đăng nhập hợp nhất `/dang-nhap`**, **(2) Middleware tuyến API (`throttle:api`, `auth:sanctum`, `tai.khoan.hoat.dong`, `doi.mat.khau`, `quyen:<ma_quyen>` / `vai.tro` đọc từ `user_role` Single Source of Truth)**, **(3) RBAC 4 bảng (`roles`, `permissions`, `role_permission`, `user_role`) + Redis Cache quyền/vai trò/khoa + Memoize theo request**, **(4) Laravel Policies (`LopHocPhanPolicy`, `DiemPolicy`, `DiemDanhPolicy`...) khóa chặt Data Scope theo `khoa_id` cho `TRUONG_KHOA` + `Gate::before`**, **(5) Thu hồi Sanctum token tức thì khi đổi vai trò/quyền (trừ Admin đang thao tác), khóa Học kỳ `CLOSED`, chặn leo thang quyền `SINH_VIEN`, chống tự khóa `ADMIN`**, và **(6) Frontend Route Guards (`authGuard`, `roleGuard`, `permissionGuard`, `vaiTroCanMatch`) + 19 màn hình kiểm tra trực tiếp `auth.coQuyen(...)` + hiển thị `ten_vai_tro_rbac` trên Header & `/tai-khoan`**.

---

## 1. Phân quyền Tuyến Frontend & 6 Vai trò RBAC

| Tuyến Frontend | Chức năng | `ADMIN` | `PHONG_DAO_TAO` | `PHONG_KHAO_THI` | `TRUONG_KHOA` | `GIANG_VIEN` | `SINH_VIEN` | Guard / Ghi chú |
|---|---|---|---|---|---|---|---|---|
| `/dang-nhap` | Cổng đăng nhập hợp nhất | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | `guestGuard` (URL cũ `/dang-nhap/*` redirect về đây) |
| `/doi-mat-khau`, `/tai-khoan`, `/thong-bao` | Tài khoản & Thông báo | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | `authGuard` |
| `/dashboard` | Dashboard theo vai trò | Admin | Admin | Admin | Admin (theo Khoa) | Teacher | Student | `vaiTroCanMatch` |
| `/phan-quyen` | Quản trị Vai trò & Ma trận quyền RBAC | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ | `permissionGuard('roles.manage')` |
| `/nguoi-dung`, `/menu`, `/cau-hinh`, `/thung-rac`, `/nhat-ky` | Quản trị Hệ thống | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ | `quyen` / `roleGuard(['ADMIN'])` |
| `/khoa`, `/nganh`, `/mon-hoc`, `/hoc-ky`, `/phong-hoc`, `/chuong-trinh-dao-tao` | Danh mục Đào tạo & CTĐT | ✓ | ✓ (CRUD) | Xem | Xem (theo Khoa) | Xem | Xem | RBAC `quyen` + Policy |
| `/lop-hoc-phan`, `/dang-ky` | Lớp học phần & Đăng ký hộ | ✓ | ✓ | Xem | Xem (Khoa mình) | Lớp dạy | Lớp mở / đã ĐK | `LopHocPhanPolicy` (Data Scope `khoa_id`) |
| `/phong-hoc` | Xem & Quản lý Phòng học | ✓ | ✓ (CRUD) | Xem (`exams.manage`) | ✗ | Xem (`attendance.manage`) | ✗ | `quyen:catalog.manage,attendance.manage,exams.manage` |
| `/lich-thi` | Xếp lịch thi thủ công & **Tự động 5.000 SV** | ✓ | Xem | ✓ (`exams.auto_schedule`, popup xác nhận Apply) | Xem (Khoa mình) | Xem | Lịch thi cá nhân | `LichThiPolicy` + `*appCoQuyen` + Toast lỗi góc trên phải |
| `/diem`, `/lop-hoc-phan/:id/diem` | Bảng điểm, Chốt & Mở khóa điểm | ✓ | Xem | ✓ (Chốt/Mở khóa) | Xem (Khoa mình) | Nhập/Chốt lớp dạy | ✗ | `DiemPolicy` + `LopHocPhanPolicy` |
| `/diem-danh` | Điểm danh buổi học | ✓ (Vượt hạn 7 ngày) | ✗ | ✗ | ✗ | ✓ (Lớp dạy, ≤7 ngày) | ✗ | `DiemDanhPolicy` |
| `/dang-ky-hoc-phan`, `/dang-ky-cua-toi`, `/diem-danh-cua-toi`, `/diem-cua-toi` | Nghiệp vụ Sinh viên | ✗ | ✗ | ✗ | ✗ | ✗ | ✓ | `roleGuard(['SINH_VIEN'])` |

---

## 2. Ma trận Phân quyền Tầng API & Laravel Policy

### 2.1. Tổng hợp Laravel Policies (`backend/app/Policies/`)

| Policy | Model áp dụng | `ADMIN` (`Gate::before`) | `GIANG_VIEN` | `SINH_VIEN` |
|---|---|---|---|---|
| **SinhVienPolicy** | `SinhVien` | Toàn quyền | `xemDanhSach`: ✓; `xem`: SV có ĐK `ACTIVE` vào lớp mình dạy | `xem`/`sua` (SĐT, địa chỉ): chỉ chính mình (`user_id`) |
| **LopHanhChinhPolicy** | `LopHanhChinh` | Toàn quyền | `xem` / `xemSinhVien`: lớp có SV đang học lớp HP mình dạy | Bị chặn ở route (`vai.tro`) |
| **LopHocPhanPolicy** | `LopHocPhan` | Toàn quyền (`moKhoaDiem` riêng cho ADMIN) | Xem, nhập điểm, chốt điểm lớp có `giang_vien_id === giangVien.id` | Xem thông tin chung / lịch |
| **DiemDanhPolicy** | `BuoiHoc` / `DiemDanh` | Toàn quyền (không giới hạn 7 ngày nếu kỳ mở) | Chỉ điểm danh lớp mình dạy & `ngay_hoc` trong vòng `so_ngay_sua_diem_danh` ngày | Bị chặn ghi |
| **DiemPolicy** | `Diem` / `LopHocPhan` | Nhập/chốt + **Mở khóa điểm** kèm `ly_do` | Nhập/chốt điểm lớp mình dạy khi chưa chốt & sau `ngay_bat_dau_nhap_diem` | Chỉ xem điểm của chính mình (`/me/grades`, `/me/gpa`) |
| **LichThiPolicy** | `LichThi` | `xemDanhSach`: ✓, `tao` / sửa / xóa: ✓ | `xemDanhSach`: ✓ | `xemDanhSach`: ✓ |

### 2.2. Ma trận Kiểm soát Quyền theo Trạng thái Học kỳ (`hoc_ky.trang_thai`)

| Nghiệp vụ | `UPCOMING` | `ONGOING` | `CLOSED` (Khóa cứng) |
|---|---|---|---|
| Tạo/sửa Lớp học phần, Mở lớp theo CTĐT | ✓ (ADMIN) | ✓ (ADMIN) | ✗ `409 SEMESTER_CLOSED` |
| Sửa cấu hình `quy_doi_diem` học kỳ | ✓ (ADMIN) | ✗ (Đã khóa khi bắt đầu) | ✗ `409 SEMESTER_CLOSED` |
| SV tự đăng ký / hủy học phần | Trong `[mo_dang_ky_luc, dong_dang_ky_luc]` | Trong khung giờ đăng ký (nếu còn mở) | ✗ `409 SEMESTER_CLOSED` |
| Admin đăng ký hộ / hủy hộ | ✓ (ADMIN) | ✓ (ADMIN) | ✗ `409 SEMESTER_CLOSED` |
| Xếp / Sửa / Hủy / Dạy bù buổi học | ✓ (ADMIN) | ✓ (ADMIN) | ✗ `409 SEMESTER_CLOSED` |
| Điểm danh (Giảng viên) | Theo ngày học | ✓ Trong `so_ngay_sua_diem_danh` (7 ngày); Quá hạn → `409 ATTENDANCE_EDIT_EXPIRED` | ✗ `409 SEMESTER_CLOSED` |
| Điểm danh (Admin) | ✓ (ADMIN) | ✓ Được sửa kể cả quá 7 ngày | ✗ `409 SEMESTER_CLOSED` |
| Nhập điểm & Chốt điểm | Sau `ngay_bat_dau_nhap_diem` | Sau `ngay_bat_dau_nhap_diem` & chưa chốt | ✗ `409 SEMESTER_CLOSED` |
| **Mở khóa điểm (`ADMIN`)** | ✓ (Nếu đã chốt) | ✓ (Bắt buộc nhập `ly_do`) | ✗ Bị ẩn trên UI & chặn `409 SEMESTER_CLOSED` |
| Xóa Học kỳ | ✓ (Nếu chưa có lớp HP) | ✗ | ✗ Bị chặn vĩnh viễn |

### 2.3. Quyền theo nghiệp vụ học phần mới (2026-12)

- **Nhập điểm `DO_AN` / `THUC_TAP`:** chỉ Giảng viên phụ trách lớp hoặc `ADMIN` (qua `Gate::before`) được nhập trực tiếp `diem_tong_ket`; `diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky` để `NULL`. Khi chốt điểm, hệ thống yêu cầu mọi đăng ký `ACTIVE` đã có `diem_tong_ket`. Việc phân loại do `mon_hoc.loai_hoc_phan` quyết định (`LY_THUYET`/`THUC_HANH`/`DO_AN`/`THUC_TAP`).
- **Cảnh báo cấm thi:** Sinh viên chỉ **xem** `duoc_du_thi`, `so_tiet_vang`, `so_tiet_vang_toi_da`, `ly_do_cam_thi`; không có quyền sửa điểm danh. Ngưỡng lấy từ `cau_hinh` khóa `diem.ty_le_vang_cam_thi` (mặc định 20%). Giảng viên/ADMIN xem cảnh báo nhưng **không bị khóa ô nhập điểm**.
- **Đăng ký học phần:** hệ thống chặn bằng `SUBJECT_IN_PROGRESS` (đang học cùng môn ở kỳ khác chưa có điểm), `SUBJECT_ALREADY_PASSED` (đã đạt môn hoặc đã hoàn thành CTĐT) và `UNRESOLVED_DEBT_FOR_THESIS` (còn nợ môn khi đăng ký Đồ án tốt nghiệp).
- **Học lại / học cải thiện:** Sinh viên được đăng ký học lại môn `KHONG_DAT` và học cải thiện môn đã `DAT` nhưng dưới `C`; bị chặn các môn đã đạt từ `C` trở lên.

---

## 3. Bảo mật Bổ sung

- **Token Lifecycle & Thu hồi phiên tức thì:** Sanctum Personal Access Token hết hạn sau **7 ngày**; đăng xuất (`POST /api/auth/logout`) xóa token hiện tại. Khi Admin đổi vai trò của một user (`PUT /api/rbac/users/{user}/roles`) hoặc sửa `permission_ids` của một Role (`PUT /api/rbac/roles/{role}`), hệ thống **xóa cache quyền và thu hồi toàn bộ Sanctum token** của các tài khoản bị ảnh hưởng (trừ chính Admin đang thao tác) để buộc đăng nhập lại đúng cổng và nhận menu/quyền mới ngay lập tức.
- **Rate Limiting:** limiter toàn cục `api` 120 request/phút theo `user('sanctum')?->id` (nếu đã xác thực Bearer token) hoặc IP (nếu chưa đăng nhập) để không chặn nhầm nhiều sinh viên dùng chung Wi-Fi/NAT trường; `POST /api/auth/login` dùng limiter `dang-nhap` 2 lớp: tài khoản (`5/phút` prod, `60/phút` non-prod) + trần IP (`100/phút` prod, `300/phút` non-prod).
- **Ẩn dữ liệu cấu hình:** `GET /api/settings` lọc chỉ trả các khóa `diem.*` cho `GIANG_VIEN` và `SINH_VIEN`; chỉ `ADMIN` đọc/sửa đầy đủ.
- **Menu Isolation (Single Source of Truth):** `MenuController` và FE `Sidebar` chỉ đọc từ `danhSachMaVaiTroRbac()` / `vai_tro_rbac` (chỉ fallback sang `users.vai_tro` khi tài khoản chưa có dòng nào trong `user_role`) kết hợp bản đồ `QUYEN_THEO_URL`. Khi gỡ `GIANG_VIEN` để chuyển sang `PHONG_DAO_TAO`, menu `/diem-danh` lập tức biến mất và quyền điểm danh/nhập điểm/chốt điểm bị thu hồi (`403`).
- **Quyền `catalog.manage`:** bao gồm quản lý danh mục đào tạo (Khoa, Ngành, Môn, CTĐT, Học kỳ, Phòng, **và Giảng viên**).
- **Sơ đồ luồng chuyển vai trò & thu hồi phiên (RBAC Single Source of Truth):**

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Quản trị viên
    actor User as Tài khoản bị đổi vai trò
    participant API as Laravel API (PhanQuyenController)
    participant Svc as QuanLyPhanQuyenService
    participant DB as MySQL (user_role / tokens)
    participant Redis as Redis Cache

    Admin->>API: PUT /api/rbac/users/{id}/roles (gỡ GIANG_VIEN, gán PHONG_DAO_TAO)
    API->>Svc: Kiểm tra biên (chống tự khóa / cấm SV)
    Svc->>DB: Ghi đè user_role (Single Source of Truth)
    Svc->>Redis: Xóa cache rbac:user:{id}:roles / permissions / khoa_ids
    Svc->>DB: Thu hồi toàn bộ personal_access_tokens (trừ Admin đang thao tác)
    Svc-->>Admin: 200 OK (vai_tro_rbac: ["PHONG_DAO_TAO"])
    User->>API: Request bằng token cũ
    API-->>User: 401 UNAUTHENTICATED (buộc đăng nhập lại)
    User->>API: POST /api/auth/login (cổng GIANG_VIEN)
    API-->>User: 403 ROLE_MISMATCH
    User->>API: POST /api/auth/login (cổng ADMIN)
    API-->>User: 200 OK (ten_vai_tro_rbac: ["Phòng Đào tạo"])
    User->>API: GET /api/menus?vi_tri=sidebar
    API-->>User: Menu Phòng Đào tạo (không còn /diem-danh)
```
- **RBAC Biên & Khóa an toàn (2026-12-20):**
  - Không thể gán vai trò quản trị/nghiệp vụ cho tài khoản `SINH_VIEN` (`422 STUDENT_ROLE_RESTRICTED`).
  - `TRUONG_KHOA` bắt buộc gắn `khoa_id` cụ thể (`422 FACULTY_SCOPE_REQUIRED`); vai trò toàn trường tự chuẩn hóa `khoa_id = null`.
  - Không thể lưu danh sách vai trò rỗng (`assignments = []` → `422`), không thể tự gỡ quyền `ADMIN`/`roles.manage` của chính mình, không thể gỡ `ADMIN` cuối cùng (`409 ADMIN_LOCKOUT_PREVENTED`), và không thể gỡ bớt quyền của vai trò hệ thống `ADMIN` (`409 SYSTEM_ROLE_LOCKED`).
- **Tài khoản mẫu (mật khẩu `password`):** `admin@example.com`, `daotao@example.com` (`PHONG_DAO_TAO`), `khaothi@example.com` (`PHONG_KHAO_THI`), `truongkhoa@example.com` (`TRUONG_KHOA` — Khoa CNTT), `giangvien@example.com`, `sinhvien@example.com`.
