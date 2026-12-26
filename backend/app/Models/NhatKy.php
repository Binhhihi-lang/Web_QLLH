<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NhatKy extends Model
{
    use HasFactory;

    protected $table = 'nhat_ky';

    public const TAO = 'TAO';

    public const CAP_NHAT = 'CAP_NHAT';

    public const XOA = 'XOA';

    public const KHOI_PHUC = 'KHOI_PHUC';

    public const KHOA = 'KHOA';

    public const MO_KHOA = 'MO_KHOA';

    public const DOI_TRANG_THAI = 'DOI_TRANG_THAI';

    public const CHOT_DIEM = 'CHOT_DIEM';

    public const HANH_DONG = [
        self::TAO => 'Tạo mới',
        self::CAP_NHAT => 'Cập nhật',
        self::XOA => 'Xóa',
        self::KHOI_PHUC => 'Khôi phục',
        self::KHOA => 'Khóa',
        self::MO_KHOA => 'Mở khóa',
        self::DOI_TRANG_THAI => 'Đổi trạng thái',
        self::CHOT_DIEM => 'Chốt điểm',
    ];

    public const DOI_TUONG = [
        'users' => 'Người dùng',
        'sinh_vien' => 'Sinh viên',
        'giang_vien' => 'Giảng viên',
        'lop_hanh_chinh' => 'Lớp hành chính',
        'lop_hoc_phan' => 'Lớp học phần',
        'hoc_ky' => 'Học kỳ',
        'buoi_hoc' => 'Buổi học',
        'dang_ky_hoc_phan' => 'Đăng ký học phần',
        'khoa' => 'Khoa',
        'nganh' => 'Ngành',
        'mon_hoc' => 'Môn học',
        'phong_hoc' => 'Phòng học',
        'menu' => 'Menu',
        'cau_hinh' => 'Cấu hình',
        'chuong_trinh_dao_tao' => 'Chương trình đào tạo',
        'lich_thi' => 'Lịch thi',
        'roles' => 'Vai trò RBAC',
        'user_role' => 'Phân quyền người dùng',
    ];

    protected $fillable = [
        'doi_tuong_loai',
        'doi_tuong_id',
        'hanh_dong',
        'gia_tri_cu',
        'gia_tri_moi',
        'nguoi_thuc_hien_id',
        'ghi_chu',
        'thoi_diem',
    ];

    protected function casts(): array
    {
        return [
            'gia_tri_cu' => 'array',
            'gia_tri_moi' => 'array',
            'thoi_diem' => 'datetime',
        ];
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_thuc_hien_id');
    }

    public function tenHanhDong(): string
    {
        return self::HANH_DONG[$this->hanh_dong] ?? $this->hanh_dong;
    }

    public function tenDoiTuongLoai(): string
    {
        return self::DOI_TUONG[$this->doi_tuong_loai] ?? $this->doi_tuong_loai;
    }

    public static function ghi(
        string $doiTuongLoai,
        int $doiTuongId,
        string $hanhDong,
        ?array $giaTriCu = null,
        ?array $giaTriMoi = null,
        ?string $ghiChu = null,
        ?int $nguoiThucHienId = null,
    ): self {
        if ($ghiChu === null || trim($ghiChu) === '') {
            $ghiChu = self::taoGhiChuMacDinh($hanhDong, $doiTuongLoai, $doiTuongId, $giaTriCu, $giaTriMoi);
        }

        return static::query()->create([
            'doi_tuong_loai' => $doiTuongLoai,
            'doi_tuong_id' => $doiTuongId,
            'hanh_dong' => $hanhDong,
            'gia_tri_cu' => $giaTriCu,
            'gia_tri_moi' => $giaTriMoi,
            'nguoi_thuc_hien_id' => $nguoiThucHienId ?? auth()->id(),
            'ghi_chu' => $ghiChu,
            'thoi_diem' => now(),
        ]);
    }

    public static function taoGhiChuMacDinh(
        string $hanhDong,
        string $doiTuongLoai,
        ?int $doiTuongId,
        ?array $giaTriCu = null,
        ?array $giaTriMoi = null,
    ): string {
        $nhanHanhDong = self::HANH_DONG[$hanhDong] ?? $hanhDong;
        $nhanDoiTuong = mb_strtolower(self::DOI_TUONG[$doiTuongLoai] ?? $doiTuongLoai);
        $dinhDanh = self::trichTenTuDuLieu($doiTuongLoai, $giaTriMoi, $giaTriCu)
            ?? self::trichDinhDanhChinh($giaTriMoi ?? $giaTriCu ?? []);

        $moTa = $dinhDanh !== null
            ? "{$nhanHanhDong} {$nhanDoiTuong} {$dinhDanh}"
            : ($doiTuongId !== null && $doiTuongId > 0
                ? "{$nhanHanhDong} {$nhanDoiTuong} #{$doiTuongId}"
                : "{$nhanHanhDong} {$nhanDoiTuong}");

        $duLieu = $giaTriMoi ?? $giaTriCu ?? [];
        $chuyenTrangThai = null;

        if (
            isset($giaTriCu['trang_thai'], $giaTriMoi['trang_thai'])
            && $giaTriCu['trang_thai'] !== $giaTriMoi['trang_thai']
        ) {
            $chuyenTrangThai = self::dinhDangTrangThai($giaTriCu['trang_thai'])
                .' → '
                .self::dinhDangTrangThai($giaTriMoi['trang_thai']);
        } elseif (isset($duLieu['trang_thai'])) {
            $chuyenTrangThai = self::dinhDangTrangThai($duLieu['trang_thai']);
        }

        if ($chuyenTrangThai !== null) {
            $moTa .= " ({$chuyenTrangThai})";
        }

        return mb_strlen($moTa) > 255 ? mb_substr($moTa, 0, 252).'...' : $moTa;
    }

    /**
     * Trích tên đối tượng nghiệp vụ dễ đọc từ snapshot dữ liệu cũ/mới.
     *
     * @param  array<string, mixed>|null  $giaTriMoi
     * @param  array<string, mixed>|null  $giaTriCu
     */
    public static function trichTenTuDuLieu(string $doiTuongLoai, ?array $giaTriMoi, ?array $giaTriCu): ?string
    {
        $duLieu = array_merge($giaTriCu ?? [], $giaTriMoi ?? []);

        $lay = static function (string $khoa) use ($duLieu): ?string {
            if (! isset($duLieu[$khoa]) || is_array($duLieu[$khoa])) {
                return null;
            }
            $val = trim((string) $duLieu[$khoa]);

            return $val !== '' ? $val : null;
        };

        $ten = match ($doiTuongLoai) {
            'sinh_vien' => self::ghepMaTen($lay('ho_ten'), $lay('ma_sv')),
            'giang_vien' => self::ghepMaTen($lay('ho_ten'), $lay('ma_gv')),
            'users' => self::ghepMaTen($lay('name'), $lay('email')),
            'mon_hoc' => self::ghepMaTen($lay('ten_mon'), $lay('ma_mon')),
            'khoa' => self::ghepMaTen($lay('ten_khoa'), $lay('ma_khoa')),
            'nganh' => self::ghepMaTen($lay('ten_nganh'), $lay('ma_nganh')),
            'phong_hoc' => self::ghepMaTen($lay('ten_phong'), $lay('ma_phong')),
            'lop_hanh_chinh' => self::ghepMaTen($lay('ten_lop'), $lay('ma_lop')),
            'lop_hoc_phan' => $lay('ma_lop_hp'),
            'hoc_ky' => $lay('ten_hoc_ky') ?? $lay('ma_hoc_ky'),
            'roles' => self::ghepMaTen($lay('ten_vai_tro'), $lay('ma_vai_tro')),
            'chuong_trinh_dao_tao' => self::ghepMaTen($lay('ten'), $lay('ma_ctdt')),
            'menu' => $lay('ten') ?? $lay('ten_menu') ?? $lay('url'),
            default => null,
        };

        return $ten ?? self::trichDinhDanhChinh($duLieu);
    }

    private static function ghepMaTen(?string $ten, ?string $ma): ?string
    {
        if ($ten !== null && $ma !== null && $ten !== $ma) {
            return "{$ten} ({$ma})";
        }

        return $ten ?? $ma;
    }

    /**
     * @param  array<string, mixed>  $duLieu
     */
    private static function trichDinhDanhChinh(array $duLieu): ?string
    {
        $cacKhoa = [
            'ma_lop_hp',
            'ma_mon',
            'ten_mon',
            'ma_hoc_ky',
            'ten_hoc_ky',
            'ma_sv',
            'ma_gv',
            'ho_ten',
            'name',
            'email',
            'ma_phong',
            'ten_phong',
            'ma_khoa',
            'ten_khoa',
            'ma_nganh',
            'ten_nganh',
            'ma_ctdt',
            'ten',
            'ten_menu',
            'ma_lop',
            'ten_lop',
        ];

        foreach ($cacKhoa as $khoa) {
            if (! isset($duLieu[$khoa]) || is_array($duLieu[$khoa])) {
                continue;
            }
            $giaTri = trim((string) $duLieu[$khoa]);
            if ($giaTri !== '') {
                return $giaTri;
            }
        }

        return null;
    }

    private static function dinhDangTrangThai(mixed $trangThai): string
    {
        if (is_bool($trangThai)) {
            return $trangThai ? 'Hoạt động' : 'Đã khóa';
        }

        return match (strtoupper(trim((string) $trangThai))) {
            'UPCOMING' => 'Sắp diễn ra',
            'ONGOING' => 'Đang diễn ra',
            'CLOSED' => 'Đã đóng',
            'OPEN' => 'Đang mở',
            'CANCELLED' => 'Đã hủy',
            'SCHEDULED' => 'Đã xếp lịch',
            'DONE' => 'Đã dạy',
            'ACTIVE' => 'Đang hiệu lực',
            default => (string) $trangThai,
        };
    }
}
