<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\LoiNghiepVu;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DangNhapRequest;
use App\Http\Requests\Auth\DoiMatKhauRequest;
use App\Http\Resources\NguoiDungResource;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponseTrait;

    /**
     * FR-01.01 — Đăng nhập, trả Bearer token Sanctum hạn 7 ngày.
     */
    public function dangNhap(DangNhapRequest $request): JsonResponse
    {
        $duLieu = $request->validated();
        $truyVanNguoiDung = User::query();

        if (isset($duLieu['ma_sv'])) {
            $truyVanNguoiDung
                ->where('vai_tro', User::SINH_VIEN)
                ->whereHas('sinhVien', fn ($truyVan) => $truyVan->where('ma_sv', $duLieu['ma_sv']));
        } else {
            $truyVanNguoiDung->where('email', $duLieu['email']);
        }

        $nguoiDung = $truyVanNguoiDung->first();

        if ($nguoiDung === null || ! Hash::check($duLieu['password'], $nguoiDung->password)) {
            throw new LoiNghiepVu('AUTH_INVALID', 'Thông tin đăng nhập không đúng.', 401);
        }

        if (! in_array($nguoiDung->vai_tro, [User::ADMIN, User::GIANG_VIEN, User::SINH_VIEN], true)) {
            throw new LoiNghiepVu('FORBIDDEN', 'Tài khoản chưa được phân quyền vai trò trong hệ thống.', 403);
        }

        if (! empty($duLieu['vai_tro'])) {
            $vaiTroCong = $duLieu['vai_tro'];
            $hopLeCong = match ($vaiTroCong) {
                User::ADMIN => $nguoiDung->coVaiTroQuanTri(),
                User::GIANG_VIEN => $nguoiDung->vai_tro === User::GIANG_VIEN || $nguoiDung->coVaiTroRbac(User::GIANG_VIEN),
                User::SINH_VIEN => $nguoiDung->vai_tro === User::SINH_VIEN,
                default => false,
            };

            if (! $hopLeCong) {
                throw new LoiNghiepVu(
                    'ROLE_MISMATCH',
                    'Tài khoản không thuộc vai trò của cổng đăng nhập này. Vui lòng chọn đúng cổng đăng nhập.',
                    403,
                );
            }
        }

        if (! $nguoiDung->trang_thai) {
            throw new LoiNghiepVu('ACCOUNT_LOCKED', 'Tài khoản của bạn đã bị khóa.', 403);
        }

        $token = $nguoiDung->createToken('spa')->plainTextToken;
        $hanPhut = (int) config('sanctum.expiration');

        // Nạp hồ sơ ngay: FE dùng `ho_so` để biết giảng viên nào là chính mình
        // (nút Sửa hồ sơ, route `ownTeacherProfile`). Thiếu nó thì cả phiên chỉ
        // có `ho_so: null` vì `authGuard` thấy người dùng đã có nên không gọi
        // lại `/auth/me`.
        $nguoiDung->load(['sinhVien.lopHanhChinh.nganh', 'giangVien']);

        return $this->success([
            'token' => $token,
            'het_han_luc' => now()->addMinutes($hanPhut)->format('Y-m-d H:i:s'),
            'nguoi_dung' => new NguoiDungResource($nguoiDung),
        ], 'Đăng nhập thành công.');
    }

    /**
     * FR-01.02 — Thu hồi token hiện tại.
     */
    public function dangXuat(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Đăng xuất thành công.');
    }

    /**
     * Trả thông tin người dùng đang đăng nhập kèm hồ sơ.
     */
    public function toi(Request $request): JsonResponse
    {
        return $this->success(new NguoiDungResource($request->user()->load(['sinhVien.lopHanhChinh.nganh', 'giangVien'])));
    }

    /**
     * FR-01.05 — Đổi mật khẩu, phải nhập mật khẩu cũ. Thu hồi mọi token khác.
     */
    public function doiMatKhau(DoiMatKhauRequest $request): JsonResponse
    {
        $nguoiDung = $request->user();

        if (! Hash::check($request->validated('mat_khau_cu'), $nguoiDung->password)) {
            throw new LoiNghiepVu(
                'VALIDATION_ERROR',
                'Dữ liệu không hợp lệ.',
                422,
                ['mat_khau_cu' => ['Mật khẩu cũ không đúng.']],
            );
        }

        $nguoiDung->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        // Giữ token hiện tại, thu hồi các phiên đăng nhập khác.
        $tokenHienTai = $request->user()->currentAccessToken();
        $nguoiDung->tokens()->where('id', '!=', $tokenHienTai->id)->delete();

        return $this->success(null, 'Đổi mật khẩu thành công.');
    }
}
