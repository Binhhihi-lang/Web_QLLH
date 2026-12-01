import { ActivatedRoute, Router, provideRouter } from '@angular/router';
import { BehaviorSubject, of } from 'rxjs';
import { TestBed } from '@angular/core/testing';
import { AuthService } from '@core/auth/auth.service';
import { NguoiDung, VaiTro } from '@core/models/dao-tao.model';
import { environment } from '@env/environment';
import { LoginPage } from './login';

vi.mock('@env/environment', () => ({
  environment: {
    production: false,
    apiBaseUrl: 'http://localhost:8000/api',
    useMock: true,
  },
}));

describe('LoginPage', () => {
  const studentUser: NguoiDung = {
    id: 1,
    name: 'Sinh viên',
    email: 'student@example.com',
    avatar_url: null,
    vai_tro: 'SINH_VIEN',
    trang_thai: true,
    must_change_password: false,
    ho_so: null,
  };

  function taoTrang(vaiTroCong: VaiTro = 'SINH_VIEN', userDangNhap = studentUser) {
    const auth = {
      dangNhap: vi.fn(() => of(userDangNhap)),
      xoaPhien: vi.fn(),
    };
    const data$ = new BehaviorSubject<{ vaiTroCong: VaiTro }>({ vaiTroCong });

    TestBed.configureTestingModule({
      imports: [LoginPage],
      providers: [
        provideRouter([]),
        { provide: AuthService, useValue: auth },
        {
          provide: ActivatedRoute,
          useValue: {
            data: data$.asObservable(),
            snapshot: {
              data: { vaiTroCong },
              queryParamMap: { get: () => null },
            },
          },
        },
      ],
    });

    const fixture = TestBed.createComponent(LoginPage);
    fixture.detectChanges();
    return { auth, fixture, router: TestBed.inject(Router) };
  }

  it('does not render role switcher links and uses real student photo background by default', () => {
    const { fixture } = taoTrang('SINH_VIEN');
    const root = fixture.nativeElement as HTMLElement;

    expect(root.querySelector('.chon-cong')).toBeNull();
    expect(root.querySelector('a[href="/dang-nhap/admin"]')).toBeNull();
    expect(root.querySelector('a[href="/dang-nhap/giang-vien"]')).toBeNull();
    expect(root.querySelector('.gioi-thieu')?.getAttribute('style')).toContain('login-student-bg.jpg');
    expect(root.querySelector('label[for="tai-khoan"]')?.textContent).toContain('Mã sinh viên hoặc Email');
  });

  it('uses distinct real left background photos for GIANG_VIEN and ADMIN portals', () => {
    const gv = taoTrang('GIANG_VIEN', { ...studentUser, vai_tro: 'GIANG_VIEN' });
    expect((gv.fixture.nativeElement as HTMLElement).querySelector('.gioi-thieu')?.getAttribute('style')).toContain(
      'login-teacher-bg.jpg',
    );
    TestBed.resetTestingModule();

    const admin = taoTrang('ADMIN', { ...studentUser, vai_tro: 'ADMIN' });
    expect(
      (admin.fixture.nativeElement as HTMLElement).querySelector('.gioi-thieu')?.getAttribute('style'),
    ).toContain('login-admin-bg.jpg');
  });

  it('shows mock quick-fill button matching the active portal role', () => {
    environment.useMock = true;
    const { fixture } = taoTrang('SINH_VIEN');
    const root = fixture.nativeElement as HTMLElement;

    const nutSv = root.querySelector<HTMLButtonElement>('.tai-khoan-mau button')!;
    expect(nutSv).not.toBeNull();
    nutSv.click();
    fixture.detectChanges();

    expect(fixture.componentInstance.taiKhoan()).toBe('2000000');
    expect(fixture.componentInstance.matKhau()).toBe('QllhMock2026!');
  });

  it('hides the mock credentials block when running against the real backend', () => {
    environment.useMock = false;

    try {
      const { fixture } = taoTrang('ADMIN');
      const root = fixture.nativeElement as HTMLElement;

      expect(fixture.componentInstance.dangDungMock).toBe(false);
      expect(root.querySelector('.tai-khoan-mau')).toBeNull();
    } finally {
      environment.useMock = true;
    }
  });

  it('toggles password visibility with an accessible eye icon button', () => {
    const { fixture } = taoTrang();
    const root = fixture.nativeElement as HTMLElement;
    const password = root.querySelector<HTMLInputElement>('#mat-khau')!;
    const button = root.querySelector<HTMLButtonElement>('.hien')!;

    expect(password.type).toBe('password');
    expect(button.getAttribute('aria-label')).toBe('Hiện mật khẩu');

    button.click();
    fixture.detectChanges();

    expect(password.type).toBe('text');
    expect(button.getAttribute('aria-label')).toBe('Ẩn mật khẩu');
  });

  it('passes active portal role to AuthService.dangNhap and navigates to dashboard', () => {
    const { auth, fixture, router } = taoTrang('ADMIN', { ...studentUser, vai_tro: 'ADMIN' });
    const navSpy = vi.spyOn(router, 'navigateByUrl').mockResolvedValue(true);

    fixture.componentInstance.taiKhoan.set('admin@university.edu.vn');
    fixture.componentInstance.matKhau.set('secret');
    fixture.componentInstance.dangNhap(new Event('submit'));

    expect(auth.dangNhap).toHaveBeenCalledWith(
      'admin@university.edu.vn',
      'secret',
      false,
      'email',
      'ADMIN',
    );
    expect(navSpy).toHaveBeenCalledWith('/dashboard');
  });
});
