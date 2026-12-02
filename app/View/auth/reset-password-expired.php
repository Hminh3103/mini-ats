<?php use Core\View; ?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <?= View::partial('partials/auth-logo') ?>

    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600"><?= icon('clock', 'h-6 w-6') ?></div>
    <h1 class="text-center font-display text-2xl font-semibold tracking-tight">Liên kết không còn hiệu lực</h1>
    <p class="mt-2 text-center text-sm text-ink-muted-80">Liên kết đặt lại mật khẩu đã hết hạn, đã được sử dụng hoặc không đúng. Vui lòng yêu cầu liên kết mới.</p>
    <a href="<?= e(url('/forgot-password')) ?>" class="btn btn-primary mt-6 w-full">Yêu cầu liên kết mới</a>
  </div>
</main>
