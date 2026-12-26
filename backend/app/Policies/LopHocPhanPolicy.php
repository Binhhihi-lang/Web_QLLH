<?php

namespace App\Policies;

use App\Models\LopHocPhan;
use App\Models\Role;
use App\Models\User;

/**
 * BR-03: TEACHER chỉ thao tác trên lớp học phần mình phụ trách.
 * BR-04: STUDENT chỉ xem dữ liệu lớp mình đã đăng ký.
 */
class LopHocPhanPolicy
{
    public function xemDanhSach(User $nguoiDung): bool
    {
        return true;
    }

    public function xem(User $nguoiDung, LopHocPhan $lop): bool
    {
        if ($nguoiDung->laAdmin() || $this->coQuyenToanTruong($nguoiDung, 'sections.view')) {
            return true;
        }

        if ($this->trongPhamViTruongKhoa($nguoiDung, $lop, 'sections.view')) {
            return true;
        }

        if ($nguoiDung->laGiangVien()) {
            return $this->laGiangVienCuaLop($nguoiDung, $lop);
        }

        if ($nguoiDung->laSinhVien()) {
            // STUDENT thấy lớp đang mở, hoặc lớp mình đã đăng ký.
            return $lop->trang_thai === LopHocPhan::OPEN || $this->daDangKy($nguoiDung, $lop);
        }

        return false;
    }

    public function tao(User $nguoiDung): bool
    {
        return $nguoiDung->coQuyen('sections.manage');
    }

    public function sua(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->coQuyen('sections.manage');
    }

    public function xoa(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->coQuyen('sections.manage');
    }

    /**
     * Chỉ TEACHER phụ trách lớp hoặc ADMIN được đổi trạng thái.
     *
     * Lưu ý: route `PATCH /api/sections/{id}/status` hiện chỉ mở cho ADMIN theo
     * hợp đồng (docs/04 §10), nên nhánh TEACHER dưới đây chưa có đường vào.
     * Giữ lại để khi hợp đồng mở cho TEACHER thì không phải viết lại quyền.
     */
    public function doiTrangThai(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin() || $this->laGiangVienCuaLop($nguoiDung, $lop);
    }

    /**
     * ADMIN, TEACHER phụ trách lớp, hoặc SINH VIÊN đã đăng ký ACTIVE vào lớp
     * được xem danh sách sinh viên của lớp.
     *
     * Sinh viên chỉ thấy roster rút gọn (mã + tên) — lọc ở controller, không
     * nới quyền xem bảng điểm (`xemDiem` bên dưới vẫn chỉ ADMIN/TEACHER).
     */
    public function xemSinhVien(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin()
            || $this->coQuyenToanTruong($nguoiDung, 'sections.view')
            || $this->trongPhamViTruongKhoa($nguoiDung, $lop, 'sections.view')
            || $this->laGiangVienCuaLop($nguoiDung, $lop)
            || $this->daDangKy($nguoiDung, $lop);
    }

    public function xemDiem(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin()
            || $this->coQuyenToanTruong($nguoiDung, 'grades.view')
            || $this->trongPhamViTruongKhoa($nguoiDung, $lop, 'grades.view')
            || $this->laGiangVienCuaLop($nguoiDung, $lop);
    }

    /**
     * Lịch của lớp: ADMIN, giảng viên phụ trách, sinh viên đã đăng ký ACTIVE,
     * hoặc sinh viên xem trước lịch lớp đang mở đăng ký (OPEN).
     */
    public function xemBuoiHoc(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin()
            || $this->coQuyenToanTruong($nguoiDung, 'sections.view')
            || $this->trongPhamViTruongKhoa($nguoiDung, $lop, 'sections.view')
            || $this->laGiangVienCuaLop($nguoiDung, $lop)
            || $this->daDangKy($nguoiDung, $lop)
            || ($nguoiDung->laSinhVien() && $lop->trang_thai === LopHocPhan::OPEN);
    }

    /**
     * Sinh lịch, thêm, sửa, hủy, mở lại, xóa buổi — người có quyền `sessions.manage`.
     *
     * Giảng viên thường không tự xếp lịch và không tự hủy buổi; giảng viên
     * vẫn xem lịch lớp mình (`xemBuoiHoc`) và điểm danh (`diemDanh`).
     */
    public function quanLyBuoiHoc(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->coQuyen('sessions.manage');
    }

    public function nhapDiem(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin() || $this->laGiangVienCuaLop($nguoiDung, $lop);
    }

    /**
     * Ma trận phân quyền: ADMIN và TEACHER phụ trách lớp đều được nhập/chốt điểm.
     */
    public function chotDiem(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->laAdmin()
            || $this->coQuyenToanTruong($nguoiDung, 'grades.lock')
            || $this->laGiangVienCuaLop($nguoiDung, $lop);
    }

    public function moKhoaDiem(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->coQuyen('grades.unlock');
    }

    private function coQuyenToanTruong(User $nguoiDung, string $maQuyen): bool
    {
        return ($nguoiDung->coVaiTroRbac(Role::PHONG_DAO_TAO) || $nguoiDung->coVaiTroRbac(Role::PHONG_KHAO_THI))
            && $nguoiDung->coQuyen($maQuyen);
    }

    private function trongPhamViTruongKhoa(User $nguoiDung, LopHocPhan $lop, string $maQuyen): bool
    {
        if (! $nguoiDung->coVaiTroRbac(Role::TRUONG_KHOA) || ! $nguoiDung->coQuyen($maQuyen)) {
            return false;
        }

        $phamVi = $nguoiDung->phamViKhoaIds();
        if ($phamVi === []) {
            return false;
        }

        $lop->loadMissing('monHoc');

        return $lop->monHoc !== null && in_array((int) $lop->monHoc->khoa_id, $phamVi, true);
    }

    private function laGiangVienCuaLop(User $nguoiDung, LopHocPhan $lop): bool
    {
        return $nguoiDung->giangVien !== null
            && $lop->giang_vien_id === $nguoiDung->giangVien->id;
    }

    private function daDangKy(User $nguoiDung, LopHocPhan $lop): bool
    {
        if ($nguoiDung->sinhVien === null) {
            return false;
        }

        return $lop->dangKyHocPhan()
            ->where('sinh_vien_id', $nguoiDung->sinhVien->id)
            ->where('trang_thai', 'ACTIVE')
            ->exists();
    }
}
