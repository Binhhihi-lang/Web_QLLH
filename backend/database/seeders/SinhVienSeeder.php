<?php

namespace Database\Seeders;

use App\Models\LopHanhChinh;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SinhVienSeeder extends Seeder
{
    /** Số sinh viên mỗi lớp hành chính. Một khóa = 18 lớp × 50 = 900; sáu khóa = 5.400. */
    private const SO_LUONG_MOI_LOP = 50;

    public function run(): void
    {
        if (SinhVien::query()->exists()) {
            $this->dongBoNgaySinhTheoKhoa();

            return;
        }

        $ho = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Vũ', 'Đặng', 'Bùi', 'Đỗ', 'Ngô', 'Dương', 'Lý'];
        $dem = ['Văn', 'Thị', 'Minh', 'Quang', 'Hữu', 'Thanh', 'Ngọc', 'Đức', 'Thu', 'Anh', 'Gia', 'Khánh'];
        $ten = ['An', 'Bảo', 'Chi', 'Dũng', 'Giang', 'Hà', 'Hân', 'Huy', 'Khoa', 'Lan', 'Linh', 'Long', 'Mai', 'Nam', 'Nga', 'Phúc', 'Quân', 'Sơn', 'Trang', 'Tú', 'Vy', 'Yến'];

        // Trải đều toàn bộ lớp hành chính: mỗi lớp đúng `SO_LUONG_MOI_LOP` sinh viên.
        $lops = LopHanhChinh::query()->orderBy('id')->get(['id', 'nam_nhap_hoc']);
        $lopCuaChiSo = fn (int $i): LopHanhChinh => $lops[intdiv($i - 1, self::SO_LUONG_MOI_LOP) % max(1, $lops->count())];

        $matKhauChung = Hash::make('password');
        $bayGio = now();

        $users = [];
        $sinhViens = [];

        for ($i = 1; $i <= $lops->count() * self::SO_LUONG_MOI_LOP; $i++) {
            $hoTen = $ho[($i - 1) % 12].' '.$dem[intdiv($i - 1, 12) % 12].' '.$ten[($i * 7) % 22];
            $maSv = sprintf('SV%06d', $i);
            $email = sprintf('sv%04d@example.com', $i);
            $lop = $lopCuaChiSo($i);
            // Chuẩn tuổi vào đại học 18 tuổi: K68 nhập học 2023 → sinh năm 2005.
            $namSinh = ($lop->nam_nhap_hoc ?? 2023) - 18;

            $users[] = [
                'name' => $hoTen,
                'email' => $email,
                'vai_tro' => User::SINH_VIEN,
                'trang_thai' => true,
                'must_change_password' => false,
                'password' => $matKhauChung,
                'remember_token' => Str::random(10),
                'email_verified_at' => $bayGio,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];

            $sinhViens[] = [
                'ma_sv' => $maSv,
                'ho_ten' => $hoTen,
                'ngay_sinh' => sprintf('%04d-%02d-%02d', $namSinh, 1 + ($i % 12), 1 + ($i % 28)),
                'gioi_tinh' => $i % 2 === 0,
                'email' => $email,
                'so_dien_thoai' => '09'.str_pad((string) (20000000 + $i), 8, '0', STR_PAD_LEFT),
                'dia_chi' => 'TP. Hồ Chí Minh',
                'lop_hanh_chinh_id' => $lop->id,
                'trang_thai' => true,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
        }

        // Tài khoản sinh viên demo đã có trong UserSeeder — chỉ gắn hồ sơ.
        $demoUser = User::query()->where('email', 'sinhvien@example.com')->firstOrFail();

        // Chia lô: 5.400 dòng × 10 cột vượt giới hạn biến của SQLite (~999) và làm phình
        // một câu INSERT quá lớn trên MySQL.
        foreach (array_chunk($users, 100) as $lo) {
            User::query()->insert($lo);
        }

        $idTheoEmail = User::query()
            ->whereIn('email', array_column($sinhViens, 'email'))
            ->pluck('id', 'email');

        foreach ($sinhViens as &$sv) {
            $sv['user_id'] = $idTheoEmail[$sv['email']];
        }
        unset($sv);

        // SV000000 thuộc 69PM1 (K69, nhập học 2024 → sinh năm 2006, Kỳ 6 ở 2026-2) để có sẵn các môn mở đăng ký;
        // sinh viên lớp 66PM1 (K66, nhập học 2021) đã ra trường (hết lộ trình).
        $lopDemo = LopHanhChinh::query()->where('ma_lop', '69PM1')->first(['id', 'nam_nhap_hoc']) ?? $lops[0];
        $namSinhDemo = ($lopDemo->nam_nhap_hoc ?? 2024) - 18;

        $sinhViens[] = [
            'ma_sv' => 'SV000000',
            'ho_ten' => 'Trần Thị Sinh',
            'ngay_sinh' => sprintf('%04d-05-05', $namSinhDemo),
            'gioi_tinh' => false,
            'email' => 'sinhvien@example.com',
            'so_dien_thoai' => '0911111111',
            'dia_chi' => 'TP. Hồ Chí Minh',
            'lop_hanh_chinh_id' => $lopDemo->id,
            'user_id' => $demoUser->id,
            'trang_thai' => true,
            'created_at' => $bayGio,
            'updated_at' => $bayGio,
        ];

        foreach (array_chunk($sinhViens, 100) as $lo) {
            SinhVien::query()->insert($lo);
        }
    }

    /**
     * Đồng bộ lại năm sinh theo khóa (nam_nhap_hoc - 18, VD: K68 nhập học 2023 → sinh năm 2005)
     * khi chạy lại db:seed trên database đã có sẵn sinh viên.
     */
    private function dongBoNgaySinhTheoKhoa(): void
    {
        $namTheoLop = LopHanhChinh::query()->pluck('nam_nhap_hoc', 'id');

        SinhVien::query()
            ->select(['id', 'lop_hanh_chinh_id', 'ngay_sinh'])
            ->chunkById(200, function ($sinhViens) use ($namTheoLop): void {
                foreach ($sinhViens as $sv) {
                    $namNhapHoc = $namTheoLop[$sv->lop_hanh_chinh_id] ?? null;
                    if (! is_numeric($namNhapHoc) || $sv->ngay_sinh === null) {
                        continue;
                    }

                    $namSinhDung = (int) $namNhapHoc - 18;
                    $ngayHienTai = $sv->ngay_sinh->format('Y-m-d');
                    if ((int) substr($ngayHienTai, 0, 4) === $namSinhDung) {
                        continue;
                    }

                    $sv->forceFill([
                        'ngay_sinh' => sprintf('%04d-%s', $namSinhDung, substr($ngayHienTai, 5)),
                    ])->save();
                }
            });
    }
}
