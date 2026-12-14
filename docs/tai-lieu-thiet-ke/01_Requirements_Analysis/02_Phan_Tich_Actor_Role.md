# 02 — PHÂN TÍCH ACTOR & VAI TRÒ (ACTOR & ROLE ANALYSIS)

**Hệ thống:** Quản lý Lớp học (QLLH)  
**Nguyên tắc cốt lõi:** Phân quyền **4 tầng** tại Backend: (1) route middleware `vai.tro`, (2) Laravel `Policy` theo quyền sở hữu dữ liệu, (3) `Gate::before` cho `ADMIN` bỏ qua Policy (trừ ràng buộc học kỳ `CLOSED`), (4) menu động theo `menu.vai_tro`; kết hợp điều hướng bảo vệ tuyến tại Frontend (`vaiTroCanMatch`, `authGuard`, `mustChangePasswordGuard`, `guestGuard`).

---

## 1. Bảng tổng hợp Actor & Vai trò

| Mã vai trò (`users.vai_tro`) | Tên gọi | Cổng đăng nhập | Hồ sơ liên kết | Mô tả trách nhiệm chính |
|---|---|---|---|---|
| `ADMIN` | Quản trị viên / Phòng Đào tạo | `/dang-nhap/admin` | Không bắt buộc hồ sơ riêng (dùng trực tiếp bảng `users`) | Quản trị toàn hệ thống: danh mục khoa/ngành/môn (gồm phân loại học phần & số tiết)/CTĐT (loại môn, nhóm tự chọn, tín chỉ tối thiểu)/học kỳ/phòng học, quản lý người dùng, mở lớp học phần (thủ công & theo CTĐT), xếp lịch học & lịch thi, đăng ký hộ sinh viên, mở khóa điểm, cấu hình ngưỡng cấm thi, khôi phục thùng rác, xem nhật ký, cấu hình quy chế. |
| `GIANG_VIEN` | Giảng viên | `/dang-nhap/giang-vien` | Bắt buộc có bản ghi `giang_vien` (`user_id` unique) | Giảng dạy các lớp học phần được phân công; xem danh sách sinh viên lớp học phần và lớp hành chính có sinh viên mình dạy; thực hiện điểm danh trong cửa sổ `so_ngay_sua_diem_danh` (mặc định 7 ngày); nhập điểm và chốt điểm lớp phụ trách (Đồ án/Thực tập chỉ nhập điểm tổng kết); xem cảnh báo cấm thi của sinh viên; xem lịch giảng dạy và dashboard giảng viên. |
| `SINH_VIEN` | Sinh viên | `/dang-nhap/sinh-vien` | Bắt buộc có bản ghi `sinh_vien` (`user_id` unique) | Đăng ký/hủy học phần trực tuyến trong đợt mở (kể cả học lại/học cải thiện theo điều kiện); theo dõi thời khóa biểu tuần và lịch thi; xem tình hình điểm danh chuyên cần cá nhân và cảnh báo cấm thi; xem bảng điểm học kỳ, điểm trung bình lớp, GPA học kỳ và CPA tích lũy; cập nhật thông tin liên hệ cá nhân. |

---

## 2. Cơ chế Xác thực theo Cổng riêng biệt (3 Portals)

Hệ thống áp dụng 3 trang đăng nhập tách biệt để phân lập ngữ cảnh sử dụng ngay từ điểm truy cập:

| Cổng đăng nhập | URL Frontend | Giá trị `vai_tro` gửi lên `POST /api/auth/login` | Tài khoản được phép vào | Khi sai vai trò / không có vai trò |
|---|---|---|---|---|
| **Cổng Sinh viên** | `/dang-nhap/sinh-vien` (mặc định khi vào `/dang-nhap`) | `SINH_VIEN` | Chỉ tài khoản có `vai_tro === 'SINH_VIEN'` | Backend từ chối HTTP `403`, `ma_loi = 'ROLE_MISMATCH'` (hoặc `'FORBIDDEN'` nếu tài khoản không có vai trò hợp lệ). Token **không** được cấp. |
| **Cổng Giảng viên** | `/dang-nhap/giang-vien` | `GIANG_VIEN` | Chỉ tài khoản có `vai_tro === 'GIANG_VIEN'` | Backend từ chối HTTP `403`, `ma_loi = 'ROLE_MISMATCH'`. |
| **Cổng Quản trị** | `/dang-nhap/admin` | `ADMIN` | Chỉ tài khoản có `vai_tro === 'ADMIN'` | Backend từ chối HTTP `403`, `ma_loi = 'ROLE_MISMATCH'`. |

> **Quy tắc kiểm soát trạng thái tài khoản trước khi cấp phiên:**
> 1. Tài khoản sai mật khẩu hoặc không tồn tại → `401 AUTH_INVALID`.
> 2. Tài khoản bị khóa (`trang_thai = false`) hoặc đã bị xóa mềm (`deleted_at != null`) → `403 ACCOUNT_LOCKED`.
> 3. Tài khoản không có `vai_tro` thuộc `{ADMIN, GIANG_VIEN, SINH_VIEN}` → `403 FORBIDDEN`.
> 4. Tài khoản đăng nhập nhầm cổng (`vai_tro !== request.vai_tro`) → `403 ROLE_MISMATCH`.
> 5. Sau khi đăng nhập thành công, nếu `must_change_password = true`, middleware `doi.mat.khau` chặn toàn bộ API nghiệp vụ bằng `403 MUST_CHANGE_PASSWORD` cho đến khi người dùng hoàn tất đổi mật khẩu.

---

## 3. Phân tích Quyền & Phạm vi Dữ liệu chi tiết từng Actor

### 3.1. Quản trị viên (`ADMIN`)

- **Phạm vi dữ liệu:** Toàn trường (mọi khoa, ngành, học kỳ, lớp học phần, sinh viên, giảng viên).
- **Quyền đặc biệt:**
  - `Gate::before` cho phép vượt qua các `Policy` xem/sửa đối tượng, **ngoại trừ** các ràng buộc bất biến của nghiệp vụ (Học kỳ `CLOSED` thì chỉ đọc — `SEMESTER_CLOSED`).
  - Quyền **mở khóa điểm** (`POST /api/sections/{id}/unlock`) bắt buộc nhập `ly_do` để trả lớp đã chốt điểm về trạng thái cho phép sửa điểm (khi học kỳ chưa `CLOSED`).
  - Quyền **điểm danh quá hạn 7 ngày**: Không bị chặn bởi giới hạn `so_ngay_sua_diem_danh` miễn là học kỳ chưa đóng và buổi học không bị hủy.
  - Quyền đăng ký/hủy học phần hộ sinh viên bất kể trạng thái đợt đăng ký online (`OUTSIDE_REGISTRATION` chỉ chặn sinh viên tự đăng ký, hoặc cho phép Admin can thiệp theo rule học kỳ mở).
  - Quản lý phân loại học phần (`loai_hoc_phan` với `LY_THUYET`/`THUC_HANH`/`DO_AN`/`THUC_TAP`), số tiết lý thuyết/thực hành, CTĐT theo tín chỉ tối thiểu, loại môn và nhóm tự chọn.
  - Cấu hình ngưỡng cảnh báo cấm thi `diem.ty_le_vang_cam_thi` (mặc định 20%) trong bảng `cau_hinh`.
- **Giới hạn menu & chế độ xem:** Menu động dựa trên mảng `menu.vai_tro`; `ADMIN` không thấy các màn hình đặc thù chỉ dành cho sinh viên (`/dang-ky-cua-toi`, `/diem-cua-toi`, `/diem-danh-cua-toi`).

### 3.2. Giảng viên (`GIANG_VIEN`)

- **Phạm vi dữ liệu:**
  - Chỉ thao tác điểm danh, nhập điểm, chốt điểm trên các `lop_hoc_phan` mà `giang_vien_id === user.giangVien.id`.
  - Chỉ xem danh sách sinh viên và chi tiết `lop_hanh_chinh` khi lớp hành chính đó có ít nhất 1 sinh viên đang đăng ký `ACTIVE` vào lớp học phần do giảng viên phụ trách (`LopHanhChinhPolicy`, `SinhVienPolicy`).
  - Lịch dạy (`GET /api/schedules`) chỉ trả các buổi học của lớp mình phụ trách.
  - Danh mục chung (`Khoa`, `Ngành`, `Môn học`, `Học kỳ`, `Phòng học`, `Lịch thi`) chỉ được **xem** (chỉ đọc).
- **Ràng buộc nghiệp vụ quan trọng:**
  - Không thể sửa điểm danh cho buổi học đã quá `so_ngay_sua_diem_danh` (mặc định **7 ngày** kể từ `buoi_hoc.ngay_hoc`) — trả về `409 ATTENDANCE_EDIT_EXPIRED`.
  - Không thể nhập/sửa điểm sau khi lớp đã chốt điểm (`chot_diem_luc != null` → `409 GRADE_LOCKED`), trừ khi Admin thực hiện mở khóa điểm.
  - Với học phần `DO_AN`/`THUC_TAP`, chỉ nhập trực tiếp `diem_tong_ket`; 3 đầu điểm thành phần để trống.
  - Xem cảnh báo cấm thi (`duoc_du_thi`, `so_tiet_vang`, `so_tiet_vang_toi_da`, `ly_do_cam_thi`) để nhắc sinh viên trước khi thi; cảnh báo không chặn việc nhập điểm.
  - Không thể chỉnh sửa thông tin định danh (`ma_gv`, `nganh_id`, `email` giảng viên); tự cập nhật được `so_dien_thoai` và `avatar`.

### 3.3. Sinh viên (`SINH_VIEN`)

- **Phạm vi dữ liệu:** Tuyệt đối chỉ thuộc về chính sinh viên (`sinh_vien_id === user.sinhVien.id`) đối với thông tin học tập cá nhân: đăng ký, lịch học, điểm danh, điểm, GPA/CPA.
- **Quyền đọc công khai nội bộ:** Xem danh sách học kỳ, môn học, lớp học phần đang mở để đăng ký, danh sách giảng viên (để biết giáo viên giảng dạy), lịch thi toàn trường/theo môn và bảng quy đổi điểm (`diem.*` từ `/api/settings`).
- **Quyền ghi hợp lệ:**
  - Tự đăng ký (`POST /api/enrollments`) và tự hủy đăng ký (`DELETE /api/enrollments/{id}`) trong khung thời gian `[mo_dang_ky_luc, dong_dang_ky_luc]` khi chưa có điểm/điểm danh.
  - Được đăng ký **học lại** môn `KHONG_DAT` và **học cải thiện** môn đã `DAT` nhưng dưới `C`; bị chặn `409 SUBJECT_ALREADY_PASSED` nếu đã đạt môn hoặc đã hoàn thành toàn bộ CTĐT, `409 SUBJECT_IN_PROGRESS` nếu đang học cùng môn ở kỳ khác chưa có điểm, và `422 UNRESOLVED_DEBT_FOR_THESIS` khi đăng ký Đồ án tốt nghiệp lúc còn nợ môn.
  - Xem cảnh báo cấm thi của từng môn trên `/diem-cua-toi` (vắng không phép vượt ngưỡng 20% tổng số tiết).
  - Tự cập nhật `so_dien_thoai`, `dia_chi` qua `PUT /api/me` và cập nhật/gỡ ảnh đại diện.
  - Đổi mật khẩu và đánh dấu đã đọc thông báo của chính mình.

---

## 4. Tác nhân Hệ thống / Tự động (System Actor)

Bên cạnh 3 actor con người, hệ thống có các tiến trình nội bộ tự động thực thi theo sự kiện:
- **Bộ tính toán điểm & chuyên cần:** Tự động tính `diem_tong_ket`, tra bảng `quy_doi_diem` của học kỳ ra `diem_chu`, `diem_he_4`, `xep_loai`, `ket_qua`; ghi log `lich_su_diem`.
- **Bộ phát Thông báo (`ThongBaoService`):** Tự động tạo bản ghi `notifications` khi chốt điểm, mở khóa điểm, thay đổi/hủy/mở lại buổi học, gán/gỡ giảng viên, hoặc Admin đăng ký/hủy học phần hộ sinh viên. Kênh lưu là DB (`via() = ['database']`); Frontend polling `GET /api/notifications/unread-count` mặc định 30 giây, dừng khi tab ẩn và hiện toast khi số chưa đọc tăng.
- **Bộ ghi Nhật ký (`QuanLyNhatKyService`):** Lưu vết `nhat_ky` cho các thao tác TẠO / CẬP NHẬT / XÓA / KHÔI PHỤC / CHỐT ĐIỂM / MỞ KHÓA / ĐỔI TRẠNG THÁI.
