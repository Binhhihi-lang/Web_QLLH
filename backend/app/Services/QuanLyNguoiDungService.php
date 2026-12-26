<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\NhatKy;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Quản lý tài khoản người dùng — SCR-50/SCR-51, FR-01.
 *
 * BR-30: khóa tài khoản phải thu hồi toàn bộ token, nếu không token Sanctum
 * còn hạn 7 ngày vẫn dùng được và việc khóa trở nên vô nghĩa.
 */
class QuanLyNguoiDungService
{
    public function __construct(private readonly QuanLyPhanQuyenService $phanQuyenService) {}

    /**
     * @param  array<string, mixed>  $duLieu
     * @return array{0: User, 1: string} Tài khoản và mật khẩu ban đầu (chỉ trả một lần)
     */
    public function tao(array $duLieu, int $nguoiThucHienId): array
    {
        return DB::transaction(function () use ($duLieu, $nguoiThucHienId) {
            $matKhau = Str::random(12);
            $assignments = $duLieu['assignments'] ?? null;
            $vaiTroGoc = $duLieu['vai_tro'] ?? null;

            if ($assignments !== null) {
                $maVaiTroList = $this->kiemTraVaLayMaVaiTro($assignments);
                if ($vaiTroGoc === null || $vaiTroGoc === '') {
                    $vaiTroGoc = $this->suyRaVaiTroGoc($maVaiTroList);
                }
            }

            $nguoiDung = User::query()->create([
                'name' => $duLieu['name'],
                'email' => $duLieu['email'],
                'password' => $matKhau,
                'vai_tro' => $vaiTroGoc,
                'trang_thai' => $duLieu['trang_thai'] ?? true,
                'avatar_url' => $duLieu['avatar_url'] ?? null,
                'must_change_password' => true,
            ]);

            if ($assignments !== null) {
                $this->phanQuyenService->ganVaiTroChoNguoiDung($nguoiDung, $assignments, $nguoiThucHienId);
            } else {
                $this->dongBoVaiTroMacDinh($nguoiDung);
            }

            NhatKy::ghi(
                'users',
                $nguoiDung->id,
                NhatKy::TAO,
                null,
                $this->duLieuGhiNhatKy($nguoiDung),
                nguoiThucHienId: $nguoiThucHienId,
            );

            $nguoiDung->xoaCacheQuyen();

            return [$nguoiDung->fresh()->load(['sinhVien', 'giangVien', 'phanQuyenNguoiDung.role', 'phanQuyenNguoiDung.khoa']), $matKhau];
        });
    }

    /**
     * @param  array<string, mixed>  $duLieu
     */
    public function capNhat(User $nguoiDung, array $duLieu, int $nguoiThucHienId): User
    {
        return DB::transaction(function () use ($nguoiDung, $duLieu, $nguoiThucHienId) {
            $nguoiDung = User::query()->lockForUpdate()->with(['sinhVien', 'giangVien'])->findOrFail($nguoiDung->id);

            $truoc = $this->duLieuGhiNhatKy($nguoiDung);
            $trangThaiMoi = $duLieu['trang_thai'] ?? null;
            $assignments = $duLieu['assignments'] ?? null;
            unset($duLieu['trang_thai'], $duLieu['assignments']);

            if ($assignments !== null) {
                $maVaiTroList = $this->kiemTraVaLayMaVaiTro($assignments);
                $coHoSo = $nguoiDung->sinhVien !== null || $nguoiDung->giangVien !== null;
                if (! $coHoSo && (! array_key_exists('vai_tro', $duLieu) || $duLieu['vai_tro'] === null || $duLieu['vai_tro'] === '')) {
                    $duLieu['vai_tro'] = $this->suyRaVaiTroGoc($maVaiTroList);
                }
            }

            if (array_key_exists('vai_tro', $duLieu) && ($duLieu['vai_tro'] === null || $duLieu['vai_tro'] === '')) {
                unset($duLieu['vai_tro']);
            }

            if ($duLieu !== []) {
                $nguoiDung->update($duLieu);
            }

            if ($assignments !== null) {
                $this->phanQuyenService->ganVaiTroChoNguoiDung($nguoiDung, $assignments, $nguoiThucHienId);
            } elseif (isset($duLieu['vai_tro']) && $duLieu['vai_tro'] !== $truoc['vai_tro']) {
                $this->dongBoVaiTroMacDinh($nguoiDung, ghiDe: true);
            }

            if ($trangThaiMoi !== null) {
                $this->apDungTrangThai($nguoiDung, (bool) $trangThaiMoi, $nguoiThucHienId);
            }

            NhatKy::ghi(
                'users',
                $nguoiDung->id,
                NhatKy::CAP_NHAT,
                $truoc,
                $this->duLieuGhiNhatKy($nguoiDung->fresh()),
                nguoiThucHienId: $nguoiThucHienId,
            );

            $nguoiDung->xoaCacheQuyen();

            return $nguoiDung->fresh()->load(['sinhVien', 'giangVien', 'phanQuyenNguoiDung.role', 'phanQuyenNguoiDung.khoa']);
        });
    }

    /**
     * Xóa mềm tài khoản. Hợp đồng giới hạn ở tài khoản ADMIN: hồ sơ giảng viên
     * và sinh viên xóa ở màn của nhóm tương ứng .
     */
    public function xoa(User $nguoiDung, int $nguoiThucHienId): void
    {
        if ($nguoiDung->id === $nguoiThucHienId) {
            throw new LoiNghiepVu('DELETE_BLOCKED', 'Không xóa được tài khoản của chính mình.');
        }

        if (! $nguoiDung->laAdmin()) {
            throw new LoiNghiepVu(
                'DELETE_BLOCKED',
                'Chỉ xóa được tài khoản quản trị. Tài khoản giảng viên/sinh viên xóa ở màn tương ứng.',
            );
        }

        DB::transaction(function () use ($nguoiDung, $nguoiThucHienId) {
            $nguoiDung = User::query()->lockForUpdate()->findOrFail($nguoiDung->id);

            $nguoiDung->tokens()->delete();
            $nguoiDung->deleted_by = $nguoiThucHienId;
            $nguoiDung->save();
            $nguoiDung->delete();

            NhatKy::ghi(
                'users',
                $nguoiDung->id,
                NhatKy::XOA,
                $this->duLieuGhiNhatKy($nguoiDung),
                null,
                nguoiThucHienId: $nguoiThucHienId,
            );
        });
    }

    public function doiTrangThai(User $nguoiDung, bool $trangThai, int $nguoiThucHienId): User
    {
        return DB::transaction(function () use ($nguoiDung, $trangThai, $nguoiThucHienId) {
            $nguoiDung = User::query()->lockForUpdate()->findOrFail($nguoiDung->id);
            $cu = $nguoiDung->trang_thai;

            $this->apDungTrangThai($nguoiDung, $trangThai, $nguoiThucHienId);

            if ($cu !== $trangThai) {
                NhatKy::ghi(
                    'users',
                    $nguoiDung->id,
                    $trangThai ? NhatKy::MO_KHOA : NhatKy::KHOA,
                    ['trang_thai' => $cu],
                    ['trang_thai' => $trangThai],
                    nguoiThucHienId: $nguoiThucHienId,
                );
            }

            return $nguoiDung->fresh()->load(['sinhVien', 'giangVien']);
        });
    }

    /**
     * Khóa/mở nhiều tài khoản — xử lý từng dòng độc lập (BR-31).
     *
     * @param  array<int, int>  $ids
     * @return list<array<string, mixed>>
     */
    public function doiTrangThaiHangLoat(array $ids, bool $trangThai, int $nguoiThucHienId): array
    {
        $ketQua = [];

        foreach ($ids as $id) {
            $nguoiDung = User::query()->find($id);

            if ($nguoiDung === null) {
                $ketQua[] = ['id' => $id, 'ket_qua' => 'THAT_BAI', 'ma_loi' => 'NOT_FOUND'];

                continue;
            }

            if (! $trangThai && $nguoiDung->id === $nguoiThucHienId) {
                $ketQua[] = [
                    'id' => $id,
                    'ket_qua' => 'THAT_BAI',
                    'ma_loi' => 'FORBIDDEN',
                    'message' => 'Không khóa được tài khoản của chính mình.',
                ];

                continue;
            }

            $this->doiTrangThai($nguoiDung, $trangThai, $nguoiThucHienId);
            $ketQua[] = ['id' => $id, 'ket_qua' => 'THANH_CONG'];
        }

        return $ketQua;
    }

    /**
     * Cấp lại mật khẩu: trả về một lần, buộc đổi ở lần đăng nhập kế tiếp,
     * và thu hồi token cũ để mật khẩu mới là đường vào duy nhất.
     *
     * @return array{0: User, 1: string}
     */
    public function datLaiMatKhau(User $nguoiDung, int $nguoiThucHienId): array
    {
        return DB::transaction(function () use ($nguoiDung, $nguoiThucHienId) {
            $nguoiDung = User::query()->lockForUpdate()->findOrFail($nguoiDung->id);
            $matKhau = Str::random(12);

            $nguoiDung->update([
                'password' => $matKhau,
                'must_change_password' => true,
            ]);
            $nguoiDung->tokens()->delete();

            NhatKy::ghi(
                'users',
                $nguoiDung->id,
                NhatKy::CAP_NHAT,
                null,
                ['dat_lai_mat_khau' => true],
                ghiChu: 'Đặt lại mật khẩu',
                nguoiThucHienId: $nguoiThucHienId,
            );

            return [$nguoiDung->fresh()->load(['sinhVien', 'giangVien']), $matKhau];
        });
    }

    /**
     * BR-30 — khóa thì thu hồi token ngay; mở khóa thì không cần làm gì thêm.
     */
    private function apDungTrangThai(User $nguoiDung, bool $trangThai, int $nguoiThucHienId): void
    {
        if (! $trangThai && $nguoiDung->id === $nguoiThucHienId) {
            throw new LoiNghiepVu('FORBIDDEN', 'Không khóa được tài khoản của chính mình.', 403);
        }

        $nguoiDung->trang_thai = $trangThai;
        $nguoiDung->save();

        if (! $trangThai) {
            $nguoiDung->tokens()->delete();
        }
    }

    /**
     * @param  array<int, array{role_id: int, khoa_id?: int|null}>  $assignments
     * @return array<int, string>
     */
    private function kiemTraVaLayMaVaiTro(array $assignments): array
    {
        $roleIds = array_values(array_unique(array_map(fn ($item) => (int) $item['role_id'], $assignments)));
        $maVaiTroList = Role::query()->whereIn('id', $roleIds)->pluck('ma_vai_tro')->all();

        if (in_array(Role::SINH_VIEN, $maVaiTroList, true) && count($maVaiTroList) > 1) {
            throw new LoiNghiepVu(
                'STUDENT_ROLE_RESTRICTED',
                'Không thể gán vai trò quản trị hoặc nghiệp vụ cho tài khoản sinh viên.',
                422,
            );
        }

        return $maVaiTroList;
    }

    /**
     * Suy ra cột gốc `users.vai_tro` từ danh sách mã vai trò RBAC.
     *
     * @param  array<int, string>  $maVaiTroList
     */
    private function suyRaVaiTroGoc(array $maVaiTroList): string
    {
        if (in_array(Role::ADMIN, $maVaiTroList, true)) {
            return User::ADMIN;
        }

        if ($maVaiTroList === [Role::SINH_VIEN]) {
            return User::SINH_VIEN;
        }

        if (in_array(Role::GIANG_VIEN, $maVaiTroList, true)) {
            return User::GIANG_VIEN;
        }

        return User::ADMIN;
    }

    /**
     * Đồng bộ bản ghi `user_role` theo `users.vai_tro` khi caller dùng luồng cũ.
     */
    private function dongBoVaiTroMacDinh(User $nguoiDung, bool $ghiDe = false): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('user_role')) {
            return;
        }

        $role = Role::query()->where('ma_vai_tro', $nguoiDung->vai_tro)->first();
        if ($role === null) {
            return;
        }

        if ($ghiDe) {
            UserRole::query()->where('user_id', $nguoiDung->id)->delete();
        }

        UserRole::query()->firstOrCreate([
            'user_id' => $nguoiDung->id,
            'role_id' => $role->id,
            'khoa_id' => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function duLieuGhiNhatKy(User $nguoiDung): array
    {
        return $nguoiDung->only(['name', 'email', 'vai_tro', 'trang_thai']);
    }
}
