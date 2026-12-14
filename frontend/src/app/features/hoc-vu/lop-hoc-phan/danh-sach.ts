import { Component, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { docQuerySo, docQueryString, dongBoQueryUrl } from '@shared/utils/bo-loc-url';
import { nhanLoaiHocPhan, sacLoaiHocPhan } from '@shared/utils/loai-hoc-phan';
import { Observable, map, of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { LopHocPhan } from '@core/models/dao-tao.model';
import { BoLocLopHocPhan, LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { chuanHoaTimKiem } from '@core/utils/chuan-hoa-tim-kiem';
import { CotBang, DataTable, OTuyChinh, SapXep } from '@shared/ui/data-table';
import { PageHeader } from '@shared/ui/page-header';
import { Pagination } from '@shared/ui/pagination';
import { SearchInput } from '@shared/ui/search-input';
import { StatusBadge } from '@shared/ui/status-badge';
import { AppButton } from '@shared/ui/app-button';
import { AppAlert } from '@shared/ui/app-alert';
import { AppToastService } from '@shared/ui/app-toast.service';
import { ChonTimKiem, LuaChonTimKiem } from '@shared/ui/chon-tim-kiem';
import { DangKyHocPhan, DangKyService } from '@features/hoc-vu/dang-ky/dang-ky.service';

type GiaTriLoc = { hocKy: string; mon: string; giangVien: string; trangThai: string; conCho: boolean };
type LuaChonLoc = { id: number; ten: string; ma?: string; phu?: string };

@Component({
  selector: 'app-lop-hoc-phan-danh-sach',
  standalone: true,
  imports: [
    AppAlert,
    AppButton,
    ChonTimKiem,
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
      [title]="laSinhVien() ? 'Lớp học phần đang mở' : 'Lớp học phần'"
      [description]="laSinhVien() ? 'Tìm lớp còn chỗ và gửi yêu cầu đăng ký học phần.' : 'Theo dõi lớp mở theo môn học, học kỳ, giảng viên và sĩ số.'">
      @if (laAdmin()) {
        <app-button variant="secondary" routerLink="/lop-hoc-phan/mo-theo-chuong-trinh">
          <span class="material-icons">playlist_add</span> Mở theo chương trình
        </app-button>
        <app-button variant="primary" routerLink="/lop-hoc-phan/them"><span class="material-icons">add</span> Mở lớp lẻ</app-button>
      }
      @if (laSinhVien()) {
        <a class="don-cua-toi" routerLink="/dang-ky-cua-toi">
          <span class="material-icons" aria-hidden="true">assignment</span>
          Đăng ký của tôi
        </a>
      }
    </app-page-header>

    @if (thongBao()) { <app-alert [muc]="thongBaoMuc()">{{ thongBao() }}</app-alert> }

    @if (laSinhVien()) {
      <div class="goi-y-sinh-vien">
        <span class="material-icons" aria-hidden="true">info</span>
        Điều kiện về đợt đăng ký, lịch học và sĩ số được xác nhận khi gửi yêu cầu.
      </div>
    }

    <section class="bo-loc" aria-label="Bộ lọc lớp học phần">
      <div class="o-tim">
        <span class="nhan-loc">Tìm nhanh</span>
        <app-search-input placeholder="Tìm mã lớp, môn học, giảng viên…" [value]="tuKhoa()" (valueChange)="timKiem($event)" />
      </div>
      @if (!laSinhVien()) {
        <div class="o-chon">
          <span class="nhan-loc">Học kỳ</span>
          <app-chon-tim-kiem
            id="loc-hoc-ky"
            placeholder="Tìm học kỳ…"
            [nguon]="nguonHocKy"
            [giaTri]="soHoacNull(locTam().hocKy)"
            [nhanDaChon]="nhanHocKy()"
            (giaTriChange)="chonLocTimKiem('hocKy', $event)"
          />
        </div>
        <div class="o-chon">
          <span class="nhan-loc">Môn học</span>
          <app-chon-tim-kiem
            id="loc-mon-hoc"
            placeholder="Tìm mã hoặc tên môn…"
            [nguon]="nguonMonHoc"
            [giaTri]="soHoacNull(locTam().mon)"
            [nhanDaChon]="nhanMon()"
            (giaTriChange)="chonLocTimKiem('mon', $event)"
          />
        </div>
        <div class="o-chon">
          <span class="nhan-loc">Giảng viên</span>
          <app-chon-tim-kiem
            id="loc-giang-vien"
            placeholder="Tìm mã hoặc tên GV…"
            [nguon]="nguonGiangVien"
            [giaTri]="soHoacNull(locTam().giangVien)"
            [nhanDaChon]="nhanGiangVien()"
            (giaTriChange)="chonLocTimKiem('giangVien', $event)"
          />
        </div>
        <label>
          <span>Trạng thái</span>
          <select [value]="locTam().trangThai" (change)="doiLoc('trangThai', $event)">
            <option value="">Tất cả trạng thái</option>
            <option value="OPEN">Đang mở</option>
            <option value="CLOSED">Đã đóng</option>
            <option value="CANCELLED">Đã hủy</option>
          </select>
        </label>
        <label class="check"><input type="checkbox" [checked]="locTam().conCho" (change)="doiConCho($event)" /> Chỉ lớp còn chỗ</label>
        <div class="nut-loc">
          @if (coLoc()) {
            <button type="button" class="xoa-loc" (click)="xoaLoc()">
              <span class="material-icons" aria-hidden="true">filter_alt_off</span>
              Xóa lọc
            </button>
          }
        </div>
      }
    </section>

    <app-data-table [cot]="cot()" [rows]="rows()" [dangTai]="dangTai()" [loi]="loi()" [sortBy]="sapXep().sort_by" [sortDir]="sapXep().sort_dir" [bamDong]="!laSinhVien()" (sapXep)="doiSapXep($event)" (dongDuocBam)="moChiTiet($event)" (thuLai)="tai()" [tieuDeRong]="laSinhVien() ? 'Chưa có lớp nào để đăng ký' : 'Không tìm thấy lớp học phần'" [moTaRong]="coLoc() ? 'Thử thay đổi điều kiện lọc hoặc xóa bộ lọc.' : (laSinhVien() ? 'Hiện chưa có lớp học phần đang mở còn chỗ.' : 'Chưa có lớp học phần nào.')">
      <ng-template appOTuyChinh="mon_hoc" let-row><div class="mon"><strong>{{ row.mon_hoc.ten_mon }}</strong><small>{{ row.mon_hoc.ma_mon }} · {{ row.mon_hoc.so_tin_chi }} tín chỉ @if (row.mon_hoc.loai_hoc_phan && row.mon_hoc.loai_hoc_phan !== 'LY_THUYET') { · {{ nhanLoai(row.mon_hoc.loai_hoc_phan) }} } @if (row.mon_hoc.chi_nhap_diem_tong_ket) { · Chỉ điểm TK }</small>@if (row.mon_hoc.loai_hoc_phan && row.mon_hoc.loai_hoc_phan !== 'LY_THUYET') {<div class="nhan-loai-wrap"><app-status-badge [mau]="sacLoai(row.mon_hoc.loai_hoc_phan)" [label]="nhanLoai(row.mon_hoc.loai_hoc_phan)" /></div>}</div></ng-template>
      <ng-template appOTuyChinh="hoc_ky" let-row><div class="phu"><strong>{{ row.hoc_ky.ten_hoc_ky }}</strong><small>{{ row.hoc_ky.nam_hoc }}</small></div></ng-template>
      <ng-template appOTuyChinh="giang_vien" let-row><div class="phu">@if (row.giang_vien) {<strong>{{ row.giang_vien.ho_ten }}</strong><small>{{ row.giang_vien.ma_gv }}</small>} @else {<span>Chưa phân công</span>}</div></ng-template>
      <ng-template appOTuyChinh="si_so" let-row><div class="si-so"><strong>{{ row.si_so_hien_tai }}/{{ row.si_so_toi_da }}</strong><span><i [style.width.%]="phanTram(row)"></i></span></div></ng-template>
      <ng-template appOTuyChinh="trang_thai" let-row><app-status-badge [value]="row.trang_thai" [label]="nhanTrangThai(row.trang_thai)" /></ng-template>
      @if (laSinhVien()) {
        <ng-template appOTuyChinh="thao_tac" let-row>
          <app-button
            size="sm"
            [variant]="daDangKy(row.id) ? 'secondary' : 'primary'"
            [disabled]="daDangKy(row.id) || dangKyId() !== null || row.si_so_hien_tai >= row.si_so_toi_da"
            (click)="dangKy(row, $event)"
          >
            {{ dangKyId() === row.id ? 'Đang đăng ký…' : (daDangKy(row.id) ? 'Đã đăng ký' : 'Đăng ký') }}
          </app-button>
        </ng-template>
      }
    </app-data-table>
    @if (meta(); as m) { <app-pagination [currentPage]="m.current_page" [perPage]="m.per_page" [total]="m.total" [lastPage]="m.last_page" (pageChange)="doiTrang($event)" (perPageChange)="doiCoTrang($event)" /> }
  `,
  styles: `
    :host{display:block}
    .don-cua-toi{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1.5px solid var(--color-border);border-radius:var(--radius);background:var(--color-surface);color:var(--color-ink);font-size:var(--text-small);font-weight:600;text-decoration:none;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
    .don-cua-toi:hover{background:var(--color-primary-soft);border-color:var(--color-primary);color:var(--color-primary)}
    .don-cua-toi .material-icons{font-size:18px}
    .goi-y-sinh-vien{display:flex;align-items:flex-start;gap:8px;padding:11px 13px;border:1px solid var(--color-info-soft);border-radius:var(--radius);background:var(--color-info-soft);color:var(--color-on-info-soft);font-size:var(--text-small);line-height:1.5;margin-bottom:12px}
    .goi-y-sinh-vien .material-icons{font-size:18px}
    .bo-loc{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));align-items:end;gap:12px;margin-bottom:16px;padding:16px;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-lg);box-shadow:var(--shadow-sm)}
    .o-tim,.o-chon,.bo-loc label{display:grid;gap:5px;color:var(--color-ink-muted);font-size:var(--text-caption);font-weight:600;min-width:0}
    .o-tim{grid-column:span 2}
    .bo-loc app-search-input,.bo-loc app-chon-tim-kiem{width:100%;min-width:0}
    .nhan-loc{font-size:var(--text-caption);font-weight:600;color:var(--color-ink-muted)}
    .bo-loc select{width:100%;min-width:0;min-height:42px;padding:9px 10px;border:1.5px solid var(--color-border);border-radius:var(--radius);background:var(--color-surface);color:var(--color-ink);font:400 var(--text-small) var(--font-body)}
    .bo-loc .check{display:flex;align-items:center;gap:8px;padding:10px 2px;color:var(--color-ink);font-size:var(--text-small)}
    .check input{width:16px;height:16px;accent-color:var(--color-primary)}
    .nut-loc{display:flex;align-items:center;gap:8px;justify-content:flex-end}
    .mon,.phu{display:grid;gap:3px;min-width:150px}
    .mon strong,.phu strong{font-size:var(--text-small);font-weight:600}
    .mon small,.phu small{color:var(--color-ink-muted);font-size:var(--text-caption)}
    .si-so{display:grid;gap:6px;min-width:76px;font-variant-numeric:tabular-nums}
    .si-so span{height:5px;overflow:hidden;border-radius:99px;background:var(--color-border-soft)}
    .si-so i{display:block;height:100%;border-radius:inherit;background:var(--color-primary)}
    @media(max-width:720px){.bo-loc{grid-template-columns:1fr;padding:12px}.o-tim{grid-column:auto}.nut-loc{justify-content:flex-end}}
  `,
})
export class LopHocPhanDanhSach {
  private readonly service = inject(LopHocPhanService);
  private readonly dangKyService = inject(DangKyService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute, { optional: true });
  private readonly toast = inject(AppToastService);
  readonly laAdmin = computed(() => this.auth.nguoiDung()?.vai_tro === 'ADMIN');
  readonly laSinhVien = computed(() => this.auth.nguoiDung()?.vai_tro === 'SINH_VIEN');
  readonly dangKyHoatDong = signal<DangKyHocPhan[]>([]);
  readonly dangKyId = signal<number | null>(null);
  readonly thongBao = signal<string | null>(null);
  readonly thongBaoMuc = signal<'success' | 'danger'>('success');
  readonly rows = signal<LopHocPhan[]>([]);
  readonly meta = signal<any>(null);
  readonly dangTai = signal(true);
  readonly loi = signal<string | null>(null);
  readonly tuKhoa = signal(docQueryString(this.route, 'q'));
  private readonly locBanDau: GiaTriLoc = {
    hocKy: docQueryString(this.route, 'hoc_ky_id'),
    mon: docQueryString(this.route, 'mon_hoc_id'),
    giangVien: docQueryString(this.route, 'giang_vien_id'),
    trangThai: docQueryString(this.route, 'trang_thai'),
    conCho: docQueryString(this.route, 'con_cho') === 'true',
  };
  readonly locTam = signal<GiaTriLoc>({ ...this.locBanDau });
  readonly loc = signal<GiaTriLoc>({ ...this.locBanDau });
  readonly sapXep = signal<SapXep>({
    sort_by: docQueryString(this.route, 'sort_by', 'ma_lop_hp'),
    sort_dir: docQueryString(this.route, 'sort_dir', 'asc') === 'desc' ? 'desc' : 'asc',
  });
  private trang = docQuerySo(this.route, 'page', 1);
  private coTrang = docQuerySo(this.route, 'per_page', 10, [10, 25, 50, 100]);
  readonly hocKy = signal<LuaChonLoc[]>([]);
  readonly monHoc = signal<LuaChonLoc[]>([]);
  readonly giangVien = signal<LuaChonLoc[]>([]);

  readonly nhanHocKy = computed(() => {
    const id = this.so(this.locTam().hocKy);
    return id ? (this.hocKy().find((x) => x.id === id)?.ten ?? '') : '';
  });
  readonly nhanMon = computed(() => {
    const id = this.so(this.locTam().mon);
    return id ? (this.monHoc().find((x) => x.id === id)?.ten ?? '') : '';
  });
  readonly nhanGiangVien = computed(() => {
    const id = this.so(this.locTam().giangVien);
    return id ? (this.giangVien().find((x) => x.id === id)?.ten ?? '') : '';
  });

  readonly nguonHocKy = (tuKhoa: string): Observable<LuaChonTimKiem[]> => {
    const kim = chuanHoaTimKiem(tuKhoa);
    const ds = this.hocKy().map((item) => ({
      id: item.id,
      label: item.ten,
      ma: item.ma ?? null,
      phu: item.phu ?? null,
    }));
    return of(
      kim
        ? ds.filter((m) => chuanHoaTimKiem(`${m.ma ?? ''} ${m.label} ${m.phu ?? ''}`).includes(kim))
        : ds,
    );
  };

  readonly nguonMonHoc = (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
    this.service.timMonHoc(tuKhoa, 30).pipe(
      map((ds) =>
        ds.map((m) => ({
          id: m.id,
          label: m.ten_mon,
          ma: m.ma_mon,
          phu: `${m.so_tin_chi} TC`,
        })),
      ),
    );

  readonly nguonGiangVien = (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
    this.service.timGiangVien(tuKhoa, 30).pipe(
      map((ds) =>
        ds.map((g) => ({
          id: g.id,
          label: g.ho_ten,
          ma: g.ma_gv,
          phu: null,
        })),
      ),
    );

  readonly cot = computed<CotBang<LopHocPhan>[]>(() => [
    { khoa: 'ma_lop_hp', nhan: 'Mã lớp', sap_xep: true, rong: '180px' },
    { khoa: 'mon_hoc', nhan: 'Môn học', rong: '220px' },
    { khoa: 'hoc_ky', nhan: 'Học kỳ', rong: '180px' },
    { khoa: 'giang_vien', nhan: 'Giảng viên', rong: '180px' },
    { khoa: 'si_so', nhan: 'Sĩ số', can_phai: true, rong: '105px' },
    { khoa: 'trang_thai', nhan: 'Trạng thái', rong: '135px' },
    ...(this.laSinhVien() ? [{ khoa: 'thao_tac', nhan: 'Thao tác', rong: '140px' }] : []),
  ]);

  readonly coLoc = computed(() => {
    const f = this.loc();
    return !!(this.tuKhoa() || f.hocKy || f.mon || f.giangVien || f.trangThai || f.conCho);
  });

  constructor() {
    this.tai();
    this.taiTuyChon();
    if (this.laSinhVien()) this.taiDangKy();
  }

  timKiem(value: string) {
    this.tuKhoa.set(value);
    this.trang = 1;
    this.tai();
  }

  chonLocTimKiem(key: 'hocKy' | 'mon' | 'giangVien', id: number | null) {
    this.locTam.update((f) => ({ ...f, [key]: id ? String(id) : '' }));
    this.apDungLoc();
  }

  doiLoc(key: keyof GiaTriLoc, event: Event) {
    this.locTam.update((f) => ({ ...f, [key]: (event.target as HTMLSelectElement).value }));
    this.apDungLoc();
  }

  doiConCho(event: Event) {
    this.locTam.update((f) => ({ ...f, conCho: (event.target as HTMLInputElement).checked }));
    this.apDungLoc();
  }

  apDungLoc() {
    this.loc.set(this.locTam());
    this.trang = 1;
    this.tai();
  }

  xoaLoc() {
    const rong = { hocKy: '', mon: '', giangVien: '', trangThai: '', conCho: false };
    this.tuKhoa.set('');
    this.locTam.set(rong);
    this.loc.set(rong);
    this.trang = 1;
    this.tai();
  }

  doiSapXep(sort: SapXep) {
    this.sapXep.set(sort);
    this.trang = 1;
    this.tai();
  }

  doiTrang(page: number) {
    this.trang = page;
    this.tai();
  }

  doiCoTrang(perPage: number) {
    this.coTrang = perPage;
    this.trang = 1;
    this.tai();
  }

  tai() {
    this.dangTai.set(true);
    this.loi.set(null);
    const f = this.loc();
    const s = this.sapXep();
    const p: BoLocLopHocPhan = {
      page: this.trang,
      per_page: this.coTrang as 10 | 25 | 50 | 100,
      q: this.tuKhoa() || undefined,
      sort_by: s.sort_by,
      sort_dir: s.sort_dir,
      hoc_ky_id: this.laSinhVien() ? undefined : this.so(f.hocKy),
      mon_hoc_id: this.laSinhVien() ? undefined : this.so(f.mon),
      giang_vien_id: this.laSinhVien() ? undefined : this.so(f.giangVien),
      trang_thai: this.laSinhVien() ? 'OPEN' : ((f.trangThai || undefined) as any),
      con_cho: this.laSinhVien() ? true : f.conCho || undefined,
    };
    dongBoQueryUrl(this.router, this.route, {
      page: this.trang,
      per_page: this.coTrang,
      q: this.tuKhoa(),
      sort_by: s.sort_by === 'ma_lop_hp' ? null : s.sort_by,
      sort_dir: s.sort_dir === 'asc' ? null : s.sort_dir,
      hoc_ky_id: this.laSinhVien() ? null : f.hocKy,
      mon_hoc_id: this.laSinhVien() ? null : f.mon,
      giang_vien_id: this.laSinhVien() ? null : f.giangVien,
      trang_thai: this.laSinhVien() ? null : f.trangThai,
      con_cho: this.laSinhVien() ? null : f.conCho ? 'true' : null,
    });
    this.service.layDanhSach(p).subscribe({
      next: (r) => {
        this.rows.set(r.data);
        this.meta.set(r.meta);
        this.dangTai.set(false);
      },
      error: () => {
        this.loi.set('Không tải được danh sách lớp học phần. Vui lòng thử lại.');
        this.dangTai.set(false);
      },
    });
  }

  moChiTiet(row: LopHocPhan) {
    this.router.navigate(['/lop-hoc-phan', row.id]);
  }

  phanTram(row: LopHocPhan) {
    return Math.min(100, Math.round((row.si_so_hien_tai / row.si_so_toi_da) * 100));
  }

  nhanTrangThai(s: LopHocPhan['trang_thai']) {
    return s === 'OPEN' ? 'Đang mở' : s === 'CLOSED' ? 'Đã đóng' : 'Đã hủy';
  }

  nhanLoai = nhanLoaiHocPhan;
  sacLoai = sacLoaiHocPhan;

  daDangKy(sectionId: number) {
    return this.dangKyHoatDong().some(
      (row) => row.lop_hoc_phan.id === sectionId && row.trang_thai === 'ACTIVE',
    );
  }

  soHoacNull(value: string): number | null {
    return value ? Number(value) : null;
  }

  dangKy(row: LopHocPhan, event: Event) {
    event.stopPropagation();
    if (!this.laSinhVien() || this.daDangKy(row.id) || this.dangKyId() !== null) return;
    this.dangKyId.set(row.id);
    this.thongBao.set(null);
    this.dangKyService.dangKyCuaToi(row.id).subscribe({
      next: () => {
        const msg = `Đã đăng ký lớp ${row.ma_lop_hp}.`;
        this.thongBaoMuc.set('success');
        this.thongBao.set(msg);
        this.toast.hien(msg, 'success');
        this.dangKyId.set(null);
        this.tai();
        this.taiDangKy();
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không thể đăng ký lớp học phần.';
        this.thongBaoMuc.set('danger');
        this.thongBao.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangKyId.set(null);
      },
    });
  }

  private taiDangKy() {
    this.dangKyService.layCuaToi({ per_page: 100 }).subscribe({
      next: (r) => this.dangKyHoatDong.set(r.data),
      error: () => {
        const msg = 'Không tải được đăng ký hiện tại của bạn.';
        this.thongBaoMuc.set('danger');
        this.thongBao.set(msg);
        this.toast.hien(msg, 'danger');
      },
    });
  }

  private so(value: string) {
    return value ? Number(value) : undefined;
  }

  private taiTuyChon() {
    this.service.layTuyChon('semesters').subscribe({
      next: (rows) =>
        this.hocKy.set(
          rows.map((r: any) => ({
            id: r.id,
            ten: r.label,
            ma: r.ma_hoc_ky,
            phu: r.nam_hoc,
          })),
        ),
    });
    this.service.layTuyChon('subjects').subscribe({
      next: (rows) => this.monHoc.set(rows.map((r) => ({ id: r.id, ten: r.label }))),
    });
    this.service.layTuyChon('teachers').subscribe({
      next: (rows) => this.giangVien.set(rows.map((r) => ({ id: r.id, ten: r.label }))),
    });
  }
}
