<?php

namespace Tests\Feature;

use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\HocKy;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\SinhVien;
use App\Models\User;
use App\Services\DangKyHocPhanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ToiUuDangKyChiuTaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_si_so_hien_tai_dong_bo_khi_dang_ky_huy_va_loc_con_cho(): void
    {
        $hocKy = HocKy::factory()->create([
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::ONGOING,
        ]);

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'si_so_toi_da' => 2,
            'si_so_hien_tai' => 0,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $sv1 = SinhVien::factory()->create();
        $sv2 = SinhVien::factory()->create();
        $sv3 = SinhVien::factory()->create();
        foreach ([$sv1, $sv2, $sv3] as $sv) {
            $this->ganMonVaoCtdt($sv, $lop);
        }

        $dk1Id = $this->actingAs($sv1->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated()
            ->json('data.id');
        $this->assertSame(1, $lop->fresh()->si_so_hien_tai);

        $this->actingAs($sv2->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated();
        $this->assertSame(2, $lop->fresh()->si_so_hien_tai);

        // Lớp đã đầy: SV3 nhận 409 SECTION_FULL, si_so_hien_tai giữ nguyên 2.
        $this->actingAs($sv3->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SECTION_FULL');
        $this->assertSame(2, $lop->fresh()->si_so_hien_tai);

        // Lọc con_cho=false thấy lớp; con_cho=true không thấy lớp.
        $this->getJson("/api/sections?hoc_ky_id={$hocKy->id}&trang_thai=OPEN&con_cho=false")
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson("/api/sections?hoc_ky_id={$hocKy->id}&trang_thai=OPEN&con_cho=true")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // SV1 hủy đăng ký → si_so_hien_tai giảm còn 1, SV3 đăng ký được.
        $this->actingAs($sv1->user, 'sanctum')
            ->deleteJson("/api/me/enrollments/{$dk1Id}")
            ->assertOk();
        $this->assertSame(1, $lop->fresh()->si_so_hien_tai);

        $this->actingAs($sv3->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated();
        $this->assertSame(2, $lop->fresh()->si_so_hien_tai);
    }

    public function test_cache_sections_va_invalidation_khi_dang_ky_hoac_sua_lop(): void
    {
        $hocKy = HocKy::factory()->create([
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::ONGOING,
        ]);

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'si_so_toi_da' => 10,
            'si_so_hien_tai' => 0,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $sv = SinhVien::factory()->create();
        $this->ganMonVaoCtdt($sv, $lop);

        $url = "/api/sections?hoc_ky_id={$hocKy->id}&trang_thai=OPEN";

        $this->actingAs($sv->user, 'sanctum')
            ->getJson($url)
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS')
            ->assertJsonPath('data.0.si_so_hien_tai', 0);

        $this->getJson($url)
            ->assertOk()
            ->assertHeader('X-Cache', 'HIT');

        // Sau khi đăng ký, cache tự invalidate và lần đọc tiếp theo trả MISS + si_so_hien_tai = 1.
        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated();

        $this->getJson($url)
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS')
            ->assertJsonPath('data.0.si_so_hien_tai', 1);

        // Kiểm tra /api/options/sections cũng hỗ trợ X-Cache.
        $this->getJson('/api/options/sections')->assertOk()->assertHeader('X-Cache', 'MISS');
        $this->getJson('/api/options/sections')->assertOk()->assertHeader('X-Cache', 'HIT');
    }

    public function test_huy_lop_hoc_phan_dong_bo_si_so_hien_tai_ve_khong(): void
    {
        $admin = User::factory()->admin()->create();
        $lop = LopHocPhan::factory()->create(['si_so_toi_da' => 10, 'trang_thai' => LopHocPhan::OPEN]);
        DangKyHocPhan::factory()->count(3)->create(['lop_hoc_phan_id' => $lop->id]);
        $this->assertSame(3, $lop->fresh()->si_so_hien_tai);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/sections/{$lop->id}/status", ['trang_thai' => LopHocPhan::CANCELLED])
            ->assertOk();

        $this->assertSame(0, $lop->fresh()->si_so_hien_tai);
    }

    public function test_fallback_an_toan_khi_cache_bi_loi(): void
    {
        $hocKy = HocKy::factory()->create([
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::ONGOING,
        ]);
        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'si_so_toi_da' => 10,
            'trang_thai' => LopHocPhan::OPEN,
        ]);
        $sv = SinhVien::factory()->create();
        $this->ganMonVaoCtdt($sv, $lop);

        Cache::shouldReceive('remember')->andReturnUsing(fn ($key, $ttl, $cb) => $cb());
        Cache::shouldReceive('get')->andThrow(new \RuntimeException('Redis connection refused'));
        Cache::shouldReceive('put')->andThrow(new \RuntimeException('Redis connection refused'));

        $this->actingAs($sv->user, 'sanctum')
            ->getJson("/api/sections?hoc_ky_id={$hocKy->id}&trang_thai=OPEN")
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS')
            ->assertJsonCount(1, 'data');

        $dk = app(DangKyHocPhanService::class)->dangKy($sv, $lop, $sv->user_id);
        $this->assertSame(DangKyHocPhan::ACTIVE, $dk->trang_thai);
    }

    private function ganMonVaoCtdt(SinhVien $sv, LopHocPhan $lop): void
    {
        $lopHc = LopHanhChinh::query()->findOrFail($sv->lop_hanh_chinh_id);
        $namHoc = $lop->hocKy->namBatDauNamHoc();

        if ($lopHc->nam_nhap_hoc === null || $lopHc->nam_nhap_hoc > $namHoc) {
            $lopHc->update(['nam_nhap_hoc' => $namHoc]);
            $lopHc->refresh();
        }

        $ctdt = ChuongTrinhDaoTao::query()->firstOrCreate(
            ['nganh_id' => $lopHc->nganh_id, 'khoa_hoc' => $lopHc->khoa_hoc],
            [
                'ma_ctdt' => 'CT-'.$lopHc->nganh_id.'-'.$lopHc->khoa_hoc,
                'ten' => 'CTĐT Test',
                'so_nam' => 4.0,
                'so_ky' => 8,
                'trang_thai' => true,
            ],
        );

        $kyThu = max(1, (($namHoc - $lopHc->nam_nhap_hoc) * 2) + (int) $lop->hocKy->ky_thu);

        ChuongTrinhMon::query()->firstOrCreate(
            ['chuong_trinh_id' => $ctdt->id, 'mon_hoc_id' => $lop->mon_hoc_id],
            ['ky_thu' => min($kyThu, 8), 'bat_buoc' => true],
        );
    }
}
