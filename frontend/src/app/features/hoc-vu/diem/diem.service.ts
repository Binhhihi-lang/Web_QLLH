import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { environment } from '@env/environment';

export interface DiemMonHoc {
  ma_mon: string;
  ten_mon: string;
  so_tin_chi: number;
  loai_hoc_phan?: 'LY_THUYET' | 'THUC_HANH' | 'DO_AN' | 'THUC_TAP';
  chi_nhap_diem_tong_ket?: boolean;
  diem_chuyen_can: number | null;
  diem_giua_ky: number | null;
  diem_cuoi_ky: number | null;
  diem_tong_ket: number | null;
  diem_chu: string | null;
  diem_he_4: number | null;
  ket_qua: 'DAT' | 'KHONG_DAT' | null;
  loai_mon?: 'BAT_BUOC' | 'TU_CHON' | 'DIEU_KIEN';
  bat_buoc?: boolean;
  tinh_gpa?: boolean;
  tinh_tin_chi_tich_luy?: boolean;
  duoc_du_thi?: boolean | null;
  so_tiet_vang?: number;
  so_tiet_vang_toi_da?: number | null;
  ly_do_cam_thi?: string | null;
  /**
   * Trung bình `diem_tong_ket` của mọi đăng ký ACTIVE trong lớp học phần, làm
   * tròn 2 chữ số (hợp đồng §14c). `null` = chưa ai được chấm.
   *
   * FE hiện chưa nhận được trường này từ backend — khai `?` để màn hình chạy
   * cả khi vắng (đường TB tự ẩn), và màn điểm của tôi không phải sửa gì khi
   * backend bổ sung.
   */
  diem_tb_lop?: number | null;
}

export interface BangDiemHocKy {
  hoc_ky: {
    id: number;
    ma_hoc_ky: string;
    ten_hoc_ky: string;
  };
  mon_hoc: DiemMonHoc[];
  gpa_he_10: number | null;
  gpa_he_4: number | null;
  tong_tin_chi: number;
}

export interface GpaTichLuy {
  gpa_he_10: number | null;
  gpa_he_4: number | null;
  tong_tin_chi: number;
  tin_chi_dat: number;
  so_hoc_ky_da_tinh: number;
}

export interface TongQuanGpa {
  hoc_ky_hien_tai: {
    id: number;
    ma_hoc_ky: string;
    ten_hoc_ky: string;
    gpa_he_10: number | null;
    gpa_he_4: number | null;
    tong_tin_chi: number;
  } | null;
  tich_luy: GpaTichLuy;
}

export interface LichSuDiem {
  id: number;
  truong: string;
  gia_tri_cu: string | null;
  gia_tri_moi: string | null;
  nguoi_sua: string;
  ly_do: string | null;
  thoi_diem: string;
}

@Injectable({ providedIn: 'root' })
export class DiemService {
  private readonly http = inject(HttpClient);
  private readonly goc = environment.apiBaseUrl;

  layDiemCuaToi(hocKyId?: number): Observable<BangDiemHocKy> {
    let params = new HttpParams();
    if (hocKyId) params = params.set('hoc_ky_id', hocKyId);
    return this.http
      .get<{ data: BangDiemHocKy }>(`${this.goc}/me/grades`, { params })
      .pipe(map((response) => response.data));
  }

  layGpa(): Observable<TongQuanGpa> {
    return this.http
      .get<{ data: TongQuanGpa }>(`${this.goc}/me/gpa`)
      .pipe(map((response) => response.data));
  }

  layLichSu(dangKyId: number): Observable<LichSuDiem[]> {
    return this.http
      .get<{ data: LichSuDiem[] }>(`${this.goc}/enrollments/${dangKyId}/grade-history`)
      .pipe(map((response) => response.data));
  }
}
