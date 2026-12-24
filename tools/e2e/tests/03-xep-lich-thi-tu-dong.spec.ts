import { expect, test } from '@playwright/test';
import { buoc, dangNhapCong, TAI_KHOAN, xoaPhien } from '../helpers/e2e-utils';

test.describe('Luồng 3: Xếp lịch thi tự động (Bitset + DSATUR + Best-Fit)', () => {
  test('Admin chạy Xem trước (Preview) kỳ 2026-2 → kiểm chứng 0 SV trùng giờ, 0 phòng trùng → SV chỉ xem', async ({
    page,
  }) => {
    await buoc(
      page,
      'Bước 3.1: Admin đăng nhập và mở màn hình Lịch thi (/lich-thi)',
      'Đăng nhập Admin để kiểm tra quyền quản lý và nút "Xếp lịch thi tự động" (exams.auto_schedule).',
      async () => {
        await dangNhapCong(page, 'admin', TAI_KHOAN.admin.email, TAI_KHOAN.admin.password);
        await page.goto('/lich-thi', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('section.bo-loc select')).toBeVisible();
      },
    );

    await buoc(
      page,
      'Bước 3.2: Chọn học kỳ 2026-2 và mở khung Xếp lịch thi tự động',
      'Chọn học kỳ 2026-2 (chưa đóng, có danh sách môn mở) rồi bấm nút "Xếp lịch thi tự động".',
      async () => {
        const selectHocKy = page.locator('section.bo-loc select');
        const optKy2 = selectHocKy.locator('option', { hasText: 'Học kỳ 2 năm học 2026-2027' }).first();
        const labelKy2 = (await optKy2.textContent())?.trim() ?? '';
        expect(labelKy2).toContain('Học kỳ 2 năm học 2026-2027');
        await selectHocKy.selectOption({ label: labelKy2 });

        const nutTuDong = page.locator('section.bo-loc button', { hasText: 'Xếp lịch thi tự động' });
        await expect(nutTuDong).toBeVisible();
        await nutTuDong.click();
        await expect(page.locator('section.khung-tu-dong')).toBeVisible();
      },
    );

    await buoc(
      page,
      'Bước 3.3: Nhập khoảng ngày thi hợp lệ và chạy Xem trước (Preview)',
      'Nhập khoảng thi 20/04/2027 – 05/05/2027 (nằm trong học kỳ 2026-2) rồi bấm "Xem trước (Preview)" để kích hoạt thuật toán Bitset + DSATUR + Best-Fit ở Backend.',
      async () => {
        const tuNgay = page.locator('input#tu-ngay-tu-dong');
        const denNgay = page.locator('input#den-ngay-tu-dong');
        await tuNgay.fill('20/04/2027');
        await tuNgay.blur();
        await denNgay.fill('05/05/2027');
        await denNgay.blur();

        await page.locator('input[name="dot-thi-tu-dong"]').fill('Cuối kỳ E2E');

        const nutPreview = page.locator('section.khung-tu-dong button', { hasText: 'Xem trước (Preview)' });
        await expect(nutPreview).toBeEnabled();
        await nutPreview.click();

        await expect(page.locator('.ket-qua-tu-dong')).toBeVisible({ timeout: 20_000 });
      },
    );

    await buoc(
      page,
      'Bước 3.4: Kiểm chứng kết quả thuật toán trên giao diện',
      'Xác nhận 2 ràng buộc cứng đạt tuyệt đối: SV trùng giờ = 0, Phòng trùng = 0, đồng thời hiển thị bảng danh sách ca thi dự kiến và thời gian xử lý (ms).',
      async () => {
        const theChiSo = page.locator('.ket-qua-tu-dong .the-chi-so');
        const svTrungGio = theChiSo.filter({ hasText: 'SV trùng giờ' }).locator('strong');
        const phongTrung = theChiSo.filter({ hasText: 'Phòng trùng' }).locator('strong');
        const monDaXep = theChiSo.filter({ hasText: 'Môn đã xếp' }).locator('strong');
        const thoiGian = theChiSo.filter({ hasText: 'Thời gian chạy' }).locator('strong');

        await expect(svTrungGio).toHaveText('0');
        await expect(phongTrung).toHaveText('0');

        const textMon = (await monDaXep.textContent())?.trim() ?? '';
        const textMs = (await thoiGian.textContent())?.trim() ?? '';
        console.log(`  ✓ Kết quả DSATUR Preview: Môn đã xếp = ${textMon} | SV trùng = 0 | Phòng trùng = 0 | Thời gian = ${textMs}`);

        const soCaThi = await page.locator('.cuon-preview tbody tr').count();
        expect(soCaThi, 'Phải sinh ra ít nhất 1 ca thi trong bảng xem trước').toBeGreaterThan(0);
      },
    );

    await buoc(
      page,
      'Bước 3.4b: Kiểm chứng popup xác nhận khi bấm "Áp dụng lưu lịch thi" và toast lỗi ngày quá khứ',
      'Bấm "Áp dụng lưu lịch thi" để xác nhận mở popup ConfirmDialog (sau đó Hủy để không ghi đè dữ liệu Staging). Thử ngày quá khứ để xác nhận toast lỗi góc trên phải.',
      async () => {
        const nutApply = page.locator('section.khung-tu-dong button', { hasText: 'Áp dụng lưu lịch thi' });
        await nutApply.click();
        const dialog = page.locator('app-confirm-dialog');
        await expect(dialog).toBeVisible();
        await expect(dialog).toContainText('Xác nhận áp dụng lưu lịch thi?');
        await dialog.locator('button', { hasText: /Hủy|Huỷ/ }).click();
        await expect(dialog).toHaveCount(0);

        const tuNgay = page.locator('input#tu-ngay-tu-dong');
        await tuNgay.fill('01/01/2020');
        await tuNgay.blur();
        await page.locator('section.khung-tu-dong button', { hasText: 'Xem trước (Preview)' }).click();
        const toast = page.locator('.app-toast-danger');
        await expect(toast).toBeVisible({ timeout: 10_000 });
      },
    );

    await buoc(
      page,
      'Bước 3.5: Kiểm chứng phân quyền phía Sinh viên tại /lich-thi',
      'Đăng nhập Sinh viên vào /lich-thi để xác nhận chỉ được xem lịch thi, tuyệt đối không thấy nút "Thêm ca thi" hay "Xếp lịch thi tự động".',
      async () => {
        await xoaPhien(page);
        await dangNhapCong(page, 'sinh-vien', TAI_KHOAN.sinhVien.email, TAI_KHOAN.sinhVien.password);

        await page.goto('/lich-thi', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('section.bo-loc select')).toBeVisible();
        await expect(page.locator('button', { hasText: 'Thêm ca thi' })).toHaveCount(0);
        await expect(page.locator('button', { hasText: 'Xếp lịch thi tự động' })).toHaveCount(0);
      },
    );
  });
});
