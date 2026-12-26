import { HttpErrorResponse } from '@angular/common/http';
import {
  Component,
  ElementRef,
  HostListener,
  computed,
  effect,
  inject,
  signal,
  viewChild,
} from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { catchError, forkJoin, of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { Khoa } from '@core/models/dao-tao.model';
import { KhoaNganhService } from '@core/services/khoa-nganh.service';
import {
  NguoiDungInput,
  NguoiDungService,
  VaiTroNguoiDung,
} from '@core/services/nguoi-dung.service';
import { PhanQuyenService, VaiTroRbac } from '@core/services/phan-quyen.service';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { AvatarInput } from '@shared/ui/avatar-input';
import { FormField } from '@shared/ui/form-field';
import { PageHeader } from '@shared/ui/page-header';

@Component({
  selector: 'app-nguoi-dung-form',
  standalone: true,
  imports: [AppAlert, AppButton, AvatarInput, FormField, PageHeader, RouterLink],
  template: `
    @if (matKhauBanDau(); as matKhau) {
      <div class="lop-phu">
        <section
          #hopMatKhau
          class="hop-mat-khau"
          role="dialog"
          aria-modal="true"
          aria-labelledby="mat-khau-title"
        >
          <span class="material-icons bieu-tuong" aria-hidden="true">verified_user</span>
          <h2 id="mat-khau-title" tabindex="-1" #tieuDeMatKhau>Đã tạo tài khoản</h2>
          <p>
            Mật khẩu chỉ hiển thị một lần. Hãy sao chép và gửi an toàn cho người dùng; họ cần đổi
            mật khẩu ở lần đăng nhập đầu tiên.
          </p>
          <code>{{ matKhau }}</code>
          @if (loiSaoChep()) {
            <app-alert muc="warning">{{ loiSaoChep() }}</app-alert>
          } @else if (daSaoChep()) {
            <app-alert muc="success">Đã sao chép mật khẩu.</app-alert>
          }
          <div class="hanh-dong">
            <app-button variant="secondary" (click)="saoChep(matKhau)"
              >Sao chép mật khẩu</app-button
            >
            <app-button variant="primary" (click)="veDanhSach()"
              >Đã ghi lại, về danh sách</app-button
            >
          </div>
        </section>
      </div>
    } @else {
      <app-page-header
        [title]="dangSua() ? 'Sửa người dùng' : 'Thêm người dùng'"
        [description]="
          dangSua()
            ? 'Cập nhật thông tin tài khoản và phân quyền vai trò.'
            : 'Tạo tài khoản và gán vai trò RBAC tương ứng trong hệ thống.'
        "
      >
        <a class="nut-quay-lai" routerLink="/nguoi-dung">
          <span class="material-icons" aria-hidden="true">arrow_back</span>
          Danh sách người dùng
        </a>
      </app-page-header>

      @if (dangTai()) {
        <div class="dang-tai" role="status">Đang tải thông tin người dùng…</div>
      } @else if (loiTai()) {
        <app-alert muc="danger" title="Không tải được người dùng">
          {{ loiTai() }}
          <a routerLink="/nguoi-dung">Quay lại danh sách</a>
        </app-alert>
      } @else {
        <form class="form" (submit)="luu($event)" novalidate>
          @if (loiChung()) {
            <app-alert muc="danger" title="Chưa thể lưu tài khoản">{{ loiChung() }}</app-alert>
          }

          <section class="nhom-truong" aria-labelledby="thong-tin-tai-khoan">
            <div class="dau-nhom">
              <h2 id="thong-tin-tai-khoan">Thông tin tài khoản</h2>
              <p>Các trường có dấu * là bắt buộc.</p>
            </div>
            <div class="luoi">
              <app-form-field
                id="nguoi-dung-name"
                nhan="Họ và tên"
                goiY="Nhập họ tên đầy đủ"
                [giaTri]="name()"
                [loi]="loiTruong('name')"
                [daCham]="daGui()"
                [batBuoc]="true"
                (giaTriChange)="name.set($event)"
              />
              <app-form-field
                id="nguoi-dung-email"
                loai="email"
                nhan="Email đăng nhập"
                goiY="ten@university.edu.vn"
                [giaTri]="email()"
                [loi]="loiTruong('email')"
                [daCham]="daGui()"
                [batBuoc]="true"
                (giaTriChange)="email.set($event)"
              />
              <label class="truong" for="nguoi-dung-status">
                <span>Trạng thái tài khoản</span>
                <select
                  id="nguoi-dung-status"
                  [value]="trangThai() ? 'true' : 'false'"
                  (change)="doiTrangThai($event)"
                >
                  <option value="true">Đang hoạt động</option>
                  <option value="false">Đã khóa</option>
                </select>
              </label>
              <app-avatar-input
                id="avatar-nguoi-dung"
                nhan="Ảnh đại diện tài khoản"
                [giaTri]="avatarUrl()"
                [tenGoiY]="name()"
                [loi]="loiTruong('avatar_url')"
                (giaTriChange)="avatarUrl.set($event)"
              />
            </div>
          </section>

          <section class="nhom-truong" aria-labelledby="thong-tin-vai-tro">
            <div class="dau-nhom dau-nhom-ngang">
              <div>
                <h2 id="thong-tin-vai-tro">Vai trò &amp; Phạm vi Khoa <b class="sao" aria-hidden="true">*</b></h2>
                <p>Chọn một hoặc nhiều vai trò RBAC từ danh sách vai trò của hệ thống.</p>
              </div>
              <app-button
                variant="secondary"
                size="sm"
                type="button"
                [disabled]="laTaiKhoanSinhVien()"
                (click)="themDongVaiTro()"
              >
                <span class="material-icons" aria-hidden="true">add</span>
                Thêm vai trò
              </app-button>
            </div>

            @if (laTaiKhoanSinhVien()) {
              <app-alert muc="info">
                Tài khoản sinh viên chỉ được mang vai trò Sinh viên, không thể gán kèm vai trò quản trị hoặc nghiệp vụ.
              </app-alert>
            }

            <div class="ds-gan-vai-tro">
              @for (dong of banGan(); track $index) {
                <div class="dong-gan">
                  <label class="truong" [for]="'nguoi-dung-role-' + $index">
                    <span>Vai trò <b aria-hidden="true">*</b></span>
                    <select
                      [id]="'nguoi-dung-role-' + $index"
                      [value]="dong.role_id || ''"
                      [disabled]="hoSo()?.loai === 'sinh_vien'"
                      [attr.aria-invalid]="daGui() && !!loiVaiTro()"
                      (change)="doiRoleDong($index, $event)"
                    >
                      <option value="">Chọn vai trò</option>
                      @for (vt of dsVaiTro(); track vt.id) {
                        <option
                          [value]="vt.id"
                          [disabled]="laVaiTroBiChan(vt.ma_vai_tro)"
                        >
                          {{ vt.ten_vai_tro }} ({{ vt.ma_vai_tro }})
                        </option>
                      }
                    </select>
                  </label>

                  <label class="truong" [for]="'nguoi-dung-khoa-' + $index">
                    <span>
                      {{ canChonKhoa(dong.role_id) ? 'Phạm vi Khoa (bắt buộc)' : 'Phạm vi Khoa' }}
                      @if (canChonKhoa(dong.role_id)) {
                        <b aria-hidden="true">*</b>
                      }
                    </span>
                    <select
                      [id]="'nguoi-dung-khoa-' + $index"
                      [value]="dong.khoa_id ?? ''"
                      [disabled]="khoaBiKhoa(dong.role_id)"
                      (change)="doiKhoaDong($index, $event)"
                    >
                      @if (canChonKhoa(dong.role_id)) {
                        <option value="">-- Chọn Khoa (bắt buộc) --</option>
                      } @else {
                        <option value="">Toàn trường (không giới hạn Khoa)</option>
                      }
                      @for (k of dsKhoa(); track k.id) {
                        <option [value]="k.id">{{ k.ma_khoa }} — {{ k.ten_khoa }}</option>
                      }
                    </select>
                  </label>

                  <app-button
                    variant="danger"
                    size="sm"
                    type="button"
                    [disabled]="banGan().length <= 1 || hoSo()?.loai === 'sinh_vien'"
                    (click)="xoaDongVaiTro($index)"
                  >
                    Gỡ
                  </app-button>
                </div>
              }
            </div>

            @if (daGui() && loiVaiTro()) {
              <span class="loi-truong loi-vai-tro">{{ loiVaiTro() }}</span>
            }
          </section>

          @if (hoSo()) {
            <app-alert muc="info">
              Tài khoản đang liên kết hồ sơ
              {{ hoSo()!.loai === 'sinh_vien' ? 'sinh viên' : 'giảng viên' }}
              <strong>{{ hoSo()!.ho_ten }}</strong>
              ({{ hoSo()!.ma_sv ?? hoSo()!.ma_gv }}). Việc sửa hồ sơ thực hiện tại màn hình tương
              ứng.
            </app-alert>
          }
          @if (!dangSua()) {
            <app-alert muc="info">
              Hệ thống tự tạo mật khẩu ban đầu và chỉ hiển thị một lần sau khi lưu.
            </app-alert>
          }
          <div class="hanh-dong">
            <a class="nut-huy" routerLink="/nguoi-dung">
              <span class="material-icons" aria-hidden="true">close</span>
              Hủy
            </a>
            <app-button type="submit" [loading]="dangLuu()">
              <span class="material-icons" aria-hidden="true">{{ dangSua() ? 'save' : 'add' }}</span>
              {{ dangSua() ? 'Lưu thay đổi' : 'Tạo người dùng' }}
            </app-button>
          </div>
        </form>
      }
    }
  `,
  styles: `
    :host {
      display: block;
      max-width: 920px;
      margin: 0 auto;
    }
    .nut-quay-lai,
    .nut-huy {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--color-primary);
      text-decoration: none;
      font-size: var(--text-small);
    }
    .form {
      display: grid;
      gap: 16px;
    }
    .nhom-truong {
      padding: 18px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
    }
    .dau-nhom {
      margin-bottom: 16px;
    }
    .dau-nhom h2 {
      margin: 0;
      font-size: var(--text-h3);
    }
    .dau-nhom p {
      margin: 5px 0 0;
      color: var(--color-ink-muted);
      font-size: var(--text-small);
    }
    .dau-nhom-ngang {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .sao {
      color: var(--color-danger);
    }
    .ds-gan-vai-tro {
      display: grid;
      gap: 12px;
      margin-top: 12px;
    }
    .dong-gan {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
      gap: 12px;
      align-items: end;
      padding: 12px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface-alt);
    }
    .loi-vai-tro {
      display: block;
      margin-top: 8px;
      font-size: var(--text-small);
    }
    .luoi {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }
    .truong {
      display: grid;
      align-content: start;
      gap: 5px;
      color: var(--color-ink);
      font-size: var(--text-small);
    }
    .truong b {
      color: var(--color-danger);
    }
    .truong select {
      min-height: 40px;
      padding: 8px 10px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
    }
    .truong select:focus {
      outline: 3px solid var(--color-primary-soft);
      border-color: var(--color-primary);
    }
    .loi-truong {
      color: var(--color-danger);
    }
    .goi-y {
      color: var(--color-ink-muted);
    }
    .hanh-dong {
      display: flex;
      justify-content: flex-end;
      align-items: center;
      gap: 12px;
    }
    .dang-tai {
      padding: 24px;
      color: var(--color-ink-muted);
      text-align: center;
    }
    .lop-phu {
      position: fixed;
      inset: 0;
      z-index: 1000;
      display: grid;
      place-items: center;
      padding: 16px;
      background: rgb(0 0 0 / 45%);
    }
    .hop-mat-khau {
      display: grid;
      gap: 14px;
      width: min(100%, 520px);
      padding: 24px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
    }
    .hop-mat-khau h2,
    .hop-mat-khau p {
      margin: 0;
    }
    .hop-mat-khau p {
      color: var(--color-ink-muted);
      line-height: var(--leading-normal);
    }
    .hop-mat-khau code {
      overflow-wrap: anywhere;
      padding: 12px;
      border-radius: var(--radius);
      background: var(--color-surface-alt);
      font-size: 1.1rem;
    }
    .bieu-tuong {
      color: var(--color-success);
      font-size: 32px;
    }
    @media (max-width: 640px) {
      .luoi,
      .dong-gan {
        grid-template-columns: 1fr;
      }
      .nhom-truong {
        padding: 14px;
      }
      .hanh-dong {
        align-items: stretch;
        flex-direction: column-reverse;
      }
      .hanh-dong > * {
        justify-content: center;
      }
    }
  `,
})
export class NguoiDungForm {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly service = inject(NguoiDungService);
  private readonly phanQuyenService = inject(PhanQuyenService);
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

  private readonly idParam = this.route.snapshot.paramMap.get('id');
  readonly id = this.layId(this.idParam);
  readonly dangSua = computed(() => this.idParam !== null);
  readonly name = signal('');
  readonly email = signal('');
  readonly vaiTro = signal<VaiTroNguoiDung | ''>('');
  readonly dsVaiTro = signal<VaiTroRbac[]>([]);
  readonly dsKhoa = signal<Khoa[]>([]);
  readonly banGan = signal<Array<{ role_id: number; khoa_id: number | null }>>([
    { role_id: 0, khoa_id: null },
  ]);
  readonly trangThai = signal(true);
  readonly avatarUrl = signal<string | null>(null);
  private avatarBanDau: string | null = null;
  readonly hoSo = signal<{
    loai: 'sinh_vien' | 'giang_vien';
    ho_ten: string;
    ma_sv?: string;
    ma_gv?: string;
  } | null>(null);
  readonly dangTai = signal(false);
  readonly dangLuu = signal(false);
  readonly daGui = signal(false);
  readonly loiTai = signal<string | null>(null);
  readonly loiChung = signal<string | null>(null);
  readonly loiApi = signal<Record<string, string[]>>({});
  readonly matKhauBanDau = signal<string | null>(null);
  readonly daSaoChep = signal(false);
  readonly loiSaoChep = signal<string | null>(null);
  private readonly hopMatKhau = viewChild<ElementRef<HTMLElement>>('hopMatKhau');
  private readonly tieuDeMatKhau = viewChild<ElementRef<HTMLHeadingElement>>('tieuDeMatKhau');

  readonly laTaiKhoanSinhVien = computed(() => {
    if (this.hoSo()?.loai === 'sinh_vien') return true;
    const ds = this.dsVaiTro();
    return this.banGan().some((d) => ds.find((v) => v.id === d.role_id)?.ma_vai_tro === 'SINH_VIEN');
  });

  constructor() {
    effect(() => {
      if (this.matKhauBanDau()) this.tieuDeMatKhau()?.nativeElement.focus();
    });
    if (this.idParam !== null && this.id === null) {
      this.loiTai.set('Mã người dùng không hợp lệ.');
    } else {
      this.taiDuLieuKhoiTao();
    }
  }

  doiTrangThai(event: Event): void {
    this.trangThai.set((event.target as HTMLSelectElement).value === 'true');
  }

  doiRoleDong(index: number, event: Event): void {
    const raw = (event.target as HTMLSelectElement).value;
    const roleId = raw ? Number(raw) : 0;
    const role = this.dsVaiTro().find((v) => v.id === roleId);
    const laToanTruong = role ? this.vaiTroToanTruong.has(role.ma_vai_tro) : false;

    this.banGan.update((ds) => {
      const capNhat = ds.map((item, i) =>
        i === index ? { role_id: roleId, khoa_id: laToanTruong ? null : item.khoa_id } : item,
      );
      if (role?.ma_vai_tro === 'SINH_VIEN') {
        return [{ role_id: roleId, khoa_id: null }];
      }
      return capNhat;
    });
  }

  doiKhoaDong(index: number, event: Event): void {
    const raw = (event.target as HTMLSelectElement).value;
    const khoaId = raw ? Number(raw) : null;
    this.banGan.update((ds) =>
      ds.map((item, i) => (i === index ? { ...item, khoa_id: khoaId } : item)),
    );
  }

  themDongVaiTro(): void {
    if (this.laTaiKhoanSinhVien()) return;
    this.banGan.update((ds) => [...ds, { role_id: 0, khoa_id: null }]);
  }

  xoaDongVaiTro(index: number): void {
    if (this.banGan().length <= 1) return;
    this.banGan.update((ds) => ds.filter((_, i) => i !== index));
  }

  canChonKhoa(roleId: number): boolean {
    return this.dsVaiTro().find((v) => v.id === roleId)?.ma_vai_tro === 'TRUONG_KHOA';
  }

  khoaBiKhoa(roleId: number): boolean {
    if (!roleId) return true;
    const role = this.dsVaiTro().find((v) => v.id === roleId);
    return role ? this.vaiTroToanTruong.has(role.ma_vai_tro) : true;
  }

  laVaiTroBiChan(maVaiTro: string): boolean {
    return this.hoSo()?.loai === 'sinh_vien' && maVaiTro !== 'SINH_VIEN';
  }

  loiVaiTro(): string {
    const loiApi = this.loiApi()['assignments']?.[0] ?? this.loiApi()['vai_tro']?.[0];
    if (loiApi) return loiApi;

    const hopLe = this.banGan().filter((d) => d.role_id > 0);
    if (hopLe.length === 0) return 'Vui lòng chọn vai trò.';

    const ds = this.dsVaiTro();
    const cacMa = hopLe
      .map((d) => ds.find((v) => v.id === d.role_id)?.ma_vai_tro)
      .filter((m): m is string => Boolean(m));

    if (cacMa.includes('SINH_VIEN') && new Set(cacMa).size > 1) {
      return 'Tài khoản sinh viên không thể gán kèm vai trò khác.';
    }

    if (hopLe.some((d) => this.canChonKhoa(d.role_id) && !d.khoa_id)) {
      return 'Vai trò Trưởng khoa bắt buộc phải chọn phạm vi Khoa.';
    }

    return '';
  }

  loiTruong(truong: string): string {
    if (!this.daGui()) return '';
    const loiApi = this.loiApi()[truong]?.[0];
    if (loiApi) return loiApi;
    if (truong === 'name' && !this.name().trim()) return 'Vui lòng nhập họ tên.';
    if (truong === 'name' && this.name().trim().length > 255) {
      return 'Họ tên không được vượt quá 255 ký tự.';
    }
    if (truong === 'email') {
      if (!this.email().trim()) return 'Vui lòng nhập email.';
      if (this.email().trim().length > 255) return 'Email không được vượt quá 255 ký tự.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email())) return 'Email không hợp lệ.';
    }
    return '';
  }

  luu(event: Event): void {
    event.preventDefault();
    this.daGui.set(true);
    this.loiApi.set({});
    this.loiChung.set(null);
    if (this.loiTruong('name') || this.loiTruong('email') || this.loiVaiTro()) return;

    const assignments = this.banGan()
      .filter((d) => d.role_id > 0)
      .map((d) => ({
        role_id: d.role_id,
        khoa_id: this.khoaBiKhoa(d.role_id) ? null : d.khoa_id,
      }));

    const duLieu: NguoiDungInput = {
      name: this.name().trim(),
      email: this.email().trim(),
      assignments,
      trang_thai: this.trangThai(),
      ...(this.avatarUrl() !== this.avatarBanDau ? { avatar_url: this.avatarUrl() } : {}),
    };
    this.dangLuu.set(true);
    if (this.id) {
      this.service.capNhat(this.id, duLieu).subscribe({
        next: (user) => {
          if (this.auth.nguoiDung()?.id === this.id) {
            this.auth.dongBoNguoiDungHienTai({
              name: user.name,
              email: user.email,
              avatar_url: user.avatar_url ?? null,
              vai_tro_rbac: user.vai_tro_rbac,
              ten_vai_tro_rbac: user.ten_vai_tro_rbac,
              quyen: user.quyen,
              pham_vi_khoa_ids: user.pham_vi_khoa_ids,
            });
          }
          this.dangLuu.set(false);
          this.toast.hien('Cập nhật tài khoản thành công.', 'success');
          void this.router.navigate(['/nguoi-dung']);
        },
        error: (error: HttpErrorResponse) => this.xuLyLoiLuu(error),
      });
    } else {
      this.service.taoMoi(duLieu).subscribe({
        next: (user) => {
          this.dangLuu.set(false);
          this.toast.hien('Tạo tài khoản thành công.', 'success');
          this.matKhauBanDau.set(user.mat_khau_ban_dau);
        },
        error: (error: HttpErrorResponse) => this.xuLyLoiLuu(error),
      });
    }
  }

  veDanhSach(): void {
    void this.router.navigate(['/nguoi-dung']);
  }

  async saoChep(matKhau: string): Promise<void> {
    try {
      await navigator.clipboard.writeText(matKhau);
      this.daSaoChep.set(true);
      this.loiSaoChep.set(null);
    } catch {
      this.daSaoChep.set(false);
      this.loiSaoChep.set(
        'Trình duyệt không cho phép sao chép. Hãy chọn và sao chép mật khẩu thủ công.',
      );
    }
  }

  @HostListener('document:keydown', ['$event'])
  giuFocusTrongHop(event: KeyboardEvent): void {
    if (!this.matKhauBanDau() || event.key !== 'Tab') return;
    const dialog = this.hopMatKhau()?.nativeElement;
    if (!dialog) return;
    const buttons = Array.from(
      dialog.querySelectorAll<HTMLElement>('button:not(:disabled), a[href], input:not(:disabled)'),
    );
    const first = buttons[0];
    const last = buttons[buttons.length - 1];
    const active = document.activeElement;
    if (event.shiftKey && (active === first || active === this.tieuDeMatKhau()?.nativeElement)) {
      event.preventDefault();
      last?.focus();
    } else if (!event.shiftKey && active === last) {
      event.preventDefault();
      first?.focus();
    }
  }

  private layId(param: string | null): number | null {
    if (param === null) return null;
    const id = Number(param);
    return Number.isInteger(id) && id > 0 ? id : null;
  }

  private taiDuLieuKhoiTao(): void {
    this.dangTai.set(true);
    const roles$ = this.phanQuyenService.layDanhSachVaiTro().pipe(catchError(() => of([])));
    const khoa$ = this.khoaNganhService
      .layDanhSachKhoa({ per_page: 100 })
      .pipe(catchError(() => of({ data: [] as Khoa[] })));

    if (!this.id) {
      forkJoin({ roles: roles$, khoa: khoa$ }).subscribe({
        next: ({ roles, khoa }) => {
          this.dsVaiTro.set(roles);
          this.dsKhoa.set(khoa.data);
          this.dangTai.set(false);
        },
        error: () => {
          this.dangTai.set(false);
        },
      });
      return;
    }

    forkJoin({
      roles: roles$,
      khoa: khoa$,
      user: this.service.layMot(this.id),
    }).subscribe({
      next: ({ roles, khoa, user }) => {
        this.dsVaiTro.set(roles);
        this.dsKhoa.set(khoa.data);
        this.name.set(user.name);
        this.email.set(user.email);
        this.vaiTro.set(user.vai_tro);
        this.trangThai.set(user.trang_thai);
        this.avatarUrl.set(user.avatar_url ?? null);
        this.avatarBanDau = user.avatar_url ?? null;
        this.hoSo.set(user.ho_so);

        if (user.assignments && user.assignments.length > 0) {
          this.banGan.set(
            user.assignments.map((a) => ({ role_id: a.role_id, khoa_id: a.khoa_id ?? null })),
          );
        } else {
          const cacMa = user.vai_tro_rbac?.length ? user.vai_tro_rbac : [user.vai_tro];
          const khop = cacMa
            .map((ma) => roles.find((r) => r.ma_vai_tro === ma))
            .filter((r): r is VaiTroRbac => Boolean(r))
            .map((r) => ({ role_id: r.id, khoa_id: null as number | null }));
          this.banGan.set(khop.length > 0 ? khop : [{ role_id: 0, khoa_id: null }]);
        }

        this.dangTai.set(false);
      },
      error: (error: HttpErrorResponse) => {
        this.loiTai.set(error.error?.message ?? 'Không tải được thông tin người dùng.');
        this.dangTai.set(false);
      },
    });
  }

  private xuLyLoiLuu(error: HttpErrorResponse): void {
    this.dangLuu.set(false);
    this.loiApi.set(error.error?.errors ?? {});
    const msg = error.error?.message ?? 'Không lưu được tài khoản.';
    this.loiChung.set(msg);
    this.toast.hien(msg, 'danger');
  }
}
