<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một môn trong chương trình đào tạo, kèm kỳ thứ và loại bắt buộc/tự chọn.
 *
 * `ky_thu = null` nghĩa là chưa gán kỳ — sinh viên không thấy môn này khi
 * đăng ký cho tới khi ADMIN gán (màn chi tiết CTĐT cảnh báo số môn chưa gán).
 */
class ChuongTrinhMon extends Model
{
    use HasFactory;

    public const BAT_BUOC = 'BAT_BUOC';

    public const TU_CHON = 'TU_CHON';

    public const DIEU_KIEN = 'DIEU_KIEN';

    /** @var list<string> */
    public const CAC_LOAI_MON = [
        self::BAT_BUOC,
        self::TU_CHON,
        self::DIEU_KIEN,
    ];

    protected $table = 'chuong_trinh_mon';

    protected $fillable = [
        'chuong_trinh_id',
        'mon_hoc_id',
        'ky_thu',
        'bat_buoc',
        'loai_mon',
        'nhom_tu_chon',
        'to_hop_tu_chon',
    ];

    protected function casts(): array
    {
        return [
            'chuong_trinh_id' => 'integer',
            'mon_hoc_id' => 'integer',
            'ky_thu' => 'integer',
            'bat_buoc' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ChuongTrinhMon $mon): void {
            if ($mon->loai_mon === null || $mon->loai_mon === '') {
                $mon->loai_mon = $mon->bat_buoc ? self::BAT_BUOC : self::TU_CHON;
            } elseif ($mon->loai_mon === self::BAT_BUOC && $mon->bat_buoc === false) {
                $mon->loai_mon = self::TU_CHON;
            } elseif ($mon->loai_mon === self::TU_CHON) {
                $mon->bat_buoc = false;
            } elseif ($mon->loai_mon === self::DIEU_KIEN) {
                $mon->bat_buoc = true;
            }
        });
    }

    public function chuongTrinh(): BelongsTo
    {
        return $this->belongsTo(ChuongTrinhDaoTao::class, 'chuong_trinh_id');
    }

    public function monHoc(): BelongsTo
    {
        return $this->belongsTo(MonHoc::class);
    }
}
