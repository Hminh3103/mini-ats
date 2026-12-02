<?php
/**
 * Khung trang xác thực (đăng nhập, đăng ký, quên mật khẩu): nền xám, nội dung ở giữa.
 *
 * @var string $content
 * @var string|null $title
 */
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
  <?= $content ?>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
