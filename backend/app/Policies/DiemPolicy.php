<?php

namespace App\Policies;

use App\Models\Diem;
use App\Models\Role;
use App\Models\User;

/**
 * BR-03: TEACHER chỉ nhập điểm cho lớp mình phụ trách.
 * BR-13: điểm đã chốt bị khóa, chỉ ADMIN mở khóa kèm lý do.
 * BR-04: STUDENT chỉ xem điểm của chính mình.
 */
class DiemPolicy
{
    public function xem(User $nguoiDung, Diem $diem): bool
    {
        if ($nguoiDung->laAdmin() || $nguoiDung->coVaiTroRbac(Role::PHONG_DAO_TAO) || $nguoiDung->coVaiTroRbac(Role::PHONG_KHAO_THI)) {
            return true;
        }

        $dangKy = $diem->dangKyHocPhan;

        if ($nguoiDung->coVaiTroRbac(Role::TRUONG_KHOA) && $nguoiDung->phamViKhoaIds() !== []) {
            $dangKy->loadMissing('lopHocPhan.monHoc');
            $khoaId = $dangKy->lopHocPhan?->monHoc?->khoa_id;
            if ($khoaId !== null && in_array((int) $khoaId, $nguoiDung->phamViKhoaIds(), true)) {
                return true;
            }
        }

        if ($nguoiDung->laSinhVien()) {
            return $nguoiDung->sinhVien?->id === $dangKy->sinh_vien_id;
        }

        return $this->laGiangVienCuaLop($nguoiDung, $dangKy->lopHocPhan);
    }

    public function nhap(User $nguoiDung, Diem $diem): bool
    {
        if ($diem->dangKyHocPhan->lopHocPhan->daChotDiem()) {
            return false;
        }

        if ($nguoiDung->laAdmin()) {
            return true;
        }

        if (! $nguoiDung->coQuyen('grades.edit')) {
            return false;
        }

        return $this->laGiangVienCuaLop($nguoiDung, $diem->dangKyHocPhan->lopHocPhan);
    }

    public function moKhoa(User $nguoiDung, Diem $diem): bool
    {
        return $nguoiDung->coQuyen('grades.unlock');
    }

    private function laGiangVienCuaLop(User $nguoiDung, $lop): bool
    {
        return $nguoiDung->giangVien !== null
            && $lop->giang_vien_id === $nguoiDung->giangVien->id;
    }
}
