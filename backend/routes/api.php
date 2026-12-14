<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BuoiHocController;
use App\Http\Controllers\Api\CauHinhController;
use App\Http\Controllers\Api\ChuongTrinhDaoTaoController;
use App\Http\Controllers\Api\DangKyHocPhanController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DiemController;
use App\Http\Controllers\Api\DiemDanhController;
use App\Http\Controllers\Api\GiangVienController;
use App\Http\Controllers\Api\HocKyController;
use App\Http\Controllers\Api\HoSoController;
use App\Http\Controllers\Api\KhoaController;
use App\Http\Controllers\Api\LichHocController;
use App\Http\Controllers\Api\LichThiController;
use App\Http\Controllers\Api\LopHanhChinhController;
use App\Http\Controllers\Api\LopHocPhanController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\MonHocController;
use App\Http\Controllers\Api\NganhController;
use App\Http\Controllers\Api\NguoiDungController;
use App\Http\Controllers\Api\NhatKyController;
use App\Http\Controllers\Api\OptionController;
use App\Http\Controllers\Api\PhanQuyenController;
use App\Http\Controllers\Api\PhongHocController;
use App\Http\Controllers\Api\SinhVienController;
use App\Http\Controllers\Api\ThongBaoController;
use App\Http\Controllers\Api\ThungRacController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API — Laravel chỉ đóng vai trò REST API (ADR-001)
|--------------------------------------------------------------------------
| Envelope thống nhất: {success, message, data} / {success, message, ma_loi, errors}
| Auth: Bearer token Sanctum, hạn 7 ngày (ADR-004).
| Hợp đồng chi tiết: docs/04-api-contract.md
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'dangNhap'])
        ->middleware('throttle:dang-nhap')
        ->name('api/auth/login');

    Route::middleware(['auth:sanctum', 'tai.khoan.hoat.dong'])->group(function () {
        Route::post('logout', [AuthController::class, 'dangXuat'])->name('api/auth/logout');
        Route::get('me', [AuthController::class, 'toi'])->name('api/auth/me');
        Route::post('change-password', [AuthController::class, 'doiMatKhau'])
            ->name('api/auth/change-password');
    });
});

/*
| Toàn bộ endpoint còn lại yêu cầu đăng nhập và đã đổi mật khẩu lần đầu.
*/
Route::middleware(['auth:sanctum', 'tai.khoan.hoat.dong', 'doi.mat.khau'])->group(function () {
    Route::get('/notifications', [ThongBaoController::class, 'index'])->name('api/notifications');
    Route::get('/notifications/unread-count', [ThongBaoController::class, 'soChuaDoc'])->name('api/notifications/unread-count');
    Route::patch('/notifications/{notification}/read', [ThongBaoController::class, 'danhDauDaDoc'])->name('api/notifications/read');
    Route::post('/notifications/read-all', [ThongBaoController::class, 'danhDauTatCaDaDoc'])->name('api/notifications/read-all');

    // FR-01.06 — sửa hồ sơ cá nhân; FR-01.10 / FR-01.11 — ảnh đại diện, dùng chung cho cả 3 vai trò
    Route::put('/me', [HoSoController::class, 'capNhatHoSo'])->name('api/me/cap-nhat');
    Route::post('/me/avatar', [HoSoController::class, 'taiAnhDaiDien'])->name('api/me/avatar');
    Route::delete('/me/avatar', [HoSoController::class, 'xoaAnhDaiDien'])->name('api/me/avatar/xoa');
    Route::get('/me/grades', [DiemController::class, 'diemCuaToi'])
        ->middleware('vai.tro:SINH_VIEN')->name('api/me/grades');
    Route::get('/me/gpa', [DiemController::class, 'gpaCuaToi'])
        ->middleware('vai.tro:SINH_VIEN')->name('api/me/gpa');

    Route::get('/schedules', [LichHocController::class, 'index'])
        ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN')->name('api/schedules');

    Route::prefix('options')->group(function () {
        Route::get('subjects', [OptionController::class, 'subjects']);
        Route::get('semesters', [OptionController::class, 'semesters']);
        Route::get('teachers', [OptionController::class, 'teachers']);
        Route::get('rooms', [OptionController::class, 'rooms']);
        Route::get('periods', [OptionController::class, 'periods']);
        Route::get('admin-classes', [OptionController::class, 'adminClasses']);
        Route::get('sections', [OptionController::class, 'sections']);
        Route::get('khoa', [OptionController::class, 'khoa']);
        Route::get('nganh', [OptionController::class, 'nganh']);
    });

    Route::get('/semesters', [HocKyController::class, 'index'])
        ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
    Route::post('/semesters', [HocKyController::class, 'store'])->middleware('vai.tro:ADMIN');
    Route::get('/semesters/{hocKy}', [HocKyController::class, 'show'])
        ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
    Route::put('/semesters/{hocKy}', [HocKyController::class, 'update'])->middleware('vai.tro:ADMIN');
    Route::delete('/semesters/{hocKy}', [HocKyController::class, 'destroy'])->middleware('vai.tro:ADMIN');
    Route::patch('/semesters/{hocKy}/status', [HocKyController::class, 'capNhatTrangThai'])
        ->middleware('vai.tro:ADMIN');

    Route::get('/menus', [MenuController::class, 'index'])->name('api/menus');
    // Cả 3 vai trò đọc cấu hình điểm (trọng số, bảng quy đổi) — màn nhập điểm của
    // giảng viên và màn điểm của sinh viên cần. Controller lọc còn khoá `diem.*`
    // khi người gọi không phải ADMIN. Ghi cấu hình vẫn chỉ ADMIN (dưới đây).
    Route::get('/settings', [CauHinhController::class, 'index'])
        ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN')->name('api/settings');
    Route::middleware('vai.tro:ADMIN')->group(function () {
        Route::post('/menus', [MenuController::class, 'store'])->name('api/menus/tao');
        Route::get('/menus/{menu}', [MenuController::class, 'show'])->name('api/menus/chi-tiet');
        Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('api/menus/cap-nhat');
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('api/menus/xoa');
        Route::put('/settings', [CauHinhController::class, 'update'])->name('api/settings/cap-nhat');
        Route::get('/settings/semesters', [CauHinhController::class, 'semesters'])
            ->name('api/settings/semesters');
        Route::get('/dashboard/admin', [DashboardController::class, 'admin'])->name('api/dashboard/admin');
        Route::get('/trash/{type}', [ThungRacController::class, 'index'])->name('api/trash/danh-sach');
        Route::post('/trash/{type}/{id}/restore', [ThungRacController::class, 'restore'])->name('api/trash/khoi-phuc');
        Route::get('/logs/options', [NhatKyController::class, 'options'])->name('api/logs/options');
        Route::get('/logs', [NhatKyController::class, 'index'])->name('api/logs');
        Route::get('/logs/{nhatKy}', [NhatKyController::class, 'show'])->name('api/logs/chi-tiet');
        Route::get('/audit-logs', [NhatKyController::class, 'index'])->name('api/audit-logs');
    });

    // Dashboard theo vai trò (04-api-contract.md §14) — mỗi route khoá đúng một vai trò.
    Route::get('/dashboard/teacher', [DashboardController::class, 'teacher'])
        ->middleware('vai.tro:GIANG_VIEN')->name('api/dashboard/teacher');
    Route::get('/dashboard/student', [DashboardController::class, 'student'])
        ->middleware('vai.tro:SINH_VIEN')->name('api/dashboard/student');

    Route::prefix('semesters')->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN')->group(function () {
        Route::get('/', [HocKyController::class, 'index']);
        Route::get('{hocKy}', [HocKyController::class, 'show']);
        Route::middleware('vai.tro:ADMIN')->group(function () {
            Route::post('/', [HocKyController::class, 'store']);
            Route::put('{hocKy}', [HocKyController::class, 'update']);
            Route::delete('{hocKy}', [HocKyController::class, 'destroy']);
            Route::patch('{hocKy}/status', [HocKyController::class, 'capNhatTrangThai']);
        });
    });

    Route::prefix('subjects')->group(function () {
        Route::get('/', [MonHocController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [MonHocController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::patch('bulk-status', [MonHocController::class, 'capNhatTrangThaiHangLoat'])->middleware('vai.tro:ADMIN');
        Route::post('bulk-delete', [MonHocController::class, 'xoaHangLoat'])->middleware('vai.tro:ADMIN');
        Route::get('{monHoc}', [MonHocController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{monHoc}', [MonHocController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{monHoc}', [MonHocController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::patch('{monHoc}/status', [MonHocController::class, 'capNhatTrangThai'])->middleware('vai.tro:ADMIN');
    });

    Route::prefix('rooms')->group(function () {
        Route::get('/', [PhongHocController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::post('/', [PhongHocController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::patch('bulk-status', [PhongHocController::class, 'capNhatTrangThaiHangLoat'])->middleware('vai.tro:ADMIN');
        Route::post('bulk-delete', [PhongHocController::class, 'xoaHangLoat'])->middleware('vai.tro:ADMIN');
        Route::get('{phongHoc}', [PhongHocController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::put('{phongHoc}', [PhongHocController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{phongHoc}', [PhongHocController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::patch('{phongHoc}/status', [PhongHocController::class, 'capNhatTrangThai'])->middleware('vai.tro:ADMIN');
    });

    Route::prefix('students')->group(function () {
        Route::get('/', [SinhVienController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::post('/', [SinhVienController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::patch('bulk-status', [SinhVienController::class, 'capNhatTrangThaiHangLoat'])->middleware('vai.tro:ADMIN');
        Route::post('bulk-delete', [SinhVienController::class, 'xoaHangLoat'])->middleware('vai.tro:ADMIN');
        Route::get('{sinhVien}', [SinhVienController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{sinhVien}', [SinhVienController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{sinhVien}', [SinhVienController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::patch('{sinhVien}/status', [SinhVienController::class, 'capNhatTrangThai'])->middleware('vai.tro:ADMIN');
    });

    Route::prefix('teachers')->group(function () {
        Route::get('/', [GiangVienController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [GiangVienController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::patch('bulk-status', [GiangVienController::class, 'capNhatTrangThaiHangLoat'])->middleware('vai.tro:ADMIN');
        Route::post('bulk-delete', [GiangVienController::class, 'xoaHangLoat'])->middleware('vai.tro:ADMIN');
        Route::get('{giangVien}', [GiangVienController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{giangVien}', [GiangVienController::class, 'update'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::delete('{giangVien}', [GiangVienController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::patch('{giangVien}/status', [GiangVienController::class, 'capNhatTrangThai'])->middleware('vai.tro:ADMIN');
    });

    Route::prefix('admin-classes')->group(function () {
        Route::get('/', [LopHanhChinhController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [LopHanhChinhController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::get('{lopHanhChinh}', [LopHanhChinhController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::put('{lopHanhChinh}', [LopHanhChinhController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{lopHanhChinh}', [LopHanhChinhController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::get('{lopHanhChinh}/students', [LopHanhChinhController::class, 'danhSachSinhVien'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::post('{lopHanhChinh}/students', [LopHanhChinhController::class, 'ganSinhVien'])->middleware('vai.tro:ADMIN');
        Route::delete('{lopHanhChinh}/students/{sinhVien}', [LopHanhChinhController::class, 'goSinhVien'])->middleware('vai.tro:ADMIN');
    });

    /* Đăng ký học phần — FR-09. */
    Route::prefix('enrollments')->group(function () {
        Route::get('/', [DangKyHocPhanController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::post('/', [DangKyHocPhanController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::post('/bulk', [DangKyHocPhanController::class, 'bulk'])->middleware('vai.tro:ADMIN');
        Route::delete('/{dangKy}', [DangKyHocPhanController::class, 'destroy'])->middleware('vai.tro:ADMIN');
        Route::put('/{dangKyHocPhan}/grade', [DiemController::class, 'nhapDiemDon'])->middleware('vai.tro:GIANG_VIEN,ADMIN');
        Route::get('/{dangKyHocPhan}/grade-history', [DiemController::class, 'lichSuDiem'])->middleware('vai.tro:GIANG_VIEN,ADMIN');
    });

    Route::prefix('me/enrollments')->middleware('vai.tro:SINH_VIEN')->group(function () {
        Route::get('/', [DangKyHocPhanController::class, 'cuaToi']);
        Route::post('/', [DangKyHocPhanController::class, 'cuaToiStore']);
        Route::delete('/{dangKy}', [DangKyHocPhanController::class, 'cuaToiDestroy']);
    });

    Route::prefix('me')->middleware('vai.tro:SINH_VIEN')->group(function () {
        Route::get('attendance', [DiemDanhController::class, 'cuaToi'])->name('api/me/attendance');
        Route::get('attendance-summary', [DiemDanhController::class, 'thongKeCuaToi'])->name('api/me/attendance-summary');
        // Chương trình đào tạo của chính sinh viên — màn đăng ký dùng để biết môn theo kỳ.
        Route::get('curriculum', [ChuongTrinhDaoTaoController::class, 'cuaToi'])->name('api/me/curriculum');
    });

    /*
    | Danh mục Khoa / Ngành — ADR-020. Đọc mở cho cả ba vai trò (dữ liệu tham chiếu),
    | ghi chỉ ADMIN. Dropdown ở FE dùng `/options/khoa` và `/options/nganh` cho nhẹ.
    */
    Route::prefix('khoa')->group(function () {
        Route::get('/', [KhoaController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [KhoaController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::get('{khoa}', [KhoaController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{khoa}', [KhoaController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{khoa}', [KhoaController::class, 'destroy'])->middleware('vai.tro:ADMIN');
    });

    Route::prefix('nganh')->group(function () {
        Route::get('/', [NganhController::class, 'index'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [NganhController::class, 'store'])->middleware('vai.tro:ADMIN');
        Route::get('{nganh}', [NganhController::class, 'show'])->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{nganh}', [NganhController::class, 'update'])->middleware('vai.tro:ADMIN');
        Route::delete('{nganh}', [NganhController::class, 'destroy'])->middleware('vai.tro:ADMIN');
    });

    /*
    | Chương trình đào tạo — ADR-016 (bổ sung 2026-11-13). ADMIN ghi; cả ba vai trò
    | đọc vì sinh viên cần biết môn theo kỳ khi đăng ký học phần.
    */
    Route::prefix('curriculums')->group(function () {
        Route::get('/', [ChuongTrinhDaoTaoController::class, 'index'])
            ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::post('/', [ChuongTrinhDaoTaoController::class, 'store'])
            ->middleware('vai.tro:ADMIN');
        Route::get('{chuongTrinh}', [ChuongTrinhDaoTaoController::class, 'show'])
            ->middleware('vai.tro:ADMIN,GIANG_VIEN,SINH_VIEN');
        Route::put('{chuongTrinh}', [ChuongTrinhDaoTaoController::class, 'update'])
            ->middleware('vai.tro:ADMIN');
        Route::delete('{chuongTrinh}', [ChuongTrinhDaoTaoController::class, 'destroy'])
            ->middleware('vai.tro:ADMIN');
        Route::post('{chuongTrinh}/subjects', [ChuongTrinhDaoTaoController::class, 'themMon'])
            ->middleware('vai.tro:ADMIN');
        // `{mon}` là id của dòng `chuong_trinh_mon`, không phải id môn học.
        Route::put('{chuongTrinh}/subjects/{mon}', [ChuongTrinhDaoTaoController::class, 'suaMon'])
            ->middleware('vai.tro:ADMIN');
        Route::delete('{chuongTrinh}/subjects/{mon}', [ChuongTrinhDaoTaoController::class, 'xoaMon'])
            ->middleware('vai.tro:ADMIN');
        Route::post('{chuongTrinh}/import', [ChuongTrinhDaoTaoController::class, 'import'])
            ->middleware('vai.tro:ADMIN');
    });

    Route::prefix('exams')->group(function () {
        Route::get('/', [LichThiController::class, 'index'])->middleware('quyen:exams.view');
        Route::post('auto-schedule', [LichThiController::class, 'autoSchedule'])->middleware('quyen:exams.auto_schedule');
        Route::post('/', [LichThiController::class, 'store'])->middleware('quyen:exams.manage');
        Route::put('{lichThi}', [LichThiController::class, 'update'])->middleware('quyen:exams.manage');
        Route::delete('{lichThi}', [LichThiController::class, 'destroy'])->middleware('quyen:exams.manage');
    });

    /*
    | Buổi học — ADMIN là người xếp lịch và hủy buổi (như phòng đào tạo).
    | GIANG_VIEN chỉ được XEM lịch lớp mình (route `sections/{id}/sessions`
    | bên dưới) và ĐIỂM DANH — không tự sửa/hủy/xóa buổi.
    */
    Route::prefix('sessions')->group(function () {
        Route::get('{buoiHoc}/attendance', [DiemDanhController::class, 'danhSach'])
            ->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::put('{buoiHoc}/attendance', [DiemDanhController::class, 'luu'])
            ->middleware('vai.tro:ADMIN,GIANG_VIEN');
        Route::put('{buoiHoc}', [BuoiHocController::class, 'update'])
            ->middleware('vai.tro:ADMIN');
        Route::patch('{buoiHoc}/status', [BuoiHocController::class, 'capNhatTrangThai'])
            ->middleware('vai.tro:ADMIN');
        Route::delete('{buoiHoc}', [BuoiHocController::class, 'destroy'])
            ->middleware('vai.tro:ADMIN');
    });

    /*
    | Lớp học phần — SCR-25 → SCR-29, SCR-40/SCR-41 (docs/04 §10).
    | Nhập điểm & Chốt điểm mở cho GIANG_VIEN phụ trách lớp và ADMIN; Mở khóa điểm chỉ ADMIN.
    */
    Route::prefix('sections')->group(function () {
        Route::get('/', [LopHocPhanController::class, 'index'])->middleware('quyen:sections.view');
        Route::post('/', [LopHocPhanController::class, 'store'])->middleware('quyen:sections.manage');
        // Mở lớp hàng loạt theo chương trình + kỳ thứ (2026-11-13). Đặt trước
        // `{lopHocPhan}` để không bị hiểu nhầm thành tham số đường dẫn.
        Route::post('open-by-curriculum', [LopHocPhanController::class, 'moLopTheoChuongTrinh'])
            ->middleware('quyen:sections.manage');
        Route::post('{lopHocPhan}/finalize', [LopHocPhanController::class, 'chotDiem'])->middleware('quyen:grades.lock');
        Route::post('{lopHocPhan}/unlock', [LopHocPhanController::class, 'moKhoaDiem'])->middleware('quyen:grades.unlock');
        // Sinh viên xem roster lớp mình đã đăng ký (chỉ mã + tên, lọc ở controller);
        // Policy chặn sinh viên chưa đăng ký ACTIVE.
        Route::get('{lopHocPhan}/students', [LopHocPhanController::class, 'danhSachSinhVien'])->middleware('quyen:sections.view');
        Route::get('{lopHocPhan}/sessions', [BuoiHocController::class, 'index'])->middleware('quyen:sections.view');
        Route::post('{lopHocPhan}/sessions/generate', [BuoiHocController::class, 'generate'])->middleware('quyen:sessions.manage');
        Route::post('{lopHocPhan}/sessions', [BuoiHocController::class, 'store'])->middleware('quyen:sessions.manage');
        Route::get('{lopHocPhan}/grades', [LopHocPhanController::class, 'bangDiem'])->middleware('quyen:grades.view,grades.edit');
        Route::put('{lopHocPhan}/grades', [LopHocPhanController::class, 'capNhatDiemHangLoat'])->middleware('quyen:grades.edit');
        Route::get('{lopHocPhan}/attendance-summary', [LopHocPhanController::class, 'thongKeChuyenCan'])->middleware('quyen:grades.view,attendance.manage');
        Route::patch('{lopHocPhan}/status', [LopHocPhanController::class, 'capNhatTrangThai'])->middleware('quyen:sections.manage');
        Route::get('{lopHocPhan}', [LopHocPhanController::class, 'show'])->middleware('quyen:sections.view');
        Route::put('{lopHocPhan}', [LopHocPhanController::class, 'update'])->middleware('quyen:sections.manage');
        Route::delete('{lopHocPhan}', [LopHocPhanController::class, 'destroy'])->middleware('quyen:sections.manage');
    });

    /*
    | Người dùng — SCR-50/SCR-51 (docs/04 §3). Toàn bộ chỉ ADMIN.
    | `bulk-status` khai trước `{nguoiDung}` cho dễ đọc dù không xung đột đường dẫn.
    */
    Route::prefix('users')->middleware('vai.tro:ADMIN')->group(function () {
        Route::get('/', [NguoiDungController::class, 'index']);
        Route::post('/', [NguoiDungController::class, 'store']);
        Route::patch('bulk-status', [NguoiDungController::class, 'capNhatTrangThaiHangLoat']);
        Route::get('{nguoiDung}', [NguoiDungController::class, 'show']);
        Route::put('{nguoiDung}', [NguoiDungController::class, 'update']);
        Route::delete('{nguoiDung}', [NguoiDungController::class, 'destroy']);
        Route::patch('{nguoiDung}/status', [NguoiDungController::class, 'capNhatTrangThai']);
        Route::post('{nguoiDung}/reset-password', [NguoiDungController::class, 'datLaiMatKhau']);
    });

    Route::prefix('rbac')->middleware('quyen:roles.manage')->group(function () {
        Route::get('roles', [PhanQuyenController::class, 'danhSachVaiTro']);
        Route::post('roles', [PhanQuyenController::class, 'taoVaiTro']);
        Route::put('roles/{role}', [PhanQuyenController::class, 'capNhatVaiTro']);
        Route::delete('roles/{role}', [PhanQuyenController::class, 'xoaVaiTro']);
        Route::get('permissions', [PhanQuyenController::class, 'danhSachQuyen']);
        Route::get('users/{user}/roles', [PhanQuyenController::class, 'xemVaiTroNguoiDung']);
        Route::put('users/{user}/roles', [PhanQuyenController::class, 'ganVaiTroNguoiDung']);
    });

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
