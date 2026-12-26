<?php

namespace Database\Seeders;

use App\Models\GiangVien;
use App\Models\Khoa;
use App\Models\Nganh;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $cacQuyen = [
            // Nhóm Đào tạo
            ['ma_quyen' => 'catalog.manage', 'nhom' => 'dao_tao', 'ten_quyen' => 'Quản lý danh mục đào tạo (Khoa, Ngành, Môn, CTĐT, Học kỳ, Phòng, Giảng viên)'],
            ['ma_quyen' => 'students.view', 'nhom' => 'dao_tao', 'ten_quyen' => 'Xem danh sách & hồ sơ sinh viên'],
            ['ma_quyen' => 'students.manage', 'nhom' => 'dao_tao', 'ten_quyen' => 'Thêm, sửa, xóa sinh viên & lớp hành chính'],
            ['ma_quyen' => 'lecturers.view', 'nhom' => 'dao_tao', 'ten_quyen' => 'Xem danh sách & hồ sơ giảng viên'],
            // Nhóm Học vụ
            ['ma_quyen' => 'sections.view', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Xem lớp học phần & thời khóa biểu'],
            ['ma_quyen' => 'sections.manage', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Mở, sửa, đóng/hủy lớp học phần'],
            ['ma_quyen' => 'sessions.manage', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Sinh, thêm, sửa, hủy buổi học'],
            ['ma_quyen' => 'enrollments.view', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Xem danh sách đăng ký học phần'],
            ['ma_quyen' => 'enrollments.override', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Đăng ký hộ / hủy đăng ký cho sinh viên'],
            ['ma_quyen' => 'enrollments.self', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Sinh viên tự đăng ký / hủy học phần'],
            ['ma_quyen' => 'attendance.manage', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Điểm danh lớp học phần'],
            ['ma_quyen' => 'attendance.self', 'nhom' => 'hoc_vu', 'ten_quyen' => 'Sinh viên xem chuyên cần cá nhân'],
            // Nhóm Khảo thí & Điểm
            ['ma_quyen' => 'grades.view', 'nhom' => 'khao_thi', 'ten_quyen' => 'Xem bảng điểm & lịch sử sửa điểm'],
            ['ma_quyen' => 'grades.edit', 'nhom' => 'khao_thi', 'ten_quyen' => 'Nhập và cập nhật điểm'],
            ['ma_quyen' => 'grades.lock', 'nhom' => 'khao_thi', 'ten_quyen' => 'Chốt điểm lớp học phần'],
            ['ma_quyen' => 'grades.unlock', 'nhom' => 'khao_thi', 'ten_quyen' => 'Mở khóa điểm lớp đã chốt'],
            ['ma_quyen' => 'grades.self', 'nhom' => 'khao_thi', 'ten_quyen' => 'Sinh viên xem điểm & GPA cá nhân'],
            ['ma_quyen' => 'exams.view', 'nhom' => 'khao_thi', 'ten_quyen' => 'Xem lịch thi'],
            ['ma_quyen' => 'exams.manage', 'nhom' => 'khao_thi', 'ten_quyen' => 'Tạo, sửa, xóa ca thi'],
            ['ma_quyen' => 'exams.auto_schedule', 'nhom' => 'khao_thi', 'ten_quyen' => 'Xếp lịch thi tự động'],
            // Nhóm Hệ thống
            ['ma_quyen' => 'users.manage', 'nhom' => 'he_thong', 'ten_quyen' => 'Quản lý tài khoản người dùng'],
            ['ma_quyen' => 'roles.manage', 'nhom' => 'he_thong', 'ten_quyen' => 'Quản lý vai trò & phân quyền RBAC'],
            ['ma_quyen' => 'menus.manage', 'nhom' => 'he_thong', 'ten_quyen' => 'Quản lý cấu hình menu'],
            ['ma_quyen' => 'settings.manage', 'nhom' => 'he_thong', 'ten_quyen' => 'Quản lý cấu hình quy đổi điểm'],
            ['ma_quyen' => 'audit_logs.view', 'nhom' => 'he_thong', 'ten_quyen' => 'Xem nhật ký thao tác hệ thống'],
            ['ma_quyen' => 'trash.restore', 'nhom' => 'he_thong', 'ten_quyen' => 'Xem & khôi phục thùng rác'],
        ];

        $quyenTheoMa = [];
        foreach ($cacQuyen as $q) {
            $banGhi = Permission::query()->updateOrCreate(
                ['ma_quyen' => $q['ma_quyen']],
                ['nhom' => $q['nhom'], 'ten_quyen' => $q['ten_quyen']]
            );
            $quyenTheoMa[$q['ma_quyen']] = $banGhi->id;
        }

        $cacVaiTro = [
            [
                'ma_vai_tro' => Role::ADMIN,
                'ten_vai_tro' => 'Quản trị viên',
                'mo_ta' => 'Toàn quyền quản trị hệ thống và phân quyền.',
                'la_he_thong' => true,
                'quyen' => array_keys($quyenTheoMa),
            ],
            [
                'ma_vai_tro' => Role::GIANG_VIEN,
                'ten_vai_tro' => 'Giảng viên',
                'mo_ta' => 'Giảng dạy, điểm danh, nhập và chốt điểm các lớp được phân công.',
                'la_he_thong' => true,
                'quyen' => User::quyenMacDinhTheoVaiTro(User::GIANG_VIEN),
            ],
            [
                'ma_vai_tro' => Role::SINH_VIEN,
                'ten_vai_tro' => 'Sinh viên',
                'mo_ta' => 'Đăng ký học phần, xem lịch học, lịch thi, điểm danh và kết quả học tập.',
                'la_he_thong' => true,
                'quyen' => User::quyenMacDinhTheoVaiTro(User::SINH_VIEN),
            ],
            [
                'ma_vai_tro' => Role::PHONG_DAO_TAO,
                'ten_vai_tro' => 'Phòng Đào tạo',
                'mo_ta' => 'Quản lý danh mục đào tạo, mở lớp học phần, xếp lịch học và đăng ký hộ.',
                'la_he_thong' => false,
                'quyen' => [
                    'catalog.manage',
                    'students.view',
                    'students.manage',
                    'lecturers.view',
                    'sections.view',
                    'sections.manage',
                    'sessions.manage',
                    'enrollments.view',
                    'enrollments.override',
                    'exams.view',
                    'grades.view',
                ],
            ],
            [
                'ma_vai_tro' => Role::PHONG_KHAO_THI,
                'ten_vai_tro' => 'Phòng Khảo thí',
                'mo_ta' => 'Quản lý lịch thi, xếp lịch thi tự động, theo dõi và chốt/mở khóa điểm.',
                'la_he_thong' => false,
                'quyen' => [
                    'sections.view',
                    'exams.view',
                    'exams.manage',
                    'exams.auto_schedule',
                    'grades.view',
                    'grades.lock',
                    'grades.unlock',
                    'settings.manage',
                ],
            ],
            [
                'ma_vai_tro' => Role::TRUONG_KHOA,
                'ten_vai_tro' => 'Trưởng khoa',
                'mo_ta' => 'Theo dõi lớp học phần, sinh viên và bảng điểm trong phạm vi khoa được giao.',
                'la_he_thong' => false,
                'quyen' => [
                    'students.view',
                    'lecturers.view',
                    'sections.view',
                    'enrollments.view',
                    'grades.view',
                    'exams.view',
                ],
            ],
        ];

        $vaiTroTheoMa = [];
        foreach ($cacVaiTro as $vt) {
            $role = Role::query()->updateOrCreate(
                ['ma_vai_tro' => $vt['ma_vai_tro']],
                [
                    'ten_vai_tro' => $vt['ten_vai_tro'],
                    'mo_ta' => $vt['mo_ta'],
                    'la_he_thong' => $vt['la_he_thong'],
                ]
            );
            $role->permissions()->sync(
                array_values(array_intersect_key($quyenTheoMa, array_flip($vt['quyen'])))
            );
            $vaiTroTheoMa[$vt['ma_vai_tro']] = $role->id;
        }

        // Gán sẵn vai trò RBAC cho 3 tài khoản demo mở rộng (idempotent).
        $bayGio = now();
        $taiKhoanDemo = [
            'daotao@example.com' => ['ma_vai_tro' => Role::PHONG_DAO_TAO, 'khoa_id' => null],
            'khaothi@example.com' => ['ma_vai_tro' => Role::PHONG_KHAO_THI, 'khoa_id' => null],
        ];

        $khoaCnttId = Schema::hasTable('khoa')
            ? Khoa::query()->where('ma_khoa', 'CNTT')->value('id') ?? Khoa::query()->value('id')
            : null;
        if ($khoaCnttId !== null) {
            $taiKhoanDemo['truongkhoa@example.com'] = [
                'ma_vai_tro' => Role::TRUONG_KHOA,
                'khoa_id' => (int) $khoaCnttId,
            ];

            // Gắn hồ sơ giảng viên khoa CNTT cho Trưởng khoa nếu chưa có.
            $userTk = User::query()->where('email', 'truongkhoa@example.com')->first();
            if ($userTk !== null && Schema::hasTable('giang_vien') && Schema::hasTable('nganh')) {
                $nganhCnttId = Nganh::query()->where('khoa_id', $khoaCnttId)->value('id');
                GiangVien::withTrashed()->updateOrCreate(
                    ['user_id' => $userTk->id],
                    [
                        'ma_gv' => 'GV_TK_CNTT',
                        'ho_ten' => $userTk->name,
                        'email' => $userTk->email,
                        'nganh_id' => $nganhCnttId,
                        'trang_thai' => true,
                        'deleted_at' => null,
                    ],
                );
            }
        }

        $demoEmails = array_keys($taiKhoanDemo);
        foreach ($taiKhoanDemo as $email => $cauHinh) {
            $u = User::query()->where('email', $email)->first();
            $rId = $vaiTroTheoMa[$cauHinh['ma_vai_tro']] ?? null;
            if ($u === null || $rId === null) {
                continue;
            }
            DB::table('user_role')->where('user_id', $u->id)->delete();
            DB::table('user_role')->insert([
                'user_id' => $u->id,
                'role_id' => $rId,
                'khoa_id' => $cauHinh['khoa_id'],
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ]);
            $u->xoaCacheQuyen();
        }

        // Đồng bộ các tài khoản hiện có vào bảng user_role nếu tài khoản CHƯA có dòng nào.
        $users = User::withTrashed()->whereNotIn('email', $demoEmails)->get(['id', 'vai_tro']);
        $daCoUser = DB::table('user_role')
            ->distinct()
            ->pluck('user_id')
            ->flip()
            ->all();

        $chen = [];
        foreach ($users as $user) {
            if (isset($daCoUser[$user->id])) {
                continue;
            }
            $roleId = $vaiTroTheoMa[$user->vai_tro] ?? null;
            if ($roleId === null) {
                continue;
            }
            $chen[] = [
                'user_id' => $user->id,
                'role_id' => $roleId,
                'khoa_id' => null,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
            $daCoUser[$user->id] = true;
        }

        foreach (array_chunk($chen, 500) as $nhom) {
            DB::table('user_role')->insert($nhom);
        }
    }
}
