import { expect, test } from '@playwright/test';
import { buoc, dangNhapCong, TAI_KHOAN, xoaPhien } from '../helpers/e2e-utils';

test.describe('Luồng 2: Phân quyền RBAC & Data Scope theo Khoa', () => {
  test('Admin kiểm tra 6 vai trò → tạo vai trò & chọn nhóm quyền → gán Data Scope Khoa → dọn sạch → SV bị chặn /phan-quyen', async ({
    page,
  }) => {
    const maVaiTroTest = 'E2E_TRO_LY_KHOA';

    await buoc(
      page,
      'Bước 2.1: Admin đăng nhập qua Cổng Quản trị',
      'Đăng nhập tài khoản admin@example.com để có quyền roles.manage truy cập màn hình Phân quyền RBAC.',
      async () => {
        await dangNhapCong(page, 'admin', TAI_KHOAN.admin.email, TAI_KHOAN.admin.password);
      },
    );

    await buoc(
      page,
      'Bước 2.2: Mở màn hình Phân quyền RBAC (/phan-quyen) và kiểm tra 6 vai trò chuẩn',
      'Xác nhận hệ thống nạp đủ 6 vai trò RBAC: ADMIN, PHONG_DAO_TAO, PHONG_KHAO_THI, TRUONG_KHOA, GIANG_VIEN, SINH_VIEN.',
      async () => {
        await page.goto('/phan-quyen', { waitUntil: 'domcontentloaded' });
        const dsVaiTro = page.locator('.ds-vai-tro');
        await expect(dsVaiTro).toBeVisible();

        for (const ma of ['ADMIN', 'PHONG_DAO_TAO', 'PHONG_KHAO_THI', 'TRUONG_KHOA', 'GIANG_VIEN', 'SINH_VIEN']) {
          await expect(dsVaiTro).toContainText(ma);
        }
      },
    );

    await buoc(
      page,
      'Bước 2.3: Tạo vai trò thử nghiệm & kiểm chứng nút "Chọn tất cả" / "Bỏ chọn tất cả"',
      `Tạo vai trò ${maVaiTroTest}, bấm "Chọn tất cả" một nhóm quyền để xác nhận nhãn tự đổi thành "Bỏ chọn tất cả", sau đó lưu xuống DB.`,
      async () => {
        // Nếu đợt test trước bị ngắt giữa chừng làm còn sót vai trò test, xóa trước để idempotent
        const nutCu = page.locator('.ds-vai-tro button.muc-vai-tro', { hasText: maVaiTroTest });
        if ((await nutCu.count()) > 0) {
          await nutCu.first().click();
          await page.locator('.chan-form button', { hasText: 'Xóa vai trò' }).click();
          await page.locator('app-confirm-dialog button', { hasText: 'Xóa vai trò' }).click();
          await expect(nutCu).toHaveCount(0);
        }

        await page.locator('app-page-header button', { hasText: 'Thêm vai trò' }).click();
        await page.locator('input[name="ma_vai_tro"]').fill(maVaiTroTest);
        await page.locator('input[name="ten_vai_tro"]').fill('Trợ lý khoa (E2E)');
        await page.locator('input[name="mo_ta"]').fill('Vai trò tạm phục vụ kiểm thử E2E');

        const nutChonNhomDau = page.locator('.nhom-quyen button.chon-nhom').first();
        await expect(nutChonNhomDau).toContainText('Chọn tất cả');
        await nutChonNhomDau.click();
        await expect(nutChonNhomDau).toContainText('Bỏ chọn tất cả');

        await page.locator('.chan-form button[type="submit"]').click();
        await expect(page.locator('.ds-vai-tro')).toContainText(maVaiTroTest, { timeout: 15_000 });
      },
    );

    await buoc(
      page,
      'Bước 2.4: Gán vai trò TRUONG_KHOA kèm phạm vi Khoa (Data Scope) rồi hoàn tác',
      'Chuyển tab "Gán vai trò & Phạm vi Khoa", chọn admin3@example.com, gán TRUONG_KHOA + 1 Khoa cụ thể, lưu thành công rồi gỡ lại để không ảnh hưởng dữ liệu gốc.',
      async () => {
        await page.locator('.thanh-tab button[role="tab"]', { hasText: 'Gán vai trò & Phạm vi Khoa' }).click();
        const oTim = page.locator('input[name="tim_nguoi_dung"]');
        await expect(oTim).toBeVisible();
        await oTim.fill(TAI_KHOAN.adminPhu.email);

        const nutUser = page.locator('.ds-vai-tro button.muc-vai-tro', { hasText: TAI_KHOAN.adminPhu.email }).first();
        await expect(nutUser).toBeVisible({ timeout: 15_000 });
        await nutUser.click();
        await expect(page.locator('.gan-vai-tro')).toBeVisible();

        const soDongBanDau = await page.locator('.dong-gan').count();

        // Thêm 1 dòng gán TRUONG_KHOA + Khoa đầu tiên
        await page.locator('.them-va-luu button', { hasText: 'Thêm vai trò' }).click();
        await expect(page.locator('.dong-gan')).toHaveCount(soDongBanDau + 1);

        const dongMoi = page.locator('.dong-gan').last();
        const selectVaiTro = dongMoi.locator('select').nth(0);
        const optTruongKhoa = selectVaiTro.locator('option', { hasText: 'TRUONG_KHOA' }).first();
        const labelTruongKhoa = (await optTruongKhoa.textContent())?.trim() ?? '';
        await selectVaiTro.selectOption({ label: labelTruongKhoa });

        const selectKhoa = dongMoi.locator('select').nth(1);
        const optKhoaDau = selectKhoa.locator('option').nth(1);
        const labelKhoa = (await optKhoaDau.textContent())?.trim() ?? '';
        if (labelKhoa) {
          await selectKhoa.selectOption({ label: labelKhoa });
        }

        await page.locator('.them-va-luu button', { hasText: 'Lưu phân quyền tài khoản' }).click();
        await page.waitForTimeout(800);

        // Hoàn tác: gỡ dòng vừa thêm và lưu lại
        await page.locator('.dong-gan').last().locator('button', { hasText: 'Gỡ' }).click();
        await expect(page.locator('.dong-gan')).toHaveCount(soDongBanDau);
        await page.locator('.them-va-luu button', { hasText: 'Lưu phân quyền tài khoản' }).click();
        await page.waitForTimeout(800);
      },
    );

    await buoc(
      page,
      'Bước 2.4b: Kiểm chứng tài khoản SINH_VIEN bị khóa gán vai trò quản trị',
      'Chọn sinhvien@example.com và xác nhận hiện cảnh báo giới hạn sinh viên, nút Thêm vai trò bị vô hiệu hóa.',
      async () => {
        const oTim = page.locator('input[name="tim_nguoi_dung"]');
        await oTim.fill(TAI_KHOAN.sinhVien.email);
        const nutSv = page.locator('.ds-vai-tro button.muc-vai-tro', { hasText: TAI_KHOAN.sinhVien.email }).first();
        await expect(nutSv).toBeVisible({ timeout: 15_000 });
        await nutSv.click();
        await expect(page.locator('.gan-vai-tro')).toContainText('Giới hạn tài khoản sinh viên');
        await expect(page.locator('.them-va-luu button', { hasText: 'Thêm vai trò' })).toBeDisabled();
      },
    );

    await buoc(
      page,
      'Bước 2.5: Xóa vai trò thử nghiệm E2E_TRO_LY_KHOA',
      'Quay lại tab Vai trò & Ma trận quyền, xóa vai trò tạm E2E_TRO_LY_KHOA để giữ sạch cơ sở dữ liệu.',
      async () => {
        await page.locator('.thanh-tab button[role="tab"]', { hasText: 'Vai trò & Ma trận quyền' }).click();
        const nutVaiTro = page.locator('.ds-vai-tro button.muc-vai-tro', { hasText: maVaiTroTest }).first();
        await expect(nutVaiTro).toBeVisible();
        await nutVaiTro.click();

        await page.locator('.chan-form button', { hasText: 'Xóa vai trò' }).click();
        const hopThoai = page.locator('app-confirm-dialog');
        await expect(hopThoai).toBeVisible();
        await hopThoai.locator('button', { hasText: 'Xóa vai trò' }).click();

        await expect(page.locator('.ds-vai-tro')).not.toContainText(maVaiTroTest, { timeout: 15_000 });
      },
    );

    await buoc(
      page,
      'Bước 2.6: Kiểm chứng chốt chặn quyền — Sinh viên truy cập trái phép /phan-quyen',
      'Đăng xuất Admin, đăng nhập tài khoản Sinh viên rồi truy cập trực tiếp URL /phan-quyen để xác nhận Route Guard chặn hoàn toàn.',
      async () => {
        await xoaPhien(page);
        await dangNhapCong(page, 'sinh-vien', TAI_KHOAN.sinhVien.email, TAI_KHOAN.sinhVien.password);

        await page.goto('/phan-quyen', { waitUntil: 'domcontentloaded' });
        await expect(page).not.toHaveURL(/\/phan-quyen$/, { timeout: 10_000 });
        await expect(page.locator('.ma-tran-quyen')).toHaveCount(0);
      },
    );
  });
});
