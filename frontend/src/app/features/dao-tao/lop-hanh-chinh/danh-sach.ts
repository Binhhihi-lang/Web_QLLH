import { HttpErrorResponse } from '@angular/common/http';
import { Component, DestroyRef, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { docQuerySo, docQueryString, dongBoQueryUrl } from '@shared/utils/bo-loc-url';
import { AuthService } from '@core/auth/auth.service';
import { LopHanhChinh, ThamSoDanhSach, TuyChonKhoa, TuyChonNganh } from '@core/models/dao-tao.model';
import { KhoaNganhService } from '@core/services/khoa-nganh.service';
import { PageMeta } from '@core/mock/mock-response';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { CotBang, DataTable, OTuyChinh, SapXep } from '@shared/ui/data-table';
import { ConfirmDialog } from '@shared/ui/confirm-dialog';
import { PageHeader } from '@shared/ui/page-header';
import { Pagination } from '@shared/ui/pagination';
import { SearchInput } from '@shared/ui/search-input';
import { StatusBadge } from '@shared/ui/status-badge';
import { LopHanhChinhService } from './lop-hanh-chinh.service';

@Component({
  selector: 'app-lop-hanh-chinh-danh-sach',
  standalone: true,
  imports: [
    AppButton,
    ConfirmDialog,
    DataTable,
    OTuyChinh,
    PageHeader,
    Pagination,
    RouterLink,
    SearchInput,
    StatusBadge,
  ],
  template: `
    <app-page-header
      title="Lớp hành chính"
      description="Theo dõi các lớp theo khóa học và ngành đào tạo."
    >
      @if (laAdmin()) {
        <app-button routerLink="/lop-hanh-chinh/them">
          <span class="material-icons" aria-hidden="true">add</span>
          Tạo lớp
        </app-button>
      }
    </app-page-header>

    <section class="bang-dieu-khien" aria-label="Tìm kiếm và lọc lớp hành chính">
      <div class="dau-bang">
        <div>
          <h2>Danh sách lớp</h2>
          @if (meta(); as m) {
            <p>{{ m.total }} lớp · {{ tongSiSo() }} sinh viên trong trang hiện tại</p>
          } @else {
            <p>Tìm theo mã hoặc tên lớp, sau đó thu hẹp theo khóa học và ngành.</p>
          }
        </div>
        <div class="chi-bao">
          <span class="material-icons" aria-hidden="true">groups</span>
          <span>{{ meta()?.total ?? '—' }} lớp</span>
        </div>
      </div>

      <div class="thanh-loc">
        <app-search-input
          placeholder="Tìm mã lớp hoặc tên lớp…"
          [value]="tuKhoa()"
          (valueChange)="doiTuKhoa($event)"
        />

        <label class="loc">
          <span>Khóa học</span>
          <input
            type="search"
            name="khoa_hoc"
            placeholder="Ví dụ: K65"
            [value]="locKhoa()"
            (input)="doiLocKhoa($event)"
          />
        </label>

        <label class="loc">
          <span>Khoa</span>
          <select id="loc-khoa-lhc" [value]="locKhoaId()" (change)="doiLocKhoaDonVi($event)">
            <option value="">Tất cả khoa</option>
            @for (k of dsKhoa(); track k.id) {
              <option [value]="k.id" [selected]="locKhoaId() === k.id.toString()">{{ k.label }}</option>
            }
          </select>
        </label>

        <label class="loc">
          <span>Ngành</span>
          <select [value]="locNganhId()" (change)="doiLocNganh($event)">
            <option value="">Tất cả ngành</option>
            @for (n of dsNganhHienThi(); track n.id) {
              <option [value]="n.id" [selected]="locNganhId() === n.id.toString()">{{ n.label }}</option>
            }
          </select>
        </label>

        <label class="loc loc-trang-thai">
          <span>Trạng thái</span>
          <select [value]="locTrangThai()" (change)="doiTrangThai($event)">
            <option value="">Tất cả</option>
            <option value="true">Đang hoạt động</option>
            <option value="false">Đã khóa</option>
          </select>
        </label>

        <div class="cum-nut">
          @if (coLoc()) {
            <button type="button" class="xoa-loc" (click)="xoaLoc()">
              <span class="material-icons" aria-hidden="true">filter_alt_off</span>
              Xóa bộ lọc
            </button>
          }
        </div>
      </div>
    </section>

    <app-data-table
      [cot]="cot()"
      [rows]="rows()"
      [dangTai]="dangTai()"
      [loi]="loi()"
      [sortBy]="sapXepHienTai().sort_by"
      [sortDir]="sapXepHienTai().sort_dir"
      [bamDong]="laAdmin()"
      tieuDeRong="Chưa có lớp hành chính phù hợp"
      [moTaRong]="
        coLoc()
          ? 'Thử thay đổi từ khóa hoặc bộ lọc để tìm lớp cần xem.'
          : 'Danh sách sẽ hiển thị các lớp hành chính đã được tạo.'
      "
      (sapXep)="doiSapXep($event)"
      (dongDuocBam)="moChiTiet($event)"
      (thuLai)="tai()"
    >
      <ng-template appOTuyChinh="ma_lop" let-row>
        @if (laAdmin()) {
          <a class="link-lop" [routerLink]="['/lop-hanh-chinh', row.id]">{{ row.ma_lop }}</a>
        } @else {
          <span>{{ row.ma_lop }}</span>
        }
      </ng-template>
      <ng-template appOTuyChinh="khoa_hoc" let-row>
        @if (row.khoa_hoc) {
          <span class="nhan-khoa">{{ row.khoa_hoc }}</span>
        } @else {
          <span class="khong-co-du-lieu">Chưa phân khóa</span>
        }
      </ng-template>
      <ng-template appOTuyChinh="nganh" let-row>
        @if (row.nganh) {
          <span class="ma-nganh" [title]="row.nganh.ten_nganh">{{ row.nganh.ten_nganh }}</span>
        } @else {
          <span class="khong-co-du-lieu">—</span>
        }
      </ng-template>
      <ng-template appOTuyChinh="si_so" let-row>
        <span class="si-so tabular">{{ row.si_so }}</span>
      </ng-template>
      <ng-template appOTuyChinh="trang_thai" let-row>
        <app-status-badge
          [value]="row.trang_thai ? 'ACTIVE' : 'INACTIVE'"
          [label]="row.trang_thai ? 'Đang hoạt động' : 'Đã khóa'"
        />
      </ng-template>
      <ng-template appOTuyChinh="thao_tac" let-row>
        <div class="nhom-thao-tac">
          <a
            class="nut-sua"
            [routerLink]="['/lop-hanh-chinh', row.id, 'sua']"
            [attr.aria-label]="'Sửa lớp ' + row.ma_lop"
          >
            <span class="material-icons" aria-hidden="true">edit</span>
            Sửa
          </a>
          <button
            type="button"
            class="nut-sua nut-xoa"
            [disabled]="dangXoa()"
            [attr.aria-label]="'Xóa lớp ' + row.ma_lop"
            (click)="hoiXoa(row)"
          >
            <span class="material-icons" aria-hidden="true">delete</span>
            Xóa
          </button>
        </div>
      </ng-template>
    </app-data-table>

    @if (meta(); as m) {
      <app-pagination
        [currentPage]="m.current_page"
        [perPage]="m.per_page"
        [total]="m.total"
        [lastPage]="m.last_page"
        (pageChange)="doiTrang($event)"
        (perPageChange)="doiCoTrang($event)"
      />
    }

    @if (lopChoXoa(); as lop) {
      <app-confirm-dialog
        tieuDe="Xóa lớp hành chính"
        [moTa]="'Lớp ' + lop.ten_lop + ' (' + lop.ma_lop + ') sẽ bị xóa mềm. Không thể xóa lớp còn sinh viên chưa xóa.'"
        [dangXuLy]="dangXoa()"
        [lyDoChan]="lyDoChanXoa()"
        (dongY)="xacNhanXoa()"
        (huy)="lopChoXoa.set(null)"
      />
    }
  `,
  styles: `
    .bang-dieu-khien {
      margin-bottom: 14px;
      padding: 18px;
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
    }

    .dau-bang {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 16px;
    }

    .dau-bang h2 {
      font-size: var(--text-h3);
      font-weight: 650;
      color: var(--color-ink);
    }

    .dau-bang p {
      margin: 5px 0 0;
      color: var(--color-ink-muted);
      font-size: var(--text-small);
    }

    .chi-bao {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 7px 11px;
      border: 1px solid var(--color-primary-soft);
      border-radius: 999px;
      background: var(--color-primary-soft);
      color: var(--color-on-primary-soft);
      font-size: var(--text-small);
      font-weight: 650;
      white-space: nowrap;
    }

    .chi-bao .material-icons {
      font-size: 18px;
    }

    .thanh-loc {
      display: grid;
      grid-template-columns: minmax(220px, 1.5fr) minmax(130px, 0.9fr) minmax(200px, 1.2fr) minmax(150px, 0.9fr) auto;
      align-items: end;
      gap: 10px;
    }

    app-search-input {
      min-width: 0;
      width: 100%;
    }

    .loc {
      display: flex;
      min-width: 0;
      flex-direction: column;
      gap: 5px;
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
      font-weight: 650;
    }

    .loc input,
    .loc select {
      width: 100%;
      min-width: 0;
      min-height: 38px;
      padding: 8px 10px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font: 400 var(--text-small) var(--font-body);
      text-overflow: ellipsis;
    }

    .loc input:focus,
    .loc select:focus {
      outline: none;
      border-color: var(--color-primary);
      box-shadow: 0 0 0 3px var(--color-primary-soft);
    }

    .cum-nut {
      display: flex;
      align-items: center;
      gap: 5px;
      margin-left: auto;
    }

    .nut-ic {
      margin-right: 3px;
      font-size: 17px;
      vertical-align: middle;
    }

    .nhan-khoa,
    .ma-nganh {
      display: inline-flex;
      align-items: center;
      min-height: 25px;
      padding: 3px 9px;
      border-radius: 999px;
      background: var(--color-surface-alt);
      color: var(--color-ink);
      font-size: var(--text-caption);
      font-weight: 650;
    }

    .ma-nganh {
      display: inline-block;
      max-width: 240px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      line-height: 1.35;
      color: var(--color-on-primary-soft);
      background: var(--color-primary-soft);
    }

    .khong-co-du-lieu {
      color: var(--color-ink-subtle);
      font-size: var(--text-caption);
    }

    .si-so {
      display: inline-block;
      min-width: 34px;
      text-align: right;
      font-weight: 650;
      color: var(--color-ink);
    }

    .link-lop {
      color: var(--color-primary);
      font-weight: 650;
      text-decoration: none;
    }

    .link-lop:hover {
      text-decoration: underline;
      text-underline-offset: 3px;
    }

    .link-lop:focus-visible {
      border-radius: 3px;
      outline: 2px solid var(--color-primary);
      outline-offset: 3px;
    }

    .nhom-thao-tac {
      display: flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
    }

    .nut-sua:disabled,
    .nut-xoa:disabled {
      cursor: wait;
      opacity: 0.6;
    }

    @media (max-width: 1080px) {
      .thanh-loc {
        grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
      }

      app-search-input {
        grid-column: 1 / -1;
      }

      .cum-nut {
        margin-left: 0;
        justify-content: flex-end;
      }
    }

    @media (max-width: 700px) {
      .bang-dieu-khien {
        padding: 14px;
      }

      .dau-bang {
        align-items: flex-start;
        flex-wrap: wrap;
      }

      .thanh-loc {
        grid-template-columns: 1fr;
      }

      .cum-nut {
        width: 100%;
        justify-content: flex-start;
      }
    }
  `,
})
export class LopHanhChinhDanhSach {
  private readonly service = inject(LopHanhChinhService);
  private readonly khoaNganh = inject(KhoaNganhService, { optional: true });
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute, { optional: true });
  private readonly toast = inject(AppToastService);
  private readonly destroyRef = inject(DestroyRef);
  private khoaTimer: ReturnType<typeof setTimeout> | null = null;

  readonly dangTai = signal(true);
  readonly loi = signal<string | null>(null);
  readonly rows = signal<LopHanhChinh[]>([]);
  readonly meta = signal<PageMeta | null>(null);
  readonly lopChoXoa = signal<LopHanhChinh | null>(null);
  readonly dangXoa = signal(false);
  readonly lyDoChanXoa = signal('');
  readonly laAdmin = computed(() => this.auth.coQuyen('students.manage'));
  readonly tuKhoa = signal(docQueryString(this.route, 'q'));
  readonly locKhoa = signal(docQueryString(this.route, 'khoa_hoc'));
  readonly locKhoaId = signal(docQueryString(this.route, 'khoa_id'));
  readonly dsKhoa = signal<TuyChonKhoa[]>([]);
  readonly locNganhId = signal(docQueryString(this.route, 'nganh_id'));
  readonly dsNganh = signal<TuyChonNganh[]>([]);
  readonly dsNganhHienThi = computed(() => {
    const khoaId = this.locKhoaId() ? Number(this.locKhoaId()) : null;
    if (khoaId === null) return this.dsNganh();
    return this.dsNganh().filter((n) => n.khoa_id === khoaId);
  });
  readonly locTrangThai = signal(docQueryString(this.route, 'trang_thai'));
  readonly sapXepHienTai = signal<SapXep>({
    sort_by: docQueryString(this.route, 'sort_by', 'ma_lop'),
    sort_dir: docQueryString(this.route, 'sort_dir', 'asc') === 'desc' ? 'desc' : 'asc',
  });

  private readonly boLoc = signal({
    tuKhoa: docQueryString(this.route, 'q'),
    khoa: docQueryString(this.route, 'khoa_hoc'),
    khoaId: docQueryString(this.route, 'khoa_id'),
    nganhId: docQueryString(this.route, 'nganh_id'),
    trangThai: docQueryString(this.route, 'trang_thai'),
  });
  private trang = docQuerySo(this.route, 'page', 1);
  private coTrang: 10 | 25 | 50 | 100 = docQuerySo(this.route, 'per_page', 10, [10, 25, 50, 100]) as 10 | 25 | 50 | 100;

  readonly cot = computed<CotBang<LopHanhChinh>[]>(() => [
    { khoa: 'ma_lop', nhan: 'Mã lớp', sap_xep: true, rong: '120px' },
    { khoa: 'ten_lop', nhan: 'Tên lớp', sap_xep: true, rong: '210px' },
    { khoa: 'khoa_hoc', nhan: 'Khóa học', rong: '105px' },
    { khoa: 'nganh', nhan: 'Ngành', rong: '245px' },
    {
      khoa: 'si_so',
      nhan: 'Sĩ số',
      sap_xep: true,
      can_phai: true,
      rong: '85px',
      hienThi: (row) => row.si_so.toLocaleString('vi-VN'),
    },
    { khoa: 'trang_thai', nhan: 'Trạng thái', rong: '145px' },
    ...(this.laAdmin() ? [{ khoa: 'thao_tac', nhan: 'Thao tác', rong: '160px' }] : []),
  ]);

  readonly coLoc = computed(() => {
    const filter = this.boLoc();
    return Boolean(filter.tuKhoa || filter.khoa || filter.khoaId || filter.nganhId || filter.trangThai);
  });
  readonly tongSiSo = computed(() => this.rows().reduce((total, row) => total + row.si_so, 0));

  constructor() {
    this.destroyRef.onDestroy(() => {
      if (this.khoaTimer) clearTimeout(this.khoaTimer);
    });
    if (this.khoaNganh && typeof this.khoaNganh.layTuyChonKhoa === 'function') {
      this.khoaNganh.layTuyChonKhoa().subscribe({
        next: (ds) => this.dsKhoa.set(ds),
        error: () => this.dsKhoa.set([]),
      });
    }
    this.service.layTuyChonNganh().subscribe({
      next: (ds) => this.dsNganh.set(ds),
      error: () => this.dsNganh.set([]),
    });
    this.tai();
  }

  moChiTiet(lop: LopHanhChinh): void {
    if (!this.laAdmin()) return;
    void this.router.navigate(['/lop-hanh-chinh', lop.id]);
  }

  tai(): void {
    this.dangTai.set(true);
    this.loi.set(null);
    const sort = this.sapXepHienTai();
    const filter = this.boLoc();
    const thamSo: ThamSoDanhSach & { khoa_hoc?: string; khoa_id?: number; nganh_id?: number; trang_thai?: boolean } = {
      page: this.trang,
      per_page: this.coTrang,
      q: filter.tuKhoa || undefined,
      sort_by: sort.sort_by,
      sort_dir: sort.sort_dir,
      khoa_hoc: filter.khoa || undefined,
      khoa_id: filter.khoaId === '' ? undefined : Number(filter.khoaId),
      nganh_id: filter.nganhId === '' ? undefined : Number(filter.nganhId),
      trang_thai:
        filter.trangThai === '' ? undefined : filter.trangThai === 'true',
    };
    dongBoQueryUrl(this.router, this.route, {
      page: this.trang,
      per_page: this.coTrang,
      q: filter.tuKhoa,
      khoa_hoc: filter.khoa,
      khoa_id: filter.khoaId,
      nganh_id: filter.nganhId,
      trang_thai: filter.trangThai,
      sort_by: sort.sort_by === 'ma_lop' ? null : sort.sort_by,
      sort_dir: sort.sort_dir === 'asc' ? null : sort.sort_dir,
    });

    this.service.layDanhSach(thamSo).subscribe({
      next: (response) => {
        this.rows.set(response.data);
        this.meta.set(response.meta);
        this.dangTai.set(false);
      },
      error: (error: HttpErrorResponse) => {
        this.loi.set(
          error.error?.message ??
            'Không tải được danh sách lớp hành chính. Kiểm tra kết nối rồi thử lại.',
        );
        this.dangTai.set(false);
      },
    });
  }

  doiTuKhoa(value: string): void {
    this.tuKhoa.set(value);
    this.boLoc.update((filter) => ({ ...filter, tuKhoa: value }));
    this.trang = 1;
    this.tai();
  }

  doiLocKhoa(event: Event): void {
    this.locKhoa.set((event.target as HTMLInputElement).value);
    if (this.khoaTimer) clearTimeout(this.khoaTimer);
    this.khoaTimer = setTimeout(() => this.apDungLoc(), 300);
  }

  doiLocKhoaDonVi(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    this.locKhoaId.set(value);
    if (value) {
      const khoaId = Number(value);
      const nganhHienTai = this.dsNganh().find((n) => n.id.toString() === this.locNganhId());
      if (nganhHienTai && nganhHienTai.khoa_id !== khoaId) {
        this.locNganhId.set('');
      }
    }
    this.apDungLoc();
  }

  doiLocNganh(event: Event): void {
    this.locNganhId.set((event.target as HTMLSelectElement).value);
    this.apDungLoc();
  }

  doiTrangThai(event: Event): void {
    this.locTrangThai.set((event.target as HTMLSelectElement).value);
    this.apDungLoc();
  }

  apDungLoc(): void {
    this.boLoc.update((filter) => ({
      ...filter,
      khoa: this.locKhoa().trim(),
      khoaId: this.locKhoaId(),
      nganhId: this.locNganhId(),
      trangThai: this.locTrangThai(),
    }));
    this.trang = 1;
    this.tai();
  }

  xoaLoc(): void {
    this.tuKhoa.set('');
    this.locKhoa.set('');
    this.locKhoaId.set('');
    this.locNganhId.set('');
    this.locTrangThai.set('');
    this.boLoc.set({ tuKhoa: '', khoa: '', khoaId: '', nganhId: '', trangThai: '' });
    this.trang = 1;
    this.tai();
  }

  hoiXoa(lop: LopHanhChinh): void {
    this.lyDoChanXoa.set('');
    this.lopChoXoa.set(lop);
  }

  xacNhanXoa(): void {
    const lop = this.lopChoXoa();
    if (!lop || this.dangXoa()) return;

    this.dangXoa.set(true);
    this.service.xoa(lop.id).subscribe({
      next: () => {
        this.dangXoa.set(false);
        this.lopChoXoa.set(null);
        if (this.rows().length === 1 && this.trang > 1) this.trang -= 1;
        this.toast.hien(`Đã xóa lớp hành chính ${lop.ma_lop}.`, 'success');
        this.tai();
      },
      error: (error: HttpErrorResponse) => {
        this.dangXoa.set(false);
        const msg = error.error?.message ?? 'Không xóa được lớp. Kiểm tra kết nối rồi thử lại.';
        this.lyDoChanXoa.set(msg);
        this.toast.hien(msg, 'danger');
      },
    });
  }

  doiSapXep(sort: SapXep): void {
    this.sapXepHienTai.set(sort);
    this.trang = 1;
    this.tai();
  }

  doiTrang(page: number): void {
    this.trang = page;
    this.tai();
  }

  doiCoTrang(perPage: number): void {
    if (![10, 25, 50, 100].includes(perPage)) return;
    this.coTrang = perPage as 10 | 25 | 50 | 100;
    this.trang = 1;
    this.tai();
  }
}
