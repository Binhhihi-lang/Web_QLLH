<?php

namespace Tests\Unit;

use App\Models\ChuongTrinhMon;
use App\Models\MonHoc;
use App\Support\TongTinChiToiThieu;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Tổng tín chỉ tối thiểu để tốt nghiệp (chốt 2026-12-09):
 * bắt buộc + một phương án mỗi cụm tự chọn, bỏ môn điều kiện.
 */
class TongTinChiToiThieuTest extends TestCase
{
    private function mon(string $loai, int $tinChi, ?string $nhom = null, ?string $toHop = null): ChuongTrinhMon
    {
        $monHoc = new MonHoc(['so_tin_chi' => $tinChi]);

        $ctMon = new ChuongTrinhMon([
            'loai_mon' => $loai,
            'nhom_tu_chon' => $nhom,
            'to_hop_tu_chon' => $toHop,
            'bat_buoc' => $loai !== ChuongTrinhMon::TU_CHON,
        ]);
        $ctMon->setRelation('monHoc', $monHoc);

        return $ctMon;
    }

    public function test_bo_mon_dieu_kien_khoi_tong(): void
    {
        $ds = new Collection([
            $this->mon(ChuongTrinhMon::BAT_BUOC, 3),
            $this->mon(ChuongTrinhMon::DIEU_KIEN, 8), // GDQP
            $this->mon(ChuongTrinhMon::DIEU_KIEN, 1), // GDTC
        ]);

        $this->assertSame(3, TongTinChiToiThieu::cua($ds));
    }

    public function test_moi_cum_tu_chon_chi_cong_phuong_an_nho_nhat(): void
    {
        // Cụm HK8: TC1 = 6 TC (2 môn), TC2 = 6 TC (2 môn) => chọn 6.
        $ds = new Collection([
            $this->mon(ChuongTrinhMon::BAT_BUOC, 174),
            $this->mon(ChuongTrinhMon::TU_CHON, 3, 'HK8', 'TC1'),
            $this->mon(ChuongTrinhMon::TU_CHON, 3, 'HK8', 'TC1'),
            $this->mon(ChuongTrinhMon::TU_CHON, 3, 'HK8', 'TC2'),
            $this->mon(ChuongTrinhMon::TU_CHON, 3, 'HK8', 'TC2'),
            $this->mon(ChuongTrinhMon::DIEU_KIEN, 11),
        ]);

        $this->assertSame(180, TongTinChiToiThieu::cua($ds));
    }

    public function test_nhieu_cum_doc_lap_cong_don_moi_cum_mot_lan(): void
    {
        // CNDPT: HK5 chọn 1 trong 2 môn 2 TC, HK6 chọn 1 trong 2 môn 2 TC.
        $ds = new Collection([
            $this->mon(ChuongTrinhMon::BAT_BUOC, 126),
            $this->mon(ChuongTrinhMon::TU_CHON, 2, 'HK5', 'A'),
            $this->mon(ChuongTrinhMon::TU_CHON, 2, 'HK5', 'B'),
            $this->mon(ChuongTrinhMon::TU_CHON, 2, 'HK6', 'A'),
            $this->mon(ChuongTrinhMon::TU_CHON, 2, 'HK6', 'B'),
            $this->mon(ChuongTrinhMon::DIEU_KIEN, 11),
        ]);

        $this->assertSame(130, TongTinChiToiThieu::cua($ds));
    }

    public function test_tu_chon_khong_khai_nhom_van_cong_du(): void
    {
        // Dữ liệu cũ chưa có nhóm: không được âm thầm hạ tổng.
        $ds = new Collection([
            $this->mon(ChuongTrinhMon::BAT_BUOC, 10),
            $this->mon(ChuongTrinhMon::TU_CHON, 4),
        ]);

        $this->assertSame(14, TongTinChiToiThieu::cua($ds));
    }
}
