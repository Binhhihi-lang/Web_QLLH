# 05 — MA TRẬN PHÂN QUYỀN & BẢO MẬT (ROLE & PERMISSION MATRIX)

**Hệ thống:** Quản lý Lớp học (QLLH) — Cập nhật v2.0 (2026-12-18)  
**Cơ chế:** Phân quyền đa tầng gồm **(1) Cổng đăng nhập hợp nhất `/dang-nhap`**, **(2) Middleware tuyến API (`throttle:api`, `auth:sanctum`, `tai.khoan.hoat.dong`, `doi.mat.khau`, `quyen:<ma_quyen>` / `vai.tro`)**, **(3) RBAC 4 bảng (`roles`, `permissions`, `role_permission`, `user_role`) + Redis Cache quyền**, **(4) Laravel Policies + Data Scope theo `khoa_id` + `Gate::before`**, **(5) Ràng buộc khóa Học kỳ `CLOSED`**, và **(6) Frontend Route Guards (`authGuard`, `roleGuard`, `permissionGuard`, `mustChangePasswordGuard`, `guestGuard`) + directive `*appCoQuyen`**.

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
| `/lich-thi` | Xếp lịch thi thủ công & **Tự động 5.000 SV** | ✓ | Xem | ✓ (`exams.auto_schedule`) | Xem (Khoa mình) | Xem | Lịch thi cá nhân | `LichThiPolicy` + `*appCoQuyen` |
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

- **Token Lifecycle:** Sanctum Personal Access Token hết hạn sau **7 ngày**; đăng xuất (`POST /api/auth/logout`) xóa token hiện tại khỏi `personal_access_tokens`.
- **Rate Limiting:** limiter toàn cục `api` 120 request/phút theo `user('sanctum')?->id` (nếu đã xác thực Bearer token) hoặc IP (nếu chưa đăng nhập) để không chặn nhầm nhiều sinh viên dùng chung Wi-Fi/NAT trường; `POST /api/auth/login` dùng limiter `dang-nhap` 2 lớp: tài khoản (`5/phút` prod, `60/phút` non-prod) + trần IP (`100/phút` prod, `300/phút` non-prod).
- **Ẩn dữ liệu cấu hình:** `GET /api/settings` lọc chỉ trả các khóa `diem.*` cho `GIANG_VIEN` và `SINH_VIEN`; chỉ `ADMIN` đọc/sửa đầy đủ.
- **Menu Isolation:** `Menu::scopeHienThiCho` và FE `vaiTroDuocThayMenu` kiểm tra chặt mảng `menu.vai_tro` — `ADMIN` không tự động thấy các route riêng của `SINH_VIEN`.
