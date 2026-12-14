<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const ADMIN = 'ADMIN';

    public const GIANG_VIEN = 'GIANG_VIEN';

    public const SINH_VIEN = 'SINH_VIEN';

    public const PHONG_DAO_TAO = 'PHONG_DAO_TAO';

    public const PHONG_KHAO_THI = 'PHONG_KHAO_THI';

    public const TRUONG_KHOA = 'TRUONG_KHOA';

    protected $fillable = [
        'ma_vai_tro',
        'ten_vai_tro',
        'mo_ta',
        'la_he_thong',
    ];

    protected function casts(): array
    {
        return [
            'la_he_thong' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission', 'role_id', 'permission_id');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'role_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role', 'role_id', 'user_id')
            ->withPivot('khoa_id')
            ->withTimestamps();
    }
}
