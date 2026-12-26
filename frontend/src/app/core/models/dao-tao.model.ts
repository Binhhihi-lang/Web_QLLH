/**
 * Model sinh theo docs/04-api-contract.md — tên field tiếng Việt không dấu (ADR-002).
 * Không đổi tên field cho "đẹp": Backend trả đúng những tên này.
 *
 * Quy ước giá trị:
 * - `trang_thai` của bản ghi đào tạo là BOOLEAN (true = đang hoạt động),
 *   khớp cột `boolean` trong DB. Chỉ `lop_hoc_phan.trang_thai` và
 *   `dang_ky_hoc_phan.trang_thai` mới dùng chuỗi enum.
 * - Đường dẫn API dùng tiếng Anh (`/api/students`), trường JSON dùng tiếng Việt.
 *   Hai quy ước này độc lập — xem docs/04-api-contract.md.
 */

export type VaiTro = 'ADMIN' | 'GIANG_VIEN' | 'SINH_VIEN';

/** `users.trang_thai` — false = tài khoản bị khóa (BR-02). */
export type TrangThaiTaiKhoan = boolean;

export type GioiTinh = boolean; // true = Nam, khớp cột boolean trong DB

export interface GanVaiTroNguoiDung {
  id?: number;
  role_id: number;
  ma_vai_tro?: string | null;
  ten_vai_tro?: string | null;
  khoa_id: number | null;
  khoa?: { id: number; ma_khoa: string; ten_khoa: string } | null;
}

export interface NguoiDung {
  id: number;
  name: string;
  email: string;
  /** URL Cloudinary; null = dùng ảnh mặc định chữ cái đầu. */
  avatar_url: string | null;
  vai_tro: VaiTro;
  vai_tro_rbac?: string[];
  ten_vai_tro_rbac?: string[];
  assignments?: GanVaiTroNguoiDung[];
  trang_thai: boolean;
  must_change_password: boolean;
  quyen?: string[];
  pham_vi_khoa_ids?: number[];
  ho_so: HoSoNguoiDung | null;
}

export interface HoSoNguoiDung {
  loai: 'sinh_vien' | 'giang_vien';
  id: number;
  ho_ten: string;
  ma_sv?: string;
  ma_gv?: string;
  lop_hanh_chinh_id?: number | null;
  nganh_id?: number | null;
  ma_lop?: string;
  ten_lop?: string;
  khoa_hoc?: string | null;
  ma_nganh?: string;
  ten_nganh?: string;
}

export interface SinhVien {
  id: number;
  ma_sv: string;
  ho_ten: string;
  ngay_sinh: string | null;
  gioi_tinh: GioiTinh;
  email: string;
  so_dien_thoai: string | null;
  dia_chi: string | null;
  trang_thai: boolean;
  /** Object lồng theo hợp đồng API, không phải cột phẳng. */
  lop_hanh_chinh: LopHanhChinhRutGon | null;
  avatar_url: string | null;
  da_xoa: boolean;
}

/**
 * Lớp hành chính lồng trong hồ sơ sinh viên — chỉ đủ để hiển thị, không phải
 * bản ghi lớp đầy đủ.
 *
 * `khoa_hoc` / `nam_nhap_hoc` / `nganh` là optional vì resource chưa phải lúc
 * nào cũng trả (backend bổ sung dần); thiếu thì màn hình hiện "—" chứ không lỗi.
 */
export interface LopHanhChinhRutGon {
  id: number;
  ma_lop: string;
  ten_lop: string;
  /** Khóa (cohort), dạng "K68" — KHÔNG phải khoa/faculty (ADR-016). */
  khoa_hoc?: string | null;
  /** Năm nhập học, dạng 2023. */
  nam_nhap_hoc?: number | null;
  /** Ngành của lớp — khối rút gọn, kèm khoa nếu có. */
  nganh?: {
    id: number;
    ma_nganh: string;
    ten_nganh: string;
    khoa?: KhoaRutGon | null;
  } | null;
}

/** Khoa — đơn vị quản lý cấp trên của ngành và của môn học (ADR-020). */
export interface Khoa {
  id: number;
  ma_khoa: string;
  ten_khoa: string;
  mo_ta: string | null;
  trang_thai: boolean;
  so_nganh: number;
  da_xoa: boolean;
}

export interface KhoaRutGon {
  id: number;
  ma_khoa: string;
  ten_khoa: string;
}

/**
 * Ngành — trực thuộc một khoa. `giang_vien.nganh_id` và `lop_hanh_chinh.nganh_id`
 * cùng trỏ về đây, thay cho hai cột chuỗi dùng hai từ vựng khác nhau trước kia.
 */
export interface Nganh {
  id: number;
  khoa_id: number;
  khoa: KhoaRutGon | null;
  ma_nganh: string;
  ten_nganh: string;
  mo_ta: string | null;
  trang_thai: boolean;
  da_xoa: boolean;
}

export interface NganhRutGon {
  id: number;
  ma_nganh: string;
  ten_nganh: string;
  khoa_id: number;
}

export interface LopHanhChinh {
  id: number;
  ma_lop: string;
  ten_lop: string;
  /** Khóa (cohort), ví dụ K65 — KHÔNG phải khoa/faculty. Xem ADR-016. */
  khoa_hoc: string | null;
  nganh_id: number | null;
  nganh: NganhRutGon | null;
  /** Suy ra từ ngành, không lưu riêng trên lớp. */
  khoa: KhoaRutGon | null;
  /** Năm nhập học, dùng tính năm thứ (03-data-model.md §5.6). */
  nam_nhap_hoc: number | null;
  si_so: number;
  trang_thai: boolean;
  da_xoa: boolean;
}

export type TrangThaiLopHocPhan = 'OPEN' | 'CLOSED' | 'CANCELLED';

export interface LichHocTomTat {
  thu: number | string;
  tiet_bat_dau: number | null;
  tiet_ket_thuc: number | null;
  gio_bat_dau: string | null;
  gio_ket_thuc: string | null;
  phong_hoc: string | { ma_phong?: string; ten_phong?: string } | null;
  so_buoi?: number;
  ngay_dau?: string | null;
  ngay_cuoi?: string | null;
}

export interface LopHocPhan {
  id: number;
  ma_lop_hp: string;
  lop_du_kien?: string | null;
  khong_co_lich_hoc?: boolean;
  mon_hoc: MonHocRutGon;
  hoc_ky: HocKyRutGon;
  giang_vien: GiangVienRutGon | null;
  giang_vien_id?: number | null;
  si_so_toi_da: number;
  si_so_hien_tai: number;
  trang_thai: TrangThaiLopHocPhan;
  da_chot_diem: boolean;
  chot_diem_luc: string | null;
  da_xoa: boolean;
  lich_hoc_tom_tat?: LichHocTomTat[];
}

export type LoaiHocPhan = 'LY_THUYET' | 'THUC_HANH' | 'DO_AN' | 'THUC_TAP';

export interface MonHocRutGon {
  id: number;
  ma_mon: string;
  ten_mon: string;
  so_tin_chi: number;
  loai_hoc_phan?: LoaiHocPhan;
  chi_nhap_diem_tong_ket?: boolean;
  so_tiet_ly_thuyet?: number;
  so_tiet_thuc_hanh?: number;
}

export interface HocKyRutGon {
  id: number;
  ma_hoc_ky: string;
  ten_hoc_ky: string;
  nam_hoc: string;
  ky_thu: number;
  trang_thai: TrangThaiHocKy;
  ngay_bat_dau_nhap_diem?: string | null;
}

export interface GiangVienRutGon {
  id: number;
  ma_gv: string;
  ho_ten: string;
}

/** Vòng đời chỉ tiến, không có trạng thái "đang đăng ký" riêng (ADR-017). */
export type TrangThaiHocKy = 'UPCOMING' | 'ONGOING' | 'CLOSED';

export interface HocKy {
  id: number;
  ma_hoc_ky: string;
  ten_hoc_ky: string;
  /** Ví dụ "2026-2027". */
  nam_hoc: string;
  /** 1, 2 hoặc 3 (học kỳ 3). */
  ky_thu: number;
  ngay_bat_dau: string;
  ngay_ket_thuc: string;
  ngay_bat_dau_nhap_diem?: string | null;
  mo_dang_ky_luc: string;
  dong_dang_ky_luc: string;
  trang_thai: TrangThaiHocKy;
  dang_mo_dang_ky: boolean;
}

/**
 * Khối liên hệ giảng viên — đúng những gì `GiangVienLienHeResource` trả cho
 * sinh viên. Không có `nganh` / `trang_thai` / `da_xoa` vì đó là dữ liệu nội bộ.
 */
export interface GiangVienLienHe {
  id: number;
  ma_gv: string;
  ho_ten: string;
  email: string;
  so_dien_thoai: string | null;
  avatar_url: string | null;
}

export interface GiangVien extends GiangVienLienHe {
  /** ADR-020: thay cho cột chuỗi `chuyen_mon` cũ. */
  nganh_id: number | null;
  nganh: NganhRutGon | null;
  trang_thai: boolean;
  da_xoa: boolean;
}

/**
 * Hồ sơ giảng viên ở màn chi tiết. Sinh viên chỉ nhận khối liên hệ nên các
 * trường công tác là optional — `GiangVien` vẫn gán được vào đây.
 */
export type GiangVienHoSo = GiangVienLienHe & {
  nganh_id?: number | null;
  nganh?: NganhRutGon | null;
  trang_thai?: boolean;
  da_xoa?: boolean;
};

export interface MonHoc {
  id: number;
  ma_mon: string;
  khoa_id: number | null;
  khoa: KhoaRutGon | null;
  ten_mon: string;
  so_tin_chi: number;
  so_tiet_ly_thuyet?: number;
  so_tiet_thuc_hanh?: number;
  mo_ta: string | null;
  trang_thai: boolean;
  da_xoa: boolean;
}

export interface PhongHoc {
  id: number;
  ma_phong: string;
  ten_phong: string;
  suc_chua: number;
  trang_thai: boolean;
  da_xoa: boolean;
}

/**
 * Mục trong ô chọn (dropdown) — `/api/options/*`.
 * Trường hiển thị tên là `label`, khớp OptionController và docs/04-api-contract.md.
 */
export interface TuyChon<T = number> {
  id: T;
  label: string;
}

export interface TuyChonMonHoc extends TuyChon {
  ma_mon: string;
  ten_mon: string;
  so_tin_chi: number;
  khoa_id: number | null;
}

export interface TuyChonGiangVien extends TuyChon {
  ma_gv: string;
  ho_ten: string;
}

export interface TuyChonTietHoc {
  id: number;
  so_tiet: number;
  ca: 'SANG' | 'CHIEU' | 'TOI';
  label: string;
  gio_bat_dau: string;
  gio_ket_thuc: string;
}

export interface TuyChonKhoa extends TuyChon {
  ma_khoa: string;
}

export interface TuyChonNganh extends TuyChon {
  khoa_id: number;
  ma_nganh: string;
}

export interface TuyChonHocKy extends TuyChon {
  trang_thai: TrangThaiHocKy;
  nam_hoc: string;
  ngay_bat_dau: string;
  ky_thu: number;
}

export interface TuyChonPhongHoc extends TuyChon {
  suc_chua: number;
}

export interface TuyChonLopHanhChinh extends TuyChon {
  khoa_hoc: string | null;
  nganh_id: number | null;
  /** Tên ngành để hiển thị thẳng trong dropdown. */
  nganh: string | null;
}

export interface TuyChonLopHocPhan extends TuyChon {
  con_cho: number;
}

/**
 * Tham số chung của mọi endpoint danh sách — docs/04-api-contract.md §1.6.
 * `per_page` chỉ nhận 10, 25, 50, 100.
 */
export interface ThamSoDanhSach {
  page?: number;
  per_page?: 10 | 25 | 50 | 100;
  /** Tìm kiếm — tên là `q`, không phải `keyword`. */
  q?: string;
  /** Tên cột trong whitelist của từng resource. */
  sort_by?: string;
  sort_dir?: 'asc' | 'desc';
}
