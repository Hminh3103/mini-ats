<?php
/** @var list<string> $industries */
use Core\View;
?>
<main class="mx-auto grid min-h-screen max-w-5xl items-center gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_1.2fr]">
  <section class="hidden lg:block">
    <a href="<?= e(url('/')) ?>"><img src="<?= e(asset('images/Logo-ATS.png')) ?>" alt="Mini ATS - Về trang chủ" class="h-12 w-auto"></a>
    <p class="mt-8 font-display text-4xl font-semibold leading-tight tracking-tight">Tuyển dụng gọn nhẹ cho doanh nghiệp của bạn.</p>
    <ul class="mt-8 space-y-4 text-sm text-ink-muted-80">
      <li class="flex gap-3"><span class="mt-0.5 text-primary"><?= icon('briefcase', 'h-5 w-5') ?></span>Một tài khoản đại diện công ty, quản lý hồ sơ và thương hiệu tuyển dụng.</li>
      <li class="flex gap-3"><span class="mt-0.5 text-primary"><?= icon('users', 'h-5 w-5') ?></span>Tạo nhiều tài khoản HR trực thuộc, khóa/mở khóa khi cần.</li>
      <li class="flex gap-3"><span class="mt-0.5 text-primary"><?= icon('inbox', 'h-5 w-5') ?></span>HR đăng tin, xét duyệt hồ sơ và lên lịch phỏng vấn trên cùng một nơi.</li>
    </ul>
  </section>

  <div class="w-full rounded-2xl border border-hairline bg-canvas p-6 shadow-sm sm:p-8">
    <div class="lg:hidden"><?= View::partial('partials/auth-logo') ?></div>
    <?= View::partial('partials/flash') ?>
    <h1 class="font-display text-2xl font-semibold tracking-tight">Đăng ký tài khoản công ty</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Tài khoản sẽ hoạt động sau khi được quản trị viên xác minh.</p>

    <form action="<?= e(url('/register-company')) ?>" method="post" class="mt-6 space-y-6">
      <?= csrf_field() ?>
      <fieldset class="space-y-4">
        <legend class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted-48">Thông tin công ty</legend>
        <div>
          <label for="company_name" class="form-label">Tên công ty <span class="text-red-600">*</span></label>
          <input id="company_name" name="company_name" required maxlength="150" autocomplete="organization" value="<?= e(old('company_name')) ?>"
                 class="form-input<?= invalid_class('company_name') ?>"<?= invalid_attrs('company_name') ?>>
          <?= field_error('company_name') ?>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="industry" class="form-label">Lĩnh vực</label>
            <select id="industry" name="industry" class="form-input<?= invalid_class('industry') ?>"<?= invalid_attrs('industry') ?>>
              <option value="">Chọn lĩnh vực</option>
              <?php foreach ($industries as $industry): ?>
                <option <?= old('industry') === $industry ? 'selected' : '' ?>><?= e($industry) ?></option>
              <?php endforeach; ?>
            </select>
            <?= field_error('industry') ?>
          </div>
          <div>
            <label for="company_phone" class="form-label">Điện thoại công ty</label>
            <input id="company_phone" name="company_phone" type="tel" maxlength="30" autocomplete="tel" value="<?= e(old('company_phone')) ?>"
                   class="form-input<?= invalid_class('company_phone') ?>"<?= invalid_attrs('company_phone') ?>>
            <?= field_error('company_phone') ?>
          </div>
        </div>
        <div>
          <label for="address" class="form-label">Địa chỉ</label>
          <input id="address" name="address" maxlength="255" autocomplete="street-address" value="<?= e(old('address')) ?>"
                 class="form-input<?= invalid_class('address') ?>"<?= invalid_attrs('address') ?>>
          <?= field_error('address') ?>
        </div>
      </fieldset>

      <fieldset class="space-y-4">
        <legend class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted-48">Tài khoản quản lý</legend>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="full_name" class="form-label">Người đại diện <span class="text-red-600">*</span></label>
            <input id="full_name" name="full_name" required maxlength="150" autocomplete="name" value="<?= e(old('full_name')) ?>"
                   class="form-input<?= invalid_class('full_name') ?>"<?= invalid_attrs('full_name') ?>>
            <?= field_error('full_name') ?>
          </div>
          <div>
            <label for="email" class="form-label">Email đăng nhập <span class="text-red-600">*</span></label>
            <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" spellcheck="false" value="<?= e(old('email')) ?>"
                   class="form-input<?= invalid_class('email') ?>"<?= invalid_attrs('email') ?>>
            <?= field_error('email') ?>
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="password" class="form-label">Mật khẩu <span class="text-red-600">*</span></label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"
                   class="form-input<?= invalid_class('password') ?>"<?= invalid_attrs('password') ?>>
            <?= field_error('password') ?>
          </div>
          <div>
            <label for="password_confirmation" class="form-label">Nhập lại mật khẩu <span class="text-red-600">*</span></label>
            <input id="password_confirmation" name="password_confirmation" type="password" required maxlength="72" autocomplete="new-password"
                   class="form-input<?= invalid_class('password_confirmation') ?>"<?= invalid_attrs('password_confirmation') ?>>
            <?= field_error('password_confirmation') ?>
          </div>
        </div>
        <p class="form-hint -mt-2">Tối thiểu 8 ký tự, gồm cả chữ và số.</p>
      </fieldset>

      <div>
        <label class="flex items-start gap-2 text-sm text-ink-muted-80">
          <input type="checkbox" name="terms" value="1" required <?= old('terms') === '1' ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 accent-primary">
          Tôi đồng ý với điều khoản sử dụng dành cho nhà tuyển dụng.
        </label>
        <?= field_error('terms') ?>
      </div>

      <button type="submit" class="btn btn-primary h-11 w-full">Đăng ký</button>
      <p class="text-center text-sm text-ink-muted-80">
        Đã có tài khoản? <a href="<?= e(url('/login')) ?>" class="text-primary hover:underline">Đăng nhập</a>
        <span class="mx-1 text-hairline">|</span>
        <a href="<?= e(url('/register')) ?>" class="text-primary hover:underline">Đăng ký ứng viên</a>
      </p>
    </form>
  </div>
</main>
