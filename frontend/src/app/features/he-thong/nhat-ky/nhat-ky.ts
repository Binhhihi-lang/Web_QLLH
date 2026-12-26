import { DatePipe } from '@angular/common';
import { Component, DestroyRef, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiResponse, PageMeta } from '@core/mock/mock-response';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { LoadingState } from '@shared/ui/loading';
import { PageHeader } from '@shared/ui/page-header';
import {
  NhatKy,
  NhatKyBoLoc,
  NhatKyService,
  NhatKyTuyChonBoLoc,
} from './nhat-ky.service';

@Component({
  selector: 'app-nhat-ky',
  standalone: true,
  imports: [AppAlert, AppButton, DatePipe, FormsModule, LoadingState, PageHeader],
  template: `
    <app-page-header
      title="Nhật ký hệ thống"
      description="Theo dõi các thay đổi đã được ghi nhận trong hệ thống."
    />

    @if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    }
    @if (loiTuyChon()) {
      <app-alert muc="warning">{{ loiTuyChon() }}</app-alert>
    }

    <section class="bo-loc" aria-label="Bộ lọc nhật ký">
      <label class="truong tu-khoa">
        <span>Tìm kiếm</span>
        <input
          type="search"
          placeholder="Tìm theo nội dung, người thực hiện hoặc tên đối tượng"
          [ngModel]="q()"
          (ngModelChange)="doiTuKhoa($event)"
          (keydown.enter)="apDungLoc()"
        />
      </label>
      <label class="truong">
        <span>Đối tượng</span>
        <select [value]="doiTuongLoai()" (change)="doiDoiTuong($event)">
          <option value="">Tất cả đối tượng</option>
          @for (item of tuyChon()?.doi_tuong_loai ?? []; track item.value) {
            <option [value]="item.value">{{ item.label }}</option>
          }
        </select>
      </label>
      <label class="truong">
        <span>Hành động</span>
        <select [value]="hanhDong()" (change)="doiHanhDong($event)">
          <option value="">Tất cả hành động</option>
          @for (item of tuyChon()?.hanh_dong ?? []; track item.value) {
            <option [value]="item.value">{{ item.label }}</option>
          }
        </select>
      </label>
      <label class="truong">
        <span>Từ ngày</span>
        <input type="date" [value]="tuNgay()" (change)="doiTuNgay($event)" />
      </label>
      <label class="truong">
        <span>Đến ngày</span>
        <input type="date" [value]="denNgay()" (change)="doiDenNgay($event)" />
      </label>
      <div class="nut-loc">
        <app-button type="button" variant="secondary" (click)="xoaLoc()">
          <span class="material-icons" aria-hidden="true">filter_alt_off</span>
          Xóa lọc
        </app-button>
      </div>
    </section>

    <section class="khung-bang" aria-label="Danh sách nhật ký">
      @if (dangTai()) {
        <app-loading-state label="Đang tải nhật ký…" />
      } @else if (nhatKy().length) {
        <div class="bang-cuon">
          <table>
            <thead>
              <tr>
                <th>Thời điểm</th>
                <th>Người thực hiện</th>
                <th>Hành động</th>
                <th>Đối tượng</th>
                <th>Ghi chú</th>
                <th><span class="visually-hidden">Chi tiết</span></th>
              </tr>
            </thead>
            <tbody>
              @for (item of nhatKy(); track item.id) {
                <tr [class.dang-mo]="idDangMo() === item.id">
                  <td class="thoi-diem">
                    {{ item.thoi_diem ? (item.thoi_diem | date: 'dd/MM/yyyy HH:mm:ss') : '—' }}
                  </td>
                  <td>
                    @if (item.nguoi_thuc_hien; as nguoi) {
                      <strong>{{ nguoi.name }}</strong>
                      <small>{{ nguoi.email }}</small>
                    } @else {
                      <span class="muted">Tài khoản đã xóa</span>
                    }
                  </td>
                  <td><span class="hanh-dong">{{ item.hanh_dong_label }}</span></td>
                  <td>
                    <strong>{{ item.doi_tuong_loai_label }}</strong>
                    <small>{{ item.doi_tuong_ten || '(Đã xóa)' }}</small>
                  </td>
                  <td class="ghi-chu" [title]="item.ghi_chu || ''">
                    <span class="ghi-chu-noi-dung">{{ item.ghi_chu || '—' }}</span>
                  </td>
                  <td>
                    <button
                      class="nut-chi-tiet"
                      type="button"
                      [attr.aria-expanded]="idDangMo() === item.id"
                      (click)="moChiTiet(item)"
                    >
                      <span class="material-icons" aria-hidden="true">{{ idDangMo() === item.id ? 'visibility_off' : 'visibility' }}</span>
                      {{ idDangMo() === item.id ? 'Ẩn' : 'Xem' }}
                    </button>
                  </td>
                </tr>
                @if (idDangMo() === item.id) {
                  <tr class="dong-chi-tiet">
                    <td colspan="6">
                      @if (dangTaiChiTiet() === item.id) {
                        <span class="muted">Đang tải chi tiết…</span>
                      } @else if (loiChiTiet()) {
                        <span class="loi-chi-tiet">{{ loiChiTiet() }}</span>
                      } @else if (chiTiet(); as detail) {
                        @if (detail.ghi_chu) {
                          <div class="chi-tiet-ghi-chu">
                            <h3>Ghi chú</h3>
                            <p>{{ detail.ghi_chu }}</p>
                          </div>
                        }
                        @if (danhSachThayDoi(detail).length) {
                          <div class="khung-so-sanh">
                            <table class="bang-so-sanh">
                              <thead>
                                <tr>
                                  <th>Thông tin</th>
                                  <th>Trước khi thay đổi</th>
                                  <th>Sau khi thay đổi</th>
                                </tr>
                              </thead>
                              <tbody>
                                @for (dong of danhSachThayDoi(detail); track dong.nhan) {
                                  <tr>
                                    <td class="cot-nhan">{{ dong.nhan }}</td>
                                    <td class="cot-truoc">{{ dong.truoc }}</td>
                                    <td class="cot-sau">{{ dong.sau }}</td>
                                  </tr>
                                }
                              </tbody>
                            </table>
                          </div>
                        } @else {
                          <p class="muted khong-thay-doi">Không có chi tiết trường thay đổi bổ sung.</p>
                        }
                      }
                    </td>
                  </tr>
                }
              }
            </tbody>
          </table>
        </div>
        @if (meta(); as page) {
          <footer class="phan-trang">
            <label>
              Hiển thị
              <select [value]="page.per_page" (change)="doiSoDong($event)">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
              </select>
              dòng · {{ page.total }} kết quả
            </label>
            <div class="nut-trang">
              <button type="button" [disabled]="page.current_page <= 1" (click)="tai(page.current_page - 1)">
                <span class="material-icons" aria-hidden="true">chevron_left</span> Trước
              </button>
              <span>Trang {{ page.current_page }} / {{ page.last_page }}</span>
              <button
                type="button"
                [disabled]="page.current_page >= page.last_page"
                (click)="tai(page.current_page + 1)"
              >
                Sau <span class="material-icons" aria-hidden="true">chevron_right</span>
              </button>
            </div>
          </footer>
        }
      } @else {
        <div class="rong">
          <span class="material-icons" aria-hidden="true">history</span>
          <strong>Chưa có nhật ký phù hợp</strong>
          <p>Thử đổi từ khóa hoặc bộ lọc để xem các hoạt động khác.</p>
        </div>
      }
    </section>
  `,
  styles: `
    :host { display: block; }
    .bo-loc, .khung-bang {
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
      box-shadow: var(--shadow-sm);
    }
    .bo-loc {
      display: grid;
      grid-template-columns: minmax(220px, 2fr) repeat(4, minmax(130px, 1fr)) auto;
      align-items: end;
      gap: 12px;
      padding: 16px;
      margin-bottom: 16px;
    }
    .truong { display: grid; min-width: 0; gap: 6px; }
    .truong > span { color: var(--color-ink-muted); font-size: var(--text-caption); font-weight: 600; }
    .truong input, .truong select, .phan-trang select {
      width: 100%; min-width: 0; min-height: 40px; padding: 8px 10px;
      border: 1px solid var(--color-border); border-radius: var(--radius-sm);
      background: var(--color-surface); color: var(--color-ink); font: inherit; font-size: var(--text-small);
    }
    .nut-loc { display: flex; gap: 8px; }
    .khung-bang { overflow: hidden; }
    .bang-cuon { overflow: auto; }
    table { width: 100%; min-width: 900px; border-collapse: collapse; font-size: var(--text-small); }
    th { padding: 12px 14px; background: var(--color-surface-alt); color: var(--color-ink-muted); font-size: var(--text-caption); text-align: left; white-space: nowrap; }
    td { padding: 12px 14px; border-top: 1px solid var(--color-border-soft); vertical-align: top; }
    td strong, td small { display: block; }
    td small { margin-top: 3px; color: var(--color-ink-muted); font-size: var(--text-caption); }
    .thoi-diem { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .hanh-dong { display: inline-flex; padding: 4px 8px; border-radius: 999px; background: var(--color-primary-soft); color: var(--color-on-primary-soft); font-size: var(--text-caption); font-weight: 650; }
    .ghi-chu { max-width: 300px; overflow-wrap: break-word; }
    .ghi-chu-noi-dung { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: break-word; }
    .nut-chi-tiet { display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border: 1px solid rgba(15, 76, 129, 0.3); border-radius: var(--radius-sm); background: var(--color-primary-soft); color: var(--color-primary); cursor: pointer; font: inherit; font-size: var(--text-caption); font-weight: 650; transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease; }
    .nut-chi-tiet:hover { background: var(--color-primary); border-color: var(--color-primary); color: var(--color-on-primary); }
    .nut-chi-tiet .material-icons { font-size: 16px; }
    .dang-mo > td { border-bottom: 0; }
    .dong-chi-tiet > td { padding-top: 0; background: var(--color-surface-alt); }
    .chi-tiet-ghi-chu { margin: 0 0 12px; padding-top: 8px; }
    .chi-tiet-ghi-chu h3 { margin: 0 0 6px; color: var(--color-ink); font-size: var(--text-small); }
    .chi-tiet-ghi-chu p { margin: 0; color: var(--color-ink); font-size: var(--text-small); overflow-wrap: break-word; white-space: pre-wrap; }
    .khung-so-sanh { overflow-x: auto; padding: 6px 0 12px; }
    .bang-so-sanh { width: 100%; min-width: 520px; border-collapse: collapse; border: 1px solid var(--color-border); border-radius: var(--radius); overflow: hidden; background: var(--color-surface); font-size: var(--text-small); }
    .bang-so-sanh th { padding: 9px 12px; background: var(--color-bg); color: var(--color-ink-muted); font-size: var(--text-caption); font-weight: 650; }
    .bang-so-sanh td { padding: 9px 12px; border-top: 1px solid var(--color-border-soft); overflow-wrap: anywhere; }
    .cot-nhan { width: 28%; font-weight: 600; color: var(--color-ink); }
    .cot-truoc { width: 36%; color: var(--color-ink-muted); }
    .cot-sau { width: 36%; color: var(--color-on-success-soft, var(--color-ink)); font-weight: 500; }
    .khong-thay-doi { margin: 0; padding: 6px 0 12px; font-size: var(--text-small); }
    .phan-trang { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; border-top: 1px solid var(--color-border); color: var(--color-ink-muted); font-size: var(--text-caption); }
    .phan-trang label { display: flex; align-items: center; gap: 7px; }
    .phan-trang select { width: auto; min-height: 34px; padding-block: 4px; }
    .nut-trang { display: flex; align-items: center; gap: 12px; }
    .nut-trang button { display: inline-flex; align-items: center; gap: 4px; padding: 6px 8px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-surface); color: var(--color-primary); cursor: pointer; font: inherit; font-weight: 600; }
    .nut-trang button:disabled { color: var(--color-ink-subtle); cursor: not-allowed; opacity: .55; }
    .nut-trang .material-icons { font-size: 18px; }
    .rong { display: grid; justify-items: center; gap: 7px; padding: 42px 16px; color: var(--color-ink-muted); text-align: center; }
    .rong .material-icons { color: var(--color-primary); font-size: 30px; }
    .rong p { margin: 0; font-size: var(--text-small); }
    .muted { color: var(--color-ink-muted); }
    .loi-chi-tiet { color: var(--color-danger); }
    .visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    @media (max-width: 1100px) { .bo-loc { grid-template-columns: repeat(3, minmax(0, 1fr)); } .tu-khoa { grid-column: span 2; } }
    @media (max-width: 680px) { .bo-loc { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 12px; } .tu-khoa { grid-column: 1 / -1; } .nut-loc { grid-column: 1 / -1; } .nut-loc app-button { flex: 1; } .nut-loc app-button button { width: 100%; } .phan-trang { align-items: stretch; flex-direction: column; } .nut-trang { justify-content: space-between; } }
  `,
})
export class NhatKyPage {
  private readonly service = inject(NhatKyService);
  private readonly destroyRef = inject(DestroyRef);
  private qTimer: ReturnType<typeof setTimeout> | null = null;

  readonly nhatKy = signal<NhatKy[]>([]);
  readonly meta = signal<PageMeta | null>(null);
  readonly tuyChon = signal<NhatKyTuyChonBoLoc | null>(null);
  readonly dangTai = signal(true);
  readonly loi = signal('');
  readonly loiTuyChon = signal('');
  readonly q = signal('');
  readonly doiTuongLoai = signal('');
  readonly hanhDong = signal('');
  readonly tuNgay = signal('');
  readonly denNgay = signal('');
  readonly soDong = signal<10 | 25 | 50 | 100>(10);
  readonly idDangMo = signal<number | null>(null);
  readonly chiTiet = signal<NhatKy | null>(null);
  readonly dangTaiChiTiet = signal<number | null>(null);
  readonly loiChiTiet = signal('');

  constructor() {
    this.destroyRef.onDestroy(() => {
      if (this.qTimer) clearTimeout(this.qTimer);
    });
    this.service.layTuyChon().subscribe({
      next: (options) => this.tuyChon.set(options),
      error: () => this.loiTuyChon.set('Không tải được danh mục bộ lọc. Có thể tiếp tục tìm kiếm bằng từ khóa và thời gian.'),
    });
    this.tai();
  }

  tai(page = 1): void {
    this.dangTai.set(true);
    this.loi.set('');
    this.idDangMo.set(null);
    this.chiTiet.set(null);
    const boloc: NhatKyBoLoc = {
      q: this.q().trim() || undefined,
      doi_tuong_loai: this.doiTuongLoai() || undefined,
      hanh_dong: this.hanhDong() || undefined,
      tu_ngay: this.tuNgay() || undefined,
      den_ngay: this.denNgay() || undefined,
      page,
      per_page: this.soDong(),
      sort_by: 'thoi_diem',
      sort_dir: 'desc',
    };
    this.service.layDanhSach(boloc).subscribe({
      next: (response) => {
        this.nhatKy.set(response.data);
        this.meta.set(response.meta);
        this.dangTai.set(false);
      },
      error: (error: { error?: ApiResponse<unknown> }) => {
        this.loi.set(error.error?.message ?? 'Không tải được nhật ký. Vui lòng thử lại.');
        this.nhatKy.set([]);
        this.meta.set(null);
        this.dangTai.set(false);
      },
    });
  }

  doiTuKhoa(giaTri: string): void {
    this.q.set(giaTri);
    if (this.qTimer) clearTimeout(this.qTimer);
    this.qTimer = setTimeout(() => this.tai(1), 300);
  }

  apDungLoc(): void {
    if (this.qTimer) {
      clearTimeout(this.qTimer);
      this.qTimer = null;
    }
    this.tai(1);
  }

  xoaLoc(): void {
    this.q.set('');
    this.doiTuongLoai.set('');
    this.hanhDong.set('');
    this.tuNgay.set('');
    this.denNgay.set('');
    this.tai(1);
  }

  doiDoiTuong(event: Event): void { this.doiBoLoc(this.doiTuongLoai, event); }
  doiHanhDong(event: Event): void { this.doiBoLoc(this.hanhDong, event); }
  doiTuNgay(event: Event): void { this.doiBoLoc(this.tuNgay, event); }
  doiDenNgay(event: Event): void { this.doiBoLoc(this.denNgay, event); }

  private doiBoLoc(truong: ReturnType<typeof signal<string>>, event: Event): void {
    truong.set((event.target as HTMLInputElement).value);
    this.tai(1);
  }

  doiSoDong(event: Event): void {
    this.soDong.set(Number((event.target as HTMLSelectElement).value) as 10 | 25 | 50 | 100);
    this.tai(1);
  }

  moChiTiet(item: NhatKy): void {
    if (this.idDangMo() === item.id) {
      this.idDangMo.set(null);
      return;
    }
    this.idDangMo.set(item.id);
    this.chiTiet.set(null);
    this.loiChiTiet.set('');
    this.dangTaiChiTiet.set(item.id);
    this.service.layChiTiet(item.id).subscribe({
      next: (detail) => {
        if (this.idDangMo() === item.id) this.chiTiet.set(detail);
        this.dangTaiChiTiet.set(null);
      },
      error: () => {
        if (this.idDangMo() === item.id) this.loiChiTiet.set('Không tải được chi tiết bản ghi này.');
        this.dangTaiChiTiet.set(null);
      },
    });
  }

  private static readonly TRUONG_BO_QUA = new Set([
    'id',
    'created_at',
    'updated_at',
    'deleted_at',
    'deleted_by',
    'restored_by',
    'password',
    'remember_token',
  ]);

  private static readonly NHAN_TRUONG: Record<string, string> = {
    trang_thai: 'Trạng thái',
    ho_ten: 'Họ và tên',
    name: 'Tên hiển thị',
    email: 'Email',
    so_dien_thoai: 'Số điện thoại',
    dia_chi: 'Địa chỉ',
    ma_sv: 'Mã sinh viên',
    ma_gv: 'Mã giảng viên',
    ma_mon: 'Mã môn học',
    ten_mon: 'Tên môn học',
    so_tin_chi: 'Số tín chỉ',
    loai_hoc_phan: 'Loại học phần',
    ma_hoc_ky: 'Mã học kỳ',
    ten_hoc_ky: 'Tên học kỳ',
    ngay_bat_dau: 'Ngày bắt đầu',
    ngay_ket_thuc: 'Ngày kết thúc',
    mo_dang_ky_luc: 'Mở đăng ký lúc',
    dong_dang_ky_luc: 'Đóng đăng ký lúc',
    ngay_bat_dau_nhap_diem: 'Ngày bắt đầu nhập điểm',
    ma_lop_hp: 'Mã lớp học phần',
    si_so_toi_da: 'Sĩ số tối đa',
    ma_phong: 'Mã phòng',
    ten_phong: 'Tên phòng',
    suc_chua: 'Sức chứa',
    ma_khoa: 'Mã khoa',
    ten_khoa: 'Tên khoa',
    ma_nganh: 'Mã ngành',
    ten_nganh: 'Tên ngành',
    ma_lop: 'Mã lớp',
    ten_lop: 'Tên lớp',
    ngay_hoc: 'Ngày học',
    ngay_thi: 'Ngày thi',
    tiet_bat_dau: 'Tiết bắt đầu',
    tiet_ket_thuc: 'Tiết kết thúc',
    gio_bat_dau: 'Giờ bắt đầu',
    gio_ket_thuc: 'Giờ kết thúc',
    dot_thi: 'Đợt thi',
    ly_do: 'Lý do',
    ly_do_huy: 'Lý do hủy',
    ghi_chu: 'Ghi chú',
    diem_chuyen_can: 'Điểm chuyên cần',
    diem_giua_ky: 'Điểm giữa kỳ',
    diem_cuoi_ky: 'Điểm cuối kỳ',
    diem_tong_ket: 'Điểm tổng kết',
    ma_vai_tro: 'Mã vai trò',
    ten_vai_tro: 'Tên vai trò',
    mo_ta: 'Mô tả',
    permission_ids: 'Danh sách quyền',
    vai_tro: 'Vai trò',
    khoa_id: 'Khoa',
    role_id: 'Vai trò',
    nganh_id: 'Ngành',
    giang_vien_id: 'Giảng viên',
    phong_hoc_id: 'Phòng học',
    hoc_ky_id: 'Học kỳ',
    mon_hoc_id: 'Môn học',
    lop_hoc_phan_id: 'Lớp học phần',
    sinh_vien_id: 'Sinh viên',
    ten: 'Tên',
    url: 'Đường dẫn',
    vi_tri: 'Vị trí',
    nhom: 'Nhóm',
    thu_tu: 'Thứ tự',
    ma_ctdt: 'Mã CTĐT',
  };

  private static readonly NHAN_GIA_TRI: Record<string, string> = {
    UPCOMING: 'Sắp diễn ra',
    ONGOING: 'Đang diễn ra',
    CLOSED: 'Đã đóng',
    OPEN: 'Đang mở',
    CANCELLED: 'Đã hủy',
    SCHEDULED: 'Đã xếp lịch',
    DONE: 'Đã dạy',
    ACTIVE: 'Đang hiệu lực',
    LY_THUYET: 'Lý thuyết',
    THUC_HANH: 'Thực hành',
    THUC_TAP: 'Thực tập',
    DO_AN: 'Đồ án',
    ADMIN: 'Quản trị viên',
    GIANG_VIEN: 'Giảng viên',
    SINH_VIEN: 'Sinh viên',
    PHONG_DAO_TAO: 'Phòng Đào tạo',
    PHONG_KHAO_THI: 'Phòng Khảo thí',
    TRUONG_KHOA: 'Trưởng khoa',
  };

  danhSachThayDoi(detail: NhatKy): Array<{ nhan: string; truoc: string; sau: string }> {
    const cu = detail.gia_tri_cu ?? null;
    const moi = detail.gia_tri_moi ?? null;

    if (!cu && !moi) return [];

    // Trường hợp đặc biệt: ghi nhận mảng gán vai trò RBAC (`user_role`).
    if (Array.isArray(cu) || Array.isArray(moi)) {
      return [
        {
          nhan: 'Phân quyền vai trò',
          truoc: this.dinhDangGiaTri('assignments', cu),
          sau: this.dinhDangGiaTri('assignments', moi),
        },
      ];
    }

    const keys = Array.from(
      new Set([...Object.keys(cu ?? {}), ...Object.keys(moi ?? {})]),
    ).filter((k) => !NhatKyPage.TRUONG_BO_QUA.has(k));

    const dong: Array<{ nhan: string; truoc: string; sau: string }> = [];

    for (const key of keys) {
      const valCu = cu ? cu[key] : undefined;
      const valMoi = moi ? moi[key] : undefined;

      if (cu && moi && JSON.stringify(valCu) === JSON.stringify(valMoi)) {
        continue;
      }

      dong.push({
        nhan: NhatKyPage.NHAN_TRUONG[key] ?? key.replace(/_/g, ' '),
        truoc: cu ? this.dinhDangGiaTri(key, valCu) : '—',
        sau: moi ? this.dinhDangGiaTri(key, valMoi) : '—',
      });
    }

    return dong;
  }

  private dinhDangGiaTri(key: string, val: unknown): string {
    if (val === null || val === undefined || val === '') return '—';
    if (typeof val === 'boolean') {
      if (key === 'trang_thai') return val ? 'Hoạt động' : 'Đã khóa';
      return val ? 'Có' : 'Không';
    }
    if (typeof val === 'string') {
      return NhatKyPage.NHAN_GIA_TRI[val.toUpperCase()] ?? val;
    }
    if (typeof val === 'number') {
      return String(val);
    }
    if (Array.isArray(val)) {
      if (val.length === 0) return 'Không có';
      if (val.every((x) => typeof x === 'string' || typeof x === 'number')) {
        return key === 'permission_ids'
          ? `${val.length} quyền`
          : val.map((x) => NhatKyPage.NHAN_GIA_TRI[String(x).toUpperCase()] ?? String(x)).join(', ');
      }
      return `${val.length} mục`;
    }
    return 'Đã cập nhật';
  }
}
