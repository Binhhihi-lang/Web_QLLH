<?php

namespace Tests\Feature;

use App\Models\BuoiHoc;
use App\Models\DangKyHocPhan;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\LichThi;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\PhongHoc;
use App\Models\Role;
use App\Models\SinhVien;
use App\Models\User;
use App\Services\XepLichThiTuDongService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\TietHocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class XepLichThiTuDongTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private HocKy $ky;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-05 08:00:00');
        $this->seed([TietHocSeeder::class, RbacSeeder::class]);
        $this->admin = User::factory()->admin()->create();
        $this->ky = HocKy::factory()->create([
            'ngay_bat_dau' => '2026-11-02',
            'ngay_ket_thuc' => '2027-01-15',
            'trang_thai' => HocKy::ONGOING,
        ]);
    }

    public function test_chi_user_co_quyen_exams_auto_schedule_moi_chay_duoc(): void
    {
        $gv = GiangVien::factory()->create(['trang_thai' => true]);
        $sv = SinhVien::factory()->create(['trang_thai' => true]);
        $khaoThiRole = Role::query()->where('ma_vai_tro', Role::PHONG_KHAO_THI)->firstOrFail();
        $daoTaoRole = Role::query()->where('ma_vai_tro', Role::PHONG_DAO_TAO)->firstOrFail();

        $gvKhaoThi = GiangVien::factory()->create(['trang_thai' => true]);
        DB::table('user_role')->insert([
            'user_id' => $gvKhaoThi->user_id,
            'role_id' => $khaoThiRole->id,
            'khoa_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gvDaoTao = GiangVien::factory()->create(['trang_thai' => true]);
        DB::table('user_role')->insert([
            'user_id' => $gvDaoTao->user_id,
            'role_id' => $daoTaoRole->id,
            'khoa_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        PhongHoc::factory()->create(['suc_chua' => 50, 'trang_thai' => true]);

        $payload = [
            'hoc_ky_id' => $this->ky->id,
            'tu_ngay' => '2026-12-01',
            'den_ngay' => '2026-12-10',
            'che_do' => 'PREVIEW',
        ];

        $this->actingAs($sv->user, 'sanctum')
            ->postJson('/api/exams/auto-schedule', $payload)
            ->assertForbidden();

        $this->actingAs($gv->user, 'sanctum')
            ->postJson('/api/exams/auto-schedule', $payload)
            ->assertForbidden();

        $this->actingAs($gvDaoTao->user, 'sanctum')
            ->postJson('/api/exams/auto-schedule', $payload)
            ->assertForbidden();

        $this->actingAs($gvKhaoThi->user, 'sanctum')
            ->postJson('/api/exams/auto-schedule', $payload)
            ->assertOk()
            ->assertJsonPath('data.che_do', 'PREVIEW');
    }

    public function test_preview_khong_ghi_db_va_apply_luu_db_dung_che_do(): void
    {
        PhongHoc::factory()->create(['suc_chua' => 60, 'trang_thai' => true]);
        PhongHoc::factory()->create(['suc_chua' => 60, 'trang_thai' => true]);

        $mon1 = MonHoc::factory()->create(['ma_mon' => 'INT101', 'ten_mon' => 'Môn 1']);
        $mon2 = MonHoc::factory()->create(['ma_mon' => 'INT102', 'ten_mon' => 'Môn 2']);
        $lop1 = LopHocPhan::factory()->create(['hoc_ky_id' => $this->ky->id, 'mon_hoc_id' => $mon1->id]);
        $lop2 = LopHocPhan::factory()->create(['hoc_ky_id' => $this->ky->id, 'mon_hoc_id' => $mon2->id]);

        $svChung = SinhVien::factory()->create();
        DangKyHocPhan::factory()->create(['sinh_vien_id' => $svChung->id, 'lop_hoc_phan_id' => $lop1->id]);
        DangKyHocPhan::factory()->create(['sinh_vien_id' => $svChung->id, 'lop_hoc_phan_id' => $lop2->id]);

        $payload = [
            'hoc_ky_id' => $this->ky->id,
            'tu_ngay' => '2026-12-01',
            'den_ngay' => '2026-12-05',
            'che_do' => 'PREVIEW',
            'dot_thi' => 'Cuối kỳ',
        ];

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/exams/auto-schedule', $payload)
            ->assertOk()
            ->assertJsonPath('data.thong_ke.so_mon_da_xep', 2)
            ->assertJsonPath('data.thong_ke.so_sv_trung_gio', 0)
            ->assertJsonPath('data.thong_ke.so_phong_trung', 0);

        $this->assertSame(0, LichThi::query()->count());

        $payload['che_do'] = 'APPLY';
        $this->postJson('/api/exams/auto-schedule', $payload)
            ->assertOk()
            ->assertJsonPath('data.che_do', 'APPLY')
            ->assertJsonPath('data.thong_ke.so_mon_da_xep', 2);

        $caThis = LichThi::query()->orderBy('id')->get();
        $this->assertCount(2, $caThis);
        // Hai môn chung 1 sinh viên nên không bao giờ trùng ngày + giờ.
        $this->assertNotSame(
            $caThis[0]->ngay_thi->toDateString().'|'.$caThis[0]->gio_bat_dau,
            $caThis[1]->ngay_thi->toDateString().'|'.$caThis[1]->gio_bat_dau,
        );

        // Chạy lại với xoa_lich_cu = false: giữ lịch cũ, không tạo trùng.
        $this->postJson('/api/exams/auto-schedule', $payload)
            ->assertOk()
            ->assertJsonPath('data.thong_ke.so_mon_da_co_lich', 2)
            ->assertJsonPath('data.thong_ke.so_mon_da_xep', 0);
        $this->assertSame(2, LichThi::query()->count());

        // Chạy lại với xoa_lich_cu = true: thay thế toàn bộ lịch cũ cùng đợt.
        $payload['xoa_lich_cu'] = true;
        $this->postJson('/api/exams/auto-schedule', $payload)
            ->assertOk()
            ->assertJsonPath('data.thong_ke.so_ca_da_xoa', 2)
            ->assertJsonPath('data.thong_ke.so_mon_da_xep', 2);
        $this->assertSame(2, LichThi::query()->count());
    }

    public function test_tu_dong_tranh_buoi_hoc_va_tach_phong_best_fit_decreasing(): void
    {
        $phongNho = PhongHoc::factory()->create(['ma_phong' => 'P20', 'suc_chua' => 20, 'trang_thai' => true]);
        $phongLon = PhongHoc::factory()->create(['ma_phong' => 'P40', 'suc_chua' => 40, 'trang_thai' => true]);

        $monDong = MonHoc::factory()->create(['ma_mon' => 'INT200', 'ten_mon' => 'Giải tích']);
        $monKhac = MonHoc::factory()->create(['ma_mon' => 'INT201', 'ten_mon' => 'Vật lý']);
        $lopDong = LopHocPhan::factory()->create(['hoc_ky_id' => $this->ky->id, 'mon_hoc_id' => $monDong->id, 'si_so_toi_da' => 100]);
        $lopKhac = LopHocPhan::factory()->create(['hoc_ky_id' => $this->ky->id, 'mon_hoc_id' => $monKhac->id]);

        // 50 sinh viên đăng ký môn đông → buộc tách thành 2 phòng (40 + 20) trong CÙNG 1 ca thi.
        $sinhViens = SinhVien::factory()->count(50)->create();
        foreach ($sinhViens as $sv) {
            DangKyHocPhan::factory()->create(['sinh_vien_id' => $sv->id, 'lop_hoc_phan_id' => $lopDong->id]);
        }

        // SV đầu tiên có buổi học vào sáng 2026-12-01 tiết 1-3 ở lớp khác → ca 1 ngày 12-01 phải bị tránh.
        BuoiHoc::factory()->create([
            'lop_hoc_phan_id' => $lopKhac->id,
            'ngay_hoc' => '2026-12-01',
            'tiet_bat_dau' => 1,
            'tiet_ket_thuc' => 3,
            'gio_bat_dau' => '06:30:00',
            'gio_ket_thuc' => '09:10:00',
            'phong_hoc_id' => $phongLon->id,
            'trang_thai' => BuoiHoc::SCHEDULED,
        ]);
        DangKyHocPhan::factory()->create(['sinh_vien_id' => $sinhViens[0]->id, 'lop_hoc_phan_id' => $lopKhac->id]);

        $phanHoi = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/exams/auto-schedule', [
                'hoc_ky_id' => $this->ky->id,
                'tu_ngay' => '2026-12-01',
                'den_ngay' => '2026-12-01',
                'che_do' => 'APPLY',
                'khung_ca_thi' => [
                    ['tiet_bat_dau' => 1, 'tiet_ket_thuc' => 3],
                    ['tiet_bat_dau' => 4, 'tiet_ket_thuc' => 6],
                ],
            ])
            ->assertOk();

        // Chú ý: monKhac cũng có 1 SV nên 2 môn phải tách 2 ca. monDong (50 SV) bị cấm tiết 1-3,
        // nên monDong vào tiết 4-6 (tách 2 phòng P40 + P20), còn monKhac vào tiết 1-3 (nhưng P40 bận học -> dùng P20)!
        $caMonDong = LichThi::query()->where('mon_hoc_id', $monDong->id)->get();
        $this->assertCount(2, $caMonDong);
        $this->assertSame(4, $caMonDong[0]->tiet_bat_dau);
        $this->assertSame(4, $caMonDong[1]->tiet_bat_dau);
        $this->assertEqualsCanonicalizing([$phongNho->id, $phongLon->id], $caMonDong->pluck('phong_hoc_id')->all());

        // Đảm bảo sửa 1 trong 2 phòng tách ca không bị báo tự xung đột sinh viên.
        $this->putJson("/api/exams/{$caMonDong[0]->id}", [
            'ghi_chu' => 'Ghi chú cập nhật cho phòng 1',
        ])->assertOk();

        $this->assertSame(0, $phanHoi->json('data.thong_ke.so_sv_trung_gio'));
        $this->assertSame(0, $phanHoi->json('data.thong_ke.so_phong_trung'));
    }

    public function test_chan_hoc_ky_dong_ngay_qua_khu_va_ngoai_hoc_ky(): void
    {
        PhongHoc::factory()->create(['suc_chua' => 50, 'trang_thai' => true]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/exams/auto-schedule', [
                'hoc_ky_id' => $this->ky->id,
                'tu_ngay' => '2026-11-03',
                'den_ngay' => '2026-11-10',
                'che_do' => 'PREVIEW',
            ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'PAST_DATE');

        $resNgoaiKy = $this->postJson('/api/exams/auto-schedule', [
            'hoc_ky_id' => $this->ky->id,
            'tu_ngay' => '2027-01-10',
            'den_ngay' => '2027-01-20',
            'che_do' => 'PREVIEW',
        ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SESSION_OUTSIDE_SEMESTER');

        $this->assertStringContainsString('02/11/2026', (string) $resNgoaiKy->json('message'));
        $this->assertStringContainsString('15/01/2027', (string) $resNgoaiKy->json('message'));

        $this->ky->update(['trang_thai' => HocKy::CLOSED]);
        $this->postJson('/api/exams/auto-schedule', [
            'hoc_ky_id' => $this->ky->id,
            'tu_ngay' => '2026-12-01',
            'den_ngay' => '2026-12-10',
            'che_do' => 'PREVIEW',
        ])
            ->assertStatus(409)
            ->assertJsonPath('ma_loi', 'SEMESTER_CLOSED');
    }

    public function test_benchmark_5000_sinh_vien_khong_trung_gio_duoi_1_giay(): void
    {
        mt_srand(20261214);

        $soSv = 5000;
        $soMon = 120;
        $byteLen = intdiv($soSv + 7, 8);
        $zero = str_repeat("\0", $byteLen);

        $monHocList = [];
        $bitsetMon = [];
        $svMonMap = [];

        for ($m = 1; $m <= $soMon; $m++) {
            $monHocList[$m] = [
                'id' => $m,
                'ma_mon' => sprintf('MH%03d', $m),
                'ten_mon' => "Môn học {$m}",
                'so_sv' => 0,
            ];
            $bitsetMon[$m] = $zero;
        }

        // Sinh 5.000 SV theo cấu trúc thực tế 25 lớp/khóa (200 SV/nhóm):
        //  - 1 môn đại cương chung khối (môn 1..15, ~333 SV/môn → buộc tách 4-5 phòng cùng ca)
        //  - 4 môn chuyên ngành theo nhóm ngành/khóa (môn 16..115, ~200 SV/môn)
        //  - 1 môn tự chọn liên ngành (môn 116..120 hoặc chọn chéo) → tổng ~30.000 đăng ký.
        for ($svIdx = 0; $svIdx < $soSv; $svIdx++) {
            $byteIdx = $svIdx >> 3;
            $mask = chr(1 << ($svIdx & 7));

            $nhom = $svIdx % 25;
            $chonMon = [];
            $monDaiCuong = ($svIdx % 15) + 1;
            $chonMon[$monDaiCuong] = true;

            $baseChuyenNganh = 16 + ($nhom * 4);
            for ($k = 0; $k < 4; $k++) {
                $chonMon[$baseChuyenNganh + $k] = true;
            }

            $monTuChon = 116 + ($svIdx % 5);
            $chonMon[$monTuChon] = true;

            foreach (array_keys($chonMon) as $m) {
                $monHocList[$m]['so_sv']++;
                $bitsetMon[$m][$byteIdx] = chr(ord($bitsetMon[$m][$byteIdx]) | ord($mask));
                $svMonMap[$svIdx][] = $m;
            }
        }

        // 40 phòng thi với sức chứa 40..100 chỗ.
        $rooms = [];
        for ($r = 1; $r <= 40; $r++) {
            $rooms[] = [
                'id' => $r,
                'ma_phong' => sprintf('P%03d', $r),
                'ten_phong' => "Phòng {$r}",
                'suc_chua' => 40 + (($r % 7) * 10),
            ];
        }

        // 14 ngày x 4 ca = 56 ca thi.
        $slots = [];
        $overlappingSlots = [];
        $khung = [
            ['tiet_bat_dau' => 1, 'tiet_ket_thuc' => 3, 'gio_bat_dau' => '06:30', 'gio_ket_thuc' => '09:10'],
            ['tiet_bat_dau' => 4, 'tiet_ket_thuc' => 6, 'gio_bat_dau' => '09:20', 'gio_ket_thuc' => '12:00'],
            ['tiet_bat_dau' => 7, 'tiet_ket_thuc' => 9, 'gio_bat_dau' => '12:30', 'gio_ket_thuc' => '15:10'],
            ['tiet_bat_dau' => 10, 'tiet_ket_thuc' => 12, 'gio_bat_dau' => '15:20', 'gio_ket_thuc' => '18:00'],
        ];
        $slotIdx = 0;
        for ($d = 1; $d <= 14; $d++) {
            $ngay = sprintf('2026-12-%02d', $d);
            foreach ($khung as $caIdx => $k) {
                $slots[] = [
                    'index' => $slotIdx,
                    'ngay_thi' => $ngay,
                    'ca_so' => $caIdx + 1,
                    ...$k,
                ];
                $overlappingSlots[$slotIdx] = [$slotIdx];
                $slotIdx++;
            }
        }

        /** @var XepLichThiTuDongService $solver */
        $solver = app(XepLichThiTuDongService::class);

        $ketQua = $solver->giaiThuattoan(
            monHocList: $monHocList,
            bitsetMon: $bitsetMon,
            slots: $slots,
            overlappingSlots: $overlappingSlots,
            rooms: $rooms,
            phongBanTheoSlot: [],
            slotSvBanBitset: [],
            dayExamSvBitset: [],
            byteLen: $byteLen,
            dotThi: 'Cuối kỳ',
            ghiChu: null,
            soSinhVienTong: $soSv,
            soMonDaCoLich: 0,
        );

        $tk = $ketQua['thong_ke'];

        $this->assertSame($soMon, $tk['so_mon_da_xep']);
        $this->assertSame(0, $tk['so_mon_chua_xep']);
        $this->assertSame(0, $tk['so_sv_trung_gio']);
        $this->assertSame(0, $tk['so_phong_trung']);
        $this->assertLessThan(1000.0, $tk['thoi_gian_xu_ly_ms'], "Thuật toán chạy {$tk['thoi_gian_xu_ly_ms']} ms (>= 1000 ms).");

        // Kiểm chứng độc lập từng sinh viên trong 5.000 SV & từng phòng x ca.
        $slotCuaMon = [];
        $phongTheoSlot = [];
        foreach ($ketQua['danh_sach_ca_thi'] as $ca) {
            $slotKey = $ca['ngay_thi'].'|'.$ca['gio_bat_dau'].'-'.$ca['gio_ket_thuc'];
            $slotCuaMon[$ca['mon_hoc_id']] = $slotKey;
            $this->assertArrayNotHasKey($ca['phong_hoc_id'], $phongTheoSlot[$slotKey] ?? []);
            $phongTheoSlot[$slotKey][$ca['phong_hoc_id']] = true;
        }

        for ($svIdx = 0; $svIdx < $soSv; $svIdx++) {
            $daCo = [];
            foreach ($svMonMap[$svIdx] as $monId) {
                $slotKey = $slotCuaMon[$monId];
                $this->assertArrayNotHasKey($slotKey, $daCo, "SV #{$svIdx} bị trùng ca thi {$slotKey}");
                $daCo[$slotKey] = true;
            }
        }
    }
}
