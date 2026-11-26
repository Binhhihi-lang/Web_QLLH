# Chức năng thông báo

Tài liệu này tóm tắt cách chức năng thông báo trong ứng dụng hoạt động, những sự kiện nào tạo thông báo, ai nhận thông báo và các điểm cần biết khi vận hành.

## 1. Mục đích và phạm vi

Thông báo giúp sinh viên và giảng viên biết các thay đổi có liên quan đến mình mà không cần kiểm tra từng màn hình.

Phiên bản hiện tại lưu thông báo trong cơ sở dữ liệu và hiển thị trong ứng dụng. Phạm vi hiện tại **không gồm** email, thông báo đẩy của trình duyệt, WebSocket thời gian thực, hay chức năng để quản trị viên tự soạn thông báo chung.

## 2. Luồng hoạt động

1. Một thao tác nghiệp vụ xảy ra, ví dụ quản trị viên đăng ký sinh viên vào lớp học phần.
2. Backend xác định người nhận và tạo thông báo trong cùng giao dịch với thao tác nghiệp vụ. Nếu giao dịch bị hoàn tác thì thông báo cũng không được lưu.
3. Thông báo được lưu trong bảng `notifications` của Laravel.
4. Frontend gọi API để lấy danh sách và số thông báo chưa đọc. Số chưa đọc được kiểm tra định kỳ mỗi 30 giây khi tab đang hiển thị.
5. Người dùng mở chuông thông báo để xem danh sách, đánh dấu đã đọc, hoặc đi đến màn hình liên quan.

Việc kiểm tra định kỳ tạm dừng khi người dùng chuyển sang tab khác; khi quay lại, frontend tiếp tục cập nhật.

## 3. Công nghệ và kỹ thuật sử dụng

| Phần | Công nghệ/kỹ thuật | Vai trò trong chức năng |
| --- | --- | --- |
| Backend | Laravel và PHP | Cung cấp API, xử lý nghiệp vụ và tạo thông báo |
| Lưu trữ | Laravel Notifications với database channel; bảng `notifications` | Lưu thông báo theo từng tài khoản, gồm dữ liệu JSON và trạng thái đọc |
| API | REST API dưới `/api/notifications`; middleware xác thực hiện có | Đọc danh sách, đếm chưa đọc và cập nhật trạng thái đã đọc |
| Giao dịch | Database transaction | Ghi thông báo cùng giao dịch nghiệp vụ để tránh thông báo cho thay đổi đã rollback |
| Frontend | Angular standalone components và TypeScript | Xây dựng trang thông báo, chuông, badge và toast |
| Trạng thái giao diện | Angular Signals trong service dùng chung | Chia sẻ số chưa đọc và cập nhật giao diện giữa header, toast và trang thông báo |
| Cập nhật số chưa đọc | Polling bằng RxJS `timer` mỗi 30 giây, kết hợp Page Visibility API | Kiểm tra định kỳ khi tab đang hiển thị và tạm dừng khi tab bị ẩn |
| Điều hướng | Angular Router | Mở màn hình nội bộ từ thông báo |

Đây là mô hình thông báo lưu bền trong database và được frontend truy vấn định kỳ. Không sử dụng hàng đợi riêng, WebSocket, Laravel Broadcasting hay dịch vụ push trong phạm vi hiện tại.

### Luồng polling

```mermaid
flowchart TD
    A[Người dùng đăng nhập và mở ứng dụng] --> B[Frontend tải số thông báo chưa đọc]
    B --> C{Tab đang hiển thị?}
    C -- Có --> D[RxJS timer gọi API unread-count mỗi 30 giây]
    C -- Không --> E[Tạm dừng polling khi tab bị ẩn]
    E --> C
    D --> F[Backend xác thực người dùng và đếm thông báo chưa đọc của tài khoản đó]
    F --> G[Trả về so_luong]
    G --> H{Số chưa đọc tăng?}
    H -- Không --> C
    H -- Có --> I[Tải thông báo mới nhất và hiển thị toast/badge]
    I --> C
    I --> J[Người dùng mở thông báo]
    J --> K[Frontend gọi API đánh dấu đã đọc]
    K --> L[Backend cập nhật read_at của thông báo thuộc người dùng]
    L --> M[Frontend cập nhật danh sách và số chưa đọc]
    J --> N[Điều hướng đến màn hình nội bộ liên quan]
```

Polling chỉ kiểm tra **số lượng** chưa đọc theo chu kỳ. Khi phát hiện số tăng, frontend mới tải danh sách mới nhất để hiển thị nội dung. Vì vậy thông báo có thể xuất hiện trễ tối đa khoảng một chu kỳ polling (30 giây), tùy thời điểm sự kiện xảy ra.

## 4. Sự kiện và người nhận

| Sự kiện | Người nhận | Nội dung |
| --- | --- | --- |
| Quản trị viên đăng ký sinh viên vào lớp học phần | Sinh viên được đăng ký | Báo đã được đăng ký; liên kết đến trang đăng ký của sinh viên |
| Quản trị viên hủy đăng ký sinh viên khỏi lớp học phần | Sinh viên bị hủy | Báo việc đăng ký đã bị hủy |
| Chốt điểm lớp học phần | Sinh viên đang học lớp đó | Báo điểm đã được chốt và hướng dẫn xem điểm; không đưa điểm cụ thể vào thông báo |
| Đổi ngày, giờ hoặc phòng buổi học | Sinh viên đang học và giảng viên được phân công | Báo lịch học đã thay đổi |
| Hủy hoặc mở lại buổi học | Sinh viên đang học và giảng viên được phân công | Báo trạng thái buổi học thay đổi |
| Gán giảng viên vào lớp học phần | Giảng viên được gán | Báo được phân công lớp |
| Gỡ giảng viên khỏi lớp học phần | Giảng viên bị gỡ | Báo không còn được phân công lớp |

Sinh viên nhận thông báo thay đổi lịch khi đang có đăng ký còn hiệu lực trong lớp học phần. Sinh viên tự thao tác đăng ký hoặc hủy đăng ký không nhận thêm thông báo xác nhận kiểu này vì kết quả thao tác đã được trả trực tiếp trên màn hình.

## 5. Nội dung và trạng thái

Mỗi thông báo có các thông tin chính:

- `ma_loai`: mã loại sự kiện, dùng để phân biệt thông báo.
- `tieu_de`, `noi_dung`: nội dung hiển thị cho người dùng.
- `duong_dan`: đường dẫn nội bộ để mở màn hình liên quan, nếu có.
- `du_lieu`: dữ liệu ngữ cảnh bổ sung cho giao diện.
- `read_at`: thời điểm đã đọc; giá trị rỗng nghĩa là chưa đọc.

Danh sách xếp thông báo mới nhất trước. Khi nhấn thông báo, giao diện đánh dấu đã đọc và điều hướng đến đường dẫn nội bộ. Đường dẫn bắt đầu bằng `//` bị từ chối để tránh điều hướng ra ngoài ứng dụng.

## 6. API

Các endpoint yêu cầu người dùng đăng nhập:

| Phương thức | Đường dẫn | Chức năng |
| --- | --- | --- |
| `GET` | `/api/notifications` | Lấy danh sách mới nhất, có phân trang; mặc định 20 mục, tối đa 50 mục mỗi trang |
| `GET` | `/api/notifications/unread-count` | Lấy số thông báo chưa đọc trong `so_luong` |
| `PATCH` | `/api/notifications/{notification}/read` | Đánh dấu một thông báo đã đọc |
| `POST` | `/api/notifications/read-all` | Đánh dấu tất cả thông báo của người dùng hiện tại đã đọc |

Danh sách trả về `items` và thông tin `phan_trang`. Các thao tác đọc chỉ truy cập thông báo thuộc tài khoản đang đăng nhập. Nếu một thông báo không thuộc tài khoản đó, API không cho phép sửa và trả về không tìm thấy.

## 7. Giao diện

- Biểu tượng chuông ở thanh đầu trang hiển thị số chưa đọc; số lớn được rút gọn thành `99+`.
- Trang `/thong-bao` hiển thị danh sách theo từng trang, có thể tải thêm và đánh dấu đã đọc từng mục hoặc tất cả.
- Khi phát hiện số chưa đọc tăng, ứng dụng tải thông báo mới nhất và hiển thị toast.
- Các trạng thái tải, lỗi, danh sách trống và kiểu hiển thị mục chưa đọc được xử lý trên trang thông báo.

## 8. Cài đặt và kiểm tra khi triển khai

Trước khi sử dụng chức năng trên môi trường mới, cần chạy migration trong thư mục `backend`:

```bash
php artisan migrate
```

Migration tạo bảng `notifications`. Nếu chưa chạy migration, API thông báo sẽ không thể đọc/ghi dữ liệu.

## 9. Các file chính

| File | Vai trò |
| --- | --- |
| `backend/app/Notifications/ThongBaoNghiepVu.php` | Định nghĩa thông báo lưu qua database |
| `backend/app/Services/ThongBaoService.php` | Tạo thông báo và xác định nhóm người nhận |
| `backend/app/Http/Controllers/Api/ThongBaoController.php` | API danh sách, đếm chưa đọc và đánh dấu đã đọc |
| `backend/database/migrations/2026_11_19_000001_create_notifications_table.php` | Tạo bảng lưu thông báo |
| `backend/routes/api.php` | Khai báo các API thông báo |
| `frontend/src/app/core/services/thong-bao.service.ts` | Gọi API, giữ trạng thái unread và kiểm tra định kỳ |
| `frontend/src/app/core/layout/header.ts` | Chuông thông báo và số chưa đọc |
| `frontend/src/app/core/layout/main-layout.ts` | Toast thông báo và điều hướng |
| `frontend/src/app/features/thong-bao/thong-bao.ts` | Trang danh sách thông báo |
| `frontend/src/app/app.routes.ts` | Khai báo route `/thong-bao` |

## 10. Tài liệu liên quan

- `docs/01-requirements.md`: yêu cầu chức năng FR-15.
- `docs/04-api-contract.md`: hợp đồng API.
- `docs/05-screens.md`: đặc tả màn hình và route.
- `docs/09-kien-truc-he-thong.md`: tổng quan kiến trúc.
- `docs/openapi.yaml`: đặc tả OpenAPI.
