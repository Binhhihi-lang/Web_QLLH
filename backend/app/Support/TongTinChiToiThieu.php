<?php

namespace App\Support;

use App\Models\ChuongTrinhMon;
use Illuminate\Support\Collection;

/**
 * Tổng tín chỉ "tối thiểu để tốt nghiệp" của một chương trình đào tạo.
 *
 * Quy ước (chốt 2026-12-09, khớp `docs/khung-ctdt-huce-khoa-cntt.md`):
 * - Môn điều kiện (GDQP, GDTC) bắt buộc phải qua nhưng KHÔNG cộng vào tổng tín chỉ
 *   và không tính GPA.
 * - Môn tự chọn xếp theo hai cấp: `nhom_tu_chon` (cụm chọn) và `to_hop_tu_chon`
 *   (phương án trong cụm). Sinh viên chọn ĐÚNG MỘT phương án mỗi cụm, nên mỗi cụm
 *   chỉ cộng phương án nhỏ nhất.
 * - Môn tự chọn không khai nhóm (dữ liệu cũ) cộng hết, để không âm thầm hạ tổng.
 */
final class TongTinChiToiThieu
{
    /**
     * @param  Collection<int, ChuongTrinhMon>  $mons
     */
    public static function cua(Collection $mons): int
    {
        $batBuoc = 0;
        /** @var array<string, array<string, int>> $cum  [nhom => [tohop => tc]] */
        $cum = [];
        $tuChonLe = 0;

        foreach ($mons as $mon) {
            $tinChi = (int) ($mon->monHoc?->so_tin_chi ?? 0);
            $loai = $mon->loai_mon ?? ($mon->bat_buoc ? ChuongTrinhMon::BAT_BUOC : ChuongTrinhMon::TU_CHON);

            if ($loai === ChuongTrinhMon::DIEU_KIEN) {
                continue;
            }

            if ($loai !== ChuongTrinhMon::TU_CHON) {
                $batBuoc += $tinChi;

                continue;
            }

            $nhom = $mon->nhom_tu_chon;
            if ($nhom === null || $nhom === '') {
                $tuChonLe += $tinChi;

                continue;
            }

            $toHop = $mon->to_hop_tu_chon ?? '';
            $cum[$nhom][$toHop] = ($cum[$nhom][$toHop] ?? 0) + $tinChi;
        }

        $tuChonNhom = 0;
        foreach ($cum as $phuongAn) {
            $tuChonNhom += min($phuongAn);
        }

        return $batBuoc + $tuChonLe + $tuChonNhom;
    }
}
