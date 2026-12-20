import { expect, Page, test } from '@playwright/test';

export type CongDangNhap = 'sinh-vien' | 'giang-vien' | 'admin';

export const TAI_KHOAN = {
  admin: { email: 'admin@example.com', password: 'password' },
  adminPhu: { email: 'admin3@example.com', password: 'password' },
  giangVien: { email: 'giangvien@example.com', password: 'password' },
  sinhVien: { email: 'sinhvien@example.com', maSv: 'SV000000', password: 'password' },
} as const;

export const API_BASE = (process.env.E2E_API_BASE_URL ?? 'http://localhost:4200/api').replace(/\/$/, '');

const stepPauseMs = Number(process.env.STEP_PAUSE ?? 0);

/**
 * Nghỉ ngắn giữa các bước khi chạy chế độ chậm (`e2e:cham` / `e2e:sieu-cham`)
 * để người xem quan sát rõ thay đổi trên màn hình.
 */
export async function nghiNhip(page: Page, ms: number = stepPauseMs): Promise<void> {
  if (ms > 0) {
    await page.waitForTimeout(ms);
  }
}

/**
 * Hiển thị dải chú thích trực quan ngay trên góc trên-phải trình duyệt
 * (không chặn thao tác chuột) giúp người xem hiểu bước hiện tại đang làm gì.
 */
async function hienChuThichTrenTrinhDuyet(page: Page, tieuDe: string, giaiThich: string): Promise<void> {
  if (stepPauseMs <= 0) return;

  try {
    await page.evaluate(
      ({ td, gt }) => {
        const id = '__qllh_e2e_banner__';
        let box = document.getElementById(id);
        if (!box) {
          box = document.createElement('div');
          box.id = id;
          Object.assign(box.style, {
            position: 'fixed',
            bottom: '16px',
            right: '16px',
            maxWidth: '460px',
            zIndex: '2147483647',
            background: 'rgba(15, 23, 42, 0.94)',
            color: '#f8fafc',
            border: '2px solid #38bdf8',
            borderRadius: '10px',
            padding: '12px 16px',
            fontFamily: 'system-ui, -apple-system, sans-serif',
            fontSize: '13px',
            lineHeight: '1.45',
            boxShadow: '0 10px 25px rgba(0,0,0,0.35)',
            pointerEvents: 'none',
          });
          document.body.appendChild(box);
        }
        box.innerHTML = `<div style="color:#38bdf8;font-weight:700;margin-bottom:4px;">${td}</div><div>${gt}</div>`;
      },
      { td: tieuDe, gt: giaiThich },
    );
  } catch {
    // Bỏ qua nếu trang đang điều hướng chưa sẵn sàng DOM.
  }
}

/**
 * Bọc mỗi bước kiểm thử với log tiếng Việt rõ ràng trên terminal + banner trên trình duyệt.
 */
export async function buoc<T>(
  page: Page,
  tieuDe: string,
  giaiThich: string,
  thucHien: () => Promise<T>,
): Promise<T> {
  console.log(`\n▶ ${tieuDe}\n  ↳ Giải thích: ${giaiThich}`);
  return await test.step(tieuDe, async () => {
    await hienChuThichTrenTrinhDuyet(page, tieuDe, giaiThich);
    const ketQua = await thucHien();
    await hienChuThichTrenTrinhDuyet(page, `✓ Xong: ${tieuDe}`, giaiThich);
    await nghiNhip(page);
    return ketQua;
  });
}

/**
 * Đăng nhập qua đúng cổng vai trò (`/dang-nhap/admin`, `/giang-vien`, `/sinh-vien`).
 */
export async function dangNhapCong(
  page: Page,
  cong: CongDangNhap,
  taiKhoan: string,
  matKhau: string,
): Promise<void> {
  await page.goto(`/dang-nhap/${cong}`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#tai-khoan')).toBeVisible();
  await page.locator('#tai-khoan').fill(taiKhoan);
  await page.locator('#mat-khau').fill(matKhau);
  await page.locator('form button[type="submit"]').click();
  await expect(page).toHaveURL(/\/dashboard/, { timeout: 20_000 });
}

/**
 * Xóa phiên đăng nhập hiện tại trên trình duyệt để chuyển sang vai trò khác sạch sẽ.
 */
export async function xoaPhien(page: Page): Promise<void> {
  await page.evaluate(() => {
    localStorage.clear();
    sessionStorage.clear();
  });
}

/**
 * Lấy Bearer token hiện hành từ localStorage hoặc sessionStorage để hỗ trợ chuẩn bị/đối chiếu dữ liệu API.
 */
export async function layTokenHienTai(page: Page): Promise<string> {
  const token = await page.evaluate(() => {
    return (
      localStorage.getItem('qllh_access_token') ||
      sessionStorage.getItem('qllh_access_token') ||
      localStorage.getItem('token') ||
      sessionStorage.getItem('token')
    );
  });
  if (!token) {
    throw new Error('Không tìm thấy access token trong localStorage hoặc sessionStorage.');
  }
  return token;
}
