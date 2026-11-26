<?php

namespace App\Services;

use App\Models\DangKyHocPhan;
use App\Models\GiangVien;
use App\Models\LopHocPhan;
use App\Models\User;
use App\Notifications\ThongBaoNghiepVu;

class ThongBaoService
{
    /**
     * @param  array<string, int|string|bool|null>  $duLieu
     */
    public function gui(User $nguoiNhan, string $maLoai, string $tieuDe, string $noiDung, ?string $duongDan = null, array $duLieu = []): void
    {
        $nguoiNhan->notify(new ThongBaoNghiepVu($maLoai, $tieuDe, $noiDung, $duongDan, $duLieu));
    }

    /**
     * Gửi cho sinh viên còn đăng ký ACTIVE trong lớp, eager-load tài khoản để
     * không phát sinh truy vấn riêng cho từng người nhận.
     *
     * @param  array<string, int|string|bool|null>  $duLieu
     */
    public function guiChoSinhVienLop(LopHocPhan $lop, string $maLoai, string $tieuDe, string $noiDung, ?string $duongDan = null, array $duLieu = []): void
    {
        $lop->dangKyHocPhan()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->with('sinhVien.user')
            ->get()
            ->each(function (DangKyHocPhan $dangKy) use ($maLoai, $tieuDe, $noiDung, $duongDan, $duLieu): void {
                $nguoiNhan = $dangKy->sinhVien?->user;
                if ($nguoiNhan !== null) {
                    $this->gui($nguoiNhan, $maLoai, $tieuDe, $noiDung, $duongDan, $duLieu);
                }
            });
    }

    /** @param  array<string, int|string|bool|null>  $duLieu */
    public function guiChoGiangVien(?int $giangVienId, string $maLoai, string $tieuDe, string $noiDung, ?string $duongDan = null, array $duLieu = []): void
    {
        if ($giangVienId === null) {
            return;
        }

        $nguoiNhan = GiangVien::query()->with('user')->find($giangVienId)?->user;
        if ($nguoiNhan !== null) {
            $this->gui($nguoiNhan, $maLoai, $tieuDe, $noiDung, $duongDan, $duLieu);
        }
    }
}
