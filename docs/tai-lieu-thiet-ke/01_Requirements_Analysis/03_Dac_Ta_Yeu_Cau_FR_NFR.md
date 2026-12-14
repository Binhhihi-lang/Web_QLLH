# 03 — ĐẶC TẢ YÊU CẦU CHỨC NĂNG, PHI CHỨC NĂNG & QUY TẮC NGHIỆP VỤ (FR / NFR / BR)

**Hệ thống:** Quản lý Lớp học (QLLH)  
**Phiên bản:** 2.0

---

## 1. Yêu cầu Chức năng (Functional Requirements — FR)

### FR-01: Xác thực, Phân quyền theo Cổng & Hồ sơ cá nhân
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-01.01** | Đăng nhập tách 3 cổng theo vai trò | Hệ thống cung cấp 3 route đăng nhập độc lập: `/dang-nhap/sinh-vien`, `/dang-nhap/giang-vien`, `/dang-nhap/admin`, mỗi cổng có hình nền và giao diện phân biệt. Khi gọi `POST /api/auth/login`, FE truyền `vai_tro` của cổng; Backend kiểm tra tài khoản hợp lệ, đang hoạt động (`trang_thai = true`), có vai trò hợp lệ (`403 FORBIDDEN` nếu thiếu vai trò) và khớp với vai trò cổng (`403 ROLE_MISMATCH` nếu đăng nhập nhầm cổng). | Tất cả |
| **FR-01.02** | Đăng xuất kèm xác nhận | Khi người dùng bấm nút Đăng xuất trên thanh tiêu đề hoặc thanh bên, hệ thống mở hộp thoại xác nhận (`app-confirm-dialog`). Chỉ khi người dùng xác nhận mới gọi `POST /api/auth/logout`, xóa token Sanctum và điều hướng về đúng cổng đăng nhập theo vai trò vừa đăng xuất. | Tất cả |
| **FR-01.03** | Đổi mật khẩu & Bắt buộc lần đầu | Cho phép đổi mật khẩu (`POST /api/auth/change-password`). Tài khoản có cờ `must_change_password = true` bị middleware `doi.mat.khau` chặn (`403 MUST_CHANGE_PASSWORD`) ở mọi API nghiệp vụ cho tới khi đổi mật khẩu thành công. | Tất cả |
| **FR-01.04** | Phân quyền hai lớp | Lớp 1 (`vai.tro` middleware) chặn theo vai trò tại route; Lớp 2 (Laravel Policy) kiểm tra quyền sở hữu dữ liệu. `Gate::before` cấp quyền vượt Policy cho `ADMIN` nhưng vẫn tuân thủ ràng buộc khóa học kỳ `CLOSED`. | ADMIN |
| **FR-01.05** | Quản lý tài khoản người dùng | `ADMIN` tạo, cập nhật, khóa/mở khóa (`trang_thai`), đặt lại mật khẩu, xóa mềm và thao tác hàng loạt trên tài khoản `users`. | ADMIN |
| **FR-01.06** | Cập nhật hồ sơ & Ảnh đại diện | Người dùng xem/cập nhật thông tin liên hệ cá nhân cho phép (`PUT /api/me`), tải lên ảnh đại diện lên Cloudinary (`POST /api/me/avatar`) hoặc gỡ ảnh (`DELETE /api/me/avatar`). | Tất cả |

### FR-02: Quản lý Sinh viên
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-02.01** | CRUD & Lọc Sinh viên | Tìm kiếm theo `ma_sv`, `ho_ten`, `email`, lọc theo `lop_hanh_chinh_id`, `trang_thai`; phân trang chuẩn hóa; tự động tạo tài khoản `users` đồng bộ khi tạo mới sinh viên. | ADMIN |
| **FR-02.02** | Xem sinh viên theo phạm vi | `ADMIN` xem toàn bộ; `GIANG_VIEN` chỉ xem sinh viên có đăng ký `ACTIVE` trong lớp học phần mình phụ trách; `SINH_VIEN` chỉ xem chính mình (`SinhVienPolicy`). | ADMIN, GIANG_VIEN, SINH_VIEN |
| **FR-02.03** | Thao tác hàng loạt & Xóa mềm | Khóa/mở khóa hoặc xóa mềm nhiều sinh viên đồng thời (`bulk-status`, `bulk-delete`); đồng bộ khóa/xóa mềm bản ghi `users` tương ứng. | ADMIN |

### FR-03: Quản lý Giảng viên & Lớp hành chính
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-03.01** | CRUD Giảng viên | Quản lý hồ sơ giảng viên (`ma_gv`, `ho_ten`, `email`, `so_dien_thoai`, `nganh_id`), liên kết `users` duy nhất; chặn xóa nếu còn phụ trách lớp học phần thuộc học kỳ chưa `CLOSED` (`409 DELETE_BLOCKED`). | ADMIN |
| **FR-03.02** | CRUD Lớp hành chính | Quản lý lớp theo `nganh_id` và `khoa_hoc` (ví dụ `K68`), `nam_nhap_hoc`; giảng viên chỉ xem được lớp hành chính có sinh viên thuộc lớp mình dạy (`LopHanhChinhPolicy`). | ADMIN, GIANG_VIEN |

### FR-04: Quản lý Khoa, Ngành, Môn học & Chương trình đào tạo
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-04.01** | Danh mục 2 cấp Khoa & Ngành | Quản lý `khoa` (`ma_khoa`, `ten_khoa`) và `nganh` (`khoa_id`, `ma_nganh`, `ten_nganh`); chặn xóa khoa nếu còn ngành trực thuộc. | ADMIN |
| **FR-04.02** | CRUD Môn học (duy nhất tên & mã) | Quản lý môn học (`ma_mon`, `ten_mon`, `so_tin_chi` 1–10, `so_tiet_ly_thuyet`, `so_tiet_thuc_hanh`, `loai_hoc_phan`, `khoa_id`). `loai_hoc_phan` nhận 4 giá trị `LY_THUYET`, `THUC_HANH`, `DO_AN`, `THUC_TAP`; hệ thống tự suy luận khi tạo mới nếu không nhập. **Ràng buộc:** cả `ma_mon` và `ten_mon` phải là duy nhất trên toàn bảng `mon_hoc` (các học phần tiếp nối phải đặt tên phân biệt, ví dụ `Vật lý 1`, `Vật lý 2`). | ADMIN |
| **FR-04.03** | Quản lý Chương trình đào tạo (CTĐT) | Mỗi cặp `(nganh_id, khoa_hoc)` có tối đa 1 CTĐT gồm `so_nam` (mặc định 4.0), `so_ky` (mặc định 8) và danh sách môn (`chuong_trinh_mon` với `ky_thu` 1..10, `bat_buoc`, `loai_mon` ∈ {`BAT_BUOC`, `TU_CHON`, `DIEU_KIEN`}, `nhom_tu_chon`, `to_hop_tu_chon`). Một môn chỉ xuất hiện tối đa 1 lần trong một CTĐT (`unique(chuong_trinh_id, mon_hoc_id)`). Tổng tín chỉ tối thiểu của CTĐT tính bằng `App\Support\TongTinChiToiThieu` (không lưu cột riêng). | ADMIN |

### FR-05: Quản lý Học kỳ, Phòng học & Lớp học phần
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-05.01** | Vòng đời Học kỳ | Quản lý học kỳ (`ma_hoc_ky`, `nam_hoc`, `ky_thu`, `ngay_bat_dau`, `ngay_ket_thuc`, `ngay_bat_dau_nhap_diem`, `mo_dang_ky_luc`, `dong_dang_ky_luc`). Vòng đời chỉ tiến `UPCOMING → ONGOING → CLOSED`; tối đa 1 kỳ `ONGOING` tại một thời điểm. | ADMIN |
| **FR-05.02** | CRUD Phòng học & Khung tiết | Quản lý phòng (`ma_phong`, `ten_phong`, `suc_chua > 0`) và danh mục Khung tiết 1–15 (`tiet_hoc` chia ca `SANG`, `CHIEU`, `TOI`). | ADMIN |
| **FR-05.03** | Quản lý Lớp học phần & Bộ lọc tìm kiếm | Tạo/sửa/đổi trạng thái/xóa mềm lớp học phần; gán/gỡ giảng viên (`giang_vien_id` nullable). Lớp của môn `THUC_TAP` không có lịch học/phòng học: hệ thống lọc khỏi thời khoá biểu và chặn tạo buổi học. Trên màn danh sách `/lop-hoc-phan`, các bộ lọc **Học kỳ**, **Môn học**, **Giảng viên** dùng điều khiển kết hợp tìm kiếm và dropdown (`app-chon-tim-kiem`). | ADMIN, GIANG_VIEN, SINH_VIEN |
| **FR-05.04** | Mở lớp học phần theo Chương trình đào tạo | Cho phép chọn Ngành, Khóa học, Học kỳ mở lớp và Lớp hành chính áp dụng; tính kỳ thứ tự động hoặc cho phép tùy chỉnh kỳ thứ thủ công. Quản trị viên tick chọn các môn muốn mở, nhập sĩ số chung hoặc sĩ số riêng từng lớp, chỉnh mã lớp gợi ý (`<Mã lớp HC>-<Mã môn>`), tìm kiếm chọn giảng viên phụ trách (`app-chon-tim-kiem`). Hệ thống kiểm tra trùng lặp theo `(hoc_ky_id, mon_hoc_id, ma_lop_hp)` (idempotent theo từng lớp hành chính/mã lớp) để tránh nhân đôi lớp khi bấm lại nhưng vẫn cho phép cùng môn chung được mở ở các khóa/lớp hành chính khác nhau trong cùng học kỳ. Giao diện table & modal thiết kế responsive. | ADMIN |

### FR-06: Xếp lịch học, Buổi học & Lịch thi
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-06.01** | Tạo buổi học đơn lẻ & định kỳ | Tạo buổi học theo ngày, khung tiết (`tiet_bat_dau`..`tiet_ket_thuc`), phòng học và hình thức (`LY_THUYET`, `THUC_HANH`, `TRUC_TUYEN`); kiểm tra xung đột phòng học và lịch giảng viên (`409 SCHEDULE_CONFLICT`). Không cho tạo buổi học cho lớp có môn `THUC_TAP` (`409 INTERNSHIP_NO_SCHEDULE`). | ADMIN |
| **FR-06.02** | Hủy buổi, Mở lại & Dạy bù | Hủy buổi kèm lý do (`CANCELLED`), mở lại buổi (`SCHEDULED`) hoặc tạo buổi dạy bù liên kết `buoi_goc_id`; tự động phát thông báo tới sinh viên và giảng viên lớp học phần. | ADMIN |
| **FR-06.03** | Lịch tổng hợp & Lịch thi | Xem lịch học tổng hợp (`GET /api/schedules`) theo tuần/học kỳ/vai trò; quản lý lịch thi (`lich_thi`) theo `(hoc_ky_id, mon_hoc_id, ngay_thi, tiet_bat_dau..tiet_ket_thuc, phong_hoc_id)` chống trùng phòng. | Tất cả (Xem), ADMIN (Ghi) |

### FR-07: Đăng ký học phần
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-07.01** | Sinh viên tự đăng ký & tự hủy | Sinh viên đăng ký vào lớp `OPEN` trong thời gian mở đăng ký (`[mo_dang_ky_luc, dong_dang_ky_luc]`), kiểm tra còn chỗ (`SECTION_FULL`), không trùng môn trong kỳ (`DUPLICATE_SUBJECT_IN_SEMESTER`), không trùng lịch (`SCHEDULE_CONFLICT`), chưa đạt môn trước đó (`SUBJECT_ALREADY_PASSED`), không đang học cùng môn ở kỳ khác chưa có điểm (`SUBJECT_IN_PROGRESS`). Đăng ký Đồ án tốt nghiệp bị chặn nếu còn nợ môn hoặc chưa xong môn bắt buộc kỳ trước (`UNRESOLVED_DEBT_FOR_THESIS`); sinh viên đã hoàn thành toàn bộ CTĐT bị chặn đăng ký thêm (`SUBJECT_ALREADY_PASSED`). Hủy chuyển `trang_thai = 'CANCELLED'`; bị chặn nếu đã có điểm/điểm danh (`HAS_GRADE_OR_ATTENDANCE`). | SINH_VIEN |
| **FR-07.02** | Admin đăng ký hộ & hủy hộ | Màn `/dang-ky` cung cấp bộ lọc **Học kỳ** kết hợp tìm kiếm (`app-chon-tim-kiem`) cùng 3 dropdown tìm kiếm **Lớp học phần**, **Ngành**, **Sinh viên** (tổng 4 dropdown đều có tìm kiếm). Cho phép đăng ký nhanh 1 sinh viên hoặc hàng loạt theo lớp hành chính, và phát thông báo cho sinh viên. Admin được bỏ qua giới hạn đợt đăng ký nhưng vẫn chịu các kiểm tra trùng môn, sĩ số, đã đạt môn và điều kiện Đồ án tốt nghiệp. | ADMIN |

### FR-08: Điểm danh
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-08.01** | Lưu & Xem điểm danh theo buổi | Điểm danh sinh viên đăng ký `ACTIVE` có `dang_ky_luc <= thời điểm buổi học` với 4 trạng thái (`PRESENT`, `LATE`, `ABSENT`, `EXCUSED`). | ADMIN, GIANG_VIEN |
| **FR-08.02** | Giới hạn cửa sổ sửa điểm danh (7 ngày) | Thời hạn chỉnh sửa điểm danh mặc định là `so_ngay_sua_diem_danh = 7` ngày kể từ `buoi_hoc.ngay_hoc` (cấu hình trên `quy_doi_diem` của học kỳ hoặc `cau_hinh`). Nếu đã quá `N` ngày: **`GIANG_VIEN` bị chặn** (`409 ATTENDANCE_EDIT_EXPIRED`, `co_the_diem_danh = false` trên resource), trong khi **`ADMIN` vẫn được phép** hiệu chỉnh nếu học kỳ chưa `CLOSED`. | ADMIN, GIANG_VIEN |
| **FR-08.03** | Theo dõi chuyên cần cá nhân | Sinh viên xem chi tiết điểm danh và tỷ lệ chuyên cần từng môn học tại `/diem-danh-cua-toi`. | SINH_VIEN |

### FR-09: Quản lý Điểm, Quy đổi, Chốt & Mở khóa điểm
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-09.01** | Nhập điểm & Tính điểm tự động | Nhập 3 đầu điểm (`diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky` trong `0..10`) sau `hoc_ky.ngay_bat_dau_nhap_diem`; hệ thống tự tính `diem_tong_ket`, `diem_chu`, `diem_he_4`, `xep_loai`, `ket_qua` theo `quy_doi_diem` của học kỳ và ghi `lich_su_diem`. Riêng học phần `DO_AN`/`THUC_TAP` chỉ nhập trực tiếp `diem_tong_ket`; `diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky` giữ `null`. | ADMIN, GIANG_VIEN |
| **FR-09.02** | Chốt điểm & Khóa chỉnh sửa | Giảng viên hoặc Admin chốt điểm lớp học phần khi lớp có sinh viên `ACTIVE` và đủ 3 đầu điểm; riêng lớp `DO_AN`/`THUC_TAP` chỉ yêu cầu mọi sinh viên `ACTIVE` đã có `diem_tong_ket`. Gán `chot_diem_luc`, `chot_diem_boi` và gửi thông báo tới sinh viên. | ADMIN, GIANG_VIEN |
| **FR-09.03** | Admin mở khóa điểm | Khi lớp đã chốt điểm (`da_chot_diem = true`) và học kỳ chưa đóng (`trang_thai !== 'CLOSED'`), chỉ **`ADMIN`** nhìn thấy nút **Mở khóa điểm** trên màn chi tiết lớp & bảng điểm, bắt buộc nhập lý do (`ly_do`), gọi `POST /api/sections/{id}/unlock` để gỡ khóa điểm và ghi log `nhat_ky` (`MO_KHOA`). | ADMIN |
| **FR-09.04** | Xem điểm & GPA/CPA Sinh viên | Sinh viên xem điểm từng học phần kèm điểm trung bình lớp (`diem_tb_lop`), GPA từng kỳ và CPA tích lũy trên `/diem-cua-toi`; kèm cảnh báo điều kiện dự thi (`duoc_du_thi`, `so_tiet_vang`, `so_tiet_vang_toi_da`, `ly_do_cam_thi`) theo BR-36. | SINH_VIEN |

### FR-10: Dashboard, Thông báo & Quản trị Hệ thống
| Mã | Tên yêu cầu | Mô tả chi tiết | Actor |
|---|---|---|---|
| **FR-10.01** | Dashboard riêng 3 vai trò | `/dashboard` hiển thị đúng giao diện tương ứng `ADMIN`, `GIANG_VIEN`, `SINH_VIEN` kèm bộ lọc học kỳ thống nhất. | Tất cả |
| **FR-10.02** | Thông báo có phân trang & cập nhật chưa đọc | Màn `/thong-bao` hiển thị danh sách thông báo theo trang dùng component phân trang dùng chung `<app-pagination>` (hỗ trợ chuyển trang, chọn số dòng mỗi trang lên đến 100), đọc từng tin hoặc đánh dấu tất cả đã đọc. Header gọi định kỳ `GET /api/notifications/unread-count` (mặc định 30 giây, cấu hình được), dừng polling khi tab ẩn (`document.visibilityState`) và hiện toast khi số chưa đọc tăng. | Tất cả |
| **FR-10.03** | Menu động, Cấu hình, Thùng rác & Nhật ký | `ADMIN` cấu hình quy đổi điểm mặc định/theo học kỳ, quản lý menu động theo mảng vai trò, khôi phục dữ liệu xóa mềm tại `/thung-rac` và tra cứu nhật ký tác động hệ thống tại `/nhat-ky`. | ADMIN |

---

## 2. Yêu cầu Phi chức năng (Non-Functional Requirements — NFR)

| Mã | Nhóm | Yêu cầu chi tiết | Tiêu chuẩn kiểm chứng |
|---|---|---|---|
| **NFR-01** | Bảo mật xác thực | Mật khẩu băm bằng `bcrypt`; API xác thực bằng Sanctum Bearer token (hạn 7 ngày); giới hạn tốc độ đăng nhập `5 request / phút / IP` (`429 TOO_MANY_REQUESTS`); chặn `ROLE_MISMATCH` ngay từ tầng login. | Unit/Feature test `XacThucTest` |
| **NFR-02** | Toàn vẹn dữ liệu & Đồng thời | Các thao tác đa bước (đăng ký học phần, mở lớp theo CTĐT, lưu điểm hàng loạt, chốt/mở khóa điểm, xóa kéo theo) bọc trong `DB::transaction()` và dùng khóa bi quan `lockForUpdate()` khi kiểm tra sĩ số lớp học phần. | Transaction & concurrency safety |
| **NFR-03** | Hiệu năng truy vấn | Tránh N+1 query bằng `with()` / `withCount()` / aggregation subquery. **Baseline đo 2026-12-13** trên DB local (1.878 lớp học phần, 32.062 buổi học, 83.519 đăng ký, 1.407.583 bản ghi điểm danh): `GET /api/me/grades` chạy **10 query, ~459 ms** khi app nối MySQL Docker local; **~2,1 s** khi app nối DB ở xa (RTT ~200–285 ms/query). Khuyến nghị production đặt DB cùng vùng với app và chạy PHP-FPM thay `php artisan serve` để tránh nghẽn đơn luồng. | Benchmark & Laravel query budget test |
| **NFR-04** | Khả năng đáp ứng (Responsive UI) | Giao diện Angular hỗ trợ mượt trên Desktop (`1440px`), Tablet (`768px`) và Mobile (`390px`); các bảng dữ liệu lớn và modal cấu hình (như `/lop-hoc-phan/mo-theo-chuong-trinh`) tự thích ứng cuộn ngang/stack cột mà không vỡ bố cục. | Visual inspection & CSS responsive tokens |
| **NFR-05** | Chuẩn hóa Envelope & Đa ngữ cảnh API | Mọi response REST API tuân thủ envelope thống nhất `{success, message, data}` hoặc `{success, message, ma_loi, errors}` (không trả raw model). Thông báo lỗi trả bằng tiếng Việt rõ ràng. | `docs/04-api-contract.md` |
| **NFR-06** | Khả năng bảo trì & Kiểm thử | Tuân thủ Laravel Pint coding standard ở Backend, `standalone: true` + Signals ở Frontend; cổng chất lượng tự động `tools/qllh-gate.ps1` chạy PHPUnit + `ng build` + Vitest. | Quality Gate xanh trước khi bàn giao |

---

## 3. Quy tắc Nghiệp vụ Trọng tâm (Business Rules — BR)

| Mã | Quy tắc |
|---|---|
| **BR-01** | Mã định danh (`ma_sv`, `ma_gv`, `ma_lop`, `ma_mon`, `ma_hoc_ky`, `ma_phong`, `ma_khoa`, `ma_nganh`, `ma_ctdt`) là duy nhất **kể cả đối với bản ghi đã xóa mềm** (không tái sử dụng mã cũ). Ngoài ra `mon_hoc.ten_mon` là duy nhất để tránh nhầm lẫn học phần khác cấp độ. |
| **BR-02** | Không cho xóa cứng dữ liệu nghiệp vụ chính; dùng `SoftDeletes` kết hợp lưu `deleted_by`, `restored_by` và ghi `nhat_ky`. Khôi phục bản ghi con bị chặn nếu bản ghi cha còn đang ở trạng thái xóa mềm (`409 RESTORE_PARENT_DELETED`). |
| **BR-08** | Một sinh viên chỉ được giữ tối đa 1 đăng ký `ACTIVE` cho cùng một `mon_hoc_id` trong một `hoc_ky_id` (`DUPLICATE_SUBJECT_IN_SEMESTER`). |
| **BR-20** | Không xóa mềm `dang_ky_hoc_phan`; hủy đăng ký chuyển `trang_thai = 'CANCELLED'`; đăng ký lại cập nhật chính bản ghi đó về `'ACTIVE'` nếu chưa có bản ghi `diem` gắn kèm. |
| **BR-24** | Vòng đời học kỳ chỉ tiến 1 chiều: `UPCOMING → ONGOING → CLOSED`; tại một thời điểm chỉ có tối đa 1 học kỳ `ONGOING`. Khi học kỳ là `CLOSED`, toàn bộ dữ liệu học vụ thuộc học kỳ đó ở chế độ chỉ đọc đối với **mọi vai trò kể cả ADMIN** (`409 SEMESTER_CLOSED`). |
| **BR-27** | Tỷ lệ chuyên cần = `(PRESENT + LATE) / (Tổng buổi đã điểm danh có ngay_hoc >= dang_ky_luc − EXCUSED)`. |
| **BR-28** | GPA học kỳ tính trên đăng ký `ACTIVE` có điểm tổng kết trong kỳ đó (bao gồm môn `KHONG_DAT`); CPA tích lũy tính trên các học kỳ `CLOSED`, mỗi môn lấy điểm tổng kết **cao nhất** trong các lần học. |
| **BR-30** | Mở lớp theo CTĐT kiểm tra idempotent theo khóa `(hoc_ky_id, mon_hoc_id, ma_lop_hp)`: bỏ qua nếu đúng mã lớp học phần của lớp hành chính đó đã tồn tại trong học kỳ, tránh nhân đôi lớp khi thao tác lặp lại nhưng vẫn cho phép cùng môn mở cho nhiều lớp hành chính/khóa khác nhau. |
| **BR-31** | Giới hạn thời gian sửa điểm danh cho Giảng viên là `so_ngay_sua_diem_danh` ngày (mặc định **7 ngày**) tính từ `buoi_hoc.ngay_hoc` đến hiện tại (`now()->startOfDay()`). Quá hạn này chỉ `ADMIN` được phép chỉnh sửa khi học kỳ chưa `CLOSED`. |
| **BR-32** | Sau khi chốt điểm (`chot_diem_luc != null`), giảng viên bị khóa quyền nhập/sửa điểm (`409 GRADE_LOCKED`). `ADMIN` có quyền mở khóa điểm (`MO_KHOA`) kèm `ly_do` bắt buộc miễn là học kỳ chưa `CLOSED`. |
| **BR-33** | Sinh viên không được đăng ký lại môn học đã có kết quả `DAT` ở các học kỳ trước; được phép đăng ký học lại nếu kết quả là `KHONG_DAT` hoặc chưa từng có điểm đạt. |
| **BR-35** | **Phân loại học phần.** `mon_hoc.loai_hoc_phan` nhận `LY_THUYET`, `THUC_HANH`, `DO_AN`, `THUC_TAP`. Học phần `DO_AN`/`THUC_TAP` chỉ nhập trực tiếp `diem_tong_ket`, để trống 3 đầu điểm thành phần; khi chốt điểm chỉ yêu cầu mọi sinh viên `ACTIVE` có `diem_tong_ket`. `THUC_TAP` không có lịch học/phòng học, bị lọc khỏi thời khoá biểu và kiểm tra trùng lịch. |
| **BR-36** | **Cảnh báo cấm thi.** Ngưỡng lưu ở `cau_hinh` khoá `diem.ty_le_vang_cam_thi` (mặc định `20` %). Chỉ tính buổi vắng **không phép** (`ABSENT`); số tiết mỗi buổi là `tiet_ket_thuc - tiet_bat_dau + 1` (fallback 3). `so_tiet_vang_toi_da = floor(tong_so_tiet * ty_le / 100)`, với `tong_so_tiet = so_tiet_ly_thuyet + so_tiet_thuc_hanh` (fallback `so_tin_chi * 15`). `DO_AN`/`THUC_TAP` có `duoc_du_thi = null`; chỉ cảnh báo trực quan, **không khoá** việc nhập điểm. |
| **BR-37** | **Điều kiện đăng ký Đồ án tốt nghiệp.** Sinh viên phải hoàn thành tất cả môn bắt buộc của các kỳ trước và không còn môn `KHONG_DAT` chưa có kết quả thay thế; vi phạm trả `422 UNRESOLVED_DEBT_FOR_THESIS`. |
| **BR-38** | **Chặn trùng môn đang học & chặn khi đã xong CTĐT.** Sinh viên đang có đăng ký `ACTIVE` cùng môn ở học kỳ khác chưa có điểm (`ket_qua = null`) bị chặn `409 SUBJECT_IN_PROGRESS`. Sinh viên đã hoàn thành toàn bộ CTĐT (không còn môn nợ và đã đạt mọi môn bắt buộc) bị chặn đăng ký thêm `409 SUBJECT_ALREADY_PASSED`. |
| **BR-39** | **CTĐT theo tín chỉ tối thiểu & nhóm tự chọn.** `chuong_trinh_dao_tao` lưu `so_nam`, `so_ky`; `chuong_trinh_mon` lưu `ky_thu`, `bat_buoc`, `loai_mon` (`BAT_BUOC`/`TU_CHON`/`DIEU_KIEN`), `nhom_tu_chon`, `to_hop_tu_chon`. Tín chỉ tối thiểu tính bằng `App\Support\TongTinChiToiThieu::cua(Collection $mons)`, không hardcode. |
