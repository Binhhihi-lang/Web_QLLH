<?php

namespace Database\Seeders;

use App\Models\ChuongTrinhDaoTao;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\User;
use Database\Seeders\Data\HuceK71ChuongTrinhData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->donSachDuLieuCuNeuCan();

        $this->call([
            CauHinhSeeder::class,
            UserSeeder::class,
            MenuSeeder::class,
            TietHocSeeder::class,
            // Phải chạy trước DanhMucSeeder/GiangVienSeeder: hai seeder đó gắn
            // khoa_id/nganh_id nên cần danh mục có sẵn.
            KhoaNganhSeeder::class,
            DanhMucSeeder::class,
            // Chạy sau DanhMucSeeder (cần ngành + môn), trước LopHocPhanSeeder
            // (mở lớp theo chương trình cần biết môn nào của khóa nào).
            ChuongTrinhDaoTaoSeeder::class,
            GiangVienSeeder::class,
            SinhVienSeeder::class,
            // Chạy sau GiangVienSeeder/SinhVienSeeder để đồng bộ đầy đủ tài khoản vào user_role.
            RbacSeeder::class,
            LopHocPhanSeeder::class,
            BuoiHocSeeder::class,
            LichThiSeeder::class,
            DangKyHocPhanSeeder::class,
            DiemDanhSeeder::class,
            DiemSeeder::class,
            // Chạy sau DiemSeeder: cần điểm kỳ đã đóng mới biết ai chưa đạt.
            HocLaiSeeder::class,
            NhatKySeeder::class,
        ]);
    }

    /**
     * Nếu DB còn dữ liệu cũ (ngành/môn/lớp HC/CTĐT không thuộc bộ chuẩn K71 HUCE)
     * thì dọn sạch toàn bộ dữ liệu học vụ bị trộn trước khi nạp lại chuẩn mới.
     */
    private function donSachDuLieuCuNeuCan(): void
    {
        $maNganhChuan = array_column(HuceK71ChuongTrinhData::nganh(), 'ma_nganh');
        $maMonChuan = array_column(HuceK71ChuongTrinhData::danhMucMonHoc(), 'ma_mon');
        $maLopChuan = [];
        $maCtdtChuan = [];
        foreach (HuceK71ChuongTrinhData::nganh() as $nganh) {
            foreach ([66, 67, 68, 69, 70, 71] as $khoaSo) {
                foreach ([1, 2, 3] as $soLop) {
                    $maLopChuan[] = sprintf('%d%s%d', $khoaSo, $nganh['viet_tat'], $soLop);
                }
                $maCtdtChuan[] = sprintf('CT-%s-K%d', $nganh['ma_nganh'], $khoaSo);
            }
        }

        $coDuLieuCu = Khoa::withTrashed()->where('ma_khoa', '!=', 'CNTT')->exists()
            || Nganh::withTrashed()->whereNotIn('ma_nganh', $maNganhChuan)->exists()
            || MonHoc::withTrashed()->whereNotIn('ma_mon', $maMonChuan)->exists()
            // Danh sách lớp không khớp bộ chuẩn (thừa/thiếu mã) cũng là dữ liệu cũ.
            || LopHanhChinh::withTrashed()->where(function ($q) use ($maLopChuan) {
                $q->whereNull('nganh_id')->orWhereNotIn('ma_lop', $maLopChuan);
            })->exists()
            || LopHanhChinh::withTrashed()->count() !== count($maLopChuan)
            || ChuongTrinhDaoTao::withTrashed()->whereNotIn('ma_ctdt', $maCtdtChuan)->exists();

        if (! $coDuLieuCu) {
            return;
        }

        Schema::disableForeignKeyConstraints();
        try {
            foreach ([
                'notifications',
                'lich_su_diem',
                'diem',
                'diem_danh',
                'dang_ky_hoc_phan',
                'lich_thi',
                'buoi_hoc',
                'lop_hoc_phan',
                'chuong_trinh_mon',
                'chuong_trinh_dao_tao',
                'sinh_vien',
                'giang_vien',
                'lop_hanh_chinh',
                'mon_hoc',
                'nganh',
                'khoa',
            ] as $bang) {
                if (Schema::hasTable($bang)) {
                    DB::table($bang)->delete();
                }
            }

            // Dọn các tài khoản SV/GV cũ (giữ admin & demo để UserSeeder cập nhật sạch).
            DB::table('users')
                ->whereIn('vai_tro', [User::SINH_VIEN, User::GIANG_VIEN])
                ->whereNotIn('email', ['sinhvien@example.com', 'giangvien@example.com'])
                ->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
