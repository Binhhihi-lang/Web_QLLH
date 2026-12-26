import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { Observable, concatMap, from, last, map } from 'rxjs';
import {
  LopHocPhanInput,
  LopHocPhanService,
  TuyChon,
} from '@core/services/lop-hoc-phan.service';
import { BuoiHocService } from '@core/services/buoi-hoc.service';
import { TrangThaiLopHocPhan } from '@core/models/dao-tao.model';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { ChonTimKiem, LuaChonTimKiem } from '@shared/ui/chon-tim-kiem';
import { DateInput } from '@shared/ui/date-input';
import { PageHeader } from '@shared/ui/page-header';

interface DongLichNhap {
  thu: number;
  tiet_bat_dau: number;
  tiet_ket_thuc: number;
  phong_hoc_id: number;
}

@Component({
  selector: 'app-lop-hoc-phan-form',
  standalone: true,
  imports: [FormsModule, RouterLink, AppAlert, AppButton, ChonTimKiem, DateInput, PageHeader],
  template: `
    <app-page-header
      [title]="laSua() ? 'Sửa lớp học phần' : 'Mở lớp lẻ (nguyện vọng)'"
      [description]="laSua() ? 'Cập nhật môn học, học kỳ, giảng viên, sĩ số và trạng thái lớp.' : 'Dành cho lớp học lại, học vượt, cải thiện hoặc lớp nguyện vọng phát sinh ngoài chương trình khung.'"
    />
    @if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    }
    @if (!laSua()) {
      <div class="hop-huong-dan-lop-le">
        <span class="material-icons" aria-hidden="true">info</span>
        <div>
          <strong>Quy chuẩn mở lớp lẻ (nguyện vọng / học lại):</strong>
          <p>
            Mã lớp có định dạng <code>LOPNV</code> + số thứ tự viết liền (ví dụ: <code>LOPNV01</code>, <code>LOPNV02</code>...).
            Thời hạn học và lịch buổi được tự động cấu hình theo học kỳ hoặc tùy chỉnh cho các đợt học tăng cường ngắn hạn.
          </p>
        </div>
      </div>
    }
    @if (dangTai()) {
      <p class="loading" role="status">Đang tải lớp học phần…</p>
    } @else {
      <form class="form" (ngSubmit)="luu()" #f="ngForm">
        <div class="luoi">
          <label>
            <div class="tieu-de-ma">
              <span>Mã lớp học phần *</span>
              @if (!laSua()) {
                <button type="button" class="nut-tao-ma" (click)="taoMaLopLe()">
                  Sinh mã LOPNV
                </button>
              }
            </div>
            <input
              name="ma"
              required
              maxlength="30"
              [(ngModel)]="data.ma_lop_hp"
              placeholder="VD: LOPNV01"
            />
            @if (!laSua()) {
              <small class="chu-thich-ma">Quy chuẩn lớp lẻ: <b>LOPNV</b> + số thứ tự (không dấu gạch dưới).</small>
            }
          </label>
          <label>
            <span class="nhan-dong">Học kỳ *</span>
            <select name="hoc-ky" required [(ngModel)]="data.hoc_ky_id" (ngModelChange)="chonHocKy()">
              <option [ngValue]="0">Chọn học kỳ</option>
              @for (item of hk(); track item.id) {
                <option [ngValue]="item.id">{{ item.label }}</option>
              }
            </select>
          </label>

          <div class="o-rong">
            <span class="nhan">Môn học *</span>
            <app-chon-tim-kiem
              id="mon-hoc"
              placeholder="Gõ mã hoặc tên môn…"
              [nguon]="nguonMon"
              [giaTri]="data.mon_hoc_id || null"
              [nhanDaChon]="nhanMon()"
              (giaTriChange)="data.mon_hoc_id = $event ?? 0"
            />
          </div>

          <div class="o-rong">
            <span class="nhan">Giảng viên *</span>
            <app-chon-tim-kiem
              id="giang-vien"
              placeholder="Gõ mã hoặc tên giảng viên…"
              [nguon]="nguonGiangVien"
              [giaTri]="data.giang_vien_id || null"
              [nhanDaChon]="nhanGiangVien()"
              (giaTriChange)="data.giang_vien_id = $event ?? 0"
            />
          </div>

          <label>
            <span class="nhan-dong">Sĩ số tối đa *</span>
            <input
              name="si-so"
              required
              type="number"
              min="1"
              max="500"
              step="1"
              [(ngModel)]="data.si_so_toi_da"
            />
          </label>

          @if (laSua()) {
            <label>
              <span class="nhan-dong">Trạng thái</span>
              <select name="trang-thai" [(ngModel)]="data.trang_thai">
                <option value="OPEN">Đang mở</option>
                <option value="CLOSED">Đã đóng</option>
                <option value="CANCELLED">Đã hủy</option>
              </select>
            </label>
          }
        </div>

        @if (!laSua()) {
          <fieldset class="lich">
            <legend>Lịch học</legend>
            <p class="goi-y">
              Mỗi dòng là một buổi 2–3 tiết tại một phòng. Thêm bao nhiêu dòng thì hệ thống sinh
              bấy nhiêu buổi mỗi tuần — để trống nếu chưa xếp lịch.
            </p>

            @for (dong of lich(); track $index; let i = $index) {
              <div class="dong-lich">
                <label>
                  Thứ
                  <select [ngModel]="dong.thu" (ngModelChange)="capNhatDong(i, { thu: $event })" [name]="'thu' + i">
                    <option [ngValue]="2">Thứ 2</option>
                    <option [ngValue]="3">Thứ 3</option>
                    <option [ngValue]="4">Thứ 4</option>
                    <option [ngValue]="5">Thứ 5</option>
                    <option [ngValue]="6">Thứ 6</option>
                    <option [ngValue]="7">Thứ 7</option>
                    <option [ngValue]="8">Chủ nhật</option>
                  </select>
                </label>
                <label>
                  Từ tiết
                  <select [ngModel]="dong.tiet_bat_dau" (ngModelChange)="capNhatDong(i, { tiet_bat_dau: $event })" [name]="'tu-tiet' + i">
                    @for (t of tiet(); track t.id) {
                      <option [ngValue]="t.so_tiet">{{ t.label }}</option>
                    }
                  </select>
                </label>
                <label>
                  Đến tiết
                  <select [ngModel]="dong.tiet_ket_thuc" (ngModelChange)="capNhatDong(i, { tiet_ket_thuc: $event })" [name]="'den-tiet' + i">
                    @for (t of tiet(); track t.id) {
                      <option [ngValue]="t.so_tiet">{{ t.label }}</option>
                    }
                  </select>
                </label>
                <label class="phong">
                  Phòng
                  <select [ngModel]="dong.phong_hoc_id" (ngModelChange)="capNhatDong(i, { phong_hoc_id: $event })" [name]="'phong' + i">
                    <option [ngValue]="0">Chọn phòng</option>
                    @for (p of phong(); track p.id) {
                      <option [ngValue]="p.id">{{ p.label }}</option>
                    }
                  </select>
                </label>
                <button
                  class="bo-dong"
                  type="button"
                  aria-label="Bỏ dòng lịch"
                  (click)="xoaDong(i)"
                >
                  <span class="material-icons" aria-hidden="true">close</span>
                </button>
              </div>
            }

            <button class="them-dong" type="button" (click)="themDong()">
              <span class="material-icons" aria-hidden="true">add</span>
              Thêm dòng lịch
            </button>

            @if (lich().length > 0) {
              <div class="khoang-ngay">
                <label>
                  Áp dụng từ ngày
                  <app-date-input
                    id="tu-ngay"
                    nhan="Áp dụng từ ngày"
                    [giaTri]="tuNgay()"
                    (giaTriChange)="tuNgay.set($event)"
                  />
                </label>
                <label>
                  Đến ngày
                  <app-date-input
                    id="den-ngay"
                    nhan="Đến ngày"
                    [giaTri]="denNgay()"
                    (giaTriChange)="denNgay.set($event)"
                  />
                </label>
              </div>

              <p class="xem-truoc">
                <b>{{ soBuoi() }}</b> buổi sẽ được tạo
                @if (buoiDau()) {
                  · buổi đầu {{ buoiDau() }}
                }
              </p>
              @if (loiLich()) {
                <p class="loi-lich">{{ loiLich() }}</p>
              }
            }
          </fieldset>
        }

        <div class="nut">
          <a class="nut-huy" routerLink="/lop-hoc-phan">
            <span class="material-icons" aria-hidden="true">close</span>
            Hủy
          </a>
          <app-button
            variant="primary"
            type="submit"
            [disabled]="dangLuu()"
            [loading]="dangLuu()"
          >
            <span class="material-icons" aria-hidden="true">{{ laSua() ? 'save' : 'add' }}</span>
            {{ laSua() ? 'Lưu thay đổi' : 'Mở lớp' }}
          </app-button>
        </div>
      </form>
    }
  `,
  styles: `
    :host {
      display: block;
    }
    .form {
      max-width: 880px;
      padding: 24px;
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
    }
    .luoi {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
      align-items: start;
    }
    label,
    .o-rong {
      display: flex;
      flex-direction: column;
      gap: 7px;
      font-size: var(--text-small);
      font-weight: 600;
      color: var(--color-ink);
      min-width: 0;
    }
    .nhan,
    .nhan-dong,
    .tieu-de-ma {
      display: flex;
      align-items: center;
      min-height: 22px;
      font-weight: 600;
    }
    input,
    select {
      width: 100%;
      height: 44px;
      box-sizing: border-box;
      padding: 0 12px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      font: inherit;
      background: var(--color-surface);
      color: var(--color-ink);
    }
    .lich {
      margin: 22px 0 0;
      padding: 18px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
    }
    .lich legend {
      padding: 0 6px;
      font-size: var(--text-small);
      font-weight: 700;
    }
    .goi-y {
      margin: 0 0 14px;
      font-size: var(--text-caption);
      color: var(--color-ink-muted);
      font-weight: 400;
    }
    .dong-lich {
      display: grid;
      grid-template-columns: 1fr 0.7fr 0.7fr 1.4fr 36px;
      gap: 10px;
      align-items: end;
      margin-bottom: 10px;
    }
    .dong-lich label {
      font-weight: 500;
      font-size: var(--text-caption);
    }
    .dong-lich select {
      height: 38px;
      padding: 0 10px;
      font-size: var(--text-small);
    }
    .bo-dong {
      display: grid;
      place-items: center;
      height: 38px;
      width: 36px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-sm);
      background: transparent;
      color: var(--color-ink-subtle);
      cursor: pointer;
    }
    .bo-dong:hover {
      color: var(--color-danger);
      border-color: var(--color-danger);
    }
    .bo-dong .material-icons {
      font-size: 18px;
    }
    .them-dong {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border: 1px dashed var(--color-border);
      border-radius: var(--radius);
      background: transparent;
      color: var(--color-primary);
      font: inherit;
      font-size: var(--text-small);
      font-weight: 600;
      cursor: pointer;
    }
    .them-dong .material-icons {
      font-size: 18px;
    }
    .khoang-ngay {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-top: 16px;
    }
    .xem-truoc {
      margin: 14px 0 0;
      padding: 10px 13px;
      border-radius: var(--radius);
      background: var(--color-primary-soft);
      color: var(--color-ink);
      font-size: var(--text-small);
      font-weight: 400;
    }
    .xem-truoc b {
      font-size: var(--text-heading, 1.125rem);
    }
    .loi-lich {
      margin: 8px 0 0;
      color: var(--color-danger);
      font-size: var(--text-caption);
    }
    .nut {
      display: flex;
      justify-content: flex-end;
      align-items: center;
      gap: 12px;
      margin-top: 24px;
    }
    .nut-huy {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 9px 16px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      color: var(--color-ink-muted);
      text-decoration: none;
      font-size: var(--text-small);
      font-weight: 600;
    }
    .nut-huy:hover {
      background: var(--color-surface-alt);
      color: var(--color-ink);
    }
    .nut-huy .material-icons {
      font-size: 18px;
    }
    .loading {
      color: var(--color-ink-muted);
    }
    .hop-huong-dan-lop-le {
      display: flex;
      gap: 12px;
      align-items: flex-start;
      padding: 14px 16px;
      margin-bottom: 20px;
      background: var(--color-surface-alt);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      font-size: var(--text-small);
      color: var(--color-ink);
    }
    .hop-huong-dan-lop-le .material-icons {
      color: var(--color-primary);
      font-size: 20px;
      margin-top: 2px;
    }
    .hop-huong-dan-lop-le p {
      margin: 4px 0 0;
      color: var(--color-ink-muted);
      line-height: 1.5;
    }
    .hop-huong-dan-lop-le code {
      font-family: var(--font-mono, ui-monospace, monospace);
      background: var(--color-surface);
      padding: 2px 6px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--color-border-soft);
      font-weight: 600;
    }
    .tieu-de-ma {
      justify-content: space-between;
    }
    .nut-tao-ma {
      background: transparent;
      border: none;
      color: var(--color-primary);
      font-size: var(--text-caption);
      font-weight: 600;
      cursor: pointer;
      padding: 2px 4px;
      text-decoration: underline;
    }
    .nut-tao-ma:hover {
      color: var(--color-primary-hover, var(--color-primary));
    }
    .chu-thich-ma {
      font-size: var(--text-caption);
      color: var(--color-ink-muted);
      font-weight: 400;
    }
    @media (max-width: 720px) {
      .form {
        padding: 16px;
      }
      .luoi,
      .khoang-ngay {
        grid-template-columns: 1fr;
      }
      .dong-lich {
        grid-template-columns: 1fr 1fr;
      }
      .dong-lich .phong {
        grid-column: 1 / -1;
      }
      .bo-dong {
        grid-column: 2;
        justify-self: end;
        width: 36px;
      }
    }
  `,
})
export class LopHocPhanForm {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly service = inject(LopHocPhanService);
  private readonly buoiHoc = inject(BuoiHocService);
  private readonly toast = inject(AppToastService);

  readonly id = Number(this.route.snapshot.paramMap.get('id')) || null;
  readonly laSua = computed(() => this.id !== null);
  readonly dangTai = signal(this.id !== null);
  readonly dangLuu = signal(false);
  readonly loi = signal('');
  readonly hk = signal<TuyChon[]>([]);
  readonly phong = signal<TuyChon[]>([]);
  readonly tiet = signal<{ id: number; so_tiet: number; label: string }[]>([]);
  readonly lich = signal<DongLichNhap[]>([]);
  readonly tuNgay = signal('');
  readonly denNgay = signal('');
  readonly loiLich = signal('');

  readonly nhanMon = signal('');
  readonly nhanGiangVien = signal('');

  readonly data: LopHocPhanInput = {
    ma_lop_hp: '',
    mon_hoc_id: 0,
    hoc_ky_id: 0,
    giang_vien_id: 0,
    si_so_toi_da: 40,
    trang_thai: 'OPEN',
  };

  /** Nguồn cho ô chọn có tìm kiếm — gọi API theo từ khoá, không tải cả danh mục. */
  readonly nguonMon = (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
    this.service
      .timMonHoc(tuKhoa)
      .pipe(map((ds) => ds.map((m) => ({ id: m.id, label: m.ten_mon, ma: m.ma_mon, phu: `${m.so_tin_chi} TC` }))));

  readonly nguonGiangVien = (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
    this.service
      .timGiangVien(tuKhoa)
      .pipe(map((ds) => ds.map((g) => ({ id: g.id, label: g.ho_ten, ma: g.ma_gv, phu: null }))));

  readonly soBuoi = computed(() => {
    const tu = this.tuNgay();
    const den = this.denNgay();
    if (!tu || !den || this.lich().length === 0) return 0;
    return this.lich().reduce((tong, dong) => tong + this.demNgay(tu, den, dong.thu), 0);
  });

  readonly buoiDau = computed(() => {
    const tu = this.tuNgay();
    const den = this.denNgay();
    if (!tu || !den) return '';
    const thu = this.lich().map((d) => d.thu);
    if (thu.length === 0) return '';
    const ngay = this.ngayDauTien(tu, den, thu);
    return ngay ? this.dinhDangNgay(ngay) : '';
  });

  constructor() {
    this.taiTuyChon('semesters', this.hk);
    this.service.layTuyChon('rooms').subscribe({ next: (r) => this.phong.set(r) });
    this.service.layTiet().subscribe({ next: (r) => this.tiet.set(r) });
    if (this.id !== null) this.taiLop(this.id);
  }

  taoMaLopLe(): void {
    if (!this.data.ma_lop_hp || !this.data.ma_lop_hp.startsWith('LOPNV')) {
      this.data.ma_lop_hp = 'LOPNV01';
      return;
    }
    const soHienTai = parseInt(this.data.ma_lop_hp.replace('LOPNV', ''), 10);
    const soTiep = isNaN(soHienTai) ? 1 : soHienTai + 1;
    this.data.ma_lop_hp = `LOPNV${String(soTiep).padStart(2, '0')}`;
  }

  hopLe(): boolean {
    if (this.kiemTraCoBan() !== null) return false;
    if (this.laSua()) return true;

    return this.kiemTraLichMoi() === null;
  }

  themDong(): void {
    this.lich.update((ds) => [
      ...ds,
      { thu: 2, tiet_bat_dau: 1, tiet_ket_thuc: 3, phong_hoc_id: this.phong()[0]?.id ?? 0 },
    ]);
    this.loiLich.set('');
    if (!this.tuNgay() || !this.denNgay()) this.apDungNgayHocKy();
  }

  capNhatDong(i: number, patch: Partial<DongLichNhap>): void {
    this.lich.update((ds) => ds.map((d, idx) => (idx === i ? { ...d, ...patch } : d)));
    this.loiLich.set('');
  }

  xoaDong(i: number): void {
    this.lich.update((ds) => ds.filter((_, chiSo) => chiSo !== i));
    this.loiLich.set('');
  }

  chonHocKy(): void {
    if (this.lich().length > 0) this.apDungNgayHocKy();
  }

  luu(): void {
    if (this.dangLuu() || this.dangTai()) return;
    this.loi.set('');
    this.loiLich.set('');

    const loiCoBan = this.kiemTraCoBan();
    if (loiCoBan) {
      this.loi.set(loiCoBan);
      this.toast.hien(loiCoBan, 'danger');
      return;
    }

    if (!this.laSua()) {
      const loiLich = this.kiemTraLichMoi();
      if (loiLich) {
        this.loiLich.set(loiLich);
        this.toast.hien(loiLich, 'danger');
        return;
      }
    }

    this.dangLuu.set(true);

    const request =
      this.id === null ? this.service.tao(this.data) : this.service.capNhat(this.id, this.data);

    request.subscribe({
      next: (row) => {
        if (this.id === null && this.lich().length > 0) {
          this.sinhLich(row.id);
        } else {
          this.toast.hien('Đã lưu lớp học phần.', 'success');
          this.router.navigate(['/lop-hoc-phan', row.id]);
        }
      },
      error: (error: { error?: { message?: string } }) => {
        const thongDiep = error.error?.message ?? 'Không lưu được lớp học phần.';
        this.loi.set(thongDiep);
        this.toast.hien(thongDiep, 'danger');
        this.dangLuu.set(false);
      },
    });
  }

  private sinhLich(lopId: number): void {
    // Gom các dòng cùng (tiet_bat_dau, tiet_ket_thuc, phong_hoc_id) thành từng nhóm để gọi tuần tự.
    const nhomMap = new Map<string, { thu: number[]; tiet_bat_dau: number; tiet_ket_thuc: number; phong_hoc_id: number }>();
    for (const dong of this.lich()) {
      const key = `${dong.tiet_bat_dau}-${dong.tiet_ket_thuc}-${dong.phong_hoc_id}`;
      const nhom = nhomMap.get(key);
      if (nhom) {
        if (!nhom.thu.includes(dong.thu)) nhom.thu.push(dong.thu);
      } else {
        nhomMap.set(key, {
          thu: [dong.thu],
          tiet_bat_dau: dong.tiet_bat_dau,
          tiet_ket_thuc: dong.tiet_ket_thuc,
          phong_hoc_id: dong.phong_hoc_id,
        });
      }
    }

    const danhSachNhom = [...nhomMap.values()];
    from(danhSachNhom)
      .pipe(
        concatMap((nhom) =>
          this.buoiHoc.sinhLich(lopId, {
            thu: nhom.thu,
            tiet_bat_dau: nhom.tiet_bat_dau,
            tiet_ket_thuc: nhom.tiet_ket_thuc,
            phong_hoc_id: nhom.phong_hoc_id,
            tu_ngay: this.tuNgay(),
            den_ngay: this.denNgay(),
          }),
        ),
        last(),
      )
      .subscribe({
        next: () => {
          this.toast.hien('Đã mở lớp học phần và sinh lịch học.', 'success');
          void this.router.navigate(['/lop-hoc-phan', lopId]);
        },
        error: (error: { error?: { message?: string } }) => {
          const thongDiep =
            (error.error?.message ?? 'Lớp đã tạo nhưng chưa sinh được lịch.') +
            ' Mở lớp để xếp lịch lại.';
          this.loiLich.set(thongDiep);
          this.toast.hien(thongDiep, 'danger');
          this.dangLuu.set(false);
        },
      });
  }

  private kiemTraCoBan(): string | null {
    if (!this.data.ma_lop_hp.trim()) return 'Vui lòng nhập mã lớp học phần.';
    if (this.data.hoc_ky_id <= 0) return 'Vui lòng chọn học kỳ.';
    if (this.data.mon_hoc_id <= 0) return 'Vui lòng chọn môn học.';
    if (this.data.giang_vien_id <= 0) return 'Vui lòng chọn giảng viên.';
    if (!Number.isInteger(this.data.si_so_toi_da) || this.data.si_so_toi_da < 1 || this.data.si_so_toi_da > 500) {
      return 'Sĩ số tối đa phải là số nguyên từ 1 đến 500.';
    }
    return null;
  }

  private kiemTraLichMoi(): string | null {
    const ds = this.lich();
    if (ds.length === 0) return null;

    if (ds.some((d) => d.phong_hoc_id === 0)) {
      return 'Vui lòng chọn phòng cho mọi dòng lịch.';
    }
    if (ds.some((d) => d.tiet_ket_thuc < d.tiet_bat_dau)) {
      return 'Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu.';
    }
    if (!this.tuNgay() || !this.denNgay()) {
      return 'Vui lòng chọn khoảng ngày áp dụng.';
    }
    if (this.soBuoi() === 0) {
      return 'Khoảng ngày đã chọn không có ngày nào rơi vào thứ đã cấu hình.';
    }
    return null;
  }

  private apDungNgayHocKy(): void {
    const ky = this.hk().find((k) => k.id === this.data.hoc_ky_id) as
      | (TuyChon & { ngay_bat_dau?: string; ngay_ket_thuc?: string })
      | undefined;
    if (!ky?.ngay_bat_dau || !ky.ngay_ket_thuc) return;
    this.tuNgay.set(ky.ngay_bat_dau);
    this.denNgay.set(ky.ngay_ket_thuc);
  }

  private demNgay(tu: string, den: string, thu: number): number {
    const bat = new Date(`${tu}T00:00:00`);
    const ket = new Date(`${den}T00:00:00`);
    if (Number.isNaN(bat.getTime()) || Number.isNaN(ket.getTime()) || ket < bat) return 0;
    const iso = thu === 8 ? 7 : thu - 1;
    let dem = 0;
    const ngay = new Date(bat);
    while (ngay <= ket) {
      const thuCuaNgay = ngay.getDay() === 0 ? 7 : ngay.getDay();
      if (thuCuaNgay === iso) dem += 1;
      ngay.setDate(ngay.getDate() + 1);
    }
    return dem;
  }

  private ngayDauTien(tu: string, den: string, thu: number[]): Date | null {
    const bat = new Date(`${tu}T00:00:00`);
    const ket = new Date(`${den}T00:00:00`);
    if (Number.isNaN(bat.getTime()) || ket < bat) return null;
    const iso = thu.map((t) => (t === 8 ? 7 : t - 1));
    const ngay = new Date(bat);
    while (ngay <= ket) {
      const thuCuaNgay = ngay.getDay() === 0 ? 7 : ngay.getDay();
      if (iso.includes(thuCuaNgay)) return ngay;
      ngay.setDate(ngay.getDate() + 1);
    }
    return null;
  }

  private dinhDangNgay(ngay: Date): string {
    const ngay2 = String(ngay.getDate()).padStart(2, '0');
    const thang = String(ngay.getMonth() + 1).padStart(2, '0');
    return `${ngay2}/${thang}/${ngay.getFullYear()}`;
  }

  private taiTuyChon(path: 'semesters' | 'subjects' | 'teachers', target: typeof this.hk): void {
    this.service.layTuyChon(path).subscribe({
      next: (rows) => target.set(rows),
      error: () => this.loi.set('Không tải được dữ liệu lựa chọn. Vui lòng thử tải lại trang.'),
    });
  }

  private taiLop(id: number): void {
    this.service.layMot(id).subscribe({
      next: (row) => {
        this.data.ma_lop_hp = row.ma_lop_hp;
        this.data.mon_hoc_id = row.mon_hoc.id;
        this.data.hoc_ky_id = row.hoc_ky.id;
        this.data.giang_vien_id = row.giang_vien?.id ?? 0;
        this.data.si_so_toi_da = row.si_so_toi_da;
        this.data.trang_thai = row.trang_thai;
        this.nhanMon.set(`${row.mon_hoc.ma_mon} · ${row.mon_hoc.ten_mon}`);
        this.nhanGiangVien.set(row.giang_vien ? `${row.giang_vien.ho_ten}` : '');
        this.dangTai.set(false);
      },
      error: () => {
        this.loi.set('Không tìm thấy lớp học phần.');
        this.dangTai.set(false);
      },
    });
  }
}
