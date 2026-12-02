<?php use Core\View; ?>
<main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
  <div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <?= View::partial('partials/auth-logo') ?>
    <?= View::partial('partials/flash') ?>

    <h1 class="font-display text-2xl font-semibold tracking-tight">Đăng nhập</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Đăng nhập để ứng tuyển và lưu tin tuyển dụng.</p>

    <form action="<?= e(url('/login')) ?>" method="post" class="mt-6 space-y-5">
      <?= csrf_field() ?>
      <div>
        <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
        <input id="email" name="email" type="email" autocomplete="username" autofocus value="<?= e(old('email')) ?>"
               required maxlength="190" inputmode="email" spellcheck="false" autocapitalize="none"
               class="form-input">
      </div>

      <div>
        <div class="mb-1.5 flex items-center justify-between"><label for="password" class="block text-sm font-medium">Mật khẩu</label><a href="<?= e(url('/forgot-password')) ?>" class="text-xs text-primary hover:underline">Quên mật khẩu?</a></div>
        <div class="relative">
          <input id="password" name="password" type="password" autocomplete="current-password"
                 required maxlength="255" class="form-input pr-12">
          <!-- Ẩn khi không có JS; app.js bỏ thuộc tính hidden -->
          <button type="button" aria-label="Hiện mật khẩu" aria-pressed="false" aria-controls="password"
                  data-password-toggle hidden
                  class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-ink-muted-48 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary-focus">
            <svg data-icon="show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg data-icon="hide" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7c1.8 0 3.4-.5 4.8-1.3M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary h-11 w-full">Đăng nhập</button>

      <p class="text-center text-sm text-ink-muted-80">
        Chưa có tài khoản?
        <a href="<?= e(url('/register')) ?>" class="text-primary hover:underline">Đăng ký</a>
      </p>
      <p class="text-center text-sm text-ink-muted-80">
        Nhà tuyển dụng?
        <a href="<?= e(url('/register-company')) ?>" class="text-primary hover:underline">Đăng ký tài khoản công ty</a>
      </p>
    </form>
  </div>
</main>
