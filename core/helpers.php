<?php

declare(strict_types=1);

use Core\Csrf;
use Core\FormOnce;
use Core\Session;

/** Đọc cấu hình dạng "file.khoa.con", vd: config('app.mail.driver'). */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];

    $segments = explode('.', $key);
    $file = array_shift($segments);
    if (!array_key_exists($file, $cache)) {
        $path = BASE_PATH . '/config/' . $file . '.php';
        $cache[$file] = is_file($path) ? require $path : [];
    }

    $value = $cache[$file];
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/** Escape dữ liệu động khi in ra HTML (nội dung và giá trị thuộc tính). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Tiền tố đường dẫn khi ứng dụng chạy trong thư mục con (vd: XAMPP /BE1/mini-ats/public).
 * Với php -S hoặc VirtualHost trỏ vào public/ thì là chuỗi rỗng.
 */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/.');

        // Hosting không đổi được document root (vd InfinityFree) dùng .htaccess ở thư mục gốc
        // rewrite ngầm mọi request vào public/: URL người dùng gõ không chứa /public nên bỏ đoạn này
        // để liên kết sinh ra không lộ /public. Khi URL có /public thật (XAMPP) thì giữ nguyên.
        if (str_ends_with($base, '/public')) {
            $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            if ($uri !== $base && !str_starts_with($uri, $base . '/')) {
                $base = substr($base, 0, -strlen('/public'));
            }
        }
    }

    return $base;
}

/** Tạo đường dẫn nội bộ kèm query string (bỏ tham số rỗng). */
function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    $url = base_url() . '/' . ltrim($path, '/');

    return $query ? $url . '?' . http_build_query($query) : $url;
}

/** URL tuyệt đối dùng trong email. */
function absolute_url(string $path, array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    $url = config('app.url') . '/' . ltrim($path, '/');

    return $query ? $url . '?' . http_build_query($query) : $url;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Mã dùng một lần để gửi lặp cùng một form không tạo thêm bản ghi (xem Core\FormOnce). */
function form_once_field(): string
{
    return '<input type="hidden" name="_form_token" value="' . e(FormOnce::token()) . '">';
}

/** Giá trị cũ của form sau khi redirect vì lỗi validate. */
function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('_old_input_current', []);

    return $old[$key] ?? $default;
}

/** Thông báo lỗi validate của một trường (nếu có). */
function error(string $key): ?string
{
    $errors = Session::get('_errors_current', []);

    return $errors[$key] ?? null;
}

function has_errors(): bool
{
    return !empty(Session::get('_errors_current', []));
}

/** Thuộc tính bổ sung cho ô nhập đang lỗi (viền đỏ + liên kết tới thông báo). */
function invalid_attrs(string $key): string
{
    if (error($key) === null) {
        return '';
    }

    return ' aria-invalid="true" aria-describedby="' . e($key) . '-error"';
}

function field_error(string $key): string
{
    $message = error($key);
    if ($message === null) {
        return '';
    }

    return '<p id="' . e($key) . '-error" class="form-error">' . e($message) . '</p>';
}

function invalid_class(string $key): string
{
    return error($key) !== null ? ' is-invalid' : '';
}

function format_date(?string $value, string $format = 'd/m/Y'): string
{
    if ($value === null || $value === '') {
        return '';
    }

    try {
        return (new DateTimeImmutable($value))->format($format);
    } catch (Exception) {
        return '';
    }
}

function format_datetime(?string $value): string
{
    return format_date($value, 'd/m/Y H:i');
}

/** Lương lưu theo VND/tháng; hiển thị theo đơn vị triệu như giao diện thiết kế. */
function format_salary(?int $min, ?int $max): string
{
    $toMillion = static function (int $amount): string {
        $million = $amount / 1_000_000;

        return rtrim(rtrim(number_format($million, 1, ',', '.'), '0'), ',');
    };

    if ($min === null && $max === null) {
        return 'Thỏa thuận';
    }
    if ($min !== null && $max !== null) {
        return $min === $max ? $toMillion($min) . ' triệu' : $toMillion($min) . ' - ' . $toMillion($max) . ' triệu';
    }
    if ($min !== null) {
        return 'Từ ' . $toMillion($min) . ' triệu';
    }

    return 'Đến ' . $toMillion((int) $max) . ' triệu';
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }

    return max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Chữ cái đầu dùng làm "logo" khi công ty chưa có ảnh. */
function initial(string $text): string
{
    $text = trim($text);
    foreach (['Công ty TNHH ', 'Công ty CP ', 'Công ty ', 'Studio '] as $prefix) {
        if (mb_stripos($text, $prefix) === 0) {
            $text = mb_substr($text, mb_strlen($prefix));
            break;
        }
    }

    return mb_strtoupper(mb_substr($text, 0, 1)) ?: '?';
}

/** URL logo công ty, null khi chưa có logo (view sẽ hiển thị chữ cái đầu). */
function company_logo_url(int|string|null $companyId, ?string $logoPath): ?string
{
    if (!$companyId || $logoPath === null || $logoPath === '') {
        return null;
    }

    // Tên tệp ngẫu nhiên đổi mỗi lần tải logo mới nên dùng làm phiên bản để trình duyệt không giữ ảnh cũ.
    return url('/companies/' . (int) $companyId . '/logo', ['v' => substr(md5($logoPath), 0, 8)]);
}

/** Đường dẫn (không kèm thư mục con) của request hiện tại, dùng đánh dấu menu đang mở. */
function current_path(): string
{
    $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = base_url();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }

    return '/' . trim($uri, '/');
}

/** Biểu tượng SVG nét mảnh dùng chung trong giao diện. */
function icon(string $name, string $class = 'h-4 w-4'): string
{
    static $paths = [
        'check' => 'M5 12l5 5L20 7',
        'x' => 'M6 6l12 12M18 6L6 18',
        'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18M12 16v-5M12 8h.01',
        'alert' => 'M12 3l10 18H2zM12 10v4M12 17h.01',
        'bookmark' => 'M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z',
        'inbox' => 'M22 12h-6l-2 3h-4l-2-3H2M5.5 5h13L22 12v7a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-7z',
        'calendar' => 'M4 5h16v16H4zM16 3v4M8 3v4M4 10h16',
        'bell' => 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
        'user' => 'M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10',
        'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5M9 13h6M9 17h6',
        'key' => 'M15 7a4 4 0 1 1-3.9 5H3v4h3v-2h2v2h3.1A4 4 0 0 1 15 7zM16 10h.01',
        'logout' => 'M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9',
        'upload' => 'M12 16V4M7 9l5-5 5 5M4 16v4h16v-4',
        'download' => 'M12 4v12M7 11l5 5 5-5M4 20h16',
        'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
        'edit' => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
        'arrow-left' => 'M19 12H5M11 18l-6-6 6-6',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14M21 21l-4.3-4.3',
        'money' => 'M3 6h18v12H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6M6 9v.01M18 15v.01',
        'pin' => 'M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12zM12 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4',
        'briefcase' => 'M3 7h18v13H3zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18M12 7v5l3 2',
        'video' => 'M3 6h12v12H3zM15 10l6-3v10l-6-3',
        'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2',
        'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18',
        'building' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M3 21h18M8 7h4M8 11h4M8 15h4',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'eye' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6',
        'home' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'filter' => 'M3 5h18l-7 8v6l-4 2v-8z',
        'chart' => 'M18 20V10M12 20V4M6 20v-6',
        'lock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4',
        'unlock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 7.5-2',
    ];

    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ($paths[$name] ?? '') . '"/></svg>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    if (count($parts) === 0 || $parts[0] === '') {
        return '?';
    }
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

    return mb_strtoupper($first . $last);
}
