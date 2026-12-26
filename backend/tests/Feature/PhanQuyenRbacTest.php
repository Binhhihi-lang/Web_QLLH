<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\Permission;
use App\Models\PhongHoc;
use App\Models\Role;
use App\Models\SinhVien;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TietHocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhanQuyenRbacTest extends TestCase
{
    use RefreshDatabase;

    private function taoAdmin(): User
    {
        return User::factory()->create([
            'email' => 'admin@example.com',
            'vai_tro' => User::ADMIN,
            'password' => Hash::make('password'),
            'must_change_password' => false,
        ]);
    }

    public function test_seeder_khoi_tao_du_6_vai_tro_va_tra_quyen_trong_auth_me(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $this->assertDatabaseHas('roles', ['ma_vai_tro' => Role::ADMIN, 'la_he_thong' => true]);
        $this->assertDatabaseHas('roles', ['ma_vai_tro' => Role::PHONG_DAO_TAO, 'la_he_thong' => false]);
        $this->assertDatabaseHas('roles', ['ma_vai_tro' => Role::PHONG_KHAO_THI, 'la_he_thong' => false]);
        $this->assertDatabaseHas('roles', ['ma_vai_tro' => Role::TRUONG_KHOA, 'la_he_thong' => false]);

        $token = $admin->createToken('test')->plainTextToken;
        $phanHoi = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertOk();

        $quyen = $phanHoi->json('data.quyen');
        $this->assertIsArray($quyen);
        $this->assertContains('roles.manage', $quyen);
        $this->assertContains('exams.auto_schedule', $quyen);
    }

    public function test_admin_tao_sua_xoa_vai_tro_va_chan_xoa_vai_tro_he_thong(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);
        $token = $admin->createToken('test')->plainTextToken;

        $quyenId = Permission::query()->where('ma_quyen', 'exams.view')->value('id');

        $tao = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/rbac/roles', [
                'ma_vai_tro' => 'TRO_LY_KHOA',
                'ten_vai_tro' => 'Trợ lý khoa',
                'mo_ta' => 'Hỗ trợ theo dõi lịch thi',
                'permission_ids' => [$quyenId],
            ])
            ->assertCreated()
            ->assertJsonPath('data.ma_vai_tro', 'TRO_LY_KHOA');

        $roleId = $tao->json('data.id');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/rbac/roles/{$roleId}", [
                'ten_vai_tro' => 'Trợ lý khoa cập nhật',
                'permission_ids' => [$quyenId],
            ])
            ->assertOk()
            ->assertJsonPath('data.ten_vai_tro', 'Trợ lý khoa cập nhật');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/rbac/roles/{$roleId}")
            ->assertOk();

        $adminRoleId = Role::query()->where('ma_vai_tro', Role::ADMIN)->value('id');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/rbac/roles/{$adminRoleId}")
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SYSTEM_ROLE_LOCKED');
    }

    public function test_phong_khao_thi_xep_duoc_lich_thi_va_bi_chan_quan_tri_he_thong(): void
    {
        $admin = $this->taoAdmin();
        $this->seed([RbacSeeder::class, TietHocSeeder::class]);

        $gv = GiangVien::factory()->create(['trang_thai' => true]);
        $khaoThiRole = Role::query()->where('ma_vai_tro', Role::PHONG_KHAO_THI)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [
                    ['role_id' => $khaoThiRole->id, 'khoa_id' => null],
                ],
            ])
            ->assertOk();

        $hocKy = HocKy::factory()->create([
            'ngay_bat_dau' => now()->addDays(2)->toDateString(),
            'ngay_ket_thuc' => now()->addMonths(3)->toDateString(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
        $monHoc = MonHoc::factory()->create(['trang_thai' => true]);
        $phong = PhongHoc::factory()->create(['trang_thai' => true]);

        $this->app['auth']->forgetGuards();
        $khaoThiToken = $gv->user->createToken('kt')->plainTextToken;

        // Có quyền exams.manage -> tạo lịch thi thành công
        $this->withHeader('Authorization', 'Bearer '.$khaoThiToken)
            ->postJson('/api/exams', [
                'hoc_ky_id' => $hocKy->id,
                'mon_hoc_id' => $monHoc->id,
                'ngay_thi' => $hocKy->ngay_bat_dau->copy()->addDays(5)->toDateString(),
                'tiet_bat_dau' => 1,
                'tiet_ket_thuc' => 2,
                'phong_hoc_id' => $phong->id,
            ])
            ->assertCreated();

        // Không có quyền users.manage / roles.manage -> bị chặn 403
        $this->withHeader('Authorization', 'Bearer '.$khaoThiToken)
            ->getJson('/api/users')
            ->assertStatus(403)
            ->assertJsonPath('ma_loi', 'FORBIDDEN');

        $this->withHeader('Authorization', 'Bearer '.$khaoThiToken)
            ->getJson('/api/rbac/roles')
            ->assertStatus(403)
            ->assertJsonPath('ma_loi', 'FORBIDDEN');
    }

    public function test_truong_khoa_chi_xem_duoc_lop_va_diem_thuoc_khoa_minh(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $khoaCntt = Khoa::factory()->create(['ma_khoa' => 'CNTT', 'ten_khoa' => 'Công nghệ thông tin']);
        $khoaKt = Khoa::factory()->create(['ma_khoa' => 'KT', 'ten_khoa' => 'Kinh tế']);

        $monCntt = MonHoc::factory()->create(['khoa_id' => $khoaCntt->id]);
        $monKt = MonHoc::factory()->create(['khoa_id' => $khoaKt->id]);

        $hocKy = HocKy::factory()->dangDienRa()->create();
        $gvKhac = GiangVien::factory()->create(['trang_thai' => true]);

        $lopCntt = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $monCntt->id,
            'giang_vien_id' => $gvKhac->id,
        ]);
        $lopKt = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $monKt->id,
            'giang_vien_id' => $gvKhac->id,
        ]);

        $truongKhoa = GiangVien::factory()->create(['trang_thai' => true]);
        $truongKhoaRole = Role::query()->where('ma_vai_tro', Role::TRUONG_KHOA)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$truongKhoa->user_id}/roles", [
                'assignments' => [
                    ['role_id' => $truongKhoaRole->id, 'khoa_id' => $khoaCntt->id],
                ],
            ])
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $tkToken = $truongKhoa->user->createToken('tk')->plainTextToken;

        // Danh sách chỉ trả về lớp thuộc khoa CNTT
        $ds = $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson('/api/sections')
            ->assertOk();
        $ids = collect($ds->json('data'))->pluck('id')->all();
        $this->assertContains($lopCntt->id, $ids);
        $this->assertNotContains($lopKt->id, $ids);

        // Xem chi tiết & bảng điểm khoa CNTT -> 200
        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/sections/{$lopCntt->id}")
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/sections/{$lopCntt->id}/grades")
            ->assertOk();

        // Xem lớp & bảng điểm khoa Kinh tế -> 403
        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/sections/{$lopKt->id}")
            ->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/sections/{$lopKt->id}/grades")
            ->assertStatus(403);
    }

    public function test_giang_vien_duoc_gan_admin_lap_tuc_co_toan_quyen_va_dang_nhap_cong_admin(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $gv = GiangVien::factory()->create(['trang_thai' => true]);
        $gv->user->update(['password' => Hash::make('password')]);
        $adminRole = Role::query()->where('ma_vai_tro', Role::ADMIN)->firstOrFail();
        $gvRole = Role::query()->where('ma_vai_tro', Role::GIANG_VIEN)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [
                    ['role_id' => $gvRole->id, 'khoa_id' => null],
                    ['role_id' => $adminRole->id, 'khoa_id' => null],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.vai_tro_rbac', [Role::ADMIN, Role::GIANG_VIEN]);

        $this->assertTrue($gv->user->fresh()->laAdmin());

        // Đăng nhập qua cổng ADMIN thành công
        $this->app['auth']->forgetGuards();
        $login = $this->postJson('/api/auth/login', [
            'email' => $gv->user->email,
            'password' => 'password',
            'vai_tro' => User::ADMIN,
        ])->assertOk();

        $this->assertContains(Role::ADMIN, $login->json('data.nguoi_dung.vai_tro_rbac'));
        $token = $login->json('data.token');

        // Truy cập được toàn bộ endpoint quản trị
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/users')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/rbac/roles')
            ->assertOk();
    }

    public function test_chan_gan_vai_tro_quan_tri_cho_sinh_vien(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $sv = SinhVien::factory()->create(['trang_thai' => true]);
        $adminRole = Role::query()->where('ma_vai_tro', Role::ADMIN)->firstOrFail();
        $daoTaoRole = Role::query()->where('ma_vai_tro', Role::PHONG_DAO_TAO)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$sv->user_id}/roles", [
                'assignments' => [['role_id' => $adminRole->id, 'khoa_id' => null]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('ma_loi', 'STUDENT_ROLE_RESTRICTED');

        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$sv->user_id}/roles", [
                'assignments' => [['role_id' => $daoTaoRole->id, 'khoa_id' => null]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('ma_loi', 'STUDENT_ROLE_RESTRICTED');
    }

    public function test_rang_buoc_bien_rbac_truong_khoa_va_chong_tu_khoa_admin(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $gv = GiangVien::factory()->create(['trang_thai' => true]);
        $tkRole = Role::query()->where('ma_vai_tro', Role::TRUONG_KHOA)->firstOrFail();
        $gvRole = Role::query()->where('ma_vai_tro', Role::GIANG_VIEN)->firstOrFail();
        $adminRole = Role::query()->where('ma_vai_tro', Role::ADMIN)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;

        // 1. Gán TRUONG_KHOA không có khoa_id -> 422 FACULTY_SCOPE_REQUIRED
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [['role_id' => $tkRole->id, 'khoa_id' => null]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('ma_loi', 'FACULTY_SCOPE_REQUIRED');

        // 2. Gỡ trắng vai trò (assignments = []) -> 422
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [],
            ])
            ->assertStatus(422);

        // 3. Tự gỡ quyền ADMIN của chính mình -> 409 ADMIN_LOCKOUT_PREVENTED
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$admin->id}/roles", [
                'assignments' => [['role_id' => $gvRole->id, 'khoa_id' => null]],
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'ADMIN_LOCKOUT_PREVENTED');

        // 4. Bỏ bớt quyền của vai trò hệ thống ADMIN -> 409 SYSTEM_ROLE_LOCKED
        $motQuyenId = Permission::query()->value('id');
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/roles/{$adminRole->id}", [
                'ten_vai_tro' => 'Quản trị viên',
                'permission_ids' => [$motQuyenId],
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SYSTEM_ROLE_LOCKED');
    }

    public function test_truong_khoa_bi_gioi_han_pham_vi_sinh_vien_va_giang_vien_theo_khoa(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $khoaCntt = Khoa::factory()->create(['ma_khoa' => 'CNTT', 'ten_khoa' => 'Công nghệ thông tin']);
        $khoaKt = Khoa::factory()->create(['ma_khoa' => 'KT', 'ten_khoa' => 'Kinh tế']);

        $nganhCntt = Nganh::factory()->create(['khoa_id' => $khoaCntt->id]);
        $nganhKt = Nganh::factory()->create(['khoa_id' => $khoaKt->id]);

        $lhcCntt = LopHanhChinh::factory()->create(['nganh_id' => $nganhCntt->id]);
        $lhcKt = LopHanhChinh::factory()->create(['nganh_id' => $nganhKt->id]);

        $svCntt = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lhcCntt->id]);
        $svKt = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lhcKt->id]);

        $gvCntt = GiangVien::factory()->create(['nganh_id' => $nganhCntt->id, 'trang_thai' => true]);
        $gvKt = GiangVien::factory()->create(['nganh_id' => $nganhKt->id, 'trang_thai' => true]);

        $tkRole = Role::query()->where('ma_vai_tro', Role::TRUONG_KHOA)->firstOrFail();
        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gvCntt->user_id}/roles", [
                'assignments' => [['role_id' => $tkRole->id, 'khoa_id' => $khoaCntt->id]],
            ])
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $tkToken = $gvCntt->user->createToken('tk')->plainTextToken;

        $dsSv = $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson('/api/students')
            ->assertOk();
        $svIds = collect($dsSv->json('data'))->pluck('id')->all();
        $this->assertContains($svCntt->id, $svIds);
        $this->assertNotContains($svKt->id, $svIds);

        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/students/{$svKt->id}")
            ->assertStatus(403);

        $dsGv = $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson('/api/teachers')
            ->assertOk();
        $gvIds = collect($dsGv->json('data'))->pluck('id')->all();
        $this->assertContains($gvCntt->id, $gvIds);
        $this->assertNotContains($gvKt->id, $gvIds);

        $this->withHeader('Authorization', 'Bearer '.$tkToken)
            ->getJson("/api/teachers/{$gvKt->id}")
            ->assertStatus(403);
    }

    public function test_phong_dao_tao_va_phong_khao_thi_truy_cap_dung_quyen_rbac(): void
    {
        $admin = $this->taoAdmin();
        $this->seed([RbacSeeder::class, TietHocSeeder::class]);

        $gvDaoTao = GiangVien::factory()->create(['trang_thai' => true]);
        $daoTaoRole = Role::query()->where('ma_vai_tro', Role::PHONG_DAO_TAO)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gvDaoTao->user_id}/roles", [
                'assignments' => [['role_id' => $daoTaoRole->id, 'khoa_id' => null]],
            ])
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $dtToken = $gvDaoTao->user->createToken('dt')->plainTextToken;

        // Phòng Đào tạo tạo được môn học (catalog.manage)
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->postJson('/api/subjects', [
                'ma_mon' => 'DT999',
                'ten_mon' => 'Môn kiểm thử phòng đào tạo',
                'so_tin_chi' => 3,
                'loai_hoc_phan' => 'LY_THUYET',
            ])
            ->assertCreated();

        // Phòng Đào tạo bị chặn quản lý người dùng và phân quyền
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/users')
            ->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/rbac/roles')
            ->assertStatus(403);
    }

    public function test_chuyen_han_giang_vien_sang_phong_dao_tao_mat_quyen_cu_thu_hoi_token_va_dung_menu_moi(): void
    {
        $admin = $this->taoAdmin();
        $this->seed([RbacSeeder::class, MenuSeeder::class]);

        $khoa = Khoa::factory()->create(['ma_khoa' => 'CNTT', 'ten_khoa' => 'Công nghệ thông tin']);
        $nganh = Nganh::factory()->create(['khoa_id' => $khoa->id]);
        $gv = GiangVien::factory()->create(['nganh_id' => $nganh->id, 'trang_thai' => true]);
        $gv->user->update(['password' => Hash::make('password'), 'must_change_password' => false]);

        $hocKy = HocKy::factory()->create(['trang_thai' => HocKy::ONGOING]);
        $mon = MonHoc::factory()->create(['khoa_id' => $khoa->id]);
        $phong = PhongHoc::factory()->create();
        $lop = LopHocPhan::factory()->create([
            'mon_hoc_id' => $mon->id,
            'hoc_ky_id' => $hocKy->id,
            'giang_vien_id' => $gv->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'phong_hoc_id' => $phong->id,
            'trang_thai' => BuoiHoc::SCHEDULED,
        ]);

        // GV đang có phiên đăng nhập hoạt động trước khi đổi vai trò.
        $oldGvToken = $gv->user->createToken('gv-old')->plainTextToken;
        $daoTaoRole = Role::query()->where('ma_vai_tro', Role::PHONG_DAO_TAO)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [['role_id' => $daoTaoRole->id, 'khoa_id' => null]],
            ])
            ->assertOk()
            ->assertJsonPath('data.vai_tro_rbac', [Role::PHONG_DAO_TAO]);

        // 1. Token cũ bị thu hồi ngay lập tức.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$oldGvToken)
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // 2. Cổng GIANG_VIEN bị chặn ROLE_MISMATCH.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/auth/login', [
            'email' => $gv->user->email,
            'password' => 'password',
            'vai_tro' => User::GIANG_VIEN,
        ])
            ->assertStatus(403)
            ->assertJsonPath('ma_loi', 'ROLE_MISMATCH');

        // 3. Cổng ADMIN đăng nhập thành công và nhận đúng ten_vai_tro_rbac.
        $login = $this->postJson('/api/auth/login', [
            'email' => $gv->user->email,
            'password' => 'password',
            'vai_tro' => User::ADMIN,
        ])
            ->assertOk()
            ->assertJsonPath('data.nguoi_dung.vai_tro_rbac', [Role::PHONG_DAO_TAO])
            ->assertJsonPath('data.nguoi_dung.ten_vai_tro_rbac', ['Phòng Đào tạo']);

        $dtToken = $login->json('data.token');

        // 4. Menu không còn /diem-danh nhưng có đầy đủ menu đào tạo/học vụ.
        $this->app['auth']->forgetGuards();
        $menusRes = $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/menus?vi_tri=sidebar')
            ->assertOk();
        $urls = collect($menusRes->json('data'))->pluck('url')->all();
        $this->assertNotContains('/diem-danh', $urls);
        $this->assertContains('/khoa', $urls);
        $this->assertContains('/mon-hoc', $urls);
        $this->assertContains('/lop-hoc-phan', $urls);
        $this->assertContains('/dang-ky', $urls);

        // 5. Không còn quyền điểm danh (403).
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->putJson("/api/sessions/{$buoi->id}/attendance", ['danh_sach' => []])
            ->assertStatus(403);

        // 6. Vào được Dashboard Admin và toàn bộ endpoint đọc/ghi danh mục đào tạo.
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/dashboard/admin')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/subjects')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/semesters')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->getJson('/api/khoa')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$dtToken)
            ->postJson('/api/subjects', [
                'ma_mon' => 'DT888',
                'ten_mon' => 'Môn đào tạo mới',
                'so_tin_chi' => 3,
                'loai_hoc_phan' => 'LY_THUYET',
            ])
            ->assertCreated();
    }

    public function test_sua_quyen_role_thu_hoi_token_user_lien_quan_nhung_giu_token_admin(): void
    {
        $admin = $this->taoAdmin();
        $this->seed(RbacSeeder::class);

        $gv = GiangVien::factory()->create(['trang_thai' => true]);
        $daoTaoRole = Role::query()->where('ma_vai_tro', Role::PHONG_DAO_TAO)->firstOrFail();

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/users/{$gv->user_id}/roles", [
                'assignments' => [['role_id' => $daoTaoRole->id, 'khoa_id' => null]],
            ])
            ->assertOk();

        $userToken = $gv->user->createToken('dt-active')->plainTextToken;
        $permIds = $daoTaoRole->permissions()->pluck('permissions.id')->all();

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/rbac/roles/{$daoTaoRole->id}", [
                'ten_vai_tro' => 'Phòng Đào tạo',
                'permission_ids' => $permIds,
            ])
            ->assertOk();

        // Token của user thuộc role bị thu hồi.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // Token của Admin đang thao tác vẫn hoạt động bình thường.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->getJson('/api/auth/me')
            ->assertOk();
    }
}
