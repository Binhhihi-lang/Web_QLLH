<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\BuoiHoc;
use App\Models\DangKyHocPhan;
use App\Models\HocKy;
use App\Models\LichThi;
use App\Models\NhatKy;
use App\Models\PhongHoc;
use App\Models\TietHoc;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Thuật toán Xếp lịch thi tự động cho quy mô >= 5.000 sinh viên (Phase 2):
 *  1. Nén tập sinh viên từng môn thành Bitset nhị phân.
 *  2. Dựng đồ thị xung đột G = (V, E) bằng phép Bitwise AND.
 *  3. Tô màu đồ thị bằng DSATUR (ưu tiên môn bị bó hẹp nhiều ca nhất,
 *     ràng buộc mềm hạn chế 1 sinh viên thi >= 2 môn cùng ngày).
 *  4. Phân bổ phòng thi bằng Best-Fit Decreasing (tự động tách nhiều phòng
 *     trong cùng 1 ca thi nếu lớp quá đông).
 */
class XepLichThiTuDongService
{
    public const CHE_DO_PREVIEW = 'PREVIEW';

    public const CHE_DO_APPLY = 'APPLY';

    private const KHUNG_CA_MAC_DINH = [
        ['tiet_bat_dau' => 1, 'tiet_ket_thuc' => 3],
        ['tiet_bat_dau' => 4, 'tiet_ket_thuc' => 6],
        ['tiet_bat_dau' => 7, 'tiet_ket_thuc' => 9],
        ['tiet_bat_dau' => 10, 'tiet_ket_thuc' => 12],
    ];

    /** @var array<string, int>|null Bảng tra số bit 1 theo byte nhị phân (0..255). */
    private static ?array $popcountLut = null;

    /**
     * @param  array<string, mixed>  $duLieu
     * @return array<string, mixed>
     */
    public function xepLichTuDong(array $duLieu, int $nguoiThucHienId): array
    {
        $hocKyId = (int) $duLieu['hoc_ky_id'];
        $tuNgayStr = (string) $duLieu['tu_ngay'];
        $denNgayStr = (string) $duLieu['den_ngay'];
        $cheDo = (string) $duLieu['che_do'];
        $dotThi = isset($duLieu['dot_thi']) && trim((string) $duLieu['dot_thi']) !== ''
            ? trim((string) $duLieu['dot_thi'])
            : 'Cuối kỳ';
        $ghiChu = isset($duLieu['ghi_chu']) && trim((string) $duLieu['ghi_chu']) !== ''
            ? trim((string) $duLieu['ghi_chu'])
            : null;
        $boQuaChuNhat = (bool) ($duLieu['bo_qua_chu_nhat'] ?? true);
        $xoaLichCu = (bool) ($duLieu['xoa_lich_cu'] ?? false);
        $khungCaRaw = $duLieu['khung_ca_thi'] ?? self::KHUNG_CA_MAC_DINH;

        $hocKy = HocKy::query()->findOrFail($hocKyId);
        if ($hocKy->trang_thai === HocKy::CLOSED) {
            throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã kết thúc, không xếp lịch thi được.');
        }

        $ngayBatDauKy = $hocKy->ngay_bat_dau->toDateString();
        $ngayKetThucKy = $hocKy->ngay_ket_thuc->toDateString();
        if ($tuNgayStr < $ngayBatDauKy || $denNgayStr > $ngayKetThucKy) {
            $tuKyVn = $hocKy->ngay_bat_dau->format('d/m/Y');
            $denKyVn = $hocKy->ngay_ket_thuc->format('d/m/Y');
            throw new LoiNghiepVu(
                'SESSION_OUTSIDE_SEMESTER',
                "Khoảng ngày thi nằm ngoài thời gian của học kỳ ({$hocKy->ten_hoc_ky}: từ {$tuKyVn} đến {$denKyVn}).",
            );
        }

        if ($tuNgayStr < now()->startOfDay()->toDateString()) {
            throw new LoiNghiepVu(
                'PAST_DATE',
                'Không thể xếp lịch thi bắt đầu từ ngày đã qua.',
                errors: ['tu_ngay' => ['Chọn từ ngày hôm nay trở đi.']],
            );
        }

        [$slots, $overlappingSlots] = $this->taoDanhSachCaThi(
            $tuNgayStr,
            $denNgayStr,
            $khungCaRaw,
            $boQuaChuNhat,
        );

        if ($slots === []) {
            throw new LoiNghiepVu(
                'NO_EXAM_SLOTS',
                'Khoảng ngày đã chọn không có ca thi khả dụng.',
                422,
            );
        }

        $rooms = PhongHoc::query()
            ->where('trang_thai', true)
            ->orderBy('suc_chua')
            ->orderBy('id')
            ->get(['id', 'ma_phong', 'ten_phong', 'suc_chua'])
            ->map(fn (PhongHoc $p): array => [
                'id' => (int) $p->id,
                'ma_phong' => (string) $p->ma_phong,
                'ten_phong' => (string) $p->ten_phong,
                'suc_chua' => (int) $p->suc_chua,
            ])
            ->values()
            ->all();

        if ($rooms === []) {
            throw new LoiNghiepVu(
                'NO_ACTIVE_ROOMS',
                'Không có phòng học đang hoạt động để xếp lịch thi.',
                422,
            );
        }

        $ketQuaGiai = $this->chuanBiDuLieuVaGiai(
            hocKyId: $hocKyId,
            tuNgayStr: $tuNgayStr,
            denNgayStr: $denNgayStr,
            slots: $slots,
            overlappingSlots: $overlappingSlots,
            rooms: $rooms,
            dotThi: $dotThi,
            ghiChu: $ghiChu,
            xoaLichCu: $xoaLichCu,
        );

        if ($cheDo === self::CHE_DO_PREVIEW) {
            return [
                'che_do' => self::CHE_DO_PREVIEW,
                'hoc_ky_id' => $hocKyId,
                'dot_thi' => $dotThi,
                ...$ketQuaGiai,
            ];
        }

        return DB::transaction(function () use (
            $hocKyId,
            $tuNgayStr,
            $denNgayStr,
            $slots,
            $overlappingSlots,
            $rooms,
            $dotThi,
            $ghiChu,
            $xoaLichCu,
            $nguoiThucHienId,
        ): array {
            $hocKy = HocKy::query()->lockForUpdate()->findOrFail($hocKyId);
            if ($hocKy->trang_thai === HocKy::CLOSED) {
                throw new LoiNghiepVu('SEMESTER_CLOSED', 'Học kỳ đã kết thúc, không xếp lịch thi được.');
            }

            // Tính lại sau khi giữ khóa học kỳ để đảm bảo không lệch trạng thái phòng/lịch.
            $ketQua = $this->chuanBiDuLieuVaGiai(
                hocKyId: $hocKyId,
                tuNgayStr: $tuNgayStr,
                denNgayStr: $denNgayStr,
                slots: $slots,
                overlappingSlots: $overlappingSlots,
                rooms: $rooms,
                dotThi: $dotThi,
                ghiChu: $ghiChu,
                xoaLichCu: $xoaLichCu,
            );

            $soCaDaXoa = 0;
            if ($xoaLichCu) {
                $truyVanXoa = LichThi::query()
                    ->where('hoc_ky_id', $hocKyId)
                    ->where('dot_thi', $dotThi);
                $soCaDaXoa = $truyVanXoa->count();
                if ($soCaDaXoa > 0) {
                    $truyVanXoa->delete();
                }
            }

            $bayGio = now();
            $banGhiChen = [];
            foreach ($ketQua['danh_sach_ca_thi'] as $ca) {
                $banGhiChen[] = [
                    'hoc_ky_id' => $hocKyId,
                    'mon_hoc_id' => $ca['mon_hoc_id'],
                    'ngay_thi' => $ca['ngay_thi'],
                    'tiet_bat_dau' => $ca['tiet_bat_dau'],
                    'tiet_ket_thuc' => $ca['tiet_ket_thuc'],
                    'gio_bat_dau' => $ca['gio_bat_dau'].':00',
                    'gio_ket_thuc' => $ca['gio_ket_thuc'].':00',
                    'phong_hoc_id' => $ca['phong_hoc_id'],
                    'dot_thi' => $dotThi,
                    'ghi_chu' => $ca['ghi_chu'],
                    'created_at' => $bayGio,
                    'updated_at' => $bayGio,
                ];
            }

            foreach (array_chunk($banGhiChen, 500) as $nhom) {
                LichThi::query()->insert($nhom);
            }

            $ketQua['thong_ke']['so_ca_da_xoa'] = $soCaDaXoa;

            NhatKy::ghi(
                'lich_thi',
                $hocKyId,
                NhatKy::TAO,
                null,
                [
                    'hanh_dong' => 'XEP_LICH_THI_TU_DONG',
                    'hoc_ky_id' => $hocKyId,
                    'dot_thi' => $dotThi,
                    'tu_ngay' => $tuNgayStr,
                    'den_ngay' => $denNgayStr,
                    'xoa_lich_cu' => $xoaLichCu,
                    'so_ca_da_xoa' => $soCaDaXoa,
                    'so_mon_da_xep' => $ketQua['thong_ke']['so_mon_da_xep'],
                    'so_ca_thi_tao' => $ketQua['thong_ke']['so_ca_phong_tao'],
                ],
                nguoiThucHienId: $nguoiThucHienId,
            );

            return [
                'che_do' => self::CHE_DO_APPLY,
                'hoc_ky_id' => $hocKyId,
                'dot_thi' => $dotThi,
                ...$ketQua,
            ];
        });
    }

    /**
     * Solver thuần: giải bài toán tô màu đồ thị xung đột bằng Bitset + DSATUR + Best-Fit Decreasing.
     * Tách riêng để unit test và benchmark 5.000 SV x 120+ môn có thể chạy trực tiếp.
     *
     * @param  array<int, array{id: int, ma_mon: string, ten_mon: string, so_sv: int}>  $monHocList
     * @param  array<int, string>  $bitsetMon
     * @param  list<array{index: int, ngay_thi: string, ca_so: int, tiet_bat_dau: int, tiet_ket_thuc: int, gio_bat_dau: string, gio_ket_thuc: string}>  $slots
     * @param  array<int, list<int>>  $overlappingSlots
     * @param  list<array{id: int, ma_phong: string, ten_phong: string, suc_chua: int}>  $rooms
     * @param  array<int, array<int, bool>>  $phongBanTheoSlot
     * @param  array<int, string>  $slotSvBanBitset
     * @param  array<string, string>  $dayExamSvBitset
     * @return array{
     *     thong_ke: array<string, int|float>,
     *     danh_sach_ca_thi: list<array<string, mixed>>,
     *     mon_khong_xep_duoc: list<array<string, mixed>>,
     * }
     */
    public function giaiThuattoan(
        array $monHocList,
        array $bitsetMon,
        array $slots,
        array $overlappingSlots,
        array $rooms,
        array $phongBanTheoSlot,
        array $slotSvBanBitset,
        array $dayExamSvBitset,
        int $byteLen,
        ?string $dotThi = 'Cuối kỳ',
        ?string $ghiChu = null,
        int $soSinhVienTong = 0,
        int $soMonDaCoLich = 0,
    ): array {
        $batDauNs = hrtime(true);
        $zero = str_repeat("\0", max(1, $byteLen));

        if ($monHocList === []) {
            return [
                'thong_ke' => [
                    'tong_sinh_vien' => $soSinhVienTong,
                    'tong_mon_can_xep' => 0,
                    'so_mon_da_co_lich' => $soMonDaCoLich,
                    'so_mon_da_xep' => 0,
                    'so_mon_chua_xep' => 0,
                    'so_ca_phong_tao' => 0,
                    'so_ngay_su_dung' => 0,
                    'so_sv_trung_gio' => 0,
                    'so_phong_trung' => 0,
                    'thoi_gian_xu_ly_ms' => 0.0,
                ],
                'danh_sach_ca_thi' => [],
                'mon_khong_xep_duoc' => [],
            ];
        }

        // 1. Dựng đồ thị xung đột G = (V, E) bằng phép Bitwise AND trên Bitset.
        $monIds = array_keys($monHocList);
        $soMon = count($monIds);
        $adj = array_fill_keys($monIds, []);
        $degree = array_fill_keys($monIds, 0);

        for ($i = 0; $i < $soMon; $i++) {
            $u = $monIds[$i];
            $bsU = $bitsetMon[$u] ?? $zero;
            for ($j = $i + 1; $j < $soMon; $j++) {
                $v = $monIds[$j];
                if (($bsU & ($bitsetMon[$v] ?? $zero)) !== $zero) {
                    $adj[$u][] = $v;
                    $adj[$v][] = $u;
                    $degree[$u]++;
                    $degree[$v]++;
                }
            }
        }

        // Chuẩn bị sẵn phòng giảm dần để Best-Fit Decreasing không phải sort lại mỗi bước.
        usort($rooms, static fn (array $a, array $b): int => [$a['suc_chua'], $a['id']] <=> [$b['suc_chua'], $b['id']]);
        $roomsDesc = array_reverse($rooms);

        // Khởi tạo trạng thái DSATUR.
        $forbiddenSlots = array_fill_keys($monIds, []);
        $daXep = [];
        $ketQuaCaThi = [];
        $monKhongXepDuoc = [];
        $ngaySuDung = [];

        // Đánh dấu trước các slot không thể xếp cho từng môn do trùng lịch học / ca thi cũ.
        foreach ($monIds as $u) {
            $bsU = $bitsetMon[$u] ?? $zero;
            foreach ($slots as $sIdx => $slot) {
                $banBs = $slotSvBanBitset[$sIdx] ?? null;
                if ($banBs !== null && ($bsU & $banBs) !== $zero) {
                    $forbiddenSlots[$u][$sIdx] = true;
                }
            }
        }

        $soSlot = count($slots);

        // 2. Vòng lặp DSATUR: mỗi bước chọn môn bị bó hẹp ca thi nhiều nhất.
        for ($buoc = 0; $buoc < $soMon; $buoc++) {
            $chonMon = null;
            $bestSat = -1;
            $bestDeg = -1;
            $bestSv = -1;

            foreach ($monIds as $u) {
                if (isset($daXep[$u])) {
                    continue;
                }

                $sat = count($forbiddenSlots[$u]);
                $deg = $degree[$u];
                $svCount = $monHocList[$u]['so_sv'];

                if (
                    $sat > $bestSat
                    || ($sat === $bestSat && $deg > $bestDeg)
                    || ($sat === $bestSat && $deg === $bestDeg && $svCount > $bestSv)
                    || ($sat === $bestSat && $deg === $bestDeg && $svCount === $bestSv && ($chonMon === null || $u < $chonMon))
                ) {
                    $chonMon = $u;
                    $bestSat = $sat;
                    $bestDeg = $deg;
                    $bestSv = $svCount;
                }
            }

            if ($chonMon === null) {
                break;
            }

            $daXep[$chonMon] = true;
            $bsU = $bitsetMon[$chonMon] ?? $zero;
            $soSvCan = $monHocList[$chonMon]['so_sv'];

            // Tìm ca thi hợp lệ tốt nhất theo ràng buộc cứng + mềm.
            $bestSlotIdx = null;
            $bestPhanBo = null;
            $bestPenalty = PHP_INT_MAX;
            $bestSoPhong = PHP_INT_MAX;
            $dayPenaltyCache = [];

            for ($sIdx = 0; $sIdx < $soSlot; $sIdx++) {
                if (isset($forbiddenSlots[$chonMon][$sIdx])) {
                    continue;
                }

                $phongBan = $phongBanTheoSlot[$sIdx] ?? [];
                $phanBo = $this->phanBoPhongBestFit($soSvCan, $rooms, $roomsDesc, $phongBan);
                if ($phanBo === null) {
                    continue;
                }

                $ngay = $slots[$sIdx]['ngay_thi'];
                if (! array_key_exists($ngay, $dayPenaltyCache)) {
                    $dayBs = $dayExamSvBitset[$ngay] ?? null;
                    $dayPenaltyCache[$ngay] = $dayBs === null
                        ? 0
                        : $this->demBitTrung($bsU, $dayBs, $zero);
                }

                $penalty = $dayPenaltyCache[$ngay];
                $soPhong = count($phanBo);

                if (
                    $penalty < $bestPenalty
                    || ($penalty === $bestPenalty && $soPhong < $bestSoPhong)
                ) {
                    $bestSlotIdx = $sIdx;
                    $bestPhanBo = $phanBo;
                    $bestPenalty = $penalty;
                    $bestSoPhong = $soPhong;

                    // Tối ưu: không có SV thi 2 môn trong ngày và vừa khít 1 phòng → dừng tìm sớm.
                    if ($penalty === 0 && $soPhong === 1) {
                        break;
                    }
                }
            }

            if ($bestSlotIdx === null || $bestPhanBo === null) {
                $monKhongXepDuoc[] = [
                    'mon_hoc_id' => $chonMon,
                    'ma_mon' => $monHocList[$chonMon]['ma_mon'],
                    'ten_mon' => $monHocList[$chonMon]['ten_mon'],
                    'so_sinh_vien' => $soSvCan,
                    'ly_do' => 'Không còn ca thi trống không trùng lịch sinh viên hoặc thiếu sức chứa phòng trong khoảng ngày đã chọn.',
                ];

                continue;
            }

            $slotChon = $slots[$bestSlotIdx];
            $ngayChon = $slotChon['ngay_thi'];
            $ngaySuDung[$ngayChon] = true;

            // Cập nhật bitset ngày & đánh dấu cấm các slot trùng giờ cho mọi môn kề trong đồ thị.
            $dayExamSvBitset[$ngayChon] = isset($dayExamSvBitset[$ngayChon])
                ? ($dayExamSvBitset[$ngayChon] | $bsU)
                : $bsU;

            $cacSlotTrung = $overlappingSlots[$bestSlotIdx] ?? [$bestSlotIdx];
            foreach ($cacSlotTrung as $ovIdx) {
                foreach ($bestPhanBo as $pb) {
                    $phongBanTheoSlot[$ovIdx][$pb['room']['id']] = true;
                }
                foreach ($adj[$chonMon] as $v) {
                    if (! isset($daXep[$v])) {
                        $forbiddenSlots[$v][$ovIdx] = true;
                    }
                }
            }

            $tongPhong = count($bestPhanBo);
            foreach ($bestPhanBo as $idx => $pb) {
                $room = $pb['room'];
                $soSvPhong = $pb['so_sv'];
                $ghiChuCa = $tongPhong > 1
                    ? sprintf('Tự động xếp (Phòng %d/%d — %d/%d SV)', $idx + 1, $tongPhong, $soSvPhong, $soSvCan)
                    : sprintf('Tự động xếp (%d SV)', $soSvPhong);

                if ($ghiChu !== null) {
                    $ghiChuCa .= ' · '.$ghiChu;
                }

                $ketQuaCaThi[] = [
                    'mon_hoc_id' => $chonMon,
                    'ma_mon' => $monHocList[$chonMon]['ma_mon'],
                    'ten_mon' => $monHocList[$chonMon]['ten_mon'],
                    'so_sinh_vien' => $soSvCan,
                    'so_sv_du_kien_phong' => $soSvPhong,
                    'ngay_thi' => $ngayChon,
                    'ca_so' => $slotChon['ca_so'],
                    'tiet_bat_dau' => $slotChon['tiet_bat_dau'],
                    'tiet_ket_thuc' => $slotChon['tiet_ket_thuc'],
                    'gio_bat_dau' => $slotChon['gio_bat_dau'],
                    'gio_ket_thuc' => $slotChon['gio_ket_thuc'],
                    'phong_hoc_id' => $room['id'],
                    'ma_phong' => $room['ma_phong'],
                    'ten_phong' => $room['ten_phong'],
                    'suc_chua' => $room['suc_chua'],
                    'dot_thi' => $dotThi,
                    'ghi_chu' => $ghiChuCa,
                    '_slot_index' => $bestSlotIdx,
                ];
            }
        }

        // Sắp xếp kết quả hiển thị gọn theo ngày, tiết, mã môn, phòng.
        usort($ketQuaCaThi, static fn (array $a, array $b): int => [
            $a['ngay_thi'],
            $a['tiet_bat_dau'],
            $a['ma_mon'],
            $a['ma_phong'],
        ] <=> [
            $b['ngay_thi'],
            $b['tiet_bat_dau'],
            $b['ma_mon'],
            $b['ma_phong'],
        ]);

        // Tự kiểm chứng bất biến cứng: 0 SV trùng giờ, 0 phòng trùng ca.
        [$soSvTrungGio, $soPhongTrung] = $this->kiemChungBatBien(
            $ketQuaCaThi,
            $bitsetMon,
            $overlappingSlots,
            $zero,
        );

        $ketQuaPublic = array_map(static function (array $ca): array {
            unset($ca['_slot_index']);

            return $ca;
        }, $ketQuaCaThi);

        $thoiGianMs = round((hrtime(true) - $batDauNs) / 1_000_000, 2);
        $soMonDaXep = count($monHocList) - count($monKhongXepDuoc);

        return [
            'thong_ke' => [
                'tong_sinh_vien' => $soSinhVienTong,
                'tong_mon_can_xep' => count($monHocList),
                'so_mon_da_co_lich' => $soMonDaCoLich,
                'so_mon_da_xep' => $soMonDaXep,
                'so_mon_chua_xep' => count($monKhongXepDuoc),
                'so_ca_phong_tao' => count($ketQuaPublic),
                'so_ngay_su_dung' => count($ngaySuDung),
                'so_sv_trung_gio' => $soSvTrungGio,
                'so_phong_trung' => $soPhongTrung,
                'thoi_gian_xu_ly_ms' => $thoiGianMs,
            ],
            'danh_sach_ca_thi' => $ketQuaPublic,
            'mon_khong_xep_duoc' => $monKhongXepDuoc,
        ];
    }

    /**
     * Đọc dữ liệu thật từ DB, nén bitset và gọi `giaiThuattoan`.
     *
     * @param  list<array{index: int, ngay_thi: string, ca_so: int, tiet_bat_dau: int, tiet_ket_thuc: int, gio_bat_dau: string, gio_ket_thuc: string}>  $slots
     * @param  array<int, list<int>>  $overlappingSlots
     * @param  list<array{id: int, ma_phong: string, ten_phong: string, suc_chua: int}>  $rooms
     * @return array<string, mixed>
     */
    private function chuanBiDuLieuVaGiai(
        int $hocKyId,
        string $tuNgayStr,
        string $denNgayStr,
        array $slots,
        array $overlappingSlots,
        array $rooms,
        string $dotThi,
        ?string $ghiChu,
        bool $xoaLichCu,
    ): array {
        // Đọc toàn bộ đăng ký ACTIVE của học kỳ trong 1 truy vấn gọn.
        $dangKyRows = DB::table('dang_ky_hoc_phan as dk')
            ->join('lop_hoc_phan as lhp', 'lhp.id', '=', 'dk.lop_hoc_phan_id')
            ->join('mon_hoc as mh', 'mh.id', '=', 'lhp.mon_hoc_id')
            ->where('lhp.hoc_ky_id', $hocKyId)
            ->whereNull('lhp.deleted_at')
            ->where('mh.trang_thai', true)
            ->where('dk.trang_thai', DangKyHocPhan::ACTIVE)
            ->get([
                'dk.sinh_vien_id',
                'lhp.id as lop_hoc_phan_id',
                'mh.id as mon_hoc_id',
                'mh.ma_mon',
                'mh.ten_mon',
            ]);

        $svIndexMap = [];
        $svCounter = 0;
        $svCuaMon = [];
        $svCuaLop = [];
        $monMeta = [];

        foreach ($dangKyRows as $row) {
            $svId = (int) $row->sinh_vien_id;
            $monId = (int) $row->mon_hoc_id;
            $lopId = (int) $row->lop_hoc_phan_id;

            if (! isset($svIndexMap[$svId])) {
                $svIndexMap[$svId] = $svCounter++;
            }
            $idx = $svIndexMap[$svId];

            $monMeta[$monId] ??= [
                'id' => $monId,
                'ma_mon' => (string) $row->ma_mon,
                'ten_mon' => (string) $row->ten_mon,
                'so_sv' => 0,
            ];
            $svCuaMon[$monId][$idx] = true;
            $svCuaLop[$lopId][$idx] = true;
        }

        // Các môn đã có lịch thi trong học kỳ (cùng đợt) sẽ bỏ qua nếu xoa_lich_cu = false.
        $monDaCoLich = [];
        if (! $xoaLichCu) {
            $monDaCoLich = LichThi::query()
                ->where('hoc_ky_id', $hocKyId)
                ->where('dot_thi', $dotThi)
                ->distinct()
                ->pluck('mon_hoc_id')
                ->mapWithKeys(fn ($id): array => [(int) $id => true])
                ->all();
        }

        $soMonDaCoLich = 0;
        $monCanXep = [];
        foreach ($monMeta as $monId => $meta) {
            if (isset($monDaCoLich[$monId])) {
                $soMonDaCoLich++;

                continue;
            }
            $meta['so_sv'] = count($svCuaMon[$monId]);
            $monCanXep[$monId] = $meta;
        }

        $byteLen = max(1, intdiv($svCounter + 7, 8));
        $zero = str_repeat("\0", $byteLen);

        $bitsetMon = [];
        foreach ($monCanXep as $monId => $_) {
            $bitsetMon[$monId] = $this->nenBitset($svCuaMon[$monId], $zero);
        }

        // Bitset cho từng môn toàn kỳ (kể cả môn giữ lại) phục vụ dựng ràng buộc từ lịch thi cũ.
        $bitsetMonTatCa = $bitsetMon;
        foreach ($monDaCoLich as $monId => $_) {
            if (isset($svCuaMon[$monId])) {
                $bitsetMonTatCa[$monId] = $this->nenBitset($svCuaMon[$monId], $zero);
            }
        }

        $bitsetLop = [];
        foreach ($svCuaLop as $lopId => $svMap) {
            $bitsetLop[$lopId] = $this->nenBitset($svMap, $zero);
        }

        // Gom slot theo ngày để tra nhanh buổi học / ca thi giữ lại trùng với slot nào.
        $slotsTheoNgay = [];
        foreach ($slots as $sIdx => $slot) {
            $slotsTheoNgay[$slot['ngay_thi']][] = $sIdx;
        }

        $phongBanTheoSlot = [];
        $slotSvBanBitset = [];
        $dayExamSvBitset = [];

        // Ràng buộc từ buổi học đang SCHEDULED trong khoảng [tu_ngay, den_ngay].
        $buoiHocRows = DB::table('buoi_hoc as b')
            ->join('lop_hoc_phan as lhp', 'lhp.id', '=', 'b.lop_hoc_phan_id')
            ->whereNull('b.deleted_at')
            ->whereNull('lhp.deleted_at')
            ->where('b.trang_thai', BuoiHoc::SCHEDULED)
            ->whereDate('b.ngay_hoc', '>=', $tuNgayStr)
            ->whereDate('b.ngay_hoc', '<=', $denNgayStr)
            ->get([
                'b.lop_hoc_phan_id',
                'b.ngay_hoc',
                'b.gio_bat_dau',
                'b.gio_ket_thuc',
                'b.phong_hoc_id',
            ]);

        foreach ($buoiHocRows as $buoi) {
            $ngay = substr((string) $buoi->ngay_hoc, 0, 10);
            if (! isset($slotsTheoNgay[$ngay])) {
                continue;
            }
            $gioBd = substr((string) $buoi->gio_bat_dau, 0, 5);
            $gioKt = substr((string) $buoi->gio_ket_thuc, 0, 5);
            $lopId = (int) $buoi->lop_hoc_phan_id;
            $phongId = (int) $buoi->phong_hoc_id;
            $bsLop = $bitsetLop[$lopId] ?? null;

            foreach ($slotsTheoNgay[$ngay] as $sIdx) {
                if ($gioBd < $slots[$sIdx]['gio_ket_thuc'] && $gioKt > $slots[$sIdx]['gio_bat_dau']) {
                    $phongBanTheoSlot[$sIdx][$phongId] = true;
                    if ($bsLop !== null) {
                        $slotSvBanBitset[$sIdx] = isset($slotSvBanBitset[$sIdx])
                            ? ($slotSvBanBitset[$sIdx] | $bsLop)
                            : $bsLop;
                    }
                }
            }
        }

        // Ràng buộc từ các ca thi giữ lại (khác kỳ, khác đợt, hoặc cùng đợt khi xoa_lich_cu = false).
        $lichThiGiuLai = LichThi::query()
            ->whereDate('ngay_thi', '>=', $tuNgayStr)
            ->whereDate('ngay_thi', '<=', $denNgayStr)
            ->when($xoaLichCu, function ($q) use ($hocKyId, $dotThi) {
                $q->where(function ($sub) use ($hocKyId, $dotThi) {
                    $sub->where('hoc_ky_id', '!=', $hocKyId)
                        ->orWhere('dot_thi', '!=', $dotThi);
                });
            })
            ->get(['hoc_ky_id', 'mon_hoc_id', 'ngay_thi', 'gio_bat_dau', 'gio_ket_thuc', 'phong_hoc_id']);

        foreach ($lichThiGiuLai as $ca) {
            $ngay = $ca->ngay_thi->toDateString();
            if (! isset($slotsTheoNgay[$ngay])) {
                continue;
            }
            $gioBd = substr((string) $ca->gio_bat_dau, 0, 5);
            $gioKt = substr((string) $ca->gio_ket_thuc, 0, 5);
            $phongId = (int) $ca->phong_hoc_id;
            $bsMonCu = ((int) $ca->hoc_ky_id === $hocKyId)
                ? ($bitsetMonTatCa[(int) $ca->mon_hoc_id] ?? null)
                : null;

            if ($bsMonCu !== null) {
                $dayExamSvBitset[$ngay] = isset($dayExamSvBitset[$ngay])
                    ? ($dayExamSvBitset[$ngay] | $bsMonCu)
                    : $bsMonCu;
            }

            foreach ($slotsTheoNgay[$ngay] as $sIdx) {
                if ($gioBd < $slots[$sIdx]['gio_ket_thuc'] && $gioKt > $slots[$sIdx]['gio_bat_dau']) {
                    $phongBanTheoSlot[$sIdx][$phongId] = true;
                    if ($bsMonCu !== null) {
                        $slotSvBanBitset[$sIdx] = isset($slotSvBanBitset[$sIdx])
                            ? ($slotSvBanBitset[$sIdx] | $bsMonCu)
                            : $bsMonCu;
                    }
                }
            }
        }

        return $this->giaiThuattoan(
            monHocList: $monCanXep,
            bitsetMon: $bitsetMon,
            slots: $slots,
            overlappingSlots: $overlappingSlots,
            rooms: $rooms,
            phongBanTheoSlot: $phongBanTheoSlot,
            slotSvBanBitset: $slotSvBanBitset,
            dayExamSvBitset: $dayExamSvBitset,
            byteLen: $byteLen,
            dotThi: $dotThi,
            ghiChu: $ghiChu,
            soSinhVienTong: $svCounter,
            soMonDaCoLich: $soMonDaCoLich,
        );
    }

    /**
     * @param  array<int, array{tiet_bat_dau: int, tiet_ket_thuc: int}>  $khungCaRaw
     * @return array{
     *     0: list<array{index: int, ngay_thi: string, ca_so: int, tiet_bat_dau: int, tiet_ket_thuc: int, gio_bat_dau: string, gio_ket_thuc: string}>,
     *     1: array<int, list<int>>,
     * }
     */
    private function taoDanhSachCaThi(
        string $tuNgayStr,
        string $denNgayStr,
        array $khungCaRaw,
        bool $boQuaChuNhat,
    ): array {
        $tietMap = TietHoc::query()
            ->get(['so_tiet', 'gio_bat_dau', 'gio_ket_thuc'])
            ->keyBy('so_tiet');

        $cacKhung = [];
        foreach (array_values($khungCaRaw) as $idx => $khung) {
            $tietBd = (int) $khung['tiet_bat_dau'];
            $tietKt = (int) $khung['tiet_ket_thuc'];

            if (! isset($tietMap[$tietBd], $tietMap[$tietKt])) {
                throw ValidationException::withMessages([
                    'khung_ca_thi' => 'Khung tiết chưa được cấu hình đầy đủ. Hãy chạy TietHocSeeder.',
                ]);
            }

            $cacKhung[] = [
                'ca_so' => $idx + 1,
                'tiet_bat_dau' => $tietBd,
                'tiet_ket_thuc' => $tietKt,
                'gio_bat_dau' => substr((string) $tietMap[$tietBd]->gio_bat_dau, 0, 5),
                'gio_ket_thuc' => substr((string) $tietMap[$tietKt]->gio_ket_thuc, 0, 5),
            ];
        }

        $slots = [];
        $ngay = CarbonImmutable::createFromFormat('Y-m-d', $tuNgayStr)->startOfDay();
        $denNgay = CarbonImmutable::createFromFormat('Y-m-d', $denNgayStr)->startOfDay();
        $slotIdx = 0;

        while ($ngay->lessThanOrEqualTo($denNgay)) {
            if (! ($boQuaChuNhat && $ngay->dayOfWeekIso === 7)) {
                $ngayStr = $ngay->toDateString();
                foreach ($cacKhung as $khung) {
                    $slots[] = [
                        'index' => $slotIdx++,
                        'ngay_thi' => $ngayStr,
                        ...$khung,
                    ];
                }
            }

            $ngay = $ngay->addDay();
        }

        // Xác định danh sách slot giao nhau theo ngày & giờ để khóa đồng thời nếu có khung ca chồng nhau.
        $overlappingSlots = [];
        $tongSlot = count($slots);
        $slotsTheoNgay = [];
        for ($i = 0; $i < $tongSlot; $i++) {
            $slotsTheoNgay[$slots[$i]['ngay_thi']][] = $i;
        }
        foreach ($slotsTheoNgay as $indices) {
            foreach ($indices as $i) {
                $overlappingSlots[$i] = [];
                foreach ($indices as $j) {
                    if (
                        $slots[$i]['gio_bat_dau'] < $slots[$j]['gio_ket_thuc']
                        && $slots[$i]['gio_ket_thuc'] > $slots[$j]['gio_bat_dau']
                    ) {
                        $overlappingSlots[$i][] = $j;
                    }
                }
            }
        }

        return [$slots, $overlappingSlots];
    }

    /**
     * Phân bổ phòng thi bằng chiến lược Best-Fit Decreasing:
     *  - Nếu có phòng đơn đủ chỗ → chọn phòng nhỏ nhất vừa đủ (Best-Fit).
     *  - Nếu lớp quá đông → tách phòng trong cùng ca (chọn phòng lớn giảm dần,
     *    phòng cuối cùng chọn Best-Fit cho phần sinh viên còn lại).
     *
     * @param  list<array{id: int, ma_phong: string, ten_phong: string, suc_chua: int}>  $roomsAsc
     * @param  list<array{id: int, ma_phong: string, ten_phong: string, suc_chua: int}>  $roomsDesc
     * @param  array<int, bool>  $phongBan
     * @return list<array{room: array{id: int, ma_phong: string, ten_phong: string, suc_chua: int}, so_sv: int}>|null
     */
    private function phanBoPhongBestFit(
        int $soSvCan,
        array $roomsAsc,
        array $roomsDesc,
        array $phongBan,
    ): ?array {
        $canChua = max(1, $soSvCan);

        // Trường hợp 1 phòng đủ chứa: Best-Fit (duyệt tăng dần).
        foreach ($roomsAsc as $room) {
            if (isset($phongBan[$room['id']])) {
                continue;
            }
            if ($room['suc_chua'] >= $canChua) {
                return [['room' => $room, 'so_sv' => $soSvCan]];
            }
        }

        // Trường hợp phải tách nhiều phòng: lọc phòng trống theo chiều giảm dần.
        $trongDesc = [];
        $tongSucChua = 0;
        foreach ($roomsDesc as $room) {
            if (isset($phongBan[$room['id']])) {
                continue;
            }
            $trongDesc[] = $room;
            $tongSucChua += $room['suc_chua'];
        }

        if ($tongSucChua < $canChua || $trongDesc === []) {
            return null;
        }

        $ketQua = [];
        $conLai = $soSvCan;
        $daDung = [];

        foreach ($trongDesc as $room) {
            if ($conLai <= 0) {
                break;
            }
            if (isset($daDung[$room['id']])) {
                continue;
            }

            // Nếu phần sinh viên còn lại đã vừa 1 phòng trống nhỏ hơn, chọn Best-Fit cho phòng cuối.
            $bestTail = null;
            for ($k = count($trongDesc) - 1; $k >= 0; $k--) {
                $cand = $trongDesc[$k];
                if (! isset($daDung[$cand['id']]) && $cand['suc_chua'] >= $conLai) {
                    $bestTail = $cand;
                    break;
                }
            }

            if ($bestTail !== null) {
                $daDung[$bestTail['id']] = true;
                $ketQua[] = ['room' => $bestTail, 'so_sv' => $conLai];
                $conLai = 0;
                break;
            }

            $daDung[$room['id']] = true;
            $phanBo = min($room['suc_chua'], $conLai);
            $ketQua[] = ['room' => $room, 'so_sv' => $phanBo];
            $conLai -= $phanBo;
        }

        return $conLai <= 0 ? $ketQua : null;
    }

    /**
     * @param  array<int, bool>  $indexMap
     */
    private function nenBitset(array $indexMap, string $zero): string
    {
        $bs = $zero;
        foreach ($indexMap as $idx => $_) {
            $byteIdx = $idx >> 3;
            $bs[$byteIdx] = chr(ord($bs[$byteIdx]) | (1 << ($idx & 7)));
        }

        return $bs;
    }

    private function demBitTrung(string $a, string $b, string $zero): int
    {
        $and = $a & $b;
        if ($and === $zero) {
            return 0;
        }

        if (self::$popcountLut === null) {
            $lut = [];
            for ($i = 0; $i < 256; $i++) {
                $cnt = 0;
                $x = $i;
                while ($x > 0) {
                    $cnt += $x & 1;
                    $x >>= 1;
                }
                $lut[chr($i)] = $cnt;
            }
            self::$popcountLut = $lut;
        }

        $lut = self::$popcountLut;
        $tong = 0;
        $len = strlen($and);
        for ($i = 0; $i < $len; $i++) {
            $ch = $and[$i];
            if ($ch !== "\0") {
                $tong += $lut[$ch];
            }
        }

        return $tong;
    }

    /**
     * Kiểm chứng toán học độc lập trên kết quả đầu ra: 0 SV trùng giờ & 0 phòng trùng ca.
     *
     * @param  list<array<string, mixed>>  $ketQuaCaThi
     * @param  array<int, string>  $bitsetMon
     * @param  array<int, list<int>>  $overlappingSlots
     * @return array{0: int, 1: int}
     */
    private function kiemChungBatBien(
        array $ketQuaCaThi,
        array $bitsetMon,
        array $overlappingSlots,
        string $zero,
    ): array {
        $monTheoSlot = [];
        $phongTheoSlot = [];
        $soPhongTrung = 0;

        foreach ($ketQuaCaThi as $ca) {
            $sIdx = (int) $ca['_slot_index'];
            $monId = (int) $ca['mon_hoc_id'];
            $phongId = (int) $ca['phong_hoc_id'];

            $monTheoSlot[$sIdx][$monId] = true;

            foreach ($overlappingSlots[$sIdx] ?? [$sIdx] as $ov) {
                if ($ov < $sIdx) {
                    continue;
                }
                if (isset($phongTheoSlot[$ov][$phongId])) {
                    $soPhongTrung++;
                }
                $phongTheoSlot[$ov][$phongId] = true;
            }
        }

        $svTrungMap = $zero;
        $slotSvDaXep = [];
        foreach ($monTheoSlot as $sIdx => $monIds) {
            foreach ($monIds as $monId => $_) {
                $bsMon = $bitsetMon[$monId] ?? $zero;
                foreach ($overlappingSlots[$sIdx] ?? [$sIdx] as $ov) {
                    if ($ov < $sIdx) {
                        continue;
                    }
                    if (isset($slotSvDaXep[$ov])) {
                        $svTrungMap |= ($slotSvDaXep[$ov] & $bsMon);
                        $slotSvDaXep[$ov] |= $bsMon;
                    } else {
                        $slotSvDaXep[$ov] = $bsMon;
                    }
                }
            }
        }

        $soSvTrung = $this->demBitTrung($svTrungMap, $svTrungMap, $zero);

        return [$soSvTrung, $soPhongTrung];
    }
}
