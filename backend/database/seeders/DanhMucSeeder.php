<?php

namespace Database\Seeders;

use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\PhongHoc;
use Illuminate\Database\Seeder;

class DanhMucSeeder extends Seeder
{
    /**
     * Viết tắt ngành dùng trong mã lớp: KTPM → PM, ATTT → ATTT...
     *
     * Không thêm cột `viet_tat` vào bảng `nganh` chỉ để phục vụ seeder —
     * đây là quy ước hiển thị, giữ trong code. Nếu sau này ADMIN cần tự
     * cấu hình thì mới đáng thêm cột.
     *
     * @var array<string, string>
     */
    private const VIET_TAT_NGANH = [
        'KTPM' => 'PM',
        'HTTT' => 'HTTT',
        'KHMT' => 'KHMT',
        'MTTT' => 'MTTT',
        'ATTT' => 'ATTT',
    ];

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

        // Dùng mã ngành thật để mã lớp và ngành khớp nhau; trước đây danh sách này
        // có cả 'CNTT' — vốn là khoa chứ không phải ngành (ADR-020).
        $nganh = ['KTPM', 'HTTT', 'KHMT', 'MTTT', 'ATTT'];
        $idTheoMa = Nganh::query()->pluck('id', 'ma_nganh');
        $rows = [];

        // Đếm số lớp đã sinh cho mỗi cặp (ngành, khóa) để đánh số 1, 2, 3...
        $demTheoKhoaNganh = [];

        for ($i = 1; $i <= 20; $i++) {
            $khoaSo = 63 + intdiv($i, 5);
            $khoaHoc = 'K'.$khoaSo;
            $nganhCuaLop = $nganh[($i - 1) % count($nganh)];

            // Mã lớp hành chính: <2 số cuối khóa><viết tắt ngành><số thứ tự>
            // trong cùng (khóa, ngành) — vd 68PM2 = khóa 68, Phần mềm, lớp 2.
            $vietTat = self::VIET_TAT_NGANH[$nganhCuaLop] ?? $nganhCuaLop;
            $khoaNganh = $khoaSo.'-'.$nganhCuaLop;
            $demTheoKhoaNganh[$khoaNganh] = ($demTheoKhoaNganh[$khoaNganh] ?? 0) + 1;

            $ma = sprintf('%d%s%d', $khoaSo, $vietTat, $demTheoKhoaNganh[$khoaNganh]);
            $rows[] = [
                'ma_lop' => $ma,
                'ten_lop' => 'Lớp '.$ma,
                'khoa_hoc' => $khoaHoc,
                'nganh_id' => $idTheoMa[$nganhCuaLop] ?? null,
                // K63 nhập học 2021, K64 → 2022, ...
                'nam_nhap_hoc' => 2000 + (int) substr($khoaHoc, 1) - 42,
                'mo_ta' => null,
                'trang_thai' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        LopHanhChinh::query()->insert($rows);
    }

    private function seedMonHoc(): void
    {
        $tenMon = [
            // Kỳ 1 (4 môn đại cương & nhập môn)
            'Lập trình cơ bản', 'Toán rời rạc', 'Xác suất thống kê', 'Kỹ thuật lập trình',
            // Kỳ 2 (4 môn cơ sở)
            'Lập trình hướng đối tượng', 'Cấu trúc dữ liệu và giải thuật', 'Kiến trúc máy tính', 'Kinh tế học đại cương',
            // Kỳ 3 (4 môn nền tảng)
            'Cơ sở dữ liệu', 'Hệ điều hành', 'Mạng máy tính', 'Pháp luật đại cương',
            // Kỳ 4 (4 môn cốt lõi)
            'Hệ quản trị cơ sở dữ liệu', 'Phân tích thiết kế hệ thống', 'Nhập môn công nghệ phần mềm', 'Tiếng Anh chuyên ngành',
            // Kỳ 5 (4 môn phát triển ứng dụng)
            'Lập trình web', 'Lập trình di động', 'Thiết kế giao diện người dùng', 'An toàn thông tin',
            // Kỳ 6 (4 môn chuyên sâu)
            'Kiểm thử phần mềm', 'Quản lý dự án phần mềm', 'Trí tuệ nhân tạo', 'Mật mã học',
            // Kỳ 7 (4 môn tự chọn định hướng)
            'Học máy', 'Khai phá dữ liệu', 'Điện toán đám mây', 'Đồ án chuyên ngành',
            // Kỳ 8 — kỳ cuối: Thực tập và Đồ án tốt nghiệp
            'Thực tập tốt nghiệp', 'Đồ án tốt nghiệp',
        ];

        $khoaId = Khoa::query()->where('ma_khoa', 'CNTT')->value('id');

        if (MonHoc::query()->exists()) {
            $this->dongBoMonHoc($tenMon, $khoaId);

            return;
        }

        $rows = [];
        foreach ($tenMon as $i => $ten) {
            $rows[] = [
                'ma_mon' => sprintf('MH%03d', $i + 1),
                // Toàn bộ môn trong dữ liệu mẫu thuộc khoa CNTT — đây là khoa duy nhất được seed.
                'khoa_id' => $khoaId,
                'ten_mon' => $ten,
                'so_tin_chi' => $this->soTinChiMacDinh($i),
                'mo_ta' => null,
                'trang_thai' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        MonHoc::query()->insert($rows);
    }

    /**
     * Đồng bộ tên môn và số tín chỉ cho 30 môn mẫu (`MH001`..`MH030`) trên DB sẵn có.
     *
     * @param  array<int, string>  $tenMon
     */
    private function dongBoMonHoc(array $tenMon, mixed $khoaId): void
    {
        foreach ($tenMon as $i => $ten) {
            MonHoc::query()
                ->where('ma_mon', sprintf('MH%03d', $i + 1))
                ->update([
                    'ten_mon' => $ten,
                    'so_tin_chi' => $this->soTinChiMacDinh($i),
                    'khoa_id' => $khoaId,
                    'updated_at' => now(),
                ]);
        }
    }

    private function soTinChiMacDinh(int $viTri): int
    {
        if ($viTri === 28) {
            return 4; // Thực tập tốt nghiệp
        }
        if ($viTri === 29) {
            return 6; // Đồ án tốt nghiệp
        }

        return $viTri % 5 === 0 ? 4 : ($viTri % 3 === 0 ? 2 : 3);
    }

    private function seedHocKy(): void
    {
        if (HocKy::query()->exists()) {
            return;
        }

        HocKy::query()->insert([
            [
                'ma_hoc_ky' => '2025-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2025-2026',
                'nam_hoc' => '2025-2026',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2026-01-05',
                'ngay_ket_thuc' => '2026-05-15',
                'mo_dang_ky_luc' => '2025-12-15 08:00:00',
                'dong_dang_ky_luc' => '2026-01-02 17:00:00',
                'trang_thai' => HocKy::CLOSED,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hoc_ky' => '2026-1',
                'ten_hoc_ky' => 'Học kỳ 1 năm học 2026-2027',
                'nam_hoc' => '2026-2027',
                'ky_thu' => 1,
                'ngay_bat_dau' => '2026-09-07',
                'ngay_ket_thuc' => '2027-01-16',
                'mo_dang_ky_luc' => '2026-08-10 08:00:00',
                'dong_dang_ky_luc' => '2026-09-05 17:00:00',
                'trang_thai' => HocKy::ONGOING,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hoc_ky' => '2026-2',
                'ten_hoc_ky' => 'Học kỳ 2 năm học 2026-2027',
                'nam_hoc' => '2026-2027',
                'ky_thu' => 2,
                'ngay_bat_dau' => '2027-01-25',
                'ngay_ket_thuc' => '2027-05-28',
                // Đợt đăng ký mở sẵn để demo luồng đăng ký (học kỳ vẫn UPCOMING):
                // chỉ có lớp mới nhận đăng ký thật, và chỉ trong khung này.
                'mo_dang_ky_luc' => '2026-11-01 08:00:00',
                'dong_dang_ky_luc' => '2026-12-31 17:00:00',
                'trang_thai' => HocKy::UPCOMING,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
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
