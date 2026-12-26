<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Schema;

/**
 * @mixin User
 */
class NguoiDungResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cacMaVaiTro = $this->danhSachMaVaiTroRbac();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatar_url,
            'vai_tro' => $this->vai_tro,
            'vai_tro_rbac' => $cacMaVaiTro,
            'ten_vai_tro_rbac' => $this->tenVaiTroRbac($cacMaVaiTro),
            'assignments' => $this->danhSachGanVaiTro(),
            'trang_thai' => $this->trang_thai,
            'must_change_password' => $this->must_change_password,
            'quyen' => $this->danhSachMaQuyen(),
            'pham_vi_khoa_ids' => $this->phamViKhoaIds(),
            'ho_so' => $this->hoSo(),
        ];
    }

    /**
     * @param  array<int, string>  $cacMaVaiTro
     * @return array<int, string>
     */
    private function tenVaiTroRbac(array $cacMaVaiTro): array
    {
        if ($cacMaVaiTro === []) {
            return [];
        }

        $macDinh = [
            'ADMIN' => 'Quản trị viên',
            'GIANG_VIEN' => 'Giảng viên',
            'SINH_VIEN' => 'Sinh viên',
            'PHONG_DAO_TAO' => 'Phòng Đào tạo',
            'PHONG_KHAO_THI' => 'Phòng Khảo thí',
            'TRUONG_KHOA' => 'Trưởng khoa',
        ];

        $tenTheoMa = [];
        if ($this->relationLoaded('phanQuyenNguoiDung')) {
            foreach ($this->phanQuyenNguoiDung as $ur) {
                if ($ur->relationLoaded('role') && $ur->role !== null) {
                    $tenTheoMa[$ur->role->ma_vai_tro] = $ur->role->ten_vai_tro;
                }
            }
        }

        $conThieu = array_diff($cacMaVaiTro, array_keys($tenTheoMa));
        if ($conThieu !== [] && Schema::hasTable('roles')) {
            $tenTheoMa = array_merge(
                $tenTheoMa,
                Role::query()->whereIn('ma_vai_tro', $conThieu)->pluck('ten_vai_tro', 'ma_vai_tro')->all(),
            );
        }

        return array_values(array_map(
            fn (string $ma): string => $tenTheoMa[$ma] ?? $macDinh[$ma] ?? $ma,
            $cacMaVaiTro,
        ));
    }

    /**
     * Danh sách gán vai trò RBAC hiện tại của tài khoản (khi đã eager load).
     *
     * @return array<int, array<string, mixed>>
     */
    private function danhSachGanVaiTro(): array
    {
        if (! $this->relationLoaded('phanQuyenNguoiDung')) {
            return [];
        }

        return $this->phanQuyenNguoiDung->map(fn ($ur) => [
            'id' => $ur->id,
            'role_id' => $ur->role_id,
            'ma_vai_tro' => $ur->relationLoaded('role') ? $ur->role?->ma_vai_tro : null,
            'ten_vai_tro' => $ur->relationLoaded('role') ? $ur->role?->ten_vai_tro : null,
            'khoa_id' => $ur->khoa_id,
            'khoa' => $ur->relationLoaded('khoa') && $ur->khoa ? [
                'id' => $ur->khoa->id,
                'ma_khoa' => $ur->khoa->ma_khoa,
                'ten_khoa' => $ur->khoa->ten_khoa,
            ] : null,
        ])->values()->all();
    }

    /**
     * Hồ sơ sinh viên hoặc giảng viên gắn với tài khoản. ADMIN không có hồ sơ.
     *
     * @return array<string, mixed>|null
     */
    private function hoSo(): ?array
    {
        if ($this->relationLoaded('sinhVien') && $this->sinhVien !== null) {
            $sv = $this->sinhVien;
            $lhc = $sv->relationLoaded('lopHanhChinh') ? $sv->lopHanhChinh : null;
            $nganh = $lhc && $lhc->relationLoaded('nganh') ? $lhc->nganh : null;

            return [
                'loai' => 'sinh_vien',
                'id' => $sv->id,
                'ma_sv' => $sv->ma_sv,
                'ho_ten' => $sv->ho_ten,
                'lop_hanh_chinh_id' => $sv->lop_hanh_chinh_id,
                'ma_lop' => $lhc?->ma_lop,
                'ten_lop' => $lhc?->ten_lop,
                'khoa_hoc' => $lhc?->khoa_hoc,
                'nam_nhap_hoc' => $lhc?->nam_nhap_hoc,
                'ma_nganh' => $nganh?->ma_nganh,
                'ten_nganh' => $nganh?->ten_nganh,
            ];
        }

        if ($this->relationLoaded('giangVien') && $this->giangVien !== null) {
            return [
                'loai' => 'giang_vien',
                'id' => $this->giangVien->id,
                'ma_gv' => $this->giangVien->ma_gv,
                'ho_ten' => $this->giangVien->ho_ten,
                'nganh_id' => $this->giangVien->nganh_id,
            ];
        }

        return null;
    }
}
