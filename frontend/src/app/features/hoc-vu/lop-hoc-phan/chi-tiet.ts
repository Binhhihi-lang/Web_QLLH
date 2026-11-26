import { Component, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '@core/auth/auth.service';
import { LopHocPhan, TrangThaiLopHocPhan } from '@core/models/dao-tao.model';
import { LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { PageHeader } from '@shared/ui/page-header';
import { StatusBadge } from '@shared/ui/status-badge';

@Component({
  selector: 'app-lop-hoc-phan-chi-tiet',
  standalone: true,
  imports: [RouterLink, AppAlert, AppButton, PageHeader, StatusBadge],
  template: `
    @if (lop(); as x) {
      <app-page-header
        [title]="x.ma_lop_hp"
        [description]="x.mon_hoc.ten_mon + ' · ' + x.hoc_ky.ten_hoc_ky"
      >
        <app-button variant="secondary" routerLink="/lop-hoc-phan">
          <span class="material-icons" aria-hidden="true">arrow_back</span>
          Danh sách lớp học phần
        </app-button>
        @if (laAdmin() && !hocKyDaDong()) {
          <app-button variant="secondary" [routerLink]="['/lop-hoc-phan', x.id, 'sua']">
            <span class="material-icons" aria-hidden="true">edit</span>
            Sửa lớp
          </app-button>
          @if (x.trang_thai !== 'CANCELLED') {
            @if (x.trang_thai === 'OPEN') {
              <app-button variant="secondary" (click)="doiTrangThai('CLOSED')">
                <span class="material-icons" aria-hidden="true">lock</span>
                Đóng lớp
              </app-button>
            } @else {
              <app-button variant="secondary" (click)="doiTrangThai('OPEN')">
                <span class="material-icons" aria-hidden="true">lock_open</span>
                Mở lại
              </app-button>
            }
            <app-button variant="danger" (click)="doiTrangThai('CANCELLED')">
              <span class="material-icons" aria-hidden="true">cancel</span>
              Hủy lớp
            </app-button>
          }
          <app-button variant="danger" (click)="xoa()">
            <span class="material-icons" aria-hidden="true">delete_outline</span>
            Xóa lớp
          </app-button>
        }
      </app-page-header>

      @if (hocKyDaDong()) {
        <app-alert class="canh-bao-khoa" muc="warning" title="Học kỳ đã đóng">
          Học kỳ đã kết thúc và đóng sổ. Lớp học phần chỉ ở chế độ xem, không thể chỉnh sửa, đổi trạng thái hay thay đổi lịch học.
        </app-alert>
      }

      <nav class="tabs" aria-label="Thông tin lớp học phần">
        <a class="active" [routerLink]="['/lop-hoc-phan', x.id]">Thông tin</a>
        <a [routerLink]="['/lop-hoc-phan', x.id, 'sinh-vien']">Sinh viên</a>
        <a [routerLink]="['/lop-hoc-phan', x.id, 'lich-hoc']">Lịch học</a>
        @if (!laSinhVien()) {
          <a [routerLink]="['/diem-danh']" [queryParams]="{ lop_hoc_phan_id: x.id }">Điểm danh</a>
          <a [routerLink]="['/lop-hoc-phan', x.id, 'diem']">Điểm</a>
        }
      </nav>

      <section class="card" aria-label="Thông tin lớp học phần">
        <div>
          <small>Môn học</small><strong>{{ x.mon_hoc.ma_mon }} · {{ x.mon_hoc.ten_mon }}</strong>
        </div>
        <div>
          <small>Học kỳ</small><strong>{{ x.hoc_ky.ten_hoc_ky }} · {{ x.hoc_ky.nam_hoc }}</strong>
        </div>
        <div>
          <small>Giảng viên</small
          ><strong>{{ x.giang_vien ? x.giang_vien.ho_ten + ' (' + x.giang_vien.ma_gv + ')' : 'Chưa phân công' }}</strong>
        </div>
        <div>
          <small>Sĩ số</small><strong>{{ x.si_so_hien_tai }} / {{ x.si_so_toi_da }}</strong>
        </div>
        <div>
          <small>Trạng thái</small
          ><app-status-badge [value]="x.trang_thai" [label]="nhanTrangThai(x.trang_thai)" />
        </div>
        @if (!laSinhVien()) {
          <div>
            <small>Điểm</small><strong>{{ x.da_chot_diem ? 'Đã chốt' : 'Chưa chốt' }}</strong>
          </div>
        }
      </section>
    } @else if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    } @else {
      <p class="loading" role="status">Đang tải thông tin lớp học phần…</p>
    }

    @if (thongBao()) {
      <app-alert class="thong-bao" muc="danger">{{ thongBao() }}</app-alert>
    }
  `,
  styles: `
    :host {
      display: block;
    }
    .tabs {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 16px;
      border-bottom: 1px solid var(--color-border);
    }
    .tabs a,
    .tabs span {
      padding: 10px 14px;
      color: var(--color-ink-muted);
      text-decoration: none;
      font-size: var(--text-small);
      font-weight: 600;
    }
    .tabs a.active {
      color: var(--color-primary);
      border-bottom: 2px solid var(--color-primary);
    }
    .tabs span {
      opacity: 0.55;
    }
    .card {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 1px;
      background: var(--color-border);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      overflow: hidden;
    }
    .card div {
      display: grid;
      gap: 6px;
      padding: 18px;
      background: var(--color-surface);
    }
    small {
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }
    strong {
      font-size: var(--text-small);
    }
    .loading {
      color: var(--color-ink-muted);
    }
    .thong-bao {
      display: block;
      margin-top: 16px;
    }
    @media (max-width: 650px) {
      .card {
        grid-template-columns: 1fr 1fr;
      }
    }
  `,
})
export class LopHocPhanChiTiet {
  private readonly service = inject(LopHocPhanService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly toast = inject(AppToastService);
  private readonly id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id'));

  readonly lop = signal<LopHocPhan | null>(null);
  readonly loi = signal('');
  readonly thongBao = signal('');
  readonly laAdmin = computed(() => this.auth.nguoiDung()?.vai_tro === 'ADMIN');
  readonly laSinhVien = computed(() => this.auth.nguoiDung()?.vai_tro === 'SINH_VIEN');
  readonly hocKyDaDong = computed(() => this.lop()?.hoc_ky?.trang_thai === 'CLOSED');

  constructor() {
    this.tai();
  }

  doiTrangThai(trangThai: TrangThaiLopHocPhan): void {
    if (
      trangThai === 'CANCELLED' &&
      !confirm('Hủy lớp học phần này? Các đăng ký đang hoạt động sẽ bị hủy.')
    ) {
      return;
    }
    this.thongBao.set('');
    this.service.doiTrangThai(this.id, trangThai).subscribe({
      next: (lop) => {
        this.lop.set(lop);
        const nhan = trangThai === 'OPEN' ? 'Mở lại' : trangThai === 'CLOSED' ? 'Đóng' : 'Hủy';
        this.toast.hien(`${nhan} lớp học phần thành công.`, 'success');
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không thể đổi trạng thái lớp học phần.';
        this.thongBao.set(msg);
        this.toast.hien(msg, 'danger');
      },
    });
  }

  xoa(): void {
    if (!confirm('Xóa lớp học phần này?')) return;
    this.thongBao.set('');
    this.service.xoa(this.id).subscribe({
      next: () => {
        this.toast.hien('Đã xóa lớp học phần.', 'success');
        void this.router.navigate(['/lop-hoc-phan']);
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không thể xóa lớp học phần.';
        this.thongBao.set(msg);
        this.toast.hien(msg, 'danger');
      },
    });
  }

  nhanTrangThai(trangThai: TrangThaiLopHocPhan): string {
    return trangThai === 'OPEN' ? 'Đang mở' : trangThai === 'CLOSED' ? 'Đã đóng' : 'Đã hủy';
  }

  private tai(): void {
    this.service.layMot(this.id).subscribe({
      next: (lop) => this.lop.set(lop),
      error: () => this.loi.set('Không tải được lớp học phần.'),
    });
  }
}
