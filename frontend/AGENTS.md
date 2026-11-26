# Quy tắc Frontend (Angular 22 + Material 22 + Tailwind 3)

## Kiến trúc & Design System

1. **Angular 22 hiện đại:** Dùng Standalone Components, Signals (`signal`, `computed`, `effect`), control flow mới (`@if`, `@for`, `@switch`), và `inject()` thay cho constructor injection khi viết mới.
2. **Design Tokens & Styling:** Tuân thủ tokens tại `frontend/src/_tokens.scss`, Material theme và `tailwind.config.js`. Hỗ trợ responsive (390px / 768px / 1440px) và dark mode nhất quán.
3. **Tái sử dụng Shared UI (`frontend/src/app/shared/ui/`):**
   - Trước khi tự viết bảng, form, hộp thoại hay bộ lọc mới, kiểm tra các component đã có: `data-table.ts`, `form-field.ts`, `confirm-dialog.ts`, `date-input.ts`, `empty-state.ts`, `loading.ts`, `page-header.ts`, `pagination.ts`, `search-input.ts`, `status-badge.ts`, `app-alert.ts`, `app-button.ts`, `app-card.ts`, `app-toast.service.ts`, `chon-tim-kiem.ts`, `dang-xay-dung.ts`, cùng pipes trong `shared/pipes/`.
   - Không tự ý sửa `shared/ui/` hoặc `core/` khi đang làm màn hình phân hệ nếu không thuộc phạm vi PM.

## Phân tách file & Hợp đồng FE ↔ BE

- **Tách file theo phân hệ (tránh xung đột Git):**
  - Đào tạo (Đức Anh): `features/dao-tao/**`, `routes/dao-tao.routes.ts`, `routes/dao-tao.menu.ts`, `core/mock/registry/dao-tao.registry.ts`, `core/mock/data/dao-tao.mock.ts`.
  - Học vụ & Dashboard (Đạt): `features/hoc-vu/**`, `features/dashboard/**`, `routes/hoc-vu.routes.ts`, `routes/hoc-vu.menu.ts`, `core/mock/registry/hoc-vu.registry.ts`.
  - Hệ thống & Toàn cục (PM): `features/auth/**`, `features/he-thong/**`, `features/thung-rac/**`, `routes/he-thong.routes.ts`, `app.routes.ts`.
- **Quy ước API & Mock Layer:**
  - Service gọi API thật qua HTTP; mock được chặn ở `core/mock/mock.interceptor.ts` thông qua công tắc `useMock`.
  - Dropdown `/api/options/*` đọc trường **`label`** (không dùng `nhan`).
  - Tìm kiếm dùng query param `q`; sắp xếp dùng `sort_by` & `sort_dir`; `per_page` chỉ chấp nhận `10 | 25 | 50 | 100`.
- **Nhất quán Menu ↔ Route:**
  - `menu.vai_tro` ghi vai trò hẹp nhất và phải khớp `data.roles` của route (ADMIN là superuser, luôn thấy tất cả).
  - Bất kỳ thay đổi nào ở menu/route phải vượt qua test `core/utils/menu-route-nhat-quan.spec.ts`.

## Cổng Frontend bắt buộc

- **Luôn chạy từ `frontend/` hoặc qua script cổng ở root:**
  - `powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target fe`
  - Hoặc chạy trực tiếp trong `frontend/`: `npx ng build` và `npx ng test --watch=false`.
- Với thay đổi UI, kiểm tra thực tế trên trình duyệt (luồng chính, responsive mobile/desktop, console 0 lỗi) nếu môi trường cho phép.
