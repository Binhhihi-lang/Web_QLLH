<?php

namespace Database\Seeders;

use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\MonHoc;
use App\Models\Nganh;
use Database\Seeders\Data\HuceK71ChuongTrinhData;
use Illuminate\Database\Seeder;

/**
 * Chương trình đào tạo chuẩn Khóa K71 Khoa CNTT — HUCE cho cả 6 ngành × 6 khóa (K66..K71).
 *
 * Chạy SAU `DanhMucSeeder` (cần ngành + môn học có sẵn).
 */
class ChuongTrinhDaoTaoSeeder extends Seeder
{
    public function run(): void
    {
        $monIdTheoMa = MonHoc::query()->pluck('id', 'ma_mon')->all();
        $metaTheoMaNganh = [];
        foreach (HuceK71ChuongTrinhData::nganh() as $item) {
            $metaTheoMaNganh[$item['ma_nganh']] = $item;
        }

        if (ChuongTrinhDaoTao::query()->exists()) {
            $this->dongBoChuongTrinhHienCo($monIdTheoMa, $metaTheoMaNganh);
            $this->taoChuongTrinhMauKhoaMoRong($monIdTheoMa);

            return;
        }

        $nganhs = Nganh::query()->orderBy('id')->get(['id', 'ma_nganh', 'ten_nganh']);
        if ($nganhs->isEmpty() || $monIdTheoMa === []) {
            return;
        }

        // Khóa đang áp dụng — trùng `lop_hanh_chinh.khoa_hoc`.
        $khoaHocs = ['K66', 'K67', 'K68', 'K69', 'K70', 'K71'];
        $bayGio = now();
        $rowsCt = [];

        foreach ($nganhs as $n) {
            $meta = $metaTheoMaNganh[$n->ma_nganh] ?? null;
            $soNam = $meta['so_nam'] ?? 4.5;
            $soKy = $meta['so_ky'] ?? 9;

            foreach ($khoaHocs as $khoa) {
                $rowsCt[] = [
                    'ma_ctdt' => sprintf('CT-%s-%s', $n->ma_nganh, $khoa),
                    'nganh_id' => $n->id,
                    'khoa_hoc' => $khoa,
                    'ten' => sprintf('%s — Khóa %s', $n->ten_nganh, $khoa),
                    'so_nam' => $soNam,
                    'so_ky' => $soKy,
                    'mo_ta' => $meta['mo_ta'] ?? null,
                    'trang_thai' => true,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        ChuongTrinhDaoTao::query()->insert($rowsCt);

        $chuongTrinhs = ChuongTrinhDaoTao::query()
            ->with('nganh:id,ma_nganh')
            ->orderBy('id')
            ->get(['id', 'nganh_id']);

        $rowsMon = [];
        foreach ($chuongTrinhs as $ct) {
            $maNganh = $ct->nganh?->ma_nganh;
            if ($maNganh === null) {
                continue;
            }

            foreach (HuceK71ChuongTrinhData::chuongTrinhTheoNganh($maNganh) as $dong) {
                $monId = $monIdTheoMa[$dong['ma_mon']] ?? null;
                if ($monId === null) {
                    continue;
                }

                $rowsMon[] = [
                    'chuong_trinh_id' => $ct->id,
                    'mon_hoc_id' => $monId,
                    'ky_thu' => $dong['ky_thu'],
                    'bat_buoc' => $dong['bat_buoc'],
                    'loai_mon' => $dong['loai_mon'],
                    'nhom_tu_chon' => $dong['nhom_tu_chon'],
                    'to_hop_tu_chon' => $dong['to_hop_tu_chon'],
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        foreach (array_chunk($rowsMon, 500) as $chunk) {
            ChuongTrinhMon::query()->insert($chunk);
        }

        $this->taoChuongTrinhMauKhoaMoRong($monIdTheoMa);
    }

    public static function seedKhoaMoRong(): void
    {
        $monIdTheoMa = MonHoc::query()->pluck('id', 'ma_mon')->all();
        (new self)->taoChuongTrinhMauKhoaMoRong($monIdTheoMa);
    }

    /**
     * Tạo chương trình đào tạo mẫu cho các ngành thuộc Khoa mở rộng (KTQLXD)
     * để phục vụ lọc theo Khoa và demo Import môn từ CSV.
     *
     * @param  array<string, int>  $monIdTheoMa
     */
    private function taoChuongTrinhMauKhoaMoRong(array $monIdTheoMa): void
    {
        $cauHinh = [
            'KTXD' => [
                'khoa_hoc' => ['K69', 'K70'],
                'so_nam' => 4.0,
                'so_ky' => 8,
                'mon_mau' => [
                    ['ma_mon' => '091701', 'ky_thu' => 1, 'loai_mon' => 'BAT_BUOC'],
                    ['ma_mon' => '250101', 'ky_thu' => 1, 'loai_mon' => 'BAT_BUOC'],
                    ['ma_mon' => '362401', 'ky_thu' => 2, 'loai_mon' => 'BAT_BUOC'],
                    ['ma_mon' => '368802', 'ky_thu' => 3, 'loai_mon' => 'BAT_BUOC'],
                ],
            ],
            'QLDA' => [
                'khoa_hoc' => ['K69', 'K70'],
                'so_nam' => 4.0,
                'so_ky' => 8,
                'mon_mau' => [
                    ['ma_mon' => '091701', 'ky_thu' => 1, 'loai_mon' => 'BAT_BUOC'],
                    ['ma_mon' => '362401', 'ky_thu' => 2, 'loai_mon' => 'BAT_BUOC'],
                    ['ma_mon' => '368802', 'ky_thu' => 2, 'loai_mon' => 'TU_CHON'],
                ],
            ],
        ];

        $nganhs = Nganh::query()
            ->whereIn('ma_nganh', array_keys($cauHinh))
            ->get(['id', 'ma_nganh', 'ten_nganh', 'mo_ta']);

        foreach ($nganhs as $nganh) {
            $cfg = $cauHinh[$nganh->ma_nganh];

            foreach ($cfg['khoa_hoc'] as $khoaHoc) {
                $ct = ChuongTrinhDaoTao::query()->updateOrCreate(
                    ['ma_ctdt' => sprintf('CT-%s-%s', $nganh->ma_nganh, $khoaHoc)],
                    [
                        'nganh_id' => $nganh->id,
                        'khoa_hoc' => $khoaHoc,
                        'ten' => sprintf('%s — Khóa %s', $nganh->ten_nganh, $khoaHoc),
                        'so_nam' => $cfg['so_nam'],
                        'so_ky' => $cfg['so_ky'],
                        'mo_ta' => $nganh->mo_ta,
                        'trang_thai' => true,
                    ],
                );

                foreach ($cfg['mon_mau'] as $mon) {
                    $monId = $monIdTheoMa[$mon['ma_mon']] ?? null;
                    if ($monId === null) {
                        continue;
                    }

                    ChuongTrinhMon::query()->updateOrCreate(
                        ['chuong_trinh_id' => $ct->id, 'mon_hoc_id' => $monId],
                        [
                            'ky_thu' => $mon['ky_thu'],
                            'bat_buoc' => $mon['loai_mon'] !== 'TU_CHON',
                            'loai_mon' => $mon['loai_mon'],
                        ],
                    );
                }
            }
        }
    }

    /**
     * Đồng bộ cấu hình năm/kỳ và danh sách môn cho CTĐT đã tồn tại.
     *
     * @param  array<string, int>  $monIdTheoMa
     * @param  array<string, array{ma_nganh: string, ten_nganh: string, viet_tat: string, so_nam: float, so_ky: int, mo_ta: string}>  $metaTheoMaNganh
     */
    private function dongBoChuongTrinhHienCo(array $monIdTheoMa, array $metaTheoMaNganh): void
    {
        $chuongTrinhs = ChuongTrinhDaoTao::query()
            ->with('nganh:id,ma_nganh')
            ->get(['id', 'nganh_id']);

        foreach ($chuongTrinhs as $ct) {
            $maNganh = $ct->nganh?->ma_nganh;
            if ($maNganh === null || ! isset($metaTheoMaNganh[$maNganh])) {
                continue;
            }

            $meta = $metaTheoMaNganh[$maNganh];
            ChuongTrinhDaoTao::query()
                ->where('id', $ct->id)
                ->update([
                    'so_nam' => $meta['so_nam'],
                    'so_ky' => $meta['so_ky'],
                    'updated_at' => now(),
                ]);

            foreach (HuceK71ChuongTrinhData::chuongTrinhTheoNganh($maNganh) as $dong) {
                $monId = $monIdTheoMa[$dong['ma_mon']] ?? null;
                if ($monId === null) {
                    continue;
                }

                ChuongTrinhMon::query()->updateOrCreate(
                    [
                        'chuong_trinh_id' => $ct->id,
                        'mon_hoc_id' => $monId,
                    ],
                    [
                        'ky_thu' => $dong['ky_thu'],
                        'bat_buoc' => $dong['bat_buoc'],
                        'loai_mon' => $dong['loai_mon'],
                        'nhom_tu_chon' => $dong['nhom_tu_chon'],
                        'to_hop_tu_chon' => $dong['to_hop_tu_chon'],
                    ],
                );
            }
        }
    }
}
