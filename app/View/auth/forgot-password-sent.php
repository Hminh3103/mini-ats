<?php
/** @var int $ttl */
use Core\View;
?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <?= View::partial('partials/auth-logo') ?>
    <?= View::partial('partials/flash') ?>

    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><?= icon('check', 'h-6 w-6') ?></div>
    <h1 class="text-center font-display text-2xl font-semibold tracking-tight">Kiểm tra email của bạn</h1>
    <p class="mt-2 text-center text-sm text-ink-muted-80">
      Nếu email đã đăng ký trên hệ thống, chúng tôi đã gửi liên kết đặt lại mật khẩu.
      Liên kết có hiệu lực trong <?= (int) $ttl ?> phút và chỉ dùng được một lần.
    </p>
    <a href="<?= e(url('/login')) ?>" class="btn btn-primary mt-6 w-full">Quay lại đăng nhập</a>
    <p class="mt-4 text-center text-sm text-ink-muted-48">Không nhận được email? <a href="<?= e(url('/forgot-password')) ?>" class="text-primary hover:underline">Gửi lại</a></p>
  </div>
</main>
