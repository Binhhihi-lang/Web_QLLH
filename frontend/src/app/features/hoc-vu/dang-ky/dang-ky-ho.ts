import { Component, ElementRef, HostListener, computed, inject, signal, viewChild } from '@angular/core';
import { Observable, finalize, map, of } from 'rxjs';
import { LopHocPhan, SinhVien, TuyChonHocKy, TuyChonLopHanhChinh } from '@core/models/dao-tao.model';
import { SinhVienService } from '@core/services/sinh-vien.service';
import { LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { chuanHoaTimKiem } from '@core/utils/chuan-hoa-tim-kiem';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { ChonTimKiem, LuaChonTimKiem } from '@shared/ui/chon-tim-kiem';
import { PageHeader } from '@shared/ui/page-header';
import {
  DangKyService,
  KetQuaDangKyHangLoat,
} from './dang-ky.service';

@Component({
  selector: 'app-dang-ky-ho',
  standalone: true,
  imports: [AppAlert, AppButton, ChonTimKiem, PageHeader],
  template: `
    <app-page-header
      title="Đăng ký học phần"
      description="Chọn học kỳ để lọc lớp học phần đang mở, sau đó đăng ký cho từng sinh viên hoặc xử lý cả lớp hành chính."
    />

    @if (thongBao()) {
      <app-alert [muc]="thongBaoMuc()">{{ thongBao() }}</app-alert>
    }

    @if (loiTai()) {
      <app-alert muc="danger" title="Không tải được dữ liệu">{{ loiTai() }}</app-alert>
    }

    <section class="the">
      <div class="the-dau">
        <span class="material-icons" aria-hidden="true">date_range</span>
        <div>
          <h2>Học kỳ đăng ký</h2>
          <p>Lọc danh sách lớp học phần đang mở theo học kỳ để đăng ký chính xác.</p>
        </div>
      </div>
      <div class="chon-hoc-ky">
        <span class="nhan">Học kỳ áp dụng</span>
        <app-chon-tim-kiem
          id="chon-hoc-ky-dang-ky"
          placeholder="Tìm theo tên học kỳ, mã học kỳ, năm học…"
          [nguon]="nguonHocKy"
          [giaTri]="hocKyId()"
          [nhanDaChon]="nhanHocKy()"
          (giaTriChange)="chonHocKy($event)"
        />
      </div>
    </section>

    <section class="the">
      <div class="the-dau">
        <span class="material-icons" aria-hidden="true">person_add</span>
        <div>
          <h2>Đăng ký cho sinh viên</h2>
          <p>Tìm kiếm và chọn một sinh viên cùng lớp học phần đang mở.</p>
        </div>
      </div>
      <form class="luoi-form" (submit)="dangKyDon($event)">
        <div class="truong">
          <span class="nhan">Sinh viên *</span>
          <app-chon-tim-kiem
            id="dang-ky-sinh-vien"
            placeholder="Tìm theo mã SV, họ tên, email…"
            [nguon]="nguonSinhVien"
            [giaTri]="sinhVienId()"
            [nhanDaChon]="nhanSinhVien()"
            (giaTriChange)="chonSinhVien($event)"
          />
        </div>
        <div class="truong">
          <span class="nhan">Lớp học phần *</span>
          <app-chon-tim-kiem
            id="dang-ky-lop-don"
            placeholder="Tìm theo mã lớp, tên môn, giảng viên…"
            [nguon]="nguonLopHocPhan()"
            [giaTri]="lopHocPhanId()"
            [nhanDaChon]="nhanLopDon()"
            (giaTriChange)="chonLopDon($event)"
          />
        </div>
        <div class="nut-form">
          <app-button type="submit" [loading]="dangGuiDon()" [disabled]="!coDuLieuDon() || dangTai()">
            <span class="material-icons" aria-hidden="true">person_add</span>
            Đăng ký
          </app-button>
        </div>
      </form>
    </section>

    <section class="the">
      <div class="the-dau">
        <span class="material-icons" aria-hidden="true">groups</span>
        <div>
          <h2>Đăng ký theo lớp hành chính</h2>
          <p>Hệ thống xử lý độc lập từng sinh viên trong lớp hành chính và giữ lại kết quả để đối soát.</p>
        </div>
      </div>
      <div class="luoi-form">
        <div class="truong">
          <span class="nhan">Lớp học phần *</span>
          <app-chon-tim-kiem
            id="dang-ky-lop-hang-loat"
            placeholder="Tìm theo mã lớp, tên môn, giảng viên…"
            [nguon]="nguonLopHocPhan()"
            [giaTri]="lopHangLoatId()"
            [nhanDaChon]="nhanLopHangLoat()"
            (giaTriChange)="chonLopHangLoat($event)"
          />
        </div>
        <div class="truong">
          <span class="nhan">Lớp hành chính *</span>
          <app-chon-tim-kiem
            id="dang-ky-lop-hanh-chinh"
            placeholder="Tìm theo tên lớp, khóa học, ngành…"
            [nguon]="nguonLopHanhChinh"
            [giaTri]="lopHanhChinhId()"
            [nhanDaChon]="nhanLopHanhChinh()"
            (giaTriChange)="chonLopHanhChinh($event)"
          />
        </div>
        <div class="nut-form">
          <app-button
            variant="secondary"
            [disabled]="!coDuLieuHangLoat() || dangTai()"
            (click)="moXacNhan()"
          >
            <span class="material-icons" aria-hidden="true">playlist_add</span>
            Xem và xác nhận
          </app-button>
        </div>
      </div>
    </section>

    @if (moHopThoai()) {
      <div class="nen" (click)="dongHopThoai()" aria-hidden="true"></div>
      <section
        #hopThoai
        class="hop-thoai"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tieu-de-xac-nhan"
        tabindex="-1"
      >
        <div class="hop-dau">
          <span class="material-icons" aria-hidden="true">playlist_add_check</span>
          <div>
            <h2 id="tieu-de-xac-nhan">
              {{ ketQuaHangLoat() ? 'Kết quả đăng ký hàng loạt' : 'Xác nhận đăng ký hàng loạt' }}
            </h2>
            <p>
              {{ lopDangChon()?.ma_lop_hp }} · {{ lopHCdangChon()?.label }}
            </p>
          </div>
          <button type="button" class="dong" aria-label="Đóng hộp thoại" (click)="dongHopThoai()">
            <span class="material-icons" aria-hidden="true">close</span>
          </button>
        </div>

        @if (ketQuaHangLoat(); as result) {
          <div class="tong-ket" aria-live="polite">
            <strong>{{ result.thanh_cong }} thành công</strong>
            <span>{{ result.that_bai }} thất bại · {{ result.chi_tiet.length }} sinh viên</span>
          </div>
          <div class="bang-ket-qua">
            <table>
              <thead>
                <tr><th>Mã sinh viên</th><th>Kết quả</th><th>Chi tiết</th></tr>
              </thead>
              <tbody>
                @for (line of result.chi_tiet; track line.sinh_vien_id) {
                  <tr>
                    <td>{{ line.ma_sv || '—' }}</td>
                    <td>
                      <span class="nhan-ket-qua" [class.loi]="line.ket_qua === 'THAT_BAI'">
                        {{ line.ket_qua === 'THANH_CONG' ? 'Thành công' : 'Thất bại' }}
                      </span>
                    </td>
                    <td>{{ line.message || (line.ket_qua === 'THANH_CONG' ? 'Đã đăng ký thành công.' : (line.ma_loi || 'Không thể đăng ký học phần.')) }}</td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        } @else {
          <p>
            Xác nhận đăng ký lớp học phần cho
            <strong>{{ soSinhVienDuKien() }}</strong> sinh viên đang hoạt động thuộc
            <strong>{{ lopHCdangChon()?.label }}</strong>?
          </p>
          <p class="goi-y">Mỗi sinh viên được xử lý riêng; một dòng lỗi không làm dừng các dòng còn lại.</p>
        }

        <div class="nut-hop">
          @if (!ketQuaHangLoat()) {
            <app-button variant="secondary" (click)="dongHopThoai()">Quay lại</app-button>
            <app-button [loading]="dangGuiHangLoat()" [disabled]="soSinhVienDuKien() === 0" (click)="xacNhanHangLoat()">
              Xác nhận đăng ký
            </app-button>
          } @else {
            <app-button (click)="dongHopThoai()">Đóng</app-button>
          }
        </div>
      </section>
    }
  `,
  styles: `
    :host{display:grid;gap:16px}
    .the{padding:20px;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-lg);box-shadow:var(--shadow-sm)}
    .the-dau{display:flex;align-items:flex-start;gap:12px;margin-bottom:18px}
    .the-dau>.material-icons{display:grid;place-items:center;width:40px;height:40px;flex:none;border-radius:var(--radius);background:var(--color-primary-soft);color:var(--color-on-primary-soft);font-size:21px}
    .the-dau h2,.hop-dau h2{margin:0;color:var(--color-ink);font:600 var(--text-h3) var(--font-heading)}
    .the-dau p,.hop-dau p{margin:5px 0 0;color:var(--color-ink-muted);font-size:var(--text-small)}
    .chon-hoc-ky{max-width:460px;display:grid;gap:6px}
    .luoi-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:end;gap:14px}
    .truong{display:grid;gap:6px;min-width:0}
    .nhan{color:var(--color-ink-muted);font-size:var(--text-small);font-weight:600}
    .nut-form{display:flex;justify-content:flex-end;grid-column:1/-1}
    .nen{position:fixed;inset:0;z-index:90;background:rgba(15,23,42,.48)}
    .hop-thoai{position:fixed;inset:50% auto auto 50%;z-index:91;display:grid;gap:18px;width:min(760px,calc(100vw - 32px));max-height:calc(100dvh - 32px);overflow:auto;transform:translate(-50%,-50%);padding:22px;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg)}
    .hop-thoai:focus{outline:none}
    .hop-dau{display:flex;align-items:flex-start;gap:12px}
    .hop-dau>.material-icons{color:var(--color-primary);font-size:24px}
    .hop-dau>div{flex:1}
    .dong{display:grid;place-items:center;width:36px;height:36px;border:0;border-radius:var(--radius);background:transparent;color:var(--color-ink-muted);cursor:pointer}
    .dong:hover{background:var(--color-surface-alt);color:var(--color-ink)}
    .tong-ket{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:var(--radius);background:var(--color-success-soft);color:var(--color-on-success-soft);font-size:var(--text-small)}
    .tong-ket span,.goi-y{color:var(--color-ink-muted);font-size:var(--text-small)}
    .bang-ket-qua{overflow:auto;max-height:44dvh;border:1px solid var(--color-border);border-radius:var(--radius)}
    table{width:100%;border-collapse:collapse;font-size:var(--text-small)}
    th,td{padding:10px 12px;text-align:left;border-bottom:1px solid var(--color-border-soft)}
    th{position:sticky;top:0;background:var(--color-surface-alt);color:var(--color-ink-muted);font-size:var(--text-caption);text-transform:uppercase;letter-spacing:.03em}
    .nhan-ket-qua{color:var(--color-on-success-soft);font-weight:600}
    .nhan-ket-qua.loi{color:var(--color-on-danger-soft)}
    .nut-hop{display:flex;justify-content:flex-end;gap:8px}
    .goi-y{margin-top:-14px}
    @media(max-width:680px){.the{padding:16px}.chon-hoc-ky{max-width:none}.luoi-form{grid-template-columns:1fr}.nut-form{grid-column:auto}.nut-form app-button{width:100%}.nut-hop{flex-direction:column-reverse}.nut-hop app-button{width:100%}.hop-thoai{padding:17px}}
  `,
})
export class DangKyHo {
  private readonly sinhVienService = inject(SinhVienService);
  private readonly lopHocPhanService = inject(LopHocPhanService);
  private readonly service = inject(DangKyService);
  private readonly toast = inject(AppToastService);
  private readonly hopThoai = viewChild<ElementRef<HTMLElement>>('hopThoai');

  readonly dsHocKy = signal<TuyChonHocKy[]>([]);
  readonly hocKyId = signal<number | null>(null);
  readonly sinhVien = signal<SinhVien[]>([]);
  readonly lopHocPhan = signal<LopHocPhan[]>([]);
  readonly lopHanhChinh = signal<TuyChonLopHanhChinh[]>([]);

  readonly sinhVienId = signal<number | null>(null);
  readonly lopHocPhanId = signal<number | null>(null);
  readonly lopHangLoatId = signal<number | null>(null);
  readonly lopHanhChinhId = signal<number | null>(null);
  readonly soSinhVienDuKien = signal(0);

  readonly dangTai = signal(true);
  readonly dangGuiDon = signal(false);
  readonly dangGuiHangLoat = signal(false);
  readonly loiTai = signal<string | null>(null);
  readonly thongBao = signal<string | null>(null);
  readonly thongBaoMuc = signal<'success' | 'danger'>('success');
  readonly moHopThoai = signal(false);
  readonly ketQuaHangLoat = signal<KetQuaDangKyHangLoat | null>(null);

  readonly nhanHocKy = computed(() => {
    const id = this.hocKyId();
    return id ? (this.dsHocKy().find((k) => k.id === id)?.label ?? '') : '';
  });
  readonly nhanSinhVien = computed(() => {
    const id = this.sinhVienId();
    const sv = id ? this.sinhVien().find((s) => s.id === id) : null;
    if (!sv) return '';
    const lop = sv.lop_hanh_chinh?.ma_lop || sv.lop_hanh_chinh?.ten_lop || '';
    const khoa = sv.lop_hanh_chinh?.khoa_hoc || '';
    const phu = [lop, khoa].filter(Boolean).join(' - ');
    return phu ? `${sv.ma_sv} · ${sv.ho_ten} (${phu})` : `${sv.ma_sv} · ${sv.ho_ten}`;
  });
  readonly nhanLopDon = computed(() => {
    const id = this.lopHocPhanId();
    const l = id ? this.lopHocPhan().find((row) => row.id === id) : null;
    return l ? `${l.ma_lop_hp} · ${l.mon_hoc.ten_mon}` : '';
  });
  readonly nhanLopHangLoat = computed(() => {
    const id = this.lopHangLoatId();
    const l = id ? this.lopHocPhan().find((row) => row.id === id) : null;
    return l ? `${l.ma_lop_hp} · ${l.mon_hoc.ten_mon}` : '';
  });
  readonly nhanLopHanhChinh = computed(() => {
    const id = this.lopHanhChinhId();
    return id ? (this.lopHanhChinh().find((row) => row.id === id)?.label ?? '') : '';
  });

  readonly coDuLieuDon = computed(() => !!this.sinhVienId() && !!this.lopHocPhanId());
  readonly coDuLieuHangLoat = computed(() => !!this.lopHangLoatId() && !!this.lopHanhChinhId());
  readonly lopDangChon = computed(() =>
    this.lopHocPhan().find((row) => row.id === this.lopHangLoatId()),
  );
  readonly lopHCdangChon = computed(() =>
    this.lopHanhChinh().find((row) => row.id === this.lopHanhChinhId()),
  );

  readonly nguonHocKy = (tuKhoa: string): Observable<LuaChonTimKiem[]> => {
    const kim = chuanHoaTimKiem(tuKhoa);
    const ds = this.dsHocKy().map((k) => ({
      id: k.id,
      label: k.label,
      ma: k.nam_hoc ?? null,
      phu: k.trang_thai === 'ONGOING' ? 'Đang diễn ra' : k.trang_thai === 'UPCOMING' ? 'Sắp tới' : 'Đã đóng',
    }));
    return of(
      kim
        ? ds.filter((m) => chuanHoaTimKiem(`${m.ma ?? ''} ${m.label} ${m.phu ?? ''}`).includes(kim))
        : ds,
    );
  };

  readonly nguonSinhVien = (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
    this.sinhVienService
      .layDanhSach({
        page: 1,
        per_page: 50,
        trang_thai: true,
        ...(tuKhoa.trim() ? { q: tuKhoa.trim() } : {}),
      })
      .pipe(
        map((res) => {
          this.tronSinhVien(res.data);
          return res.data.map((sv) => ({
            id: sv.id,
            label: sv.ho_ten,
            ma: sv.ma_sv,
            phu:
              [sv.lop_hanh_chinh?.ten_lop || sv.lop_hanh_chinh?.ma_lop, sv.lop_hanh_chinh?.khoa_hoc]
                .filter(Boolean)
                .join(' · ') || sv.email,
          }));
        }),
      );

  readonly nguonLopHocPhan = computed(() => {
    const hkId = this.hocKyId() ?? undefined;
    return (tuKhoa: string): Observable<LuaChonTimKiem[]> =>
      this.lopHocPhanService
        .layDanhSach({
          page: 1,
          per_page: 50,
          trang_thai: 'OPEN',
          ...(hkId ? { hoc_ky_id: hkId } : {}),
          ...(tuKhoa.trim() ? { q: tuKhoa.trim() } : {}),
        })
        .pipe(
          map((res) => {
            this.tronLopHocPhan(res.data);
            return res.data.map((l) => ({
              id: l.id,
              label: `${l.mon_hoc.ten_mon}${l.giang_vien ? ' · ' + l.giang_vien.ho_ten : ''}`,
              ma: l.ma_lop_hp,
              phu: `Còn ${Math.max(0, l.si_so_toi_da - l.si_so_hien_tai)} chỗ`,
            }));
          }),
        );
  });

  readonly nguonLopHanhChinh = (tuKhoa: string): Observable<LuaChonTimKiem[]> => {
    const kim = chuanHoaTimKiem(tuKhoa);
    const ds = this.lopHanhChinh().map((l) => ({
      id: l.id,
      label: l.label,
      ma: l.khoa_hoc ?? null,
      phu: l.nganh ?? null,
    }));
    return of(
      kim
        ? ds.filter((m) => chuanHoaTimKiem(`${m.ma ?? ''} ${m.label} ${m.phu ?? ''}`).includes(kim))
        : ds,
    );
  };

  constructor() {
    this.taiDuLieu();
  }

  chonHocKy(id: number | null): void {
    this.hocKyId.set(id);
    this.lopHocPhanId.set(null);
    this.lopHangLoatId.set(null);
    this.taiLopHocPhanTheoKy(id);
  }

  chonSinhVien(id: number | null): void {
    this.sinhVienId.set(id);
  }

  chonLopDon(id: number | null): void {
    this.lopHocPhanId.set(id);
  }

  chonLopHangLoat(id: number | null): void {
    this.lopHangLoatId.set(id);
  }

  chonLopHanhChinh(id: number | null): void {
    this.lopHanhChinhId.set(id);
    if (!id) {
      this.soSinhVienDuKien.set(0);
      return;
    }
    this.sinhVienService
      .layDanhSach({ page: 1, per_page: 10, trang_thai: true, lop_hanh_chinh_id: id })
      .subscribe({
        next: (res) => this.soSinhVienDuKien.set(res.meta.total),
        error: () =>
          this.soSinhVienDuKien.set(
            this.sinhVien().filter((row) => row.trang_thai && row.lop_hanh_chinh?.id === id).length,
          ),
      });
  }

  taiDuLieu(): void {
    this.dangTai.set(true);
    this.loiTai.set(null);
    let remaining = 3;
    const done = () => {
      remaining -= 1;
      if (remaining === 0) this.dangTai.set(false);
    };

    this.lopHocPhanService
      .layTuyChon('semesters')
      .pipe(finalize(done))
      .subscribe({
        next: (rows) => {
          const ds = rows as TuyChonHocKy[];
          this.dsHocKy.set(ds);
          const macDinh =
            ds.find((k) => k.trang_thai === 'ONGOING') ??
            ds.find((k) => k.trang_thai === 'UPCOMING') ??
            ds[0];
          const kyMacDinhId = macDinh?.id ?? null;
          this.hocKyId.set(kyMacDinhId);
          this.taiLopHocPhanTheoKy(kyMacDinhId);
        },
        error: () => {
          this.loiTai.set('Không thể tải danh sách học kỳ.');
          this.taiLopHocPhanTheoKy(null);
        },
      });

    this.sinhVienService
      .layDanhSach({ page: 1, per_page: 100, trang_thai: true })
      .pipe(finalize(done))
      .subscribe({
        next: (response) => this.sinhVien.set(response.data),
        error: () => this.loiTai.set('Không thể tải danh sách sinh viên.'),
      });

    this.sinhVienService
      .layTuyChonLop()
      .pipe(finalize(done))
      .subscribe({
        next: (rows) => this.lopHanhChinh.set(rows),
        error: () => this.loiTai.set('Không thể tải danh sách lớp hành chính.'),
      });
  }

  private taiLopHocPhanTheoKy(hocKyId: number | null): void {
    this.lopHocPhanService
      .layDanhSach({
        page: 1,
        per_page: 100,
        trang_thai: 'OPEN',
        ...(hocKyId ? { hoc_ky_id: hocKyId } : {}),
      })
      .subscribe({
        next: (response) => this.lopHocPhan.set(response.data),
        error: () => this.loiTai.set('Không thể tải danh sách lớp học phần.'),
      });
  }

  private tronSinhVien(moi: SinhVien[]): void {
    this.sinhVien.update((cu) => {
      const mapSv = new Map(cu.map((s) => [s.id, s]));
      moi.forEach((s) => mapSv.set(s.id, s));
      return [...mapSv.values()];
    });
  }

  private tronLopHocPhan(moi: LopHocPhan[]): void {
    this.lopHocPhan.update((cu) => {
      const mapLop = new Map(cu.map((l) => [l.id, l]));
      moi.forEach((l) => mapLop.set(l.id, l));
      return [...mapLop.values()];
    });
  }

  dangKyDon(event: Event): void {
    event.preventDefault();
    if (!this.coDuLieuDon() || this.dangGuiDon()) return;
    this.dangGuiDon.set(true);
    this.thongBao.set(null);
    this.service.dangKyHo(this.sinhVienId()!, this.lopHocPhanId()!).subscribe({
      next: () => {
        const msg = 'Đã đăng ký học phần cho sinh viên.';
        this.thongBaoMuc.set('success');
        this.thongBao.set(msg);
        this.toast.hien(msg, 'success');
        this.sinhVienId.set(null);
        this.lopHocPhanId.set(null);
        this.dangGuiDon.set(false);
        this.taiLopHocPhanTheoKy(this.hocKyId());
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không thể đăng ký học phần.';
        this.thongBaoMuc.set('danger');
        this.thongBao.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangGuiDon.set(false);
      },
    });
  }

  moXacNhan(): void {
    if (!this.coDuLieuHangLoat() || this.dangTai()) return;
    this.ketQuaHangLoat.set(null);
    this.moHopThoai.set(true);
    queueMicrotask(() => this.hopThoai()?.nativeElement.focus());
  }

  xacNhanHangLoat(): void {
    if (!this.coDuLieuHangLoat() || this.dangGuiHangLoat()) return;
    this.dangGuiHangLoat.set(true);
    this.service
      .dangKyHangLoat({
        lop_hoc_phan_id: this.lopHangLoatId()!,
        lop_hanh_chinh_id: this.lopHanhChinhId()!,
      })
      .subscribe({
        next: (result) => {
          this.ketQuaHangLoat.set(result);
          this.dangGuiHangLoat.set(false);
          this.taiLopHocPhanTheoKy(this.hocKyId());
          this.toast.hien(
            `Đăng ký hàng loạt: ${result.thanh_cong} thành công, ${result.that_bai} thất bại.`,
            result.that_bai > 0 ? 'warning' : 'success',
          );
        },
        error: (error: { error?: { message?: string } }) => {
          const msg = error.error?.message ?? 'Không thể đăng ký hàng loạt.';
          this.thongBaoMuc.set('danger');
          this.thongBao.set(msg);
          this.toast.hien(msg, 'danger');
          this.dangGuiHangLoat.set(false);
          this.dongHopThoai();
        },
      });
  }

  dongHopThoai(): void {
    if (this.dangGuiHangLoat()) return;
    this.moHopThoai.set(false);
    this.ketQuaHangLoat.set(null);
  }

  @HostListener('document:keydown.escape')
  khiNhanEscape(): void {
    if (this.moHopThoai() && !this.dangGuiHangLoat()) this.dongHopThoai();
  }
}
