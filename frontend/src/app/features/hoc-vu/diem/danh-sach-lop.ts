import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { docQuerySo, docQueryString, dongBoQueryUrl } from '@shared/utils/bo-loc-url';
import { LopHocPhan } from '@core/models/dao-tao.model';
import { LopHocPhanService, TuyChon } from '@core/services/lop-hoc-phan.service';
import { chuanHoaTimKiem } from '@core/utils/chuan-hoa-tim-kiem';
import { AppAlert } from '@shared/ui/app-alert';
import { LoadingState } from '@shared/ui/loading';
import { PageHeader } from '@shared/ui/page-header';
import { SearchInput } from '@shared/ui/search-input';
import { StatusBadge } from '@shared/ui/status-badge';

@Component({
  selector: 'app-diem-danh-sach-lop',
  standalone: true,
  imports: [AppAlert, FormsModule, LoadingState, PageHeader, RouterLink, SearchInput, StatusBadge],
  template: `
    <app-page-header
      title="Nhập điểm"
      description="Chọn lớp học phần để xem, nhập hoặc chốt bảng điểm."
    />

    @if (loi()) {
      <app-alert muc="danger" title="Không tải được danh sách lớp học phần">
        {{ loi() }}
        <button type="button" class="nut-thu-lai" (click)="tai()">Thử lại</button>
      </app-alert>
    }

    @if (dangTai()) {
      <app-loading-state label="Đang tải các lớp học phần…" />
    } @else {
      <section class="bang-dieu-khien" aria-label="Tìm lớp học phần">
        <div>
          <h2>Các lớp học phần</h2>
          <p>{{ lopHienThi().length }} lớp phù hợp</p>
        </div>
        <div class="bo-loc-phai">
          <label class="loc-hoc-ky">
            <span>Học kỳ</span>
            <select
              [ngModel]="hocKyId()"
              (ngModelChange)="chonHocKy($event)"
              aria-label="Lọc theo học kỳ"
            >
              <option [ngValue]="0">Tất cả học kỳ</option>
              @for (k of danhSachHocKy(); track k.id) {
                <option [ngValue]="k.id">{{ k.label }}</option>
              }
            </select>
          </label>
          <app-search-input
            placeholder="Tìm mã lớp, môn học hoặc giảng viên…"
            [value]="tuKhoa()"
            (valueChange)="doiTuKhoa($event)"
          />
        </div>
      </section>

      @if (lopHienThi().length) {
        <section class="danh-sach" aria-label="Chọn lớp học phần để nhập điểm">
          @for (lop of lopHienThi(); track lop.id) {
            <article class="lop">
              <div class="dau-lop">
                <div class="bieu-tuong" aria-hidden="true">
                  <span class="material-icons">grading</span>
                </div>
                <div class="thong-tin">
                  <span class="ma-lop">{{ lop.ma_lop_hp }}</span>
                  <h3>{{ lop.mon_hoc.ten_mon }}</h3>
                  <p>{{ lop.mon_hoc.ma_mon }} · {{ lop.hoc_ky.ten_hoc_ky }}</p>
                </div>
                <app-status-badge
                  [value]="lop.da_chot_diem ? 'CLOSED' : lop.trang_thai"
                  [label]="lop.da_chot_diem ? 'Đã chốt điểm' : nhanTrangThai(lop.trang_thai)"
                />
              </div>
              <div class="chan-lop">
                <span>
                  <span class="material-icons" aria-hidden="true">person</span>
                  {{ lop.giang_vien?.ho_ten ?? 'Chưa phân công' }}
                </span>
                <span>
                  <span class="material-icons" aria-hidden="true">groups</span>
                  {{ lop.si_so_hien_tai }} sinh viên
                </span>
                <a [routerLink]="['/lop-hoc-phan', lop.id, 'diem']">
                  Xem bảng điểm
                  <span class="material-icons" aria-hidden="true">arrow_forward</span>
                </a>
              </div>
            </article>
          }
        </section>
      } @else {
        <section class="rong">
          <span class="material-icons" aria-hidden="true">search_off</span>
          <strong>{{ tuKhoa() ? 'Không tìm thấy lớp phù hợp' : 'Chưa có lớp học phần' }}</strong>
          <p>
            {{
              tuKhoa()
                ? 'Thử từ khóa khác để tìm lớp học phần.'
                : 'Các lớp bạn được phép xem sẽ xuất hiện tại đây.'
            }}
          </p>
        </section>
      }
    }
  `,
  styles: `
    :host {
      display: block;
    }

    .bang-dieu-khien {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 14px;
      padding: 18px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
    }

    h2,
    h3,
    p {
      margin: 0;
    }

    h2 {
      color: var(--color-ink);
      font-size: var(--text-h3);
      font-weight: 650;
    }

    .bang-dieu-khien p,
    .thong-tin p {
      margin-top: 5px;
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }

    .bo-loc-phai {
      display: flex;
      align-items: flex-end;
      gap: 12px;
      flex-wrap: wrap;
    }

    .loc-hoc-ky {
      display: grid;
      gap: 5px;
      font-size: var(--text-caption);
      font-weight: 600;
      color: var(--color-ink-muted);
    }

    .loc-hoc-ky select {
      min-width: 220px;
      height: 40px;
      padding: 0 12px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font: 500 var(--text-small) var(--font-body);
      cursor: pointer;
    }

    .loc-hoc-ky select:focus-visible {
      outline: 2px solid var(--color-primary);
      outline-offset: 1px;
    }

    app-search-input {
      width: min(100%, 340px);
    }

    .danh-sach {
      display: grid;
      gap: 12px;
    }

    .lop {
      overflow: hidden;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
      box-shadow: var(--shadow-sm);
    }

    .dau-lop {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 18px;
    }

    .bieu-tuong {
      display: grid;
      width: 46px;
      height: 46px;
      flex: none;
      place-items: center;
      border-radius: var(--radius);
      background: var(--color-primary-soft);
      color: var(--color-on-primary-soft);
    }

    .bieu-tuong .material-icons {
      font-size: 23px;
    }

    .thong-tin {
      min-width: 0;
      flex: 1;
    }

    .ma-lop {
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
      font-variant-numeric: tabular-nums;
    }

    h3 {
      margin-top: 2px;
      overflow-wrap: anywhere;
      color: var(--color-ink);
      font-size: var(--text-small);
      font-weight: 650;
    }

    .chan-lop {
      display: flex;
      align-items: center;
      gap: 18px;
      flex-wrap: wrap;
      padding: 12px 18px 12px 78px;
      border-top: 1px solid var(--color-border-soft);
      background: var(--color-surface-alt);
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }

    .chan-lop > span,
    .chan-lop a {
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }

    .chan-lop .material-icons {
      font-size: 17px;
    }

    .chan-lop a {
      margin-left: auto;
      color: var(--color-primary);
      font-weight: 650;
      text-decoration: none;
    }

    .chan-lop a:hover {
      text-decoration: underline;
    }

    .chan-lop a:focus-visible,
    .nut-thu-lai:focus-visible {
      outline: 2px solid var(--color-primary);
      outline-offset: 3px;
    }

    .rong {
      display: grid;
      justify-items: center;
      gap: 8px;
      padding: 48px 20px;
      border: 1px dashed var(--color-border);
      border-radius: var(--radius-lg);
      color: var(--color-ink-muted);
      text-align: center;
    }

    .rong .material-icons {
      color: var(--color-primary);
      font-size: 32px;
    }

    .rong strong {
      color: var(--color-ink);
    }

    .rong p {
      font-size: var(--text-small);
    }

    .nut-thu-lai {
      margin-left: 8px;
      padding: 5px 8px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-sm);
      background: var(--color-surface);
      color: var(--color-primary);
      cursor: pointer;
    }

    @media (max-width: 640px) {
      .bang-dieu-khien {
        align-items: stretch;
        flex-direction: column;
      }

      .bo-loc-phai {
        flex-direction: column;
        align-items: stretch;
      }

      .loc-hoc-ky select,
      app-search-input {
        width: 100%;
      }

      .dau-lop {
        align-items: flex-start;
        flex-wrap: wrap;
      }

      .dau-lop app-status-badge {
        margin-left: 60px;
      }

      .chan-lop {
        padding-left: 16px;
      }

      .chan-lop a {
        width: 100%;
        margin-left: 0;
      }
    }
  `,
})
export class DanhSachLopNhapDiem {
  private readonly service = inject(LopHocPhanService);
  private readonly router = inject(Router, { optional: true });
  private readonly route = inject(ActivatedRoute, { optional: true });

  readonly lop = signal<LopHocPhan[]>([]);
  readonly hocKy = signal<TuyChon[]>([]);
  readonly hocKyId = signal<number>(docQuerySo(this.route, 'hoc_ky_id', 0));
  readonly dangTai = signal(true);
  readonly loi = signal('');
  readonly tuKhoa = signal(docQueryString(this.route, 'q'));

  readonly danhSachHocKy = computed<TuyChon[]>(() => {
    const tuApi = this.hocKy();
    if (tuApi.length > 0) return tuApi;
    const map = new Map<number, TuyChon>();
    for (const l of this.lop()) {
      if (l.hoc_ky && !map.has(l.hoc_ky.id)) {
        map.set(l.hoc_ky.id, { id: l.hoc_ky.id, label: l.hoc_ky.ten_hoc_ky });
      }
    }
    return Array.from(map.values());
  });

  readonly lopHienThi = computed(() => {
    const tuKhoa = chuanHoaTimKiem(this.tuKhoa());
    const kyId = this.hocKyId();
    return this.lop().filter((lop) => {
      if (kyId && lop.hoc_ky?.id !== kyId) return false;
      if (!tuKhoa) return true;
      return chuanHoaTimKiem(
        `${lop.ma_lop_hp} ${lop.mon_hoc.ma_mon} ${lop.mon_hoc.ten_mon} ${lop.giang_vien?.ho_ten ?? ''}`,
      ).includes(tuKhoa);
    });
  });

  constructor() {
    this.taiHocKy();
    this.tai();
  }

  private taiHocKy(): void {
    if (typeof this.service.layTuyChon !== 'function') return;
    this.service.layTuyChon('semesters').subscribe({
      next: (rows) => this.hocKy.set(rows),
      error: () => this.hocKy.set([]),
    });
  }

  chonHocKy(id: number): void {
    const kyId = Number(id) || 0;
    if (kyId === this.hocKyId()) return;
    this.hocKyId.set(kyId);
    this.tai();
  }

  doiTuKhoa(value: string): void {
    this.tuKhoa.set(value);
    this.dongBoUrl();
  }

  private dongBoUrl(): void {
    dongBoQueryUrl(this.router, this.route, {
      hoc_ky_id: this.hocKyId() > 0 ? this.hocKyId() : null,
      q: this.tuKhoa().trim(),
    });
  }

  tai(): void {
    this.dangTai.set(true);
    this.loi.set('');
    const kyId = this.hocKyId();
    this.dongBoUrl();
    const boLoc =
      kyId > 0
        ? { page: 1, per_page: 100 as const, hoc_ky_id: kyId }
        : { page: 1, per_page: 100 as const };
    this.service.layDanhSach(boLoc).subscribe({
      next: (response) => {
        this.lop.set(response.data);
        this.dangTai.set(false);
      },
      error: (error: unknown) => {
        this.loi.set(
          error instanceof HttpErrorResponse && typeof error.error?.message === 'string'
            ? error.error.message
            : 'Không tải được các lớp học phần. Kiểm tra kết nối rồi thử lại.',
        );
        this.dangTai.set(false);
      },
    });
  }

  nhanTrangThai(trangThai: LopHocPhan['trang_thai']): string {
    switch (trangThai) {
      case 'OPEN':
        return 'Đang mở';
      case 'CLOSED':
        return 'Đã đóng';
      case 'CANCELLED':
        return 'Đã hủy';
    }
  }
}
