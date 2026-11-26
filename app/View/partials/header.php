<?php
/**
 * Header 3 cột: logo | navbar | nút đăng nhập.
 *
 * @var string      $appName
 * @var string|null $activeNav
 */
$navItems = [
    'home' => ['label' => 'Trang chủ', 'href' => url('/')],
];
?>
<header class="sticky top-0 z-20 border-b border-hairline bg-canvas/90 backdrop-blur">
  <div class="mx-auto grid h-16 max-w-6xl grid-cols-3 items-center px-4">
    <!-- Cột trái: logo -->
    <div class="flex items-center">
      <a href="<?= e(url('/')) ?>" class="flex items-center">
        <img src="<?= e(asset('assets/images/Logo-ATS.png')) ?>" alt="<?= e($appName) ?>" class="h-9 w-auto">
      </a>
    </div>

    <!-- Cột giữa: navbar -->
    <nav class="flex justify-center" aria-label="Điều hướng chính">
      <ul class="flex items-center gap-6 text-sm">
        <?php foreach ($navItems as $key => $item): ?>
          <?php $isActive = $key === $activeNav; ?>
          <li>
            <a href="<?= e($item['href']) ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>
               class="<?= $isActive ? 'font-semibold text-primary' : 'text-ink-muted-80 hover:text-primary' ?>">
              <?= e($item['label']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <!-- Cột phải: đăng nhập / tài khoản -->
    <div class="flex justify-end">
      <?php if ($user = current_user()): ?>
        <div class="flex items-center gap-3 text-sm">
          <span class="hidden max-w-40 truncate text-ink-muted-80 sm:inline"><?= e($user['full_name']) ?></span>
          <form action="<?= e(url('/logout')) ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit"
                    class="rounded-full border border-hairline px-4 py-2 font-medium transition hover:border-primary hover:text-primary">
              Đăng xuất
            </button>
          </form>
        </div>
      <?php else: ?>
        <a href="<?= e(url('/login')) ?>"
           class="rounded-full bg-primary px-5 py-2 text-sm font-medium text-white transition hover:bg-primary-focus">
          Đăng nhập
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>
