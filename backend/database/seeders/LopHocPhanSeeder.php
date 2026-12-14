<?php

namespace Database\Seeders;

use App\Models\ChuongTrinhDaoTao;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use Illuminate\Database\Seeder;

class LopHocPhanSeeder extends Seeder
{
    /** Các môn cơ sở/chuyên ngành hay được mở lớp nguyện vọng (học lại / cải thiện) ở Học kỳ 3. */
    private const MON_HOC_KY_3 = [
        '428801', // Giải tích 1 (SV000000 - F)
        '461762', // Cơ sở dữ liệu (SV000000 - F)
        '396602', // Vật lý đại cương 2 (SV000000 - D)
        '471754', // Lập trình hướng đối tượng (SV000000 - D+)
        '428802', // Giải tích 2
        '446601', // Đại số tuyến tính
        '400101', // Pháp luật đại cương
        '461727', // Tin học đại cương
    ];

    /**
     * Sinh lớp học phần lịch sử (K66–K70 từ 2021-1 đến 2025-2), kỳ đang chạy (2026-1),
     * kỳ sắp tới (2026-2) và Học kỳ 3 (2025-3 đã đóng, 2026-3 đang mở đợt đăng ký).
     */
    public function run(): void
    {
        $hocKyDangDienRa = HocKy::query()->where('ma_hoc_ky', '2026-1')->firstOrFail();
        $hocKySapToi = HocKy::query()->where('ma_hoc_ky', '2026-2')->firstOrFail();
        $gvDemo = GiangVien::query()->where('email', 'giangvien@example.com')->first();

        if (LopHocPhan::query()->exists()) {
            $this->dongBoDuLieuHienCo($hocKyDangDienRa, $hocKySapToi, $gvDemo);

            return;
        }

        $gvIds = GiangVien::query()->orderBy('id')->pluck('id')->all();
        $idMonTheoMa = MonHoc::query()->pluck('id', 'ma_mon')->all();
        $maMonTheoId = array_flip($idMonTheoMa);
        $gvDemoId = $gvDemo?->id;

        $chuongTrinhs = ChuongTrinhDaoTao::query()
            ->with(['nganh', 'mon'])
            ->where('trang_thai', true)
            ->orderBy('id')
            ->get();

        $lopHanhChinhTheoKhoaNganh = LopHanhChinh::query()
            ->orderBy('ma_lop')
            ->get(['id', 'ma_lop', 'nganh_id', 'khoa_hoc', 'nam_nhap_hoc'])
            ->groupBy(fn (LopHanhChinh $l) => $l->nganh_id.'|'.$l->khoa_hoc);

        $hocKys = HocKy::query()->orderBy('ngay_bat_dau')->get();

        $bayGio = now();
        $rows = [];
        $dem = 0;

        foreach ($hocKys as $hocKy) {
            if ((int) $hocKy->ky_thu === 3) {
                $hauToKy = str_replace('-', '', substr($hocKy->ma_hoc_ky, 2)); // 253 / 263
                $trangThai = $hocKy->trang_thai === HocKy::UPCOMING
                    ? LopHocPhan::OPEN
                    : LopHocPhan::CLOSED;

                foreach (self::MON_HOC_KY_3 as $maMon) {
                    $monId = $idMonTheoMa[$maMon] ?? null;
                    if ($monId === null) {
                        continue;
                    }

                    $dem++;
                    $rows[] = [
                        'ma_lop_hp' => sprintf('LOPNV-%s-%s', $hauToKy, $maMon),
                        'mon_hoc_id' => $monId,
                        'hoc_ky_id' => $hocKy->id,
                        'giang_vien_id' => ($gvDemoId !== null && $dem % 7 === 0)
                            ? $gvDemoId
                            : $gvIds[($dem - 1) % count($gvIds)],
                        'si_so_toi_da' => 60,
                        'trang_thai' => $trangThai,
                        'created_at' => $bayGio,
                        'updated_at' => $bayGio,
                    ];
                }

                continue;
            }

            $namHocKy = $hocKy->namBatDauNamHoc();
            $kyTrongNam = (int) $hocKy->ky_thu;
            if ($namHocKy === null) {
                continue;
            }

            $trangThai = $hocKy->trang_thai === HocKy::UPCOMING
                ? LopHocPhan::OPEN
                : LopHocPhan::CLOSED;

            foreach ($chuongTrinhs as $ct) {
                $lopHc = $lopHanhChinhTheoKhoaNganh->get($ct->nganh_id.'|'.$ct->khoa_hoc)?->first();
                if ($lopHc === null || $lopHc->nam_nhap_hoc === null) {
                    continue;
                }

                $kyThu = (($namHocKy - $lopHc->nam_nhap_hoc) * 2) + $kyTrongNam;
                $soKyToiDa = (int) ($ct->so_ky ?: 8);
                if ($kyThu < 1 || $kyThu > $soKyToiDa) {
                    continue;
                }

                $monTrongKy = $ct->mon->filter(fn ($m) => (int) $m->ky_thu === $kyThu);

                foreach ($monTrongKy as $dong) {
                    $maMon = $maMonTheoId[$dong->mon_hoc_id] ?? null;
                    if ($maMon === null) {
                        continue;
                    }

                    $dem++;
                    $rows[] = [
                        'ma_lop_hp' => sprintf('%s-%s', $lopHc->ma_lop, $maMon),
                        'mon_hoc_id' => $dong->mon_hoc_id,
                        'hoc_ky_id' => $hocKy->id,
                        'giang_vien_id' => ($gvDemoId !== null && $dem % 7 === 0)
                            ? $gvDemoId
                            : $gvIds[($dem - 1) % count($gvIds)],
                        'si_so_toi_da' => [60, 70, 80, 90][$dem % 4],
                        'trang_thai' => $trangThai,
                        'created_at' => $bayGio,
                        'updated_at' => $bayGio,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            LopHocPhan::query()->insert($chunk);
        }
    }

    private function dongBoDuLieuHienCo(
        HocKy $hocKyDangDienRa,
        HocKy $hocKySapToi,
        ?GiangVien $gvDemo,
    ): void {
        $closedAndOngoingIds = HocKy::query()
            ->whereIn('trang_thai', [HocKy::CLOSED, HocKy::ONGOING])
            ->pluck('id');
        if ($closedAndOngoingIds->isNotEmpty()) {
            LopHocPhan::query()
                ->whereIn('hoc_ky_id', $closedAndOngoingIds)
                ->update(['trang_thai' => LopHocPhan::CLOSED]);
        }

        $upcomingIds = HocKy::query()
            ->where('trang_thai', HocKy::UPCOMING)
            ->pluck('id');
        if ($upcomingIds->isNotEmpty()) {
            LopHocPhan::query()
                ->whereIn('hoc_ky_id', $upcomingIds)
                ->update(['trang_thai' => LopHocPhan::OPEN]);
        }

        if ($gvDemo !== null) {
            $idCuaGvDemo = LopHocPhan::query()
                ->where('hoc_ky_id', $hocKyDangDienRa->id)
                ->orderBy('id')
                ->pluck('id')
                ->filter(fn ($id, $viTri) => ($viTri + 1) % 7 === 0)
                ->values()
                ->all();

            if ($idCuaGvDemo !== []) {
                LopHocPhan::query()
                    ->whereIn('id', $idCuaGvDemo)
                    ->update(['giang_vien_id' => $gvDemo->id]);
            }
        }
    }
}
