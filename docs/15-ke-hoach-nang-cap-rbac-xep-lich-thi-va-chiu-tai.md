# 15. Kế hoạch Nâng cấp Kiến trúc QLLH: RBAC · Xếp lịch thi 5.000 SV · Chịu tải Đăng ký học phần

**Mục tiêu:** Nâng cấp hệ thống QLLH từ quy mô đồ án cơ bản lên kiến trúc chuẩn production, giải quyết triệt để 3 bài toán cốt lõi:
1. **Phân quyền RBAC chuẩn hóa** (Role + Permission + Data Scope theo Khoa).
2. **Thuật toán xếp lịch thi tự động cho 5.000 sinh viên không bao giờ trùng giờ** (Câu 1.19).
3. **Kiến trúc đăng ký học phần chịu tải > 5.000 sinh viên đồng thời** (không chậm, không vượt sĩ số, không race condition).

---

## 1. Kiến trúc tổng thể sau nâng cấp

```mermaid
flowchart LR
    USER["5.000+ Sinh viên / GV / Phòng ban"] --> FE["Frontend Angular SPA"]
    FE --> LB["Nginx / Reverse Proxy"]
    LB --> API["Laravel API (PHP-FPM / Octane Multi-Worker)"]
    API --> RBAC["RBAC + Data Scope Guard"]
    RBAC --> REDIS["Redis (Cache · Permissions · Lua Seat Counter · Queue)"]
    RBAC --> EXAM["Exam Scheduler (Bitset + DSATUR)"]
    REDIS --> WORKER["Laravel Queue Workers"]
    API --> DB["MySQL 8.4 (InnoDB · Atomic Update · Unique Key)"]
    WORKER --> DB
    EXAM --> DB
```

---

## 2. Lộ trình triển khai 4 Phase

| Phase | Trọng tâm | Nhánh dự kiến | Tiêu chí nghiệm thu (Định lượng) | Trạng thái & Số đo thực tế |
|---|---|---|---|---|
| **Phase 1** | **Phân quyền RBAC chuẩn hóa** (Role + Permission + Data Scope theo Khoa) | `nang-cap-phan-quyen-rbac` | 100% test ma trận quyền pass; vai trò `PHONG_KHAO_THI` chỉ vào được Lịch thi/Điểm, bị chặn `403` ở Người dùng/Cấu hình; `TRUONG_KHOA` chỉ xem được dữ liệu thuộc khoa mình | **Hoàn thành** (`PhanQuyenRbacTest` pass) |
| **Phase 2** | **Xếp lịch thi tự động 5.000 SV** (Bitset + DSATUR + Best-Fit + Khóa học kỳ) | `nang-cap-phan-quyen-rbac` (làm chung) | Benchmark trên bộ dữ liệu giả lập **5.000 SV × 100+ môn**: **0 sinh viên trùng giờ thi**, **0 phòng trùng**, thời gian chạy thuật toán `< 1 giây`; có luồng Xem trước (`PREVIEW`) → Áp dụng (`APPLY`) | **Hoàn thành** — Benchmark **5.000 SV × 120 môn** (30.000 đăng ký, 319 ca/phòng): **120/120 môn**, **0 SV trùng giờ**, **0 phòng trùng**, **67.64 ms**; Staging API PREVIEW (kỳ `2026-2`): `200 OK`, **46 ms**, 36/36 môn |
| **Phase 3** | **Tối ưu ĐKHP chịu tải — Giai đoạn 1A** (Nginx + PHP-FPM + Cột `si_so_hien_tai` Atomic Update + Redis Cache) | `nang-cap-phan-quyen-rbac` (làm chung) | k6 `enroll-stress.js` bắn đồng thời nhiều VU vào lớp 50 chỗ: đúng **50 thành công**, **0 vượt sĩ số**, **0 deadlock/500**, giảm rõ rệt `p(95)` so với trước | **Hoàn thành** — k6 trên Docker Staging (`200` VU ĐKHP đồng thời vào lớp `50` chỗ + `20` VU duyệt lớp): **2.531/2.531 checks pass (100%)**, `314.79 req/s`, **50** HTTP `201`, **150** HTTP `409`, **0** lỗi `5xx`/deadlock; `X-Cache: HIT` **2.306/2.331 (98.9%)**, `browse_latency_ms` `med = 53.84 ms`, `p(95) = 92.66 ms`; MySQL khớp `si_so_hien_tai = 50` & `active_rows = 50` |
| **Phase 4** | **Flash-Sale Queue — Giai đoạn 1B** (Redis Lua Script giữ slot + Laravel Queue Worker bất đồng bộ + Deploy Upstash/1 nền tảng) | `hang-doi-redis-dang-ky-hoc-phan` | k6 burst 1.000–5.000 VU cùng thời điểm, API nhận lệnh `< 200 ms`, `p(95) < 500 ms`, đồng bộ MySQL chính xác 100% | Chưa triển khai |

---

## 3. Chi tiết kỹ thuật & Sơ đồ luồng từng trụ cột

### 3.1. Phase 1 — Phân quyền RBAC chuẩn hóa (Role + Permission + Data Scope)

#### Thiết kế cơ sở dữ liệu (Mở rộng từ gốc, tương thích ngược 100%)
Giữ nguyên cột `users.vai_tro` làm vai trò chính để không làm vỡ API/UI/test hiện có, đồng thời bổ sung 4 bảng chuẩn:

```mermaid
erDiagram
    users ||--o{ user_role : co_vai_tro
    roles ||--o{ user_role : duoc_gan
    roles ||--o{ role_permission : so_huu
    permissions ||--o{ role_permission : thuoc_ve
    khoa ||--o{ user_role : gioi_han_pham_vi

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
    }
    role_permission {
        bigint role_id FK
        bigint permission_id FK
    }
    user_role {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
        bigint khoa_id FK "nullable - pham vi khoa"
    }
```

#### Danh sách vai trò khởi tạo (Seed mặc định)
1. **3 vai trò hệ thống gốc (`la_he_thong = true`, không được xóa):**
   - `ADMIN`: toàn quyền hệ thống (`Gate::before` vẫn giữ cho super-admin).
   - `GIANG_VIEN`: dạy học, điểm danh, nhập/chốt điểm các lớp mình phụ trách.
   - `SINH_VIEN`: xem lịch học/lịch thi, đăng ký học phần, xem điểm và chuyên cần cá nhân.
2. **3 vai trò mở rộng cho vận hành thực tế:**
   - `PHONG_DAO_TAO`: quản lý khoa/ngành/môn học/CTĐT/học kỳ/phòng học/lớp học phần và đăng ký hộ — **không** được quản lý người dùng hệ thống hay khôi phục thùng rác nhạy cảm.
   - `PHONG_KHAO_THI`: xếp lịch thi, chạy xếp lịch thi tự động, xem/chốt/mở khóa điểm — **không** sửa danh mục đào tạo hay phân quyền.
   - `TRUONG_KHOA`: gắn kèm `khoa_id` trên bảng `user_role`; chỉ xem báo cáo, danh sách lớp học phần và điểm của **đúng khoa mình phụ trách** (Data Scope).

#### Sơ đồ luồng kiểm tra quyền (Request Lifecycle)

```mermaid
sequenceDiagram
    participant FE as Angular SPA
    participant MW as Middleware quyen
    participant CACHE as Redis / Cache
    participant POL as Policy Data Scope
    participant DB as MySQL

    FE->>MW: POST /api/exams/auto-schedule + Bearer Token
    MW->>CACHE: Lấy tập quyền user:id:permissions
    alt Cache miss
        CACHE->>DB: Join user_role -> role_permission -> permissions
        DB-->>CACHE: Lưu danh sách mã quyền (TTL 10 phút)
    end
    CACHE-->>MW: Trả danh sách mã quyền
    alt Không có quyền exams.auto_schedule
        MW-->>FE: 403 FORBIDDEN (Chặn ngay tầng Middleware)
    else Có quyền
        MW->>POL: Kiểm tra phạm vi dữ liệu (Ownership / khoa_id)
        alt Ngoài phạm vi sở hữu hoặc khoa
            POL-->>FE: 403 FORBIDDEN
        else Hợp lệ
            POL->>DB: Thực thi nghiệp vụ
            DB-->>FE: 200 / 201 OK
        end
    end
```

#### Đồng bộ Frontend
- API `GET /api/auth/me` và `POST /api/auth/login` trả thêm mảng `quyen: string[]` trong `nguoi_dung`.
- Tạo directive `*appCoQuyen="'exams.auto_schedule'"` và `permissionGuard('roles.manage')` thay dần cách kiểm tra cứng `vai_tro === 'ADMIN'`.
- Bổ sung màn hình **Quản lý Vai trò & Phân quyền** (`/phan-quyen`): Admin tạo/sửa vai trò, tick ma trận quyền theo nhóm, gán nhiều vai trò + chọn `Khoa` phạm vi cho từng user; mọi thay đổi tự ghi `NhatKy` (Audit Log) và xóa cache quyền của user bị ảnh hưởng.

---

### 3.2. Phase 2 — Thuật toán Xếp lịch thi tự động cho 5.000 SV không trùng giờ (Câu 1.19)

#### Bước nền bắt buộc: Bịt khe hở tranh chấp tầng DB
- Trong `QuanLyLichThiService`, bổ sung khóa ở mức **Học kỳ** (`HocKy::query()->lockForUpdate()->findOrFail($hocKyId)`) thay vì chỉ khóa `phong_hoc_id`. Khi đó 2 Admin xếp 2 môn ở 2 phòng khác nhau cùng 1 thời điểm cũng phải đi tuần tự, triệt tiêu 100% khe hở trùng giờ sinh viên.

#### Thuật toán cốt lõi: Bitset + DSATUR Graph Coloring + Best-Fit Decreasing

```mermaid
flowchart TD
    A["1. Đọc danh sách đăng ký ACTIVE trong học kỳ (~5.000 SV x ~100-200 môn)"] --> B["2. Nén danh sách SV từng môn thành Bitset (~625 bytes/môn)"]
    B --> C["3. Dựng Đồ thị Xung đột G=(V,E) bằng phép Bitwise AND"]
    C --> D["4. Chọn môn chưa xếp có Độ bão hòa (DSATUR) cao nhất"]
    D --> E["5. Tìm Ca thi hợp lệ sớm nhất (0 trùng SV thi · 0 trùng buổi học)"]
    E --> F["6. Phân bổ phòng thi (Best-Fit Decreasing - tách phòng nếu lớp đông)"]
    F --> G{"Còn môn chưa xếp?"}
    G -- "Có" --> D
    G -- "Hết" --> H["7. Trả bản xem trước PREVIEW hoặc lưu APPLY trong 1 Transaction"]
```

#### Giải thích chi tiết cách thuật toán chạy nhanh và đảm bảo 0% trùng giờ
1. **Dựng đồ thị bằng Bitset:**
   - Gán cho mỗi sinh viên một chỉ số duy nhất từ `0` đến `4999`.
   - Với mỗi môn học $M$, tạo một chuỗi nhị phân dài `5000` bit (`625` byte): bit thứ $i$ bằng `1` nếu sinh viên $i$ có học môn $M$, ngược lại bằng `0`.
   - Muốn biết môn $A$ và môn $B$ có chung sinh viên nào không, chỉ cần chạy phép toán CPU `($bitset[$A] & $bitset[$B]) !== $zero`. Thay vì chạy hàng chục nghìn câu SQL `JOIN`, toàn bộ ma trận xung đột của 200 môn × 5.000 SV dựng xong trong **vài chục mili-giây**.
2. **Tô màu đồ thị bằng DSATUR (Degree of Saturation):**
   - Mỗi môn là 1 **đỉnh**; 2 môn có chung ít nhất 1 sinh viên sẽ có 1 **cạnh nối**; mỗi khung giờ thi `(ngày, ca)` là 1 **màu**.
   - **Quy tắc cứng (Hard Constraint):** 2 đỉnh có cạnh nối **tuyệt đối không được tô cùng màu** → chứng minh toán học **0 / 5.000 sinh viên bị trùng giờ thi**.
   - **Cách chọn đỉnh của DSATUR:** Ở mỗi bước, ưu tiên xếp môn có **số lượng ca thi đã bị các môn kề chiếm nhiều nhất** (nếu hòa thì ưu tiên môn có nhiều cạnh/nhiều sinh viên nhất — thường là các môn đại cương). So với xếp ngẫu nhiên hoặc xếp theo bảng chữ cái, DSATUR giảm tối đa số ngày thi cần thiết và gần như không bao giờ rơi vào ngõ cụt.
   - **Quy tắc mềm (Soft Constraint):** Khi có nhiều ca hợp lệ, ưu tiên ca mà ít sinh viên của môn đó phải thi 2 môn trong cùng 1 ngày nhất.
3. **Phân bổ phòng thi bằng Best-Fit Decreasing:**
   - Sắp xếp danh sách phòng còn trống của ca đó theo sức chứa tăng dần.
   - Nếu có phòng đơn đủ chứa toàn bộ SV của môn → chọn phòng **nhỏ nhất mà vẫn đủ chỗ** (Best-Fit, để dành phòng lớn cho môn đông).
   - Nếu môn có 300 SV mà phòng lớn nhất chỉ chứa 80 SV → tự động tách thành nhiều phòng thi **trong cùng 1 ca thi** (4 phòng × 80 chỗ), đảm bảo thi cùng giờ để không lộ đề.

---

### 3.3. Phase 3 & 4 — Kiến trúc Đăng ký học phần chịu tải > 5.000 SV đồng thời

#### So sánh luồng cũ vs luồng mới

| Khía cạnh | Hiện tại | Phase 3 (Giai đoạn 1A) | Phase 4 (Giai đoạn 1B — Flash-Sale) |
|---|---|---|---|
| **Web Server** | `php artisan serve` (1 luồng) | **Nginx + PHP-FPM** (nhiều worker) | Nginx + PHP-FPM/Octane + Load Balancer |
| **Đọc danh sách lớp** | Query MySQL mỗi request | **Redis Cache** (TTL 5–10s) | Redis Cache + CDN |
| **Chống vượt sĩ số** | `lockForUpdate()` giữ khóa suốt 15 câu SQL + `COUNT(*)` | Cột `si_so_hien_tai` + **Atomic Conditional Update** (giữ khóa < 2 ms) | **Redis Lua Script** trừ slot trong RAM (< 1 ms) + Queue Worker ghi MySQL |
| **Khả năng chịu tải ước tính** | ~1–5 req/s | ~500–1.500 req/s | **> 5.000 SV bấm cùng giây** |

#### Sơ đồ luồng Đăng ký học phần ở Phase 4 (Redis Lua + Queue)

```mermaid
sequenceDiagram
    participant SV as 5.000 Sinh viên
    participant API as Laravel API
    participant REDIS as Redis Lua + Queue
    participant WORKER as Queue Worker
    participant DB as MySQL 8.4

    SV->>API: POST /api/me/enrollments (lop_hoc_phan_id)
    API->>API: Kiểm tra dữ liệu tĩnh từ Cache (đợt mở, CTĐT, môn đã đạt)
    API->>REDIS: Chạy Lua Script nguyên tử (chưa ĐK + seats > 0 -> DECR)
    alt Hết chỗ hoặc đã đăng ký
        REDIS-->>API: FULL / DUPLICATE (< 1ms)
        API-->>SV: 409 SECTION_FULL / DUPLICATE_ENROLLMENT
    else Giữ được chỗ trong RAM
        REDIS-->>API: OK + đẩy Job vào Queue
        API-->>SV: 202 Accepted (kèm request_id)
        WORKER->>DB: Transaction: kiểm tra trùng lịch + INSERT + UPDATE si_so_hien_tai
        alt Thành công
            DB-->>WORKER: Commit OK
            WORKER->>REDIS: Cập nhật request_id = SUCCESS
        else Lỗi trùng lịch (SCHEDULE_CONFLICT)
            WORKER->>REDIS: Hoàn trả +1 slot (INCR seats) & gỡ khỏi set ĐK
            WORKER->>REDIS: Cập nhật request_id = FAILED (kèm lý do)
        end
    end
```

---

## 4. Từ điển giải thích các thuật ngữ chuyên ngành

| Thuật ngữ | Giải thích dễ hiểu |
|---|---|
| **RBAC (Role-Based Access Control)** | Phân quyền dựa trên **Vai trò** (Role) và **Quyền hạn** (Permission). Thay vì viết cứng `if ($user->vai_tro === 'ADMIN')`, ta gắn quyền nhỏ (ví dụ `grades.lock`) cho vai trò, rồi gắn vai trò cho người dùng. |
| **ABAC / Data Scope** | Kiểm soát truy cập theo **thuộc tính / phạm vi dữ liệu**. Ví dụ: hai người đều có quyền `grades.view`, nhưng Trưởng khoa CNTT chỉ xem được lớp thuộc Khoa CNTT (`khoa_id = 1`), không xem được Khoa Kinh tế. |
| **Race Condition (Điều kiện tranh chấp)** | Lỗi xảy ra khi 2 hoặc nhiều request chạy song song cùng đọc/ghi 1 dữ liệu chung (ví dụ lớp còn 1 chỗ, 2 SV cùng đọc thấy `59 < 60` rồi cả 2 cùng ghi thành `61/60`). |
| **Overbooking** | Tình trạng vượt sĩ số cho phép do Race Condition khi đăng ký học phần hoặc đặt vé. |
| **Pessimistic Locking (`SELECT ... FOR UPDATE`)** | **Khóa bi quan**: khóa chặt dòng dữ liệu trong MySQL ngay khi bắt đầu đọc, bắt các request khác đứng chờ đến khi transaction hiện tại commit xong mới được đọc. An toàn tuyệt đối nhưng nếu giữ khóa lâu sẽ gây tắc nghẽn. |
| **Lock Contention (Tranh chấp khóa)** | Tình trạng quá nhiều request cùng xếp hàng chờ mở khóa trên 1 dòng dữ liệu "nóng" (ví dụ lớp học phần hot có 500 SV cùng bấm đăng ký), làm tăng độ trễ và có thể gây timeout. |
| **Atomic Conditional Update** | Cập nhật có điều kiện chạy nguyên tử trong 1 câu lệnh SQL duy nhất (`UPDATE ... SET si_so = si_so + 1 WHERE id = ? AND si_so < si_so_toi_da`). MySQL tự đảm bảo chỉ đúng số lượng hợp lệ cập nhật thành công mà không cần giữ khóa qua nhiều câu query. |
| **Redis Lua Script** | Một đoạn mã nhỏ chạy trực tiếp bên trong máy chủ **Redis** (đơn luồng, lưu trên RAM). Toàn bộ đoạn script chạy trọn vẹn không bị ngắt xen ngang giữa chừng (nguyên tử), giúp kiểm tra + trừ slot chỉ mất `< 1 mili-giây`. |
| **Message Queue & Worker** | **Hàng đợi tác vụ** (như Redis Queue / RabbitMQ). Thay vì bắt 5.000 người cùng đâm thẳng vào MySQL một lúc làm sập DB, API chỉ giữ chỗ rồi xếp yêu cầu vào hàng đợi; các **Worker** phía sau lấy từng yêu cầu ghi xuống MySQL với tốc độ ổn định mà DB chịu được. |
| **Graph Coloring (Tô màu đồ thị)** | Bài toán kinh điển: cho các đỉnh và các cạnh nối giữa những đỉnh xung đột nhau, hãy tô màu các đỉnh sao cho 2 đỉnh nối với nhau không bao giờ cùng màu và dùng ít màu nhất. Trong xếp lịch thi: Đỉnh = Môn, Cạnh = Có chung SV, Màu = Ca thi. |
| **DSATUR (Degree of Saturation)** | Thuật toán heuristic tô màu đồ thị rất hiệu quả. "Độ bão hòa" của 1 môn là **số lượng ca thi khác nhau mà các môn xung đột với nó đã chiếm mất**. Môn nào bị "bóp nghẹt" nhiều nhất sẽ được ưu tiên xếp lịch trước. |
| **Bitset & Bitwise AND** | Cách nén một tập hợp (ví dụ 5.000 sinh viên) thành dãy các bit `0` và `1`. Phép `AND` nhị phân kiểm tra giao nhau giữa 2 tập hợp 5.000 phần tử chỉ tốn vài chục chu kỳ CPU — nhanh gấp hàng nghìn lần vòng lặp hay SQL JOIN. |
| **Best-Fit Decreasing** | Chiến lược chọn thùng/phòng: ưu tiên xếp môn đông trước, và tìm phòng **nhỏ nhất nhưng vẫn đủ chứa** để tránh lãng phí phòng lớn cho lớp nhỏ. |
| **Hard vs Soft Constraint** | **Ràng buộc cứng** là quy tắc tuyệt đối không được vi phạm (0 SV trùng giờ thi, 0 phòng trùng ca). **Ràng buộc mềm** là tiêu chí tối ưu nên đạt nếu có thể (tránh 1 SV thi 2 môn trong cùng 1 ngày). |
| **p95 Latency** | Thời gian phản hồi mà **95% số request** hoàn thành nhanh hơn mốc đó (ví dụ `p95 = 400 ms` nghĩa là 95/100 sinh viên nhận kết quả dưới 0,4 giây). Đây là chỉ số thực tế hơn nhiều so với thời gian trung bình. |
| **RTT (Round-Trip Time)** | Thời gian 1 gói tin đi từ Backend sang Database rồi quay về. Nếu Backend ở Mỹ (Render) còn DB ở Singapore (Aiven), mỗi câu query tốn ~285 ms chỉ riêng tiền đi đường mạng; nếu 1 API chạy 10 query thì mất ~2,85 giây. |
| **Cold Start** | Thời gian server miễn phí (như Render Free) phải "thức dậy" từ trạng thái ngủ khi có người truy cập đầu tiên sau một lúc không dùng (đo thực tế trên QLLH là ~19,4 giây). |
| **PHP-FPM / Laravel Octane** | `php artisan serve` chỉ xử lý 1 request/lần. **PHP-FPM** chạy song song nhiều tiến trình PHP cùng lúc. **Laravel Octane** giữ sẵn ứng dụng Laravel trong RAM, không phải khởi động lại framework mỗi request nên nhanh gấp 5–10 lần PHP-FPM. |

---

## 5. So sánh các phương án Deploy: Tách nhiều nơi vs Gom lên 1 nền tảng duy nhất

Hiện tại hệ thống đang chạy rải rác ở **3–4 nền tảng** (Cloudflare Workers cho FE + Render cho BE + Aiven cho MySQL + dự kiến Upstash cho Redis). Bảng dưới đây giúp chọn mô hình phù hợp nhất:

| Phương án | Gom tất cả vào 1 nơi? | Chi phí | Ưu điểm | Nhược điểm |
|---|---|---|---|---|
| **1. Combo Free Tier hiện tại** (Cloudflare Workers + Render + Aiven + **Upstash Redis**) | Không (4 nền tảng) | **0 đ / tháng** | Miễn phí hoàn toàn để demo đồ án; Upstash hỗ trợ Redis qua TLS rất dễ nối vào Laravel | Quản lý 4 dashboard; Render Free có Cold Start ~19s; độ trễ mạng (RTT) giữa Render ↔ Aiven cao |
| **2. Railway** (1 Project chứa FE + Laravel + Worker + MySQL + Redis) | **Có (100% 1 nền tảng)** | ~\$5 / tháng (hết gói trial) | Cực dễ dùng (push GitHub tự deploy); các service nói chuyện qua mạng nội bộ (RTT < 1 ms); hỗ trợ sẵn MySQL 8 + Redis + Queue Worker | Không miễn phí vĩnh viễn sau khi hết credit trial |
| **3. 1 VPS + Docker Compose** (hoặc cài **Coolify** lên VPS) | **Có (100% 1 máy chủ)** | ~100k–150k đ/tháng *(hoặc 0 đ với Oracle Cloud Always Free)* | Toàn bộ Nginx + FE + PHP-FPM + Queue Worker + MySQL 8.4 + Redis 7 chạy chung 1 file `docker-compose.prod.yml`; tốc độ cực nhanh (RTT < 0,5 ms), không Cold Start, tối ưu nhất để chạy test chịu tải 5.000 SV | Cần tự cấu hình tên miền/SSL ban đầu (Coolify hoặc Caddy giúp tự động hóa SSL gần như 100%) |
| **4. Render toàn phần** | Gần hết (chỉ thiếu MySQL) | Có gói Free + trả phí | Có Static Site (FE) + Web Service (BE) + Background Worker + Render Key Value (Redis) | Render chỉ có Managed PostgreSQL, **không có Managed MySQL** nên nếu giữ MySQL vẫn phải dùng Aiven |

### Khuyến nghị lộ trình triển khai hạ tầng
1. **Trong quá trình code & test (Local):** Chạy toàn bộ trong **1 file `docker-compose.staging.yml`** (Nginx + FE + PHP-FPM + Queue Worker + MySQL 8.4 + Redis 7) để đo k6 thực tế không bị nhiễu mạng.
2. **Khi đưa lên mạng demo (0 đồng):** Nối thêm **Upstash Redis Free Tier** vào Render (cấu hình 3 biến `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` + `REDIS_SCHEME=tls`), có cơ chế tự fallback về cache/DB nếu thiếu cấu hình Redis.
3. **Khi muốn gom 1 nền tảng duy nhất để chạy thật / bảo vệ mượt không Cold Start:** Đưa đúng bộ `docker-compose.prod.yml` lên **1 VPS** (hoặc **Railway**).
