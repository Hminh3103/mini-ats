<?php
use Core\Auth;

$icons = [
    '/company/dashboard' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
    '/hr/dashboard' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
    '/hr/jobs' => '<path d="M3 7h18v13H3zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
    '/hr/applications' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
    '/candidate/applications' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
    '/hr/interviews' => '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>',
    '/candidate/interviews' => '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>',
    '/hr/reports' => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
    '/hr/notifications' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
    '/notifications' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
    '/company/profile' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M3 21h18M8 7h4M8 11h4M8 15h4"/>',
    '/company/hr' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M8.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M20 8v6M23 11h-6"/>',
];

$links = match (Auth::role()) {
    'company' => [
        '/company/dashboard' => 'Tổng quan',
        '/hr/jobs' => 'Tin tuyển dụng',
        '/hr/applications' => 'Hồ sơ',
        '/hr/interviews' => 'Phỏng vấn',
        '/hr/reports' => 'Báo cáo',
        '/hr/notifications' => 'Thông báo',
        '/company/profile' => 'Công ty',
        '/company/hr' => 'Tài khoản HR',
    ],
    'hr' => [
        '/hr/dashboard' => 'Tổng quan',
        '/hr/jobs' => 'Tin tuyển dụng',
        '/hr/applications' => 'Hồ sơ',
        '/hr/interviews' => 'Phỏng vấn',
        '/hr/reports' => 'Báo cáo',
        '/hr/notifications' => 'Thông báo',
    ],
    'candidate' => [
        '/candidate/applications' => 'Hồ sơ của tôi',
        '/candidate/interviews' => 'Phỏng vấn',
        '/notifications' => 'Thông báo',
    ],
    default => [],
};

if ($links === []) {
    return;
}

$currentPath = current_path();
?>
<nav aria-label="Điều hướng quản lý" class="overflow-x-auto pb-1">
  <div class="inline-flex min-w-full items-center gap-1 rounded-2xl border border-hairline bg-canvas p-1.5 shadow-sm sm:min-w-0">
    <?php foreach ($links as $path => $label):
        $active = $currentPath === $path || str_starts_with($currentPath, $path . '/');
    ?>
      <a href="<?= e(url($path)) ?>"
         <?= $active ? 'aria-current="page"' : '' ?>
         class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl px-3.5 py-2 text-sm font-medium transition <?= $active
             ? 'bg-primary text-white shadow-sm'
             : 'text-ink-muted-80 hover:bg-canvas-parchment hover:text-ink' ?>">
        <?php if (isset($icons[$path])): ?>
          <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <?= $icons[$path] ?>
          </svg>
        <?php endif ?>
        <span><?= e($label) ?></span>
      </a>
    <?php endforeach ?>
  </div>
</nav>