<?php

namespace Database\Seeders;

use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\PhongHoc;
use Database\Seeders\Data\HuceK71ChuongTrinhData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DanhMucSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLopHanhChinh();
        $this->seedMonHoc();
        $this->seedHocKy();
        $this->seedPhongHoc();
    }

    private function seedLopHanhChinh(): void
    {
        if (LopHanhChinh::query()->exists()) {
            return;
        }

        // Mỗi khóa × mỗi ngành có 3 lớp hành chính, đánh số 1..3. Một khóa = 6 ngành × 3 lớp
        // = 18 lớp; sáu khóa = 108 lớp. K66 (nhập học 2021) đã ra trường ở kỳ 2026-2;
        // K67..K71 đang học/làm đồ án.
        $nganhs = HuceK71ChuongTrinhData::nganh();
        $idTheoMa = Nganh::query()->pluck('id', 'ma_nganh');
        $khoaSos = [66, 67, 68, 69, 70, 71];
        $bayGio = now();
        $rows = [];

        foreach ($khoaSos as $khoaSo) {
            $khoaHoc = 'K'.$khoaSo;
            $namNhapHoc = 1955 + $khoaSo;

            foreach ($nganhs as $nganh) {
                $maNganh = $nganh['ma_nganh'];

                for ($soLop = 1; $soLop <= 3; $soLop++) {
                    $ma = sprintf('%d%s%d', $khoaSo, $nganh['viet_tat'], $soLop);
                    $rows[] = [
                        'ma_lop' => $ma,
                        'ten_lop' => 'Lớp '.$ma,
                        'khoa_hoc' => $khoaHoc,
                        'nganh_id' => $idTheoMa[$maNganh] ?? null,
                        'nam_nhap_hoc' => $namNhapHoc,
                        'mo_ta' => null,
                        'trang_thai' => true,
                        'created_at' => $bayGio,
                        'updated_at' => $bayGio,
                    ];
                }
            }
        }

        LopHanhChinh::query()->insert($rows);
    }

    private function seedMonHoc(): void
    {
        $khoaId = Khoa::query()->where('ma_khoa', 'CNTT')->value('id');
        $danhMuc = HuceK71ChuongTrinhData::danhMucMonHoc();

        if (MonHoc::query()->exists()) {
            $this->dongBoMonHoc($danhMuc, $khoaId);

            return;
        }

        $bayGio = now();
        $rows = [];
        foreach ($danhMuc as $mon) {
            $rows[] = [
                'ma_mon' => $mon['ma_mon'],
                'khoa_id' => $khoaId,
                'ten_mon' => $mon['ten_mon'],
                'so_tin_chi' => $mon['so_tin_chi'],
                'so_tiet_ly_thuyet' => $mon['so_tiet_ly_thuyet'],
                'so_tiet_thuc_hanh' => $mon['so_tiet_thuc_hanh'],
                'loai_hoc_phan' => MonHoc::suyRaLoaiHocPhan(
                    $mon['ten_mon'],
                    (int) $mon['so_tiet_ly_thuyet'],
                    (int) $mon['so_tiet_thuc_hanh'],
                ),
                'mo_ta' => null,
                'trang_thai' => true,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            MonHoc::query()->insert($chunk);
        }
    }

    /**
     * Đồng bộ danh mục học phần K71 HUCE (tín chỉ, tiết LT/TH, khoa) theo mã môn.
     *
     * @param  list<array{ma_mon: string, ten_mon: string, so_tin_chi: int, so_tiet_ly_thuyet: int, so_tiet_thuc_hanh: int}>  $danhMuc
     */
    private function dongBoMonHoc(array $danhMuc, mixed $khoaId): void
    {
        foreach ($danhMuc as $mon) {
            MonHoc::query()->updateOrCreate(
                ['ma_mon' => $mon['ma_mon']],
                [
                    'ten_mon' => $mon['ten_mon'],
                    'so_tin_chi' => $mon['so_tin_chi'],
                    'so_tiet_ly_thuyet' => $mon['so_tiet_ly_thuyet'],
                    'so_tiet_thuc_hanh' => $mon['so_tiet_thuc_hanh'],
                    'loai_hoc_phan' => MonHoc::suyRaLoaiHocPhan(
                        $mon['ten_mon'],
                        (int) $mon['so_tiet_ly_thuyet'],
                        (int) $mon['so_tiet_thuc_hanh'],
                    ),
                    'khoa_id' => $khoaId,
                    'trang_thai' => true,
                ],
            );
        }
    }

    private function seedHocKy(): void
    {
        $cacHocKy = [
            [
                'ma_hoc_ky' => '2021-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2021-2022',
                'nam_hoc' => '2021-2022',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2021-09-06',
                'ngay_ket_thuc' => '2022-01-15',
                'mo_dang_ky_luc' => '2021-08-15 08:00:00',
                'dong_dang_ky_luc' => '2021-09-04 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2021-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2021-2022',
                'nam_hoc' => '2021-2022',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2022-02-07',
                'ngay_ket_thuc' => '2022-06-18',
                'mo_dang_ky_luc' => '2022-01-18 08:00:00',
                'dong_dang_ky_luc' => '2022-02-05 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2022-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2022-2023',
                'nam_hoc' => '2022-2023',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2022-09-05',
                'ngay_ket_thuc' => '2023-01-14',
                'mo_dang_ky_luc' => '2022-08-15 08:00:00',
                'dong_dang_ky_luc' => '2022-09-03 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2022-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2022-2023',
                'nam_hoc' => '2022-2023',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2023-02-06',
                'ngay_ket_thuc' => '2023-06-17',
                'mo_dang_ky_luc' => '2023-01-16 08:00:00',
                'dong_dang_ky_luc' => '2023-02-04 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2023-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2023-2024',
                'nam_hoc' => '2023-2024',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2023-09-04',
                'ngay_ket_thuc' => '2024-01-13',
                'mo_dang_ky_luc' => '2023-08-14 08:00:00',
                'dong_dang_ky_luc' => '2023-09-02 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2023-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2023-2024',
                'nam_hoc' => '2023-2024',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2024-01-29',
                'ngay_ket_thuc' => '2024-06-08',
                'mo_dang_ky_luc' => '2024-01-15 08:00:00',
                'dong_dang_ky_luc' => '2024-01-27 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2024-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2024-2025',
                'nam_hoc' => '2024-2025',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2024-09-09',
                'ngay_ket_thuc' => '2025-01-18',
                'mo_dang_ky_luc' => '2024-08-12 08:00:00',
                'dong_dang_ky_luc' => '2024-09-07 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2024-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2024-2025',
                'nam_hoc' => '2024-2025',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2025-02-10',
                'ngay_ket_thuc' => '2025-06-14',
                'mo_dang_ky_luc' => '2025-01-20 08:00:00',
                'dong_dang_ky_luc' => '2025-02-08 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2025-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2025-2026',
                'nam_hoc' => '2025-2026',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2025-09-08',
                'ngay_ket_thuc' => '2026-01-17',
                'mo_dang_ky_luc' => '2025-08-11 08:00:00',
                'dong_dang_ky_luc' => '2025-09-06 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2025-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2025-2026',
                'nam_hoc' => '2025-2026',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2026-01-26',
                'ngay_ket_thuc' => '2026-05-30',
                'mo_dang_ky_luc' => '2026-01-19 08:00:00',
                'dong_dang_ky_luc' => '2026-01-24 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2025-3',
                'ten_hoc_ky' => 'Học kỳ 3 năm học 2025-2026',
                'nam_hoc' => '2025-2026',
                'ky_thu' => 3,
                'ngay_bat_dau' => '2026-06-08',
                'ngay_ket_thuc' => '2026-08-01',
                'mo_dang_ky_luc' => '2026-06-01 08:00:00',
                'dong_dang_ky_luc' => '2026-06-06 17:00:00',
                'trang_thai' => HocKy::CLOSED,
            ],
            [
                'ma_hoc_ky' => '2026-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2026-2027',
                'nam_hoc' => '2026-2027',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2026-08-17',
                'ngay_ket_thuc' => '2026-12-04',
                'mo_dang_ky_luc' => '2026-08-03 08:00:00',
                'dong_dang_ky_luc' => '2026-08-15 17:00:00',
                'trang_thai' => HocKy::ONGOING,
            ],
            [
                'ma_hoc_ky' => '2026-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2026-2027',
                'nam_hoc' => '2026-2027',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2027-01-11',
                'ngay_ket_thuc' => '2027-05-15',
                // Đợt đăng ký mở sẵn để demo (sau khi 2026-1 kết thúc 2026-12-04, không chồng chéo).
                'mo_dang_ky_luc' => '2026-12-06 08:00:00',
                'dong_dang_ky_luc' => '2026-12-31 17:00:00',
                'trang_thai' => HocKy::UPCOMING,
            ],
            [
                'ma_hoc_ky' => '2026-3',
                'ten_hoc_ky' => 'Học kỳ 3 năm học 2026-2027',
                'nam_hoc' => '2026-2027',
                'ky_thu' => 3,
                'ngay_bat_dau' => '2027-06-14',
                'ngay_ket_thuc' => '2027-08-08',
                'mo_dang_ky_luc' => '2027-05-20 08:00:00',
                'dong_dang_ky_luc' => '2027-06-05 17:00:00',
                'trang_thai' => HocKy::UPCOMING,
            ],
        ];

        $cacHocKy = array_map(function (array $hk): array {
            $hk['ngay_bat_dau_nhap_diem'] ??= Carbon::parse($hk['ngay_ket_thuc'])->subDays(30)->toDateString();

            return $hk;
        }, $cacHocKy);

        $bayGio = now();

        if (! HocKy::query()->exists()) {
            $rows = array_map(fn (array $hk) => $hk + ['created_at' => $bayGio, 'updated_at' => $bayGio], $cacHocKy);
            HocKy::query()->insert($rows);

            return;
        }

        foreach ($cacHocKy as $hk) {
            HocKy::query()->updateOrCreate(
                ['ma_hoc_ky' => $hk['ma_hoc_ky']],
                $hk,
            );
        }
    }

    private function seedPhongHoc(): void
    {
        if (PhongHoc::query()->exists()) {
            return;
        }

        $rows = [];
        $toa = ['A', 'B', 'C'];
        $so = 1;

        foreach ($toa as $t) {
            for ($tang = 1; $tang <= 4; $tang++) {
                for ($phong = 1; $phong <= 2; $phong++, $so++) {
                    $ma = sprintf('%s%d%02d', $t, $tang, $phong);
                    $rows[] = [
                        'ma_phong' => $ma,
                        'ten_phong' => 'Phòng '.$ma,
                        'suc_chua' => $tang === 1 ? 100 : 50,
                        'trang_thai' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        // 24 phòng ở trên, thêm 1 hội trường cho đủ 25.
        $rows[] = [
            'ma_phong' => 'HT01',
            'ten_phong' => 'Hội trường A',
            'suc_chua' => 200,
            'trang_thai' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        PhongHoc::query()->insert($rows);
    }
}
