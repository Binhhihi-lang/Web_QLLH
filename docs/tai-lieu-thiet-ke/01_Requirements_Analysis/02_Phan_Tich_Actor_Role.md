# 02 — PHÂN TÍCH ACTOR & VAI TRÒ (ACTOR & ROLE ANALYSIS)

**Hệ thống:** Quản lý Lớp học (QLLH) — Cập nhật v2.2 (2026-12-25)  
**Nguyên tắc cốt lõi:** Phân quyền **RBAC Single Source of Truth (`user_role`) + Data Scope đa tầng** tại Backend: (1) Middleware `quyen:<ma_quyen>` (`CheckQuyen`, đọc tập quyền từ Redis Cache + memoize theo request) và `CheckVaiTro` chỉ đọc `danhSachMaVaiTroRbac()` (chỉ fallback `users.vai_tro` khi `user_role` rỗng), (2) Laravel `Policy` kiểm tra quyền sở hữu, quyền hành động (`attendance.manage`, `grades.edit`) & **phạm vi Khoa (`khoa_id`)**, (3) `Gate::before` cho `ADMIN` bỏ qua Policy (trừ ràng buộc học kỳ `CLOSED`), (4) **Thu hồi toàn bộ Sanctum token tức thì** khi đổi vai trò user hoặc sửa quyền của Role (trừ Admin đang thao tác), (5) Menu động & 19 màn hình Frontend kiểm tra trực tiếp `auth.coQuyen(...)`, Header & `/tai-khoan` hiển thị đúng `ten_vai_tro_rbac`.

---

## 1. Bảng tổng hợp Actor & 6 Vai trò chuẩn RBAC

| Mã vai trò | Loại | Cổng đăng nhập | Hồ sơ / Phạm vi | Mô tả trách nhiệm chính |
|---|---|---|---|---|
| `ADMIN` | Hệ thống (`la_he_thong=true`) | `/dang-nhap` (hợp nhất) | Toàn trường | Quản trị toàn hệ thống: phân quyền RBAC (`/phan-quyen`), người dùng, cấu hình, thùng rác, nhật ký và toàn bộ nghiệp vụ đào tạo/học vụ. |
| `PHONG_DAO_TAO` | Mở rộng vận hành | `/dang-nhap` | Toàn trường (theo quyền gán) | Quản lý khoa/ngành/môn học/CTĐT/học kỳ/phòng học/giảng viên (`catalog.manage`), sinh viên, lớp học phần, xếp lịch học và đăng ký học phần hộ — **không** có quyền điểm danh, nhập/chốt điểm, quản trị người dùng hay thùng rác. |
| `PHONG_KHAO_THI` | Mở rộng vận hành | `/dang-nhap` | Toàn trường (theo quyền gán) | Xếp lịch thi thủ công & **xếp lịch thi tự động 5.000 SV**, xem/chốt/mở khóa điểm — **không** sửa danh mục đào tạo hay phân quyền. |
| `TRUONG_KHOA` | Mở rộng vận hành | `/dang-nhap` | **Data Scope bắt buộc theo `user_role.khoa_id`** | Xem báo cáo, lớp học phần, bảng điểm, sinh viên, giảng viên, lịch thi và lịch học thuộc **đúng khoa mình phụ trách** (bị chặn `403` khi truy cập khoa khác; bắt buộc chọn Khoa khi gán vai trò). |
| `GIANG_VIEN` | Hệ thống (`la_he_thong=true`) | `/dang-nhap` | Bắt buộc có `giang_vien` (`user_id` unique) | Giảng dạy các lớp HP được phân công; điểm danh trong cửa sổ `so_ngay_sua_diem_danh` (mặc định 7 ngày); nhập và chốt điểm lớp phụ trách; xem cảnh báo cấm thi và lịch dạy. |
| `SINH_VIEN` | Hệ thống (`la_he_thong=true`) | `/dang-nhap` | Bắt buộc có `sinh_vien` (`user_id` unique) | Tự đăng ký/hủy học phần trực tuyến; theo dõi TKB tuần và lịch thi; xem chuyên cần, cảnh báo cấm thi, bảng điểm, GPA/CPA; cập nhật liên hệ cá nhân. |

---

## 2. Cơ chế Xác thực Một cổng Thống nhất (`/dang-nhap`)

Từ v0.5/v2.0, hệ thống hợp nhất 3 cổng cũ thành **một cổng đăng nhập duy nhất `/dang-nhap`** (giữ redirect tương thích ngược từ `/dang-nhap/sinh-vien`, `/dang-nhap/giang-vien`, `/dang-nhap/admin`):

- Người dùng nhập **Email** hoặc **Mã sinh viên** + mật khẩu → `POST /api/auth/login` (bảo vệ bởi Rate Limit 2 lớp `throttle:dang-nhap`).
- Backend xác thực, trả về `token` (Sanctum, hạn 7 ngày), thông tin `nguoi_dung` kèm mảng **`quyen: string[]`**, **`vai_tro_rbac: string[]`** và **`pham_vi_khoa_ids: number[]`** → Frontend tự điều hướng vào `/dashboard` tương ứng.
- **Quy tắc an toàn Multi-role RBAC (cập nhật 2026-12-20):**
  - Tài khoản `GIANG_VIEN` có thể kiêm nhiệm `ADMIN` hoặc các vai trò phòng ban/trưởng khoa và lập tức có đầy đủ quyền tương ứng (kể cả đăng nhập cổng Quản trị).
  - Tài khoản `SINH_VIEN` bị chặn không cho gán vai trò quản trị/nghiệp vụ (`422 STUDENT_ROLE_RESTRICTED`).
  - Hệ thống chặn lưu `assignments = []`, chặn tự gỡ quyền `ADMIN`/`roles.manage` của chính mình, chặn gỡ `ADMIN` cuối cùng (`409 ADMIN_LOCKOUT_PREVENTED`) và khóa sửa quyền của vai trò hệ thống `ADMIN`.

> **Quy tắc kiểm soát trạng thái tài khoản trước khi cấp phiên:**
> 1. Sai mật khẩu hoặc không tồn tại → `401 AUTH_INVALID`.
> 2. Tài khoản bị khóa (`trang_thai = false`) hoặc đã xóa mềm (`deleted_at != null`) → `403 ACCOUNT_LOCKED` (middleware `tai.khoan.hoat.dong` cũng chặn ngay cả khi còn token cũ).
> 3. Nếu `must_change_password = true`, middleware `doi.mat.khau` chặn mọi API nghiệp vụ bằng `403 MUST_CHANGE_PASSWORD` cho đến khi đổi mật khẩu xong.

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
