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
└── composer.json        # PSR-4 autoload (tuỳ chọn; có autoloader dự phòng)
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
3. Tạo database:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   Thiết kế chi tiết các bảng: `docs/database-design.md`.
4. Chạy thử bằng PHP built-in server:
   ```bash
   php -S localhost:8000 -t public
   ```
   Mở http://localhost:8000 để xem tổng quan tuyển dụng. Đường dẫn `/jobs` mở danh sách và bộ lọc, còn `/jobs/create` mở biểu mẫu thêm vị trí. Mỗi tin phải thuộc một công ty có `status = 'active'` trong bảng `companies`; khi chưa có chức năng quản lý công ty, thêm thủ công, ví dụ `INSERT INTO companies (name, status) VALUES ('Công ty mẫu', 'active');`. Các mục Ứng viên, Hồ sơ & phỏng vấn, Công ty, Quản trị và Tài khoản trên thanh điều hướng là màn hình xem trước với dữ liệu minh họa.

### Chạy bằng XAMPP

1. Bật **Apache** và **MySQL** trong XAMPP Control Panel. Nếu chưa có database `mini_ats`, nhập `database/schema.sql` qua phpMyAdmin.
2. Với alias `/BE1` trỏ tới thư mục chứa dự án, mở http://localhost/BE1/mini-ats/public/. Nếu dùng VirtualHost riêng, đặt `DocumentRoot` vào thư mục `public/` và mở URL của VirtualHost.
3. Apache cần bật `mod_rewrite` và cho phép các chỉ thị trong `.htaccess` (cấu hình XAMPP `AllowOverride All` đáp ứng yêu cầu này).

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
5. Khai báo route trong `router/web.php`, ví dụ `$router->get('/candidates', 'App\Controller\CandidateController@index');`.
6. Tạo view trong `app/View/candidates/`, dùng `<?= e($value) ?>` cho mọi dữ liệu động.

## Kiểm tra

Nếu máy có tệp kiểm tra local `tests/job-validation.php`, chạy `php tests/job-validation.php` để kiểm tra dữ liệu vị trí tuyển dụng mà không cần kết nối cơ sở dữ liệu.

## Ghi chú

- Autoload: nếu chạy `composer install` thì dùng Composer; nếu không, `core/bootstrap.php` tự nạp class theo PSR-4.
- `APP_DEBUG=true` chỉ bật hiển thị lỗi trên môi trường dev; production đặt `false`.
- Biểu mẫu thêm vị trí dùng mã CSRF. Dự án hiện chưa có đăng nhập hoặc tải CV.
