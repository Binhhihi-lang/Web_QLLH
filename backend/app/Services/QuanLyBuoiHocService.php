<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\BuoiHoc;
use App\Models\HocKy;
use App\Models\LopHocPhan;
use App\Models\NhatKy;
use App\Models\PhongHoc;
use App\Models\TietHoc;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Nghiệp vụ ghi lịch học: sinh lịch hàng tuần, thêm/sửa/hủy buổi.
 *
 * Kiểm tra trùng lịch dùng ScheduleService (BR-06/BR-22). Ghi và kiểm tra
 * phải nằm trong cùng transaction, khóa phòng học để hai lần mở lớp đồng
 * thời không sinh ra hai buổi trùng phòng.
 */
class QuanLyBuoiHocService
{
    private const SO_BUOI_TOI_DA = 500;

    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ThongBaoService $thongBaoService,
        private readonly CacheLopHocPhanService $cacheLop,
    ) {}

    /**
     * @return Collection<int, BuoiHoc>
     */
    public function sinhLich(LopHocPhan $lop, array $duLieu, int $nguoiThucHienId)
    {
        $duLieu = Validator::make($duLieu, [
            'thu' => ['required', 'array', 'min:1', 'max:7'],
            'thu.*' => ['integer', 'between:2,8', 'distinct'],
            'tiet_bat_dau' => ['required', 'integer', 'between:1,15'],
            'tiet_ket_thuc' => ['required', 'integer', 'between:1,15', 'gte:tiet_bat_dau'],
            'phong_hoc_id' => ['required', 'integer'],
            'tu_ngay' => ['required', 'date_format:Y-m-d'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'hinh_thuc' => ['sometimes', 'string', 'in:'.implode(',', BuoiHoc::HINH_THUC)],
        ])->validate();

        $this->kiemTraLopChoGhi($lop);

        $phong = PhongHoc::query()->find($duLieu['phong_hoc_id']);
        if ($phong === null || ! $phong->trang_thai) {
            throw ValidationException::withMessages(['phong_hoc_id' => 'Phòng học không tồn tại hoặc đã ngừng sử dụng.']);
        }

        $khung = $this->khungGioCuaTiet((int) $duLieu['tiet_bat_dau'], (int) $duLieu['tiet_ket_thuc']);

        $tuNgay = CarbonImmutable::createFromFormat('Y-m-d', $duLieu['tu_ngay'])->startOfDay();
        $denNgay = CarbonImmutable::createFromFormat('Y-m-d', $duLieu['den_ngay'])->startOfDay();
        $this->kiemTraNgayTrongKy($lop, $tuNgay, 'tu_ngay');

        // Chỉ kẹp khi TOÀN BỘ khoảng nằm ở quá khứ. Khoảng trải từ quá khứ sang
        // tương lai thì kẹp `tu_ngay` lên hôm nay — người dùng chọn khoảng rộng,
        // bỏ qua ngày đã qua là tự nhiên, giống cách FR-10.02 kẹp `den_ngay`.
        $homNay = CarbonImmutable::now()->startOfDay();
        if ($denNgay->lessThan($homNay)) {
            throw new LoiNghiepVu('PAST_DATE', 'Không thể sinh lịch cho khoảng thời gian đã qua.');
        }

        if ($tuNgay->lessThan($homNay)) {
            $tuNgay = $homNay;
        }

        // FR-10.02: vượt quá ngày kết thúc học kỳ thì dừng, không báo lỗi.
        $ketThucHocKy = CarbonImmutable::instance($lop->hocKy->ngay_ket_thuc)->startOfDay();
        if ($denNgay->greaterThan($ketThucHocKy)) {
            $denNgay = $ketThucHocKy;
        }

        // Quy ước Việt Nam: 2..7 là Thứ 2..Thứ 7, 8 là Chủ nhật.
        // Carbon dayOfWeekIso: 1..7 là Thứ 2..Chủ nhật.
        $thu = collect($duLieu['thu'])->map(fn ($t) => $t === 8 ? 7 : (int) $t - 1)->all();
        $hinhThuc = $duLieu['hinh_thuc'] ?? BuoiHoc::HINH_THUC_LY_THUYET;
        $cacBuoi = [];
        $ngay = $tuNgay;

        while ($ngay->lessThanOrEqualTo($denNgay)) {
            if (in_array($ngay->dayOfWeekIso, $thu, true)) {
                $cacBuoi[] = [
                    'ngay_hoc' => $ngay->toDateString(),
                    'gio_bat_dau' => $khung['gio_bat_dau'],
                    'gio_ket_thuc' => $khung['gio_ket_thuc'],
                    'phong_hoc_id' => (int) $duLieu['phong_hoc_id'],
                    'tiet_bat_dau' => (int) $duLieu['tiet_bat_dau'],
                    'tiet_ket_thuc' => (int) $duLieu['tiet_ket_thuc'],
                    'hinh_thuc' => $hinhThuc,
                ];
            }

            $ngay = $ngay->addDay();
        }

        if ($cacBuoi === []) {
            throw ValidationException::withMessages(['thu' => 'Khoảng ngày đã chọn không có ngày nào rơi vào thứ đã chọn.']);
        }

        if (count($cacBuoi) > self::SO_BUOI_TOI_DA) {
            throw ValidationException::withMessages(['den_ngay' => 'Một lần sinh tối đa '.self::SO_BUOI_TOI_DA.' buổi.']);
        }

        return DB::transaction(function () use ($lop, $cacBuoi, $phong, $nguoiThucHienId) {
            // Khóa phòng để hai lần sinh lịch đồng thời không cùng đọc thấy phòng trống.
            PhongHoc::query()->lockForUpdate()->findOrFail($phong->id);

            $this->scheduleService->kiemTraDanhSach($lop, $cacBuoi);

            $daTao = new EloquentCollection;
            foreach ($cacBuoi as $buoi) {
                $daTao->push(BuoiHoc::query()->create([
                    ...$buoi,
                    'lop_hoc_phan_id' => $lop->id,
                    'trang_thai' => BuoiHoc::SCHEDULED,
                ]));
            }

            NhatKy::ghi(
                'buoi_hoc',
                $daTao->first()->id,
                NhatKy::TAO,
                nguoiThucHienId: $nguoiThucHienId,
                ghiChu: 'Sinh '.$daTao->count().' buổi cho lớp '.$lop->ma_lop_hp,
            );

            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);

            return $daTao;
        });
    }

    public function tao(LopHocPhan $lop, array $duLieu, int $nguoiThucHienId): BuoiHoc
    {
        $this->kiemTraLopChoGhi($lop);
        $duLieu = $this->chuanHoaDauVao($duLieu);

        $phong = PhongHoc::query()->find($duLieu['phong_hoc_id']);
        if ($phong === null || ! $phong->trang_thai) {
            throw ValidationException::withMessages(['phong_hoc_id' => 'Phòng học không tồn tại hoặc đã ngừng sử dụng.']);
        }

        $ngay = CarbonImmutable::createFromFormat('Y-m-d', $duLieu['ngay_hoc'])->startOfDay();
        $this->kiemTraNgayTrongKy($lop, $ngay, 'ngay_hoc');
        $this->kiemTraNgayChuaQua($ngay, 'ngay_hoc');

        if (! empty($duLieu['buoi_goc_id'])) {
            $goc = BuoiHoc::query()
                ->where('lop_hoc_phan_id', $lop->id)
                ->where('trang_thai', BuoiHoc::CANCELLED)
                ->find($duLieu['buoi_goc_id']);

            if ($goc === null) {
                throw ValidationException::withMessages([
                    'buoi_goc_id' => 'Buổi gốc không tồn tại, không thuộc lớp này, hoặc chưa bị hủy.',
                ]);
            }
        }

        return DB::transaction(function () use ($lop, $duLieu, $phong, $nguoiThucHienId) {
            PhongHoc::query()->lockForUpdate()->findOrFail($phong->id);
            $this->scheduleService->kiemTraTrungLich($lop, $duLieu);

            $buoi = BuoiHoc::query()->create([
                ...$duLieu,
                'lop_hoc_phan_id' => $lop->id,
                'trang_thai' => BuoiHoc::SCHEDULED,
            ]);

            NhatKy::ghi('buoi_hoc', $buoi->id, NhatKy::TAO, nguoiThucHienId: $nguoiThucHienId);
            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);

            return $buoi;
        });
    }

    public function sua(BuoiHoc $buoi, array $duLieu, bool $xacNhan, int $nguoiThucHienId): BuoiHoc
    {
        $lop = $buoi->lopHocPhan;
        $this->kiemTraLopChoGhi($lop);
        $this->kiemTraChuaCoDiemDanh($buoi, $xacNhan);

        $duLieu = $this->chuanHoaDauVao($duLieu + [
            'ngay_hoc' => $buoi->ngay_hoc->toDateString(),
            'gio_bat_dau' => substr($buoi->gio_bat_dau, 0, 5),
            'gio_ket_thuc' => substr($buoi->gio_ket_thuc, 0, 5),
            'phong_hoc_id' => $buoi->phong_hoc_id,
            'hinh_thuc' => $buoi->hinh_thuc,
        ]);

        $ngay = CarbonImmutable::createFromFormat('Y-m-d', $duLieu['ngay_hoc'])->startOfDay();
        $this->kiemTraNgayTrongKy($lop, $ngay, 'ngay_hoc');

        // Sửa một buổi đã có (ví dụ điểm danh bù cho buổi hôm qua) vẫn hợp lệ.
        // Chỉ chặn khi người dùng DỜI buổi sang một ngày khác đã trôi qua.
        if ($duLieu['ngay_hoc'] !== $buoi->ngay_hoc->toDateString()) {
            $this->kiemTraNgayChuaQua($ngay, 'ngay_hoc');
        }

        return DB::transaction(function () use ($buoi, $lop, $duLieu, $nguoiThucHienId) {
            PhongHoc::query()->lockForUpdate()->findOrFail($duLieu['phong_hoc_id']);
            $this->scheduleService->kiemTraTrungLich($lop, $duLieu, $buoi->id);

            $cu = $buoi->only(['ngay_hoc', 'gio_bat_dau', 'gio_ket_thuc', 'phong_hoc_id', 'tiet_bat_dau', 'tiet_ket_thuc']);
            $buoi->update($duLieu);

            NhatKy::ghi(
                'buoi_hoc',
                $buoi->id,
                NhatKy::CAP_NHAT,
                giaTriCu: $cu,
                giaTriMoi: $buoi->only(['ngay_hoc', 'gio_bat_dau', 'gio_ket_thuc', 'phong_hoc_id', 'tiet_bat_dau', 'tiet_ket_thuc']),
                nguoiThucHienId: $nguoiThucHienId,
            );

            if ($buoi->wasChanged(['ngay_hoc', 'gio_bat_dau', 'gio_ket_thuc', 'phong_hoc_id'])) {
                $noiDung = 'Lịch buổi học ngày '.$buoi->ngay_hoc->format('d/m/Y').' của lớp '.$lop->ma_lop_hp.' đã thay đổi.';
                $duLieuThongBao = ['lop_hoc_phan_id' => $lop->id, 'buoi_hoc_id' => $buoi->id];
                $this->thongBaoService->guiChoSinhVienLop(
                    $lop,
                    'THAY_DOI_LICH_HOC',
                    'Lịch học đã thay đổi',
                    $noiDung,
                    '/lich-hoc',
                    $duLieuThongBao,
                );
                $this->thongBaoService->guiChoGiangVien(
                    $lop->giang_vien_id,
                    'THAY_DOI_LICH_HOC',
                    'Lịch lớp học phần đã thay đổi',
                    $noiDung,
                    '/lop-hoc-phan/'.$lop->id.'/lich-hoc',
                    $duLieuThongBao,
                );
            }

            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);

            return $buoi->fresh();
        });
    }

    /**
     * Hủy buổi: giữ bản ghi trên lịch để đối chiếu, không xóa mềm.
     *
     * Buổi đã dạy chỉ ADMIN hủy được — giáo viên quên điểm danh/đi dạy nhầm vẫn
     * cần đường sửa sai. Điểm danh của buổi bị xóa cùng transaction, vì giữ lại
     * sẽ khiến buổi đã hủy vẫn được tính vào tỷ lệ chuyên cần.
     */
    public function huy(BuoiHoc $buoi, ?string $lyDo, bool $xacNhan, User $nguoiThucHien): BuoiHoc
    {
        $buoi->loadMissing('lopHocPhan.hocKy');
        $lop = $buoi->lopHocPhan;
        $this->kiemTraLopChoGhi($lop);

        $daDay = $buoi->trang_thai === BuoiHoc::DONE;

        if ($daDay && ! $nguoiThucHien->laAdmin()) {
            throw new LoiNghiepVu('FORBIDDEN', 'Chỉ quản trị viên hủy được buổi đã dạy.', status: 403);
        }

        $soDiemDanh = $buoi->diemDanh()->count();

        if ($soDiemDanh > 0 && ! $daDay) {
            $this->kiemTraChuaCoDiemDanh($buoi, $xacNhan);
        }

        return DB::transaction(function () use ($buoi, $lop, $lyDo, $daDay, $soDiemDanh, $nguoiThucHien) {
            if ($daDay) {
                // Buổi đã dạy: xóa điểm danh trước khi đánh dấu hủy, để không
                // còn dòng nào trỏ tới một buổi không diễn ra.
                $buoi->diemDanh()->delete();
            }

            $buoi->update([
                'trang_thai' => BuoiHoc::CANCELLED,
                'ly_do_huy' => $lyDo,
            ]);

            $ghiChu = $daDay
                ? 'Hủy buổi đã dạy, xóa '.$soDiemDanh.' dòng điểm danh'
                : 'Hủy buổi';

            NhatKy::ghi('buoi_hoc', $buoi->id, NhatKy::DOI_TRANG_THAI, nguoiThucHienId: $nguoiThucHien->id, ghiChu: $ghiChu);

            $noiDung = 'Buổi học ngày '.$buoi->ngay_hoc->format('d/m/Y').' của lớp '.$lop->ma_lop_hp.' đã bị hủy.';
            if ($lyDo !== null && trim($lyDo) !== '') {
                $noiDung .= ' Lý do: '.$lyDo;
            }
            $duLieuThongBao = ['lop_hoc_phan_id' => $lop->id, 'buoi_hoc_id' => $buoi->id];
            $this->thongBaoService->guiChoSinhVienLop(
                $lop,
                'HUY_BUOI_HOC',
                'Buổi học đã bị hủy',
                $noiDung,
                '/lich-hoc',
                $duLieuThongBao,
            );
            $this->thongBaoService->guiChoGiangVien(
                $lop->giang_vien_id,
                'HUY_BUOI_HOC',
                'Buổi học phụ trách đã bị hủy',
                $noiDung,
                '/lop-hoc-phan/'.$lop->id.'/lich-hoc',
                $duLieuThongBao,
            );

            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);

            return $buoi->fresh();
        });
    }

    public function moLai(BuoiHoc $buoi, int $nguoiThucHienId): BuoiHoc
    {
        $buoi->loadMissing('lopHocPhan.hocKy');
        $lop = $buoi->lopHocPhan;
        $this->kiemTraLopChoGhi($lop);

        if ($buoi->trang_thai !== BuoiHoc::CANCELLED) {
            throw new LoiNghiepVu('DELETE_BLOCKED', 'Chỉ mở lại buổi đang bị hủy.');
        }

        $duLieu = [
            'ngay_hoc' => $buoi->ngay_hoc->toDateString(),
            'gio_bat_dau' => substr($buoi->gio_bat_dau, 0, 5),
            'gio_ket_thuc' => substr($buoi->gio_ket_thuc, 0, 5),
            'phong_hoc_id' => $buoi->phong_hoc_id,
        ];

        return DB::transaction(function () use ($buoi, $lop, $duLieu, $nguoiThucHienId) {
            $this->scheduleService->kiemTraTrungLich($lop, $duLieu, $buoi->id);
            $buoi->update(['trang_thai' => BuoiHoc::SCHEDULED, 'ly_do_huy' => null]);
            NhatKy::ghi('buoi_hoc', $buoi->id, NhatKy::DOI_TRANG_THAI, nguoiThucHienId: $nguoiThucHienId, ghiChu: 'Mở lại buổi');

            $noiDung = 'Buổi học ngày '.$buoi->ngay_hoc->format('d/m/Y').' của lớp '.$lop->ma_lop_hp.' đã được mở lại.';
            $duLieuThongBao = ['lop_hoc_phan_id' => $lop->id, 'buoi_hoc_id' => $buoi->id];
            $this->thongBaoService->guiChoSinhVienLop(
                $lop,
                'MO_LAI_BUOI_HOC',
                'Buổi học đã được mở lại',
                $noiDung,
                '/lich-hoc',
                $duLieuThongBao,
            );
            $this->thongBaoService->guiChoGiangVien(
                $lop->giang_vien_id,
                'MO_LAI_BUOI_HOC',
                'Buổi học phụ trách đã được mở lại',
                $noiDung,
                '/lop-hoc-phan/'.$lop->id.'/lich-hoc',
                $duLieuThongBao,
            );

            $this->cacheLop?->xoaCacheLop($lop->id, $lop->hoc_ky_id);

            return $buoi->fresh();
        });
    }

    public function xoa(BuoiHoc $buoi, bool $xacNhan, int $nguoiThucHienId): void
    {
        $buoi->loadMissing('lopHocPhan.hocKy');
        $this->kiemTraLopChoGhi($buoi->lopHocPhan);

        $this->kiemTraChuaCoDiemDanh($buoi, $xacNhan);

        DB::transaction(function () use ($buoi, $nguoiThucHienId) {
            $buoi->deleted_by = $nguoiThucHienId;
            $buoi->save();
            $buoi->delete();
            NhatKy::ghi('buoi_hoc', $buoi->id, NhatKy::XOA, nguoiThucHienId: $nguoiThucHienId);
            $this->cacheLop?->xoaCacheLop($buoi->lop_hoc_phan_id, $buoi->lopHocPhan?->hoc_ky_id);
        });
    }

    /**
     * @return array{ngay_hoc: string, gio_bat_dau: string, gio_ket_thuc: string, phong_hoc_id: int, tiet_bat_dau: ?int, tiet_ket_thuc: ?int}
     */
    private function chuanHoaDauVao(array $duLieu): array
    {
        $duLieu = Validator::make($duLieu, [
            'ngay_hoc' => ['required', 'date_format:Y-m-d'],
            'phong_hoc_id' => ['required', 'integer', 'min:1'],
            'tiet_bat_dau' => ['sometimes', 'nullable', 'integer', 'between:1,15'],
            'tiet_ket_thuc' => ['sometimes', 'nullable', 'integer', 'between:1,15', 'required_with:tiet_bat_dau', 'gte:tiet_bat_dau'],
            'gio_bat_dau' => ['required_without:tiet_bat_dau', 'nullable', 'date_format:H:i,H:i:s'],
            'gio_ket_thuc' => ['required_without:tiet_bat_dau', 'nullable', 'date_format:H:i,H:i:s', 'after:gio_bat_dau'],
            'buoi_goc_id' => ['sometimes', 'nullable', 'integer'],
            'hinh_thuc' => ['sometimes', 'string', 'in:'.implode(',', BuoiHoc::HINH_THUC)],
        ])->validate();

        if (! empty($duLieu['tiet_bat_dau'])) {
            $khung = $this->khungGioCuaTiet((int) $duLieu['tiet_bat_dau'], (int) $duLieu['tiet_ket_thuc']);
            $duLieu['gio_bat_dau'] = $khung['gio_bat_dau'];
            $duLieu['gio_ket_thuc'] = $khung['gio_ket_thuc'];
        } else {
            $duLieu['tiet_bat_dau'] = null;
            $duLieu['tiet_ket_thuc'] = null;
            $duLieu['gio_bat_dau'] = $this->gio($duLieu['gio_bat_dau']);
            $duLieu['gio_ket_thuc'] = $this->gio($duLieu['gio_ket_thuc']);
        }

        $duLieu['ngay_hoc'] = $duLieu['ngay_hoc'];
        $duLieu['phong_hoc_id'] = (int) $duLieu['phong_hoc_id'];

        return $duLieu;
    }

    /**
     * @return array{gio_bat_dau: string, gio_ket_thuc: string}
     */
    private function khungGioCuaTiet(int $batDau, int $ketThuc): array
    {
        if ($ketThuc < $batDau) {
            throw ValidationException::withMessages(['tiet_ket_thuc' => 'Tiết kết thúc phải sau tiết bắt đầu.']);
        }

        $tiet = TietHoc::query()
            ->whereIn('so_tiet', range($batDau, $ketThuc))
            ->get(['so_tiet', 'gio_bat_dau', 'gio_ket_thuc'])
            ->keyBy('so_tiet');

        if ($tiet->count() !== $ketThuc - $batDau + 1) {
            throw ValidationException::withMessages([
                'tiet_bat_dau' => 'Khung tiết chưa được cấu hình. Chạy seeder TietHocSeeder.',
            ]);
        }

        return [
            'gio_bat_dau' => $this->gio($tiet[$batDau]->gio_bat_dau),
            'gio_ket_thuc' => $this->gio($tiet[$ketThuc]->gio_ket_thuc),
        ];
    }

    private function gio(?string $gio): string
    {
        $gio = (string) $gio;

        return strlen($gio) === 5 ? $gio.':00' : $gio;
    }

    private function kiemTraLopChoGhi(LopHocPhan $lop): void
    {
        $lop->loadMissing(['hocKy', 'monHoc']);

        if ($lop->monHoc?->laThucTapTotNghiep()) {
            throw new LoiNghiepVu('INTERNSHIP_NO_SCHEDULE', 'Học phần Thực tập tốt nghiệp học ngoài trường nên không có lịch học cố định.');
        }

        if ($lop->hocKy?->trang_thai === HocKy::CLOSED) {
            throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã đóng, không thể thay đổi lịch học.');
        }

        if ($lop->daChotDiem()) {
            throw new LoiNghiepVu('GRADE_LOCKED', 'Lớp học phần đã chốt điểm, không thể thay đổi lịch học.');
        }

        if ($lop->trang_thai === LopHocPhan::CANCELLED) {
            throw new LoiNghiepVu('SECTION_NOT_OPEN', 'Lớp học phần đã hủy, không thể thay đổi lịch học.');
        }
    }

    private function kiemTraNgayTrongKy(LopHocPhan $lop, CarbonImmutable $ngay, string $truong): void
    {
        $batDau = CarbonImmutable::instance($lop->hocKy->ngay_bat_dau)->startOfDay();
        $ketThuc = CarbonImmutable::instance($lop->hocKy->ngay_ket_thuc)->startOfDay();

        if ($ngay->lessThan($batDau) || $ngay->greaterThan($ketThuc)) {
            throw new LoiNghiepVu(
                'SESSION_OUTSIDE_SEMESTER',
                'Ngày học nằm ngoài khoảng ngày của học kỳ.',
                errors: [$truong => ['Kỳ học từ '.$batDau->toDateString().' đến '.$ketThuc->toDateString().'.']],
            );
        }
    }

    /** Tạo lịch cho ngày đã qua là vô nghĩa: buổi đó không còn dạy được. */
    private function kiemTraNgayChuaQua(CarbonImmutable $ngay, string $truong): void
    {
        if ($ngay->lessThan(CarbonImmutable::now()->startOfDay())) {
            throw new LoiNghiepVu(
                'PAST_DATE',
                'Không thể xếp lịch cho ngày đã qua.',
                errors: [$truong => ['Chọn ngày từ hôm nay trở đi.']],
            );
        }
    }

    private function kiemTraChuaCoDiemDanh(BuoiHoc $buoi, bool $xacNhan): void
    {
        if ($xacNhan) {
            return;
        }

        if ($buoi->diemDanh()->exists()) {
            throw new LoiNghiepVu(
                'DELETE_BLOCKED',
                'Buổi học đã có điểm danh. Gửi xac_nhan: true để tiếp tục.',
            );
        }
    }
}
