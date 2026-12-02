<?php use Core\Auth; ?>
<main class="mx-auto w-full max-w-xl flex-1 px-4 py-8">
  <h1 class="font-display text-2xl font-semibold tracking-tight">Đổi mật khẩu</h1>
  <p class="mb-6 mt-1 text-sm text-ink-muted-48">Sau khi đổi, các phiên đăng nhập khác sẽ bị đăng xuất.</p>

  <form action="<?= e(url('/account/password')) ?>" method="post" class="card space-y-5 p-6">
    <?= csrf_field() ?>
    <div>
      <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required maxlength="255"
             class="form-input<?= invalid_class('current_password') ?>"<?= invalid_attrs('current_password') ?>>
      <?= field_error('current_password') ?>
    </div>
    <div>
      <label for="password" class="form-label">Mật khẩu mới</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72"
             aria-describedby="pw-hint<?= error('password') ? ' password-error' : '' ?>" <?= error('password') ? 'aria-invalid="true"' : '' ?>
             class="form-input<?= invalid_class('password') ?>">
      <?= field_error('password') ?>
      <p id="pw-hint" class="form-hint">Tối thiểu 8 ký tự, gồm chữ và số; khác mật khẩu hiện tại.</p>
    </div>
    <div>
      <label for="password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
      <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required maxlength="72"
             class="form-input<?= invalid_class('password_confirmation') ?>"<?= invalid_attrs('password_confirmation') ?>>
      <?= field_error('password_confirmation') ?>
    </div>
    <div class="flex justify-end gap-2 border-t border-divider-soft pt-5">
      <a href="<?= e(url(Auth::homePath())) ?>" class="btn btn-secondary">Hủy</a>
      <button type="submit" class="btn btn-primary">Lưu mật khẩu</button>
    </div>
  </form>
</main>
