import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { forkJoin, map, switchMap } from 'rxjs';
import {
  CauHinhDiem,
  KhoangQuyDoiDiem,
  kiemTraCauHinhDiem,
  laKhoangQuyDoiDiem,
  laTrongSoDiem,
} from '@core/models/he-thong.model';
import { AuthService } from '@core/auth/auth.service';
import { CauHinhService } from '@core/services/cau-hinh.service';
import { DongDiem, LopHocPhanService } from '@core/services/lop-hoc-phan.service';
import { LopHocPhan, TrangThaiHocKy } from '@core/models/dao-tao.model';
import { chuanHoaTimKiem } from '@core/utils/chuan-hoa-tim-kiem';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { PageHeader } from '@shared/ui/page-header';
import { SearchInput } from '@shared/ui/search-input';
import { StatusBadge } from '@shared/ui/status-badge';

@Component({
  selector: 'app-lop-hoc-phan-diem',
  standalone: true,
  imports: [FormsModule, RouterLink, AppAlert, AppButton, PageHeader, SearchInput, StatusBadge],
  template: `
    <app-page-header
      title="Bảng điểm lớp"
      [description]="moTaTrongSo()"
    >
      <a class="back" [routerLink]="['/lop-hoc-phan', id]">
        <span class="material-icons" aria-hidden="true">arrow_back</span>
        Quay lại lớp học phần
      </a>
    </app-page-header>
    @if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    }
    @if (!dangTai() && !coTheNhapDiem()) {
      <app-alert muc="warning">{{ moTaNgayNhapDiem() }}</app-alert>
    }
    @if (dangTai()) {
      <p class="loading" role="status">Đang tải bảng điểm…</p>
    } @else if (diem().length) {
      <section class="loc">
        <app-search-input
          class="tim"
          placeholder="Tìm theo mã SV hoặc họ tên…"
          (valueChange)="tuKhoa.set($event)"
        />
        @if (tuKhoa()) {
          <span class="dem">Khớp {{ diemHienThi().length }}/{{ diem().length }} sinh viên</span>
        }
      </section>
      <section class="toolbar">
        <span>{{ daChot() ? 'Điểm đã chốt' : coTheNhapDiem() ? 'Có thể chỉnh sửa điểm' : 'Chưa đến ngày nhập điểm' }}</span>
        <div>
          @if (!daChot()) {
            <app-button variant="secondary" size="sm" (click)="tai()">
              <span class="material-icons" aria-hidden="true">refresh</span>
              Khôi phục
            </app-button>
            @if (coTheSuaDiem()) {
              <app-button
                variant="secondary"
                size="sm"
                (click)="luu()"
                [disabled]="!hopLe() || !coTheNhapDiem()"
                [loading]="dangLuu()"
                ><span class="material-icons" aria-hidden="true">save</span> Lưu điểm</app-button
              >
            }
            @if (coTheChotDiem()) {
              <app-button
                variant="primary"
                size="sm"
                (click)="chot()"
                [disabled]="!duDiem() || !coTheNhapDiem()"
                [loading]="dangLuu()"
                ><span class="material-icons" aria-hidden="true">lock</span> Chốt điểm</app-button
              >
            }
          } @else if (laAdmin() && trangThaiHocKy() !== 'CLOSED') {
            <app-button
              variant="secondary"
              size="sm"
              (click)="moHopMoKhoa()"
              [loading]="dangLuu()"
              ><span class="material-icons" aria-hidden="true">lock_open</span> Mở khóa điểm</app-button
            >
          }
        </div>
      </section>

      @if (dangMoKhoa()) {
        <div class="lop-phu-modal" (click)="dongHopMoKhoa()">
          <section
            class="hop-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tieu-de-mo-khoa"
            (click)="$event.stopPropagation()"
          >
            <header class="dau-modal">
              <div>
                <h2 id="tieu-de-mo-khoa">Mở khóa bảng điểm</h2>
                <p>Học kỳ vẫn chưa đóng. Nhập lý do mở khóa để giảng viên có thể chỉnh sửa điểm.</p>
              </div>
              <button type="button" class="dong-modal" aria-label="Đóng" (click)="dongHopMoKhoa()">
                <span class="material-icons" aria-hidden="true">close</span>
              </button>
            </header>
            <label class="truong-ly-do">
              <span>Lý do mở khóa điểm *</span>
              <textarea
                rows="3"
                maxlength="500"
                placeholder="VD: Giảng viên cập nhật bổ sung điểm phúc khảo hoặc điểm thi bù."
                [(ngModel)]="lyDoMoKhoa"
                name="ly-do-mo-khoa"
              ></textarea>
            </label>
            <footer class="chan-modal">
              <app-button variant="secondary" (click)="dongHopMoKhoa()" [disabled]="dangLuu()">Hủy</app-button>
              <app-button
                variant="primary"
                (click)="xacNhanMoKhoa()"
                [disabled]="!lyDoMoKhoa.trim()"
                [loading]="dangLuu()"
              >
                Xác nhận mở khóa
              </app-button>
            </footer>
          </section>
        </div>
      }
      @if (diemHienThi().length) {
        <div class="bang">
          <table>
            <thead>
              <tr>
                <th>Mã SV</th>
                <th>Họ và tên</th>
                @if (!chiNhapTongKet()) {
                  <th>Dự thi</th>
                  <th>Chuyên cần</th>
                  <th>Giữa kỳ</th>
                  <th>Cuối kỳ</th>
                }
                <th>Tổng kết</th>
                <th>Điểm chữ</th>
                <th>Xếp loại</th>
              </tr>
            </thead>
            <tbody>
              @for (row of diemHienThi(); track row.dang_ky_hoc_phan_id) {
                <tr>
                  <td>{{ row.sinh_vien.ma_sv }}</td>
                  <td>{{ row.sinh_vien.ho_ten }}</td>
                  @if (!chiNhapTongKet()) {
                    <td>
                      @if (row.duoc_du_thi === false) {
                        <div class="cot-du-thi">
                          <app-status-badge
                            value="CANCELLED"
                            label="Cấm thi"
                            [title]="row.ly_do_cam_thi || 'Vắng quá số tiết quy định'"
                          />
                          @if (row.ly_do_cam_thi) {
                            <small class="ly-do-cam-thi">{{ row.ly_do_cam_thi }}</small>
                          }
                        </div>
                      } @else {
                        <app-status-badge value="ACTIVE" label="Được thi" />
                      }
                    </td>
                    <td>
                      <input
                        aria-label="Điểm chuyên cần"
                        type="number"
                        min="0"
                        max="10"
                        step=".01"
                        [disabled]="daChot() || !coTheNhapDiem()"
                        [(ngModel)]="row.diem_chuyen_can"
                        (ngModelChange)="danhDauSua(row)"
                      />
                    </td>
                    <td>
                      <input
                        aria-label="Điểm giữa kỳ"
                        type="number"
                        min="0"
                        max="10"
                        step=".01"
                        [disabled]="daChot() || !coTheNhapDiem()"
                        [(ngModel)]="row.diem_giua_ky"
                        (ngModelChange)="danhDauSua(row)"
                      />
                    </td>
                    <td>
                      <input
                        aria-label="Điểm cuối kỳ"
                        type="number"
                        min="0"
                        max="10"
                        step=".01"
                        [disabled]="daChot() || !coTheNhapDiem()"
                        [(ngModel)]="row.diem_cuoi_ky"
                        (ngModelChange)="danhDauSua(row)"
                      />
                    </td>
                    <td>
                      <strong>{{ tong(row) }}</strong>
                    </td>
                  } @else {
                    <td>
                      <input
                        aria-label="Điểm tổng kết"
                        type="number"
                        min="0"
                        max="10"
                        step=".01"
                        [disabled]="daChot() || !coTheNhapDiem()"
                        [(ngModel)]="row.diem_tong_ket"
                        (ngModelChange)="danhDauSua(row)"
                      />
                    </td>
                  }
                  <td>
                    <span class="badge">{{ chu(row) }}</span>
                  </td>
                  <td>{{ xepLoai(row) }}</td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      } @else {
        <p class="empty">Không có sinh viên nào khớp "{{ tuKhoa() }}".</p>
      }
    } @else {
      <p class="empty">Lớp học phần chưa có sinh viên đăng ký.</p>
    }
  `,
  styles: `
    app-alert {
      display: block;
      margin: 12px 0 16px;
    }
    .back {
      color: var(--color-primary);
      font-weight: 600;
      text-decoration: none;
    }
    .loc {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }
    /* Ô tìm kiếm không giãn hết hàng: bảng điểm là màn nhập liệu, chỗ đó để cho bảng. */
    .loc .tim {
      flex: 1 1 260px;
      max-width: 340px;
    }
    .dem {
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }
    .toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      padding: 12px 16px;
      margin-bottom: 12px;
      border-radius: var(--radius);
      background: var(--color-primary-soft);
      font-size: var(--text-small);
      font-weight: 600;
    }
    .toolbar div {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .bang {
      overflow: auto;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 760px;
      font-size: var(--text-small);
    }
    th {
      text-align: left;
      padding: 11px 14px;
      background: var(--color-surface-alt);
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }
    td {
      padding: 10px 14px;
      border-top: 1px solid var(--color-border-soft);
    }
    input {
      width: 70px;
      padding: 7px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-sm);
      font: inherit;
    }
    input:disabled {
      background: var(--color-surface-alt);
      color: var(--color-ink-muted);
    }
    .badge {
      padding: 3px 8px;
      border-radius: 999px;
      background: var(--color-primary-soft);
      color: var(--color-primary);
      font-weight: 700;
    }
    .cot-du-thi {
      display: grid;
      gap: 3px;
      justify-items: start;
    }
    .ly-do-cam-thi {
      color: var(--color-danger);
      font-size: 11px;
      line-height: 1.3;
    }
    .loading,
    .empty {
      color: var(--color-ink-muted);
    }
    .lop-phu-modal {
      position: fixed;
      inset: 0;
      z-index: 1000;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(15, 23, 42, 0.5);
    }
    .hop-modal {
      width: 100%;
      max-width: 480px;
      display: grid;
      gap: 16px;
      padding: 22px;
      border-radius: var(--radius-lg);
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      box-shadow: var(--shadow-lg);
    }
    .dau-modal {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
    }
    .dau-modal h2 {
      margin: 0;
      font-size: var(--text-h3);
      color: var(--color-ink);
    }
    .dau-modal p {
      margin: 6px 0 0;
      font-size: var(--text-small);
      color: var(--color-ink-muted);
    }
    .dong-modal {
      background: transparent;
      border: none;
      color: var(--color-ink-muted);
      cursor: pointer;
      padding: 4px;
    }
    .truong-ly-do {
      display: grid;
      gap: 6px;
      font-size: var(--text-small);
      font-weight: 600;
      color: var(--color-ink);
    }
    .truong-ly-do textarea {
      width: 100%;
      box-sizing: border-box;
      padding: 10px 12px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font: 400 var(--text-small) var(--font-body);
      resize: vertical;
    }
    .chan-modal {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
  `,
})
export class LopHocPhanDiem {
  private readonly auth = inject(AuthService);
  private readonly service = inject(LopHocPhanService);
  private readonly cauHinhService = inject(CauHinhService);
  private readonly toast = inject(AppToastService);
  private readonly diemBanDau = new Map<
    number,
    [number | null, number | null, number | null, number | null]
  >();
  readonly id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id'));
  readonly lop = signal<LopHocPhan | null>(null);
  readonly diem = signal<DongDiem[]>([]);
  readonly chiNhapTongKet = computed(
    () =>
      this.lop()?.mon_hoc?.chi_nhap_diem_tong_ket === true ||
      this.diem().some((row) => row.chi_nhap_diem_tong_ket === true),
  );
  readonly dongDaSua = signal<ReadonlySet<number>>(new Set());
  readonly cauHinh = signal<CauHinhDiem | null>(null);
  readonly tuKhoa = signal('');
  readonly loi = signal('');
  readonly dangTai = signal(true);
  readonly dangLuu = signal(false);
  readonly daChot = signal(false);
  readonly dangMoKhoa = signal(false);
  lyDoMoKhoa = '';
  readonly laAdmin = computed(() => this.auth.coQuyen('grades.unlock'));
  readonly coTheSuaDiem = computed(() => this.auth.coQuyen('grades.edit'));
  readonly coTheChotDiem = computed(() => this.auth.coQuyen('grades.lock'));
  readonly ngayBatDauNhapDiem = signal<string | null>(null);
  readonly trangThaiHocKy = signal<TrangThaiHocKy | null>(null);
  readonly coTheNhapDiem = computed(() => {
    if (this.trangThaiHocKy() === 'CLOSED') return false;
    const ngay = this.ngayBatDauNhapDiem();
    if (!ngay) return false;
    const nay = new Date();
    const homNay = `${nay.getFullYear()}-${String(nay.getMonth() + 1).padStart(2, '0')}-${String(nay.getDate()).padStart(2, '0')}`;
    return homNay >= ngay;
  });
  readonly moTaNgayNhapDiem = computed(() => {
    if (this.trangThaiHocKy() === 'CLOSED') return 'Học kỳ đã đóng. Không thể nhập hoặc chốt điểm.';
    const ngay = this.ngayBatDauNhapDiem();
    if (!ngay) return 'Học kỳ chưa được cấu hình ngày bắt đầu nhập điểm.';
    const [nam, thang, ngayTrongThang] = ngay.split('-').map(Number);
    return `Chỉ được nhập và chốt điểm từ ngày ${new Intl.DateTimeFormat('vi-VN').format(new Date(nam, thang - 1, ngayTrongThang))}.`;
  });
  readonly hopLe = computed(() => this.diem().every((row) => this.diemHopLe(row)));
  readonly duDiem = computed(
    () => this.hopLe() && this.diem().length > 0 && this.diem().every((row) => this.diemDayDu(row)),
  );
  readonly moTaTrongSo = computed(() => {
    if (this.chiNhapTongKet()) {
      return 'Học phần Đồ án / Thực tập: chỉ nhập trực tiếp Điểm tổng kết (thang 10).';
    }
    const weights = this.cauHinh()?.['diem.trong_so'];
    if (!weights) return 'Đang tải trọng số điểm…';
    const phanTram = (value: number) =>
      `${(value * 100).toLocaleString('vi-VN', { maximumFractionDigits: 2 })}%`;
    return `Trọng số: chuyên cần ${phanTram(weights.chuyen_can)}, giữa kỳ ${phanTram(weights.giua_ky)}, cuối kỳ ${phanTram(weights.cuoi_ky)}.`;
  });

  /**
   * Chỉ ảnh hưởng phần HIỂN THỊ. `hopLe`, `duDiem`, `luu`, `chot` vẫn đọc `diem()`
   * đầy đủ — chốt điểm phải kiểm tra cả lớp, không phải mỗi trang đang nhìn thấy.
   */
  readonly diemHienThi = computed(() => {
    const tuKhoa = chuanHoaTimKiem(this.tuKhoa());

    if (tuKhoa === '') {
      return this.diem();
    }

    return this.diem().filter((row) =>
      chuanHoaTimKiem(`${row.sinh_vien.ma_sv} ${row.sinh_vien.ho_ten}`).includes(tuKhoa),
    );
  });

  constructor() {
    this.tai();
  }

  tai(): void {
    this.dangTai.set(true);
    this.loi.set('');
    forkJoin({
      lop: this.service.layMot(this.id),
      diem: this.service.layDiem(this.id),
    })
      .pipe(
        switchMap(({ lop, diem }) =>
          this.cauHinhService
            .lay(lop.hoc_ky.id)
            .pipe(map((cauHinh) => ({ lop, diem, cauHinh }))),
        ),
      )
      .subscribe({
        next: ({ lop, diem, cauHinh }) => {
          const weights = cauHinh['diem.trong_so'];
          const ranges = cauHinh['diem.bang_quy_doi'];
          const days = cauHinh['diem.diem_danh.sua_trong_so_ngay'];
          if (
            !laTrongSoDiem(weights) ||
            !Array.isArray(ranges) ||
            !ranges.every(laKhoangQuyDoiDiem) ||
            typeof days !== 'number'
          ) {
            this.loi.set('Cấu hình điểm từ máy chủ thiếu khóa bắt buộc hoặc không đúng định dạng.');
            this.dangTai.set(false);
            return;
          }
          const validatedConfig: CauHinhDiem = {
            'diem.trong_so': weights,
            'diem.bang_quy_doi': ranges,
            'diem.diem_danh.sua_trong_so_ngay': days,
          };
          if (Object.keys(kiemTraCauHinhDiem(validatedConfig)).length > 0) {
            this.loi.set('Cấu hình điểm từ máy chủ không hợp lệ.');
            this.dangTai.set(false);
            return;
          }
          this.lop.set(lop);
          this.daChot.set(lop.da_chot_diem);
          this.trangThaiHocKy.set(lop.hoc_ky.trang_thai);
          this.ngayBatDauNhapDiem.set(lop.hoc_ky.ngay_bat_dau_nhap_diem ?? null);
          this.diem.set(diem);
          this.luuAnhDiemGoc(diem);
          this.dongDaSua.set(new Set());
          this.cauHinh.set(validatedConfig);
          this.dangTai.set(false);
        },
        error: () => {
          this.loi.set('Không tải được bảng điểm hoặc thông tin lớp học phần.');
          this.dangTai.set(false);
        },
      });
  }

  tong(row: DongDiem): string {
    if (!this.dongDaSua().has(row.dang_ky_hoc_phan_id)) {
      return row.diem_tong_ket === null ? '—' : row.diem_tong_ket.toFixed(2);
    }
    const total = this.tinhTong(row);
    return total === null ? '—' : total.toFixed(2);
  }

  chu(row: DongDiem): string {
    if (!this.dongDaSua().has(row.dang_ky_hoc_phan_id)) return row.diem_chu ?? '—';
    return this.khoangQuyDoi(row)?.chu ?? '—';
  }

  xepLoai(row: DongDiem): string {
    if (!this.dongDaSua().has(row.dang_ky_hoc_phan_id)) return row.xep_loai ?? '—';
    return this.khoangQuyDoi(row)?.xep_loai ?? '—';
  }

  luu(): void {
    if (!this.hopLe() || !this.coTheNhapDiem() || this.daChot() || this.dangLuu()) return;
    this.guiDiem();
  }

  danhDauSua(row: DongDiem): void {
    const original = this.diemBanDau.get(row.dang_ky_hoc_phan_id);
    const current = [
      row.diem_chuyen_can,
      row.diem_giua_ky,
      row.diem_cuoi_ky,
      row.diem_tong_ket,
    ] as const;
    this.dongDaSua.update((changed) => {
      const next = new Set(changed);
      if (original && current.every((score, index) => score === original[index])) {
        next.delete(row.dang_ky_hoc_phan_id);
      } else {
        next.add(row.dang_ky_hoc_phan_id);
      }
      return next;
    });
  }

  chot(): void {
    if (!this.duDiem() || !this.coTheNhapDiem() || this.daChot() || this.dangLuu()) return;
    if (!confirm('Chốt điểm lớp này? Điểm sẽ không còn chỉnh sửa.')) return;

    this.dangLuu.set(true);
    this.loi.set('');
    const changedRows = this.cacDongDaSua();
    if (changedRows.length === 0) {
      this.chotDiemDaLuu();
      return;
    }
    this.service.capNhatDiem(this.id, changedRows).subscribe({
      next: (rows) => {
        this.diem.set(rows);
        this.luuAnhDiemGoc(rows);
        this.dongDaSua.set(new Set());
        this.chotDiemDaLuu();
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không lưu được điểm trước khi chốt.';
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangLuu.set(false);
      },
    });
  }

  private guiDiem(): void {
    const changedRows = this.cacDongDaSua();
    if (changedRows.length === 0) return;
    this.dangLuu.set(true);
    this.loi.set('');
    this.service.capNhatDiem(this.id, changedRows).subscribe({
      next: (rows) => {
        this.diem.set(rows);
        this.luuAnhDiemGoc(rows);
        this.dongDaSua.set(new Set());
        this.dangLuu.set(false);
        this.toast.hien('Đã lưu bảng điểm thành công.', 'success');
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không lưu được điểm.';
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangLuu.set(false);
      },
    });
  }

  private chuanHoaSo(score: unknown): number | null {
    if (score === null || score === undefined || score === '') return null;
    const so = typeof score === 'number' ? score : Number(score);
    return Number.isFinite(so) ? so : Number.NaN;
  }

  private diemHopLe(row: DongDiem): boolean {
    const cacTruong = this.chiNhapTongKet()
      ? [row.diem_tong_ket]
      : [row.diem_chuyen_can, row.diem_giua_ky, row.diem_cuoi_ky];
    return cacTruong.every((raw) => {
      const score = this.chuanHoaSo(raw);
      if (score === null) return true;
      return (
        Number.isFinite(score) &&
        score >= 0 &&
        score <= 10 &&
        Math.abs(score * 100 - Math.round(score * 100)) < 1e-6
      );
    });
  }

  private diemDayDu(row: DongDiem): boolean {
    const cacTruong = this.chiNhapTongKet()
      ? [row.diem_tong_ket]
      : [row.diem_chuyen_can, row.diem_giua_ky, row.diem_cuoi_ky];
    return cacTruong.every((raw) => {
      const score = this.chuanHoaSo(raw);
      return score !== null && Number.isFinite(score);
    });
  }

  private tinhTong(row: DongDiem): number | null {
    if (this.chiNhapTongKet()) {
      const tong = this.chuanHoaSo(row.diem_tong_ket);
      if (tong === null || !Number.isFinite(tong)) return null;
      return Math.round((tong + Number.EPSILON) * 100) / 100;
    }
    if (!this.diemDayDu(row)) return null;
    const weights = this.cauHinh()?.['diem.trong_so'];
    if (!weights) return null;
    const cc = this.chuanHoaSo(row.diem_chuyen_can)!;
    const gk = this.chuanHoaSo(row.diem_giua_ky)!;
    const ck = this.chuanHoaSo(row.diem_cuoi_ky)!;
    const total = cc * weights.chuyen_can + gk * weights.giua_ky + ck * weights.cuoi_ky;
    return Math.round((total + Number.EPSILON) * 100) / 100;
  }

  private cacDongDaSua(): DongDiem[] {
    const changed = this.dongDaSua();
    const chiTongKet = this.chiNhapTongKet();
    return this.diem()
      .filter((row) => changed.has(row.dang_ky_hoc_phan_id))
      .map((row) =>
        chiTongKet
          ? {
              ...row,
              chi_nhap_diem_tong_ket: true,
              diem_chuyen_can: null,
              diem_giua_ky: null,
              diem_cuoi_ky: null,
              diem_tong_ket: this.chuanHoaSo(row.diem_tong_ket),
            }
          : {
              ...row,
              diem_chuyen_can: this.chuanHoaSo(row.diem_chuyen_can),
              diem_giua_ky: this.chuanHoaSo(row.diem_giua_ky),
              diem_cuoi_ky: this.chuanHoaSo(row.diem_cuoi_ky),
            },
      );
  }

  private luuAnhDiemGoc(rows: DongDiem[]): void {
    this.diemBanDau.clear();
    rows.forEach((row) =>
      this.diemBanDau.set(row.dang_ky_hoc_phan_id, [
        row.diem_chuyen_can,
        row.diem_giua_ky,
        row.diem_cuoi_ky,
        row.diem_tong_ket,
      ]),
    );
  }

  private chotDiemDaLuu(): void {
    this.service.chotDiem(this.id).subscribe({
      next: (lop) => {
        this.daChot.set(lop.da_chot_diem);
        this.dangLuu.set(false);
        this.toast.hien('Đã chốt điểm lớp học phần.', 'success');
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không chốt được điểm.';
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangLuu.set(false);
      },
    });
  }

  moHopMoKhoa(): void {
    if (!this.laAdmin() || !this.daChot() || this.trangThaiHocKy() === 'CLOSED') return;
    this.lyDoMoKhoa = '';
    this.dangMoKhoa.set(true);
  }

  dongHopMoKhoa(): void {
    if (this.dangLuu()) return;
    this.dangMoKhoa.set(false);
  }

  xacNhanMoKhoa(): void {
    const lyDo = this.lyDoMoKhoa.trim();
    if (!lyDo || this.dangLuu()) return;
    this.dangLuu.set(true);
    this.loi.set('');
    this.service.moKhoaDiem(this.id, lyDo).subscribe({
      next: (lop) => {
        this.daChot.set(lop.da_chot_diem);
        this.dangLuu.set(false);
        this.dangMoKhoa.set(false);
        this.toast.hien('Đã mở khóa điểm lớp học phần.', 'success');
      },
      error: (error: { error?: { message?: string } }) => {
        const msg = error.error?.message ?? 'Không mở khóa được điểm.';
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        this.dangLuu.set(false);
      },
    });
  }

  private khoangQuyDoi(row: DongDiem): KhoangQuyDoiDiem | undefined {
    const total = this.tinhTong(row);
    if (total === null) return undefined;
    return this.cauHinh()?.['diem.bang_quy_doi'].find(
      (range) => total >= range.tu && total <= range.den,
    );
  }
}
