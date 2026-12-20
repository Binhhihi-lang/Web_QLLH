<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanLy\MenuRequest;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Models\NhatKy;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    use ApiResponseTrait;

    /**
     * Bản đồ đường dẫn menu nội bộ → quyền RBAC cần thiết để hiển thị
     * cho các vai trò phòng ban / trưởng khoa / vai trò mở rộng.
     *
     * @var array<string, array<int, string>>
     */
    private const QUYEN_THEO_URL = [
        '/lop-hoc-phan' => ['sections.view'],
        '/dang-ky' => ['enrollments.override'],
        '/diem-danh' => ['attendance.manage'],
        '/diem' => ['grades.view', 'grades.edit'],
        '/sinh-vien' => ['students.view'],
        '/giang-vien' => ['lecturers.view'],
        '/lop-hanh-chinh' => ['students.view'],
        '/mon-hoc' => ['sections.view', 'catalog.manage'],
        '/hoc-ky' => ['sections.view', 'catalog.manage'],
        '/phong-hoc' => ['catalog.manage', 'attendance.manage', 'exams.manage'],
        '/khoa' => ['catalog.manage'],
        '/nganh' => ['catalog.manage'],
        '/chuong-trinh-dao-tao' => ['catalog.manage'],
        '/lich-thi' => ['exams.view'],
        '/nguoi-dung' => ['users.manage'],
        '/phan-quyen' => ['roles.manage'],
        '/menu' => ['menus.manage'],
        '/cau-hinh' => ['settings.manage'],
        '/nhat-ky' => ['audit_logs.view'],
        '/thung-rac' => ['trash.restore'],
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'vi_tri' => ['sometimes', 'string', Rule::in(array_keys(Menu::VI_TRI))],
        ]);

        $nguoiDung = $request->user();

        // `$request->boolean()` nhận true/1/on/yes (và false/0/off/no) — quy ước
        // duy nhất cho tham số này, không dùng rule `boolean` vì query string
        // luôn là chuỗi nên `?quan_ly=true` sẽ bị 422 oan.
        $quanLy = $request->boolean('quan_ly');
        if ($quanLy && ! $nguoiDung->coQuyen('menus.manage')) {
            return $this->error('Bạn không có quyền quản lý danh sách menu.', 403, 'FORBIDDEN');
        }

        $query = Menu::query();
        if ($quanLy) {
            $query->orderBy('vi_tri')->orderBy('thu_tu')->orderBy('id');
        } else {
            $query->where('trang_thai', true)->orderBy('thu_tu')->orderBy('id');
        }

        if ($request->filled('vi_tri')) {
            $query->where('vi_tri', $request->string('vi_tri')->toString());
        }

        $menus = $query->get();

        if (! $quanLy) {
            $vaiTroRbac = $nguoiDung->danhSachMaVaiTroRbac();
            $laAdmin = $nguoiDung->laAdmin();
            $cacVaiTroChinh = array_values(array_unique(array_filter([
                $nguoiDung->vai_tro,
                ...$vaiTroRbac,
                $laAdmin ? User::ADMIN : null,
            ])));

            $menus = $menus->filter(function (Menu $menu) use ($nguoiDung, $cacVaiTroChinh, $laAdmin): bool {
                // Kiểm tra nhanh theo vai trò truyền thống (ADMIN, GIANG_VIEN, SINH_VIEN).
                foreach ($cacVaiTroChinh as $vt) {
                    if ($menu->hienThiVoi($vt)) {
                        // Không hiển thị các mục chỉ dành riêng cho SINH_VIEN nếu tài khoản không phải SINH_VIEN.
                        if (! $nguoiDung->laSinhVien() && ! empty($menu->vai_tro) && $menu->vai_tro === [User::SINH_VIEN]) {
                            continue;
                        }

                        return true;
                    }
                }

                // Với các vai trò RBAC mở rộng / phòng ban / trưởng khoa: kiểm tra theo quyền thực tế.
                if (! $laAdmin && isset(self::QUYEN_THEO_URL[$menu->url])) {
                    return $nguoiDung->coBatKyQuyen(self::QUYEN_THEO_URL[$menu->url]);
                }

                return false;
            })->values();
        }

        return $this->success(MenuResource::collection($menus)->resolve($request));
    }

    public function store(MenuRequest $request): JsonResponse
    {
        $menu = Menu::query()->create($request->validated());

        return $this->success(new MenuResource($menu), 'Tạo menu thành công.', 201);
    }

    public function show(Menu $menu): JsonResponse
    {
        return $this->success(new MenuResource($menu));
    }

    public function update(MenuRequest $request, Menu $menu): JsonResponse
    {
        $menu->update($request->validated());

        return $this->success(new MenuResource($menu->fresh()), 'Cập nhật menu thành công.');
    }

    public function destroy(Request $request, Menu $menu): JsonResponse
    {
        DB::transaction(function () use ($request, $menu): void {
            $menu->deleted_by = $request->user()->id;
            $menu->save();
            $menu->delete();

            NhatKy::ghi(
                'menu',
                $menu->id,
                NhatKy::XOA,
                nguoiThucHienId: $request->user()->id,
            );
        });

        return $this->success(null, 'Xóa menu thành công.');
    }
}
