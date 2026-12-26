import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { MonHoc, ThamSoDanhSach, TuyChonKhoa, TuyChonNganh } from '@core/models/dao-tao.model';
import { KetQuaHangLoat, PaginatedResponse } from '@core/mock/mock-response';
import { environment } from '@env/environment';

export interface MonHocInput {
  ma_mon: string;
  khoa_id: number | null;
  ten_mon: string;
  so_tin_chi: number;
  so_tiet_ly_thuyet?: number;
  so_tiet_thuc_hanh?: number;
  mo_ta: string | null;
  trang_thai: boolean;
}

export interface ThamSoDanhSachMonHoc extends ThamSoDanhSach {
  khoa_id?: number;
  nganh_id?: number;
  trang_thai?: boolean;
  so_tin_chi?: number;
}

@Injectable({ providedIn: 'root' })
export class MonHocService {
  private readonly http = inject(HttpClient);
  private readonly goc = `${environment.apiBaseUrl}/subjects`;

  layDanhSach(thamSo: ThamSoDanhSachMonHoc): Observable<PaginatedResponse<MonHoc>> {
    let params = new HttpParams();
    for (const [key, value] of Object.entries(thamSo)) {
      if (value === undefined || value === null || value === '') continue;
      params = params.set(key, String(value));
    }
    return this.http.get<PaginatedResponse<MonHoc>>(this.goc, { params });
  }

  layTuyChonKhoa(): Observable<TuyChonKhoa[]> {
    return this.http
      .get<{ data: TuyChonKhoa[] }>(`${environment.apiBaseUrl}/options/khoa`)
      .pipe(map(({ data }) => data));
  }

  layTuyChonNganh(khoaId?: number): Observable<TuyChonNganh[]> {
    const params = khoaId ? new HttpParams().set('khoa_id', String(khoaId)) : undefined;
    return this.http
      .get<{ data: TuyChonNganh[] }>(`${environment.apiBaseUrl}/options/nganh`, { params })
      .pipe(map(({ data }) => data));
  }

  layMot(id: number): Observable<MonHoc> {
    return this.http
      .get<{ data: MonHoc }>(`${this.goc}/${id}`)
      .pipe(map((response) => response.data));
  }

  taoMoi(input: MonHocInput): Observable<MonHoc> {
    return this.http.post<{ data: MonHoc }>(this.goc, input).pipe(map((response) => response.data));
  }

  capNhat(id: number, input: MonHocInput): Observable<MonHoc> {
    return this.http
      .put<{ data: MonHoc }>(`${this.goc}/${id}`, input)
      .pipe(map((response) => response.data));
  }

  xoa(id: number): Observable<void> {
    return this.http.delete<void>(`${this.goc}/${id}`);
  }

  doiTrangThai(id: number, trangThai: boolean): Observable<MonHoc> {
    return this.http
      .patch<{ data: MonHoc }>(`${this.goc}/${id}/status`, { trang_thai: trangThai })
      .pipe(map((response) => response.data));
  }

  doiTrangThaiHangLoat(ids: number[], trangThai: boolean): Observable<KetQuaHangLoat> {
    return this.http
      .patch<{ data: KetQuaHangLoat }>(`${this.goc}/bulk-status`, {
        ids,
        trang_thai: trangThai,
      })
      .pipe(map((response) => response.data));
  }

  xoaHangLoat(ids: number[]): Observable<KetQuaHangLoat> {
    return this.http
      .post<{ data: KetQuaHangLoat }>(`${this.goc}/bulk-delete`, { ids })
      .pipe(map((response) => response.data));
  }
}
