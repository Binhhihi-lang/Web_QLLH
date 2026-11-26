# 13 — Sổ tay Bộ AI Harness & Điều phối QLLH

**Mục đích:** Hướng dẫn nhanh cách sử dụng bộ **AI Agent Harness** đã cài sẵn trong repo để AI làm việc nhất quán, đúng kiến trúc, không đè file chéo nhóm và tiết kiệm token.

---

## 1. Cấu trúc 5 tầng của QLLH Harness

| Tầng | Thành phần | Tác dụng |
|---|---|---|
| **1. Rules phân tầng** | `AGENTS.md`, `backend/AGENTS.md`, `frontend/AGENTS.md` | Tự động nạp đúng quy ước khi AI chạm vào `backend/` hoặc `frontend/`, tránh phình context. |
| **2. Skills theo nhu cầu** | `.agents/skills/qllh-orchestrator/`<br>`.agents/skills/qllh-feature-workflow/`<br>`.agents/skills/qllh-quality-gate/` | Chỉ nạp chi tiết khi điều phối đa agent, code tính năng 8 bước, gỡ lỗi 8 bước hoặc chạy cổng kiểm tra. |
| **3. Safety Hooks** | `.agents/hooks.json`<br>`.agents/hooks/pre-tool-guard.ps1` | Tự động **chặn** `migrate:fresh`, `db:wipe`, sửa `.vscode/settings.json`; **hỏi xác nhận** trước khi chạy `git commit`, `git push`, `git reset --hard`, `git clean -f`, `migrate:rollback`. |
| **4. Script tự động hóa** | `tools/qllh-context.ps1`<br>`tools/qllh-gate.ps1` | Nạp nhanh bản đồ file theo module + cảnh báo ranh giới sở hữu; chạy cổng Pint/PHPUnit/Angular Build/Vitest với output cô đọng. |
| **5. Playbook điều phối** | `docs/13-ai-harness-playbook.md` (file này) | Bộ prompt mẫu cho PM và các thành viên trong nhóm. |

---

## 2. Lệnh kiểm tra nhanh dành cho người dùng & AI

```powershell
# 1. Xem trạng thái nhánh, cảnh báo ranh giới sở hữu và danh sách file cần đọc cho 1 module
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-context.ps1 -Module hoc-vu

# 2. Chạy cổng chất lượng tự động cho những phần vừa sửa (BE và/hoặc FE)
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target changed

# 3. Chạy nhanh 1 test cụ thể ở Backend (Pint + PHPUnit filter)
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target be -Filter ThongBaoTest

# 4. Chạy toàn bộ cổng trước khi chốt merge
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target all
```

---

## 3. Bộ Prompt Mẫu (Copy & Dùng ngay)

### Mẫu 1: Làm tính năng mới Full-stack (chạy song song BE + FE)
> Dùng skill `qllh-orchestrator` và `qllh-feature-workflow`.
> Tôi muốn triển khai **[Tên tính năng / Mã SCR]** theo đặc tả tại `docs/04-api-contract.md` (mục ...) và `docs/05-screens.md` (mục ...).
> - Hãy chạy `tools/qllh-context.ps1 -Module <module>` trước.
> - Nếu có điểm nào chưa chốt trong spec, đưa 2–3 phương án để tôi chọn trước khi code.
> - Nếu cần sửa cả Backend và Frontend độc lập, tách 2 subagent chạy song song với brief đóng gói rõ phạm vi file, không giao 2 agent sửa cùng 1 file.
> - Sau khi xong, chạy `tools/qllh-gate.ps1 -Target all` và báo cáo kết quả thật.

### Mẫu 2: Sửa lỗi có khoanh vùng (1 agent tự làm, tiết kiệm chi phí)
> Dùng skill `qllh-feature-workflow` phần Quy trình sửa lỗi 8 bước.
> Hiện tượng lỗi: **[Mô tả lỗi / paste ngắn log lỗi]**.
> Hãy tái hiện, đọc toàn bộ hàm liên quan và caller, nêu giả thuyết nguyên nhân gốc rồi sửa 1 chỗ và chạy ngay `tools/qllh-gate.ps1 -Target <be|fe> -Filter <TenTest>`.

### Mẫu 3: Review nhánh thành viên (Tiến / Đạt / Đức Anh) trước khi merge
> Dùng `qllh-quality-gate` để kiểm tra nhánh hiện tại:
> 1. Chạy `tools/qllh-context.ps1` để kiểm tra xem các file thay đổi có vượt ranh giới sở hữu trong `docs/phan-cong-cong-viec.md` không.
> 2. Đối chiếu API với `docs/04-api-contract.md`, kiểm tra `LoiNghiepVu`, N+1 query (BE) và `menu-route-nhat-quan` / `shared/ui` (FE).
> 3. Chạy `tools/qllh-gate.ps1 -Target changed` và tổng hợp thành danh sách: Chặn merge / Nên sửa / Đạt.

---

## 4. Quy tắc vàng để AI đạt hiệu quả cao nhất

1. **Giữ phiên làm việc gọn theo từng task:** Khi chuyển sang module khác, mở cuộc hội thoại mới hoặc dùng `/compact` để tránh context cũ làm AI nhầm lẫn.
2. **Đừng bắt AI tự mò từ đầu:** Luôn trỏ thẳng tên màn hình (`SCR-xx`), endpoint, hoặc chạy `tools/qllh-context.ps1 -Module ...` ở bước đầu.
3. **Không sửa tay vào quy tắc bằng lời nói lặp đi lặp lại:** Mỗi lần bạn phát hiện một lỗi AI hay mắc (ví dụ quy ước ngày tháng, mã lỗi), hãy ghi thêm 1 dòng ngắn vào `backend/AGENTS.md` hoặc `frontend/AGENTS.md`.
