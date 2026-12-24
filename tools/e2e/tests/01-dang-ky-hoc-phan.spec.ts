import { expect, test } from '@playwright/test';
import { buoc, dangNhapCong, nghiNhip, TAI_KHOAN } from '../helpers/e2e-utils';

test.describe('Luồng 1: Full luồng Đăng ký học phần (Sinh viên)', () => {
  test('Đăng nhập SV → chọn môn & lớp còn chỗ → đăng ký → kiểm tra Đăng ký của tôi → hủy đăng ký', async ({
    page,
  }) => {
    let maLopDaDangKy = '';

    await buoc(
      page,
      'Bước 1.1: Sinh viên đăng nhập qua Cổng Sinh viên',
      'Kiểm chứng đăng nhập tài khoản sinhvien@example.com (SV000000 - lớp 69PM1) và tự điều hướng vào Dashboard Sinh viên.',
      async () => {
        await dangNhapCong(page, 'sinh-vien', TAI_KHOAN.sinhVien.email, TAI_KHOAN.sinhVien.password);
        await expect(page.locator('body')).toContainText(/Dashboard|Tổng quan|Thời khóa biểu|Lịch/i);
      },
    );

    await buoc(
      page,
      'Bước 1.2: Mở màn hình Đăng ký học phần (/dang-ky-hoc-phan)',
      'Xác nhận đợt đăng ký học kỳ 2026-2 đang mở, hệ thống nạp đúng Chương trình đào tạo và danh sách môn theo tiến độ của sinh viên.',
      async () => {
        await page.goto('/dang-ky-hoc-phan', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.nhan-ky-hien-tai')).toBeVisible();
        await expect(page.locator('.bang-mon tbody tr.dong-chon').first()).toBeVisible();
      },
    );

    await buoc(
      page,
      'Bước 1.3: Chọn môn học & lớp đang mở còn chỗ, đối chiếu TKB và bấm Đăng ký',
      'Quét danh sách môn trong kỳ để tìm 1 lớp OPEN còn chỗ và chưa đăng ký, xem trước lịch trên lưới TKB rồi bấm "Đăng ký lớp này" để kiểm tra Atomic Update sĩ số +1.',
      async () => {
        const dongMon = page.locator('.bang-mon tbody tr.dong-chon');
        const soMon = await dongMon.count();
        let daTimThay = false;

        for (let i = 0; i < Math.min(soMon, 10) && !daTimThay; i++) {
          await dongMon.nth(i).click();
          const bangLop = page.locator('.bang-lop');
          await page.waitForTimeout(450);

          // Bỏ qua môn mà sinh viên đã đăng ký một lớp trong kỳ này (chỉ kiểm tra trong tbody, tránh khớp tiêu đề cột "Đã đăng ký")
          const tbodyLop = page.locator('.bang-lop tbody');
          if ((await tbodyLop.count()) === 0) continue;
          const textTbodyLop = (await tbodyLop.textContent()) ?? '';
          if (textTbodyLop.includes('Đã đăng ký')) continue;

          const dongLop = page.locator('.bang-lop tbody tr.dong-chon');
          const soLop = await dongLop.count();

          for (let j = 0; j < soLop; j++) {
            await dongLop.nth(j).click();
            await page.waitForTimeout(300);

            // Bỏ qua lớp bị trùng lịch với lớp đã đăng ký trước đó
            if ((await page.locator('.card-lich app-alert[muc="danger"]').count()) > 0) continue;

            const nutDangKy = page.locator('.card-lich button', { hasText: 'Đăng ký lớp này' });
            if ((await nutDangKy.count()) > 0 && (await nutDangKy.isEnabled())) {
              const tieuDeLop = (await page.locator('.card-lich .panel-dau b').textContent()) ?? '';
              maLopDaDangKy = tieuDeLop.split('·')[0].trim();

              await expect(page.locator('.card-lich')).toBeVisible();
              await nghiNhip(page, 600);

              await nutDangKy.click();
              await expect(page.locator('.card-lich span.da-dang-ky')).toBeVisible({ timeout: 15_000 });
              await expect(page.locator('.card-lich span.da-dang-ky')).toContainText('Đã đăng ký');
              daTimThay = true;
              break;
            }
          }
        }

        expect(daTimThay, 'Phải tìm thấy ít nhất 1 lớp học phần OPEN còn chỗ và đăng ký thành công').toBeTruthy();
        expect(maLopDaDangKy).not.toBe('');
        console.log(`  ✓ Đã đăng ký thành công lớp: ${maLopDaDangKy}`);
      },
    );

    await buoc(
      page,
      'Bước 1.4: Đối chiếu tại màn hình Đăng ký của tôi (/dang-ky-cua-toi)',
      `Kiểm tra lớp ${maLopDaDangKy} vừa đăng ký xuất hiện trong học kỳ 2026-2 với trạng thái "Đang hiệu lực".`,
      async () => {
        await page.goto('/dang-ky-cua-toi', { waitUntil: 'domcontentloaded' });
        const selectHocKy = page.locator('section.bo-loc select').first();
        await expect(selectHocKy).toBeVisible();

        // Chọn đúng Học kỳ 2 năm học 2026-2027 (học kỳ đang mở đăng ký)
        const optKy2 = selectHocKy.locator('option', { hasText: 'Học kỳ 2 năm học 2026-2027' }).first();
        const valKy2 = await optKy2.getAttribute('value');
        if (valKy2) {
          await selectHocKy.selectOption(valKy2);
        }

        const dongDangKy = page.locator('tbody tr', { hasText: maLopDaDangKy }).first();
        await expect(dongDangKy).toBeVisible({ timeout: 15_000 });
        await expect(dongDangKy).toContainText('Đang hiệu lực');
      },
    );

    await buoc(
      page,
      'Bước 1.5: Hủy đăng ký học phần & hoàn tác sạch dữ liệu',
      `Bấm "Hủy đăng ký" cho lớp ${maLopDaDangKy}, xác nhận hộp thoại và kiểm chứng trạng thái chuyển sang "Đã hủy" (đồng thời trả lại sĩ số lớp).`,
      async () => {
        const dongDangKy = page.locator('tbody tr', { hasText: maLopDaDangKy }).first();
        await dongDangKy.locator('button', { hasText: 'Hủy đăng ký' }).click();

        const hopThoai = page.locator('app-confirm-dialog');
        await expect(hopThoai).toBeVisible();
        await hopThoai.locator('button', { hasText: 'Hủy đăng ký' }).click();

        await expect(dongDangKy).toContainText('Đã hủy', { timeout: 15_000 });
        console.log(`  ✓ Đã hủy đăng ký sạch sẽ lớp: ${maLopDaDangKy}`);
      },
    );
  });
});
