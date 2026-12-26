<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'vai_tro', 'trang_thai', 'must_change_password', 'avatar_url', 'avatar_public_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // Ba nhóm người dùng của hệ thống
    public const VAI_TRO = [
        'ADMIN' => 'Quản trị viên',
        'GIANG_VIEN' => 'Giảng viên',
        'SINH_VIEN' => 'Sinh viên',
    ];

    public const ADMIN = 'ADMIN';

    public const GIANG_VIEN = 'GIANG_VIEN';

    public const SINH_VIEN = 'SINH_VIEN';

    /** @var array<int, string>|null */
    private ?array $memoVaiTroRbac = null;

    /** @var array<int, string>|null */
    private ?array $memoQuyenRbac = null;

    /** @var array<int, int>|null */
    private ?array $memoPhamViKhoaIds = null;

    /** @var array<string, bool> */
    private static array $memoBangRbac = [];

    private static function coBangRbac(string $tenBang): bool
    {
        return self::$memoBangRbac[$tenBang] ??= Schema::hasTable($tenBang);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'trang_thai' => 'boolean',
            'must_change_password' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function sinhVien(): HasOne
    {
        return $this->hasOne(SinhVien::class);
    }

    public function giangVien(): HasOne
    {
        return $this->hasOne(GiangVien::class);
    }

    public function xoaBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }

    public function khoiPhucBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by')->withTrashed();
    }

    public function phanQuyenNguoiDung(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    public function vaiTroRbac(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id')
            ->withPivot('khoa_id')
            ->withTimestamps();
    }

    /**
     * Trả danh sách mã quyền hiệu lực của tài khoản (cache 10 phút).
     * Fallback an toàn theo `users.vai_tro` khi user chưa gắn bản ghi `user_role`
     * để tương thích ngược với toàn bộ factory/test cũ.
     *
     * @return array<int, string>
     */
    public function danhSachMaQuyen(): array
    {
        if ($this->memoQuyenRbac !== null) {
            return $this->memoQuyenRbac;
        }

        $macDinhTheoVaiTro = self::quyenMacDinhTheoVaiTro($this->vai_tro);

        if (! self::coBangRbac('user_role') || ! self::coBangRbac('role_permission') || ! self::coBangRbac('permissions')) {
            return $this->memoQuyenRbac = $macDinhTheoVaiTro;
        }

        return $this->memoQuyenRbac = Cache::remember("rbac:user:{$this->id}:permissions", 600, function () use ($macDinhTheoVaiTro): array {
            $coGanVaiTro = DB::table('user_role')->where('user_id', $this->id)->exists();

            if (! $coGanVaiTro) {
                return $macDinhTheoVaiTro;
            }

            if (in_array(Role::ADMIN, $this->danhSachMaVaiTroRbac(), true)) {
                $tatCa = Permission::query()->orderBy('ma_quyen')->pluck('ma_quyen')->all();

                return $tatCa !== [] ? $tatCa : $macDinhTheoVaiTro;
            }

            return DB::table('user_role')
                ->join('role_permission', 'role_permission.role_id', '=', 'user_role.role_id')
                ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
                ->where('user_role.user_id', $this->id)
                ->distinct()
                ->orderBy('permissions.ma_quyen')
                ->pluck('permissions.ma_quyen')
                ->all();
        });
    }

    public function coQuyen(string $maQuyen): bool
    {
        if ($this->laAdmin()) {
            return true;
        }

        return in_array($maQuyen, $this->danhSachMaQuyen(), true);
    }

    /** @param array<int, string> $cacQuyen */
    public function coBatKyQuyen(array $cacQuyen): bool
    {
        if ($this->laAdmin()) {
            return true;
        }

        $quyen = $this->danhSachMaQuyen();

        foreach ($cacQuyen as $ma) {
            if (in_array($ma, $quyen, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Trả danh sách mã vai trò RBAC hiệu lực của tài khoản (cache 10 phút).
     * Fallback về `users.vai_tro` khi chưa có bản ghi `user_role` để tương thích ngược.
     *
     * @return array<int, string>
     */
    public function danhSachMaVaiTroRbac(): array
    {
        if ($this->memoVaiTroRbac !== null) {
            return $this->memoVaiTroRbac;
        }

        $macDinh = $this->vai_tro ? [$this->vai_tro] : [];

        if (! self::coBangRbac('user_role') || ! self::coBangRbac('roles')) {
            return $this->memoVaiTroRbac = $macDinh;
        }

        return $this->memoVaiTroRbac = Cache::remember("rbac:user:{$this->id}:roles", 600, function () use ($macDinh): array {
            $roles = DB::table('user_role')
                ->join('roles', 'roles.id', '=', 'user_role.role_id')
                ->where('user_role.user_id', $this->id)
                ->distinct()
                ->orderBy('roles.ma_vai_tro')
                ->pluck('roles.ma_vai_tro')
                ->all();

            return $roles !== [] ? $roles : $macDinh;
        });
    }

    public function coVaiTroRbac(string $maVaiTro): bool
    {
        return in_array($maVaiTro, $this->danhSachMaVaiTroRbac(), true);
    }

    public function coVaiTroQuanTri(): bool
    {
        if ($this->laAdmin()) {
            return true;
        }

        $roles = $this->danhSachMaVaiTroRbac();
        foreach ([Role::PHONG_DAO_TAO, Role::PHONG_KHAO_THI, Role::TRUONG_KHOA] as $ma) {
            if (in_array($ma, $roles, true)) {
                return true;
            }
        }

        return $this->coBatKyQuyen([
            'catalog.manage',
            'students.manage',
            'sections.manage',
            'sessions.manage',
            'enrollments.override',
            'exams.manage',
            'exams.auto_schedule',
            'grades.unlock',
            'users.manage',
            'roles.manage',
            'menus.manage',
            'settings.manage',
            'audit_logs.view',
            'trash.restore',
        ]);
    }

    /** @return array<int, int> */
    public function phamViKhoaIds(): array
    {
        if ($this->memoPhamViKhoaIds !== null) {
            return $this->memoPhamViKhoaIds;
        }

        if (! self::coBangRbac('user_role')) {
            return $this->memoPhamViKhoaIds = [];
        }

        return $this->memoPhamViKhoaIds = Cache::remember("rbac:user:{$this->id}:khoa_ids", 600, function (): array {
            return DB::table('user_role')
                ->where('user_id', $this->id)
                ->whereNotNull('khoa_id')
                ->distinct()
                ->pluck('khoa_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    public function xoaCacheQuyen(): void
    {
        $this->memoVaiTroRbac = null;
        $this->memoQuyenRbac = null;
        $this->memoPhamViKhoaIds = null;
        Cache::forget("rbac:user:{$this->id}:permissions");
        Cache::forget("rbac:user:{$this->id}:khoa_ids");
        Cache::forget("rbac:user:{$this->id}:roles");
    }

    /** @return array<int, string> */
    public static function quyenMacDinhTheoVaiTro(?string $vaiTro): array
    {
        return match ($vaiTro) {
            self::ADMIN => [
                'catalog.manage',
                'students.view',
                'students.manage',
                'lecturers.view',
                'sections.view',
                'sections.manage',
                'enrollments.view',
                'enrollments.override',
                'sessions.manage',
                'attendance.manage',
                'grades.view',
                'grades.edit',
                'grades.lock',
                'grades.unlock',
                'exams.view',
                'exams.manage',
                'exams.auto_schedule',
                'users.manage',
                'roles.manage',
                'menus.manage',
                'settings.manage',
                'audit_logs.view',
                'trash.restore',
            ],
            self::GIANG_VIEN => [
                'students.view',
                'lecturers.view',
                'sections.view',
                'enrollments.view',
                'attendance.manage',
                'grades.view',
                'grades.edit',
                'grades.lock',
                'exams.view',
            ],
            self::SINH_VIEN => [
                'lecturers.view',
                'sections.view',
                'enrollments.self',
                'grades.self',
                'attendance.self',
                'exams.view',
            ],
            default => [],
        };
    }

    public function laAdmin(): bool
    {
        return in_array(Role::ADMIN, $this->danhSachMaVaiTroRbac(), true);
    }

    public function laGiangVien(): bool
    {
        return in_array(self::GIANG_VIEN, $this->danhSachMaVaiTroRbac(), true);
    }

    public function laSinhVien(): bool
    {
        return in_array(self::SINH_VIEN, $this->danhSachMaVaiTroRbac(), true);
    }

    public function tenVaiTro(): string
    {
        return self::VAI_TRO[$this->vai_tro] ?? $this->vai_tro;
    }
}
