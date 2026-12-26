# 04 — ĐẶC TẢ API (REST API SPECIFICATION)

**Base URL:** `/api` · **Định dạng:** JSON UTF-8 · **Xác thực:** Bearer Token (Laravel Sanctum)  
**Chuẩn trình bày:** Theo cấu trúc Báo cáo Thiết kế API chuẩn (`Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role)`), kèm quy ước Envelope & Bảng mã lỗi nghiệp vụ (`ma_loi`).
**Quy mô hiện tại:** **108 path / 109 schema / 22 tag** trong `docs/openapi.yaml` (cập nhật 2026-12-24, đã phủ đầy đủ `/api/rbac/*` và `POST /api/exams/auto-schedule`).

---

## 1. Quy ước Envelope & Mã lỗi

### 1.1. Envelope Chuẩn
- **Thành công:** `{"success": true, "message": "...", "data": ...}` (danh sách phân trang bổ sung `meta` & `links`).
- **Thất bại:** `{"success": false, "message": "...", "ma_loi": "...", "errors": {...}|null}`.

### 1.2. Bảng Mã lỗi Nghiệp vụ (`ma_loi`)
| Mã lỗi | HTTP | Ý nghĩa |
|---|---|---|
| `AUTH_INVALID` | 401 | Sai email/mã sinh viên hoặc mật khẩu |
| `UNAUTHENTICATED` | 401 | Chưa đăng nhập hoặc token hết hạn |
| `ROLE_MISMATCH` | 403 | Đăng nhập nhầm cổng vai trò (`SINH_VIEN` / `GIANG_VIEN` / `ADMIN`) |
| `ACCOUNT_LOCKED` | 403 | Tài khoản bị khóa (`trang_thai = false`) |
| `MUST_CHANGE_PASSWORD` | 403 | Chưa đổi mật khẩu bắt buộc lần đầu |
| `STUDENT_INACTIVE` | 409 | Hồ sơ sinh viên không còn hoạt động |
| `FORBIDDEN` | 403 | Không đủ quyền hoặc thiếu vai trò hợp lệ |
| `NOT_FOUND` | 404 | Không tìm thấy tài nguyên |
| `SEMESTER_NOT_FOUND` | 404 | Không tìm thấy học kỳ |
| `VALIDATION_ERROR` | 422 | Dữ liệu không hợp lệ (kể cả trùng `ma_mon` hoặc `ten_mon`) |
| `INTERNSHIP_NO_SCHEDULE` | 409 | Học phần `THUC_TAP` không có lịch học/phòng học |
| `SESSION_OUTSIDE_SEMESTER` | 409 | Ngày buổi học nằm ngoài khoảng ngày học kỳ |
| `UNRESOLVED_DEBT_FOR_THESIS` | 422 | Còn nợ môn chưa đạt, chưa đủ điều kiện đăng ký Đồ án tốt nghiệp |
| `PAST_DATE` | 409 | Thao tác trên ngày đã qua |
| `ENROLLMENT_NOT_IN_SECTION` | 422 | Đăng ký không thuộc lớp học phần tương ứng |
| `UPLOAD_FAILED` | 502 | Tải ảnh thất bại (lỗi dịch vụ lưu trữ) |
| `TOO_MANY_REQUESTS` | 429 | Vượt giới hạn tần suất: API chung 120 request/phút; đăng nhập 5 lần/phút ở production (60 lần/phút ở môi trường khác) |
| `SEMESTER_CLOSED` | 409 | Học kỳ đã đóng (`CLOSED`), chỉ đọc |
| `SEMESTER_HAS_SECTIONS` | 409 | Không thể xóa học kỳ đã có lớp học phần |
| `SEMESTER_OVERLAP` | 409 | Khoảng ngày trùng với học kỳ khác |
| `SEMESTER_TRANSITION_INVALID` | 409 | Chuyển trạng thái học kỳ sai hướng |
| `ATTENDANCE_EDIT_EXPIRED` | 409 | Quá hạn chỉnh sửa điểm danh đối với Giảng viên |
| `ATTENDANCE_NOT_ALLOWED` | 409 | Không được phép điểm danh buổi/lớp này |
| `GRADE_ENTRY_NOT_OPEN` | 409 | Chưa đến ngày bắt đầu nhập điểm |
| `GRADE_LOCKED` | 409 | Lớp đã chốt điểm, cần Admin mở khóa nếu kỳ chưa đóng |
| `SECTION_FULL` | 409 | Lớp học phần đã đủ sĩ số tối đa |
| `SECTION_NOT_OPEN` | 409 | Lớp học phần không mở đăng ký |
| `SCHEDULE_CONFLICT` | 409 | Trùng lịch phòng học, giảng viên hoặc sinh viên |
| `DUPLICATE_ENROLLMENT` | 409 | Đã đăng ký đúng lớp học phần này |
| `DUPLICATE_SUBJECT_IN_SEMESTER` | 409 | Đã đăng ký một lớp khác cùng môn trong học kỳ |
| `SUBJECT_IN_PROGRESS` | 409 | Đang đăng ký cùng môn ở học kỳ khác chưa có kết quả điểm |
| `SUBJECT_ALREADY_PASSED` | 409 | Môn đã đạt (hoặc đã hoàn thành toàn bộ CTĐT), không thể đăng ký thêm |
| `OUTSIDE_REGISTRATION` | 409 | Ngoài thời gian đăng ký của học kỳ |
| `HAS_GRADE_OR_ATTENDANCE` | 409 | Không thể hủy/xóa vì đã có điểm hoặc điểm danh |
| `DELETE_BLOCKED` | 409 | Không thể xóa do còn bản ghi phụ thuộc |
| `DUPLICATE_CODE` | 409 | Trùng mã định danh |
| `RESTORE_PARENT_DELETED` | 409 | Bản ghi cha đang nằm trong thùng rác, không thể khôi phục con |

### 1.3. Khoảng trống hợp đồng & hiệu năng (đo 2026-12-13)
- **Route vs OpenAPI:** 156 route thực tế (151 route `/api`); `openapi.yaml` đã phủ **103 path / 151 operation**, đối chiếu `route:list` không còn route `/api` thiếu.
- **Rate limit:** đã bật limiter toàn cục `api` 120 request/phút (theo user hoặc IP) qua `throttleApi()`; `POST /api/auth/login` dùng limiter `dang-nhap` 5 lần/phút/IP ở production và 60 lần/phút ở môi trường khác. Vượt giới hạn trả `429 TOO_MANY_REQUESTS`.
- **Hiệu năng `/api/me/grades`:** 10 query, ~459 ms khi dùng MySQL Docker local (Docker Desktop cộng ~30 ms/query do port-forward), ~2,1 s khi DB Aiven ở xa (~285 ms/query). Không có N+1; nút thắt là số round-trip × độ trễ mạng. Khuyến nghị production: DB cùng region với app + PHP-FPM thay `php artisan serve`.

---

## 2. Danh sách API theo Nhóm chức năng

### Nhóm 1: Xác thực (`/api/auth`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/auth/login` | `POST` | Đăng nhập theo cổng vai trò (kiểm tra `email`/`ma_sv`, `password`, `vai_tro` khớp cổng; rate limit 5/phút production, 60/phút môi trường khác) | Public (`throttle:dang-nhap`) |
| `/api/auth/logout` | `POST` | Đăng xuất và thu hồi token Sanctum hiện tại | `auth:sanctum` (Mọi vai trò) |
| `/api/auth/me` | `GET` | Lấy thông tin tài khoản và hồ sơ đang đăng nhập | `auth:sanctum` (Mọi vai trò) |
| `/api/auth/change-password` | `POST` | Đổi mật khẩu (gỡ cờ `must_change_password`) | `auth:sanctum` (Mọi vai trò) |

### Nhóm 2: Hồ sơ cá nhân, Kết quả & Đăng ký của tôi (`/api/me`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/me` | `PUT` | Cập nhật thông tin hồ sơ cá nhân cho phép | Authenticated (`doi.mat.khau`) |
| `/api/me/avatar` | `POST` | Tải ảnh đại diện lên Cloudinary | Authenticated (`doi.mat.khau`) |
| `/api/me/avatar` | `DELETE` | Gỡ ảnh đại diện | Authenticated (`doi.mat.khau`) |
| `/api/me/grades` | `GET` | Xem bảng điểm theo học kỳ (`hoc_ky_id`); trả `loai_hoc_phan`, `chi_nhap_diem_tong_ket`, `diem_tb_lop`, `duoc_du_thi`, `so_tiet_vang`, `so_tiet_vang_toi_da`, `ly_do_cam_thi` (ngưỡng đọc từ `diem.ty_le_vang_cam_thi`, mặc định 20%) | `SINH_VIEN` |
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
| `/api/notifications/unread-count` | `GET` | Đếm số lượng thông báo chưa đọc (FE polling mặc định 30 giây, dừng khi tab ẩn) | Authenticated (`doi.mat.khau`) |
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
| `/api/exams` (+ `{lichThi}`) | `GET`, `POST`, `PUT`, `DELETE` | Quản lý & Tra cứu Lịch thi chống trùng phòng | Xem: `exams.view` · Ghi: `exams.manage` (`LichThiPolicy`) |
| `/api/exams/auto-schedule` | `POST` | Xếp lịch thi tự động (`PREVIEW` / `APPLY`, Bitset + DSATUR + Best-Fit Decreasing) | `exams.auto_schedule` (`ADMIN`, `PHONG_KHAO_THI`) |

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
| `/api/logs` (+ `/options`, `/{nhatKy}`), `/api/audit-logs` | `GET` | Tra cứu Nhật ký thao tác hệ thống (trả `doi_tuong_ten` batch-resolved & trạng thái Việt hóa; FE hiện bảng so sánh 3 cột thay JSON thô) | `audit_logs.view` |

### Nhóm 9: Phân quyền RBAC (`/api/rbac`)
| Endpoint | Method | Tên API (Chức năng) | Quyền hạn (Auth/Role) |
|---|---|---|---|
| `/api/rbac/roles` | `GET`, `POST` | Danh sách vai trò kèm quyền / Tạo vai trò tùy chỉnh mới | `roles.manage` |
| `/api/rbac/roles/{role}` | `PUT`, `DELETE` | Cập nhật quyền vai trò (thu hồi token user thuộc Role) / Xóa vai trò tùy chỉnh (chặn xóa vai trò hệ thống `409 SYSTEM_ROLE_LOCKED`) | `roles.manage` |
| `/api/rbac/permissions` | `GET` | Danh sách 26 quyền hệ thống (`catalog.manage` bao gồm cả Giảng viên) | `roles.manage` |
| `/api/rbac/users/{user}/roles` | `GET`, `PUT` | Xem / Ghi đè danh sách vai trò & phạm vi Khoa (`user_role` là nguồn chân lý duy nhất; thu hồi token user bị đổi, trừ Admin đang thao tác) | `roles.manage` |
