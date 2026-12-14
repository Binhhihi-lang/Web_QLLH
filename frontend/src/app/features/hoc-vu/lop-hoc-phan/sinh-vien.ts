import { Component, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { AuthService } from '@core/auth/auth.service';
import { LopHocPhan } from '@core/models/dao-tao.model';
import { LopHocPhanService, SinhVienLop } from '@core/services/lop-hoc-phan.service';
import { chuanHoaTimKiem } from '@core/utils/chuan-hoa-tim-kiem';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { CotBang, DataTable, OTuyChinh } from '@shared/ui/data-table';
import { PageHeader } from '@shared/ui/page-header';
import { SearchInput } from '@shared/ui/search-input';

@Component({
  selector: 'app-lop-hoc-phan-sinh-vien',
  standalone: true,
  imports: [AppAlert, AppButton, DataTable, OTuyChinh, PageHeader, RouterLink, SearchInput],
  template: `
    <app-page-header
      title="Sinh viên lớp học phần"
      [description]="
        laSinhVien()
          ? 'Danh sách sinh viên cùng lớp.'
          : 'Danh sách sinh viên có đăng ký đang hiệu lực.'
      "
    >
      <a class="back" [routerLink]="['/lop-hoc-phan', id]">
        <span class="material-icons" aria-hidden="true">arrow_back</span>
        Quay lại lớp học phần
      </a>
    </app-page-header>
    @if (hocKyDaDong() && !laSinhVien()) {
      <app-alert class="canh-bao-khoa" muc="warning" title="Học kỳ đã đóng">
        Học kỳ đã đóng, không thể hủy đăng ký của sinh viên.
      </app-alert>
    } @else if (lop()?.da_chot_diem && !laSinhVien()) {
      <app-alert class="canh-bao-khoa" muc="info" title="Lớp đã chốt điểm">
        Lớp học phần đã chốt điểm, không thể hủy đăng ký của sinh viên.
      </app-alert>
    }
    @if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    }
    @if (rows().length) {
      <section class="loc">
        <app-search-input
          class="tim"
          placeholder="Tìm theo mã SV hoặc họ tên…"
          (valueChange)="tuKhoa.set($event)"
        />
        @if (dangLoc()) {
          <span class="dem">Khớp {{ rowsHienThi().length }}/{{ rows().length }} sinh viên</span>
        }
      </section>
    }
    <app-data-table
      [cot]="cot()"
      [rows]="rowsHienThi()"
      [khoa]="laSinhVien() ? 'ma_sv' : 'id'"
      [dangTai]="dangTai()"
      [loi]="null"
      (thuLai)="tai()"
      [tieuDeRong]="tieuDeRong()"
      [moTaRong]="moTaRong()"
    >
      <ng-template appOTuyChinh="thao_tac" let-row>
        @if (laAdmin() && !khoaHuyDangKy()) {
          <app-button
            variant="danger"
            size="sm"
            (click)="huy(row)"
            [disabled]="dangHuy().has(row.dang_ky_hoc_phan_id)"
          >
            <span class="material-icons" aria-hidden="true">person_remove</span>
            Hủy đăng ký
          </app-button>
        }
      </ng-template>
    </app-data-table>
  `,
  styles: `
    .back {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font-size: var(--text-small);
      font-weight: 600;
      text-decoration: none;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .back:hover {
      background: var(--color-primary-soft);
      border-color: var(--color-primary);
      color: var(--color-primary);
    }
    .back .material-icons {
      font-size: 18px;
    }
    .canh-bao-khoa {
      display: block;
      margin-bottom: 12px;
    }
    .loc {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }
    .loc .tim {
      flex: 1 1 260px;
      max-width: 340px;
    }
    .dem {
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }
  `,
})
export class LopHocPhanSinhVien {
  private readonly service = inject(LopHocPhanService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(AppToastService);
  readonly id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id'));
  readonly lop = signal<LopHocPhan | null>(null);
  readonly rows = signal<SinhVienLop[]>([]);
  readonly tuKhoa = signal('');
  readonly dangTai = signal(true);
  readonly loi = signal<string | null>(null);
  readonly dangHuy = signal<Set<number>>(new Set());
  readonly laAdmin = computed(() => this.auth.nguoiDung()?.vai_tro === 'ADMIN');
  readonly laSinhVien = computed(() => this.auth.nguoiDung()?.vai_tro === 'SINH_VIEN');
  readonly hocKyDaDong = computed(() => this.lop()?.hoc_ky?.trang_thai === 'CLOSED');
  readonly khoaHuyDangKy = computed(
    () => this.hocKyDaDong() || !!this.lop()?.da_chot_diem,
  );
  /** Chỉ ảnh hưởng phần hiển thị; `rows()` vẫn là dữ liệu đầy đủ để hủy đăng ký. */
  readonly rowsHienThi = computed(() => {
    const tuKhoa = chuanHoaTimKiem(this.tuKhoa());

    if (tuKhoa === '') {
      return this.rows();
    }

    return this.rows().filter((row) =>
      // `email`/`lop` vắng mặt với SINH_VIEN: nối thẳng sẽ sinh chữ "undefined"
      // trong khoá tìm kiếm, gõ "undef" lại ra cả danh sách.
      chuanHoaTimKiem(
        [row.ma_sv, row.ho_ten, row.email, row.lop].filter(Boolean).join(' '),
      ).includes(tuKhoa),
    );
  });
  readonly dangLoc = computed(() => chuanHoaTimKiem(this.tuKhoa()) !== '');
  readonly tieuDeRong = computed(() =>
    this.dangLoc() ? 'Không tìm thấy sinh viên' : 'Chưa có sinh viên',
  );
  readonly moTaRong = computed(() =>
    this.dangLoc()
      ? `Không có sinh viên nào khớp "${this.tuKhoa().trim()}".`
      : 'Lớp học phần này chưa có đăng ký hiệu lực.',
  );
  readonly cot = computed<CotBang<SinhVienLop>[]>(() => {
    // SINH_VIEN chỉ nhận `ma_sv` + `ho_ten` từ API, khai thêm cột sẽ ra ô trống.
    if (this.laSinhVien()) {
      return [
        { khoa: 'ma_sv', nhan: 'Mã sinh viên', rong: '150px' },
        { khoa: 'ho_ten', nhan: 'Họ và tên' },
      ];
    }

    return [
      { khoa: 'ma_sv', nhan: 'Mã sinh viên', rong: '150px' },
      { khoa: 'ho_ten', nhan: 'Họ và tên' },
      { khoa: 'email', nhan: 'Email' },
      { khoa: 'lop', nhan: 'Lớp hành chính', rong: '160px' },
      ...(this.laAdmin() && !this.khoaHuyDangKy()
        ? [{ khoa: 'thao_tac', nhan: 'Thao tác', rong: '150px' }]
        : []),
    ];
  });

  constructor() {
    (this.service as Partial<LopHocPhanService>).layMot?.(this.id)?.subscribe({
      next: (lop) => this.lop.set(lop),
      error: () => {},
    });
    this.tai();
  }

  tai(): void {
    this.dangTai.set(true);
    this.loi.set(null);
    this.service.laySinhVien(this.id).subscribe({
      next: (rows) => {
        this.rows.set(rows);
        this.dangTai.set(false);
      },
      error: () => {
        this.loi.set('Không tải được danh sách sinh viên.');
        this.dangTai.set(false);
      },
    });
  }

  huy(row: SinhVienLop): void {
    const xacNhan = confirm(`Hủy đăng ký học phần của ${row.ho_ten}?`);
    if (!xacNhan) return;
    const lyDo = prompt('Nhập lý do hủy đăng ký:')?.trim();
    if (!lyDo) return;

    const id = row.dang_ky_hoc_phan_id;
    this.dangHuy.update((ids) => new Set(ids).add(id));
    this.loi.set(null);
    this.service.huyDangKy(id, lyDo).subscribe({
      next: () => {
        this.dangHuy.update((ids) => {
          const next = new Set(ids);
          next.delete(id);
          return next;
        });
        this.toast.hien(`Đã hủy đăng ký của ${row.ho_ten}.`, 'success');
        this.tai();
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không thể hủy đăng ký học phần.';
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangHuy.update((ids) => {
          const next = new Set(ids);
          next.delete(id);
          return next;
        });
      },
    });
  }
}
