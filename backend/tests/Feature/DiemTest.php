<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\DiemDanh;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\LichSuDiem;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\PhongHoc;
use App\Models\SinhVien;
use App\Models\User;
use Database\Seeders\CauHinhSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private HocKy $hocKy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CauHinhSeeder::class);
        $this->admin = User::factory()->admin()->create(['must_change_password' => false]);
        $this->hocKy = HocKy::factory()->dangDienRa()->create();
    }

    private function giangVienCoTaiKhoan(): array
    {
        $user = User::factory()->giangVien()->create(['must_change_password' => false]);
        $giangVien = GiangVien::factory()->create([
            'user_id' => $user->id,
            'trang_thai' => true,
        ]);

        return [$user, $giangVien];
    }

    private function sinhVienCoTaiKhoan(): array
    {
        $user = User::factory()->sinhVien()->create(['must_change_password' => false]);
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $user->id,
            'trang_thai' => true,
        ]);

        return [$user, $sinhVien];
    }

    public function test_giang_vien_nhap_diem_don_thanh_cong(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $monHoc = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $lop = LopHocPhan::factory()->create([
            'mon_hoc_id' => $monHoc->id,
            'hoc_ky_id' => $this->hocKy->id,
            'giang_vien_id' => $giangVien->id,
            'trang_thai' => LopHocPhan::OPEN,
            'chot_diem_luc' => null,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $response = $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.5,
                'diem_giua_ky' => 7.0,
                'diem_cuoi_ky' => 8.0,
                'ly_do' => 'Chấm điểm kết thúc học phần',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.dang_ky_hoc_phan_id', $dangKy->id)
            ->assertJsonPath('data.diem_chuyen_can', 8.5)
            ->assertJsonPath('data.diem_giua_ky', 7)
            ->assertJsonPath('data.diem_cuoi_ky', 8)
            ->assertJsonPath('data.diem_tong_ket', 7.88)
            ->assertJsonPath('data.diem_chu', 'B')
            ->assertJsonPath('data.diem_he_4', 3)
            ->assertJsonPath('data.ket_qua', Diem::DAT)
            ->assertJsonPath('data.da_chot_diem', false);

        // Kiểm tra database Diem và LichSuDiem
        $this->assertDatabaseHas('diem', [
            'dang_ky_hoc_phan_id' => $dangKy->id,
            'diem_chuyen_can' => 8.5,
            'diem_giua_ky' => 7.0,
            'diem_cuoi_ky' => 8.0,
            'diem_tong_ket' => 7.88,
            'ket_qua' => Diem::DAT,
        ]);

        $this->assertDatabaseHas('lich_su_diem', [
            'truong' => 'diem_tong_ket',
            'gia_tri_moi' => '7.88',
            'nguoi_sua_id' => $gvUser->id,
            'ly_do' => 'Chấm điểm kết thúc học phần',
        ]);
    }

    public function test_giang_vien_khong_phu_trach_lop_bi_403(): void
    {
        [$gv1User, $gv1] = $this->giangVienCoTaiKhoan();
        [$gv2User, $gv2] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKy->id,
            'giang_vien_id' => $gv1->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $this->actingAs($gv2User, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.0,
                'diem_giua_ky' => 8.0,
                'diem_cuoi_ky' => 8.0,
            ])
            ->assertStatus(403);
    }

    public function test_lop_da_chot_diem_bi_chan_409(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKy->id,
            'giang_vien_id' => $giangVien->id,
            'chot_diem_luc' => now(),
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.0,
                'diem_giua_ky' => 8.0,
                'diem_cuoi_ky' => 8.0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'GRADE_LOCKED');
    }

    public function test_hoc_ky_da_dong_bi_chan_409(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $kyDong = HocKy::factory()->daDong()->create();

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $kyDong->id,
            'giang_vien_id' => $giangVien->id,
            'chot_diem_luc' => null,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.0,
                'diem_giua_ky' => 8.0,
                'diem_cuoi_ky' => 8.0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');
    }

    public function test_xem_lich_su_sua_diem(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKy->id,
            'giang_vien_id' => $giangVien->id,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        // Giảng viên nhập lần 1
        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.0,
                'diem_giua_ky' => 6.0,
                'diem_cuoi_ky' => 7.0,
                'ly_do' => 'Nhập điểm ban đầu',
            ])
            ->assertOk();

        // Giảng viên sửa lần 2
        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 8.0,
                'diem_giua_ky' => 7.5,
                'diem_cuoi_ky' => 7.0,
                'ly_do' => 'Phúc khảo giữa kỳ',
            ])
            ->assertOk();

        // Xem lịch sử
        $response = $this->actingAs($gvUser, 'sanctum')
            ->getJson("/api/enrollments/{$dangKy->id}/grade-history")
            ->assertOk()
            ->assertJsonPath('success', true);

        $lichSu = $response->json('data');
        $this->assertNotEmpty($lichSu);
        $truongs = array_column($lichSu, 'truong');
        $this->assertContains('diem_giua_ky', $truongs);
        $this->assertContains('diem_tong_ket', $truongs);
    }

    public function test_sinh_vien_xem_bang_diem_ca_nhan(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $mon1 = MonHoc::factory()->create(['ma_mon' => 'INT3306', 'ten_mon' => 'Lập trình web', 'so_tin_chi' => 3]);
        $mon2 = MonHoc::factory()->create(['ma_mon' => 'INT3307', 'ten_mon' => 'Cơ sở dữ liệu', 'so_tin_chi' => 3]);

        $lop1 = LopHocPhan::factory()->create(['mon_hoc_id' => $mon1->id, 'hoc_ky_id' => $this->hocKy->id, 'giang_vien_id' => $giangVien->id]);
        $lop2 = LopHocPhan::factory()->create(['mon_hoc_id' => $mon2->id, 'hoc_ky_id' => $this->hocKy->id, 'giang_vien_id' => $giangVien->id]);

        $dangKy1 = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lop1->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        $dangKy2 = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lop2->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);

        // Nhập điểm môn 1 (8.5, 7.0, 8.0) => 7.88 (B, 3.0)
        $this->actingAs($gvUser, 'sanctum')->putJson("/api/enrollments/{$dangKy1->id}/grade", [
            'diem_chuyen_can' => 8.5, 'diem_giua_ky' => 7.0, 'diem_cuoi_ky' => 8.0,
        ])->assertOk();

        // Nhập điểm môn 2 (9.0, 9.0, 9.0) => 9.00 (A, 4.0)
        $this->actingAs($gvUser, 'sanctum')->putJson("/api/enrollments/{$dangKy2->id}/grade", [
            'diem_chuyen_can' => 9.0, 'diem_giua_ky' => 9.0, 'diem_cuoi_ky' => 9.0,
        ])->assertOk();

        // Sinh viên xem điểm của tôi
        $response = $this->actingAs($svUser, 'sanctum')
            ->getJson("/api/me/grades?hoc_ky_id={$this->hocKy->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.hoc_ky.id', $this->hocKy->id)
            ->assertJsonPath('data.tong_tin_chi', 6)
            ->assertJsonPath('data.gpa_he_10', 8.44)
            ->assertJsonPath('data.gpa_he_4', 3.5);

        $this->assertCount(2, $response->json('data.mon_hoc'));
    }

    public function test_sinh_vien_xem_gpa_cpa_tich_luy(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        // Kỳ CLOSED 1
        $kyClosed = HocKy::factory()->daDong()->create();
        $mon1 = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $lop1 = LopHocPhan::factory()->create(['mon_hoc_id' => $mon1->id, 'hoc_ky_id' => $kyClosed->id, 'giang_vien_id' => $giangVien->id]);
        $dk1 = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lop1->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);

        // Tạo điểm trực tiếp cho kỳ closed
        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dk1->id,
            'diem_tong_ket' => 8.0,
            'diem_he_4' => 3.5,
            'ket_qua' => Diem::DAT,
        ]);

        // Kỳ ONGOING hiện tại
        $mon2 = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $lop2 = LopHocPhan::factory()->create(['mon_hoc_id' => $mon2->id, 'hoc_ky_id' => $this->hocKy->id, 'giang_vien_id' => $giangVien->id]);
        $dk2 = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lop2->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);

        Diem::factory()->create([
            'dang_ky_hoc_phan_id' => $dk2->id,
            'diem_tong_ket' => 9.0,
            'diem_he_4' => 4.0,
            'ket_qua' => Diem::DAT,
        ]);

        // Sinh viên gọi GET /api/me/gpa
        $this->actingAs($svUser, 'sanctum')
            ->getJson('/api/me/gpa')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.hoc_ky_hien_tai.id', $this->hocKy->id)
            ->assertJsonPath('data.hoc_ky_hien_tai.gpa_he_4', 4)
            ->assertJsonPath('data.tich_luy.gpa_he_10', 8)
            ->assertJsonPath('data.tich_luy.gpa_he_4', 3.5)
            ->assertJsonPath('data.tich_luy.tong_tin_chi', 3)
            ->assertJsonPath('data.tich_luy.tin_chi_dat', 3)
            ->assertJsonPath('data.tich_luy.so_hoc_ky_da_tinh', 1);
    }

    public function test_mon_tu_chon_khong_tinh_vao_gpa_cpa_nhung_van_tinh_tin_chi_dat(): void
    {
        [, $giangVien] = $this->giangVienCoTaiKhoan();

        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K68',
            'nam_nhap_hoc' => 2025,
        ]);
        $svUser = User::factory()->sinhVien()->create(['must_change_password' => false]);
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
            'trang_thai' => true,
        ]);

        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K68',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K68',
            'ten' => 'CTĐT K68',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);

        $monBatBuocCu = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $monTuChonCu = MonHoc::factory()->create(['so_tin_chi' => 2]);
        $monBatBuocHienTai = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $monTuChonHienTai = MonHoc::factory()->create(['so_tin_chi' => 2]);

        foreach ([
            [$monBatBuocCu, 1, true],
            [$monTuChonCu, 1, false],
            [$monBatBuocHienTai, 2, true],
            [$monTuChonHienTai, 2, false],
        ] as [$mon, $kyThu, $batBuoc]) {
            ChuongTrinhMon::query()->create([
                'chuong_trinh_id' => $chuongTrinh->id,
                'mon_hoc_id' => $mon->id,
                'ky_thu' => $kyThu,
                'bat_buoc' => $batBuoc,
            ]);
        }

        // Kỳ CLOSED: bắt buộc 8.0 (3.5) + tự chọn 5.0 (1.5)
        $kyClosed = HocKy::factory()->daDong()->create();
        $lopBbCu = LopHocPhan::factory()->create(['mon_hoc_id' => $monBatBuocCu->id, 'hoc_ky_id' => $kyClosed->id, 'giang_vien_id' => $giangVien->id]);
        $lopTcCu = LopHocPhan::factory()->create(['mon_hoc_id' => $monTuChonCu->id, 'hoc_ky_id' => $kyClosed->id, 'giang_vien_id' => $giangVien->id]);
        $dkBbCu = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopBbCu->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        $dkTcCu = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopTcCu->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkBbCu->id, 'diem_tong_ket' => 8.0, 'diem_he_4' => 3.5, 'ket_qua' => Diem::DAT]);
        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkTcCu->id, 'diem_tong_ket' => 5.0, 'diem_he_4' => 1.5, 'ket_qua' => Diem::DAT]);

        // Kỳ ONGOING hiện tại: bắt buộc 9.0 (4.0) + tự chọn 4.5 (1.0)
        $lopBbHt = LopHocPhan::factory()->create(['mon_hoc_id' => $monBatBuocHienTai->id, 'hoc_ky_id' => $this->hocKy->id, 'giang_vien_id' => $giangVien->id]);
        $lopTcHt = LopHocPhan::factory()->create(['mon_hoc_id' => $monTuChonHienTai->id, 'hoc_ky_id' => $this->hocKy->id, 'giang_vien_id' => $giangVien->id]);
        $dkBbHt = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopBbHt->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        $dkTcHt = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopTcHt->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkBbHt->id, 'diem_tong_ket' => 9.0, 'diem_he_4' => 4.0, 'ket_qua' => Diem::DAT]);
        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkTcHt->id, 'diem_tong_ket' => 4.5, 'diem_he_4' => 1.0, 'ket_qua' => Diem::DAT]);

        $gradesRes = $this->actingAs($svUser, 'sanctum')
            ->getJson("/api/me/grades?hoc_ky_id={$this->hocKy->id}")
            ->assertOk()
            ->assertJsonPath('data.tong_tin_chi', 5)
            ->assertJsonPath('data.gpa_he_10', 9)
            ->assertJsonPath('data.gpa_he_4', 4);

        $monTheoMa = collect($gradesRes->json('data.mon_hoc'))->keyBy('ma_mon');
        $this->assertTrue($monTheoMa[$monBatBuocHienTai->ma_mon]['bat_buoc']);
        $this->assertTrue($monTheoMa[$monBatBuocHienTai->ma_mon]['tinh_gpa']);
        $this->assertFalse($monTheoMa[$monTuChonHienTai->ma_mon]['bat_buoc']);
        $this->assertFalse($monTheoMa[$monTuChonHienTai->ma_mon]['tinh_gpa']);

        $this->getJson('/api/me/gpa')
            ->assertOk()
            ->assertJsonPath('data.hoc_ky_hien_tai.gpa_he_10', 9)
            ->assertJsonPath('data.hoc_ky_hien_tai.gpa_he_4', 4)
            ->assertJsonPath('data.hoc_ky_hien_tai.tong_tin_chi', 5)
            ->assertJsonPath('data.tich_luy.gpa_he_10', 8)
            ->assertJsonPath('data.tich_luy.gpa_he_4', 3.5)
            ->assertJsonPath('data.tich_luy.tong_tin_chi', 5)
            ->assertJsonPath('data.tich_luy.tin_chi_dat', 5);
    }

    public function test_mon_dieu_kien_khong_tinh_gpa_va_khong_tinh_tin_chi_tich_luy(): void
    {
        $nganh = Nganh::factory()->create();
        $lopHanhChinh = LopHanhChinh::factory()->create([
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K69',
            'nam_nhap_hoc' => 2024,
        ]);
        $svUser = User::factory()->sinhVien()->create(['must_change_password' => false]);
        $sinhVien = SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lopHanhChinh->id,
            'trang_thai' => true,
        ]);

        $chuongTrinh = ChuongTrinhDaoTao::query()->create([
            'ma_ctdt' => 'CT-'.$nganh->ma_nganh.'-K69',
            'nganh_id' => $nganh->id,
            'khoa_hoc' => 'K69',
            'ten' => 'CTĐT K69',
            'so_nam' => 4.0,
            'so_ky' => 8,
            'trang_thai' => true,
        ]);

        $monBatBuoc = MonHoc::factory()->create(['so_tin_chi' => 3]);
        $monDieuKien = MonHoc::factory()->create(['so_tin_chi' => 8]);

        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $monBatBuoc->id,
            'ky_thu' => 1,
            'bat_buoc' => true,
            'loai_mon' => ChuongTrinhMon::BAT_BUOC,
        ]);
        ChuongTrinhMon::query()->create([
            'chuong_trinh_id' => $chuongTrinh->id,
            'mon_hoc_id' => $monDieuKien->id,
            'ky_thu' => 1,
            'bat_buoc' => true,
            'loai_mon' => ChuongTrinhMon::DIEU_KIEN,
        ]);

        $kyClosed = HocKy::factory()->daDong()->create();
        $giangVien = GiangVien::factory()->create();

        $lopBb = LopHocPhan::factory()->create(['mon_hoc_id' => $monBatBuoc->id, 'hoc_ky_id' => $kyClosed->id, 'giang_vien_id' => $giangVien->id]);
        $lopDk = LopHocPhan::factory()->create(['mon_hoc_id' => $monDieuKien->id, 'hoc_ky_id' => $kyClosed->id, 'giang_vien_id' => $giangVien->id]);

        $dkBb = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopBb->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);
        $dkDk = DangKyHocPhan::factory()->create(['lop_hoc_phan_id' => $lopDk->id, 'sinh_vien_id' => $sinhVien->id, 'trang_thai' => DangKyHocPhan::ACTIVE]);

        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkBb->id, 'diem_tong_ket' => 8.0, 'diem_he_4' => 3.5, 'ket_qua' => Diem::DAT]);
        Diem::factory()->create(['dang_ky_hoc_phan_id' => $dkDk->id, 'diem_tong_ket' => 5.0, 'diem_he_4' => 1.5, 'ket_qua' => Diem::DAT]);

        $gradesRes = $this->actingAs($svUser, 'sanctum')
            ->getJson("/api/me/grades?hoc_ky_id={$kyClosed->id}")
            ->assertOk()
            ->assertJsonPath('data.tong_tin_chi', 3)
            ->assertJsonPath('data.gpa_he_10', 8)
            ->assertJsonPath('data.gpa_he_4', 3.5);

        $monTheoMa = collect($gradesRes->json('data.mon_hoc'))->keyBy('ma_mon');
        $this->assertSame('DIEU_KIEN', $monTheoMa[$monDieuKien->ma_mon]['loai_mon']);
        $this->assertFalse($monTheoMa[$monDieuKien->ma_mon]['tinh_gpa']);
        $this->assertFalse($monTheoMa[$monDieuKien->ma_mon]['tinh_tin_chi_tich_luy']);

        $this->getJson('/api/me/gpa')
            ->assertOk()
            ->assertJsonPath('data.tich_luy.gpa_he_10', 8)
            ->assertJsonPath('data.tich_luy.gpa_he_4', 3.5)
            ->assertJsonPath('data.tich_luy.tong_tin_chi', 3)
            ->assertJsonPath('data.tich_luy.tin_chi_dat', 3);
    }

    public function test_do_an_va_thuc_tap_chi_nhap_diem_tong_ket_va_chot_duoc_diem(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        $thucTap = MonHoc::factory()->create([
            'ten_mon' => 'Thực tập tốt nghiệp (CNPM)',
            'so_tin_chi' => 8,
            'so_tiet_ly_thuyet' => 0,
            'so_tiet_thuc_hanh' => 240,
            'loai_hoc_phan' => MonHoc::THUC_TAP,
        ]);

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKy->id,
            'mon_hoc_id' => $thucTap->id,
            'giang_vien_id' => $giangVien->id,
            'chot_diem_luc' => null,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/sections/{$lop->id}/grades", [
                'diem' => [[
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                    'diem_chuyen_can' => 9.0,
                    'diem_giua_ky' => 9.0,
                    'diem_cuoi_ky' => 9.0,
                    'diem_tong_ket' => 8.2,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.0.chi_nhap_diem_tong_ket', true)
            ->assertJsonPath('data.0.diem_chuyen_can', null)
            ->assertJsonPath('data.0.diem_giua_ky', null)
            ->assertJsonPath('data.0.diem_cuoi_ky', null)
            ->assertJsonPath('data.0.diem_tong_ket', 8.2)
            ->assertJsonPath('data.0.diem_chu', 'B+')
            ->assertJsonPath('data.0.ket_qua', Diem::DAT)
            ->assertJsonPath('data.0.duoc_du_thi', null);

        $this->actingAs($gvUser, 'sanctum')
            ->postJson("/api/sections/{$lop->id}/finalize")
            ->assertOk()
            ->assertJsonPath('data.da_chot_diem', true);

        $this->actingAs($svUser, 'sanctum')
            ->getJson("/api/me/grades?hoc_ky_id={$this->hocKy->id}")
            ->assertOk()
            ->assertJsonPath('data.mon_hoc.0.loai_hoc_phan', MonHoc::THUC_TAP)
            ->assertJsonPath('data.mon_hoc.0.chi_nhap_diem_tong_ket', true)
            ->assertJsonPath('data.mon_hoc.0.diem_chuyen_can', null)
            ->assertJsonPath('data.mon_hoc.0.diem_tong_ket', 8.2)
            ->assertJsonPath('data.mon_hoc.0.duoc_du_thi', null);
    }

    public function test_canh_bao_cam_thi_khi_vang_khong_phep_vuot_20_phan_tram_va_bo_qua_vang_co_phep(): void
    {
        [$gvUser, $giangVien] = $this->giangVienCoTaiKhoan();
        [$svUser, $sinhVien] = $this->sinhVienCoTaiKhoan();

        // 3 tín chỉ = 45 tiết => tối đa 20% = 9 tiết (3 buổi 3 tiết).
        $monLyThuyet = MonHoc::factory()->create([
            'so_tin_chi' => 3,
            'so_tiet_ly_thuyet' => 45,
            'so_tiet_thuc_hanh' => 0,
            'loai_hoc_phan' => MonHoc::LY_THUYET,
        ]);

        $lop = LopHocPhan::factory()->create([
            'hoc_ky_id' => $this->hocKy->id,
            'mon_hoc_id' => $monLyThuyet->id,
            'giang_vien_id' => $giangVien->id,
        ]);

        $dangKy = DangKyHocPhan::factory()->create([
            'lop_hoc_phan_id' => $lop->id,
            'sinh_vien_id' => $sinhVien->id,
            'trang_thai' => DangKyHocPhan::ACTIVE,
        ]);

        $phong = PhongHoc::factory()->create();
        $buois = [];
        for ($i = 1; $i <= 5; $i++) {
            $buois[] = BuoiHoc::factory()->create([
                'lop_hoc_phan_id' => $lop->id,
                'phong_hoc_id' => $phong->id,
                'ngay_hoc' => now()->subDays(10 - $i)->toDateString(),
                'tiet_bat_dau' => 1,
                'tiet_ket_thuc' => 3,
                'trang_thai' => BuoiHoc::DONE,
            ]);
        }

        // 3 buổi ABSENT (9 tiết <= 9) + 1 buổi EXCUSED (không tính vào cấm thi).
        for ($i = 0; $i < 3; $i++) {
            DiemDanh::query()->create([
                'buoi_hoc_id' => $buois[$i]->id,
                'dang_ky_hoc_phan_id' => $dangKy->id,
                'trang_thai' => DiemDanh::ABSENT,
                'diem_danh_boi' => $gvUser->id,
                'diem_danh_luc' => now(),
            ]);
        }
        DiemDanh::query()->create([
            'buoi_hoc_id' => $buois[3]->id,
            'dang_ky_hoc_phan_id' => $dangKy->id,
            'trang_thai' => DiemDanh::EXCUSED,
            'diem_danh_boi' => $gvUser->id,
            'diem_danh_luc' => now(),
        ]);

        $this->actingAs($gvUser, 'sanctum')
            ->getJson("/api/sections/{$lop->id}/grades")
            ->assertOk()
            ->assertJsonPath('data.0.duoc_du_thi', true)
            ->assertJsonPath('data.0.so_tiet_vang', 9)
            ->assertJsonPath('data.0.so_tiet_vang_toi_da', 9);

        // Thêm buổi thứ 4 ABSENT (12 tiết > 9) => cảnh báo Cấm thi, vẫn cho giảng viên nhập điểm.
        DiemDanh::query()->create([
            'buoi_hoc_id' => $buois[4]->id,
            'dang_ky_hoc_phan_id' => $dangKy->id,
            'trang_thai' => DiemDanh::ABSENT,
            'diem_danh_boi' => $gvUser->id,
            'diem_danh_luc' => now(),
        ]);

        $this->actingAs($gvUser, 'sanctum')
            ->getJson("/api/sections/{$lop->id}/grades")
            ->assertOk()
            ->assertJsonPath('data.0.duoc_du_thi', false)
            ->assertJsonPath('data.0.so_tiet_vang', 12)
            ->assertJsonPath('data.0.so_tiet_vang_toi_da', 9);

        $this->actingAs($gvUser, 'sanctum')
            ->putJson("/api/enrollments/{$dangKy->id}/grade", [
                'diem_chuyen_can' => 2.0,
                'diem_giua_ky' => 4.0,
                'diem_cuoi_ky' => 3.0,
            ])
            ->assertOk()
            ->assertJsonPath('data.duoc_du_thi', false);

        $this->actingAs($svUser, 'sanctum')
            ->getJson("/api/me/grades?hoc_ky_id={$this->hocKy->id}")
            ->assertOk()
            ->assertJsonPath('data.mon_hoc.0.duoc_du_thi', false)
            ->assertJsonPath('data.mon_hoc.0.so_tiet_vang', 12);
    }
}
