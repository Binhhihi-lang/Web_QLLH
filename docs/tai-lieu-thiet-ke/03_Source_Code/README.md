# 03 — MÃ NGUỒN & HƯỚNG DẪN VẬN HÀNH (SOURCE CODE GUIDE)

**Dự án:** Hệ thống Quản lý Lớp học (QLLH)  
**Nhánh làm việc:** `cap-nhat-nghiep-vu-va-tai-lieu-thiet-ke`  
**Vị trí mã nguồn:**
- Backend (Laravel 13 + PHP 8.3): `d:\PMNMNC\QLLH\backend`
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
│   │   ├── migrations/          # Lịch sử tạo & nâng cấp 21+ bảng MySQL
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

---

## 3. Hướng dẫn Chạy Ứng dụng & Kiểm thử

### Backend (Laravel 13)
```powershell
cd backend
php artisan serve
php artisan test --filter="XacThucTest|DiemDanhTest|MoLopTheoChuongTrinhTest|MonHocPhongHocTest"
./vendor/bin/pint --test
```

### Frontend (Angular 22)
```powershell
cd frontend
npm start                 # Chạy dev server tại http://localhost:4200
npx ng build              # Kiểm tra biên dịch
npx ng test --watch=false # Chạy bộ unit test Vitest
```

### Cổng Kiểm tra Toàn diện
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target all
```
