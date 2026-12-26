import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal } from '@angular/core';
import { Router, RouterOutlet } from '@angular/router';
import { finalize } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { ThongBao, ThongBaoService } from '@core/services/thong-bao.service';
import { AppFooter } from '@core/layout/footer';
import { Header } from '@core/layout/header';
import { MucMenu, Sidebar } from '@core/layout/sidebar';
import { AppAlert } from '@shared/ui/app-alert';
import { ConfirmDialog } from '@shared/ui/confirm-dialog';

/**
 * Khung ứng dụng cho mọi màn NGHIỆP VỤ.
 *
 * Trang đăng nhập / đăng ký / quên mật khẩu KHÔNG dùng layout này — chúng
 * đứng riêng toàn màn hình
 *
 * Mobile: sidebar ẩn hẳn thành drawer, mở bằng nút menu ở header. Dùng lớp
 * phủ mờ để bấm ra ngoài là đóng.
 */
@Component({
  selector: 'app-main-layout',
  standalone: true,
  imports: [RouterOutlet, Sidebar, Header, AppFooter, AppAlert, ConfirmDialog],
  template: `
    <div class="khung">
      <!-- Lớp phủ chỉ tồn tại ở mobile khi drawer mở. -->
      @if (moDrawer()) {
        <div class="phu" (click)="dongDrawer()"></div>
      }

      <div class="sidebar-wrap" [class.mo]="moDrawer()">
        <app-sidebar [vaiTro]="vaiTro()" (chonMuc)="khiChonMenu($event)" />
      </div>

      <div class="cot-phai">
        <app-header
          [hoTen]="nguoiDung()?.name ?? ''"
          [email]="nguoiDung()?.email ?? ''"
          [vaiTro]="tenVaiTroHienThi()"
          [avatarUrl]="nguoiDung()?.avatar_url ?? null"
          (moMenu)="moDrawer.set(true)"
          (hanhDong)="khiChonHanhDong($event)"
        />

        @if (thongBao.thongBaoMoi(); as moi) {
          <aside class="toast-thong-bao" role="status" aria-live="polite">
            <button class="noi-dung-toast" type="button" (click)="moThongBaoMoi(moi)">
              <span class="material-icons" aria-hidden="true">notifications_active</span>
              <span><strong>{{ moi.tieu_de }}</strong><small>{{ moi.noi_dung }}</small></span>
            </button>
            <button class="dong-toast" type="button" aria-label="Đóng thông báo mới" (click)="thongBao.dongToast()">×</button>
          </aside>
        }

        <main class="noi-dung">
          @if (loi()) {
            <app-alert muc="danger" title="Không thể hoàn tất thao tác">{{ loi() }}</app-alert>
          }
          <router-outlet />
        </main>

        <app-footer />
      </div>
    </div>

    @if (xacNhanDangXuat()) {
      <app-confirm-dialog
        tieuDe="Xác nhận đăng xuất"
        moTa="Bạn có chắc chắn muốn kết thúc phiên làm việc và đăng xuất khỏi hệ thống không?"
        nhanDongY="Đăng xuất"
        [nguyHiem]="true"
        [dangXuLy]="dangDangXuat()"
        (huy)="huyDangXuat()"
        (dongY)="thucHienDangXuat()"
      />
    }
  `,
  styles: `
    .khung {
      display: flex;
      height: 100vh;
      overflow: hidden;
      background: var(--color-bg);
      /*
       * position: relative là BẮT BUỘC, không phải trang trí.
       *
       * Thiếu nó, main.noi-dung (overflow-y auto, cao 485px, nội dung 2423px)
       * không có containing block gần nhất nên vùng cuộn của nó được tính vào
       * document: đo được document cao 1372px trong khi viewport 582px → cuộn
       * trang xuống thấy 790px trắng trơn dưới footer, header và sidebar trôi
       * mất khỏi màn hình (ảnh chụp 2026-11-11 của người dùng). Đặt relative
       * thì document về đúng 582px, overflow hidden của khung mới thực sự
       * chặn được phần dư; cuộn nội bộ trong main vẫn chạy bình thường.
       */
      position: relative;
    }

    .sidebar-wrap {
      display: flex;
      flex: none;
      height: 100%;
    }

    .cot-phai {
      display: flex;
      flex-direction: column;
      flex: 1;
      min-width: 0;
      height: 100%;
    }

    .toast-thong-bao {
      position: fixed;
      z-index: 1200;
      top: 72px;
      right: 22px;
      display: flex;
      width: min(390px, calc(100vw - 28px));
      align-items: flex-start;
      gap: 8px;
      padding: 12px;
      border: 1px solid var(--color-border);
      border-radius: 12px;
      background: var(--color-surface);
      box-shadow: var(--shadow-lg, 0 14px 38px rgb(15 23 42 / 18%));
    }
    .noi-dung-toast { display: flex; min-width: 0; flex: 1; align-items: flex-start; gap: 10px; padding: 3px; border: 0; background: transparent; color: var(--color-ink); text-align: left; cursor: pointer; }
    .noi-dung-toast > .material-icons { color: var(--color-primary); }
    .noi-dung-toast span:last-child { display: grid; gap: 4px; }
    .noi-dung-toast strong { font-size: 13px; }
    .noi-dung-toast small { display: -webkit-box; overflow: hidden; color: var(--color-ink-muted); font-size: 12px; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
    .dong-toast { border: 0; background: transparent; color: var(--color-ink-muted); font-size: 22px; line-height: 1; cursor: pointer; }

    .noi-dung {
      flex: 1;
      min-width: 0;
      overflow-x: hidden;
      overflow-y: auto;
      padding: 22px 24px 28px;
    }

    .phu {
      display: none;
    }

    /* ---------- Mobile: sidebar thành drawer ---------- */
    @media (max-width: 900px) {
      .sidebar-wrap {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 60;
        transform: translateX(-100%);
        transition: transform var(--dur) var(--ease);
      }

      .sidebar-wrap.mo {
        transform: translateX(0);
        box-shadow: var(--shadow-lg);
      }

      .phu {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 55;
        background: rgba(15, 23, 42, 0.45);
      }

      .noi-dung {
        padding: 16px 14px 22px;
      }
    }
  `,
})
export class MainLayout {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  readonly thongBao = inject(ThongBaoService);

  readonly moDrawer = signal(false);
  readonly xacNhanDangXuat = signal(false);
  readonly dangDangXuat = signal(false);
  readonly loi = signal<string | null>(null);
  readonly nguoiDung = this.auth.nguoiDung;
  readonly vaiTro = computed(() => {
    const roles = this.auth.vaiTroHieuLuc();
    return roles[0] ?? this.nguoiDung()?.vai_tro ?? '';
  });
  readonly tenVaiTroHienThi = computed(() => this.auth.tenVaiTroHienThi());

  /** Bấm menu ở mobile thì đóng drawer, nếu không nó che màn vừa mở. */
  khiChonMenu(_muc: MucMenu): void {
    this.moDrawer.set(false);
  }

  dongDrawer(): void {
    this.moDrawer.set(false);
  }

  moThongBaoMoi(thongBao: ThongBao): void {
    this.thongBao.dongToast();
    if (!thongBao.da_doc) {
      this.thongBao.danhDauDaDoc(thongBao.id).subscribe({
        next: () => this.thongBao.soChuaDoc.update((count) => Math.max(0, count - 1)),
        error: () => undefined,
      });
    }
    if (thongBao.duong_dan?.startsWith('/') && !thongBao.duong_dan.startsWith('//')) {
      void this.router.navigateByUrl(thongBao.duong_dan);
    } else {
      void this.router.navigate(['/thong-bao']);
    }
  }

  khiChonHanhDong(hanhDong: 'ho-so' | 'doi-mat-khau' | 'dang-xuat'): void {
    switch (hanhDong) {
      case 'doi-mat-khau':
        void this.router.navigate(['/doi-mat-khau']);
        break;
      case 'dang-xuat':
        this.loi.set(null);
        this.xacNhanDangXuat.set(true);
        break;
      case 'ho-so':
        void this.router.navigate(['/tai-khoan']);
        break;
    }
  }

  huyDangXuat(): void {
    if (this.dangDangXuat()) return;
    this.xacNhanDangXuat.set(false);
  }

  thucHienDangXuat(): void {
    if (this.dangDangXuat()) return;
    const vaiTroHienTai = this.vaiTro();
    this.loi.set(null);
    this.dangDangXuat.set(true);
    this.auth
      .dangXuat()
      .pipe(finalize(() => this.dangDangXuat.set(false)))
      .subscribe({
        next: () => {
          this.xacNhanDangXuat.set(false);
          const cong =
            vaiTroHienTai === 'ADMIN'
              ? '/dang-nhap/admin'
              : vaiTroHienTai === 'GIANG_VIEN'
                ? '/dang-nhap/giang-vien'
                : '/dang-nhap/sinh-vien';
          void this.router.navigate([cong]);
        },
        error: (loi: unknown) => {
          this.xacNhanDangXuat.set(false);
          this.loi.set(this.thongBaoLoi(loi));
        },
      });
  }

  private thongBaoLoi(loi: unknown): string {
    if (!(loi instanceof HttpErrorResponse))
      return 'Không thể đăng xuất lúc này. Vui lòng thử lại.';
    return loi.error?.message ?? 'Máy chủ không thể hoàn tất yêu cầu đăng xuất.';
  }
}
