import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { forkJoin } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { Khoa, NguoiDung } from '@core/models/dao-tao.model';
import { KhoaNganhService } from '@core/services/khoa-nganh.service';
import { NguoiDungService } from '@core/services/nguoi-dung.service';
import {
  GanVaiTroItem,
  PhanQuyenService,
  QuyenRbac,
  VaiTroRbac,
} from '@core/services/phan-quyen.service';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppCard } from '@shared/ui/app-card';
import { AppToastService } from '@shared/ui/app-toast.service';
import { ConfirmDialog } from '@shared/ui/confirm-dialog';
import { LoadingState } from '@shared/ui/loading';
import { PageHeader } from '@shared/ui/page-header';
import { StatusBadge } from '@shared/ui/status-badge';

type TabRbac = 'vai-tro' | 'nguoi-dung';

const TEN_NHOM_QUYEN: Record<string, string> = {
  dao_tao: 'Đào tạo & Danh mục',
  hoc_vu: 'Học vụ & Lớp học phần',
  khao_thi: 'Khảo thí & Điểm',
  he_thong: 'Quản trị Hệ thống',
  ca_nhan: 'Cá nhân',
};

@Component({
  selector: 'app-phan-quyen',
  standalone: true,
  imports: [
    FormsModule,
    AppAlert,
    AppButton,
    AppCard,
    ConfirmDialog,
    LoadingState,
    PageHeader,
    StatusBadge,
  ],
  template: `
    <app-page-header
      title="Phân quyền RBAC"
      description="Quản lý vai trò, ma trận quyền hạn và phạm vi dữ liệu theo Khoa cho tài khoản."
    >
      @if (tab() === 'vai-tro') {
        <app-button variant="primary" (click)="moTaoVaiTro()">
          <span class="material-icons" aria-hidden="true">add</span>
          Thêm vai trò
        </app-button>
      }
    </app-page-header>

    <div class="thanh-tab" role="tablist" aria-label="Chế độ quản lý phân quyền">
      <button
        type="button"
        role="tab"
        [class.chon]="tab() === 'vai-tro'"
        [attr.aria-selected]="tab() === 'vai-tro'"
        (click)="doiTab('vai-tro')"
      >
        Vai trò & Ma trận quyền ({{ vaiTro().length }})
      </button>
      <button
        type="button"
        role="tab"
        [class.chon]="tab() === 'nguoi-dung'"
        [attr.aria-selected]="tab() === 'nguoi-dung'"
        (click)="doiTab('nguoi-dung')"
      >
        Gán vai trò & Phạm vi Khoa
      </button>
    </div>

    @if (loi()) {
      <app-alert muc="danger" title="Không thể tải dữ liệu phân quyền">{{ loi() }}</app-alert>
    }

    @if (dangTai()) {
      <app-loading-state label="Đang tải cấu hình vai trò và quyền hạn…" />
    } @else if (tab() === 'vai-tro') {
      <div class="luoi-rbac">
        <app-card title="Danh sách vai trò" subtitle="Chọn vai trò để chỉnh sửa quyền hạn">
          <div class="ds-vai-tro">
            @for (vt of vaiTro(); track vt.id) {
              <button
                type="button"
                class="muc-vai-tro"
                [class.dang-chon]="vaiTroDangChon()?.id === vt.id && !dangTaoMoi()"
                (click)="chonVaiTro(vt)"
              >
                <div class="dong-tren">
                  <strong>{{ vt.ten_vai_tro }}</strong>
                  <app-status-badge
                    [mau]="vt.la_he_thong ? 'info' : 'neutral'"
                    [label]="vt.la_he_thong ? 'Hệ thống' : 'Mở rộng'"
                  />
                </div>
                <small class="ma">{{ vt.ma_vai_tro }} · {{ vt.permissions.length }} quyền · {{ vt.so_nguoi_dung }} tài khoản</small>
              </button>
            }
          </div>
        </app-card>

        <app-card
          [title]="dangTaoMoi() ? 'Tạo vai trò mới' : (vaiTroDangChon()?.ten_vai_tro ?? 'Chi tiết vai trò')"
          [subtitle]="dangTaoMoi() ? 'Khai báo mã vai trò và chọn các quyền áp dụng.' : (vaiTroDangChon()?.mo_ta ?? '')"
        >
          @if (vaiTroDangChon() || dangTaoMoi()) {
            <form class="form-vai-tro" (submit)="luuVaiTro($event)">
              <div class="luoi-input">
                <label>
                  <span>Mã vai trò</span>
                  <input
                    type="text"
                    name="ma_vai_tro"
                    [ngModel]="formMa()"
                    (ngModelChange)="formMa.set($event)"
                    [disabled]="!dangTaoMoi()"
                    placeholder="VD: TRO_LY_KHOA"
                    required
                  />
                </label>
                <label>
                  <span>Tên vai trò</span>
                  <input
                    type="text"
                    name="ten_vai_tro"
                    [ngModel]="formTen()"
                    (ngModelChange)="formTen.set($event)"
                    placeholder="VD: Trợ lý khoa"
                    required
                  />
                </label>
              </div>
              <label>
                <span>Mô tả</span>
                <input
                  type="text"
                  name="mo_ta"
                  [ngModel]="formMoTa()"
                  (ngModelChange)="formMoTa.set($event)"
                  placeholder="Mô tả ngắn phạm vi công việc…"
                />
              </label>

              <div class="ma-tran-quyen">
                @if (laVaiTroAdminDangChon()) {
                  <app-alert muc="info" title="Vai trò Quản trị viên hệ thống">
                    Vai trò ADMIN luôn sở hữu toàn bộ quyền hạn của hệ thống và không thể gỡ bớt quyền.
                  </app-alert>
                }
                @for (nhom of nhomQuyen(); track nhom.ma) {
                  <section class="nhom-quyen">
                    <div class="nhom-dau">
                      <h4>{{ nhom.ten }}</h4>
                      <button
                        type="button"
                        class="chon-nhom"
                        [disabled]="laVaiTroAdminDangChon()"
                        (click)="chonTatCaNhom(nhom.items)"
                      >
                        {{ daChonDuNhom(nhom.items) ? 'Bỏ chọn tất cả' : 'Chọn tất cả' }}
                      </button>
                    </div>
                    <div class="ds-quyen">
                      @for (q of nhom.items; track q.id) {
                        <label class="o-quyen" [title]="q.ma_quyen">
                          <input
                            type="checkbox"
                            [checked]="quyenDangTick().has(q.id)"
                            [disabled]="laVaiTroAdminDangChon()"
                            (change)="doiQuyen(q.id)"
                          />
                          <span>
                            <strong>{{ q.ten_quyen }}</strong>
                          </span>
                        </label>
                      }
                    </div>
                  </section>
                }
              </div>

              <div class="chan-form">
                @if (!dangTaoMoi() && vaiTroDangChon() && !vaiTroDangChon()!.la_he_thong) {
                  <app-button variant="danger" type="button" (click)="vaiTroCanXoa.set(vaiTroDangChon())">
                    Xóa vai trò
                  </app-button>
                }
                <app-button variant="primary" type="submit" [loading]="dangLuu()">
                  {{ dangTaoMoi() ? 'Tạo vai trò' : 'Lưu thay đổi' }}
                </app-button>
              </div>
            </form>
          }
        </app-card>
      </div>
    } @else {
      <div class="luoi-rbac">
        <app-card title="Chọn người dùng" subtitle="Tìm theo họ tên hoặc email">
          <div class="tim-user">
            <input
              type="search"
              name="tim_nguoi_dung"
              aria-label="Tìm người dùng theo tên hoặc email"
              placeholder="Tìm tên, email…"
              [ngModel]="tuKhoaUser()"
              (ngModelChange)="timUser($event)"
            />
          </div>
          @if (dangTaiUser()) {
            <app-loading-state label="Đang tải danh sách người dùng…" padding="16px 0" />
          } @else {
            <div class="ds-vai-tro">
              @for (u of dsUser(); track u.id) {
                <button
                  type="button"
                  class="muc-vai-tro"
                  [class.dang-chon]="userDangChon()?.id === u.id"
                  (click)="chonUser(u)"
                >
                  <div class="dong-tren">
                    <strong>{{ u.name }}</strong>
                    <div class="nhom-badge-user">
                      @for (maRole of vaiTroHienThiCuaUser(u); track maRole) {
                        <app-status-badge [mau]="mauBadgeVaiTro(maRole)" [label]="maRole" />
                      }
                    </div>
                  </div>
                  <small class="ma">{{ u.email }}</small>
                </button>
              }
            </div>
          }
        </app-card>

        <app-card
          [title]="userDangChon() ? ('Phân quyền: ' + userDangChon()!.name) : 'Chọn tài khoản bên trái'"
          [subtitle]="userDangChon()?.email ?? 'Gán vai trò RBAC bổ sung và phạm vi Khoa (nếu có).'"
        >
          @if (userDangChon()) {
            @if (dangTaiUserRole()) {
              <app-loading-state label="Đang tải vai trò hiện có…" padding="16px 0" />
            } @else {
              <div class="gan-vai-tro">
                @if (userDangChon()!.vai_tro === 'SINH_VIEN') {
                  <app-alert muc="info" title="Giới hạn tài khoản sinh viên">
                    Tài khoản sinh viên không được phép gán các vai trò quản trị hoặc nghiệp vụ.
                  </app-alert>
                }
                @for (dong of banGan(); track $index) {
                  <div class="dong-gan">
                    <label>
                      <span>Vai trò</span>
                      <select
                        [ngModel]="dong.role_id"
                        (ngModelChange)="capNhatDongGan($index, 'role_id', +$event)"
                      >
                        @for (vt of vaiTro(); track vt.id) {
                          <option
                            [ngValue]="vt.id"
                            [disabled]="laVaiTroBiChanChoSinhVien(vt.ma_vai_tro)"
                          >
                            {{ vt.ten_vai_tro }} ({{ vt.ma_vai_tro }})
                          </option>
                        }
                      </select>
                    </label>
                    <label>
                      <span>
                        {{ canChonKhoa(dong.role_id) ? 'Phạm vi Khoa (bắt buộc)' : 'Phạm vi Khoa' }}
                      </span>
                      <select
                        [ngModel]="dong.khoa_id"
                        [disabled]="khoaBiKhoa(dong.role_id)"
                        (ngModelChange)="capNhatDongGan($index, 'khoa_id', $event === null ? null : +$event)"
                      >
                        @if (canChonKhoa(dong.role_id)) {
                          <option [ngValue]="null">-- Chọn Khoa (bắt buộc) --</option>
                        } @else {
                          <option [ngValue]="null">Toàn trường (không giới hạn Khoa)</option>
                        }
                        @for (k of dsKhoa(); track k.id) {
                          <option [ngValue]="k.id">{{ k.ma_khoa }} — {{ k.ten_khoa }}</option>
                        }
                      </select>
                    </label>
                    <app-button
                      variant="danger"
                      size="sm"
                      type="button"
                      [disabled]="banGan().length <= 1"
                      (click)="xoaDongGan($index)"
                    >
                      Gỡ
                    </app-button>
                  </div>
                }

                <div class="them-va-luu">
                  <app-button
                    variant="secondary"
                    type="button"
                    [disabled]="userDangChon()!.vai_tro === 'SINH_VIEN'"
                    (click)="themDongGan()"
                  >
                    <span class="material-icons" aria-hidden="true">add</span>
                    Thêm vai trò
                  </app-button>
                  <app-button variant="primary" type="button" [loading]="dangLuuUser()" (click)="luuPhanQuyenUser()">
                    Lưu phân quyền tài khoản
                  </app-button>
                </div>
              </div>
            }
          }
        </app-card>
      </div>
    }

    @if (vaiTroCanXoa(); as vt) {
      <app-confirm-dialog
        tieuDe="Xóa vai trò RBAC"
        [moTa]="'Bạn có chắc muốn xóa vai trò ' + vt.ten_vai_tro + ' (' + vt.ma_vai_tro + ')?'"
        nhanDongY="Xóa vai trò"
        [nguyHiem]="true"
        [dangXuLy]="dangXoa()"
        (dongY)="xacNhanXoaVaiTro()"
        (huy)="vaiTroCanXoa.set(null)"
      />
    }
  `,
  styles: `
    :host { display: block; }
    .thanh-tab { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .thanh-tab button {
      padding: 8px 14px; border-radius: var(--radius); border: 1px solid var(--color-border);
      background: var(--color-surface); color: var(--color-ink-muted); font: 600 var(--text-small) var(--font-body);
      cursor: pointer;
    }
    .thanh-tab button.chon {
      background: var(--color-primary); color: var(--color-on-primary); border-color: var(--color-primary);
    }
    .luoi-rbac { display: grid; grid-template-columns: minmax(260px, 360px) minmax(0, 1fr); gap: 16px; align-items: start; }
    .ds-vai-tro { display: grid; gap: 8px; }
    .muc-vai-tro {
      display: grid; gap: 4px; width: 100%; padding: 11px 12px; text-align: left;
      border-radius: var(--radius); border: 1px solid var(--color-border);
      background: var(--color-surface); color: var(--color-ink); cursor: pointer;
    }
    .muc-vai-tro:hover { background: var(--color-surface-alt); }
    .muc-vai-tro.dang-chon { background: var(--color-primary-soft); border-color: var(--color-primary); }
    .dong-tren { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .nhom-badge-user { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 4px; }
    .ma { color: var(--color-ink-muted); font-size: var(--text-caption); }
    .form-vai-tro { display: grid; gap: 14px; }
    .luoi-input { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .form-vai-tro label, .dong-gan label {
      display: grid; gap: 5px; font-size: var(--text-caption); font-weight: 600; color: var(--color-ink-muted);
    }
    .form-vai-tro input[type='text'], .tim-user input, .dong-gan select {
      width: 100%; min-width: 0; padding: 9px 11px; border: 1px solid var(--color-border);
      border-radius: var(--radius); background: var(--color-surface); color: var(--color-ink);
      font: 400 var(--text-small) var(--font-body);
    }
    .tim-user { margin-bottom: 12px; }
    .ma-tran-quyen { display: grid; gap: 12px; }
    .nhom-quyen { padding: 12px; border: 1px solid var(--color-border); border-radius: var(--radius); background: var(--color-surface-alt); }
    .nhom-dau { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .nhom-dau h4 { font-size: var(--text-small); color: var(--color-ink); }
    .chon-nhom {
      border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-primary);
      border-radius: var(--radius-sm); padding: 4px 8px; font-size: var(--text-caption); font-weight: 600; cursor: pointer;
    }
    .ds-quyen { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 8px; }
    .o-quyen {
      display: flex !important; align-items: flex-start; gap: 8px; padding: 8px;
      border-radius: var(--radius-sm); background: var(--color-surface); border: 1px solid var(--color-border-soft);
      cursor: pointer; font-weight: 500 !important;
    }
    .o-quyen strong { display: block; font-size: var(--text-caption); color: var(--color-ink); }
    .chan-form, .them-va-luu { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; padding-top: 8px; }
    .gan-vai-tro { display: grid; gap: 12px; }
    .dong-gan { display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: end; padding: 10px; border: 1px solid var(--color-border); border-radius: var(--radius); }
    @media (max-width: 900px) {
      .luoi-rbac, .luoi-input, .dong-gan { grid-template-columns: 1fr; }
    }
  `,
})
export class PhanQuyenPage {
  private readonly phanQuyenService = inject(PhanQuyenService);
  private readonly nguoiDungService = inject(NguoiDungService);
  private readonly khoaNganhService = inject(KhoaNganhService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(AppToastService);

  private readonly vaiTroToanTruong = new Set([
    'ADMIN',
    'PHONG_DAO_TAO',
    'PHONG_KHAO_THI',
    'GIANG_VIEN',
    'SINH_VIEN',
  ]);

  readonly tab = signal<TabRbac>('vai-tro');
  readonly dangTai = signal(true);
  readonly loi = signal<string | null>(null);
  readonly vaiTro = signal<VaiTroRbac[]>([]);
  readonly quyen = signal<QuyenRbac[]>([]);
  readonly vaiTroDangChon = signal<VaiTroRbac | null>(null);
  readonly dangTaoMoi = signal(false);
  readonly dangLuu = signal(false);
  readonly dangXoa = signal(false);
  readonly vaiTroCanXoa = signal<VaiTroRbac | null>(null);

  readonly formMa = signal('');
  readonly formTen = signal('');
  readonly formMoTa = signal('');
  readonly quyenDangTick = signal<Set<number>>(new Set());

  readonly dsKhoa = signal<Khoa[]>([]);
  readonly dsUser = signal<NguoiDung[]>([]);
  readonly tuKhoaUser = signal('');
  readonly dangTaiUser = signal(false);
  readonly userDangChon = signal<NguoiDung | null>(null);
  readonly dangTaiUserRole = signal(false);
  readonly dangLuuUser = signal(false);
  readonly banGan = signal<Array<{ role_id: number; khoa_id: number | null }>>([]);

  readonly laVaiTroAdminDangChon = computed(
    () => !this.dangTaoMoi() && this.vaiTroDangChon()?.ma_vai_tro === 'ADMIN',
  );

  readonly nhomQuyen = computed(() => {
    const nhom = new Map<string, QuyenRbac[]>();
    for (const q of this.quyen()) {
      const ds = nhom.get(q.nhom) ?? [];
      ds.push(q);
      nhom.set(q.nhom, ds);
    }
    return Array.from(nhom.entries()).map(([ma, items]) => ({
      ma,
      ten: TEN_NHOM_QUYEN[ma] ?? ma,
      items,
    }));
  });

  constructor() {
    this.taiDuLieuGoc();
  }

  private taiDuLieuGoc(): void {
    this.dangTai.set(true);
    this.loi.set(null);
    forkJoin({
      roles: this.phanQuyenService.layDanhSachVaiTro(),
      permissions: this.phanQuyenService.layDanhSachQuyen(),
      khoa: this.khoaNganhService.layDanhSachKhoa({ per_page: 100 }),
    }).subscribe({
      next: ({ roles, permissions, khoa }) => {
        this.vaiTro.set(roles);
        this.quyen.set(permissions);
        this.dsKhoa.set(khoa.data);
        if (roles.length > 0 && !this.vaiTroDangChon()) {
          this.chonVaiTro(roles[0]);
        }
        this.dangTai.set(false);
      },
      error: () => {
        this.loi.set('Không tải được dữ liệu vai trò & phân quyền.');
        this.dangTai.set(false);
      },
    });
  }

  doiTab(tab: TabRbac): void {
    this.tab.set(tab);
    if (tab === 'nguoi-dung' && this.dsUser().length === 0) {
      this.taiDanhSachUser();
    }
  }

  chonVaiTro(vt: VaiTroRbac): void {
    this.dangTaoMoi.set(false);
    this.vaiTroDangChon.set(vt);
    this.formMa.set(vt.ma_vai_tro);
    this.formTen.set(vt.ten_vai_tro);
    this.formMoTa.set(vt.mo_ta ?? '');
    this.quyenDangTick.set(new Set(vt.permissions.map((p) => p.id)));
  }

  moTaoVaiTro(): void {
    this.tab.set('vai-tro');
    this.dangTaoMoi.set(true);
    this.vaiTroDangChon.set(null);
    this.formMa.set('');
    this.formTen.set('');
    this.formMoTa.set('');
    this.quyenDangTick.set(new Set());
  }

  doiQuyen(id: number): void {
    this.quyenDangTick.update((set) => {
      const moi = new Set(set);
      if (moi.has(id)) moi.delete(id);
      else moi.add(id);
      return moi;
    });
  }

  daChonDuNhom(items: QuyenRbac[]): boolean {
    const daTick = this.quyenDangTick();
    return items.length > 0 && items.every((i) => daTick.has(i.id));
  }

  chonTatCaNhom(items: QuyenRbac[]): void {
    this.quyenDangTick.update((set) => {
      const moi = new Set(set);
      const daDu = items.every((i) => moi.has(i.id));
      for (const i of items) {
        if (daDu) moi.delete(i.id);
        else moi.add(i.id);
      }
      return moi;
    });
  }

  luuVaiTro(event: Event): void {
    event.preventDefault();
    if (this.dangLuu()) return;
    this.dangLuu.set(true);
    const permissionIds = Array.from(this.quyenDangTick());

    const obs = this.dangTaoMoi()
      ? this.phanQuyenService.taoVaiTro({
          ma_vai_tro: this.formMa(),
          ten_vai_tro: this.formTen(),
          mo_ta: this.formMoTa() || null,
          permission_ids: permissionIds,
        })
      : this.phanQuyenService.capNhatVaiTro(this.vaiTroDangChon()!.id, {
          ten_vai_tro: this.formTen(),
          mo_ta: this.formMoTa() || null,
          permission_ids: permissionIds,
        });

    obs.subscribe({
      next: (vt) => {
        this.dangLuu.set(false);
        this.toast.hien(this.dangTaoMoi() ? 'Đã tạo vai trò mới.' : 'Đã cập nhật vai trò.', 'success');
        this.phanQuyenService.layDanhSachVaiTro().subscribe((roles) => {
          this.vaiTro.set(roles);
          const capNhat = roles.find((r) => r.id === vt.id) ?? vt;
          this.chonVaiTro(capNhat);
        });
      },
      error: (err: { error?: { message?: string } }) => {
        this.dangLuu.set(false);
        this.toast.hien(err.error?.message ?? 'Không thể lưu vai trò.', 'danger');
      },
    });
  }

  xacNhanXoaVaiTro(): void {
    const vt = this.vaiTroCanXoa();
    if (!vt || this.dangXoa()) return;
    this.dangXoa.set(true);
    this.phanQuyenService.xoaVaiTro(vt.id).subscribe({
      next: () => {
        this.dangXoa.set(false);
        this.vaiTroCanXoa.set(null);
        this.toast.hien('Đã xóa vai trò.', 'success');
        this.phanQuyenService.layDanhSachVaiTro().subscribe((roles) => {
          this.vaiTro.set(roles);
          if (roles.length > 0) this.chonVaiTro(roles[0]);
        });
      },
      error: (err: { error?: { message?: string } }) => {
        this.dangXoa.set(false);
        this.vaiTroCanXoa.set(null);
        this.toast.hien(err.error?.message ?? 'Không thể xóa vai trò.', 'danger');
      },
    });
  }

  timUser(q: string): void {
    this.tuKhoaUser.set(q);
    this.taiDanhSachUser();
  }

  private taiDanhSachUser(): void {
    this.dangTaiUser.set(true);
    this.nguoiDungService
      .layDanhSach({ page: 1, per_page: 25, q: this.tuKhoaUser() || undefined })
      .subscribe({
        next: (res) => {
          this.dsUser.set(res.data);
          this.dangTaiUser.set(false);
        },
        error: () => this.dangTaiUser.set(false),
      });
  }

  chonUser(u: NguoiDung): void {
    this.userDangChon.set(u);
    this.dangTaiUserRole.set(true);
    this.phanQuyenService.layPhanQuyenNguoiDung(u.id).subscribe({
      next: (res) => {
        this.banGan.set(
          res.assignments.map((a: GanVaiTroItem) => ({
            role_id: a.role_id,
            khoa_id: a.khoa_id ?? null,
          })),
        );
        this.dangTaiUserRole.set(false);
      },
      error: () => this.dangTaiUserRole.set(false),
    });
  }

  vaiTroHienThiCuaUser(u: NguoiDung): string[] {
    const rbac = u.vai_tro_rbac ?? [];
    return rbac.length > 0 ? rbac : [u.vai_tro];
  }

  mauBadgeVaiTro(maRole: string): 'info' | 'warning' | 'success' | 'neutral' {
    if (maRole === 'ADMIN') return 'info';
    if (maRole === 'TRUONG_KHOA') return 'warning';
    if (maRole === 'PHONG_DAO_TAO' || maRole === 'PHONG_KHAO_THI') return 'success';
    return 'neutral';
  }

  laVaiTroBiChanChoSinhVien(maRole: string): boolean {
    return this.userDangChon()?.vai_tro === 'SINH_VIEN' && maRole !== 'SINH_VIEN';
  }

  maVaiTroTheoId(roleId: number): string {
    return this.vaiTro().find((r) => r.id === roleId)?.ma_vai_tro ?? '';
  }

  canChonKhoa(roleId: number): boolean {
    return this.maVaiTroTheoId(roleId) === 'TRUONG_KHOA';
  }

  khoaBiKhoa(roleId: number): boolean {
    return this.vaiTroToanTruong.has(this.maVaiTroTheoId(roleId));
  }

  themDongGan(): void {
    const roleMacDinh = this.vaiTro()[0]?.id;
    if (!roleMacDinh) return;
    this.banGan.update((ds) => [...ds, { role_id: roleMacDinh, khoa_id: null }]);
  }

  xoaDongGan(idx: number): void {
    if (this.banGan().length <= 1) return;
    this.banGan.update((ds) => ds.filter((_, i) => i !== idx));
  }

  capNhatDongGan(idx: number, field: 'role_id' | 'khoa_id', value: number | null): void {
    this.banGan.update((ds) =>
      ds.map((item, i) => {
        if (i !== idx) return item;
        if (field === 'role_id' && value !== null) {
          const khoaMoi = this.khoaBiKhoa(value) ? null : item.khoa_id;
          return { ...item, role_id: value, khoa_id: khoaMoi };
        }
        return { ...item, [field]: value };
      }),
    );
  }

  luuPhanQuyenUser(): void {
    const u = this.userDangChon();
    if (!u || this.dangLuuUser()) return;

    const dsGan = this.banGan();
    if (dsGan.length === 0) {
      this.toast.hien('Tài khoản phải có ít nhất một vai trò.', 'warning');
      return;
    }

    const thieuKhoa = dsGan.some((d) => this.canChonKhoa(d.role_id) && d.khoa_id === null);
    if (thieuKhoa) {
      this.toast.hien('Vai trò Trưởng khoa bắt buộc phải chọn phạm vi Khoa cụ thể.', 'warning');
      return;
    }

    this.dangLuuUser.set(true);
    this.phanQuyenService.capNhatPhanQuyenNguoiDung(u.id, dsGan).subscribe({
      next: (res) => {
        this.dangLuuUser.set(false);
        this.toast.hien('Đã cập nhật phân quyền người dùng.', 'success');

        const vaiTroMoi = Array.from(
          new Set(
            res.assignments
              .map((a) => a.ma_vai_tro)
              .filter((m): m is string => Boolean(m)),
          ),
        );

        this.dsUser.update((list) =>
          list.map((item) =>
            item.id === u.id
              ? { ...item, vai_tro_rbac: vaiTroMoi, quyen: res.quyen, pham_vi_khoa_ids: res.pham_vi_khoa_ids }
              : item,
          ),
        );
        this.userDangChon.update((cur) =>
          cur && cur.id === u.id
            ? { ...cur, vai_tro_rbac: vaiTroMoi, quyen: res.quyen, pham_vi_khoa_ids: res.pham_vi_khoa_ids }
            : cur,
        );

        this.phanQuyenService.layDanhSachVaiTro().subscribe((roles) => this.vaiTro.set(roles));

        if (u.id === this.auth.nguoiDung()?.id) {
          this.auth.layNguoiDung().subscribe();
        }
      },
      error: (err: { error?: { message?: string } }) => {
        this.dangLuuUser.set(false);
        this.toast.hien(err.error?.message ?? 'Không thể cập nhật phân quyền.', 'danger');
      },
    });
  }
}
