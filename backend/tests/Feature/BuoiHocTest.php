<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\DangKyHocPhan;
use App\Models\DiemDanh;
use App\Models\HocKy;
use App\Models\LopHocPhan;
use App\Models\PhongHoc;
use App\Models\SinhVien;
use App\Models\User;
use Database\Seeders\TietHocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuoiHocTest extends TestCase
{
    use RefreshDatabase;

    private HocKy $ky;

    private LopHocPhan $lop;

    private PhongHoc $phong;

    protected function setUp(): void
    {
        parent::setUp();
        // Cố định thời điểm: PAST_DATE chặn ngày đã qua, không cố định thì test
        // sẽ đỏ dần theo thời gian thực dù code không đổi.
        $this->travelTo('2026-11-02 08:00:00');
        $this->seed(TietHocSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        // Học kỳ 02/11/2026 – 10/01/2027, thứ 2 là 02/11/2026.
        $this->ky = HocKy::factory()->create([
            'ngay_bat_dau' => '2026-11-02',
            'ngay_ket_thuc' => '2027-01-10',
            'trang_thai' => HocKy::ONGOING,
        ]);
        $this->lop = LopHocPhan::factory()->create(['hoc_ky_id' => $this->ky->id]);
        $this->phong = PhongHoc::factory()->create(['trang_thai' => true]);
    }

    private function sinhLich(array $duLieu = [])
    {
        return $this->postJson("/api/sections/{$this->lop->id}/sessions/generate", [
            'thu' => [2, 4],
            'tiet_bat_dau' => 7,
            'tiet_ket_thuc' => 9,
            'phong_hoc_id' => $this->phong->id,
            'tu_ngay' => '2026-11-02',
            'den_ngay' => '2026-11-15',
            ...$duLieu,
        ]);
    }

    public function test_sinh_lich_tao_buoi_theo_thu_va_tiet(): void
    {
        $this->sinhLich()->assertCreated();

        // 02/11 (T2), 04/11 (T4), 09/11 (T2), 11/11 (T4)
        $this->assertSame(4, BuoiHoc::query()->count());

        $dau = BuoiHoc::query()->orderBy('ngay_hoc')->first();
        $this->assertSame('2026-11-02', $dau->ngay_hoc->toDateString());
        $this->assertSame(7, $dau->tiet_bat_dau);
        $this->assertSame(9, $dau->tiet_ket_thuc);
        $this->assertSame('12:30:00', $dau->gio_bat_dau);
        $this->assertSame('15:10:00', $dau->gio_ket_thuc);
        $this->assertSame(BuoiHoc::SCHEDULED, $dau->trang_thai);
    }

    public function test_sinh_lich_dung_o_ngay_ket_thuc_hoc_ky(): void
    {
        $this->sinhLich([
            'tu_ngay' => '2026-12-28',
            'den_ngay' => '2027-03-01',
        ])->assertCreated();

        // 28/12 (T2), 30/12 (T4), 04/01 (T2), 06/01 (T4) — 08/01 vượt 10/01 nên dừng.
        $this->assertSame(4, BuoiHoc::query()->count());
        $this->assertSame('2027-01-06', BuoiHoc::query()->orderByDesc('ngay_hoc')->first()->ngay_hoc->toDateString());
    }

    public function test_sinh_lich_tu_choi_khi_trung_phong_va_khong_tao_buoi_nao(): void
    {
        $this->sinhLich()->assertCreated();
        $truoc = BuoiHoc::query()->count();

        $this->sinhLich([
            'tu_ngay' => '2026-11-09',
            'den_ngay' => '2026-11-10',
        ])->assertStatus(409)->assertJsonPath('ma_loi', 'SCHEDULE_CONFLICT');

        $this->assertSame($truoc, BuoiHoc::query()->count());
    }

    public function test_sinh_lich_tu_choi_khi_hoc_ky_da_dong(): void
    {
        $this->ky->update(['trang_thai' => HocKy::CLOSED]);

        $this->sinhLich()->assertStatus(409)->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');
        $this->assertSame(0, BuoiHoc::query()->count());
    }

    public function test_sinh_lich_tu_choi_ngay_ngoai_hoc_ky(): void
    {
        $this->sinhLich(['tu_ngay' => '2026-10-01'])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SESSION_OUTSIDE_SEMESTER');
    }

    public function test_them_buoi_le_tu_tiet_tu_tinh_gio(): void
    {
        $this->postJson("/api/sections/{$this->lop->id}/sessions", [
            'ngay_hoc' => '2026-11-03',
            'tiet_bat_dau' => 1,
            'tiet_ket_thuc' => 3,
            'phong_hoc_id' => $this->phong->id,
        ])->assertCreated()
            ->assertJsonPath('data.tiet_bat_dau', 1)
            ->assertJsonPath('data.gio_bat_dau', '06:30')
            ->assertJsonPath('data.gio_ket_thuc', '09:10');
    }

    public function test_huy_buoi_giu_ban_ghi_tren_lich(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-03',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
        ]);

        $this->patchJson("/api/sessions/{$buoi->id}/status", [
            'trang_thai' => BuoiHoc::CANCELLED,
            'ly_do_huy' => 'Trường nghỉ lễ',
        ])->assertOk()->assertJsonPath('data.trang_thai', BuoiHoc::CANCELLED);

        $this->assertDatabaseHas('buoi_hoc', ['id' => $buoi->id, 'trang_thai' => BuoiHoc::CANCELLED]);
        $this->assertNull($buoi->fresh()->deleted_at);
    }

    public function test_huy_buoi_da_diem_danh_can_xac_nhan(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-03',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
        ]);
        $sv = SinhVien::factory()->create();
        $dangKy = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sv->id,
            'lop_hoc_phan_id' => $this->lop->id,
        ]);
        DiemDanh::factory()->create([
            'buoi_hoc_id' => $buoi->id,
            'dang_ky_hoc_phan_id' => $dangKy->id,
        ]);

        $this->patchJson("/api/sessions/{$buoi->id}/status", ['trang_thai' => BuoiHoc::CANCELLED])
            ->assertStatus(409);

        $this->patchJson("/api/sessions/{$buoi->id}/status", [
            'trang_thai' => BuoiHoc::CANCELLED,
            'xac_nhan' => true,
        ])->assertOk();
    }

    public function test_sua_buoi_sang_gio_trung_thi_bao_xung_dot(): void
    {
        $this->sinhLich()->assertCreated();
        $buoi = BuoiHoc::query()->whereDate('ngay_hoc', '2026-11-04')->firstOrFail();

        $this->putJson("/api/sessions/{$buoi->id}", [
            'ngay_hoc' => '2026-11-09',
            'tiet_bat_dau' => 7,
            'tiet_ket_thuc' => 9,
            'phong_hoc_id' => $this->phong->id,
        ])->assertStatus(409)->assertJsonPath('ma_loi', 'SCHEDULE_CONFLICT');
    }

    public function test_giang_vien_lop_khac_khong_sinh_duoc_lich(): void
    {
        $gvKhac = User::factory()->giangVien()->create();
        $this->actingAs($gvKhac, 'sanctum');

        $this->sinhLich()->assertForbidden();
    }

    public function test_sinh_vien_chua_dang_ky_chi_xem_duoc_lich_lop_dang_mo(): void
    {
        $sinhVien = User::factory()->sinhVien()->create();
        $this->actingAs($sinhVien, 'sanctum');

        // Lớp OPEN: sinh viên được xem trước lịch để cân nhắc đăng ký.
        $this->getJson("/api/sections/{$this->lop->id}/sessions")->assertOk();

        // Lớp CLOSED mà chưa đăng ký: vẫn bị chặn.
        $this->lop->update(['trang_thai' => LopHocPhan::CLOSED]);
        $this->getJson("/api/sections/{$this->lop->id}/sessions")->assertForbidden();
    }

    public function test_them_buoi_le_luu_hinh_thuc(): void
    {
        $this->postJson("/api/sections/{$this->lop->id}/sessions", [
            'ngay_hoc' => '2026-11-05',
            'tiet_bat_dau' => 1,
            'tiet_ket_thuc' => 3,
            'phong_hoc_id' => $this->phong->id,
            'hinh_thuc' => BuoiHoc::HINH_THUC_THUC_HANH,
        ])->assertCreated()->assertJsonPath('data.hinh_thuc', 'THUC_HANH');

        $this->assertSame(
            BuoiHoc::HINH_THUC_THUC_HANH,
            BuoiHoc::query()->firstOrFail()->hinh_thuc,
        );
    }

    public function test_sinh_lich_ap_cung_hinh_thuc_cho_ca_lo(): void
    {
        $this->sinhLich(['hinh_thuc' => BuoiHoc::HINH_THUC_TRUC_TUYEN])->assertCreated();

        $this->assertSame(
            0,
            BuoiHoc::query()->where('hinh_thuc', '!=', BuoiHoc::HINH_THUC_TRUC_TUYEN)->count(),
        );
    }

    public function test_hinh_thuc_khong_hop_le_bi_chan(): void
    {
        $this->postJson("/api/sections/{$this->lop->id}/sessions", [
            'ngay_hoc' => '2026-11-05',
            'tiet_bat_dau' => 1,
            'tiet_ket_thuc' => 3,
            'phong_hoc_id' => $this->phong->id,
            'hinh_thuc' => 'KHONG_CO',
        ])->assertStatus(422);
    }

    public function test_khong_tao_duoc_buoi_hoc_cho_ngay_da_qua(): void
    {
        // Học kỳ riêng bắt đầu trước mốc thời gian, để ngày quá khứ vẫn nằm
        // TRONG học kỳ — nếu không sẽ bắt lỗi SESSION_OUTSIDE_SEMESTER thay vì PAST_DATE.
        $kyCu = HocKy::factory()->create([
            'ngay_bat_dau' => '2026-10-01',
            'ngay_ket_thuc' => '2027-01-10',
            'trang_thai' => HocKy::ONGOING,
        ]);
        $lopCu = LopHocPhan::factory()->create(['hoc_ky_id' => $kyCu->id]);

        $this->postJson("/api/sections/{$lopCu->id}/sessions", [
            'ngay_hoc' => '2026-11-01',
            'tiet_bat_dau' => 1,
            'tiet_ket_thuc' => 3,
            'phong_hoc_id' => $this->phong->id,
        ])->assertStatus(409)->assertJsonPath('ma_loi', 'PAST_DATE');
    }

    public function test_admin_huy_duoc_buoi_da_day_va_xoa_diem_danh(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-04',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
            'trang_thai' => BuoiHoc::DONE,
        ]);
        $dangKy = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => SinhVien::factory()->create()->id,
            'lop_hoc_phan_id' => $this->lop->id,
        ]);
        DiemDanh::factory()->create([
            'buoi_hoc_id' => $buoi->id,
            'dang_ky_hoc_phan_id' => $dangKy->id,
        ]);

        $this->patchJson("/api/sessions/{$buoi->id}/status", ['trang_thai' => BuoiHoc::CANCELLED])
            ->assertOk()
            ->assertJsonPath('data.trang_thai', 'CANCELLED');

        // Hủy buổi đã dạy phải dọn điểm danh, nếu không buổi đã hủy vẫn được
        // tính vào tỷ lệ chuyên cần.
        $this->assertDatabaseCount('diem_danh', 0);
    }

    public function test_giang_vien_khong_huy_duoc_buoi_da_day(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-04',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
            'trang_thai' => BuoiHoc::DONE,
        ]);

        $this->actingAs($this->lop->giangVien->user, 'sanctum');

        $this->patchJson("/api/sessions/{$buoi->id}/status", ['trang_thai' => BuoiHoc::CANCELLED])
            ->assertForbidden();

        $this->assertSame(BuoiHoc::DONE, $buoi->fresh()->trang_thai);
    }

    public function test_giang_vien_khong_sinh_duoc_lich(): void
    {
        $this->actingAs($this->lop->giangVien->user, 'sanctum');

        $this->sinhLich()->assertForbidden();

        $this->assertSame(0, BuoiHoc::query()->count());
    }

    public function test_giang_vien_khong_sua_duoc_buoi(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-04',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
        ]);

        $this->actingAs($this->lop->giangVien->user, 'sanctum');

        $this->putJson("/api/sessions/{$buoi->id}", [
            'ngay_hoc' => '2026-11-05',
            'phong_hoc_id' => $this->phong->id,
        ])->assertForbidden();

        $this->assertSame('2026-11-04', $buoi->fresh()->ngay_hoc->toDateString());
    }

    public function test_giang_vien_khong_huy_duoc_buoi_chua_day(): void
    {
        $buoi = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-04',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
            'trang_thai' => BuoiHoc::SCHEDULED,
        ]);

        $this->actingAs($this->lop->giangVien->user, 'sanctum');

        $this->patchJson("/api/sessions/{$buoi->id}/status", ['trang_thai' => BuoiHoc::CANCELLED])
            ->assertForbidden();

        $this->assertSame(BuoiHoc::SCHEDULED, $buoi->fresh()->trang_thai);
    }

    public function test_admin_van_sinh_duoc_lich_va_sua_duoc_buoi(): void
    {
        $this->sinhLich()->assertCreated();
        $this->assertSame(4, BuoiHoc::query()->count());

        $buoi = BuoiHoc::query()->orderBy('ngay_hoc')->firstOrFail();
        $this->putJson("/api/sessions/{$buoi->id}", [
            'ngay_hoc' => $buoi->ngay_hoc->toDateString(),
            'phong_hoc_id' => $this->phong->id,
        ])->assertOk();
    }

    public function test_hoc_ky_da_dong_chan_huy_mo_lai_va_xoa_buoi_hoc(): void
    {
        $buoiScheduled = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-04',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
            'trang_thai' => BuoiHoc::SCHEDULED,
        ]);
        $buoiCancelled = BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $this->lop->id,
            'ngay_hoc' => '2026-11-06',
            'gio_bat_dau' => '07:00',
            'gio_ket_thuc' => '09:00',
            'phong_hoc_id' => $this->phong->id,
            'trang_thai' => BuoiHoc::CANCELLED,
        ]);

        $this->ky->update(['trang_thai' => HocKy::CLOSED]);

        $this->patchJson("/api/sessions/{$buoiScheduled->id}/status", [
            'trang_thai' => BuoiHoc::CANCELLED,
            'ly_do_huy' => 'Thử hủy khi kỳ đã đóng',
        ])->assertStatus(409)->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');

        $this->patchJson("/api/sessions/{$buoiCancelled->id}/status", [
            'trang_thai' => BuoiHoc::SCHEDULED,
        ])->assertStatus(409)->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');

        $this->deleteJson("/api/sessions/{$buoiScheduled->id}")
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');

        $this->assertSame(BuoiHoc::SCHEDULED, $buoiScheduled->fresh()->trang_thai);
        $this->assertSame(BuoiHoc::CANCELLED, $buoiCancelled->fresh()->trang_thai);
    }
}
