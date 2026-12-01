# 05 — MA TRẬN PHÂN QUYỀN & BẢO MẬT (ROLE & PERMISSION MATRIX)

**Hệ thống:** Quản lý Lớp học (QLLH)  
**Cơ chế:** Phân quyền đa tầng gồm **(1) Cổng đăng nhập theo vai trò**, **(2) Middleware tuyến API (`auth:sanctum`, `doi.mat.khau`, `vai.tro`)**, **(3) Laravel Policies + `Gate::before`**, **(4) Ràng buộc khóa Học kỳ `CLOSED`**, và **(5) Frontend Route Guards (`authGuard`, `roleGuard`, `mustChangePasswordGuard`, `guestGuard`)**.

---

## 1. Phân quyền Cổng đăng nhập & Tuyến Frontend

| Tuyến Frontend | Chức năng | `ADMIN` | `GIANG_VIEN` | `SINH_VIEN` | Guard / Ghi chú |
|---|---|---|---|---|---|
| `/dang-nhap/sinh-vien` | Cổng đăng nhập Sinh viên | Chặn (`ROLE_MISMATCH`) | Chặn (`ROLE_MISMATCH`) | Hợp lệ | `guestGuard`, `vaiTroCong = 'SINH_VIEN'` |
| `/dang-nhap/giang-vien` | Cổng đăng nhập Giảng viên | Chặn (`ROLE_MISMATCH`) | Hợp lệ | Chặn (`ROLE_MISMATCH`) | `guestGuard`, `vaiTroCong = 'GIANG_VIEN'` |
| `/dang-nhap/admin` | Cổng đăng nhập Quản trị | Hợp lệ | Chặn (`ROLE_MISMATCH`) | Chặn (`ROLE_MISMATCH`) | `guestGuard`, `vaiTroCong = 'ADMIN'` |
| `/doi-mat-khau` | Đổi mật khẩu | ✓ | ✓ | ✓ | `authGuard` (bắt buộc khi `must_change_password = true`) |
| `/tai-khoan` | Hồ sơ cá nhân & Avatar | ✓ | ✓ | ✓ | `authGuard` |
| `/thong-bao` | Thông báo có phân trang | ✓ | ✓ | ✓ | `authGuard` |
| `/dashboard` | Dashboard theo vai trò | Admin View | Teacher View | Student View | `vaiTroCanMatch` chọn component riêng |
| `/nguoi-dung`, `/menu`, `/cau-hinh`, `/thung-rac`, `/nhat-ky` | Quản trị Hệ thống | ✓ | ✗ | ✗ | `roleGuard(['ADMIN'])` |
| `/sinh-vien`, `/lop-hanh-chinh` | Danh sách Sinh viên / Lớp HC | Toàn bộ | Lớp mình dạy | ✗ | `roleGuard(['ADMIN', 'GIANG_VIEN'])` |
| `/giang-vien`, `/mon-hoc`, `/hoc-ky`, `/phong-hoc`, `/khoa`, `/nganh` | Danh mục Đào tạo | Toàn quyền CRUD | Chỉ xem (tùy màn) | Chỉ xem (tùy màn) | `roleGuard` + Policy |
| `/chuong-trinh-dao-tao`, `/lop-hoc-phan/mo-theo-chuong-trinh` | CTĐT & Mở lớp theo CTĐT | ✓ | ✗ | ✗ | `roleGuard(['ADMIN'])` |
| `/lop-hoc-phan`, `/lop-hoc-phan/:id` | Lớp học phần | Toàn bộ + Sửa/Xóa/Mở khóa | Lớp phụ trách (5 tab) | Lớp đang mở / đã ĐK (3 tab) | Tab & nút hành động lọc theo vai trò |
| `/dang-ky` | Đăng ký học phần hộ | ✓ | ✗ | ✗ | `roleGuard(['ADMIN'])` |
| `/dang-ky-hoc-phan`, `/dang-ky-cua-toi` | SV tự đăng ký & lịch sử ĐK | ✗ | ✗ | ✓ | `roleGuard(['SINH_VIEN'])` |
| `/diem-danh` | Điểm danh buổi học | ✓ (Vượt hạn 7 ngày khi kỳ chưa `CLOSED`) | ✓ (Lớp phụ trách, trong 7 ngày) | ✗ | `DiemDanhPolicy` |
| `/diem-danh-cua-toi` | Chuyên cần cá nhân | ✗ | ✗ | ✓ | `roleGuard(['SINH_VIEN'])` |
| `/lop-hoc-phan/:id/diem`, `/diem` | Bảng điểm lớp học phần | Nhập/Chốt & **Mở khóa điểm** | Nhập/Chốt lớp dạy | ✗ | `DiemPolicy` & `LopHocPhanPolicy` |
| `/diem-cua-toi` | Bảng điểm, GPA & CPA | ✗ | ✗ | ✓ | `roleGuard(['SINH_VIEN'])` |
| `/lich-hoc`, `/lich-thi` | Lịch học & Lịch thi | Toàn trường + CRUD | Lịch dạy + Xem | Lịch học/thi cá nhân | Lọc query theo vai trò |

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

---

## 3. Bảo mật Bổ sung

- **Token Lifecycle:** Sanctum Personal Access Token hết hạn sau **7 ngày**; đăng xuất (`POST /api/auth/logout`) xóa token hiện tại khỏi `personal_access_tokens`.
- **Rate Limiting:** Endpoint `POST /api/auth/login` giới hạn `throttle:5,1` (5 lần/phút) chống brute-force.
- **Ẩn dữ liệu cấu hình:** `GET /api/settings` lọc chỉ trả các khóa `diem.*` cho `GIANG_VIEN` và `SINH_VIEN`; chỉ `ADMIN` đọc/sửa đầy đủ.
- **Menu Isolation:** `Menu::scopeHienThiCho` và FE `vaiTroDuocThayMenu` kiểm tra chặt mảng `menu.vai_tro` — `ADMIN` không tự động thấy các route riêng của `SINH_VIEN`.
