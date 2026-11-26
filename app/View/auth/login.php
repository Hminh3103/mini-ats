<?php
/**
 * Form đăng nhập.
 *
 * @var string                $email  Email đã nhập (giữ lại khi lỗi)
 * @var array<string, string> $errors Lỗi theo field: email, password, form
 */
$hasEmailError = isset($errors['email']);
$hasPasswordError = isset($errors['password']);

$inputClass = 'h-11 w-full rounded-xl border bg-canvas px-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary-focus/30';
$okBorder = 'border-hairline focus:border-primary-focus';
$errorBorder = 'border-red-500 focus:border-red-500';
?>
<div class="w-full max-w-sm rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
  <?= \Core\View::partial("partials/auth-logo") ?>

  <h1 class="font-display text-2xl font-semibold tracking-tight">Đăng nhập</h1>
  <p class="mt-1 text-sm text-ink-muted-48">Đăng nhập để ứng tuyển và lưu tin tuyển dụng.</p>

  <?php if (isset($errors['form'])): ?>
    <div id="form-error" role="alert"
         class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      <?= e($errors['form']) ?>
    </div>
  <?php endif; ?>

  <form action="<?= e(url('/login')) ?>" method="post" class="mt-6 space-y-5"
        <?= isset($errors['form']) ? 'aria-describedby="form-error"' : '' ?>>
    <?= csrf_field() ?>

    <div>
      <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
      <input id="email" name="email" type="email" autocomplete="username"
             required maxlength="190" inputmode="email" spellcheck="false" autocapitalize="none"
             value="<?= e($email) ?>"
             <?= $hasEmailError ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
             <?= $hasEmailError || ($email === '' && !$hasPasswordError) ? 'autofocus' : '' ?>
             class="<?= $inputClass ?> <?= $hasEmailError ? $errorBorder : $okBorder ?>">
      <?php if ($hasEmailError): ?>
        <p id="email-error" class="mt-1.5 text-sm text-red-600"><?= e($errors['email']) ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label for="password" class="mb-1.5 block text-sm font-medium">Mật khẩu</label>
      <div class="relative">
        <input id="password" name="password" type="password" autocomplete="current-password"
               required maxlength="255"
               <?= $hasPasswordError ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>
               <?= !$hasEmailError && ($hasPasswordError || $email !== '') ? 'autofocus' : '' ?>
               class="<?= $inputClass ?> pr-12 <?= $hasPasswordError ? $errorBorder : $okBorder ?>">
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
      <?php if ($hasPasswordError): ?>
        <p id="password-error" class="mt-1.5 text-sm text-red-600"><?= e($errors['password']) ?></p>
      <?php endif; ?>
    </div>

    <button type="submit"
            class="h-11 w-full rounded-xl bg-primary text-sm font-medium text-white transition hover:bg-primary-focus focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus">
      Đăng nhập
    </button>

    <!-- Liên kết sang trang đăng ký -->
    <p class="text-center text-sm text-ink-muted-80">
      Chưa có tài khoản?
      <a href="<?= e(url('/register')) ?>"
         class="text-primary hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus">Đăng ký</a>
    </p>
  </form>
</div>
