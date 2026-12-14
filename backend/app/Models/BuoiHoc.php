<?php

namespace App\Models;

use App\Services\CacheLopHocPhanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BuoiHoc extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'buoi_hoc';

    public const SCHEDULED = 'SCHEDULED';

    public const DONE = 'DONE';

    public const CANCELLED = 'CANCELLED';

    public const HINH_THUC_LY_THUYET = 'LY_THUYET';

    public const HINH_THUC_THUC_HANH = 'THUC_HANH';

    public const HINH_THUC_TRUC_TUYEN = 'TRUC_TUYEN';

    public const HINH_THUC = [
        self::HINH_THUC_LY_THUYET,
        self::HINH_THUC_THUC_HANH,
        self::HINH_THUC_TRUC_TUYEN,
    ];

    protected $fillable = [
        'lop_hoc_phan_id',
        'ngay_hoc',
        'tiet_bat_dau',
        'tiet_ket_thuc',
        'gio_bat_dau',
        'gio_ket_thuc',
        'phong_hoc_id',
        'buoi_goc_id',
        'trang_thai',
        'hinh_thuc',
        'ly_do_huy',
    ];

    protected function casts(): array
    {
        return [
            'ngay_hoc' => 'date',
            'tiet_bat_dau' => 'integer',
            'tiet_ket_thuc' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $xoaCache = static function (BuoiHoc $buoi): void {
            if (app()->bound(CacheLopHocPhanService::class)) {
                app(CacheLopHocPhanService::class)->xoaCacheLop((int) $buoi->lop_hoc_phan_id);
            }
        };

        static::saved($xoaCache);
        static::deleted($xoaCache);
    }

    public function lopHocPhan(): BelongsTo
    {
        return $this->belongsTo(LopHocPhan::class);
    }

    public function phongHoc(): BelongsTo
    {
        return $this->belongsTo(PhongHoc::class);
    }

    public function diemDanh(): HasMany
    {
        return $this->hasMany(DiemDanh::class);
    }

    public function xoaBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /** Buổi gốc bị hủy mà buổi này dạy bù. */
    public function buoiGoc(): BelongsTo
    {
        return $this->belongsTo(self::class, 'buoi_goc_id');
    }

    public function buoiBu(): HasMany
    {
        return $this->hasMany(self::class, 'buoi_goc_id');
    }

    public function khoiPhucBoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    public function daDienRa(): bool
    {
        return $this->ngay_hoc->copy()->setTimeFromTimeString($this->gio_ket_thuc)->lt(now());
    }

    public function coTheDiemDanh(?User $user = null): bool
    {
        $lop = $this->lopHocPhan;
        $hocKy = $lop?->hocKy;

        if ($lop === null || $hocKy === null
            || $lop->trang_thai === LopHocPhan::CANCELLED
            || $hocKy->trang_thai === HocKy::CLOSED
            || $this->trang_thai === self::CANCELLED
            || $this->ngay_hoc->lt($hocKy->ngay_bat_dau)
            || $this->ngay_hoc->gt($hocKy->ngay_ket_thuc)) {
            return false;
        }

        $ketThucBuoi = $this->ngay_hoc->copy()->setTimeFromTimeString($this->gio_ket_thuc);
        if (now()->lt($ketThucBuoi)) {
            return false;
        }

        // FR-11.03: GIANG_VIEN chỉ được điểm danh / sửa điểm danh trong vòng N ngày
        // (mặc định 7 ngày) kể từ khi buổi học kết thúc. Quá hạn chỉ ADMIN được sửa.
        if ($user !== null && ! $user->laAdmin()) {
            $soNgay = $this->soNgayChoPhepDiemDanh($hocKy);
            $hanChot = $ketThucBuoi->copy()->addDays($soNgay);
            if (now()->gt($hanChot)) {
                return false;
            }
        }

        return true;
    }

    public function soNgayChoPhepDiemDanh(?HocKy $hocKy = null): int
    {
        $hocKy ??= $this->lopHocPhan?->hocKy;
        if ($hocKy !== null) {
            $soNgay = $hocKy->relationLoaded('quyDoiDiem')
                ? $hocKy->quyDoiDiem?->so_ngay_sua_diem_danh
                : $hocKy->quyDoiDiem()->value('so_ngay_sua_diem_danh');
            if ($soNgay !== null) {
                return (int) $soNgay;
            }
        }

        return (int) CauHinh::lay('diem.diem_danh.sua_trong_so_ngay', 7);
    }

    public function scopeSapDienRa(Builder $query): Builder
    {
        return $query
            ->where('trang_thai', self::SCHEDULED)
            ->whereRaw('TIMESTAMP(ngay_hoc, gio_ket_thuc) > ?', [now()]);
    }
}
