<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tầng Cache (Redis / Store cấu hình) có fallback an toàn:
 * nếu Redis chưa bật hoặc gặp sự cố mạng, mọi lời gọi đều rơi về DB
 * bình thường và không làm gián đoạn API.
 */
class CacheLopHocPhanService
{
    /**
     * @template T
     *
     * @param  callable(): T  $resolver
     * @return array{payload: T, hit: bool}
     */
    public function rememberDanhSachLopMo(string $keyHash, ?int $hocKyId, callable $resolver): array
    {
        $ttl = max(1, (int) config('qllh.sections_cache_ttl', 8));
        $cacheKey = $this->taoKeyDanhSachLop($keyHash, $hocKyId);

        if ($cacheKey !== null) {
            try {
                $cached = Cache::get($cacheKey);
                if ($cached !== null) {
                    return ['payload' => $cached, 'hit' => true];
                }
            } catch (Throwable) {
                // Redis mất kết nối → rơi về resolver DB.
            }
        }

        $payload = $resolver();

        if ($cacheKey !== null) {
            try {
                Cache::put($cacheKey, $payload, $ttl);
            } catch (Throwable) {
                // Bỏ qua lỗi ghi cache.
            }
        }

        return ['payload' => $payload, 'hit' => false];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $resolver
     * @return T
     */
    public function rememberBuoiHocLop(int $lopHocPhanId, callable $resolver): mixed
    {
        $ttl = max(1, (int) config('qllh.metadata_cache_ttl', 60));
        $key = "qllh:lop:{$lopHocPhanId}:buoi_hoc";

        try {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        } catch (Throwable) {
            return $resolver();
        }

        $data = $resolver();

        try {
            Cache::put($key, $data, $ttl);
        } catch (Throwable) {
            // Bỏ qua lỗi ghi cache.
        }

        return $data;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $resolver
     * @return T
     */
    public function rememberMonChuongTrinh(int $nganhId, string $khoaHoc, callable $resolver): mixed
    {
        $ttl = max(1, (int) config('qllh.metadata_cache_ttl', 60));
        $key = 'qllh:ctdt:'.sha1("{$nganhId}|{$khoaHoc}");

        try {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        } catch (Throwable) {
            return $resolver();
        }

        $data = $resolver();

        try {
            Cache::put($key, $data, $ttl);
        } catch (Throwable) {
            // Bỏ qua lỗi ghi cache.
        }

        return $data;
    }

    public function xoaCacheHocKy(?int $hocKyId = null): void
    {
        try {
            $this->tangVersion('qllh:sections:v:unscoped');

            if ($hocKyId === null) {
                $this->tangVersion('qllh:sections:v:global');
            } else {
                $this->tangVersion("qllh:sections:v:hk:{$hocKyId}");
            }
        } catch (Throwable) {
            // Bỏ qua lỗi xóa cache.
        }
    }

    public function xoaCacheLop(int $lopHocPhanId, ?int $hocKyId = null): void
    {
        try {
            Cache::forget("qllh:lop:{$lopHocPhanId}:buoi_hoc");
        } catch (Throwable) {
            // Bỏ qua lỗi xóa cache.
        }

        $this->xoaCacheHocKy($hocKyId);
    }

    public function xoaCacheChuongTrinh(int $nganhId, string $khoaHoc): void
    {
        try {
            Cache::forget('qllh:ctdt:'.sha1("{$nganhId}|{$khoaHoc}"));
        } catch (Throwable) {
            // Bỏ qua lỗi xóa cache.
        }
    }

    private function taoKeyDanhSachLop(string $keyHash, ?int $hocKyId): ?string
    {
        try {
            $vGlobal = (int) Cache::get('qllh:sections:v:global', 1);
            if ($hocKyId !== null) {
                $vHk = (int) Cache::get("qllh:sections:v:hk:{$hocKyId}", 1);

                return "qllh:sections:data:g{$vGlobal}:hk{$hocKyId}:v{$vHk}:{$keyHash}";
            }

            $vUnscoped = (int) Cache::get('qllh:sections:v:unscoped', 1);

            return "qllh:sections:data:g{$vGlobal}:all{$vUnscoped}:{$keyHash}";
        } catch (Throwable) {
            return null;
        }
    }

    private function tangVersion(string $versionKey): void
    {
        $hienTai = (int) Cache::get($versionKey, 1);
        Cache::put($versionKey, $hienTai + 1, 86400);
    }
}
