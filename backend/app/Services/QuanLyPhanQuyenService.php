<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\NhatKy;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuanLyPhanQuyenService
{
    /** @return Collection<int, array<string, mixed>> */
    public function danhSachVaiTro(): Collection
    {
        return Role::query()
            ->with('permissions:id,ma_quyen,nhom,ten_quyen')
            ->withCount('userRoles as so_nguoi_dung')
            ->orderByDesc('la_he_thong')
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role) => $this->dinhDangVaiTro($role));
    }

    /** @return Collection<int, Permission> */
    public function danhSachQuyen(): Collection
    {
        return Permission::query()
            ->orderBy('nhom')
            ->orderBy('id')
            ->get(['id', 'ma_quyen', 'nhom', 'ten_quyen', 'mo_ta']);
    }

    /** @return array<string, mixed> */
    public function taoVaiTro(array $duLieu, int $nguoiThucHienId): array
    {
        $role = DB::transaction(function () use ($duLieu, $nguoiThucHienId): Role {
            $role = Role::query()->create([
                'ma_vai_tro' => strtoupper(trim((string) $duLieu['ma_vai_tro'])),
                'ten_vai_tro' => trim((string) $duLieu['ten_vai_tro']),
                'mo_ta' => $duLieu['mo_ta'] ?? null,
                'la_he_thong' => false,
            ]);

            $permissionIds = $duLieu['permission_ids'] ?? [];
            $role->permissions()->sync($permissionIds);

            NhatKy::ghi('roles', $role->id, NhatKy::TAO, null, [
                'ma_vai_tro' => $role->ma_vai_tro,
                'ten_vai_tro' => $role->ten_vai_tro,
                'permission_ids' => $permissionIds,
            ], nguoiThucHienId: $nguoiThucHienId);

            return $role;
        });

        $role->load('permissions:id,ma_quyen,nhom,ten_quyen')->loadCount('userRoles as so_nguoi_dung');

        return $this->dinhDangVaiTro($role);
    }

    /** @return array<string, mixed> */
    public function capNhatVaiTro(Role $role, array $duLieu, int $nguoiThucHienId): array
    {
        $cu = [
            'ten_vai_tro' => $role->ten_vai_tro,
            'mo_ta' => $role->mo_ta,
            'permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
        ];

        DB::transaction(function () use ($role, $duLieu, $cu, $nguoiThucHienId): void {
            $role->update([
                'ten_vai_tro' => trim((string) ($duLieu['ten_vai_tro'] ?? $role->ten_vai_tro)),
                'mo_ta' => array_key_exists('mo_ta', $duLieu) ? $duLieu['mo_ta'] : $role->mo_ta,
            ]);

            if (array_key_exists('permission_ids', $duLieu)) {
                $role->permissions()->sync($duLieu['permission_ids'] ?? []);
            }

            $userIds = UserRole::query()
                ->where('role_id', $role->id)
                ->pluck('user_id')
                ->unique();

            foreach ($userIds as $uid) {
                $u = User::query()->find($uid);
                $u?->xoaCacheQuyen();
            }

            NhatKy::ghi('roles', $role->id, NhatKy::CAP_NHAT, $cu, [
                'ten_vai_tro' => $role->ten_vai_tro,
                'mo_ta' => $role->mo_ta,
                'permission_ids' => $duLieu['permission_ids'] ?? $cu['permission_ids'],
            ], nguoiThucHienId: $nguoiThucHienId);
        });

        $role->refresh()->load('permissions:id,ma_quyen,nhom,ten_quyen')->loadCount('userRoles as so_nguoi_dung');

        return $this->dinhDangVaiTro($role);
    }

    public function xoaVaiTro(Role $role, int $nguoiThucHienId): void
    {
        if ($role->la_he_thong) {
            throw new LoiNghiepVu('SYSTEM_ROLE_LOCKED', 'Không thể xóa vai trò hệ thống mặc định.', 409);
        }

        if ($role->userRoles()->exists()) {
            throw new LoiNghiepVu('ROLE_IN_USE', 'Vai trò đang được gán cho người dùng, hãy gỡ khỏi người dùng trước.', 409);
        }

        DB::transaction(function () use ($role, $nguoiThucHienId): void {
            $cu = ['ma_vai_tro' => $role->ma_vai_tro, 'ten_vai_tro' => $role->ten_vai_tro];
            $roleId = $role->id;
            $role->delete();
            NhatKy::ghi('roles', $roleId, NhatKy::XOA, $cu, null, nguoiThucHienId: $nguoiThucHienId);
        });
    }

    /** @return array<string, mixed> */
    public function layPhanQuyenNguoiDung(User $nguoiDung): array
    {
        $assignments = UserRole::query()
            ->with(['role:id,ma_vai_tro,ten_vai_tro,la_he_thong', 'khoa:id,ma_khoa,ten_khoa'])
            ->where('user_id', $nguoiDung->id)
            ->orderBy('id')
            ->get()
            ->map(fn (UserRole $ur) => [
                'id' => $ur->id,
                'role_id' => $ur->role_id,
                'ma_vai_tro' => $ur->role?->ma_vai_tro,
                'ten_vai_tro' => $ur->role?->ten_vai_tro,
                'khoa_id' => $ur->khoa_id,
                'khoa' => $ur->khoa ? [
                    'id' => $ur->khoa->id,
                    'ma_khoa' => $ur->khoa->ma_khoa,
                    'ten_khoa' => $ur->khoa->ten_khoa,
                ] : null,
            ])
            ->values()
            ->all();

        return [
            'user_id' => $nguoiDung->id,
            'vai_tro_chinh' => $nguoiDung->vai_tro,
            'assignments' => $assignments,
            'quyen' => $nguoiDung->danhSachMaQuyen(),
            'pham_vi_khoa_ids' => $nguoiDung->phamViKhoaIds(),
        ];
    }

    /**
     * @param  array<int, array{role_id: int, khoa_id?: int|null}>  $assignments
     * @return array<string, mixed>
     */
    public function ganVaiTroChoNguoiDung(User $nguoiDung, array $assignments, int $nguoiThucHienId): array
    {
        $cu = UserRole::query()
            ->where('user_id', $nguoiDung->id)
            ->get(['role_id', 'khoa_id'])
            ->map(fn ($r) => ['role_id' => $r->role_id, 'khoa_id' => $r->khoa_id])
            ->all();

        $daLoc = [];
        $duLieuMoi = [];
        $bayGio = now();

        foreach ($assignments as $item) {
            $roleId = (int) $item['role_id'];
            $khoaId = isset($item['khoa_id']) && $item['khoa_id'] !== null ? (int) $item['khoa_id'] : null;
            $khoa = "{$roleId}:".($khoaId ?? 'null');
            if (isset($daLoc[$khoa])) {
                continue;
            }
            $daLoc[$khoa] = true;
            $duLieuMoi[] = [
                'user_id' => $nguoiDung->id,
                'role_id' => $roleId,
                'khoa_id' => $khoaId,
                'created_at' => $bayGio,
                'updated_at' => $bayGio,
            ];
        }

        DB::transaction(function () use ($nguoiDung, $duLieuMoi, $cu, $nguoiThucHienId): void {
            UserRole::query()->where('user_id', $nguoiDung->id)->delete();
            if ($duLieuMoi !== []) {
                UserRole::query()->insert($duLieuMoi);
            }

            $nguoiDung->xoaCacheQuyen();

            NhatKy::ghi('user_role', $nguoiDung->id, NhatKy::CAP_NHAT, $cu, array_map(
                fn ($r) => ['role_id' => $r['role_id'], 'khoa_id' => $r['khoa_id']],
                $duLieuMoi,
            ), nguoiThucHienId: $nguoiThucHienId);
        });

        return $this->layPhanQuyenNguoiDung($nguoiDung);
    }

    /** @return array<string, mixed> */
    private function dinhDangVaiTro(Role $role): array
    {
        return [
            'id' => $role->id,
            'ma_vai_tro' => $role->ma_vai_tro,
            'ten_vai_tro' => $role->ten_vai_tro,
            'mo_ta' => $role->mo_ta,
            'la_he_thong' => $role->la_he_thong,
            'so_nguoi_dung' => (int) ($role->so_nguoi_dung ?? 0),
            'permissions' => $role->permissions->map(fn (Permission $p) => [
                'id' => $p->id,
                'ma_quyen' => $p->ma_quyen,
                'nhom' => $p->nhom,
                'ten_quyen' => $p->ten_quyen,
            ])->values()->all(),
        ];
    }
}
