<?php
/**
 * @var array $company
 * @var list<string> $industries
 * @var list<string> $sizes
 * @var int $logoMaxBytes
 */
$value = static fn (string $key): string => (string) old($key, $company[$key] ?? '');
$logoUrl = company_logo_url($company['id'], $company['logo_path']);
$statusBadges = [
    'active' => ['Hoạt động', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
    'pending' => ['Chờ xác minh', 'bg-amber-50 text-amber-700 ring-amber-200'],
    'suspended' => ['Tạm ngừng', 'bg-red-50 text-red-700 ring-red-200'],
];
[$statusLabel, $statusClass] = $statusBadges[$company['status']] ?? [$company['status'], 'bg-canvas-parchment text-ink-muted-80 ring-hairline'];
$logoHint = 'PNG, JPG, WEBP · tối đa ' . format_bytes($logoMaxBytes);
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div class="min-w-0">
    <h1 class="font-display text-2xl font-semibold tracking-tight">Hồ sơ công ty</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Thông tin hiển thị trên trang công ty và các tin tuyển dụng.</p>
  </div>
  <?php // Trang công khai chỉ mở được khi công ty đã được duyệt, các trạng thái khác sẽ ra 404. ?>
  <?php if ($company['status'] === 'active'): ?>
    <a href="<?= e(url('/companies/' . $company['id'])) ?>" target="_blank" class="btn btn-secondary"><?= icon('eye') ?>Xem trang công khai</a>
  <?php endif; ?>
</div>

<form action="<?= e(url('/company/profile')) ?>" method="post" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[280px_1fr]">
  <?= csrf_field() ?>
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $logoMaxBytes ?>">

  <section class="card h-fit p-6 text-center">
    <h2 class="mb-4 text-left font-semibold">Logo công ty</h2>
    <div class="mx-auto flex h-28 w-28 items-center justify-center overflow-hidden rounded-2xl border border-dashed bg-surface-pearl font-display text-4xl font-semibold text-primary <?= error('logo') ? 'border-red-400' : 'border-hairline' ?>">
      <img id="logo-preview" src="<?= e($logoUrl ?? '') ?>" alt="Logo hiện tại của công ty" class="h-full w-full bg-white object-contain p-1" <?= $logoUrl === null ? 'hidden' : '' ?>>
      <span id="logo-initial" <?= $logoUrl !== null ? 'hidden' : '' ?>><?= e(initial($company['name'])) ?></span>
    </div>
    <label for="logo" class="btn btn-secondary mt-4 cursor-pointer"><?= icon('upload') ?><?= $logoUrl === null ? 'Chọn ảnh' : 'Đổi ảnh' ?></label>
    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" data-file-input="logo-name" data-max-bytes="<?= (int) $logoMaxBytes ?>"
           data-image-preview="logo-preview" class="sr-only"<?= invalid_attrs('logo') ?>>
    <p id="logo-name" data-empty="<?= e($logoHint) ?>" class="form-hint"><?= e($logoHint) ?></p>
    <?= field_error('logo') ?>
    <?php if ($logoUrl !== null): ?>
      <label class="mt-3 inline-flex items-center gap-2 text-sm text-ink-muted-80">
        <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4 accent-primary"> Xóa logo hiện tại
      </label>
    <?php endif; ?>
    <div class="mt-6 border-t border-divider-soft pt-4 text-left text-sm">
      <p class="text-xs text-ink-muted-48">Trạng thái</p>
      <p class="mt-1"><span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></p>
      <?php if (!empty($company['approved_at'])): ?>
        <p class="mt-3 text-xs text-ink-muted-48">Xác minh ngày <?= e(format_date($company['approved_at'])) ?></p>
      <?php endif; ?>
    </div>
  </section>

  <section class="card space-y-5 p-6">
    <div>
      <label for="name" class="form-label">Tên công ty <span class="text-red-600">*</span></label>
      <input id="name" name="name" required maxlength="150" value="<?= e($value('name')) ?>" class="form-input<?= invalid_class('name') ?>"<?= invalid_attrs('name') ?>>
      <?= field_error('name') ?>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="industry" class="form-label">Lĩnh vực</label>
        <select id="industry" name="industry" class="form-input<?= invalid_class('industry') ?>"<?= invalid_attrs('industry') ?>>
          <option value="">-- Chọn lĩnh vực --</option>
          <?php foreach ($industries as $industry): ?>
            <option <?= $value('industry') === $industry ? 'selected' : '' ?>><?= e($industry) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('industry') ?>
      </div>
      <div>
        <label for="company_size" class="form-label">Quy mô</label>
        <select id="company_size" name="company_size" class="form-input<?= invalid_class('company_size') ?>"<?= invalid_attrs('company_size') ?>>
          <option value="">-- Chọn quy mô --</option>
          <?php foreach ($sizes as $size): ?>
            <option <?= $value('company_size') === $size ? 'selected' : '' ?>><?= e($size) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error('company_size') ?>
      </div>
      <div>
        <label for="c_email" class="form-label">Email liên hệ</label>
        <input id="c_email" name="email" type="email" maxlength="190" value="<?= e($value('email')) ?>" class="form-input<?= invalid_class('email') ?>"<?= invalid_attrs('email') ?>>
        <?= field_error('email') ?>
      </div>
      <div>
        <label for="c_phone" class="form-label">Điện thoại</label>
        <input id="c_phone" name="phone" type="tel" maxlength="30" value="<?= e($value('phone')) ?>" class="form-input<?= invalid_class('phone') ?>"<?= invalid_attrs('phone') ?>>
        <?= field_error('phone') ?>
      </div>
      <div class="sm:col-span-2">
        <label for="website" class="form-label">Website</label>
        <input id="website" name="website" type="url" maxlength="255" value="<?= e($value('website')) ?>" placeholder="https://" class="form-input<?= invalid_class('website') ?>"<?= invalid_attrs('website') ?>>
        <?= field_error('website') ?>
      </div>
    </div>
    <div>
      <label for="c_address" class="form-label">Địa chỉ</label>
      <input id="c_address" name="address" maxlength="255" value="<?= e($value('address')) ?>" class="form-input<?= invalid_class('address') ?>"<?= invalid_attrs('address') ?>>
      <?= field_error('address') ?>
    </div>
    <div>
      <label for="description" class="form-label">Giới thiệu công ty</label>
      <textarea id="description" name="description" rows="6" maxlength="5000" class="form-textarea<?= invalid_class('description') ?>"<?= invalid_attrs('description') ?>><?= e($value('description')) ?></textarea>
      <?= field_error('description') ?>
    </div>
    <div class="flex justify-end gap-2 border-t border-divider-soft pt-5">
      <a href="<?= e(url('/company/profile')) ?>" class="btn btn-secondary">Hoàn tác</a>
      <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
    </div>
  </section>
</form>
