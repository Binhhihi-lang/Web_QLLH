# 06 — ĐẶC TẢ USE CASE CHI TIẾT TOÀN HỆ THỐNG (USE CASE SPECIFICATION)

**Hệ thống:** Quản lý Lớp học Đại học (QLLH)  
**Phiên bản:** 3.1 — Đặc tả chi tiết từng chức năng nghiệp vụ & CRUD (đã đồng bộ RBAC động 6 vai trò & Xếp lịch thi tự động 5.000 SV — 2026-12-25)  
**Chuẩn trình bày:** Theo đúng mẫu báo cáo *Use Case Specification* chuẩn (Phạm vi · Actor & Quyền chính · Quy ước Alternative/Exceptional Flow · Use Case Catalogue 96 UC · 47 bảng đặc tả chi tiết 10 mục thuần nghiệp vụ).

---

## 1. Quy ước Đặc tả Luồng Nghiệp vụ

- **Ngôn ngữ thuần nghiệp vụ:** Mọi bước trong luồng mô tả hành vi tương tác giữa **Người dùng (Actor)** và **Hệ thống (System)** dưới góc nhìn quy trình đào tạo và học vụ; không trộn lẫn thuật ngữ lập trình hay chi tiết cài đặt kỹ thuật.
- **Basic Flow (Luồng chính):** Đánh số nguyên `1, 2, 3, ...` thể hiện kịch bản chuẩn khi mọi điều kiện nghiệp vụ đều thỏa mãn.
- **Alternative Flow (Luồng thay thế):** Gắn trực tiếp vào bước rẽ nhánh của Basic Flow (`3a, 3b, 4a, ...`), dùng cho các cách thực hiện khác nhưng **vẫn là nghiệp vụ hợp lệ** (tìm kiếm, lọc, sắp xếp, phân trang, chọn nhập ảnh từ máy hoặc nhập URL, không thay đổi dữ liệu, hủy thao tác xác nhận, chọn chế độ tùy chỉnh kỳ thứ thủ công...).
- **Exceptional Flow (Luồng ngoại lệ):** Gắn trực tiếp vào bước kiểm tra trong Basic Flow (`4a, 4b, 5a, ...`), dùng cho **điều kiện vi phạm quy tắc nghiệp vụ hoặc lỗi dữ liệu** khiến thao tác bị từ chối (thiếu thông tin bắt buộc, mã/email/tên môn bị trùng, sai cổng vai trò, học kỳ đã đóng, quá thời hạn 7 ngày điểm danh, lớp hết chỗ, trùng lịch học/thi, chưa đủ điểm thành phần khi chốt...).

---

## 2. Phạm vi & Actor Hệ thống

### 2.1. Phạm vi chức năng (8 Phân hệ — 96 Use Case)
1. **Xác thực & Hồ sơ cá nhân (`AUTH`, `PRO`):** Đăng nhập tách 3 cổng riêng theo đường dẫn vai trò (cùng cổng hợp nhất `/dang-nhap`), đăng xuất có xác nhận, đổi mật khẩu, xem và cập nhật hồ sơ cá nhân kèm ảnh đại diện (tải từ máy hoặc nhập URL).
2. **Quản trị Người dùng, Phân quyền RBAC, Menu & Cấu hình (`USR`, `RBAC`, `MENU`, `CFG`):** CRUD tài khoản, khóa/mở khóa đơn lẻ & hàng loạt, đặt lại mật khẩu, quản lý vai trò & ma trận 26 quyền RBAC động, gán đa vai trò kèm phạm vi Khoa (`user_role` Single Source of Truth), quản lý menu theo vai trò, cấu hình quy chế quy đổi điểm mặc định và theo học kỳ.
3. **Danh mục Khoa & Ngành (`KHOA`, `NGH`):** CRUD danh mục 2 cấp Khoa và Ngành đào tạo.
4. **Hồ sơ Sinh viên, Giảng viên & Lớp hành chính (`SV`, `GV`, `LHC`):** CRUD hồ sơ sinh viên, giảng viên (kèm ảnh đại diện từ máy/URL và tài khoản liên kết), thao tác hàng loạt, quản lý lớp hành chính và biên chế sinh viên vào lớp.
5. **Môn học, Chương trình đào tạo, Học kỳ & Phòng học (`MH`, `CTDT`, `HK`, `PH`):** CRUD môn học (duy nhất cả mã và tên môn), quản lý khung CTĐT theo Ngành × Khóa, phân bổ môn theo kỳ thứ, quản lý vòng đời học kỳ một chiều (`UPCOMING → ONGOING → CLOSED`), quản lý phòng học và khung tiết học.
6. **Tổ chức Lớp học phần, Lịch học & Lịch thi (`LHP`, `BH`, `LT`):** CRUD lớp học phần, mở lớp hàng loạt theo CTĐT, phân công giảng viên, xếp buổi học lẻ/định kỳ, hủy buổi/mở lại/dạy bù, tra cứu thời khóa biểu, quản lý lịch thi thủ công và **xếp lịch thi tự động quy mô 5.000 SV (`PREVIEW → APPLY`)**.
7. **Đăng ký học phần, Điểm danh & Quản lý Điểm (`DK`, `DD`, `DIEM`):** Sinh viên tự đăng ký/hủy học phần, Quản trị viên đăng ký/hủy hộ (cá nhân & theo lớp hành chính) kèm lọc học kỳ, điểm danh buổi học (giới hạn 7 ngày đối với Giảng viên), nhập điểm, tự động quy đổi, chốt điểm, Quản trị viên mở khóa điểm kèm lý do, sinh viên xem bảng điểm & GPA/CPA.
8. **Dashboard, Thông báo, Thùng rác & Nhật ký (`DASH`, `NOTI`, `SYS`):** Dashboard theo vai trò, thông báo sự kiện có phân trang, khôi phục dữ liệu xóa mềm trong thùng rác và tra cứu nhật ký kiểm toán.

### 2.2. Actor & Quyền hạn Nghiệp vụ
| Actor | Vai trò | Quyền hạn nghiệp vụ chính |
|---|---|---|
| **Quản trị viên (`ADMIN`)** | Chuyên viên Quản trị hệ thống (Vai trò hệ thống gốc) | Phạm vi toàn trường; toàn quyền quản trị RBAC (`/phan-quyen`), người dùng, cấu hình, thùng rác, nhật ký và toàn bộ nghiệp vụ đào tạo/học vụ, hỗ trợ điểm danh quá hạn 7 ngày, mở khóa bảng điểm đã chốt kèm lý do (mọi thao tác ghi vẫn bị khóa khi Học kỳ ở trạng thái Đã đóng). |
| **Phòng Đào tạo (`PHONG_DAO_TAO`)** | Cán bộ vận hành đào tạo (Vai trò mở rộng) | Phạm vi toàn trường theo quyền được gán; quản lý danh mục Khoa, Ngành, Môn học, CTĐT, Học kỳ, Phòng học, Giảng viên (`catalog.manage`), Sinh viên, Lớp học phần, xếp lịch học và đăng ký/hủy học phần hộ — không có quyền điểm danh, nhập/chốt điểm, quản trị người dùng hay khôi phục thùng rác. |
| **Phòng Khảo thí (`PHONG_KHAO_THI`)** | Cán bộ khảo thí (Vai trò mở rộng) | Phạm vi toàn trường theo quyền được gán; quản lý lịch thi thủ công, chạy **xếp lịch thi tự động 5.000 SV (`exams.auto_schedule`)**, xem/chốt/mở khóa điểm và cấu hình điểm — không sửa danh mục đào tạo hay phân quyền RBAC. |
| **Trưởng khoa (`TRUONG_KHOA`)** | Lãnh đạo Khoa (Vai trò mở rộng) | **Giới hạn phạm vi dữ liệu bắt buộc theo Khoa (`user_role.khoa_id`)**; chỉ xem báo cáo, lớp học phần, bảng điểm, sinh viên, giảng viên, lịch học và lịch thi thuộc đúng Khoa mình phụ trách (bị từ chối khi truy cập dữ liệu Khoa khác). |
| **Giảng viên (`GIANG_VIEN`)** | Cán bộ giảng dạy (Vai trò hệ thống gốc) | Xem danh mục đào tạo, lịch giảng dạy, danh sách lớp hành chính và sinh viên thuộc lớp học phần mình dạy; thực hiện điểm danh trong thời hạn 7 ngày kể từ ngày học; nhập điểm và chốt bảng điểm lớp phụ trách; xem cảnh báo cấm thi và Dashboard giảng viên. Có thể kiêm nhiệm các vai trò vận hành/quản trị theo `user_role`. |
| **Sinh viên (`SINH_VIEN`)** | Người học (Vai trò hệ thống gốc) | Tự đăng ký và hủy học phần trong đợt mở đăng ký (bao gồm học lại/học cải thiện theo quy chế); xem thời khóa biểu, lịch thi, khung CTĐT của khóa mình; theo dõi tỷ lệ chuyên cần, cảnh báo cấm thi, bảng điểm học kỳ, điểm trung bình lớp, GPA/CPA và Dashboard sinh viên. Bị chặn gán thêm vai trò quản trị/vận hành. |
| **Hệ thống (`SYSTEM`)** | Tác nhân tự động nội bộ | Tự động kiểm tra xung đột lịch/sĩ số/điều kiện môn, tự động tính điểm tổng kết & quy đổi điểm chữ/hệ 4/xếp loại theo quy chế học kỳ, tự động tính cảnh báo cấm thi, thu hồi phiên khi đổi vai trò/quyền, phát thông báo sự kiện và lưu vết nhật ký kiểm toán. |

---

## 3. Danh mục Toàn bộ Use Case (Use Case Catalogue — 96 Use Cases)

| STT | UC ID | UC Name | Actor | Mô tả ngắn |
|---|---|---|---|---|
| 1 | **AUTH-01** | Đăng nhập theo cổng vai trò | Sinh viên / Giảng viên / Quản trị viên | Đăng nhập tại đường dẫn cổng riêng của từng vai trò; từ chối nếu tài khoản không thuộc vai trò của cổng. |
| 2 | **AUTH-02** | Đăng xuất có xác nhận | Sinh viên / Giảng viên / Quản trị viên | Hiển thị hộp thoại xác nhận trước khi kết thúc phiên làm việc và quay về cổng đăng nhập tương ứng. |
| 3 | **AUTH-03** | Đổi mật khẩu tài khoản | Sinh viên / Giảng viên / Quản trị viên | Thay đổi mật khẩu hiện tại (bắt buộc thực hiện ở lần đăng nhập đầu tiên). |
| 4 | **PRO-01** | Xem hồ sơ cá nhân | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin định danh, liên hệ, ảnh đại diện và thông tin học vấn/chuyên môn của bản thân. |
| 5 | **PRO-02** | Cập nhật hồ sơ cá nhân & Ảnh đại diện | Sinh viên / Giảng viên / Quản trị viên | Cập nhật thông tin liên hệ cho phép và thay đổi ảnh đại diện bằng tệp từ máy tính hoặc đường dẫn URL. |
| 6 | **PRO-03** | Gỡ ảnh đại diện cá nhân | Sinh viên / Giảng viên / Quản trị viên | Xóa ảnh đại diện hiện tại để quay về biểu tượng chữ viết tắt mặc định. |
| 7 | **USR-01** | Xem danh sách người dùng | Quản trị viên | Xem, tìm kiếm, lọc và phân trang danh sách toàn bộ tài khoản người dùng. |
| 8 | **USR-02** | Xem chi tiết người dùng | Quản trị viên | Xem chi tiết tài khoản, ảnh đại diện và hồ sơ sinh viên/giảng viên liên kết. |
| 9 | **USR-03** | Tạo mới người dùng | Quản trị viên | Tạo tài khoản người dùng mới, chọn vai trò, ảnh đại diện (từ máy/URL) và nhận mật khẩu ban đầu. |
| 10 | **USR-04** | Cập nhật người dùng (bao gồm Trạng thái & Ảnh) | Quản trị viên | Cập nhật họ tên, email, vai trò, ảnh đại diện (từ máy/URL) và bật/tắt trạng thái hoạt động. |
| 11 | **USR-05** | Đặt lại mật khẩu người dùng | Quản trị viên | Cấp mật khẩu tạm thời mới cho người dùng và bắt buộc đổi ở lần đăng nhập kế tiếp. |
| 12 | **USR-06** | Xóa mềm người dùng quản trị | Quản trị viên | Xóa mềm tài khoản Quản trị viên không còn sử dụng (không cho phép tự xóa chính mình). |
| 13 | **USR-07** | Khóa / Mở khóa hàng loạt người dùng | Quản trị viên | Thay đổi trạng thái hoạt động/khóa cho nhiều tài khoản người dùng cùng lúc. |
| 14 | **MENU-01** | Xem danh sách menu điều hướng | Sinh viên / Giảng viên / Quản trị viên | Xem cây điều hướng theo vai trò hoặc xem danh sách quản trị toàn bộ mục menu. |
| 15 | **MENU-02** | Xem chi tiết mục menu | Quản trị viên | Xem thông tin cấu hình chi tiết của một mục menu. |
| 16 | **MENU-03** | Tạo mới mục menu | Quản trị viên | Thêm mục điều hướng mới với đường dẫn, vị trí, nhóm, thứ tự và danh sách vai trò được phép thấy. |
| 17 | **MENU-04** | Cập nhật mục menu | Quản trị viên | Chỉnh sửa thông tin, thứ tự, danh sách vai trò hiển thị và trạng thái ẩn/hiện của menu. |
| 18 | **MENU-05** | Xóa mềm mục menu | Quản trị viên | Xóa mềm mục menu khỏi thanh điều hướng. |
| 19 | **CFG-01** | Xem cấu hình quy chế điểm & điểm danh | Sinh viên / Giảng viên / Quản trị viên | Xem trọng số điểm, thang quy đổi điểm chữ/hệ 4 và thời hạn ngày cho phép sửa điểm danh. |
| 20 | **CFG-02** | Cập nhật cấu hình quy chế mặc định & theo học kỳ | Quản trị viên | Điều chỉnh trọng số điểm, bảng quy đổi và số ngày sửa điểm danh cho hệ thống hoặc học kỳ sắp mở. |
| 21 | **KHOA-01** | Xem danh sách Khoa | Sinh viên / Giảng viên / Quản trị viên | Xem, tìm kiếm và lọc danh sách các Khoa đào tạo. |
| 22 | **KHOA-02** | Xem chi tiết Khoa | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin chi tiết của một Khoa. |
| 23 | **KHOA-03** | Tạo mới Khoa | Quản trị viên | Tạo đơn vị Khoa mới với mã khoa duy nhất. |
| 24 | **KHOA-04** | Cập nhật Khoa (bao gồm Trạng thái) | Quản trị viên | Cập nhật tên, mô tả và trạng thái hoạt động của Khoa. |
| 25 | **KHOA-05** | Xóa mềm Khoa | Quản trị viên | Xóa mềm Khoa khi không còn Ngành đào tạo hay Môn học đang phụ thuộc. |
| 26 | **NGH-01** | Xem danh sách Ngành đào tạo | Sinh viên / Giảng viên / Quản trị viên | Xem, tìm kiếm và lọc danh sách Ngành theo Khoa. |
| 27 | **NGH-02** | Xem chi tiết Ngành đào tạo | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin chi tiết của một Ngành và Khoa chủ quản. |
| 28 | **NGH-03** | Tạo mới Ngành đào tạo | Quản trị viên | Thêm Ngành đào tạo mới trực thuộc một Khoa. |
| 29 | **NGH-04** | Cập nhật Ngành đào tạo (bao gồm Trạng thái) | Quản trị viên | Cập nhật thông tin Ngành, Khoa chủ quản và trạng thái hoạt động. |
| 30 | **NGH-05** | Xóa mềm Ngành đào tạo | Quản trị viên | Xóa mềm Ngành khi không còn Lớp hành chính, Giảng viên hay CTĐT phụ thuộc. |
| 31 | **SV-01** | Xem danh sách Sinh viên | Quản trị viên / Giảng viên | Xem, tìm kiếm và lọc danh sách sinh viên (Giảng viên chỉ thấy sinh viên thuộc lớp mình dạy). |
| 32 | **SV-02** | Xem chi tiết hồ sơ Sinh viên | Quản trị viên / Giảng viên / Sinh viên | Xem chi tiết hồ sơ cá nhân, lớp hành chính, ngành, khoa và ảnh đại diện của sinh viên. |
| 33 | **SV-03** | Tạo mới Sinh viên | Quản trị viên | Tạo hồ sơ sinh viên mới (kèm ảnh từ máy/URL) và tự động khởi tạo tài khoản đăng nhập cổng Sinh viên. |
| 34 | **SV-04** | Cập nhật Sinh viên (bao gồm Trạng thái & Ảnh) | Quản trị viên | Cập nhật thông tin sinh viên, lớp hành chính, trạng thái tài khoản và ảnh đại diện (từ máy tính hoặc URL). |
| 35 | **SV-05** | Xóa mềm Sinh viên | Quản trị viên | Xóa mềm hồ sơ và tài khoản sinh viên khi không còn đăng ký học phần ở học kỳ chưa đóng. |
| 36 | **SV-06** | Thao tác hàng loạt Sinh viên | Quản trị viên | Khóa/Mở khóa hoặc Xóa mềm nhiều hồ sơ sinh viên trong một lượt thao tác. |
| 37 | **GV-01** | Xem danh sách Giảng viên | Sinh viên / Giảng viên / Quản trị viên | Xem, tìm kiếm và lọc danh sách giảng viên theo ngành/khoa. |
| 38 | **GV-02** | Xem chi tiết hồ sơ Giảng viên | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin chuyên môn, liên hệ và ảnh đại diện của giảng viên. |
| 39 | **GV-03** | Tạo mới Giảng viên | Quản trị viên | Tạo hồ sơ giảng viên mới (kèm ảnh từ máy/URL) và tự động sinh tài khoản đăng nhập cổng Giảng viên. |
| 40 | **GV-04** | Cập nhật Giảng viên (bao gồm Trạng thái & Ảnh) | Quản trị viên / Giảng viên | Cập nhật thông tin giảng viên, ngành chuyên môn, trạng thái và ảnh đại diện (từ máy tính hoặc URL). |
| 41 | **GV-05** | Xóa mềm Giảng viên | Quản trị viên | Xóa mềm hồ sơ và tài khoản giảng viên khi không còn phụ trách lớp học phần thuộc học kỳ chưa đóng. |
| 42 | **GV-06** | Thao tác hàng loạt Giảng viên | Quản trị viên | Khóa/Mở khóa hoặc Xóa mềm nhiều giảng viên cùng lúc. |
| 43 | **LHC-01** | Xem danh sách Lớp hành chính | Quản trị viên / Giảng viên | Xem, tìm kiếm và lọc danh sách lớp hành chính theo ngành, khóa học (Giảng viên thấy lớp có SV mình dạy). |
| 44 | **LHC-02** | Xem chi tiết Lớp hành chính & Danh sách SV lớp | Quản trị viên / Giảng viên | Xem thông tin lớp hành chính và danh sách sinh viên thuộc lớp đó. |
| 45 | **LHC-03** | Tạo mới Lớp hành chính | Quản trị viên | Tạo lớp hành chính mới gắn với Ngành, Khóa tuyển sinh và Năm nhập học. |
| 46 | **LHC-04** | Cập nhật Lớp hành chính (bao gồm Trạng thái) | Quản trị viên | Cập nhật tên lớp, khóa học, ngành, năm nhập học và trạng thái hoạt động. |
| 47 | **LHC-05** | Xóa mềm Lớp hành chính | Quản trị viên | Xóa mềm lớp hành chính khi lớp không còn sinh viên trực thuộc. |
| 48 | **LHC-06** | Gán và gỡ Sinh viên trong Lớp hành chính | Quản trị viên | Bổ sung sinh viên vào lớp hành chính hoặc gỡ sinh viên ra khỏi lớp. |
| 49 | **MH-01** | Xem danh sách Môn học | Sinh viên / Giảng viên / Quản trị viên | Xem, tìm kiếm và lọc danh mục môn học theo khoa và số tín chỉ. |
| 50 | **MH-02** | Xem chi tiết Môn học | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin chi tiết của một môn học. |
| 51 | **MH-03** | Tạo mới Môn học | Quản trị viên | Tạo môn học mới với ràng buộc duy nhất cả Mã môn và Tên môn (VD: phân biệt rõ Vật lý 1, Vật lý 2). |
| 52 | **MH-04** | Cập nhật Môn học (bao gồm Trạng thái) | Quản trị viên | Cập nhật thông tin môn học, số tín chỉ, khoa quản lý và trạng thái áp dụng. |
| 53 | **MH-05** | Xóa mềm & Thao tác hàng loạt Môn học | Quản trị viên | Xóa mềm hoặc đổi trạng thái một/nhiều môn học chưa phát sinh lớp học phần ràng buộc. |
| 54 | **CTDT-01** | Xem danh sách Chương trình đào tạo | Sinh viên / Giảng viên / Quản trị viên | Xem và lọc danh sách chương trình đào tạo theo Ngành và Khóa học. |
| 55 | **CTDT-02** | Xem chi tiết Chương trình đào tạo | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin khung CTĐT và danh sách môn học phân bổ theo từng học kỳ. |
| 56 | **CTDT-03** | Tạo mới Chương trình đào tạo | Quản trị viên | Tạo khung CTĐT mới cho một cặp Ngành × Khóa tuyển sinh (duy nhất 1 CTĐT cho mỗi Ngành × Khóa). |
| 57 | **CTDT-04** | Cập nhật Chương trình đào tạo | Quản trị viên | Cập nhật tên, số năm, tổng số kỳ, mô tả và trạng thái của CTĐT. |
| 58 | **CTDT-05** | Xóa mềm Chương trình đào tạo | Quản trị viên | Xóa mềm chương trình đào tạo không còn áp dụng. |
| 59 | **CTDT-06** | Quản lý môn học trong Chương trình đào tạo | Quản trị viên | Thêm môn vào CTĐT, cập nhật kỳ thứ dự kiến & loại bắt buộc/tự chọn, gỡ môn hoặc nhập danh sách môn. |
| 60 | **HK-01** | Xem danh sách Học kỳ | Sinh viên / Giảng viên / Quản trị viên | Xem và lọc danh sách các học kỳ theo năm học và trạng thái. |
| 61 | **HK-02** | Xem chi tiết Học kỳ | Sinh viên / Giảng viên / Quản trị viên | Xem các mốc thời gian bắt đầu/kết thúc, đợt đăng ký và ngày mở nhập điểm của học kỳ. |
| 62 | **HK-03** | Tạo mới Học kỳ | Quản trị viên | Tạo học kỳ mới ở trạng thái Sắp diễn ra (`UPCOMING`) không chồng lấn thời gian với kỳ khác. |
| 63 | **HK-04** | Cập nhật Học kỳ & Chuyển trạng thái vòng đời | Quản trị viên | Cập nhật mốc thời gian học kỳ và chuyển trạng thái một chiều (`UPCOMING → ONGOING → CLOSED`). |
| 64 | **HK-05** | Xóa mềm Học kỳ | Quản trị viên | Xóa mềm học kỳ chưa đóng và chưa có lớp học phần nào được mở. |
| 65 | **PH-01** | Xem danh sách Phòng học & Khung tiết học | Sinh viên / Giảng viên / Quản trị viên | Xem danh mục phòng học, sức chứa và bảng khung tiết học (Tiết 1–15). |
| 66 | **PH-02** | Xem chi tiết Phòng học | Quản trị viên / Giảng viên | Xem thông tin chi tiết một phòng học. |
| 67 | **PH-03** | Tạo mới Phòng học | Quản trị viên | Tạo phòng học mới với mã phòng duy nhất và sức chứa hợp lệ. |
| 68 | **PH-04** | Cập nhật Phòng học (bao gồm Trạng thái) | Quản trị viên | Cập nhật tên phòng, sức chứa và trạng thái sẵn sàng sử dụng. |
| 69 | **PH-05** | Xóa mềm & Thao tác hàng loạt Phòng học | Quản trị viên | Xóa mềm hoặc đổi trạng thái một/nhiều phòng học chưa có buổi học hay lịch thi ràng buộc. |
| 70 | **LHP-01** | Xem danh sách Lớp học phần | Sinh viên / Giảng viên / Quản trị viên | Xem và lọc lớp học phần qua các bộ lọc tìm kiếm Học kỳ, Môn học, Giảng viên và từ khóa. |
| 71 | **LHP-02** | Xem chi tiết Lớp học phần & Danh sách SV lớp | Sinh viên / Giảng viên / Quản trị viên | Xem thông tin lớp học phần, tiến độ buổi học và danh sách sinh viên đã đăng ký theo quyền. |
| 72 | **LHP-03** | Tạo mới Lớp học phần thủ công | Quản trị viên | Mở một lớp học phần đơn lẻ cho môn học trong học kỳ chưa đóng. |
| 73 | **LHP-04** | Mở hàng loạt Lớp học phần theo CTĐT | Quản trị viên | Mở các lớp học phần dự kiến cho một Lớp hành chính theo tiến độ CTĐT hoặc kỳ thứ tùy chỉnh (chống nhân đôi theo mã lớp). |
| 74 | **LHP-05** | Cập nhật Lớp học phần & Phân công Giảng viên | Quản trị viên | Cập nhật mã lớp, sĩ số tối đa, gán/đổi/gỡ giảng viên phụ trách và đổi trạng thái lớp học phần. |
| 75 | **LHP-06** | Xóa mềm Lớp học phần | Quản trị viên | Xóa mềm lớp học phần khi chưa phát sinh dữ liệu ràng buộc ở học kỳ chưa đóng. |
| 76 | **BH-01** | Xem danh sách Buổi học & Thời khóa biểu | Sinh viên / Giảng viên / Quản trị viên | Xem lịch buổi học của lớp học phần hoặc thời khóa biểu tổng hợp theo tuần/học kỳ. |
| 77 | **BH-02** | Tạo mới Buổi học đơn lẻ | Quản trị viên | Xếp một buổi học theo ngày, tiết học, phòng học, hình thức học và kiểm tra chống trùng lịch. |
| 78 | **BH-03** | Sinh tự động lịch Buổi học định kỳ | Quản trị viên | Tạo hàng loạt buổi học lặp lại hàng tuần theo thứ, khung tiết và khoảng ngày cho lớp học phần. |
| 79 | **BH-04** | Cập nhật, Hủy, Mở lại & Tạo buổi dạy bù | Quản trị viên | Đổi phòng/giờ học, hủy buổi kèm lý do, mở lại buổi đã hủy hoặc tạo buổi dạy bù và gửi thông báo. |
| 80 | **BH-05** | Xóa mềm Buổi học | Quản trị viên | Xóa mềm buổi học chưa điểm danh trong học kỳ chưa đóng. |
| 81 | **LT-01** | Xem danh sách Lịch thi | Sinh viên / Giảng viên / Quản trị viên | Xem và lọc lịch thi các môn học theo học kỳ, đợt thi và phòng thi. |
| 82 | **LT-02** | Tạo, Cập nhật & Xóa mềm Lịch thi | Quản trị viên | Tổ chức ca thi theo học kỳ và môn học, kiểm tra chống trùng phòng thi, cập nhật hoặc xóa mềm lịch thi. |
| 83 | **DK-01** | Sinh viên tự đăng ký & Hủy đăng ký học phần | Sinh viên | Sinh viên chọn đăng ký lớp học phần đang mở trong đợt đăng ký hoặc hủy lớp khi chưa có điểm/điểm danh. |
| 84 | **DK-02** | Quản trị viên đăng ký & Hủy học phần hộ | Quản trị viên | Chọn Học kỳ và tìm kiếm Lớp học phần, Ngành, Sinh viên/Lớp hành chính để đăng ký hoặc hủy hộ sinh viên. |
| 85 | **DD-01** | Điểm danh buổi học & Theo dõi chuyên cần | Quản trị viên / Giảng viên / Sinh viên | Giảng viên điểm danh trong hạn 7 ngày (Quản trị viên hỗ trợ khi quá hạn), Sinh viên xem thống kê chuyên cần. |
| 86 | **DIEM-01** | Nhập điểm, Chốt điểm, Mở khóa điểm & Xem GPA/CPA | Quản trị viên / Giảng viên / Sinh viên | Nhập điểm thành phần, tự động quy đổi, chốt bảng điểm, Quản trị viên mở khóa điểm kèm lý do, Sinh viên xem điểm & GPA/CPA. |
| 87 | **DASH-01** | Xem Dashboard thống kê theo vai trò | Sinh viên / Giảng viên / Quản trị viên | Xem số liệu tổng quan, biểu đồ và công việc học vụ theo học kỳ tương ứng với từng vai trò. |
| 88 | **NOTI-01** | Xem Thông báo có phân trang & Đánh dấu đã đọc | Sinh viên / Giảng viên / Quản trị viên | Xem danh sách thông báo theo từng trang, theo dõi số tin chưa đọc và đánh dấu đã đọc. |
| 89 | **SYS-01** | Quản lý Thùng rác & Tra cứu Nhật ký kiểm toán | Quản trị viên | Xem và khôi phục bản ghi đã xóa mềm trong Thùng rác; tra cứu lịch sử thao tác toàn hệ thống. |
| 90 | **MH-06** | Phân loại học phần & Cập nhật số tiết | Quản trị viên | Gán `loai_hoc_phan` (Lý thuyết / Thực hành / Đồ án / Thực tập) và số tiết lý thuyết/thực hành cho môn học; hệ thống tự suy luận khi tạo mới. |
| 91 | **DIEM-02** | Theo dõi cảnh báo cấm thi theo tỷ lệ vắng | Giảng viên / Sinh viên / Quản trị viên | Tính số tiết vắng không phép, ngưỡng tối đa theo `diem.ty_le_vang_cam_thi` (mặc định 20%) và hiển thị cảnh báo `Cấm thi` kèm lý do; không khóa nhập điểm. |
| 92 | **DK-03** | Đăng ký Đồ án tốt nghiệp | Sinh viên / Quản trị viên | Kiểm tra sinh viên đã hoàn thành môn bắt buộc và không còn nợ môn trước khi cho đăng ký lớp Đồ án tốt nghiệp (`UNRESOLVED_DEBT_FOR_THESIS`). |
| 93 | **DK-04** | Chặn đăng ký trùng môn đang học & đã xong CTĐT | Sinh viên / Quản trị viên | Chặn `SUBJECT_IN_PROGRESS` khi đang học cùng môn ở kỳ khác chưa có điểm; chặn `SUBJECT_ALREADY_PASSED` khi sinh viên đã hoàn thành toàn bộ CTĐT. |
| 94 | **RBAC-01** | Quản lý Vai trò & Ma trận 26 Quyền RBAC | Quản trị viên | Tạo/sửa/xóa vai trò tùy chỉnh, gán ma trận 26 quyền, khóa vai trò hệ thống `ADMIN` và tự động thu hồi phiên người dùng bị đổi quyền. |
| 95 | **RBAC-02** | Gán đa Vai trò & Phạm vi Khoa cho Người dùng | Quản trị viên | Gán một hoặc nhiều vai trò RBAC (`user_role` Single Source of Truth), bắt buộc chọn Khoa cho Trưởng khoa, chặn leo thang Sinh viên, chống tự khóa Admin và thu hồi phiên đăng nhập tức thì. |
| 96 | **LT-03** | Xếp lịch thi tự động quy mô 5.000 SV (`PREVIEW → APPLY`) | Quản trị viên / Phòng Khảo thí | Chạy thuật toán xếp lịch thi tự động (`Bitset + DSATUR + Best-Fit Decreasing`) xem trước không ghi CSDL, kiểm tra 0 trùng giờ/phòng, xác nhận popup và lưu trong 1 giao dịch khóa học kỳ. |

---

## 4. Đặc tả Chi tiết Từng Use Case

### PHÂN HỆ 1: XÁC THỰC & HỒ SƠ CÁ NHÂN (`AUTH`, `PRO`)

#### AUTH-01. Đăng nhập theo cổng vai trò
| Mục | Nội dung |
|---|---|
| **UC Name** | Đăng nhập theo cổng vai trò |
| **UC ID** | AUTH-01 |
| **Description** | Cho phép Sinh viên, Giảng viên và Quản trị viên đăng nhập vào hệ thống thông qua 3 đường dẫn cổng đăng nhập độc lập tương ứng với từng vai trò (`/dang-nhap/sinh-vien`, `/dang-nhap/giang-vien`, `/dang-nhap/admin`). Mỗi cổng không cho phép chọn chuyển vai trò trên màn hình và chỉ chấp nhận tài khoản thuộc đúng vai trò của cổng đó. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | - Người dùng chưa đăng nhập.<br>- Tài khoản đã được cấp trong hệ thống và gắn một vai trò hợp lệ. |
| **Post-condition** | - Người dùng được xác thực thành công, phiên đăng nhập được thiết lập.<br>- Người dùng được chuyển vào màn hình Dashboard của vai trò tương ứng (hoặc màn hình Đổi mật khẩu nếu là lần đăng nhập đầu tiên). |
| **Basic Flow** | 1. Người dùng truy cập đường dẫn cổng đăng nhập dành cho vai trò của mình.<br>2. Hệ thống hiển thị giao diện đăng nhập riêng của cổng đó (gồm ảnh nền đặc trưng bên trái và biểu mẫu đăng nhập bên phải).<br>3. Người dùng nhập định danh tài khoản (Mã sinh viên/Email đối với cổng Sinh viên; Email đối với cổng Giảng viên và Quản trị viên), nhập Mật khẩu và nhấn **Đăng nhập**.<br>4. Hệ thống kiểm tra thông tin định danh, mật khẩu, trạng thái hoạt động của tài khoản và đối chiếu vai trò của tài khoản với vai trò của cổng đăng nhập.<br>5. Hệ thống khởi tạo phiên đăng nhập và chuyển người dùng vào màn hình Dashboard tương ứng. |
| **Alternative Flow** | **3a.** Người dùng chọn "Ghi nhớ đăng nhập" → Hệ thống duy trì phiên đăng nhập khi người dùng đóng và mở lại trình duyệt.<br>**5a.** Tài khoản đang ở trạng thái bắt buộc đổi mật khẩu lần đầu → Hệ thống chuyển người dùng sang màn hình **Đổi mật khẩu** và yêu cầu hoàn tất đổi mật khẩu trước khi sử dụng các chức năng khác. |
| **Exceptional Flow** | **4a.** Thông tin tài khoản hoặc mật khẩu không chính xác → Hệ thống từ chối đăng nhập và thông báo sai thông tin xác thực.<br>**4b.** Tài khoản đã bị khóa hoặc ngừng hoạt động → Hệ thống từ chối đăng nhập và thông báo tài khoản đang bị khóa.<br>**4c.** Tài khoản chưa được gán vai trò hợp lệ trong hệ thống → Hệ thống từ chối truy cập.<br>**4d.** Tài khoản hợp lệ nhưng đăng nhập không đúng cổng vai trò (ví dụ tài khoản Sinh viên đăng nhập ở đường dẫn của Quản trị viên) → Hệ thống từ chối đăng nhập, không tạo phiên và thông báo tài khoản không thuộc cổng đăng nhập này.<br>**4e.** Người dùng nhập sai quá số lần cho phép trong thời gian ngắn → Hệ thống tạm thời chặn thử lại và yêu cầu chờ trước khi đăng nhập tiếp. |
| **Priority** | 1 (Critical) |

#### AUTH-02. Đăng xuất có xác nhận
| Mục | Nội dung |
|---|---|
| **UC Name** | Đăng xuất có xác nhận |
| **UC ID** | AUTH-02 |
| **Description** | Cho phép người dùng đang đăng nhập kết thúc phiên làm việc một cách an toàn thông qua hộp thoại xác nhận, tránh việc bấm nhầm làm gián đoạn công việc đang thao tác. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đang có phiên đăng nhập hợp lệ trong hệ thống. |
| **Post-condition** | Phiên làm việc hiện tại bị hủy bỏ; người dùng được đưa về đúng đường dẫn cổng đăng nhập của vai trò vừa thoát. |
| **Basic Flow** | 1. Người dùng chọn chức năng **Đăng xuất** trên thanh tiêu đề hoặc thanh điều hướng bên trái.<br>2. Hệ thống hiển thị hộp thoại xác nhận đăng xuất với hai lựa chọn **Hủy** và **Đăng xuất**.<br>3. Người dùng nhấn xác nhận **Đăng xuất**.<br>4. Hệ thống hủy phiên làm việc hiện tại và chuyển hướng người dùng về cổng đăng nhập tương ứng với vai trò vừa đăng xuất. |
| **Alternative Flow** | **3a.** Người dùng chọn **Hủy** hoặc đóng hộp thoại xác nhận → Hệ thống đóng hộp thoại và giữ nguyên phiên làm việc cũng như màn hình hiện tại. |
| **Exceptional Flow** | **4a.** Phiên làm việc trên máy chủ đã hết hạn trước đó → Hệ thống vẫn xóa thông tin phiên tại trình duyệt và đưa người dùng về cổng đăng nhập an toàn. |
| **Priority** | 1 (Critical) |

#### AUTH-03. Đổi mật khẩu tài khoản
| Mục | Nội dung |
|---|---|
| **UC Name** | Đổi mật khẩu tài khoản |
| **UC ID** | AUTH-03 |
| **Description** | Cho phép người dùng đang đăng nhập thay đổi mật khẩu hiện tại sang mật khẩu mới, đồng thời hoàn tất yêu cầu đổi mật khẩu bắt buộc ở lần đăng nhập đầu tiên. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đã đăng nhập vào hệ thống. |
| **Post-condition** | Mật khẩu mới được lưu trữ an toàn; trạng thái bắt buộc đổi mật khẩu lần đầu (nếu có) được gỡ bỏ. |
| **Basic Flow** | 1. Người dùng mở màn hình **Đổi mật khẩu**.<br>2. Hệ thống hiển thị biểu mẫu gồm Mật khẩu hiện tại, Mật khẩu mới và Xác nhận mật khẩu mới.<br>3. Người dùng nhập đầy đủ thông tin và nhấn **Lưu mật khẩu**.<br>4. Hệ thống kiểm tra mật khẩu hiện tại và độ hợp lệ của mật khẩu mới.<br>5. Hệ thống cập nhật mật khẩu mới, gỡ trạng thái bắt buộc đổi mật khẩu lần đầu và thông báo thành công. |
| **Alternative Flow** | **3a.** Người dùng bấm nút hiện/ẩn mật khẩu để kiểm tra ký tự đã nhập trước khi gửi. |
| **Exceptional Flow** | **4a.** Mật khẩu hiện tại không đúng → Hệ thống từ chối cập nhật và báo lỗi tại trường mật khẩu hiện tại.<br>**4b.** Mật khẩu mới không đủ độ dài tối thiểu (8 ký tự) hoặc xác nhận mật khẩu không khớp → Hệ thống từ chối và yêu cầu nhập lại. |
| **Priority** | 1 (Critical) |

#### PRO-01. Xem hồ sơ cá nhân
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem hồ sơ cá nhân |
| **UC ID** | PRO-01 |
| **Description** | Cho phép người dùng xem thông tin tài khoản, ảnh đại diện và hồ sơ cá nhân theo vai trò (Sinh viên xem thêm thông tin học vấn & khung CTĐT của khóa mình; Giảng viên xem mã giảng viên & ngành; Quản trị viên xem thông tin tài khoản quản trị). |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đã đăng nhập và đã hoàn tất đổi mật khẩu lần đầu. |
| **Post-condition** | Thông tin hồ sơ cá nhân chính xác được hiển thị trên màn hình. |
| **Basic Flow** | 1. Người dùng mở mục **Tài khoản của tôi**.<br>2. Hệ thống truy xuất thông tin tài khoản và hồ sơ gắn với người dùng hiện tại.<br>3. Hệ thống hiển thị ảnh đại diện, trạng thái tài khoản, thông tin định danh và thông tin liên hệ. |
| **Alternative Flow** | **3a.** Người dùng là Sinh viên bấm **Xem khung CTĐT** → Hệ thống mở rộng bảng danh sách các môn học theo từng học kỳ trong chương trình đào tạo của ngành và khóa mà sinh viên đang theo học. |
| **Exceptional Flow** | **2a.** Tài khoản Sinh viên hoặc Giảng viên bị thiếu hồ sơ liên kết → Hệ thống hiển thị cảnh báo không tìm thấy hồ sơ gắn với tài khoản. |
| **Priority** | 2 (High) |

#### PRO-02. Cập nhật hồ sơ cá nhân & Ảnh đại diện
| Mục | Nội dung |
|---|---|
| **UC Name** | Cập nhật hồ sơ cá nhân & Ảnh đại diện |
| **UC ID** | PRO-02 |
| **Description** | Cho phép người dùng tự cập nhật các thông tin cá nhân được phép theo vai trò (Quản trị viên sửa họ tên, email; Giảng viên sửa số điện thoại; Sinh viên sửa số điện thoại, địa chỉ) và thay đổi ảnh đại diện bằng cách chọn ảnh từ máy tính hoặc nhập đường dẫn URL ảnh. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đang ở màn hình **Tài khoản của tôi**. |
| **Post-condition** | Thông tin liên hệ và ảnh đại diện của người dùng được cập nhật đồng bộ trên hồ sơ và thanh tiêu đề hệ thống. |
| **Basic Flow** | 1. Người dùng chỉnh sửa các trường thông tin được phép trên biểu mẫu hồ sơ cá nhân.<br>2.Tại mục **Ảnh đại diện cá nhân**, người dùng chọn **Chọn từ máy** để tải tệp ảnh từ máy tính lên (hoặc dán đường dẫn URL ảnh trực tiếp vào ô URL).<br>3. Hệ thống hiển thị ảnh xem trước ngay trên khung tròn ảnh đại diện.<br>4. Người dùng nhấn **Lưu thay đổi**.<br>5. Hệ thống kiểm tra tính hợp lệ của dữ liệu, lưu thông tin mới và thông báo cập nhật thành công. |
| **Alternative Flow** | **2a.** Người dùng chỉ sửa thông tin văn bản mà không đổi ảnh đại diện → Hệ thống giữ nguyên ảnh đại diện hiện tại.<br>**2b.** Người dùng nhập đường dẫn URL ảnh hợp lệ thay vì chọn tệp từ máy → Hệ thống hiển thị ảnh xem trước từ URL và lưu URL đó cho tài khoản. |
| **Exceptional Flow** | **2c.** Tệp chọn từ máy không phải định dạng hình ảnh hợp lệ (PNG, JPG, WebP, GIF) hoặc vượt quá dung lượng tối đa 5 MB → Hệ thống từ chối tệp và thông báo lỗi ngay trên trường ảnh.<br>**5a.** Quản trị viên đổi sang địa chỉ Email đã thuộc về một tài khoản khác → Hệ thống từ chối lưu và thông báo Email đã tồn tại.<br>**5b.** Sinh viên hoặc Giảng viên cố tình gửi yêu cầu sửa các trường định danh do nhà trường quản lý (Mã SV, Mã GV, Họ tên, Ngày sinh, Lớp hành chính) → Hệ thống bỏ qua hoặc từ chối thay đổi các trường định danh đó. |
| **Priority** | 2 (High) |

#### PRO-03. Gỡ ảnh đại diện cá nhân
| Mục | Nội dung |
|---|---|
| **UC Name** | Gỡ ảnh đại diện cá nhân |
| **UC ID** | PRO-03 |
| **Description** | Cho phép người dùng xóa ảnh đại diện hiện tại để quay về ảnh mặc định hiển thị chữ cái viết tắt của họ tên. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đã đăng nhập và tài khoản đang có ảnh đại diện. |
| **Post-condition** | Trường ảnh đại diện của tài khoản trở về rỗng; giao diện hiển thị chữ viết tắt mặc định. |
| **Basic Flow** | 1. Tại mục **Ảnh đại diện cá nhân**, người dùng nhấn nút **Gỡ ảnh**.<br>2. Hệ thống xóa ảnh xem trước và hiển thị chữ cái viết tắt của tên người dùng.<br>3. Người dùng nhấn **Lưu thay đổi**.<br>4. Hệ thống cập nhật gỡ ảnh đại diện của tài khoản và thông báo thành công. |
| **Alternative Flow** | **3a.** Người dùng bấm Gỡ ảnh nhưng sau đó tải lại trang mà không bấm Lưu → Ảnh đại diện cũ vẫn được giữ nguyên. |
| **Exceptional Flow** | Không có. |
| **Priority** | 3 (Medium) |

---

### PHÂN HỆ 2: QUẢN TRỊ NGƯỜI DÙNG, MENU & CẤU HÌNH (`USR`, `MENU`, `CFG`)

#### USR-01. Xem danh sách người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem danh sách người dùng |
| **UC ID** | USR-01 |
| **Description** | Cho phép Quản trị viên xem toàn bộ danh sách tài khoản người dùng trong hệ thống. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập. |
| **Post-condition** | Danh sách người dùng được hiển thị theo điều kiện lọc và phân trang. |
| **Basic Flow** | 1. Quản trị viên mở chức năng **Quản lý người dùng**.<br>2. Hệ thống kiểm tra quyền truy cập của Quản trị viên.<br>3. Hệ thống lấy danh sách tài khoản người dùng kèm thông tin hồ sơ liên kết.<br>4. Hệ thống hiển thị bảng danh sách gồm Họ tên, Email, Vai trò, Hồ sơ liên kết, Trạng thái và các thao tác. |
| **Alternative Flow** | **4a. Tìm kiếm:** Quản trị viên tìm theo họ tên hoặc địa chỉ email.<br>**4b. Lọc:** Quản trị viên lọc theo Vai trò (`ADMIN`, `GIANG_VIEN`, `SINH_VIEN`) và Trạng thái (`Đang hoạt động`, `Đã khóa`).<br>**4c. Sắp xếp & Phân trang:** Quản trị viên sắp xếp theo cột hoặc chuyển trang, đổi số dòng hiển thị mỗi trang. |
| **Exceptional Flow** | **2a.** Người dùng không có quyền Quản trị viên → Hệ thống từ chối truy cập. |
| **Priority** | 1 (Critical) |

#### USR-02. Xem chi tiết người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem chi tiết người dùng |
| **UC ID** | USR-02 |
| **Description** | Cho phép Quản trị viên xem thông tin chi tiết của một tài khoản người dùng cụ thể trước khi chỉnh sửa. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; tài khoản cần xem tồn tại và chưa bị xóa mềm. |
| **Post-condition** | Thông tin chi tiết của tài khoản gồm họ tên, email, vai trò, trạng thái, ảnh đại diện và hồ sơ liên kết được hiển thị. |
| **Basic Flow** | 1. Quản trị viên chọn một tài khoản từ danh sách người dùng.<br>2. Hệ thống tải thông tin chi tiết của tài khoản được chọn.<br>3. Hệ thống hiển thị đầy đủ thông tin tài khoản, ảnh đại diện và thông tin hồ sơ sinh viên/giảng viên liên kết (nếu có). |
| **Alternative Flow** | Không có. |
| **Exceptional Flow** | **2a.** Tài khoản không tồn tại hoặc đã bị xóa mềm → Hệ thống thông báo không tìm thấy người dùng và quay lại danh sách. |
| **Priority** | 2 (High) |

#### USR-03. Tạo mới người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Tạo mới người dùng |
| **UC ID** | USR-03 |
| **Description** | Cho phép Quản trị viên tạo mới một tài khoản người dùng, gán vai trò, thiết lập ảnh đại diện (từ máy tính hoặc URL) và nhận mật khẩu ban đầu hiển thị một lần. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập. |
| **Post-condition** | Tài khoản mới được tạo ở trạng thái bắt buộc đổi mật khẩu lần đầu; nhật ký tạo tài khoản được ghi nhận; mật khẩu ban đầu được hiển thị cho Quản trị viên sao chép. |
| **Basic Flow** | 1. Quản trị viên chọn **Thêm người dùng**.<br>2. Hệ thống hiển thị biểu mẫu tạo tài khoản gồm Họ và tên, Email đăng nhập, Vai trò, Trạng thái tài khoản và Ảnh đại diện.<br>3. Quản trị viên nhập thông tin bắt buộc, chọn vai trò và tùy chọn tải ảnh đại diện từ máy tính hoặc nhập URL ảnh.<br>4. Quản trị viên nhấn **Tạo người dùng**.<br>5. Hệ thống kiểm tra tính hợp lệ và tính duy nhất của Email, tạo tài khoản kèm mật khẩu ngẫu nhiên ban đầu và ghi nhật ký hệ thống.<br>6. Hệ thống hiển thị hộp thoại chứa mật khẩu ban đầu để Quản trị viên sao chép và gửi cho người dùng. |
| **Alternative Flow** | **3a.** Quản trị viên không cung cấp ảnh đại diện → Hệ thống sử dụng biểu tượng chữ viết tắt mặc định.<br>**6a.** Quản trị viên nhấn **Sao chép mật khẩu** → Hệ thống chép mật khẩu vào bộ nhớ tạm. |
| **Exceptional Flow** | **5a.** Thiếu họ tên, email hoặc chưa chọn vai trò → Hệ thống báo lỗi yêu cầu bổ sung.<br>**5b.** Địa chỉ Email đã tồn tại trong hệ thống → Hệ thống từ chối tạo và báo lỗi trùng Email. |
| **Priority** | 2 (High) |

#### USR-04. Cập nhật người dùng (bao gồm Trạng thái & Ảnh đại diện)
| Mục | Nội dung |
|---|---|
| **UC Name** | Cập nhật người dùng (bao gồm Trạng thái & Ảnh đại diện) |
| **UC ID** | USR-04 |
| **Description** | Cho phép Quản trị viên cập nhật họ tên, email, vai trò (nếu tài khoản chưa gắn cố định hồ sơ), trạng thái hoạt động/khóa và ảnh đại diện (chọn tệp từ máy hoặc nhập URL). |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; tài khoản cần sửa tồn tại và chưa bị xóa mềm. |
| **Post-condition** | Thông tin tài khoản, ảnh đại diện và trạng thái hoạt động được cập nhật; nếu chuyển sang Đã khóa thì mọi phiên đăng nhập của tài khoản đó bị thu hồi ngay lập tức. |
| **Basic Flow** | 1. Quản trị viên chọn **Sửa** trên một tài khoản người dùng.<br>2. Hệ thống hiển thị thông tin hiện tại của tài khoản kèm khung xem trước ảnh đại diện.<br>3. Quản trị viên cập nhật Họ tên, Email, Trạng thái hoạt động và thay đổi Ảnh đại diện (chọn tệp ảnh từ máy tính, nhập đường dẫn URL ảnh hoặc gỡ ảnh).<br>4. Quản trị viên nhấn **Lưu thay đổi**.<br>5. Hệ thống kiểm tra dữ liệu, lưu cập nhật, ghi nhật ký hệ thống và thông báo thành công. |
| **Alternative Flow** | **3a.** Tài khoản đang liên kết với hồ sơ Sinh viên hoặc Giảng viên → Hệ thống khóa trường Vai trò để đảm bảo đồng nhất với hồ sơ đã liên kết.<br>**3b.** Quản trị viên chuyển trạng thái tài khoản sang **Đã khóa** → Hệ thống thu hồi toàn bộ phiên đăng nhập đang hoạt động của tài khoản đó. |
| **Exceptional Flow** | **5a.** Email mới trùng với tài khoản khác → Hệ thống từ chối lưu và thông báo lỗi.<br>**5b.** Quản trị viên cố gắng tự khóa tài khoản của chính mình → Hệ thống từ chối thao tác. |
| **Priority** | 2 (High) |

#### USR-05. Đặt lại mật khẩu người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Đặt lại mật khẩu người dùng |
| **UC ID** | USR-05 |
| **Description** | Cho phép Quản trị viên cấp lại mật khẩu tạm thời mới khi người dùng quên mật khẩu. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; tài khoản người dùng đang tồn tại. |
| **Post-condition** | Mật khẩu mới được thiết lập; tài khoản bị đánh dấu bắt buộc đổi mật khẩu ở lần đăng nhập kế tiếp; các phiên đăng nhập cũ của người dùng bị hủy. |
| **Basic Flow** | 1. Quản trị viên chọn chức năng **Đặt lại mật khẩu** trên dòng tài khoản người dùng.<br>2. Hệ thống yêu cầu xác nhận thao tác đặt lại mật khẩu.<br>3. Quản trị viên xác nhận.<br>4. Hệ thống sinh mật khẩu ngẫu nhiên mới, hủy các phiên đăng nhập cũ của tài khoản đó, bật cờ bắt buộc đổi mật khẩu lần đầu và ghi nhật ký.<br>5. Hệ thống hiển thị mật khẩu mới một lần duy nhất để Quản trị viên sao chép gửi cho người dùng. |
| **Alternative Flow** | **3a.** Quản trị viên hủy xác nhận → Hệ thống giữ nguyên mật khẩu hiện tại. |
| **Exceptional Flow** | **4a.** Tài khoản không tồn tại → Hệ thống báo lỗi không tìm thấy. |
| **Priority** | 2 (High) |

#### USR-06. Xóa mềm người dùng quản trị
| Mục | Nội dung |
|---|---|
| **UC Name** | Xóa mềm người dùng quản trị |
| **UC ID** | USR-06 |
| **Description** | Cho phép Quản trị viên xóa mềm một tài khoản Quản trị viên khác không còn sử dụng (tài khoản Sinh viên và Giảng viên được xóa tại màn hình hồ sơ tương ứng). |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; tài khoản mục tiêu có vai trò `ADMIN` và khác với tài khoản đang đăng nhập. |
| **Post-condition** | Tài khoản được chuyển vào Thùng rác, thu hồi mọi phiên đăng nhập và ghi nhận nhật ký xóa. |
| **Basic Flow** | 1. Quản trị viên chọn **Xóa** trên một tài khoản Quản trị viên.<br>2. Hệ thống hiển thị hộp thoại xác nhận xóa.<br>3. Quản trị viên xác nhận xóa.<br>4. Hệ thống kiểm tra điều kiện xóa, thu hồi phiên đăng nhập, đánh dấu xóa mềm tài khoản và ghi nhật ký.<br>5. Hệ thống thông báo xóa tài khoản thành công. |
| **Alternative Flow** | **3a.** Quản trị viên hủy xác nhận → Hệ thống không thực hiện xóa. |
| **Exceptional Flow** | **4a.** Quản trị viên chọn xóa tài khoản của chính mình → Hệ thống chặn thao tác và thông báo không thể tự xóa tài khoản đang đăng nhập.<br>**4b.** Tài khoản mục tiêu là Sinh viên hoặc Giảng viên → Hệ thống chặn xóa tại đây và hướng dẫn xóa tại màn hình Quản lý Sinh viên / Giảng viên để kiểm tra ràng buộc học vụ. |
| **Priority** | 3 (Medium) |

#### USR-07. Khóa / Mở khóa hàng loạt người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Khóa / Mở khóa hàng loạt người dùng |
| **UC ID** | USR-07 |
| **Description** | Cho phép Quản trị viên chọn nhiều tài khoản người dùng để kích hoạt hoặc khóa hàng loạt. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập và đã tích chọn ít nhất một tài khoản trên danh sách. |
| **Post-condition** | Các tài khoản hợp lệ được cập nhật trạng thái; báo cáo số lượng thành công/thất bại được hiển thị. |
| **Basic Flow** | 1. Quản trị viên tích chọn các tài khoản trên danh sách và chọn **Khóa tài khoản** hoặc **Mở khóa tài khoản**.<br>2. Hệ thống xử lý từng tài khoản được chọn, thu hồi phiên đối với các tài khoản bị khóa và ghi nhật ký.<br>3. Hệ thống thông báo tổng số bản ghi đã xử lý thành công. |
| **Alternative Flow** | Không có. |
| **Exceptional Flow** | **2a.** Trong danh sách chọn có tài khoản của chính Quản trị viên đang đăng nhập khi thực hiện Khóa → Hệ thống bỏ qua tài khoản đó (không tự khóa chính mình) và vẫn xử lý các tài khoản còn lại. |
| **Priority** | 3 (Medium) |

#### MENU-01..05. Quản lý Menu điều hướng (Xem danh sách, Xem chi tiết, Tạo mới, Cập nhật, Xóa mềm)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Menu điều hướng động theo vai trò (CRUD) |
| **UC ID** | MENU-01 .. MENU-05 |
| **Description** | Cho phép hệ thống hiển thị menu điều hướng theo đúng mảng vai trò của người dùng (`MENU-01`), và cho phép Quản trị viên xem chi tiết (`MENU-02`), tạo mới (`MENU-03`), cập nhật (`MENU-04`) hoặc xóa mềm (`MENU-05`) các mục menu trên thanh bên và thanh tiêu đề. |
| **Người dùng** | Quản trị viên (Toàn quyền CRUD), Giảng viên & Sinh viên (Xem menu được phân quyền) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Cấu trúc menu được lưu trữ và hiển thị đúng cho từng vai trò (mục nào gắn vai trò nào thì chỉ vai trò đó nhìn thấy, không có ngoại lệ tự động hiển thị mục của Sinh viên cho Quản trị viên). |
| **Basic Flow** | 1. **Xem danh sách (`MENU-01`):** Người dùng tải ứng dụng sẽ nhận danh sách các mục menu đang hoạt động có chứa vai trò của mình; Quản trị viên vào màn **Quản lý Menu** sẽ thấy toàn bộ các mục menu để quản trị.<br>2. **Xem chi tiết (`MENU-02`):** Quản trị viên chọn một mục menu để xem tên, đường dẫn URL, vị trí (`sidebar`/`header`), nhóm, thứ tự và các vai trò được gán.<br>3. **Tạo mới (`MENU-03`):** Quản trị viên nhập Tên mục, Đường dẫn URL, Vị trí, Nhóm, Thứ tự hiển thị, tích chọn các Vai trò được phép thấy và nhấn Lưu.<br>4. **Cập nhật (`MENU-04`):** Quản trị viên chỉnh sửa thông tin mục menu, danh sách vai trò hiển thị hoặc bật/tắt trạng thái hoạt động.<br>5. **Xóa mềm (`MENU-05`):** Quản trị viên chọn xóa một mục menu và xác nhận; hệ thống đánh dấu xóa mềm mục menu đó. |
| **Alternative Flow** | **3a.** Quản trị viên để trống không giới hạn vai trò cụ thể → Mục menu hiển thị cho cả 3 vai trò. |
| **Exceptional Flow** | **3b/4a.** Đường dẫn URL không đúng quy cách (không bắt đầu bằng `/`, `#` hoặc `http(s)://`) hoặc thiếu tên mục → Hệ thống báo lỗi dữ liệu không hợp lệ. |
| **Priority** | 2 (High) |

#### CFG-01 & CFG-02. Xem và Cập nhật Cấu hình quy chế điểm & điểm danh
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem và Cập nhật Cấu hình quy chế điểm & hạn sửa điểm danh |
| **UC ID** | CFG-01, CFG-02 |
| **Description** | Cho phép xem (`CFG-01`) và cập nhật (`CFG-02`) bộ trọng số điểm thành phần (Chuyên cần, Giữa kỳ, Cuối kỳ), bảng khoảng điểm quy đổi sang Điểm chữ / Hệ 4 / Xếp loại / Kết quả Đạt, và số ngày cho phép Giảng viên sửa điểm danh (mặc định 7 ngày) áp dụng mặc định hoặc riêng cho học kỳ sắp mở (`UPCOMING`). |
| **Người dùng** | Quản trị viên (Xem & Cập nhật), Giảng viên & Sinh viên (Xem cấu hình điểm) |
| **Pre-condition** | Người dùng đã đăng nhập; đối với cập nhật theo học kỳ thì học kỳ đó phải đang ở trạng thái Sắp diễn ra (`UPCOMING`). |
| **Post-condition** | Cấu hình quy đổi điểm mới được lưu; các học kỳ đã bắt đầu hoặc đã đóng giữ nguyên cấu hình và kết quả điểm lịch sử của kỳ đó. |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Cấu hình hệ thống** (`CFG-01`), chọn cấu hình mặc định hoặc chọn một học kỳ trong danh sách.<br>2. Hệ thống hiển thị trọng số 3 điểm thành phần, bảng các khoảng điểm từ 0 đến 10 và số ngày cho phép sửa điểm danh.<br>3. Quản trị viên điều chỉnh thông số (`CFG-02`) và nhấn **Lưu cấu hình**.<br>4. Hệ thống kiểm tra tổng trọng số bằng `1.00` (100%), các khoảng điểm phủ kín liên tục từ `0.00` đến `10.00` không chồng lấn, số ngày sửa điểm danh nguyên dương, rồi lưu cấu hình và ghi nhật ký. |
| **Alternative Flow** | **1a.** Giảng viên và Sinh viên xem trọng số và thang điểm quy đổi trên màn hình Bảng điểm để đối chiếu cách tính điểm tổng kết. |
| **Exceptional Flow** | **4a.** Tổng 3 trọng số không bằng 100% hoặc các khoảng điểm bị hở/chồng lấn → Hệ thống từ chối lưu và chỉ rõ khoảng điểm lỗi.<br>**4b.** Quản trị viên cố sửa cấu hình quy đổi của học kỳ Đang diễn ra (`ONGOING`) hoặc Đã đóng (`CLOSED`) → Hệ thống chặn thao tác để bảo toàn tính nhất quán của điểm đã nhập trong kỳ. |
| **Priority** | 2 (High) |

#### RBAC-01. Quản lý Vai trò & Ma trận 26 Quyền RBAC
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Vai trò & Ma trận 26 Quyền RBAC |
| **UC ID** | RBAC-01 |
| **Description** | Cho phép Quản trị viên xem danh sách 6 vai trò chuẩn cùng các vai trò tùy chỉnh, tạo mới vai trò vận hành, cập nhật danh sách quyền trong ma trận 26 quyền (4 nhóm: Đào tạo, Học vụ, Khảo thí, Hệ thống), hoặc xóa vai trò tùy chỉnh không còn dùng. Mọi thay đổi quyền của vai trò đều tự động xóa bộ nhớ đệm quyền và thu hồi phiên đăng nhập của người dùng thuộc vai trò đó. |
| **Người dùng** | Quản trị viên (có quyền quản lý phân quyền) |
| **Pre-condition** | - Quản trị viên đã đăng nhập với vai trò hợp lệ có quyền quản lý phân quyền.<br>- Hệ thống đã khởi tạo sẵn 3 vai trò hệ thống gốc (`ADMIN`, `GIANG_VIEN`, `SINH_VIEN`) và danh mục 26 quyền. |
| **Post-condition** | - Cấu hình vai trò và tập quyền mới được lưu trong cơ sở dữ liệu kèm nhật ký kiểm toán.<br>- Các tài khoản đang thuộc vai trò vừa chỉnh sửa quyền bị thu hồi phiên đăng nhập tức thì để nhận quyền và menu mới ở lần đăng nhập kế tiếp (riêng phiên của Quản trị viên đang thao tác được giữ nguyên). |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Quản lý Vai trò & Phân quyền** (Thẻ 1: Vai trò & Quyền).<br>2. Hệ thống hiển thị danh sách vai trò kèm số lượng tài khoản đang được gán và ma trận 26 quyền phân nhóm theo 4 phân hệ.<br>3. Quản trị viên chọn một vai trò tùy chỉnh hoặc nhấn **Thêm vai trò**, nhập Mã vai trò (chữ in hoa), Tên vai trò, Mô tả và tích chọn các quyền cần cấp.<br>4. Quản trị viên nhấn **Lưu thay đổi**.<br>5. Hệ thống kiểm tra dữ liệu hợp lệ, lưu thông tin vai trò và tập quyền mới, xóa bộ nhớ đệm quyền của các tài khoản liên quan, thu hồi toàn bộ phiên đăng nhập của những người dùng thuộc vai trò bị đổi quyền (trừ Quản trị viên đang thao tác) và ghi nhật ký hệ thống.<br>6. Hệ thống thông báo cập nhật thành công và làm mới số liệu hiển thị. |
| **Alternative Flow** | **3a. Tạo mới vai trò tùy chỉnh:** Quản trị viên tạo vai trò mới phục vụ phòng ban đặc thù → Vai trò mới được đánh dấu là vai trò mở rộng (không phải vai trò hệ thống gốc) và có thể chỉnh sửa hoặc xóa về sau.<br>**3b. Xóa vai trò tùy chỉnh:** Quản trị viên chọn **Xóa** trên một vai trò mở rộng và xác nhận → Hệ thống gỡ vai trò đó, xóa bộ nhớ đệm quyền và ghi nhật ký.<br>**3c. Chọn nhanh cả nhóm quyền:** Quản trị viên tích chọn ô nhóm để bật/tắt nhanh toàn bộ quyền trong một phân hệ. |
| **Exceptional Flow** | **3d.** Người dùng không có quyền quản lý phân quyền cố truy cập màn hình hoặc gửi yêu cầu thay đổi → Hệ thống từ chối truy cập (`403 FORBIDDEN`).<br>**5a.** Mã vai trò bị trùng hoặc sai định dạng → Hệ thống từ chối lưu và thông báo lỗi dữ liệu.<br>**5b.** Quản trị viên cố tình gỡ bớt quyền hoặc xóa vai trò hệ thống gốc `ADMIN` → Hệ thống khóa toàn bộ thao tác chỉnh/xóa trên giao diện và từ chối ở máy chủ (`409 SYSTEM_ROLE_LOCKED`). |
| **Priority** | 1 (Critical) |

#### RBAC-02. Gán đa Vai trò & Phạm vi Khoa cho Người dùng
| Mục | Nội dung |
|---|---|
| **UC Name** | Gán đa Vai trò & Phạm vi Khoa cho Người dùng |
| **UC ID** | RBAC-02 |
| **Description** | Cho phép Quản trị viên gán một hoặc nhiều vai trò RBAC cho từng tài khoản người dùng (bảng gán vai trò là nguồn chân lý duy nhất quyết định quyền và menu hiệu lực), đồng thời thiết lập phạm vi dữ liệu theo Khoa đối với vai trò Trưởng khoa (`TRUONG_KHOA`). Hệ thống bảo vệ chống leo thang quyền Sinh viên, chống tự khóa Quản trị viên và thu hồi phiên đăng nhập tức thì khi vai trò thay đổi. |
| **Người dùng** | Quản trị viên (có quyền quản lý phân quyền) |
| **Pre-condition** | - Quản trị viên đã đăng nhập.<br>- Tài khoản người dùng đích đang tồn tại và chưa bị xóa mềm; danh mục Khoa đã có dữ liệu để chọn phạm vi cho Trưởng khoa. |
| **Post-condition** | - Danh sách vai trò và phạm vi Khoa mới của tài khoản đích được cập nhật làm nguồn chân lý duy nhất.<br>- Bộ nhớ đệm quyền và toàn bộ phiên đăng nhập hiện hành của tài khoản bị đổi vai trò bị thu hồi tức thì (trừ phiên của chính Quản trị viên đang thao tác); nhật ký kiểm toán được ghi nhận. |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Quản lý Vai trò & Phân quyền** (Thẻ 2: Gán vai trò người dùng).<br>2. Hệ thống hiển thị danh sách tài khoản kèm các nhãn vai trò và phạm vi Khoa hiện tại.<br>3. Quản trị viên tìm kiếm, chọn một tài khoản người dùng và thêm/gỡ các vai trò phù hợp.<br>4. Đối với vai trò **Trưởng khoa**, Quản trị viên chọn một Khoa phụ trách cụ thể; đối với các vai trò toàn trường khác, hệ thống tự động đặt phạm vi **Toàn trường**.<br>5. Quản trị viên nhấn **Lưu phân quyền**.<br>6. Hệ thống kiểm tra đầy đủ các ràng buộc an toàn (không rỗng, không leo thang quyền Sinh viên, bắt buộc chọn Khoa cho Trưởng khoa, không tự gỡ quyền Quản trị viên hoặc gỡ Quản trị viên cuối cùng).<br>7. Hệ thống ghi đè danh sách vai trò, xóa bộ nhớ đệm quyền, thu hồi toàn bộ phiên đăng nhập cũ của tài khoản bị thay đổi, ghi nhật ký và cập nhật ngay nhãn vai trò cùng số lượng tài khoản trên giao diện. |
| **Alternative Flow** | **3a. Chuyển hẳn vai trò Giảng viên sang Phòng Đào tạo:** Khi Quản trị viên gỡ vai trò `GIANG_VIEN` và gán `PHONG_DAO_TAO`, người dùng đó ngay lập tức bị thu hồi phiên cũ, không thể đăng nhập cổng Giảng viên nữa, mất menu điểm danh và nhận menu cùng quyền của Phòng Đào tạo.<br>**3b. Kiêm nhiệm đa vai trò cho Giảng viên:** Quản trị viên giữ `GIANG_VIEN` và gán thêm `ADMIN` hoặc `TRUONG_KHOA` → Tài khoản sở hữu hợp của cả hai tập quyền ngay sau khi đăng nhập lại.<br>**7a. Quản trị viên tự cập nhật phân quyền của chính mình (nhưng vẫn giữ quyền Quản trị):** Giao diện tự đồng bộ lại thông tin vai trò, quyền hạn và thanh menu mà không ngắt phiên hiện tại. |
| **Exceptional Flow** | **6a.** Gửi danh sách vai trò rỗng (gỡ trắng toàn bộ vai trò của tài khoản) → Hệ thống từ chối thao tác và khóa nút gỡ khi tài khoản chỉ còn 1 vai trò (`422`).<br>**6b.** Cố tình gán vai trò quản trị hoặc vận hành cho tài khoản **Sinh viên** → Hệ thống từ chối với thông báo giới hạn vai trò Sinh viên (`422 STUDENT_ROLE_RESTRICTED`) và vô hiệu hóa các lựa chọn vai trò khác trên giao diện.<br>**6c.** Chọn vai trò **Trưởng khoa** nhưng chưa chọn Khoa phụ trách → Hệ thống từ chối lưu và hiển thị cảnh báo bắt buộc chọn phạm vi Khoa (`422 FACULTY_SCOPE_REQUIRED`).<br>**6d.** Quản trị viên tự gỡ vai trò `ADMIN` của chính mình hoặc gỡ vai trò `ADMIN` khỏi tài khoản Quản trị viên hoạt động cuối cùng → Hệ thống chặn thao tác (`409 ADMIN_LOCKOUT_PREVENTED`). |
| **Priority** | 1 (Critical) |

---

### PHÂN HỆ 3: DANH MỤC KHOA & NGÀNH (`KHOA`, `NGH`)

#### KHOA-01..05. Quản lý Khoa đào tạo (Xem danh sách, Xem chi tiết, Tạo mới, Cập nhật, Xóa mềm)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý danh mục Khoa đào tạo (CRUD) |
| **UC ID** | KHOA-01 .. KHOA-05 |
| **Description** | Cho phép xem danh sách Khoa (`KHOA-01`), xem chi tiết Khoa (`KHOA-02`), tạo mới Khoa (`KHOA-03`), cập nhật thông tin & trạng thái Khoa (`KHOA-04`) và xóa mềm Khoa (`KHOA-05`). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Dữ liệu Khoa được cập nhật chính xác và ghi nhận vào nhật ký hệ thống. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`KHOA-01`, `KHOA-02`):** Người dùng tra cứu danh sách các Khoa, tìm kiếm theo mã/tên khoa, lọc theo trạng thái và xem thông tin chi tiết.<br>2. **Tạo mới (`KHOA-03`):** Quản trị viên nhập Mã khoa, Tên khoa, Mô tả, Trạng thái hoạt động và nhấn Lưu; hệ thống kiểm tra trùng mã khoa và tạo bản ghi mới.<br>3. **Cập nhật (`KHOA-04`):** Quản trị viên sửa tên khoa, mô tả hoặc bật/tắt trạng thái hoạt động của Khoa.<br>4. **Xóa mềm (`KHOA-05`):** Quản trị viên chọn xóa Khoa và xác nhận; hệ thống kiểm tra Khoa không còn Ngành hay Môn học trực thuộc rồi thực hiện xóa mềm. |
| **Alternative Flow** | **1a.** Kết hợp tìm kiếm từ khóa, lọc trạng thái và phân trang trên danh sách Khoa. |
| **Exceptional Flow** | **2a/3a.** Mã khoa đã tồn tại (kể cả trên bản ghi đã xóa mềm trước đó) → Hệ thống từ chối và báo lỗi trùng mã.<br>**4a.** Khoa vẫn còn Ngành đào tạo hoặc Môn học đang trực thuộc → Hệ thống chặn xóa và thông báo không thể xóa Khoa còn dữ liệu phụ thuộc. |
| **Priority** | 2 (High) |

#### NGH-01..05. Quản lý Ngành đào tạo (Xem danh sách, Xem chi tiết, Tạo mới, Cập nhật, Xóa mềm)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý danh mục Ngành đào tạo (CRUD) |
| **UC ID** | NGH-01 .. NGH-05 |
| **Description** | Cho phép xem danh sách Ngành (`NGH-01`), xem chi tiết Ngành (`NGH-02`), tạo mới Ngành trực thuộc Khoa (`NGH-03`), cập nhật Ngành & trạng thái (`NGH-04`) và xóa mềm Ngành (`NGH-05`). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem) |
| **Pre-condition** | Đã tồn tại ít nhất một Khoa đang hoạt động trong hệ thống. |
| **Post-condition** | Ngành đào tạo được lưu trữ đúng dưới Khoa chủ quản và ghi nhật ký hệ thống. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`NGH-01`, `NGH-02`):** Người dùng xem danh sách Ngành, lọc theo Khoa chủ quản, tìm kiếm theo mã/tên ngành.<br>2. **Tạo mới (`NGH-03`):** Quản trị viên chọn Khoa chủ quản, nhập Mã ngành, Tên ngành, Mô tả và nhấn Lưu.<br>3. **Cập nhật (`NGH-04`):** Quản trị viên chỉnh sửa thông tin Ngành, Khoa chủ quản hoặc trạng thái hoạt động.<br>4. **Xóa mềm (`NGH-05`):** Quản trị viên xác nhận xóa mềm Ngành khi Ngành chưa có Lớp hành chính, Giảng viên hay CTĐT phụ thuộc. |
| **Alternative Flow** | **1a.** Lọc danh sách Ngành theo một Khoa cụ thể khi chọn trong các biểu mẫu Lớp hành chính, Giảng viên hoặc CTĐT. |
| **Exceptional Flow** | **2a/3a.** Trùng Mã ngành hoặc trùng Tên ngành trong cùng một Khoa → Hệ thống từ chối lưu và báo lỗi.<br>**4a.** Ngành đang có Lớp hành chính, Giảng viên hoặc Chương trình đào tạo gắn kèm → Hệ thống chặn xóa mềm và thông báo lý do. |
| **Priority** | 2 (High) |

---

### PHÂN HỆ 4: QUẢN LÝ SINH VIÊN, GIẢNG VIÊN & LỚP HÀNH CHÍNH (`SV`, `GV`, `LHC`)

#### SV-01. Xem danh sách Sinh viên
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem danh sách Sinh viên |
| **UC ID** | SV-01 |
| **Description** | Cho phép Quản trị viên xem toàn bộ danh sách sinh viên toàn trường, và cho phép Giảng viên xem danh sách các sinh viên đang theo học trong các lớp học phần do giảng viên đó phụ trách. |
| **Người dùng** | Quản trị viên, Giảng viên |
| **Pre-condition** | Người dùng đã đăng nhập với vai trò Quản trị viên hoặc Giảng viên. |
| **Post-condition** | Danh sách sinh viên trong phạm vi quyền hạn được hiển thị. |
| **Basic Flow** | 1. Người dùng mở chức năng **Quản lý Sinh viên**.<br>2. Hệ thống xác định phạm vi dữ liệu theo vai trò người dùng.<br>3. Hệ thống lấy danh sách sinh viên kèm thông tin Lớp hành chính, Ngành, Khoa và trạng thái.<br>4. Hệ thống hiển thị danh sách sinh viên có phân trang. |
| **Alternative Flow** | **4a. Tìm kiếm:** Tìm theo Mã sinh viên, Họ và tên, Email hoặc Số điện thoại.<br>**4b. Lọc:** Lọc theo Lớp hành chính, Khóa học, Ngành, Giới tính, Trạng thái hoạt động hoặc khoảng Ngày sinh.<br>**4c. Sắp xếp & Phân trang:** Sắp xếp theo mã SV, họ tên, ngày sinh và chuyển trang. |
| **Exceptional Flow** | **2a.** Người dùng là Sinh viên truy cập danh sách sinh viên → Hệ thống từ chối quyền truy cập. |
| **Priority** | 1 (Critical) |

#### SV-02. Xem chi tiết hồ sơ Sinh viên
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem chi tiết hồ sơ Sinh viên |
| **UC ID** | SV-02 |
| **Description** | Cho phép xem thông tin chi tiết của một hồ sơ sinh viên theo đúng phạm vi quyền (Quản trị viên xem mọi sinh viên; Giảng viên xem sinh viên thuộc lớp mình dạy; Sinh viên chỉ xem hồ sơ của chính mình). |
| **Người dùng** | Quản trị viên, Giảng viên, Sinh viên |
| **Pre-condition** | Hồ sơ sinh viên tồn tại và chưa bị xóa mềm. |
| **Post-condition** | Thông tin chi tiết của sinh viên được hiển thị theo đúng quyền. |
| **Basic Flow** | 1. Người dùng chọn một sinh viên để xem chi tiết.<br>2. Hệ thống kiểm tra quyền được phép xem hồ sơ sinh viên đó.<br>3. Hệ thống hiển thị thông tin sinh viên gồm Mã SV, Họ tên, Email, Số điện thoại, Ngày sinh, Giới tính, Địa chỉ, Lớp hành chính, Ngành, Khoa và Ảnh đại diện. |
| **Alternative Flow** | **3a.** Người xem là Giảng viên → Hệ thống chỉ hiển thị các thông tin phục vụ liên hệ học vụ (Mã SV, Họ tên, Email, Số điện thoại, Lớp hành chính) và ẩn các thông tin nhạy cảm cá nhân (Địa chỉ, Ngày sinh, Trạng thái tài khoản). |
| **Exceptional Flow** | **2a.** Giảng viên chọn xem sinh viên không thuộc bất kỳ lớp học phần nào mình dạy, hoặc Sinh viên xem hồ sơ của sinh viên khác → Hệ thống từ chối truy cập.<br>**2b.** Sinh viên không tồn tại → Hệ thống thông báo không tìm thấy. |
| **Priority** | 2 (High) |

#### SV-03. Tạo mới Sinh viên
| Mục | Nội dung |
|---|---|
| **UC Name** | Tạo mới Sinh viên |
| **UC ID** | SV-03 |
| **Description** | Cho phép Quản trị viên tạo hồ sơ sinh viên mới (kèm tùy chọn tải ảnh đại diện từ máy tính hoặc nhập URL ảnh) và tự động khởi tạo tài khoản đăng nhập cổng Sinh viên. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập. |
| **Post-condition** | Hồ sơ sinh viên và tài khoản người dùng (`vai_tro = SINH_VIEN`) được tạo đồng bộ; mật khẩu ban đầu được hiển thị một lần cho Quản trị viên. |
| **Basic Flow** | 1. Quản trị viên chọn **Thêm sinh viên**.<br>2. Hệ thống hiển thị biểu mẫu gồm Mã sinh viên, Họ và tên, Email đăng nhập, Số điện thoại, Ngày sinh, Giới tính, Lớp hành chính, Trạng thái tài khoản, Địa chỉ và Ảnh đại diện.<br>3. Quản trị viên nhập thông tin sinh viên, tùy chọn chọn tệp ảnh đại diện từ máy tính hoặc dán URL ảnh, rồi nhấn **Tạo sinh viên**.<br>4. Hệ thống kiểm tra tính hợp lệ và tính duy nhất của Mã sinh viên và Email.<br>5. Hệ thống tạo đồng thời tài khoản đăng nhập và hồ sơ sinh viên, sinh mật khẩu ban đầu và hiển thị hộp thoại mật khẩu cho Quản trị viên sao chép. |
| **Alternative Flow** | **3a.** Quản trị viên chưa chọn Lớp hành chính → Sinh viên được tạo ở trạng thái "Chưa xếp lớp" và có thể gán lớp sau. |
| **Exceptional Flow** | **4a.** Mã sinh viên đã tồn tại (kể cả của sinh viên đã xóa mềm) → Hệ thống từ chối và báo lỗi trùng Mã sinh viên.<br>**4b.** Email đã được sử dụng bởi một tài khoản khác trong hệ thống → Hệ thống từ chối và báo lỗi trùng Email. |
| **Priority** | 1 (Critical) |

#### SV-04. Cập nhật Sinh viên (bao gồm Trạng thái & Ảnh đại diện)
| Mục | Nội dung |
|---|---|
| **UC Name** | Cập nhật Sinh viên (bao gồm Trạng thái & Ảnh đại diện) |
| **UC ID** | SV-04 |
| **Description** | Cho phép Quản trị viên cập nhật thông tin hồ sơ sinh viên, điều chuyển lớp hành chính, thay đổi trạng thái hoạt động/khóa và cập nhật ảnh đại diện (chọn tệp từ máy tính hoặc nhập URL ảnh). |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; hồ sơ sinh viên tồn tại và chưa bị xóa mềm. |
| **Post-condition** | Hồ sơ sinh viên và tài khoản đăng nhập liên kết (Họ tên, Email, Trạng thái, Ảnh đại diện) được cập nhật đồng bộ. |
| **Basic Flow** | 1. Quản trị viên chọn **Sửa** trên một sinh viên.<br>2. Hệ thống hiển thị thông tin hiện tại của sinh viên kèm ảnh đại diện xem trước.<br>3. Quản trị viên chỉnh sửa các trường thông tin, thay đổi Lớp hành chính, Trạng thái tài khoản và cập nhật Ảnh đại diện (chọn ảnh từ máy tính, nhập URL ảnh hoặc gỡ ảnh).<br>4. Quản trị viên nhấn **Lưu thay đổi**.<br>5. Hệ thống kiểm tra dữ liệu, cập nhật đồng bộ hồ sơ sinh viên cùng tài khoản người dùng liên kết, ghi nhật ký và thông báo thành công. |
| **Alternative Flow** | **3a.** Quản trị viên chuyển trạng thái sang **Đã khóa** → Hệ thống khóa cả hồ sơ sinh viên lẫn tài khoản đăng nhập và thu hồi toàn bộ phiên đăng nhập của sinh viên đó. |
| **Exceptional Flow** | **5a.** Mã sinh viên hoặc Email sửa thành giá trị đã trùng với người khác → Hệ thống từ chối lưu và thông báo lỗi.<br>**5b.** Tệp ảnh tải từ máy không đúng định dạng ảnh hoặc vượt quá 5 MB → Hệ thống báo lỗi và không cho phép lưu tệp đó. |
| **Priority** | 2 (High) |

#### SV-05 & SV-06. Xóa mềm Sinh viên & Thao tác hàng loạt Sinh viên
| Mục | Nội dung |
|---|---|
| **UC Name** | Xóa mềm Sinh viên & Thao tác hàng loạt Sinh viên |
| **UC ID** | SV-05, SV-06 |
| **Description** | Cho phép Quản trị viên xóa mềm một sinh viên (`SV-05`) hoặc thực hiện khóa/mở khóa, xóa mềm hàng loạt sinh viên (`SV-06`). |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; sinh viên tồn tại và chưa bị xóa mềm. |
| **Post-condition** | Sinh viên hợp lệ được xóa mềm (đồng bộ cùng tài khoản `users`) hoặc đổi trạng thái hoạt động; ghi nhận nhật ký hệ thống. |
| **Basic Flow** | 1. Quản trị viên chọn **Xóa** một sinh viên (hoặc tích chọn nhiều sinh viên và chọn thao tác hàng loạt).<br>2. Hệ thống yêu cầu xác nhận.<br>3. Quản trị viên xác nhận thao tác.<br>4. Hệ thống kiểm tra điều kiện ràng buộc học vụ của từng sinh viên, thực hiện xóa mềm (hoặc đổi trạng thái) đồng bộ trên cả hồ sơ sinh viên và tài khoản người dùng, thu hồi phiên đăng nhập và ghi nhật ký.<br>5. Hệ thống thông báo kết quả thực hiện. |
| **Alternative Flow** | **3a.** Quản trị viên hủy xác nhận → Hệ thống không thay đổi dữ liệu. |
| **Exceptional Flow** | **4a.** Sinh viên vẫn đang có đăng ký học phần hoạt động (`ACTIVE`) thuộc học kỳ chưa đóng (`UPCOMING` hoặc `ONGOING`) → Hệ thống từ chối xóa sinh viên đó và thông báo sinh viên còn đăng ký đang học. |
| **Priority** | 2 (High) |

#### GV-01..06. Quản lý Giảng viên (Xem danh sách, Xem chi tiết, Tạo mới, Cập nhật kèm Ảnh, Xóa mềm & Hàng loạt)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý hồ sơ Giảng viên (CRUD & Thao tác hàng loạt) |
| **UC ID** | GV-01 .. GV-06 |
| **Description** | Cho phép xem danh sách Giảng viên (`GV-01`), xem chi tiết Giảng viên (`GV-02`), tạo mới Giảng viên kèm cấp tài khoản (`GV-03`), cập nhật Giảng viên kèm Trạng thái & Ảnh đại diện từ máy/URL (`GV-04`), xóa mềm Giảng viên (`GV-05`) và khóa/xóa hàng loạt (`GV-06`). |
| **Người dùng** | Quản trị viên (Toàn quyền), Giảng viên (Xem & Tự sửa SĐT/Ảnh), Sinh viên (Xem thông tin liên hệ) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Hồ sơ giảng viên và tài khoản `GIANG_VIEN` liên kết được cập nhật đồng bộ. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`GV-01`, `GV-02`):** Tìm kiếm theo Mã GV, Họ tên, Email, SĐT; lọc theo Ngành, Khoa, Trạng thái. (Sinh viên chỉ thấy khối thông tin liên hệ của giảng viên).<br>2. **Tạo mới (`GV-03`):** Quản trị viên nhập Mã GV, Họ tên, Email, SĐT, chọn Ngành chuyên môn, tải Ảnh đại diện từ máy tính hoặc nhập URL ảnh và nhấn Tạo; hệ thống tạo tài khoản `GIANG_VIEN` đồng bộ và hiển thị mật khẩu ban đầu một lần.<br>3. **Cập nhật (`GV-04`):** Quản trị viên sửa thông tin giảng viên, ngành chuyên môn, trạng thái tài khoản và ảnh đại diện (từ máy tính hoặc URL).<br>4. **Xóa mềm & Hàng loạt (`GV-05`, `GV-06`):** Quản trị viên xác nhận xóa mềm hoặc khóa/mở khóa hàng loạt giảng viên; hệ thống kiểm tra giảng viên không còn phụ trách lớp học phần ở học kỳ chưa đóng rồi xóa mềm đồng bộ hồ sơ và tài khoản. |
| **Alternative Flow** | **3a.** Giảng viên tự cập nhật hồ sơ của chính mình → Hệ thống chỉ cho phép cập nhật Số điện thoại và Ảnh đại diện (từ máy/URL), giữ nguyên Mã GV, Họ tên, Email, Ngành. |
| **Exceptional Flow** | **2a/3b.** Trùng Mã giảng viên hoặc trùng Email → Hệ thống từ chối và thông báo lỗi.<br>**4a.** Giảng viên đang phụ trách ít nhất một lớp học phần thuộc học kỳ chưa đóng → Hệ thống chặn xóa và thông báo cần gỡ hoặc chuyển giảng viên khỏi lớp trước. |
| **Priority** | 1 (Critical) |

#### LHC-01..06. Quản lý Lớp hành chính & Biên chế Sinh viên vào lớp
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Lớp hành chính & Gán/Gỡ Sinh viên (CRUD) |
| **UC ID** | LHC-01 .. LHC-06 |
| **Description** | Cho phép xem danh sách Lớp hành chính (`LHC-01`), xem chi tiết lớp và danh sách sinh viên trong lớp (`LHC-02`), tạo mới lớp hành chính (`LHC-03`), cập nhật lớp & trạng thái (`LHC-04`), xóa mềm lớp (`LHC-05`) và gán/gỡ sinh viên vào/khỏi lớp hành chính (`LHC-06`). |
| **Người dùng** | Quản trị viên (Toàn quyền), Giảng viên (Xem lớp hành chính có sinh viên mình đang dạy) |
| **Pre-condition** | Đã có danh mục Ngành đào tạo trong hệ thống. |
| **Post-condition** | Thông tin lớp hành chính và danh sách sinh viên trực thuộc lớp được cập nhật chính xác. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`LHC-01`, `LHC-02`):** Lọc lớp theo Ngành, Khóa học, Năm nhập học, Trạng thái; mở chi tiết lớp để xem sĩ số và danh sách sinh viên thuộc lớp.<br>2. **Tạo mới & Cập nhật (`LHC-03`, `LHC-04`):** Quản trị viên nhập Mã lớp (VD: `68PM2`), Tên lớp, Khóa học (`K68`), chọn Ngành, Năm nhập học (`2026`), Mô tả, Trạng thái và lưu lại.<br>3. **Gán / Gỡ Sinh viên (`LHC-06`):** Tại màn chi tiết lớp hành chính, Quản trị viên chọn một hoặc nhiều sinh viên để thêm vào lớp, hoặc chọn gỡ sinh viên ra khỏi lớp.<br>4. **Xóa mềm (`LHC-05`):** Quản trị viên xóa mềm lớp hành chính khi lớp không còn sinh viên nào. |
| **Alternative Flow** | **1a.** Người dùng là Giảng viên → Hệ thống chỉ hiển thị các lớp hành chính có ít nhất một sinh viên đang đăng ký học trong lớp học phần do giảng viên đó giảng dạy. |
| **Exceptional Flow** | **2a.** Trùng Mã lớp hành chính → Hệ thống từ chối lưu.<br>**4a.** Lớp hành chính vẫn còn sinh viên đang trực thuộc → Hệ thống chặn xóa mềm và yêu cầu chuyển hoặc gỡ sinh viên trước. |
| **Priority** | 2 (High) |

---

### PHÂN HỆ 5: MÔN HỌC, CHƯƠNG TRÌNH ĐÀO TẠO, HỌC KỲ & PHÒNG HỌC (`MH`, `CTDT`, `HK`, `PH`)

#### MH-01..05. Quản lý Môn học (Xem danh sách, Xem chi tiết, Tạo mới, Cập nhật, Xóa mềm & Hàng loạt)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý danh mục Môn học (CRUD — Ràng buộc duy nhất Mã môn và Tên môn) |
| **UC ID** | MH-01 .. MH-05 |
| **Description** | Cho phép xem danh sách Môn học (`MH-01`), xem chi tiết (`MH-02`), tạo mới (`MH-03`), cập nhật & đổi trạng thái (`MH-04`), xóa mềm và thao tác hàng loạt (`MH-05`). Đặc biệt đảm bảo cả **Mã môn** và **Tên môn** đều là duy nhất để không xảy ra trùng tên môn học trong chương trình đào tạo. |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Môn học được lưu với Mã môn và Tên môn duy nhất toàn hệ thống. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`MH-01`, `MH-02`):** Tìm kiếm theo mã môn hoặc tên môn; lọc theo Khoa quản lý, Số tín chỉ và Trạng thái.<br>2. **Tạo mới (`MH-03`):** Quản trị viên nhập Mã môn, Tên môn, Số tín chỉ (từ 1 đến 10), chọn Khoa phụ trách, Mô tả và nhấn Lưu.<br>3. **Cập nhật (`MH-04`):** Quản trị viên chỉnh sửa thông tin môn học hoặc bật/tắt trạng thái hoạt động.<br>4. **Xóa mềm & Hàng loạt (`MH-05`):** Quản trị viên xóa mềm hoặc đổi trạng thái một/nhiều môn học chưa có lớp học phần đang hoạt động. |
| **Alternative Flow** | **2a.** Đối với các môn học nhiều học phần nối tiếp nhau, Quản trị viên đặt tên phân biệt rõ cấp độ (ví dụ: *Vật lý 1*, *Vật lý 2* hoặc *Giải tích 1*, *Giải tích 2*). |
| **Exceptional Flow** | **2b/3a.** Mã môn bị trùng → Hệ thống từ chối và báo lỗi trùng Mã môn.<br>**2c/3b.** Tên môn học bị trùng với một môn đã có → Hệ thống từ chối và thông báo: *"Tên môn học này đã tồn tại (các học phần tiếp nối cần đặt tên phân biệt, ví dụ: Vật lý 1, Vật lý 2)."*<br>**4a.** Môn học đã được mở lớp học phần hoặc đang gắn trong CTĐT/Lịch thi → Hệ thống chặn xóa mềm. |
| **Priority** | 1 (Critical) |

#### CTDT-01..06. Quản lý Chương trình đào tạo & Phân bổ Môn học theo kỳ
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Chương trình đào tạo & Khung môn học (CRUD) |
| **UC ID** | CTDT-01 .. CTDT-06 |
| **Description** | Cho phép xem danh sách CTĐT (`CTDT-01`), xem chi tiết khung môn theo từng học kỳ (`CTDT-02`), tạo mới CTĐT cho một cặp Ngành × Khóa (`CTDT-03`), cập nhật thông tin CTĐT (`CTDT-04`), xóa mềm CTĐT (`CTDT-05`) và quản lý danh sách môn học trong CTĐT (`CTDT-06`: thêm môn, gán kỳ thứ 1..10, đánh dấu bắt buộc/tự chọn, gỡ môn). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem) |
| **Pre-condition** | Đã có danh mục Ngành đào tạo và danh mục Môn học. |
| **Post-condition** | Mỗi cặp `(Ngành, Khóa học)` có duy nhất một CTĐT chuẩn; mỗi môn học chỉ xuất hiện tối đa một lần trong một CTĐT. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`CTDT-01`, `CTDT-02`):** Lọc CTĐT theo Ngành, Khóa học; xem tổng số tín chỉ, số môn và bảng phân bổ môn học theo từng kỳ thứ.<br>2. **Tạo mới & Cập nhật CTĐT (`CTDT-03`, `CTDT-04`):** Quản trị viên nhập Mã CTĐT (VD: `CT-KTPM-K68`), Tên chương trình, chọn Ngành, nhập Khóa học (`K68`), Số năm đào tạo (`4.0`), Tổng số học kỳ (`8`) và Lưu.<br>3. **Quản lý môn trong CTĐT (`CTDT-06`):** Quản trị viên chọn môn học từ danh mục để thêm vào CTĐT, gán Kỳ thứ dự kiến (1..10) và loại môn (Bắt buộc / Tự chọn), hoặc sửa kỳ thứ / gỡ môn khỏi chương trình.<br>4. **Xóa mềm (`CTDT-05`):** Quản trị viên xóa mềm CTĐT khi không còn sử dụng. |
| **Alternative Flow** | **3a.** Quản trị viên thêm môn tự chọn nhưng chưa ấn định học kỳ cố định (`Kỳ thứ = Chưa gán`) → Hệ thống vẫn lưu môn trong khung CTĐT nhưng không tự động đưa vào danh sách mở lớp theo kỳ tự động. |
| **Exceptional Flow** | **2a.** Tạo CTĐT thứ hai cho cùng một Ngành và cùng một Khóa học đã có CTĐT → Hệ thống từ chối do mỗi Ngành × Khóa chỉ có một chương trình khung.<br>**3b.** Thêm một môn học đã có sẵn trong chính CTĐT đó (kể cả ở kỳ thứ khác) → Hệ thống chặn thao tác vì một môn học không thể học trùng hai lần trong cùng một chương trình đào tạo. |
| **Priority** | 1 (Critical) |

#### HK-01..05. Quản lý Học kỳ & Chuyển trạng thái vòng đời học kỳ
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Học kỳ & Vòng đời Học kỳ một chiều (CRUD) |
| **UC ID** | HK-01 .. HK-05 |
| **Description** | Cho phép xem danh sách Học kỳ (`HK-01`), xem chi tiết (`HK-02`), tạo mới Học kỳ (`HK-03`), cập nhật mốc thời gian & chuyển trạng thái vòng đời một chiều `Sắp diễn ra (UPCOMING) → Đang diễn ra (ONGOING) → Đã đóng (CLOSED)` (`HK-04`) và xóa mềm Học kỳ (`HK-05`). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Tại mọi thời điểm chỉ có tối đa 1 học kỳ `ONGOING`; khi một học kỳ chuyển sang `CLOSED`, toàn bộ dữ liệu học vụ thuộc học kỳ đó chuyển sang chế độ chỉ đọc vĩnh viễn đối với mọi vai trò. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`HK-01`, `HK-02`):** Xem các học kỳ kèm năm học, kỳ thứ (1, 2, 3), ngày bắt đầu/kết thúc, thời gian mở/đóng đăng ký học phần, ngày mở nhập điểm và trạng thái.<br>2. **Tạo mới (`HK-03`):** Quản trị viên nhập Mã học kỳ (`2026-1`), Tên học kỳ, Năm học (`2026-2027`), Kỳ thứ (`1..3`), Ngày bắt đầu, Ngày kết thúc, Ngày bắt đầu nhập điểm, Thời điểm mở và đóng đăng ký học phần.<br>3. **Cập nhật & Đổi trạng thái (`HK-04`):** Quản trị viên điều chỉnh các mốc ngày hợp lệ hoặc chuyển trạng thái học kỳ theo chiều tiến (`UPCOMING → ONGOING` hoặc `ONGOING → CLOSED`).<br>4. **Xóa mềm (`HK-05`):** Quản trị viên xóa mềm học kỳ khi học kỳ chưa đóng và chưa có lớp học phần nào. |
| **Alternative Flow** | **2a.** Khi tạo mới học kỳ, hệ thống tự động khởi tạo bản cấu hình quy đổi điểm riêng cho học kỳ đó từ bộ cấu hình mặc định của trường. |
| **Exceptional Flow** | **2b/3a.** Ngày kết thúc trước ngày bắt đầu, thời điểm đóng đăng ký trước thời điểm mở đăng ký, hoặc khoảng thời gian học kỳ chồng lấn với một học kỳ khác → Hệ thống từ chối và báo lỗi.<br>**3b.** Chuyển một học kỳ sang `ONGOING` khi đang có một học kỳ khác ở trạng thái `ONGOING`, hoặc cố chuyển ngược trạng thái từ `CLOSED` về `ONGOING`/`UPCOMING` → Hệ thống từ chối thao tác.<br>**4a.** Xóa học kỳ đã `CLOSED` hoặc học kỳ đã có lớp học phần → Hệ thống chặn xóa. |
| **Priority** | 1 (Critical) |

#### PH-01..05. Quản lý Phòng học & Khung tiết học
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Phòng học & Xem Khung tiết học (CRUD) |
| **UC ID** | PH-01 .. PH-05 |
| **Description** | Cho phép xem danh sách Phòng học và bảng Khung tiết học 1–15 (`PH-01`), xem chi tiết Phòng học (`PH-02`), tạo mới Phòng học (`PH-03`), cập nhật Phòng học & trạng thái (`PH-04`), xóa mềm và thao tác hàng loạt (`PH-05`). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên (Xem phòng & khung tiết), Sinh viên (Xem khung tiết) |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Danh mục Phòng học với sức chứa chuẩn được lưu trữ phục vụ xếp lịch học và lịch thi. |
| **Basic Flow** | 1. **Xem danh sách & Chi tiết (`PH-01`, `PH-02`):** Tìm kiếm theo mã phòng, tên phòng; lọc theo sức chứa tối thiểu và trạng thái hoạt động.<br>2. **Tạo mới & Cập nhật (`PH-03`, `PH-04`):** Quản trị viên nhập Mã phòng, Tên phòng, Sức chứa (`> 0`) và Trạng thái hoạt động.<br>3. **Xóa mềm & Hàng loạt (`PH-05`):** Quản trị viên xóa mềm hoặc đổi trạng thái một/nhiều phòng học không còn buổi học sắp diễn ra. |
| **Alternative Flow** | Không có. |
| **Exceptional Flow** | **2a.** Trùng Mã phòng hoặc Sức chứa nhỏ hơn hoặc bằng 0 → Hệ thống báo lỗi.<br>**3a.** Phòng học đang được gán cho buổi học hoặc lịch thi của học kỳ chưa đóng → Hệ thống chặn xóa mềm. |
| **Priority** | 2 (High) |

---

### PHÂN HỆ 6: TỔ CHỨC LỚP HỌC PHẦN, LỊCH HỌC & LỊCH THI (`LHP`, `BH`, `LT`)

#### LHP-01 & LHP-02. Xem danh sách và Chi tiết Lớp học phần (Kèm Bộ lọc Tìm kiếm)
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem danh sách và Chi tiết Lớp học phần |
| **UC ID** | LHP-01, LHP-02 |
| **Description** | Cho phép tra cứu danh sách lớp học phần thông qua các bộ lọc kết hợp tìm kiếm (Học kỳ, Môn học, Giảng viên, Trạng thái, Từ khóa) (`LHP-01`) và xem chi tiết thông tin lớp, lịch buổi học, danh sách sinh viên đăng ký (`LHP-02`). |
| **Người dùng** | Quản trị viên, Giảng viên, Sinh viên |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Danh sách và chi tiết lớp học phần hiển thị đúng theo phạm vi vai trò. |
| **Basic Flow** | 1. Người dùng mở màn hình **Lớp học phần** (`LHP-01`).<br>2. Người dùng gõ tìm kiếm trực tiếp ngay trong các ô chọn **Học kỳ**, **Môn học**, **Giảng viên** hoặc nhập từ khóa mã lớp.<br>3. Hệ thống hiển thị danh sách lớp học phần khớp điều kiện kèm sĩ số hiện tại / sĩ số tối đa, giảng viên phụ trách và trạng thái.<br>4. Người dùng chọn một lớp học phần để xem chi tiết (`LHP-02`); hệ thống hiển thị các tab Thông tin chung, Danh sách sinh viên, Lịch buổi học, Điểm danh và Bảng điểm tùy theo vai trò. |
| **Alternative Flow** | **4a.** Người xem là Sinh viên → Hệ thống chỉ hiển thị 3 tab cơ bản (Thông tin lớp, Danh sách sinh viên, Lịch học), ẩn các tab quản trị Điểm danh và Nhập điểm. |
| **Exceptional Flow** | **4b.** Lớp học phần không tồn tại hoặc đã bị xóa mềm → Hệ thống báo không tìm thấy lớp học phần. |
| **Priority** | 1 (Critical) |

#### LHP-03, LHP-05 & LHP-06. Tạo thủ công, Cập nhật, Phân công Giảng viên & Xóa mềm Lớp học phần
| Mục | Nội dung |
|---|---|
| **UC Name** | Tạo mới thủ công, Cập nhật, Phân công Giảng viên & Xóa mềm Lớp học phần |
| **UC ID** | LHP-03, LHP-05, LHP-06 |
| **Description** | Cho phép Quản trị viên mở một lớp học phần đơn lẻ (`LHP-03`), cập nhật thông tin lớp, gán/đổi/gỡ giảng viên phụ trách, đổi trạng thái lớp (`OPEN`, `CLOSED`, `CANCELLED`) (`LHP-05`) hoặc xóa mềm lớp học phần (`LHP-06`). |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Học kỳ của lớp học phần chưa ở trạng thái Đã đóng (`CLOSED`). |
| **Post-condition** | Lớp học phần được tạo/cập nhật/xóa mềm; khi gán hoặc thay đổi giảng viên phụ trách, hệ thống tự động phát thông báo tới giảng viên liên quan. |
| **Basic Flow** | 1. **Tạo mới (`LHP-03`):** Quản trị viên chọn Học kỳ, Môn học, Giảng viên phụ trách (tùy chọn), nhập Mã lớp học phần, Sĩ số tối đa (`> 0`), Trạng thái và nhấn Lưu.<br>2. **Cập nhật & Phân công GV (`LHP-05`):** Quản trị viên sửa sĩ số tối đa, gán hoặc thay đổi giảng viên phụ trách, hoặc chuyển trạng thái lớp học phần.<br>3. **Xóa mềm (`LHP-06`):** Quản trị viên chọn xóa lớp học phần và xác nhận; hệ thống kiểm tra lớp chưa có đăng ký/điểm ràng buộc và thực hiện xóa mềm lớp cùng các buổi học của lớp đó. |
| **Alternative Flow** | **2a.** Quản trị viên thay đổi giảng viên phụ trách lớp → Hệ thống kiểm tra giảng viên mới không bị trùng lịch với các buổi học hiện có của lớp và gửi thông báo phân công cho giảng viên. |
| **Exceptional Flow** | **1a/2b.** Học kỳ đã đóng (`CLOSED`) → Hệ thống chặn mọi thao tác tạo, sửa, xóa lớp học phần.<br>**1b/2c.** Mã lớp học phần bị trùng trong cùng học kỳ → Hệ thống từ chối và báo lỗi trùng mã lớp.<br>**2d.** Giảng viên mới được gán bị trùng lịch dạy ở các buổi học đã xếp của lớp → Hệ thống từ chối gán và chỉ rõ buổi học bị trùng.<br>**3a.** Lớp học phần đang có sinh viên đăng ký `ACTIVE` hoặc đã có điểm → Hệ thống chặn xóa mềm. |
| **Priority** | 1 (Critical) |

#### LHP-04. Mở hàng loạt Lớp học phần theo Chương trình đào tạo
| Mục | Nội dung |
|---|---|
| **UC Name** | Mở hàng loạt Lớp học phần theo Chương trình đào tạo |
| **UC ID** | LHP-04 |
| **Description** | Cho phép Quản trị viên mở nhanh hàng loạt lớp học phần cho một Lớp hành chính dựa trên Chương trình đào tạo của Ngành × Khóa tương ứng, hỗ trợ tính kỳ thứ tự động hoặc tùy chỉnh kỳ thứ thủ công, gợi ý mã lớp `<Mã lớp HC>-<Mã môn>`, chọn giảng viên qua ô tìm kiếm và tự động bỏ qua nếu mã lớp học phần của lớp hành chính đó đã được mở trong kỳ. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | - Học kỳ dự kiến mở lớp chưa ở trạng thái Đã đóng (`CLOSED`).<br>- Đã có Lớp hành chính gắn với Ngành và Khóa học có Chương trình đào tạo đang áp dụng. |
| **Post-condition** | Các lớp học phần được tích chọn sẽ được khởi tạo ở trạng thái Mở (`OPEN`) cho học kỳ đã chọn; các mã lớp đã tồn tại của lớp hành chính đó được bỏ qua an toàn mà không ảnh hưởng tới việc mở cùng môn học đó cho các lớp hành chính/khóa khác. |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Mở lớp theo chương trình đào tạo**.<br>2. Quản trị viên chọn **Học kỳ mở lớp**, **Ngành**, **Khóa học** và **Lớp hành chính** áp dụng.<br>3. Hệ thống tự động xác định kỳ thứ theo tiến độ của khóa trong học kỳ đã chọn, tải danh sách các môn học thuộc kỳ thứ đó trong CTĐT, gợi ý Mã lớp học phần theo quy tắc `<Mã lớp HC>-<Mã môn>`, điền sẵn Sĩ số tối đa mặc định (`40`) và tự động tích chọn các môn chưa mở cho lớp hành chính này.<br>4. Quản trị viên có thể tích chọn/bỏ chọn từng môn, nhập sĩ số chung để áp dụng nhanh cho tất cả các môn, hoặc bấm **Thiết lập** trên từng môn để chỉnh Mã lớp, Sĩ số tối đa riêng và tìm kiếm chọn **Giảng viên phụ trách**.<br>5. Quản trị viên nhấn nút **Mở lớp học phần đã chọn**.<br>6. Hệ thống kiểm tra từng môn được chọn: tạo mới các lớp học phần chưa tồn tại, ghi nhận các lớp đã có sẵn vào danh sách bỏ qua, gửi thông báo cho giảng viên được phân công và hiển thị tổng kết số lớp đã tạo / số lớp đã bỏ qua. |
| **Alternative Flow** | **3a. Tùy chỉnh kỳ thứ thủ công:** Quản trị viên bật tùy chọn **Tùy chỉnh kỳ thứ thủ công** và chọn một kỳ thứ khác tiến độ tự động (ví dụ mở sớm hoặc mở bù môn của kỳ khác) → Hệ thống tải danh sách môn của kỳ thứ thủ công đó và vẫn cho phép mở lớp bình thường.<br>**6a. Mở cùng môn chung cho lớp hành chính khác:** Một môn học đại cương/cơ sở (ví dụ *Vật lý 1*) đã được mở cho lớp `68PM1` (`68PM1-VL101`), khi Quản trị viên chọn lớp hành chính `68PM2` thì hệ thống gợi ý mã `68PM2-VL101` và vẫn cho phép mở mới bình thường vì mã lớp học phần gắn theo từng lớp hành chính. |
| **Exceptional Flow** | **2a.** Học kỳ đang chọn ở trạng thái Đã đóng (`CLOSED`) → Hệ thống hiển thị cảnh báo học kỳ đã đóng và khóa nút mở lớp.<br>**3b.** Khóa học tính theo tiến độ tự động chưa nhập học hoặc đã vượt quá số kỳ của CTĐT (và Quản trị viên chưa bật tùy chỉnh kỳ thứ thủ công) → Hệ thống thông báo lý do và hướng dẫn bật tùy chỉnh kỳ thứ thủ công nếu muốn mở ngoài tiến độ.<br>**4a.** Không có môn nào được tích chọn hoặc có môn được chọn nhưng sĩ số tối đa nhỏ hơn 1 → Nút mở lớp bị vô hiệu hóa kèm thông báo hướng dẫn.<br>**6b.** Mã lớp học phần do Quản trị viên tự sửa bị trùng với một lớp học phần của môn khác đã có trong học kỳ → Hệ thống báo lỗi trùng mã lớp. |
| **Priority** | 1 (Critical) |

#### BH-01..05. Quản lý Buổi học, Sinh lịch định kỳ, Dạy bù & Thời khóa biểu
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản lý Buổi học, Sinh lịch định kỳ, Hủy/Mở lại/Dạy bù & Xem Thời khóa biểu |
| **UC ID** | BH-01 .. BH-05 |
| **Description** | Cho phép xem lịch buổi học & thời khóa biểu tuần (`BH-01`), tạo buổi học đơn lẻ (`BH-02`), sinh tự động chuỗi buổi học định kỳ theo tuần (`BH-03`), cập nhật/hủy/mở lại buổi học hoặc tạo buổi dạy bù liên kết buổi gốc (`BH-04`) và xóa mềm buổi học (`BH-05`). |
| **Người dùng** | Quản trị viên (CRUD & Xếp lịch), Giảng viên & Sinh viên (Xem lịch học/lịch dạy) |
| **Pre-condition** | Lớp học phần thuộc học kỳ chưa đóng (`CLOSED`); đã có danh mục Phòng học và Khung tiết học (1–15). |
| **Post-condition** | Buổi học được lưu không trùng phòng học và không trùng lịch giảng viên; mọi thay đổi/hủy/mở lại/dạy bù đều phát thông báo tới giảng viên và sinh viên của lớp. |
| **Basic Flow** | 1. **Xem lịch (`BH-01`):** Người dùng xem danh sách buổi học trong chi tiết lớp hoặc xem Thời khóa biểu tổng hợp theo tuần/học kỳ (lọc tự động theo lớp của Sinh viên, lớp dạy của Giảng viên, hoặc toàn trường đối với Quản trị viên).<br>2. **Tạo buổi lẻ (`BH-02`):** Quản trị viên chọn Ngày học (nằm trong khoảng ngày của học kỳ), Tiết bắt đầu – Tiết kết thúc, Phòng học, Hình thức học (`Lý thuyết`, `Thực hành`, `Trực tuyến`) và nhấn Lưu.<br>3. **Sinh lịch định kỳ (`BH-03`):** Quản trị viên chọn các Thứ trong tuần, Tiết bắt đầu – Tiết kết thúc, Phòng học, Hình thức và Khoảng ngày áp dụng; hệ thống tự động kiểm tra xung đột và sinh toàn bộ các buổi học tương ứng.<br>4. **Cập nhật / Hủy / Mở lại / Dạy bù (`BH-04`):** Quản trị viên đổi phòng/tiết học, hoặc chuyển trạng thái buổi học sang **Đã hủy** kèm lý do, **Mở lại** buổi đã hủy, hoặc tạo buổi **Dạy bù** gắn với buổi gốc đã hủy; hệ thống phát thông báo cho giảng viên và sinh viên lớp.<br>5. **Xóa mềm (`BH-05`):** Quản trị viên xóa mềm buổi học chưa diễn ra/chưa điểm danh. |
| **Alternative Flow** | **4a.** Khi tạo buổi dạy bù, hệ thống ghi nhận liên kết tới buổi học gốc bị hủy để giảng viên và sinh viên theo dõi rõ buổi bù cho ngày nào. |
| **Exceptional Flow** | **2a/3a/4b.** Phòng học đã có lớp khác học hoặc thi trong cùng ngày và giao khung giờ/tiết → Hệ thống từ chối và chỉ rõ buổi/phòng bị trùng (`Xung đột lịch phòng học`).<br>**2b/3b/4c.** Giảng viên phụ trách lớp đã có lịch dạy ở lớp học phần khác trong cùng ngày và giao khung giờ/tiết → Hệ thống từ chối và báo chi tiết xung đột lịch giảng viên.<br>**2c.** Sức chứa của phòng học nhỏ hơn sĩ số tối đa của lớp học phần hoặc ngày học nằm ngoài phạm vi học kỳ → Hệ thống từ chối và thông báo lỗi. |
| **Priority** | 1 (Critical) |

#### LT-01 & LT-02. Xem và Quản lý Lịch thi
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem và Quản lý Lịch thi theo Học kỳ & Môn học (CRUD) |
| **UC ID** | LT-01, LT-02 |
| **Description** | Cho phép xem và lọc lịch thi (`LT-01`), và cho phép Quản trị viên tạo mới, cập nhật hoặc xóa mềm lịch thi theo Học kỳ và Môn học kèm kiểm tra chống trùng phòng thi (`LT-02`). |
| **Người dùng** | Quản trị viên (CRUD), Giảng viên & Sinh viên (Xem lịch thi) |
| **Pre-condition** | Học kỳ chưa đóng (`CLOSED`); đã có Môn học, Phòng học và Khung tiết học. |
| **Post-condition** | Ca thi được lưu trữ không trùng phòng với ca thi hoặc buổi học khác trong cùng ngày và khung giờ. |
| **Basic Flow** | 1. **Xem lịch thi (`LT-01`):** Người dùng lọc lịch thi theo Học kỳ, Môn học, Đợt thi (Giữa kỳ / Cuối kỳ) để xem Ngày thi, Tiết thi, Giờ thi, Phòng thi và Ghi chú.<br>2. **Tạo / Cập nhật / Xóa lịch thi (`LT-02`):** Quản trị viên chọn Học kỳ, Môn học, Ngày thi, Tiết bắt đầu – Tiết kết thúc, Phòng thi, nhập Đợt thi và Ghi chú rồi nhấn Lưu (hoặc chọn Sửa / Xóa mềm ca thi hiện có). |
| **Alternative Flow** | Không có. |
| **Exceptional Flow** | **2a.** Phòng thi đã được sử dụng cho một ca thi khác hoặc buổi học khác trong cùng ngày và giao khung giờ/tiết → Hệ thống từ chối lưu và cảnh báo xung đột phòng.<br>**2b.** Ngày thi nằm ngoài thời gian của học kỳ hoặc học kỳ đã đóng → Hệ thống từ chối thao tác. |
| **Priority** | 2 (High) |

#### LT-03. Xếp lịch thi tự động quy mô 5.000 SV (PREVIEW → APPLY)
| Mục | Nội dung |
|---|---|
| **UC Name** | Xếp lịch thi tự động quy mô lớn (`PREVIEW → APPLY`) |
| **UC ID** | LT-03 |
| **Description** | Cho phép Quản trị viên hoặc Phòng Khảo thí tự động lập lịch thi cho toàn bộ các môn học trong học kỳ (đáp ứng quy mô **5.000 sinh viên × 120+ môn học** trong dưới 1 giây) theo quy trình 2 bước an toàn: **Xem trước (`PREVIEW`)** không ghi dữ liệu để kiểm tra thống kê 0 trùng giờ/phòng, sau đó xác nhận qua hộp thoại và **Áp dụng lưu (`APPLY`)** toàn bộ ca thi trong một giao dịch khóa học kỳ. Thuật toán đảm bảo không sinh viên nào trùng giờ thi, không phòng nào trùng ca, tránh trùng lịch học đang có và tự động tách nhiều phòng trong cùng 1 ca đối với môn đông sinh viên. |
| **Người dùng** | Quản trị viên, Phòng Khảo thí (có quyền xếp lịch thi tự động) |
| **Pre-condition** | - Người dùng đã đăng nhập và có quyền xếp lịch thi tự động.<br>- Học kỳ cần xếp lịch chưa ở trạng thái Đã đóng (`CLOSED`).<br>- Trong học kỳ đã có danh sách sinh viên đăng ký học phần hoạt động, danh mục phòng học khả dụng và khung tiết thi hợp lệ. |
| **Post-condition** | - Ở chế độ **Xem trước (`PREVIEW`)**: Không có bất kỳ thay đổi nào được ghi vào cơ sở dữ liệu; thống kê và danh sách ca thi dự kiến được hiển thị.<br>- Ở chế độ **Áp dụng (`APPLY`)**: Toàn bộ ca thi được lưu trọn vẹn trong một giao dịch có khóa mức học kỳ (kèm tùy chọn xóa lịch cũ cùng đợt); nhật ký kiểm toán được ghi nhận. |
| **Basic Flow** | 1. Người dùng mở màn hình **Quản lý Lịch thi** và mở bảng điều khiển **Xếp lịch thi tự động**.<br>2. Người dùng chọn **Học kỳ**, **Đợt thi** (Giữa kỳ / Cuối kỳ), **Khoảng ngày thi** (Từ ngày – Đến ngày), các khung ca thi cho phép và tùy chọn **Xóa lịch thi cũ cùng đợt** (nếu cần).<br>3. Người dùng nhấn nút **Xem trước lịch thi**.<br>4. Hệ thống kiểm tra quyền hạn, trạng thái học kỳ, tính hợp lệ của khoảng ngày thi, sau đó nạp danh sách sinh viên đăng ký từng môn, lịch học và các ca thi giữ lại để chạy thuật toán tối ưu (nén danh sách sinh viên dạng bit, dựng đồ thị xung đột, ưu tiên môn bị ràng buộc nhiều nhất, hạn chế 1 sinh viên thi nhiều môn trong ngày và phân bổ phòng vừa nhất, tự động tách nhiều phòng cùng ca cho môn đông).<br>5. Hệ thống trả về và hiển thị kết quả **Xem trước** gồm số môn đã xếp/tổng số môn, số sinh viên trùng giờ (`0`), số phòng trùng (`0`), thời gian xử lý (ms), danh sách môn chưa xếp được (nếu có) và bảng chi tiết các ca thi/phòng thi dự kiến.<br>6. Sau khi rà soát hợp lý, người dùng nhấn **Áp dụng lưu lịch thi**.<br>7. Hệ thống hiển thị hộp thoại xác nhận nêu rõ Học kỳ, Đợt thi, Khoảng ngày thi và cảnh báo màu đỏ nếu đang chọn xóa lịch thi cũ.<br>8. Người dùng nhấn xác nhận **Lưu lịch thi**.<br>9. Hệ thống khóa học kỳ để tránh xếp lịch đồng thời gây xung đột, thực thi lưu toàn bộ ca thi trong một giao dịch nguyên tử, ghi nhật ký kiểm toán và thông báo hoàn tất kèm làm mới bảng lịch thi chính thức. |
| **Alternative Flow** | **5a. Điều chỉnh tham số và xem trước lại:** Nếu thấy còn môn chưa xếp được hoặc muốn dãn ngày thi, người dùng thay đổi khoảng ngày/ca thi và nhấn **Xem trước lịch thi** lại mà không ảnh hưởng dữ liệu đang lưu.<br>**8a. Hủy xác nhận lưu:** Người dùng chọn **Hủy** trên hộp thoại xác nhận → Hệ thống đóng hộp thoại và không lưu lịch thi.<br>**9a. Tùy chọn giữ lại lịch cũ:** Khi không tích chọn xóa lịch cũ, hệ thống giữ nguyên các ca thi đã xếp trước đó và chỉ bổ sung lịch cho các môn chưa có ca thi. |
| **Exceptional Flow** | **4a.** Người dùng không có quyền xếp lịch thi tự động (Sinh viên, Giảng viên, Phòng Đào tạo) → Hệ thống từ chối truy cập (`403 FORBIDDEN`).<br>**4b.** Học kỳ đã đóng (`CLOSED`) → Hệ thống từ chối và bắn thông báo lỗi góc trên bên phải (`409 SEMESTER_CLOSED`).<br>**4c.** Ngày bắt đầu xếp lịch nằm trong quá khứ → Hệ thống từ chối và bắn thông báo lỗi (`409 PAST_DATE`).<br>**4d.** Khoảng ngày thi nằm ngoài khoảng thời gian của học kỳ → Hệ thống từ chối kèm thông báo nêu rõ khoảng ngày hợp lệ của học kỳ định dạng `dd/mm/yyyy` (`409 SESSION_OUTSIDE_SEMESTER`).<br>**5b.** Không đủ phòng trống hoặc khung ca thi để xếp hết toàn bộ các môn → Hệ thống không báo lỗi sập hệ thống và không xếp chồng ca; thay vào đó liệt kê rõ danh sách môn không xếp được để người dùng mở rộng khoảng ngày thi hoặc bổ sung phòng. |
| **Priority** | 1 (Critical) |

---

### PHÂN HỆ 7: ĐĂNG KÝ HỌC PHẦN, ĐIỂM DANH & QUẢN LÝ ĐIỂM (`DK`, `DD`, `DIEM`)

#### DK-01. Sinh viên tự đăng ký và Hủy đăng ký học phần
| Mục | Nội dung |
|---|---|
| **UC Name** | Sinh viên tự đăng ký và Hủy đăng ký học phần |
| **UC ID** | DK-01 |
| **Description** | Cho phép Sinh viên xem danh sách các lớp học phần đang mở trong học kỳ, thực hiện tự đăng ký học phần trong thời gian mở cổng đăng ký, xem lịch sử đăng ký của bản thân và tự hủy đăng ký khi lớp chưa phát sinh điểm hoặc điểm danh. |
| **Người dùng** | Sinh viên |
| **Pre-condition** | - Sinh viên đã đăng nhập và hồ sơ sinh viên đang ở trạng thái hoạt động.<br>- Thời điểm hiện tại nằm trong khung giờ `[Mở đăng ký, Đóng đăng ký]` của học kỳ và học kỳ chưa đóng. |
| **Post-condition** | Lượt đăng ký của sinh viên được ghi nhận ở trạng thái Đang học (`ACTIVE`) hoặc chuyển sang Đã hủy (`CANCELLED`); sĩ số hiện tại của lớp được cập nhật chính xác. |
| **Basic Flow** | 1. Sinh viên mở màn hình **Đăng ký học phần**, chọn Học kỳ đang mở đăng ký.<br>2. Hệ thống hiển thị danh sách các lớp học phần đang mở (`OPEN`), số chỗ còn lại và lịch học của từng lớp.<br>3. Sinh viên nhấn **Đăng ký** vào lớp học phần mong muốn.<br>4. Hệ thống kiểm tra thời hạn đợt đăng ký, trạng thái lớp, sĩ số còn trống, kiểm tra sinh viên chưa đạt môn học đó ở các kỳ trước, chưa đăng ký lớp khác của cùng môn trong học kỳ này và không bị trùng lịch học với các lớp đã đăng ký.<br>5. Hệ thống ghi nhận đăng ký thành công ở trạng thái `ACTIVE` và cập nhật sĩ số lớp. |
| **Alternative Flow** | **3a. Tự hủy đăng ký học phần:** Sinh viên vào danh sách lớp đã đăng ký hoặc **Đăng ký của tôi**, nhấn **Hủy đăng ký** trên một lớp và xác nhận → Hệ thống kiểm tra sinh viên chưa có điểm/điểm danh tại lớp đó và chuyển trạng thái đăng ký sang `CANCELLED`.<br>**5a. Đăng ký lại lớp đã từng hủy:** Nếu trước đó sinh viên đã hủy chính lớp học phần này và chưa có điểm → Hệ thống kích hoạt lại bản ghi đăng ký đó về trạng thái `ACTIVE` với mốc thời gian đăng ký mới. |
| **Exceptional Flow** | **4a.** Ngoài thời gian mở cổng đăng ký của học kỳ → Hệ thống từ chối và thông báo ngoài đợt đăng ký.<br>**4b.** Lớp học phần đã đủ sĩ số tối đa hoặc không ở trạng thái `OPEN` → Hệ thống từ chối và thông báo lớp đã đầy / không nhận đăng ký.<br>**4c.** Sinh viên đã đăng ký một lớp khác của cùng môn học trong cùng học kỳ → Hệ thống từ chối và thông báo trùng môn học trong kỳ.<br>**4d.** Sinh viên đã học và có kết quả **Đạt** môn học này ở học kỳ trước → Hệ thống chặn đăng ký lại môn đã đạt (chỉ cho phép học lại môn chưa đạt).<br>**4e.** Lịch học của lớp mới trùng giờ/ngày với một lớp học phần `ACTIVE` khác mà sinh viên đang đăng ký → Hệ thống từ chối và thông báo chi tiết buổi học bị trùng lịch.<br>**3a-E1.** Sinh viên tự hủy lớp học phần khi đã phát sinh bản ghi điểm hoặc điểm danh → Hệ thống chặn tự hủy và yêu cầu liên hệ Phòng Đào tạo. |
| **Priority** | 1 (Critical) |

#### DK-02. Quản trị viên đăng ký và Hủy học phần hộ (Kèm Lọc Học kỳ & 4 Dropdown Tìm kiếm)
| Mục | Nội dung |
|---|---|
| **UC Name** | Quản trị viên đăng ký và Hủy học phần hộ sinh viên (Cá nhân & Theo Lớp hành chính) |
| **UC ID** | DK-02 |
| **Description** | Cho phép Quản trị viên chọn **Học kỳ** cần thao tác, sử dụng 4 ô chọn kết hợp tìm kiếm (**Học kỳ**, **Lớp học phần**, **Ngành**, **Sinh viên / Lớp hành chính**) để đăng ký học phần hộ cho một sinh viên, đăng ký hàng loạt theo cả lớp hành chính hoặc hủy đăng ký hộ sinh viên. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; học kỳ được chọn chưa ở trạng thái Đã đóng (`CLOSED`). |
| **Post-condition** | Lượt đăng ký học phần được tạo hoặc hủy kèm lưu vết người thực hiện là Quản trị viên; hệ thống tự động gửi thông báo trong ứng dụng cho sinh viên được đăng ký/hủy hộ. |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Đăng ký học phần hộ**.<br>2. Quản trị viên tìm và chọn **Học kỳ** trong ô chọn Học kỳ (mặc định hệ thống chọn sẵn học kỳ Đang diễn ra); hệ thống tự động lọc danh sách các Lớp học phần đang mở thuộc đúng học kỳ đó.<br>3. Quản trị viên gõ tìm và chọn **Lớp học phần**.<br>4. Ở chế độ **Đăng ký cá nhân**, Quản trị viên gõ tìm và chọn **Sinh viên** trong ô chọn Sinh viên, rồi nhấn **Đăng ký cho sinh viên**.<br>5. Hệ thống kiểm tra sĩ số lớp, trùng môn trong kỳ, điều kiện chưa đạt môn và xung đột lịch học của sinh viên.<br>6. Hệ thống ghi nhận đăng ký `ACTIVE`, lưu người đăng ký là Quản trị viên và phát thông báo tới tài khoản của sinh viên. |
| **Alternative Flow** | **4a. Đăng ký hàng loạt theo Lớp hành chính:** Quản trị viên chuyển sang chế độ **Theo lớp hành chính**, gõ tìm và chọn **Ngành**, chọn **Lớp hành chính** và nhấn **Đăng ký theo lớp** → Hệ thống duyệt toàn bộ sinh viên đang hoạt động của lớp hành chính đó, đăng ký cho các sinh viên đủ điều kiện và trả bảng tổng kết số lượng thành công / bỏ qua kèm lý do.<br>**4b. Hủy đăng ký hộ:** Tại danh sách đăng ký học phần, Quản trị viên chọn **Hủy đăng ký** cho sinh viên, nhập lý do hủy và xác nhận → Hệ thống chuyển đăng ký sang `CANCELLED` (nếu chưa chốt điểm) và gửi thông báo cho sinh viên. |
| **Exceptional Flow** | **5a.** Lớp học phần đã hết chỗ, sinh viên bị trùng lịch học, đã đăng ký môn này trong kỳ hoặc đã đạt môn này ở kỳ trước → Hệ thống từ chối và hiển thị rõ nguyên nhân.<br>**2a.** Học kỳ đã đóng (`CLOSED`) → Hệ thống chặn mọi thao tác đăng ký hoặc hủy đăng ký. |
| **Priority** | 1 (Critical) |

#### DD-01. Điểm danh buổi học (Giới hạn 7 ngày với Giảng viên) & Theo dõi chuyên cần
| Mục | Nội dung |
|---|---|
| **UC Name** | Điểm danh buổi học (Giới hạn 7 ngày với Giảng viên) & Xem thống kê chuyên cần |
| **UC ID** | DD-01 |
| **Description** | Cho phép Giảng viên phụ trách lớp hoặc Quản trị viên thực hiện điểm danh sinh viên theo từng buổi học với 4 trạng thái (`Có mặt`, `Đi muộn`, `Vắng không phép`, `Vắng có phép`), áp dụng nghiêm ngặt quy tắc **thời hạn chỉnh sửa điểm danh 7 ngày** đối với Giảng viên; đồng thời cho phép Sinh viên theo dõi chi tiết điểm danh và tỷ lệ chuyên cần của bản thân. |
| **Người dùng** | Giảng viên, Quản trị viên, Sinh viên (Xem chuyên cần cá nhân) |
| **Pre-condition** | - Buổi học thuộc học kỳ chưa đóng (`CLOSED`) và buổi học không ở trạng thái Đã hủy (`CANCELLED`).<br>- Buổi học đã đến ngày diễn ra. |
| **Post-condition** | Kết quả điểm danh của các sinh viên trong buổi học được lưu trữ; trạng thái buổi học tự động chuyển sang Đã hoàn thành (`DONE`); tỷ lệ chuyên cần của sinh viên được cập nhật. |
| **Basic Flow** | 1. Giảng viên (hoặc Quản trị viên) mở màn hình **Điểm danh**, chọn Lớp học phần và chọn một Buổi học.<br>2. Hệ thống kiểm tra quyền truy cập lớp học phần và kiểm tra buổi học có còn nằm trong thời hạn cho phép điểm danh hay không.<br>3. Hệ thống hiển thị danh sách sinh viên có đăng ký hiệu lực tại thời điểm diễn ra buổi học.<br>4. Người dùng chọn trạng thái chuyên cần (`Có mặt`, `Đi muộn`, `Vắng`, `Có phép`) và nhập ghi chú (nếu có) cho từng sinh viên, sau đó nhấn **Lưu điểm danh**.<br>5. Hệ thống kiểm tra lại điều kiện thời hạn điểm danh, lưu toàn bộ danh sách điểm danh và cập nhật trạng thái buổi học thành Đã hoàn thành (`DONE`). |
| **Alternative Flow** | **4a.** Người dùng bấm nút **Đánh dấu tất cả có mặt** để điền nhanh trạng thái Có mặt cho cả lớp trước khi chỉnh riêng từng sinh viên vắng/muộn.<br>**5a. Quản trị viên hỗ trợ sửa điểm danh quá hạn 7 ngày:** Nếu buổi học đã qua hơn 7 ngày nhưng học kỳ vẫn chưa đóng (`CLOSED`), **Quản trị viên** vẫn được phép mở và lưu chỉnh sửa điểm danh cho buổi học đó.<br>**1a. Sinh viên xem chuyên cần cá nhân:** Sinh viên mở màn hình **Điểm danh của tôi**, chọn Học kỳ để xem tổng số buổi đã điểm danh, số buổi có mặt/đi muộn/vắng/có phép và tỷ lệ % chuyên cần của từng môn học. |
| **Exceptional Flow** | **2a/5b. Giảng viên điểm danh quá thời hạn 7 ngày:** Buổi học đã diễn ra quá số ngày cho phép sửa điểm danh của học kỳ (mặc định **7 ngày** kể từ ngày học, ngay cả khi học kỳ vẫn đang diễn ra `ONGOING`) → Hệ thống **khóa quyền lưu điểm danh của Giảng viên**, hiển thị cảnh báo *"Đã quá thời hạn 7 ngày kể từ ngày học, giảng viên không thể chỉnh sửa điểm danh"* và từ chối nếu gửi yêu cầu lưu.<br>**2b.** Buổi học chưa tới ngày học hoặc đã bị hủy (`CANCELLED`), hoặc học kỳ đã đóng (`CLOSED`) → Hệ thống chặn điểm danh.<br>**2c.** Giảng viên truy cập buổi học của lớp học phần không do mình phụ trách → Hệ thống từ chối quyền truy cập. |
| **Priority** | 1 (Critical) |

#### DIEM-01. Nhập điểm, Chốt điểm, Quản trị viên Mở khóa điểm & Sinh viên xem GPA/CPA
| Mục | Nội dung |
|---|---|
| **UC Name** | Nhập điểm, Tự động quy đổi, Chốt điểm, Mở khóa điểm & Xem bảng điểm GPA/CPA |
| **UC ID** | DIEM-01 |
| **Description** | Cho phép Giảng viên phụ trách hoặc Quản trị viên nhập 3 cột điểm thành phần (Chuyên cần, Giữa kỳ, Cuối kỳ), hệ thống tự động tính điểm tổng kết và quy đổi sang Điểm chữ / Hệ 4 / Xếp loại / Kết quả theo cấu hình học kỳ và lưu lịch sử sửa điểm; cho phép Chốt bảng điểm để khóa chỉnh sửa; cho phép **Quản trị viên mở khóa điểm kèm lý do bắt buộc** khi học kỳ chưa đóng; và cho phép Sinh viên xem bảng điểm học kỳ, điểm trung bình lớp, GPA học kỳ và CPA tích lũy. |
| **Người dùng** | Giảng viên, Quản trị viên, Sinh viên (Xem điểm cá nhân) |
| **Pre-condition** | - Học kỳ chưa ở trạng thái Đã đóng (`CLOSED`).<br>- Đã đến hoặc qua **Ngày bắt đầu nhập điểm** của học kỳ.<br>- Lớp học phần có sinh viên đăng ký đang theo học (`ACTIVE`). |
| **Post-condition** | - Khi lưu điểm: Điểm thành phần và điểm quy đổi được lưu; mọi thay đổi điểm đều được ghi vào Lịch sử điểm.<br>- Khi chốt điểm: Bảng điểm bị khóa chỉnh sửa, ghi nhận thời điểm & người chốt, gửi thông báo tới toàn bộ sinh viên trong lớp.<br>- Khi mở khóa điểm: Bảng điểm được mở lại để chỉnh sửa và lưu vết lý do mở khóa vào Nhật ký hệ thống. |
| **Basic Flow** | 1. Giảng viên hoặc Quản trị viên mở màn hình **Bảng điểm lớp học phần**.<br>2. Hệ thống hiển thị danh sách sinh viên của lớp cùng 3 ô nhập Điểm chuyên cần, Điểm giữa kỳ, Điểm cuối kỳ (thang 0.00–10.00) và các cột Tổng kết, Điểm chữ, Xếp loại.<br>3. Người dùng nhập hoặc chỉnh sửa điểm cho các sinh viên và nhấn **Lưu điểm**.<br>4. Hệ thống chỉ gửi và cập nhật các dòng sinh viên có thay đổi điểm, tự động tính Điểm tổng kết, tra bảng quy đổi của học kỳ ra Điểm chữ, Điểm hệ 4, Xếp loại, Kết quả (`Đạt` / `Không đạt`) và ghi nhận vào **Lịch sử sửa điểm**.<br>5. Khi toàn bộ sinh viên trong lớp đã có đủ cả 3 cột điểm thành phần, người dùng nhấn **Chốt điểm** và xác nhận.<br>6. Hệ thống khóa bảng điểm của lớp học phần và tự động phát thông báo đã có kết quả điểm tới sinh viên trong lớp. |
| **Alternative Flow** | **2a. Tìm kiếm trên bảng điểm:** Người dùng gõ mã sinh viên hoặc họ tên (có dấu hoặc không dấu) để lọc nhanh sinh viên trên bảng điểm; khi bấm Lưu điểm hệ thống vẫn lưu đầy đủ các dòng đã sửa.<br>**6a. Quản trị viên Mở khóa điểm đã chốt (khi học kỳ chưa đóng):** Khi lớp học phần đã chốt điểm nhưng học kỳ vẫn chưa đóng (`UPCOMING` hoặc `ONGOING`), **Quản trị viên** nhìn thấy nút **Mở khóa điểm** trên màn hình Bảng điểm và màn hình Chi tiết lớp học phần → Quản trị viên nhấn **Mở khóa điểm**, nhập **Lý do mở khóa điểm** (bắt buộc) vào hộp thoại và xác nhận → Hệ thống gỡ trạng thái chốt điểm của lớp, ghi nhật ký hành động `MỞ KHÓA` kèm lý do và cho phép giảng viên/quản trị viên chỉnh sửa lại điểm.<br>**1a. Sinh viên xem bảng điểm & GPA/CPA:** Sinh viên mở màn hình **Điểm của tôi**, chọn Học kỳ để xem điểm từng môn, điểm trung bình của lớp học phần đó, GPA học kỳ và CPA tích lũy (khi học lại một môn ở kỳ khác, hệ thống lấy điểm tổng kết cao nhất của môn đó để tính CPA tích lũy). |
| **Exceptional Flow** | **3a.** Chưa đến Ngày bắt đầu nhập điểm của học kỳ → Hệ thống hiển thị cảnh báo ngày mở nhập điểm và khóa ô nhập điểm.<br>**3b.** Điểm nhập vào nằm ngoài khoảng `0.00 – 10.00` hoặc quá 2 chữ số thập phân → Hệ thống báo lỗi dữ liệu điểm không hợp lệ.<br>**3c.** Lớp học phần đã chốt điểm mà người dùng gửi yêu cầu sửa điểm khi chưa được Quản trị viên mở khóa → Hệ thống từ chối lưu (`Bảng điểm đã chốt`).<br>**5a.** Người dùng bấm **Chốt điểm** khi vẫn còn ít nhất một sinh viên trong lớp thiếu một trong ba điểm thành phần (kể cả khi dòng sinh viên đó đang bị ẩn bởi bộ lọc tìm kiếm) → Hệ thống không cho phép chốt điểm.<br>**6a-E1.** Quản trị viên bấm xác nhận Mở khóa điểm nhưng để trống Lý do mở khóa, hoặc học kỳ của lớp đã chuyển sang Đã đóng (`CLOSED`) → Hệ thống từ chối mở khóa điểm. |
| **Priority** | 1 (Critical) |

---

### PHÂN HỆ 8: DASHBOARD, THÔNG BÁO, THÙNG RÁC & NHẬT KÝ (`DASH`, `NOTI`, `SYS`)

#### DASH-01. Xem Dashboard thống kê theo vai trò
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem Dashboard thống kê theo vai trò và Học kỳ |
| **UC ID** | DASH-01 |
| **Description** | Cho phép người dùng sau khi đăng nhập xem màn hình tổng quan (Dashboard) được thiết kế riêng cho từng vai trò (`Quản trị viên`, `Giảng viên`, `Sinh viên`) với một bộ chọn Học kỳ thống nhất ở đầu trang. |
| **Người dùng** | Quản trị viên, Giảng viên, Sinh viên |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Các thẻ số liệu KPI, biểu đồ và danh sách công việc/lịch học của đúng học kỳ đang chọn được hiển thị. |
| **Basic Flow** | 1. Người dùng truy cập màn hình **Dashboard** (mặc định hệ thống chọn học kỳ Đang diễn ra `ONGOING`).<br>2. Hệ thống nhận diện vai trò của người dùng và tải dữ liệu tổng hợp của học kỳ đó:<br>   - **Quản trị viên:** 4 thẻ số liệu toàn trường, biểu đồ tỷ lệ lấp đầy lớp học phần, danh sách lớp sắp mở và các lượt đăng ký gần đây.<br>   - **Giảng viên:** 4 thẻ số liệu giảng dạy, danh sách lớp học phần phụ trách kèm điểm trung bình lớp, các buổi dạy sắp tới, buổi học chưa điểm danh và danh sách việc cần làm.<br>   - **Sinh viên:** 4 thẻ số liệu học tập (GPA, tín chỉ, chuyên cần...), danh sách học phần đã đăng ký trong kỳ, thời khóa biểu tuần và biểu đồ kết quả học tập.<br>3. Hệ thống hiển thị đầy đủ các khối thông tin trên màn hình. |
| **Alternative Flow** | **1a.** Người dùng chọn một Học kỳ khác trên ô chọn Học kỳ ở đầu trang → Hệ thống tải lại toàn bộ số liệu và biểu đồ tương ứng với học kỳ vừa chọn. |
| **Exceptional Flow** | **2a.** Người dùng chưa có dữ liệu trong học kỳ đang chọn (ví dụ sinh viên chưa đăng ký môn, giảng viên chưa được phân lớp) → Hệ thống hiển thị trạng thái rỗng hướng dẫn rõ ràng, không báo lỗi hệ thống. |
| **Priority** | 2 (High) |

#### NOTI-01. Xem Thông báo có phân trang & Đánh dấu đã đọc
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem danh sách Thông báo có phân trang & Đánh dấu đã đọc |
| **UC ID** | NOTI-01 |
| **Description** | Cho phép người dùng theo dõi số lượng thông báo chưa đọc trên biểu tượng chuông, xem danh sách thông báo sự kiện học vụ theo từng trang (có thanh phân trang chọn trang và kích thước trang), bấm xem nội dung điều hướng và đánh dấu đã đọc từng thông báo hoặc toàn bộ thông báo. |
| **Người dùng** | Sinh viên, Giảng viên, Quản trị viên |
| **Pre-condition** | Người dùng đã đăng nhập. |
| **Post-condition** | Danh sách thông báo của chính người dùng được hiển thị theo trang; trạng thái đã đọc và số đếm chưa đọc được cập nhật chính xác. |
| **Basic Flow** | 1. Người dùng mở màn hình **Thông báo** (hoặc bấm vào biểu tượng Chuông thông báo trên thanh tiêu đề).<br>2. Hệ thống lấy danh sách thông báo của tài khoản đang đăng nhập theo thứ tự mới nhất trước kèm thông tin phân trang.<br>3. Hệ thống hiển thị danh sách thông báo và thanh điều khiển phân trang ở cuối danh sách.<br>4. Người dùng bấm vào một thông báo chưa đọc.<br>5. Hệ thống đánh dấu thông báo đó là **Đã đọc**, giảm số lượng thông báo chưa đọc trên biểu tượng chuông và chuyển người dùng tới màn hình nghiệp vụ liên quan (nếu thông báo có gắn đường dẫn). |
| **Alternative Flow** | **3a. Phân trang:** Người dùng chuyển sang trang tiếp theo/trang trước hoặc đổi số lượng thông báo hiển thị mỗi trang (10, 20, 50, tối đa 100) → Hệ thống tải và hiển thị trang dữ liệu tương ứng.<br>**4a. Đánh dấu tất cả đã đọc:** Người dùng nhấn nút **Đánh dấu tất cả đã đọc** → Hệ thống cập nhật toàn bộ thông báo chưa đọc của người dùng sang trạng thái Đã đọc và đưa số đếm chưa đọc về `0`. |
| **Exceptional Flow** | **4b.** Người dùng cố tình truy cập hoặc đánh dấu thông báo không thuộc tài khoản của mình → Hệ thống từ chối và báo không tìm thấy thông báo. |
| **Priority** | 2 (High) |

#### SYS-01. Quản lý Thùng rác & Tra cứu Nhật ký kiểm toán hệ thống
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem, Khôi phục dữ liệu từ Thùng rác & Tra cứu Nhật ký kiểm toán |
| **UC ID** | SYS-01 |
| **Description** | Cho phép Quản trị viên xem các bản ghi đã bị xóa mềm theo từng loại danh mục trong **Thùng rác**, khôi phục bản ghi trở lại trạng thái hoạt động (có kiểm tra bản ghi cha) và tra cứu **Nhật ký kiểm toán** ghi lại toàn bộ lịch sử thao tác trên hệ thống. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập. |
| **Post-condition** | Khi khôi phục từ Thùng rác: bản ghi được gỡ dấu xóa mềm, ghi nhận người khôi phục và lưu dòng nhật ký `KHÔI PHỤC`. |
| **Basic Flow** | 1. Quản trị viên mở màn hình **Thùng rác**, chọn loại dữ liệu cần xem (Người dùng, Sinh viên, Giảng viên, Lớp hành chính, Khoa, Ngành, Môn học, Học kỳ, Phòng học, Lớp học phần, Buổi học, Menu).<br>2. Hệ thống hiển thị danh sách các bản ghi đã xóa mềm thuộc loại đó kèm người xóa và thời điểm xóa.<br>3. Quản trị viên nhấn **Khôi phục** trên một bản ghi đã xóa.<br>4. Hệ thống kiểm tra bản ghi cha của đối tượng đó (nếu có) vẫn đang tồn tại và chưa bị xóa mềm.<br>5. Hệ thống khôi phục bản ghi về trạng thái hoạt động, ghi nhận người khôi phục và lưu vào Nhật ký hệ thống. |
| **Alternative Flow** | **1a. Tra cứu Nhật ký kiểm toán:** Quản trị viên mở màn hình **Nhật ký hệ thống**, lọc theo loại đối tượng, hành động (`TẠO`, `CẬP NHẬT`, `XÓA`, `KHÔI PHỤC`, `KHÓA`, `MỞ KHÓA`, `CHỐT ĐIỂM`), người thực hiện và khoảng thời gian → Hệ thống hiển thị danh sách nhật ký và cho phép xem chi tiết giá trị cũ / giá trị mới cùng lý do ghi chú. |
| **Exceptional Flow** | **4a.** Bản ghi cha của đối tượng cần khôi phục hiện vẫn đang nằm trong Thùng rác (ví dụ khôi phục Ngành khi Khoa chủ quản vẫn đang bị xóa mềm, hoặc khôi phục Buổi học khi Lớp học phần vẫn đang bị xóa mềm) → Hệ thống từ chối khôi phục và yêu cầu Quản trị viên khôi phục bản ghi cha trước. |
| **Priority** | 2 (High) |

---

### PHÂN HỆ 7B: BỔ SUNG NGHIỆP VỤ HỌC PHẦN & ĐIỀU KIỆN DỰ THI (2026-12)

#### MH-06. Phân loại học phần & Cập nhật số tiết
| Mục | Nội dung |
|---|---|
| **UC Name** | Phân loại học phần & Cập nhật số tiết lý thuyết/thực hành |
| **UC ID** | MH-06 |
| **Description** | Quản trị viên cấu hình `loai_hoc_phan` (`LY_THUYET`, `THUC_HANH`, `DO_AN`, `THUC_TAP`) và số tiết lý thuyết/thực hành cho môn học; hệ thống tự suy luận loại khi tạo mới nếu để trống. |
| **Người dùng** | Quản trị viên |
| **Pre-condition** | Quản trị viên đã đăng nhập; môn học đang hoạt động. |
| **Post-condition** | Môn học có loại học phần và số tiết đúng; các màn điểm/lịch học dùng dữ liệu này để tính ngưỡng cấm thi và chặn xếp lịch Thực tập. |
| **Basic Flow** | 1. Quản trị viên mở form Môn học.<br>2. Nhập/chọn loại học phần và số tiết lý thuyết, thực hành.<br>3. Hệ thống lưu và áp dụng quy tắc tương ứng cho nhập điểm và lịch học. |
| **Alternative Flow** | **2a.** Bỏ trống loại học phần khi tạo mới → Hệ thống suy luận theo tên môn và số tiết (Thực tập tốt nghiệp → `THUC_TAP`; Đồ án không có tiết lý thuyết → `DO_AN`; chỉ có tiết thực hành → `THUC_HANH`; còn lại → `LY_THUYET`). |
| **Exceptional Flow** | **3a.** Giá trị loại học phần không hợp lệ → Hệ thống trả lỗi validate 422. |
| **Priority** | 2 (High) |

#### DIEM-02. Theo dõi cảnh báo cấm thi theo tỷ lệ vắng
| Mục | Nội dung |
|---|---|
| **UC Name** | Xem cảnh báo cấm thi theo tỷ lệ vắng không phép |
| **UC ID** | DIEM-02 |
| **Description** | Hệ thống tính số tiết vắng không phép của từng đăng ký, so với ngưỡng `diem.ty_le_vang_cam_thi` (mặc định 20%) để hiển thị cảnh báo `Cấm thi` cho giảng viên và sinh viên; không khóa nhập điểm. |
| **Người dùng** | Giảng viên / Sinh viên / Quản trị viên |
| **Pre-condition** | Có đăng ký `ACTIVE` và dữ liệu điểm danh của lớp học phần. |
| **Post-condition** | `duoc_du_thi`, `so_tiet_vang`, `so_tiet_vang_toi_da`, `ly_do_cam_thi` được trả đúng cho từng môn. |
| **Basic Flow** | 1. Hệ thống đọc ngưỡng từ `cau_hinh`.<br>2. Tính tổng số tiết vắng không phép từ các buổi `ABSENT`.<br>3. So sánh với `floor(tong_so_tiet * ty_le / 100)` và hiển thị cảnh báo nếu vượt. |
| **Alternative Flow** | **1a.** Không có cấu hình → Dùng mặc định 20%. **3a.** Môn `DO_AN`/`THUC_TAP` → `duoc_du_thi = null`, không áp dụng cảnh báo. |
| **Exceptional Flow** | **2a.** Buổi học thiếu tiết bắt đầu/kết thúc → Mỗi buổi tính fallback 3 tiết. |
| **Priority** | 2 (High) |

#### DK-03. Đăng ký Đồ án tốt nghiệp
| Mục | Nội dung |
|---|---|
| **UC Name** | Đăng ký học phần Đồ án tốt nghiệp |
| **UC ID** | DK-03 |
| **Description** | Sinh viên đăng ký lớp Đồ án tốt nghiệp sau khi đã hoàn thành môn bắt buộc các kỳ trước và không còn môn nợ chưa có kết quả thay thế. |
| **Người dùng** | Sinh viên / Quản trị viên |
| **Pre-condition** | Sinh viên đã đăng nhập, lớp Đồ án tốt nghiệp đang mở và thuộc CTĐT. |
| **Post-condition** | Đăng ký được tạo `ACTIVE` nếu đủ điều kiện; ngược lại bị chặn kèm lý do. |
| **Basic Flow** | 1. Sinh viên chọn lớp Đồ án tốt nghiệp.<br>2. Hệ thống kiểm tra CTĐT, môn bắt buộc và các môn `KHONG_DAT` chưa có kết quả thay thế.<br>3. Đủ điều kiện → tạo đăng ký và trả kết quả. |
| **Alternative Flow** | **2a.** Còn môn nợ → Chặn `422 UNRESOLVED_DEBT_FOR_THESIS` và liệt kê môn cần hoàn thành. |
| **Exceptional Flow** | **2b.** Lớp đầy hoặc trùng lịch → Chặn theo `SECTION_FULL` / `SCHEDULE_CONFLICT`. |
| **Priority** | 2 (High) |

#### DK-04. Chặn đăng ký trùng môn đang học & đã xong CTĐT
| Mục | Nội dung |
|---|---|
| **UC Name** | Kiểm tra trùng môn đang học và hoàn thành CTĐT khi đăng ký |
| **UC ID** | DK-04 |
| **Description** | Chặn sinh viên đăng ký môn đang học ở kỳ khác chưa có điểm, hoặc đăng ký thêm khi đã hoàn thành toàn bộ CTĐT. |
| **Người dùng** | Sinh viên / Quản trị viên |
| **Pre-condition** | Sinh viên đã đăng nhập và chọn lớp học phần. |
| **Post-condition** | Chỉ tạo đăng ký khi không vi phạm hai điều kiện trên. |
| **Basic Flow** | 1. Hệ thống tra các đăng ký `ACTIVE` cùng môn ở học kỳ khác chưa có kết quả.<br>2. Tra tiến độ CTĐT và các môn bắt buộc.<br>3. Không vi phạm → cho phép đăng ký. |
| **Alternative Flow** | **1a.** Đang học cùng môn → `409 SUBJECT_IN_PROGRESS`. **2a.** Đã hoàn thành CTĐT → `409 SUBJECT_ALREADY_PASSED`. |
| **Exceptional Flow** | **2b.** Sinh viên đã đạt môn này trước đó → `409 SUBJECT_ALREADY_PASSED`. |
| **Priority** | 2 (High) |
