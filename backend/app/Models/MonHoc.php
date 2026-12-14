<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MonHoc extends Model
{
    use HasFactory, SoftDeletes;

    public const LY_THUYET = 'LY_THUYET';

    public const THUC_HANH = 'THUC_HANH';

    public const DO_AN = 'DO_AN';

    public const THUC_TAP = 'THUC_TAP';

    public const LOAI_HOC_PHAN = [
        self::LY_THUYET,
        self::THUC_HANH,
        self::DO_AN,
        self::THUC_TAP,
    ];

    protected $table = 'mon_hoc';

    protected $fillable = [
        'ma_mon',
        'khoa_id',
        'ten_mon',
        'so_tin_chi',
        'so_tiet_ly_thuyet',
        'so_tiet_thuc_hanh',
        'loai_hoc_phan',
        'mo_ta',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'so_tin_chi' => 'integer',
            'so_tiet_ly_thuyet' => 'integer',
            'so_tiet_thuc_hanh' => 'integer',
            'trang_thai' => 'boolean',
        ];
    }

    public function lopHocPhan(): HasMany
    {
        return $this->hasMany(LopHocPhan::class);
    }

    public function chuongTrinhMon(): HasMany
    {
        return $this->hasMany(ChuongTrinhMon::class, 'mon_hoc_id');
    }

    public function khoa(): BelongsTo
    {
        return $this->belongsTo(Khoa::class);
    }

    public function xoaBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function khoiPhucBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    public function scopeDangHoatDong(Builder $query): Builder
    {
        return $query->where('trang_thai', true);
    }

    public function laDoAn(): bool
    {
        return $this->loai_hoc_phan === self::DO_AN
            || ((int) ($this->so_tiet_ly_thuyet ?? 0) === 0 && str_contains(mb_strtolower((string) $this->ten_mon, 'UTF-8'), 'đồ án'));
    }

    public function laDoAnTotNghiep(): bool
    {
        return str_contains(mb_strtolower((string) $this->ten_mon, 'UTF-8'), 'đồ án tốt nghiệp');
    }

    public function laThucTapTotNghiep(): bool
    {
        return $this->loai_hoc_phan === self::THUC_TAP
            || str_contains(mb_strtolower((string) $this->ten_mon, 'UTF-8'), 'thực tập tốt nghiệp');
    }

    public function chiNhapDiemTongKet(): bool
    {
        return in_array($this->loai_hoc_phan, [self::DO_AN, self::THUC_TAP], true)
            || $this->laDoAn()
            || $this->laThucTapTotNghiep();
    }

    public function tongSoTiet(): int
    {
        $tong = (int) ($this->so_tiet_ly_thuyet ?? 0) + (int) ($this->so_tiet_thuc_hanh ?? 0);

        return $tong > 0 ? $tong : max(1, (int) $this->so_tin_chi) * 15;
    }

    public static function suyRaLoaiHocPhan(string $tenMon, int $soTietLyThuyet, int $soTietThucHanh): string
    {
        $tenLower = mb_strtolower($tenMon, 'UTF-8');

        return match (true) {
            str_contains($tenLower, 'thực tập tốt nghiệp') => self::THUC_TAP,
            $soTietLyThuyet === 0 && str_contains($tenLower, 'đồ án') => self::DO_AN,
            $soTietLyThuyet === 0 && $soTietThucHanh > 0 => self::THUC_HANH,
            default => self::LY_THUYET,
        };
    }
}
