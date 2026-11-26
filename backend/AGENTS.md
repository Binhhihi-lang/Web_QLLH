# Quy tắc Backend (Laravel 13 + PHP 8.3 + MySQL)

## Kiến trúc bắt buộc

Luồng xử lý một request API trong `backend/`:

`routes/api.php` → Middleware (`SetApiLocale`, `auth:sanctum`, `YeuCauDoiMatKhau`, `CheckVaiTro` / `vai.tro:...`, `CheckTaiKhoanHoatDong`) → **Controller mỏng** → **Policy** (`Gate::authorize`) → **Service** (`DB::transaction`) → **Eloquent Model** → **JsonResource** + `App\Traits\ApiResponseTrait`

1. **Controller mỏng:** Chỉ nhận `FormRequest` (đã validate), gọi `Gate::authorize(...)` nếu có Policy, ủy quyền xử lý cho Service và trả về qua `ApiResponseTrait` (`success`, `message`, `data`). Không viết logic nghiệp vụ hoặc query phức tạp trong Controller.
2. **Transaction ở Service:** Mọi thao tác ghi nhiều bảng hoặc có khóa dòng (`lockForUpdate()`) phải bọc trong `DB::transaction(...)` ở tầng Service.
3. **Lỗi nghiệp vụ chuẩn hóa:** Ném `App\Exceptions\LoiNghiepVu` kèm `ma_loi`, thông báo tiếng Việt rõ ràng và HTTP status phù hợp (mặc định 409, xem `bootstrap/app.php`). Không trả JSON lỗi thủ công bằng cấu trúc tự chế.
4. **Phòng chống N+1 Query:** Mọi truy vấn danh sách hoặc chi tiết có quan hệ phải eager-load bằng `with(...)` / `withCount(...)` và chỉ chọn cột cần thiết khi cần tối ưu.

## Quy ước đặt tên & Hợp đồng API

- **Tiếng Việt không dấu (`ADR-002`):** Tên bảng, cột CSDL, tham số query và key JSON trả về dùng tiếng Việt không dấu `snake_case` (trừ các endpoint và field hệ thống đã chốt trong `docs/04-api-contract.md` như `label` cho `/api/options/*`, `q`, `sort_by`, `sort_dir`, `per_page`).
- **Vai trò viết IN HOA (`ADR-015`):** `ADMIN`, `GIANG_VIEN`, `SINH_VIEN`.
- **Phân quyền 2 lớp:** Middleware `vai.tro:...` chặn theo vai trò ở `routes/api.php`, Policy kiểm tra quyền sở hữu dữ liệu ở Controller (`ADMIN` được `Gate::before` cho qua).
- **Đồng bộ tài liệu:** Mọi thay đổi endpoint, tham số, mã lỗi hoặc schema phải đối chiếu với `docs/03-data-model.md`, `docs/04-api-contract.md` và `docs/openapi.yaml`.

## An toàn CSDL & Kiểm thử

- **Tuyệt đối không chạy** `php artisan migrate:fresh`, `php artisan db:wipe`, hoặc `migrate:rollback` trên dữ liệu thật / staging / Aiven khi chưa có yêu cầu trực tiếp từ người dùng.
- **Sửa một chỗ, test ngay:** Khi sửa Service/Controller nào, chạy ngay test tương ứng:
  - `php artisan test --filter=<TenTest>`
- **Cổng Backend bắt buộc trước khi bàn giao:**
  - Chạy từ root: `powershell -NoProfile -ExecutionPolicy Bypass -File tools/qllh-gate.ps1 -Target be`
  - Hoặc trực tiếp trong `backend/`: `php vendor/bin/pint --test` và `php artisan test`.
