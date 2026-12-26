<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanLy\BulkRequest;
use App\Http\Requests\QuanLy\GiangVienRequest;
use App\Http\Requests\QuanLy\TrangThaiRequest;
use App\Http\Resources\GiangVienLienHeResource;
use App\Http\Resources\GiangVienResource;
use App\Models\GiangVien;
use App\Models\Role;
use App\Services\QuanLyHoSoService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GiangVienController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly QuanLyHoSoService $service) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'in:10,25,50,100'],
            'q' => ['sometimes', 'string', 'max:255'],
            'sort_by' => ['sometimes', 'in:id,ma_gv,ho_ten,email,nganh_id,trang_thai'],
            'sort_dir' => ['sometimes', 'in:asc,desc'],
            'nganh_id' => ['sometimes', 'integer'],
            'khoa_id' => ['sometimes', 'integer'],
            'trang_thai' => ['sometimes', 'in:true,false,1,0'],
        ]);

        $nguoiDung = $request->user();
        $laSinhVien = $nguoiDung->laSinhVien();
        $coQuyenToanTruong = $nguoiDung->laAdmin()
            || $nguoiDung->coQuyen('catalog.manage')
            || $nguoiDung->coVaiTroRbac(Role::PHONG_DAO_TAO)
            || $nguoiDung->coVaiTroRbac(Role::PHONG_KHAO_THI);

        $query = GiangVien::query()
            // Sinh viên chỉ nhận khối liên hệ (không có `nganh`), nạp `nganh.khoa`
            // cho họ là hai truy vấn thừa mỗi lần tải trang.
            ->with($laSinhVien ? ['user'] : ['user', 'nganh.khoa'])
            ->when(! $laSinhVien && ! $coQuyenToanTruong && $nguoiDung->coVaiTroRbac(Role::TRUONG_KHOA) && $nguoiDung->phamViKhoaIds() !== [], function ($q) use ($nguoiDung) {
                $phamViKhoa = $nguoiDung->phamViKhoaIds();
                $gvId = $nguoiDung->giangVien?->id;
                $q->where(function ($sub) use ($phamViKhoa, $gvId) {
                    $sub->whereHas('nganh', fn ($nganh) => $nganh->whereIn('khoa_id', $phamViKhoa));
                    if ($gvId !== null) {
                        $sub->orWhere('id', $gvId);
                    }
                });
            })
            ->when($request->filled('q'), fn ($q) => $q->where(function ($tim) use ($request) {
                $tuKhoa = '%'.$request->string('q')->toString().'%';
                $tim->where('ma_gv', 'like', $tuKhoa)
                    ->orWhere('ho_ten', 'like', $tuKhoa)
                    ->orWhere('email', 'like', $tuKhoa)
                    ->orWhere('so_dien_thoai', 'like', $tuKhoa);
            }))
            // Lọc theo ngành trực tiếp, theo khoa thì đi qua quan hệ ngành.
            ->when($request->filled('nganh_id'), fn ($q) => $q->where('nganh_id', $request->integer('nganh_id')))
            ->when($request->filled('khoa_id'), fn ($q) => $q->whereHas(
                'nganh',
                fn ($nganh) => $nganh->where('khoa_id', $request->integer('khoa_id')),
            ))
            ->when($request->has('trang_thai'), fn ($q) => $q->where('trang_thai', $request->boolean('trang_thai')))
            ->orderBy($request->input('sort_by', 'id'), $request->input('sort_dir', 'asc'));

        if ($laSinhVien) {
            return $this->successPhanTrang(
                GiangVienLienHeResource::collection($query->paginate($request->integer('per_page', 10))->withQueryString()),
            );
        }

        return $this->successPhanTrang(
            GiangVienResource::collection($query->paginate($request->integer('per_page', 10))->withQueryString()),
        );
    }

    public function store(GiangVienRequest $request): JsonResponse
    {
        [$giangVien, $matKhau] = $this->service->taoGiangVien($request->validated());
        $data = (new GiangVienResource($giangVien))->resolve($request);
        $data['mat_khau_ban_dau'] = $matKhau;

        return $this->success($data, 'Tạo giảng viên thành công.', 201);
    }

    public function show(Request $request, GiangVien $giangVien): JsonResponse
    {
        // Sinh viên chỉ cần thông tin liên hệ để hỏi về lịch học/điểm (popup tên giảng viên).
        if ($request->user()->laSinhVien()) {
            return $this->success(new GiangVienLienHeResource($giangVien->load('user')));
        }

        $nguoiDung = $request->user();
        $coQuyenToanTruong = $nguoiDung->laAdmin()
            || $nguoiDung->coQuyen('catalog.manage')
            || $nguoiDung->coVaiTroRbac(Role::PHONG_DAO_TAO)
            || $nguoiDung->coVaiTroRbac(Role::PHONG_KHAO_THI);

        if ($nguoiDung->coVaiTroRbac(Role::TRUONG_KHOA) && ! $coQuyenToanTruong) {
            $phamVi = $nguoiDung->phamViKhoaIds();
            $giangVien->loadMissing('nganh');
            $trongKhoa = $giangVien->nganh !== null && in_array((int) $giangVien->nganh->khoa_id, $phamVi, true);
            $laChinhMinh = $nguoiDung->giangVien?->is($giangVien) ?? false;
            if (! $trongKhoa && ! $laChinhMinh) {
                throw new AuthorizationException;
            }
        } elseif (! $coQuyenToanTruong) {
            // Giảng viên xem hồ sơ của chính mình nhận đủ thông tin; xem đồng nghiệp
            // trả về khối liên hệ giống sinh viên thay vì 403.
            $laChinhMinh = $nguoiDung->giangVien?->is($giangVien) ?? false;
            if (! $laChinhMinh) {
                return $this->success(new GiangVienLienHeResource($giangVien->load('user')));
            }
        }

        return $this->success(new GiangVienResource($giangVien->load(['user', 'nganh'])));
    }

    public function update(GiangVienRequest $request, GiangVien $giangVien): JsonResponse
    {
        $this->kiemTraSoHuu($request, $giangVien);

        if ($request->user()->laGiangVien() && ! $request->user()->coQuyen('catalog.manage')) {
            $duLieu = $request->validated();
            if (array_key_exists('avatar_url', $duLieu)) {
                $giangVien->user?->update(['avatar_url' => $duLieu['avatar_url']]);
                unset($duLieu['avatar_url']);
            }
            $giangVien->update($duLieu);
            $giangVien = $giangVien->fresh(['user', 'nganh']);
        } else {
            $giangVien = $this->service->capNhatGiangVien($giangVien, $request->validated());
        }

        return $this->success(new GiangVienResource($giangVien), 'Cập nhật giảng viên thành công.');
    }

    public function destroy(GiangVien $giangVien): JsonResponse
    {
        $this->service->xoaGiangVien($giangVien);

        return $this->success(null, 'Xóa giảng viên thành công.');
    }

    public function capNhatTrangThai(TrangThaiRequest $request, GiangVien $giangVien): JsonResponse
    {
        $giangVien = $this->service->doiTrangThaiGiangVien($giangVien, $request->boolean('trang_thai'));

        return $this->success(new GiangVienResource($giangVien), 'Cập nhật trạng thái thành công.');
    }

    public function capNhatTrangThaiHangLoat(BulkRequest $request): JsonResponse
    {
        $chiTiet = $this->service->doiTrangThaiGiangVienHangLoat(
            $request->validated('ids'),
            $request->boolean('trang_thai'),
        );

        return $this->phanHoiKetQuaHangLoat($chiTiet);
    }

    public function xoaHangLoat(BulkRequest $request): JsonResponse
    {
        $chiTiet = $this->service->xoaGiangVienHangLoat($request->validated('ids'));

        return $this->phanHoiKetQuaHangLoat($chiTiet);
    }

    private function kiemTraSoHuu(Request $request, GiangVien $giangVien): void
    {
        if ($request->user()->laAdmin() || $request->user()->coQuyen('catalog.manage')) {
            return;
        }

        $hoSoHienTai = $request->user()->giangVien;

        if (! $request->user()->laGiangVien() || $hoSoHienTai === null || $hoSoHienTai->isNot($giangVien)) {
            throw new AuthorizationException;
        }
    }

    private function phanHoiKetQuaHangLoat(array $chiTiet): JsonResponse
    {
        $thanhCong = count(array_filter($chiTiet, fn ($dong) => $dong['ket_qua'] === 'THANH_CONG'));

        return $this->success([
            'thanh_cong' => $thanhCong,
            'that_bai' => count($chiTiet) - $thanhCong,
            'chi_tiet' => $chiTiet,
        ], 'Đã xử lý '.count($chiTiet).' bản ghi.');
    }
}
