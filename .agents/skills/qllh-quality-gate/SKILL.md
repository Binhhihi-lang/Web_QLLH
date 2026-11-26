---
name: qllh-quality-gate
description: >-
  Sử dụng bộ script tự động hóa trong tools/ để nạp ngữ cảnh module, kiểm tra ranh giới sở hữu
  và chạy cổng chất lượng (Pint, PHPUnit, Angular Build, Vitest) trước khi bàn giao.
---

# Cổng Chất lượng & Ngữ cảnh QLLH

## 1. Kiểm tra ngữ cảnh & Ranh giới sở hữu trước khi làm

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-context.ps1 -Module all
```

Thay `-Module` bằng phân hệ cần làm: `dao-tao`, `hoc-vu`, `he-thong`, `lich-hoc`, `dang-ky`, `diem`, `thong-bao`, hoặc `all`.
Script trả về:
- Nhánh Git hiện tại và các file đang thay đổi.
- Cảnh báo nếu thay đổi chạm nhiều vùng sở hữu (PM / Đức Anh / Đạt / Tiến).
- Danh sách tài liệu, routes, controllers, services và tests liên quan để đọc đúng chỗ, tránh nạp thừa context.

## 2. Chạy Cổng Chất lượng (Quality Gate)

### Tự động theo file vừa sửa (khuyên dùng sau khi code xong):
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target changed
```

### Chạy cổng mục tiêu khi đang sửa một lỗi cụ thể (Luật 3):
```powershell
# Chạy Pint + 1 file/class test Backend
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target be -Filter ThongBaoTest

# Chạy Angular Build + test Frontend (auto fallback sang development nếu sandbox offline)
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target fe

# Ép chế độ build FE cụ thể: -FeConfig production | development | auto
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target fe -FeConfig development -SkipTests

# Chỉ kiểm tra biên dịch & format nhanh (bỏ qua unit test)
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target changed -SkipTests
```

### Chạy toàn bộ hệ thống trước khi chốt merge:
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target all
```

## 3. Quy tắc đọc kết quả

- Chỉ tuyên bố "pass" hoặc "build sạch" khi bảng tổng kết in `[PASS]` kèm số liệu thật từ lần chạy sau cùng.
- Nếu có bước `[FAIL]`, sửa lỗi được trích xuất trước khi chạy lại; không lặp lại cổng khi chưa có chỉnh sửa mới.
