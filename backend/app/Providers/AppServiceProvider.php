<?php

namespace App\Providers;

use App\Models\BuoiHoc;
use App\Models\Diem;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\SinhVien;
use App\Policies\DiemDanhPolicy;
use App\Policies\DiemPolicy;
use App\Policies\LopHanhChinhPolicy;
use App\Policies\LopHocPhanPolicy;
use App\Policies\SinhVienPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(LopHocPhan::class, LopHocPhanPolicy::class);
        Gate::policy(SinhVien::class, SinhVienPolicy::class);
        Gate::policy(LopHanhChinh::class, LopHanhChinhPolicy::class);
        Gate::policy(Diem::class, DiemPolicy::class);
        Gate::policy(BuoiHoc::class, DiemDanhPolicy::class);

        // ADMIN bỏ qua mọi kiểm tra Policy (FR-01.04).
        Gate::before(fn ($nguoiDung) => $nguoiDung->laAdmin() ? true : null);

        // Giới hạn tần suất toàn cục cho API: 120 request/phút mỗi tài khoản Sanctum (hoặc IP nếu chưa đăng nhập).
        // Phải dùng guard 'sanctum' vì throttleApi() chạy trước middleware auth:sanctum trên từng route;
        // nhờ đó hàng nghìn sinh viên chung Wi-Fi/NAT trường (1 IP) không bị gom chung bucket.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            (int) config('rate_limit.api_per_minute'),
        )->by($request->user('sanctum')?->id ? 'user|'.$request->user('sanctum')->id : 'ip|'.$request->ip()));

        RateLimiter::for('dang-nhap', function (Request $request) {
            $dinhDanh = Str::lower(trim((string) ($request->input('email') ?: $request->input('ma_sv') ?: 'guest')));

            return [
                Limit::perMinute(
                    (int) config('rate_limit.login_per_minute'),
                )->by($dinhDanh.'|'.$request->ip()),
                Limit::perMinute(
                    (int) config('rate_limit.login_ip_per_minute'),
                )->by('ip|'.$request->ip()),
            ];
        });
    }
}
