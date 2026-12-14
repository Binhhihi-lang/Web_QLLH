<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class LopHocPhan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lop_hoc_phan';

    public const OPEN = 'OPEN';

    public const CLOSED = 'CLOSED';

    public const CANCELLED = 'CANCELLED';

    protected $fillable = [
        'ma_lop_hp',
        'mon_hoc_id',
        'hoc_ky_id',
        'giang_vien_id',
        'si_so_toi_da',
        'si_so_hien_tai',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'si_so_toi_da' => 'integer',
            'si_so_hien_tai' => 'integer',
            'chot_diem_luc' => 'datetime',
        ];
    }

    public function monHoc(): BelongsTo
    {
        return $this->belongsTo(MonHoc::class);
    }

    public function hocKy(): BelongsTo
    {
        return $this->belongsTo(HocKy::class);
    }

    public function giangVien(): BelongsTo
    {
        return $this->belongsTo(GiangVien::class);
    }

    public function buoiHoc(): HasMany
    {
        return $this->hasMany(BuoiHoc::class);
    }

    public function dangKyHocPhan(): HasMany
    {
        return $this->hasMany(DangKyHocPhan::class);
    }

    public function chotDiemBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chot_diem_boi');
    }

    public function xoaBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function khoiPhucBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    public function daChotDiem(): bool
    {
        return $this->chot_diem_luc !== null;
    }

    /**
     * Đọc sĩ số hiện tại từ cột denormalized `si_so_hien_tai` (cập nhật nguyên tử
     * khi đăng ký / hủy đăng ký để tránh COUNT(*) trên mỗi request).
     */
    public function siSoHienTai(): int
    {
        return (int) ($this->attributes['si_so_hien_tai'] ?? 0);
    }

    /**
     * Đồng bộ lại `si_so_hien_tai` từ bảng `dang_ky_hoc_phan` (dùng trong seeder/command).
     *
     * @param  list<int>|null  $lopIds
     */
    public static function dongBoSiSoHienTai(?array $lopIds = null): int
    {
        $sql = '
            UPDATE lop_hoc_phan
            SET si_so_hien_tai = (
                SELECT COUNT(*)
                FROM dang_ky_hoc_phan
                WHERE dang_ky_hoc_phan.lop_hoc_phan_id = lop_hoc_phan.id
                  AND dang_ky_hoc_phan.trang_thai = ?
            )
        ';
        $bindings = [DangKyHocPhan::ACTIVE];

        if ($lopIds !== null && $lopIds !== []) {
            $placeholders = implode(',', array_fill(0, count($lopIds), '?'));
            $sql .= " WHERE id IN ({$placeholders})";
            $bindings = [...$bindings, ...$lopIds];
        }

        return DB::update($sql, $bindings);
    }

    public function conCho(): int
    {
        return max(0, $this->si_so_toi_da - $this->siSoHienTai());
    }

    public function scopeDangMo(Builder $query): Builder
    {
        return $query->where('trang_thai', self::OPEN);
    }
}
