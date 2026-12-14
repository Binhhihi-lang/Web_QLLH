<?php

namespace App\Console\Commands;

use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\Role;
use App\Models\SinhVien;
use App\Models\User;
use App\Services\CacheLopHocPhanService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ChuanBiTaiDangKyCommand extends Command
{
    protected $signature = 'qllh:chuan-bi-tai-dkhp
        {--so-sv=200 : Số sinh viên giả lập}
        {--si-so=50 : Sĩ số tối đa của lớp test}
        {--output=/tmp/k6-enroll.json : Đường dẫn xuất JSON token}
        {--cleanup : Xóa toàn bộ dữ liệu stress test đã tạo}';

    protected $description = 'Chuẩn bị hoặc dọn dẹp dữ liệu và Sanctum token phục vụ stress test k6 ĐKHP.';

    public function handle(CacheLopHocPhanService $cacheLop): int
    {
        if ($this->option('cleanup')) {
            $this->donDep($cacheLop);

            return self::SUCCESS;
        }

        $this->donDep($cacheLop);

        $soSv = max(1, (int) $this->option('so-sv'));
        $siSo = max(1, (int) $this->option('si-so'));
        $output = (string) $this->option('output');

        $duLieu = DB::transaction(function () use ($soSv, $siSo): array {
            $khoa = Khoa::query()->first() ?? Khoa::query()->create([
                'ma_khoa' => 'K6KHOA',
                'ten_khoa' => 'Khoa Kiểm Thử Tải',
                'trang_thai' => true,
            ]);

            $nganh = Nganh::query()->where('khoa_id', $khoa->id)->first() ?? Nganh::query()->create([
                'khoa_id' => $khoa->id,
                'ma_nganh' => 'K6NGANH',
                'ten_nganh' => 'Ngành Kiểm Thử Tải',
                'trang_thai' => true,
            ]);

            $mon = MonHoc::query()->create([
                'khoa_id' => $khoa->id,
                'ma_mon' => 'K6STRESS',
                'ten_mon' => 'Học phần Kiểm thử chịu tải',
                'so_tin_chi' => 3,
                'so_tiet_ly_thuyet' => 30,
                'so_tiet_thuc_hanh' => 15,
                'trang_thai' => true,
            ]);

            $hocKy = HocKy::query()->create([
                'ma_hoc_ky' => 'K6-TEST-2026',
                'ten_hoc_ky' => 'Học kỳ Kiểm thử Tải 2026',
                'nam_hoc' => '2099-2100',
                'ky_thu' => 1,
                'ngay_bat_dau' => now()->subDays(10)->toDateString(),
                'ngay_ket_thuc' => now()->addMonths(3)->toDateString(),
                'mo_dang_ky_luc' => now()->subDay(),
                'dong_dang_ky_luc' => now()->addDays(2),
                'trang_thai' => HocKy::ONGOING,
            ]);

            $ctdt = ChuongTrinhDaoTao::query()->create([
                'ma_ctdt' => 'CT-K6-STRESS',
                'ten' => 'CTĐT Kiểm thử tải',
                'nganh_id' => $nganh->id,
                'khoa_hoc' => 'K99',
                'so_nam' => 4.0,
                'so_ky' => 8,
                'trang_thai' => true,
            ]);

            ChuongTrinhMon::query()->create([
                'chuong_trinh_id' => $ctdt->id,
                'mon_hoc_id' => $mon->id,
                'ky_thu' => 1,
                'bat_buoc' => true,
                'loai_mon' => ChuongTrinhMon::BAT_BUOC,
            ]);

            $lopHc = LopHanhChinh::query()->create([
                'ma_lop' => 'K6-STRESS-HC',
                'ten_lop' => 'Lớp hành chính K6',
                'nganh_id' => $nganh->id,
                'khoa_hoc' => 'K99',
                'nam_nhap_hoc' => 2099,
            ]);

            $lopHp = LopHocPhan::query()->create([
                'ma_lop_hp' => 'K6-STRESS-50',
                'mon_hoc_id' => $mon->id,
                'hoc_ky_id' => $hocKy->id,
                'giang_vien_id' => null,
                'si_so_toi_da' => $siSo,
                'si_so_hien_tai' => 0,
                'trang_thai' => LopHocPhan::OPEN,
            ]);

            $svRoleId = Role::query()->where('ma_vai_tro', Role::SINH_VIEN)->value('id');
            $matKhauHash = Hash::make('k6-stress-pass');
            $tokens = [];

            for ($i = 1; $i <= $soSv; $i++) {
                $user = User::query()->create([
                    'name' => "SV K6 {$i}",
                    'email' => "k6sv{$i}@example.test",
                    'password' => $matKhauHash,
                    'vai_tro' => User::SINH_VIEN,
                    'must_change_password' => false,
                    'trang_thai' => true,
                ]);

                if ($svRoleId !== null) {
                    DB::table('user_role')->insert([
                        'user_id' => $user->id,
                        'role_id' => $svRoleId,
                        'khoa_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                SinhVien::query()->create([
                    'user_id' => $user->id,
                    'ma_sv' => sprintf('K6SV%04d', $i),
                    'ho_ten' => "Sinh viên Kiểm thử {$i}",
                    'ngay_sinh' => '2006-01-01',
                    'gioi_tinh' => true,
                    'email' => "k6sv{$i}@example.test",
                    'lop_hanh_chinh_id' => $lopHc->id,
                    'trang_thai' => true,
                ]);

                $tokens[] = $user->createToken('k6-stress')->plainTextToken;
            }

            return [
                'hoc_ky_id' => $hocKy->id,
                'lop_hoc_phan_id' => $lopHp->id,
                'ma_lop_hp' => $lopHp->ma_lop_hp,
                'si_so_toi_da' => $siSo,
                'tokens' => $tokens,
            ];
        });

        $cacheLop->xoaCacheHocKy($duLieu['hoc_ky_id']);
        file_put_contents($output, json_encode($duLieu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Đã tạo lớp {$duLieu['ma_lop_hp']} (id={$duLieu['lop_hoc_phan_id']}, sức chứa={$siSo}) và {$soSv} token sinh viên tại {$output}.");

        return self::SUCCESS;
    }

    private function donDep(CacheLopHocPhanService $cacheLop): void
    {
        $lop = LopHocPhan::withTrashed()->where('ma_lop_hp', 'K6-STRESS-50')->first();
        if ($lop !== null) {
            DangKyHocPhan::query()->where('lop_hoc_phan_id', $lop->id)->delete();
            $lop->forceDelete();
        }

        $userIds = User::withTrashed()
            ->where('email', 'like', 'k6sv%@example.test')
            ->pluck('id')
            ->all();

        if ($userIds !== []) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $userIds)
                ->delete();
            DB::table('user_role')->whereIn('user_id', $userIds)->delete();
            SinhVien::withTrashed()->whereIn('user_id', $userIds)->forceDelete();
            User::withTrashed()->whereIn('id', $userIds)->forceDelete();
        }

        LopHanhChinh::withTrashed()->where('ma_lop', 'K6-STRESS-HC')->forceDelete();
        $ctdt = ChuongTrinhDaoTao::withTrashed()->where('ma_ctdt', 'CT-K6-STRESS')->first();
        if ($ctdt !== null) {
            ChuongTrinhMon::query()->where('chuong_trinh_id', $ctdt->id)->delete();
            $ctdt->forceDelete();
        }
        MonHoc::withTrashed()->where('ma_mon', 'K6STRESS')->forceDelete();
        $hocKy = HocKy::withTrashed()->where('ma_hoc_ky', 'K6-TEST-2026')->first();
        if ($hocKy !== null) {
            $cacheLop->xoaCacheHocKy($hocKy->id);
            $hocKy->forceDelete();
        }

        $this->info('Đã dọn sạch dữ liệu stress test k6.');
    }
}
