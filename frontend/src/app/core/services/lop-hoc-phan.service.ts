import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { LopHocPhan, ThamSoDanhSach, TrangThaiLopHocPhan } from '@core/models/dao-tao.model';
import {
  TuyChonGiangVien,
  TuyChonMonHoc,
  TuyChonTietHoc,
} from '@core/models/dao-tao.model';
import { PaginatedResponse } from '@core/mock/mock-response';
import { environment } from '@env/environment';

export interface BoLocLopHocPhan extends ThamSoDanhSach {
  hoc_ky_id?: number;
  mon_hoc_id?: number;
  giang_vien_id?: number;
  trang_thai?: TrangThaiLopHocPhan;
  con_cho?: boolean;
}

@Injectable({ providedIn: 'root' })
export class LopHocPhanService {
  private readonly http = inject(HttpClient);
  private readonly goc = environment.apiBaseUrl;

  layDanhSach(boLoc: BoLocLopHocPhan): Observable<PaginatedResponse<LopHocPhan>> {
    let params = new HttpParams();
    for (const [key, value] of Object.entries(boLoc)) {
      if (value !== null && value !== undefined && value !== '')
        params = params.set(key, String(value));
    }
    return this.http.get<PaginatedResponse<LopHocPhan>>(`${this.goc}/sections`, { params });
  }

  layTuyChon(
    duongDan: 'semesters' | 'subjects' | 'teachers' | 'rooms' | 'periods',
    q?: string,
  ): Observable<TuyChon[]> {
    let params = new HttpParams();
    if (q) params = params.set('q', q);
    return this.http
      .get<{ data: TuyChon[] }>(`${this.goc}/options/${duongDan}`, { params })
      .pipe(map((response) => response.data));
  }

  /** Tìm môn theo mã hoặc tên, không dấu. Dùng cho ô chọn có tìm kiếm. */
  timMonHoc(q: string, limit = 20): Observable<TuyChonMonHoc[]> {
    return this.http
      .get<{ data: TuyChonMonHoc[] }>(`${this.goc}/options/subjects`, {
        params: new HttpParams().set('q', q).set('limit', limit),
      })
      .pipe(map((response) => response.data));
  }

  timGiangVien(q: string, limit = 20): Observable<TuyChonGiangVien[]> {
    return this.http
      .get<{ data: TuyChonGiangVien[] }>(`${this.goc}/options/teachers`, {
        params: new HttpParams().set('q', q).set('limit', limit),
      })
      .pipe(map((response) => response.data));
  }

  layTiet(): Observable<TuyChonTietHoc[]> {
    return this.http
      .get<{ data: TuyChonTietHoc[] }>(`${this.goc}/options/periods`)
      .pipe(map((response) => response.data));
  }

  layMot(id: number): Observable<LopHocPhan> {
    return this.http
      .get<{ data: LopHocPhan }>(`${this.goc}/sections/${id}`)
      .pipe(map((response) => response.data));
  }

  tao(data: LopHocPhanInput): Observable<LopHocPhan> {
    return this.http
      .post<{ data: LopHocPhan }>(`${this.goc}/sections`, data)
      .pipe(map((response) => response.data));
  }

  /**
   * Mở lớp hàng loạt theo chương trình đào tạo (2026-11-13).
   *
   * Chọn chương trình + kỳ thứ, backend mở lớp cho toàn bộ môn của kỳ đó.
   * Môn nào đã có lớp trong kỳ thì bỏ qua, nên gọi lại an toàn.
   */
  moLopTheoChuongTrinh(yeuCau: MoLopTheoChuongTrinhInput): Observable<KetQuaMoLop> {
    return this.http
      .post<{ data: KetQuaMoLop }>(`${this.goc}/sections/open-by-curriculum`, yeuCau)
      .pipe(map((response) => response.data));
  }

  capNhat(id: number, data: LopHocPhanInput): Observable<LopHocPhan> {
    return this.http
      .put<{ data: LopHocPhan }>(`${this.goc}/sections/${id}`, data)
      .pipe(map((response) => response.data));
  }

  xoa(id: number): Observable<void> {
    return this.http
      .delete<{ data: null }>(`${this.goc}/sections/${id}`)
      .pipe(map(() => undefined));
  }

  huyDangKy(id: number, ly_do: string): Observable<void> {
    return this.http
      .delete<{ data: null }>(`${this.goc}/enrollments/${id}`, { body: { ly_do } })
      .pipe(map(() => undefined));
  }

  doiTrangThai(id: number, trang_thai: TrangThaiLopHocPhan): Observable<LopHocPhan> {
    return this.http
      .patch<{ data: LopHocPhan }>(`${this.goc}/sections/${id}/status`, { trang_thai })
      .pipe(map((response) => response.data));
  }

  laySinhVien(id: number): Observable<SinhVienLop[]> {
    return this.http
      .get<{ data: SinhVienLop[] }>(`${this.goc}/sections/${id}/students`)
      .pipe(map((response) => response.data));
  }

  layDiem(id: number): Observable<DongDiem[]> {
    return this.http
      .get<{ data: DongDiem[] }>(`${this.goc}/sections/${id}/grades`)
      .pipe(map((response) => response.data));
  }

  capNhatDiem(id: number, diem: DongDiem[], lyDo?: string): Observable<DongDiem[]> {
    const payload: DiemNhap[] = diem.map((row) => ({
      dang_ky_hoc_phan_id: row.dang_ky_hoc_phan_id,
      diem_chuyen_can: row.diem_chuyen_can,
      diem_giua_ky: row.diem_giua_ky,
      diem_cuoi_ky: row.diem_cuoi_ky,
      ...(row.chi_nhap_diem_tong_ket ? { diem_tong_ket: row.diem_tong_ket } : {}),
    }));
    return this.http
      .put<{ data: DongDiem[] }>(`${this.goc}/sections/${id}/grades`, {
        diem: payload,
        ...(lyDo ? { ly_do: lyDo } : {}),
      })
      .pipe(map((response) => response.data));
  }

  chotDiem(id: number): Observable<LopHocPhan> {
    return this.http
      .post<{ data: LopHocPhan }>(`${this.goc}/sections/${id}/finalize`, {})
      .pipe(map((response) => response.data));
  }

  moKhoaDiem(id: number, ly_do: string): Observable<LopHocPhan> {
    return this.http
      .post<{ data: LopHocPhan }>(`${this.goc}/sections/${id}/unlock`, { ly_do })
      .pipe(map((response) => response.data));
  }
}

export interface TuyChon {
  id: number;
  label: string;
}
export interface DongLichMonInput {
  thu: number;
  tiet_bat_dau: number;
  tiet_ket_thuc: number;
  phong_hoc_id: number;
}

export interface CauHinhMonInput {
  mon_hoc_id: number;
  ma_lop_hp: string;
  giang_vien_id?: number | null;
  si_so_toi_da: number;
  lich?: DongLichMonInput[];
}

export interface MoLopTheoChuongTrinhInput {
  chuong_trinh_id: number;
  hoc_ky_id: number;
  ky_thu?: number | null;
  giang_vien_id?: number | null;
  cau_hinh_mon: CauHinhMonInput[];
}

export interface KetQuaMoLopChiTiet {
  ma_mon: string;
  ten_mon: string;
  bat_buoc?: boolean;
  ket_qua: 'THANH_CONG' | 'BO_QUA';
  ma_lop_hp?: string;
  ly_do?: string;
}

export interface KetQuaMoLop {
  tao: number;
  bo_qua: number;
  chi_tiet: KetQuaMoLopChiTiet[];
}

export interface LopHocPhanInput {
  ma_lop_hp: string;
  mon_hoc_id: number;
  hoc_ky_id: number;
  giang_vien_id: number;
  si_so_toi_da: number;
  trang_thai: TrangThaiLopHocPhan;
}
export interface SinhVienLop {
  id: number;
  ma_sv: string;
  ho_ten: string;
  /**
   * Hai trường dưới chỉ có khi người gọi là ADMIN/GIANG_VIEN. `GET /sections/{id}/students`
   * mở cho SINH_VIEN nhưng cắt còn `ma_sv` + `ho_ten`, nên khai optional để màn hình
   * không đọc `undefined` rồi in ra chuỗi rỗng/"undefined".
   */
  email?: string;
  lop?: string | null;
  /**
   * Vẫn khai bắt buộc: mock registry (`core/mock/registry/hoc-vu.registry.ts`) dùng
   * trường này như khoá số ở nhiều chỗ, đổi sang optional sẽ vỡ build ở file ngoài
   * phạm vi màn hình này. Với SINH_VIEN BE không trả trường này, nhưng màn hình chỉ
   * đọc nó bên trong nhánh ADMIN (nút "Hủy đăng ký").
   */
  dang_ky_hoc_phan_id: number;
}
export interface DongDiem {
  dang_ky_hoc_phan_id: number;
  sinh_vien: SinhVienLop;
  loai_hoc_phan?: 'LY_THUYET' | 'THUC_HANH' | 'DO_AN' | 'THUC_TAP';
  chi_nhap_diem_tong_ket?: boolean;
  diem_chuyen_can: number | null;
  diem_giua_ky: number | null;
  diem_cuoi_ky: number | null;
  diem_tong_ket: number | null;
  diem_chu: string | null;
  xep_loai: string | null;
  quy_doi_diem_id?: number | null;
  diem_he_4: number | null;
  duoc_du_thi?: boolean | null;
  so_tiet_vang?: number;
  so_tiet_vang_toi_da?: number | null;
  ly_do_cam_thi?: string | null;
}
export interface DiemNhap {
  dang_ky_hoc_phan_id: number;
  diem_chuyen_can: number | null;
  diem_giua_ky: number | null;
  diem_cuoi_ky: number | null;
  diem_tong_ket?: number | null;
}
