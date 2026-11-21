<?php
$section = $data['section'] ?? '';
$navigation = [
    'home' => ['/', 'Tổng quan'],
    'jobs' => ['/jobs', 'Tin tuyển dụng'],
    'recruitment' => ['/preview/recruitment', 'Hồ sơ & phỏng vấn'],
    'candidate' => ['/preview/candidate', 'Tìm việc'],
    'company' => ['/preview/company', 'Công ty'],
    'admin' => ['/preview/admin', 'Quản trị'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#000000">
    <title><?= e($title) ?> | <?= e($app['name']) ?></title>
    <link rel="stylesheet" href="<?= e(app_path('/assets/css/app.css')) ?>">
</head>
<body>
    <a class="skip-link" href="#main">Đến nội dung chính</a>
    <header class="site-header">
        <div class="global-bar">
            <div class="wrap global-inner">
                <a class="brand" href="<?= e(app_path('/')) ?>">
                    <span class="brand-mark" aria-hidden="true"></span><?= e($app['name']) ?>
                </a>
                <nav class="global-nav" aria-label="Điều hướng chính">
                    <?php foreach ($navigation as $key => [$url, $label]): ?>
                        <a href="<?= e(app_path($url)) ?>" <?= $section === $key ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
                <a class="account-link" href="<?= e(app_path('/preview/account')) ?>" <?= $section === 'account' ? 'aria-current="page"' : '' ?>>
                    <span class="account-icon" aria-hidden="true"></span>Tài khoản
                </a>
                <details class="mobile-nav">
                    <summary aria-label="Menu điều hướng"><span aria-hidden="true">☰</span></summary>
                    <nav aria-label="Điều hướng chính trên thiết bị di động">
                        <?php foreach ($navigation as $key => [$url, $label]): ?>
                            <a href="<?= e(app_path($url)) ?>" <?= $section === $key ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
                        <?php endforeach; ?>
                        <a href="<?= e(app_path('/preview/account')) ?>" <?= $section === 'account' ? 'aria-current="page"' : '' ?>>Tài khoản</a>
                    </nav>
                </details>
            </div>
        </div>
        <div class="workspace-bar">
            <div class="wrap workspace-inner">
                <span class="workspace-name"><?= e($navigation[$section][1] ?? 'Tài khoản') ?></span>
                <?php if ($template === 'jobs/create'): ?>
                    <a class="text-link" href="<?= e(app_path('/jobs')) ?>"><span aria-hidden="true">←</span> Danh sách vị trí</a>
                <?php elseif ($section === 'home' || $section === 'jobs'): ?>
                    <a class="button button-small" href="<?= e(app_path('/jobs/create')) ?>"><span aria-hidden="true">+</span> Thêm vị trí</a>
                <?php elseif ($section === 'candidate'): ?>
                    <a class="text-link" href="#profile">Hồ sơ &amp; CV <span aria-hidden="true">↓</span></a>
                <?php else: ?>
                    <a class="text-link" href="<?= e(app_path('/')) ?>"><span aria-hidden="true">←</span> Tổng quan</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main id="main" tabindex="-1">
        <?php require APP_ROOT . '/app/View/' . $template . '.php'; ?>
    </main>
    <footer class="site-footer">
        <div class="wrap footer-inner">
            <a class="brand" href="<?= e(app_path('/')) ?>"><span class="brand-mark" aria-hidden="true"></span><?= e($app['name']) ?></a>
            <span>Hệ thống quản lý tuyển dụng</span>
            <a href="<?= e(app_path('/jobs')) ?>">Tin tuyển dụng <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
