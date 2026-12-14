import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { environment } from '@env/environment';

export interface QuyenRbac {
  id: number;
  ma_quyen: string;
  nhom: string;
  ten_quyen: string;
  mo_ta?: string | null;
}

export interface VaiTroRbac {
  id: number;
  ma_vai_tro: string;
  ten_vai_tro: string;
  mo_ta: string | null;
  la_he_thong: boolean;
  so_nguoi_dung: number;
  permissions: QuyenRbac[];
}

export interface GanVaiTroItem {
  id?: number;
  role_id: number;
  ma_vai_tro?: string;
  ten_vai_tro?: string;
  khoa_id: number | null;
  khoa?: { id: number; ma_khoa: string; ten_khoa: string } | null;
}

export interface PhanQuyenNguoiDung {
  user_id: number;
  vai_tro_chinh: string;
  assignments: GanVaiTroItem[];
  quyen: string[];
  pham_vi_khoa_ids: number[];
}

export interface VaiTroInput {
  ma_vai_tro?: string;
  ten_vai_tro: string;
  mo_ta?: string | null;
  permission_ids: number[];
}

@Injectable({ providedIn: 'root' })
export class PhanQuyenService {
  private readonly http = inject(HttpClient);
  private readonly goc = `${environment.apiBaseUrl}/rbac`;

  layDanhSachVaiTro(): Observable<VaiTroRbac[]> {
    return this.http.get<{ data: VaiTroRbac[] }>(`${this.goc}/roles`).pipe(map((r) => r.data));
  }

  layDanhSachQuyen(): Observable<QuyenRbac[]> {
    return this.http.get<{ data: QuyenRbac[] }>(`${this.goc}/permissions`).pipe(map((r) => r.data));
  }

  taoVaiTro(duLieu: VaiTroInput): Observable<VaiTroRbac> {
    return this.http.post<{ data: VaiTroRbac }>(`${this.goc}/roles`, duLieu).pipe(map((r) => r.data));
  }

  capNhatVaiTro(id: number, duLieu: VaiTroInput): Observable<VaiTroRbac> {
    return this.http.put<{ data: VaiTroRbac }>(`${this.goc}/roles/${id}`, duLieu).pipe(map((r) => r.data));
  }

  xoaVaiTro(id: number): Observable<void> {
    return this.http.delete<{ data: null }>(`${this.goc}/roles/${id}`).pipe(map(() => undefined));
  }

  layPhanQuyenNguoiDung(userId: number): Observable<PhanQuyenNguoiDung> {
    return this.http
      .get<{ data: PhanQuyenNguoiDung }>(`${this.goc}/users/${userId}/roles`)
      .pipe(map((r) => r.data));
  }

  capNhatPhanQuyenNguoiDung(
    userId: number,
    assignments: Array<{ role_id: number; khoa_id: number | null }>,
  ): Observable<PhanQuyenNguoiDung> {
    return this.http
      .put<{ data: PhanQuyenNguoiDung }>(`${this.goc}/users/${userId}/roles`, { assignments })
      .pipe(map((r) => r.data));
  }
}
