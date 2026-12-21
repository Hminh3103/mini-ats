# Mini ATS

Hệ thống theo dõi ứng viên (Applicant Tracking System) viết bằng **PHP thuần + HTML**, tổ chức theo **MVC + Service**.

## Cấu trúc

```
mini-ats/
├── public/              # Document root: index.php (front controller), assets, .htaccess
├── router/web.php       # Khai báo route: URL -> Controller@action
├── core/                # Bootstrap, Router, Request, View, Database
├── app/
│   ├── Controller/      # Nhận request, gọi Service, trả view/redirect/json
│   ├── Service/         # Nghiệp vụ: validate, quy tắc, điều phối nhiều Model
│   ├── Model/           # Truy cập dữ liệu qua PDO
│   └── View/            # Template PHP/HTML; layouts/ chứa khung chung
├── config/              # app.php, database.php (đọc từ .env)
├── database/schema.sql  # SQL tạo database và các bảng
├── resources/css/app.css # Nguồn Tailwind CSS (build ra public/assets/css/app.css)
├── storage/uploads/     # Khu vực dành cho tệp tải lên, bên ngoài public/
├── tests/               # Kiểm tra nghiệp vụ trên máy local, Git bỏ qua
├── .env.example         # Mẫu biến môi trường
├── .gitignore           # Loại trừ cấu hình cục bộ, thư viện cài đặt và tệp tải lên
├── AGENTS.md            # Quy ước dự án dành cho trợ lý lập trình
└── composer.json        # PSR-4 autoload (tuỳ chọn; có autoloa der dự phòng)
```

## Luồng xử lý

```
HTTP -> public/index.php -> Router -> Controller -> Service -> Model -> MySQL
                                          └──────> View (+ layout) -> HTML
```

Quy tắc phân lớp:

| Lớp | Được làm | Không được làm |
|---|---|---|
| Controller | Đọc `Request`, gọi Service, chọn view/redirect | Viết SQL, logic nghiệp vụ |
| Service | Validate, chuẩn hoá dữ liệu, gọi Model | Biết HTTP, echo HTML |
| Model | CRUD qua PDO prepared statements | Quy tắc nghiệp vụ |
| View | Hiển thị, `e()` mọi giá trị động | Truy vấn DB, logic phức tạp |

## Cài đặt

1. Yêu cầu: PHP 8.1+ (extension `pdo_mysql`), MySQL 8 hoặc MariaDB 10.4+.
2. Tạo file môi trường:
   ```bash
   cp .env.example .env
   ```
   Chỉnh `DB_*` cho đúng máy.
3. Tạo database, rồi (tùy chọn) nạp dữ liệu demo cho môi trường phát triển:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p mini_ats < database/seeds/demo.sql
   ```
   Thiết kế chi tiết các bảng: `docs/database-design.md`. Dữ liệu demo tạo 3 công ty đã duyệt, 1 công ty chờ duyệt, 17 tin tuyển dụng (gồm cả tin đã đóng, hết hạn, bản nháp để kiểm tra bộ lọc hiển thị) và các tài khoản dưới đây, cùng mật khẩu `Password123`:

   | Vai trò | Email |
   |---|---|
   | Ứng viên | `candidate@example.com`, `candidate2@example.com` |
   | HR | `hr@abc-soft.example` (`locked.hr@abc-soft.example` bị khóa) |
   | Tài khoản công ty | `company@abc-soft.example` (`company@canhdieu.example` đang chờ duyệt) |
   | Admin | `admin@example.com` |
4. Chạy thử bằng PHP built-in server:
   ```bash
   php -S localhost:8000 -t public
   ```
   Mở http://localhost:8000.

## Chức năng và đường dẫn

| Chức năng | Đường dẫn | Ghi chú |
|---|---|---|
| Tìm kiếm và lọc việc làm | `/` (hoặc `/jobs`), `/jobs/{id}` | Lọc theo từ khóa (vị trí, phòng ban, công ty), ngành nghề, địa điểm, cấp bậc, hình thức. Chỉ hiện tin `open`, chưa quá hạn, thuộc công ty `active`. |
| Ghi nhớ bộ lọc | `/`, `/?reset=1` | Bộ lọc lưu trong PHP Session; quay lại `/` sẽ khôi phục bộ lọc cho tới khi bấm "Xóa bộ lọc". |
| Đăng ký, đăng nhập, đăng xuất | `/register`, `/register-company`, `/login`, `POST /logout` | Công ty mới ở trạng thái chờ Admin duyệt. Sai mật khẩu 5 lần trong một phiên thì tạm khóa 5 phút. |
| Phân quyền | mọi route | Kiểm tra vai trò ở server (`router/web.php`); tài khoản bị khóa, công ty bị tạm ngừng hoặc mật khẩu đã đổi thì phiên bị đăng xuất ngay ở request kế tiếp. |
| Đổi mật khẩu | `/account/password` | Đăng xuất các phiên khác của tài khoản. |
| Quên/khôi phục mật khẩu | `/forgot-password`, `/reset-password?token=…` | Token 32 byte ngẫu nhiên, DB chỉ lưu SHA-256, hiệu lực 30 phút, dùng một lần; không tiết lộ email có tồn tại. |
| Quản lý CV | `/candidate/cvs` | Tối đa 5 CV, mỗi tệp ≤ 5 MB (PDF/DOC/DOCX, kiểm tra cả nội dung tệp); một CV mặc định; đổi tên/thay tệp, tải xuống, xóa. |
| Ứng tuyển | `/jobs/{id}/apply`, `/candidate/applications`, `/candidate/applications/{id}` | Mỗi tin một hồ sơ; hồ sơ giữ bản sao CV lúc nộp; ghi lịch sử trạng thái và tạo thông báo cho ứng viên, tài khoản công ty, HR. |
| Rút hồ sơ | `POST /candidate/applications/{id}/withdraw` | Chỉ khi `pending`, `reviewing`, `interview`; hủy lịch phỏng vấn còn hẹn và thông báo cho công ty. |
| Lưu tin yêu thích | `POST /jobs/{id}/save`, `/candidate/saved-jobs` | Hoạt động cả khi tắt JavaScript; có JS thì lưu/bỏ lưu không tải lại trang. |
| Flash Message | mọi trang | Thông báo tạm trong Session, hiển thị một lần rồi tự xóa (`app/View/partials/flash.php`). |
| Tin tuyển dụng (HR, công ty) | `/hr/jobs`, `/hr/jobs/create`, `/hr/jobs/{id}/edit` | Tạo bản nháp, đăng, đóng; chỉ xóa được bản nháp chưa có hồ sơ. |
| Xử lý hồ sơ, phỏng vấn | `/hr/applications`, `/hr/applications/{id}`, `/hr/interviews` | Đổi trạng thái, đặt/đổi/hủy lịch, ghi kết quả; ứng viên xem lịch tại `/candidate/interviews`. |
| Thông báo | `/hr/notifications`, `/notifications` | Thông báo lưu trong DB, đánh dấu đã đọc. |
| Tổng quan, báo cáo | `/hr/dashboard`, `/company/dashboard`, `/hr/reports` | Lọc theo ngày nộp hồ sơ, xuất CSV. |
| Tài khoản HR | `/company/hr` | Tài khoản công ty tạo, khóa/mở khóa HR. |
| Admin | `/admin/dashboard`, `/admin/users`, `/admin/companies`, `/admin/jobs` | Số liệu tổng quan; tìm, khóa/mở khóa tài khoản (trừ Admin); duyệt, tạm ngừng, khôi phục công ty; giám sát và đóng tin. |

Các màn hình quản lý (HR, tài khoản công ty, Admin) dùng `layouts/dashboard` với thanh bên theo vai trò; view đặt theo vai trò trong `app/View/hr/`, `app/View/company/`, `app/View/admin/`, còn màn hình dùng chung nhiều vai trò nằm theo chức năng (`app/View/interviews/`, `app/View/notifications/`). Model đặt theo bảng (`Job`, `Application`, `Interview`, `Company`, `User`, `Notification`…).

Hiện không còn màn hình nào là bản xem trước tĩnh; `App\Controller\PreviewController` vẫn được giữ để khai báo màn hình HTML tĩnh (kèm kiểm tra vai trò) khi cần. Trang công ty công khai nằm ở `/companies/{id}` và chỉ mở được với công ty đang hoạt động.

Khi `MAIL_DRIVER=log` (mặc định), email đặt lại mật khẩu được ghi vào `storage/logs/mail.log`; mở liên kết trong đó để thử luồng khôi phục mật khẩu.

Để gửi email thật, đặt `MAIL_DRIVER=smtp` và điền `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD` trong `.env` (xem ví dụ Gmail trong `.env.example`; Gmail cần App Password và `MAIL_FROM` trùng `MAIL_USERNAME`). Nếu gửi thất bại, người dùng vẫn thấy thông báo chung (để không lộ email nào có tài khoản) và lỗi được ghi vào `storage/logs/mail-error.log`.

Tài khoản công ty sửa hồ sơ và tải logo (PNG/JPG/WEBP, tối đa `LOGO_MAX_KB`, kiểm tra nội dung thật của ảnh) tại `/company/profile`. Logo lưu trong `storage/uploads/logos/` và được phục vụ qua `/companies/{id}/logo`, hiển thị trên danh sách và chi tiết việc làm.

### Chạy bằng XAMPP

1. Bật **Apache** và **MySQL** trong XAMPP Control Panel. Nếu chưa có database `mini_ats`, nhập `database/schema.sql` qua phpMyAdmin.
2. Với alias `/BE1` trỏ tới thư mục chứa dự án, mở http://localhost/BE1/mini-ats/public/. Nếu dùng VirtualHost riêng, đặt `DocumentRoot` vào thư mục `public/` và mở URL của VirtualHost.
3. Apache cần bật `mod_rewrite` và cho phép các chỉ thị trong `.htaccess` (cấu hình XAMPP `AllowOverride All` đáp ứng yêu cầu này).
4. Đặt `APP_URL` trong `.env` đúng URL đang mở (ví dụ `http://localhost/BE1/mini-ats/public`) để liên kết đặt lại mật khẩu trong email trỏ đúng chỗ. Các đường dẫn trong trang tự nhận thư mục con nên không cần cấu hình thêm.

## Giao diện với Tailwind CSS

Dự án dùng Tailwind CSS v4 qua `@tailwindcss/cli` (cần Node.js 20+). Nguồn CSS nằm ở `resources/css/app.css`, khai báo design token theo `DESIGN.md` (ví dụ `bg-primary`, `text-ink`, `bg-canvas-parchment`, `font-display`) và quét class trong `app/View/` và `public/assets/js/`.

```bash
npm install        # cài Tailwind lần đầu
npm run dev        # build lại tự động khi sửa view
npm run build      # build bản rút gọn trước khi bàn giao
```

Kết quả build là `public/assets/css/app.css`; layout nhúng bằng `<link rel="stylesheet" href="/assets/css/app.css">` (hoặc đường dẫn tương ứng khi chạy dưới alias XAMPP). Không sửa trực tiếp file build.

## Thêm một tính năng mới (ví dụ: ứng viên)

1. Dùng các bảng `users`, `candidate_profiles`, `cvs` trong `database/schema.sql`. Nếu cần đổi schema, sửa `database/schema.sql`.
2. Tạo `app/Model/Candidate.php` để đọc và ghi dữ liệu ứng viên bằng PDO.
3. Tạo `app/Service/CandidateService.php` chứa validate và nghiệp vụ.
4. Tạo `app/Controller/CandidateController.php` với action nhận `Request $request`.
5. Khai báo route trong `router/web.php`, ví dụ `$router->get('/candidates', [CandidateController::class, 'index'], ['auth' => ['candidate']]);`. Tùy chọn `auth` nhận `true` (mọi vai trò đã đăng nhập) hoặc danh sách vai trò; `guest => true` dành cho trang chỉ khách mới vào.
6. Tạo view trong `app/View/candidates/`, dùng `<?= e($value) ?>` cho mọi dữ liệu động và `<?= csrf_field() ?>` trong mọi form POST (Router tự kiểm tra CSRF cho mọi request POST).

## Kiểm tra

Các tệp kiểm tra nằm trong `tests/` (thư mục chỉ dùng trên máy local, Git bỏ qua):

```bash
php tests/business-rules.php   # quy tắc nghiệp vụ, không cần database
php tests/http-flows.php       # luồng HTTP end-to-end, cần server đang chạy và database DÙNG MỘT LẦN đã nạp schema + seed demo
```

## Ghi chú

- Autoload: nếu chạy `composer install` thì dùng Composer; nếu không, `core/bootstrap.php` tự nạp class theo PSR-4.
- `APP_DEBUG=true` chỉ bật hiển thị lỗi trên môi trường dev; production đặt `false`.
- Tệp CV lưu trong `storage/uploads/cvs/` (bản sao khi nộp hồ sơ ở `storage/uploads/applications/`) với tên ngẫu nhiên, ngoài document root và chỉ tải được qua route có kiểm tra chủ sở hữu.
