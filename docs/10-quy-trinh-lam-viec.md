# Quy trình làm việc — QLLH

Cách vận hành để lần sau không lặp lại sai lầm. Đọc cùng `CLAUDE.md`.

---

## 1. Vòng đời một yêu cầu

```
Tiếp nhận → Đo → Chốt → Đặc tả → Code → Cổng → Kiểm chứng → Báo cáo
```

| Bước | Việc | Không được bỏ qua vì |
|---|---|---|
| **Tiếp nhận** | Ghi lại yêu cầu bằng chữ, kể cả chi tiết nhỏ người dùng nêu ngắn | Chi tiết nhỏ ("học kỳ phải chọn trước") thường là thay đổi kiến trúc |
| **Đo** | Đọc code thật, đếm số thật. Không suy từ tên file | Đã nhiều lần kết luận sai vì đoán |
| **Chốt** | Đưa 2–3 phương án + trade-off. **Người dùng quyết** | Quyết định thẩm mỹ/nghiệp vụ thuộc về người dùng |
| **Đặc tả** | Ghi vào `docs/` trước khi code | Code trước rồi viết tài liệu sau = tài liệu trôi |
| **Code** | Bám đặc tả. Không mở rộng phạm vi | Phạm vi nở ra là nguyên nhân trễ |
| **Cổng** | test + lint + build đều xanh | "Chắc là chạy được" không phải bằng chứng |
| **Kiểm chứng** | Mở trình duyệt thật / đọc output thật | Test xanh không có nghĩa là giao diện đúng |
| **Báo cáo** | Số đo trước/sau, file đã sửa, việc còn lại | Người dùng cần biết chính xác đang ở đâu |

---

## 2. Sáu luật rút ra từ lỗi đã mắc

### Luật 1 — Xong việc chính trước, việc phụ sau
Người dùng nêu lỗi phụ trong lúc việc chính chưa xong: **ghi lại rồi tiếp tục việc
chính**. Không nhảy sang việc phụ. Đã sai: đang làm dashboard, thấy lỗi 403 lại đi
điều tra, khiến dashboard dở dang.

### Luật 2 — Đo trước khi tuyên bố
Không bao giờ nói "nhanh hơn", "đã sửa", "đã pass" mà không có output dẫn chứng.
Số phải từ lệnh chạy thật, ghi kèm lệnh đó.

### Luật 3 — Sửa một lỗi, chạy lại cổng ngay
Sửa xong phải chạy test liên quan **ngay trong cùng lượt**. Đã sai: sửa 4 chỗ liên
tiếp rồi mới chạy test, không biết chỗ nào gây lỗi mới.

### Luật 4 — Chữa một lỗi không được tạo lỗi mới
Trước khi sửa, đọc **toàn bộ** hàm chứ không chỉ dòng lỗi. Đã sai: sửa `gpaCuaToi`
làm số truy vấn tăng từ 18 → 21 → 24 vì không thấy hàm được gọi hai lần.

**Dấu hiệu đang chữa cháy:** sửa xong số liệu *tệ hơn*. Dừng lại, đọc lại toàn bộ
luồng, viết lại gọn.

### Luật 5 — Không dùng thứ không có
Trước khi viết `skill`, `MCP`, `search-docs` — kiểm nó tồn tại. Đã sai: dặn agent
"nạp skill X" trong khi máy không có MCP đó.

### Luật 6 — Báo cáo đúng sự thật về trạng thái
Agent/tiến trình chết giữa chừng thì nói rõ "dở dang tới đâu", không nói "xong".
File có thể đã ghi một nửa.

---

## 3. Quy trình sửa lỗi (dùng khi có lỗi cụ thể)

```
1. Tái hiện  — chạy được lỗi, hoặc chỉ ra file:line gây lỗi
2. Khoanh vùng — hàm nào, dữ liệu nào
3. Đọc TOÀN BỘ hàm + người gọi nó
4. Nêu giả thuyết + cách kiểm
5. Sửa một chỗ
6. Chạy test liên quan NGAY
7. Chạy toàn bộ cổng
8. Ghi lại nguyên nhân gốc vào báo cáo
```

**Không** sửa nhiều chỗ cùng lúc. **Không** sửa test để test xanh.

---

## 4. Khi nào giao agent, khi nào tự làm

| Tự làm | Giao agent |
|---|---|
| Sửa 1 file, lỗi đã khoanh vùng | Việc chạm ≥ 3 file |
| Sửa test | Viết module mới từ đặc tả |
| Đọc/đo để trả lời câu hỏi | Rà soát toàn repo, viết tài liệu dài |
| Sửa cấu hình | Code song song BE + FE |

**Brief cho agent phải có:** đường dẫn tuyệt đối tới file skill cần đọc, phạm vi
được sửa, việc bị cấm, định nghĩa "xong", và định dạng báo cáo.

**Kiểm agent:** yêu cầu nó trích một câu nó đã đọc từ file — đó là bằng chứng duy
nhất đáng tin rằng nó thật sự nạp skill.

---

## 4b. Kinh tế đa agent — số đo 2026-11-09

Đo trên 14 session của chính repo này (13.780 lượt gọi API, 2026-10-20 → 11-09), tách
riêng transcript từng agent con. Quy đổi chi phí theo trọng số `input=1, cacheRead=0,1, output=5`.

| | Đơn agent (11 session) | Đa agent (2 session) |
|---|---|---|
| Giờ hoạt động thật | 21,87 | 17,88 |
| Chi phí / giờ | 8,9M | 11,2M (+26%) |
| Output / giờ | 235k token | 404k token (+72%) |
| Chi phí / 1M output | 38,0M | 27,8M (−27%) |
| Chi phí / lần sửa file | 197k | 283k (+44%) |
| Context đẩy khỏi agent chính | 0% | 66% |

**Kết luận: đa agent thắng ở thông lượng, thua ở việc nhỏ.**

### Luật rút ra

1. **Việc dưới 3 file thì một agent tự làm.** Đa agent đắt hơn 44% tính trên mỗi lần
   sửa file. Chỉ đáng khi có ≥ 2 nhánh việc chạy được song song.

2. **BE + FE phải chạy song song, không tuần tự.** Đây là nguồn lợi duy nhất đo được:
   session chạy song song đạt 719k output/giờ, session chia 4 vai nhưng tuần tự chỉ
   188k/giờ — ngang agent đơn, mà vẫn tốn +26% tiền.

3. **Điều phối viên tiêu 52% tổng chi phí.** Không tự Read/Grep file lớn, không tự chạy
   test rồi đọc log dài. Giao verifier, nhận về `pass/fail + 3 dòng`. Handoff ngắn đã
   dùng 9 lần — tăng nữa.

4. **Cấm `general-purpose`.** Đo được: 7,7M/lần, 318 lượt gọi, 140k output — đắt gần gấp
   đôi `qllh-backend` mà ra ít output hơn. Dùng đúng vai `qllh-*`; không có vai phù hợp
   thì tự làm.

5. **Analyst chỉ khi chưa có đặc tả.** 12,0M/lần chạy là vai đắt nhất. Việc đã có spec mà
   vẫn gọi analyst là chi phí thuần. Chỉ báo việc dễ, không cần đọc cả repo.

6. **Brief cho agent con phải là đặc tả, không phải câu hỏi mở.** Agent con đắt ở vòng
   lặp tự đọc file để tự hiểu (analyst: 71M cacheRead cho 463 lượt gọi). Đưa sẵn
   `file:line` + shape mong muốn để nó không phải dò lại.

7. **Không giao nổi hai agent cùng sửa một file.** Kinh tế ở trên đo được nhờ song song;
   tranh chấp file làm mất phần lợi đó và tạo việc sửa chéo.

### Giới hạn của số đo

n = 2 cho nhóm đa agent, và hai nhóm làm việc khác độ lớn. Đây là chỉ dấu, không phải
kết luận thống kê. Muốn chắc phải A/B cùng một task, cùng spec.

---

## 5. Cổng chất lượng (chạy trước mọi báo cáo "xong")

```powershell
cd backend;  php artisan test; vendor/bin/pint --test
cd frontend; npx ng build; npx ng test --watch=false
```

Đo hiệu năng: `powershell -File tools/do-tong-the.ps1 -CoDb -SoVoiLanTruoc`

---

## 6. Ghi nhớ

| Loại | Nơi lưu | Ví dụ |
|---|---|---|
| Quy tắc vận hành | `CLAUDE.md` | Không commit hộ, phải hỏi trước khi migration |
| Quy trình | `docs/10-quy-trinh-lam-viec.md` (file này) | 6 luật, vòng đời yêu cầu |
| Bản đồ repo | `Map.md` | File nào ở đâu, ai sở hữu |
| Bài học kỹ thuật | Memory + comment trong code | Bẫy backtick trong template, effect tự huỷ animation |
| Trạng thái hiện tại | `docs/08-roadmap.md` | Còn gì chưa làm |
