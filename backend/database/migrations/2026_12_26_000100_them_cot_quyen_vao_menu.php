<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menu', 'quyen')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->json('quyen')->nullable()->after('vai_tro');
            });
        }

        // Backfill quyền RBAC cho các menu hệ thống có sẵn để vai trò phòng ban /
        // trưởng khoa / vai trò tự tạo tự động hiển thị đúng theo quyền RBAC.
        $cauHinh = [
            '/lop-hoc-phan' => ['vai_tro' => null, 'quyen' => ['sections.manage', 'attendance.manage', 'grades.view']],
            '/dang-ky' => ['vai_tro' => null, 'quyen' => ['enrollments.override']],
            '/diem-danh' => ['vai_tro' => null, 'quyen' => ['attendance.manage']],
            '/diem' => ['vai_tro' => null, 'quyen' => ['grades.view', 'grades.edit']],
            '/chuong-trinh-hoc' => ['vai_tro' => ['SINH_VIEN'], 'quyen' => ['enrollments.self']],
            '/dang-ky-hoc-phan' => ['vai_tro' => ['SINH_VIEN'], 'quyen' => ['enrollments.self']],
            '/dang-ky-cua-toi' => ['vai_tro' => ['SINH_VIEN'], 'quyen' => ['enrollments.self']],
            '/diem-danh-cua-toi' => ['vai_tro' => ['SINH_VIEN'], 'quyen' => ['attendance.self']],
            '/diem-cua-toi' => ['vai_tro' => ['SINH_VIEN'], 'quyen' => ['grades.self']],
            '/sinh-vien' => ['vai_tro' => null, 'quyen' => ['students.view']],
            '/giang-vien' => ['vai_tro' => null, 'quyen' => ['lecturers.view']],
            '/lop-hanh-chinh' => ['vai_tro' => null, 'quyen' => ['students.view']],
            '/mon-hoc' => ['vai_tro' => null, 'quyen' => ['sections.view', 'catalog.manage']],
            '/hoc-ky' => ['vai_tro' => null, 'quyen' => ['sections.view', 'catalog.manage']],
            '/phong-hoc' => ['vai_tro' => null, 'quyen' => ['catalog.manage', 'attendance.manage', 'exams.manage']],
            '/khoa' => ['vai_tro' => null, 'quyen' => ['catalog.manage']],
            '/nganh' => ['vai_tro' => null, 'quyen' => ['catalog.manage']],
            '/chuong-trinh-dao-tao' => ['vai_tro' => null, 'quyen' => ['catalog.manage']],
            '/lich-thi' => ['vai_tro' => null, 'quyen' => ['exams.view']],
            '/nguoi-dung' => ['vai_tro' => null, 'quyen' => ['users.manage']],
            '/phan-quyen' => ['vai_tro' => null, 'quyen' => ['roles.manage']],
            '/menu' => ['vai_tro' => null, 'quyen' => ['menus.manage']],
            '/cau-hinh' => ['vai_tro' => null, 'quyen' => ['settings.manage']],
            '/nhat-ky' => ['vai_tro' => null, 'quyen' => ['audit_logs.view']],
            '/thung-rac' => ['vai_tro' => null, 'quyen' => ['trash.restore']],
        ];

        foreach ($cauHinh as $url => $item) {
            DB::table('menu')
                ->where('url', $url)
                ->update([
                    'vai_tro' => $item['vai_tro'] === null ? null : json_encode($item['vai_tro']),
                    'quyen' => json_encode($item['quyen']),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('menu', 'quyen')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('quyen');
            });
        }
    }
};
