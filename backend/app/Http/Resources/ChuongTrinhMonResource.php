<?php

namespace App\Http\Resources;

use App\Models\ChuongTrinhMon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ChuongTrinhMon */
class ChuongTrinhMonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chuong_trinh_id' => $this->chuong_trinh_id,
            'mon_hoc_id' => $this->mon_hoc_id,
            'mon_hoc' => $this->whenLoaded('monHoc', fn () => $this->monHoc === null ? null : [
                'id' => $this->monHoc->id,
                'ma_mon' => $this->monHoc->ma_mon,
                'ten_mon' => $this->monHoc->ten_mon,
                'so_tin_chi' => $this->monHoc->so_tin_chi,
                'so_tiet_ly_thuyet' => (int) ($this->monHoc->so_tiet_ly_thuyet ?? 0),
                'so_tiet_thuc_hanh' => (int) ($this->monHoc->so_tiet_thuc_hanh ?? 0),
            ]),
            // null = chưa gán kỳ, sinh viên không thấy môn này khi đăng ký.
            'ky_thu' => $this->ky_thu,
            'bat_buoc' => $this->bat_buoc,
            'loai_mon' => $this->loai_mon ?? ($this->bat_buoc ? ChuongTrinhMon::BAT_BUOC : ChuongTrinhMon::TU_CHON),
            // Cụm tự chọn + phương án trong cụm; null với môn bắt buộc/điều kiện.
            // Sinh viên chọn một phương án mỗi cụm (xem `TongTinChiToiThieu`).
            'nhom_tu_chon' => $this->nhom_tu_chon,
            'to_hop_tu_chon' => $this->to_hop_tu_chon,
        ];
    }
}
