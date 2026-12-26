<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chuong_trinh_mon', function (Blueprint $table) {
            $table->string('loai_mon', 20)->default('BAT_BUOC')->after('bat_buoc');
        });

        DB::table('chuong_trinh_mon')
            ->where('bat_buoc', false)
            ->update(['loai_mon' => 'TU_CHON']);
    }

    public function down(): void
    {
        Schema::table('chuong_trinh_mon', function (Blueprint $table) {
            $table->dropColumn('loai_mon');
        });
    }
};
