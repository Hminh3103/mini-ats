<?php
/**
 * Layout tối giản cho trang đăng nhập/đăng ký: chỉ có nội dung căn giữa,
 * không navbar/footer.
 *
 * @var string      $content
 * @var string|null $title
 */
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
<body class="min-h-screen bg-canvas-parchment">
  <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
    <?php if ($flash = \Core\Session::pullFlash()): ?>
      <div role="status"
           class="mb-4 w-full max-w-sm rounded-field border px-4 py-3 text-sm <?= $flash['type'] === 'success' ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700' ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
