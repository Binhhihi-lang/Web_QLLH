<?php

namespace Tests\Feature;

use App\Exceptions\LoiNghiepVu;
use App\Models\BuoiHoc;
use App\Models\CauHinh;
use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LichThi;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\Menu;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\PhongHoc;
use App\Models\SinhVien;
use App\Models\User;
use Database\Seeders\BuoiHocSeeder;
use Database\Seeders\CauHinhSeeder;
use Database\Seeders\ChuongTrinhDaoTaoSeeder;
use Database\Seeders\DanhMucSeeder;
use Database\Seeders\Data\HuceK71ChuongTrinhData;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GiangVienSeeder;
use Database\Seeders\KhoaNganhSeeder;
use Database\Seeders\LopHocPhanSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Nghiệm thu Tuần 1: schema mới, quan hệ model, dữ liệu mặc định và endpoint options.
 */
class NenTangTest extends TestCase
{
    use RefreshDatabase;

    public function test_bang_va_cot_dung_theo_thiet_ke_du_lieu(): void
    {
        foreach ([
            'users', 'sinh_vien', 'giang_vien', 'lop_hanh_chinh', 'mon_hoc', 'hoc_ky',
            'phong_hoc', 'lop_hoc_phan', 'buoi_hoc', 'dang_ky_hoc_phan', 'diem_danh',
            'diem', 'lich_su_diem', 'cau_hinh', 'nhat_ky', 'menu',
        ] as $bang) {
            $this->assertTrue(
                Schema::hasTable($bang),
                "Thiếu bảng {$bang}",
            );
        }

        // Bảng cũ của mô hình v0.1 đã bị loại bỏ (ADR-003).
        foreach (['lop_hocs', 'sinh_viens', 'menus'] as $bangCu) {
            $this->assertFalse(
                Schema::hasTable($bangCu),
                "Bảng cũ {$bangCu} vẫn còn",
            );
        }
    }

    public function test_users_co_du_cot_nghiep_vu(): void
    {
        $cot = Schema::getColumnListing('users');

        foreach (['vai_tro', 'trang_thai', 'must_change_password', 'deleted_at', 'deleted_by', 'restored_by'] as $ten) {
            $this->assertContains($ten, $cot, "users thiếu cột {$ten}");
        }
    }

    public function test_bang_xoa_mem_co_du_ba_cot_kiem_toan(): void
    {
        foreach (['sinh_vien', 'giang_vien', 'lop_hoc_phan', 'buoi_hoc', 'menu'] as $bang) {
            $cot = Schema::getColumnListing($bang);

            foreach (['deleted_at', 'deleted_by', 'restored_by'] as $ten) {
                $this->assertContains($ten, $cot, "{$bang} thiếu cột {$ten}");
            }
        }

        // Không dùng soft delete cho bảng đăng ký / điểm / nhật ký.
        foreach (['dang_ky_hoc_phan', 'diem_danh', 'diem', 'nhat_ky', 'cau_hinh'] as $bang) {
            $this->assertNotContains(
                'deleted_at',
                Schema::getColumnListing($bang),
                "{$bang} không được có deleted_at",
            );
        }
    }

    public function test_quan_he_giua_cac_model(): void
    {
        $lopHanhChinh = LopHanhChinh::factory()->create();
        $sinhVien = SinhVien::factory()->create(['lop_hanh_chinh_id' => $lopHanhChinh->id]);

        $this->assertTrue($sinhVien->user->laSinhVien());
        $this->assertSame($lopHanhChinh->id, $sinhVien->lopHanhChinh->id);
        $this->assertCount(1, $lopHanhChinh->sinhVien);

        $lopHocPhan = LopHocPhan::factory()->create();

        $this->assertNotNull($lopHocPhan->monHoc);
        $this->assertNotNull($lopHocPhan->hocKy);
        $this->assertNotNull($lopHocPhan->giangVien);
        $this->assertSame(0, $lopHocPhan->siSoHienTai());
        $this->assertSame($lopHocPhan->si_so_toi_da, $lopHocPhan->conCho());
    }

    public function test_unique_ma_lop_hp_khong_loc_ban_ghi_da_xoa(): void
    {
        $lop = LopHocPhan::factory()->create(['ma_lop_hp' => 'LHP-TRUNG']);

        $this->expectException(QueryException::class);

        LopHocPhan::factory()->create([
            'ma_lop_hp' => 'LHP-TRUNG',
            'hoc_ky_id' => $lop->hoc_ky_id,
        ]);
    }

    public function test_seeder_cau_hinh_tao_bang_quy_doi_diem(): void
    {
        $this->seed(CauHinhSeeder::class);

        $trongSo = CauHinh::lay('diem.trong_so');
        $this->assertSame(0.25, $trongSo['chuyen_can']);
        $this->assertSame(0.50, $trongSo['cuoi_ky']);

        $bangQuyDoi = CauHinh::lay('diem.bang_quy_doi');
        $this->assertCount(8, $bangQuyDoi);
        $this->assertSame('A', $bangQuyDoi[0]['chu']);
        // JSON round-trip biến 4.0 thành 4 (int) nên so sánh lỏng.
        $this->assertEquals(4.0, $bangQuyDoi[0]['he_4']);
        $this->assertSame('Giỏi', $bangQuyDoi[0]['xep_loai']);
        $this->assertSame('B+', $bangQuyDoi[1]['chu']);
        $this->assertEquals(3.5, $bangQuyDoi[1]['he_4']);
        $this->assertSame('Khá giỏi', $bangQuyDoi[1]['xep_loai']);
        $this->assertSame('F', $bangQuyDoi[7]['chu']);
        $this->assertSame('Kém (không đạt)', $bangQuyDoi[7]['xep_loai']);
        $this->assertFalse($bangQuyDoi[7]['dat']);
    }

    public function test_seeder_danh_muc_tao_du_so_luong(): void
    {
        $this->seed(KhoaNganhSeeder::class);
        $this->seed(DanhMucSeeder::class);

        // 108 lớp = 6 khóa × 6 ngành × 3 lớp (đánh số 1..3).
        $this->assertSame(108, LopHanhChinh::count());
        $this->assertSame(HuceK71ChuongTrinhData::tongSoMon(), MonHoc::count());
        $this->assertSame(14, HocKy::count());
        $this->assertSame(25, PhongHoc::count());

        $this->assertTrue(HocKy::where('ma_hoc_ky', '2023-1')->first()->trang_thai === HocKy::CLOSED);
        $this->assertTrue(HocKy::where('ma_hoc_ky', '2025-2')->first()->trang_thai === HocKy::CLOSED);
        $this->assertTrue(HocKy::where('ma_hoc_ky', '2025-3')->first()->trang_thai === HocKy::CLOSED);
        $this->assertTrue(HocKy::where('ma_hoc_ky', '2026-1')->first()->trang_thai === HocKy::ONGOING);
        $this->assertTrue(HocKy::where('ma_hoc_ky', '2026-2')->first()->trang_thai === HocKy::UPCOMING);
        $this->assertTrue(HocKy::where('ma_hoc_ky', '2026-3')->first()->trang_thai === HocKy::UPCOMING);
    }

    public function test_seeder_chuong_trinh_huce_k71_du_6_nganh_va_mon_tu_chon_thuc_te(): void
    {
        $this->seed(KhoaNganhSeeder::class);
        $this->seed(DanhMucSeeder::class);
        $this->seed(ChuongTrinhDaoTaoSeeder::class);

        $danhMuc = HuceK71ChuongTrinhData::danhMucMonHoc();
        $this->assertCount(count($danhMuc), array_unique(array_column($danhMuc, 'ma_mon')));
        $this->assertCount(count($danhMuc), array_unique(array_column($danhMuc, 'ten_mon')));

        // Đủ 36 CTĐT = 6 ngành × 6 khóa (K66–K71).
        $this->assertSame(36, ChuongTrinhDaoTao::count());

        // Kiểm tra số kỳ chuẩn K71 HUCE: 4 ngành Kỹ sư = 9 kỳ, 2 ngành Cử nhân = 7 kỳ.
        foreach (['KTPM', 'MTTT', 'KHMT', 'ATTT'] as $maKySu) {
            $ct = ChuongTrinhDaoTao::where('ma_ctdt', "CT-{$maKySu}-K67")->firstOrFail();
            $this->assertSame(9, $ct->so_ky);
        }
        foreach (['CNDPT', 'KHDL'] as $maCuNhan) {
            $ct = ChuongTrinhDaoTao::where('ma_ctdt', "CT-{$maCuNhan}-K67")->firstOrFail();
            $this->assertSame(7, $ct->so_ky);
        }

        // Kiểm tra môn tự chọn thực tế (loai_mon = TU_CHON) và môn điều kiện (loai_mon = DIEU_KIEN).
        $demTheoLoai = fn (string $maCt, string $loaiMon): int => ChuongTrinhMon::query()
            ->whereHas('chuongTrinh', fn ($q) => $q->where('ma_ctdt', $maCt))
            ->where('loai_mon', $loaiMon)
            ->count();

        $this->assertSame(4, $demTheoLoai('CT-KTPM-K67', ChuongTrinhMon::TU_CHON));
        $this->assertSame(4, $demTheoLoai('CT-MTTT-K67', ChuongTrinhMon::TU_CHON));
        $this->assertSame(4, $demTheoLoai('CT-CNDPT-K67', ChuongTrinhMon::TU_CHON));
        $this->assertSame(4, $demTheoLoai('CT-ATTT-K67', ChuongTrinhMon::TU_CHON));
        $this->assertSame(0, $demTheoLoai('CT-KHMT-K67', ChuongTrinhMon::TU_CHON));
        $this->assertSame(0, $demTheoLoai('CT-KHDL-K67', ChuongTrinhMon::TU_CHON));

        foreach (['KTPM', 'MTTT', 'CNDPT', 'ATTT', 'KHMT', 'KHDL'] as $nganh) {
            $this->assertSame(4, $demTheoLoai("CT-{$nganh}-K67", ChuongTrinhMon::DIEU_KIEN));
        }
    }

    /**
     * Kỳ 2026-2 phải có lớp để màn đăng ký học phần có dữ liệu, và đợt đăng ký
     * của kỳ đó phải đang mở (docs/03-data-model.md §7).
     */
    public function test_hoc_ky_2026_2_co_lop_va_dang_mo_dot_dang_ky(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(KhoaNganhSeeder::class);
        $this->seed(DanhMucSeeder::class);
        // Lớp sinh theo chương trình đào tạo (2026-11-13) nên phải seed CTĐT trước.
        $this->seed(ChuongTrinhDaoTaoSeeder::class);
        $this->seed(GiangVienSeeder::class);
        $this->seed(LopHocPhanSeeder::class);

        $hocKy = HocKy::query()->where('ma_hoc_ky', '2026-2')->firstOrFail();

        // Số lớp khớp số môn kỳ 7–10 của chương trình K67 (thay vì 30 cố định).
        $soLop = LopHocPhan::query()->where('hoc_ky_id', $hocKy->id)->count();
        $this->assertGreaterThan(0, $soLop, 'Kỳ 2026-2 phải có lớp để đăng ký.');
        $this->assertSame(0, LopHocPhan::query()
            ->where('hoc_ky_id', $hocKy->id)
            ->where('trang_thai', '!=', LopHocPhan::OPEN)
            ->count());
        $this->assertSame(0, LopHocPhan::query()
            ->where('hoc_ky_id', $hocKy->id)
            ->where('trang_thai', '!=', LopHocPhan::OPEN)
            ->count());

        // Mã lớp học phần dạng <mã lớp HC>-<mã môn> (docs/11 V1); 30 lớp mới
        // không đụng 120 dòng cũ của 2026-1 và 2025-2.
        $maLop = LopHocPhan::query()->where('hoc_ky_id', $hocKy->id)->orderBy('id')->pluck('ma_lop_hp')->all();
        $this->assertCount($soLop, $maLop);
        foreach ($maLop as $ma) {
            $this->assertMatchesRegularExpression('/^[0-9]{2}[A-Z]+[0-9]+-.+$/', $ma,
                "Mã lớp '{$ma}' phải có dạng <mã lớp HC>-<mã môn>");
        }
        $this->assertCount($soLop, array_unique($maLop), 'Mã lớp học phần phải duy nhất trong một học kỳ');

        // Đợt đăng ký đang mở tại thời điểm hiện tại (2026-12-08) và không chồng chéo 2026-1.
        $this->assertTrue($hocKy->dangMoDangKy(), 'Kỳ 2026-2 phải đang trong đợt đăng ký để demo.');
        $this->assertSame('2026-12-06 08:00:00', $hocKy->mo_dang_ky_luc->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 17:00:00', $hocKy->dong_dang_ky_luc->format('Y-m-d H:i:s'));

        // Vẫn thoả quy tắc BR-25 mà `HocKyController::duLieuHopLe()` áp cho thao tác
        // sửa qua API: đợt đăng ký ĐÓNG trước hoặc đúng ngày bắt đầu kỳ. Nếu không,
        // dữ liệu seed sẽ là trạng thái mà chính API từ chối ghi ra.
        $this->assertLessThanOrEqual(
            $hocKy->ngay_bat_dau->toDateString(),
            $hocKy->dong_dang_ky_luc->toDateString(),
            'Đợt đăng ký phải đóng trước hoặc đúng ngày bắt đầu học kỳ (BR-25).',
        );
    }

    /**
     * Mục đích cuối cùng của Việc 2 + 3: sinh viên đăng ký được lớp 2026-2
     * bằng dữ liệu seed, không phải chỉ "có bản ghi lớp trong DB".
     */
    public function test_sinh_vien_dang_ky_duoc_lop_cua_hoc_ky_2026_2(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'sinhvien@example.com')->firstOrFail();
        $hocKy = HocKy::query()->where('ma_hoc_ky', '2026-2')->firstOrFail();

        // Chọn lớp của môn mà sinh viên CHƯA đạt — luật mới chặn đăng ký lại
        // môn đã đạt (SUBJECT_ALREADY_PASSED), nên lớp đầu tiên có thể không hợp lệ.
        $sinhVien = $user->sinhVien;
        $monDaDat = DangKyHocPhan::query()
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->whereHas('diem', fn ($q) => $q->where('ket_qua', Diem::DAT))
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->pluck('lop_hoc_phan.mon_hoc_id')
            ->all();

        $lop = LopHocPhan::query()
            ->where('hoc_ky_id', $hocKy->id)
            ->where('trang_thai', LopHocPhan::OPEN)
            ->where('ma_lop_hp', 'like', '69PM1-%')
            ->whereNotIn('mon_hoc_id', $monDaDat)
            ->orderBy('id')
            ->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/me/enrollments', ['lop_hoc_phan_id' => $lop->id])
            ->assertCreated()
            ->assertJsonPath('data.lop_hoc_phan.ma_lop_hp', $lop->ma_lop_hp)
            ->assertJsonPath('data.lop_hoc_phan.hoc_ky.id', $hocKy->id);

        // Xác nhận GET /api/sections trả sẵn lich_hoc_tom_tat cho lớp OPEN của 2026-2.
        $sectionsRes = $this->actingAs($user, 'sanctum')
            ->getJson('/api/sections?hoc_ky_id='.$hocKy->id.'&trang_thai=OPEN&per_page=10')
            ->assertOk();
        $this->assertNotEmpty($sectionsRes->json('data.0.lich_hoc_tom_tat'));
    }

    /**
     * Phụ thuộc chéo của khối seed: `BuoiHocSeeder` sinh 17 buổi cho MỌI lớp, kể cả
     * lớp của kỳ UPCOMING. Số lớp giờ suy từ chương trình đào tạo (mỗi kỳ có bao
     * nhiêu môn thì bấy nhiêu lớp), nên test khoá QUAN HỆ thay vì con số cố định.
     */
    public function test_them_lop_2026_2_khong_lam_hong_buoi_hoc_va_lich_thi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $soLop = LopHocPhan::query()
            ->whereHas('monHoc', fn ($q) => $q->where('ten_mon', 'not like', '%Thực tập tốt nghiệp%'))
            ->count();
        $this->assertGreaterThan(0, $soLop);
        $this->assertSame($soLop * 17, BuoiHoc::query()->count());
        $this->assertSame(
            0,
            BuoiHoc::query()
                ->whereHas('lopHocPhan.monHoc', fn ($q) => $q->where('ten_mon', 'like', '%Thực tập tốt nghiệp%'))
                ->count(),
        );

        $hocKy2026_2 = HocKy::query()->where('ma_hoc_ky', '2026-2')->firstOrFail();
        $this->assertGreaterThan(0, BuoiHoc::query()
            ->whereHas('lopHocPhan', fn ($query) => $query->where('hoc_ky_id', $hocKy2026_2->id))
            ->count());

        // 2026-2 vẫn có ca thi dù trước đây chưa có lớp nào (LichThiSeeder lấy toàn
        // bộ môn đang hoạt động khi kỳ chưa có lớp) — giờ có lớp thì lấy môn của lớp.
        $this->assertGreaterThan(0, LichThi::query()->where('hoc_ky_id', $hocKy2026_2->id)->count());

        // Chạy lại BuoiHocSeeder cho một lớp OPEN mới bổ sung khi bảng buoi_hoc đã có dữ liệu:
        // lớp mới vẫn phải được sinh đủ 17 buổi thay vì bị bỏ qua.
        $lopMoi = LopHocPhan::factory()->create([
            'hoc_ky_id' => $hocKy2026_2->id,
            'trang_thai' => LopHocPhan::OPEN,
        ]);
        $this->seed(BuoiHocSeeder::class);
        $this->assertSame(17, $lopMoi->buoiHoc()->count());
    }

    public function test_database_seeder_don_sach_du_lieu_cu_khong_trung_lap(): void
    {
        $khoaCu = Khoa::factory()->create(['ma_khoa' => 'CU_TEST', 'ten_khoa' => 'Khoa cũ']);
        Nganh::factory()->thuocKhoa($khoaCu)->create(['ma_nganh' => 'NGANH_CU']);
        MonHoc::factory()->create(['ma_mon' => 'MON_CU_999', 'khoa_id' => $khoaCu->id]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('khoa', ['ma_khoa' => 'CU_TEST']);
        $this->assertDatabaseMissing('nganh', ['ma_nganh' => 'NGANH_CU']);
        $this->assertDatabaseMissing('mon_hoc', ['ma_mon' => 'MON_CU_999']);
        $this->assertSame(6, Nganh::query()->count());
    }

    /**
     * Dashboard giảng viên vẽ biểu đồ từ `lop_phu_trach[].diem_tb_lop`. Nếu
     * `DiemSeeder` chỉ sinh điểm cho kỳ đã đóng thì kỳ đang chạy không có cột
     * nào — biểu đồ trống khi demo dù code đúng.
     */
    public function test_diem_seeder_sinh_diem_cho_ky_dang_chay_de_bieu_do_giang_vien_co_du_lieu(): void
    {
        $this->seed(DatabaseSeeder::class);

        $hocKyDangChay = HocKy::query()->where('ma_hoc_ky', '2026-1')->firstOrFail();

        $soLopCoDiem = LopHocPhan::query()
            ->where('hoc_ky_id', $hocKyDangChay->id)
            ->whereHas('dangKyHocPhan.diem', fn ($query) => $query->whereNotNull('diem_tong_ket'))
            ->count();

        $this->assertGreaterThan(
            0,
            $soLopCoDiem,
            'Phải có ít nhất một lớp của kỳ đang chạy đã có điểm, nếu không biểu đồ "Điểm TB lớp phụ trách" trống.',
        );

        $tongSoLopDangChay = LopHocPhan::query()->where('hoc_ky_id', $hocKyDangChay->id)->count();
        $soLopDaChotDangChay = LopHocPhan::query()
            ->where('hoc_ky_id', $hocKyDangChay->id)
            ->whereNotNull('chot_diem_luc')
            ->count();

        // Kỳ đang chạy chỉ chốt điểm một số lớp đã học xong, các lớp còn lại chưa chốt.
        $this->assertSame($soLopCoDiem, $soLopDaChotDangChay);
        $this->assertLessThan($tongSoLopDangChay, $soLopDaChotDangChay);

        // Kỳ đã đóng chốt điểm toàn bộ lớp.
        $hocKyDaDong = HocKy::query()->where('ma_hoc_ky', '2025-2')->firstOrFail();
        $this->assertSame(
            LopHocPhan::query()->where('hoc_ky_id', $hocKyDaDong->id)->count(),
            LopHocPhan::query()->where('hoc_ky_id', $hocKyDaDong->id)->whereNotNull('chot_diem_luc')->count(),
        );
    }

    public function test_seeder_menu_loc_theo_vai_tro(): void
    {
        $this->seed(MenuSeeder::class);

        $menuSinhVien = Menu::hienThiCho(User::SINH_VIEN)->pluck('url')->all();
        $menuGiangVien = Menu::hienThiCho(User::GIANG_VIEN)->pluck('url')->all();
        $menuAdmin = Menu::hienThiCho(User::ADMIN)->pluck('url')->all();

        // /dang-ky là SCR-30 đăng ký HỘ, chỉ ADMIN — sinh viên dùng /dang-ky-cua-toi.
        $this->assertNotContains('/dang-ky', $menuSinhVien);
        $this->assertContains('/dang-ky-cua-toi', $menuSinhVien);
        $this->assertNotContains('/nguoi-dung', $menuSinhVien);

        $this->assertContains('/diem-danh', $menuGiangVien);
        $this->assertNotContains('/dang-ky', $menuGiangVien);

        // ADMIN thấy mục có ghi ADMIN, kể cả mục dùng chung với vai trò khác.
        $this->assertContains('/nguoi-dung', $menuAdmin);
        $this->assertContains('/dang-ky', $menuAdmin);
        $this->assertContains('/diem-danh', $menuAdmin);
        $this->assertContains('/khoa', $menuAdmin);
        $this->assertContains('/nganh', $menuAdmin);

        // Nhưng KHÔNG thấy hai mục cá nhân của sinh viên: ADMIN không có hồ sơ
        // sinh viên nên hai trang đó vô nghĩa với ADMIN.
        $this->assertNotContains('/dang-ky-cua-toi', $menuAdmin);
        $this->assertNotContains('/diem-cua-toi', $menuAdmin);

        // Mọi mục sinh viên thấy, ADMIN cũng thấy — trừ ba mục cá nhân ở trên
        // (/dang-ky-cua-toi, /diem-cua-toi, /diem-danh-cua-toi) và mục
        // /dang-ky-hoc-phan: sinh viên tự đăng ký, ADMIN dùng /dang-ky.
        $this->assertSame(
            ['/chuong-trinh-hoc', '/dang-ky-hoc-phan', '/dang-ky-cua-toi', '/diem-danh-cua-toi', '/diem-cua-toi'],
            array_values(array_diff($menuSinhVien, $menuAdmin)),
        );

        // Sinh viên không thấy màn quản lý lớp học phần.
        $this->assertNotContains('/lop-hoc-phan', $menuSinhVien);
        $this->assertContains('/lop-hoc-phan', $menuGiangVien);
        $this->assertContains('/lop-hoc-phan', $menuAdmin);

        // Lịch thi hiện cho cả ba vai trò.
        $this->assertContains('/lich-thi', $menuSinhVien);
        $this->assertContains('/lich-thi', $menuGiangVien);
        $this->assertContains('/lich-thi', $menuAdmin);

        // Mục giảng viên thấy, ADMIN cũng thấy hết.
        $this->assertSame([], array_diff($menuGiangVien, $menuAdmin));
    }

    public function test_endpoint_options_tra_du_lieu_va_dung_envelope(): void
    {
        $this->seed(DanhMucSeeder::class);
        $admin = User::factory()->admin()->create();

        $phanHoi = $this->actingAs($admin, 'sanctum')->getJson('/api/options/subjects');

        $phanHoi->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Thành công')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [['id', 'label', 'so_tin_chi']],
            ]);

        $this->assertCount(HuceK71ChuongTrinhData::tongSoMon(), $phanHoi->json('data'));
    }

    public function test_endpoint_options_yeu_cau_dang_nhap(): void
    {
        $this->getJson('/api/options/subjects')
            ->assertStatus(401)
            ->assertJsonPath('ma_loi', 'UNAUTHENTICATED');
    }

    public function test_endpoint_options_sections_co_con_cho(): void
    {
        $this->seed(DanhMucSeeder::class);

        $mon = MonHoc::first();
        $ky = HocKy::where('ma_hoc_ky', '2026-1')->first();
        $gv = GiangVien::factory()->create();

        LopHocPhan::factory()->create([
            'ma_lop_hp' => 'LHP-CONCHO',
            'mon_hoc_id' => $mon->id,
            'hoc_ky_id' => $ky->id,
            'giang_vien_id' => $gv->id,
            'si_so_toi_da' => 40,
        ]);

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson('/api/options/sections')
            ->assertOk()
            ->assertJsonPath('data.0.con_cho', 40);
    }

    public function test_endpoint_options_semesters_loc_theo_nam_nhap_hoc_cho_sinh_vien(): void
    {
        $this->seed(KhoaNganhSeeder::class);
        $this->seed(DanhMucSeeder::class);

        $lop69 = LopHanhChinh::query()->where('ma_lop', '69PM1')->firstOrFail();
        $svUser = User::factory()->sinhVien()->create(['must_change_password' => false]);
        SinhVien::factory()->create([
            'user_id' => $svUser->id,
            'lop_hanh_chinh_id' => $lop69->id,
        ]);

        $svRes = $this->actingAs($svUser, 'sanctum')
            ->getJson('/api/options/semesters')
            ->assertOk();

        $maHocKySv = collect($svRes->json('data'))->pluck('ma_hoc_ky')->all();
        // K69 nhập học 2024: không hiện 2021-1..2023-2, chỉ hiện từ 2024-1 trở đi.
        $this->assertNotContains('2023-2', $maHocKySv);
        $this->assertContains('2024-1', $maHocKySv);
        $this->assertContains('2026-3', $maHocKySv);

        $adminRes = $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson('/api/options/semesters')
            ->assertOk();
        $this->assertCount(14, $adminRes->json('data'));
    }

    public function test_route_khong_ton_tai_tra_envelope_404(): void
    {
        $this->getJson('/api/khong-ton-tai')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('ma_loi', 'NOT_FOUND');
    }

    public function test_chua_dang_nhap_tra_envelope_401(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('ma_loi', 'UNAUTHENTICATED');
    }

    public function test_api_luon_tra_json_ke_ca_khi_thieu_accept_header(): void
    {
        // Trình duyệt/Postman có thể không gửi Accept; API không được redirect.
        $phanHoi = $this->get('/api/user');

        $phanHoi->assertUnauthorized()
            ->assertJsonPath('ma_loi', 'UNAUTHENTICATED');
    }

    public function test_loi_nghiep_vu_tra_ma_loi_tuong_ung(): void
    {
        Route::get('/api/__thu-nghiep-vu', function () {
            throw new LoiNghiepVu('SECTION_FULL', 'Lớp học phần đã đầy.');
        });

        $this->getJson('/api/__thu-nghiep-vu')
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('ma_loi', 'SECTION_FULL')
            ->assertJsonPath('message', 'Lớp học phần đã đầy.');
    }

    public function test_seeder_user_tao_ba_tai_khoan_demo(): void
    {
        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'admin@example.com')->first();
        $giangVien = User::where('email', 'giangvien@example.com')->first();
        $sinhVien = User::where('email', 'sinhvien@example.com')->first();

        $this->assertTrue($admin->laAdmin());
        $this->assertTrue($giangVien->laGiangVien());
        $this->assertTrue($sinhVien->laSinhVien());
        $this->assertFalse($admin->must_change_password);
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_seeder_user_khoi_phuc_tai_khoan_demo_da_xoa_mem(): void
    {
        User::create([
            'name' => 'Quản trị viên 3 cũ',
            'email' => 'admin3@example.com',
            'password' => Hash::make('old-password'),
            'vai_tro' => User::ADMIN,
            'trang_thai' => true,
            'must_change_password' => false,
        ])->delete();

        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $admin = User::withTrashed()->where('email', 'admin3@example.com')->firstOrFail();

        $this->assertFalse($admin->trashed());
        $this->assertSame(1, User::withTrashed()->where('email', 'admin3@example.com')->count());
        $this->assertTrue(Hash::check('password', $admin->password));
    }
}
