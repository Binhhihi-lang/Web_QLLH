<?php

namespace Database\Seeders;

use App\Models\DangKyHocPhan;
use App\Models\HocKy;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DangKyHocPhanSeeder extends Seeder
{
    /**
     * Đăng ký học phần lịch sử theo đúng lớp hành chính & khóa học cho K66–K71
     * từ 2021-1 đến 2026-1 (cùng một số đăng ký mẫu ở Học kỳ 3 2025-3).
     */
    public function run(): void
    {
        $adminId = User::query()->where('email', 'admin@example.com')->value('id');
        $demoSvId = SinhVien::query()->where('ma_sv', 'SV000000')->value('id');
        $demoSvUserId = User::query()->where('email', 'sinhvien@example.com')->value('id');
        $bayGio = now();

        $mocDangKy = HocKy::query()->min('ngay_bat_dau');
        $dangKyLuc = $mocDangKy === null ? $bayGio : Carbon::parse($mocDangKy)->subDays(14);

        if (DangKyHocPhan::query()->exists()) {
            $this->boSungDangKyChoSinhVienDemo($demoSvId, $demoSvUserId ?? $adminId, $dangKyLuc, $bayGio);
            LopHocPhan::dongBoSiSoHienTai();

            return;
        }

        $hocKys = HocKy::query()
            ->whereIn('trang_thai', [HocKy::CLOSED, HocKy::ONGOING])
            ->orderBy('ngay_bat_dau')
            ->get(['id', 'ma_hoc_ky', 'ky_thu']);

        $maLopHcTheoId = LopHanhChinh::query()->pluck('ma_lop', 'id')->all();
        $sinhViens = SinhVien::query()
            ->orderBy('id')
            ->get(['id', 'lop_hanh_chinh_id']);

        $lopsTheoKyVaPrefix = [];
        $tatCaLopDaChay = LopHocPhan::query()
            ->whereIn('hoc_ky_id', $hocKys->pluck('id'))
            ->orderBy('id')
            ->get(['id', 'hoc_ky_id', 'mon_hoc_id', 'ma_lop_hp', 'si_so_toi_da']);

        foreach ($tatCaLopDaChay as $lop) {
            $phan = explode('-', (string) $lop->ma_lop_hp, 2);
            $prefix = $phan[0] ?? '';
            $lopsTheoKyVaPrefix[$lop->hoc_ky_id][$prefix][] = $lop;
        }

        $monDaHocTheoSv = [];
        $rows = [];
        $lopDauTien2026_1 = null;

        foreach ($hocKys as $hocKy) {
            if ((int) $hocKy->ky_thu === 3) {
                // Học kỳ 3 đã đóng (2025-3): chọn một vài sinh viên K68 (không gồm SV000000) vào các lớp LOPNV.
                $lopNv = $lopsTheoKyVaPrefix[$hocKy->id]['LOPNV'] ?? [];
                $svKy3 = $sinhViens
                    ->filter(fn (SinhVien $sv) => $sv->id !== $demoSvId && str_starts_with((string) ($maLopHcTheoId[$sv->lop_hanh_chinh_id] ?? ''), '68'))
                    ->take(10)
                    ->values();

                foreach ($lopNv as $lop) {
                    foreach ($svKy3->take(5) as $sv) {
                        if (isset($monDaHocTheoSv[$sv->id][$lop->mon_hoc_id])) {
                            continue;
                        }
                        $monDaHocTheoSv[$sv->id][$lop->mon_hoc_id] = true;
                        $rows[] = [
                            'sinh_vien_id' => $sv->id,
                            'lop_hoc_phan_id' => $lop->id,
                            'trang_thai' => DangKyHocPhan::ACTIVE,
                            'dang_ky_boi' => $adminId,
                            'dang_ky_luc' => $dangKyLuc,
                            'created_at' => $bayGio,
                            'updated_at' => $bayGio,
                        ];
                    }
                }

                continue;
            }

            if ($hocKy->ma_hoc_ky === '2026-1' && $lopDauTien2026_1 === null) {
                $lopDauTien2026_1 = LopHocPhan::query()
                    ->where('hoc_ky_id', $hocKy->id)
                    ->orderBy('id')
                    ->first();
            }

            foreach ($sinhViens as $sv) {
                $maLopHc = $maLopHcTheoId[$sv->lop_hanh_chinh_id] ?? null;
                if ($maLopHc === null) {
                    continue;
                }

                $cacLopCuaLopHc = $lopsTheoKyVaPrefix[$hocKy->id][$maLopHc] ?? [];
                if ($cacLopCuaLopHc === []) {
                    continue;
                }

                $laDemo = $sv->id === $demoSvId;

                foreach ($cacLopCuaLopHc as $lop) {
                    if (isset($monDaHocTheoSv[$sv->id][$lop->mon_hoc_id])) {
                        continue;
                    }

                    $monDaHocTheoSv[$sv->id][$lop->mon_hoc_id] = true;
                    $rows[] = [
                        'sinh_vien_id' => $sv->id,
                        'lop_hoc_phan_id' => $lop->id,
                        'trang_thai' => DangKyHocPhan::ACTIVE,
                        'dang_ky_boi' => $laDemo ? ($demoSvUserId ?? $adminId) : $adminId,
                        'dang_ky_luc' => $dangKyLuc,
                        'created_at' => $bayGio,
                        'updated_at' => $bayGio,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DangKyHocPhan::query()->insert($chunk);
        }

        // Dồn lớp đầu tiên của học kỳ đang chạy cho đầy để có sẵn ca kiểm chứng SECTION_FULL.
        if ($lopDauTien2026_1 !== null) {
            $sinhVienIds = $sinhViens->pluck('id')->all();
            $this->lamDayLop($lopDauTien2026_1, $sinhVienIds, $adminId, $bayGio, $dangKyLuc);
        }

        $this->boSungDangKyChoSinhVienDemo($demoSvId, $demoSvUserId ?? $adminId, $dangKyLuc, $bayGio);
        LopHocPhan::dongBoSiSoHienTai();
    }

    private function boSungDangKyChoSinhVienDemo(
        ?int $demoSvId,
        ?int $nguoiDangKyId,
        Carbon $dangKyLuc,
        Carbon $bayGio,
    ): void {
        if ($demoSvId === null || $nguoiDangKyId === null) {
            return;
        }

        $svDemo = SinhVien::query()->with('lopHanhChinh:id,ma_lop')->find($demoSvId);
        $maLopDemo = $svDemo?->lopHanhChinh?->ma_lop;
        if (! $maLopDemo) {
            return;
        }

        $hocKys = HocKy::query()
            ->whereIn('trang_thai', [HocKy::CLOSED, HocKy::ONGOING])
            ->where('ky_thu', '!=', 3)
            ->orderBy('ngay_bat_dau')
            ->get(['id']);

        $monDaCo = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $demoSvId)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->pluck('lop_hoc_phan.mon_hoc_id')
            ->flip()
            ->all();

        $dsLopDemo = LopHocPhan::query()
            ->whereIn('hoc_ky_id', $hocKys->pluck('id'))
            ->where('ma_lop_hp', 'like', $maLopDemo.'-%')
            ->orderBy('id')
            ->get(['id', 'mon_hoc_id']);

        foreach ($dsLopDemo as $lop) {
            if (isset($monDaCo[$lop->mon_hoc_id])) {
                continue;
            }

            DangKyHocPhan::query()->updateOrCreate(
                [
                    'sinh_vien_id' => $demoSvId,
                    'lop_hoc_phan_id' => $lop->id,
                ],
                [
                    'trang_thai' => DangKyHocPhan::ACTIVE,
                    'dang_ky_boi' => $nguoiDangKyId,
                    'dang_ky_luc' => $dangKyLuc,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ],
            );

            $monDaCo[$lop->mon_hoc_id] = true;
        }
    }

    /**
     * Thêm đăng ký cho tới khi lớp đạt sĩ số tối đa.
     *
     * @param  list<int>  $sinhVienIds
     */
    private function lamDayLop(
        LopHocPhan $lop,
        array $sinhVienIds,
        int $adminId,
        Carbon $bayGio,
        Carbon $dangKyLuc,
    ): void {
        $sinhVienDaTrongLop = DangKyHocPhan::query()
            ->where('lop_hoc_phan_id', $lop->id)
            ->pluck('sinh_vien_id')
            ->all();

        $canThem = $lop->si_so_toi_da - count($sinhVienDaTrongLop);
        if ($canThem <= 0) {
            return;
        }

        $conLai = array_values(array_diff($sinhVienIds, $sinhVienDaTrongLop));
        $rows = [];

        foreach (array_slice($conLai, 0, $canThem) as $sinhVienId) {
            $rows[] = [
                'sinh_vien_id' => $sinhVienId,
                'lop_hoc_phan_id' => $lop->id,
                'trang_thai' => DangKyHocPhan::ACTIVE,
                'dang_ky_boi' => $adminId,
                'dang_ky_luc' => $dangKyLuc,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
        }

        if ($rows !== []) {
            DangKyHocPhan::query()->insert($rows);
        }
    }
}
