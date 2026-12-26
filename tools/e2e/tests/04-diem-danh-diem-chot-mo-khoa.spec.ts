import { expect, test } from '@playwright/test';
import { API_BASE, buoc, dangNhapCong, layTokenHienTai, TAI_KHOAN, xoaPhien } from '../helpers/e2e-utils';

const LOP_HOC_PHAN_ID = 1652; // 68KHDL1-941781 — kỳ 2026-1 (ONGOING), GV: giangvien@example.com
const BUOI_HOC_ID = 27845; // Buổi học ngày 2026-12-03 (trong học kỳ 2026-1, quá hạn 7 ngày với GV, Admin được vượt hạn)

test.describe('Luồng 4: Điểm danh → Nhập điểm → Chốt điểm → Mở khóa điểm', () => {
  test('GV bị khóa điểm danh quá 7 ngày → nhập/lưu/chốt điểm → Admin điểm danh vượt hạn & mở khóa điểm kèm lý do', async ({
    page,
    request,
  }) => {
    await buoc(
      page,
      'Bước 4.1: Giảng viên đăng nhập qua Cổng Giảng viên',
      'Đăng nhập giangvien@example.com — giảng viên phụ trách lớp học phần 68KHDL1-941781 (học kỳ 2026-1 ONGOING).',
      async () => {
        await dangNhapCong(page, 'giang-vien', TAI_KHOAN.giangVien.email, TAI_KHOAN.giangVien.password);
      },
    );

    await buoc(
      page,
      'Bước 4.2: Kiểm chứng luật khóa điểm danh quá 7 ngày đối với Giảng viên',
      `Mở buổi học /diem-danh/${BUOI_HOC_ID} (đã qua quá 7 ngày) để xác nhận hệ thống hiển thị cảnh báo quá hạn và khóa nút "Lưu điểm danh" đối với Giảng viên.`,
      async () => {
        await page.goto(`/diem-danh/${BUOI_HOC_ID}`, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 15_000 });
        await expect(page.locator('app-alert')).toContainText(/quá thời hạn 7 ngày|Không thể điểm danh/i);
        await expect(page.locator('button', { hasText: 'Lưu điểm danh' })).toBeDisabled();
      },
    );

    await buoc(
      page,
      'Bước 4.3: Giảng viên mở bảng điểm, nhập điểm trên UI thật và bấm Lưu điểm',
      `Vào /lop-hoc-phan/${LOP_HOC_PHAN_ID}/diem (học phần Đồ án — chỉ nhập Điểm tổng kết theo docs/14), nhập điểm 8.7 và 8.5 cho 2 sinh viên đầu trực tiếp trên bảng rồi bấm "Lưu điểm" để kiểm chứng tự quy đổi điểm chữ & xếp loại.`,
      async () => {
        await page.goto(`/lop-hoc-phan/${LOP_HOC_PHAN_ID}/diem`, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 15_000 });

        await expect(page.locator('section.toolbar')).toContainText('Có thể chỉnh sửa điểm');

        const laChiTongKet = (await page.locator('table tbody tr').first().locator('input[aria-label="Điểm tổng kết"]').count()) > 0;
        const diemMau = ['8.7', '8.5'];

        for (let i = 0; i < 2; i++) {
          const dong = page.locator('table tbody tr').nth(i);
          if (laChiTongKet) {
            await dong.locator('input[aria-label="Điểm tổng kết"]').fill(diemMau[i]);
          } else {
            await dong.locator('input[aria-label="Điểm chuyên cần"]').fill('9');
            await dong.locator('input[aria-label="Điểm giữa kỳ"]').fill('8.5');
            await dong.locator('input[aria-label="Điểm cuối kỳ"]').fill('8.5');
          }
        }

        const nutLuu = page.locator('section.toolbar button', { hasText: 'Lưu điểm' });
        await expect(nutLuu).toBeEnabled();
        await nutLuu.click();
        await page.waitForTimeout(1000);

        // Kiểm tra dòng đầu đã tự quy đổi điểm chữ (A / B+) và xếp loại (Giỏi / Khá)
        const dongDau = page.locator('table tbody tr').first();
        await expect(dongDau).toContainText(/A|B\+|Giỏi|Khá/);
      },
    );

    await buoc(
      page,
      'Bước 4.4: Hoàn tất điểm cả lớp và Giảng viên bấm Chốt điểm trên UI',
      'Điền đủ điểm cho các sinh viên còn lại trong lớp để đáp ứng điều kiện chốt điểm (100% SV có điểm), sau đó bấm "Chốt điểm" và xác nhận bảng điểm khóa chỉnh sửa.',
      async () => {
        const tokenGv = await layTokenHienTai(page);
        const resGet = await request.get(`${API_BASE}/sections/${LOP_HOC_PHAN_ID}/grades`, {
          headers: { Authorization: `Bearer ${tokenGv}`, Accept: 'application/json' },
        });
        expect(resGet.ok()).toBeTruthy();
        const json = await resGet.json();
        const dsDiem = (json.data ?? []) as Array<{
          dang_ky_hoc_phan_id: number;
          chi_nhap_diem_tong_ket?: boolean;
          diem_chuyen_can: number | null;
          diem_giua_ky: number | null;
          diem_cuoi_ky: number | null;
          diem_tong_ket: number | null;
        }>;

        const conThieu = dsDiem
          .filter((d) =>
            d.chi_nhap_diem_tong_ket
              ? d.diem_tong_ket === null
              : d.diem_chuyen_can === null || d.diem_giua_ky === null || d.diem_cuoi_ky === null,
          )
          .map((d) =>
            d.chi_nhap_diem_tong_ket
              ? {
                  dang_ky_hoc_phan_id: d.dang_ky_hoc_phan_id,
                  diem_chuyen_can: null,
                  diem_giua_ky: null,
                  diem_cuoi_ky: null,
                  diem_tong_ket: 8.0,
                }
              : {
                  dang_ky_hoc_phan_id: d.dang_ky_hoc_phan_id,
                  diem_chuyen_can: 8,
                  diem_giua_ky: 8,
                  diem_cuoi_ky: 8,
                },
          );

        if (conThieu.length > 0) {
          const resPut = await request.put(`${API_BASE}/sections/${LOP_HOC_PHAN_ID}/grades`, {
            headers: {
              Authorization: `Bearer ${tokenGv}`,
              Accept: 'application/json',
              'Content-Type': 'application/json',
            },
            data: { diem: conThieu },
          });
          expect(resPut.ok(), `Điền đủ điểm còn thiếu phải trả 200 (status=${resPut.status()})`).toBeTruthy();
        }

        await page.reload({ waitUntil: 'domcontentloaded' });
        const nutChot = page.locator('section.toolbar button', { hasText: 'Chốt điểm' });
        await expect(nutChot).toBeVisible({ timeout: 15_000 });
        await expect(nutChot).toBeEnabled();

        page.once('dialog', (dialog) => dialog.accept());
        await nutChot.click();

        await expect(page.locator('section.toolbar')).toContainText('Điểm đã chốt', { timeout: 15_000 });
        await expect(page.locator('section.toolbar button', { hasText: 'Mở khóa điểm' })).toHaveCount(0);
      },
    );

    await buoc(
      page,
      'Bước 4.5: Admin điểm danh vượt hạn 7 ngày thành công',
      `Chuyển sang tài khoản Admin, mở /diem-danh/${BUOI_HOC_ID} để xác nhận Admin được phép sửa điểm danh vượt hạn 7 ngày khi học kỳ chưa CLOSED.`,
      async () => {
        await xoaPhien(page);
        await dangNhapCong(page, 'admin', TAI_KHOAN.admin.email, TAI_KHOAN.admin.password);

        await page.goto(`/diem-danh/${BUOI_HOC_ID}`, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('table tbody tr').first()).toBeVisible({ timeout: 15_000 });

        await page.locator('.diem-danh-hang-loat button', { hasText: 'Có mặt' }).click();
        const nutLuuDiemDanh = page.locator('button', { hasText: 'Lưu điểm danh' });
        await expect(nutLuuDiemDanh).toBeEnabled();
        await nutLuuDiemDanh.click();
        await page.waitForTimeout(1000);
      },
    );

    await buoc(
      page,
      'Bước 4.6: Admin mở khóa bảng điểm kèm lý do bắt buộc',
      `Admin mở /lop-hoc-phan/${LOP_HOC_PHAN_ID}/diem, bấm "Mở khóa điểm", nhập lý do bắt buộc (ghi audit log nhat_ky) và xác nhận bảng điểm mở lại trạng thái chỉnh sửa.`,
      async () => {
        await page.goto(`/lop-hoc-phan/${LOP_HOC_PHAN_ID}/diem`, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('section.toolbar')).toContainText('Điểm đã chốt', { timeout: 15_000 });

        const nutMoKhoa = page.locator('section.toolbar button', { hasText: 'Mở khóa điểm' });
        await expect(nutMoKhoa).toBeVisible();
        await nutMoKhoa.click();

        const modal = page.locator('section.hop-modal[role="dialog"]');
        await expect(modal).toBeVisible();
        await modal
          .locator('textarea[name="ly-do-mo-khoa"]')
          .fill('E2E kiểm chứng mở khóa bảng điểm để giảng viên cập nhật phúc khảo.');
        await modal.locator('button', { hasText: 'Xác nhận mở khóa' }).click();

        await expect(page.locator('section.toolbar')).toContainText('Có thể chỉnh sửa điểm', { timeout: 15_000 });
        await expect(page.locator('section.toolbar button', { hasText: 'Lưu điểm' })).toBeVisible();
      },
    );
  });
});
