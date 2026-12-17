# Thiết kế cơ sở dữ liệu Mini ATS

Tài liệu cho mục **2.3. Thiết kế cơ sở dữ liệu**. Toàn bộ schema nằm trong
`database/schema.sql` (MySQL 8.0.16+ / MariaDB 10.4+, InnoDB, `utf8mb4_unicode_ci`).

## 0. Các quyết định nghiệp vụ đã chốt khi thiết kế

Tương ứng mục 10 của tài liệu yêu cầu. Đây là lựa chọn mặc định của bản
thiết kế; muốn đổi điểm nào thì sửa `database/schema.sql` tương ứng.

| # | Câu hỏi | Quyết định | Thể hiện trong DB |
|---|---|---|---|
| 1 | Công ty có cần Admin xác minh? | Có. Công ty mới ở trạng thái `pending`, Admin duyệt thành `active`. | `companies.status`, `approved_by`, `approved_at` |
| 2 | Tài khoản công ty có đăng tin/xét duyệt? | Được, trong phạm vi công ty mình (quyền kiểm tra ở Service). | `jobs.created_by` nhận cả user `company` và `hr` |
| 3 | HR xem hồ sơ toàn công ty hay chỉ tin mình phụ trách? | Toàn bộ hồ sơ thuộc tin của công ty mình. | Lọc theo `jobs.company_id`; không cần bảng phân công |
| 4 | Một ứng viên nhiều CV? | Nhiều CV, một CV mặc định; khi nộp được chọn CV. | `cvs`, `cvs.is_default` (UNIQUE theo ứng viên) |
| 5 | Nộp lại sau khi rút? | Không. Mỗi ứng viên chỉ có một hồ sơ cho mỗi tin. | `UNIQUE (job_id, candidate_id)` |
| 6 | Trạng thái nào cho rút? | `pending`, `reviewing`, `interview` (chưa có kết quả cuối; quy tắc ở `ApplicationService::WITHDRAWABLE`). Rút khi đang mời phỏng vấn thì lịch còn hẹn bị hủy. | `applications.status`, `withdrawn_at`, `interviews.status` |
| 7 | Nhiều vòng phỏng vấn? | Có. | `interviews.round_no` |
| 8 | Thông báo qua email? | Chỉ thông báo trong website. | `notifications` |
| 9 | Quên mật khẩu? | Token ngẫu nhiên, lưu dạng băm, có hạn, dùng một lần. | `password_reset_tokens` |
| 10 | Admin duyệt tin trước khi công khai? | Không. HR/công ty tự đăng. | `jobs.status`: `draft`, `open`, `closed` |

"Hết hạn" **không lưu thành trạng thái** mà tính từ hạn nộp, để không cần
tác vụ định kỳ. Tin hiển thị cho ứng viên khi:

```sql
status = 'open' AND (deadline IS NULL OR deadline >= CURDATE())
```

## 2.3.1. Sơ đồ ERD

```mermaid
erDiagram
    companies ||--o{ users : "có (company, hr)"
    companies ||--o{ jobs : "đăng"
    users ||--o| candidate_profiles : "là ứng viên"
    users ||--o{ password_reset_tokens : "yêu cầu"
    users ||--o{ notifications : "nhận"
    users ||--o{ jobs : "tạo (created_by)"
    users ||--o{ application_status_histories : "thay đổi"
    users ||--o{ interviews : "lên lịch"
    job_categories ||--o{ jobs : "phân loại"
    candidate_profiles ||--o{ cvs : "sở hữu"
    candidate_profiles ||--o{ applications : "nộp"
    candidate_profiles ||--o{ favorite_jobs : "lưu"
    jobs ||--o{ favorite_jobs : "được lưu"
    jobs ||--o{ applications : "nhận"
    cvs |o--o{ applications : "dùng khi nộp"
    applications ||--o{ application_status_histories : "có lịch sử"
    applications ||--o{ interviews : "có lịch"
```

## 2.3.2. Danh sách bảng

| STT | Bảng | Mục đích |
|---|---|---|
| 1 | `companies` | Hồ sơ công ty |
| 2 | `users` | Tài khoản đăng nhập dùng chung cho 4 vai trò |
| 3 | `candidate_profiles` | Thông tin riêng của ứng viên (1-1 với `users`) |
| 4 | `password_reset_tokens` | Token đặt lại mật khẩu |
| 5 | `job_categories` | Lĩnh vực / ngành nghề để lọc tin |
| 6 | `jobs` | Tin tuyển dụng |
| 7 | `favorite_jobs` | Tin yêu thích (N-N ứng viên – tin) |
| 8 | `cvs` | Tệp CV của ứng viên |
| 9 | `applications` | Hồ sơ ứng tuyển |
| 10 | `application_status_histories` | Lịch sử thay đổi trạng thái hồ sơ |
| 11 | `interviews` | Lịch và kết quả phỏng vấn |
| 12 | `notifications` | Thông báo hệ thống lưu lâu dài |

## 2.3.3. Chi tiết các bảng

Quy ước: mọi bảng chính có `created_at`, đa số có `updated_at`
(`TIMESTAMP`, tự cập nhật). Không liệt kê lại hai cột này bên dưới.

### `companies`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| name | VARCHAR(150) | NOT NULL | |
| email, phone, website, address | VARCHAR | NULL | Liên hệ |
| industry | VARCHAR(100) | NULL | Lĩnh vực hoạt động |
| company_size | VARCHAR(50) | NULL | vd: "50-100" |
| description | TEXT | NULL | Giới thiệu |
| logo_path | VARCHAR(255) | NULL | Trong `storage/uploads/` |
| status | ENUM(pending, active, suspended) | NOT NULL, mặc định pending | |
| approved_by | INT UNSIGNED | FK → users.id, SET NULL | Admin duyệt |
| approved_at | DATETIME | NULL | |

### `users`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| email | VARCHAR(190) | NOT NULL, UNIQUE | Tên đăng nhập |
| password_hash | VARCHAR(255) | NOT NULL | `password_hash()` của PHP |
| full_name | VARCHAR(150) | NOT NULL | |
| phone | VARCHAR(30) | NULL | |
| role | ENUM(admin, company, hr, candidate) | NOT NULL | |
| company_id | INT UNSIGNED | FK → companies.id, RESTRICT | Bắt buộc với company/hr |
| status | ENUM(active, locked) | NOT NULL, mặc định active | Khóa thì không đăng nhập |
| last_login_at | DATETIME | NULL | |
| owner_company_id | INT UNSIGNED | Cột sinh (STORED), UNIQUE | = company_id khi role = company |

- `CHECK chk_users_company_link`: company/hr phải có `company_id`; admin/candidate không được có.
- `UNIQUE (owner_company_id)`: mỗi công ty đúng một tài khoản công ty, nhiều HR.

### `candidate_profiles`

| Cột | Kiểu | Ràng buộc |
|---|---|---|
| user_id | INT UNSIGNED | PK, FK → users.id, CASCADE |
| headline | VARCHAR(150) | NULL (vd: "PHP Developer 2 năm") |
| date_of_birth | DATE | NULL |
| gender | ENUM(male, female, other) | NULL |
| address | VARCHAR(255) | NULL |
| summary | TEXT | NULL |

Các bảng của ứng viên (`cvs`, `applications`, `favorite_jobs`) tham chiếu
tới `candidate_profiles.user_id` thay vì `users.id`, nên HR/Admin không thể
có CV, hồ sơ ứng tuyển hay tin yêu thích.

### `password_reset_tokens`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| user_id | INT UNSIGNED | FK → users.id, CASCADE | |
| token_hash | CHAR(64) | NOT NULL, UNIQUE | SHA-256 của token gửi qua email |
| expires_at | DATETIME | NOT NULL | vd: 30 phút |
| used_at | DATETIME | NULL | Khác NULL = đã dùng |

### `job_categories`

| Cột | Kiểu | Ràng buộc |
|---|---|---|
| id | INT UNSIGNED | PK, AI |
| name | VARCHAR(100) | NOT NULL, UNIQUE |
| slug | VARCHAR(120) | NOT NULL, UNIQUE |

Migration nạp sẵn 8 lĩnh vực (CNTT, Kinh doanh, Marketing, ...).

### `jobs`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| company_id | INT UNSIGNED | NOT NULL, FK → companies.id, RESTRICT | |
| category_id | INT UNSIGNED | FK → job_categories.id, SET NULL | Lĩnh vực |
| created_by | INT UNSIGNED | FK → users.id, SET NULL | Người đăng |
| title | VARCHAR(150) | NOT NULL | Tên vị trí |
| department | VARCHAR(100) | NULL | Phòng ban |
| location | VARCHAR(100) | NULL, INDEX | Địa điểm |
| level | ENUM(intern … manager) | NULL | Chức vụ / cấp bậc |
| employment_type | ENUM(full_time, part_time, internship, contract, freelance) | NOT NULL | |
| salary_min, salary_max | INT UNSIGNED | NULL, CHECK min ≤ max | VND/tháng; cả hai NULL = thỏa thuận |
| vacancies | SMALLINT UNSIGNED | NOT NULL, CHECK ≥ 1 | Số lượng tuyển |
| status | ENUM(draft, open, closed) | NOT NULL, mặc định draft | |
| published_at | DATETIME | NULL | Lần đầu chuyển sang open |
| view_count | INT UNSIGNED | NOT NULL, mặc định 0 | Thống kê tỷ lệ ứng tuyển/lượt xem |
| description, requirements, benefits | TEXT | NULL | |
| deadline | DATE | NULL | Hạn nộp |

Index: `(status, deadline)` cho trang tìm việc, `(company_id, status)` cho
trang quản lý của HR, `category_id`, `location`.

### `favorite_jobs`

| Cột | Kiểu | Ràng buộc |
|---|---|---|
| candidate_id | INT UNSIGNED | PK, FK → candidate_profiles.user_id, CASCADE |
| job_id | INT UNSIGNED | PK, FK → jobs.id, CASCADE |

### `cvs`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| candidate_id | INT UNSIGNED | FK → candidate_profiles.user_id, RESTRICT | |
| title | VARCHAR(150) | NOT NULL | Tên CV do ứng viên đặt |
| file_path | VARCHAR(255) | NOT NULL, UNIQUE | Tên tệp ngẫu nhiên trong `storage/uploads/` |
| original_name | VARCHAR(255) | NOT NULL | Tên gốc để hiển thị |
| mime_type | VARCHAR(100) | NOT NULL | |
| file_size | INT UNSIGNED | NOT NULL | Byte |
| is_default | TINYINT(1) | NOT NULL, mặc định 0 | |
| default_owner_id | INT UNSIGNED | Cột sinh, UNIQUE | Tối đa một CV mặc định/ứng viên |

### `applications`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| job_id | INT UNSIGNED | FK → jobs.id, RESTRICT | |
| candidate_id | INT UNSIGNED | FK → candidate_profiles.user_id, RESTRICT | |
| cv_id | INT UNSIGNED | FK → cvs.id, SET NULL | CV đã chọn |
| cv_file_path | VARCHAR(255) | NOT NULL | Bản sao tệp CV lúc nộp |
| cv_original_name | VARCHAR(255) | NOT NULL | |
| cover_letter | TEXT | NULL | |
| status | ENUM(pending, reviewing, interview, passed, rejected, withdrawn) | NOT NULL, mặc định pending | |
| status_changed_at | DATETIME | NULL | |
| withdrawn_at | DATETIME | NULL | |

`UNIQUE (job_id, candidate_id)` chống nộp trùng.

| Giá trị | Ý nghĩa |
|---|---|
| pending | Chờ xét duyệt |
| reviewing | Đang xem xét |
| interview | Mời phỏng vấn |
| passed | Đạt |
| rejected | Không đạt |
| withdrawn | Đã rút |

### `application_status_histories`

| Cột | Kiểu | Ràng buộc |
|---|---|---|
| id | INT UNSIGNED | PK, AI |
| application_id | INT UNSIGNED | FK → applications.id, CASCADE |
| from_status | ENUM (như applications.status) | NULL (NULL = lúc nộp) |
| to_status | ENUM (như applications.status) | NOT NULL |
| changed_by | INT UNSIGNED | FK → users.id, SET NULL |
| note | VARCHAR(500) | NULL |

### `interviews`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| application_id | INT UNSIGNED | FK → applications.id, CASCADE | |
| round_no | TINYINT UNSIGNED | NOT NULL, CHECK ≥ 1 | Vòng phỏng vấn |
| scheduled_at | DATETIME | NOT NULL, INDEX | |
| duration_minutes | SMALLINT UNSIGNED | CHECK 5–600, mặc định 60 | |
| mode | ENUM(onsite, online, phone) | NOT NULL | |
| location | VARCHAR(255) | NULL | Địa chỉ hoặc link họp |
| note | TEXT | NULL | |
| status | ENUM(scheduled, completed, cancelled) | NOT NULL | |
| result | ENUM(pending, passed, failed) | NOT NULL | |
| feedback | TEXT | NULL | Nhận xét của HR |
| created_by | INT UNSIGNED | FK → users.id, SET NULL | |
| cancelled_at | DATETIME | NULL | |

### `notifications`

| Cột | Kiểu | Ràng buộc | Ghi chú |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AI | |
| user_id | INT UNSIGNED | FK → users.id, CASCADE | Người nhận |
| type | VARCHAR(50) | NOT NULL | vd: application_submitted |
| title | VARCHAR(150) | NOT NULL | |
| message | VARCHAR(500) | NOT NULL | |
| link | VARCHAR(255) | NULL | Đường dẫn nội bộ |
| read_at | DATETIME | NULL | NULL = chưa đọc |

Index `(user_id, read_at, created_at)` cho danh sách và đếm số chưa đọc.

## 2.3.4. Quan hệ và quy tắc toàn vẹn

**Do database bảo đảm**

- Email đăng nhập duy nhất.
- HR và tài khoản công ty phải thuộc một công ty tồn tại; admin/ứng viên không thuộc công ty.
- Mỗi công ty tối đa một tài khoản công ty.
- Chỉ ứng viên (có `candidate_profiles`) mới có CV, hồ sơ ứng tuyển, tin yêu thích.
- Không nộp trùng hồ sơ cho cùng một tin; không lưu trùng tin yêu thích.
- Mỗi ứng viên tối đa một CV mặc định.
- Lương tối thiểu ≤ tối đa; số lượng tuyển ≥ 1; vòng phỏng vấn ≥ 1.
- Không xóa được công ty còn tài khoản/tin, tin đã có hồ sơ, ứng viên đã nộp hồ sơ (RESTRICT).
  Nghiệp vụ dùng **khóa / đóng** thay vì xóa.
- Ứng viên xóa CV thì hồ sơ đã nộp vẫn giữ bản sao (`cv_id` thành NULL).
- Token đặt lại mật khẩu không trùng.

**Do Service bảo đảm** (database không biểu diễn được hoặc phụ thuộc người dùng đăng nhập)

- HR / tài khoản công ty chỉ thao tác dữ liệu có `jobs.company_id` = công ty của mình.
- Không cho đổi `users.company_id` của HR qua giao diện.
- Chỉ ứng tuyển vào tin hiển thị (`open` và còn hạn) của công ty `active`.
- `applications.cv_id` phải là CV của chính ứng viên đó.
- Khi nộp: sao chép tệp CV sang thư mục riêng của hồ sơ và ghi `cv_file_path`.
- Rút hồ sơ chỉ khi trạng thái là `pending`, `reviewing` hoặc `interview`; lịch phỏng vấn `scheduled` của hồ sơ chuyển sang `cancelled`.
- Mỗi lần đổi trạng thái hồ sơ: cập nhật `status_changed_at`, ghi một dòng
  `application_status_histories` và tạo `notifications`, **trong cùng một transaction**.
- Token đặt lại mật khẩu: tạo bằng `random_bytes()`, chỉ lưu SHA-256, kiểm tra
  `expires_at > NOW()` và `used_at IS NULL`, đánh dấu `used_at` sau khi dùng.
- Người dùng `locked` hoặc thuộc công ty không `active` thì không đăng nhập được.
