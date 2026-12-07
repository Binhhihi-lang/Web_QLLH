import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router } from '@angular/router';
import { finalize, map } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { TAI_KHOAN_DANG_NHAP_MOCK } from '@core/mock/registry/auth.registry';
import { VaiTro } from '@core/models/dao-tao.model';
import { environment } from '@env/environment';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { BrandLogo } from '@shared/ui/brand-logo';

interface CauHinhCongDangNhap {
  vaiTro: VaiTro;
  duongDan: string;
  tenTab: string;
  nhanCong: string;
  tieuDePhai: string;
  moTaPhai: string;
  tieuDeTrai: string;
  moTaTrai: string;
  nhanTaiKhoan: string;
  placeholderTaiKhoan: string;
  goiYInput: string;
  anhNen: string;
  lopPhuGradient: string;
  mauChinh: string;
  mauMem: string;
}

const CAU_HINH_CONG: Record<VaiTro, CauHinhCongDangNhap> = {
  SINH_VIEN: {
    vaiTro: 'SINH_VIEN',
    duongDan: '/dang-nhap/sinh-vien',
    tenTab: 'Sinh viên',
    nhanCong: 'Cổng Sinh viên',
    tieuDePhai: 'Đăng nhập Sinh viên',
    moTaPhai: 'Sử dụng mã sinh viên hoặc email trường cấp cùng mật khẩu để đăng nhập.',
    tieuDeTrai: 'Học tập chủ động mỗi ngày',
    moTaTrai: 'Lịch học, đăng ký học phần và bảng điểm tập trung.',
    nhanTaiKhoan: 'Mã sinh viên hoặc Email',
    placeholderTaiKhoan: 'SV2026001 hoặc sv@university.edu.vn',
    goiYInput: 'Chỉ tài khoản có vai trò Sinh viên mới được phép truy cập cổng này.',
    anhNen: '/images/login-student-bg.jpg?v=2',
    lopPhuGradient:
      'linear-gradient(180deg, rgba(15, 23, 42, 0.35) 0%, rgba(15, 23, 42, 0.04) 45%, rgba(15, 23, 42, 0.62) 100%)',
    mauChinh: '#1d4ed8',
    mauMem: 'rgba(29, 78, 216, 0.12)',
  },
  GIANG_VIEN: {
    vaiTro: 'GIANG_VIEN',
    duongDan: '/dang-nhap/giang-vien',
    tenTab: 'Giảng viên',
    nhanCong: 'Cổng Giảng viên',
    tieuDePhai: 'Đăng nhập Giảng viên',
    moTaPhai: 'Nhập email công vụ của giảng viên và mật khẩu để truy cập không gian giảng dạy.',
    tieuDeTrai: 'Giảng dạy & quản lý lớp hiệu quả',
    moTaTrai: 'Lịch dạy, điểm danh và bảng điểm lớp học phần.',
    nhanTaiKhoan: 'Email giảng viên',
    placeholderTaiKhoan: 'giangvien@university.edu.vn',
    goiYInput: 'Chỉ tài khoản có vai trò Giảng viên mới được phép truy cập cổng này.',
    anhNen: '/images/login-teacher-bg.jpg',
    lopPhuGradient:
      'linear-gradient(180deg, rgba(6, 53, 46, 0.35) 0%, rgba(6, 53, 46, 0.04) 45%, rgba(6, 53, 46, 0.62) 100%)',
    mauChinh: '#0f766e',
    mauMem: 'rgba(15, 118, 110, 0.12)',
  },
  ADMIN: {
    vaiTro: 'ADMIN',
    duongDan: '/dang-nhap/admin',
    tenTab: 'Quản trị viên',
    nhanCong: 'Cổng Quản trị',
    tieuDePhai: 'Đăng nhập Quản trị viên',
    moTaPhai: 'Sử dụng tài khoản email quản trị để điều hành danh mục đào tạo và học vụ.',
    tieuDeTrai: 'Điều hành đào tạo tập trung',
    moTaTrai: 'Quản lý chương trình, lớp học phần và học vụ toàn trường.',
    nhanTaiKhoan: 'Email quản trị viên',
    placeholderTaiKhoan: 'admin@university.edu.vn',
    goiYInput: 'Chỉ tài khoản có vai trò Quản trị viên mới được phép truy cập cổng này.',
    anhNen: '/images/login-admin-bg.jpg',
    lopPhuGradient:
      'linear-gradient(180deg, rgba(11, 30, 61, 0.35) 0%, rgba(11, 30, 61, 0.04) 45%, rgba(11, 30, 61, 0.62) 100%)',
    mauChinh: '#0f4c81',
    mauMem: 'rgba(15, 76, 129, 0.12)',
  },
};

/**
 * Trang đăng nhập tách 3 cổng riêng biệt theo đường dẫn (SCR-01):
 * - `/dang-nhap/sinh-vien` (SINH_VIEN)
 * - `/dang-nhap/giang-vien` (GIANG_VIEN)
 * - `/dang-nhap/admin` (ADMIN)
 *
 * Mỗi cổng có ảnh nền bên trái riêng, không hiển thị chọn vai trò trên màn hình đăng nhập
 * và bắt buộc tài khoản đăng nhập phải khớp đúng vai trò của đường dẫn đó.
 */
@Component({
  selector: 'app-login',
  standalone: true,
  imports: [AppAlert, AppButton, BrandLogo],
  template: `
    <div
      class="trang"
      [style.--portal-primary]="cauHinh().mauChinh"
      [style.--portal-soft]="cauHinh().mauMem"
    >
      <!-- Cột trái: ảnh nền & nhận diện riêng theo từng vai trò -->
      <aside
        class="gioi-thieu"
        [style.background-image]="nenCotTrai()"
      >
        <div class="thuong-hieu">
          <app-brand-logo [size]="42" />
          <div class="thuong-hieu-chu">
            <strong>QLLH Portal</strong>
            <span>Hệ thống quản lý lớp học</span>
          </div>
        </div>

        <div class="loi-ich">
          <p class="nhan-khu-vuc">{{ cauHinh().nhanCong }}</p>
          <h2>{{ cauHinh().tieuDeTrai }}</h2>
          <p>{{ cauHinh().moTaTrai }}</p>
        </div>

        <p class="chan-trang">© 2026 Hệ thống quản lý lớp học (QLLH)</p>
      </aside>

      <!-- Cột phải: form đăng nhập cố định theo vai trò của đường dẫn -->
      <main class="form-vung">
        <div class="form-hop">
          <div class="dau">
            <span class="nhan-he-thong">{{ cauHinh().nhanCong }}</span>
            <h1>{{ cauHinh().tieuDePhai }}</h1>
            <p>{{ cauHinh().moTaPhai }}</p>
          </div>

          @if (dangDungMock && taiKhoanMauTheoCong().length > 0) {
            <aside class="tai-khoan-mau" aria-label="Tài khoản thử nghiệm">
              <strong>Điền nhanh tài khoản {{ cauHinh().tenTab.toLowerCase() }}</strong>
              <div class="nut-mau-hang">
                @for (tk of taiKhoanMauTheoCong(); track tk.taiKhoan) {
                  <button type="button" (click)="dienTaiKhoanMau(tk)">
                    {{ tk.taiKhoan }}
                  </button>
                }
              </div>
            </aside>
          }

          @if (loi()) {
            <app-alert muc="danger" title="Đăng nhập không thành công">{{ loi() }}</app-alert>
          }

          <form (submit)="dangNhap($event)">
            <div class="o-nhap">
              <label for="tai-khoan">{{ cauHinh().nhanTaiKhoan }}</label>
              <input
                id="tai-khoan"
                [type]="vaiTroCong() === 'SINH_VIEN' ? 'text' : 'email'"
                name="tai-khoan"
                autocomplete="username"
                [placeholder]="cauHinh().placeholderTaiKhoan"
                [value]="taiKhoan()"
                (input)="taiKhoan.set($any($event.target).value)"
                required
              />
              <small class="goi-y-cong">{{ cauHinh().goiYInput }}</small>
            </div>

            <div class="o-nhap">
              <div class="nhan-hang">
                <label for="mat-khau">Mật khẩu</label>
                <span class="ho-tro-mat-khau">Quên mật khẩu? Liên hệ quản trị viên.</span>
              </div>
              <div class="o-mat-khau">
                <input
                  id="mat-khau"
                  [type]="hienMatKhau() ? 'text' : 'password'"
                  name="mat-khau"
                  autocomplete="current-password"
                  placeholder="Nhập mật khẩu"
                  [value]="matKhau()"
                  (input)="matKhau.set($any($event.target).value)"
                  required
                />
                <button
                  type="button"
                  class="hien"
                  (click)="hienMatKhau.update((v) => !v)"
                  [attr.aria-label]="hienMatKhau() ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                  [attr.aria-pressed]="hienMatKhau()"
                >
                  @if (hienMatKhau()) {
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                      <path
                        d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.8 10.8 0 0112 5c6.4 0 10 7 10 7a15.8 15.8 0 01-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.6 10.6 0 004.1-.8"
                      />
                    </svg>
                  } @else {
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                      <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  }
                </button>
              </div>
            </div>

            <label class="ghi-nho">
              <input type="checkbox" [checked]="ghiNho()" (change)="ghiNho.update((v) => !v)" />
              Ghi nhớ đăng nhập
            </label>

            <app-button type="submit" variant="primary" [loading]="dangGui()">
              <span class="material-icons" aria-hidden="true">login</span>
              Đăng nhập vào cổng {{ cauHinh().tenTab }}
            </app-button>
          </form>

          <p class="ho-tro">Chưa có tài khoản? Liên hệ phòng đào tạo hoặc quản trị viên để được cấp.</p>
        </div>
      </main>
    </div>
  `,
  styles: `
    :host {
      display: block;
      height: 100vh;
    }

    .trang {
      --portal-primary: var(--color-primary);
      --portal-soft: var(--color-primary-soft);
      display: grid;
      grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
      height: 100%;
    }

    /* ---------- Cột trái: Ảnh nền theo vai trò ---------- */
    .gioi-thieu {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 38px 44px;
      background-color: var(--color-sidebar-bottom);
      background-position: center;
      background-size: cover;
      background-repeat: no-repeat;
      color: #ffffff;
      overflow: hidden;
    }

    .thuong-hieu,
    .loi-ich,
    .chan-trang {
      position: relative;
      z-index: 1;
    }

    .thuong-hieu {
      display: flex;
      align-items: center;
      gap: 12px;
      font-family: var(--font-heading);
    }

    .thuong-hieu-chu {
      display: flex;
      flex-direction: column;
      gap: 1px;
    }

    .thuong-hieu-chu strong {
      font-size: 16px;
      font-weight: 700;
      letter-spacing: -0.01em;
    }

    .thuong-hieu-chu span {
      font-size: 12.5px;
      color: rgba(255, 255, 255, 0.78);
    }

    .loi-ich {
      margin-top: auto;
      margin-bottom: 18px;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
    }

    .nhan-khu-vuc {
      color: #e0f2fe;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      margin: 0 0 6px;
    }

    .loi-ich h2 {
      font-size: 28px;
      font-weight: 700;
      line-height: 1.25;
      letter-spacing: -0.4px;
      margin: 0 0 6px;
    }

    .loi-ich p {
      font-size: 14.5px;
      line-height: 1.5;
      color: rgba(255, 255, 255, 0.92);
      max-width: 420px;
      margin: 0;
    }

    .chan-trang {
      font-size: 12px;
      color: rgba(255, 255, 255, 0.78);
      text-shadow: 0 1px 6px rgba(0, 0, 0, 0.45);
      margin: 0;
    }

    /* ---------- Cột phải ---------- */
    .form-vung {
      display: grid;
      place-items: center;
      padding: 32px 24px;
      background: var(--color-bg);
      overflow-y: auto;
    }

    .form-hop {
      width: 100%;
      max-width: 420px;
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .dau h1 {
      font-size: 25px;
      font-weight: 700;
      color: var(--color-ink);
      margin: 8px 0 0;
    }

    .nhan-he-thong {
      display: inline-flex;
      padding: 5px 10px;
      border-radius: 999px;
      background: var(--portal-soft);
      color: var(--portal-primary);
      font-size: 12px;
      font-weight: 700;
    }

    .tai-khoan-mau {
      display: flex;
      flex-direction: column;
      gap: 9px;
      padding: 12px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface-alt);
      color: var(--color-ink-muted);
      font-size: 12px;
    }

    .tai-khoan-mau strong {
      color: var(--color-ink);
    }

    .nut-mau-hang {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .tai-khoan-mau button {
      border: 1px solid rgba(15, 76, 129, 0.28);
      border-radius: var(--radius-sm);
      padding: 6px 10px;
      background: var(--portal-soft);
      color: var(--portal-primary);
      font: inherit;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease;
    }

    .tai-khoan-mau button:hover {
      background: var(--portal-primary);
      color: var(--color-on-primary);
    }

    .dau p {
      margin: 5px 0 0;
      font-size: var(--text-small);
      color: var(--color-ink-muted);
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .o-nhap {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .goi-y-cong {
      font-size: 11.5px;
      color: var(--color-ink-muted);
    }

    .nhan-hang {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 10px;
    }

    label {
      font-size: var(--text-small);
      font-weight: 600;
      color: var(--color-ink);
    }

    .ho-tro-mat-khau {
      font-size: 12.5px;
      color: var(--color-ink-muted);
    }

    input[type='email'],
    input[type='password'],
    input[type='text'] {
      font-family: var(--font-body);
      font-size: var(--text-body);
      padding: 10px 13px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      outline: none;
      width: 100%;
      transition:
        border-color var(--dur) var(--ease),
        box-shadow var(--dur) var(--ease);
    }

    input:focus {
      border-color: var(--portal-primary);
      box-shadow: 0 0 0 3px var(--portal-soft);
    }

    .o-mat-khau {
      position: relative;
    }

    .o-mat-khau input {
      padding-right: 56px;
    }

    .hien {
      position: absolute;
      top: 50%;
      right: 6px;
      transform: translateY(-50%);
      display: grid;
      place-items: center;
      width: 42px;
      height: 36px;
      padding: 0 4px;
      border: none;
      border-radius: var(--radius-sm);
      background: transparent;
      color: var(--portal-primary);
      cursor: pointer;
    }

    .hien svg {
      width: 20px;
      height: 20px;
      fill: none;
      stroke: currentColor;
      stroke-linecap: round;
      stroke-linejoin: round;
      stroke-width: 1.7;
    }

    .hien:hover {
      background: var(--color-surface-alt);
      color: var(--color-ink);
    }

    .ghi-nho {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: var(--text-small);
      font-weight: 400;
      color: var(--color-ink-muted);
      cursor: pointer;
    }

    .ghi-nho input {
      width: 15px;
      height: 15px;
      accent-color: var(--portal-primary);
      cursor: pointer;
    }

    app-button {
      display: block;
    }

    app-button ::ng-deep button {
      width: 100%;
    }

    .ho-tro {
      margin: 0;
      font-size: 12.5px;
      color: var(--color-ink-subtle);
      text-align: center;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 900px) {
      .trang {
        grid-template-columns: minmax(0, 1fr);
      }

      .gioi-thieu {
        gap: 20px;
        padding: 20px 24px;
      }

      .loi-ich,
      .chan-trang {
        display: none;
      }

      .form-vung {
        align-items: start;
      }
    }

    @media (max-width: 480px) {
      .gioi-thieu {
        padding: 16px;
      }

      .form-vung {
        padding: 24px 16px;
      }
    }
  `,
})
export class LoginPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  readonly dangDungMock = environment.useMock;

  readonly vaiTroCong = toSignal(
    this.route.data.pipe(map((data) => (data['vaiTroCong'] as VaiTro | undefined) ?? this.suyRaVaiTroTuUrl())),
    { initialValue: (this.route.snapshot.data?.['vaiTroCong'] as VaiTro | undefined) ?? this.suyRaVaiTroTuUrl() },
  );

  readonly cauHinh = computed(() => CAU_HINH_CONG[this.vaiTroCong()]);
  readonly nenCotTrai = computed(
    () => `${this.cauHinh().lopPhuGradient}, url('${this.cauHinh().anhNen}')`,
  );
  readonly taiKhoanMauTheoCong = computed(() =>
    TAI_KHOAN_DANG_NHAP_MOCK.filter((tk) => tk.vaiTro === this.vaiTroCong()),
  );

  readonly taiKhoan = signal('');
  readonly matKhau = signal('');
  readonly ghiNho = signal(false);
  readonly hienMatKhau = signal(false);
  readonly dangGui = signal(false);
  readonly loi = signal<string | null>(null);

  dienTaiKhoanMau(tk: (typeof TAI_KHOAN_DANG_NHAP_MOCK)[number]): void {
    this.taiKhoan.set(tk.taiKhoan);
    this.matKhau.set(tk.matKhau);
  }

  dangNhap(suKien: Event): void {
    suKien.preventDefault();
    if (this.dangGui()) return;

    const tenDangNhap = this.taiKhoan().trim();
    const cong = this.vaiTroCong();
    const loaiTaiKhoan: 'email' | 'ma_sv' =
      cong === 'SINH_VIEN' && !tenDangNhap.includes('@') ? 'ma_sv' : 'email';

    this.loi.set(null);
    this.dangGui.set(true);
    this.auth
      .dangNhap(tenDangNhap, this.matKhau(), this.ghiNho(), loaiTaiKhoan, cong)
      .pipe(finalize(() => this.dangGui.set(false)))
      .subscribe({
        next: (nguoiDung) => {
          const returnUrl = this.route.snapshot.queryParamMap.get('returnUrl');
          const den = nguoiDung.must_change_password
            ? '/doi-mat-khau'
            : this.laDuongDanNoiBo(returnUrl)
              ? returnUrl
              : '/dashboard';
          void this.router.navigateByUrl(den);
        },
        error: (loi: unknown) => this.loi.set(this.thongBaoLoi(loi)),
      });
  }

  private suyRaVaiTroTuUrl(): VaiTro {
    const url = this.router.url;
    if (url.includes('/dang-nhap/admin')) return 'ADMIN';
    if (url.includes('/dang-nhap/giang-vien')) return 'GIANG_VIEN';
    return 'SINH_VIEN';
  }

  private laDuongDanNoiBo(duongDan: string | null): duongDan is string {
    return (
      !!duongDan &&
      duongDan.startsWith('/') &&
      !duongDan.startsWith('//') &&
      !duongDan.startsWith('/dang-nhap')
    );
  }

  private thongBaoLoi(loi: unknown): string {
    if (!(loi instanceof HttpErrorResponse))
      return 'Không thể đăng nhập lúc này. Vui lòng thử lại.';
    if (loi.status === 401) return 'Thông tin đăng nhập hoặc mật khẩu không chính xác.';
    if (loi.status === 403) {
      const msg = loi.error?.message;
      return typeof msg === 'string' && msg.trim()
        ? msg
        : 'Tài khoản đang bị khóa hoặc không thuộc cổng đăng nhập này.';
    }
    if (loi.status === 429) return 'Bạn đã thử quá nhiều lần. Vui lòng chờ rồi thử lại.';

    const message = loi.error?.message;
    return typeof message === 'string' && message.trim()
      ? message
      : 'Không thể kết nối máy chủ. Vui lòng thử lại.';
  }
}
