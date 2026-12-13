<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\CauHinh;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\DiemDanh;
use App\Models\HocKy;
use App\Models\LichSuDiem;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class QuanLyDiemService
{
    public function __construct(private readonly QuanLyCauHinhService $cauHinhService) {}

    /**
     * Nhập hoặc cập nhật điểm cho một sinh viên (đăng ký học phần).
     */
    public function nhapDiemDon(
        DangKyHocPhan $dangKy,
        array $duLieu,
        User $nguoiThucHien,
        ?string $lyDo = null,
    ): array {
        return DB::transaction(function () use ($dangKy, $duLieu, $nguoiThucHien, $lyDo) {
            /** @var LopHocPhan $lop */
            $lop = LopHocPhan::query()->with(['hocKy', 'monHoc'])->lockForUpdate()->findOrFail($dangKy->lop_hoc_phan_id);

            if ($nguoiThucHien->laGiangVien()) {
                $giangVienId = $nguoiThucHien->giangVien?->id;
                if ($lop->giang_vien_id !== $giangVienId) {
                    throw new LoiNghiepVu('FORBIDDEN', 'Bạn không phải giảng viên phụ trách lớp này.', 403);
                }
            } elseif (! $nguoiThucHien->laAdmin()) {
                throw new LoiNghiepVu('FORBIDDEN', 'Bạn không có quyền thực hiện thao tác này.', 403);
            }

            if ($lop->hocKy?->trang_thai === HocKy::CLOSED) {
                throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã đóng.', 409);
            }

            $this->chanKhiChuaDenNgayNhapDiem($lop->hocKy);

            if ($lop->daChotDiem()) {
                throw new LoiNghiepVu('GRADE_LOCKED', 'Lớp đã chốt điểm.', 409);
            }

            if ($dangKy->trang_thai !== DangKyHocPhan::ACTIVE) {
                throw new LoiNghiepVu('VALIDATION_ERROR', 'Đăng ký không hợp lệ hoặc không ở trạng thái ACTIVE.', 422);
            }

            $phienBanQuyDoi = $this->cauHinhService->layApDungChoHocKy($lop->hocKy);
            $trongSo = $phienBanQuyDoi->trong_so;
            $bangQuyDoi = $phienBanQuyDoi->bang_quy_doi;

            if (! is_array($trongSo) || ! is_array($bangQuyDoi) || $bangQuyDoi === []) {
                throw new LogicException('Thiếu cấu hình trọng số hoặc bảng quy đổi điểm.');
            }

            /** @var Diem $diem */
            $diem = $dangKy->diem()->lockForUpdate()->first()
                ?? new Diem(['dang_ky_hoc_phan_id' => $dangKy->id]);
            $diemDaTonTai = $diem->exists;

            $cacGiaTriCu = [];
            foreach (['diem_chuyen_can', 'diem_giua_ky', 'diem_cuoi_ky', 'diem_tong_ket', 'diem_chu', 'xep_loai', 'quy_doi_diem_id', 'diem_he_4', 'ket_qua'] as $truong) {
                $cacGiaTriCu[$truong] = $diem->getAttribute($truong);
            }

            $chiNhapTongKet = $lop->monHoc?->chiNhapDiemTongKet() ?? false;

            if ($chiNhapTongKet) {
                $tongKetMoi = array_key_exists('diem_tong_ket', $duLieu)
                    ? $this->soHoacNull($duLieu['diem_tong_ket'])
                    : null;
                if ($tongKetMoi !== null) {
                    $tongKetMoi = round($tongKetMoi, 2);
                }

                $tongKetThayDoi = ! $diemDaTonTai
                    || $this->giaTriDiemAudit($cacGiaTriCu['diem_tong_ket']) !== $this->giaTriDiemAudit($tongKetMoi);

                $ketQuaDiem = $tongKetThayDoi
                    ? $this->quyDoiTuDiemTongKet($tongKetMoi, $bangQuyDoi)
                    : array_intersect_key($cacGiaTriCu, array_flip([
                        'diem_tong_ket',
                        'diem_chu',
                        'xep_loai',
                        'diem_he_4',
                        'ket_qua',
                    ]));

                $cacGiaTriMoi = [
                    'diem_chuyen_can' => null,
                    'diem_giua_ky' => null,
                    'diem_cuoi_ky' => null,
                    ...$ketQuaDiem,
                    'quy_doi_diem_id' => $tongKetThayDoi
                        ? ($tongKetMoi === null ? null : $phienBanQuyDoi->id)
                        : $cacGiaTriCu['quy_doi_diem_id'],
                ];
            } else {
                $thanhPhanThayDoi = ! $diemDaTonTai;
                foreach (['diem_chuyen_can', 'diem_giua_ky', 'diem_cuoi_ky'] as $truong) {
                    if ($this->giaTriDiemAudit($cacGiaTriCu[$truong]) !== $this->giaTriDiemAudit($duLieu[$truong])) {
                        $thanhPhanThayDoi = true;
                        break;
                    }
                }

                $ketQuaDiem = $thanhPhanThayDoi
                    ? $this->tinhKetQuaDiem($duLieu, $trongSo, $bangQuyDoi)
                    : array_intersect_key($cacGiaTriCu, array_flip([
                        'diem_tong_ket',
                        'diem_chu',
                        'xep_loai',
                        'diem_he_4',
                        'ket_qua',
                    ]));

                $cacGiaTriMoi = [
                    'diem_chuyen_can' => $duLieu['diem_chuyen_can'],
                    'diem_giua_ky' => $duLieu['diem_giua_ky'],
                    'diem_cuoi_ky' => $duLieu['diem_cuoi_ky'],
                    ...$ketQuaDiem,
                    'quy_doi_diem_id' => $thanhPhanThayDoi
                        ? ($duLieu['diem_chuyen_can'] === null
                            || $duLieu['diem_giua_ky'] === null
                            || $duLieu['diem_cuoi_ky'] === null
                            ? null
                            : $phienBanQuyDoi->id)
                        : $cacGiaTriCu['quy_doi_diem_id'],
                ];
            }

            $diem->fill($cacGiaTriMoi);
            $diem->save();

            foreach ($cacGiaTriMoi as $truong => $giaTriMoi) {
                $giaTriCu = $cacGiaTriCu[$truong];

                if ($this->giaTriDiemAudit($giaTriCu) === $this->giaTriDiemAudit($giaTriMoi)) {
                    continue;
                }

                LichSuDiem::query()->create([
                    'diem_id' => $diem->id,
                    'truong' => $truong,
                    'gia_tri_cu' => $this->giaTriDiemAudit($giaTriCu),
                    'gia_tri_moi' => $this->giaTriDiemAudit($giaTriMoi),
                    'nguoi_sua_id' => $nguoiThucHien->id,
                    'ly_do' => $lyDo,
                    'thoi_diem' => now(),
                ]);
            }

            $duThi = $this->tinhDieuKienDuThiTheoDangKy([$dangKy->id], [$dangKy->id => $lop->monHoc]);

            return $this->dinhDangDongDiem(
                $dangKy->fresh(['sinhVien.lopHanhChinh', 'diem']),
                $lop,
                $duThi[$dangKy->id] ?? null,
            );
        });
    }

    /**
     * Xem lịch sử sửa điểm của một đăng ký học phần.
     */
    public function lichSuDiem(DangKyHocPhan $dangKy, User $nguoiThucHien): array
    {
        $lop = $dangKy->lopHocPhan;

        if ($nguoiThucHien->laGiangVien()) {
            $giangVienId = $nguoiThucHien->giangVien?->id;
            if ($lop->giang_vien_id !== $giangVienId) {
                throw new LoiNghiepVu('FORBIDDEN', 'Bạn không có quyền xem lịch sử sửa điểm của lớp này.', 403);
            }
        } elseif (! $nguoiThucHien->laAdmin()) {
            throw new LoiNghiepVu('FORBIDDEN', 'Bạn không có quyền xem lịch sử sửa điểm.', 403);
        }

        $diem = $dangKy->diem;
        if (! $diem) {
            return [];
        }

        return LichSuDiem::query()
            ->where('diem_id', $diem->id)
            ->with(['nguoiSua' => fn ($q) => $q->select(['id', 'name', 'email'])])
            ->orderByDesc('thoi_diem')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LichSuDiem $item) => [
                'id' => $item->id,
                'truong' => $item->truong,
                'gia_tri_cu' => $item->gia_tri_cu,
                'gia_tri_moi' => $item->gia_tri_moi,
                'ly_do' => $item->ly_do,
                'thoi_diem' => $item->thoi_diem?->format('Y-m-d H:i:s'),
                'nguoi_sua' => [
                    'id' => $item->nguoiSua?->id,
                    'name' => $item->nguoiSua?->name,
                    'email' => $item->nguoiSua?->email,
                ],
            ])
            ->all();
    }

    /**
     * Điểm cá nhân của sinh viên theo học kỳ (SCR-42).
     *
     * `$dangKyDaTai` cho phép dashboard truyền collection đã nạp sẵn (để không
     * nạp lại cùng dữ liệu hai lần); bỏ trống thì tự truy vấn.
     *
     * @param  Collection<int, DangKyHocPhan>|null  $dangKyDaTai
     * @param  array<int, string>|null  $loaiMonMap
     */
    public function diemCuaToi(
        User $nguoiThucHien,
        ?int $hocKyId = null,
        ?Collection $dangKyDaTai = null,
        ?HocKy $hocKyDaBiet = null,
        ?array $loaiMonMap = null,
    ): array {
        $sinhVien = $this->laySinhVien($nguoiThucHien);

        $hocKy = $hocKyDaBiet;
        if ($hocKy === null && $hocKyId !== null) {
            $hocKy = HocKy::query()->find($hocKyId);
            if (! $hocKy) {
                throw new LoiNghiepVu('NOT_FOUND', 'Không tìm thấy học kỳ yêu cầu.', 404);
            }
        } elseif ($hocKy === null) {
            // Lấy học kỳ mới nhất mà sinh viên có đăng ký, hoặc học kỳ ONGOING
            $hocKy = HocKy::query()
                ->whereHas('lopHocPhan.dangKyHocPhan', fn ($q) => $q->where('sinh_vien_id', $sinhVien->id)->where('trang_thai', DangKyHocPhan::ACTIVE))
                ->orderByDesc('ngay_bat_dau')
                ->first();

            if (! $hocKy) {
                $hocKy = HocKy::query()->where('trang_thai', HocKy::ONGOING)->first()
                    ?? HocKy::query()->orderByDesc('ngay_bat_dau')->first();
            }
        }

        if (! $hocKy) {
            return [
                'hoc_ky' => null,
                'mon_hoc' => [],
                'gpa_he_10' => null,
                'gpa_he_4' => null,
                'tong_tin_chi' => 0,
            ];
        }

        $dangKys = $dangKyDaTai ?? DangKyHocPhan::query()
            ->where('sinh_vien_id', $sinhVien->id)
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->whereHas('lopHocPhan', fn ($q) => $q->where('hoc_ky_id', $hocKy->id))
            ->with(['lopHocPhan.monHoc', 'diem'])
            ->get();

        // Nhóm theo môn học để xử lý học lại (BR-28, ADR-018: lấy điểm cao nhất)
        $monHocGrouped = $dangKys->groupBy(fn ($dk) => $dk->lopHocPhan->mon_hoc_id);

        // §14c — trung bình `diem_tong_ket` của MỌI đăng ký ACTIVE trong lớp học phần.
        // Một truy vấn gộp cho mọi lớp của kỳ, không truy vấn trong vòng lặp.
        // Collection đã nạp sẵn (`$dangKyDaTai`) thì bỏ qua: dashboard cần con số
        // này nhưng không muốn trả giá thêm một truy vấn nữa.
        // `diem_tb_lop` là trường của màn `/me/grades` (docs/04 §14c). Khi người
        // gọi đã truyền collection (`$dangKyDaTai`) — tức là một màn tổng hợp
        // như dashboard — thì bỏ qua: họ không hiển thị nó, và truy vấn AVG này
        // là một trong những cái đẩy dashboard vượt ngân sách 8.
        $diemTbLop = $dangKyDaTai !== null
            ? []
            : $this->diemTrungBinhLop(
                $dangKys->pluck('lopHocPhan')->filter()->pluck('id')->unique()->values()->all()
            );

        $loaiMonMap ??= $this->loaiMonTheoMonHocCuaSinhVien($sinhVien);

        $duThiTheoDangKy = [];
        if ($dangKyDaTai === null && $monHocGrouped->isNotEmpty()) {
            $monTheoDangKy = [];
            foreach ($monHocGrouped as $group) {
                /** @var DangKyHocPhan $bestRow */
                $bestRow = $group->sortByDesc(fn ($dk) => $dk->diem?->diem_tong_ket ?? -1)->first();
                $monTheoDangKy[$bestRow->id] = $bestRow->lopHocPhan?->monHoc;
            }
            $duThiTheoDangKy = $this->tinhDieuKienDuThiTheoDangKy(array_keys($monTheoDangKy), $monTheoDangKy);
        }

        $monHocList = [];
        $tongTinChi = 0;
        $tongTinChiCoDiem = 0;
        $tongDiem10 = 0.0;
        $tongDiem4 = 0.0;

        foreach ($monHocGrouped as $group) {
            /** @var DangKyHocPhan $best */
            $best = $group->sortByDesc(fn ($dk) => $dk->diem?->diem_tong_ket ?? -1)->first();
            $monHoc = $best->lopHocPhan->monHoc;
            $diem = $best->diem;
            $chiNhapTongKet = $monHoc?->chiNhapDiemTongKet() ?? false;
            $duThi = $duThiTheoDangKy[$best->id] ?? [
                'duoc_du_thi' => $chiNhapTongKet ? null : true,
                'so_tiet_vang' => 0,
                'so_tiet_vang_toi_da' => null,
                'ly_do_cam_thi' => null,
            ];
            $loaiMon = $monHoc !== null
                ? ($loaiMonMap[$monHoc->id] ?? ChuongTrinhMon::BAT_BUOC)
                : ChuongTrinhMon::BAT_BUOC;
            $laDieuKien = $loaiMon === ChuongTrinhMon::DIEU_KIEN;
            $laTuChon = $loaiMon === ChuongTrinhMon::TU_CHON;
            $tinhGpa = ! $laTuChon && ! $laDieuKien;
            $tinhTinChiTichLuy = ! $laDieuKien;

            $soTinChi = $monHoc?->so_tin_chi ?? 0;
            if ($tinhTinChiTichLuy) {
                $tongTinChi += $soTinChi;
            }

            if ($tinhGpa && $diem && $diem->diem_tong_ket !== null && $diem->diem_he_4 !== null) {
                $tongTinChiCoDiem += $soTinChi;
                $tongDiem10 += (float) $diem->diem_tong_ket * $soTinChi;
                $tongDiem4 += (float) $diem->diem_he_4 * $soTinChi;
            }

            $monHocList[] = [
                'ma_mon' => $monHoc?->ma_mon,
                'ten_mon' => $monHoc?->ten_mon,
                'so_tin_chi' => $soTinChi,
                'loai_hoc_phan' => $monHoc?->loai_hoc_phan ?? MonHoc::LY_THUYET,
                'chi_nhap_diem_tong_ket' => $chiNhapTongKet,
                'loai_mon' => $loaiMon,
                'bat_buoc' => ! $laTuChon,
                'tinh_gpa' => $tinhGpa,
                'tinh_tin_chi_tich_luy' => $tinhTinChiTichLuy,
                'diem_chuyen_can' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_chuyen_can),
                'diem_giua_ky' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_giua_ky),
                'diem_cuoi_ky' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_cuoi_ky),
                'diem_tong_ket' => $this->soHoacNull($diem?->diem_tong_ket),
                'diem_chu' => $diem?->diem_chu,
                'diem_he_4' => $this->soHoacNull($diem?->diem_he_4),
                'ket_qua' => $diem?->ket_qua,
                'diem_tb_lop' => $diemTbLop[$best->lop_hoc_phan_id] ?? null,
                'duoc_du_thi' => $duThi['duoc_du_thi'],
                'so_tiet_vang' => $duThi['so_tiet_vang'],
                'so_tiet_vang_toi_da' => $duThi['so_tiet_vang_toi_da'],
                'ly_do_cam_thi' => $duThi['ly_do_cam_thi'],
            ];
        }

        $gpa10 = $tongTinChiCoDiem > 0 ? round($tongDiem10 / $tongTinChiCoDiem, 2) : null;
        $gpa4 = $tongTinChiCoDiem > 0 ? round($tongDiem4 / $tongTinChiCoDiem, 2) : null;

        return [
            'hoc_ky' => [
                'id' => $hocKy->id,
                'ma_hoc_ky' => $hocKy->ma_hoc_ky,
                'ten_hoc_ky' => $hocKy->ten_hoc_ky,
            ],
            'mon_hoc' => $monHocList,
            'gpa_he_10' => $gpa10,
            'gpa_he_4' => $gpa4,
            'tong_tin_chi' => $tongTinChi,
        ];
    }

    /**
     * GPA học kỳ hiện tại và CPA tích lũy (FR-12.08).
     */
    /**
     * GPA học kỳ hiện tại + CPA tích lũy (FR-12.08).
     *
     * `$kyDaLoc` / `$dangKyCuaKy` cho phép người gọi đã nạp sẵn dữ liệu của kỳ
     * truyền vào, tránh chạy lại nhóm truy vấn điểm. Dashboard cần số này MỖI
     * lần tải trang; tính lại từ đầu tốn thêm 6 truy vấn mỗi lần.
     *
     * @param  array<string, mixed>|null  $kyDaLoc
     * @param  Collection<int, DangKyHocPhan>|null  $dangKyCuaKy
     */
    public function gpaCuaToi(
        User $nguoiThucHien,
        ?array $kyDaLoc = null,
        ?Collection $dangKyCuaKy = null,
        ?HocKy $hocKyDaBiet = null,
    ): array {
        $sinhVien = $this->laySinhVien($nguoiThucHien);
        $loaiMonMap = $this->loaiMonTheoMonHocCuaSinhVien($sinhVien);

        // 1. Học kỳ hiện tại. Người gọi đã biết kỳ thì dùng luôn — dashboard
        //    vừa xác định kỳ ở bước trước, dò lại là 2 truy vấn thừa.
        $hocKyHienTai = $hocKyDaBiet ?? $this->hocKyHienTaiCuaSinhVien($sinhVien->id);

        $hocKyHienTaiData = null;
        if ($hocKyHienTai) {
            $kyData = $kyDaLoc
                ?? $this->diemCuaToi($nguoiThucHien, $hocKyHienTai->id, $dangKyCuaKy, $hocKyHienTai, $loaiMonMap);
            $hocKyHienTaiData = [
                'id' => $hocKyHienTai->id,
                'ma_hoc_ky' => $hocKyHienTai->ma_hoc_ky,
                'ten_hoc_ky' => $hocKyHienTai->ten_hoc_ky,
                'gpa_he_10' => $kyData['gpa_he_10'],
                'gpa_he_4' => $kyData['gpa_he_4'],
                'tong_tin_chi' => $kyData['tong_tin_chi'],
            ];
        }

        // 2. CPA tích lũy: chỉ tính các học kỳ CLOSED; mỗi môn tính một lần điểm cao nhất
        $closedDangKys = DangKyHocPhan::query()
            ->where('sinh_vien_id', $sinhVien->id)
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->whereHas('lopHocPhan.hocKy', fn ($q) => $q->where('trang_thai', HocKy::CLOSED))
            ->with(['lopHocPhan.monHoc', 'lopHocPhan.hocKy', 'diem'])
            ->get();

        $monHocClosedGrouped = $closedDangKys->groupBy(fn ($dk) => $dk->lopHocPhan->mon_hoc_id);

        $tongTinChiTichLuy = 0;
        $tongTinChiDat = 0;
        $tongDiem10TichLuy = 0.0;
        $tongDiem4TichLuy = 0.0;
        $soTinChiCoDiem = 0;
        $cacHocKyDaTinh = [];

        foreach ($monHocClosedGrouped as $group) {
            /** @var DangKyHocPhan $best */
            $best = $group->sortByDesc(fn ($dk) => $dk->diem?->diem_tong_ket ?? -1)->first();
            $monHoc = $best->lopHocPhan->monHoc;
            $diem = $best->diem;
            $loaiMon = $monHoc !== null
                ? ($loaiMonMap[$monHoc->id] ?? ChuongTrinhMon::BAT_BUOC)
                : ChuongTrinhMon::BAT_BUOC;
            $laDieuKien = $loaiMon === ChuongTrinhMon::DIEU_KIEN;
            $laTuChon = $loaiMon === ChuongTrinhMon::TU_CHON;
            $tinhGpa = ! $laTuChon && ! $laDieuKien;
            $tinhTinChiTichLuy = ! $laDieuKien;

            $soTinChi = $monHoc?->so_tin_chi ?? 0;
            if ($tinhTinChiTichLuy) {
                $tongTinChiTichLuy += $soTinChi;
            }

            if ($diem && $diem->diem_tong_ket !== null && $diem->diem_he_4 !== null) {
                if ($tinhGpa) {
                    $soTinChiCoDiem += $soTinChi;
                    $tongDiem10TichLuy += (float) $diem->diem_tong_ket * $soTinChi;
                    $tongDiem4TichLuy += (float) $diem->diem_he_4 * $soTinChi;
                }
                $cacHocKyDaTinh[$best->lopHocPhan->hoc_ky_id] = true;
            }

            if ($tinhTinChiTichLuy && $diem && $diem->ket_qua === Diem::DAT) {
                $tongTinChiDat += $soTinChi;
            }
        }

        $cpa10 = $soTinChiCoDiem > 0 ? round($tongDiem10TichLuy / $soTinChiCoDiem, 2) : 0.0;
        $cpa4 = $soTinChiCoDiem > 0 ? round($tongDiem4TichLuy / $soTinChiCoDiem, 2) : 0.0;

        return [
            'hoc_ky_hien_tai' => $hocKyHienTaiData,
            'tich_luy' => [
                'gpa_he_10' => $cpa10,
                'gpa_he_4' => $cpa4,
                'tong_tin_chi' => $tongTinChiTichLuy,
                'tin_chi_dat' => $tongTinChiDat,
                'so_hoc_ky_da_tinh' => count($cacHocKyDaTinh),
            ],
        ];
    }

    /**
     * Kỳ hiện tại của sinh viên: ONGOING có đăng ký → kỳ mới nhất có đăng ký.
     */
    private function hocKyHienTaiCuaSinhVien(int $sinhVienId): ?HocKy
    {
        $coDangKy = fn ($query) => $query
            ->where('sinh_vien_id', $sinhVienId)
            ->where('trang_thai', DangKyHocPhan::ACTIVE);

        return HocKy::query()
            ->where('trang_thai', HocKy::ONGOING)
            ->whereHas('lopHocPhan.dangKyHocPhan', $coDangKy)
            ->first()
            ?? HocKy::query()
                ->whereHas('lopHocPhan.dangKyHocPhan', $coDangKy)
                ->orderByDesc('ngay_bat_dau')
                ->first();
    }

    /**
     * Tính toán điểm tổng kết và tra bảng quy đổi.
     */
    public function tinhKetQuaDiem(array $diem, array $trongSo, array $bangQuyDoi): array
    {
        $cacDiem = [$diem['diem_chuyen_can'], $diem['diem_giua_ky'], $diem['diem_cuoi_ky']];

        if (in_array(null, $cacDiem, true)) {
            return [
                'diem_tong_ket' => null,
                'diem_chu' => null,
                'xep_loai' => null,
                'diem_he_4' => null,
                'ket_qua' => null,
            ];
        }

        foreach (['chuyen_can', 'giua_ky', 'cuoi_ky'] as $thanhPhan) {
            if (! isset($trongSo[$thanhPhan]) || ! is_numeric($trongSo[$thanhPhan])) {
                throw new LogicException('Cấu hình trọng số điểm không hợp lệ.');
            }
        }

        $tongKet = round(
            (float) $diem['diem_chuyen_can'] * (float) $trongSo['chuyen_can']
                + (float) $diem['diem_giua_ky'] * (float) $trongSo['giua_ky']
                + (float) $diem['diem_cuoi_ky'] * (float) $trongSo['cuoi_ky'],
            2,
        );

        return $this->quyDoiTuDiemTongKet($tongKet, $bangQuyDoi);
    }

    /**
     * Quy đổi trực tiếp từ điểm tổng kết sang điểm chữ, hệ 4, xếp loại và kết quả.
     *
     * @return array{diem_tong_ket: float|null, diem_chu: string|null, xep_loai: string|null, diem_he_4: float|null, ket_qua: string|null}
     */
    public function quyDoiTuDiemTongKet(?float $tongKet, array $bangQuyDoi): array
    {
        if ($tongKet === null) {
            return [
                'diem_tong_ket' => null,
                'diem_chu' => null,
                'xep_loai' => null,
                'diem_he_4' => null,
                'ket_qua' => null,
            ];
        }

        $tongKet = round($tongKet, 2);

        foreach ($bangQuyDoi as $khoang) {
            if (! isset($khoang['tu'], $khoang['den'], $khoang['chu'], $khoang['he_4'])) {
                continue;
            }

            if ($tongKet >= (float) $khoang['tu'] && $tongKet <= (float) $khoang['den']) {
                $dat = isset($khoang['dat']) ? (bool) $khoang['dat'] : ((float) $khoang['he_4'] > 0);
                $xepLoai = $khoang['xep_loai'] ?? match ($khoang['chu']) {
                    'A' => 'Giỏi',
                    'B+', 'B' => 'Khá',
                    'C+', 'C' => 'Trung bình',
                    'D+', 'D' => 'Yếu',
                    default => 'Kém',
                };

                return [
                    'diem_tong_ket' => $tongKet,
                    'diem_chu' => $khoang['chu'],
                    'xep_loai' => $xepLoai,
                    'diem_he_4' => (float) $khoang['he_4'],
                    'ket_qua' => $dat ? Diem::DAT : Diem::KHONG_DAT,
                ];
            }
        }

        return [
            'diem_tong_ket' => $tongKet,
            'diem_chu' => null,
            'xep_loai' => null,
            'diem_he_4' => null,
            'ket_qua' => null,
        ];
    }

    /**
     * Tính cảnh báo điều kiện dự thi theo ngưỡng vắng không phép (HUCE: mặc định 20% tổng số tiết).
     *
     * @param  array<int, int>  $dangKyIds
     * @param  array<int, MonHoc|null>  $monHocTheoDangKy
     * @return array<int, array{duoc_du_thi: bool|null, so_tiet_vang: int, so_tiet_vang_toi_da: int|null, ly_do_cam_thi: string|null}>
     */
    public function tinhDieuKienDuThiTheoDangKy(array $dangKyIds, array $monHocTheoDangKy): array
    {
        if ($dangKyIds === []) {
            return [];
        }

        $tietVangTheoDangKy = DiemDanh::query()
            ->join('buoi_hoc', 'buoi_hoc.id', '=', 'diem_danh.buoi_hoc_id')
            ->whereIn('diem_danh.dang_ky_hoc_phan_id', $dangKyIds)
            ->where('diem_danh.trang_thai', DiemDanh::ABSENT)
            ->selectRaw('diem_danh.dang_ky_hoc_phan_id, COALESCE(SUM(CASE WHEN buoi_hoc.tiet_bat_dau IS NOT NULL AND buoi_hoc.tiet_ket_thuc IS NOT NULL AND buoi_hoc.tiet_ket_thuc >= buoi_hoc.tiet_bat_dau THEN (buoi_hoc.tiet_ket_thuc - buoi_hoc.tiet_bat_dau + 1) ELSE 3 END), 0) as so_tiet_vang')
            ->groupBy('diem_danh.dang_ky_hoc_phan_id')
            ->pluck('so_tiet_vang', 'diem_danh.dang_ky_hoc_phan_id')
            ->all();

        $tyLe = (float) CauHinh::lay('diem.ty_le_vang_cam_thi', 20);
        $ketQua = [];

        foreach ($dangKyIds as $dangKyId) {
            $monHoc = $monHocTheoDangKy[$dangKyId] ?? null;

            if ($monHoc === null || $monHoc->chiNhapDiemTongKet()) {
                $ketQua[$dangKyId] = [
                    'duoc_du_thi' => null,
                    'so_tiet_vang' => 0,
                    'so_tiet_vang_toi_da' => null,
                    'ly_do_cam_thi' => null,
                ];

                continue;
            }

            $tongSoTiet = $monHoc->tongSoTiet();
            $soTietVang = (int) ($tietVangTheoDangKy[$dangKyId] ?? 0);
            $soTietVangToiDa = (int) floor($tongSoTiet * $tyLe / 100);
            $duocDuThi = $soTietVang <= $soTietVangToiDa;

            $ketQua[$dangKyId] = [
                'duoc_du_thi' => $duocDuThi,
                'so_tiet_vang' => $soTietVang,
                'so_tiet_vang_toi_da' => $soTietVangToiDa,
                'ly_do_cam_thi' => $duocDuThi
                    ? null
                    : "Vắng không phép {$soTietVang}/{$tongSoTiet} tiết (tối đa {$soTietVangToiDa} tiết)",
            ];
        }

        return $ketQua;
    }

    /**
     * Trung bình `diem_tong_ket` của mọi đăng ký ACTIVE trong từng lớp học phần
     * (§14c). Chỉ trả MỘT con số mỗi lớp — không lộ điểm của từng sinh viên khác.
     *
     * Hai người gọi, CÙNG một định nghĩa: `diemCuaToi()` (`/api/me/grades`) và
     * `DashboardService::layThongKeGiangVien()` (`lop_phu_trach[].diem_tb_lop`).
     * Sửa công thức ở đây là sửa cho cả hai màn.
     *
     * @param  array<int, int>  $lopHocPhanIds
     * @return array<int, float> khoá = lop_hoc_phan_id
     */
    public function diemTrungBinhLop(array $lopHocPhanIds): array
    {
        if ($lopHocPhanIds === []) {
            return [];
        }

        return DangKyHocPhan::query()
            ->join('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->whereIn('dang_ky_hoc_phan.lop_hoc_phan_id', $lopHocPhanIds)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->whereNotNull('diem.diem_tong_ket')
            ->groupBy('dang_ky_hoc_phan.lop_hoc_phan_id')
            ->selectRaw('dang_ky_hoc_phan.lop_hoc_phan_id as lop_id, AVG(diem.diem_tong_ket) as diem_tb')
            ->pluck('diem_tb', 'lop_id')
            ->map(fn ($giaTri) => round((float) $giaTri, 2))
            ->all();
    }

    /**
     * Ánh xạ `[mon_hoc_id => loai_mon]` (BAT_BUOC / TU_CHON / DIEU_KIEN) trong CTĐT
     * gắn với lớp hành chính của sinh viên.
     *
     * @return array<int, string>
     */
    private function loaiMonTheoMonHocCuaSinhVien(SinhVien $sinhVien): array
    {
        if ($sinhVien->lop_hanh_chinh_id === null) {
            return [];
        }

        return DB::table('chuong_trinh_mon')
            ->join('chuong_trinh_dao_tao', 'chuong_trinh_dao_tao.id', '=', 'chuong_trinh_mon.chuong_trinh_id')
            ->join('lop_hanh_chinh', function ($join) {
                $join->on('lop_hanh_chinh.nganh_id', '=', 'chuong_trinh_dao_tao.nganh_id')
                    ->on('lop_hanh_chinh.khoa_hoc', '=', 'chuong_trinh_dao_tao.khoa_hoc');
            })
            ->where('lop_hanh_chinh.id', $sinhVien->lop_hanh_chinh_id)
            ->whereNull('lop_hanh_chinh.deleted_at')
            ->whereNull('chuong_trinh_dao_tao.deleted_at')
            ->get(['chuong_trinh_mon.mon_hoc_id', 'chuong_trinh_mon.loai_mon', 'chuong_trinh_mon.bat_buoc'])
            ->mapWithKeys(function ($dong) {
                $loai = $dong->loai_mon;
                if ($loai === null || ($loai === ChuongTrinhMon::BAT_BUOC && ! (bool) $dong->bat_buoc)) {
                    $loai = (bool) $dong->bat_buoc ? ChuongTrinhMon::BAT_BUOC : ChuongTrinhMon::TU_CHON;
                }

                return [(int) $dong->mon_hoc_id => $loai];
            })
            ->all();
    }

    private function laySinhVien(User $nguoiDung): SinhVien
    {
        if (! $nguoiDung->laSinhVien() || ! $nguoiDung->sinhVien) {
            throw new LoiNghiepVu('FORBIDDEN', 'Tài khoản không phải sinh viên.', 403);
        }

        return $nguoiDung->sinhVien;
    }

    private function chanKhiChuaDenNgayNhapDiem(?HocKy $hocKy): void
    {
        $ngayChoPhep = $hocKy?->ngay_bat_dau_nhap_diem;

        if ($ngayChoPhep === null || today()->lt($ngayChoPhep)) {
            $ngayHienThi = $ngayChoPhep?->format('d/m/Y');
            $thongBao = $ngayHienThi
                ? "Chỉ được nhập điểm từ ngày {$ngayHienThi}."
                : 'Học kỳ chưa được cấu hình ngày bắt đầu nhập điểm.';

            throw new LoiNghiepVu('GRADE_ENTRY_NOT_OPEN', $thongBao, 409);
        }
    }

    private function dinhDangDongDiem(DangKyHocPhan $dangKy, LopHocPhan $lop, ?array $duThi = null): array
    {
        /** @var Diem|null $diem */
        $diem = $dangKy->diem;
        $monHoc = $lop->monHoc;
        $chiNhapTongKet = $monHoc?->chiNhapDiemTongKet() ?? false;
        $duThi ??= [
            'duoc_du_thi' => $chiNhapTongKet ? null : true,
            'so_tiet_vang' => 0,
            'so_tiet_vang_toi_da' => null,
            'ly_do_cam_thi' => null,
        ];

        return [
            'id' => $diem?->id,
            'dang_ky_hoc_phan_id' => $dangKy->id,
            'sinh_vien' => [
                'id' => $dangKy->sinhVien->id,
                'ma_sv' => $dangKy->sinhVien->ma_sv,
                'ho_ten' => $dangKy->sinhVien->ho_ten,
                'email' => $dangKy->sinhVien->email,
                'lop' => $dangKy->sinhVien->lopHanhChinh?->ten_lop,
                'dang_ky_hoc_phan_id' => $dangKy->id,
            ],
            'loai_hoc_phan' => $monHoc?->loai_hoc_phan ?? MonHoc::LY_THUYET,
            'chi_nhap_diem_tong_ket' => $chiNhapTongKet,
            'diem_chuyen_can' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_chuyen_can),
            'diem_giua_ky' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_giua_ky),
            'diem_cuoi_ky' => $chiNhapTongKet ? null : $this->soHoacNull($diem?->diem_cuoi_ky),
            'diem_tong_ket' => $this->soHoacNull($diem?->diem_tong_ket),
            'diem_chu' => $diem?->diem_chu,
            'diem_he_4' => $this->soHoacNull($diem?->diem_he_4),
            'ket_qua' => $diem?->ket_qua,
            'da_chot_diem' => $lop->daChotDiem(),
            'duoc_du_thi' => $duThi['duoc_du_thi'],
            'so_tiet_vang' => $duThi['so_tiet_vang'],
            'so_tiet_vang_toi_da' => $duThi['so_tiet_vang_toi_da'],
            'ly_do_cam_thi' => $duThi['ly_do_cam_thi'],
        ];
    }

    private function soHoacNull(mixed $giaTri): ?float
    {
        return $giaTri !== null ? (float) $giaTri : null;
    }

    private function giaTriDiemAudit(mixed $giaTri): ?string
    {
        if ($giaTri === null) {
            return null;
        }

        if (is_numeric($giaTri)) {
            return number_format((float) $giaTri, 2, '.', '');
        }

        return (string) $giaTri;
    }
}
