# 01 — TỔNG QUAN HỆ THỐNG QUẢN LÝ LỚP HỌC (QLLH)

**Dự án:** Hệ thống Quản lý Lớp học Đại học (QLLH)  
**Phiên bản tài liệu:** 2.2 (Cập nhật đồng bộ v2.2: RBAC Single Source of Truth + Thu hồi token · Xếp lịch thi 5.000 SV · Redis & Chịu tải ĐKHP · Nhật ký nghiệp vụ — 2026-12-25)  
**Nhánh làm việc:** `chore/don-dep-truoc-production` (từ `develop`)  
**Kiến trúc công nghệ:** Laravel 13 (REST API) · PHP 8.4 (Nginx + PHP-FPM 32 workers + OPcache) · Redis 7 / Upstash TLS · MySQL 8.4 · Angular 22 (Standalone + Signals) · Angular Material 22 · TailwindCSS 3

---

## 1. Bối cảnh và Bài toán

Trong quy trình đào tạo tín chỉ tại bậc đại học, công tác tổ chức giảng dạy đòi hỏi sự phối hợp chặt chẽ giữa ba nhóm đối tượng: **Phòng Đào tạo / Quản trị viên (ADMIN)**, **Giảng viên (GIANG_VIEN)** và **Sinh viên (SINH_VIEN)**. Nếu vận hành thủ công bằng bảng tính rời rạc sẽ dễ phát sinh các vấn đề:

- Xung đột lịch phòng học, lịch giảng viên hoặc trùng giờ thi.
- Khó kiểm soát sĩ số tối đa lớp học phần, điều kiện học lại/học cải thiện và hạn đăng ký học phần theo học kỳ.
- Điểm danh giấy khó tổng hợp tỷ lệ chuyên cần theo thời gian thực và khó kiểm soát thời hạn chỉnh sửa điểm danh (quy định 7 ngày).
- Sai lệch quy đổi điểm chữ / hệ 4 / xếp loại khi quy chế thay đổi theo từng học kỳ.
- Thiếu dấu vết kiểm toán (audit log) khi nhập điểm, chốt điểm và mở khóa điểm.

Hệ thống **QLLH** được xây dựng để số hóa toàn bộ vòng đời lớp học phần: từ quản lý danh mục đào tạo (Khoa, Ngành, Môn học, Chương trình đào tạo theo tín chỉ tối thiểu, Lớp hành chính, Học kỳ, Phòng học, Khung tiết), phân loại học phần (lý thuyết / thực hành / đồ án / thực tập), mở lớp học phần tự động theo chương trình hoặc thủ công, lập lịch học/lịch thi, đăng ký học phần có kiểm tra điều kiện học lại/cải thiện/đồ án tốt nghiệp, điểm danh trong hạn quy định, nhập/chốt/mở khóa điểm, cảnh báo cấm thi theo tỷ lệ vắng, đến thống kê Dashboard theo vai trò và thông báo trong ứng dụng (lưu DB, polling định kỳ).

---

## 2. Mục tiêu hệ thống

1. **Chuẩn hóa dữ liệu đào tạo:** Thống nhất cây danh mục `Khoa → Ngành → Chương trình đào tạo → Môn học` và `Khoa → Ngành → Lớp hành chính → Sinh viên / Giảng viên`; đảm bảo tên môn học và mã môn học duy nhất không trùng lặp mập mờ (ví dụ tách rõ *Vật lý 1* và *Vật lý 2*).
2. **Xác thực một cổng thống nhất & Phân quyền RBAC chuẩn hóa:** Hợp nhất đăng nhập tại `/dang-nhap` (nhận Email hoặc Mã sinh viên, tự điều hướng theo vai trò; giữ redirect tương thích ngược từ các URL cũ); phân quyền RBAC 4 bảng (`roles`, `permissions`, `role_permission`, `user_role`) gồm **6 vai trò** (`ADMIN`, `PHONG_DAO_TAO`, `PHONG_KHAO_THI`, `TRUONG_KHOA`, `GIANG_VIEN`, `SINH_VIEN`) kèm **Data Scope theo Khoa**, directive `*appCoQuyen` và màn quản trị `/phan-quyen`.
3. **Tự động hóa vận hành học vụ & Xếp lịch thi 5.000 SV:** Hỗ trợ mở lớp học phần hàng loạt theo CTĐT; tích hợp thuật toán **xếp lịch thi tự động (`Bitset + DSATUR + Best-Fit Decreasing`)** cho quy mô 5.000 sinh viên với luồng `PREVIEW` → `APPLY`, đảm bảo **0 sinh viên trùng giờ thi**, **0 phòng trùng ca** và thời gian chạy `< 100 ms`.
4. **Kiểm soát chặt chẽ nghiệp vụ điểm danh, điểm & Chịu tải ĐKHP:**
   - Tối ưu chịu tải Đăng ký học phần (Phase 3): **Nginx + PHP-FPM 32 workers + OPcache**, **Redis Cache** (`X-Cache: HIT/MISS`, tự fallback về DB khi lỗi kết nối) và cột `lop_hoc_phan.si_so_hien_tai` dùng **Atomic Conditional Update** chống vượt sĩ số không gây tắc khóa.
   - Phân loại học phần (`LY_THUYET`, `THUC_HANH`, `DO_AN`, `THUC_TAP`); Đồ án/Thực tập chỉ nhập điểm tổng kết, Thực tập không có lịch học/phòng học.
   - Tự động tính điểm tổng kết, điểm chữ, điểm hệ 4, xếp loại và kết quả Đạt/Không đạt theo cấu hình riêng của từng học kỳ (`quy_doi_diem`).
   - Giới hạn cửa sổ chỉnh sửa điểm danh cho Giảng viên trong `N` ngày (mặc định 7 ngày kể từ ngày học), vẫn cho phép Admin can thiệp khi học kỳ chưa đóng.
   - Cảnh báo cấm thi theo tỷ lệ vắng không phép (ngưỡng `diem.ty_le_vang_cam_thi`, mặc định 20%) nhưng không khóa việc nhập điểm.
   - Cơ chế chốt điểm khóa chỉnh sửa của giảng viên và cho phép Admin mở khóa điểm kèm lý do bắt buộc (lưu vết vào `nhat_ky`) khi học kỳ chưa đóng (`CLOSED`).
5. **Trải nghiệm người dùng hiện đại & minh bạch:** Giao diện SPA responsive trên máy tính và di động, tích hợp tìm kiếm kết hợp dropdown cho bộ lọc lớn, phân trang thông báo, khôi phục dữ liệu xóa mềm trong Thùng rác, Dashboard riêng biệt cho từng vai trò và thông báo cập nhật định kỳ 30 giây (dừng khi tab ẩn, toast khi số chưa đọc tăng).

---

## 3. Phạm vi hệ thống

### 3.1. Trong phạm vi (In Scope)

| Phân hệ | Chức năng chính |
|---|---|
| **1. Xác thực & Hồ sơ** | Cổng đăng nhập hợp nhất `/dang-nhap` (Email hoặc Mã SV, rate limit 2 lớp), đổi mật khẩu (bắt buộc lần đầu), popup xác nhận đăng xuất, quản lý hồ sơ cá nhân & ảnh đại diện (Cloudinary) |
| **2. Dashboard theo vai trò** | Dashboard Admin (lấp đầy lớp, đăng ký gần đây), Dashboard Giảng viên (lớp phụ trách, buổi sắp tới, việc cần làm), Dashboard Sinh viên (TKB tuần, GPA/CPA, chuyên cần) |
| **3. Danh mục Đào tạo** | Quản lý Khoa, Ngành, Sinh viên, Giảng viên, Lớp hành chính, Môn học (duy nhất cả `ma_mon` và `ten_mon`; phân loại học phần `loai_hoc_phan`, số tiết lý thuyết/thực hành), Chương trình đào tạo 8 kỳ theo tín chỉ tối thiểu, Học kỳ (vòng đời 1 chiều `UPCOMING → ONGOING → CLOSED`), Phòng học |
| **4. Lớp học phần & Lịch** | CRUD Lớp học phần, gán/gỡ giảng viên, mở lớp theo CTĐT, xếp lịch học định kỳ/đơn lẻ theo Khung tiết 1–15, dạy bù, hủy/mở lại buổi học, chống trùng lịch phòng & giảng viên; **Xếp lịch thi thủ công & tự động 5.000 SV (`PREVIEW` → `APPLY`)**; môn `THUC_TAP` không xếp lịch/phòng |
| **5. Đăng ký học phần** | Sinh viên tự đăng ký / hủy học phần trong đợt mở (tối ưu chịu tải bằng Redis Cache + Atomic Conditional Update `si_so_hien_tai`); Admin/Phòng ĐT đăng ký hộ / hủy hộ; kiểm tra trùng lịch, sĩ số, đã đạt môn, đang học cùng môn ở kỳ khác (`SUBJECT_IN_PROGRESS`), điều kiện Đồ án tốt nghiệp (`UNRESOLVED_DEBT_FOR_THESIS`) và hoàn thành CTĐT |
| **6. Điểm danh & Điểm** | Điểm danh theo buổi (có kiểm tra cửa sổ `so_ngay_sua_diem_danh` = 7 ngày đối với Giảng viên), thống kê chuyên cần sinh viên, nhập điểm thành phần (Đồ án/Thực tập chỉ nhập điểm tổng kết), tự động quy đổi theo học kỳ, cảnh báo cấm thi, chốt điểm, Admin/Khảo thí mở khóa điểm kèm lý do, lịch sử sửa điểm |
| **7. Hệ thống & Phân quyền** | **Quản lý Vai trò & Phân quyền RBAC (`/phan-quyen`) + Data Scope theo Khoa (`user_role` Single Source of Truth, thu hồi Sanctum token tức thì khi đổi vai trò/quyền, `catalog.manage` gồm Giảng viên)**, Quản lý Tài khoản (`users`), Menu động, Cấu hình quy đổi mặc định & theo học kỳ, Thùng rác & khôi phục xóa mềm (`soft deletes`), Nhật ký kiểm toán (`nhat_ky` hiển thị tên đối tượng nghiệp vụ `doi_tuong_ten` & bảng so sánh 3 cột tiếng Việt thay JSON thô), Thông báo trong ứng dụng có phân trang và polling 30 giây |

### 3.2. Ngoài phạm vi (Out of Scope)

- Thu học phí, thanh toán trực tuyến và đối soát công nợ tài chính.
- Đánh giá giảng viên cuối kỳ, khảo sát chất lượng đào tạo.
- Cổng đăng ký tự do bên ngoài (tài khoản được cấp phát tập trung bởi Admin) hoặc khôi phục mật khẩu qua email OTP tự động (Admin thực hiện reset).
- Xét tốt nghiệp tự động và in phôi bằng cấp.

---

## 4. Tổng quan Kiến trúc Công nghệ

| Thành phần | Công nghệ / Giải pháp | Vai trò |
|---|---|---|
| **Frontend SPA** | Angular 22 (`standalone: true`, Signals), Angular Material 22, TailwindCSS 3, Vitest | Giao diện người dùng, Guard phân quyền tuyến + directive `*appCoQuyen`, triển khai Cloudflare Workers (Prod) / Nginx (Staging) |
| **Backend API & Runtime** | Laravel 13 (PHP 8.4), **Nginx + PHP-FPM 32 workers + OPcache**, Laravel Sanctum (Bearer Token 7 ngày), Rate Limit 2 lớp | REST API chuẩn hóa envelope JSON, RBAC Middleware `CheckQuyen` + Policy Data Scope + Service Transaction |
| **Bộ nhớ đệm (Cache)** | **Redis 7 (Staging) / Upstash Redis TLS (Prod)** qua `phpredis` | Cache danh sách lớp mở (`X-Cache: HIT/MISS`, 8s), metadata buổi học/CTĐT (60s), tập quyền RBAC (10 phút), tự fallback về DB khi lỗi kết nối |
| **Cơ sở dữ liệu** | **MySQL 8.4** (Aiven TLS / Docker Staging, InnoDB, `utf8mb4_0900_ai_ci`) | Lưu trữ **26+ bảng nghiệp vụ** (đã bổ sung 4 bảng RBAC và cột `si_so_hien_tai` Atomic Update) + bảng hệ thống |
| **Lưu trữ đa phương tiện** | Cloudinary SDK | Lưu trữ và xóa ảnh đại diện người dùng (`avatar_url`, `avatar_public_id`) |
| **Kiểm thử & Đánh giá tải** | PHPUnit 11, Laravel Pint, Angular CLI Build, Vitest, **Postman/Newman**, **k6 Load Test** | Cổng kiểm tra tự động `tools/qllh-gate.ps1` + bộ k6 (`tools/k6/`, `tools/load-test/enroll-stress.js`) |

---

## 5. Danh sách Tài liệu Thiết kế

```
docs/tai-lieu-thiet-ke/
├── 01_Requirements_Analysis/
│   ├── 01_Tong_Quan_He_Thong.md        (Tài liệu hiện tại)
│   ├── 02_Phan_Tich_Actor_Role.md      (Phân tích tác nhân & phạm vi dữ liệu)
│   ├── 03_Dac_Ta_Yeu_Cau_FR_NFR.md     (Đặc tả yêu cầu chức năng, phi chức năng & Business Rules)
│   ├── 04_So_Do_Chuc_Nang.drawio       (Sơ đồ phân rã chức năng - BFD đa tab chuẩn)
│   ├── 05_Use_Case_Diagram.drawio      (Sơ đồ Use Case UML 2.5 5 tab: Actor, System Boundary, Include, Extend)
│   └── 06_Dac_Ta_Use_Case.md           (Catalogue 93 UC & bảng đặc tả chi tiết từng chức năng / CRUD)
├── 02_System_Design/
│   ├── 01_ERD.drawio                   (Sơ đồ thực thể kết hợp - ERD 5 tab chuẩn Crow's Foot)
│   ├── 02_Database_Design_Dictionary.md(Thiết kế CSDL chi tiết theo phân nhóm A–E & Bảng quan hệ 1.2)
│   ├── 03_Web_API_Architecture.drawio  (Sơ đồ kiến trúc Web & REST API 2 tab chuẩn UML Component)
│   ├── 04_API_Specification.md         (Đặc tả toàn bộ Endpoint REST API)
│   ├── 05_Role_Permission_Matrix.md    (Ma trận phân quyền Route, Policy & Dữ liệu)
│   ├── 06_Backend_Frontend_Design.md   (Thiết kế chi tiết cấu trúc Laravel & Angular)
│   └── 07_Class_Diagram.drawio         (Sơ đồ lớp UML 2.5 tách 7 tab theo cụm chức năng: Backend → Entity CSDL)
└── 03_Source_Code/
    └── README.md                       (Hướng dẫn mã nguồn, cài đặt & cổng kiểm thử)
```
