import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { environment } from '@env/environment';
import { Observable } from 'rxjs';

export interface ThongBao {
  id: string;
  ma_loai: string;
  tieu_de: string;
  noi_dung: string;
  duong_dan: string | null;
  du_lieu: Record<string, string | number | boolean | null>;
  da_doc: boolean;
  tao_luc: string | null;
}

export interface TrangThongBao {
  items: ThongBao[];
  phan_trang: {
    trang_hien_tai: number;
    trang_cuoi: number;
    moi_trang: number;
    tong_so: number;
  };
}

@Injectable({ providedIn: 'root' })
export class ThongBaoService {
  private readonly http = inject(HttpClient);
  private readonly goc = environment.apiBaseUrl;
  private readonly daBiet = new Set<string>();
  private dangChay = false;
  private daKhoiTao = false;
  private boDem: ReturnType<typeof setInterval> | null = null;
  private timeoutToast: ReturnType<typeof setTimeout> | null = null;

  readonly soChuaDoc = signal(0);
  readonly thongBaoMoi = signal<ThongBao | null>(null);

  khoiDongPolling(): void {
    if (this.dangChay) return;
    this.dangChay = true;
    this.kiemTraMoi();
    this.boDem = setInterval(() => {
      if (document.visibilityState === 'visible') this.kiemTraMoi();
    }, 30_000);
    document.addEventListener('visibilitychange', this.khiTabHienLai);
  }

  ngungPolling(): void {
    if (this.boDem !== null) clearInterval(this.boDem);
    this.boDem = null;
    document.removeEventListener('visibilitychange', this.khiTabHienLai);
    this.dangChay = false;
  }

  layDanhSach(trang = 1, moiTrang = 20): Observable<{ data: TrangThongBao }> {
    const params = new HttpParams().set('page', trang).set('per_page', moiTrang);
    return this.http.get<{ data: TrangThongBao }>(`${this.goc}/notifications`, { params });
  }

  danhDauDaDoc(id: string): Observable<{ data: ThongBao }> {
    return this.http.patch<{ data: ThongBao }>(`${this.goc}/notifications/${id}/read`, {});
  }

  danhDauTatCaDaDoc(): Observable<{ data: { so_luong: number } }> {
    return this.http.post<{ data: { so_luong: number } }>(`${this.goc}/notifications/read-all`, {});
  }

  dongToast(): void {
    this.thongBaoMoi.set(null);
    if (this.timeoutToast !== null) clearTimeout(this.timeoutToast);
  }

  private readonly khiTabHienLai = (): void => {
    if (document.visibilityState === 'visible') this.kiemTraMoi();
  };

  private kiemTraMoi(): void {
    this.http.get<{ data: { so_luong: number } }>(`${this.goc}/notifications/unread-count`).subscribe({
      next: ({ data }) => {
        const soCu = this.soChuaDoc();
        this.soChuaDoc.set(data.so_luong);
        const canLayBanDau = !this.daKhoiTao;
        const coThongBaoMoi = data.so_luong > soCu;
        if (canLayBanDau && data.so_luong === 0) {
          this.daKhoiTao = true;
          return;
        }
        if (!canLayBanDau && !coThongBaoMoi) return;

        this.layDanhSach(1, 10).subscribe({
          next: ({ data: trang }) => {
            if (canLayBanDau) {
              trang.items.forEach((item) => this.daBiet.add(item.id));
              this.daKhoiTao = true;
              return;
            }

            const moi = trang.items.find((item) => !this.daBiet.has(item.id));
            if (moi) this.hienToast(moi);
            trang.items.forEach((item) => this.daBiet.add(item.id));
          },
          error: () => undefined,
        });
      },
      error: () => undefined,
    });
  }

  private hienToast(thongBao: ThongBao): void {
    this.thongBaoMoi.set(thongBao);
    if (this.timeoutToast !== null) clearTimeout(this.timeoutToast);
    this.timeoutToast = setTimeout(() => this.thongBaoMoi.set(null), 6_000);
  }
}
