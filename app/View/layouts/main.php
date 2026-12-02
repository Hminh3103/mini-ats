<?php
/**
 * Khung trang công khai và khu vực ứng viên: header theo vai trò, Flash Message, footer.
 *
 * @var string $content
 * @var string|null $title
 * @var bool|null $fullFooter
 */
use Core\Auth;
use Core\View;

try {
    $user = Auth::user();
} catch (Throwable) {
    // Trang lỗi 500 do mất kết nối DB vẫn phải hiển thị được header.
    $user = null;
}
$role = $user['role'] ?? null;
$path = current_path();
$isActive = static fn (string $prefix): bool => $prefix === '/' ? ($path === '/' || $path === '/jobs' || str_starts_with($path, '/jobs/')) : str_starts_with($path, $prefix);

// Menu tài khoản theo vai trò; mục chưa có backend vẫn trỏ tới màn hình xem trước.
$menu = match ($role) {
    'candidate' => [
        [['/candidate/saved-jobs', 'bookmark', 'Việc đã lưu'], ['/candidate/applications', 'inbox', 'Hồ sơ ứng tuyển'], ['/candidate/interviews', 'calendar', 'Lịch phỏng vấn'], ['/notifications', 'bell', 'Thông báo']],
        [['/candidate/profile', 'user', 'Hồ sơ cá nhân'], ['/candidate/cvs', 'file', 'Quản lý CV'], ['/account/password', 'key', 'Đổi mật khẩu']],
    ],
    'hr', 'company', 'admin' => [
        [[Auth::homePath($role), 'home', 'Trang quản lý']],
        [['/account/password', 'key', 'Đổi mật khẩu']],
    ],
    default => [],
};
$roleLabels = ['candidate' => 'Ứng viên', 'hr' => 'HR', 'company' => 'Tài khoản công ty', 'admin' => 'Quản trị viên'];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($title) ? $title . ' - Mini ATS' : 'Mini ATS') ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="flex min-h-screen flex-col bg-canvas-parchment">
  <header class="sticky top-0 z-20 border-b border-hairline bg-canvas/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4">
      <a href="<?= e(url('/')) ?>" class="flex shrink-0 items-center"><img src="<?= e(asset('images/Logo-ATS.png')) ?>" alt="Mini ATS - Trang chủ" class="h-9 w-auto"></a>

      <nav aria-label="Điều hướng chính" class="min-w-0 flex-1 overflow-x-auto">
        <ul class="flex items-center gap-1 text-sm md:justify-center">
          <li>
            <a href="<?= e(url('/')) ?>" <?= $isActive('/') ? 'aria-current="page"' : '' ?>
               class="block whitespace-nowrap rounded-full px-3 py-1.5 transition <?= $isActive('/') ? 'font-semibold text-primary' : 'text-ink-muted-80 hover:text-ink' ?>">Việc làm</a>
          </li>
          <?php if ($role === 'candidate'): ?>
            <?php foreach ([['/candidate/applications', 'Hồ sơ ứng tuyển'], ['/candidate/saved-jobs', 'Việc đã lưu']] as [$href, $label]): ?>
              <li class="hidden sm:block">
                <a href="<?= e(url($href)) ?>" <?= $isActive($href) ? 'aria-current="page"' : '' ?>
                   class="block whitespace-nowrap rounded-full px-3 py-1.5 transition <?= $isActive($href) ? 'font-semibold text-primary' : 'text-ink-muted-80 hover:text-ink' ?>"><?= e($label) ?></a>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </nav>

      <div class="flex shrink-0 items-center gap-2">
        <?php if ($user === null): ?>
          <a href="<?= e(url('/register')) ?>" class="hidden text-sm text-ink-muted-80 hover:text-primary sm:inline">Đăng ký</a>
          <a href="<?= e(url('/login')) ?>" class="rounded-full bg-primary px-5 py-2 text-sm font-medium text-white transition hover:bg-primary-focus">Đăng nhập</a>
        <?php else: ?>
          <div class="relative" data-menu>
            <button type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="user-menu" data-menu-button
                    aria-label="Mở menu tài khoản"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus">
              <?= e(initials($user['full_name'])) ?>
            </button>
            <div id="user-menu" role="menu" hidden data-menu-panel
                 class="absolute right-0 z-30 mt-2 w-60 rounded-xl border border-hairline bg-canvas p-1.5 shadow-lg">
              <div class="px-3 py-2">
                <p class="truncate text-sm font-semibold"><?= e($user['full_name']) ?></p>
                <p class="truncate text-xs text-ink-muted-48"><?= e($user['email']) ?></p>
                <p class="mt-1 text-xs text-ink-muted-48"><?= e($roleLabels[$role] ?? '') ?><?= !empty($user['company_name']) ? ' · ' . e($user['company_name']) : '' ?></p>
              </div>
              <?php foreach ($menu as $group): ?>
                <div class="my-1 h-px bg-divider-soft" role="separator"></div>
                <?php foreach ($group as [$href, $menuIcon, $label]): $current = $path === $href; ?>
                  <a role="menuitem" href="<?= e(url($href)) ?>" <?= $current ? 'aria-current="page"' : '' ?>
                     class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas-parchment focus:bg-canvas-parchment focus:outline-none <?= $current ? 'font-semibold text-primary' : 'text-ink-muted-80 hover:text-ink' ?>">
                    <?= icon($menuIcon) ?><span class="flex-1"><?= e($label) ?></span>
                  </a>
                <?php endforeach; ?>
              <?php endforeach; ?>
              <div class="my-1 h-px bg-divider-soft" role="separator"></div>
              <form action="<?= e(url('/logout')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50 focus:bg-red-50 focus:outline-none">
                  <?= icon('logout') ?>Đăng xuất
                </button>
              </form>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php $flashHtml = View::partial('partials/flash'); ?>
  <?php if (trim($flashHtml) !== ''): ?>
    <div class="mx-auto w-full max-w-6xl px-4 pt-6 [&>[data-flash]:last-child]:mb-0"><?= $flashHtml ?></div>
  <?php endif; ?>

  <?= $content ?>

  <?php if (!empty($fullFooter)): ?>
    <footer class="mt-auto bg-surface-tile-1 text-body-muted">
      <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 py-10 sm:grid-cols-3">
        <div>
          <p class="font-display text-lg font-semibold text-white">Mini ATS</p>
          <p class="mt-2 text-sm leading-relaxed">Nền tảng kết nối ứng viên và nhà tuyển dụng.</p>
        </div>
        <div>
          <p class="mb-3 text-sm font-semibold text-white">Liên hệ</p>
          <ul class="space-y-2 text-sm">
            <li>Email: <a href="mailto:<?= e(config('app.contact.email')) ?>" class="hover:text-primary-on-dark"><?= e(config('app.contact.email')) ?></a></li>
            <li>Điện thoại: <?= e(config('app.contact.phone')) ?></li>
            <?php if (config('app.contact.address')): ?><li>Địa chỉ: <?= e(config('app.contact.address')) ?></li><?php endif; ?>
          </ul>
        </div>
        <div>
          <p class="mb-3 text-sm font-semibold text-white">Liên kết</p>
          <ul class="space-y-2 text-sm">
            <li><a href="<?= e(url('/')) ?>" class="hover:text-primary-on-dark">Việc làm</a></li>
            <?php if ($user === null): ?>
              <li><a href="<?= e(url('/login')) ?>" class="hover:text-primary-on-dark">Đăng nhập</a></li>
              <li><a href="<?= e(url('/register-company')) ?>" class="hover:text-primary-on-dark">Dành cho nhà tuyển dụng</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
      <div class="border-t border-white/10">
        <p class="mx-auto max-w-6xl px-4 py-4 text-xs text-ink-muted-48">&copy; <?= date('Y') ?> Mini ATS. All rights reserved.</p>
      </div>
    </footer>
  <?php else: ?>
    <footer class="mt-auto bg-surface-tile-1 text-body-muted">
      <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
        <p><span class="font-semibold text-white">Mini ATS</span> — Nền tảng kết nối ứng viên và nhà tuyển dụng.</p>
        <p class="text-ink-muted-48">&copy; <?= date('Y') ?> Mini ATS. All rights reserved.</p>
      </div>
    </footer>
  <?php endif; ?>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
