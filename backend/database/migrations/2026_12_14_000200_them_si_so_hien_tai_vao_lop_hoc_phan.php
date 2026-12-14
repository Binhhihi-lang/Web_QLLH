<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->unsignedSmallInteger('si_so_hien_tai')
                ->default(0)
                ->after('si_so_toi_da');

            $table->index(['hoc_ky_id', 'trang_thai', 'si_so_hien_tai'], 'idx_lhp_hk_tt_siso');
        });

        // Đồng bộ lại sĩ số hiện tại từ dữ liệu đăng ký ACTIVE có sẵn (tương thích MySQL & SQLite).
        DB::statement("
            UPDATE lop_hoc_phan
            SET si_so_hien_tai = (
                SELECT COUNT(*)
                FROM dang_ky_hoc_phan
                WHERE dang_ky_hoc_phan.lop_hoc_phan_id = lop_hoc_phan.id
                  AND dang_ky_hoc_phan.trang_thai = 'ACTIVE'
            )
        ");
    }

    public function down(): void
    {
        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->dropIndex('idx_lhp_hk_tt_siso');
            $table->dropColumn('si_so_hien_tai');
        });
    }
};
