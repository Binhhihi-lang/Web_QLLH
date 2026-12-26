<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\BuoiHoc;
use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\DiemDanh;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\LichSuDiem;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\MonHoc;
use App\Models\NhatKy;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Nghiệp vụ module lớp học phần — SCR-25 → SCR-28.
 *
 * FR-08.01 mở lớp · FR-08.03 cập nhật (đổi giảng viên/môn/học kỳ) · FR-08.04 trạng thái ·
 * FR-08.05 kiểm tra hợp lệ · FR-08.06 xóa · BR-14 học kỳ CLOSED chỉ đọc · BR-29 hủy lớp đã chốt điểm.
 */
class QuanLyLopHocPhanService
{
    private readonly CacheLopHocPhanService $cacheLop;

    public function __construct(
        private readonly QuanLyCauHinhService $cauHinhService,
        private readonly ThongBaoService $thongBaoService,
        private readonly ?QuanLyBuoiHocService $buoiHocService = null,
        private readonly ?QuanLyDiemService $diemService = null,
        ?CacheLopHocPhanService $cacheLop = null,
    ) {
        $this->cacheLop = $cacheLop ?? app(CacheLopHocPhanService::class);
    }

    private function layDiemService(): QuanLyDiemService
    {
        return $this->diemService ?? app(QuanLyDiemService::class);
    }

    /**
     * @param  array<string, mixed>  $duLieu
     */
    public function tao(array $duLieu, int $nguoiThucHienId): LopHocPhan
    {
        return DB::transaction(function () use ($duLieu, $nguoiThucHienId) {
            $hocKy = HocKy::query()->findOrFail($duLieu['hoc_ky_id']);
            $this->chanKhiHocKyDaDong($hocKy);

            $lop = LopHocPhan::query()->create($duLieu);

            $this->thongBaoService->guiChoGiangVien(
                $lop->giang_vien_id,
                'DUOC_GAN_LOP_HOC_PHAN',
                'Bạn được phân công lớp học phần',
                'Bạn được phân công phụ trách lớp '.$lop->ma_lop_hp.'.',
                '/lop-hoc-phan/'.$lop->id,
                ['lop_hoc_phan_id' => $lop->id],
            );

            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::TAO,
                null,
                $this->duLieuGhiNhatKy($lop),
                nguoiThucHienId: $nguoiThucHienId,
            );

            // fresh() để lấy `trang_thai` do DB gán mặc định khi payload không gửi lên.
            $ketQua = $lop->fresh()->load($this->quanHeCanThiet());
            $this->cacheLop?->xoaCacheHocKy($ketQua->hoc_ky_id);

            return $ketQua;
        });
    }

    /**
     * Mở lớp hàng loạt theo chương trình đào tạo (2026-11-13).
     *
     * Vì sao có method này: mở lớp bằng tay từng môn rất chậm — một khóa × một kỳ
     * có thể 3-5 môn, mỗi môn một lớp. Chọn chương trình rồi mở cả lô là thao tác
     * chính; mở lẻ từng môn chỉ dành cho học lại/nguyện vọng.
     *
     * Gợi ý mã lớp `<mã lớp hành chính>-<mã môn>` cho từng môn; cho phép quản trị sửa mã.
     * Môn nào đã có lớp trong kỳ đó thì bỏ qua (chạy lại được).
     *
     * @param  array{chuong_trinh_id: int, hoc_ky_id: int, ky_thu?: int|null, giang_vien_id?: int|null, cau_hinh_mon: array<int, array<string, mixed>>}  $duLieu
     * @return array{tao: int, bo_qua: int, chi_tiet: array<int, array<string, mixed>>}
     */
    public function moLopTheoChuongTrinh(array $duLieu, int $nguoiThucHienId): array
    {
        return DB::transaction(function () use ($duLieu, $nguoiThucHienId) {
            $hocKy = HocKy::query()->findOrFail($duLieu['hoc_ky_id']);
            $this->chanKhiHocKyDaDong($hocKy);

            $chuongTrinh = ChuongTrinhDaoTao::query()
                ->with('nganh')
                ->findOrFail($duLieu['chuong_trinh_id']);

            // Lớp hành chính của đúng ngành + khóa này — dùng để sinh mã lớp.
            $lopHanhChinh = LopHanhChinh::query()
                ->where('nganh_id', $chuongTrinh->nganh_id)
                ->where('khoa_hoc', $chuongTrinh->khoa_hoc)
                ->orderBy('ma_lop')
                ->first();

            if ($lopHanhChinh === null) {
                throw new LoiNghiepVu(
                    'NO_ADMIN_CLASS',
                    'Chưa có lớp hành chính nào cho ngành và khóa của chương trình này.',
                    422,
                );
            }

            if (empty($duLieu['ky_thu'])) {
                $namHocKy = $hocKy->namBatDauNamHoc();
                $kyTrongNam = (int) $hocKy->ky_thu;
                $namNhapHoc = $lopHanhChinh->nam_nhap_hoc;

                if ($kyTrongNam === 3) {
                    throw new LoiNghiepVu(
                        'SUMMER_SEMESTER_MANUAL',
                        'Học kỳ 3 không áp dụng tiến độ CTĐT tự động. Vui lòng mở lớp theo nhu cầu (LOPNV).',
                        422,
                    );
                }

                if ($namHocKy === null || $namNhapHoc === null) {
                    throw new LoiNghiepVu(
                        'CANNOT_CALCULATE_TERM',
                        'Không đủ dữ liệu năm học và năm nhập học để tự tính kỳ thứ.',
                        422,
                    );
                }

                if ($namHocKy < $namNhapHoc) {
                    throw new LoiNghiepVu(
                        'COHORT_NOT_ADMITTED',
                        sprintf('Khóa %s chưa nhập học ở thời điểm học kỳ này (nhập học năm %d).', $chuongTrinh->khoa_hoc, $namNhapHoc),
                        422,
                    );
                }

                $kyThu = (($namHocKy - $namNhapHoc) * 2) + $kyTrongNam;
                $soKyToiDa = $chuongTrinh->so_ky ?: ($chuongTrinh->so_nam ? (int) ($chuongTrinh->so_nam * 2) : 8);

                if ($kyThu > $soKyToiDa) {
                    throw new LoiNghiepVu(
                        'COHORT_GRADUATED',
                        sprintf('Khóa %s đã hoàn thành chương trình đào tạo (%d kỳ). Không mở lớp chính khóa.', $chuongTrinh->khoa_hoc, $soKyToiDa),
                        422,
                    );
                }
            } else {
                $kyThu = (int) $duLieu['ky_thu'];
            }

            $monTrongKy = ChuongTrinhMon::query()
                ->with('monHoc')
                ->where('chuong_trinh_id', $chuongTrinh->id)
                ->where('ky_thu', $kyThu)
                ->orderBy('id')
                ->get();

            if ($monTrongKy->isEmpty()) {
                throw new LoiNghiepVu(
                    'NO_SUBJECT_IN_TERM',
                    'Chương trình này không có môn nào ở kỳ thứ '.$kyThu.'.',
                    422,
                );
            }

            $tao = 0;
            $boQua = 0;
            $chiTiet = [];
            $cauHinhDanhSach = $duLieu['cau_hinh_mon'] ?? [];
            $cauHinhMap = collect($cauHinhDanhSach)->keyBy('mon_hoc_id');
            $siSoMacDinh = isset($duLieu['si_so_toi_da']) ? (int) $duLieu['si_so_toi_da'] : null;

            // Khi gọi từ FE (chọn từng môn trong bảng, không gửi si_so_toi_da chung),
            // chỉ mở những môn có mặt trong cau_hinh_mon.
            $chiMoMonDuocChon = $siSoMacDinh === null && $cauHinhMap->isNotEmpty();

            if ($siSoMacDinh === null && $cauHinhMap->isEmpty()) {
                throw new LoiNghiepVu(
                    'VALIDATION_ERROR',
                    'Vui lòng chọn ít nhất một môn học hoặc cấu hình sĩ số mặc định.',
                    422,
                );
            }

            $maDaDungTrongLenh = [];

            foreach ($monTrongKy as $dong) {
                $mon = $dong->monHoc;

                if ($mon === null) {
                    continue;
                }

                if ($chiMoMonDuocChon && ! $cauHinhMap->has($mon->id)) {
                    continue;
                }

                $ch = $cauHinhMap->get($mon->id);
                $maGoiY = sprintf('%s-%s', $lopHanhChinh->ma_lop, $mon->ma_mon);
                $maLopHp = trim((string) ($ch['ma_lop_hp'] ?? $maGoiY));
                if ($maLopHp === '') {
                    $maLopHp = $maGoiY;
                }

                // Kiểm tra idempotent: môn này đã có lớp mở cho chính lớp hành chính / mã lớp này trong học kỳ chưa.
                $daCoLopChoMon = LopHocPhan::query()
                    ->where('hoc_ky_id', $hocKy->id)
                    ->where('mon_hoc_id', $mon->id)
                    ->where(function ($query) use ($maLopHp, $maGoiY) {
                        $query->where('ma_lop_hp', $maLopHp)
                            ->orWhere('ma_lop_hp', $maGoiY);
                    })
                    ->exists();

                if ($daCoLopChoMon) {
                    $boQua++;
                    $chiTiet[] = [
                        'ma_mon' => $mon->ma_mon,
                        'ten_mon' => $mon->ten_mon,
                        'bat_buoc' => (bool) $dong->bat_buoc,
                        'ket_qua' => 'BO_QUA',
                        'ly_do' => 'Môn đã có lớp cho chương trình này trong học kỳ.',
                    ];

                    continue;
                }

                if (LopHocPhan::withTrashed()->where('hoc_ky_id', $hocKy->id)->where('ma_lop_hp', $maLopHp)->exists()
                    || isset($maDaDungTrongLenh[$maLopHp])) {
                    throw new LoiNghiepVu(
                        'VALIDATION_ERROR',
                        "Mã lớp học phần {$maLopHp} đã được sử dụng trong học kỳ này.",
                        422,
                        ['cau_hinh_mon' => ["Mã lớp học phần {$maLopHp} đã được sử dụng trong học kỳ này."]],
                    );
                }

                $siSo = (int) ($ch['si_so_toi_da'] ?? $siSoMacDinh ?? 0);
                if ($siSo < 1 || $siSo > 500) {
                    throw new LoiNghiepVu(
                        'VALIDATION_ERROR',
                        'Cần nhập sĩ số hợp lệ (1–500) cho môn '.$mon->ma_mon.'.',
                        422,
                    );
                }

                $maDaDungTrongLenh[$maLopHp] = true;
                $gvId = $ch['giang_vien_id'] ?? ($duLieu['giang_vien_id'] ?? null);

                $lop = LopHocPhan::query()->create([
                    'ma_lop_hp' => $maLopHp,
                    'mon_hoc_id' => $mon->id,
                    'hoc_ky_id' => $hocKy->id,
                    'giang_vien_id' => $gvId,
                    'si_so_toi_da' => $siSo,
                    'trang_thai' => LopHocPhan::OPEN,
                ]);

                $this->thongBaoService->guiChoGiangVien(
                    $lop->giang_vien_id,
                    'DUOC_GAN_LOP_HOC_PHAN',
                    'Bạn được phân công lớp học phần',
                    'Bạn được phân công phụ trách lớp '.$lop->ma_lop_hp.'.',
                    '/lop-hoc-phan/'.$lop->id,
                    ['lop_hoc_phan_id' => $lop->id],
                );

                if (! empty($ch['lich']) && $this->buoiHocService !== null && $hocKy->ngay_bat_dau && $hocKy->ngay_ket_thuc) {
                    foreach ($ch['lich'] as $dongLich) {
                        try {
                            $this->buoiHocService->sinhLich($lop, [
                                'thu' => [$dongLich['thu']],
                                'tiet_bat_dau' => $dongLich['tiet_bat_dau'],
                                'tiet_ket_thuc' => $dongLich['tiet_ket_thuc'],
                                'phong_hoc_id' => $dongLich['phong_hoc_id'],
                                'tu_ngay' => $hocKy->ngay_bat_dau->toDateString(),
                                'den_ngay' => $hocKy->ngay_ket_thuc->toDateString(),
                            ], $nguoiThucHienId);
                        } catch (\Throwable $e) {
                            // Bỏ qua lỗi sinh lịch trùng nếu có, vẫn tạo lớp thành công
                        }
                    }
                }

                NhatKy::ghi(
                    'lop_hoc_phan',
                    $lop->id,
                    NhatKy::TAO,
                    null,
                    $this->duLieuGhiNhatKy($lop),
                    nguoiThucHienId: $nguoiThucHienId,
                );

                $tao++;
                $chiTiet[] = [
                    'ma_mon' => $mon->ma_mon,
                    'ten_mon' => $mon->ten_mon,
                    'bat_buoc' => (bool) $dong->bat_buoc,
                    'ket_qua' => 'THANH_CONG',
                    'ma_lop_hp' => $maLopHp,
                ];
            }

            $this->cacheLop?->xoaCacheHocKy($hocKy->id);

            return ['tao' => $tao, 'bo_qua' => $boQua, 'chi_tiet' => $chiTiet];
        });
    }

    /**
     * FR-08.03 — ADMIN sửa thông tin, đổi giảng viên (kiểm tra trùng lịch), đổi môn/học kỳ.
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function capNhat(LopHocPhan $lop, array $duLieu, int $nguoiThucHienId): LopHocPhan
    {
        return DB::transaction(function () use ($lop, $duLieu, $nguoiThucHienId) {
            $lop = LopHocPhan::query()->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);

            $hocKyMoi = HocKy::query()->findOrFail($duLieu['hoc_ky_id'] ?? $lop->hoc_ky_id);
            $this->chanKhiHocKyDaDong($hocKyMoi);

            $this->chanKhiDoiMonHoacHocKy($lop, $duLieu);
            $this->chanKhiTrungLichGiangVien($lop, $duLieu);

            $truoc = $this->duLieuGhiNhatKy($lop);
            $giangVienCuId = $lop->giang_vien_id;
            $trangThaiMoi = $duLieu['trang_thai'] ?? null;
            unset($duLieu['trang_thai']);

            $lop->update($duLieu);

            if ($giangVienCuId !== $lop->giang_vien_id) {
                $this->thongBaoService->guiChoGiangVien(
                    $giangVienCuId,
                    'GO_BO_LOP_HOC_PHAN',
                    'Bạn được gỡ khỏi lớp học phần',
                    'Bạn không còn phụ trách lớp '.$lop->ma_lop_hp.'.',
                    '/thong-bao',
                    ['lop_hoc_phan_id' => $lop->id],
                );
                $this->thongBaoService->guiChoGiangVien(
                    $lop->giang_vien_id,
                    'DUOC_GAN_LOP_HOC_PHAN',
                    'Bạn được phân công lớp học phần',
                    'Bạn được phân công phụ trách lớp '.$lop->ma_lop_hp.'.',
                    '/lop-hoc-phan/'.$lop->id,
                    ['lop_hoc_phan_id' => $lop->id],
                );
            }

            if ($trangThaiMoi !== null && $trangThaiMoi !== $lop->trang_thai) {
                $this->apDungTrangThai($lop, $trangThaiMoi, $nguoiThucHienId);
            }

            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::CAP_NHAT,
                $truoc,
                $this->duLieuGhiNhatKy($lop->fresh()),
                nguoiThucHienId: $nguoiThucHienId,
            );

            $ketQua = $lop->fresh()->load($this->quanHeCanThiet());
            $this->cacheLop?->xoaCacheLop($ketQua->id, $ketQua->hoc_ky_id);

            return $ketQua;
        });
    }

    /**
     * FR-08.04 — chuyển trạng thái lớp. Sang CANCELLED thì hủy đăng ký ACTIVE và buổi SCHEDULED.
     */
    public function doiTrangThai(LopHocPhan $lop, string $trangThaiMoi, int $nguoiThucHienId): LopHocPhan
    {
        return DB::transaction(function () use ($lop, $trangThaiMoi, $nguoiThucHienId) {
            $lop = LopHocPhan::query()->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);

            $trangThaiCu = $lop->trang_thai;
            $this->apDungTrangThai($lop, $trangThaiMoi, $nguoiThucHienId);

            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::DOI_TRANG_THAI,
                ['trang_thai' => $trangThaiCu],
                ['trang_thai' => $trangThaiMoi],
                nguoiThucHienId: $nguoiThucHienId,
            );

            $ketQua = $lop->fresh()->load($this->quanHeCanThiet());
            $this->cacheLop?->xoaCacheLop($ketQua->id, $ketQua->hoc_ky_id);

            return $ketQua;
        });
    }

    /**
     * FR-08.06 — xóa mềm lớp và các buổi học của lớp. Chặn nếu còn đăng ký ACTIVE.
     */
    public function xoa(LopHocPhan $lop, int $nguoiThucHienId): void
    {
        DB::transaction(function () use ($lop, $nguoiThucHienId) {
            $lop = LopHocPhan::query()->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);

            $conDangKy = $lop->dangKyHocPhan()
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->exists();

            if ($conDangKy) {
                throw new LoiNghiepVu(
                    'DELETE_BLOCKED',
                    'Lớp học phần còn sinh viên đang đăng ký, không xóa được.',
                );
            }

            $lop->buoiHoc()->get()->each(function (BuoiHoc $buoi) use ($nguoiThucHienId) {
                $buoi->deleted_by = $nguoiThucHienId;
                $buoi->save();
                $buoi->delete();
            });

            $lop->deleted_by = $nguoiThucHienId;
            $lop->save();

            $lop->delete();

            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::XOA,
                $this->duLieuGhiNhatKy($lop),
                null,
                nguoiThucHienId: $nguoiThucHienId,
            );

            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);
        });
    }

    /**
     * Lưu điểm hàng loạt cho các đăng ký ACTIVE của lớp.
     *
     * @param  array<int, array{dang_ky_hoc_phan_id: int, diem_chuyen_can: int|float|null, diem_giua_ky: int|float|null, diem_cuoi_ky: int|float|null}>  $cacDong
     * @return array<int, array<string, mixed>>
     */
    public function capNhatDiemHangLoat(
        LopHocPhan $lop,
        array $cacDong,
        int $nguoiThucHienId,
        ?string $lyDo = null,
    ): array {
        return DB::transaction(function () use ($lop, $cacDong, $nguoiThucHienId, $lyDo) {
            $lop = LopHocPhan::query()->with(['hocKy', 'monHoc'])->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);
            $this->chanKhiChuaDenNgayNhapDiem($lop->hocKy);

            if ($lop->daChotDiem()) {
                throw new LoiNghiepVu('GRADE_LOCKED', 'Lớp đã chốt điểm.');
            }

            $phienBanQuyDoi = $this->cauHinhService->layApDungChoHocKy($lop->hocKy);
            $trongSo = $phienBanQuyDoi->trong_so;
            $bangQuyDoi = $phienBanQuyDoi->bang_quy_doi;

            if (! is_array($trongSo) || ! is_array($bangQuyDoi) || $bangQuyDoi === []) {
                throw new LogicException('Thiếu cấu hình trọng số hoặc bảng quy đổi điểm.');
            }

            $chiNhapTongKet = $lop->monHoc?->chiNhapDiemTongKet() ?? false;
            $diemService = $this->layDiemService();

            foreach ($cacDong as $dong) {
                $dangKy = $lop->dangKyHocPhan()
                    ->whereKey($dong['dang_ky_hoc_phan_id'])
                    ->where('trang_thai', DangKyHocPhan::ACTIVE)
                    ->lockForUpdate()
                    ->firstOrFail();

                $diem = Diem::query()->firstOrNew([
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                ]);
                $diemDaTonTai = $diem->exists;
                $cacGiaTriCu = [];

                foreach (['diem_chuyen_can', 'diem_giua_ky', 'diem_cuoi_ky', 'diem_tong_ket', 'diem_chu', 'xep_loai', 'quy_doi_diem_id', 'diem_he_4', 'ket_qua'] as $truong) {
                    $cacGiaTriCu[$truong] = $diem->getAttribute($truong);
                }

                if ($chiNhapTongKet) {
                    $tongKetMoi = array_key_exists('diem_tong_ket', $dong)
                        ? $this->soHoacNull($dong['diem_tong_ket'])
                        : null;
                    if ($tongKetMoi !== null) {
                        $tongKetMoi = round($tongKetMoi, 2);
                    }

                    $tongKetThayDoi = ! $diemDaTonTai
                        || $this->giaTriDiemAudit($cacGiaTriCu['diem_tong_ket']) !== $this->giaTriDiemAudit($tongKetMoi);

                    $ketQuaDiem = $tongKetThayDoi
                        ? $diemService->quyDoiTuDiemTongKet($tongKetMoi, $bangQuyDoi)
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
                        if ($this->giaTriDiemAudit($cacGiaTriCu[$truong]) !== $this->giaTriDiemAudit($dong[$truong])) {
                            $thanhPhanThayDoi = true;
                            break;
                        }
                    }

                    $ketQuaDiem = $thanhPhanThayDoi
                        ? $this->tinhKetQuaDiem($dong, $trongSo, $bangQuyDoi)
                        : array_intersect_key($cacGiaTriCu, array_flip([
                            'diem_tong_ket',
                            'diem_chu',
                            'xep_loai',
                            'diem_he_4',
                            'ket_qua',
                        ]));

                    $cacGiaTriMoi = [
                        'diem_chuyen_can' => $dong['diem_chuyen_can'],
                        'diem_giua_ky' => $dong['diem_giua_ky'],
                        'diem_cuoi_ky' => $dong['diem_cuoi_ky'],
                        ...$ketQuaDiem,
                        'quy_doi_diem_id' => $thanhPhanThayDoi
                            ? ($dong['diem_chuyen_can'] === null
                                || $dong['diem_giua_ky'] === null
                                || $dong['diem_cuoi_ky'] === null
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
                        'nguoi_sua_id' => $nguoiThucHienId,
                        'ly_do' => $lyDo,
                        'thoi_diem' => now(),
                    ]);
                }
            }

            return $this->bangDiem($lop->fresh());
        });
    }

    /**
     * Chốt điểm cả lớp. Điều kiện: mọi đăng ký ACTIVE đã đủ 3 điểm thành phần.
     *
     * @return array{0: LopHocPhan, 1: int} Lớp đã chốt và số dòng điểm đã chốt
     */
    public function chotDiem(LopHocPhan $lop, int $nguoiThucHienId): array
    {
        return DB::transaction(function () use ($lop, $nguoiThucHienId) {
            $lop = LopHocPhan::query()->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);
            $this->chanKhiChuaDenNgayNhapDiem($lop->hocKy);

            if ($lop->daChotDiem()) {
                throw new LoiNghiepVu('GRADE_LOCKED', 'Lớp đã chốt điểm.');
            }

            $soDangKyActive = $lop->dangKyHocPhan()
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->count();

            if ($soDangKyActive === 0) {
                throw new LoiNghiepVu(
                    'NO_ACTIVE_ENROLLMENTS',
                    'Lớp chưa có sinh viên đăng ký đang hoạt động, không thể chốt điểm.',
                );
            }

            $thieuDiem = $this->danhSachThieuDiemThanhPhan($lop);

            if ($thieuDiem !== []) {
                throw new LoiNghiepVu(
                    'GRADE_INCOMPLETE',
                    'Còn sinh viên chưa đủ điểm thành phần, không chốt được.',
                    errors: ['thieu_diem' => $thieuDiem],
                );
            }

            $lop->chot_diem_luc = now();
            $lop->chot_diem_boi = $nguoiThucHienId;
            $lop->save();

            $this->thongBaoService->guiChoSinhVienLop(
                $lop,
                'DIEM_DA_CHOT',
                'Điểm học phần đã được chốt',
                'Điểm môn '.$lop->monHoc()->value('ten_mon').' đã được chốt. Bạn có thể xem kết quả học tập.',
                '/diem-cua-toi',
                ['lop_hoc_phan_id' => $lop->id],
            );

            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::CHOT_DIEM,
                null,
                ['chot_diem_luc' => $lop->chot_diem_luc->toDateTimeString()],
                nguoiThucHienId: $nguoiThucHienId,
            );

            $soDongDiem = $lop->dangKyHocPhan()
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->whereHas('diem')
                ->count();

            return [$lop->fresh()->load($this->quanHeCanThiet()), $soDongDiem];
        });
    }

    /**
     * Mở khóa điểm (ADMIN). Idempotent: lớp chưa chốt thì không làm gì, trả `false`
     * để controller báo đúng sự thật thay vì dựng mã lỗi không có trong hợp đồng.
     *
     * @return array{0: LopHocPhan, 1: bool} Lớp và cờ "có thật sự mở khóa"
     */
    public function moKhoaDiem(LopHocPhan $lop, string $lyDo, int $nguoiThucHienId): array
    {
        return DB::transaction(function () use ($lop, $lyDo, $nguoiThucHienId) {
            $lop = LopHocPhan::query()->with('hocKy')->lockForUpdate()->findOrFail($lop->id);
            $this->chanKhiHocKyDaDong($lop->hocKy);

            if (! $lop->daChotDiem()) {
                return [$lop->load($this->quanHeCanThiet()), false];
            }

            $cu = $lop->chot_diem_luc->toDateTimeString();
            $lop->chot_diem_luc = null;
            $lop->chot_diem_boi = null;
            $lop->save();

            // Mở khóa điểm là thao tác nhạy cảm nhất trong module điểm: luôn ghi nhật ký
            // kèm lý do, kể cả khi sau này có thêm đường mở khóa khác.
            NhatKy::ghi(
                'lop_hoc_phan',
                $lop->id,
                NhatKy::MO_KHOA,
                ['chot_diem_luc' => $cu],
                ['chot_diem_luc' => null],
                ghiChu: $lyDo,
                nguoiThucHienId: $nguoiThucHienId,
            );

            return [$lop->fresh()->load($this->quanHeCanThiet()), true];
        });
    }

    /**
     * Danh sách sinh viên đang học lớp (đăng ký ACTIVE) — SCR-28.
     *
     * @return array<int, array<string, mixed>>
     */
    public function danhSachSinhVien(LopHocPhan $lop): array
    {
        return $lop->dangKyHocPhan()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->with(['sinhVien.lopHanhChinh'])
            ->orderBy('id')
            ->get()
            ->map(function (DangKyHocPhan $dangKy) {
                $sinhVien = $dangKy->sinhVien;

                return [
                    'id' => $sinhVien->id,
                    'ma_sv' => $sinhVien->ma_sv,
                    'ho_ten' => $sinhVien->ho_ten,
                    'email' => $sinhVien->email,
                    'lop' => $sinhVien->lopHanhChinh?->ten_lop,
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                ];
            })
            ->all();
    }

    /**
     * Bảng điểm cả lớp — SCR-29/SCR-41.
     *
     * @return array<int, array<string, mixed>>
     */
    public function bangDiem(LopHocPhan $lop): array
    {
        $lop->loadMissing('monHoc');
        $monHoc = $lop->monHoc;
        $chiNhapTongKet = $monHoc?->chiNhapDiemTongKet() ?? false;
        $dangKys = $lop->dangKyHocPhan()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->with(['sinhVien.lopHanhChinh', 'diem'])
            ->orderBy('id')
            ->get();

        $monTheoDangKy = $dangKys
            ->mapWithKeys(fn (DangKyHocPhan $dk) => [$dk->id => $monHoc])
            ->all();
        $duThiTheoDangKy = $this->layDiemService()->tinhDieuKienDuThiTheoDangKy(
            $dangKys->pluck('id')->all(),
            $monTheoDangKy,
        );

        return $dangKys
            ->map(function (DangKyHocPhan $dangKy) use ($lop, $monHoc, $chiNhapTongKet, $duThiTheoDangKy) {
                /** @var Diem|null $diem */
                $diem = $dangKy->diem;
                $duThi = $duThiTheoDangKy[$dangKy->id] ?? [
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
                    'xep_loai' => $diem?->xep_loai,
                    'quy_doi_diem_id' => $diem?->quy_doi_diem_id,
                    'diem_he_4' => $this->soHoacNull($diem?->diem_he_4),
                    'ket_qua' => $diem?->ket_qua,
                    'da_chot_diem' => $lop->daChotDiem(),
                    'duoc_du_thi' => $duThi['duoc_du_thi'],
                    'so_tiet_vang' => $duThi['so_tiet_vang'],
                    'so_tiet_vang_toi_da' => $duThi['so_tiet_vang_toi_da'],
                    'ly_do_cam_thi' => $duThi['ly_do_cam_thi'],
                ];
            })
            ->all();
    }

    /**
     * Thống kê chuyên cần cả lớp — SCR-40.
     *
     * Tỷ lệ chuyên cần = (PRESENT + LATE) / (số buổi đã điểm danh − EXCUSED).
     * Buổi vắng có phép bị loại khỏi mẫu số (docs/06-test-plan.md §4). Mẫu số bằng 0 → `null`.
     *
     * @return array<string, mixed>
     */
    public function thongKeChuyenCan(LopHocPhan $lop): array
    {
        $dangKys = $lop->dangKyHocPhan()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->with(['sinhVien.lopHanhChinh'])
            ->orderBy('id')
            ->get();

        $theoDangKy = DiemDanh::query()
            ->whereIn('dang_ky_hoc_phan_id', $dangKys->pluck('id'))
            ->get()
            ->groupBy('dang_ky_hoc_phan_id');

        $tongBuoi = $lop->buoiHoc()->count();

        $sinhVien = $dangKys->map(function (DangKyHocPhan $dangKy) use ($theoDangKy) {
            $banGhi = $theoDangKy->get($dangKy->id, collect());
            $dem = fn (string $trangThai) => $banGhi->where('trang_thai', $trangThai)->count();

            $coMat = $dem(DiemDanh::PRESENT);
            $diMuon = $dem(DiemDanh::LATE);
            $vang = $dem(DiemDanh::ABSENT);
            $coPhep = $dem(DiemDanh::EXCUSED);
            $mauSo = $coMat + $diMuon + $vang;

            return [
                'dang_ky_hoc_phan_id' => $dangKy->id,
                'sinh_vien' => [
                    'id' => $dangKy->sinhVien->id,
                    'ma_sv' => $dangKy->sinhVien->ma_sv,
                    'ho_ten' => $dangKy->sinhVien->ho_ten,
                    'email' => $dangKy->sinhVien->email,
                    'lop' => $dangKy->sinhVien->lopHanhChinh?->ten_lop,
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                ],
                'co_mat' => $coMat,
                'di_muon' => $diMuon,
                'vang' => $vang,
                'co_phep' => $coPhep,
                'ty_le' => $mauSo === 0 ? null : round(($coMat + $diMuon) / $mauSo, 4),
            ];
        })->all();

        return [
            'lop_hoc_phan_id' => $lop->id,
            'ma_lop_hp' => $lop->ma_lop_hp,
            'tong_buoi' => $tongBuoi,
            'sinh_vien' => $sinhVien,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function danhSachThieuDiemThanhPhan(LopHocPhan $lop): array
    {
        $lop->loadMissing('monHoc');
        $chiNhapTongKet = $lop->monHoc?->chiNhapDiemTongKet() ?? false;

        return $lop->dangKyHocPhan()
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->with(['sinhVien', 'diem'])
            ->get()
            ->filter(fn (DangKyHocPhan $dangKy) => $chiNhapTongKet
                ? ($dangKy->diem === null || $dangKy->diem->diem_tong_ket === null)
                : ($dangKy->diem === null || ! $dangKy->diem->duDiemThanhPhan()))
            ->map(fn (DangKyHocPhan $dangKy) => [
                'dang_ky_hoc_phan_id' => $dangKy->id,
                'ma_sv' => $dangKy->sinhVien?->ma_sv,
                'ho_ten' => $dangKy->sinhVien?->ho_ten,
            ])
            ->values()
            ->all();
    }

    /**
     * Áp dụng trạng thái mới cho lớp, kèm hiệu ứng phụ khi hủy lớp (FR-08.04).
     */
    private function apDungTrangThai(LopHocPhan $lop, string $trangThaiMoi, int $nguoiThucHienId): void
    {
        if ($trangThaiMoi === LopHocPhan::CANCELLED) {
            // BR-29: phải mở khóa điểm trước khi hủy lớp đã chốt.
            if ($lop->daChotDiem()) {
                throw new LoiNghiepVu(
                    'GRADE_LOCKED',
                    'Lớp đã chốt điểm, phải mở khóa điểm trước khi hủy.',
                );
            }

            $lop->dangKyHocPhan()
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->update([
                    'trang_thai' => DangKyHocPhan::CANCELLED,
                    'huy_boi' => $nguoiThucHienId,
                    'huy_luc' => now(),
                    'ly_do_huy' => 'Hủy lớp học phần',
                    'updated_at' => now(),
                ]);

            $lop->buoiHoc()
                ->where('trang_thai', BuoiHoc::SCHEDULED)
                ->update([
                    'trang_thai' => BuoiHoc::CANCELLED,
                    'ly_do_huy' => 'Hủy lớp học phần',
                    'updated_at' => now(),
                ]);

            $lop->si_so_hien_tai = 0;
        }

        $lop->trang_thai = $trangThaiMoi;
        $lop->save();
    }

    /**
     * FR-08.03 — đổi môn hoặc đổi học kỳ bị chặn khi lớp đã có đăng ký khác CANCELLED.
     *
     * @param  array<string, mixed>  $duLieu
     */
    private function chanKhiDoiMonHoacHocKy(LopHocPhan $lop, array $duLieu): void
    {
        $coDangKy = $lop->dangKyHocPhan()
            ->where('trang_thai', '!=', DangKyHocPhan::CANCELLED)
            ->exists();

        if (! $coDangKy) {
            return;
        }

        if (isset($duLieu['mon_hoc_id']) && (int) $duLieu['mon_hoc_id'] !== $lop->mon_hoc_id) {
            throw new LoiNghiepVu(
                'SUBJECT_CHANGE_BLOCKED',
                'Lớp đã có đăng ký, không đổi được môn học.',
            );
        }

        if (isset($duLieu['hoc_ky_id']) && (int) $duLieu['hoc_ky_id'] !== $lop->hoc_ky_id) {
            throw new LoiNghiepVu(
                'SEMESTER_CHANGE_BLOCKED',
                'Lớp đã có đăng ký, không đổi được học kỳ.',
            );
        }
    }

    /**
     * FR-08.03 — đổi giảng viên thì kiểm tra trùng lịch trên các buổi SCHEDULED.
     *
     * @param  array<string, mixed>  $duLieu
     */
    private function chanKhiTrungLichGiangVien(LopHocPhan $lop, array $duLieu): void
    {
        if (! isset($duLieu['giang_vien_id']) || (int) $duLieu['giang_vien_id'] === $lop->giang_vien_id) {
            return;
        }

        $buoiCuaLop = $lop->buoiHoc()
            ->where('trang_thai', BuoiHoc::SCHEDULED)
            ->get(['ngay_hoc', 'gio_bat_dau', 'gio_ket_thuc']);

        if ($buoiCuaLop->isEmpty()) {
            return;
        }

        $giangVienMoi = GiangVien::query()->findOrFail($duLieu['giang_vien_id']);

        $trungLich = BuoiHoc::query()
            ->where('trang_thai', BuoiHoc::SCHEDULED)
            ->whereHas('lopHocPhan', fn ($truyVan) => $truyVan
                ->where('giang_vien_id', $giangVienMoi->id)
                ->where('id', '!=', $lop->id))
            ->where(function ($truyVan) use ($buoiCuaLop) {
                foreach ($buoiCuaLop as $buoi) {
                    $truyVan->orWhere(fn ($dieuKien) => $dieuKien
                        ->whereDate('ngay_hoc', $buoi->ngay_hoc)
                        ->where('gio_bat_dau', '<', $buoi->gio_ket_thuc)
                        ->where('gio_ket_thuc', '>', $buoi->gio_bat_dau));
                }
            })
            ->with('lopHocPhan:id,ma_lop_hp')
            ->get()
            ->map(fn (BuoiHoc $buoi) => [
                'ngay_hoc' => $buoi->ngay_hoc->format('Y-m-d'),
                'gio_bat_dau' => $buoi->gio_bat_dau,
                'gio_ket_thuc' => $buoi->gio_ket_thuc,
                'loai' => 'giang_vien',
                'doi_tuong' => $giangVienMoi->ma_gv,
                'ma_lop_hp' => $buoi->lopHocPhan?->ma_lop_hp,
            ])
            ->values()
            ->all();

        if ($trungLich !== []) {
            throw new LoiNghiepVu(
                'SCHEDULE_CONFLICT',
                'Giảng viên mới bị trùng lịch với lớp khác.',
                errors: ['trung_lich' => $trungLich],
            );
        }
    }

    /**
     * BR-14: học kỳ CLOSED chỉ đọc, mọi thao tác ghi đều bị chặn.
     */
    private function chanKhiHocKyDaDong(?HocKy $hocKy): void
    {
        if ($hocKy?->trang_thai === HocKy::CLOSED) {
            throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã đóng, chỉ đọc.');
        }
    }

    private function chanKhiChuaDenNgayNhapDiem(?HocKy $hocKy): void
    {
        $ngayChoPhep = $hocKy?->ngay_bat_dau_nhap_diem;

        if ($ngayChoPhep === null || today()->lt($ngayChoPhep)) {
            $ngayHienThi = $ngayChoPhep?->format('d/m/Y');
            $thongBao = $ngayHienThi
                ? "Chỉ được nhập và chốt điểm từ ngày {$ngayHienThi}."
                : 'Học kỳ chưa được cấu hình ngày bắt đầu nhập điểm.';

            throw new LoiNghiepVu('GRADE_ENTRY_NOT_OPEN', $thongBao, 409);
        }
    }

    /**
     * @param  array<string, int|float|null>  $diem
     * @param  array<string, int|float>  $trongSo
     * @param  array<int, array{tu: int|float, den: int|float, chu: string, he_4: int|float, xep_loai: string, dat: bool}>  $bangQuyDoi
     * @return array{diem_tong_ket: float|null, diem_chu: string|null, xep_loai: string|null, diem_he_4: float|null, ket_qua: string|null}
     */
    private function tinhKetQuaDiem(array $diem, array $trongSo, array $bangQuyDoi): array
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

        throw new LogicException('Bảng quy đổi điểm không bao phủ điểm tổng kết.');
    }

    private function giaTriDiemAudit(mixed $giaTri): ?string
    {
        if ($giaTri === null) {
            return null;
        }

        return is_numeric($giaTri)
            ? number_format((float) $giaTri, 2, '.', '')
            : (string) $giaTri;
    }

    /**
     * @return array<int, string>
     */
    private function quanHeCanThiet(): array
    {
        return ['monHoc', 'hocKy', 'giangVien'];
    }

    /**
     * @return array<string, mixed>
     */
    private function duLieuGhiNhatKy(LopHocPhan $lop): array
    {
        return $lop->only([
            'ma_lop_hp',
            'mon_hoc_id',
            'hoc_ky_id',
            'giang_vien_id',
            'si_so_toi_da',
            'trang_thai',
        ]);
    }

    /**
     * Cột `decimal:2` của Eloquent trả chuỗi; hợp đồng khai số hoặc null.
     */
    private function soHoacNull(mixed $giaTri): ?float
    {
        return $giaTri === null ? null : (float) $giaTri;
    }
}
