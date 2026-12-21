<?php
/**
 * @var array $profile
 * @var array<string, string> $genders
 */
// Sau lỗi validate hiển thị lại dữ liệu vừa nhập, nếu không thì lấy dữ liệu đang lưu.
$value = static fn (string $key): string => (string) (has_errors() ? old($key) : ($profile[$key] ?? ''));
?>
<main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8">
  <h1 class="font-display text-2xl font-semibold tracking-tight">Hồ sơ cá nhân</h1>
  <p class="mb-6 mt-1 text-sm text-ink-muted-48">Thông tin này hiển thị cho nhà tuyển dụng khi bạn ứng tuyển.</p>

  <div class="grid gap-6">
    <form action="<?= e(url('/candidate/profile')) ?>" method="post" class="card space-y-5 p-6">
      <?= csrf_field() ?>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="full_name" class="form-label">Họ và tên <span class="text-red-600">*</span></label>
          <input id="full_name" name="full_name" required maxlength="150" value="<?= e($value('full_name')) ?>" autocomplete="name"
                 class="form-input<?= invalid_class('full_name') ?>"<?= invalid_attrs('full_name') ?>>
          <?= field_error('full_name') ?>
        </div>
        <div>
          <label for="email" class="form-label">Email</label>
          <input id="email" type="email" value="<?= e($profile['email']) ?>" disabled aria-describedby="email-hint" class="form-input">
          <p id="email-hint" class="form-hint">Email đăng nhập không thể thay đổi.</p>
        </div>
        <div>
          <label for="phone" class="form-label">Số điện thoại</label>
          <input id="phone" name="phone" type="tel" maxlength="30" value="<?= e($value('phone')) ?>" autocomplete="tel"
                 class="form-input<?= invalid_class('phone') ?>"<?= invalid_attrs('phone') ?>>
          <?= field_error('phone') ?>
        </div>
        <div>
          <label for="date_of_birth" class="form-label">Ngày sinh</label>
          <input id="date_of_birth" name="date_of_birth" type="date" min="1900-01-01" max="<?= e(date('Y-m-d')) ?>"
                 value="<?= e($value('date_of_birth')) ?>"
                 class="form-input<?= invalid_class('date_of_birth') ?>"<?= invalid_attrs('date_of_birth') ?>>
          <?= field_error('date_of_birth') ?>
        </div>
        <div>
          <label for="gender" class="form-label">Giới tính</label>
          <select id="gender" name="gender" class="form-input<?= invalid_class('gender') ?>"<?= invalid_attrs('gender') ?>>
            <option value="">Không muốn nêu</option>
            <?php foreach ($genders as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $value('gender') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error('gender') ?>
        </div>
        <div>
          <label for="headline" class="form-label">Chức danh mong muốn</label>
          <input id="headline" name="headline" maxlength="150" value="<?= e($value('headline')) ?>"
                 class="form-input<?= invalid_class('headline') ?>"<?= invalid_attrs('headline') ?>>
          <?= field_error('headline') ?>
        </div>
      </div>
      <div>
        <label for="address" class="form-label">Địa chỉ</label>
        <input id="address" name="address" maxlength="255" value="<?= e($value('address')) ?>" autocomplete="street-address"
               class="form-input<?= invalid_class('address') ?>"<?= invalid_attrs('address') ?>>
        <?= field_error('address') ?>
      </div>
      <div>
        <label for="summary" class="form-label">Giới thiệu bản thân</label>
        <textarea id="summary" name="summary" rows="5" maxlength="2000"
                  class="form-textarea<?= invalid_class('summary') ?>"<?= invalid_attrs('summary') ?>><?= e($value('summary')) ?></textarea>
        <?= field_error('summary') ?>
      </div>
      <div class="flex justify-end gap-2 border-t border-divider-soft pt-5">
        <button type="reset" class="btn btn-secondary">Hoàn tác</button>
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
      </div>
    </form>
  </div>
</main>
