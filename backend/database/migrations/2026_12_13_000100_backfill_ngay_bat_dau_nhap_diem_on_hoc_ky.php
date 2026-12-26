<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cacHocKy = DB::table('hoc_ky')
            ->whereNull('ngay_bat_dau_nhap_diem')
            ->get(['id', 'ngay_bat_dau', 'ngay_ket_thuc']);

        foreach ($cacHocKy as $hocKy) {
            $ngayMacDinh = Carbon::parse($hocKy->ngay_ket_thuc)->subDays(30);
            $ngayBatDau = Carbon::parse($hocKy->ngay_bat_dau);
            $ngayNhapDiem = $ngayMacDinh->lt($ngayBatDau) ? $ngayBatDau : $ngayMacDinh;
            DB::table('hoc_ky')
                ->where('id', $hocKy->id)
                ->update(['ngay_bat_dau_nhap_diem' => $ngayNhapDiem->toDateString()]);
        }
    }

    public function down(): void
    {
        // Data backfill an toàn — không xóa ngày đã cập nhật khi rollback.
    }
};
