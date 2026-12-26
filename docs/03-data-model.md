# 03 — Thiết kế dữ liệu

**Database:** MySQL 8 · **Charset:** `utf8mb4` · **Collation:** `utf8mb4_unicode_ci` · **Timezone:** `Asia/Ho_Chi_Minh`

Tài liệu này là nguồn chân lý cho schema. Mọi thay đổi bảng/cột phải cập nhật file này cùng commit với migration.

---

## 1. ERD

```mermaid
erDiagram
    khoa ||--o{ nganh : "có"
    khoa ||--o{ mon_hoc : "quản lý"
    nganh ||--o{ giang_vien : "thuộc"
    nganh ||--o{ lop_hanh_chinh : "thuộc"
    users ||--o| sinh_vien : "1-1"
    users ||--o| giang_vien : "1-1"
    lop_hanh_chinh ||--o{ sinh_vien : "chứa"
    mon_hoc ||--o{ lop_hoc_phan : "mở thành"
    hoc_ky ||--o{ lop_hoc_phan : "thuộc"
    giang_vien ||--o{ lop_hoc_phan : "phụ trách"
    lop_hoc_phan ||--o{ buoi_hoc : "có"
    phong_hoc ||--o{ buoi_hoc : "dùng"
    lop_hoc_phan ||--o{ dang_ky_hoc_phan : "nhận"
    sinh_vien ||--o{ dang_ky_hoc_phan : "đăng ký"
    dang_ky_hoc_phan ||--o| diem : "có"
    dang_ky_hoc_phan ||--o{ diem_danh : "được điểm danh"
    buoi_hoc ||--o{ diem_danh : "chứa"
    diem ||--o{ lich_su_diem : "ghi lịch sử"
    quy_doi_diem ||--o{ diem : "được áp dụng"
    nganh ||--o{ chuong_trinh_dao_tao : "ban hành"
    chuong_trinh_dao_tao ||--o{ chuong_trinh_mon : "gồm"
    mon_hoc ||--o{ chuong_trinh_mon : "thuộc khung"
    hoc_ky ||--o{ lich_thi : "tổ chức"
    mon_hoc ||--o{ lich_thi : "thi môn"
    phong_hoc ||--o{ lich_thi : "xếp phòng"
    users ||--o{ user_role : "được gán"
    roles ||--o{ user_role : "áp dụng"
    khoa ||--o{ user_role : "phạm vi khoa"
    roles ||--o{ role_permission : "sở hữu"
    permissions ||--o{ role_permission : "cấp cho"
    users ||--o{ nhat_ky : "thực hiện"

    khoa {
        bigint id PK
        string ma_khoa UK
        string ten_khoa
        text mo_ta
        boolean trang_thai
    }
    nganh {
        bigint id PK
        bigint khoa_id FK
        string ma_nganh UK
        string ten_nganh
        text mo_ta
        boolean trang_thai
    }
    users {
        bigint id PK
        string name
        string email UK
        text avatar_url
        string avatar_public_id
        string password
        string vai_tro
        boolean trang_thai
        boolean must_change_password
        datetime deleted_at
        bigint deleted_by
        bigint restored_by
    }
    sinh_vien {
        bigint id PK
        string ma_sv UK
        string ho_ten
        date ngay_sinh
        boolean gioi_tinh
        string email UK
        string so_dien_thoai
        text dia_chi
        bigint lop_hanh_chinh_id FK
        bigint user_id FK,UK
        boolean trang_thai
    }
    giang_vien {
        bigint id PK
        string ma_gv UK
        string ho_ten
        string email UK
        string so_dien_thoai
        bigint nganh_id FK
        bigint user_id FK,UK
        boolean trang_thai
    }
    lop_hanh_chinh {
        bigint id PK
        string ma_lop UK
        string ten_lop
        string khoa_hoc
        bigint nganh_id FK
        smallint nam_nhap_hoc
        text mo_ta
        boolean trang_thai
    }
    mon_hoc {
        bigint id PK
        string ma_mon UK
        bigint khoa_id FK
        string ten_mon
        tinyint so_tin_chi
        text mo_ta
        boolean trang_thai
    }
    hoc_ky {
        bigint id PK
        string ma_hoc_ky UK
        string ten_hoc_ky
        string nam_hoc
        tinyint ky_thu
        date ngay_bat_dau
        date ngay_ket_thuc
        datetime mo_dang_ky_luc
        datetime dong_dang_ky_luc
        string trang_thai
    }
    phong_hoc {
        bigint id PK
        string ma_phong UK
        string ten_phong
        smallint suc_chua
        boolean trang_thai
    }
    lop_hoc_phan {
        bigint id PK
        string ma_lop_hp
        bigint mon_hoc_id FK
        bigint hoc_ky_id FK
        bigint giang_vien_id FK
        smallint si_so_toi_da
        string trang_thai
        datetime chot_diem_luc
        bigint chot_diem_boi
    }
    buoi_hoc {
        bigint id PK
        bigint lop_hoc_phan_id FK
        date ngay_hoc
        time gio_bat_dau
        time gio_ket_thuc
        bigint phong_hoc_id FK
        string trang_thai
        string ly_do_huy
    }
    dang_ky_hoc_phan {
        bigint id PK
        bigint sinh_vien_id FK
        bigint lop_hoc_phan_id FK
        string trang_thai
        bigint dang_ky_boi
        datetime dang_ky_luc
        bigint huy_boi
        datetime huy_luc
        string ly_do_huy
    }
    diem_danh {
        bigint id PK
        bigint buoi_hoc_id FK
        bigint dang_ky_hoc_phan_id FK
        string trang_thai
        string ghi_chu
        bigint diem_danh_boi
        datetime diem_danh_luc
    }
    diem {
        bigint id PK
        bigint dang_ky_hoc_phan_id FK,UK
        decimal diem_chuyen_can
        decimal diem_giua_ky
        decimal diem_cuoi_ky
        decimal diem_tong_ket
        string diem_chu
        string xep_loai
        bigint quy_doi_diem_id FK
        decimal diem_he_4
        string ket_qua
    }
    quy_doi_diem {
        bigint id PK
        bigint hoc_ky_id FK,UK
        json trong_so
        json bang_quy_doi
        int so_ngay_sua_diem_danh
        string quy_tac_lam_tron
    }
    lich_su_diem {
        bigint id PK
        bigint diem_id FK
        string truong
        string gia_tri_cu
        string gia_tri_moi
        bigint nguoi_sua_id
        string ly_do
        datetime thoi_diem
    }
    chuong_trinh_dao_tao {
        bigint id PK
        bigint nganh_id FK
        string ma_ctdt UK
        string ten
        string khoa_hoc
        tinyint so_nam
        tinyint so_ky
        boolean trang_thai
    }
    chuong_trinh_mon {
        bigint id PK
        bigint chuong_trinh_dao_tao_id FK
        bigint mon_hoc_id FK
        tinyint ky_thu
        string loai_mon
        string nhom_tu_chon
        string to_hop_tu_chon
    }
    lich_thi {
        bigint id PK
        bigint hoc_ky_id FK
        bigint mon_hoc_id FK
        bigint phong_hoc_id FK
        date ngay_thi
        tinyint tiet_bat_dau
        tinyint tiet_ket_thuc
        string dot_thi
        string ghi_chu
    }
    roles {
        bigint id PK
        string ma_vai_tro UK
        string ten_vai_tro
        string mo_ta
        boolean la_he_thong
    }
    permissions {
        bigint id PK
        string ma_quyen UK
        string nhom
        string ten_quyen
        string mo_ta
    }
    role_permission {
        bigint role_id FK
        bigint permission_id FK
    }
    user_role {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
        bigint khoa_id FK
    }
    nhat_ky {
        bigint id PK
        string doi_tuong_loai
        bigint doi_tuong_id
        string hanh_dong
        json gia_tri_cu
        json gia_tri_moi
        bigint nguoi_thuc_hien_id FK
        string ghi_chu
        datetime thoi_diem
    }
```

---

## 2. Quy ước đặt tên

- Tên bảng và cột: **tiếng Việt không dấu, snake_case, số ít** (`sinh_vien`, `lop_hoc_phan`). Model khai báo `protected $table` tường minh vì Laravel mặc định plural tiếng Anh.
- Khóa ngoại: `<ten_bang>_id`.
- Giá trị enum: **tiếng Anh in hoa** (`ACTIVE`, `OPEN`, `SCHEDULED`...) để khớp hợp đồng API và FE.
- Mọi bảng nghiệp vụ có `created_at`, `updated_at`.
- Bảng xóa mềm có thêm `deleted_at`, `deleted_by`, `restored_by`.

---

## 3. Chi tiết bảng

### 3.1. `users`

| Cột | Kiểu | Null | Mặc định | Ghi chú |
|---|---|---|---|---|
| id | bigint unsigned | PK | auto | |
| name | varchar(255) | no | | Họ tên hiển thị |
| email | varchar(255) | no | | **unique**, dùng để đăng nhập |
| avatar_url | text | yes | null | URL Cloudinary. `null` = hiển thị chữ cái đầu tên |
| avatar_public_id | varchar(255) | yes | null | `public_id` trên Cloudinary, cần để xóa ảnh cũ |
| email_verified_at | timestamp | yes | null | |
| password | varchar(255) | no | | bcrypt |
| vai_tro | varchar(20) | no | `SINH_VIEN` | `ADMIN`, `GIANG_VIEN`, `SINH_VIEN` |
| trang_thai | boolean | no | true | false = khóa tài khoản |
| must_change_password | boolean | no | true | Bắt đổi mật khẩu lần đầu |
| remember_token | varchar(100) | yes | null | |
| deleted_at | timestamp | yes | null | |
| deleted_by | bigint unsigned | yes | null | FK `users.id`, `nullOnDelete` |
| restored_by | bigint unsigned | yes | null | FK `users.id`, `nullOnDelete` |
| created_at, updated_at | timestamp | yes | null | |

**Index:** `unique(email)`, `index(vai_tro)`, `index(trang_thai)`, `index(deleted_at)`.

> `email` unique toàn hệ thống. `sinh_vien.email` và `giang_vien.email` unique trong bảng của mình **và** phải kiểm tra trùng với `users.email` ở tầng service (không thể đặt unique xuyên bảng ở MySQL).

### 3.2. `sinh_vien`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_sv | varchar(50) | no | **unique**, không dùng lại mã đã xóa |
| ho_ten | varchar(255) | no | |
| ngay_sinh | date | yes | |
| gioi_tinh | boolean | no | true = Nam |
| email | varchar(255) | no | **unique** trong bảng; unique xuyên bảng với `users.email` |
| so_dien_thoai | varchar(20) | yes | |
| dia_chi | text | yes | |
| lop_hanh_chinh_id | bigint unsigned | yes | FK `lop_hanh_chinh.id`, `nullOnDelete` |
| user_id | bigint unsigned | no | **unique**, FK `users.id`, `cascadeOnDelete` |
| trang_thai | boolean | no | mặc định true |
| deleted_at | timestamp | yes | |
| deleted_by | bigint unsigned | yes | |
| restored_by | bigint unsigned | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_sv)`, `unique(email)`, `unique(user_id)`, `index(lop_hanh_chinh_id)`, `index(trang_thai)`, `index(deleted_at)`, `index(ho_ten)`.

### 3.3. `giang_vien`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_gv | varchar(50) | no | **unique** |
| ho_ten | varchar(255) | no | |
| email | varchar(255) | no | **unique**, đồng bộ `users.email` |
| so_dien_thoai | varchar(20) | yes | |
| nganh_id | bigint unsigned | yes | FK `nganh.id`, `nullOnDelete` (ADR-020) |
| user_id | bigint unsigned | no | **unique**, FK `users.id`, cascade |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_gv)`, `unique(email)`, `unique(user_id)`, `index(nganh_id)`, `index(trang_thai)`, `index(deleted_at)`.

> ADR-020: cột `chuyen_mon` (chuỗi tự do, thực tế chứa **tên ngành**) đã **xóa** và thay bằng `nganh_id`.

### 3.4. `lop_hanh_chinh`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_lop | varchar(20) | no | **unique** |
| ten_lop | varchar(255) | no | |
| khoa_hoc | varchar(20) | yes | **Khóa** (cohort, năm nhập học), ví dụ `K65`. Không phải khoa/faculty |
| nganh_id | bigint unsigned | yes | FK `nganh.id`, `nullOnDelete` (ADR-020). Khoa suy ra qua ngành |
| nam_nhap_hoc | smallint unsigned | yes | Năm nhập học, ví dụ `2023`. Còn dùng để lọc học kỳ sinh viên đã học |
| mo_ta | text | yes | |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_lop)`, `index(khoa_hoc)`, `index(nganh_id)`, `index(trang_thai)`, `index(deleted_at)`.

> Tên cột là `khoa_hoc` (khóa) để không nhập nhằng với **khoa** (faculty) — xem ADR-016.
> Từ 2026-10-30 (ADR-020), `nganh` không còn là nhãn tự do mà là khóa ngoại sang bảng `nganh`;
> khoa **không** lưu trên lớp mà suy ra qua `nganh.khoa_id` để hai cấp không lệch nhau.

### 3.5. `mon_hoc`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_mon | varchar(20) | no | **unique** |
| khoa_id | bigint unsigned | yes | FK `khoa.id`, `nullOnDelete` (ADR-020). Khoa quản lý môn |
| ten_mon | varchar(255) | no | |
| so_tin_chi | tinyint unsigned | no | 1–10 (validate app) |
| so_tiet_ly_thuyet | smallint unsigned | no | Mặc định 0. Dùng tính tổng tiết & ngưỡng cấm thi |
| so_tiet_thuc_hanh | smallint unsigned | no | Mặc định 0 |
| loai_hoc_phan | varchar(20) | no | `LY_THUYET` (mặc định), `THUC_HANH`, `DO_AN`, `THUC_TAP`. Quy tắc phân loại & hệ quả: [14-dac-ta-loai-hoc-phan-va-dieu-kien-du-thi.md](14-dac-ta-loai-hoc-phan-va-dieu-kien-du-thi.md) §1 |
| mo_ta | text | yes | |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

### 3.6. `hoc_ky`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_hoc_ky | varchar(20) | no | **unique**, ví dụ `2026-1` |
| ten_hoc_ky | varchar(255) | no | |
| nam_hoc | varchar(9) | no | Ví dụ `2026-2027`. Dùng tính năm thứ |
| ky_thu | tinyint unsigned | no | 1, 2 hoặc 3 (học kỳ hè) |
| ngay_bat_dau | date | no | |
| ngay_ket_thuc | date | no | phải > `ngay_bat_dau` |
| mo_dang_ky_luc | datetime | no | |
| dong_dang_ky_luc | datetime | no | phải > `mo_dang_ky_luc` |
| trang_thai | varchar(20) | no | `UPCOMING`, `ONGOING`, `CLOSED` |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_hoc_ky)`, `unique(nam_hoc, ky_thu)`, `index(trang_thai)`, `index(ngay_bat_dau)`.

> **Vòng đời chỉ tiến** (BR-24): `UPCOMING → ONGOING → CLOSED`; `CLOSED` không quay lại. Chỉ một kỳ `ONGOING` tại một thời điểm.
> Hai học kỳ không chồng lấn `[ngay_bat_dau, ngay_ket_thuc]`; đợt đăng ký có thể mở sớm và phải đóng không muộn hơn ngày bắt đầu kỳ (BR-25).
> Học kỳ `CLOSED` không được xóa (FR-06.04).

### 3.7. `phong_hoc`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_phong | varchar(20) | no | **unique** |
| ten_phong | varchar(255) | no | |
| suc_chua | smallint unsigned | no | > 0 |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

### 3.8. `lop_hoc_phan`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_lop_hp | varchar(30) | no | unique theo học kỳ. Định dạng `<mã lớp hành chính>-<mã môn>`, vd `68PM2-396602`; khi một môn mở 2 lớp cho cùng lớp HC thì thêm hậu tố nhóm `-2`. Xem `docs/11` V1 |
| mon_hoc_id | bigint unsigned | no | FK `mon_hoc.id`, `restrictOnDelete` |
| hoc_ky_id | bigint unsigned | no | FK `hoc_ky.id`, `restrictOnDelete` |
| giang_vien_id | bigint unsigned | no | FK `giang_vien.id`, `restrictOnDelete` |
| si_so_toi_da | smallint unsigned | no | > 0 |
| si_so_hien_tai | smallint unsigned | no | mặc định `0`; cập nhật nguyên tử (Atomic Conditional Update) khi ĐK/hủy |
| trang_thai | varchar(20) | no | `OPEN`, `CLOSED`, `CANCELLED` |
| chot_diem_luc | datetime | yes | null = chưa chốt |
| chot_diem_boi | bigint unsigned | yes | FK `users.id`, `nullOnDelete` |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(hoc_ky_id, ma_lop_hp)`, `index(mon_hoc_id)`, `index(giang_vien_id)`, `index(trang_thai)`, `index(deleted_at)`, `index(hoc_ky_id, trang_thai, si_so_hien_tai)` (`idx_lhp_hk_tt_siso`).

> `unique(hoc_ky_id, ma_lop_hp)` **không** lọc `deleted_at`, nên bản ghi xóa mềm vẫn giữ chỗ mã — đúng BR-01.
> Mã môn nằm ngay trong `ma_lop_hp` nên ràng buộc này vẫn đủ: hai lớp khác môn không thể trùng mã,
> không cần thêm `mon_hoc_id` vào unique key.
> `si_so_hien_tai` được cập nhật nguyên tử ngay trong transaction đăng ký/hủy (và đồng bộ về 0 khi hủy lớp), tránh chạy `COUNT(*)` lặp lại trên mọi request; có lệnh `php artisan qllh:sync-si-so` để đối chiếu lại khi cần.
> **`nam_thu` đã bị xoá 2026-11-12.** Đây từng là ràng buộc thô ở cấp lớp (ADR-016), nhưng nó chặn
> luôn sinh viên khóa trước đăng ký học lại vào lớp khóa dưới. Luật thay thế: chặn môn đã **đạt**
> (BR-33), cho phép môn **chưa đạt**. Xem `docs/11`.

### 3.9. `buoi_hoc`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| lop_hoc_phan_id | bigint unsigned | no | FK `lop_hoc_phan.id`, cascade |
| ngay_hoc | date | no | |
| gio_bat_dau | time | no | |
| gio_ket_thuc | time | no | > `gio_bat_dau` |
| phong_hoc_id | bigint unsigned | no | FK `phong_hoc.id`, `restrictOnDelete` |
| trang_thai | varchar(20) | no | `SCHEDULED`, `DONE`, `CANCELLED` |
| ly_do_huy | varchar(255) | yes | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `index(lop_hoc_phan_id, ngay_hoc)`, `index(phong_hoc_id, ngay_hoc)`, `index(ngay_hoc)`, `index(trang_thai)`, `index(deleted_at)`.

> **Định nghĩa "chưa diễn ra":** `trang_thai = 'SCHEDULED'` **và** `ngay_hoc` + `gio_ket_thuc` > thời điểm hiện tại.
> **Conflict giảng viên** kiểm tra qua join `lop_hoc_phan.giang_vien_id` (không lưu lặp `giang_vien_id` trên `buoi_hoc`).

### 3.10. `dang_ky_hoc_phan`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| sinh_vien_id | bigint unsigned | no | FK `sinh_vien.id`, `restrictOnDelete` |
| lop_hoc_phan_id | bigint unsigned | no | FK `lop_hoc_phan.id`, `restrictOnDelete` |
| trang_thai | varchar(20) | no | `ACTIVE`, `CANCELLED` |
| dang_ky_boi | bigint unsigned | no | FK `users.id` |
| dang_ky_luc | datetime | no | |
| huy_boi | bigint unsigned | yes | FK `users.id` |
| huy_luc | datetime | yes | |
| ly_do_huy | varchar(255) | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(sinh_vien_id, lop_hoc_phan_id)`, `index(lop_hoc_phan_id, trang_thai)`, `index(sinh_vien_id, trang_thai)`, `index(dang_ky_luc)`.

> Không dùng soft delete. Hủy = `CANCELLED`. Đăng ký lại = cập nhật chính dòng này về `ACTIVE` (BR-20).
> **Danh sách điểm danh tại buổi X:** đăng ký có `dang_ky_luc <= thời điểm buổi học` và (`huy_luc` null hoặc `huy_luc > thời điểm buổi học`).
> **Đăng ký lại bị chặn khi dòng đã có `diem`** (409 `HAS_GRADE_OR_ATTENDANCE`, BR-27) — tránh hồi sinh điểm cũ. `diem_danh` cũ giữ nguyên nhưng không tính vào chuyên cần vì buổi đó nằm trước `dang_ky_luc` mới (§5.3).

### 3.11. `diem_danh`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| buoi_hoc_id | bigint unsigned | no | FK `buoi_hoc.id`, cascade |
| dang_ky_hoc_phan_id | bigint unsigned | no | FK `dang_ky_hoc_phan.id`, cascade |
| trang_thai | varchar(20) | no | `PRESENT`, `LATE`, `ABSENT`, `EXCUSED` |
| ghi_chu | varchar(255) | yes | |
| diem_danh_boi | bigint unsigned | no | FK `users.id` |
| diem_danh_luc | datetime | no | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(buoi_hoc_id, dang_ky_hoc_phan_id)`, `index(dang_ky_hoc_phan_id)`.

### 3.12. `diem`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| dang_ky_hoc_phan_id | bigint unsigned | no | **unique**, FK cascade |
| diem_chuyen_can | decimal(4,2) | yes | 0.00–10.00 |
| diem_giua_ky | decimal(4,2) | yes | |
| diem_cuoi_ky | decimal(4,2) | yes | |
| diem_tong_ket | decimal(4,2) | yes | Tính tự động |
| diem_chu | varchar(2) | yes | `A`, `B+`, `B`, `C+`, `C`, `D+`, `D`, `F` |
| xep_loai | varchar(100) | yes | Phân loại theo quy định |
| quy_doi_diem_id | bigint unsigned | yes | FK `quy_doi_diem.id`; null giữ nguyên nguồn gốc legacy chưa xác định |
| diem_he_4 | decimal(3,2) | yes | 0.00–4.00, suy ra từ `diem_chu` |
| ket_qua | varchar(20) | yes | `DAT`, `KHONG_DAT` |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(dang_ky_hoc_phan_id)`, `index(ket_qua)`, `index(diem_chu)`.

> `diem_tong_ket`, `diem_chu`, `xep_loai`, `diem_he_4`, `ket_qua` chỉ có giá trị khi đủ 3 điểm thành phần; ngược lại null.
> Công thức và bảng quy đổi đọc từ cấu hình `quy_doi_diem` gắn với học kỳ. Gửi lại các thành phần không đổi không tính lại kết quả legacy.

### 3.13. `lich_su_diem`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| diem_id | bigint unsigned | no | FK `diem.id`, cascade |
| truong | varchar(30) | no | `diem_chuyen_can`, `diem_giua_ky`, `diem_cuoi_ky`, `diem_tong_ket`, `diem_chu`, `xep_loai`, `diem_he_4`, `ket_qua` |
| gia_tri_cu | varchar(50) | yes | |
| gia_tri_moi | varchar(50) | yes | |
| nguoi_sua_id | bigint unsigned | no | FK `users.id` |
| ly_do | varchar(255) | yes | |
| thoi_diem | datetime | no | |

**Index:** `index(diem_id, thoi_diem)`.

### 3.14. `quy_doi_diem`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| hoc_ky_id | bigint unsigned | no | **unique**, FK `hoc_ky.id`, restrict delete; mỗi học kỳ có tối đa một cấu hình |
| trong_so | json | no | Trọng số ba điểm thành phần |
| bang_quy_doi | json | no | Các khoảng liên tục từ 0 đến 10 |
| so_ngay_sua_diem_danh | int unsigned | no | Số ngày cho phép sửa điểm danh, mặc định 7 |
| quy_tac_lam_tron | varchar(30) | no | `HALF_UP_2`: half-up đến 2 chữ số trước tra bảng |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(hoc_ky_id)`.

Chỉ cấu hình của học kỳ `UPCOMING` được sửa. Khi học kỳ bắt đầu, cấu hình bị khóa;
thay đổi cho các học kỳ tương lai không làm thay đổi điểm đã lưu của học kỳ cũ.
`diem.quy_doi_diem_id` ghi lại cấu hình đã dùng để tính điểm và để null với dữ liệu
legacy chưa biết nguồn gốc; không backfill suy đoán.

### 3.15. `cau_hinh`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| khoa | varchar(100) | no | **unique**, ví dụ `diem.trong_so` |
| gia_tri | json | no | |
| mo_ta | varchar(255) | yes | |
| created_at, updated_at | timestamp | yes | |

**Giá trị mặc định** (dùng để khởi tạo quy định năm học):

```json
{
  "diem.trong_so": { "chuyen_can": 0.25, "giua_ky": 0.25, "cuoi_ky": 0.50 },
  "diem.bang_quy_doi": [
    { "tu": 8.5, "den": 10.0, "chu": "A", "he_4": 4.0, "xep_loai": "Giỏi", "dat": true },
    { "tu": 8.0, "den": 8.49, "chu": "B+", "he_4": 3.5, "xep_loai": "Khá giỏi", "dat": true },
    { "tu": 7.0, "den": 7.99, "chu": "B", "he_4": 3.0, "xep_loai": "Khá", "dat": true },
    { "tu": 6.5, "den": 6.99, "chu": "C+", "he_4": 2.5, "xep_loai": "Trung bình khá", "dat": true },
    { "tu": 5.5, "den": 6.49, "chu": "C", "he_4": 2.0, "xep_loai": "Trung bình", "dat": true },
    { "tu": 5.0, "den": 5.49, "chu": "D+", "he_4": 1.5, "xep_loai": "Trung bình yếu", "dat": true },
    { "tu": 4.0, "den": 4.99, "chu": "D", "he_4": 1.0, "xep_loai": "Yếu", "dat": true },
    { "tu": 0.0, "den": 3.99, "chu": "F", "he_4": 0.0, "xep_loai": "Kém (không đạt)", "dat": false }
  ],
  "diem.diem_danh.sua_trong_so_ngay": 7
}
```

`cau_hinh` lưu bộ giá trị mặc định để khởi tạo cấu hình học kỳ. Khi một học kỳ
được chọn, `quy_doi_diem.hoc_ky_id` là nguồn cấu hình riêng; điểm đã tính giữ
nguyên kết quả và khóa tham chiếu của nó.

### 3.15b. `nhat_ky`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| doi_tuong_loai | varchar(50) | no | `users`, `lop_hoc_phan`, `diem`, ... |
| doi_tuong_id | bigint unsigned | no | |
| hanh_dong | varchar(50) | no | `TAO`, `CAP_NHAT`, `XOA`, `KHOI_PHUC`, `KHOA`, `MO_KHOA`, `DOI_TRANG_THAI`, `CHOT_DIEM` |
| gia_tri_cu | json | yes | |
| gia_tri_moi | json | yes | |
| nguoi_thuc_hien_id | bigint unsigned | yes | FK `users.id`, `nullOnDelete` |
| ghi_chu | varchar(255) | yes | Lý do mở khóa điểm, lý do hủy... |
| thoi_diem | datetime | no | |

**Index:** `index(doi_tuong_loai, doi_tuong_id)`, `index(nguoi_thuc_hien_id)`, `index(thoi_diem)`.

### 3.16. `menu`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ten | varchar(100) | no | |
| url | varchar(2048) | no | Bắt đầu bằng `/`, `#` hoặc `http(s)://`. Khớp `max:2048` trong `MenuRequest` (migration `2026_10_28_000100` nới từ 255) |
| vi_tri | varchar(20) | no | `header`, `sidebar` |
| nhom | varchar(100) | yes | |
| vai_tro | json | yes | **Mảng** vai trò được thấy mục, ví dụ `["ADMIN","GIANG_VIEN"]`; null = mọi vai trò |
| thu_tu | integer | no | mặc định 0 |
| trang_thai | boolean | no | |
| created_at, updated_at | timestamp | yes | |

**Index:** `index(vi_tri, trang_thai, thu_tu)`.

> **Vì sao `vai_tro` là mảng (2026-10-27, migration `2026_10_27_000100`):** cột cũ
> `varchar(20)` chỉ chứa một giá trị nên không diễn đạt được "ADMIN và GIANG_VIEN
> cùng thấy một mục". Cách chữa tạm khi đó là cho ADMIN thấy tất cả, nhưng như vậy
> ADMIN lại thấy cả `/dang-ky-cua-toi` và `/diem-cua-toi` — hai trang chỉ có nghĩa
> với sinh viên. Nay quy ước: **mục hiện khi `vai_tro` chứa vai trò đang xem**,
> không có ngoại lệ ADMIN. Giá trị phải khớp `data.roles` của route tương ứng.


### 3.17. `khoa`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| ma_khoa | varchar(20) | no | **unique**, kể cả bản ghi xóa mềm (BR-01) |
| ten_khoa | varchar(255) | no | |
| mo_ta | text | yes | |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_khoa)`, `index(trang_thai)`, `index(deleted_at)`.

### 3.18. `nganh`

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | PK | |
| khoa_id | bigint unsigned | no | FK `khoa.id`, **restrictOnDelete** — ngành không thể ngoài khoa |
| ma_nganh | varchar(20) | no | **unique** |
| ten_nganh | varchar(255) | no | |
| mo_ta | text | yes | |
| trang_thai | boolean | no | |
| deleted_at, deleted_by, restored_by | | yes | |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_nganh)`, `unique(khoa_id, ten_nganh)`, `index(khoa_id)`, `index(trang_thai)`, `index(deleted_at)`.

> Hai bảng này là danh mục hai cấp theo ADR-020. `giang_vien.nganh_id`,
> `lop_hanh_chinh.nganh_id` trỏ về `nganh`; `mon_hoc.khoa_id` trỏ về `khoa`.
> **`lop_hoc_phan` cố ý không có cột khoa/ngành** — suy ra qua `mon_hoc`.

### 3.19. `chuong_trinh_dao_tao`

Chương trình khung của một **ngành × một khóa** (ADR-024). Một ngành chỉ có một chương trình
cho mỗi khóa; đổi chương trình cho khóa mới thì tạo bản mới.

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | no | PK |
| ma_ctdt | varchar(30) | no | unique, vd `CT-KTPM-K68` |
| nganh_id | bigint unsigned | no | FK `nganh.id`, `restrictOnDelete` |
| khoa_hoc | varchar(20) | no | Khóa (cohort), vd `K68`. Cùng từ vựng `lop_hanh_chinh.khoa_hoc` |
| ten | varchar(255) | no | vd "Kỹ thuật phần mềm — Khóa K68" |
| mo_ta | text | yes | |
| trang_thai | boolean | no | `true` = đang áp dụng |
| deleted_at, deleted_by, restored_by | | yes | Xóa mềm |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(ma_ctdt)`, `unique(nganh_id, khoa_hoc)`, `index(khoa_hoc)`, `index(trang_thai)`, `index(deleted_at)`.

### 3.20. `chuong_trinh_mon`

Một môn trong chương trình, kèm kỳ thứ và loại bắt buộc/tự chọn.

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | bigint unsigned | no | PK |
| chuong_trinh_id | bigint unsigned | no | FK `chuong_trinh_dao_tao.id`, `cascadeOnDelete` |
| mon_hoc_id | bigint unsigned | no | FK `mon_hoc.id`, `restrictOnDelete` |
| ky_thu | tinyint unsigned | yes | Kỳ thứ 1–10 trong chương trình. **`null` = chưa gán kỳ** — sinh viên không thấy môn này khi đăng ký |
| bat_buoc | boolean | no | `true` = bắt buộc, `false` = tự chọn |
| loai_mon | varchar(20) | no | `BAT_BUOC` / `TU_CHON` / `DIEU_KIEN`. Môn `DIEU_KIEN` (GDQP, GDTC) phải qua nhưng **không cộng vào tổng tín chỉ** và không tính GPA |
| nhom_tu_chon | varchar(40) | yes | Cụm tự chọn — một "điểm chọn" độc lập (vd `HK8`). `null` với môn bắt buộc/điều kiện |
| to_hop_tu_chon | varchar(40) | yes | Phương án trong cụm (vd `TC1`, `TC2`, `A`, `B`). Sinh viên chọn **đúng một** phương án mỗi cụm |
| created_at, updated_at | timestamp | yes | |

**Index:** `unique(chuong_trinh_id, mon_hoc_id)`, `index(ky_thu)`, `index(mon_hoc_id)`, `index(chuong_trinh_id, nhom_tu_chon, to_hop_tu_chon)` (`ctm_nhom_tohop_idx`).

> **Tổng tín chỉ tối thiểu để tốt nghiệp** (`tong_tin_chi_toi_thieu`): bắt buộc + tự chọn lẻ
> + mỗi cụm tự chọn lấy phương án nhỏ nhất; **bỏ môn điều kiện**. Cài đặt ở
> `App\Support\TongTinChiToiThieu` (chi tiết) và truy vấn phụ trong
> `QuanLyChuongTrinhService::ganTongToiThieu` (danh sách). Khác với `tong_tin_chi`
> là tổng thô mọi dòng trong khung (KTPM: thô 197, tối thiểu 180).

> Không có xóa mềm: gỡ môn khỏi chương trình là xóa cứng dòng này, lịch sử nằm ở `nhat_ky`.
> Không có cột nối `lop_hoc_phan` với CTĐT — quan hệ suy qua `(nganh_id, khoa_hoc)`.


### 3.21. `notifications` (Laravel Notification)

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| id | uuid | PK | |
| type | varchar(255) | no | Lớp notification |
| notifiable_type, notifiable_id | varchar, bigint | no | Morph tới `users` |
| data | text | no | JSON nội dung thông báo |
| read_at | timestamp | yes | `null` = chưa đọc |
| created_at, updated_at | timestamp | yes | |

**Index:** `notifications_unread_lookup (notifiable_type, notifiable_id, read_at)`.

> Nguồn thông báo duy nhất hiện tại là Laravel Notification với `via() = ['database']`; FE polling `GET /api/notifications/unread-count` (30 giây, dừng khi tab ẩn).

### 3.22. Bảng hệ thống giữ nguyên

`personal_access_tokens` (Sanctum), `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.

> **Lưu ý:** bảng buổi học đặt tên `buoi_hoc`, **không** dùng `sessions` để tránh xung đột với session driver `database`.

---

## 4. Chiến lược xóa mềm

- Dùng `SoftDeletes` trên: `users`, `sinh_vien`, `giang_vien`, `lop_hanh_chinh`, `mon_hoc`, `hoc_ky`, `phong_hoc`, `lop_hoc_phan`, `buoi_hoc`, `menu`.
- Không dùng trên: `dang_ky_hoc_phan` (dùng CANCELLED), `diem_danh`, `diem`, `lich_su_diem`, `nhat_ky`, `cau_hinh`.
- Unique index **không** bao gồm `deleted_at` → bản ghi đã xóa vẫn chiếm mã (BR-01).
- Xóa kéo theo: `sinh_vien`/`giang_vien` → `users`; `lop_hoc_phan` → `buoi_hoc`.
- Khôi phục kiểm tra cha chưa xóa; ghi `restored_by` và `nhat_ky`.

---

## 5. Quy tắc tính toán

### 5.1. Điểm tổng kết, điểm chữ, hệ 4

```
diem_tong_ket = round(
    diem_chuyen_can * 0.25 +
    diem_giua_ky    * 0.25 +
    diem_cuoi_ky    * 0.50, 2)
```

Sau đó tra `cau_hinh["diem.bang_quy_doi"]` để lấy `diem_chu`, `diem_he_4`, `xep_loai`, `ket_qua`.

> **Ngoại lệ BR-35:** với `DO_AN` và `THUC_TAP`, **không** dùng công thức 25/25/50; `diem_tong_ket` được nhập trực tiếp, `diem_chuyen_can`/`diem_giua_ky`/`diem_cuoi_ky` = `null`, sau đó quy đổi trực tiếp sang điểm chữ/hệ 4. Cảnh báo cấm thi (BR-36) không áp dụng (`duoc_du_thi = null`). Xem `docs/14`.

Bảng quy đổi mặc định (theo quy chế trường):

| Điểm tổng kết | Điểm chữ | Hệ 4 | Kết quả |
|---|---|---|---|
| 8.5 – 10.0 | A | 4.0 | ĐẠT |
| 7.0 – 8.49 | B | 3.0 | ĐẠT |
| 5.5 – 6.99 | C | 2.0 | ĐẠT |
| 4.0 – 5.49 | D | 1.0 | ĐẠT |
| 0.0 – 3.99 | F | 0.0 | KHÔNG ĐẠT |

> Điểm chữ có `+`/`−` (`B+` = 3.5, `C+` = 2.5, `D+` = 1.5) **không dùng ở bản 1**. Bảng quy đổi lưu trong `cau_hinh` dưới dạng mảng, nên khi trường đổi quy chế chỉ cần sửa cấu hình, không sửa code — kể cả thêm lại mức `+`.
> Khoảng được kiểm tra liên tục, không chồng lấn và phủ kín 0–10.

### 5.2. GPA học kỳ và GPA tích lũy

**Học lại:** mỗi môn chỉ tính **một lần**, lấy `diem_tong_ket` **cao nhất** trong các lần học (ADR-018, BR-28). Điểm của lần không được chọn vẫn lưu và vẫn hiển thị trong lịch sử học tập, chỉ không tham gia GPA.

```
-- Với mỗi môn, chọn lần học có điểm tổng kết cao nhất
mon_tinh_gpa = { mon_hoc_id → max(diem_tong_ket) }

gpa_he_4 = round(
    sum(diem_he_4_cua_lan_tot_nhat * mon_hoc.so_tin_chi) /
    sum(mon_hoc.so_tin_chi), 2)

gpa_he_10 = round(
    sum(diem_tong_ket_cao_nhat * mon_hoc.so_tin_chi) /
    sum(mon_hoc.so_tin_chi), 2)
```

**GPA học kỳ** chỉ xét đăng ký `ACTIVE` thuộc học kỳ đó. **GPA tích lũy (CPA)** xét toàn bộ học kỳ đã `CLOSED`. Cả hai đều:

- Chỉ tính đăng ký có `diem_tong_ket` khác null.
- **Bao gồm môn KHÔNG ĐẠT.**
- Trả cả hai hệ để hiển thị song song.

> Khi môn được học lại **trong cùng một học kỳ** (bị chặn bởi BR-08), quy tắc max không phát sinh. Quy tắc này chỉ có tác dụng với học lại ở kỳ khác.

### 5.3. Tỷ lệ chuyên cần

```
ty_le = (so_PRESENT + so_LATE) / (tong_buoi_da_diem_danh - so_EXCUSED)
```

Chỉ tính các buổi có `ngay_hoc >= dang_ky_luc` của đăng ký hiện tại (BR-27) — buổi diễn ra trước khi sinh viên đăng ký lại không bị tính là vắng.

Nếu mẫu số = 0 → trả `null`, UI hiển thị "—".

### 5.4. Sĩ số hiện tại

- Cột `lop_hoc_phan.si_so_hien_tai` lưu số đăng ký `ACTIVE` theo thời gian thực bằng Atomic Conditional Update (`UPDATE ... SET si_so_hien_tai = si_so_hien_tai + 1 WHERE id = ? AND trang_thai = 'OPEN' AND si_so_hien_tai < si_so_toi_da`), đảm bảo bất biến:

```
si_so_hien_tai = count(dang_ky_hoc_phan WHERE lop_hoc_phan_id = ? AND trang_thai = 'ACTIVE') <= si_so_toi_da
```

### 5.5. Trùng lịch

Hai buổi trùng khi **cùng ngày** và:

```
gio_bat_dau_moi < gio_ket_thuc_cu AND gio_ket_thuc_moi > gio_bat_dau_cu
```

Bỏ qua bản ghi đang sửa và bản ghi `CANCELLED`/đã xóa.

### 5.6. Năm thứ của sinh viên — đã bãi bỏ

`sinh_vien::namThuTrong()` và cột `lop_hoc_phan.nam_thu` đã bị xoá 2026-11-12 (BR-23 bãi bỏ).
Lý do: nó chặn chính luồng học lại — sinh viên khóa trước muốn học lại môn đã rớt phải vào lớp
khóa dưới, mà lớp đó mang `nam_thu` khác nên bị từ chối `WRONG_STUDY_YEAR`.

Luật hiện hành (**BR-33**): chặn đăng ký khi môn đã **đạt**, cho phép khi **chưa đạt** — không
phụ thuộc khóa hay năm. Xem `docs/11`.

### 5.7. Index đề xuất cho dashboard TEACHER/STUDENT (chưa tạo)

Đặc tả `GET /api/dashboard/teacher` và `/student` (`04-api-contract.md` §14) cần đọc
`buoi_hoc` và `diem_danh` theo từng lớp/đăng ký. Ba index dưới đây **đề xuất**, chưa có
migration — chi tiết lý do và kết luận "không bắt buộc" nằm ở `04-api-contract.md` §18b:

| Bảng | Index đề xuất | Thay cho |
|---|---|---|
| `diem_danh` | `(dang_ky_hoc_phan_id, buoi_hoc_id)` | `index(dang_ky_hoc_phan_id)` hiện có |
| `buoi_hoc` | `(lop_hoc_phan_id, trang_thai, ngay_hoc)` | `index(lop_hoc_phan_id, ngay_hoc)` hiện có |
| `dang_ky_hoc_phan` | `(sinh_vien_id, trang_thai, lop_hoc_phan_id)` | `index(sinh_vien_id, trang_thai)` hiện có |

> Bảng §3.9 và §3.10 ở trên ghi index **hiện có**. Khi user duyệt một index trong bảng này,
> sửa luôn dòng index của bảng tương ứng ở §3 và ghi migration vào §6.

---

## 6. Thứ tự migration

Đã triển khai ngày 2026-10-21. Tên file thật dùng tiền tố `2026_10_21_`:

```
0001_01_01_000000_create_users_table              (giữ nguyên)
2026_10_16_000001_add_vai_tro_to_users_table      (giữ, sửa default → sinh_vien)
2026_10_21_000900_add_cot_nghiep_vu_to_users_table   (must_change_password, soft delete)
2026_10_21_001000_create_lop_hanh_chinh_table
2026_10_21_001100_create_mon_hoc_table
2026_10_21_001200_create_hoc_ky_table
2026_10_21_001300_create_phong_hoc_table
2026_10_21_001400_create_giang_vien_table
2026_10_21_001500_create_sinh_vien_table
2026_10_21_001600_create_lop_hoc_phan_table
2026_10_21_001700_create_buoi_hoc_table
2026_10_21_001800_create_dang_ky_hoc_phan_table
2026_10_21_001900_create_diem_danh_table
2026_10_21_002000_create_diem_table
2026_10_21_002100_create_lich_su_diem_table
2026_10_21_002200_create_cau_hinh_table
2026_10_21_002300_create_nhat_ky_table
2026_10_21_002400_create_menu_table
2026_10_24_000100_doi_khoa_thanh_khoa_hoc_tren_lop_hanh_chinh   (ADR-016)
2026_10_24_000200_them_nam_hoc_ky_thu_vao_hoc_ky               (ADR-016, ADR-017)
2026_10_24_000300_them_nam_thu_vao_lop_hoc_phan                 (ADR-016)
2026_11_12_000100_bo_nam_thu_khoi_lop_hoc_phan                    (bãi bỏ BR-23)
2026_10_27_000100_doi_menu_vai_tro_thanh_mang                   (ADR — menu.vai_tro thành mảng)
2026_10_28_000100_noi_dai_cot_url_menu                          (varchar 255 → 2048)
2026_10_30_000100_tao_bang_khoa_va_nganh                        (ADR-020)
2026_10_30_000200_them_khoa_nganh_vao_mon_hoc_giang_vien_lop_hanh_chinh  (ADR-020, có chuyển dữ liệu)
2026_12_14_000100_create_rbac_tables                                (Phase 1 RBAC: roles, permissions, role_permission, user_role)
2026_12_14_000200_them_si_so_hien_tai_vao_lop_hoc_phan              (Phase 3: cột si_so_hien_tai + idx_lhp_hk_tt_siso + backfill)
```

Migration cũ của `lop_hocs`, `sinh_viens`, `menus` đã **xóa** (dữ liệu chỉ là seed), thay bằng bộ mới. Xem [07-decisions.md](07-decisions.md) ADR-003.

> **Ghi chú triển khai:** `menu` dùng số ít (không phải `menus`). Bảng `users` giữ nguyên tên số nhiều vì là bảng hệ thống của Laravel.

---

## 7. Dữ liệu seed cho demo

Số liệu **thực tế sau khi chạy `php artisan migrate:fresh --seed`** ngày 2026-10-21:

| Bảng | Thiết kế | Thực tế | Ghi chú |
|---|---|---|---|
| khoa | 1 | 1 | `CNTT` — `KhoaNganhSeeder` |
| nganh | 5 | 5 | KTPM, HTTT, KHMT, MTTT, ATTT — đều thuộc khoa CNTT |
| users | 553 | 555 | 3 admin (1 demo + 2 phụ) + 51 giảng viên + 501 sinh viên |
| lop_hanh_chinh | 20 | 20 | |
| mon_hoc | 30 | 30 | |
| hoc_ky | 3 | 3 | `2025-2` CLOSED · `2026-1` ONGOING · `2026-2` UPCOMING |
| phong_hoc | 25 | 25 | |
| lop_hoc_phan | 150 | 150 | 80 thuộc `2026-1` (OPEN), 40 thuộc `2025-2` (CLOSED), 30 thuộc `2026-2` (OPEN — để mở luồng đăng ký) |
| buoi_hoc | ~2.500 | 2.550 | 17 buổi/lớp, lịch hàng tuần |
| dang_ky_hoc_phan | ~4.000 | 7.028 | 8 lớp/SV ở `2026-1`, 6 lớp/SV ở `2025-2`; `2026-2` **cố ý chưa có đăng ký** để demo đợt đăng ký |
| diem_danh | ~30.000 | 76.381 | chỉ cho buổi `DONE` (toàn bộ buổi của `2026-2` còn `SCHEDULED` nên không có dòng nào) |
| diem | ~4.000 | ~4.700 | `2025-2` (toàn bộ lớp đã đóng) + `2026-1` (chỉ lớp đã qua ≥ 8 buổi `DONE`) — kỳ đang chạy cần có điểm để dashboard giảng viên vẽ được "Điểm TB lớp phụ trách" |

**Dữ liệu cố ý tạo để kiểm chứng nghiệp vụ:**
- `68PM2-<mã môn>` (2026-1) đăng ký **đầy** → dùng test `SECTION_FULL`.
- 79 lớp còn lại của `2026-1` còn chỗ → dùng demo luồng đăng ký.
- 39/40 lớp của `2025-2` đầy vì sức chứa nhỏ hơn nhu cầu — phản ánh học kỳ đã kết thúc.
- Điểm chữ phân bố theo `2025-2`; `2026-1` chỉ sinh điểm cho lớp đã qua đủ buổi, và **không** chốt điểm (chốt là thao tác của giảng viên).

Tài khoản demo: `admin@example.com` / `password`, `giangvien@example.com` / `password`, `sinhvien@example.com` / `password`.
Ngoài ra có `admin2@example.com`, `admin3@example.com` và 3 tài khoản RBAC mẫu cùng mật khẩu `password`: `daotao@example.com` (`PHONG_DAO_TAO`), `khaothi@example.com` (`PHONG_KHAO_THI`), `truongkhoa@example.com` (`TRUONG_KHOA` — phạm vi Khoa CNTT, kèm hồ sơ giảng viên).
