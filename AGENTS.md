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
- Bộ tài liệu thiết kế 2.0: [docs/tai-lieu-thiet-ke/01_Requirements_Analysis/01_Tong_Quan_He_Thong.md](docs/tai-lieu-thiet-ke/01_Requirements_Analysis/01_Tong_Quan_He_Thong.md), [04_API_Specification.md](docs/tai-lieu-thiet-ke/02_System_Design/04_API_Specification.md), [02_Database_Design_Dictionary.md](docs/tai-lieu-thiet-ke/02_System_Design/02_Database_Design_Dictionary.md)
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
- **Bộ nhớ liên phiên (`.agents/workspace/`):**
  - `ROADMAP.json`: danh sách cụm tính năng/hạng mục nguyên tử và trạng thái `passes` (chỉ chuyển `true` khi cổng kiểm tra xanh; không sửa/xóa test để lách).
  - `HANDOFF.md`: trạng thái nhánh, các quyết định kiến trúc/tái sử dụng cần nhớ và điểm dừng phiên gần nhất. Đầu phiên đọc `HANDOFF.md` trước; cuối phiên cập nhật lại.

## Phối hợp Công cụ & Chống "Đường ngắn nhất"

| Nhu cầu | Công cụ ưu tiên |
|---|---|
| Hiểu cấu trúc, ai gọi hàm X, call-chain, soát tác động sau khi sửa | **`codebase-memory`** (`search_graph`, `trace_path`, `get_architecture`, `detect_changes`) |
| Tìm chuỗi/regex/glob/git read-only (`>=2` truy vấn) | **`agy-fast` `batch_search`** (gộp vào 1 call) |
| Đọc `1–2` file `<=800` dòng hoặc khoảng dòng đã biết | **`read_file` song song** (file `>800` dòng hoặc `>=3` file lớn dùng `quick_outline` trước) |
| Sửa `>=2` chỗ trong 1 file hoặc `>=2` file (kèm `verify` `<=45s`) | **`agy-fast` `apply_edits`** (`bestEffort: true` khi `>=3` file) |
| Chạy `>=2` lệnh kiểm tra độc lập hoặc lệnh log ồn `>10KB` | **`agy-fast` `run_checks`** (`compact`); lệnh đơn ngắn dùng `run_command` |
| Tra cứu tài liệu/bài viết bên ngoài | **`Tavily`** (`tavily_search`, `tavily_extract`) |

- **Quy trình 6 bước chuẩn:** `1. Định vị (codebase-memory)` → `2. Xác nhận (batch_search)` → `3. Đọc (read_file)` → `4. Sửa (apply_edits)` → `5. Kiểm tra (run_checks / qllh-gate.ps1)` → `6. Soát tác động (detect_changes)`.
- **Nguyên tắc Reuse-First & Chốt trước khi Build:** Trước khi code, luôn rà `shared/ui/*`, `Service`, `Trait`, `Base` có sẵn và kiểm tra caller qua `codebase-memory`; chốt kiến trúc sạch trước khi viết code, không chọn đường tắt gây chồng chéo.
