# 03 — MÃ NGUỒN & HƯỚNG DẪN VẬN HÀNH (SOURCE CODE GUIDE)

**Dự án:** Hệ thống Quản lý Lớp học (QLLH)  
**Nhánh làm việc:** `sua-nghiep-vu-dang-ky-va-giao-dien`  
**Vị trí mã nguồn:**
- Backend (Laravel 13 + PHP 8.3+): `d:\PMNMNC\QLLH\backend`
- Frontend (Angular 22 + Tailwind + Material): `d:\PMNMNC\QLLH\frontend`
- Công cụ kiểm tra & AI Harness: `d:\PMNMNC\QLLH\tools`

---

## 1. Cấu trúc Thư mục Dự án

```
QLLH/
├── backend/                     # Laravel 13 REST API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Http/Requests/
│   │   ├── Http/Resources/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/
│   ├── database/
│   │   ├── migrations/          # Lịch sử 47 migration tạo & nâng cấp 33 bảng MySQL
│   │   └── seeders/
│   ├── routes/api.php           # Khai báo toàn bộ REST API endpoints
│   └── tests/Feature/           # Bộ kiểm thử PHPUnit
├── frontend/                    # Angular 22 SPA
│   ├── public/images/           # Hình nền SVG cho 3 cổng đăng nhập
│   └── src/app/
│       ├── core/                # Auth, Interceptor, Services, Mock Registry, Layout
│       ├── shared/ui/           # UI components dùng chung (app-chon-tim-kiem, app-pagination, ...)
│       ├── features/            # Các màn hình theo phân hệ (auth, dashboard, dao-tao, hoc-vu, thong-bao, he-thong)
│       └── routes/              # Phân chia routes theo nhóm nghiệp vụ
├── docs/
│   ├── 00-index.md ...          # Tài liệu đặc tả gốc của dự án
│   └── tai-lieu-thiet-ke/       # Bộ tài liệu Phân tích & Thiết kế hệ thống hoàn chỉnh (.md & .drawio)
└── tools/
    ├── qllh-context.ps1         # Script nạp ngữ cảnh module
    └── qllh-gate.ps1            # Cổng kiểm thử tự động (Pint, PHPUnit, ng build, Vitest)
```

---

## 2. Ánh xạ Các thay đổi Nghiệp vụ đã Triển khai vào Mã nguồn

| Yêu cầu | Hạng mục triển khai | File mã nguồn liên quan |
|---|---|---|
| **1. Bộ tài liệu thiết kế** | Chuyển toàn bộ tài liệu phân tích/thiết kế sang `.md` (theo chuẩn tài liệu báo cáo) và `.drawio` XML (gồm BFD, Use Case, Activity, ERD, Architecture, Class Diagram) | `docs/tai-lieu-thiet-ke/**` |
| **2. Tách 3 cổng đăng nhập, ảnh nền & popup đăng xuất** | 3 route cổng độc lập `/dang-nhap/sinh-vien`, `/giang-vien`, `/admin` (không hiển thị chọn vai trò); 3 ảnh nền chụp thật bên trái; Backend chặn thiếu vai trò (`403 FORBIDDEN`) hoặc sai cổng (`403 ROLE_MISMATCH`); popup `<app-confirm-dialog>` khi đăng xuất | `backend/app/Http/Requests/Auth/DangNhapRequest.php`, `backend/app/Http/Controllers/Api/AuthController.php`, `backend/tests/Feature/XacThucTest.php`, `frontend/public/images/login-*-bg.jpg`, `frontend/src/app/app.routes.ts`, `frontend/src/app/core/auth/auth.service.ts`, `frontend/src/app/features/auth/login.ts`, `frontend/src/app/core/layout/main-layout.ts` |
| **3. Bộ lọc kết hợp tìm kiếm** | Thay `<select>` bằng `<app-chon-tim-kiem>` cho `Học kỳ`, `Môn học`, `Giảng viên` tại danh sách lớp HP và chọn `Giảng viên` trong modal mở lớp | `frontend/src/app/features/hoc-vu/lop-hoc-phan/danh-sach.ts`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/mo-theo-chuong-trinh.ts` |
| **4 & 5. Mở lớp theo CTĐT Responsive, tùy chỉnh kỳ, idempotent & duy nhất tên môn** | Thêm `Rule::unique('mon_hoc', 'ten_mon')`; idempotent theo `(hoc_ky_id, mon_hoc_id, ma_lop_hp)`; sửa `coTheMo()` khi bật tùy chỉnh kỳ thủ công; thêm checkbox từng môn & sĩ số mặc định `40`; responsive grid/bảng/modal | `backend/app/Http/Requests/QuanLy/MonHocRequest.php`, `backend/app/Services/QuanLyLopHocPhanService.php`, `backend/app/Http/Controllers/Api/LopHocPhanController.php`, `backend/tests/Feature/MonHocPhongHocTest.php`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/mo-theo-chuong-trinh.ts` |
| **6. Đăng ký hộ theo Học kỳ & 4 dropdown tìm kiếm** | Bổ sung bộ lọc `Học kỳ` (mặc định kỳ `ONGOING`) và nâng cấp toàn bộ 4 bộ chọn (`Học kỳ`, `Lớp học phần`, `Ngành`, `Sinh viên`) sang `<app-chon-tim-kiem>` | `frontend/src/app/features/hoc-vu/dang-ky/dang-ky-ho.ts` |
| **7. Sửa lỗi điểm danh quá hạn 7 ngày** | Kiểm tra `so_ngay_sua_diem_danh` (mặc định 7 ngày) chặt chẽ cho `GIANG_VIEN` (`409 ATTENDANCE_EDIT_EXPIRED`), vẫn cho phép `ADMIN` sửa khi học kỳ chưa `CLOSED` | `backend/app/Models/BuoiHoc.php`, `backend/app/Services/QuanLyDiemDanhService.php`, `backend/app/Http/Resources/BuoiHocResource.php`, `backend/app/Http/Controllers/Api/BuoiHocController.php`, `backend/tests/Feature/DiemDanhTest.php`, `frontend/src/app/features/hoc-vu/diem-danh/chi-tiet.ts` |
| **8. Phân trang Thông báo** | Dùng `<app-pagination>` tại màn `/thong-bao`, hỗ trợ `per_page` lên tới `100` | `backend/app/Http/Controllers/Api/ThongBaoController.php`, `frontend/src/app/features/thong-bao/thong-bao.ts` |
| **9. Admin Mở khóa điểm** | Hiển thị nút **Mở khóa điểm** & modal nhập lý do cho `ADMIN` khi lớp đã chốt và học kỳ chưa `CLOSED` | `frontend/src/app/core/services/lop-hoc-phan.service.ts`, `frontend/src/app/core/mock/registry/hoc-vu.registry.ts`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/diem.ts`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/chi-tiet.ts`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/diem.spec.ts` |
| **10. Phân loại học phần & cấm thi** | `loai_hoc_phan` (LY_THUYET/THUC_HANH/DO_AN/THUC_TAP); Đồ án/Thực tập chỉ nhập `diem_tong_ket`; cảnh báo cấm thi theo `diem.ty_le_vang_cam_thi` (mặc định 20%); THUC_TAP không có lịch/phòng | `backend/database/migrations/2026_12_09_000100_add_loai_hoc_phan_to_mon_hoc_table.php`, `backend/app/Models/MonHoc.php`, `backend/app/Services/QuanLyDiemService.php`, `backend/app/Services/QuanLyCauHinhService.php`, `backend/app/Services/QuanLyBuoiHocService.php`, `frontend/src/app/features/hoc-vu/diem/diem-cua-toi.ts`, `frontend/src/app/features/hoc-vu/lop-hoc-phan/diem.ts`, `docs/14-dac-ta-loai-hoc-phan-va-dieu-kien-du-thi.md` |
| **11. CTĐT tín chỉ tối thiểu & nhóm tự chọn** | `loai_mon`, `nhom_tu_chon`, `to_hop_tu_chon`; tính `tong_tin_chi_toi_thieu`; import CTĐT | `backend/database/migrations/2026_12_08_000200_them_loai_mon_vao_chuong_trinh_mon.php`, `backend/database/migrations/2026_12_09_000100_them_nhom_tu_chon_vao_chuong_trinh_mon.php`, `backend/app/Support/TongTinChiToiThieu.php`, `backend/app/Services/QuanLyChuongTrinhService.php` |
| **12. Chặn đăng ký sai nghiệp vụ** | `SUBJECT_IN_PROGRESS` (đang học cùng môn kỳ khác), `SUBJECT_ALREADY_PASSED` (đã đạt/đã xong CTĐT), `UNRESOLVED_DEBT_FOR_THESIS` (còn nợ môn khi đăng ký Đồ án TN) | `backend/app/Services/DangKyHocPhanService.php`, `backend/tests/Feature/DangKyHocPhanTest.php` |
| **13. Thông báo DB + polling** | `via() = ['database']`; FE polling 30 giây, dừng khi tab ẩn, toast khi số chưa đọc tăng | `backend/app/Notifications/ThongBaoNghiepVu.php`, `backend/routes/api.php`, `frontend/src/app/core/services/thong-bao.service.ts`, `frontend/src/app/core/layout/header.ts` |
| **14. Giữ bộ lọc trên URL** | Đồng bộ bộ lọc danh sách với query string dùng chung | `frontend/src/app/shared/utils/bo-loc-url.ts`, các màn `features/**/danh-sach.ts` |

---

## 3. Hướng dẫn Chạy Ứng dụng & Kiểm thử

### 3.0. Chạy với MySQL Docker local

Repo có sẵn profile `backend/.env.local-docker` trỏ MySQL 8.4 trong Docker (host `127.0.0.1:3307`, DB `QLLopHoc`, user `qllh_user`) và `docker-compose.staging.yml` định nghĩa service `mysql`.

```powershell
docker compose -f docker-compose.staging.yml up -d mysql
Copy-Item D:\PMNMNC\QLLH\backend\.env.local-docker D:\PMNMNC\QLLH\backend\.env
cd D:\PMNMNC\QLLH\backend
php artisan config:clear
php -d memory_limit=512M artisan migrate:fresh --seed --force
```

- Seeder cần ~512 MB (mặc định PHP CLI 128 MB sẽ chết ở `NhatKySeeder`); nếu thiếu, chạy lại `php artisan db:seed --class=NhatKySeeder --force`.
- `.env` cũ (Aiven) được giữ ở `backend/.env.backup`; dùng `php artisan tinker --env=backup` để xem dữ liệu thật mà không đổi cấu hình.
- Không chạy `migrate`/`seed` khi `.env` còn trỏ Aiven.

### Backend (Laravel 13)
```powershell
cd backend
php artisan serve
php artisan test                    # 385 test: 373 pass, 12 skip, 2.532 assertion (~197 s)
./vendor/bin/pint --test
```

### Frontend (Angular 22)
```powershell
cd frontend
npm start                 # Chạy dev server tại http://localhost:4200
npx ng build              # Kiểm tra biên dịch
npx ng test --watch=false # 83 file spec Vitest
```

### Cổng Kiểm tra Toàn diện
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target all
```

### Kiểm thử API & tải

- **Postman:** `docs/postman/QLLH.postman_collection.json` — chạy Newman **268 request / 475 assertion / 512 test-script, 0 fail** (2026-12-13). Collection tự lưu token, tự khôi phục mật khẩu demo và dùng fixture duy nhất; các ca phụ thuộc dữ liệu đặc biệt tự skip có log.
- **k6:** script tại `tools/k6/smoke.js` và `tools/k6/load.js`. Smoke 4/4 pass, p95 1,01 s; load 1 req/s p95 859 ms; load 5 req/s p95 17,87 s vì `php artisan serve` đơn luồng (xem `docs/09` §12.4).

### Miền triển khai (2026-12-13)

- Frontend: `https://classroom-hub.nhom4.workers.dev` (Cloudflare Workers; `frontend/wrangler.jsonc` đặt `name: classroom-hub`).
- Backend: `https://qllh-backend.onrender.com` (Render; `frontend/src/environments/environment.prod.ts` trỏ tới `/api` của miền này).
- Render phải đặt `CORS_ALLOWED_ORIGINS=https://classroom-hub.nhom4.workers.dev` (đúng origin, không có dấu `/` cuối) rồi redeploy. Kiểm tra bằng preflight:
  `curl -i -X OPTIONS https://qllh-backend.onrender.com/api/auth/login -H "Origin: https://classroom-hub.nhom4.workers.dev" -H "Access-Control-Request-Method: POST"` — header `Access-Control-Allow-Origin` phải trả đúng miền mới.
