<?php
/**
 * @var string $token
 * @var string $email
 */
use Core\View;
?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <?= View::partial('partials/auth-logo') ?>
    <?= View::partial('partials/flash') ?>

    <h1 class="font-display text-2xl font-semibold tracking-tight">Đặt lại mật khẩu</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Tạo mật khẩu mới cho tài khoản <strong class="font-medium text-ink"><?= e($email) ?></strong>.</p>

    <form action="<?= e(url('/reset-password')) ?>" method="post" class="mt-6 space-y-5">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div>
        <label for="password" class="form-label">Mật khẩu mới</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72"
               data-password-strength="strength" aria-describedby="password-hint<?= error('password') ? ' password-error' : '' ?>"
               <?= error('password') ? 'aria-invalid="true"' : '' ?> class="form-input<?= invalid_class('password') ?>">
        <div id="strength" hidden class="mt-2">
          <div class="flex gap-1" aria-hidden="true">
            <span data-bar class="h-1 flex-1 rounded-full bg-hairline"></span><span data-bar class="h-1 flex-1 rounded-full bg-hairline"></span>
            <span data-bar class="h-1 flex-1 rounded-full bg-hairline"></span><span data-bar class="h-1 flex-1 rounded-full bg-hairline"></span>
          </div>
          <p data-label class="mt-1 text-xs text-ink-muted-48" aria-live="polite"></p>
        </div>
        <?= field_error('password') ?>
        <p id="password-hint" class="form-hint">Tối thiểu 8 ký tự, gồm chữ và số.</p>
      </div>
      <div>
        <label for="password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required maxlength="72"
               class="form-input<?= invalid_class('password_confirmation') ?>"<?= invalid_attrs('password_confirmation') ?>>
        <?= field_error('password_confirmation') ?>
      </div>
      <button type="submit" class="btn btn-primary h-11 w-full">Cập nhật mật khẩu</button>
    </form>
  </div>
</main>
