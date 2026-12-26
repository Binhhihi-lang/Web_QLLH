# 02 — THIẾT KẾ CƠ SỞ DỮ LIỆU & TỪ ĐIỂN DỮ LIỆU (DATABASE DESIGN & DATA DICTIONARY)

**Hệ quản trị CSDL:** MySQL 8.4 (UTF-8mb4)  
**Chuẩn thiết kế:** Theo cấu trúc báo cáo Thiết kế CSDL chuẩn — phân chia **5 nhóm bảng nghiệp vụ (A–E)**, mỗi bảng trình bày *Giải thích*, *Mục đích tạo*, bảng thuộc tính *(Thuộc tính · Kiểu dữ liệu · Constraint · Ý nghĩa)* và *Ghi chú*.

---

## Quy ước đặt tên & Xóa mềm

- Tên bảng và cột dùng **tiếng Việt không dấu, snake_case, số ít** (`users` giữ số nhiều theo chuẩn Laravel Auth; `notifications` giữ theo Laravel Notification).
- **Xóa mềm (`SoftDeletes`)** áp dụng trên 13 bảng: `users`, `sinh_vien`, `giang_vien`, `lop_hanh_chinh`, `mon_hoc`, `hoc_ky`, `phong_hoc`, `lop_hoc_phan`, `buoi_hoc`, `menu`, `khoa`, `nganh`, `chuong_trinh_dao_tao`, `lich_thi` (cột `deleted_at`, kết hợp `deleted_by`, `restored_by` ở các bảng chính). Index `UNIQUE` không lọc `deleted_at` để mã định danh cũ không bị tái sử dụng (BR-01).

---

## NHÓM A: TÀI KHOẢN & PHÂN QUYỀN

### A1. Bảng `users`

**Giải thích:** Lưu trữ thông tin tài khoản đăng nhập tập trung cho cả 3 vai trò (`ADMIN`, `GIANG_VIEN`, `SINH_VIEN`).  
**Mục đích tạo:** Làm nguồn xác thực duy nhất cho Laravel Sanctum, lưu mật khẩu băm, vai trò phân quyền theo 3 cổng đăng nhập và trạng thái khóa/đổi mật khẩu.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính người dùng |
| `name` | `varchar(255)` | `NOT NULL` | Họ tên hiển thị |
| `email` | `varchar(255)` | `NOT NULL, UNIQUE` | Email đăng nhập duy nhất toàn hệ thống |
| `avatar_url` | `text` | `NULL` | URL ảnh đại diện trên Cloudinary |
| `avatar_public_id` | `varchar(255)` | `NULL` | `public_id` Cloudinary để xóa ảnh cũ |
| `email_verified_at` | `timestamp` | `NULL` | Thời điểm xác thực email |
| `password` | `varchar(255)` | `NOT NULL` | Mật khẩu đã băm `bcrypt` |
| `vai_tro` | `varchar(20)` | `NOT NULL, DEFAULT 'SINH_VIEN'` | Vai trò: `ADMIN`, `GIANG_VIEN`, `SINH_VIEN` |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | `true` = hoạt động, `false` = bị khóa |
| `must_change_password` | `boolean` | `NOT NULL, DEFAULT true` | Bắt buộc đổi mật khẩu ở lần đăng nhập đầu |
| `remember_token` | `varchar(100)` | `NULL` | Remember token chuẩn Laravel |
| `deleted_at` | `timestamp` | `NULL` | Dấu xóa mềm |
| `deleted_by` | `bigint unsigned` | `FK -> users.id (NULL ON DELETE)` | Người thực hiện xóa |
| `restored_by` | `bigint unsigned` | `FK -> users.id (NULL ON DELETE)` | Người thực hiện khôi phục |
| `created_at` | `timestamp` | `NULL` | Thời điểm tạo |
| `updated_at` | `timestamp` | `NULL` | Thời điểm cập nhật |

**Ghi chú:** Index gồm `unique(email)`, `index(vai_tro)`, `index(trang_thai)`, `index(deleted_at)`. Khi đăng nhập, `AuthController` kiểm tra `vai_tro` khớp với cổng đăng nhập (`ROLE_MISMATCH`).

---

### A2. Bảng `menu`

**Giải thích:** Quản lý danh sách mục điều hướng động trên Sidebar/Header theo mảng vai trò.  
**Mục đích tạo:** Tách cấu hình menu ra database để Admin điều chỉnh tên, URL, thứ tự và quyền hiển thị mà không cần sửa code.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính mục menu |
| `ten` | `varchar(100)` | `NOT NULL` | Nhãn hiển thị trên Sidebar/Header |
| `url` | `varchar(2048)` | `NOT NULL` | Đường dẫn route (`/lop-hoc-phan`, `/dang-ky`...) |
| `vi_tri` | `varchar(20)` | `NOT NULL` | Vị trí: `sidebar` hoặc `header` |
| `nhom` | `varchar(100)` | `NULL` | Nhóm menu (`Tổng quan`, `Đào tạo`, `Học vụ`, `Hệ thống`) |
| `vai_tro` | `json` | `NULL` | Mảng vai trò được thấy (`["ADMIN","GIANG_VIEN"]`), `NULL` = tất cả |
| `thu_tu` | `integer` | `NOT NULL, DEFAULT 0` | Thứ tự sắp xếp hiển thị |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Ẩn/hiện mục menu |
| `deleted_at` | `timestamp` | `NULL` | Dấu xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Thời điểm tạo/cập nhật |

**Ghi chú:** Index `index(vi_tri, trang_thai, thu_tu)`. Không có ngoại lệ tự động cho `ADMIN` — vai trò phải có mặt trong mảng JSON `vai_tro` (trừ khi `vai_tro = NULL`).

---

## NHÓM B: TỔ CHỨC ĐÀO TẠO, NHÂN SỰ & CHƯƠNG TRÌNH ĐÀO TẠO

### B1. Bảng `khoa`

**Giải thích:** Danh mục đơn vị Khoa cấp 1 trong nhà trường.  
**Mục đích tạo:** Phân cấp quản lý các Ngành đào tạo và Môn học thuộc Khoa.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Khoa |
| `ma_khoa` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã khoa (VD: `CNTT`) |
| `ten_khoa` | `varchar(255)` | `NOT NULL` | Tên khoa |
| `mo_ta` | `text` | `NULL` | Mô tả thêm |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái hoạt động |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### B2. Bảng `nganh`

**Giải thích:** Danh mục Ngành đào tạo cấp 2 trực thuộc `khoa`.  
**Mục đích tạo:** Chuẩn hóa phân ngành của Lớp hành chính, Giảng viên và Chương trình đào tạo.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Ngành |
| `khoa_id` | `bigint unsigned` | `NOT NULL, FK -> khoa.id (RESTRICT)` | Khoa chủ quản |
| `ma_nganh` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã ngành (VD: `KTPM`) |
| `ten_nganh` | `varchar(255)` | `NOT NULL` | Tên ngành |
| `mo_ta` | `text` | `NULL` | Mô tả ngành |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái hoạt động |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú:** Index `unique(ma_nganh)`, `unique(khoa_id, ten_nganh)`, `index(khoa_id)`.

---

### B3. Bảng `lop_hanh_chinh`

**Giải thích:** Lớp sinh hoạt hành chính theo Ngành và Khóa tuyển sinh.  
**Mục đích tạo:** Nhóm sinh viên theo niên khóa (`khoa_hoc`, `nam_nhap_hoc`) làm cơ sở tự động tính tiến độ kỳ học và gợi ý mở lớp học phần theo CTĐT.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Lớp hành chính |
| `ma_lop` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã lớp (VD: `68PM2`) |
| `ten_lop` | `varchar(255)` | `NOT NULL` | Tên đầy đủ lớp hành chính |
| `khoa_hoc` | `varchar(20)` | `NULL` | Khóa tuyển sinh (VD: `K68`) |
| `nganh_id` | `bigint unsigned` | `NULL, FK -> nganh.id (NULL ON DELETE)` | Ngành đào tạo (suy ra Khoa qua `nganh.khoa_id`) |
| `nam_nhap_hoc` | `smallint unsigned` | `NULL` | Năm nhập học (VD: `2023`) |
| `mo_ta` | `text` | `NULL` | Mô tả |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái hoạt động |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### B4. Bảng `sinh_vien`

**Giải thích:** Hồ sơ thông tin chi tiết của Sinh viên, liên kết 1–1 với tài khoản `users`.  
**Mục đích tạo:** Lưu mã sinh viên, lớp hành chính, thông tin cá nhân phục vụ đăng ký học phần, điểm danh và bảng điểm.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Sinh viên |
| `ma_sv` | `varchar(50)` | `NOT NULL, UNIQUE` | Mã sinh viên duy nhất (dùng đăng nhập cổng SV) |
| `ho_ten` | `varchar(255)` | `NOT NULL` | Họ và tên sinh viên |
| `ngay_sinh` | `date` | `NULL` | Ngày sinh |
| `gioi_tinh` | `boolean` | `NOT NULL` | `true` = Nam, `false` = Nữ |
| `email` | `varchar(255)` | `NOT NULL, UNIQUE` | Email sinh viên (đồng bộ `users.email`) |
| `so_dien_thoai` | `varchar(20)` | `NULL` | Số điện thoại |
| `dia_chi` | `text` | `NULL` | Địa chỉ liên hệ |
| `lop_hanh_chinh_id` | `bigint unsigned` | `NULL, FK -> lop_hanh_chinh.id (NULL ON DELETE)` | Lớp hành chính trực thuộc |
| `user_id` | `bigint unsigned` | `NOT NULL, UNIQUE, FK -> users.id (CASCADE)` | Tài khoản đăng nhập liên kết |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái đang học / tạm khóa |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### B5. Bảng `giang_vien`

**Giải thích:** Hồ sơ Giảng viên liên kết 1–1 với tài khoản `users` và trực thuộc `nganh`.  
**Mục đích tạo:** Lưu mã giảng viên, ngành chuyên môn, phục vụ phân công giảng dạy, kiểm tra trùng lịch dạy, điểm danh và nhập điểm.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Giảng viên |
| `ma_gv` | `varchar(50)` | `NOT NULL, UNIQUE` | Mã giảng viên duy nhất |
| `ho_ten` | `varchar(255)` | `NOT NULL` | Họ tên giảng viên |
| `email` | `varchar(255)` | `NOT NULL, UNIQUE` | Email giảng viên (đồng bộ `users.email`) |
| `so_dien_thoai` | `varchar(20)` | `NULL` | Số điện thoại |
| `nganh_id` | `bigint unsigned` | `NULL, FK -> nganh.id (NULL ON DELETE)` | Ngành chuyên môn |
| `user_id` | `bigint unsigned` | `NOT NULL, UNIQUE, FK -> users.id (CASCADE)` | Tài khoản đăng nhập liên kết |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái công tác |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### B6. Bảng `mon_hoc`

**Giải thích:** Danh mục môn học / học phần thuộc một Khoa quản lý.  
**Mục đích tạo:** Lưu thông tin tín chỉ và định danh môn học dùng cho CTĐT, Lớp học phần và Lịch thi.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Môn học |
| `ma_mon` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã môn học (VD: `VL101`) |
| `khoa_id` | `bigint unsigned` | `NULL, FK -> khoa.id (NULL ON DELETE)` | Khoa phụ trách môn học |
| `ten_mon` | `varchar(255)` | `NOT NULL` | Tên môn học (duy nhất ở tầng Validation: VD `Vật lý 1`, `Vật lý 2`) |
| `so_tin_chi` | `tinyint unsigned` | `NOT NULL` | Số tín chỉ (1–10) |
| `so_tiet_ly_thuyet` | `smallint unsigned` | `NOT NULL, DEFAULT 0` | Số tiết lý thuyết; dùng tính tổng tiết và ngưỡng cấm thi |
| `so_tiet_thuc_hanh` | `smallint unsigned` | `NOT NULL, DEFAULT 0` | Số tiết thực hành/thí nghiệm |
| `loai_hoc_phan` | `varchar(20)` | `NOT NULL, DEFAULT 'LY_THUYET'` | `LY_THUYET`, `THUC_HANH`, `DO_AN`, `THUC_TAP` |
| `mo_ta` | `text` | `NULL` | Đề cương tóm tắt |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái áp dụng |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm & dấu vết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú:** `MonHocRequest` kiểm tra duy nhất cả `ma_mon` và `ten_mon` để tránh tạo hai môn trùng tên gây nhầm lẫn trong CTĐT.

**Phân loại học phần (`loai_hoc_phan`):**
- `LY_THUYET` / `THUC_HANH`: có lịch học, phòng học; nhập 3 đầu điểm `CC`, `GK`, `CK` rồi tự tính `diem_tong_ket`.
- `DO_AN` (đồ án môn học/đồ án tốt nghiệp thuần) và `THUC_TAP` (thực tập tốt nghiệp): **chỉ nhập trực tiếp `diem_tong_ket`**; `diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky` để `NULL`.
- `THUC_TAP` **không có buổi học/phòng học**: bị lọc khỏi thời khóa biểu, kiểm tra trùng lịch và chặn sinh buổi học (`INTERNSHIP_NO_SCHEDULE`).
- `MonHoc::tongSoTiet()` = `so_tiet_ly_thuyet + so_tiet_thuc_hanh`; nếu bằng 0 thì fallback `so_tin_chi × 15`.

---

### B7. Bảng `chuong_trinh_dao_tao` & `chuong_trinh_mon`

**Giải thích:** `chuong_trinh_dao_tao` lưu khung chương trình của cặp `(nganh_id, khoa_hoc)`; `chuong_trinh_mon` là bảng trung gian gắn các môn học và phân bổ kỳ thứ (`ky_thu`) vào chương trình.  
**Mục đích tạo:** Là cơ sở để tự động đề xuất và mở hàng loạt lớp học phần cho từng lớp hành chính theo tiến độ học kỳ.

#### Bảng `chuong_trinh_dao_tao`
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính CTĐT |
| `ma_ctdt` | `varchar(30)` | `NOT NULL, UNIQUE` | Mã CTĐT (VD: `CT-KTPM-K68`) |
| `nganh_id` | `bigint unsigned` | `NOT NULL, FK -> nganh.id (RESTRICT)` | Ngành đào tạo |
| `khoa_hoc` | `varchar(20)` | `NOT NULL` | Khóa tuyển sinh (cùng cặp `UNIQUE(nganh_id, khoa_hoc)`) |
| `ten` | `varchar(255)` | `NOT NULL` | Tên CTĐT |
| `so_nam` | `decimal(3,1)` | `NOT NULL, DEFAULT 4.0` | Thời gian đào tạo chuẩn (năm) |
| `so_ky` | `tinyint unsigned` | `NOT NULL, DEFAULT 8` | Tổng số học kỳ thiết kế |
| `mo_ta` | `text` | `NULL` | Ghi chú |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | `true` = đang áp dụng |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

#### Bảng `chuong_trinh_mon`
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính chi tiết CTĐT |
| `chuong_trinh_id` | `bigint unsigned` | `NOT NULL, FK -> chuong_trinh_dao_tao.id (CASCADE)` | CTĐT cha |
| `mon_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> mon_hoc.id (RESTRICT)` | Môn học thuộc chương trình |
| `ky_thu` | `tinyint unsigned` | `NULL` | Kỳ thứ dự kiến (1..10); `NULL` = chưa xếp kỳ |
| `bat_buoc` | `boolean` | `NOT NULL, DEFAULT true` | `true` = Bắt buộc, `false` = Tự chọn |
| `loai_mon` | `varchar(20)` | `NOT NULL, DEFAULT 'BAT_BUOC'` | `BAT_BUOC`, `TU_CHON`, `DIEU_KIEN` |
| `nhom_tu_chon` | `varchar(40)` | `NULL` | Cụm tự chọn (VD: `CNTT_TU_CHON_1`) |
| `to_hop_tu_chon` | `varchar(40)` | `NULL` | Phương án trong cụm tự chọn (VD: `A`, `B`) |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Index:** `unique(chuong_trinh_id, mon_hoc_id)`, `index(ky_thu)`, `index(mon_hoc_id)`, `index(chuong_trinh_id, nhom_tu_chon, to_hop_tu_chon)` tên `ctm_nhom_tohop_idx`.

**Ghi chú:** `tong_tin_chi` và `tong_tin_chi_toi_thieu` **không lưu cột**; được tính khi đọc bằng `App\Support\TongTinChiToiThieu` (bắt buộc + một phương án mỗi cụm tự chọn, không tính môn `DIEU_KIEN`).

---

## NHÓM C: HỌC KỲ, PHÒNG HỌC, LỚP HỌC PHẦN, LỊCH HỌC & LỊCH THI

### C1. Bảng `hoc_ky`

**Giải thích:** Lưu thông tin các học kỳ theo năm học và thứ tự kỳ.  
**Mục đích tạo:** Điều phối vòng đời mở đăng ký, mở lớp, mốc cho phép nhập điểm và khóa toàn bộ dữ liệu học kỳ khi `CLOSED`.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Học kỳ |
| `ma_hoc_ky` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã học kỳ (VD: `2026-1`) |
| `ten_hoc_ky` | `varchar(255)` | `NOT NULL` | Tên học kỳ |
| `nam_hoc` | `varchar(9)` | `NOT NULL` | Năm học (`2026-2027`) |
| `ky_thu` | `tinyint unsigned` | `NOT NULL` | `1`, `2` hoặc `3` (kỳ hè); `UNIQUE(nam_hoc, ky_thu)` |
| `ngay_bat_dau` | `date` | `NOT NULL` | Ngày bắt đầu học kỳ |
| `ngay_ket_thuc` | `date` | `NOT NULL` | Ngày kết thúc (`> ngay_bat_dau`) |
| `ngay_bat_dau_nhap_diem` | `date` | `NULL` | Mốc ngày cho phép giảng viên nhập/chốt điểm |
| `mo_dang_ky_luc` | `datetime` | `NOT NULL` | Thời điểm mở cổng SV tự đăng ký |
| `dong_dang_ky_luc` | `datetime` | `NOT NULL` | Thời điểm đóng cổng đăng ký (`> mo_dang_ky_luc`) |
| `trang_thai` | `varchar(20)` | `NOT NULL` | `UPCOMING`, `ONGOING`, `CLOSED` |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm (bị chặn nếu kỳ `CLOSED` hoặc còn lớp HP) |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### C2. Bảng `phong_hoc` & `tiet_hoc`

#### Bảng `phong_hoc`
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Phòng học |
| `ma_phong` | `varchar(20)` | `NOT NULL, UNIQUE` | Mã phòng |
| `ten_phong` | `varchar(255)` | `NOT NULL` | Tên phòng học |
| `suc_chua` | `smallint unsigned` | `NOT NULL` | Sức chứa tối đa (`> 0`) |
| `trang_thai` | `boolean` | `NOT NULL, DEFAULT true` | Trạng thái sẵn sàng sử dụng |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

#### Bảng `tiet_hoc`
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Tiết học |
| `so_tiet` | `smallint unsigned` | `NOT NULL, UNIQUE` | Số thứ tự tiết (`1..15`) |
| `ca` | `varchar(10)` | `NOT NULL` | Buổi/ca: `SANG`, `CHIEU`, `TOI` |
| `gio_bat_dau` | `time` | `NOT NULL` | Giờ bắt đầu tiết |
| `gio_ket_thuc` | `time` | `NOT NULL` | Giờ kết thúc tiết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

### C3. Bảng `lop_hoc_phan`

**Giải thích:** Đại diện cho một lớp giảng dạy cụ thể của một `mon_hoc` trong một `hoc_ky`.  
**Mục đích tạo:** Thực thể trung tâm gắn giảng viên giảng dạy, sĩ số tối đa, buổi học, đăng ký sinh viên và trạng thái chốt điểm.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Lớp học phần |
| `ma_lop_hp` | `varchar(30)` | `NOT NULL` | Mã lớp HP (`UNIQUE(hoc_ky_id, ma_lop_hp)`), VD: `68PM2-396602` |
| `mon_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> mon_hoc.id (RESTRICT)` | Môn học |
| `hoc_ky_id` | `bigint unsigned` | `NOT NULL, FK -> hoc_ky.id (RESTRICT)` | Học kỳ |
| `giang_vien_id` | `bigint unsigned` | `NULL, FK -> giang_vien.id (RESTRICT)` | Giảng viên phụ trách (nullable khi mở theo CTĐT) |
| `si_so_toi_da` | `smallint unsigned` | `NOT NULL` | Sĩ số tối đa (`> 0`) |
| `si_so_hien_tai` | `smallint unsigned` | `NOT NULL, DEFAULT 0` | Bộ đếm sĩ số hiện tại phục vụ **Atomic Conditional Update** (`WHERE si_so_hien_tai < si_so_toi_da`) chống vượt sĩ số không cần `COUNT(*)` |
| `trang_thai` | `varchar(20)` | `NOT NULL` | `OPEN`, `CLOSED`, `CANCELLED` |
| `chot_diem_luc` | `datetime` | `NULL` | `NULL` = chưa chốt điểm; có giá trị = đã chốt |
| `chot_diem_boi` | `bigint unsigned` | `NULL, FK -> users.id (NULL ON DELETE)` | Người thực hiện chốt điểm |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú:** Từ Phase 3 (2026-12), `si_so_hien_tai` được cập nhật nguyên tử đồng thời khi đăng ký/hủy học phần (`qllh:dong-bo-si-so-lop` dùng đối soát định kỳ), giúp đạt **347–409 req/s** và **0 vượt sĩ số** ở mốc 1.000 VU.

---

### C4. Bảng `buoi_hoc` & `lich_thi`

#### Bảng `buoi_hoc`
**Giải thích:** Từng buổi học cụ thể của một `lop_hoc_phan`, lưu ngày học, khung giờ/tiết, phòng, hình thức và liên kết dạy bù.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Buổi học |
| `lop_hoc_phan_id` | `bigint unsigned` | `NOT NULL, FK -> lop_hoc_phan.id (CASCADE)` | Lớp học phần chủ quản |
| `ngay_hoc` | `date` | `NOT NULL` | Ngày diễn ra buổi học |
| `tiet_bat_dau` / `tiet_ket_thuc` | `smallint unsigned` | `NULL` | Tiết bắt đầu / kết thúc |
| `gio_bat_dau` / `gio_ket_thuc` | `time` | `NOT NULL` | Giờ bắt đầu / kết thúc (`gio_ket_thuc > gio_bat_dau`) |
| `phong_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> phong_hoc.id (RESTRICT)` | Phòng học |
| `buoi_goc_id` | `bigint unsigned` | `NULL, FK -> buoi_hoc.id (NULL ON DELETE)` | Buổi bị hủy được dạy bù (nếu là buổi dạy bù) |
| `trang_thai` | `varchar(20)` | `NOT NULL` | `SCHEDULED`, `DONE`, `CANCELLED` |
| `hinh_thuc` | `varchar(20)` | `NOT NULL, DEFAULT 'LY_THUYET'` | `LY_THUYET`, `THUC_HANH`, `TRUC_TUYEN` |
| `ly_do_huy` | `varchar(255)` | `NULL` | Lý do hủy buổi |
| `deleted_at` / `deleted_by` / `restored_by` | `timestamp` / `bigint` | `NULL` | Xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

#### Bảng `lich_thi`
**Giải thích:** Lưu lịch thi theo môn học và học kỳ, dùng chung phòng thi cho các lớp cùng môn trong học kỳ.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Lịch thi |
| `hoc_ky_id` | `bigint unsigned` | `NOT NULL, FK -> hoc_ky.id (RESTRICT)` | Học kỳ |
| `mon_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> mon_hoc.id (RESTRICT)` | Môn thi |
| `ngay_thi` | `date` | `NOT NULL` | Ngày thi |
| `tiet_bat_dau` / `tiet_ket_thuc` | `smallint unsigned` | `NOT NULL` | Tiết thi |
| `gio_bat_dau` / `gio_ket_thuc` | `time` | `NOT NULL` | Giờ thi |
| `phong_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> phong_hoc.id (RESTRICT)` | Phòng thi |
| `dot_thi` | `varchar(50)` | `NULL` | Nhãn đợt thi (Giữa kỳ / Cuối kỳ) |
| `ghi_chu` | `varchar(255)` | `NULL` | Ghi chú |
| `deleted_at` | `timestamp` | `NULL` | Xóa mềm |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

---

## NHÓM D: ĐĂNG KÝ HỌC PHẦN, ĐIỂM DANH & ĐIỂM

### D1. Bảng `dang_ky_hoc_phan`

**Giải thích:** Ghi nhận mối quan hệ đăng ký học giữa `sinh_vien` và `lop_hoc_phan`.  
**Mục đích tạo:** Quản lý vòng đời đăng ký/hủy học phần và làm khóa cha cho bảng `diem_danh` và `diem`.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Đăng ký |
| `sinh_vien_id` | `bigint unsigned` | `NOT NULL, FK -> sinh_vien.id (RESTRICT)` | Sinh viên đăng ký |
| `lop_hoc_phan_id` | `bigint unsigned` | `NOT NULL, FK -> lop_hoc_phan.id (RESTRICT)` | Lớp học phần (`UNIQUE(sinh_vien_id, lop_hoc_phan_id)`) |
| `trang_thai` | `varchar(20)` | `NOT NULL` | `ACTIVE` hoặc `CANCELLED` |
| `dang_ky_boi` | `bigint unsigned` | `NOT NULL, FK -> users.id` | Người thực hiện đăng ký |
| `dang_ky_luc` | `datetime` | `NOT NULL` | Mốc thời gian đăng ký (dùng xét buổi điểm danh BR-27) |
| `huy_boi` | `bigint unsigned` | `NULL, FK -> users.id` | Người thực hiện hủy |
| `huy_luc` | `datetime` | `NULL` | Thời điểm hủy |
| `ly_do_huy` | `varchar(255)` | `NULL` | Lý do hủy |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú nghiệp vụ đăng ký (2026-12):** ngoài các ràng buộc sĩ số/trùng lịch, Service còn chặn bằng `SUBJECT_IN_PROGRESS` (đang học cùng môn ở học kỳ khác chưa có kết quả điểm), `SUBJECT_ALREADY_PASSED` (đã đạt môn/đã hoàn thành CTĐT) và `UNRESOLVED_DEBT_FOR_THESIS` (còn nợ môn khi đăng ký Đồ án tốt nghiệp).

---

### D2. Bảng `diem_danh`

**Giải thích:** Lưu kết quả chuyên cần của từng đăng ký học phần tại từng buổi học.  
**Mục đích tạo:** Tính tỷ lệ chuyên cần cho sinh viên và theo dõi lịch sử điểm danh giảng dạy.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Điểm danh |
| `buoi_hoc_id` | `bigint unsigned` | `NOT NULL, FK -> buoi_hoc.id (CASCADE)` | Buổi học |
| `dang_ky_hoc_phan_id` | `bigint unsigned` | `NOT NULL, FK -> dang_ky_hoc_phan.id (CASCADE)` | Đăng ký học phần (`UNIQUE(buoi_hoc_id, dang_ky_hoc_phan_id)`) |
| `trang_thai` | `varchar(20)` | `NOT NULL` | `PRESENT`, `LATE`, `ABSENT`, `EXCUSED` |
| `ghi_chu` | `varchar(255)` | `NULL` | Ghi chú của giảng viên/admin |
| `diem_danh_boi` | `bigint unsigned` | `NOT NULL, FK -> users.id` | Người lưu điểm danh |
| `diem_danh_luc` | `datetime` | `NOT NULL` | Thời điểm lưu điểm danh |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú:** Quyền sửa bị ràng buộc bởi cửa sổ `so_ngay_sua_diem_danh` (mặc định 7 ngày) đối với `GIANG_VIEN`.

---

### D3. Bảng `diem` & `lich_su_diem`

#### Bảng `diem`
**Giải thích:** Lưu 3 đầu điểm thành phần và các cột điểm tổng hợp đã quy đổi cho một `dang_ky_hoc_phan`.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Điểm |
| `dang_ky_hoc_phan_id` | `bigint unsigned` | `NOT NULL, UNIQUE, FK -> dang_ky_hoc_phan.id (CASCADE)` | Gắn 1–1 với đăng ký HP |
| `diem_chuyen_can` | `decimal(4,2)` | `NULL` | Điểm chuyên cần (`0.00–10.00`) |
| `diem_giua_ky` | `decimal(4,2)` | `NULL` | Điểm giữa kỳ (`0.00–10.00`) |
| `diem_cuoi_ky` | `decimal(4,2)` | `NULL` | Điểm cuối kỳ (`0.00–10.00`) |
| `diem_tong_ket` | `decimal(4,2)` | `NULL` | Tự động tính khi đủ 3 thành phần |
| `diem_chu` | `varchar(2)` | `NULL` | `A`, `B+`, `B`, `C+`, `C`, `D+`, `D`, `F` |
| `xep_loai` | `varchar(100)` | `NULL` | Nhãn xếp loại theo bảng quy đổi |
| `quy_doi_diem_id` | `bigint unsigned` | `NULL, FK -> quy_doi_diem.id` | Khóa tham chiếu cấu hình quy đổi học kỳ đã dùng |
| `diem_he_4` | `decimal(3,2)` | `NULL` | Điểm hệ 4 (`0.00–4.00`) |
| `ket_qua` | `varchar(20)` | `NULL` | `DAT` hoặc `KHONG_DAT` |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú cho `DO_AN` / `THUC_TAP`:** với hai loại học phần này, giảng viên nhập trực tiếp `diem_tong_ket` (thang 10, làm tròn 2 chữ số); `diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky` giữ `NULL`. Hệ thống quy đổi thẳng `diem_tong_ket` sang `diem_chu`, `diem_he_4`, `xep_loai`, `ket_qua`. Khi chốt điểm chỉ yêu cầu mọi đăng ký `ACTIVE` đã có `diem_tong_ket !== NULL`.

#### Bảng `lich_su_diem`
**Giải thích:** Audit log chi tiết mọi thay đổi giá trị từng trường điểm.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Lịch sử điểm |
| `diem_id` | `bigint unsigned` | `NOT NULL, FK -> diem.id (CASCADE)` | Bản ghi điểm tương ứng |
| `truong` | `varchar(30)` | `NOT NULL` | Tên trường điểm thay đổi |
| `gia_tri_cu` / `gia_tri_moi` | `varchar(50)` | `NULL` | Giá trị trước & sau sửa |
| `nguoi_sua_id` | `bigint unsigned` | `NOT NULL, FK -> users.id` | Người thực hiện sửa |
| `ly_do` | `varchar(255)` | `NULL` | Lý do (nếu có) |
| `thoi_diem` | `datetime` | `NOT NULL` | Thời điểm thay đổi |

---

## NHÓM E: CẤU HÌNH QUY CHẾ, NHẬT KÝ & THÔNG BÁO

### E1. Bảng `quy_doi_diem` & `cau_hinh`

#### Bảng `quy_doi_diem`
**Giải thích:** Lưu cấu hình quy đổi điểm và thời hạn sửa điểm danh **riêng cho từng học kỳ**, tránh làm thay đổi điểm lịch sử khi thay đổi quy chế ở kỳ mới.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Quy đổi điểm |
| `hoc_ky_id` | `bigint unsigned` | `NOT NULL, UNIQUE, FK -> hoc_ky.id (RESTRICT)` | Học kỳ áp dụng |
| `trong_so` | `json` | `NOT NULL` | Trọng số `{chuyen_can, giua_ky, cuoi_ky}` |
| `bang_quy_doi` | `json` | `NOT NULL` | Mảng các khoảng quy đổi phủ kín `0..10` |
| `so_ngay_sua_diem_danh` | `int unsigned` | `NOT NULL, DEFAULT 7` | Cửa sổ cho phép Giảng viên sửa điểm danh (ngày) |
| `quy_tac_lam_tron` | `varchar(30)` | `NOT NULL, DEFAULT 'HALF_UP_2'` | Quy tắc làm tròn |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

#### Bảng `cau_hinh`
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Cấu hình |
| `khoa` | `varchar(100)` | `NOT NULL, UNIQUE` | Khóa cấu hình (`diem.trong_so`, `diem.bang_quy_doi`, `diem.diem_danh.sua_trong_so_ngay`, `diem.ty_le_vang_cam_thi`) |
| `gia_tri` | `json` | `NOT NULL` | Giá trị cấu hình JSON |
| `mo_ta` | `varchar(255)` | `NULL` | Mô tả |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú cấm thi:** khóa `diem.ty_le_vang_cam_thi` (mặc định `20`, đơn vị `%`) quy định tỷ lệ vắng không phép tối đa. Hệ thống tính `so_tiet_vang_toi_da = floor(tong_so_tiet × ty_le / 100)`, chỉ cộng các buổi `DiemDanh::ABSENT`; vượt ngưỡng thì `duoc_du_thi = false` và hiển thị cảnh báo **Cấm thi** (không khóa ô nhập điểm).

---

### E2. Bảng `nhat_ky` & `notifications`

#### Bảng `nhat_ky`
**Giải thích:** Lưu dấu vết thao tác quản trị (Audit Log) toàn hệ thống.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Nhật ký |
| `doi_tuong_loai` | `varchar(50)` | `NOT NULL` | Tên bảng/đối tượng (`lop_hoc_phan`, `users`, `diem`...) |
| `doi_tuong_id` | `bigint unsigned` | `NOT NULL` | ID đối tượng tác động |
| `hanh_dong` | `varchar(50)` | `NOT NULL` | `TAO`, `CAP_NHAT`, `XOA`, `KHOI_PHUC`, `KHOA`, `MO_KHOA`, `DOI_TRANG_THAI`, `CHOT_DIEM` |
| `gia_tri_cu` / `gia_tri_moi` | `json` | `NULL` | Dữ liệu trước & sau thay đổi |
| `nguoi_thuc_hien_id` | `bigint unsigned` | `NULL, FK -> users.id (NULL ON DELETE)` | Tài khoản thực hiện |
| `ghi_chu` | `varchar(255)` | `NULL` | Lý do mở khóa điểm, lý do hủy buổi... |
| `thoi_diem` | `datetime` | `NOT NULL` | Thời điểm thực hiện |

#### Bảng `notifications`
**Giải thích:** Lưu thông báo trong ứng dụng cho từng người dùng theo chuẩn Laravel Database Notification Channel.
| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `char(36)` | `PK` (UUID) | Mã thông báo |
| `type` | `varchar(255)` | `NOT NULL` | Tên class Notification Laravel |
| `notifiable_type` / `notifiable_id` | `varchar(255)` / `bigint unsigned` | `NOT NULL` (Polymorphic index) | Đối tượng nhận (`App\Models\User` + `user.id`) |
| `data` | `text` (JSON) | `NOT NULL` | Payload (`ma_loai`, `tieu_de`, `noi_dung`, `duong_dan`, `du_lieu`) |
| `read_at` | `timestamp` | `NULL` | `NULL` = chưa đọc; có giá trị = thời điểm đã đọc |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

**Ghi chú:** Index `notifications_unread_lookup(notifiable_type, notifiable_id, read_at)` tối ưu đếm badge chưa đọc và truy vấn phân trang.

---

### Bảng hệ thống Laravel giữ nguyên
`personal_access_tokens` (lưu Sanctum Bearer tokens), `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.

---

## 1.2. Quan hệ giữa các bảng (Table Relationships)

> **Cách đọc:**
> - `"1 — 0..*"` nghĩa là một dòng ở **Bảng A** tương ứng với không hoặc nhiều dòng ở **Bảng B**, và mỗi dòng ở **Bảng B** thuộc về tối đa một dòng ở **Bảng A**.
> - `"1 — 0..1"` là quan hệ **một – một** (một bản ghi ở Bảng A gắn với tối đa một bản ghi ở Bảng B qua khóa ngoại có ràng buộc `UNIQUE`).
> - `"0..* — 0..*"` là quan hệ **nhiều – nhiều**, được cài đặt thông qua một **bảng trung gian** có khóa kết hợp `UNIQUE`.

### 1.2.1. Bảng tổng hợp toàn bộ mối quan hệ giữa các bảng

| STT | Bảng A (Thực thể cha) | Quan hệ | Bảng B (Thực thể con / đích) | Khóa ngoại / Bảng trung gian | Ý nghĩa nghiệp vụ & Quy tắc toàn vẹn (`ON DELETE`) |
|---|---|---|---|---|---|
| 1 | `users` | `1 — 0..1` | `sinh_vien` | `sinh_vien.user_id` (`UNIQUE`) | Mỗi hồ sơ sinh viên gắn đúng 1 tài khoản đăng nhập có `vai_tro = SINH_VIEN`. Khi xóa cứng `users` thì `CASCADE`; thực tế dùng xóa mềm đồng bộ cả hai bảng. |
| 2 | `users` | `1 — 0..1` | `giang_vien` | `giang_vien.user_id` (`UNIQUE`) | Mỗi hồ sơ giảng viên gắn đúng 1 tài khoản đăng nhập có `vai_tro = GIANG_VIEN`. tài khoản `ADMIN` không có bản ghi ở `sinh_vien` hay `giang_vien`. |
| 3 | `users` | `1 — 0..*` | `users` (Tự tham chiếu) | `users.deleted_by`, `users.restored_by` | Ghi nhận quản trị viên nào đã thực hiện xóa mềm hoặc khôi phục tài khoản (`NULL ON DELETE`). |
| 4 | `users` | `1 — 0..*` | `nhat_ky` | `nhat_ky.nguoi_thuc_hien_id` | Một người dùng (thường là Admin/Giảng viên) tạo ra nhiều dòng nhật ký kiểm toán hệ thống (`NULL ON DELETE`). |
| 5 | `users` | `1 — 0..*` | `notifications` | `notifications.(notifiable_type, notifiable_id)` | Quan hệ đa hình (Polymorphic): một tài khoản nhận không hoặc nhiều thông báo sự kiện học vụ trong ứng dụng. |
| 6 | `users` | `1 — 0..*` | `personal_access_tokens` | `personal_access_tokens.(tokenable_type, tokenable_id)` | Một tài khoản có thể có nhiều phiên đăng nhập Bearer Token Sanctum trên các thiết bị khác nhau. |
| 7 | `khoa` | `1 — 0..*` | `nganh` | `nganh.khoa_id` | Một Khoa quản lý nhiều Ngành đào tạo. Ràng buộc `RESTRICT ON DELETE`: không cho xóa Khoa khi còn Ngành trực thuộc. |
| 8 | `khoa` | `1 — 0..*` | `mon_hoc` | `mon_hoc.khoa_id` | Một Khoa phụ trách chuyên môn nhiều Môn học (`NULL ON DELETE`). |
| 9 | `nganh` | `1 — 0..*` | `giang_vien` | `giang_vien.nganh_id` | Một Ngành quy tụ nhiều Giảng viên thuộc chuyên ngành đó (`NULL ON DELETE`). |
| 10 | `nganh` | `1 — 0..*` | `lop_hanh_chinh` | `lop_hanh_chinh.nganh_id` | Một Ngành có nhiều Lớp hành chính theo từng khóa tuyển sinh (`NULL ON DELETE`; Khoa của lớp suy ra qua `nganh.khoa_id`). |
| 11 | `nganh` | `1 — 0..*` | `chuong_trinh_dao_tao` | `chuong_trinh_dao_tao.nganh_id` | Một Ngành có nhiều Chương trình đào tạo qua các khóa (`UNIQUE(nganh_id, khoa_hoc)`, `RESTRICT ON DELETE`). |
| 12 | `lop_hanh_chinh` | `1 — 0..*` | `sinh_vien` | `sinh_vien.lop_hanh_chinh_id` | Một Lớp hành chính gồm nhiều Sinh viên; một Sinh viên tại một thời điểm thuộc tối đa 1 Lớp hành chính (`NULL ON DELETE`, chặn xóa mềm lớp khi còn SV). |
| 13 | `chuong_trinh_dao_tao` | `1 — 0..*` | `chuong_trinh_mon` | `chuong_trinh_mon.chuong_trinh_id` | Một CTĐT chứa nhiều dòng phân bổ môn học theo kỳ thứ (`CASCADE ON DELETE`). |
| 14 | `mon_hoc` | `1 — 0..*` | `chuong_trinh_mon` | `chuong_trinh_mon.mon_hoc_id` | Một Môn học có thể nằm trong nhiều CTĐT của các ngành/khóa khác nhau (`RESTRICT ON DELETE`). |
| 15 | `chuong_trinh_dao_tao` | `0..* — 0..*` | `mon_hoc` | Qua bảng trung gian `chuong_trinh_mon` | Quan hệ nhiều–nhiều giữa CTĐT và Môn học. Ràng buộc `UNIQUE(chuong_trinh_id, mon_hoc_id)` đảm bảo một môn không bị khai báo trùng 2 lần trong cùng một CTĐT. |
| 16 | `mon_hoc` | `1 — 0..*` | `lop_hoc_phan` | `lop_hoc_phan.mon_hoc_id` | Một Môn học được mở thành nhiều Lớp học phần qua các học kỳ hoặc cho các lớp hành chính khác nhau (`RESTRICT ON DELETE`). |
| 17 | `hoc_ky` | `1 — 0..*` | `lop_hoc_phan` | `lop_hoc_phan.hoc_ky_id` | Một Học kỳ tổ chức nhiều Lớp học phần (`UNIQUE(hoc_ky_id, ma_lop_hp)`, `RESTRICT ON DELETE`). |
| 18 | `giang_vien` | `1 — 0..*` | `lop_hoc_phan` | `lop_hoc_phan.giang_vien_id` (nullable) | Một Giảng viên phụ trách giảng dạy nhiều Lớp học phần; lớp mới mở theo CTĐT có thể chưa gán giảng viên (`giang_vien_id = NULL`, `RESTRICT ON DELETE`). |
| 19 | `users` | `1 — 0..*` | `lop_hoc_phan` | `lop_hoc_phan.chot_diem_boi` | Tài khoản (Giảng viên hoặc Admin) thực hiện thao tác chốt bảng điểm lớp học phần (`NULL ON DELETE`). |
| 20 | `hoc_ky` | `1 — 0..1` | `quy_doi_diem` | `quy_doi_diem.hoc_ky_id` (`UNIQUE`) | Mỗi Học kỳ có đúng một bộ cấu hình trọng số điểm, thang quy đổi điểm chữ/hệ 4 và số ngày cho phép sửa điểm danh (`RESTRICT ON DELETE`). |
| 21 | `hoc_ky` | `1 — 0..*` | `lich_thi` | `lich_thi.hoc_ky_id` | Một Học kỳ có nhiều ca Lịch thi của các môn học (`RESTRICT ON DELETE`). |
| 22 | `mon_hoc` | `1 — 0..*` | `lich_thi` | `lich_thi.mon_hoc_id` | Một Môn học có thể được tổ chức một hoặc nhiều đợt thi (giữa kỳ, cuối kỳ) trong học kỳ (`RESTRICT ON DELETE`). |
| 23 | `phong_hoc` | `1 — 0..*` | `lich_thi` | `lich_thi.phong_hoc_id` | Một Phòng học được sử dụng cho nhiều ca thi ở các khung ngày/tiết không chồng lấn (`RESTRICT ON DELETE`). |
| 24 | `lop_hoc_phan` | `1 — 0..*` | `buoi_hoc` | `buoi_hoc.lop_hoc_phan_id` | Một Lớp học phần gồm nhiều Buổi học theo lịch hàng tuần hoặc buổi lẻ (`CASCADE ON DELETE`). |
| 25 | `phong_hoc` | `1 — 0..*` | `buoi_hoc` | `buoi_hoc.phong_hoc_id` | Một Phòng học phục vụ nhiều Buổi học; hệ thống kiểm tra chống trùng phòng cùng ngày & giao khung giờ/tiết (`RESTRICT ON DELETE`). |
| 26 | `buoi_hoc` | `1 — 0..*` | `buoi_hoc` (Tự tham chiếu) | `buoi_hoc.buoi_goc_id` | Buổi học dạy bù trỏ về buổi học gốc đã bị hủy (`CANCELLED`) thông qua `buoi_goc_id` (`NULL ON DELETE`). |
| 27 | `sinh_vien` | `1 — 0..*` | `dang_ky_hoc_phan` | `dang_ky_hoc_phan.sinh_vien_id` | Một Sinh viên thực hiện nhiều lượt đăng ký học phần qua các học kỳ (`RESTRICT ON DELETE`). |
| 28 | `lop_hoc_phan` | `1 — 0..*` | `dang_ky_hoc_phan` | `dang_ky_hoc_phan.lop_hoc_phan_id` | Một Lớp học phần nhận nhiều Sinh viên đăng ký (`UNIQUE(sinh_vien_id, lop_hoc_phan_id)`, giới hạn bởi `si_so_toi_da`, `RESTRICT ON DELETE`). |
| 29 | `sinh_vien` | `0..* — 0..*` | `lop_hoc_phan` | Qua bảng trung gian `dang_ky_hoc_phan` | Quan hệ nhiều–nhiều giữa Sinh viên và Lớp học phần kèm trạng thái `ACTIVE`/`CANCELLED` và dấu vết người đăng ký/người hủy. |
| 30 | `users` | `1 — 0..*` | `dang_ky_hoc_phan` | `dang_ky_hoc_phan.dang_ky_boi`, `huy_boi` | Lưu vết tài khoản thực hiện đăng ký hoặc hủy đăng ký (chính sinh viên tự thao tác hoặc Admin thao tác hộ). |
| 31 | `buoi_hoc` | `1 — 0..*` | `diem_danh` | `diem_danh.buoi_hoc_id` | Một Buổi học có danh sách bản ghi điểm danh của các sinh viên đang theo học lớp đó (`CASCADE ON DELETE`). |
| 32 | `dang_ky_hoc_phan` | `1 — 0..*` | `diem_danh` | `diem_danh.dang_ky_hoc_phan_id` | Một lượt đăng ký học phần có nhiều bản ghi điểm danh tương ứng với các buổi học diễn ra từ sau `dang_ky_luc` (`CASCADE ON DELETE`). |
| 33 | `buoi_hoc` | `0..* — 0..*` | `dang_ky_hoc_phan` | Qua bảng trung gian `diem_danh` | Mỗi giao điểm `(buoi_hoc_id, dang_ky_hoc_phan_id)` là duy nhất (`UNIQUE`), ghi nhận trạng thái chuyên cần `PRESENT`, `LATE`, `ABSENT`, `EXCUSED`. |
| 34 | `users` | `1 — 0..*` | `diem_danh` | `diem_danh.diem_danh_boi` | Ghi nhận tài khoản Giảng viên hoặc Admin đã thực hiện lưu điểm danh buổi học. |
| 35 | `dang_ky_hoc_phan` | `1 — 0..1` | `diem` | `diem.dang_ky_hoc_phan_id` (`UNIQUE`) | Mỗi lượt đăng ký học phần có tối đa 1 bản ghi Điểm tổng hợp (`diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky`, `diem_tong_ket`, `diem_chu`, `diem_he_4`, `ket_qua`, `CASCADE ON DELETE`). |
| 36 | `quy_doi_diem` | `1 — 0..*` | `diem` | `diem.quy_doi_diem_id` | Ghi nhận cấu hình quy đổi điểm của học kỳ đã dùng để tính ra kết quả điểm của sinh viên, bảo toàn điểm lịch sử khi quy chế kỳ sau thay đổi. |
| 37 | `diem` | `1 — 0..*` | `lich_su_diem` | `lich_su_diem.diem_id` | Một bản ghi Điểm có nhiều dòng lịch sử thay đổi cho từng cột điểm mỗi khi Giảng viên/Admin chỉnh sửa (`CASCADE ON DELETE`). |
| 38 | `users` | `1 — 0..*` | `lich_su_diem` | `lich_su_diem.nguoi_sua_id` | Ghi nhận tài khoản đã thực hiện chỉnh sửa điểm vào thời điểm tương ứng. |
| 39 | `users` | `1 — 0..*` | `user_role` | `user_role.user_id` | Một tài khoản có thể đảm nhiệm một hoặc nhiều vai trò RBAC (`user_role` là nguồn chân lý duy nhất; `CASCADE ON DELETE`). |
| 40 | `roles` | `1 — 0..*` | `user_role` | `user_role.role_id` | Một vai trò RBAC được gán cho nhiều tài khoản (`CASCADE ON DELETE`). |
| 41 | `khoa` | `1 — 0..*` | `user_role` | `user_role.khoa_id` (nullable) | Phạm vi Khoa bắt buộc cho `TRUONG_KHOA`; `NULL` đối với vai trò toàn trường (`NULL ON DELETE`). |
| 42 | `roles` | `0..* — 0..*` | `permissions` | Qua bảng trung gian `role_permission` | Ma trận phân quyền động ánh xạ mỗi vai trò với tập quyền chi tiết trong 26 quyền hệ thống. |

---

## NHÓM F: PHÂN QUYỀN ĐỘNG RBAC & CẤU TRÚC REDIS CACHE (Cập nhật 2026-12-25)

### F1. Bảng `roles`
**Giải thích:** Danh mục vai trò động của hệ thống (6 vai trò chuẩn: `ADMIN`, `GIANG_VIEN`, `SINH_VIEN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA` và hỗ trợ tạo thêm vai trò tùy chỉnh).  
**Mục đích tạo:** Gom nhóm tập quyền theo chức năng; 3 vai trò hệ thống gốc có `la_he_thong = true` nên bị khóa xóa (`409 SYSTEM_ROLE_LOCKED`).

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Vai trò |
| `ma_vai_tro` | `varchar(50)` | `NOT NULL, UNIQUE` | Mã vai trò IN HOA (`[A-Za-z0-9_]+`) |
| `ten_vai_tro` | `varchar(100)` | `NOT NULL` | Tên hiển thị tiếng Việt |
| `mo_ta` | `varchar(255)` | `NULL` | Mô tả trách nhiệm |
| `la_he_thong` | `boolean` | `NOT NULL, DEFAULT false` | Đánh dấu vai trò hệ thống gốc không được xóa |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

### F2. Bảng `permissions`
**Giải thích:** Danh mục **26 quyền** chi tiết chia 4 nhóm (`dao_tao`, `hoc_vu`, `khao_thi`, `he_thong`).  
**Mục đích tạo:** Đơn vị nhỏ nhất để Middleware `CheckQuyen` (`quyen:<ma_quyen>`) và 19 màn hình FE kiểm tra quyền. Quyền `catalog.manage` bao gồm quản lý danh mục đào tạo (Khoa, Ngành, Môn, CTĐT, Học kỳ, Phòng, **và Giảng viên**).

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính Quyền |
| `ma_quyen` | `varchar(100)` | `NOT NULL, UNIQUE` | Mã quyền, VD: `catalog.manage`, `exams.auto_schedule` |
| `nhom` | `varchar(50)` | `NOT NULL` | Nhóm chức năng (`dao_tao`, `hoc_vu`, `khao_thi`, `he_thong`) |
| `ten_quyen` | `varchar(150)` | `NOT NULL` | Tên hiển thị tiếng Việt |
| `mo_ta` | `varchar(255)` | `NULL` | Mô tả chi tiết |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

### F3. Bảng `role_permission`
**Giải thích:** Bảng trung gian N–M giữa `roles` và `permissions`.  
**Mục đích tạo:** Lưu tập quyền của từng vai trò.

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `role_id` | `bigint unsigned` | `PK, FK -> roles.id (CASCADE)` | Vai trò |
| `permission_id` | `bigint unsigned` | `PK, FK -> permissions.id (CASCADE)` | Quyền được cấp |

### F4. Bảng `user_role`
**Giải thích:** Bảng gán vai trò cho người dùng kèm phạm vi Khoa (`khoa_id`), là **nguồn chân lý duy nhất (Single Source of Truth)** cho vai trò & quyền hiệu lực.  
**Mục đích tạo:** Hỗ trợ đa vai trò, phạm vi Khoa cho `TRUONG_KHOA` và chuyển đổi vai trò tức thì (thu hồi toàn bộ Sanctum token của tài khoản bị đổi).

| Thuộc tính | Kiểu dữ liệu | Constraint | Ý nghĩa |
|---|---|---|---|
| `id` | `bigint unsigned` | `PK, AUTO_INCREMENT` | Khóa chính |
| `user_id` | `bigint unsigned` | `NOT NULL, FK -> users.id (CASCADE)` | Tài khoản người dùng |
| `role_id` | `bigint unsigned` | `NOT NULL, FK -> roles.id (CASCADE)` | Vai trò được gán |
| `khoa_id` | `bigint unsigned` | `NULL, FK -> khoa.id (NULL ON DELETE)` | Phạm vi Khoa (bắt buộc cho `TRUONG_KHOA`, `NULL` cho vai trò toàn trường) |
| `created_at` / `updated_at` | `timestamp` | `NULL` | Dấu thời gian |

### F5. Cấu trúc Bộ nhớ đệm Redis (Redis 7 Staging / Upstash Redis TLS DB 0 Production)

| Key Pattern | TTL | Mục đích | Cơ chế làm mới / Fallback |
|---|---|---|---|
| `sections:open:*` | 8 giây (`SECTIONS_CACHE_TTL`) | Cache danh sách lớp học phần đang mở (`X-Cache: HIT/MISS`) | Xóa khi mở/sửa/đóng lớp hoặc thay đổi sĩ số; tự fallback DB nếu Redis lỗi |
| `rbac:user:{id}:roles` | 10 phút | Cache danh sách mã vai trò RBAC hiệu lực | Xóa ngay qua `User::xoaCacheQuyen()` khi đổi vai trò + memoize theo request |
| `rbac:user:{id}:permissions` | 10 phút | Cache tập mã quyền hiệu lực của tài khoản | Xóa ngay khi sửa `role_permission` hoặc `user_role` |
| `rbac:user:{id}:khoa_ids` | 10 phút | Cache danh sách `khoa_id` phạm vi dữ liệu | Xóa ngay khi đổi phân công `TRUONG_KHOA` |

### 1.2.2. Các mối quan hệ suy dẫn có chủ đích (Không lưu khóa ngoại dư thừa để chống lệch dữ liệu)

1. **Khoa của Lớp hành chính và Giảng viên:** Không lưu `khoa_id` trực tiếp trên `lop_hanh_chinh` hay `giang_vien`, mà suy ra nhất quán qua `nganh.khoa_id` (`lop_hanh_chinh → nganh → khoa`).
2. **Khoa của Lớp học phần:** Không lưu `khoa_id` trên `lop_hoc_phan`, mà suy ra qua `mon_hoc.khoa_id` (`lop_hoc_phan → mon_hoc → khoa`).
3. **Giảng viên của Buổi học:** Không lưu lặp `giang_vien_id` trên `buoi_hoc`, mà suy ra qua `lop_hoc_phan.giang_vien_id` (`buoi_hoc → lop_hoc_phan → giang_vien`). Nhờ vậy khi đổi giảng viên phụ trách lớp học phần, toàn bộ lịch buổi học tự động cập nhật theo giảng viên mới mà không bao giờ lệch.
4. **Liên kết Lớp hành chính – Chương trình đào tạo khi mở lớp:** Suy ra qua cặp khóa tự nhiên `(nganh_id, khoa_hoc)` chung giữa `lop_hanh_chinh` và `chuong_trinh_dao_tao`.

