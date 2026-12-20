<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\QuanLyPhanQuyenService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhanQuyenController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly QuanLyPhanQuyenService $service) {}

    public function danhSachVaiTro(): JsonResponse
    {
        return $this->success($this->service->danhSachVaiTro());
    }

    public function danhSachQuyen(): JsonResponse
    {
        return $this->success($this->service->danhSachQuyen());
    }

    public function taoVaiTro(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'ma_vai_tro' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_]+$/', 'unique:roles,ma_vai_tro'],
            'ten_vai_tro' => ['required', 'string', 'max:100'],
            'mo_ta' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        return $this->success(
            $this->service->taoVaiTro($duLieu, $request->user()->id),
            'Tạo vai trò thành công.',
            201,
        );
    }

    public function capNhatVaiTro(Request $request, Role $role): JsonResponse
    {
        $duLieu = $request->validate([
            'ten_vai_tro' => ['sometimes', 'required', 'string', 'max:100'],
            'mo_ta' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        return $this->success(
            $this->service->capNhatVaiTro($role, $duLieu, $request->user()->id),
            'Cập nhật vai trò thành công.',
        );
    }

    public function xoaVaiTro(Request $request, Role $role): JsonResponse
    {
        $this->service->xoaVaiTro($role, $request->user()->id);

        return $this->success(null, 'Xóa vai trò thành công.');
    }

    public function xemVaiTroNguoiDung(User $user): JsonResponse
    {
        return $this->success($this->service->layPhanQuyenNguoiDung($user));
    }

    public function ganVaiTroNguoiDung(Request $request, User $user): JsonResponse
    {
        $duLieu = $request->validate([
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.role_id' => ['required', 'integer', 'exists:roles,id'],
            'assignments.*.khoa_id' => ['nullable', 'integer', 'exists:khoa,id'],
        ], [
            'assignments.min' => 'Tài khoản phải có ít nhất một vai trò.',
        ]);

        return $this->success(
            $this->service->ganVaiTroChoNguoiDung($user, $duLieu['assignments'], $request->user()->id),
            'Cập nhật phân quyền người dùng thành công.',
        );
    }
}
