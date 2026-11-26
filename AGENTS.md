# Quy tắc cộng tác cho dự án QLLH

## Quy tắc của người dùng

- Chỉ thực hiện `git commit`, `git merge`, `git push` khi người dùng yêu cầu rõ ràng; không tự ý commit/push khi chưa được giao.
- Khi commit/merge/push thay người dùng, luôn dùng thông tin tác giả từ cấu hình Git trên máy hiện tại (`git config user.name` / `git config user.email`), **tuyệt đối không** gắn `Co-Authored-By` hay bất kỳ dấu vết AI agent nào vào commit message.
- Khi bắt đầu một công việc code, tạo và checkout nhánh mới trước khi chỉnh sửa (trừ khi người dùng yêu cầu làm tiếp trên nhánh hiện tại). Dùng tên nhánh ngắn, tiếng Việt không dấu, mô tả rõ phạm vi công việc.
- Commit message viết bằng tiếng Việt không dấu (hoặc theo quy ước dự án), ngắn gọn, nêu đúng thay đổi.
- Với công việc frontend, ưu tiên giao diện đẹp, bám design system hiện có, responsive trên các kích thước màn hình và chất lượng Lighthouse tốt.
- Sau mỗi phần việc hoàn tất, cập nhật tiến độ rõ ràng cho người dùng.
- Trước khi bàn giao thay đổi frontend, xác nhận `ng build` chạy được; khi yêu cầu có chạy ứng dụng, xác nhận `ng serve` khởi động được. Không tuyên bố đã chạy nếu chưa thực sự chạy.

## Quy ước frontend của repo

- Frontend Angular nằm trong `frontend/`; chạy lệnh npm từ thư mục này.
- Tuân theo design tokens ở `frontend/src/_tokens.scss`, Material theme và Tailwind config hiện có.
- Bám hợp đồng FE/BE tại `docs/04-api-contract.md` và đặc tả màn hình tại `docs/05-screens.md`, `docs/phan-cong-cong-viec.md` đã cập nhật lại .
- Nhóm học vụ thuộc phạm vi Đạt: routes/menu trong `frontend/src/app/routes/hoc-vu.*`; tránh sửa file thuộc nhóm đào tạo nếu không cần thiết.
- Không sửa `.vscode/settings.json` trừ khi người dùng yêu cầu rõ ràng.

---

## Bản đồ nguồn chân lý & Tài liệu dự án

- Mục lục tổng: [docs/00-index.md](docs/00-index.md)
- Nghiệp vụ & Phân quyền: [docs/01-requirements.md](docs/01-requirements.md), [docs/02-use-cases.md](docs/02-use-cases.md), [docs/11-dac-ta-phan-quyen-khoa-ky-dashboard.md](docs/11-dac-ta-phan-quyen-khoa-ky-dashboard.md)
- Schema & Hợp đồng API: [docs/03-data-model.md](docs/03-data-model.md), [docs/04-api-contract.md](docs/04-api-contract.md), [docs/openapi.yaml](docs/openapi.yaml)
- Màn hình & Kiến trúc thực tế: [docs/05-screens.md](docs/05-screens.md), [docs/09-kien-truc-he-thong.md](docs/09-kien-truc-he-thong.md)
- Quy trình & Phân công: [docs/10-quy-trinh-lam-viec.md](docs/10-quy-trinh-lam-viec.md), [docs/phan-cong-cong-viec.md](docs/phan-cong-cong-viec.md)
- Sổ tay điều phối AI: [docs/13-ai-harness-playbook.md](docs/13-ai-harness-playbook.md)

## Ranh giới sở hữu file (tránh xung đột khi làm song song)

| Thành viên | Phạm vi sở hữu chính |
|---|---|
| **PM** | `docs/**`, `frontend/src/app/shared/**`, `frontend/src/app/core/**` (trừ mock data/registry từng phân hệ), `features/auth/**`, `features/he-thong/**`, `features/thung-rac/**`, `routes/he-thong.routes.ts`; Backend Auth, `LopHocPhan*`, `DangKyHocPhan*` (`/enrollments`) và phần còn lại |
| **Đức Anh** | `frontend/src/app/features/dao-tao/**`, `routes/dao-tao.*`, `core/mock/registry/dao-tao.registry*`, `core/mock/data/dao-tao.mock.ts` (SCR-10–24) |
| **Đạt** | `frontend/src/app/features/hoc-vu/**`, `features/dashboard/**`, `routes/hoc-vu.*`, `core/mock/registry/hoc-vu.registry*` (SCR-03–05, SCR-25–43, SCR-47/48) |
| **Tiến** | Backend lịch học (`sessions`, `schedules`), tài khoản cá nhân (`/api/me`, `HoSo*`), điểm, điểm danh và nhật ký/audit log |

> Quy tắc: Đọc kỹ file thuộc phạm vi được giao; nếu cần sửa file dùng chung hoặc file ngoài phạm vi, dừng lại báo người dùng (PM) trước khi sửa.

## Quy trình & Cổng chất lượng (Quality Gates)

1. **Vòng đời yêu cầu:** `Tiếp nhận → Đo → Chốt → Đặc tả → Code → Cổng → Kiểm chứng → Báo cáo`.
2. **Sáu luật bắt buộc:** (1) Xong việc chính trước, ghi nhận việc phụ để sau; (2) Đo bằng lệnh thật trước khi tuyên bố; (3) Sửa một lỗi, chạy test liên quan ngay; (4) Đọc toàn bộ hàm + caller trước khi sửa; (5) Không giả định công cụ/MCP không tồn tại; (6) Báo cáo trung thực trạng thái dở dang nếu chưa xong.
3. **Nạp ngữ cảnh có chọn lọc:** Chạy `powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-context.ps1 -Module <ten-module>` trước khi bắt đầu task để xem trạng thái nhánh và đúng các file cần đọc.
4. **Cổng nghiệm thu tự động:** Chạy `powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target changed` (hoặc `be` / `fe` / `all`) trước khi bàn giao.

## Bộ AI Harness của dự án

- **Rules theo miền:** `backend/AGENTS.md` (Laravel 13) và `frontend/AGENTS.md` (Angular 22) tự động áp dụng khi làm việc trong từng thư mục.
- **Workspace Skills (`.agents/skills/`):**
  - `qllh-orchestrator`: Chọn mô hình đơn/đa agent theo độ lớn task (`< 3 file` tự làm, `>= 3 file` tách BE/FE song song) và mẫu brief chuẩn.
  - `qllh-feature-workflow`: Quy trình triển khai tính năng 8 bước & sửa lỗi 8 bước kèm checklist hợp đồng FE/BE.
  - `qllh-quality-gate`: Chạy cổng Pint/PHPUnit/Angular Build/Vitest và kiểm tra ranh giới file.
- **Safety Hook (`.agents/hooks.json`):** Chặn `migrate:fresh`, `db:wipe`, sửa `.vscode/settings.json`; yêu cầu xác nhận trước khi chạy `git commit`, `git push`, `git reset --hard`, `git clean -f`, `migrate:rollback`.
