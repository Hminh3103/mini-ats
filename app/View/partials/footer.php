<?php
/**
 * Footer: giới thiệu, thông tin liên hệ, liên kết.
 *
 * @var string $appName
 */
$email = (string) config('app.contact_email');
$phone = (string) config('app.contact_phone');
$address = (string) config('app.contact_address');
?>
<footer class="bg-surface-tile-1 text-body-muted">
  <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 py-10 sm:grid-cols-3">
    <div>
      <p class="font-display text-lg font-semibold text-white"><?= e($appName) ?></p>
      <p class="mt-2 text-sm leading-relaxed">Nền tảng kết nối ứng viên và nhà tuyển dụng.</p>
    </div>
    <div>
      <p class="mb-3 text-sm font-semibold text-white">Liên hệ</p>
      <ul class="space-y-2 text-sm">
        <li>Email: <a href="mailto:<?= e($email) ?>" class="hover:text-primary-on-dark"><?= e($email) ?></a></li>
        <li>Điện thoại: <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>" class="hover:text-primary-on-dark"><?= e($phone) ?></a></li>
        <li>Địa chỉ: <?= e($address) ?></li>
      </ul>
    </div>
    <div>
      <p class="mb-3 text-sm font-semibold text-white">Liên kết</p>
      <ul class="space-y-2 text-sm">
        <li><a href="<?= e(url('/')) ?>" class="hover:text-primary-on-dark">Trang chủ</a></li>
        <li><a href="<?= e(url('/login')) ?>" class="hover:text-primary-on-dark">Đăng nhập</a></li>
      </ul>
    </div>
  </div>
  <div class="border-t border-white/10">
    <p class="mx-auto max-w-6xl px-4 py-4 text-xs text-ink-muted-48">
      &copy; <?= e(date('Y')) ?> <?= e($appName) ?>. All rights reserved.
    </p>
  </div>
</footer>
