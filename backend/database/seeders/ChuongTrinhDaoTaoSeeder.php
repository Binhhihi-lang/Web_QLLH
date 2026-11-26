<?php

namespace Database\Seeders;

use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\MonHoc;
use App\Models\Nganh;
use Illuminate\Database\Seeder;

/**
 * Chương trình đào tạo mẫu: mỗi ngành × mỗi khóa đang áp dụng có một chương trình
 * chuẩn 4 năm (8 học kỳ), gồm đủ 30 môn của khoa CNTT chia theo kỳ thứ 1–8.
 *
 * Chạy SAU `DanhMucSeeder` (cần ngành + môn có sẵn).
 *
 * Chia kỳ: 28 môn đầu rải đều Kỳ 1–7 (4 môn/kỳ); Kỳ 8 (kỳ cuối) gồm 2 môn
 * Thực tập tốt nghiệp (`MH029`) và Đồ án tốt nghiệp (`MH030`).
 */
class ChuongTrinhDaoTaoSeeder extends Seeder
{
    public function run(): void
    {
        $monIds = MonHoc::query()->orderBy('id')->pluck('id')->all();

        if (ChuongTrinhDaoTao::query()->exists()) {
            $this->dongBoChuongTrinhHienCo($monIds);

            return;
        }

        $nganh = Nganh::query()->orderBy('id')->get(['id', 'ma_nganh', 'ten_nganh']);

        if ($nganh->isEmpty() || $monIds === []) {
            return;
        }

        // Khóa đang áp dụng — trùng `lop_hanh_chinh.khoa_hoc`.
        $khoaHocs = ['K63', 'K64', 'K65', 'K66', 'K67'];

        $bayGio = now();
        $rowsCt = [];
        $rowsMon = [];

        foreach ($nganh as $n) {
            foreach ($khoaHocs as $khoa) {
                $rowsCt[] = [
                    'ma_ctdt' => sprintf('CT-%s-%s', $n->ma_nganh, $khoa),
                    'nganh_id' => $n->id,
                    'khoa_hoc' => $khoa,
                    'ten' => sprintf('%s — Khóa %s', $n->ten_nganh, $khoa),
                    'so_nam' => 4.0,
                    'so_ky' => 8,
                    'mo_ta' => null,
                    'trang_thai' => true,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        ChuongTrinhDaoTao::query()->insert($rowsCt);

        // Sinh môn cho từng chương trình vừa tạo theo chuẩn 8 kỳ.
        $chuongTrinhs = ChuongTrinhDaoTao::query()->orderBy('id')->get(['id']);

        foreach ($chuongTrinhs as $ct) {
            foreach ($monIds as $viTri => $monId) {
                [$kyThu, $batBuoc] = $this->phanBoMonTheoKy($viTri);

                $rowsMon[] = [
                    'chuong_trinh_id' => $ct->id,
                    'mon_hoc_id' => $monId,
                    'ky_thu' => $kyThu,
                    'bat_buoc' => $batBuoc,
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }
        }

        foreach (array_chunk($rowsMon, 500) as $chunk) {
            ChuongTrinhMon::query()->insert($chunk);
        }
    }

    /**
     * Đồng bộ cấu hình 4 năm / 8 kỳ và phân bổ lại kỳ 1–8 cho dữ liệu hiện có.
     *
     * @param  array<int, int>  $monIds
     */
    private function dongBoChuongTrinhHienCo(array $monIds): void
    {
        if ($monIds === []) {
            return;
        }

        ChuongTrinhDaoTao::query()->update([
            'so_nam' => 4.0,
            'so_ky' => 8,
            'updated_at' => now(),
        ]);

        foreach ($monIds as $viTri => $monId) {
            [$kyThu, $batBuoc] = $this->phanBoMonTheoKy($viTri);

            ChuongTrinhMon::query()
                ->where('mon_hoc_id', $monId)
                ->update([
                    'ky_thu' => $kyThu,
                    'bat_buoc' => $batBuoc,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * @return array{0: int, 1: bool}
     */
    private function phanBoMonTheoKy(int $viTri): array
    {
        // Kỳ 8 (kỳ cuối): 2 môn Thực tập tốt nghiệp và Đồ án tốt nghiệp (bắt buộc).
        if ($viTri >= 28) {
            return [8, true];
        }

        // Kỳ 1–7: mỗi kỳ 4 môn; 4 môn kỳ 7 đánh dấu tự chọn định hướng.
        return [intdiv($viTri, 4) + 1, $viTri < 24];
    }
}
