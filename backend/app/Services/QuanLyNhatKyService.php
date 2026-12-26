<?php

namespace App\Services;

use App\Models\BuoiHoc;
use App\Models\ChuongTrinhDaoTao;
use App\Models\DangKyHocPhan;
use App\Models\GiangVien;
use App\Models\HocKy;
use App\Models\Khoa;
use App\Models\LichThi;
use App\Models\LopHanhChinh;
use App\Models\LopHocPhan;
use App\Models\Menu;
use App\Models\MonHoc;
use App\Models\Nganh;
use App\Models\NhatKy;
use App\Models\PhongHoc;
use App\Models\Role;
use App\Models\SinhVien;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class QuanLyNhatKyService
{
    /**
     * Lấy danh sách nhật ký hệ thống kèm phân trang và bộ lọc.
     *
     * @param  array<string, mixed>  $filters
     */
    public function danhSach(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = NhatKy::query()
            ->with(['nguoiThucHien' => fn ($q) => $q->withTrashed()]);

        if (! empty($filters['doi_tuong_loai'])) {
            $query->where('doi_tuong_loai', $filters['doi_tuong_loai']);
        }

        if (! empty($filters['hanh_dong'])) {
            $query->where('hanh_dong', $filters['hanh_dong']);
        }

        if (! empty($filters['nguoi_thuc_hien_id'])) {
            $query->where('nguoi_thuc_hien_id', (int) $filters['nguoi_thuc_hien_id']);
        }

        if (! empty($filters['tu_ngay'])) {
            $query->whereDate('thoi_diem', '>=', $filters['tu_ngay']);
        }

        if (! empty($filters['den_ngay'])) {
            $query->whereDate('thoi_diem', '<=', $filters['den_ngay']);
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($keyword, $filters) {
                $q->where('ghi_chu', 'like', $keyword)
                    ->orWhereHas('nguoiThucHien', fn ($userQ) => $userQ->where('name', 'like', $keyword)->orWhere('email', 'like', $keyword));

                if (is_numeric($filters['q'])) {
                    $q->orWhere('doi_tuong_id', (int) $filters['q']);
                }
            });
        }

        $sortBy = $filters['sort_by'] ?? 'thoi_diem';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'id') {
            $query->orderBy('id', 'desc');
        }

        $paginator = $query->paginate($perPage);
        $this->ganTenDoiTuong($paginator->getCollection());

        return $paginator;
    }

    /**
     * Lấy chi tiết một bản ghi nhật ký.
     */
    public function chiTiet(NhatKy $nhatKy): NhatKy
    {
        $nhatKy->loadMissing(['nguoiThucHien' => fn ($q) => $q->withTrashed()]);
        $this->ganTenDoiTuong([$nhatKy]);

        return $nhatKy;
    }

    /**
     * Batch-resolve tên đối tượng nghiệp vụ để tránh hiển thị "Mã #ID" thô và không N+1.
     *
     * @param  iterable<int, NhatKy>  $items
     */
    private function ganTenDoiTuong(iterable $items): void
    {
        $canTra = [];

        foreach ($items as $item) {
            $tenSnapshot = NhatKy::trichTenTuDuLieu(
                $item->doi_tuong_loai,
                $item->gia_tri_moi,
                $item->gia_tri_cu,
            );

            if ($tenSnapshot !== null) {
                $item->setAttribute('doi_tuong_ten_resolved', $tenSnapshot);

                continue;
            }

            if ($item->doi_tuong_id !== null && $item->doi_tuong_id > 0) {
                $canTra[$item->doi_tuong_loai][$item->doi_tuong_id] = true;
            }
        }

        if ($canTra === []) {
            return;
        }

        $daTra = [];
        foreach ($canTra as $loai => $idMap) {
            $ids = array_keys($idMap);
            $daTra[$loai] = $this->traTenTheoLoai($loai, $ids);
        }

        foreach ($items as $item) {
            if ($item->getAttribute('doi_tuong_ten_resolved') !== null) {
                continue;
            }

            $ten = $daTra[$item->doi_tuong_loai][$item->doi_tuong_id] ?? null;
            if ($ten !== null) {
                $item->setAttribute('doi_tuong_ten_resolved', $ten);
            }
        }
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, string>
     */
    private function traTenTheoLoai(string $loai, array $ids): array
    {
        return match ($loai) {
            'users', 'user_role' => User::withTrashed()
                ->whereIn('id', $ids)
                ->get(['id', 'name', 'email'])
                ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])
                ->all(),
            'sinh_vien' => SinhVien::withTrashed()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_sv', 'ho_ten'])
                ->mapWithKeys(fn (SinhVien $sv) => [$sv->id => "{$sv->ho_ten} ({$sv->ma_sv})"])
                ->all(),
            'giang_vien' => GiangVien::withTrashed()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_gv', 'ho_ten'])
                ->mapWithKeys(fn (GiangVien $gv) => [$gv->id => "{$gv->ho_ten} ({$gv->ma_gv})"])
                ->all(),
            'hoc_ky' => HocKy::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_hoc_ky', 'ten_hoc_ky'])
                ->mapWithKeys(fn (HocKy $hk) => [$hk->id => $hk->ten_hoc_ky ?: $hk->ma_hoc_ky])
                ->all(),
            'lop_hoc_phan' => LopHocPhan::withTrashed()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_lop_hp'])
                ->mapWithKeys(fn (LopHocPhan $l) => [$l->id => $l->ma_lop_hp])
                ->all(),
            'lop_hanh_chinh' => LopHanhChinh::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_lop', 'ten_lop'])
                ->mapWithKeys(fn (LopHanhChinh $l) => [$l->id => $l->ten_lop ?: $l->ma_lop])
                ->all(),
            'mon_hoc' => MonHoc::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_mon', 'ten_mon'])
                ->mapWithKeys(fn (MonHoc $m) => [$m->id => "{$m->ten_mon} ({$m->ma_mon})"])
                ->all(),
            'phong_hoc' => PhongHoc::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_phong', 'ten_phong'])
                ->mapWithKeys(fn (PhongHoc $p) => [$p->id => "{$p->ten_phong} ({$p->ma_phong})"])
                ->all(),
            'khoa' => Khoa::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_khoa', 'ten_khoa'])
                ->mapWithKeys(fn (Khoa $k) => [$k->id => "{$k->ten_khoa} ({$k->ma_khoa})"])
                ->all(),
            'nganh' => Nganh::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_nganh', 'ten_nganh'])
                ->mapWithKeys(fn (Nganh $n) => [$n->id => "{$n->ten_nganh} ({$n->ma_nganh})"])
                ->all(),
            'menu' => Menu::withTrashed()
                ->whereIn('id', $ids)
                ->get(['id', 'ten', 'url'])
                ->mapWithKeys(fn (Menu $m) => [$m->id => $m->ten ?: $m->url])
                ->all(),
            'chuong_trinh_dao_tao' => ChuongTrinhDaoTao::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_ctdt', 'ten'])
                ->mapWithKeys(fn (ChuongTrinhDaoTao $ct) => [$ct->id => "{$ct->ten} ({$ct->ma_ctdt})"])
                ->all(),
            'roles' => Role::query()
                ->whereIn('id', $ids)
                ->get(['id', 'ma_vai_tro', 'ten_vai_tro'])
                ->mapWithKeys(fn (Role $r) => [$r->id => "{$r->ten_vai_tro} ({$r->ma_vai_tro})"])
                ->all(),
            'buoi_hoc' => BuoiHoc::withTrashed()
                ->with(['lopHocPhan' => fn ($q) => $q->withTrashed()->select(['id', 'ma_lop_hp'])])
                ->whereIn('id', $ids)
                ->get(['id', 'lop_hoc_phan_id', 'ngay_hoc'])
                ->mapWithKeys(function (BuoiHoc $b) {
                    $maLop = $b->lopHocPhan?->ma_lop_hp;
                    $ngay = $b->ngay_hoc?->format('d/m/Y');

                    return [$b->id => trim(($maLop ? "{$maLop} · " : '').($ngay ?? ''))];
                })
                ->filter()
                ->all(),
            'lich_thi' => LichThi::query()
                ->with('monHoc:id,ten_mon,ma_mon')
                ->whereIn('id', $ids)
                ->get(['id', 'mon_hoc_id', 'ngay_thi'])
                ->mapWithKeys(function (LichThi $lt) {
                    $mon = $lt->monHoc?->ten_mon ?? $lt->monHoc?->ma_mon;
                    $ngay = $lt->ngay_thi?->format('d/m/Y');

                    return [$lt->id => trim(($mon ? "{$mon} · " : '').($ngay ?? ''))];
                })
                ->filter()
                ->all(),
            'dang_ky_hoc_phan' => DangKyHocPhan::query()
                ->with([
                    'sinhVien' => fn ($q) => $q->withTrashed()->select(['id', 'ma_sv', 'ho_ten']),
                    'lopHocPhan' => fn ($q) => $q->withTrashed()->select(['id', 'ma_lop_hp']),
                ])
                ->whereIn('id', $ids)
                ->get(['id', 'sinh_vien_id', 'lop_hoc_phan_id'])
                ->mapWithKeys(function (DangKyHocPhan $dk) {
                    $sv = $dk->sinhVien ? "{$dk->sinhVien->ho_ten} ({$dk->sinhVien->ma_sv})" : null;
                    $lop = $dk->lopHocPhan?->ma_lop_hp;

                    return [$dk->id => trim(($sv ?? '').($lop ? " · {$lop}" : ''))];
                })
                ->filter()
                ->all(),
            default => [],
        };
    }

    /**
     * Danh sách options phục vụ bộ lọc tìm kiếm trên giao diện.
     *
     * @return array<string, array<int, array{value: string, label: string}>>
     */
    public function danhSachOptions(): array
    {
        $doiTuongLoai = [];
        foreach (NhatKy::DOI_TUONG as $value => $label) {
            $doiTuongLoai[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        $hanhDong = [];
        foreach (NhatKy::HANH_DONG as $value => $label) {
            $hanhDong[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return [
            'doi_tuong_loai' => $doiTuongLoai,
            'hanh_dong' => $hanhDong,
        ];
    }
}
