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
    public function __construct(
        private readonly ThongBaoService $thongBaoService,
        private readonly CacheLopHocPhanService $cacheLop,
    ) {}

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
        $ketQua = DB::transaction(function () use ($sinhVien, $lop, $nguoiThucHienId, $adminOverride) {
            // Chỉ khóa dòng sinh_vien của chính SV đang đăng ký; KHÔNG lockForUpdate()
            // lên lop_hoc_phan ở đầu transaction để tránh tranh chấp khóa hàng trăm SV.
            $sinhVien = SinhVien::query()->with(['lopHanhChinh', 'user'])->lockForUpdate()->findOrFail($sinhVien->id);
            $lop = LopHocPhan::query()->with(['hocKy', 'monHoc'])->findOrFail($lop->id);
            $this->kiemTraDieuKienDangKy($sinhVien, $lop, $adminOverride);

            $dangKy = DangKyHocPhan::query()
                ->where('sinh_vien_id', $sinhVien->id)
                ->where('lop_hoc_phan_id', $lop->id)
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

            if ((int) $lop->si_so_hien_tai >= (int) $lop->si_so_toi_da) {
                throw new LoiNghiepVu('SECTION_FULL', 'Lớp học phần đã đủ sĩ số.');
            }

            $this->kiemTraTrungLich($sinhVien, $lop);

            // Atomic Conditional Update: chỉ giữ X-lock trên lớp trong < 2ms trước khi commit.
            $daTruCho = DB::table('lop_hoc_phan')
                ->where('id', $lop->id)
                ->whereNull('deleted_at')
                ->where('trang_thai', LopHocPhan::OPEN)
                ->whereColumn('si_so_hien_tai', '<', 'si_so_toi_da')
                ->increment('si_so_hien_tai', 1);

            if ($daTruCho === 0) {
                $trangThaiMoi = DB::table('lop_hoc_phan')->where('id', $lop->id)->value('trang_thai');
                if ($trangThaiMoi !== LopHocPhan::OPEN) {
                    throw new LoiNghiepVu('SECTION_NOT_OPEN', 'Lớp học phần không nhận đăng ký.');
                }

                throw new LoiNghiepVu('SECTION_FULL', 'Lớp học phần đã đủ sĩ số.');
            }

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

        $this->cacheLop->xoaCacheHocKy($lop->hoc_ky_id);

        return $ketQua;
    }

    public function huy(DangKyHocPhan $dangKy, User $nguoiThucHien, ?string $lyDo = null): DangKyHocPhan
    {
        $hocKyId = null;

        $ketQua = DB::transaction(function () use ($dangKy, $nguoiThucHien, $lyDo, &$hocKyId) {
            $dangKy = DangKyHocPhan::query()->with(['lopHocPhan.hocKy', 'sinhVien.user'])->lockForUpdate()->findOrFail($dangKy->id);
            $hocKyId = $dangKy->lopHocPhan?->hoc_ky_id;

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

            DB::table('lop_hoc_phan')
                ->where('id', $dangKy->lop_hoc_phan_id)
                ->update([
                    'si_so_hien_tai' => DB::raw('CASE WHEN si_so_hien_tai > 0 THEN si_so_hien_tai - 1 ELSE 0 END'),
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

        $this->cacheLop->xoaCacheHocKy($hocKyId);

        return $ketQua;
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

        $duLieuCtdt = $this->cacheLop->rememberMonChuongTrinh(
            (int) $lopHanhChinh->nganh_id,
            (string) $lopHanhChinh->khoa_hoc,
            fn () => $this->docDuLieuCtdt((int) $lopHanhChinh->nganh_id, (string) $lopHanhChinh->khoa_hoc),
        );

        $namHoc = $hocKy->namBatDauNamHoc();

        if ($duLieuCtdt === null || $namHoc === null || $namHoc < $lopHanhChinh->nam_nhap_hoc) {
            throw new LoiNghiepVu(
                'SUBJECT_NOT_IN_CURRICULUM',
                'Không tìm thấy chương trình đào tạo áp dụng cho sinh viên và học kỳ này.',
                422,
            );
        }

        $chuongTrinhId = (int) ($duLieuCtdt['id'] ?? 0);
        if ($chuongTrinhId === 0) {
            $duLieuCtdt = $this->docDuLieuCtdt((int) $lopHanhChinh->nganh_id, (string) $lopHanhChinh->khoa_hoc);
            $chuongTrinhId = (int) ($duLieuCtdt['id'] ?? 0);
        }

        $soKyToiDa = (int) ($duLieuCtdt['so_ky'] ?: 8);
        $kyThuTinh = (($namHoc - $lopHanhChinh->nam_nhap_hoc) * 2) + (int) $hocKy->ky_thu;

        if ($kyThuTinh > $soKyToiDa && $this->daHoanThanhChuongTrinh($sinhVien, $chuongTrinhId)) {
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

        $duLieuHieuLuc = $duLieuCtdt;
        $monId = (int) $lop->mon_hoc_id;
        $duocHoc = $kyThuChuongTrinh === null
            ? isset($duLieuHieuLuc['mon'][$monId])
            : isset($duLieuHieuLuc['mon'][$monId][$kyThuChuongTrinh]);

        // Nếu cache miss phần tử mới (vd: vừa thêm trực tiếp trong test), kiểm tra lại DB 1 lần.
        if (! $duocHoc) {
            $duLieuMoi = $this->docDuLieuCtdt((int) $lopHanhChinh->nganh_id, (string) $lopHanhChinh->khoa_hoc);
            $duocHoc = $duLieuMoi !== null && ($kyThuChuongTrinh === null
                ? isset($duLieuMoi['mon'][$monId])
                : isset($duLieuMoi['mon'][$monId][$kyThuChuongTrinh]));
            if ($duocHoc) {
                $duLieuHieuLuc = $duLieuMoi;
                $this->cacheLop->xoaCacheChuongTrinh((int) $lopHanhChinh->nganh_id, (string) $lopHanhChinh->khoa_hoc);
            }
        }

        if (! $duocHoc) {
            throw new LoiNghiepVu(
                'SUBJECT_NOT_IN_CURRICULUM',
                'Môn học không thuộc chương trình đào tạo của sinh viên trong học kỳ này.',
                422,
            );
        }

        if ($lop->monHoc?->laDoAnTotNghiep()) {
            $kyThuDoAn = $kyThuChuongTrinh;
            if ($kyThuDoAn === null) {
                $cacKy = array_keys($duLieuHieuLuc['mon'][$monId] ?? []);
                $kyDau = $cacKy[0] ?? null;
                $kyThuDoAn = is_int($kyDau) ? $kyDau : null;
            }
            $this->kiemTraDieuKienDoAnTotNghiep($sinhVien, $lop, (int) $duLieuHieuLuc['id'], $kyThuDoAn);
        }
    }

    private function daHoanThanhChuongTrinh(SinhVien $sinhVien, int $chuongTrinhId): bool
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
            ->where('chuong_trinh_id', $chuongTrinhId)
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
        int $chuongTrinhId,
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
                ->where('chuong_trinh_id', $chuongTrinhId)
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

    /**
     * @return array{id: int, so_ky: int, mon: array<int, array<int|string, bool>>}|null
     */
    private function docDuLieuCtdt(int $nganhId, string $khoaHoc): ?array
    {
        $chuongTrinh = ChuongTrinhDaoTao::query()
            ->where('nganh_id', $nganhId)
            ->where('khoa_hoc', $khoaHoc)
            ->first(['id', 'so_ky']);

        if ($chuongTrinh === null) {
            return null;
        }

        $rows = ChuongTrinhMon::query()
            ->where('chuong_trinh_id', $chuongTrinh->id)
            ->get(['mon_hoc_id', 'ky_thu']);

        $mon = [];
        foreach ($rows as $r) {
            $kyKey = $r->ky_thu !== null ? (int) $r->ky_thu : 'null';
            $mon[(int) $r->mon_hoc_id][$kyKey] = true;
        }

        return [
            'id' => (int) $chuongTrinh->id,
            'so_ky' => (int) ($chuongTrinh->so_ky ?: 8),
            'mon' => $mon,
        ];
    }

    private function kiemTraTrungLich(SinhVien $sinhVien, LopHocPhan $lop): void
    {
        if ($lop->monHoc?->laThucTapTotNghiep()) {
            return;
        }

        $docBuoiMoi = static fn (): array => BuoiHoc::query()
            ->where('lop_hoc_phan_id', $lop->id)
            ->where('trang_thai', 'SCHEDULED')
            ->get(['ngay_hoc', 'gio_bat_dau', 'gio_ket_thuc'])
            ->map(static fn (BuoiHoc $b): array => [
                'ngay_hoc' => $b->ngay_hoc->toDateString(),
                'gio_bat_dau' => substr((string) $b->gio_bat_dau, 0, 5),
                'gio_ket_thuc' => substr((string) $b->gio_ket_thuc, 0, 5),
            ])
            ->all();

        $buoiMoi = $this->cacheLop->rememberBuoiHocLop($lop->id, $docBuoiMoi);

        if ($buoiMoi === []) {
            return;
        }

        $buoiDaDangKy = DB::table('buoi_hoc as b')
            ->join('lop_hoc_phan as l', 'l.id', '=', 'b.lop_hoc_phan_id')
            ->join('dang_ky_hoc_phan as dk', 'dk.lop_hoc_phan_id', '=', 'l.id')
            ->whereNull('b.deleted_at')
            ->whereNull('l.deleted_at')
            ->where('b.trang_thai', 'SCHEDULED')
            ->where('dk.sinh_vien_id', $sinhVien->id)
            ->where('dk.trang_thai', DangKyHocPhan::ACTIVE)
            ->get(['l.ma_lop_hp', 'b.ngay_hoc', 'b.gio_bat_dau', 'b.gio_ket_thuc']);

        foreach ($buoiMoi as $moi) {
            foreach ($buoiDaDangKy as $daDangKy) {
                $ngayDaDk = substr((string) $daDangKy->ngay_hoc, 0, 10);
                $gioBdDaDk = substr((string) $daDangKy->gio_bat_dau, 0, 5);
                $gioKtDaDk = substr((string) $daDangKy->gio_ket_thuc, 0, 5);

                if ($moi['ngay_hoc'] === $ngayDaDk
                    && $moi['gio_bat_dau'] < $gioKtDaDk
                    && $moi['gio_ket_thuc'] > $gioBdDaDk) {
                    throw new LoiNghiepVu(
                        'SCHEDULE_CONFLICT',
                        "Lịch lớp {$lop->ma_lop_hp} ngày {$moi['ngay_hoc']} {$moi['gio_bat_dau']}-{$moi['gio_ket_thuc']} bị chồng với lớp {$daDangKy->ma_lop_hp} ngày {$ngayDaDk} {$gioBdDaDk}-{$gioKtDaDk} bạn đã đăng ký.",
                        errors: [
                            'trung_lich' => [[
                                'lop_moi' => ['ma_lop_hp' => $lop->ma_lop_hp],
                                'buoi_moi' => [
                                    'ngay_hoc' => $moi['ngay_hoc'],
                                    'gio_bat_dau' => $moi['gio_bat_dau'],
                                    'gio_ket_thuc' => $moi['gio_ket_thuc'],
                                ],
                                'lop_da_dang_ky' => ['ma_lop_hp' => $daDangKy->ma_lop_hp],
                                'buoi_da_dang_ky' => [
                                    'ngay_hoc' => $ngayDaDk,
                                    'gio_bat_dau' => $gioBdDaDk,
                                    'gio_ket_thuc' => $gioKtDaDk,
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
