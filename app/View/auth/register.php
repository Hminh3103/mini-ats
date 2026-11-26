<?php
/**
 * Form đăng ký tài khoản ứng viên.
 *
 * @var array{full_name: string, email: string, terms: bool} $old    Giá trị cũ (không có mật khẩu)
 * @var array<string, string>                                $errors Lỗi theo field + 'form'
 */
$fieldClass = 'h-11 w-full rounded-field border bg-canvas px-3.5 text-[17px] text-ink placeholder:text-ink-muted-48 focus:outline-none';
$okBorder = 'border-hairline focus:border-primary-focus';
$errorBorder = 'border-red-600 focus:border-red-600';

/** Thuộc tính aria + class viền cho một field. */
$field = static function (string $name, ?string $hintId = null) use ($errors, $okBorder, $errorBorder): array {
    $describedBy = array_filter([$hintId, isset($errors[$name]) ? "{$name}-error" : null]);

    return [
        'attrs'  => (isset($errors[$name]) ? 'aria-invalid="true" ' : '')
                  . ($describedBy !== [] ? 'aria-describedby="' . e(implode(' ', $describedBy)) . '"' : ''),
        'border' => isset($errors[$name]) ? $errorBorder : $okBorder,
    ];
};

$firstError = array_key_first(array_diff_key($errors, ['form' => true]));
$autofocus = static fn (string $name): string => $name === ($firstError ?? 'full_name') ? 'autofocus' : '';

$errorText = static fn (string $name): string => isset($errors[$name])
    ? '<p id="' . e($name) . '-error" class="mt-1.5 text-sm text-red-600">' . e($errors[$name]) . '</p>'
    : '';

$fullName = $field('full_name');
$email = $field('email');
$password = $field('password', 'password-hint');
$confirmation = $field('password_confirmation');
$terms = $field('terms');
?>
<div class="w-full max-w-[480px] rounded-card border border-hairline bg-canvas px-8 py-9 text-ink">
  <?= \Core\View::partial("partials/auth-logo") ?>

  <h1 class="sr-only">Đăng ký tài khoản</h1>

  <?php if (isset($errors['form'])): ?>
    <div role="alert" class="mb-5 rounded-field border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      <?= e($errors['form']) ?>
    </div>
  <?php endif; ?>

  <form action="<?= e(url('/register')) ?>" method="post" class="space-y-5">
    <?= csrf_field() ?>

    <!-- 1. Họ và tên -->
    <div>
      <label for="full_name" class="mb-1.5 block text-sm font-semibold">Họ và tên</label>
      <input id="full_name" name="full_name" type="text" autocomplete="name"
             required maxlength="150" placeholder="Nguyễn Văn A"
             value="<?= e($old['full_name']) ?>" <?= $fullName['attrs'] ?> <?= $autofocus('full_name') ?>
             class="<?= $fieldClass ?> <?= $fullName['border'] ?>">
      <?= $errorText('full_name') ?>
    </div>

    <!-- 2. Địa chỉ Email -->
    <div>
      <label for="email" class="mb-1.5 block text-sm font-semibold">Địa chỉ Email</label>
      <input id="email" name="email" type="email" autocomplete="email"
             required maxlength="190" placeholder="ten@example.com"
             inputmode="email" spellcheck="false" autocapitalize="none"
             value="<?= e($old['email']) ?>" <?= $email['attrs'] ?> <?= $autofocus('email') ?>
             class="<?= $fieldClass ?> <?= $email['border'] ?>">
      <?= $errorText('email') ?>
    </div>

    <!-- 3. Mật khẩu + thanh đo độ mạnh -->
    <div>
      <label for="password" class="mb-1.5 block text-sm font-semibold">Mật khẩu</label>
      <div class="relative">
        <input id="password" name="password" type="password" autocomplete="new-password"
               required minlength="8" maxlength="72" data-password-strength="password-strength"
               <?= $password['attrs'] ?> <?= $autofocus('password') ?>
               class="<?= $fieldClass ?> pr-16 <?= $password['border'] ?>">
        <button type="button" hidden aria-controls="password"
                data-password-toggle data-show-text="Hiện" data-hide-text="Ẩn"
                data-show-label="Hiện mật khẩu" data-hide-label="Ẩn mật khẩu"
                aria-label="Hiện mật khẩu"
                class="absolute inset-y-0 right-0 rounded-r-field px-3.5 text-sm text-primary focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-primary-focus">
          Hiện
        </button>
      </div>

      <!-- 4 vạch độ mạnh: app.js tô màu theo mật khẩu đang nhập -->
      <div id="password-strength" class="mt-2.5" hidden>
        <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
          <span data-bar class="h-1 rounded-full bg-hairline"></span>
          <span data-bar class="h-1 rounded-full bg-hairline"></span>
          <span data-bar class="h-1 rounded-full bg-hairline"></span>
          <span data-bar class="h-1 rounded-full bg-hairline"></span>
        </div>
        <p data-label class="mt-1.5 text-xs text-ink-muted-48" aria-live="polite"></p>
      </div>
      <p id="password-hint" class="mt-1.5 text-xs text-ink-muted-48">
        Tối thiểu 8 ký tự, gồm cả chữ và số. Nên thêm chữ hoa và ký hiệu.
      </p>
      <?= $errorText('password') ?>
    </div>

    <!-- 4. Xác nhận mật khẩu -->
    <div>
      <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Xác nhận mật khẩu</label>
      <div class="relative">
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
               required maxlength="72"
               <?= $confirmation['attrs'] ?> <?= $autofocus('password_confirmation') ?>
               class="<?= $fieldClass ?> pr-16 <?= $confirmation['border'] ?>">
        <button type="button" hidden aria-controls="password_confirmation"
                data-password-toggle data-show-text="Hiện" data-hide-text="Ẩn"
                data-show-label="Hiện mật khẩu xác nhận" data-hide-label="Ẩn mật khẩu xác nhận"
                aria-label="Hiện mật khẩu xác nhận"
                class="absolute inset-y-0 right-0 rounded-r-field px-3.5 text-sm text-primary focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-primary-focus">
          Hiện
        </button>
      </div>
      <?= $errorText('password_confirmation') ?>
    </div>

    <!-- 5. Đồng ý điều khoản -->
    <div>
      <div class="flex items-start gap-3">
        <input id="terms" name="terms" type="checkbox" value="1" required
               <?= $old['terms'] ? 'checked' : '' ?> <?= $terms['attrs'] ?> <?= $autofocus('terms') ?>
               class="mt-0.5 size-[18px] shrink-0 accent-primary">
        <label for="terms" class="text-sm leading-relaxed">
          Tôi đồng ý với
          <a href="#" class="text-primary hover:underline">Điều khoản dịch vụ</a>
          và
          <a href="#" class="text-primary hover:underline">Chính sách quyền riêng tư</a>.
        </label>
      </div>
      <?= $errorText('terms') ?>
    </div>

    <!-- 6. Nút tạo tài khoản -->
    <button type="submit"
            class="h-11 w-full rounded-full bg-primary text-[17px] text-white transition-transform duration-150 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus">
      Tạo tài khoản
    </button>

    <!-- 7. Liên kết đăng nhập -->
    <p class="text-center text-sm text-ink-muted-80">
      Đã có tài khoản?
      <a href="<?= e(url('/login')) ?>" class="text-primary hover:underline">Đăng nhập</a>
    </p>
  </form>
</div>
