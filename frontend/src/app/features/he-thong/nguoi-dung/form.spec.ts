import { ActivatedRoute, Router } from '@angular/router';
import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { Khoa, NguoiDung } from '@core/models/dao-tao.model';
import { KhoaNganhService } from '@core/services/khoa-nganh.service';
import { NguoiDungService } from '@core/services/nguoi-dung.service';
import { PhanQuyenService, VaiTroRbac } from '@core/services/phan-quyen.service';
import { NguoiDungForm } from './form';

describe('NguoiDungForm', () => {
  let fixture: ReturnType<typeof TestBed.createComponent<NguoiDungForm>>;
  let routeId: string | null;
  let service: {
    layMot: ReturnType<typeof vi.fn>;
    taoMoi: ReturnType<typeof vi.fn>;
    capNhat: ReturnType<typeof vi.fn>;
  };
  let phanQuyenService: {
    layDanhSachVaiTro: ReturnType<typeof vi.fn>;
  };
  let khoaNganhService: {
    layDanhSachKhoa: ReturnType<typeof vi.fn>;
  };
  let router: { navigate: ReturnType<typeof vi.fn> };
  let auth: {
    nguoiDung: ReturnType<typeof signal<NguoiDung | null>>;
    dongBoNguoiDungHienTai: ReturnType<typeof vi.fn>;
  };

  const mockRoles: VaiTroRbac[] = [
    {
      id: 1,
      ma_vai_tro: 'ADMIN',
      ten_vai_tro: 'Quản trị viên',
      mo_ta: null,
      la_he_thong: true,
      so_nguoi_dung: 1,
      permissions: [],
    },
    {
      id: 2,
      ma_vai_tro: 'GIANG_VIEN',
      ten_vai_tro: 'Giảng viên',
      mo_ta: null,
      la_he_thong: true,
      so_nguoi_dung: 5,
      permissions: [],
    },
    {
      id: 3,
      ma_vai_tro: 'SINH_VIEN',
      ten_vai_tro: 'Sinh viên',
      mo_ta: null,
      la_he_thong: true,
      so_nguoi_dung: 20,
      permissions: [],
    },
    {
      id: 4,
      ma_vai_tro: 'PHONG_DAO_TAO',
      ten_vai_tro: 'Phòng Đào tạo',
      mo_ta: null,
      la_he_thong: true,
      so_nguoi_dung: 2,
      permissions: [],
    },
    {
      id: 5,
      ma_vai_tro: 'TRUONG_KHOA',
      ten_vai_tro: 'Trưởng khoa',
      mo_ta: null,
      la_he_thong: true,
      so_nguoi_dung: 1,
      permissions: [],
    },
  ];

  const mockKhoa: Khoa[] = [
    {
      id: 10,
      ma_khoa: 'CNTT',
      ten_khoa: 'Công nghệ thông tin',
      mo_ta: null,
      so_nganh: 3,
      trang_thai: true,
      da_xoa: false,
    },
  ];

  beforeEach(() => {
    routeId = null;
    service = {
      layMot: vi.fn(),
      taoMoi: vi.fn(),
      capNhat: vi.fn(),
    };
    phanQuyenService = {
      layDanhSachVaiTro: vi.fn(() => of(mockRoles)),
    };
    khoaNganhService = {
      layDanhSachKhoa: vi.fn(() => of({ data: mockKhoa })),
    };
    router = { navigate: vi.fn().mockResolvedValue(true) };
    auth = {
      nguoiDung: signal<NguoiDung | null>({
        id: 4,
        name: 'Người dùng hiện tại',
        email: 'user@example.edu.vn',
        avatar_url: null,
        vai_tro: 'ADMIN',
        trang_thai: true,
        must_change_password: false,
        ho_so: null,
      }),
      dongBoNguoiDungHienTai: vi.fn(),
    };
    TestBed.configureTestingModule({
      imports: [NguoiDungForm],
      providers: [
        { provide: Router, useValue: router },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => routeId } } } },
        { provide: NguoiDungService, useValue: service },
        { provide: PhanQuyenService, useValue: phanQuyenService },
        { provide: KhoaNganhService, useValue: khoaNganhService },
        { provide: AuthService, useValue: auth },
      ],
    });
    fixture = TestBed.createComponent(NguoiDungForm);
    fixture.detectChanges();
  });

  it('loads all RBAC roles and requires name, email and role before creating an account', () => {
    const roleOptions = fixture.nativeElement.querySelectorAll(
      '#nguoi-dung-role-0 option',
    ) as NodeListOf<HTMLOptionElement>;
    expect(roleOptions.length).toBe(mockRoles.length + 1);
    expect(fixture.nativeElement.textContent).toContain('Phòng Đào tạo (PHONG_DAO_TAO)');
    expect(fixture.nativeElement.textContent).toContain('Trưởng khoa (TRUONG_KHOA)');

    fixture.componentInstance.luu(new Event('submit'));
    fixture.detectChanges();

    expect(service.taoMoi).not.toHaveBeenCalled();
    expect(fixture.componentInstance.loiTruong('name')).toBeTruthy();
    expect(fixture.componentInstance.loiTruong('email')).toBeTruthy();
    expect(fixture.nativeElement.textContent).toContain('Vui lòng chọn vai trò.');
  });

  it('creates an account with RBAC role assignments and exposes its one-time password', () => {
    service.taoMoi.mockReturnValue(
      of({
        id: 8,
        name: 'Cán bộ đào tạo',
        email: 'new@example.edu.vn',
        avatar_url: null,
        vai_tro: 'ADMIN',
        vai_tro_rbac: ['PHONG_DAO_TAO', 'TRUONG_KHOA'],
        trang_thai: true,
        must_change_password: true,
        ho_so: null,
        mat_khau_ban_dau: 'temporary-password',
      }),
    );
    const form = fixture.componentInstance;
    form.name.set('Cán bộ đào tạo');
    form.email.set('new@example.edu.vn');
    form.banGan.set([
      { role_id: 4, khoa_id: null },
      { role_id: 5, khoa_id: 10 },
    ]);

    form.luu(new Event('submit'));

    expect(service.taoMoi).toHaveBeenCalledWith({
      name: 'Cán bộ đào tạo',
      email: 'new@example.edu.vn',
      assignments: [
        { role_id: 4, khoa_id: null },
        { role_id: 5, khoa_id: 10 },
      ],
      trang_thai: true,
    });
    expect(form.matKhauBanDau()).toBe('temporary-password');
  });

  it('requires selecting a faculty scope when TRUONG_KHOA is chosen', () => {
    const form = fixture.componentInstance;
    form.name.set('Trưởng khoa CNTT');
    form.email.set('tk@example.edu.vn');
    form.banGan.set([{ role_id: 5, khoa_id: null }]);

    form.luu(new Event('submit'));
    fixture.detectChanges();

    expect(service.taoMoi).not.toHaveBeenCalled();
    expect(form.loiVaiTro()).toContain('phạm vi Khoa');
  });

  it('loads and updates an existing user with its RBAC assignments', () => {
    const user = {
      id: 4,
      name: 'Người dùng hiện tại',
      email: 'user@example.edu.vn',
      avatar_url: null,
      vai_tro: 'ADMIN' as const,
      vai_tro_rbac: ['ADMIN'],
      assignments: [{ role_id: 1, ma_vai_tro: 'ADMIN', ten_vai_tro: 'Quản trị viên', khoa_id: null }],
      trang_thai: true,
      must_change_password: false,
      ho_so: null,
    };
    service.layMot.mockReturnValue(of(user));
    service.capNhat.mockReturnValue(of({ ...user, avatar_url: 'https://example.com/new.jpg' }));
    fixture.destroy();
    routeId = '4';
    fixture = TestBed.createComponent(NguoiDungForm);
    fixture.detectChanges();

    expect(service.layMot).toHaveBeenCalledWith(4);
    fixture.componentInstance.name.set('Người dùng đã sửa');
    fixture.componentInstance.avatarUrl.set('https://example.com/new.jpg');
    fixture.componentInstance.luu(new Event('submit'));

    expect(service.capNhat).toHaveBeenCalledWith(
      4,
      expect.objectContaining({
        name: 'Người dùng đã sửa',
        assignments: [{ role_id: 1, khoa_id: null }],
        avatar_url: 'https://example.com/new.jpg',
      }),
    );
    expect(auth.dongBoNguoiDungHienTai).toHaveBeenCalledWith(
      expect.objectContaining({ avatar_url: 'https://example.com/new.jpg' }),
    );
    expect(router.navigate).toHaveBeenCalledWith(['/nguoi-dung']);
  });

  it('does not open a creation form for an invalid edit id', () => {
    fixture.destroy();
    routeId = '0';
    fixture = TestBed.createComponent(NguoiDungForm);
    fixture.detectChanges();

    expect(fixture.componentInstance.dangSua()).toBe(true);
    expect(fixture.componentInstance.loiTai()).toContain('không hợp lệ');
    expect(service.taoMoi).not.toHaveBeenCalled();
  });

  it('traps keyboard focus inside the one-time password dialog', () => {
    fixture.componentInstance.matKhauBanDau.set('temporary-password');
    fixture.detectChanges();
    const buttons = fixture.nativeElement.querySelectorAll(
      'app-button button',
    ) as NodeListOf<HTMLButtonElement>;
    buttons[0].focus();
    const backward = new KeyboardEvent('keydown', {
      key: 'Tab',
      shiftKey: true,
      cancelable: true,
    });

    fixture.componentInstance.giuFocusTrongHop(backward);

    expect(backward.defaultPrevented).toBe(true);
    expect(document.activeElement).toBe(buttons[1]);
  });
});
