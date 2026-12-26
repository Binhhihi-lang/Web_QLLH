import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Observable, catchError, map, of, tap, throwError } from 'rxjs';
import { NguoiDung, VaiTro } from '@core/models/dao-tao.model';
import { environment } from '@env/environment';

interface PhanHoiDangNhap {
  success: boolean;
  message: string;
  data: {
    token: string;
    het_han_luc: string;
    nguoi_dung: NguoiDung;
  };
}

interface PhanHoiNguoiDung {
  success: boolean;
  message: string;
  data: NguoiDung;
}

interface PhanHoi<T> {
  success: boolean;
  message: string;
  data: T;
}

export interface CapNhatHoSoInput {
  name?: string;
  email?: string;
  so_dien_thoai?: string | null;
  dia_chi?: string | null;
  avatar_url?: string | null;
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly goc = environment.apiBaseUrl;
  private readonly khoaToken = 'qllh_access_token';
  private readonly token = signal(this.docToken());

  readonly nguoiDung = signal<NguoiDung | null>(null);
  readonly daDangNhap = computed(() => this.token() !== null);
  readonly quyen = computed(() => new Set(this.nguoiDung()?.quyen ?? []));

  private static readonly TEN_VAI_TRO: Record<string, string> = {
    ADMIN: 'Quản trị viên',
    GIANG_VIEN: 'Giảng viên',
    SINH_VIEN: 'Sinh viên',
    PHONG_DAO_TAO: 'Phòng Đào tạo',
    PHONG_KHAO_THI: 'Phòng Khảo thí',
    TRUONG_KHOA: 'Trưởng khoa',
  };

  private static readonly QUYEN_QUAN_TRI = [
    'catalog.manage',
    'students.manage',
    'sections.manage',
    'sessions.manage',
    'enrollments.override',
    'exams.manage',
    'exams.auto_schedule',
    'grades.unlock',
    'users.manage',
    'roles.manage',
    'menus.manage',
    'settings.manage',
    'audit_logs.view',
    'trash.restore',
  ] as const;

  vaiTroHieuLuc(user: NguoiDung | null = this.nguoiDung()): string[] {
    if (!user) return [];
    const rolesRbac = user.vai_tro_rbac ?? [];
    if (rolesRbac.length > 0) return rolesRbac;
    return user.vai_tro ? [user.vai_tro] : [];
  }

  tenVaiTroHienThi(user: NguoiDung | null = this.nguoiDung()): string {
    if (!user) return '';
    if (user.ten_vai_tro_rbac && user.ten_vai_tro_rbac.length > 0) {
      return user.ten_vai_tro_rbac.join(', ');
    }
    return this.vaiTroHieuLuc(user)
      .map((ma) => AuthService.TEN_VAI_TRO[ma] ?? ma)
      .join(', ');
  }

  coVaiTro(maVaiTro: string): boolean {
    return this.vaiTroHieuLuc().includes(maVaiTro);
  }

  coVaiTroQuanTri(user: NguoiDung | null = this.nguoiDung()): boolean {
    if (!user) return false;
    const roles = this.vaiTroHieuLuc(user);
    if (
      roles.some((r) =>
        ['ADMIN', 'PHONG_DAO_TAO', 'PHONG_KHAO_THI', 'TRUONG_KHOA'].includes(r),
      )
    ) {
      return true;
    }
    const tapQuyen = new Set(user.quyen ?? []);
    return AuthService.QUYEN_QUAN_TRI.some((q) => tapQuyen.has(q));
  }

  coQuyen(maQuyen: string): boolean {
    const user = this.nguoiDung();
    if (!user) return false;
    if (this.coVaiTro('ADMIN')) return true;
    return this.quyen().has(maQuyen);
  }

  coBatKyQuyen(cacQuyen: readonly string[]): boolean {
    const user = this.nguoiDung();
    if (!user) return false;
    if (this.coVaiTro('ADMIN')) return true;
    if (cacQuyen.length === 0) return true;
    const tap = this.quyen();
    return cacQuyen.some((q) => tap.has(q));
  }

  layToken(): string | null {
    const token = this.docToken();
    if (token !== this.token()) this.token.set(token);
    return token;
  }

  dangNhap(
    taiKhoan: string,
    password: string,
    ghiNho: boolean,
    loaiTaiKhoan?: 'email' | 'ma_sv',
    vaiTroCong?: VaiTro,
  ): Observable<NguoiDung> {
    const kieu = loaiTaiKhoan ?? (taiKhoan.includes('@') ? 'email' : 'ma_sv');
    const thongTinDangNhap = {
      ...(kieu === 'ma_sv' ? { ma_sv: taiKhoan, password } : { email: taiKhoan, password }),
      ...(vaiTroCong ? { vai_tro: vaiTroCong } : {}),
    };

    return this.http.post<PhanHoiDangNhap>(`${this.goc}/auth/login`, thongTinDangNhap).pipe(
      map(({ data }) => {
        const user = data.nguoi_dung;
        const vaiTroHopLe = user?.vai_tro;
        const rolesHieuLuc = this.vaiTroHieuLuc(user);
        const laQuanTri = this.coVaiTroQuanTri(user);
        const khopCong =
          !vaiTroCong ||
          (vaiTroCong === 'ADMIN'
            ? laQuanTri
            : rolesHieuLuc.includes(vaiTroCong));

        if (!vaiTroHopLe || !khopCong) {
          this.xoaPhien();
          throw new HttpErrorResponse({
            status: 403,
            error: {
              ma_loi: 'ROLE_MISMATCH',
              message:
                'Tài khoản không thuộc vai trò của cổng đăng nhập này. Vui lòng chọn đúng cổng đăng nhập.',
            },
          });
        }
        this.luuToken(data.token, ghiNho);
        this.nguoiDung.set(user);
        return user;
      }),
    );
  }

  layNguoiDung(): Observable<NguoiDung> {
    return this.http.get<PhanHoiNguoiDung>(`${this.goc}/auth/me`).pipe(
      map(({ data }) => data),
      tap((nguoiDung) => this.nguoiDung.set(nguoiDung)),
      catchError((loi: unknown) => {
        if (loi instanceof HttpErrorResponse && loi.status === 401) {
          this.xoaPhien();
        }
        return throwError(() => loi);
      }),
    );
  }

  capNhatHoSo(duLieu: CapNhatHoSoInput): Observable<NguoiDung> {
    return this.http.put<PhanHoiNguoiDung>(`${this.goc}/me`, duLieu).pipe(
      map(({ data }) => data),
      tap((nguoiDung) => this.nguoiDung.set(nguoiDung)),
    );
  }

  dongBoNguoiDungHienTai(capNhat: Partial<NguoiDung>): void {
    this.nguoiDung.update((hienTai) => (hienTai ? { ...hienTai, ...capNhat } : hienTai));
  }

  doiMatKhau(matKhauCu: string, password: string, passwordConfirmation: string): Observable<void> {
    return this.http
      .post<PhanHoi<null>>(`${this.goc}/auth/change-password`, {
        mat_khau_cu: matKhauCu,
        password,
        password_confirmation: passwordConfirmation,
      })
      .pipe(
        tap(() => {
          this.nguoiDung.update((nguoiDung) =>
            nguoiDung ? { ...nguoiDung, must_change_password: false } : nguoiDung,
          );
        }),
        map(() => undefined),
      );
  }

  dangXuat(): Observable<void> {
    if (!this.layToken()) {
      this.xoaPhien();
      return of(undefined);
    }

    return this.http.post<PhanHoi<null>>(`${this.goc}/auth/logout`, {}).pipe(
      map(() => undefined),
      tap(() => this.xoaPhien()),
    );
  }

  xoaPhien(): void {
    sessionStorage.removeItem(this.khoaToken);
    localStorage.removeItem(this.khoaToken);
    this.token.set(null);
    this.nguoiDung.set(null);
  }

  private luuToken(token: string, ghiNho: boolean): void {
    this.xoaTokenDaLuu();
    (ghiNho ? localStorage : sessionStorage).setItem(this.khoaToken, token);
    this.token.set(token);
  }

  private xoaTokenDaLuu(): void {
    sessionStorage.removeItem(this.khoaToken);
    localStorage.removeItem(this.khoaToken);
    this.token.set(null);
  }

  private docToken(): string | null {
    return sessionStorage.getItem(this.khoaToken) ?? localStorage.getItem(this.khoaToken);
  }
}
