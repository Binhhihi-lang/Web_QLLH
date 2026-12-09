<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\Menu;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\NhatKy;
use App\Models\PhongHoc;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThungRacTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['must_change_password' => false]);
    }

    public function test_chua_dang_nhap_khong_the_xem_thung_rac(): void
    {
        $this->getJson('/api/trash/subjects')
            ->assertUnauthorized();
    }

    public function test_sinh_vien_khong_the_xem_thung_rac(): void
    {
        $svUser = User::factory()->sinhVien()->create(['must_change_password' => false]);

        $this->actingAs($svUser, 'sanctum')
            ->getJson('/api/trash/subjects')
            ->assertForbidden();
    }

    public function test_loai_thuc_the_khong_hop_le_tra_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/trash/khong-ton-tai')
            ->assertNotFound();
    }

    public function test_admin_xem_danh_sach_thung_rac_mon_hoc(): void
    {
        $monHoc = MonHoc::factory()->create(['ten_mon' => 'Môn để xóa']);
        $monHoc->delete();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/trash/subjects')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
    }

    public function test_admin_khoi_phuc_mon_hoc_thanh_cong(): void
    {
        $monHoc = MonHoc::factory()->create(['ten_mon' => 'Môn khôi phục']);
        $monHoc->delete();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/trash/subjects/{$monHoc->id}/restore")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('mon_hoc', [
            'id' => $monHoc->id,
            'deleted_at' => null,
        ]);
    }

    public function test_khoi_phuc_ban_ghi_khong_ton_tai_tra_404(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/trash/subjects/999999/restore')
            ->assertNotFound();
    }

    public function test_admin_xoa_xem_va_khoi_phuc_nguoi_dung_trong_thung_rac(): void
    {
        $adminKhac = User::factory()->admin()->create(['name' => 'Quản trị bị xóa']);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/users/{$adminKhac->id}")
            ->assertOk();

        $this->getJson('/api/trash/users')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $adminKhac->id)
            ->assertJsonPath('data.0.xoa_boi.id', $this->admin->id);

        $this->postJson("/api/trash/users/{$adminKhac->id}/restore")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', [
            'id' => $adminKhac->id,
            'deleted_at' => null,
            'restored_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('nhat_ky', [
            'doi_tuong_loai' => 'users',
            'doi_tuong_id' => $adminKhac->id,
            'hanh_dong' => NhatKy::KHOI_PHUC,
            'ghi_chu' => "Khôi phục người dùng #{$adminKhac->id} từ thùng rác",
        ]);
    }

    public function test_xoa_sinh_vien_va_lop_hanh_chinh_ghi_nhan_deleted_by(): void
    {
        $sinhVien = SinhVien::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create();

        $this->actingAs($this->admin, 'sanctum');

        $this->deleteJson("/api/students/{$sinhVien->id}")->assertOk();
        $this->deleteJson("/api/admin-classes/{$lopHanhChinh->id}")->assertOk();

        $this->assertSoftDeleted('sinh_vien', [
            'id' => $sinhVien->id,
            'deleted_by' => $this->admin->id,
        ]);
        $this->assertSoftDeleted('users', [
            'id' => $sinhVien->user_id,
            'deleted_by' => $this->admin->id,
        ]);
        $this->assertSoftDeleted('lop_hanh_chinh', [
            'id' => $lopHanhChinh->id,
            'deleted_by' => $this->admin->id,
        ]);
    }

    public function test_smoke_thung_rac_xem_va_khoi_phuc_toan_bo_map_type(): void
    {
        $mau = [
            'users' => User::factory()->create(),
            'students' => SinhVien::factory()->create(),
            'teachers' => GiangVien::factory()->create(),
            'admin-classes' => LopHanhChinh::factory()->create(),
            'subjects' => MonHoc::factory()->create(),
            'semesters' => HocKy::factory()->create(),
            'rooms' => PhongHoc::factory()->create(),
            'sections' => LopHocPhan::factory()->create(),
            'sessions' => BuoiHoc::factory()->create(),
            'menus' => Menu::factory()->create(),
            'khoa' => Khoa::factory()->create(),
            'nganh' => Nganh::factory()->create(),
        ];

        $this->actingAs($this->admin, 'sanctum');

        foreach ($mau as $type => $record) {
            $record->deleted_by = $this->admin->id;
            $record->save();
            $record->delete();

            $listRes = $this->getJson("/api/trash/{$type}")
                ->assertOk()
                ->assertJsonPath('success', true);

            $ids = array_column($listRes->json('data'), 'id');
            $this->assertContains($record->id, $ids, "Thùng rác {$type} không chứa bản ghi vừa xóa.");

            $this->postJson("/api/trash/{$type}/{$record->id}/restore")
                ->assertOk()
                ->assertJsonPath('success', true);

            $fresh = $record->fresh();
            $this->assertNull($fresh->deleted_at, "Không khôi phục được {$type}");
            $this->assertSame($this->admin->id, $fresh->restored_by, "Chưa lưu restored_by cho {$type}");
        }
    }
}
