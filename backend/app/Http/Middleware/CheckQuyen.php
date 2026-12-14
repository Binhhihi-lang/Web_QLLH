<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kiểm tra quyền hạn RBAC theo mã quyền (`module.action`).
 *
 * Cách dùng trong route:
 *   ->middleware('quyen:roles.manage')
 *   ->middleware('quyen:grades.view,grades.edit') // có ít nhất một quyền
 */
class CheckQuyen
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$cacQuyen): Response
    {
        $nguoiDung = $request->user();

        if ($nguoiDung === null) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa đăng nhập hoặc phiên đã hết hạn.',
                'ma_loi' => 'UNAUTHENTICATED',
                'errors' => null,
            ], 401);
        }

        if (! $nguoiDung->coBatKyQuyen($cacQuyen)) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền thực hiện chức năng này.',
                'ma_loi' => 'FORBIDDEN',
                'errors' => null,
            ], 403);
        }

        return $next($request);
    }
}
