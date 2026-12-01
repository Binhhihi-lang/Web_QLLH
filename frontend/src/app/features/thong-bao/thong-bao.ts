import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, effect, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { ThongBao, ThongBaoService } from '@core/services/thong-bao.service';
import { Pagination } from '@shared/ui/pagination';

@Component({
  selector: 'app-thong-bao',
  standalone: true,
  imports: [DatePipe, Pagination],
  template: `
    <section class="trang">
      <header class="dau-trang">
        <div>
          <p class="nhan-nho">CẬP NHẬT CỦA BẠN</p>
          <h1>Thông báo</h1>
          <p class="mo-ta">Các thay đổi liên quan đến lớp học, lịch học và kết quả học tập.</p>
        </div>
        @if (dichVu.soChuaDoc() > 0) {
          <button class="nut-phu" type="button" [disabled]="dangXuLy()" (click)="danhDauTatCa()">
            Đánh dấu tất cả đã đọc
          </button>
        }
      </header>

      @if (loi()) {
        <div class="loi" role="alert">{{ loi() }}</div>
      }

      <section class="hop-thong-bao" aria-label="Danh sách thông báo" aria-live="polite">
        @if (dangTai()) {
          <div class="trang-thai">Đang tải thông báo…</div>
        } @else if (thongBaos().length === 0) {
          <div class="trong">
            <span class="material-icons" aria-hidden="true">notifications_none</span>
            <h2>Bạn chưa có thông báo</h2>
            <p>Khi có cập nhật mới, thông báo sẽ xuất hiện tại đây.</p>
          </div>
        } @else {
          @for (thongBao of thongBaos(); track thongBao.id) {
            <button
              class="dong"
              type="button"
              [class.chua-doc]="!thongBao.da_doc"
              (click)="moThongBao(thongBao)"
            >
              <span class="bieu-tuong" aria-hidden="true">
                <span class="material-icons">{{ bieuTuong(thongBao.ma_loai) }}</span>
              </span>
              <span class="noi-dung">
                <span class="tieu-de-dong">
                  <strong>{{ thongBao.tieu_de }}</strong>
                  @if (!thongBao.da_doc) { <span class="dau-chua-doc" aria-label="Chưa đọc"></span> }
                </span>
                <span class="mo-ta-dong">{{ thongBao.noi_dung }}</span>
                <span class="thoi-gian">{{ thongBao.tao_luc | date: 'dd/MM/yyyy, HH:mm' }}</span>
              </span>
              <span class="material-icons mui-ten" aria-hidden="true">chevron_right</span>
            </button>
          }

          @if (tongSo() > 0) {
            <app-pagination
              [currentPage]="trangHienTai()"
              [perPage]="moiTrang()"
              [total]="tongSo()"
              [lastPage]="trangCuoi()"
              (pageChange)="doiTrang($event)"
              (perPageChange)="doiCoTrang($event)"
            />
          }
        }
      </section>
    </section>
  `,
  styles: `
    :host { display: block; max-width: 1040px; margin: 0 auto; }
    .trang { display: grid; gap: 22px; }
    .dau-trang { display: flex; align-items: end; justify-content: space-between; gap: 20px; }
    .nhan-nho { margin: 0 0 7px; color: var(--color-primary); font-size: 11px; font-weight: 750; letter-spacing: .12em; }
    h1 { margin: 0; color: var(--color-ink); font-size: clamp(25px, 3vw, 34px); letter-spacing: -.035em; }
    .mo-ta { margin: 8px 0 0; color: var(--color-ink-muted); font-size: 14px; }
    .hop-thong-bao { overflow: hidden; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: var(--shadow-sm, 0 8px 24px rgb(15 23 42 / 4%)); }
    .dong { display: flex; width: 100%; align-items: center; gap: 14px; padding: 17px 20px; border: 0; border-bottom: 1px solid var(--color-border); background: var(--color-surface); color: inherit; text-align: left; cursor: pointer; transition: background-color 140ms ease; }
    .dong:last-of-type { border-bottom: 0; }
    .dong:hover, .dong:focus-visible { background: var(--color-surface-alt); }
    .dong.chua-doc { background: color-mix(in srgb, var(--color-primary) 5%, var(--color-surface)); }
    .dong.chua-doc:hover, .dong.chua-doc:focus-visible { background: color-mix(in srgb, var(--color-primary) 9%, var(--color-surface)); }
    .bieu-tuong { display: grid; width: 42px; height: 42px; flex: none; place-items: center; border-radius: 13px; background: var(--color-surface-alt); color: var(--color-primary); }
    .bieu-tuong .material-icons { font-size: 21px; }
    .noi-dung { display: grid; min-width: 0; flex: 1; gap: 5px; }
    .tieu-de-dong { display: flex; align-items: center; gap: 9px; color: var(--color-ink); font-size: 14px; }
    .mo-ta-dong { overflow: hidden; color: var(--color-ink-muted); font-size: 13px; text-overflow: ellipsis; }
    .thoi-gian { color: var(--color-ink-subtle, var(--color-ink-muted)); font-size: 11px; }
    .dau-chua-doc { width: 8px; height: 8px; flex: none; border-radius: 50%; background: var(--color-primary); }
    .mui-ten { flex: none; color: var(--color-ink-muted); }
    .trong, .trang-thai { display: grid; justify-items: center; padding: 58px 20px; color: var(--color-ink-muted); text-align: center; }
    .trong .material-icons { color: var(--color-primary); font-size: 34px; }
    .trong h2 { margin: 12px 0 4px; color: var(--color-ink); font-size: 17px; }
    .trong p { margin: 0; font-size: 13px; }
    .nut-phu { min-height: 40px; padding: 0 15px; border: 1px solid var(--color-border); border-radius: 9px; background: var(--color-surface); color: var(--color-ink); font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; }
    .nut-phu:hover:not(:disabled) { border-color: var(--color-primary); color: var(--color-primary); }
    .nut-phu:disabled { opacity: .55; cursor: wait; }
    .loi { padding: 12px 14px; border: 1px solid var(--color-danger, #dc2626); border-radius: 9px; color: var(--color-danger, #dc2626); font-size: 13px; }
    @media (max-width: 600px) {
      .dau-trang { align-items: start; flex-direction: column; }
      .dong { gap: 10px; padding: 14px 12px; }
      .bieu-tuong { width: 36px; height: 36px; }
      .mo-ta-dong { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 2; white-space: normal; }
      .mui-ten { display: none; }
    }
  `,
})
export class ThongBaoPage {
  readonly dichVu = inject(ThongBaoService);
  private readonly router = inject(Router);
  readonly thongBaos = signal<ThongBao[]>([]);
  readonly trangHienTai = signal(1);
  readonly trangCuoi = signal(1);
  readonly moiTrang = signal(10);
  readonly tongSo = signal(0);
  readonly dangTai = signal(true);
  readonly dangXuLy = signal(false);
  readonly loi = signal<string | null>(null);

  private readonly theoDoiThongBaoMoi = effect(() => {
    const moi = this.dichVu.thongBaoMoi();
    if (moi && this.trangHienTai() === 1 && !this.thongBaos().some((item) => item.id === moi.id)) {
      this.thongBaos.update((items) => [moi, ...items].slice(0, this.moiTrang()));
      this.tongSo.update((n) => n + 1);
    }
  });

  constructor() {
    this.taiTrang(1);
  }

  doiTrang(trang: number): void {
    this.taiTrang(trang);
  }

  doiCoTrang(perPage: number): void {
    this.moiTrang.set(perPage);
    this.taiTrang(1);
  }

  danhDauTatCa(): void {
    this.dangXuLy.set(true);
    this.dichVu.danhDauTatCaDaDoc().subscribe({
      next: () => {
        this.thongBaos.update((items) => items.map((item) => ({ ...item, da_doc: true })));
        this.dichVu.soChuaDoc.set(0);
        this.dangXuLy.set(false);
      },
      error: (error: unknown) => {
        this.loi.set(this.thongBaoLoi(error));
        this.dangXuLy.set(false);
      },
    });
  }

  moThongBao(thongBao: ThongBao): void {
    const moLienKet = (): void => {
      if (thongBao.duong_dan?.startsWith('/') && !thongBao.duong_dan.startsWith('//')) {
        void this.router.navigateByUrl(thongBao.duong_dan);
      }
    };
    if (thongBao.da_doc) {
      moLienKet();
      return;
    }

    this.dichVu.danhDauDaDoc(thongBao.id).subscribe({
      next: () => {
        this.thongBaos.update((items) =>
          items.map((item) => (item.id === thongBao.id ? { ...item, da_doc: true } : item)),
        );
        this.dichVu.soChuaDoc.update((count) => Math.max(0, count - 1));
        moLienKet();
      },
      error: (error: unknown) => this.loi.set(this.thongBaoLoi(error)),
    });
  }

  bieuTuong(maLoai: string): string {
    if (maLoai.includes('DIEM')) return 'school';
    if (maLoai.includes('LICH') || maLoai.includes('BUOI')) return 'event';
    if (maLoai.includes('GIANG_VIEN') || maLoai.includes('LOP_HOC_PHAN')) return 'class';
    return 'notifications';
  }

  private taiTrang(trang: number): void {
    this.loi.set(null);
    this.dangTai.set(true);
    this.dichVu.layDanhSach(trang, this.moiTrang()).subscribe({
      next: ({ data }) => {
        this.thongBaos.set(data.items);
        this.trangHienTai.set(data.phan_trang.trang_hien_tai);
        this.trangCuoi.set(data.phan_trang.trang_cuoi);
        this.moiTrang.set(data.phan_trang.moi_trang);
        this.tongSo.set(data.phan_trang.tong_so);
        this.dangTai.set(false);
      },
      error: (error: unknown) => {
        this.loi.set(this.thongBaoLoi(error));
        this.dangTai.set(false);
      },
    });
  }

  private thongBaoLoi(error: unknown): string {
    if (error instanceof HttpErrorResponse)
      return error.error?.message ?? 'Không tải được thông báo. Vui lòng thử lại.';
    return 'Không tải được thông báo. Vui lòng thử lại.';
  }
}
