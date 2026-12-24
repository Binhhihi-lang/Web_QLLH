import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { Khoa, NguoiDung } from '@core/models/dao-tao.model';
import { KhoaNganhService } from '@core/services/khoa-nganh.service';
import { NguoiDungService } from '@core/services/nguoi-dung.service';
import {
  PhanQuyenService,
  QuyenRbac,
  VaiTroRbac,
} from '@core/services/phan-quyen.service';
import { AppToastService } from '@shared/ui/app-toast.service';
import { PhanQuyenPage } from './phan-quyen';

describe('PhanQuyenPage — RBAC & Data Scope', () => {
  let fixture: ComponentFixture<PhanQuyenPage>;
  let component: PhanQuyenPage;
  let toast: { hien: ReturnType<typeof vi.fn> };
  let phanQuyenService: {
    layDanhSachVaiTro: ReturnType<typeof vi.fn>;
    layDanhSachQuyen: ReturnType<typeof vi.fn>;
    taoVaiTro: ReturnType<typeof vi.fn>;
    capNhatVaiTro: ReturnType<typeof vi.fn>;
    xoaVaiTro: ReturnType<typeof vi.fn>;
    layPhanQuyenNguoiDung: ReturnType<typeof vi.fn>;
    capNhatPhanQuyenNguoiDung: ReturnType<typeof vi.fn>;
  };
  let authStub: {
    nguoiDung: ReturnType<typeof signal<NguoiDung | null>>;
    layNguoiDung: ReturnType<typeof vi.fn>;
  };

  const quyenMau: QuyenRbac[] = [
    { id: 1, ma_quyen: 'roles.manage', nhom: 'he_thong', ten_quyen: 'Quản lý vai trò', mo_ta: null },
    { id: 2, ma_quyen: 'sections.view', nhom: 'hoc_vu', ten_quyen: 'Xem lớp học phần', mo_ta: null },
  ];

  const vaiTroMau: VaiTroRbac[] = [
    { id: 1, ma_vai_tro: 'ADMIN', ten_vai_tro: 'Quản trị viên', mo_ta: null, la_he_thong: true, so_nguoi_dung: 1, permissions: quyenMau },
    { id: 2, ma_vai_tro: 'GIANG_VIEN', ten_vai_tro: 'Giảng viên', mo_ta: null, la_he_thong: true, so_nguoi_dung: 1, permissions: [quyenMau[1]] },
    { id: 3, ma_vai_tro: 'SINH_VIEN', ten_vai_tro: 'Sinh viên', mo_ta: null, la_he_thong: true, so_nguoi_dung: 1, permissions: [quyenMau[1]] },
    { id: 4, ma_vai_tro: 'TRUONG_KHOA', ten_vai_tro: 'Trưởng khoa', mo_ta: null, la_he_thong: false, so_nguoi_dung: 0, permissions: [quyenMau[1]] },
  ];

  const khoaMau: Khoa[] = [
    { id: 10, ma_khoa: 'CNTT', ten_khoa: 'Công nghệ thông tin', mo_ta: null, trang_thai: true, da_xoa: false, so_nganh: 5 },
  ];

  const gvUser: NguoiDung = {
    id: 20,
    name: 'Nguyễn Văn Giảng',
    email: 'giangvien@example.com',
    avatar_url: null,
    vai_tro: 'GIANG_VIEN',
    vai_tro_rbac: ['GIANG_VIEN'],
    trang_thai: true,
    must_change_password: false,
    ho_so: null,
  };

  const svUser: NguoiDung = {
    id: 30,
    name: 'Trần Thị Sinh',
    email: 'sinhvien@example.com',
    avatar_url: null,
    vai_tro: 'SINH_VIEN',
    vai_tro_rbac: ['SINH_VIEN'],
    trang_thai: true,
    must_change_password: false,
    ho_so: null,
  };

  beforeEach(async () => {
    toast = { hien: vi.fn() };
    phanQuyenService = {
      layDanhSachVaiTro: vi.fn(() => of(vaiTroMau)),
      layDanhSachQuyen: vi.fn(() => of(quyenMau)),
      taoVaiTro: vi.fn(() => of(vaiTroMau[3])),
      capNhatVaiTro: vi.fn(() => of(vaiTroMau[3])),
      xoaVaiTro: vi.fn(() => of(undefined)),
      layPhanQuyenNguoiDung: vi.fn((userId: number) =>
        of({
          user_id: userId,
          vai_tro_chinh: userId === 30 ? 'SINH_VIEN' : 'GIANG_VIEN',
          assignments: [
            {
              id: 1,
              role_id: userId === 30 ? 3 : 2,
              ma_vai_tro: userId === 30 ? 'SINH_VIEN' : 'GIANG_VIEN',
              ten_vai_tro: userId === 30 ? 'Sinh viên' : 'Giảng viên',
              khoa_id: null,
              khoa: null,
            },
          ],
          quyen: ['sections.view'],
          pham_vi_khoa_ids: [],
        }),
      ),
      capNhatPhanQuyenNguoiDung: vi.fn(() =>
        of({
          user_id: 20,
          vai_tro_chinh: 'GIANG_VIEN',
          assignments: [
            { id: 1, role_id: 2, ma_vai_tro: 'GIANG_VIEN', ten_vai_tro: 'Giảng viên', khoa_id: null, khoa: null },
            { id: 2, role_id: 1, ma_vai_tro: 'ADMIN', ten_vai_tro: 'Quản trị viên', khoa_id: null, khoa: null },
          ],
          quyen: ['roles.manage', 'sections.view'],
          pham_vi_khoa_ids: [],
        }),
      ),
    };

    authStub = {
      nguoiDung: signal<NguoiDung | null>({
        id: 1,
        name: 'Admin',
        email: 'admin@example.com',
        avatar_url: null,
        vai_tro: 'ADMIN',
        vai_tro_rbac: ['ADMIN'],
        trang_thai: true,
        must_change_password: false,
        ho_so: null,
      }),
      layNguoiDung: vi.fn(() => of(null)),
    };

    await TestBed.configureTestingModule({
      imports: [PhanQuyenPage],
      providers: [
        { provide: PhanQuyenService, useValue: phanQuyenService },
        { provide: NguoiDungService, useValue: { layDanhSach: vi.fn(() => of({ data: [gvUser, svUser] })) } },
        { provide: KhoaNganhService, useValue: { layDanhSachKhoa: vi.fn(() => of({ data: khoaMau })) } },
        { provide: AuthService, useValue: authStub },
        { provide: AppToastService, useValue: toast },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(PhanQuyenPage);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('khóa checkbox quyền khi chọn vai trò hệ thống ADMIN', () => {
    expect(component.laVaiTroAdminDangChon()).toBe(true);
    const checkboxes = fixture.nativeElement.querySelectorAll('.o-quyen input[type="checkbox"]') as NodeListOf<HTMLInputElement>;
    expect(checkboxes.length).toBeGreaterThan(0);
    expect(Array.from(checkboxes).every((cb) => cb.disabled)).toBe(true);
  });

  it('bắt buộc chọn Khoa cho TRUONG_KHOA và khóa Khoa với vai trò toàn trường', () => {
    component.doiTab('nguoi-dung');
    component.chonUser(gvUser);
    fixture.detectChanges();

    expect(component.khoaBiKhoa(1)).toBe(true);
    expect(component.khoaBiKhoa(2)).toBe(true);
    expect(component.canChonKhoa(4)).toBe(true);
    expect(component.khoaBiKhoa(4)).toBe(false);

    component.capNhatDongGan(0, 'role_id', 4);
    component.luuPhanQuyenUser();

    expect(phanQuyenService.capNhatPhanQuyenNguoiDung).not.toHaveBeenCalled();
    expect(toast.hien).toHaveBeenCalledWith(
      'Vai trò Trưởng khoa bắt buộc phải chọn phạm vi Khoa cụ thể.',
      'warning',
    );
  });

  it('chặn gán vai trò quản trị cho tài khoản sinh viên', () => {
    component.doiTab('nguoi-dung');
    component.chonUser(svUser);
    fixture.detectChanges();

    expect(component.laVaiTroBiChanChoSinhVien('ADMIN')).toBe(true);
    expect(component.laVaiTroBiChanChoSinhVien('TRUONG_KHOA')).toBe(true);
    expect(component.laVaiTroBiChanChoSinhVien('SINH_VIEN')).toBe(false);
    expect(fixture.nativeElement.textContent).toContain('Giới hạn tài khoản sinh viên');
  });

  it('cập nhật ngay badge vai_tro_rbac và tải lại thống kê vai trò sau khi lưu', () => {
    component.doiTab('nguoi-dung');
    component.chonUser(gvUser);
    component.themDongGan();
    component.capNhatDongGan(1, 'role_id', 1);
    component.luuPhanQuyenUser();
    fixture.detectChanges();

    expect(component.userDangChon()?.vai_tro_rbac).toEqual(['GIANG_VIEN', 'ADMIN']);
    expect(component.vaiTroHienThiCuaUser(component.dsUser()[0])).toEqual(['GIANG_VIEN', 'ADMIN']);
    expect(phanQuyenService.layDanhSachVaiTro).toHaveBeenCalledTimes(2);
    expect(toast.hien).toHaveBeenCalledWith('Đã cập nhật phân quyền người dùng.', 'success');
  });
});
