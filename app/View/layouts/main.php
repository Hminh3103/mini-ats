<?php
/**
 * Layout chung.
 *
 * @var string      $content   HTML của view con
 * @var string|null $title     Tiêu đề trang
 * @var string|null $activeNav Mục điều hướng đang chọn
 */
use Core\View;

$appName = (string) config('app.name', 'Mini ATS');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($title) ? "{$title} - {$appName}" : $appName) ?></title>
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="flex min-h-screen flex-col bg-canvas-parchment">

  <?= View::partial('partials/header', ['appName' => $appName, 'activeNav' => $activeNav ?? null]) ?>

  <?php if ($flash = \Core\Session::pullFlash()): ?>
    <div class="mx-auto w-full max-w-6xl px-4 pt-4">
      <div role="status"
           class="rounded-xl border px-4 py-3 text-sm <?= $flash['type'] === 'success' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
        <?= e($flash['message']) ?>
      </div>
    </div>
  <?php endif; ?>

  <?= $content ?>

  <?= View::partial('partials/footer', ['appName' => $appName]) ?>

  <script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
