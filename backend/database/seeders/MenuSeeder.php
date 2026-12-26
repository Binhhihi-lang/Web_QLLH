<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Menu theo SCR trong docs/05-screens.md, đường dẫn khớp route Angular sẽ dựng.
     */
    public function run(): void
    {
        $menus = [
            // --- Sidebar: Tổng quan ---
            ['ten' => 'Dashboard', 'url' => '/dashboard', 'vi_tri' => 'sidebar', 'nhom' => 'Tổng quan', 'vai_tro' => null, 'quyen' => null, 'thu_tu' => 1],

            // --- Sidebar: Học vụ ---
            ['ten' => 'Lịch học', 'url' => '/lich-hoc', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => null, 'thu_tu' => 10],
            ['ten' => 'Lịch thi', 'url' => '/lich-thi', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => ['exams.view'], 'thu_tu' => 11],
            ['ten' => 'Lớp học phần', 'url' => '/lop-hoc-phan', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => ['sections.manage', 'attendance.manage', 'grades.view'], 'thu_tu' => 12],
            ['ten' => 'Đăng ký', 'url' => '/dang-ky', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => ['enrollments.override'], 'thu_tu' => 13],
            ['ten' => 'Điểm danh', 'url' => '/diem-danh', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => ['attendance.manage'], 'thu_tu' => 14],
            ['ten' => 'Điểm', 'url' => '/diem', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => null, 'quyen' => ['grades.view', 'grades.edit'], 'thu_tu' => 15],
            // Năm mục dành riêng cho sinh viên: gắn vai_tro = ['SINH_VIEN'] để ADMIN không bị lẫn menu sinh viên.
            ['ten' => 'Chương trình học', 'url' => '/chuong-trinh-hoc', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => [User::SINH_VIEN], 'quyen' => ['enrollments.self'], 'thu_tu' => 15],
            ['ten' => 'Đăng ký học phần', 'url' => '/dang-ky-hoc-phan', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => [User::SINH_VIEN], 'quyen' => ['enrollments.self'], 'thu_tu' => 16],
            ['ten' => 'Lịch sử đăng ký', 'url' => '/dang-ky-cua-toi', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => [User::SINH_VIEN], 'quyen' => ['enrollments.self'], 'thu_tu' => 17],
            ['ten' => 'Điểm danh', 'url' => '/diem-danh-cua-toi', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => [User::SINH_VIEN], 'quyen' => ['attendance.self'], 'thu_tu' => 18],
            ['ten' => 'Điểm', 'url' => '/diem-cua-toi', 'vi_tri' => 'sidebar', 'nhom' => 'Học vụ', 'vai_tro' => [User::SINH_VIEN], 'quyen' => ['grades.self'], 'thu_tu' => 19],

            // --- Sidebar: Đào tạo ---
            ['ten' => 'Sinh viên', 'url' => '/sinh-vien', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['students.view'], 'thu_tu' => 20],
            ['ten' => 'Giảng viên', 'url' => '/giang-vien', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['lecturers.view'], 'thu_tu' => 21],
            ['ten' => 'Lớp hành chính', 'url' => '/lop-hanh-chinh', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['students.view'], 'thu_tu' => 22],
            ['ten' => 'Môn học', 'url' => '/mon-hoc', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['sections.view', 'catalog.manage'], 'thu_tu' => 23],
            ['ten' => 'Học kỳ', 'url' => '/hoc-ky', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['sections.view', 'catalog.manage'], 'thu_tu' => 24],
            ['ten' => 'Phòng học', 'url' => '/phong-hoc', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['catalog.manage', 'attendance.manage', 'exams.manage'], 'thu_tu' => 25],
            ['ten' => 'Khoa', 'url' => '/khoa', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['catalog.manage'], 'thu_tu' => 26],
            ['ten' => 'Ngành', 'url' => '/nganh', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['catalog.manage'], 'thu_tu' => 27],
            ['ten' => 'Chương trình đào tạo', 'url' => '/chuong-trinh-dao-tao', 'vi_tri' => 'sidebar', 'nhom' => 'Đào tạo', 'vai_tro' => null, 'quyen' => ['catalog.manage'], 'thu_tu' => 28],

            // --- Sidebar: Hệ thống ---
            ['ten' => 'Người dùng', 'url' => '/nguoi-dung', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['users.manage'], 'thu_tu' => 30],
            ['ten' => 'Menu', 'url' => '/menu', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['menus.manage'], 'thu_tu' => 31],
            ['ten' => 'Cấu hình', 'url' => '/cau-hinh', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['settings.manage'], 'thu_tu' => 32],
            ['ten' => 'Nhật ký', 'url' => '/nhat-ky', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['audit_logs.view'], 'thu_tu' => 33],
            ['ten' => 'Thùng rác', 'url' => '/thung-rac', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['trash.restore'], 'thu_tu' => 34],
            ['ten' => 'Phân quyền', 'url' => '/phan-quyen', 'vi_tri' => 'sidebar', 'nhom' => 'Hệ thống', 'vai_tro' => null, 'quyen' => ['roles.manage'], 'thu_tu' => 35],

            // --- Sidebar: Cá nhân ---
            ['ten' => 'Tài khoản của tôi', 'url' => '/tai-khoan', 'vi_tri' => 'sidebar', 'nhom' => 'Cá nhân', 'vai_tro' => null, 'quyen' => null, 'thu_tu' => 40],

            // --- Header ---
            ['ten' => 'Giới thiệu', 'url' => '/gioi-thieu', 'vi_tri' => 'header', 'nhom' => null, 'vai_tro' => null, 'quyen' => null, 'thu_tu' => 1],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(
                ['url' => $menu['url'], 'vi_tri' => $menu['vi_tri']],
                $menu + ['trang_thai' => true]
            );
        }
    }
}
