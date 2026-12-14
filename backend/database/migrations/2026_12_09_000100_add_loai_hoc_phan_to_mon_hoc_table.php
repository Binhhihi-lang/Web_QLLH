<?php

use App\Models\MonHoc;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->string('loai_hoc_phan', 20)
                ->default(MonHoc::LY_THUYET)
                ->after('so_tiet_thuc_hanh');
        });

        DB::table('mon_hoc')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $tenLower = mb_strtolower((string) $row->ten_mon, 'UTF-8');
                $lyThuyet = (int) ($row->so_tiet_ly_thuyet ?? 0);
                $thucHanh = (int) ($row->so_tiet_thuc_hanh ?? 0);

                $loai = match (true) {
                    str_contains($tenLower, 'thực tập tốt nghiệp') => MonHoc::THUC_TAP,
                    $lyThuyet === 0 && str_contains($tenLower, 'đồ án') => MonHoc::DO_AN,
                    $lyThuyet === 0 && $thucHanh > 0 => MonHoc::THUC_HANH,
                    default => MonHoc::LY_THUYET,
                };

                if ($loai !== MonHoc::LY_THUYET) {
                    DB::table('mon_hoc')
                        ->where('id', $row->id)
                        ->update(['loai_hoc_phan' => $loai]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->dropColumn('loai_hoc_phan');
        });
    }
};
