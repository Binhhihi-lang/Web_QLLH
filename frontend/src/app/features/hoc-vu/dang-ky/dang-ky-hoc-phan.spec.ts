import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { of, Subject } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { LopHocPhan } from '@core/models/dao-tao.model';
import { ChuongTrinhDaoTao, ChuongTrinhService } from '@core/services/chuong-trinh.service';
import { LichHocService } from '@core/services/lich-hoc.service';
import { LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { DangKyService } from '@features/hoc-vu/dang-ky/dang-ky.service';
import { DiemService } from '@features/hoc-vu/diem/diem.service';
import { DangKyHocPhanSinhVien } from './dang-ky-hoc-phan';

const HOC_KY = [
  ...Array.from({ length: 6 }, (_, i) => ({
    id: i + 1,
    label: `Học kỳ ${i + 1}`,
    trang_thai: 'CLOSED',
  })),
  { id: 7, label: 'Học kỳ 1 2026-2027', trang_thai: 'UPCOMING' },
];

const CTDT: ChuongTrinhDaoTao = {
  id: 3,
  ma_ctdt: 'CT-KTPM-K68',
  nganh: {
    id: 4,
    ma_nganh: 'KTPM',
    ten_nganh: 'Kỹ thuật phần mềm',
    khoa: { id: 1, ma_khoa: 'CNTT', ten_khoa: 'Công nghệ thông tin' },
  },
  khoa_hoc: 'K68',
  ten: 'Kỹ thuật phần mềm — Khóa K68',
  mo_ta: null,
  trang_thai: true,
  so_mon: 3,
  tong_tin_chi: 7,
  so_mon_chua_gan_ky: 0,
  sinh_vien_ap_dung: 131,
  mon: [
    {
      id: 71,
      ky_thu: 7,
      bat_buoc: true,
      mon_hoc: { id: 101, ma_mon: '396602', ten_mon: 'Giải tích 2', so_tin_chi: 2 },
    },
    {
      id: 61,
      ky_thu: 6,
      bat_buoc: true,
      mon_hoc: { id: 102, ma_mon: '250102', ten_mon: 'Vật lý 2', so_tin_chi: 2 },
    },
    {
      id: 51,
      ky_thu: 5,
      bat_buoc: false,
      mon_hoc: { id: 103, ma_mon: 'SE300', ten_mon: 'Kỹ thuật phần mềm nhập môn', so_tin_chi: 3 },
    },
  ],
};

const LOP: LopHocPhan = {
  id: 9,
  ma_lop_hp: '68PM2-396602',
  mon_hoc: { id: 101, ma_mon: '396602', ten_mon: 'Giải tích 2', so_tin_chi: 2 },
  hoc_ky: {
    id: 7,
    ma_hoc_ky: '2026-1',
    ten_hoc_ky: 'Học kỳ 1 2026-2027',
    nam_hoc: '2026-2027',
    ky_thu: 1,
    trang_thai: 'UPCOMING',
  },
  giang_vien: { id: 4, ma_gv: 'GV0004', ho_ten: 'TS. Trần Minh' },
  si_so_toi_da: 50,
  si_so_hien_tai: 42,
  trang_thai: 'OPEN',
  da_chot_diem: false,
  chot_diem_luc: null,
  da_xoa: false,
};

const BANG_DIEM = {
  hoc_ky: { id: 1, ma_hoc_ky: '2025-1', ten_hoc_ky: 'Học kỳ 1' },
  mon_hoc: [
    {
      ma_mon: 'SE300',
      ten_mon: 'Kỹ thuật phần mềm nhập môn',
      so_tin_chi: 3,
      diem_chuyen_can: null,
      diem_giua_ky: null,
      diem_cuoi_ky: null,
      diem_tong_ket: 3.2,
      diem_chu: 'F',
      diem_he_4: 0,
      ket_qua: 'KHONG_DAT' as const,
    },
    {
      ma_mon: '396602',
      ten_mon: 'Giải tích 2',
      so_tin_chi: 2,
      diem_chuyen_can: null,
      diem_giua_ky: null,
      diem_cuoi_ky: null,
      diem_tong_ket: 7.5,
      diem_chu: 'B',
      diem_he_4: 3,
      ket_qua: 'DAT' as const,
    },
  ],
  gpa_he_10: 7.5,
  gpa_he_4: 3,
  tong_tin_chi: 5,
};

function taoComponent(tuyChon?: {
  khoaHoc?: string;
  namNhapHoc?: number;
  kyDangMo?: { id: number; label: string; nam_hoc?: string; ky_thu?: number; trang_thai: string };
  bangDiem?: typeof BANG_DIEM;
}) {
  const dsHocKy = tuyChon?.kyDangMo
    ? [...HOC_KY.slice(0, 6), tuyChon.kyDangMo]
    : HOC_KY;
  const lopHocPhan = {
    layTuyChon: vi.fn(() => of(dsHocKy)),
    layDanhSach: vi.fn(() =>
      of({
        data: [LOP],
        meta: { current_page: 1, per_page: 100, total: 1, last_page: 1 },
        links: { first: null, prev: null, next: null, last: null },
        success: true,
        message: 'OK',
      }),
    ),
  };
  const dangKy = {
    layCuaToi: vi.fn(() =>
      of({
        data: [],
        meta: { current_page: 1, per_page: 100, total: 0, last_page: 1 },
        links: { first: null, prev: null, next: null, last: null },
        success: true,
        message: 'OK',
      }),
    ),
    dangKyCuaToi: vi.fn(() => of({})),
  };
  const ct: ChuongTrinhDaoTao = tuyChon?.khoaHoc
    ? { ...CTDT, khoa_hoc: tuyChon.khoaHoc, so_nam: 4, so_ky: 8 }
    : CTDT;
  const chuongTrinh = { layCuaToi: vi.fn(() => of(ct)) };
  const lichHoc = { layTatCa: vi.fn(() => of([])) };
  const diem = { layDiemCuaToi: vi.fn(() => of(tuyChon?.bangDiem ?? BANG_DIEM)) };
  const auth = {
    nguoiDung: () =>
      tuyChon?.khoaHoc
        ? {
            vai_tro: 'SINH_VIEN',
            ho_so: {
              ho_ten: 'Nguyễn Khóa Cuối',
              ma_sv: 'SV63001',
              khoa_hoc: tuyChon.khoaHoc,
              nam_nhap_hoc: tuyChon.namNhapHoc ?? 2021,
            },
          }
        : null,
  };

  TestBed.configureTestingModule({
    imports: [DangKyHocPhanSinhVien],
    providers: [
      provideRouter([]),
      { provide: LopHocPhanService, useValue: lopHocPhan },
      { provide: DangKyService, useValue: dangKy },
      { provide: ChuongTrinhService, useValue: chuongTrinh },
      { provide: LichHocService, useValue: lichHoc },
      { provide: DiemService, useValue: diem },
      { provide: AuthService, useValue: auth },
    ],
  });

  const fixture = TestBed.createComponent(DangKyHocPhanSinhVien);
  fixture.detectChanges();
  fixture.detectChanges();

  return { fixture, lopHocPhan, dangKy, diem };
}

describe('DangKyHocPhanSinhVien', () => {
  it('lists only the subjects of the current programme term, not every term', () => {
    const { fixture } = taoComponent();
    const text: string = fixture.nativeElement.textContent;

    expect(text).toContain('Giải tích 2');
    expect(text).toContain('396602');
    expect(text).not.toContain('Vật lý 2');
    expect(text).toContain('Kỹ thuật phần mềm khóa K68');
    expect(text).toContain('học kỳ thứ 7');
  });

  it('opens the class panel of the clicked subject for the selected semester', () => {
    const { fixture, lopHocPhan } = taoComponent();
    const el: HTMLElement = fixture.nativeElement;

    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();

    expect(lopHocPhan.layDanhSach).toHaveBeenCalledWith({
      hoc_ky_id: 7,
      mon_hoc_id: 101,
      per_page: 100,
    });
    expect(el.textContent).toContain('68PM2-396602');
    expect(el.textContent).toContain('TS. Trần Minh');
    expect(el.textContent).toContain('42/50');
  });

  it('enables registration for an open class in an upcoming semester and sends the request', () => {
    const { fixture, dangKy } = taoComponent();
    const el: HTMLElement = fixture.nativeElement;

    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();

    const nut = [...el.querySelectorAll<HTMLButtonElement>('app-button button')].find((b) =>
      b.textContent?.includes('Đăng ký'),
    )!;
    expect(nut.disabled).toBe(false);

    nut.click();
    expect(dangKy.dangKyCuaToi).toHaveBeenCalledWith(LOP.id);
  });

  it('shows the retake tab from failed grades joined with the curriculum', () => {
    const { fixture, diem } = taoComponent();
    const el: HTMLElement = fixture.nativeElement;

    const tabHocLai = [...el.querySelectorAll<HTMLButtonElement>('.thanh-tab button')].find((b) =>
      b.textContent?.includes('Học lại'),
    )!;
    tabHocLai.click();
    fixture.detectChanges();
    fixture.detectChanges();

    // Sáu học kỳ đã đóng → sáu lần đọc bảng điểm, mỗi lần một lần gọi.
    expect(diem.layDiemCuaToi).toHaveBeenCalledTimes(6);
    expect(el.textContent).toContain('Kỹ thuật phần mềm nhập môn');
    expect(el.textContent).not.toContain('Giải tích 2');
  });

  it('closes the open class/schedule card panel when switching to another tab', () => {
    const { fixture } = taoComponent();
    const el: HTMLElement = fixture.nativeElement;

    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();
    expect(el.querySelector('section.panel')).not.toBeNull();

    const tabCaiThien = [...el.querySelectorAll<HTMLButtonElement>('.thanh-tab button')].find((b) =>
      b.textContent?.includes('Học cải thiện'),
    )!;
    tabCaiThien.click();
    fixture.detectChanges();

    expect(el.querySelector('section.panel')).toBeNull();
    expect(fixture.componentInstance.monDangChon()).toBeNull();
  });

  it('lists courses below grade C in Học cải thiện tab and hides Học mới tab in Học kỳ 3', () => {
    const bangDiemCoD = {
      ...BANG_DIEM,
      mon_hoc: [
        ...BANG_DIEM.mon_hoc,
        {
          ma_mon: '250102',
          ten_mon: 'Vật lý 2',
          so_tin_chi: 2,
          diem_chuyen_can: null,
          diem_giua_ky: null,
          diem_cuoi_ky: null,
          diem_tong_ket: 4.5,
          diem_chu: 'D',
          diem_he_4: 1,
          ket_qua: 'DAT' as const,
        },
      ],
    };

    const { fixture } = taoComponent({
      khoaHoc: 'K68',
      namNhapHoc: 2023,
      kyDangMo: {
        id: 8,
        label: 'Học kỳ 3 năm học 2025-2026',
        nam_hoc: '2025-2026',
        ky_thu: 3,
        trang_thai: 'UPCOMING',
      },
      bangDiem: bangDiemCoD,
    });

    const el: HTMLElement = fixture.nativeElement;
    const tabs = [...el.querySelectorAll<HTMLButtonElement>('.thanh-tab button')].map((b) =>
      b.textContent?.trim(),
    );
    expect(tabs.some((t) => t?.includes('Học mới'))).toBe(false);
    expect(tabs.some((t) => t?.includes('Học cải thiện'))).toBe(true);
    expect(tabs.some((t) => t?.includes('Học lại'))).toBe(true);

    const tabCaiThien = [...el.querySelectorAll<HTMLButtonElement>('.thanh-tab button')].find((b) =>
      b.textContent?.includes('Học cải thiện'),
    )!;
    tabCaiThien.click();
    fixture.detectChanges();

    expect(el.textContent).toContain('Vật lý 2');
    expect(el.textContent).not.toContain('Giải tích 2');
  });

  it('shows debt warning and auto-selects retake tab for a K63 student past 8 regular terms with failed subjects', () => {
    const { fixture } = taoComponent({
      khoaHoc: 'K63',
      namNhapHoc: 2021,
      kyDangMo: {
        id: 7,
        label: 'Học kỳ 2 năm học 2026-2027',
        nam_hoc: '2026-2027',
        ky_thu: 2,
        trang_thai: 'UPCOMING',
      },
      bangDiem: BANG_DIEM,
    });
    const el: HTMLElement = fixture.nativeElement;
    const text: string = el.textContent ?? '';

    expect(text).not.toContain('đang ở học kỳ thứ 12');
    expect(text).toContain('đã kết thúc lộ trình chính khóa 8 học kỳ');
    expect(text).toContain('Học lại');
    expect(fixture.componentInstance.tab()).toBe('hoc-lai');
  });

  it('shows completion message when a K63 student past 8 regular terms has no failed subjects', () => {
    const { fixture } = taoComponent({
      khoaHoc: 'K63',
      namNhapHoc: 2021,
      kyDangMo: {
        id: 7,
        label: 'Học kỳ 2 năm học 2026-2027',
        nam_hoc: '2026-2027',
        ky_thu: 2,
        trang_thai: 'UPCOMING',
      },
      bangDiem: {
        ...BANG_DIEM,
        mon_hoc: [BANG_DIEM.mon_hoc[1]], // Toàn bộ đều DAT, không có KHONG_DAT
      },
    });
    const text: string = fixture.nativeElement.textContent ?? '';

    expect(text).not.toContain('đang ở học kỳ thứ 12');
    expect(text).toContain('Bạn đã hoàn thành toàn bộ các học phần trong chương trình đào tạo');
    expect(text).toContain('Bạn đã hoàn thành chương trình đào tạo');
  });

  it('shows loading state while registration period options are still loading', () => {
    const pendingHocKy = new Subject<typeof HOC_KY>();
    TestBed.configureTestingModule({
      imports: [DangKyHocPhanSinhVien],
      providers: [
        provideRouter([]),
        { provide: LopHocPhanService, useValue: { layTuyChon: vi.fn(() => pendingHocKy), layDanhSach: vi.fn(() => of({ data: [] })) } },
        { provide: DangKyService, useValue: { layCuaToi: vi.fn(() => of({ data: [] })), dangKyCuaToi: vi.fn(() => of({})) } },
        { provide: ChuongTrinhService, useValue: { layCuaToi: vi.fn(() => of(CTDT)) } },
        { provide: LichHocService, useValue: { layTatCa: vi.fn(() => of([])) } },
        { provide: DiemService, useValue: { layDiemCuaToi: vi.fn(() => of(BANG_DIEM)) } },
        { provide: AuthService, useValue: { nguoiDung: () => null } },
      ],
    });
    const fixture = TestBed.createComponent(DangKyHocPhanSinhVien);
    fixture.detectChanges();

    expect(fixture.nativeElement.textContent).toContain('Đang tải đợt đăng ký…');
    expect(fixture.nativeElement.textContent).not.toContain('Hiện chưa có đợt đăng ký học phần nào đang mở');
  });

  it('formats lich_hoc_tom_tat and detects schedule conflict with enrolled sessions', () => {
    const lopCoLich: LopHocPhan = {
      ...LOP,
      lich_hoc_tom_tat: [
        {
          thu: 2,
          tiet_bat_dau: 1,
          tiet_ket_thuc: 3,
          gio_bat_dau: '07:00',
          gio_ket_thuc: '09:30',
          phong_hoc: 'A101',
          so_buoi: 15,
          ngay_dau: '2026-09-07',
          ngay_cuoi: '2026-12-21',
        },
      ],
    };
    const lopHocPhan = {
      layTuyChon: vi.fn(() => of(HOC_KY)),
      layDanhSach: vi.fn(() =>
        of({
          data: [lopCoLich],
          meta: { current_page: 1, per_page: 100, total: 1, last_page: 1 },
          links: { first: null, prev: null, next: null, last: null },
          success: true,
          message: 'OK',
        }),
      ),
    };
    const dangKy = {
      layCuaToi: vi.fn(() =>
        of({
          data: [{ id: 1, trang_thai: 'ACTIVE', lop_hoc_phan: { id: 88, ma_lop_hp: '68PM2-250102' } }],
          meta: { current_page: 1, per_page: 100, total: 1, last_page: 1 },
          links: { first: null, prev: null, next: null, last: null },
          success: true,
          message: 'OK',
        }),
      ),
      dangKyCuaToi: vi.fn(() => of({})),
    };
    // 2026-09-07 là Thứ 2
    const lichHoc = {
      layTatCa: vi.fn(() =>
        of([
          {
            id: 10,
            ngay_hoc: '2026-09-07',
            tiet_bat_dau: 2,
            tiet_ket_thuc: 4,
            gio_bat_dau: '07:50:00',
            gio_ket_thuc: '10:20:00',
            trang_thai: 'SCHEDULED',
            ly_do_huy: null,
            buoi_goc_id: null,
            lop_hoc_phan: { id: 88, ma_lop_hp: '68PM2-250102' },
            mon_hoc: null,
            hoc_ky: null,
            giang_vien: null,
            phong_hoc: null,
          },
        ]),
      ),
    };

    TestBed.configureTestingModule({
      imports: [DangKyHocPhanSinhVien],
      providers: [
        provideRouter([]),
        { provide: LopHocPhanService, useValue: lopHocPhan },
        { provide: DangKyService, useValue: dangKy },
        { provide: ChuongTrinhService, useValue: { layCuaToi: vi.fn(() => of(CTDT)) } },
        { provide: LichHocService, useValue: lichHoc },
        { provide: DiemService, useValue: { layDiemCuaToi: vi.fn(() => of(BANG_DIEM)) } },
        { provide: AuthService, useValue: { nguoiDung: () => null } },
      ],
    });
    const fixture = TestBed.createComponent(DangKyHocPhanSinhVien);
    fixture.detectChanges();
    fixture.detectChanges();

    const el: HTMLElement = fixture.nativeElement;
    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();

    expect(el.textContent).toContain('T2 · Tiết 1–3 · A101 · 07:00–09:30 · 07/09/2026 – 21/12/2026');
    expect(el.textContent).toContain('Trùng lịch');
    expect(el.querySelector('section.card-lich')).not.toBeNull();
    expect(el.querySelectorAll('.bang-lop thead th').length).toBe(7);
  });

  it('renders 7 required columns in class card and updates schedule card on row selection', () => {
    const lop2: LopHocPhan = {
      ...LOP,
      id: 10,
      ma_lop_hp: '68PM1-396602',
      lop_du_kien: '68PM1',
      giang_vien: { id: 5, ma_gv: 'GV0005', ho_ten: 'ThS. Lê Lan' },
      si_so_toi_da: 60,
      si_so_hien_tai: 12,
      lich_hoc_tom_tat: [
        {
          thu: 4,
          tiet_bat_dau: 7,
          tiet_ket_thuc: 9,
          gio_bat_dau: '13:00',
          gio_ket_thuc: '15:30',
          phong_hoc: 'B202',
          so_buoi: 15,
        },
      ],
    };
    const lopHocPhan = {
      layTuyChon: vi.fn(() => of(HOC_KY)),
      layDanhSach: vi.fn(() =>
        of({
          data: [LOP, lop2],
          meta: { current_page: 1, per_page: 100, total: 2, last_page: 1 },
          links: { first: null, prev: null, next: null, last: null },
          success: true,
          message: 'OK',
        }),
      ),
    };

    TestBed.configureTestingModule({
      imports: [DangKyHocPhanSinhVien],
      providers: [
        provideRouter([]),
        { provide: LopHocPhanService, useValue: lopHocPhan },
        { provide: DangKyService, useValue: { layCuaToi: vi.fn(() => of({ data: [] })), dangKyCuaToi: vi.fn(() => of({})) } },
        { provide: ChuongTrinhService, useValue: { layCuaToi: vi.fn(() => of(CTDT)) } },
        { provide: LichHocService, useValue: { layTatCa: vi.fn(() => of([])) } },
        { provide: DiemService, useValue: { layDiemCuaToi: vi.fn(() => of(BANG_DIEM)) } },
        { provide: AuthService, useValue: { nguoiDung: () => null } },
      ],
    });

    const fixture = TestBed.createComponent(DangKyHocPhanSinhVien);
    fixture.detectChanges();
    fixture.detectChanges();

    const el: HTMLElement = fixture.nativeElement;
    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();

    const headers = [...el.querySelectorAll('.bang-lop thead th')].map((th) => th.textContent?.trim());
    expect(headers).toEqual([
      'STT',
      'Mã LHP',
      'Tên lớp học phần',
      'Lớp dự kiến',
      'Sĩ số tối đa',
      'Đã đăng ký',
      'Trạng thái',
    ]);

    const lopRows = el.querySelectorAll<HTMLTableRowElement>('.bang-lop tbody tr');
    expect(lopRows.length).toBe(2);
    lopRows[1].click();
    fixture.detectChanges();

    const cardLich = el.querySelector('section.card-lich')!;
    expect(cardLich.textContent).toContain('68PM1-396602');
    expect(cardLich.textContent).toContain('ThS. Lê Lan');
    expect(cardLich.textContent).toContain('T4 · Tiết 7–9 · B202');
    expect(cardLich.querySelector('.tkb-luoi')).not.toBeNull();
  });

  it('shows no-fixed-schedule notice and hides timetable grid for Thực tập tốt nghiệp', () => {
    const ctThucTap: ChuongTrinhDaoTao = {
      ...CTDT,
      mon: [
        {
          id: 99,
          ky_thu: 7,
          bat_buoc: true,
          mon_hoc: { id: 201, ma_mon: '478880', ten_mon: 'Thực tập tốt nghiệp (CNPM)', so_tin_chi: 8 },
        },
      ],
    };
    const lopThucTap: LopHocPhan = {
      ...LOP,
      id: 20,
      ma_lop_hp: '68PM1-478880',
      khong_co_lich_hoc: true,
      mon_hoc: { id: 201, ma_mon: '478880', ten_mon: 'Thực tập tốt nghiệp (CNPM)', so_tin_chi: 8 },
    };

    TestBed.configureTestingModule({
      imports: [DangKyHocPhanSinhVien],
      providers: [
        provideRouter([]),
        {
          provide: LopHocPhanService,
          useValue: {
            layTuyChon: vi.fn(() => of(HOC_KY)),
            layDanhSach: vi.fn(() => of({ data: [lopThucTap] })),
          },
        },
        { provide: DangKyService, useValue: { layCuaToi: vi.fn(() => of({ data: [] })), dangKyCuaToi: vi.fn(() => of({})) } },
        { provide: ChuongTrinhService, useValue: { layCuaToi: vi.fn(() => of(ctThucTap)) } },
        { provide: LichHocService, useValue: { layTatCa: vi.fn(() => of([])) } },
        { provide: DiemService, useValue: { layDiemCuaToi: vi.fn(() => of(BANG_DIEM)) } },
        { provide: AuthService, useValue: { nguoiDung: () => null } },
      ],
    });

    const fixture = TestBed.createComponent(DangKyHocPhanSinhVien);
    fixture.detectChanges();
    fixture.detectChanges();

    const el: HTMLElement = fixture.nativeElement;
    el.querySelector<HTMLTableRowElement>('tr.dong-chon')!.click();
    fixture.detectChanges();

    const cardLich = el.querySelector('section.card-lich')!;
    expect(cardLich.textContent).toContain('không có lịch học cố định');
    expect(cardLich.querySelector('.tkb-luoi')).toBeNull();
  });
});
