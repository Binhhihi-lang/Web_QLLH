# Đặc tả nghiệp vụ: Phân loại học phần, Điểm Đồ án/Thực tập, Cảnh báo Cấm thi & Tiến độ K66

> Tài liệu bổ sung quy tắc nghiệp vụ chính thức cho hệ thống QLLH (cập nhật 2026-12-09).
> Các quy tắc dưới đây tương ứng **BR-35 … BR-39** trong `docs/01-requirements.md` §6.

---

## 1. Phân loại học phần (`mon_hoc.loai_hoc_phan`)

Bảng `mon_hoc` sử dụng cột `loai_hoc_phan` (`VARCHAR(20)`, mặc định `LY_THUYET`) với 4 giá trị chuẩn:

| Giá trị | Ý nghĩa | Lịch học & Phòng học | Hình thức chấm điểm |
|---|---|---|---|
| `LY_THUYET` | Học phần lý thuyết (bao gồm các môn `... + Đồ án` có `so_tiet_ly_thuyet > 0`) | Có lịch học & phòng học bình thường | 3 đầu điểm thành phần (`CC`, `GK`, `CK`) → tự tính `diem_tong_ket` |
| `THUC_HANH` | Học phần thực hành/thí nghiệm thuần (`so_tiet_ly_thuyet = 0`, không phải Đồ án/Thực tập) | Có lịch học & phòng học | 3 đầu điểm thành phần (`CC`, `GK`, `CK`) → tự tính `diem_tong_ket` |
| `DO_AN` | Đồ án môn học thuần & Đồ án tốt nghiệp (`so_tiet_ly_thuyet = 0`, tên Đồ án) | Có buổi hướng dẫn nếu xếp lịch | **Chỉ nhập trực tiếp `diem_tong_ket`** (`CC`, `GK`, `CK` để trống `null`) |
| `THUC_TAP` | Thực tập tốt nghiệp tại doanh nghiệp/cơ sở ngoài trường | **Không có lịch học, không có phòng học** (chặn sinh/tạo buổi học, lọc khỏi thời khóa biểu & kiểm tra trùng lịch) | **Chỉ nhập trực tiếp `diem_tong_ket`** (`CC`, `GK`, `CK` để trống `null`) |

### Quy tắc quy đổi & chốt điểm cho `DO_AN` và `THUC_TAP`
- Giảng viên/Khoa nhập trực tiếp **Điểm tổng kết** thang 10 (làm tròn tối đa 2 chữ số thập phân).
- Hệ thống giữ `diem_chuyen_can = null`, `diem_giua_ky = null`, `diem_cuoi_ky = null` và quy đổi trực tiếp `diem_tong_ket` sang `diem_chu`, `diem_he_4`, `xep_loai`, `ket_qua` (`DAT` nếu đạt ngưỡng qua môn ≥ 4.0 / điểm `D` trở lên, ngược lại `KHONG_DAT`).
- Khi **Chốt điểm** lớp `DO_AN` hoặc `THUC_TAP`: chỉ yêu cầu mọi sinh viên `ACTIVE` đã có `diem_tong_ket !== null`.

---

## 2. Cảnh báo điều kiện dự thi / Cấm thi (`duoc_du_thi`) theo quy chế HUCE

Căn cứ Quy chế đào tạo trình độ đại học hệ tín chỉ HUCE (QĐ `1053/QĐ-ĐHXDHN` và đề cương học phần):

- **Ngưỡng cấu hình:** Lưu trong bảng `cau_hinh` dưới khóa `diem.ty_le_vang_cam_thi`, mặc định `20` (đơn vị `%`), có thể thay đổi linh hoạt không cần sửa code.
- **Số tiết chuẩn của học phần (`tong_so_tiet`):**
  - Lấy `so_tiet_ly_thuyet + so_tiet_thuc_hanh` trên bảng `mon_hoc` (nếu bằng 0 thì fallback `so_tin_chi × 15`).
  - Quy đổi tham chiếu (3 tiết/buổi):
    - 1 TC (15 tiết) → tối đa 3 tiết (1 buổi)
    - 2 TC (30 tiết) → tối đa 6 tiết (2 buổi)
    - 3 TC (45 tiết) → tối đa 9 tiết (3 buổi)
    - 4 TC (60 tiết) → tối đa 12 tiết (4 buổi)
- **Cách tính số tiết vắng (`so_tiet_vang`):**
  - **Chỉ tính các buổi Vắng không phép (`DiemDanh::ABSENT`)**; vắng có phép (`EXCUSED`), đi muộn (`LATE`) và có mặt (`PRESENT`) không tính vào số tiết vắng cấm thi.
  - Số tiết mỗi buổi lấy theo `(buoi_hoc.tiet_ket_thuc - buoi_hoc.tiet_bat_dau + 1)` (fallback `3` nếu thiếu tiết).
- **Công thức xét cảnh báo:**
  - `so_tiet_vang_toi_da = floor(tong_so_tiet × ty_le_vang_cam_thi / 100)`
  - Nếu môn thuộc nhóm `DO_AN` hoặc `THUC_TAP`: `duoc_du_thi = null` (không áp dụng cảnh báo thi hết môn).
  - Nếu môn `LY_THUYET` hoặc `THUC_HANH`:
    - `duoc_du_thi = (so_tiet_vang <= so_tiet_vang_toi_da)`
    - Nếu `duoc_du_thi === false`: hiển thị cột cảnh báo **`Cấm thi`** (màu đỏ) kèm lý do `"Vắng không phép X/Y tiết (tối đa Z tiết)"`.
  - **Không khóa ô nhập điểm:** Cột `duoc_du_thi` đóng vai trò cảnh báo trực quan cho giảng viên và sinh viên; giảng viên vẫn có toàn quyền nhập/chỉnh sửa điểm.

---

## 3. Nghiệp vụ đăng ký học phần

1. **Điều kiện đăng ký Đồ án tốt nghiệp:**
   - Sinh viên bắt buộc phải trả nợ hết tất cả các môn chưa đạt (`KHONG_DAT` chưa có kết quả `DAT` thay thế) và hoàn thành toàn bộ các môn học phần bắt buộc ở các kỳ trước kỳ Đồ án trong chương trình đào tạo mới được phép đăng ký lớp Đồ án tốt nghiệp (`422 UNRESOLVED_DEBT_FOR_THESIS`).
2. **Sinh viên vượt lộ trình chính khóa (ví dụ K66 > 8 kỳ) — Phương án 1:**
   - Nếu sinh viên **đã hoàn thành toàn bộ CTĐT** (không còn môn nợ `F` và đã đạt mọi môn bắt buộc trong CTĐT): chặn đăng ký thêm (`409 SUBJECT_ALREADY_PASSED`), đồng thời giao diện ẩn tab Học lại / Học cải thiện.
   - Nếu sinh viên **vẫn còn môn nợ chưa hoàn thành** (chưa đủ điều kiện tốt nghiệp): được phép đăng ký **Học lại** (môn `F`) và **Học cải thiện** (môn đã `DAT` nhưng điểm `< C`, tức `D`/`D+`), chỉ chặn các môn đã đạt từ `C` trở lên (`diem_he_4 >= 2.0`).
3. **Chặn trùng môn đang học:** Nếu sinh viên đang có đăng ký `ACTIVE` cùng môn ở kỳ khác chưa có điểm (`ket_qua = null`) → chặn (`409 SUBJECT_IN_PROGRESS`).

---

## 4. Quy ước hiển thị giao diện học vụ

- **Đăng ký của tôi (`/dang-ky-cua-toi`):** Chỉ hiển thị học phần theo đúng **học kỳ đang chọn** (mặc định tự động chọn học kỳ hiện hành/đang mở; bỏ lựa chọn "Tất cả học kỳ").
- **Đăng ký học phần (`/dang-ky-hoc-phan`):** Card Lớp học phần hiển thị đủ 7 cột (`STT`, `Mã LHP`, `Tên lớp học phần`, `Lớp dự kiến`, `Sĩ số tối đa`, `Đã đăng ký`, `Trạng thái`), Card Chi tiết lịch học ở dưới hiển thị cả **khung giờ** và **khoảng thời gian học** kèm lưới thời khóa biểu tuần.
- **Ẩn cảnh báo đóng sổ đối với Sinh viên:** Thông báo `"Học kỳ đã đóng..."` chỉ hiển thị cho `ADMIN` và `GIANG_VIEN` (vai trò có quyền chỉnh sửa), không hiển thị cho `SINH_VIEN`.
