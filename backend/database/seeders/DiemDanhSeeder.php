<?php

namespace Database\Seeders;

use App\Models\BuoiHoc;
use App\Models\DangKyHocPhan;
use App\Models\DiemDanh;
use App\Models\HocKy;
use App\Models\LopHocPhan;
use Illuminate\Database\Seeder;

class DiemDanhSeeder extends Seeder
{
    private const CAC_KY_DIEM_DANH = ['2025-2', '2026-1'];

    /**
     * Điểm danh cho các buổi đã DONE thuộc các kỳ gần đây. ~85% có mặt, 5% muộn, 7% vắng, 3% có phép.
     */
    public function run(): void
    {
        $hocKyIds = HocKy::query()
            ->whereIn('ma_hoc_ky', self::CAC_KY_DIEM_DANH)
            ->pluck('id')
            ->all();

        if (DiemDanh::query()->exists()) {
            $this->boSungDiemDanhChoDangKyThieu($hocKyIds);

            return;
        }

        $dangKyTheoLop = DangKyHocPhan::query()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->get(['id', 'lop_hoc_phan_id'])
            ->groupBy('lop_hoc_phan_id');

        // user_id của giảng viên phụ trách từng lớp, lấy một lượt.
        $gvTheoLop = LopHocPhan::query()
            ->when($hocKyIds !== [], fn ($q) => $q->whereIn('lop_hoc_phan.hoc_ky_id', $hocKyIds))
            ->join('giang_vien', 'giang_vien.id', '=', 'lop_hoc_phan.giang_vien_id')
            ->pluck('giang_vien.user_id', 'lop_hoc_phan.id');

        $buoiDaDienRa = BuoiHoc::query()
            ->where('trang_thai', BuoiHoc::DONE)
            ->when($hocKyIds !== [], fn ($q) => $q->whereHas('lopHocPhan', fn ($l) => $l->whereIn('hoc_ky_id', $hocKyIds)))
            ->orderBy('id')
            ->get(['id', 'lop_hoc_phan_id']);

        $bayGio = now();
        $rows = [];

        foreach ($buoiDaDienRa as $buoi) {
            $dangKys = $dangKyTheoLop->get($buoi->lop_hoc_phan_id, collect());
            $gvId = $gvTheoLop[$buoi->lop_hoc_phan_id] ?? null;

            if ($gvId === null) {
                continue;
            }

            foreach ($dangKys as $dangKy) {
                $so = random_int(1, 100);
                $trangThai = match (true) {
                    $so <= 85 => DiemDanh::PRESENT,
                    $so <= 90 => DiemDanh::LATE,
                    $so <= 97 => DiemDanh::ABSENT,
                    default => DiemDanh::EXCUSED,
                };

                $rows[] = [
                    'buoi_hoc_id' => $buoi->id,
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                    'trang_thai' => $trangThai,
                    'ghi_chu' => null,
                    'diem_danh_boi' => $gvId,
                    'diem_danh_luc' => $bayGio,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        foreach (array_chunk($rows, 2000) as $chunk) {
            DiemDanh::query()->insert($chunk);
        }
    }

    /**
     * @param  array<int, int>  $hocKyIds
     */
    private function boSungDiemDanhChoDangKyThieu(array $hocKyIds = []): void
    {
        $dangKyThieu = DangKyHocPhan::query()
            ->leftJoin('diem_danh', 'diem_danh.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->when($hocKyIds !== [], fn ($q) => $q->whereHas('lopHocPhan', fn ($l) => $l->whereIn('hoc_ky_id', $hocKyIds)))
            ->whereNull('diem_danh.id')
            ->get(['dang_ky_hoc_phan.id', 'dang_ky_hoc_phan.lop_hoc_phan_id']);

        if ($dangKyThieu->isEmpty()) {
            return;
        }

        $lopIds = $dangKyThieu->pluck('lop_hoc_phan_id')->unique()->values()->all();
        $gvTheoLop = LopHocPhan::query()
            ->join('giang_vien', 'giang_vien.id', '=', 'lop_hoc_phan.giang_vien_id')
            ->whereIn('lop_hoc_phan.id', $lopIds)
            ->pluck('giang_vien.user_id', 'lop_hoc_phan.id');

        $buoiTheoLop = BuoiHoc::query()
            ->whereIn('lop_hoc_phan_id', $lopIds)
            ->where('trang_thai', BuoiHoc::DONE)
            ->orderBy('id')
            ->get(['id', 'lop_hoc_phan_id'])
            ->groupBy('lop_hoc_phan_id');

        $bayGio = now();
        $rows = [];

        foreach ($dangKyThieu as $dangKy) {
            $gvId = $gvTheoLop[$dangKy->lop_hoc_phan_id] ?? null;
            if ($gvId === null) {
                continue;
            }
            foreach ($buoiTheoLop->get($dangKy->lop_hoc_phan_id, collect()) as $buoi) {
                $so = random_int(1, 100);
                $trangThai = match (true) {
                    $so <= 85 => DiemDanh::PRESENT,
                    $so <= 90 => DiemDanh::LATE,
                    $so <= 97 => DiemDanh::ABSENT,
                    default => DiemDanh::EXCUSED,
                };

                $rows[] = [
                    'buoi_hoc_id' => $buoi->id,
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                    'trang_thai' => $trangThai,
                    'ghi_chu' => null,
                    'diem_danh_boi' => $gvId,
                    'diem_danh_luc' => $bayGio,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        foreach (array_chunk($rows, 2000) as $chunk) {
            DiemDanh::query()->insert($chunk);
        }
    }
}
