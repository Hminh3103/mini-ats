<?php
/**
 * Khung trang quản lý cho HR, tài khoản công ty và Admin: thanh bên trái theo vai trò, header gọn và Flash Message.
 * Giữ cùng bố cục với các màn hình quản lý còn là bản xem trước tĩnh.
 *
 * @var string $content
 * @var string|null $title
 */
use Core\Auth;
use Core\View;

$user = Auth::user();
$role = $user['role'] ?? null;
$path = current_path();
// HR và tài khoản công ty dùng chung các màn hình tuyển dụng dưới /hr; chỉ tài khoản công ty quản lý hồ sơ công ty và HR.
$recruiting = [
    ['/hr/jobs', 'briefcase', 'Tin tuyển dụng'],
    ['/hr/applications', 'inbox', 'Hồ sơ ứng tuyển'],
    ['/hr/interviews', 'calendar', 'Lịch phỏng vấn'],
    ['/hr/reports', 'chart', 'Báo cáo'],
    ['/hr/notifications', 'bell', 'Thông báo'],
];
$menu = match ($role) {
    'company' => [
        ['/company/dashboard', 'home', 'Tổng quan'],
        ...$recruiting,
        ['/company/profile', 'building', 'Hồ sơ công ty'],
        ['/company/hr', 'users', 'Tài khoản HR'],
    ],
    'hr' => [['/hr/dashboard', 'home', 'Tổng quan'], ...$recruiting],
    'admin' => [
        ['/admin/dashboard', 'home', 'Tổng quan'],
        ['/admin/users', 'users', 'Tài khoản'],
        ['/admin/companies', 'building', 'Công ty', (int) ($pendingCompanies ?? 0)],
        ['/admin/jobs', 'briefcase', 'Tin tuyển dụng'],
    ],
    default => [],
};
$roleLabels = ['hr' => 'HR', 'company' => 'Tài khoản công ty', 'admin' => 'Quản trị viên'];
$isActive = static fn (string $href): bool => $path === $href || str_starts_with($path, $href . '/');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($title) ? $title . ' - Mini ATS' : 'Mini ATS') ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-canvas-parchment">
  <div class="flex min-h-screen">
    <aside id="sidebar" data-sidebar
           class="fixed inset-y-0 left-0 z-40 hidden w-64 shrink-0 flex-col border-r border-hairline bg-canvas lg:sticky lg:top-0 lg:flex lg:h-screen">
      <div class="flex h-16 items-center justify-between border-b border-hairline px-5">
        <a href="<?= e(url('/')) ?>"><img src="<?= e(asset('images/Logo-ATS.png')) ?>" alt="Mini ATS - Về trang chủ" class="h-8 w-auto"></a>
        <button type="button" data-sidebar-close aria-label="Đóng menu" class="btn btn-ghost btn-sm lg:hidden"><?= icon('x') ?></button>
      </div>
      <p class="px-5 pb-2 pt-5 text-xs font-semibold uppercase tracking-wide text-ink-muted-48"><?= e($roleLabels[$role] ?? '') ?></p>
      <nav aria-label="Menu quản lý" class="flex-1 space-y-1 overflow-y-auto px-3">
        <?php foreach ($menu as $item): [$href, $menuIcon, $label] = $item; $badge = $item[3] ?? 0; ?>
          <a href="<?= e(url($href)) ?>" class="nav-link" <?= $isActive($href) ? 'aria-current="page"' : '' ?>>
            <?= icon($menuIcon, 'h-5 w-5') ?><span class="flex-1"><?= e($label) ?></span>
            <?php if ($badge > 0): ?>
              <span class="rounded-full px-1.5 text-[10px] font-semibold text-white bg-amber-500"><?= e((string) $badge) ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="border-t border-hairline p-3">
        <a href="<?= e(url('/account/password')) ?>" class="nav-link"><?= icon('key', 'h-5 w-5') ?>Đổi mật khẩu</a>
      </div>
    </aside>
    <div data-sidebar-backdrop hidden class="fixed inset-0 z-30 bg-black/30 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
      <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-hairline bg-canvas/90 px-4 backdrop-blur sm:px-6">
        <button type="button" data-sidebar-open aria-label="Mở menu" aria-controls="sidebar" aria-expanded="false" class="btn btn-ghost btn-sm lg:hidden"><?= icon('menu', 'h-5 w-5') ?></button>
        <p class="hidden truncate text-sm text-ink-muted-48 sm:block"><?= e($user['company_name'] ?? ($role === 'admin' ? 'Mini ATS — Khu vực quản trị' : '')) ?></p>
        <div class="ml-auto flex items-center gap-2">
          <div class="relative" data-menu>
            <button type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="user-menu" data-menu-button
                    aria-label="Mở menu tài khoản"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus">
              <?= e(initials($user['full_name'] ?? '')) ?>
            </button>
            <div id="user-menu" role="menu" hidden data-menu-panel
                 class="absolute right-0 z-30 mt-2 w-60 rounded-xl border border-hairline bg-canvas p-1.5 shadow-lg">
              <div class="px-3 py-2">
                <p class="truncate text-sm font-semibold"><?= e($user['full_name'] ?? '') ?></p>
                <p class="truncate text-xs text-ink-muted-48"><?= e($user['email'] ?? '') ?></p>
              </div>
              <div class="my-1 h-px bg-divider-soft" role="separator"></div>
              <a role="menuitem" href="<?= e(url('/account/password')) ?>"
                 class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas-parchment focus:bg-canvas-parchment focus:outline-none text-ink-muted-80 hover:text-ink">
                <?= icon('key') ?><span class="flex-1">Đổi mật khẩu</span>
              </a>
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
        </div>
      </header>

      <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        <?= View::partial('partials/flash') ?>
        <?= $content ?>
      </main>
    </div>
  </div>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
