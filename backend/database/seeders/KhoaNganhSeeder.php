<?php

namespace Database\Seeders;

use App\Models\Khoa;
use App\Models\Nganh;
use Database\Seeders\Data\HuceK71ChuongTrinhData;
use Illuminate\Database\Seeder;

/**
 * Danh mục Khoa / Ngành chuẩn theo khung đào tạo Khóa K71 Khoa CNTT — HUCE.
 *
 * `updateOrCreate` theo mã nên chạy lại chỉ cập nhật tên/trạng thái, không nhân bản.
 */
class KhoaNganhSeeder extends Seeder
{
    private const KHOA = [
        'ma_khoa' => 'CNTT',
        'ten_khoa' => 'Công nghệ thông tin',
        'mo_ta' => 'Khoa Công nghệ thông tin — 6 ngành/chuyên sâu chuẩn khung K71 HUCE.',
    ];

    public function run(): void
    {
        $khoa = Khoa::query()->updateOrCreate(
            ['ma_khoa' => self::KHOA['ma_khoa']],
            [
                'ten_khoa' => self::KHOA['ten_khoa'],
                'mo_ta' => self::KHOA['mo_ta'],
                'trang_thai' => true,
            ],
        );

        foreach (HuceK71ChuongTrinhData::nganh() as $nganh) {
            Nganh::query()->updateOrCreate(
                ['ma_nganh' => $nganh['ma_nganh']],
                [
                    'khoa_id' => $khoa->id,
                    'ten_nganh' => $nganh['ten_nganh'],
                    'mo_ta' => $nganh['mo_ta'],
                    'trang_thai' => true,
                ],
            );
        }
    }
}
