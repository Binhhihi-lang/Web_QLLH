<?php

namespace App\Http\Resources;

use App\Models\BuoiHoc;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LopHocPhan
 */
class LopHocPhanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ma_lop_hp' => $this->ma_lop_hp,
            'lop_du_kien' => $this->lopDuKien(),
            'khong_co_lich_hoc' => $this->relationLoaded('monHoc') ? ($this->monHoc?->laThucTapTotNghiep() ?? false) : false,
            'mon_hoc' => $this->whenLoaded('monHoc', fn () => $this->monHoc === null ? null : [
                'id' => $this->monHoc->id,
                'ma_mon' => $this->monHoc->ma_mon,
                'ten_mon' => $this->monHoc->ten_mon,
                'so_tin_chi' => $this->monHoc->so_tin_chi,
                'loai_hoc_phan' => $this->monHoc->loai_hoc_phan ?? MonHoc::LY_THUYET,
                'chi_nhap_diem_tong_ket' => $this->monHoc->chiNhapDiemTongKet(),
            ]),
            'hoc_ky' => $this->whenLoaded('hocKy', fn () => $this->hocKy === null ? null : [
                'id' => $this->hocKy->id,
                'ma_hoc_ky' => $this->hocKy->ma_hoc_ky,
                'ten_hoc_ky' => $this->hocKy->ten_hoc_ky,
                'nam_hoc' => $this->hocKy->nam_hoc,
                'ky_thu' => $this->hocKy->ky_thu,
                'trang_thai' => $this->hocKy->trang_thai,
                'ngay_bat_dau_nhap_diem' => $this->hocKy->ngay_bat_dau_nhap_diem?->format('Y-m-d'),
            ]),
            'giang_vien' => $this->whenLoaded('giangVien', fn () => $this->giangVien === null ? null : [
                'id' => $this->giangVien->id,
                'ma_gv' => $this->giangVien->ma_gv,
                'ho_ten' => $this->giangVien->ho_ten,
            ]),
            'si_so_toi_da' => $this->si_so_toi_da,
            'si_so_hien_tai' => $this->siSoHienTai(),
            'con_cho' => max(0, $this->si_so_toi_da - $this->siSoHienTai()),
            'trang_thai' => $this->trang_thai,
            'da_chot_diem' => $this->daChotDiem(),
            'chot_diem_luc' => $this->chot_diem_luc?->format('Y-m-d H:i:s'),
            'da_xoa' => $this->trashed(),
            'lich_hoc_tom_tat' => $this->whenLoaded('buoiHoc', fn () => $this->tomTatLichHoc()),
        ];
    }

    private function lopDuKien(): ?string
    {
        $ma = (string) $this->ma_lop_hp;
        if (! str_contains($ma, '-')) {
            return null;
        }

        $prefix = trim(explode('-', $ma, 2)[0]);
        if ($prefix === '' || strtoupper($prefix) === 'LOPNV') {
            return null;
        }

        return $prefix;
    }

    /**
     * Gom các buổi chưa hủy theo khung (thứ, tiết, giờ, phòng) để hiển thị lịch
     * tóm tắt trên danh sách/chi tiết lớp học phần.
     *
     * @return list<array<string, mixed>>
     */
    private function tomTatLichHoc(): array
    {
        $buois = $this->buoiHoc
            ->filter(fn (BuoiHoc $buoi) => $buoi->trang_thai !== BuoiHoc::CANCELLED);

        $nhom = [];
        foreach ($buois as $buoi) {
            $thu = Carbon::parse($buoi->ngay_hoc)->dayOfWeekIso + 1;
            $gioBatDau = substr((string) $buoi->gio_bat_dau, 0, 5);
            $gioKetThuc = substr((string) $buoi->gio_ket_thuc, 0, 5);
            $khoa = implode('|', [
                $thu,
                $buoi->tiet_bat_dau ?? '',
                $buoi->tiet_ket_thuc ?? '',
                $gioBatDau,
                $gioKetThuc,
                $buoi->phong_hoc_id ?? '',
            ]);

            $ngay = $buoi->ngay_hoc instanceof CarbonInterface
                ? $buoi->ngay_hoc->format('Y-m-d')
                : Carbon::parse($buoi->ngay_hoc)->format('Y-m-d');

            if (! isset($nhom[$khoa])) {
                $phong = $buoi->relationLoaded('phongHoc') ? $buoi->phongHoc : null;
                $nhom[$khoa] = [
                    'thu' => $thu,
                    'tiet_bat_dau' => $buoi->tiet_bat_dau,
                    'tiet_ket_thuc' => $buoi->tiet_ket_thuc,
                    'gio_bat_dau' => $gioBatDau,
                    'gio_ket_thuc' => $gioKetThuc,
                    'phong_hoc' => $phong !== null ? [
                        'id' => $phong->id,
                        'ma_phong' => $phong->ma_phong,
                        'ten_phong' => $phong->ten_phong,
                    ] : null,
                    'so_buoi' => 0,
                    'ngay_dau' => $ngay,
                    'ngay_cuoi' => $ngay,
                ];
            }

            $nhom[$khoa]['so_buoi']++;
            if ($ngay < $nhom[$khoa]['ngay_dau']) {
                $nhom[$khoa]['ngay_dau'] = $ngay;
            }
            if ($ngay > $nhom[$khoa]['ngay_cuoi']) {
                $nhom[$khoa]['ngay_cuoi'] = $ngay;
            }
        }

        $ketQua = array_values($nhom);
        usort($ketQua, fn (array $a, array $b) => [$a['thu'], $a['gio_bat_dau']] <=> [$b['thu'], $b['gio_bat_dau']]);

        return $ketQua;
    }

    /**
     * Danh sách dùng `withCount` để tránh N+1; chi tiết thì đếm trực tiếp.
     * Sĩ số không lưu thành cột để không lệch với bảng đăng ký (xem model).
     */
    private function siSoHienTai(): int
    {
        $dem = $this->resource->getAttribute('dang_ky_active_count');

        return $dem === null ? $this->resource->siSoHienTai() : (int) $dem;
    }
}
