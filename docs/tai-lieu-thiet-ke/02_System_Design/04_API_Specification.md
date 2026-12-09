# 04 — ĐẶC TẢ API (REST API SPECIFICATION)

**Base URL:** `/api` · **Định dạng:** JSON UTF-8 · **Xác thực:** Bearer Token (Laravel Sanctum)  
**Chuẩn trình bày:** Theo cấu trúc Báo cáo Thiết kế API chuẩn (`Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role)`), kèm quy ước Envelope & Bảng mã lỗi nghiệp vụ (`ma_loi`).

---

## 1. Quy ước Envelope & Mã lỗi

### 1.1. Envelope Chuẩn
- **Thành công:** `{"success": true, "message": "...", "data": ...}` (danh sách phân trang bổ sung `meta` & `links`).
- **Thất bại:** `{"success": false, "message": "...", "ma_loi": "...", "errors": {...}|null}`.

### 1.2. Bảng Mã lỗi Nghiệp vụ (`ma_loi`) trọng yếu
| Mã lỗi | HTTP | Ý nghĩa |
|---|---|---|
| `AUTH_INVALID` | 401 | Sai email/mã sinh viên hoặc mật khẩu |
| `UNAUTHENTICATED` | 401 | Chưa đăng nhập hoặc token hết hạn |
| `ACCOUNT_LOCKED` | 403 | Tài khoản bị khóa (`trang_thai = false`) |
| `ROLE_MISMATCH` | 403 | Tài khoản đăng nhập nhầm cổng vai trò (`SINH_VIEN` / `GIANG_VIEN` / `ADMIN`) |
| `MUST_CHANGE_PASSWORD` | 403 | Chưa đổi mật khẩu bắt buộc lần đầu |
| `FORBIDDEN` | 403 | Không đủ quyền hoặc thiếu vai trò hợp lệ |
| `NOT_FOUND` | 404 | Không tìm thấy tài nguyên |
| `VALIDATION_ERROR` | 422 | Dữ liệu không hợp lệ (kể cả trùng `ma_mon` hoặc `ten_mon`) |
| `TOO_MANY_REQUESTS` | 429 | Vượt quá 5 lần thử đăng nhập / phút |
| `SEMESTER_CLOSED` | 409 | Học kỳ đã đóng (`CLOSED`), chỉ đọc với mọi vai trò |
| `ATTENDANCE_EDIT_EXPIRED` | 409 | Quá hạn chỉnh sửa điểm danh (`so_ngay_sua_diem_danh`, mặc định 7 ngày) đối với Giảng viên |
| `SECTION_FULL` | 409 | Lớp học phần đã đủ sĩ số tối đa |
| `SCHEDULE_CONFLICT` | 409 | Trùng lịch phòng học, giảng viên hoặc sinh viên |
| `GRADE_LOCKED` | 409 | Lớp đã chốt điểm, cần Admin mở khóa (`unlock`) nếu kỳ chưa đóng |
| `RESTORE_PARENT_DELETED` | 409 | Bản ghi cha đang nằm trong thùng rác, không thể khôi phục con |

---

## 2. Danh sách API theo Nhóm chức năng

### Nhóm 1: Xác thực (`/api/auth`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/auth/login` | `POST` | Đăng nhập theo cổng vai trò (kiểm tra `email`/`ma_sv`, `password`, `vai_tro` khớp cổng, rate limit 5/phút) | Public (`throttle:5,1`) |
| `/api/auth/logout` | `POST` | Đăng xuất và thu hồi token Sanctum hiện tại | `auth:sanctum` (Mọi vai trò) |
| `/api/auth/me` | `GET` | Lấy thông tin tài khoản và hồ sơ đang đăng nhập | `auth:sanctum` (Mọi vai trò) |
| `/api/auth/change-password` | `POST` | Đổi mật khẩu (gỡ cờ `must_change_password`) | `auth:sanctum` (Mọi vai trò) |

### Nhóm 2: Hồ sơ cá nhân, Kết quả & Đăng ký của tôi (`/api/me`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/me` | `PUT` | Cập nhật thông tin hồ sơ cá nhân cho phép | Authenticated (`doi.mat.khau`) |
| `/api/me/avatar` | `POST` | Tải ảnh đại diện lên Cloudinary | Authenticated (`doi.mat.khau`) |
| `/api/me/avatar` | `DELETE` | Gỡ ảnh đại diện | Authenticated (`doi.mat.khau`) |
| `/api/me/grades` | `GET` | Xem bảng điểm các học phần (kèm `diem_tb_lop`, lọc `hoc_ky_id`) | `SINH_VIEN` |
| `/api/me/gpa` | `GET` | Xem GPA học kỳ và CPA tích lũy | `SINH_VIEN` |
| `/api/me/attendance` | `GET` | Xem chi tiết điểm danh từng buổi của bản thân | `SINH_VIEN` |
| `/api/me/attendance-summary` | `GET` | Xem thống kê tỷ lệ chuyên cần theo từng học phần | `SINH_VIEN` |
| `/api/me/curriculum` | `GET` | Xem khung chương trình đào tạo của ngành × khóa của SV | `SINH_VIEN` |
| `/api/me/enrollments` | `GET` | Xem lịch sử đăng ký học phần cá nhân | `SINH_VIEN` |
| `/api/me/enrollments` | `POST` | Sinh viên tự đăng ký học phần trong đợt mở | `SINH_VIEN` |
| `/api/me/enrollments/{dangKy}` | `DELETE` | Sinh viên tự hủy đăng ký học phần (nếu chưa có điểm/điểm danh) | `SINH_VIEN` |

### Nhóm 3: Dashboard & Thông báo (`/api/dashboard`, `/api/notifications`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/dashboard/admin` | `GET` | Dữ liệu Dashboard Quản trị (4 KPI, tỷ lệ lấp đầy, lớp sắp mở, đăng ký mới) | `ADMIN` |
| `/api/dashboard/teacher` | `GET` | Dữ liệu Dashboard Giảng viên (lớp dạy, buổi sắp tới, việc cần làm) | `GIANG_VIEN` |
| `/api/dashboard/student` | `GET` | Dữ liệu Dashboard Sinh viên (TKB tuần, GPA/CPA, chuyên cần) | `SINH_VIEN` |
| `/api/notifications` | `GET` | Danh sách thông báo phân trang (`page`, `per_page` từ 1–100) | Authenticated (`doi.mat.khau`) |
| `/api/notifications/unread-count` | `GET` | Đếm số lượng thông báo chưa đọc | Authenticated (`doi.mat.khau`) |
| `/api/notifications/{notification}/read` | `PATCH` | Đánh dấu 1 thông báo đã đọc | Authenticated (`doi.mat.khau`) |
| `/api/notifications/read-all` | `POST` | Đánh dấu toàn bộ thông báo của tôi đã đọc | Authenticated (`doi.mat.khau`) |

### Nhóm 4: Danh mục Đào tạo (`/api/khoa`, `/api/nganh`, `/api/subjects`, `/api/curriculums`, `/api/semesters`, `/api/rooms`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/khoa` | `GET`, `POST` | Danh sách / Tạo Khoa | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/khoa/{khoa}` | `GET`, `PUT`, `DELETE` | Chi tiết / Cập nhật / Xóa mềm Khoa | Xem: Mọi vai trò · Ghi: `ADMIN` |
| `/api/nganh` | `GET`, `POST` | Danh sách / Tạo Ngành | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/nganh/{nganh}` | `GET`, `PUT`, `DELETE` | Chi tiết / Cập nhật / Xóa mềm Ngành | Xem: Mọi vai trò · Ghi: `ADMIN` |
| `/api/subjects` | `GET`, `POST` | Danh sách / Tạo Môn học (duy nhất `ma_mon` và `ten_mon`) | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/subjects/{monHoc}` | `GET`, `PUT`, `DELETE` | Chi tiết / Cập nhật / Xóa mềm Môn học | Xem: Mọi vai trò · Ghi: `ADMIN` |
| `/api/subjects/{monHoc}/status` | `PATCH` | Bật/tắt trạng thái môn học | `ADMIN` |
| `/api/subjects/bulk-status`, `bulk-delete` | `PATCH`, `POST` | Đổi trạng thái / Xóa hàng loạt Môn học | `ADMIN` |
| `/api/curriculums` | `GET`, `POST` | Danh sách / Tạo Chương trình đào tạo (theo Ngành × Khóa) | Xem: `ADMIN, GV, SV` · Ghi: `ADMIN` |
| `/api/curriculums/{chuongTrinh}` | `GET`, `PUT`, `DELETE` | Chi tiết / Sửa / Xóa mềm CTĐT | Xem: `ADMIN, GV, SV` · Ghi: `ADMIN` |
| `/api/curriculums/{chuongTrinh}/subjects` | `POST` | Thêm môn học & kỳ thứ vào CTĐT | `ADMIN` |
| `/api/curriculums/{chuongTrinh}/subjects/{mon}` | `PUT`, `DELETE` | Cập nhật kỳ thứ / Gỡ môn khỏi CTĐT | `ADMIN` |
| `/api/curriculums/{chuongTrinh}/import` | `POST` | Nhập hàng loạt môn vào CTĐT | `ADMIN` |

> **Tổng tín chỉ:** response CTĐT trả cả `tong_tin_chi` (tổng thô mọi dòng trong khung) và
> `tong_tin_chi_toi_thieu` (tối thiểu để tốt nghiệp: bắt buộc + một phương án mỗi cụm tự chọn,
> không tính môn điều kiện — KTPM 180, CNDPT 130). Môn tự chọn khai cụm/phương án qua
> `nhom_tu_chon` / `to_hop_tu_chon` ở `/subjects` và `/import`.
| `/api/semesters` | `GET`, `POST` | Danh sách / Tạo Học kỳ | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/semesters/{hocKy}` | `GET`, `PUT`, `DELETE` | Chi tiết / Cập nhật / Xóa mềm Học kỳ | Xem: Mọi vai trò · Ghi: `ADMIN` |
| `/api/semesters/{hocKy}/status` | `PATCH` | Chuyển trạng thái 1 chiều `UPCOMING → ONGOING → CLOSED` | `ADMIN` |
| `/api/rooms` | `GET`, `POST` | Danh sách / Tạo Phòng học | Xem: `ADMIN, GIANG_VIEN` · Ghi: `ADMIN` |
| `/api/rooms/{phongHoc}` | `GET`, `PUT`, `DELETE`, `PATCH /status` | Chi tiết / Sửa / Xóa / Đổi trạng thái Phòng học + `bulk-*` | Xem: `ADMIN, GV` · Ghi: `ADMIN` |

### Nhóm 5: Nhân sự & Lớp hành chính (`/api/students`, `/api/teachers`, `/api/admin-classes`, `/api/users`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/students` (+ `{sinhVien}`) | `GET`, `POST`, `PUT`, `DELETE`, `PATCH /status`, `bulk-*` | Quản lý hồ sơ Sinh viên & tài khoản liên kết | Xem: `ADMIN, GV` (`SinhVienPolicy`) · Ghi: `ADMIN` |
| `/api/teachers` (+ `{giangVien}`) | `GET`, `POST`, `PUT`, `DELETE`, `PATCH /status`, `bulk-*` | Quản lý hồ sơ Giảng viên | Xem: Mọi vai trò · Sửa: `ADMIN, GV` · Khác: `ADMIN` |
| `/api/admin-classes` (+ `{lopHanhChinh}`) | `GET`, `POST`, `PUT`, `DELETE` | Quản lý Lớp hành chính | Xem: `ADMIN, GV` (`LopHanhChinhPolicy`) · Ghi: `ADMIN` |
| `/api/admin-classes/{lop}/students` | `GET`, `POST`, `DELETE /{sinhVien}` | Xem / Gán / Gỡ Sinh viên khỏi Lớp hành chính | Xem: `ADMIN, GV` · Gán/Gỡ: `ADMIN` |
| `/api/users` (+ `{nguoiDung}`) | `GET`, `POST`, `PUT`, `DELETE`, `PATCH /status`, `bulk-status`, `POST /reset-password` | Quản lý tài khoản người dùng & đặt lại mật khẩu | `ADMIN` |

### Nhóm 6: Lớp học phần, Buổi học, Lịch học & Lịch thi (`/api/sections`, `/api/sessions`, `/api/schedules`, `/api/exams`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/sections` | `GET`, `POST` | Danh sách / Tạo mới Lớp học phần (lọc `hoc_ky_id`, `mon_hoc_id`, `giang_vien_id`, `q`) | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/sections/open-by-curriculum` | `POST` | Mở hàng loạt Lớp HP theo CTĐT (idempotent theo `(hoc_ky_id, mon_hoc_id, ma_lop_hp)`) | `ADMIN` |
| `/api/sections/{lopHocPhan}` | `GET`, `PUT`, `DELETE`, `PATCH /status` | Chi tiết / Cập nhật / Xóa mềm / Đổi trạng thái Lớp HP | Xem: Mọi vai trò · Ghi: `ADMIN` |
| `/api/sections/{lopHocPhan}/students` | `GET` | Danh sách sinh viên đã đăng ký vào Lớp HP | `ADMIN`, `GIANG_VIEN` (`LopHocPhanPolicy`) |
| `/api/sections/{lopHocPhan}/sessions` | `GET`, `POST`, `POST /generate` | Xem / Tạo buổi học đơn lẻ / Tạo lịch định kỳ theo thứ & khung tiết | Xem: Mọi vai trò · Tạo: `ADMIN` |
| `/api/sessions/{buoiHoc}` | `PUT`, `DELETE`, `PATCH /status` | Sửa / Xóa / Hủy hoặc Mở lại buổi học | `ADMIN` |
| `/api/schedules` | `GET` | Lịch học tổng hợp theo tuần/học kỳ | `ADMIN`, `GIANG_VIEN`, `SINH_VIEN` (lọc theo quyền) |
| `/api/exams` (+ `{lichThi}`) | `GET`, `POST`, `PUT`, `DELETE` | Quản lý & Tra cứu Lịch thi chống trùng phòng | Xem: Mọi vai trò · Ghi: `ADMIN` (`LichThiPolicy`) |

### Nhóm 7: Đăng ký hộ, Điểm danh & Điểm (`/api/enrollments`, `/api/sessions/*/attendance`, `/api/sections/*/grades`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/enrollments` | `GET`, `POST`, `POST /bulk`, `DELETE /{dangKy}` | Danh sách đăng ký / Admin đăng ký hộ 1 SV hoặc hàng loạt theo Lớp HC / Hủy hộ | Xem: `ADMIN, GV` · Ghi: `ADMIN` |
| `/api/sessions/{buoiHoc}/attendance` | `GET`, `PUT` | Lấy danh sách & Lưu điểm danh buổi học (GV giới hạn 7 ngày `ATTENDANCE_EDIT_EXPIRED`; ADMIN miễn trừ khi kỳ chưa `CLOSED`) | `ADMIN`, `GIANG_VIEN` (`DiemDanhPolicy`) |
| `/api/sections/{lopHocPhan}/attendance-summary` | `GET` | Tổng hợp chuyên cần toàn Lớp HP | `ADMIN`, `GIANG_VIEN` (`LopHocPhanPolicy`) |
| `/api/sections/{lopHocPhan}/grades` | `GET`, `PUT` | Lấy bảng điểm / Lưu điểm hàng loạt (tự quy đổi & ghi `lich_su_diem`) | `ADMIN`, `GIANG_VIEN` (`DiemPolicy`) |
| `/api/sections/{lopHocPhan}/finalize` | `POST` | Chốt điểm Lớp học phần (`chot_diem_luc`) & phát thông báo SV | `ADMIN`, `GIANG_VIEN` (`LopHocPhanPolicy`) |
| `/api/sections/{lopHocPhan}/unlock` | `POST` | **Mở khóa điểm** đã chốt kèm `ly_do` bắt buộc (khi học kỳ chưa `CLOSED`, ghi `nhat_ky` `MO_KHOA`) | `ADMIN` |
| `/api/enrollments/{dangKy}/grade`, `grade-history` | `PUT`, `GET` | Nhập điểm đơn lẻ & Xem lịch sử sửa điểm | `ADMIN`, `GIANG_VIEN` (`DiemPolicy`) |

### Nhóm 8: Tiện ích Dropdown (`/api/options`) & Quản trị Hệ thống (`/api/menus`, `/api/settings`, `/api/trash`, `/api/logs`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/options/{subjects\|semesters\|teachers\|rooms\|periods\|admin-classes\|sections\|khoa\|nganh}` | `GET` | Cung cấp dữ liệu nhẹ cho dropdown tìm kiếm `<app-chon-tim-kiem>` (9 endpoint) | Authenticated (`doi.mat.khau`) |
| `/api/menus` (+ `{menu}`) | `GET`, `POST`, `PUT`, `DELETE` | Đọc menu lọc theo mảng vai trò / Quản lý Menu động | Đọc: Mọi vai trò · Ghi: `ADMIN` |
| `/api/settings` (+ `/semesters`) | `GET`, `PUT` | Đọc / Cập nhật cấu hình quy đổi điểm & số ngày sửa điểm danh mặc định / theo kỳ | Đọc `diem.*`: Mọi vai trò · Khác: `ADMIN` |
| `/api/trash/{type}` (+ `/{id}/restore`) | `GET`, `POST` | Xem thùng rác 12 loại đối tượng & Khôi phục xóa mềm | `ADMIN` |
| `/api/logs` (+ `/options`, `/{nhatKy}`), `/api/audit-logs` | `GET` | Tra cứu Nhật ký thao tác hệ thống | `ADMIN` |
