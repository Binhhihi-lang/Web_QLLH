<?php

namespace Tests\Feature;

use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\Permission;
use App\Models\PhongHoc;
use App\Models\Role;
use App\Models\User;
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
}
