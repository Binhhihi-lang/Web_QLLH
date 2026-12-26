<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanLy\CapNhatDiemHangLoatRequest;
use App\Http\Requests\QuanLy\LopHocPhanRequest;
use App\Http\Requests\QuanLy\MoKhoaDiemRequest;
use App\Http\Requests\QuanLy\TrangThaiLopRequest;
use App\Http\Resources\LopHocPhanResource;
use App\Models\BuoiHoc;
use App\Models\DangKyHocPhan;
use App\Models\LopHocPhan;
use App\Models\Role;
use App\Services\CacheLopHocPhanService;
use App\Services\QuanLyLopHocPhanService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * SCR-25 → SCR-29, SCR-40/SCR-41 — module lớp học phần.
 * Hợp đồng: docs/04-api-contract.md §10.
 */
class LopHocPhanController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly QuanLyLopHocPhanService $service,
        private readonly CacheLopHocPhanService $cacheLop,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('xemDanhSach', LopHocPhan::class);

        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'in:10,25,50,100'],
            'q' => ['sometimes', 'string', 'max:255'],
            'sort_by' => ['sometimes', 'in:id,ma_lop_hp,si_so_toi_da,trang_thai'],
            'sort_dir' => ['sometimes', 'in:asc,desc'],
            'hoc_ky_id' => ['sometimes', 'integer'],
            'mon_hoc_id' => ['sometimes', 'integer'],
            'giang_vien_id' => ['sometimes', 'integer'],
            'trang_thai' => ['sometimes', Rule::in([LopHocPhan::OPEN, LopHocPhan::CLOSED, LopHocPhan::CANCELLED])],
            'con_cho' => ['sometimes', 'in:true,false,1,0'],
        ]);

        $nguoiDung = $request->user();

        $coQuyenToanTruong = $nguoiDung->laAdmin()
            || $nguoiDung->coVaiTroRbac(Role::PHONG_DAO_TAO)
            || $nguoiDung->coVaiTroRbac(Role::PHONG_KHAO_THI);

        $thucThiTruyVan = function () use ($request, $nguoiDung, $coQuyenToanTruong): array {
            $truyVan = LopHocPhan::query()
                ->with($this->quanHeChiTiet());

            // FR-08.02 — phạm vi xem theo vai trò & RBAC Data Scope theo Khoa.
            if (! $coQuyenToanTruong) {
                if ($nguoiDung->coVaiTroRbac(Role::TRUONG_KHOA) && $nguoiDung->phamViKhoaIds() !== []) {
                    $phamViKhoa = $nguoiDung->phamViKhoaIds();
                    $gvId = $nguoiDung->giangVien?->id;
                    $truyVan->where(function ($q) use ($phamViKhoa, $gvId) {
                        $q->whereHas('monHoc', fn ($mon) => $mon->whereIn('khoa_id', $phamViKhoa));
                        if ($gvId !== null) {
                            $q->orWhere('giang_vien_id', $gvId);
                        }
                    });
                } elseif ($nguoiDung->laGiangVien()) {
                    $truyVan->where('giang_vien_id', $nguoiDung->giangVien?->id);
                } elseif ($nguoiDung->laSinhVien()) {
                    $sinhVienId = $nguoiDung->sinhVien?->id;
                    $truyVan->where(fn ($truyVan) => $truyVan
                        ->where('trang_thai', LopHocPhan::OPEN)
                        ->orWhereHas('dangKyHocPhan', fn ($dangKy) => $dangKy
                            ->where('sinh_vien_id', $sinhVienId)
                            ->where('trang_thai', DangKyHocPhan::ACTIVE)));
                }
            }

            $truyVan
                ->when($request->filled('q'), fn ($truyVan) => $truyVan->where(function ($tim) use ($request) {
                    $tuKhoa = '%'.$request->string('q')->toString().'%';
                    $tim->where('ma_lop_hp', 'like', $tuKhoa)
                        ->orWhereHas('monHoc', fn ($mon) => $mon
                            ->where('ten_mon', 'like', $tuKhoa)
                            ->orWhere('ma_mon', 'like', $tuKhoa))
                        ->orWhereHas('giangVien', fn ($gv) => $gv->where('ho_ten', 'like', $tuKhoa));
                }))
                ->when($request->filled('hoc_ky_id'), fn ($truyVan) => $truyVan->where('hoc_ky_id', $request->integer('hoc_ky_id')))
                ->when($request->filled('mon_hoc_id'), fn ($truyVan) => $truyVan->where('mon_hoc_id', $request->integer('mon_hoc_id')))
                ->when($request->filled('giang_vien_id'), fn ($truyVan) => $truyVan->where('giang_vien_id', $request->integer('giang_vien_id')))
                ->when($request->filled('trang_thai'), fn ($truyVan) => $truyVan->where('trang_thai', $request->string('trang_thai')->toString()))
                ->when($request->has('con_cho'), function ($truyVan) use ($request) {
                    $chiLayConCho = $request->boolean('con_cho');
                    $truyVan->whereColumn('si_so_hien_tai', $chiLayConCho ? '<' : '>=', 'si_so_toi_da');
                })
                ->orderBy($request->input('sort_by', 'id'), $request->input('sort_dir', 'asc'));

            $duLieu = LopHocPhanResource::collection(
                $truyVan->paginate($request->integer('per_page', 10))->withQueryString(),
            )->response()->getData(true);

            return [
                'success' => true,
                'message' => 'Thành công',
                'data' => $duLieu['data'],
                'meta' => $duLieu['meta'] ?? null,
                'links' => $duLieu['links'] ?? null,
            ];
        };

        $coTheCache = $request->input('trang_thai') === LopHocPhan::OPEN
            && ($coQuyenToanTruong || $nguoiDung->laSinhVien());

        if ($coTheCache) {
            $hocKyId = $request->filled('hoc_ky_id') ? $request->integer('hoc_ky_id') : null;
            $thamSo = $request->query();
            ksort($thamSo);
            $keyHash = sha1(json_encode($thamSo, JSON_UNESCAPED_UNICODE) ?: '');
            $ketQua = $this->cacheLop->rememberDanhSachLopMo($keyHash, $hocKyId, $thucThiTruyVan);

            return response()->json($ketQua['payload'], 200)
                ->header('X-Cache', $ketQua['hit'] ? 'HIT' : 'MISS');
        }

        return response()->json($thucThiTruyVan(), 200);
    }

    public function store(LopHocPhanRequest $request): JsonResponse
    {
        $lop = $this->service->tao($request->validated(), $request->user()->id);

        return $this->success(new LopHocPhanResource($lop), 'Mở lớp học phần thành công.', 201);
    }

    /**
     * Mở lớp hàng loạt theo chương trình đào tạo (2026-11-13).
     *
     * Chọn chương trình + kỳ thứ, hệ thống mở lớp cho TOÀN BỘ môn của kỳ đó —
     * nhanh hơn mở lẻ từng môn. Mở lẻ vẫn còn (dùng cho học lại/nguyện vọng).
     */
    public function moLopTheoChuongTrinh(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'chuong_trinh_id' => ['required', 'integer', 'exists:chuong_trinh_dao_tao,id'],
            'hoc_ky_id' => ['required', 'integer', 'exists:hoc_ky,id'],
            'ky_thu' => ['nullable', 'integer', 'between:1,10'],
            'giang_vien_id' => ['nullable', 'integer', 'exists:giang_vien,id'],
            'si_so_toi_da' => ['nullable', 'integer', 'between:1,500'],
            'cau_hinh_mon' => ['sometimes', 'nullable', 'array'],
            'cau_hinh_mon.*.mon_hoc_id' => ['required', 'integer', 'exists:mon_hoc,id'],
            'cau_hinh_mon.*.giang_vien_id' => ['nullable', 'integer', 'exists:giang_vien,id'],
            'cau_hinh_mon.*.ma_lop_hp' => ['nullable', 'string', 'max:30'],
            'cau_hinh_mon.*.si_so_toi_da' => ['nullable', 'integer', 'between:1,500'],
            'cau_hinh_mon.*.lich' => ['nullable', 'array'],
            'cau_hinh_mon.*.lich.*.thu' => ['required', 'integer', 'between:2,8'],
            'cau_hinh_mon.*.lich.*.tiet_bat_dau' => ['required', 'integer', 'between:1,12'],
            'cau_hinh_mon.*.lich.*.tiet_ket_thuc' => ['required', 'integer', 'between:1,12'],
            'cau_hinh_mon.*.lich.*.phong_hoc_id' => ['required', 'integer', 'exists:phong_hoc,id'],
        ]);

        $ketQua = $this->service->moLopTheoChuongTrinh($duLieu, $request->user()->id);

        return $this->success(
            $ketQua,
            sprintf('Đã mở %d lớp, bỏ qua %d môn đã có lớp.', $ketQua['tao'], $ketQua['bo_qua']),
        );
    }

    public function show(LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('xem', $lopHocPhan);

        return $this->success(new LopHocPhanResource(
            $lopHocPhan->load($this->quanHeChiTiet()),
        ));
    }

    /**
     * Quan hệ dùng cho danh sách và chi tiết lớp học phần, tránh phát sinh N+1.
     *
     * @return array<int|string, mixed>
     */
    private function quanHeChiTiet(): array
    {
        return [
            'monHoc',
            'hocKy',
            'giangVien',
            'buoiHoc' => fn ($query) => $query
                ->where('trang_thai', '!=', BuoiHoc::CANCELLED)
                ->select([
                    'id',
                    'lop_hoc_phan_id',
                    'ngay_hoc',
                    'tiet_bat_dau',
                    'tiet_ket_thuc',
                    'gio_bat_dau',
                    'gio_ket_thuc',
                    'phong_hoc_id',
                    'trang_thai',
                    'hinh_thuc',
                ])
                ->with('phongHoc:id,ma_phong,ten_phong')
                ->orderBy('ngay_hoc')
                ->orderBy('gio_bat_dau'),
        ];
    }

    public function update(LopHocPhanRequest $request, LopHocPhan $lopHocPhan): JsonResponse
    {
        $lop = $this->service->capNhat($lopHocPhan, $request->validated(), $request->user()->id);

        return $this->success(new LopHocPhanResource($lop), 'Cập nhật lớp học phần thành công.');
    }

    public function destroy(LopHocPhan $lopHocPhan): JsonResponse
    {
        $this->service->xoa($lopHocPhan, request()->user()->id);

        return $this->success(null, 'Xóa lớp học phần thành công.');
    }

    public function capNhatTrangThai(TrangThaiLopRequest $request, LopHocPhan $lopHocPhan): JsonResponse
    {
        $lop = $this->service->doiTrangThai(
            $lopHocPhan,
            $request->validated('trang_thai'),
            $request->user()->id,
        );

        return $this->success(new LopHocPhanResource($lop), 'Cập nhật trạng thái lớp thành công.');
    }

    public function danhSachSinhVien(Request $request, LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('xemSinhVien', $lopHocPhan);

        $danhSach = $this->service->danhSachSinhVien($lopHocPhan);

        // Sinh viên chỉ nhận mã + tên bạn học. Email và lớp hành chính là dữ liệu
        // cá nhân không cần cho màn "bạn cùng lớp"; ADMIN/GIANG_VIEN giữ nguyên
        // payload vì màn quản lý lớp cần những cột đó.
        if ($request->user()->laSinhVien()) {
            $danhSach = array_map(
                fn (array $dong) => ['ma_sv' => $dong['ma_sv'], 'ho_ten' => $dong['ho_ten']],
                $danhSach,
            );
        }

        return $this->success($danhSach);
    }

    public function bangDiem(LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('xemDiem', $lopHocPhan);

        return $this->success($this->service->bangDiem($lopHocPhan));
    }

    public function capNhatDiemHangLoat(
        CapNhatDiemHangLoatRequest $request,
        LopHocPhan $lopHocPhan,
    ): JsonResponse {
        Gate::authorize('nhapDiem', $lopHocPhan);

        return $this->success($this->service->capNhatDiemHangLoat(
            $lopHocPhan,
            $request->validated('diem'),
            $request->user()->id,
            $request->validated('ly_do'),
        ));
    }

    public function thongKeChuyenCan(LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('xemDiem', $lopHocPhan);

        return $this->success($this->service->thongKeChuyenCan($lopHocPhan));
    }

    public function chotDiem(Request $request, LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('chotDiem', $lopHocPhan);

        [$lop, $soDongDiem] = $this->service->chotDiem($lopHocPhan, $request->user()->id);

        $duLieu = (new LopHocPhanResource($lop))->resolve($request);
        $duLieu['so_dong_diem'] = $soDongDiem;

        return $this->success($duLieu, 'Chốt điểm thành công.');
    }

    public function moKhoaDiem(MoKhoaDiemRequest $request, LopHocPhan $lopHocPhan): JsonResponse
    {
        Gate::authorize('moKhoaDiem', $lopHocPhan);

        [$lop, $daMoKhoa] = $this->service->moKhoaDiem(
            $lopHocPhan,
            $request->validated('ly_do'),
            $request->user()->id,
        );

        return $this->success(
            new LopHocPhanResource($lop),
            $daMoKhoa
                ? 'Mở khóa điểm thành công.'
                : 'Lớp chưa chốt điểm nên không có gì để mở khóa.',
        );
    }
}
