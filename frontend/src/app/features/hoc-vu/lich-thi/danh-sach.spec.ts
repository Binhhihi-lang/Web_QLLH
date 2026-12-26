import { HttpErrorResponse } from '@angular/common/http';
import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of, throwError } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import {
  KetQuaXepLichThiTuDong,
  LichThi,
  LichThiInput,
  LichThiService,
} from '@core/services/lich-thi.service';
import { LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { AppToastService } from '@shared/ui/app-toast.service';
import { LichThiTrang } from './danh-sach';

describe('LichThiTrang — chi tiết, sửa, xóa, trùng lịch', () => {
  let fixture: ComponentFixture<LichThiTrang>;
  let component: LichThiTrang;
  let toast: { hien: ReturnType<typeof vi.fn> };
  let service: {
    layDanhSach: ReturnType<typeof vi.fn>;
    tao: ReturnType<typeof vi.fn>;
    capNhat: ReturnType<typeof vi.fn>;
    xoa: ReturnType<typeof vi.fn>;
    xepTuDong: ReturnType<typeof vi.fn>;
  };

  const caThi: LichThi = {
    id: 11,
    hoc_ky_id: 3,
    mon_hoc_id: 5,
    mon_hoc: { id: 5, ma_mon: 'INT3306', ten_mon: 'Phát triển ứng dụng Web' },
    ngay_thi: '2026-11-20',
    tiet_bat_dau: 1,
    tiet_ket_thuc: 3,
    gio_bat_dau: '07:30',
    gio_ket_thuc: '09:10',
    phong_hoc: { id: 2, ma_phong: 'A101', ten_phong: 'Phòng A101' },
    dot_thi: 'Giữa kỳ',
    ghi_chu: 'Sinh viên mang máy tính',
  };

  const ketQuaTuDongMau: KetQuaXepLichThiTuDong = {
    che_do: 'PREVIEW',
    hoc_ky_id: 3,
    dot_thi: 'Cuối kỳ',
    thong_ke: {
      tong_sinh_vien: 120,
      tong_mon_can_xep: 2,
      so_mon_da_co_lich: 0,
      so_mon_da_xep: 2,
      so_mon_chua_xep: 0,
      so_ca_phong_tao: 2,
      so_ngay_su_dung: 1,
      so_sv_trung_gio: 0,
      so_phong_trung: 0,
      thoi_gian_xu_ly_ms: 4.5,
    },
    danh_sach_ca_thi: [
      {
        mon_hoc_id: 5,
        ma_mon: 'INT3306',
        ten_mon: 'Phát triển ứng dụng Web',
        so_sinh_vien: 60,
        so_sv_du_kien_phong: 60,
        ngay_thi: '2026-12-20',
        ca_so: 1,
        tiet_bat_dau: 1,
        tiet_ket_thuc: 3,
        gio_bat_dau: '06:30',
        gio_ket_thuc: '09:10',
        phong_hoc_id: 2,
        ma_phong: 'A101',
        ten_phong: 'Phòng A101',
        suc_chua: 70,
        dot_thi: 'Cuối kỳ',
        ghi_chu: 'Tự động xếp (60 SV)',
      },
    ],
    mon_khong_xep_duoc: [],
  };

  async function taoTrang(vaiTro = 'ADMIN', rows: LichThi[] = [caThi], quyen?: string[]) {
    service = {
      layDanhSach: vi.fn(() => of(rows)),
      tao: vi.fn((duLieu: LichThiInput) => of({ ...caThi, ...duLieu, id: 12 })),
      capNhat: vi.fn((id: number, duLieu: Partial<LichThiInput>) => of({ ...caThi, ...duLieu, id })),
      xoa: vi.fn(() => of(undefined)),
      xepTuDong: vi.fn((duLieu) =>
        of({ ...ketQuaTuDongMau, che_do: duLieu.che_do }),
      ),
    };

    const authStub =
      quyen !== undefined
        ? {
            nguoiDung: signal({ vai_tro: vaiTro, quyen }),
            coQuyen: (q: string) => vaiTro === 'ADMIN' || quyen.includes(q),
          }
        : {
            nguoiDung: signal({ vai_tro: vaiTro }),
            coQuyen: () => vaiTro === 'ADMIN',
          };

    toast = { hien: vi.fn() };

    await TestBed.configureTestingModule({
      imports: [LichThiTrang],
      providers: [
        { provide: LichThiService, useValue: service },
        { provide: AppToastService, useValue: toast },
        { provide: AuthService, useValue: authStub },
        {
          provide: LopHocPhanService,
          useValue: {
            layTuyChon: (loai: string) =>
              of(
                loai === 'semesters'
                  ? [{ id: 3, label: 'HK1 2026-2027', trang_thai: 'ONGOING' }]
                  : [{ id: 2, label: 'A101' }],
              ),
            layTiet: () => of([{ id: 1, so_tiet: 1, label: 'Tiết 1' }]),
            timMonHoc: () => of([]),
          },
        },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(LichThiTrang);
    component = fixture.componentInstance;
    fixture.detectChanges();
  }

  const than = () => fixture.nativeElement as HTMLElement;

  afterEach(() => vi.restoreAllMocks());

  it('bấm một dòng mở ngăn kéo chi tiết và Escape đóng được', async () => {
    await taoTrang();

    (than().querySelector('tbody tr.dong-thi') as HTMLElement).click();
    fixture.detectChanges();

    expect(component.dangXem()).toEqual(caThi);
    const noiDung = than().textContent ?? '';
    expect(noiDung).toContain('Chi tiết ca thi');
    expect(noiDung).toContain('Phát triển ứng dụng Web');
    expect(noiDung).toContain('20/11/2026');
    expect(noiDung).toContain('Sinh viên mang máy tính');

    component.khiNhanEscape();
    fixture.detectChanges();
    expect(component.dangXem()).toBeNull();
  });

  it('nút Sửa điền sẵn form và gọi capNhat chứ không tạo mới', async () => {
    await taoTrang();

    component.moSua(caThi);
    fixture.detectChanges();
    expect(component.form().id).toBe(11);
    expect(component.form().ghi_chu).toBe('Sinh viên mang máy tính');
    expect(than().textContent).toContain('Sửa ca thi');

    component.datGhiChu('Phòng đổi sang B202');
    component.luu();

    expect(service.tao).not.toHaveBeenCalled();
    expect(service.capNhat).toHaveBeenCalledWith(
      11,
      expect.objectContaining({ ghi_chu: 'Phòng đổi sang B202', ngay_thi: '2026-11-20' }),
    );
  });

  it('Xóa phải qua hộp thoại xác nhận', async () => {
    await taoTrang();

    component.hoiXoa(caThi);
    fixture.detectChanges();
    expect(service.xoa).not.toHaveBeenCalled();
    expect(than().querySelector('app-confirm-dialog')).toBeTruthy();

    component.xacNhanXoa();
    expect(service.xoa).toHaveBeenCalledWith(11);
  });

  it('409 SCHEDULE_CONFLICT khi tạo ca thi hiện danh sách xung đột', async () => {
    await taoTrang();
    service.tao.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 409,
            error: {
              success: false,
              ma_loi: 'SCHEDULE_CONFLICT',
              message: 'Ca thi trùng lịch của 12 sinh viên.',
              errors: {
                trung_lich: [
                  {
                    sinh_vien_id: 2,
                    ma_sv: 'SV002',
                    ho_ten: 'Nguyễn Văn A',
                    ma_lop_hp: 'INT3306-01',
                    ngay: '2026-11-20',
                    gio_bat_dau: '07:30',
                    gio_ket_thuc: '09:10',
                    loai: 'buoi_hoc',
                  },
                ],
                tong_so_vi_pham: 12,
              },
            },
          }),
      ),
    );

    component.moForm();
    component.datMonHoc(5);
    component.datNgayThi('2026-11-20');
    component.luu();
    fixture.detectChanges();

    expect(component.xungDotForm()?.dong).toHaveLength(1);
    const text = than().textContent ?? '';
    expect(text).toContain('Trùng lịch');
    expect(text).toContain('SV002');
    expect(text).toContain('INT3306-01');
    expect(text).toContain('và 11 vi phạm khác');
    // Form còn mở để người dùng sửa giờ/phòng.
    expect(component.dangMoForm()).toBe(true);
  });

  it('xung đột phòng hiện gọn: mã phòng, không cần sinh viên', async () => {
    await taoTrang();
    service.tao.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 409,
            error: {
              success: false,
              ma_loi: 'SCHEDULE_CONFLICT',
              message: 'Trùng phòng thi.',
              errors: {
                trung_lich: [
                  { ngay_hoc: '2026-11-20', gio_bat_dau: '07:30', gio_ket_thuc: '09:10', loai: 'phong_hoc', doi_tuong: 'A101' },
                ],
              },
            },
          }),
      ),
    );

    component.moForm();
    component.datMonHoc(5);
    component.datNgayThi('2026-11-20');
    component.luu();
    fixture.detectChanges();

    expect(than().textContent).toContain('Phòng A101');
  });

  it('tài khoản có quyền exams.auto_schedule mở được khung xếp lịch tự động và chạy Preview/Apply', async () => {
    await taoTrang('GIANG_VIEN', [caThi], ['exams.view', 'exams.auto_schedule']);

    expect(than().textContent).toContain('Xếp lịch thi tự động');
    expect(than().textContent).not.toContain('Thêm ca thi');

    component.moXepTuDong();
    component.datTuNgayTuDong('2026-12-20');
    component.datDenNgayTuDong('2026-12-30');
    component.chayXepTuDong('PREVIEW');
    fixture.detectChanges();

    expect(service.xepTuDong).toHaveBeenCalledWith(
      expect.objectContaining({ che_do: 'PREVIEW', tu_ngay: '2026-12-20', den_ngay: '2026-12-30' }),
    );
    expect(than().textContent).toContain('2/2');
    expect(than().textContent).toContain('INT3306');

    component.moXacNhanApDung();
    fixture.detectChanges();
    expect(component.dangHoiApDungTuDong()).toBe(true);
    expect(than().textContent).toContain('Xác nhận áp dụng lưu lịch thi?');
    expect(service.xepTuDong).toHaveBeenCalledTimes(1);

    component.xacNhanApDungTuDong();
    fixture.detectChanges();

    expect(service.xepTuDong).toHaveBeenCalledWith(
      expect.objectContaining({ che_do: 'APPLY' }),
    );
    expect(component.dangMoXepTuDong()).toBe(false);
  });

  it('lỗi xếp lịch thi tự động bắn toast góc trên phải', async () => {
    await taoTrang('ADMIN', [caThi], ['exams.view', 'exams.manage', 'exams.auto_schedule']);
    service.xepTuDong.mockReturnValueOnce(
      throwError(() => ({
        error: { message: 'Không thể xếp lịch thi bắt đầu từ ngày đã qua.' },
      })),
    );

    component.moXepTuDong();
    component.datTuNgayTuDong('2026-10-01');
    component.datDenNgayTuDong('2026-10-10');
    component.chayXepTuDong('PREVIEW');
    fixture.detectChanges();

    expect(toast.hien).toHaveBeenCalledWith(
      'Không thể xếp lịch thi bắt đầu từ ngày đã qua.',
      'danger',
    );
  });

  it('sinh viên không thấy nút xếp lịch thi tự động', async () => {
    await taoTrang('SINH_VIEN', [caThi], ['exams.view']);

    expect(than().textContent).not.toContain('Xếp lịch thi tự động');
    expect(than().textContent).not.toContain('Thêm ca thi');
  });
});
