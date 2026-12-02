<?php use Core\View; ?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-[480px] rounded-card border border-hairline bg-canvas px-6 py-9 text-ink sm:px-8">
    <?= View::partial('partials/auth-logo') ?>
    <?= View::partial('partials/flash') ?>

    <h1 class="mb-1 font-display text-2xl font-semibold tracking-tight">Đăng ký tài khoản ứng viên</h1>
    <p class="mb-6 text-sm text-ink-muted-48">Tạo tài khoản để lưu tin, quản lý CV và ứng tuyển.</p>

    <form action="<?= e(url('/register')) ?>" method="post" class="space-y-5">
      <?= csrf_field() ?>
      <div>
        <label for="full_name" class="form-label">Họ và tên</label>
        <input id="full_name" name="full_name" type="text" autocomplete="name" autofocus value="<?= e(old('full_name')) ?>"
               required maxlength="150" placeholder="Nguyễn Văn A" class="form-input<?= invalid_class('full_name') ?>"<?= invalid_attrs('full_name') ?>>
        <?= field_error('full_name') ?>
      </div>

      <div>
        <label for="email" class="form-label">Địa chỉ Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email')) ?>"
               required maxlength="190" placeholder="ten@example.com" inputmode="email" spellcheck="false" autocapitalize="none"
               class="form-input<?= invalid_class('email') ?>"<?= invalid_attrs('email') ?>>
        <?= field_error('email') ?>
      </div>

      <div>
        <label for="password" class="form-label">Mật khẩu</label>
        <div class="relative">
          <input id="password" name="password" type="password" autocomplete="new-password"
                 required minlength="8" maxlength="72" data-password-strength="password-strength"
                 aria-describedby="password-hint<?= error('password') ? ' password-error' : '' ?>"
                 <?= error('password') ? 'aria-invalid="true"' : '' ?>
                 class="form-input pr-16<?= invalid_class('password') ?>">
          <button type="button" hidden aria-controls="password"
                  data-password-toggle data-show-text="Hiện" data-hide-text="Ẩn"
                  data-show-label="Hiện mật khẩu" data-hide-label="Ẩn mật khẩu" aria-label="Hiện mật khẩu"
                  class="absolute inset-y-0 right-0 rounded-r-field px-3.5 text-sm text-primary focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-primary-focus">
            Hiện
          </button>
        </div>
        <div id="password-strength" class="mt-2.5" hidden>
          <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
            <span data-bar class="h-1 rounded-full bg-hairline"></span>
            <span data-bar class="h-1 rounded-full bg-hairline"></span>
            <span data-bar class="h-1 rounded-full bg-hairline"></span>
            <span data-bar class="h-1 rounded-full bg-hairline"></span>
          </div>
          <p data-label class="mt-1.5 text-xs text-ink-muted-48" aria-live="polite"></p>
        </div>
        <?= field_error('password') ?>
        <p id="password-hint" class="form-hint">Tối thiểu 8 ký tự, gồm cả chữ và số. Nên thêm chữ hoa và ký hiệu.</p>
      </div>

      <div>
        <label for="password_confirmation" class="form-label">Xác nhận mật khẩu</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
               required maxlength="72" class="form-input<?= invalid_class('password_confirmation') ?>"<?= invalid_attrs('password_confirmation') ?>>
        <?= field_error('password_confirmation') ?>
      </div>

      <div>
        <div class="flex items-start gap-3">
          <input id="terms" name="terms" type="checkbox" value="1" required <?= old('terms') === '1' ? 'checked' : '' ?>
                 class="mt-0.5 size-[18px] shrink-0 accent-primary"<?= invalid_attrs('terms') ?>>
          <label for="terms" class="text-sm leading-relaxed">
            Tôi đồng ý với Điều khoản dịch vụ và Chính sách quyền riêng tư của Mini ATS.
          </label>
        </div>
        <?= field_error('terms') ?>
      </div>

      <button type="submit" class="btn btn-primary h-11 w-full rounded-full text-base">Tạo tài khoản</button>

      <p class="text-center text-sm text-ink-muted-80">
        Đã có tài khoản? <a href="<?= e(url('/login')) ?>" class="text-primary hover:underline">Đăng nhập</a>
      </p>
      <p class="text-center text-sm text-ink-muted-80">
        Bạn là nhà tuyển dụng? <a href="<?= e(url('/register-company')) ?>" class="text-primary hover:underline">Đăng ký tài khoản công ty</a>
      </p>
    </form>
  </div>
</main>
