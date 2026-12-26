# 00 — Mục lục tài liệu dự án QLLH

**Hệ thống quản lý lớp học** — Laravel REST API + Angular + MySQL
Phiên bản tài liệu: **v0.7** — cập nhật ngày 2026-12-25

---

## Trạng thái tài liệu

| File | Nội dung | Trạng thái | Nguồn chân lý cho |
|---|---|---|---|
| [01-requirements.md](01-requirements.md) | Yêu cầu chức năng & phi chức năng | ✅ Đã chốt | Phạm vi, FR, BR, NFR, phân quyền |
| [02-use-cases.md](02-use-cases.md) | Use case + tiêu chí chấp nhận | ✅ Đã chốt | Luồng nghiệp vụ, điều kiện biên |
| [03-data-model.md](03-data-model.md) | ERD, bảng, cột, kiểu, index, ràng buộc | ✅ Đã chốt | Schema database, quy tắc xóa mềm |
| [04-api-contract.md](04-api-contract.md) | Quy ước API + danh sách endpoint | ✅ Đã chốt | Hợp đồng FE ↔ BE |
| [openapi.yaml](openapi.yaml) | OpenAPI 3.1 — **108 path / 109 schema / 22 tag** (đo 2026-12-24), đã bổ sung `/api/rbac/*` và `POST /api/exams/auto-schedule` | ✅ Dùng được | Máy đọc hợp đồng API |
| [postman/](postman/) | Collection **25 folder / 280 request** + hướng dẫn test API độc lập (đã bổ sung `auto-schedule PREVIEW` & folder `24 — Phân quyền RBAC`) | ✅ Dùng được | Test backend không cần FE |
| [05-screens.md](05-screens.md) | Danh sách màn hình + điều hướng Angular | ✅ Đã chốt | Cấu trúc frontend |
| [06-test-plan.md](06-test-plan.md) | Ma trận FR/BR → test case | ✅ Đã chốt | Kiểm thử |
| [07-decisions.md](07-decisions.md) | Nhật ký quyết định kiến trúc (ADR) | ✅ Đã chốt | Lý do các lựa chọn |
| [08-roadmap.md](08-roadmap.md) | Kế hoạch triển khai 10 tuần | ✅ Đã chốt | Thứ tự công việc |
| [09-kien-truc-he-thong.md](09-kien-truc-he-thong.md) | Kiến trúc hệ thống **v2.0**: sơ đồ tổng thể (Nginx + PHP-FPM 32 workers + OPcache + Redis/Upstash TLS + MySQL 8.4 + Cloudflare/Render), RBAC + Data Scope, Xếp lịch thi tự động 5.000 SV, Chịu tải ĐKHP Phase 3 — cập nhật 2026-12-18 | ✅ Nguồn chân lý | Bức tranh kỹ thuật để review, bàn giao, viết báo cáo |
| [10-quy-trinh-lam-viec.md](10-quy-trinh-lam-viec.md) | Quy trình vận hành, 6 luật và số đo kinh tế đa agent | ✅ Dùng được | Điều phối công việc, QA |
| [11-dac-ta-phan-quyen-khoa-ky-dashboard.md](11-dac-ta-phan-quyen-khoa-ky-dashboard.md) | Đặc tả phân quyền, khóa kỳ và dashboard | ✅ Dùng được | Phân quyền & dashboard |
| [12-chuc-nang-thong-bao.md](12-chuc-nang-thong-bao.md) | Đặc tả chức năng thông báo trong ứng dụng | ✅ Đã triển khai | Hệ thống thông báo |
| [13-ai-harness-playbook.md](13-ai-harness-playbook.md) | Sổ tay bộ AI Agent Harness, hooks, scripts và prompt mẫu | ✅ Dùng được | Điều phối AI chuyên nghiệp |
| [14-dac-ta-loai-hoc-phan-va-dieu-kien-du-thi.md](14-dac-ta-loai-hoc-phan-va-dieu-kien-du-thi.md) | Phân loại học phần, điểm Đồ án/Thực tập, cảnh báo Cấm thi, điều kiện đăng ký Đồ án tốt nghiệp | ✅ Đã triển khai | Nghiệp vụ điểm & đăng ký |
| [15-ke-hoach-nang-cap-rbac-xep-lich-thi-va-chiu-tai.md](15-ke-hoach-nang-cap-rbac-xep-lich-thi-va-chiu-tai.md) | Kế hoạch & số đo nâng cấp RBAC + Data Scope, Xếp lịch thi tự động 5.000 SV (Bitset + DSATUR), Chịu tải ĐKHP (Phase 3 xong, Phase 4 định hướng) | ✅ Phase 1–3 xong | Kiến trúc nâng cấp & báo cáo kỹ thuật |
| [16-huong-dan-kiem-thu-e2e.md](16-huong-dan-kiem-thu-e2e.md) | Hướng dẫn chạy kiểm thử E2E Playwright trên Docker Staging | ✅ Dùng được | Kiểm thử đầu-cuối UI |
| [17-bo-testcase-phan-quyen-va-nghiep-vu.md](17-bo-testcase-phan-quyen-va-nghiep-vu.md) | Bộ testcase RBAC (`TC-RBAC-01..20`), Xếp lịch thi tự động (`TC-EXAM-01..10`) và UI/UX (`TC-UI-01..05`) | ✅ Cập nhật 2026-12-25 | Nghiệm thu RBAC & báo cáo |
| [phan-cong-cong-viec.md](phan-cong-cong-viec.md) | Phân công nhóm 4 người + quy trình Git | ✅ Dùng được | Ai làm gì, ai sở hữu file nào |

## Bộ tài liệu thiết kế 2.0 (phục vụ viết báo cáo)

| File | Nội dung |
|---|---|
| [tai-lieu-thiet-ke/01_Requirements_Analysis/01_Tong_Quan_He_Thong.md](tai-lieu-thiet-ke/01_Requirements_Analysis/01_Tong_Quan_He_Thong.md) | Tổng quan hệ thống & bài toán |
| [tai-lieu-thiet-ke/01_Requirements_Analysis/02_Phan_Tich_Actor_Role.md](tai-lieu-thiet-ke/01_Requirements_Analysis/02_Phan_Tich_Actor_Role.md) | Phân tích Actor & Vai trò |
| [tai-lieu-thiet-ke/01_Requirements_Analysis/03_Dac_Ta_Yeu_Cau_FR_NFR.md](tai-lieu-thiet-ke/01_Requirements_Analysis/03_Dac_Ta_Yeu_Cau_FR_NFR.md) | Đặc tả FR & NFR |
| [tai-lieu-thiet-ke/01_Requirements_Analysis/06_Dac_Ta_Use_Case.md](tai-lieu-thiet-ke/01_Requirements_Analysis/06_Dac_Ta_Use_Case.md) | Đặc tả Use Case chi tiết |
| [tai-lieu-thiet-ke/02_System_Design/02_Database_Design_Dictionary.md](tai-lieu-thiet-ke/02_System_Design/02_Database_Design_Dictionary.md) | Từ điển dữ liệu CSDL |
| [tai-lieu-thiet-ke/02_System_Design/04_API_Specification.md](tai-lieu-thiet-ke/02_System_Design/04_API_Specification.md) | Đặc tả REST API (bảng báo cáo) |
| [tai-lieu-thiet-ke/02_System_Design/05_Role_Permission_Matrix.md](tai-lieu-thiet-ke/02_System_Design/05_Role_Permission_Matrix.md) | Ma trận phân quyền RBAC v2.2 & sơ đồ thu hồi phiên |
| [tai-lieu-thiet-ke/02_System_Design/06_Backend_Frontend_Design.md](tai-lieu-thiet-ke/02_System_Design/06_Backend_Frontend_Design.md) | Thiết kế kiến trúc BE/FE & luồng request |

> **Lưu ý dọn tài liệu (2026-12-18):** Đã gỡ bỏ các bản nháp/mockup HTML cũ (`docs/design/*.html`, `tong-quan-kien-truc.html`, `lich-hoc-backend.md`, `archive/Functional_Requirements_Class_Management_v0.2.docx`). Nguồn chân lý về kiến trúc hợp nhất nằm tại [09-kien-truc-he-thong.md](09-kien-truc-he-thong.md).

---

## Thứ tự đọc đề xuất

1. **Mới vào dự án:** 01 → 03 → 04 → 08.
2. **Code backend:** 03 → 04 → 02 → 06.
3. **Code frontend:** 05 → 04 → 02.
4. **Review/tranh luận:** 07 (ghi lại lý do, tránh mở lại quyết định cũ).

---

## Quy ước chung của bộ tài liệu

- **Ngôn ngữ:** nội dung tiếng Việt; tên bảng, cột, endpoint, field JSON **tiếng Việt không dấu** (xem ADR-002).
- **Mã tham chiếu:** `FR-xx.yy` (chức năng), `BR-xx` (quy tắc nghiệp vụ), `NFR-xx` (phi chức năng), `UC-xx` (use case), `SCR-xx` (màn hình), `ADR-xx` (quyết định).
- **Ưu tiên:** MoSCoW — Must / Should / Could.
- **Đánh dấu thay đổi:** `🆕` mới, `✏️` sửa, `❌` bỏ.
- Khi tài liệu và code lệch nhau, **tài liệu là nguồn chân lý**; ngược lại nếu tài liệu sai thì sửa tài liệu trong cùng commit với code.

---

## Tóm tắt 8 lỗi nghiệp vụ đã sửa so với v0.2

| # | Lỗi | Sửa ở |
|---|---|---|
| 1 | Đăng ký trước khi có buổi học → không kiểm tra được trùng lịch | FR-09.05, FR-10.04, roadmap đảo thứ tự |
| 2 | Ba luật xóa khóa lẫn nhau, học kỳ không bao giờ xóa được | FR-06.04, BR-16 |
| 3 | Chốt điểm lưu sai cấp (theo dòng điểm thay vì theo lớp) | FR-12.04, bảng `lop_hoc_phan` |
| 4 | Điểm danh thiếu mốc thời gian hủy đăng ký | FR-11.01, `dang_ky_hoc_phan.huy_luc` |
| 5 | Hủy lớp học phần không có hệ quả | FR-08.04 |
| 6 | Đăng ký lại sau hủy chưa có luật | FR-09.03, BR-20 |
| 7 | Đổi học kỳ/môn của lớp học phần không bị kiểm tra | FR-08.03 |
| 8 | BR-16 định nghĩa lệch bảng 6.1 | BR-16 |

## Bổ sung ở v0.3.1 (2026-10-21)

| Thay đổi | Nơi áp dụng |
|---|---|
| 🆕 Điểm chữ A/B+/B/C+/C/D+/D/F, điểm hệ 4 và xếp loại cấu hình được | FR-12.03, FR-12.05, FR-12.07; `diem.diem_chu`, `diem.diem_he_4`, `diem.xep_loai`; ADR-013 |
| 🆕 ADMIN xem giao diện theo vai trò không cần đăng xuất | FR-01.09, mục 4.1; SCR-52/53; ADR-014 |
| 🆕 Luồng chuẩn bị học kỳ trước đợt đăng ký | UC-04B, TC-04B |

Chi tiết đầy đủ ở [01-requirements.md](01-requirements.md) mục "Thay đổi so với v0.2".

## Bổ sung ở v0.4 (2026-10-24)

Rà soát nghiệp vụ toàn bộ tài liệu, sửa mâu thuẫn nội bộ và bổ sung 7 quy tắc.

| # | Thay đổi | Nơi áp dụng |
|---|---|---|
| 1 | `lop_hanh_chinh.khoa` → `khoa_hoc` (khóa ≠ khoa); thêm `nganh`, `nam_nhap_hoc` | ADR-016, `03` §3.4, `01` FR-03.01 |
| 2 | Học kỳ có `nam_hoc` + `ky_thu` | ADR-016, `03` §3.6 |
| 3 | 🆕 Ràng buộc năm thứ khi đăng ký (`lop_hoc_phan.nam_thu`) | BR-23, FR-08.01, FR-09.02/05 |
| 4 | 🆕 Vòng đời học kỳ chỉ tiến, một kỳ ONGOING | BR-24, FR-06.03, ADR-017 |
| 5 | 🆕 Chặn chồng lấn thời gian (kỳ, đợt, buổi học) | BR-25, FR-06.01, FR-10.01/02 |
| 6 | 🆕 "Trong đợt đăng ký" tính theo học kỳ chứa lớp | BR-26, FR-09.02 |
| 7 | 🆕 Đăng ký lại: chặn khi có điểm, chuyên cần tính từ `dang_ky_luc` | BR-27, FR-11.05 |
| 8 | 🆕 Học lại: GPA một lần/môn, điểm cao nhất; thêm CPA | BR-28, FR-12.08, ADR-018 |
| 9 | 🆕 Chặn hủy lớp đã chốt điểm | BR-29, FR-08.04 |
| 10 | 🆕 Đăng ký hàng loạt theo lớp hành chính | FR-09.07, `POST /api/enrollments/bulk` |
| 11 | Sửa: đổi môn lớp chặn khi có đăng ký (đối xứng đổi học kỳ) | FR-08.03 |
| 12 | Sửa: BR-14 có ngoại lệ ADMIN sửa điểm danh kỳ CLOSED | BR-14, FR-11.03 |
| 13 | Sửa: mục 10 bỏ "quy đổi điểm chữ/hệ 4", thêm §10.1 giới hạn đã biết | `01` §10 |
| 14 | Sửa: `vai_tro` IN HOA trong data model (ADR-015); ERD thêm `diem_chu`, `diem_he_4` | `03` §1, §3.1 |
| 15 | 🆕 Ảnh đại diện trên Cloudinary, một cột `users.avatar_url` cho cả 3 vai trò | FR-01.10/01.11, ADR-019, `03` §3.1 |
| 16 | 🆕 Khóa / kích hoạt **hàng loạt**, kèm thu hồi token khi khóa | FR-01.12, FR-02.05b, FR-04.04b, FR-05.04, FR-07.04, BR-30 |
| 17 | 🆕 Xóa **hàng loạt** cho sinh viên, giảng viên, môn, phòng | FR-02.07, FR-04.06, BR-31, `04` §1.6b |

**Vì sao:** rà soát 2026-10-24 phát hiện tài liệu tự mâu thuẫn (mục 10 loại trừ quy đổi điểm chữ trong khi FR-12.03 bắt buộc có), schema lệch ADR-015, và có 6 lỗ hổng nghiệp vụ chưa định nghĩa. Gốc của câu hỏi "học kỳ có phụ thuộc khóa sinh viên không" là tên cột `khoa` nhập nhằng — đã tách rõ ở ADR-016.

## Cập nhật triển khai và phân công (2026-10-26)

- Phân công màn hình đã thống nhất: Đức Anh phụ trách đào tạo SCR-10–24; Đạt phụ trách học vụ SCR-25–43 và dashboard/quản trị SCR-03–05, SCR-47–51; PM phụ trách xác thực, màn toàn cục và thùng rác. Chi tiết tại [phan-cong-cong-viec.md](phan-cong-cong-viec.md).
- Backend hiện có **156 route** (`php artisan route:list`, 2026-12-13) — trong đó **151 route `/api`**. OpenAPI đã phủ **103 path / 151 operation**, đối chiếu `route:list`: **0 route `/api` thiếu**. Chi tiết từng nhóm: [04-api-contract.md](04-api-contract.md) §18; phân tích đầy đủ: [09-kien-truc-he-thong.md](09-kien-truc-he-thong.md).
- Postman collection: chạy Newman **268 request / 475 assertion / 512 test-script — 0 fail** (2026-12-13). Collection tự lưu token, khôi phục mật khẩu demo và dùng fixture duy nhất nên chạy lại được nhiều lần. Rate limit: API chung 120 request/phút; đăng nhập 5/phút production, 60/phút môi trường khác. Hướng dẫn: [postman/HUONG-DAN-TEST.md](postman/HUONG-DAN-TEST.md).
- Nhánh `pm-menu-cau-hinh`: FE đã xong SCR-47 (quản lý menu) và SCR-48 (sửa menu; thêm menu bằng form tại chỗ ở `/menu`). Đường dẫn không khớp route nay tách hai kết cục — URL có trong menu ra trang "chưa làm" trong layout, URL không ai khai ra 404 đứng riêng ngoài layout (xem [05-screens.md](05-screens.md) §2).

## Cập nhật v0.5 (2026-11-26)

- **Đăng nhập một cổng chung (`/dang-nhap`):** Bỏ 3 trang chọn vai trò riêng (`/dang-nhap/admin`, `/dang-nhap/giang-vien`, `/dang-nhap/sinh-vien`); hợp nhất thành một form nhận Email hoặc Mã sinh viên, tự điều hướng vào dashboard theo `vai_tro` từ backend (giữ redirect tương thích ngược từ các URL cũ).
- **Nhận diện thương hiệu & UI/UX:** Thiết kế logo SVG độc bản `app-brand-logo` + `favicon.svg`; đồng bộ nút thao tác (`Sửa`/`Ẩn`/`Xóa`), toast góc trên bên phải (`AppToastService`), bộ lọc realtime và hiệu ứng drawer ở Lịch thi.
- **CTĐT 8 kỳ & khóa học kỳ đóng:** Chuẩn hóa CTĐT 4 năm thành 8 học kỳ (Kỳ 8 gồm `Thực tập tốt nghiệp` và `Đồ án tốt nghiệp`), xử lý riêng luồng đăng ký cho sinh viên khóa cuối vượt 8 kỳ (hoàn thành vs trả nợ môn), và khóa toàn bộ thao tác ghi khi học kỳ `CLOSED`.
