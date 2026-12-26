# 17 — Bộ Testcase Rà soát Phân quyền RBAC, Xếp lịch thi tự động & Giao diện

**Ngày lập:** 2026-12-20  
**Mục đích:** Liệt kê đầy đủ các trường hợp kiểm thử (luồng chuẩn, trường hợp biên, lỗi tiềm ẩn) cho phân hệ **Phân quyền RBAC**, **Phạm vi dữ liệu theo Khoa (Data Scope)**, **Xếp lịch thi tự động**, **Thông báo Toast góc trên phải**, và **Favicon QLLH** — tách bạch rõ trạng thái **Đã kiểm thử tự động (PASS)**, **Cần chạy E2E trên Docker Staging**, và **Backlog chưa triển khai / cần kiểm tra thêm**.

---

## 1. Tài khoản mẫu kiểm thử (mật khẩu mặc định: `password`)

| Vai trò | Email | Phạm vi Khoa | Ghi chú |
|---|---|---|---|
| `ADMIN` | `admin@example.com` (và `admin2`, `admin3`) | Toàn trường | Toàn quyền hệ thống, không thể bỏ bớt quyền |
| `PHONG_DAO_TAO` | `daotao@example.com` | Toàn trường | 11 quyền (Danh mục, SV, Lớp HP, Buổi học, Đăng ký hộ, xem Lịch thi/Điểm) |
| `PHONG_KHAO_THI` | `khaothi@example.com` | Toàn trường | 8 quyền (Lịch thi, Xếp lịch thi tự động, Chốt/Mở khóa điểm, Cấu hình điểm) |
| `TRUONG_KHOA` | `truongkhoa@example.com` | Khoa CNTT (`khoa_id`) | 6 quyền xem, bị giới hạn dữ liệu trong khoa CNTT (+ lớp mình giảng dạy) |
| `GIANG_VIEN` | `giangvien@example.com` | Toàn trường | Giảng dạy, điểm danh, nhập/chốt điểm lớp phụ trách |
| `SINH_VIEN` | `sinhvien@example.com` (`SV000000`) | Toàn trường | Chỉ được gán vai trò `SINH_VIEN` (chặn gán quyền quản trị) |

> **Lưu ý:** Chạy lại `php artisan db:seed --class=UserSeeder` và `php artisan db:seed --class=RbacSeeder` (hoặc `php artisan db:seed`) để nạp 3 tài khoản mẫu mới vào DB local/staging.

---

## 2. Nhóm 1 — Phân quyền RBAC & Trường hợp biên (Data Scope)

| Mã TC | Tên kịch bản | Tiền điều kiện | Bước thực hiện / Đầu vào | Kết quả mong đợi | Trạng thái | Tham chiếu |
|---|---|---|---|---|---|---|
| `TC-RBAC-01` | Seeder khởi tạo đủ 6 vai trò & trả `quyen` + `vai_tro_rbac` | DB sạch + `RbacSeeder` | Gọi `GET /api/auth/me` với Admin | Có đủ `ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA`, `GIANG_VIEN`, `SINH_VIEN`; `quyen` chứa `roles.manage`, `exams.auto_schedule` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest::test_seeder_khoi_tao_du_6_vai_tro_va_tra_quyen_trong_auth_me` |
| `TC-RBAC-02` | Tạo / sửa / xóa vai trò mở rộng; chặn xóa vai trò hệ thống | Admin đăng nhập | `POST/PUT/DELETE /api/rbac/roles`; thử `DELETE` vai trò `ADMIN` | CRUD vai trò tùy chỉnh thành công; xóa `ADMIN` trả `409 SYSTEM_ROLE_LOCKED` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest::test_admin_tao_sua_xoa_vai_tro_va_chan_xoa_vai_tro_he_thong` |
| `TC-RBAC-03` | Khóa checkbox quyền của vai trò hệ thống `ADMIN` | Mở `/phan-quyen` Tab 1 | Chọn vai trò `ADMIN` | Toàn bộ checkbox quyền & nút Chọn tất cả bị `disabled`; API từ chối gỡ quyền với `409 SYSTEM_ROLE_LOCKED` | **✅ PHPUnit + Vitest PASS** | `PhanQuyenRbacTest`, `phan-quyen.spec.ts` |
| `TC-RBAC-04` | **Gán `ADMIN` cho `GIANG_VIEN`** → có toàn quyền ngay | Admin & GV tồn tại | Gán `GIANG_VIEN` + `ADMIN` cho GV qua `PUT /api/rbac/users/{id}/roles`; GV đăng nhập cổng `ADMIN` | `laAdmin()` = `true`; đăng nhập cổng `ADMIN` thành công; vào được `/api/users`, `/api/rbac/roles`; badge UI cập nhật ngay thành `GIANG_VIEN` + `ADMIN` | **✅ PHPUnit + Vitest PASS** | `PhanQuyenRbacTest`, `phan-quyen.spec.ts` |
| `TC-RBAC-05` | **Chặn gán vai trò quản trị cho `SINH_VIEN`** | Admin & SV tồn tại | Gán `ADMIN` hoặc `PHONG_DAO_TAO` cho tài khoản `SINH_VIEN` | API trả `422 STUDENT_ROLE_RESTRICTED`; UI hiện cảnh báo giới hạn sinh viên, disable option vai trò khác `SINH_VIEN` và nút `Thêm vai trò` | **✅ PHPUnit + Vitest + E2E PASS** | `PhanQuyenRbacTest`, `phan-quyen.spec.ts`, `02-phan-quyen-rbac.spec.ts` |
| `TC-RBAC-06` | **`TRUONG_KHOA` bắt buộc chọn phạm vi Khoa** | Admin & GV tồn tại | Gán `TRUONG_KHOA` với `khoa_id = null` | API trả `422 FACULTY_SCOPE_REQUIRED`; UI không cho lưu và bắn toast warning | **✅ PHPUnit + Vitest PASS** | `PhanQuyenRbacTest`, `phan-quyen.spec.ts` |
| `TC-RBAC-07` | Khóa dropdown Khoa cho vai trò toàn trường | Mở `/phan-quyen` Tab 2 | Chọn `ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `GIANG_VIEN`, hoặc `SINH_VIEN` | Dropdown Khoa tự về `null` ("Toàn trường") và bị `disabled`; backend ép `khoa_id = null` | **✅ Vitest PASS** | `phan-quyen.spec.ts` |
| `TC-RBAC-08` | Chặn gỡ trắng toàn bộ vai trò (`assignments = []`) | Admin & GV tồn tại | Gửi `PUT /api/rbac/users/{id}/roles` với `assignments: []` | API trả `422` (không fallback lậu về quyền mặc định); UI khóa nút `Gỡ` khi chỉ còn 1 vai trò | **✅ PHPUnit PASS** | `PhanQuyenRbacTest` |
| `TC-RBAC-09` | Chống tự gỡ quyền `ADMIN` / `roles.manage` của chính mình | Admin đang đăng nhập | Admin gửi request gỡ `ADMIN` khỏi chính tài khoản của mình | API trả `409 ADMIN_LOCKOUT_PREVENTED` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest` |
| `TC-RBAC-10` | Chống gỡ `ADMIN` khỏi tài khoản Admin cuối cùng | Chỉ còn 1 Admin active | Gỡ `ADMIN` khỏi Admin duy nhất | Logic đếm cả `user_role` và fallback `users.vai_tro` chặn với `409 ADMIN_LOCKOUT_PREVENTED` | **✅ Code đã xử lý** *(Chưa có unit test riêng cho kịch bản 2 Admin → còn 1 → chặn gỡ)* | **Backlog test** |
| `TC-RBAC-11` | `PHONG_DAO_TAO` thao tác đúng quyền & bị chặn đúng chỗ | Tài khoản `PHONG_DAO_TAO` | Gọi `POST /api/subjects`, `GET /api/users`, `GET /api/rbac/roles`, `POST /api/exams/auto-schedule` | Tạo môn học `201`; bị `403` ở `/api/users`, `/api/rbac/roles`, `/api/exams/auto-schedule` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest`, `XepLichThiTuDongTest` |
| `TC-RBAC-12` | `PHONG_KHAO_THI` xếp lịch thi & bị chặn quản trị | Tài khoản `PHONG_KHAO_THI` | Gọi `POST /api/exams`, `POST /api/exams/auto-schedule`, `GET /api/users`, `GET /api/rbac/roles` | Tạo/xếp lịch thi OK; bị `403` ở `/api/users`, `/api/rbac/roles` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest`, `XepLichThiTuDongTest` |
| `TC-RBAC-13` | `TRUONG_KHOA` chỉ xem Lớp học phần & Điểm khoa mình | 2 khoa CNTT & KT, gán TK khoa CNTT | Gọi `GET /api/sections`, `GET /api/sections/{id}`, `GET /api/sections/{id}/grades` | Chỉ thấy lớp CNTT; xem lớp & bảng điểm KT trả `403` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest` |
| `TC-RBAC-14` | `TRUONG_KHOA` chỉ xem Sinh viên & Giảng viên khoa mình | 2 khoa CNTT & KT, gán TK khoa CNTT | Gọi `GET /api/students`, `GET /api/students/{svKt}`, `GET /api/teachers`, `GET /api/teachers/{gvKt}` | Danh sách chỉ chứa SV/GV CNTT; xem chi tiết SV/GV KT trả `403` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest` |
| `TC-RBAC-15` | Cập nhật tức thì badge & số lượng tài khoản ở Tab 1 | Admin ở `/phan-quyen` Tab 2 | Gán thêm `ADMIN` cho GV rồi bấm Lưu | Badge cột trái đổi ngay lập tức (không cần F5); Tab 1 tự reload số lượng tài khoản | **✅ Vitest PASS** | `phan-quyen.spec.ts` |
| `TC-RBAC-16` | Sửa quyền của chính mình tự đồng bộ `/api/auth/me` | Admin đang đăng nhập | Cập nhật phân quyền cho chính user ID đang login | Frontend tự gọi `auth.layNguoiDung()` cập nhật lại quyền & menu | **🟡 Đã code, chưa có test riêng** | **Backlog test** |
| `TC-RBAC-17` | SV bị chặn truy cập trực tiếp `/phan-quyen` | SV đăng nhập | Truy cập `/phan-quyen` trên trình duyệt | Route guard chặn và đẩy về `/dashboard` | **✅ E2E đã PASS trước đó** | `02-phan-quyen-rbac.spec.ts` |
| `TC-RBAC-18` | Kiểm chứng đăng nhập & menu thực tế cho 3 tài khoản demo (`daotao`, `khaothi`, `truongkhoa`) | Staging đã seed lại | Đăng nhập lần lượt qua `/dang-nhap/admin`, kiểm tra menu sidebar hiển thị đúng | Thấy đúng các menu theo quyền RBAC, không bị lộ menu Hệ thống | **🟡 Chờ seed & chạy E2E Staging** | **Backlog E2E** |
| `TC-RBAC-19` | **Chuyển hẳn `GIANG_VIEN` → `PHONG_DAO_TAO`** (Single Source of Truth `user_role`) | GV đang đăng nhập có token | Admin gỡ `GIANG_VIEN`, gán `PHONG_DAO_TAO` qua `PUT /api/rbac/users/{id}/roles` | Token cũ bị thu hồi (`401`); đăng nhập cổng `GIANG_VIEN` bị `403 ROLE_MISMATCH`; cổng `ADMIN` thành công với `ten_vai_tro_rbac: ['Phòng Đào tạo']`; menu mất `/diem-danh`, có `/khoa`, `/mon-hoc`, `/lop-hoc-phan`, `/dang-ky`; API điểm danh trả `403`; vào được Dashboard Admin & CRUD danh mục | **✅ PHPUnit + Vitest PASS** | `PhanQuyenRbacTest`, `auth.service.spec.ts` |
| `TC-RBAC-20` | Sửa quyền của Role thu hồi token user liên quan, giữ nguyên token Admin | Admin & user thuộc `PHONG_DAO_TAO` đang đăng nhập | Admin gọi `PUT /api/rbac/roles/{role}` có `permission_ids` | Token của user bị đổi quyền trả `401`; token của Admin vẫn trả `200` | **✅ PHPUnit PASS** | `PhanQuyenRbacTest` |

> **Quy tắc kiến trúc RBAC (chốt 2026-12-24):**
> - **Nguồn chân lý duy nhất:** Bảng `user_role` (`danhSachMaVaiTroRbac()` / `vai_tro_rbac`) quyết định vai trò & quyền hiệu lực; chỉ fallback sang `users.vai_tro` khi tài khoản chưa có bản ghi nào trong `user_role`.
> - **Thu hồi phiên tức thì:** Đổi vai trò của user hoặc sửa danh sách `permission_ids` của một Role sẽ thu hồi toàn bộ Sanctum token của các tài khoản bị ảnh hưởng (trừ chính Admin đang thao tác).
> - **Quyền `catalog.manage`:** Bao gồm quản lý danh mục đào tạo (Khoa, Ngành, Môn, CTĐT, Học kỳ, Phòng, **và Giảng viên**).
> - **Hiển thị Header & Tài khoản cá nhân (`/tai-khoan`):** Hiển thị đúng nhãn vai trò RBAC hiện tại (`ten_vai_tro_rbac`); phần biểu mẫu hồ sơ dựa trên hồ sơ thật gắn với tài khoản (`ho_so.loai`).

---

## 3. Nhóm 2 — Xếp lịch thi tự động (`Bitset + DSATUR + Best-Fit`)

| Mã TC | Tên kịch bản | Kết quả mong đợi | Trạng thái | Tham chiếu |
|---|---|---|---|---|
| `TC-EXAM-01` | Chỉ user có `exams.auto_schedule` (`ADMIN`, `PHONG_KHAO_THI`) chạy được | `SINH_VIEN`, `GIANG_VIEN`, `PHONG_DAO_TAO` nhận `403`; `PHONG_KHAO_THI` & `ADMIN` nhận `200` | **✅ PHPUnit PASS** | `XepLichThiTuDongTest` |
| `TC-EXAM-02` | `PREVIEW` không ghi DB; `APPLY` ghi DB đúng chế độ | Sau `PREVIEW` count = 0; sau `APPLY` lưu đúng số ca; `xoa_lich_cu = true/false` hoạt động đúng | **✅ PHPUnit PASS** | `XepLichThiTuDongTest` |
| `TC-EXAM-03` | Tự động tránh buổi học trùng giờ & tách phòng Best-Fit Decreasing | Môn 50 SV tự tách P40 + P20 cùng ca, né ca có SV đang bận học | **✅ PHPUnit PASS** | `XepLichThiTuDongTest` |
| `TC-EXAM-04` | Chặn học kỳ `CLOSED`, ngày quá khứ (`PAST_DATE`) | Trả `409 SEMESTER_CLOSED` / `409 PAST_DATE` | **✅ PHPUnit PASS** | `XepLichThiTuDongTest` |
| `TC-EXAM-05` | Lỗi ngoài học kỳ kèm khoảng ngày cụ thể (`dd/mm/yyyy`) | `409 SESSION_OUTSIDE_SEMESTER` có nội dung `(tên kỳ: từ 02/11/2026 đến 15/01/2027)` | **✅ PHPUnit PASS** | `XepLichThiTuDongTest` |
| `TC-EXAM-06` | Nút **Áp dụng lưu lịch thi** hiện popup xác nhận trước khi gọi API | Mở `<app-confirm-dialog>`, hiển thị học kỳ/đợt/khoảng ngày, cảnh báo đỏ nếu tick `xoa_lich_cu`; chưa gọi API cho đến khi bấm xác nhận | **✅ Vitest + E2E PASS** | `lich-thi/danh-sach.spec.ts`, `03-xep-lich-thi-tu-dong.spec.ts` |
| `TC-EXAM-07` | Lỗi Preview/Apply bắn toast góc trên bên phải (không hiện alert inline) | Gọi `AppToastService.hien(msg, 'danger')` | **✅ Vitest + E2E PASS** | `lich-thi/danh-sach.spec.ts`, `03-xep-lich-thi-tu-dong.spec.ts` |
| `TC-EXAM-08` | **Benchmark 5.000 SV × 120 môn × 40 phòng × 56 ca** | Xếp `120/120` môn, `0` SV trùng giờ (kiểm chứng độc lập từng SV), `0` phòng trùng, chạy `< 1.000 ms` | **✅ PHPUnit PASS** | `XepLichThiTuDongTest::test_benchmark_5000_sinh_vien_khong_trung_gio_duoi_1_giay` |
| `TC-EXAM-09` | Quá tải phòng/ca (không đủ chỗ xếp hết môn) | Trả danh sách `mon_khong_xep_duoc` thay vì sập 500 hoặc xếp chồng | **🟡 Backlog test** | Cần viết thêm PHPUnit case thiếu phòng |
| `TC-EXAM-10` | Ràng buộc mềm hạn chế 1 SV thi >= 2 môn trong cùng 1 ngày | Đo tỷ lệ SV thi >1 môn/ngày khi khoảng ngày rộng | **🟡 Backlog test** | Chưa có assertion riêng |

---

## 4. Nhóm 3 — Thông báo góc trên phải & Favicon

| Mã TC | Tên kịch bản | Kết quả mong đợi | Trạng thái |
|---|---|---|---|
| `TC-UI-01` | CSS `.app-toast` cố định góc trên bên phải, z-index 1400 | Hiển thị rõ trên header và modal | **✅ Đã kiểm tra (`styles.css` L68–102)** |
| `TC-UI-02` | Bỏ thông báo lỗi lặp đôi ở `giang-vien/danh-sach`, `mon-hoc/danh-sach`, `dang-ky-hoc-phan` | Chỉ hiện toast góc trên phải cho lỗi thao tác | **✅ Đã sửa + Build/Vitest PASS** |
| `TC-UI-03` | Rà soát toàn bộ các form khác (`auth/change-password`, `nguoi-dung/form`, `dang-ky/cua-toi`) | Không còn lỗi thao tác nào chỉ hiện inline mà thiếu toast | **🟡 `nguoi-dung/form` & `cua-toi` đã có toast; có thể tinh gọn thêm alert inline ở vòng sau** |
| `TC-UI-04` | Thay `frontend/public/favicon.ico` từ logo QLLH (`favicon.svg`) + `?v=2` | Tab trình duyệt hiển thị logo QLLH (squircle xanh + chữ Q), không còn logo Angular | **✅ Đã sinh `favicon.ico` (2942 bytes) & sửa `index.html`** |
| `TC-UI-05` | Style budget cảnh báo ở `lich-thi/danh-sach.ts` (6.05 kB / 6.00 kB) | Thu gọn 53 bytes CSS hoặc nâng budget để build sạch 0 warning | **🟡 Backlog dọn nhẹ** |

---

## 5. Cách kiểm chứng nhanh trên máy

- **Backend PHPUnit (máy Windows XAMPP cần nạp extension SQLite cùng process):**
  ```powershell
  cd backend
  php -d extension=pdo_sqlite -d extension=sqlite3 -d memory_limit=512M vendor/bin/phpunit
  ```
- **Frontend Build & Unit Test:**
  ```powershell
  cd frontend
  npm run build
  npx ng test --watch=false
  ```
- **E2E Playwright (khi Docker Staging đang chạy):**
  ```powershell
  cd tools/e2e
  npm run e2e:nhanh
  ```
