<?php use Core\View; ?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <?= View::partial('partials/auth-logo') ?>
    <?= View::partial('partials/flash') ?>

    <h1 class="font-display text-2xl font-semibold tracking-tight">Quên mật khẩu</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết để bạn đặt lại mật khẩu.</p>

    <form action="<?= e(url('/forgot-password')) ?>" method="post" class="mt-6 space-y-5">
      <?= csrf_field() ?>
      <div>
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" autofocus required maxlength="190" value="<?= e(old('email')) ?>"
               inputmode="email" spellcheck="false" autocapitalize="none" class="form-input<?= invalid_class('email') ?>"<?= invalid_attrs('email') ?>>
        <?= field_error('email') ?>
      </div>
      <button type="submit" class="btn btn-primary h-11 w-full">Gửi liên kết đặt lại</button>
      <p class="text-center text-sm">
        <a href="<?= e(url('/login')) ?>" class="inline-flex items-center gap-1 text-primary hover:underline"><?= icon('arrow-left') ?>Quay lại đăng nhập</a>
      </p>
    </form>
  </div>
</main>
