<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nhóm tự chọn hai cấp để tính đúng "tổng tín chỉ tối thiểu để tốt nghiệp":
 *
 * - `nhom_tu_chon`  — cụm chọn (một điểm chọn độc lập). CNDPT có 2 cụm (HK5, HK6).
 * - `to_hop_tu_chon` — phương án trong cụm. Mỗi cụm sinh viên chọn đúng MỘT phương án.
 *   Phương án có thể gồm nhiều môn (KTPM: TC1 = {477706, 477701} = 6 TC) hoặc một môn
 *   (CNDPT: A = 531833, B = 531834).
 *
 * Tổng tối thiểu = Σ over cụm ( MIN over phương án của Σ tín chỉ trong phương án ).
 * Môn bắt buộc và môn điều kiện để `null`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chuong_trinh_mon', function (Blueprint $table) {
            $table->string('nhom_tu_chon', 40)->nullable()->after('loai_mon');
            $table->string('to_hop_tu_chon', 40)->nullable()->after('nhom_tu_chon');
            $table->index(['chuong_trinh_id', 'nhom_tu_chon', 'to_hop_tu_chon'], 'ctm_nhom_tohop_idx');
        });
    }

    public function down(): void
    {
        Schema::table('chuong_trinh_mon', function (Blueprint $table) {
            $table->dropIndex('ctm_nhom_tohop_idx');
            $table->dropColumn(['nhom_tu_chon', 'to_hop_tu_chon']);
        });
    }
};
