# 16 — Hướng dẫn Chạy Kiểm thử E2E Trọn luồng trên UI Thật (Playwright)

**Mục đích:** Kiểm chứng tự động 4 luồng nghiệp vụ cốt lõi của hệ thống QLLH trực tiếp trên trình duyệt thật (Chromium), hỗ trợ **chế độ chạy chậm rãi** kèm **giải thích tiếng Việt từng bước** (hiển thị cả trên Terminal lẫn khung chú thích góc dưới-phải trình duyệt) để dễ dàng quan sát, học hiểu hệ thống hoặc quay video demo.

---

## 1. Cấu trúc Bộ Kiểm thử E2E

Bộ E2E được đặt tách biệt tại `tools/e2e/` để không ảnh hưởng tới kích thước bundle Angular trong `frontend/`:

```text
tools/e2e/
├── package.json                                   # Script chạy chậm / siêu chậm / nhanh / từng luồng
├── playwright.config.ts                           # Cấu hình baseURL, viewport 1440×900, slowMo, HTML report
├── helpers/
│   └── e2e-utils.ts                               # Hàm đăng nhập cổng, banner chú thích tiếng Việt, nghỉ nhịp
└── tests/
    ├── 01-dang-ky-hoc-phan.spec.ts                # Luồng 1: Full Đăng ký học phần (SV)
    ├── 02-phan-quyen-rbac.spec.ts                 # Luồng 2: Phân quyền RBAC & Data Scope theo Khoa
    ├── 03-xep-lich-thi-tu-dong.spec.ts            # Luồng 3: Xếp lịch thi tự động (Bitset + DSATUR)
    └── 04-diem-danh-diem-chot-mo-khoa.spec.ts     # Luồng 4: Điểm danh → Nhập điểm → Chốt điểm → Mở khóa điểm
```

> **Tính năng tự hoàn tác (Idempotent):** Cả 4 kịch bản đều tự dọn sạch / khôi phục lại dữ liệu thử nghiệm ở bước cuối (hủy lớp vừa đăng ký, gỡ vai trò & xóa vai trò tạm, mở khóa lại bảng điểm đã chốt), nên bạn có thể chạy đi chạy lại nhiều lần mà không làm bẩn cơ sở dữ liệu Staging.

---

## 2. Chuẩn bị Môi trường trước khi Chạy

### Bước 1: Đảm bảo Docker Staging đang chạy
Tại thư mục gốc dự án (`d:\Laravel\Web_QLLH`):

```powershell
docker compose -f docker-compose.staging.yml up -d
```

Kiểm tra đủ 4 container đang hoạt động:
- Frontend UI: `http://localhost:4200`
- Backend API: `http://localhost:8000`
- MySQL 8.4 (`qllh-staging-mysql`) & Redis 7 (`qllh-staging-redis`)

### Bước 2: Cài đặt thư viện Playwright (chỉ cần làm 1 lần đầu)

```powershell
cd tools/e2e
npm install
npx playwright install chromium
```

---

## 3. Các Lệnh Chạy (Từ Chậm rãi dễ hiểu → Nhanh toàn bộ)

Chạy từ thư mục `tools/e2e`:

| Mục đích | Lệnh chạy | Mô tả tốc độ & hiển thị |
|---|---|---|
| **Chạy cả 4 luồng — Chậm rãi (Khuyên dùng)** | `npm run e2e:cham` | Mở cửa sổ trình duyệt thật, chậm `700 ms/thao tác`, nghỉ `1,3 s` sau mỗi bước, hiện khung giải thích tiếng Việt ngay trên trình duyệt & terminal |
| **Chạy cả 4 luồng — Siêu chậm (Xem kỹ / Quay demo)** | `npm run e2e:sieu-cham` | Mở trình duyệt thật, chậm `1.100 ms/thao tác`, nghỉ `2,2 s` sau mỗi bước |
| **Chạy riêng Luồng 1 (Đăng ký học phần)** | `npm run e2e:luong1` | Mở trình duyệt thật, chạy chậm riêng Luồng 1 |
| **Chạy riêng Luồng 2 (Phân quyền RBAC)** | `npm run e2e:luong2` | Mở trình duyệt thật, chạy chậm riêng Luồng 2 |
| **Chạy riêng Luồng 3 (Xếp lịch thi tự động)** | `npm run e2e:luong3` | Mở trình duyệt thật, chạy chậm riêng Luồng 3 |
| **Chạy riêng Luồng 4 (Điểm danh & Điểm)** | `npm run e2e:luong4` | Mở trình duyệt thật, chạy chậm riêng Luồng 4 |
| **Chạy nhanh kiểm chứng (Headless)** | `npm run e2e:nhanh` | Chạy ngầm không mở cửa sổ, tốc độ tối đa để kiểm tra hồi quy |
| **Mở báo cáo chi tiết HTML** | `npm run report` | Xem thống kê từng bước, thời gian chạy và ảnh chụp nếu có lỗi |

### Tùy chỉnh tốc độ hoặc URL môi trường bất kỳ

```powershell
# Chạy chậm vào một URL khác (ví dụ bản dev ng serve hoặc bản staging khác)
$env:E2E_BASE_URL="http://localhost:4200"
$env:SLOW_MO="900"
$env:STEP_PAUSE="1500"
npx playwright test --headed --workers=1
```

---

## 4. Giải thích Chi tiết Từng Bước của 4 Luồng Chính

### Luồng 1 — Full luồng Đăng ký học phần (`01-dang-ky-hoc-phan.spec.ts`)
- **Tài khoản sử dụng:** Sinh viên `sinhvien@example.com` (`SV000000`, lớp `69PM1`) / mật khẩu `password`.
- **Các bước kiểm chứng:**
  1. **Bước 1.1:** Vào `/dang-nhap/sinh-vien`, đăng nhập và xác nhận tự điều hướng vào Dashboard Sinh viên.
  2. **Bước 1.2:** Mở `/dang-ky-hoc-phan`, kiểm chứng đợt đăng ký học kỳ `2026-2` đang mở và bảng môn học theo CTĐT nạp đầy đủ.
  3. **Bước 1.3:** Chọn môn có lớp `OPEN` còn chỗ, mở chi tiết lớp + lưới xem trước thời khóa biểu → bấm **Đăng ký lớp này** → xác nhận chuyển sang trạng thái **Đã đăng ký** (kiểm chứng Atomic Update sĩ số).
  4. **Bước 1.4:** Mở `/dang-ky-cua-toi`, chọn học kỳ `2026-2` → xác nhận lớp vừa đăng ký xuất hiện với nhãn **Đang hiệu lực**.
  5. **Bước 1.5:** Bấm **Hủy đăng ký** trên đúng dòng lớp đó → xác nhận trong hộp thoại `ConfirmDialog` → kiểm chứng trạng thái chuyển sang **Đã hủy** và hoàn trả sĩ số.

---

### Luồng 2 — Phân quyền RBAC & Data Scope theo Khoa (`02-phan-quyen-rbac.spec.ts`)
- **Tài khoản sử dụng:** Admin `admin@example.com` và Sinh viên `sinhvien@example.com`.
- **Các bước kiểm chứng:**
  1. **Bước 2.1:** Đăng nhập Admin qua `/dang-nhap/admin`.
  2. **Bước 2.2:** Mở `/phan-quyen` → xác nhận hiển thị đủ 6 vai trò chuẩn (`ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA`, `GIANG_VIEN`, `SINH_VIEN`).
  3. **Bước 2.3:** Bấm **Thêm vai trò**, nhập mã `E2E_TRO_LY_KHOA`, kiểm chứng nút **Chọn tất cả** đổi nhãn sang **Bỏ chọn tất cả** khi tick đủ nhóm quyền → lưu thành công.
  4. **Bước 2.4:** Chuyển sang tab **Gán vai trò & Phạm vi Khoa**, tìm `admin3@example.com`, gán thêm vai trò `TRUONG_KHOA` kèm 1 Khoa cụ thể (Data Scope) → bấm **Lưu phân quyền tài khoản** → gỡ lại dòng vừa thêm để giữ nguyên tài khoản gốc.
  5. **Bước 2.5:** Quay lại tab Vai trò & Ma trận quyền, xóa vai trò tạm `E2E_TRO_LY_KHOA` qua hộp thoại xác nhận.
  6. **Bước 2.6:** Xóa phiên Admin, đăng nhập Sinh viên và thử truy cập thẳng `/phan-quyen` → xác nhận Route Guard chặn hoàn toàn và đẩy ra ngoài.

---

### Luồng 3 — Xếp lịch thi tự động 5.000 SV (`03-xep-lich-thi-tu-dong.spec.ts`)
- **Tài khoản sử dụng:** Admin `admin@example.com` và Sinh viên `sinhvien@example.com`.
- **Các bước kiểm chứng:**
  1. **Bước 3.1:** Đăng nhập Admin, mở màn hình `/lich-thi`.
  2. **Bước 3.2:** Chọn học kỳ `2026-2`, bấm nút **Xếp lịch thi tự động** để mở khung thuật toán `Bitset + DSATUR + Best-Fit`.
  3. **Bước 3.3:** Nhập khoảng ngày thi hợp lệ trong học kỳ (`20/04/2027` → `05/05/2027`), điền đợt thi `Cuối kỳ E2E` → bấm **Xem trước (Preview)** *(chế độ xem trước không ghi đè lịch thi gốc của Staging)*.
  4. **Bước 3.4:** Kiểm chứng các chỉ số kết quả trả về từ thuật toán trên giao diện thật:
     - **SV trùng giờ = `0`** (ràng buộc cứng đạt tuyệt đối).
     - **Phòng trùng = `0`**.
     - Hiển thị đầy đủ thời gian xử lý (`ms`), số môn đã xếp và bảng chi tiết các ca thi/phòng thi dự kiến.
  5. **Bước 3.5:** Đăng nhập Sinh viên vào `/lich-thi` → xác nhận Sinh viên chỉ được xem lịch thi, **không** hiển thị nút `Thêm ca thi` và `Xếp lịch thi tự động`.

---

### Luồng 4 — Điểm danh → Nhập điểm → Chốt điểm → Mở khóa điểm (`04-diem-danh-diem-chot-mo-khoa.spec.ts`)
- **Tài khoản sử dụng:** Giảng viên `giangvien@example.com` và Admin `admin@example.com`.
- **Dữ liệu kiểm chứng:** Lớp học phần `68KHDL1-941781` (ID `1652`, học kỳ `2026-1` đang `ONGOING`), buổi học ID `27845` (ngày `2026-12-03`, trong thời gian học kỳ).
- **Các bước kiểm chứng:**
  1. **Bước 4.1:** Giảng viên đăng nhập qua `/dang-nhap/giang-vien`.
  2. **Bước 4.2:** Mở buổi học `/diem-danh/27845` (đã qua hơn 7 ngày) → xác nhận hiện cảnh báo quá thời hạn 7 ngày và khóa nút **Lưu điểm danh** đối với Giảng viên.
  3. **Bước 4.3:** Mở bảng điểm `/lop-hoc-phan/1652/diem` (học phần Đồ án — chỉ nhập trực tiếp `Điểm tổng kết` theo quy tắc `docs/14`) → nhập điểm `8.7` và `8.5` trực tiếp trên UI cho 2 sinh viên đầu → bấm **Lưu điểm** → xác nhận hệ thống tự quy đổi điểm chữ (`A` / `B+`) và xếp loại.
  4. **Bước 4.4:** Hoàn tất điểm còn thiếu trong lớp để đáp ứng điều kiện chốt điểm → bấm **Chốt điểm** trên UI và xác nhận hộp thoại → kiểm chứng bảng điểm chuyển sang **`Điểm đã chốt`** và Giảng viên không thấy nút `Mở khóa điểm`.
  5. **Bước 4.5:** Chuyển sang **Admin**, mở `/diem-danh/27845` → kiểm chứng Admin **được phép vượt hạn 7 ngày** khi học kỳ chưa `CLOSED` (bấm **Có mặt** cả buổi và **Lưu điểm danh** thành công).
  6. **Bước 4.6:** Admin mở `/lop-hoc-phan/1652/diem` → bấm **Mở khóa điểm** → nhập lý do bắt buộc trong modal (ghi vào nhật ký `nhat_ky`) → bấm **Xác nhận mở khóa** → kiểm chứng bảng điểm quay về trạng thái **`Có thể chỉnh sửa điểm`**.

---

## 5. Kết quả Kiểm chứng Thực tế (2026-12-20 trên Docker Staging)

| Luồng kiểm thử | Kết quả | Thời gian (headless) | Điểm kiểm chứng thực tế |
|---|---|---:|---|
| **Luồng 1 — Đăng ký học phần** | ✅ PASS | 4,5 s | SV đăng ký `69PM1-471792` → thấy `Đang hiệu lực` ở `/dang-ky-cua-toi` → hủy chuyển `Đã hủy` |
| **Luồng 2 — RBAC & Data Scope** | ✅ PASS | 4,5 s | Đủ 6 vai trò, tạo `E2E_TRO_LY_KHOA`, gán `TRUONG_KHOA` theo Khoa & hoàn tác, khóa gán vai trò quản trị cho `SINH_VIEN`, SV bị chặn `/phan-quyen` |
| **Luồng 3 — Xếp lịch thi tự động** | ✅ PASS | 2,7 s | Kỳ `2026-2` Preview: **37/37 môn**, **0 SV trùng giờ**, **0 phòng trùng**, **0,39 ms**; popup xác nhận Apply & toast lỗi ngày quá khứ góc trên phải; SV chỉ xem |
| **Luồng 4 — Điểm danh & Điểm** | ✅ PASS | 5,2 s | GV khóa điểm danh quá 7 ngày → nhập/lưu/chốt điểm lớp `1652` → Admin điểm danh vượt hạn 7 ngày (`27845`) & mở khóa điểm kèm lý do |
| **Tổng cộng (`npm run e2e:nhanh`)** | **✅ 4/4 PASS** | **16,9 s** | Chạy lặp lại được nhiều lần không để rác dữ liệu |

---

## 6. Khắc phục Nhanh khi Gặp Lỗi

- **Lỗi `ERR_CONNECTION_REFUSED http://localhost:4200`:** Docker Staging chưa chạy — kiểm tra `docker ps` và chạy `docker compose -f docker-compose.staging.yml up -d`.
- **Muốn xem lại bước bị lỗi:** Chạy `npm run report` trong `tools/e2e` để mở báo cáo HTML có sẵn ảnh chụp màn hình và trace từng cú click tại thời điểm lỗi.
- **Tài khoản/dữ liệu bị lệch sau khi test thủ công:** Reset sạch DB Staging bằng `docker compose -f docker-compose.staging.yml down -v` rồi `up -d`.
