import { ActivatedRoute } from '@angular/router';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { CauHinhService } from '@core/services/cau-hinh.service';
import { DongDiem, LopHocPhanService, SinhVienLop } from '@core/services/lop-hoc-phan.service';
import { LopHocPhanDiem } from './diem';

describe('LopHocPhanDiem — tìm kiếm trong bảng điểm', () => {
  let component: LopHocPhanDiem;
  let fixture: ComponentFixture<LopHocPhanDiem>;
  let mockService: {
    layMot: () => any;
    layDiem: () => any;
    capNhatDiem: (id: number, diem: DongDiem[]) => any;
    chotDiem: () => any;
    moKhoaDiem: (id: number, lyDo: string) => any;
  };
  let mockCauHinhService: { lay: (hocKyId: number) => any };

  function sinhVien(id: number, maSv: string, hoTen: string): SinhVienLop {
    return {
      id,
      ma_sv: maSv,
      ho_ten: hoTen,
      email: `${maSv.toLowerCase()}@example.com`,
      lop: 'CNTT-K65',
      dang_ky_hoc_phan_id: id,
    };
  }

  function dongDiem(
    id: number,
    maSv: string,
    hoTen: string,
    diem: Partial<DongDiem> = {},
  ): DongDiem {
    return {
      dang_ky_hoc_phan_id: id,
      sinh_vien: sinhVien(id, maSv, hoTen),
      diem_chuyen_can: null,
      diem_giua_ky: null,
      diem_cuoi_ky: null,
      diem_tong_ket: null,
      diem_chu: null,
      xep_loai: null,
      diem_he_4: null,
      ...diem,
    };
  }

  async function taoTrang(
    danhSach: DongDiem[],
    cauHinh?: object,
    options?: { vaiTro?: 'ADMIN' | 'GIANG_VIEN'; daChot?: boolean; trangThaiHocKy?: 'ONGOING' | 'CLOSED' },
  ) {
    mockService = {
      layMot: () =>
        of({
          id: 7,
          da_chot_diem: options?.daChot ?? false,
          hoc_ky: {
            id: 21,
            nam_hoc: '2026-2027',
            trang_thai: options?.trangThaiHocKy ?? 'ONGOING',
            ngay_bat_dau_nhap_diem: '2026-01-01',
          },
        }),
      layDiem: () => of(danhSach),
      capNhatDiem: vi.fn((_id: number, diem: DongDiem[]) => of(diem)),
      chotDiem: () => of({ id: 7, da_chot_diem: true }),
      moKhoaDiem: vi.fn(() => of({ id: 7, da_chot_diem: false })),
    };
    mockCauHinhService = {
      lay: (_hocKyId: number) =>
        of(
          cauHinh ?? {
            'diem.trong_so': { chuyen_can: 0.25, giua_ky: 0.25, cuoi_ky: 0.5 },
            'diem.bang_quy_doi': [
              { tu: 8.5, den: 10, chu: 'A', he_4: 4, xep_loai: 'Giỏi', dat: true },
              { tu: 8, den: 8.49, chu: 'B+', he_4: 3.5, xep_loai: 'Khá giỏi', dat: true },
              { tu: 7, den: 7.99, chu: 'B', he_4: 3, xep_loai: 'Khá', dat: true },
              {
                tu: 6.5,
                den: 6.99,
                chu: 'C+',
                he_4: 2.5,
                xep_loai: 'Trung bình khá',
                dat: true,
              },
              {
                tu: 5.5,
                den: 6.49,
                chu: 'C',
                he_4: 2,
                xep_loai: 'Trung bình',
                dat: true,
              },
              {
                tu: 5,
                den: 5.49,
                chu: 'D+',
                he_4: 1.5,
                xep_loai: 'Trung bình yếu',
                dat: true,
              },
              { tu: 4, den: 4.99, chu: 'D', he_4: 1, xep_loai: 'Yếu', dat: true },
              {
                tu: 0,
                den: 3.99,
                chu: 'F',
                he_4: 0,
                xep_loai: 'Kém (không đạt)',
                dat: false,
              },
            ],
            'diem.diem_danh.sua_trong_so_ngay': 7,
          },
        ),
    };

    await TestBed.configureTestingModule({
      imports: [LopHocPhanDiem],
      providers: [
        { provide: LopHocPhanService, useValue: mockService },
        { provide: CauHinhService, useValue: mockCauHinhService },
        {
          provide: AuthService,
          useValue: {
            nguoiDung: () => ({ id: 1, name: 'Test', email: 't@e.vn', vai_tro: options?.vaiTro ?? 'GIANG_VIEN' }),
            coQuyen: (q: string) => {
              const vt = options?.vaiTro ?? 'GIANG_VIEN';
              if (vt === 'ADMIN') return true;
              if (vt === 'GIANG_VIEN') return q === 'grades.edit' || q === 'grades.lock' || q === 'grades.view';
              return false;
            },
          },
        },
        {
          provide: ActivatedRoute,
          useValue: { snapshot: { paramMap: { get: () => '7' } } },
        },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(LopHocPhanDiem);
    component = fixture.componentInstance;
    fixture.detectChanges();
  }

  it('tải được bảng điểm và mặc định hiện đủ', async () => {
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An'),
      dongDiem(2, 'SV000002', 'Trần Thị B'),
    ]);

    expect(component.diem().length).toBe(2);
    expect(component.diemHienThi().length).toBe(2);
    expect(component.dangTai()).toBe(false);
  });

  it('tính tổng kết và điểm chữ theo trọng số, khoảng quy đổi từ cấu hình', async () => {
    await taoTrang(
      [
        dongDiem(1, 'SV000001', 'Nguyễn Văn An', {
          diem_chuyen_can: 10,
          diem_giua_ky: 0,
          diem_cuoi_ky: 0,
        }),
      ],
      {
        'diem.trong_so': { chuyen_can: 0.5, giua_ky: 0.25, cuoi_ky: 0.25 },
        'diem.bang_quy_doi': [
          { tu: 5.5, den: 10, chu: 'A', he_4: 4, xep_loai: 'Giỏi', dat: true },
          { tu: 5, den: 5.49, chu: 'D+', he_4: 1.5, xep_loai: 'Trung bình yếu', dat: true },
          { tu: 0, den: 4.99, chu: 'F', he_4: 0, xep_loai: 'Kém', dat: false },
        ],
        'diem.diem_danh.sua_trong_so_ngay': 7,
      },
    );

    const row = component.diem()[0];
    row.diem_chuyen_can = 0;
    component.danhDauSua(row);
    expect(component.tong(row)).toBe('0.00');
    expect(component.chu(row)).toBe('F');
    expect(component.xepLoai(row)).toBe('Kém');
  });

  it('giữ nguyên kết quả lịch sử đến khi dòng điểm được chỉnh sửa', async () => {
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An', {
        diem_chuyen_can: 10,
        diem_giua_ky: 10,
        diem_cuoi_ky: 10,
        diem_tong_ket: 6.25,
        diem_chu: 'C',
        xep_loai: 'Trung bình',
        diem_he_4: 2,
      }),
    ]);

    const row = component.diem()[0];
    expect(component.tong(row)).toBe('6.25');
    expect(component.chu(row)).toBe('C');
    expect(component.xepLoai(row)).toBe('Trung bình');
    row.diem_chuyen_can = 0;
    component.danhDauSua(row);

    expect(component.tong(row)).toBe('7.50');
    expect(component.chu(row)).toBe('B');
  });

  it('làm tròn tổng kết theo half-up đến hai chữ số trước khi quy đổi', async () => {
    await taoTrang(
      [
        dongDiem(1, 'SV000001', 'Nguyễn Văn An', {
          diem_chuyen_can: 1.02,
          diem_giua_ky: 1,
          diem_cuoi_ky: 0,
        }),
      ],
      {
        'diem.trong_so': { chuyen_can: 0.5, giua_ky: 0.5, cuoi_ky: 0 },
        'diem.bang_quy_doi': [
          { tu: 0, den: 10, chu: 'A', he_4: 4, xep_loai: 'Giỏi', dat: true },
        ],
        'diem.diem_danh.sua_trong_so_ngay': 7,
      },
    );

    const row = component.diem()[0];
    row.diem_chuyen_can = 1.01;
    component.danhDauSua(row);

    expect(component.tong(row)).toBe('1.01');
  });

  it('chỉ gửi các dòng đã sửa để không thay đổi phiên bản của điểm lịch sử khác', async () => {
    const rows = [
      dongDiem(1, 'SV000001', 'Nguyễn Văn An'),
      dongDiem(2, 'SV000002', 'Trần Thị B'),
    ];
    await taoTrang(rows);
    const changedRow = component.diem()[1];
    changedRow.diem_chuyen_can = 5;
    component.danhDauSua(changedRow);

    component.luu();

    expect(mockService.capNhatDiem).toHaveBeenCalledWith(7, [changedRow]);
  });

  it('lọc theo họ tên gõ không dấu vẫn khớp', async () => {
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An'),
      dongDiem(2, 'SV000002', 'Đặng Thị Đào'),
    ]);

    component.tuKhoa.set('nguyen');
    expect(component.diemHienThi().length).toBe(1);
    expect(component.diemHienThi()[0].sinh_vien.ho_ten).toBe('Nguyễn Văn An');

    component.tuKhoa.set('dang');
    expect(component.diemHienThi().length).toBe(1);
    expect(component.diemHienThi()[0].sinh_vien.ho_ten).toBe('Đặng Thị Đào');
  });

  it('lọc theo mã sinh viên', async () => {
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An'),
      dongDiem(2, 'SV000002', 'Trần Thị B'),
    ]);

    component.tuKhoa.set('sv000002');
    expect(component.diemHienThi().length).toBe(1);
    expect(component.diemHienThi()[0].sinh_vien.ma_sv).toBe('SV000002');
  });

  it('không khớp ai thì danh sách hiển thị rỗng nhưng dữ liệu gốc còn nguyên', async () => {
    await taoTrang([dongDiem(1, 'SV000001', 'Nguyễn Văn An')]);

    component.tuKhoa.set('khong-co-ai-ten-nay');
    expect(component.diemHienThi().length).toBe(0);
    expect(component.diem().length).toBe(1);
  });

  it('đang lọc vẫn không được nới điều kiện chốt điểm — phải kiểm tra cả lớp', async () => {
    // Dòng 1 đủ 3 điểm thành phần, dòng 2 thì thiếu.
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An', {
        diem_chuyen_can: 8,
        diem_giua_ky: 7,
        diem_cuoi_ky: 9,
      }),
      dongDiem(2, 'SV000002', 'Trần Thị B'),
    ]);

    // Lọc để chỉ thấy dòng đã đủ điểm.
    component.tuKhoa.set('Nguyễn');
    expect(component.diemHienThi().length).toBe(1);

    // Nếu đọc theo danh sách đang nhìn thấy thì sẽ cho chốt sai; đọc theo cả lớp thì đúng.
    expect(component.duDiem()).toBe(false);
  });

  it('lưu điểm chỉ gửi các dòng đã sửa, kể cả khi đang lọc', async () => {
    await taoTrang([
      dongDiem(1, 'SV000001', 'Nguyễn Văn An'),
      dongDiem(2, 'SV000002', 'Trần Thị B'),
    ]);

    const daGui: DongDiem[][] = [];
    mockService.capNhatDiem = (_id, diem) => {
      daGui.push(diem);
      return of(diem);
    };

    const changedRow = component.diem()[1];
    changedRow.diem_chuyen_can = 5;
    component.danhDauSua(changedRow);
    component.tuKhoa.set('Nguyễn');
    component.luu();

    expect(daGui.length).toBe(1);
    expect(daGui[0]).toEqual([changedRow]);
  });

  it('lớp chưa có sinh viên thì báo rỗng, không hiện ô tìm kiếm', async () => {
    await taoTrang([]);

    expect(component.diem().length).toBe(0);
    const than = fixture.nativeElement as HTMLElement;
    expect(than.querySelector('app-search-input')).toBeNull();
    expect(than.textContent).toContain('chưa có sinh viên đăng ký');
  });

  it('cho phép ADMIN mở khóa điểm khi lớp đã chốt và học kỳ chưa đóng', async () => {
    await taoTrang([dongDiem(1, 'SV000001', 'Nguyễn Văn An')], undefined, {
      vaiTro: 'ADMIN',
      daChot: true,
      trangThaiHocKy: 'ONGOING',
    });

    const root = fixture.nativeElement as HTMLElement;
    expect(root.textContent).toContain('Mở khóa điểm');

    component.moHopMoKhoa();
    expect(component.dangMoKhoa()).toBe(true);

    component.lyDoMoKhoa = 'Phúc khảo điểm cuối kỳ';
    component.xacNhanMoKhoa();

    expect(mockService.moKhoaDiem).toHaveBeenCalledWith(7, 'Phúc khảo điểm cuối kỳ');
    expect(component.daChot()).toBe(false);
  });

  it('cho phép giảng viên nhập và chốt điểm thập phân như 8.2, 4.1, 2.3 sau khi được mở khóa', async () => {
    await taoTrang(
      [
        dongDiem(1, 'SV000001', 'Nguyễn Văn An', {
          diem_chuyen_can: 8.2,
          diem_giua_ky: 4.1,
          diem_cuoi_ky: 2.3,
        }),
      ],
      undefined,
      {
        vaiTro: 'GIANG_VIEN',
        daChot: false,
        trangThaiHocKy: 'ONGOING',
      },
    );

    expect(component.hopLe()).toBe(true);
    expect(component.duDiem()).toBe(true);

    const dong = component.diem()[0];
    dong.diem_cuoi_ky = 9.2;
    component.danhDauSua(dong);

    expect(component.hopLe()).toBe(true);
    expect(component.duDiem()).toBe(true);
    expect(component.tong(dong)).toBe('7.67');
  });
});
