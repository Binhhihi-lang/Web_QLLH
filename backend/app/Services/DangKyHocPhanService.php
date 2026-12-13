<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\BuoiHoc;
use App\Models\ChuongTrinhDaoTao;
use App\Models\ChuongTrinhMon;
use App\Models\DangKyHocPhan;
use App\Models\Diem;
use App\Models\DiemDanh;
use App\Models\HocKy;
use App\Models\LopHocPhan;
use App\Models\NhatKy;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DangKyHocPhanService
{
    public function __construct(private readonly ThongBaoService $thongBaoService) {}

    /** @return array<int, array<string, mixed>> */
    public function dangKyHangLoat(LopHocPhan $lop, array $sinhVienIds, int $nguoiThucHienId): array
    {
        $ketQua = [];

        foreach ($sinhVienIds as $sinhVienId) {
            $sinhVien = SinhVien::query()->with('lopHanhChinh')->find($sinhVienId);

            if ($sinhVien === null) {
                $ketQua[] = ['sinh_vien_id' => (int) $sinhVienId, 'ket_qua' => 'THAT_BAI', 'ma_loi' => 'NOT_FOUND', 'message' => 'Không tìm thấy sinh viên.'];

                continue;
            }

            try {
                $dangKy = $this->dangKy($sinhVien, $lop, $nguoiThucHienId, true);
                $ketQua[] = [
                    'sinh_vien_id' => $sinhVien->id,
                    'ma_sv' => $sinhVien->ma_sv,
                    'ket_qua' => 'THANH_CONG',
                    'dang_ky_hoc_phan_id' => $dangKy->id,
                ];
            } catch (LoiNghiepVu $exception) {
                $ketQua[] = [
                    'sinh_vien_id' => $sinhVien->id,
                    'ma_sv' => $sinhVien->ma_sv,
                    'ket_qua' => 'THAT_BAI',
                    'ma_loi' => $exception->maLoi,
                    'message' => $exception->getMessage(),
                ];
            }
        }

        $thanhCong = count(array_filter($ketQua, fn ($dong) => $dong['ket_qua'] === 'THANH_CONG'));

        return [
            'thanh_cong' => $thanhCong,
            'that_bai' => count($ketQua) - $thanhCong,
            'chi_tiet' => $ketQua,
        ];
    }

    public function dangKy(SinhVien $sinhVien, LopHocPhan $lop, int $nguoiThucHienId, bool $adminOverride = false): DangKyHocPhan
    {
        return DB::transaction(function () use ($sinhVien, $lop, $nguoiThucHienId, $adminOverride) {
            $lop = LopHocPhan::query()->with(['hocKy', 'monHoc'])->lockForUpdate()->findOrFail($lop->id);
            $sinhVien = SinhVien::query()->with(['lopHanhChinh', 'user'])->lockForUpdate()->findOrFail($sinhVien->id);
            $this->kiemTraDieuKienDangKy($sinhVien, $lop, $adminOverride);

            $dangKy = DangKyHocPhan::query()
                ->where('sinh_vien_id', $sinhVien->id)
                ->where('lop_hoc_phan_id', $lop->id)
                ->lockForUpdate()
                ->first();

            if ($dangKy?->trang_thai === DangKyHocPhan::ACTIVE) {
                throw new LoiNghiepVu('DUPLICATE_ENROLLMENT', 'Sinh viên đã đăng ký lớp học phần này.');
            }

            // Chỉ chặn KÍCH HOẠT LẠI đúng bản ghi cũ đã có điểm (BR-27): điểm
            // đã gắn với `dang_ky_hoc_phan_id` đó, bật lại sẽ treo điểm cũ.
            // Học lại đi qua LỚP KHÁC nên tạo đăng ký mới, không chạm nhánh này;
            // điều kiện học lại do `kiemTraMonDaDat()` quyết định.
            if ($dangKy !== null && Diem::query()->where('dang_ky_hoc_phan_id', $dangKy->id)->exists()) {
                throw new LoiNghiepVu('HAS_GRADE_OR_ATTENDANCE', 'Đăng ký cũ đã có điểm, không thể kích hoạt lại.');
            }

            if ($lop->trang_thai !== LopHocPhan::OPEN) {
                throw new LoiNghiepVu('SECTION_NOT_OPEN', 'Lớp học phần không nhận đăng ký.');
            }

            $this->kiemTraMonThuocChuongTrinhTrongKy($sinhVien, $lop);
            $this->kiemTraMonDaDat($sinhVien, $lop);

            $dangKyCungMon = DangKyHocPhan::query()
                ->where('sinh_vien_id', $sinhVien->id)
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->whereHas('lopHocPhan', fn ($query) => $query
                    ->where('hoc_ky_id', $lop->hoc_ky_id)
                    ->where('mon_hoc_id', $lop->mon_hoc_id));

            if ($dangKy !== null) {
                $dangKyCungMon->whereKeyNot($dangKy->id);
            }

            if ($dangKyCungMon->exists()) {
                throw new LoiNghiepVu('DUPLICATE_SUBJECT_IN_SEMESTER', 'Sinh viên đã đăng ký lớp khác cùng môn trong học kỳ.');
            }

            $dangKyDangHoc = DangKyHocPhan::query()
                ->where('sinh_vien_id', $sinhVien->id)
                ->where('trang_thai', DangKyHocPhan::ACTIVE)
                ->whereHas('lopHocPhan', fn ($query) => $query
                    ->where('hoc_ky_id', '!=', $lop->hoc_ky_id)
                    ->where('mon_hoc_id', $lop->mon_hoc_id))
                ->where(function ($query) {
                    $query->whereDoesntHave('diem')
                        ->orWhereHas('diem', fn ($diem) => $diem->whereNull('ket_qua'));
                });

            if ($dangKy !== null) {
                $dangKyDangHoc->whereKeyNot($dangKy->id);
            }

            if ($dangKyDangHoc->exists()) {
                throw new LoiNghiepVu('SUBJECT_IN_PROGRESS', 'Sinh viên đang đăng ký học môn này ở một lớp khác chưa có kết quả điểm.');
            }

            $dangKyHienTai = $lop->dangKyHocPhan()->where('trang_thai', DangKyHocPhan::ACTIVE)->count();
            if ($dangKyHienTai >= $lop->si_so_toi_da) {
                throw new LoiNghiepVu('SECTION_FULL', 'Lớp học phần đã đủ sĩ số.');
            }

            $this->kiemTraTrungLich($sinhVien, $lop);

            $now = now();
            $laTaoMoi = $dangKy === null;
            $giaTriCu = $dangKy?->only(['trang_thai', 'dang_ky_luc', 'huy_luc', 'ly_do_huy']);
            if ($laTaoMoi) {
                $dangKy = DangKyHocPhan::query()->create([
                    'sinh_vien_id' => $sinhVien->id,
                    'lop_hoc_phan_id' => $lop->id,
                    'trang_thai' => DangKyHocPhan::ACTIVE,
                    'dang_ky_boi' => $nguoiThucHienId,
                    'dang_ky_luc' => $now,
                ]);
            } else {
                $dangKy->update([
                    'trang_thai' => DangKyHocPhan::ACTIVE,
                    'dang_ky_boi' => $nguoiThucHienId,
                    'dang_ky_luc' => $now,
                    'huy_boi' => null,
                    'huy_luc' => null,
                    'ly_do_huy' => null,
                ]);
            }

            if ($adminOverride) {
                NhatKy::ghi(
                    'dang_ky_hoc_phan',
                    $dangKy->id,
                    $laTaoMoi ? NhatKy::TAO : NhatKy::CAP_NHAT,
                    $giaTriCu,
                    [
                        'sinh_vien_id' => $sinhVien->id,
                        'lop_hoc_phan_id' => $lop->id,
                        'trang_thai' => DangKyHocPhan::ACTIVE,
                        'dang_ky_luc' => $now->toDateTimeString(),
                        'huy_boi' => null,
                        'huy_luc' => null,
                        'ly_do_huy' => null,
                    ],
                    nguoiThucHienId: $nguoiThucHienId,
                );

                if ($sinhVien->user !== null) {
                    $this->thongBaoService->gui(
                        $sinhVien->user,
                        'DANG_KY_HOC_PHAN',
                        'Đã được đăng ký học phần',
                        'Quản trị viên đã đăng ký bạn vào lớp '.$lop->ma_lop_hp.'.',
                        '/dang-ky-cua-toi',
                        ['lop_hoc_phan_id' => $lop->id],
                    );
                }
            }

            return $dangKy->fresh()->load($this->quanHeResource());
        });
    }

    public function huy(DangKyHocPhan $dangKy, User $nguoiThucHien, ?string $lyDo = null): DangKyHocPhan
    {
        return DB::transaction(function () use ($dangKy, $nguoiThucHien, $lyDo) {
            $dangKy = DangKyHocPhan::query()->with(['lopHocPhan.hocKy', 'sinhVien.user'])->lockForUpdate()->findOrFail($dangKy->id);
            if ($dangKy->trang_thai !== DangKyHocPhan::ACTIVE) {
                throw new LoiNghiepVu('DUPLICATE_ENROLLMENT', 'Đăng ký này đã được hủy.');
            }

            if ($dangKy->lopHocPhan?->hocKy?->trang_thai === HocKy::CLOSED) {
                throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã đóng, không thể hủy đăng ký.');
            }

            if ($dangKy->lopHocPhan?->daChotDiem()) {
                throw new LoiNghiepVu('GRADE_LOCKED', 'Lớp học phần đã chốt điểm, không thể hủy đăng ký.');
            }

            if (! $nguoiThucHien->laAdmin() && ! $dangKy->lopHocPhan->hocKy->dangMoDangKy()) {
                throw new LoiNghiepVu('OUTSIDE_REGISTRATION', 'Đã ngoài đợt đăng ký, không thể hủy.');
            }

            $coDiem = Diem::query()->where('dang_ky_hoc_phan_id', $dangKy->id)->exists();
            $coDiemDanh = DiemDanh::query()->where('dang_ky_hoc_phan_id', $dangKy->id)->exists();
            if ($coDiem || $coDiemDanh) {
                throw new LoiNghiepVu('HAS_GRADE_OR_ATTENDANCE', 'Đã có điểm hoặc điểm danh, không thể hủy đăng ký.');
            }

            $dangKy->update([
                'trang_thai' => DangKyHocPhan::CANCELLED,
                'huy_boi' => $nguoiThucHien->id,
                'huy_luc' => now(),
                'ly_do_huy' => $lyDo,
            ]);

            if ($nguoiThucHien->laAdmin()) {
                NhatKy::ghi('dang_ky_hoc_phan', $dangKy->id, NhatKy::DOI_TRANG_THAI,
                    ['trang_thai' => DangKyHocPhan::ACTIVE],
                    ['trang_thai' => DangKyHocPhan::CANCELLED, 'ly_do_huy' => $lyDo],
                    nguoiThucHienId: $nguoiThucHien->id);

                if ($dangKy->sinhVien?->user !== null) {
                    $this->thongBaoService->gui(
                        $dangKy->sinhVien->user,
                        'HUY_DANG_KY_HOC_PHAN',
                        'Đăng ký học phần đã bị hủy',
                        'Quản trị viên đã hủy đăng ký lớp '.$dangKy->lopHocPhan->ma_lop_hp.'.',
                        '/dang-ky-cua-toi',
                        ['lop_hoc_phan_id' => $dangKy->lopHocPhan->id],
                    );
                }
            }

            return $dangKy->fresh()->load($this->quanHeResource());
        });
    }

    private function kiemTraDieuKienDangKy(SinhVien $sinhVien, LopHocPhan $lop, bool $adminOverride): void
    {
        if (! $sinhVien->trang_thai || ! $sinhVien->user?->trang_thai) {
            throw new LoiNghiepVu('STUDENT_INACTIVE', 'Sinh viên không hoạt động.');
        }

        if ($lop->hocKy->trang_thai === HocKy::CLOSED) {
            throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã đóng, không nhận đăng ký.');
        }

        if (! $adminOverride && ! $lop->hocKy->dangMoDangKy()) {
            throw new LoiNghiepVu('OUTSIDE_REGISTRATION', 'Hiện không trong đợt đăng ký của học kỳ này.');
        }
    }

    /**
     * Chặn đăng ký lại môn đã ĐẠT từ điểm C trở lên (`diem_he_4 >= 2.0`).
     * Môn CHƯA ĐẠT (`F`) được phép học lại; môn ĐẠT dưới C (`D`, `D+`) được
     * phép đăng ký học cải thiện điểm.
     *
     * Kiểm trên mọi đăng ký ACTIVE của sinh viên (mọi học kỳ), không chỉ cùng lớp.
     * `Diem::ket_qua` null (chưa chấm) coi như chưa có kết luận nên không chặn.
     */
    private function kiemTraMonDaDat(SinhVien $sinhVien, LopHocPhan $lop): void
    {
        $cacDiemDat = Diem::query()
            ->join('dang_ky_hoc_phan', 'dang_ky_hoc_phan.id', '=', 'diem.dang_ky_hoc_phan_id')
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('lop_hoc_phan.mon_hoc_id', $lop->mon_hoc_id)
            ->where('diem.ket_qua', Diem::DAT)
            ->get(['diem.diem_he_4', 'diem.diem_chu', 'diem.diem_tong_ket']);

        $daDatTuCMuonChan = $cacDiemDat->contains(fn (Diem $d): bool => $this->diemDatTuCMuonChan($d));

        if ($daDatTuCMuonChan) {
            throw new LoiNghiepVu('SUBJECT_ALREADY_PASSED', 'Sinh viên đã đạt môn này từ điểm C trở lên, không thể đăng ký lại.');
        }
    }

    private function diemDatTuCMuonChan(Diem $diem): bool
    {
        if ($diem->diem_he_4 !== null) {
            return (float) $diem->diem_he_4 >= 2.0;
        }

        if ($diem->diem_chu !== null) {
            return ! in_array($diem->diem_chu, ['D', 'D+', 'F'], true);
        }

        if ($diem->diem_tong_ket !== null) {
            return (float) $diem->diem_tong_ket >= 5.5;
        }

        return true;
    }

    private function kiemTraMonThuocChuongTrinhTrongKy(SinhVien $sinhVien, LopHocPhan $lop): void
    {
        $lopHanhChinh = $sinhVien->lopHanhChinh;
        $hocKy = $lop->hocKy;

        if ($lopHanhChinh === null || $hocKy === null || $lopHanhChinh->nam_nhap_hoc === null) {
            throw new LoiNghiepVu(
                'SUBJECT_NOT_IN_CURRICULUM',
                'Không xác định được chương trình đào tạo của sinh viên để kiểm tra môn học.',
                422,
            );
        }

        $chuongTrinh = ChuongTrinhDaoTao::query()
            ->where('nganh_id', $lopHanhChinh->nganh_id)
            ->where('khoa_hoc', $lopHanhChinh->khoa_hoc)
            ->first();
        $namHoc = $hocKy->namBatDauNamHoc();

        if ($chuongTrinh === null || $namHoc === null || $namHoc < $lopHanhChinh->nam_nhap_hoc) {
            throw new LoiNghiepVu(
                'SUBJECT_NOT_IN_CURRICULUM',
                'Không tìm thấy chương trình đào tạo áp dụng cho sinh viên và học kỳ này.',
                422,
            );
        }

        $soKyToiDa = (int) ($chuongTrinh->so_ky ?: 8);
        $kyThuTinh = (($namHoc - $lopHanhChinh->nam_nhap_hoc) * 2) + (int) $hocKy->ky_thu;

        if ($kyThuTinh > $soKyToiDa && $this->daHoanThanhChuongTrinh($sinhVien, $chuongTrinh)) {
            throw new LoiNghiepVu(
                'SUBJECT_ALREADY_PASSED',
                'Sinh viên đã hoàn thành toàn bộ chương trình đào tạo, không thể đăng ký thêm học phần.',
            );
        }

        // Cho phép đăng ký linh hoạt mọi môn thuộc CTĐT (không khóa vào ky_thu hiện tại)
        // nếu: học kỳ 3, sinh viên đã vượt qua số kỳ chính khóa (khóa cuối trả nợ môn chưa đạt),
        // môn học lại (`KHONG_DAT`), môn học cải thiện (đã `DAT` nhưng dưới C), hoặc lớp nguyện vọng.
        $laHocLai = DangKyHocPhan::query()
            ->where('sinh_vien_id', $sinhVien->id)
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->whereHas('lopHocPhan', fn ($query) => $query->where('mon_hoc_id', $lop->mon_hoc_id))
            ->whereHas('diem', fn ($query) => $query->where('ket_qua', Diem::KHONG_DAT))
            ->exists();
        $laCaiThien = DangKyHocPhan::query()
            ->where('sinh_vien_id', $sinhVien->id)
            ->where('trang_thai', DangKyHocPhan::ACTIVE)
            ->whereHas('lopHocPhan', fn ($query) => $query->where('mon_hoc_id', $lop->mon_hoc_id))
            ->whereHas('diem', fn ($query) => $query->where('ket_qua', Diem::DAT))
            ->exists();
        $laLopNguyenVong = str_starts_with(strtoupper((string) $lop->ma_lop_hp), 'LOPNV');

        $kyThuChuongTrinh = ((int) $hocKy->ky_thu === 3 || $kyThuTinh > $soKyToiDa || $laHocLai || $laCaiThien || $laLopNguyenVong)
            ? null
            : $kyThuTinh;

        $chuongTrinhMon = ChuongTrinhMon::query()
            ->where('chuong_trinh_id', $chuongTrinh->id)
            ->where('mon_hoc_id', $lop->mon_hoc_id)
            ->when($kyThuChuongTrinh !== null, fn ($query) => $query->where('ky_thu', $kyThuChuongTrinh))
            ->first();

        if ($chuongTrinhMon === null) {
            throw new LoiNghiepVu(
                'SUBJECT_NOT_IN_CURRICULUM',
                'Môn học không thuộc chương trình đào tạo của sinh viên trong học kỳ này.',
                422,
            );
        }

        if ($lop->monHoc?->laDoAnTotNghiep()) {
            $this->kiemTraDieuKienDoAnTotNghiep($sinhVien, $lop, $chuongTrinh, $chuongTrinhMon->ky_thu);
        }
    }

    private function daHoanThanhChuongTrinh(SinhVien $sinhVien, ChuongTrinhDaoTao $chuongTrinh): bool
    {
        $monDaDatIds = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->join('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::DAT)
            ->pluck('lop_hoc_phan.mon_hoc_id')
            ->unique()
            ->all();

        $conMonKhongDat = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->join('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::KHONG_DAT)
            ->when($monDaDatIds !== [], fn ($query) => $query->whereNotIn('lop_hoc_phan.mon_hoc_id', $monDaDatIds))
            ->exists();

        if ($conMonKhongDat) {
            return false;
        }

        $monBatBuocIds = ChuongTrinhMon::query()
            ->where('chuong_trinh_id', $chuongTrinh->id)
            ->where('bat_buoc', true)
            ->pluck('mon_hoc_id')
            ->all();

        foreach ($monBatBuocIds as $monId) {
            if (! in_array($monId, $monDaDatIds, true)) {
                return false;
            }
        }

        return true;
    }

    private function kiemTraDieuKienDoAnTotNghiep(
        SinhVien $sinhVien,
        LopHocPhan $lop,
        ChuongTrinhDaoTao $chuongTrinh,
        ?int $kyThuDoAn,
    ): void {
        $monDaDatIds = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->join('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::DAT)
            ->pluck('lop_hoc_phan.mon_hoc_id')
            ->unique()
            ->all();

        $conNoKhongDat = DangKyHocPhan::query()
            ->join('lop_hoc_phan', 'lop_hoc_phan.id', '=', 'dang_ky_hoc_phan.lop_hoc_phan_id')
            ->join('diem', 'diem.dang_ky_hoc_phan_id', '=', 'dang_ky_hoc_phan.id')
            ->where('dang_ky_hoc_phan.sinh_vien_id', $sinhVien->id)
            ->where('dang_ky_hoc_phan.trang_thai', DangKyHocPhan::ACTIVE)
            ->where('diem.ket_qua', Diem::KHONG_DAT)
            ->where('lop_hoc_phan.mon_hoc_id', '!=', $lop->mon_hoc_id)
            ->when($monDaDatIds !== [], fn ($query) => $query->whereNotIn('lop_hoc_phan.mon_hoc_id', $monDaDatIds))
            ->exists();

        if ($conNoKhongDat) {
            throw new LoiNghiepVu(
                'UNRESOLVED_DEBT_FOR_THESIS',
                'Sinh viên phải trả nợ hết tất cả các môn chưa đạt trước khi đăng ký Đồ án tốt nghiệp.',
                422,
            );
        }

        if ($kyThuDoAn !== null) {
            $monBatBuocTruoc = ChuongTrinhMon::query()
                ->with('monHoc:id,ten_mon')
                ->where('chuong_trinh_id', $chuongTrinh->id)
                ->where('bat_buoc', true)
                ->where('ky_thu', '<', $kyThuDoAn)
                ->where('mon_hoc_id', '!=', $lop->mon_hoc_id)
                ->get()
                ->filter(fn (ChuongTrinhMon $item) => ! ($item->monHoc?->laDoAnTotNghiep() || $item->monHoc?->laThucTapTotNghiep()));

            $thieuMonBatBuoc = $monBatBuocTruoc->contains(
                fn (ChuongTrinhMon $item) => ! in_array($item->mon_hoc_id, $monDaDatIds, true),
            );

            if ($thieuMonBatBuoc) {
                throw new LoiNghiepVu(
                    'UNRESOLVED_DEBT_FOR_THESIS',
                    'Sinh viên phải hoàn thành tất cả các môn học phần bắt buộc các kỳ trước khi đăng ký Đồ án tốt nghiệp.',
                    422,
                );
            }
        }
    }

    private function kiemTraTrungLich(SinhVien $sinhVien, LopHocPhan $lop): void
    {
        if ($lop->monHoc?->laThucTapTotNghiep()) {
            return;
        }
        $buoiMoi = $lop->buoiHoc()->where('trang_thai', 'SCHEDULED')->get();
        if ($buoiMoi->isEmpty()) {
            return;
        }

        $buoiDaDangKy = BuoiHoc::query()
            ->with('lopHocPhan:id,ma_lop_hp')
            ->where('trang_thai', 'SCHEDULED')
            ->whereHas('lopHocPhan.dangKyHocPhan', fn ($query) => $query
                ->where('sinh_vien_id', $sinhVien->id)
                ->where('trang_thai', DangKyHocPhan::ACTIVE))
            ->get();

        foreach ($buoiMoi as $moi) {
            foreach ($buoiDaDangKy as $daDangKy) {
                if ($moi->ngay_hoc->isSameDay($daDangKy->ngay_hoc)
                    && $moi->gio_bat_dau < $daDangKy->gio_ket_thuc
                    && $moi->gio_ket_thuc > $daDangKy->gio_bat_dau) {
                    $ngayHoc = $moi->ngay_hoc->toDateString();
                    $gioBatDauMoi = substr((string) $moi->gio_bat_dau, 0, 5);
                    $gioKetThucMoi = substr((string) $moi->gio_ket_thuc, 0, 5);
                    $gioBatDauDaDangKy = substr((string) $daDangKy->gio_bat_dau, 0, 5);
                    $gioKetThucDaDangKy = substr((string) $daDangKy->gio_ket_thuc, 0, 5);
                    $lopDaDangKy = $daDangKy->lopHocPhan;

                    throw new LoiNghiepVu(
                        'SCHEDULE_CONFLICT',
                        "Lịch lớp {$lop->ma_lop_hp} ngày {$ngayHoc} {$gioBatDauMoi}-{$gioKetThucMoi} bị chồng với lớp {$lopDaDangKy->ma_lop_hp} ngày {$ngayHoc} {$gioBatDauDaDangKy}-{$gioKetThucDaDangKy} bạn đã đăng ký.",
                        errors: [
                            'trung_lich' => [[
                                'lop_moi' => ['ma_lop_hp' => $lop->ma_lop_hp],
                                'buoi_moi' => [
                                    'ngay_hoc' => $ngayHoc,
                                    'gio_bat_dau' => $gioBatDauMoi,
                                    'gio_ket_thuc' => $gioKetThucMoi,
                                ],
                                'lop_da_dang_ky' => ['ma_lop_hp' => $lopDaDangKy->ma_lop_hp],
                                'buoi_da_dang_ky' => [
                                    'ngay_hoc' => $daDangKy->ngay_hoc->toDateString(),
                                    'gio_bat_dau' => $gioBatDauDaDangKy,
                                    'gio_ket_thuc' => $gioKetThucDaDangKy,
                                ],
                            ]],
                        ],
                    );
                }
            }
        }
    }

    /** @return array<int, string> */
    private function quanHeResource(): array
    {
        return ['sinhVien', 'lopHocPhan.monHoc', 'lopHocPhan.hocKy', 'nguoiDangKy', 'nguoiHuy'];
    }
}
