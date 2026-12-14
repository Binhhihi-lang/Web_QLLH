<?php

namespace Database\Seeders;

use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\DiemDanh;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\LichSuDiem;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\SinhVien;
use App\Services\QuanLyCauHinhService;
use Illuminate\Database\Seeder;
use LogicException;

class DiemSeeder extends Seeder
{
    /** Môn cố định F (KHONG_DAT) cho SV000000 để kiểm chứng tab Học lại. */
    private const DEMO_MON_HOC_LAI = ['428801', '461762'];

    /** Môn cố định điểm D / D+ (DAT < C) cho SV000000 để kiểm chứng tab Học cải thiện. */
    private const DEMO_MON_CAI_THIEN = [
        '396602' => [5.0, 4.5, 4.0], // ~4.38 -> D (1.0)
        '471754' => [5.0, 5.0, 5.0], // 5.00 -> D+ (1.5)
    ];

    /**
     * Sinh điểm cho tất cả học kỳ:
     * - Toàn bộ các kỳ CLOSED (2021-1 .. 2025-3): sinh đủ điểm & chốt điểm.
     * - Kỳ đang chạy (2026-1): chốt ~50% lớp có sinh viên để biểu đồ & lịch sử hoạt động.
     * - Kỳ sắp tới (2026-2, 2026-3): chưa chốt điểm.
     */
    public function run(): void
    {
        $hocKyDaDongs = HocKy::query()
            ->where('trang_thai', HocKy::CLOSED)
            ->orderBy('ngay_bat_dau')
            ->get();
        $hocKyDangChay = HocKy::query()->where('ma_hoc_ky', '2026-1')->firstOrFail();
        $hocKySapTois = HocKy::query()->where('trang_thai', HocKy::UPCOMING)->pluck('id')->all();

        $demoSvId = SinhVien::query()->where('ma_sv', 'SV000000')->value('id');
        $gvDemoId = GiangVien::query()->where('email', 'giangvien@example.com')->value('id');

        // 1. Toàn bộ học kỳ đã đóng: sinh điểm đủ và chốt điểm toàn bộ lớp.
        foreach ($hocKyDaDongs as $hocKyDaDong) {
            $this->sinhDiemChoKy($hocKyDaDong, null, $demoSvId);
        }
        if ($hocKyDaDongs->isNotEmpty()) {
            LopHocPhan::query()
                ->whereIn('hoc_ky_id', $hocKyDaDongs->pluck('id')->all())
                ->update(['chot_diem_luc' => now()]);
        }

        // 2. Học kỳ đang chạy (2026-1): chỉ chốt một phần lớp đã học xong (có sinh viên đăng ký),
        //    đảm bảo cả giảng viên demo và sinh viên demo đều có lớp đã chốt & lớp chưa chốt.
        $lopCoDangKy = LopHocPhan::query()
            ->where('hoc_ky_id', $hocKyDangChay->id)
            ->whereHas('dangKyHocPhan', fn ($q) => $q->where('trang_thai', DangKyHocPhan::ACTIVE))
            ->orderBy('id')
            ->get(['id', 'giang_vien_id', 'ma_lop_hp']);

        $lopHocXongDangChay = [];
        $demGv = 0;
        $demDemo = 0;

        foreach ($lopCoDangKy as $idx => $lop) {
            if ($gvDemoId !== null && $lop->giang_vien_id === $gvDemoId) {
                $demGv++;
                if ($demGv % 2 === 1) {
                    $lopHocXongDangChay[] = $lop->id;
                }

                continue;
            }

            if (str_starts_with((string) $lop->ma_lop_hp, '69PM1-')) {
                $demDemo++;
                if ($demDemo % 2 === 1) {
                    $lopHocXongDangChay[] = $lop->id;
                }

                continue;
            }

            if ($idx % 3 === 0) {
                $lopHocXongDangChay[] = $lop->id;
            }
        }

        $lopChuaXongDangChay = LopHocPhan::query()
            ->where('hoc_ky_id', $hocKyDangChay->id)
            ->whereNotIn('id', $lopHocXongDangChay)
            ->pluck('id')
            ->all();

        if ($lopChuaXongDangChay !== []) {
            $dangKyChuaXongIds = DangKyHocPhan::query()
                ->whereIn('lop_hoc_phan_id', $lopChuaXongDangChay)
                ->pluck('id');
            if ($dangKyChuaXongIds->isNotEmpty()) {
                Diem::query()->whereIn('dang_ky_hoc_phan_id', $dangKyChuaXongIds)->delete();
            }
            LopHocPhan::query()
                ->whereIn('id', $lopChuaXongDangChay)
                ->update(['chot_diem_luc' => null]);
        }

        if ($lopHocXongDangChay !== []) {
            $this->sinhDiemChoKy($hocKyDangChay, $lopHocXongDangChay, $demoSvId);
            LopHocPhan::query()
                ->whereIn('id', $lopHocXongDangChay)
                ->update(['chot_diem_luc' => now()]);
        }

        // 3. Học kỳ sắp tới (2026-2, 2026-3): chưa chốt điểm.
        if ($hocKySapTois !== []) {
            LopHocPhan::query()
                ->whereIn('hoc_ky_id', $hocKySapTois)
                ->update(['chot_diem_luc' => null]);
        }

        // 4. Nhất quán dữ liệu Đồ án tốt nghiệp: sinh viên còn môn nợ F chưa trả thì không có đăng ký/điểm ĐATN.
        $this->dongBoDoAnTotNghiepChoSinhVienConNo();
    }

    /**
     * @param  array<int, int>|null  $chiDinhLopIds
     */
    private function sinhDiemChoKy(HocKy $hocKy, ?array $chiDinhLopIds, ?int $demoSvId): void
    {
        $phienBanQuyDoi = app(QuanLyCauHinhService::class)->layApDungChoHocKy($hocKy);
        $trongSo = $phienBanQuyDoi->trong_so;
        $bangQuyDoi = $phienBanQuyDoi->bang_quy_doi;

        $truyVan = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->join('mon_hoc', 'mon_hoc.id', '=', 'lop_hoc_phan.mon_hoc_id')
            ->leftJoin('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('lop_hoc_phan.hoc_ky_id', $hocKy->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->whereNull('diem.id');

        if ($chiDinhLopIds !== null) {
            $truyVan->whereIn('lop_hoc_phan.id', $chiDinhLopIds);
        }

        $dangKys = $truyVan->get([
            'dang_ky_hoc_phan.id',
            'dang_ky_hoc_phan.sinh_vien_id',
            'mon_hoc.ma_mon',
            'mon_hoc.ten_mon',
            'mon_hoc.loai_hoc_phan',
            'mon_hoc.so_tiet_ly_thuyet',
            'mon_hoc.so_tiet_thuc_hanh',
        ]);

        $bayGio = now();
        $rows = [];

        foreach ($dangKys as $dangKy) {
            [$cc, $gk, $ck] = $this->diemThanhPhanChoDangKy(
                (int) $dangKy->id,
                (int) $dangKy->sinh_vien_id,
                (string) $dangKy->ma_mon,
                $demoSvId,
            );

            $tongKet = round(
                $cc * $trongSo['chuyen_can'] + $gk * $trongSo['giua_ky'] + $ck * $trongSo['cuoi_ky'],
                2,
                PHP_ROUND_HALF_UP,
            );

            [$chu, $he4, $xepLoai, $dat] = $this->quyDoi($tongKet, $bangQuyDoi);
            $loaiHocPhan = $dangKy->loai_hoc_phan ?: MonHoc::suyRaLoaiHocPhan(
                (string) $dangKy->ten_mon,
                (int) ($dangKy->so_tiet_ly_thuyet ?? 0),
                (int) ($dangKy->so_tiet_thuc_hanh ?? 0),
            );
            $chiTongKet = in_array($loaiHocPhan, [MonHoc::DO_AN, MonHoc::THUC_TAP], true);

            $rows[] = [
                'dang_ky_hoc_phan_id' => $dangKy->id,
                'diem_chuyen_can' => $chiTongKet ? null : $cc,
                'diem_giua_ky' => $chiTongKet ? null : $gk,
                'diem_cuoi_ky' => $chiTongKet ? null : $ck,
                'diem_tong_ket' => $tongKet,
                'diem_chu' => $chu,
                'xep_loai' => $xepLoai,
                'quy_doi_diem_id' => $phienBanQuyDoi->id,
                'diem_he_4' => $he4,
                'ket_qua' => $dat ? Diem::DAT : Diem::KHONG_DAT,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Diem::query()->insert($chunk);
        }
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function diemThanhPhanChoDangKy(
        int $dangKyId,
        int $sinhVienId,
        string $maMon,
        ?int $demoSvId,
    ): array {
        if ($demoSvId !== null && $sinhVienId === $demoSvId) {
            if (in_array($maMon, self::DEMO_MON_HOC_LAI, true)) {
                return [2.0, 2.0, 2.5];
            }
            if (isset(self::DEMO_MON_CAI_THIEN[$maMon])) {
                return self::DEMO_MON_CAI_THIEN[$maMon];
            }

            // Các môn khác của SV000000 đạt từ C trở lên để dữ liệu test Học lại / Cải thiện sạch.
            $offset = ($dangKyId % 6) * 0.4;

            return [8.0 + ($dangKyId % 3) * 0.5, 7.0 + $offset, 7.0 + $offset];
        }

        $cc = random_int(400, 1000) / 100;
        $gk = random_int(350, 1000) / 100;
        $ck = random_int(300, 1000) / 100;

        return [$cc, $gk, $ck];
    }

    /**
     * @return array{0: string, 1: float, 2: string, 3: bool}
     */
    private function quyDoi(float $diem, array $bangQuyDoi): array
    {
        foreach ($bangQuyDoi as $dong) {
            if ($diem >= $dong['tu'] && $diem <= $dong['den']) {
                return [$dong['chu'], $dong['he_4'], $dong['xep_loai'], $dong['dat']];
            }
        }

        throw new LogicException('Bảng quy đổi điểm không bao phủ điểm tổng kết.');
    }

    private function dongBoDoAnTotNghiepChoSinhVienConNo(): void
    {
        $doAnTotNghiepIds = MonHoc::query()
            ->where('ten_mon', 'like', '%Đồ án tốt nghiệp%')
            ->pluck('id')
            ->all();

        if ($doAnTotNghiepIds === []) {
            return;
        }

        $daDatTheoSvMon = Diem::query()
            ->join('dang_ky_hoc_phan', 'dang_ky_hoc_phan.id', '=', 'diem.dang_ky_hoc_phan_id')
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::DAT)
            ->get(['dang_ky_hoc_phan.sinh_vien_id', 'lop_hoc_phan.mon_hoc_id'])
            ->mapWithKeys(fn ($r) => [$r->sinh_vien_id.'|'.$r->mon_hoc_id => true])
            ->all();

        $svConNoIds = Diem::query()
            ->join('dang_ky_hoc_phan', 'dang_ky_hoc_phan.id', '=', 'diem.dang_ky_hoc_phan_id')
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::KHONG_DAT)
            ->whereNotIn('lop_hoc_phan.mon_hoc_id', $doAnTotNghiepIds)
            ->get(['dang_ky_hoc_phan.sinh_vien_id', 'lop_hoc_phan.mon_hoc_id'])
            ->filter(fn ($r) => ! isset($daDatTheoSvMon[$r->sinh_vien_id.'|'.$r->mon_hoc_id]))
            ->pluck('sinh_vien_id')
            ->unique()
            ->values()
            ->all();

        if ($svConNoIds === []) {
            return;
        }

        $dkCanGoIds = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->whereIn('dang_ky_hoc_phan.sinh_vien_id', $svConNoIds)
            ->whereIn('lop_hoc_phan.mon_hoc_id', $doAnTotNghiepIds)
            ->pluck('dang_ky_hoc_phan.id')
            ->all();

        if ($dkCanGoIds === []) {
            return;
        }

        $diemCanGoIds = Diem::query()->whereIn('dang_ky_hoc_phan_id', $dkCanGoIds)->pluck('id')->all();
        if ($diemCanGoIds !== []) {
            LichSuDiem::query()->whereIn('diem_id', $diemCanGoIds)->delete();
            Diem::query()->whereIn('id', $diemCanGoIds)->delete();
        }
        DiemDanh::query()->whereIn('dang_ky_hoc_phan_id', $dkCanGoIds)->delete();
        DangKyHocPhan::query()->whereIn('id', $dkCanGoIds)->delete();
    }
}
