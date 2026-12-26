---
name: qllh-feature-workflow
description: >-
  Quy trình chuẩn 8 bước để triển khai tính năng mới hoặc sửa lỗi trên QLLH (Laravel + Angular).
  Sử dụng khi code tính năng mới, bổ sung API/màn hình, hoặc gỡ lỗi nghiệp vụ/test/hợp đồng.
---

# Quy trình Triển khai & Sửa lỗi QLLH

## A. Vòng đời tính năng mới (8 bước)

1. **Tiếp nhận:** Ghi nhận đủ yêu cầu và chi tiết biên (vai trò, trạng thái, ngoại lệ) của người dùng.
2. **Đo hiện trạng & Định vị:** Đọc `.agents/workspace/HANDOFF.md` + `ROADMAP.json`, chạy `tools/qllh-context.ps1 -Module <module>`, dùng `codebase-memory` (`search_graph` / `trace_path`) và `agy-fast` `batch_search` để đọc code thật liên quan (không suy đoán từ tên file).
3. **Chốt kiến trúc & Reuse-First (Chống đường ngắn nhất):**
   - Rà trước các component/service/trait dùng chung (`shared/ui/*`, `core/services/*`, `Base*`, `ApiResponseTrait`, `LoiNghiepVu`) để tái sử dụng; cấm copy-paste hoặc chọc bypass tầng.
   - Nếu có > 1 hướng nghiệp vụ hoặc kiến trúc chưa rõ trong `docs/`, nêu 2–3 phương án kèm trade-off để người dùng chọn. **Chưa chốt hướng kiến trúc thì chưa bắt đầu code.**
4. **Đặc tả trước khi code:** Đối chiếu (hoặc cập nhật nếu được yêu cầu) `docs/03-data-model.md`, `docs/04-api-contract.md`, `docs/05-screens.md`, `docs/openapi.yaml`.
5. **Code đúng ranh giới:**
   - **Backend:** Route (`vai.tro:...`) → Controller mỏng + FormRequest + Policy (`Gate::authorize`) → Service (`DB::transaction`, `LoiNghiepVu`) → Resource (`ApiResponseTrait`) → PHPUnit Test.
   - **Frontend:** Model/Service (bám `docs/04`) → Mock Registry (`core/mock/registry/...`) → Standalone Component + Signals (tái sử dụng `shared/ui/*`) → Route & Menu (`vai_tro` khớp `data.roles`) → Spec Test.
6. **Chạy Cổng & Soát tác động:** Chạy `powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target changed` (hoặc `agy-fast` `run_checks` cho lệnh nhanh `<=45s`), sau đó chạy `codebase-memory` `detect_changes` và tự rà `git diff` (`autoreview`: kiểm tra coupling, tái sử dụng, phân tầng, N+1).
7. **Kiểm chứng & Lưu bộ nhớ liên phiên:** Xác nhận output thật từ gate; nếu là UI, kiểm tra trình duyệt (desktop 1440px, mobile 390px, dark mode, console 0 lỗi). Cập nhật `.agents/workspace/ROADMAP.json` (chỉ chuyển `passes: true` khi gate xanh) và `.agents/workspace/HANDOFF.md`.
8. **Báo cáo:** Nêu rõ số đo trước/sau, danh sách file đã sửa/tạo, và việc còn lại (nếu có). Chỉ `git commit` / `git merge` / `git push` khi người dùng yêu cầu rõ ràng (dùng cấu hình Git của máy thành viên, không gắn AI agent).

---

## B. Quy trình sửa lỗi chuẩn (8 bước)

1. **Tái hiện:** Chạy được lỗi thật hoặc chỉ rõ `file:line` gây lỗi.
2. **Khoanh vùng:** Xác định hàm, request, dữ liệu đầu vào nào kích hoạt lỗi.
3. **Đọc TOÀN BỘ hàm + các nơi gọi (callers):** Dùng `codebase-memory` (`search_graph` / `trace_path`) để liệt kê đủ caller và đọc trọn hàm liên quan bằng `read_file` (không sửa mò chỉ từ 1 dòng báo lỗi để tránh tăng N+1 hoặc hỏng luồng khác).
4. **Nêu giả thuyết + cách kiểm:** Rõ ràng nguyên nhân gốc trước khi sửa.
5. **Sửa một chỗ gọn gàng:** Không sửa lan man nhiều file cùng lúc nếu chưa chứng minh xong giả thuyết đầu tiên; khi sửa nhiều chỗ cùng lúc dùng `agy-fast` `apply_edits` (có thể kèm `verify` nếu test ngắn `<=45s`).
6. **Chạy test liên quan NGAY:** `tools/qllh-gate.ps1 -Target <be|fe> -Filter <TenTest>`.
7. **Chạy toàn bộ cổng của phân hệ:** Đảm bảo không gây hồi quy (regression) ở test khác. Không sửa test cho pass sai bản chất.
8. **Báo cáo nguyên nhân gốc:** Giải thích vì sao lỗi xảy ra và bằng chứng đã pass.

---

## C. Checklist Hợp đồng FE ↔ BE (kiểm tra nhanh)

- [ ] URL API tiếng Anh số nhiều khớp `docs/04-api-contract.md` (ví dụ `/sections`, `/enrollments`, `/notifications`).
- [ ] Trường dữ liệu & JSON tiếng Việt không dấu khớp `docs/03-data-model.md` (trừ `/api/options/*` dùng `label`).
- [ ] Phân trang dùng `per_page` (`10 | 25 | 50 | 100`), tìm kiếm dùng `q`, sắp xếp dùng `sort_by` / `sort_dir`.
- [ ] Envelope chuẩn `{ success, message, data }` và lỗi nghiệp vụ dùng `LoiNghiepVu` có `ma_loi`.
- [ ] `menu.vai_tro` khớp `data.roles` của route (ADMIN thấy tất cả).
