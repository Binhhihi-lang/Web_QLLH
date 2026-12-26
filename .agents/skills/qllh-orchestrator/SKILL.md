---
name: qllh-orchestrator
description: >-
  Điều phối công việc AI trên dự án QLLH theo số đo kinh tế đa agent (docs/10-quy-trinh-lam-viec.md).
  Sử dụng khi bắt đầu một task mới để quyết định nên tự làm hay chia subagent song song BE/FE,
  cách đóng gói brief đặc tả và ủy quyền chạy cổng kiểm tra.
---

# Điều phối Agent QLLH (Orchestrator)

Kỹ năng này tối ưu hóa tốc độ và chi phí token dựa trên số đo thực nghiệm tại `docs/10-quy-trinh-lam-viec.md` (§4 & §4b).

## 1. Ma trận quyết định: Tự làm vs Giao Subagent

| Loại công việc | Chiến lược | Lý do |
|---|---|---|
| Sửa 1–2 file (hoặc 2–4 file nhỏ cùng 1 phía BE/FE), lỗi đã khoanh vùng, sửa config, đọc/đo nhanh | **Agent chính tự làm** | Gom 1 lần `agy-fast` `apply_edits` nhanh và rẻ hơn ~44% so với tách subagent |
| Tính năng mới full-stack hoặc chạm `>= 3 file` tách biệt được (BE + FE độc lập) | **Chia Subagent song song (BE + FE)** | Song song BE + FE giúp tăng thông lượng mạnh và cô lập context |
| Chia nhỏ công việc nhưng chạy tuần tự từng bước | **Tránh** | Tốn chi phí điều phối nhưng tốc độ chỉ ngang đơn agent |
| Rà soát / Audit toàn repo hoặc kiểm thử đối chiếu | **Giao Subagent read-only / Verifier** | Đẩy context đọc log/file lớn ra khỏi agent chính |

## 2. Năm nguyên tắc điều phối bắt buộc

1. **Không gọi subagent chung chung khi chưa có spec:** Mọi subagent code chỉ nên nhận **đặc tả đóng gói sẵn**, không giao câu hỏi mở khiến subagent tự đi đọc hàng chục file để đoán yêu cầu.
2. **Không bao giờ giao 2 agent cùng sửa 1 file:** Tách ranh giới file ngay từ đầu dựa trên bảng sở hữu (`backend/`, `features/dao-tao/`, `features/hoc-vu/`, `shared/`).
3. **Không dùng agent phân tích (analyst) khi đã có đặc tả:** Nếu `docs/04-api-contract.md` hoặc `docs/05-screens.md` đã ghi rõ, trích thẳng phần liên quan vào brief.
4. **Điều phối viên giữ context sạch:** Không đọc toàn bộ log test/build dài vào cuộc hội thoại chính. Dùng `tools/qllh-gate.ps1` để nhận bản tóm tắt `PASS/FAIL + dòng lỗi`.
5. **Kiểm chứng việc đọc tài liệu:** Trong brief cho subagent, yêu cầu trích lại 1 quy tắc hoặc chữ ký API từ file được chỉ định để chứng minh đã đọc thật.

## 3. Mẫu Brief chuẩn cho Subagent

Khi dùng `invoke_subagent`, truyền đủ 6 mục sau:

```text
MỤC TIÊU: [Mô tả 1-2 câu kết quả cần đạt]
NGỮ CẢNH & SPEC BẮT BUỘC ĐỌC:
- [Đường dẫn tuyệt đối tới mục liên quan trong docs/04, docs/05 hoặc file mẫu]
- [Đọc backend/AGENTS.md hoặc frontend/AGENTS.md]
PHẠM VI FILE ĐƯỢC SỬA:
- [Liệt kê chính xác các thư mục/file được phép tạo hoặc sửa]
RANH GIỚI CẤM ĐỤNG:
- Không sửa file ngoài phạm vi trên; không sửa .vscode/settings.json; không tự git commit/push khi chưa được yêu cầu (nếu được yêu cầu, dùng cấu hình Git của máy thành viên, không gắn AI).
TIÊU CHÍ NGHIỆM THU:
- [Lệnh test/build cụ thể hoặc tools/qllh-gate.ps1 -Target <be|fe> -Filter <...>]
QUY ƯỚC CÔNG CỤ & CHỐNG SHORTCUT:
- Ưu tiên `read_file` song song, `agy-fast` (`batch_search`/`apply_edits`/`run_checks`), và `codebase-memory` (`search_graph`/`detect_changes`). (Nếu chạy dạng `/swarm`, dùng CLI `node "C:\Users\Admin\.gemini\config\plugins\agy-fast\dist\mcp-server.mjs" --cli ...`).
- Rà component/service dùng chung trước khi tạo mới; không bypass tầng; không sửa/xóa test để lách.
ĐỊNH DẠNG BÁO CÁO TRẢ VỀ:
- Trích 1 quy tắc đã đọc từ AGENTS.md/spec + danh sách file đã sửa + kết quả lệnh gate thật + ghi chú cần đưa vào `HANDOFF.md`.
```
