<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\HocKy;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\PhongHoc;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DangKyHocPhanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_sinh_vien_dang_ky_xem_danh_sach_va_huy_trong_dot(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $this->ganMonVaoChuongTrinh($sinhVien, $lop);

        $dangKyId = $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated()
            ->assertJsonPath('data.trang_thai', DangKyHocPhan::ACTIVE)
            ->json('data.id');

        $this->getJson('/api/me/enrollments')
            ->assertOk()
            ->assertJsonPath('data.0.id', $dangKyId);

        $this->deleteJson("/api/me/enrollments/{$dangKyId}")
            ->assertOk()
            ->assertJsonPath('data.trang_thai', DangKyHocPhan::CANCELLED);

        $this->assertDatabaseHas('dang_ky_hoc_phan', [
            'id' => $dangKyId,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::CANCELLED,
        ]);
    }

    public function test_chan_trung_dang_ky_ngoai_dot_va_day_si_so(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $lopDay = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id, 'si_so_toi_da' => 1]);
        $lopNgoaiDot = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKyTrongTuongLai()->id,
        ]);
        $lopHanhChinh = LopHanhChinh::factory()->create(['nam_nhap_hoc' => 2025]);
        $sinhVien = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);
        $sinhVienKhac = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopDay);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopNgoaiDot);
        $this->ganMonVaoChuongTrinh($sinhVienKhac, $lopDay);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopNgoaiDot->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'OUTSIDE_REGISTRATION');

        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDay->id])->assertCreated();
        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDay->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'DUPLICATE_ENROLLMENT');

        $this->actingAs($sinhVienKhac->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDay->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SECTION_FULL');
    }

    public function test_admin_dang_ky_hang_loat_tra_ket_qua_tung_sinh_vien(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id, 'si_so_toi_da' => 2]);
        $sinhVien = SinhVien::factory()->count(3)->create();
        $sinhVien->each(fn (SinhVien $sv) => $this->ganMonVaoChuongTrinh($sv, $lop));

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments/bulk', [
                'lop_hoc_phan_id' => $lop->id,
                'sinh_vien_ids' => $sinhVien->pluck('id')->all(),
            ])
            ->assertOk()
            ->assertJsonPath('data.thanh_cong', 2)
            ->assertJsonPath('data.that_bai', 1);

        $this->assertDatabaseCount('dang_ky_hoc_phan', 2);
    }

    public function test_admin_dang_ky_bulk_cho_toan_bo_lop_hanh_chinh(): void
    {
        $lop = LopHocPhan::factory()->create(['si_so_toi_da' => 5]);
        $lopHanhChinh = LopHanhChinh::factory()->create();
        $sinhViens = SinhVien::factory()->count(2)->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);
        $this->ganMonVaoChuongTrinh($sinhViens->first(), $lop);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments/bulk', [
                'lop_hoc_phan_id' => $lop->id,
                'lop_hanh_chinh_id' => $lopHanhChinh->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.thanh_cong', 2)
            ->assertJsonPath('data.that_bai', 0);

        $this->assertDatabaseCount('dang_ky_hoc_phan', 2);
    }

    public function test_admin_list_endpoint_loc_du_lieu_va_student_khong_duoc_dang_ky_ho(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $this->ganMonVaoChuongTrinh($sinhVien, $lop);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/enrollments', [
                'sinh_vien_id' => $sinhVien->id,
                'lop_hoc_phan_id' => $lop->id,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments', [
                'sinh_vien_id' => $sinhVien->id,
                'lop_hoc_phan_id' => $lop->id,
            ])
            ->assertCreated();

        $this->getJson('/api/enrollments?hoc_ky_id='.$hocKy->id.'&trang_thai=ACTIVE')
            ->assertOk()
            ->assertJsonPath('data.0.sinh_vien.id', $sinhVien->id)
            ->assertJsonPath('data.0.lop_hoc_phan.id', $lop->id);
    }

    public function test_chan_huy_khi_da_co_diem_va_cho_admin_huy_ngoai_dot(): void
    {
        $hocKy = $this->hocKyTrongTuongLai();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $dangKy = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lop->id,
            'dang_ky_boi' => $this->admin->id,
        ]);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->deleteJson("/api/me/enrollments/{$dangKy->id}")
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'OUTSIDE_REGISTRATION');

        $hocKy->update(['mo_dang_ky_luc' => now()->subDay(), 'dong_dang_ky_luc' => now()->addDay()]);
        Diem::query()->create(['dang_ky_hoc_phan_id' => $dangKy->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/enrollments/{$dangKy->id}", ['ly_do' => 'Điều chỉnh danh sách'])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'HAS_GRADE_OR_ATTENDANCE');
    }

    public function test_chan_admin_huy_dang_ky_khi_hoc_ky_da_dong_hoac_da_chot_diem(): void
    {
        $hocKy = HocKy::factory()->create(['trang_thai' => HocKy::CLOSED]);
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $dangKy = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lop->id,
            'dang_ky_boi' => $this->admin->id,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/enrollments/{$dangKy->id}", ['ly_do' => 'Thử hủy khi kỳ đã đóng'])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');

        $hocKyMo = $this->hocKyTrongDot();
        $lopChotDiem = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyMo->id,
            'chot_diem_luc' => now(),
        ]);
        $dangKyChot = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopChotDiem->id,
            'dang_ky_boi' => $this->admin->id,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/enrollments/{$dangKyChot->id}", ['ly_do' => 'Thử hủy khi đã chốt điểm'])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'GRADE_LOCKED');
    }

    public function test_chan_dang_ky_trung_mon_va_trung_lich(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $mon = MonHoc::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create(['nam_nhap_hoc' => 2025]);
        $sinhVien = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);
        $lopDaDangKy = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $mon->id,
        ]);
        $lopTrungMon = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $mon->id,
        ]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopDaDangKy);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDaDangKy->id])
            ->assertCreated();
        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopTrungMon->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'DUPLICATE_SUBJECT_IN_SEMESTER');

        $lopTrungLich = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopTrungLich);
        $ngay = now()->addWeek()->toDateString();
        $phong = PhongHoc::factory()->create();
        BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lopDaDangKy->id,
            'ngay_hoc' => $ngay,
            'gio_bat_dau' => '09:00',
            'gio_ket_thuc' => '10:00',
            'phong_hoc_id' => $phong->id,
        ]);
        BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lopTrungLich->id,
            'ngay_hoc' => $ngay,
            'gio_bat_dau' => '09:30',
            'gio_ket_thuc' => '10:30',
            'phong_hoc_id' => $phong->id,
        ]);
        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopTrungLich->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SCHEDULE_CONFLICT')
            ->assertJsonPath('errors.trung_lich.0.lop_moi.ma_lop_hp', $lopTrungLich->ma_lop_hp)
            ->assertJsonPath('errors.trung_lich.0.buoi_moi.ngay_hoc', $ngay)
            ->assertJsonPath('errors.trung_lich.0.buoi_moi.gio_bat_dau', '09:30')
            ->assertJsonPath('errors.trung_lich.0.buoi_moi.gio_ket_thuc', '10:30')
            ->assertJsonPath('errors.trung_lich.0.lop_da_dang_ky.ma_lop_hp', $lopDaDangKy->ma_lop_hp)
            ->assertJsonPath('errors.trung_lich.0.buoi_da_dang_ky.ngay_hoc', $ngay)
            ->assertJsonPath('errors.trung_lich.0.buoi_da_dang_ky.gio_bat_dau', '09:00')
            ->assertJsonPath('errors.trung_lich.0.buoi_da_dang_ky.gio_ket_thuc', '10:00');

        // ADMIN đăng ký hộ vào một lớp KHÁC môn, không vướng trùng lịch.
        $lopKhac = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopKhac);
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments', [
                'sinh_vien_id' => $sinhVien->id,
                'lop_hoc_phan_id' => $lopKhac->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('nhat_ky', [
            'doi_tuong_loai' => 'dang_ky_hoc_phan',
            'hanh_dong' => 'TAO',
            'nguoi_thuc_hien_id' => $this->admin->id,
        ]);
    }

    public function test_cho_hoc_lai_khi_mon_chua_dat(): void
    {
        $hocKyCu = HocKy::factory()->create(['trang_thai' => HocKy::CLOSED]);
        $hocKyMoi = $this->hocKyTrongDot();
        $mon = MonHoc::factory()->create();
        $sinhVien = SinhVien::factory()->create();

        // Lần học cũ: chưa đạt
        $lopCu = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyCu->id, 'mon_hoc_id' => $mon->id]);
        $dangKyCu = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopCu->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dangKyCu->id,
            'ket_qua' => Diem::KHONG_DAT,
            'diem_tong_ket' => 4.2,
        ]);

        // Học lại ở lớp khác của khóa dưới, cùng môn
        $lopMoi = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyMoi->id, 'mon_hoc_id' => $mon->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopMoi);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopMoi->id])
            ->assertCreated();
    }

    public function test_chan_hoc_lai_khi_mon_da_dat(): void
    {
        $hocKyCu = HocKy::factory()->create(['trang_thai' => HocKy::CLOSED]);
        $hocKyMoi = $this->hocKyTrongDot();
        $mon = MonHoc::factory()->create();
        $sinhVien = SinhVien::factory()->create();

        // Lần học cũ: đã đạt
        $lopCu = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyCu->id, 'mon_hoc_id' => $mon->id]);
        $dangKyCu = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopCu->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dangKyCu->id,
            'ket_qua' => Diem::DAT,
            'diem_tong_ket' => 7.5,
        ]);

        $lopMoi = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyMoi->id, 'mon_hoc_id' => $mon->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopMoi);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopMoi->id])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SUBJECT_ALREADY_PASSED');
    }

    public function test_cho_phep_hoc_cai_thien_khi_diem_duoi_c(): void
    {
        $hocKyCu = HocKy::factory()->create(['trang_thai' => HocKy::CLOSED]);
        $hocKyMoi = $this->hocKyTrongDot();
        $mon = MonHoc::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create(['nam_nhap_hoc' => 2025]);
        $sinhVien = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);

        // Lần học trước đạt điểm D (hệ 4 = 1.0 < 2.0) -> được phép đăng ký học cải thiện.
        $lopCu = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyCu->id, 'mon_hoc_id' => $mon->id]);
        $dangKyCu = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopCu->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dangKyCu->id,
            'ket_qua' => Diem::DAT,
            'diem_chu' => 'D',
            'diem_he_4' => 1.0,
            'diem_tong_ket' => 4.5,
        ]);

        $lopMoi = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyMoi->id, 'mon_hoc_id' => $mon->id]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopMoi);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopMoi->id])
            ->assertCreated();
    }

    public function test_dang_ky_lai_sau_huy_dung_lai_ban_ghi_cu(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $this->ganMonVaoChuongTrinh($sinhVien, $lop);
        $dangKy = DangKyHocPhan::factory()->daHuy()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lop->id,
        ]);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated()
            ->assertJsonPath('data.id', $dangKy->id)
            ->assertJsonPath('data.trang_thai', DangKyHocPhan::ACTIVE);

        $this->assertDatabaseCount('dang_ky_hoc_phan', 1);
    }

    public function test_admin_duoc_huy_ngoai_dot_va_student_khong_duoc_huy_nguoi_khac(): void
    {
        $hocKy = $this->hocKyTrongTuongLai();
        $lop = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id]);
        $sinhVien = SinhVien::factory()->create();
        $sinhVienKhac = SinhVien::factory()->create();
        $dangKy = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lop->id,
            'dang_ky_boi' => $this->admin->id,
        ]);

        $this->actingAs($sinhVienKhac->user, 'sanctum')
            ->deleteJson("/api/me/enrollments/{$dangKy->id}")
            ->assertNotFound();

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/enrollments/{$dangKy->id}", ['ly_do' => 'Điều chỉnh hành chính'])
            ->assertOk();

        $this->assertDatabaseHas('dang_ky_hoc_phan', [
            'id' => $dangKy->id,
            'trang_thai' => DangKyHocPhan::CANCELLED,
            'ly_do_huy' => 'Điều chỉnh hành chính',
        ]);
    }

    public function test_validate_body_va_giang_vien_chi_xem_dang_ky_lop_cua_minh(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments', [])
            ->assertUnprocessable()
            ->assertJsonPath('ma_loi', 'VALIDATION_ERROR');

        $this->deleteJson('/api/enrollments/999999999')
            ->assertNotFound()
            ->assertJsonPath('ma_loi', 'NOT_FOUND');

        $lop = LopHocPhan::factory()->create();
        $sinhVien = SinhVien::factory()->create();
        DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lop->id,
            'dang_ky_boi' => $this->admin->id,
        ]);
        $giangVienKhac = User::factory()->giangVien()->create();

        $this->actingAs($giangVienKhac, 'sanctum')
            ->getJson('/api/enrollments')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_sinh_vien_khoa_cuoi_vuot_8_ky_duoc_dang_ky_mon_thuoc_ctdt(): void
    {
        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K63',
            'nam_nhap_hoc' => 2021,
        ]);
        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K63',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K63',
            'ten' => 'CTĐT K63',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);
        $monKyCuoi = MonHoc::factory()->create();
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $monKyCuoi->id,
            'ky_thu' => 8,
            'bat_buoc' => true,
        ]);

        $svUser = User::factory()->sinhVien()->create();
        SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
        ]);

        // Năm học 2026-2027 kỳ 2 với K63 (nhập học 2021) => kỳ thứ 12 > 8 kỳ chính khóa.
        $hocKy = HocKy::factory()->create([
            'nam_hoc' => '2026-2027',
            'ky_thu' => 2,
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $monKyCuoi->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $this->actingAs($svUser, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated();
    }

    public function test_loc_dang_ky_theo_tu_khoa_q(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $monA = MonHoc::factory()->create(['ma_mon' => 'INT3306', 'ten_mon' => 'Lập trình Web']);
        $monB = MonHoc::factory()->create(['ma_mon' => 'INT2204', 'ten_mon' => 'Cơ sở dữ liệu']);
        $lopA = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id, 'mon_hoc_id' => $monA->id, 'ma_lop_hp' => 'LHP-WEB-01']);
        $lopB = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKy->id, 'mon_hoc_id' => $monB->id, 'ma_lop_hp' => 'LHP-CSDL-02']);

        $svA = SinhVien::factory()->create(['ma_sv' => 'SV2026001', 'ho_ten' => 'Nguyễn Văn An']);
        $svB = SinhVien::factory()->create(['ma_sv' => 'SV2026002', 'ho_ten' => 'Trần Thị Bình']);

        $dkA = DangKyHocPhan::factory()->create(['sinh_vien_id' => $svA->id, 'lop_hoc_phan_id' => $lopA->id]);
        DangKyHocPhan::factory()->create(['sinh_vien_id' => $svB->id, 'lop_hoc_phan_id' => $lopB->id]);

        $this->actingAs($this->admin, 'sanctum');

        foreach (['SV2026001', 'Văn An', 'LHP-WEB-01', 'INT3306', 'Lập trình Web'] as $tuKhoa) {
            $this->getJson('/api/enrollments?q='.urlencode($tuKhoa))
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', $dkA->id);
        }

        $this->getJson('/api/enrollments?q=KHONG_TON_TAI')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_k66_con_no_mon_duoc_dang_ky_hoc_cai_thien_mon_duoi_c(): void
    {
        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K66',
            'nam_nhap_hoc' => 2021,
        ]);
        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K66-NO',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K66',
            'ten' => 'CTĐT K66',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);
        $giaiTich = MonHoc::factory()->create(['ma_mon' => '390121', 'ten_mon' => 'Giải tích 1']);
        $monNo = MonHoc::factory()->create(['ma_mon' => '461762', 'ten_mon' => 'Cơ sở dữ liệu']);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $giaiTich->id,
            'ky_thu' => 1,
            'bat_buoc' => true,
        ]);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $monNo->id,
            'ky_thu' => 3,
            'bat_buoc' => true,
        ]);

        $svUser = User::factory()->sinhVien()->create();
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
        ]);

        $hocKyCu = HocKy::factory()->create([
            'nam_hoc' => '2021-2022',
            'ky_thu' => 1,
            'trang_thai' => HocKy::CLOSED,
        ]);
        $lopGtCu = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyCu->id, 'mon_hoc_id' => $giaiTich->id]);
        $dkGtCu = DangKyHocPhan::factory()->create(['sinh_vien_id' => $sinhVien->id, 'lop_hoc_phan_id' => $lopGtCu->id]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dkGtCu->id,
            'ket_qua' => Diem::DAT,
            'diem_chu' => 'D+',
            'diem_he_4' => 1.5,
            'diem_tong_ket' => 5.2,
        ]);

        $lopNoCu = LopHocPhan::factory()->create(['hoc_ky_id' => $hocKyCu->id, 'mon_hoc_id' => $monNo->id]);
        $dkNoCu = DangKyHocPhan::factory()->create(['sinh_vien_id' => $sinhVien->id, 'lop_hoc_phan_id' => $lopNoCu->id]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dkNoCu->id,
            'ket_qua' => Diem::KHONG_DAT,
            'diem_chu' => 'F',
            'diem_he_4' => 0.0,
            'diem_tong_ket' => 2.8,
        ]);

        $hocKyMoi = HocKy::factory()->create([
            'nam_hoc' => '2026-2027',
            'ky_thu' => 2,
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
        $lopCaiThien = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyMoi->id,
            'mon_hoc_id' => $giaiTich->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $this->actingAs($svUser, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopCaiThien->id])
            ->assertCreated();
    }

    public function test_chan_sinh_vien_khoa_qua_han_da_dat_mon_du_chi_dat_diem_d(): void
    {
        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K66',
            'nam_nhap_hoc' => 2021,
        ]);
        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K66',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K66',
            'ten' => 'CTĐT K66',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);
        $giaiTich = MonHoc::factory()->create(['ma_mon' => '390121', 'ten_mon' => 'Giải tích 1']);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $giaiTich->id,
            'ky_thu' => 1,
            'bat_buoc' => true,
        ]);

        $svUser = User::factory()->sinhVien()->create();
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
        ]);

        $hocKyCu = HocKy::factory()->create([
            'nam_hoc' => '2021-2022',
            'ky_thu' => 1,
            'trang_thai' => HocKy::CLOSED,
        ]);
        $lopCu = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyCu->id,
            'mon_hoc_id' => $giaiTich->id,
        ]);
        $dangKyCu = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopCu->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dangKyCu->id,
            'ket_qua' => Diem::DAT,
            'diem_chu' => 'D',
            'diem_he_4' => 1.0,
            'diem_tong_ket' => 4.5,
        ]);

        // Năm học 2026-2027 kỳ 2 với K66 (nhập học 2021) => kỳ thứ 12 > 8 kỳ chính khóa.
        $hocKyMoi = HocKy::factory()->create([
            'nam_hoc' => '2026-2027',
            'ky_thu' => 2,
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
        $lopMoi = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyMoi->id,
            'mon_hoc_id' => $giaiTich->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments', [
                'sinh_vien_id' => $sinhVien->id,
                'lop_hoc_phan_id' => $lopMoi->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SUBJECT_ALREADY_PASSED');
    }

    public function test_bat_buoc_tra_no_het_mon_moi_duoc_dang_ky_do_an_tot_nghiep(): void
    {
        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K67',
            'nam_nhap_hoc' => 2022,
        ]);
        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K67',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K67',
            'ten' => 'CTĐT K67',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);
        $monNo = MonHoc::factory()->create(['ten_mon' => 'Cơ sở dữ liệu']);
        $doAn = MonHoc::factory()->create(['ten_mon' => 'Đồ án tốt nghiệp (CNPM)']);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $monNo->id,
            'ky_thu' => 3,
            'bat_buoc' => true,
        ]);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $doAn->id,
            'ky_thu' => 8,
            'bat_buoc' => true,
        ]);

        $svUser = User::factory()->sinhVien()->create();
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
        ]);

        $hocKyCu = HocKy::factory()->create([
            'nam_hoc' => '2023-2024',
            'ky_thu' => 1,
            'trang_thai' => HocKy::CLOSED,
        ]);
        $lopNo = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyCu->id,
            'mon_hoc_id' => $monNo->id,
        ]);
        $dkNo = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopNo->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dkNo->id,
            'ket_qua' => Diem::KHONG_DAT,
            'diem_chu' => 'F',
            'diem_he_4' => 0.0,
            'diem_tong_ket' => 2.5,
        ]);

        // Kỳ 8 của K67 (nhập học 2022) => năm 2025-2026 kỳ 2.
        $hocKyDoAn = HocKy::factory()->create([
            'nam_hoc' => '2025-2026',
            'ky_thu' => 2,
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
        $lopDoAn = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyDoAn->id,
            'mon_hoc_id' => $doAn->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $this->actingAs($svUser, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDoAn->id])
            ->assertStatus(422)
            ->assertJsonPath('ma_loi', 'UNRESOLVED_DEBT_FOR_THESIS');

        // Trả nợ đạt môn cũ => được phép đăng ký Đồ án tốt nghiệp.
        $hocKyTraNo = HocKy::factory()->create([
            'nam_hoc' => '2024-2025',
            'ky_thu' => 2,
            'trang_thai' => HocKy::CLOSED,
        ]);
        $lopTraNo = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyTraNo->id,
            'mon_hoc_id' => $monNo->id,
        ]);
        $dkTraNo = DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopTraNo->id,
        ]);
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dkTraNo->id,
            'ket_qua' => Diem::DAT,
            'diem_chu' => 'B',
            'diem_he_4' => 3.0,
            'diem_tong_ket' => 7.5,
        ]);

        $this->actingAs($svUser, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopDoAn->id])
            ->assertCreated();
    }

    public function test_chan_dang_ky_trung_mon_dang_hoc_o_ky_khac_chua_co_diem(): void
    {
        $hocKyDangChay = HocKy::factory()->create([
            'nam_hoc' => '2026-2027',
            'ky_thu' => 1,
            'trang_thai' => HocKy::ONGOING,
        ]);
        $hocKySapToi = HocKy::factory()->create([
            'nam_hoc' => '2026-2027',
            'ky_thu' => 2,
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);

        $mon = MonHoc::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create(['nam_nhap_hoc' => 2026]);
        $sinhVien = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);
        $lopDangHoc = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKyDangChay->id,
            'mon_hoc_id' => $mon->id,
        ]);
        $lopKySau = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKySapToi->id,
            'mon_hoc_id' => $mon->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopKySau);

        DangKyHocPhan::factory()->create([
            'sinh_vien_id' => $sinhVien->id,
            'lop_hoc_phan_id' => $lopDangHoc->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/enrollments', [
                'sinh_vien_id' => $sinhVien->id,
                'lop_hoc_phan_id' => $lopKySau->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SUBJECT_IN_PROGRESS');
    }

    public function test_thuc_tap_tot_nghiep_khong_co_lich_hoc_va_chan_sinh_lich(): void
    {
        $hocKy = $this->hocKyTrongDot();
        $monThuong = MonHoc::factory()->create(['ten_mon' => 'Chuyên đề tốt nghiệp']);
        $thucTap = MonHoc::factory()->create(['ten_mon' => 'Thực tập tốt nghiệp (CNPM)']);

        $sinhVien = SinhVien::factory()->create();
        $lopThuong = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $monThuong->id,
            'ma_lop_hp' => '69PM1-CD01',
        ]);
        $lopThucTap = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy->id,
            'mon_hoc_id' => $thucTap->id,
            'ma_lop_hp' => '69PM1-TT01',
        ]);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopThuong);
        $this->ganMonVaoChuongTrinh($sinhVien, $lopThucTap);

        $phong = PhongHoc::factory()->create();
        $ngay = now()->addWeek()->toDateString();
        BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lopThuong->id,
            'ngay_hoc' => $ngay,
            'gio_bat_dau' => '09:00',
            'gio_ket_thuc' => '11:00',
            'phong_hoc_id' => $phong->id,
        ]);

        // Nếu có lỡ gắn buổi học trùng giờ thì Thực tập tốt nghiệp vẫn không tính trùng lịch.
        BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lopThucTap->id,
            'ngay_hoc' => $ngay,
            'gio_bat_dau' => '09:00',
            'gio_ket_thuc' => '11:00',
            'phong_hoc_id' => $phong->id,
        ]);

        $this->actingAs($sinhVien->user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopThuong->id])
            ->assertCreated();

        $this->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lopThucTap->id])
            ->assertCreated();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/sections/'.$lopThucTap->id)
            ->assertOk()
            ->assertJsonPath('data.khong_co_lich_hoc', true)
            ->assertJsonPath('data.lop_du_kien', '69PM1');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/sections/'.$lopThucTap->id.'/sessions', [
                'ngay_hoc' => now()->addWeeks(2)->toDateString(),
                'tiet_bat_dau' => 1,
                'tiet_ket_thuc' => 3,
                'phong_hoc_id' => $phong->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'INTERNSHIP_NO_SCHEDULE');
    }

    public function test_middleware_tai_khoan_hoat_dong_chan_tai_khoan_bi_khoa_va_thu_hoi_token(): void
    {
        $user = User::factory()->sinhVien()->create(['trang_thai' => true]);
        $token = $user->createToken('test-token')->plainTextToken;

        // Giả lập trạng thái bị khóa trực tiếp trong DB mà chưa xóa token.
        $user->update(['trang_thai' => false]);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('ma_loi', 'ACCOUNT_LOCKED');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    private function ganMonVaoChuongTrinh(SinhVien $sinhVien, LopHocPhan $lop): void
    {
        $lopHanhChinh = $sinhVien->lopHanhChinh;
        $hocKy = $lop->hocKy;
        $namHoc = $hocKy->namBatDauNamHoc();

        if ($lopHanhChinh->nam_nhap_hoc === null || $lopHanhChinh->nam_nhap_hoc > $namHoc) {
            $lopHanhChinh->update(['nam_nhap_hoc' => $namHoc]);
            $lopHanhChinh->refresh();
        }

        $chuongTrinh = ChuongTrinhDaoTao::query()->firstOrCreate(
            [
                'nganh_id' => $lopHanhChinh->nganh_id,
                'khoa_hoc' => $lopHanhChinh->khoa_hoc,
            ],
            [
                'ma_ctdt' => 'CT-'.$lopHanhChinh->nganh_id.'-'.$lopHanhChinh->khoa_hoc,
                'ten' => 'CTĐT '.$lopHanhChinh->khoa_hoc,
                'so_nam' => 4.0,
                'so_ky' => 8,
                'trang_thai' => true,
            ],
        );

        $kyThu = max(1, (($namHoc - $lopHanhChinh->nam_nhap_hoc) * 2) + (int) $hocKy->ky_thu);

        ChuongTrinhMon::query()->firstOrCreate(
            [
                'chuong_trinh_id' => $chuongTrinh->id,
                'mon_hoc_id' => $lop->mon_hoc_id,
            ],
            [
                'ky_thu' => min($kyThu, 8),
                'bat_buoc' => true,
            ],
        );
    }

    private function hocKyTrongDot(): HocKy
    {
        return HocKy::factory()->create([
            'mo_dang_ky_luc' => now()->subDay(),
            'dong_dang_ky_luc' => now()->addDay(),
            'trang_thai' => HocKy::UPCOMING,
        ]);
    }

    private function hocKyTrongTuongLai(): HocKy
    {
        return HocKy::factory()->create([
            'mo_dang_ky_luc' => now()->addDay(),
            'dong_dang_ky_luc' => now()->addDays(2),
            'trang_thai' => HocKy::UPCOMING,
        ]);
    }
}
