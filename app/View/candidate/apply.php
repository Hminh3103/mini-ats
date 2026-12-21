<?php
/**
 * @var array $job
 * @var array $cvs
 */
use App\Service\ApplicationService;

$selectedCv = (int) old('cv_id', '0');
if ($selectedCv === 0) {
    foreach ($cvs as $cv) {
        if ((int) $cv['is_default'] === 1) {
            $selectedCv = (int) $cv['id'];
        }
    }
}
$jobUrl = url('/jobs/' . $job['id']);
$applyPath = '/jobs/' . $job['id'] . '/apply';
?>
<main class="mx-auto w-full max-w-3xl flex-1 px-4 py-8">
  <a href="<?= e($jobUrl) ?>" class="mb-4 inline-flex items-center gap-1 text-sm text-ink-muted-48 hover:text-primary"><?= icon('arrow-left') ?>Quay lại tin tuyển dụng</a>

  <div class="card mb-6 flex items-center gap-4 p-5">
    <?= \Core\View::partial('partials/company-logo', ['class' => 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-divider-soft bg-surface-pearl font-display text-lg font-semibold text-primary', 'name' => $job['company_name'], 'companyId' => $job['company_id'] ?? null, 'logoPath' => $job['company_logo'] ?? null]) ?>
    <div class="min-w-0">
      <p class="text-xs text-ink-muted-48">Bạn đang ứng tuyển vị trí</p>
      <h1 class="truncate font-display text-lg font-semibold"><?= e($job['title']) ?></h1>
      <p class="text-sm text-ink-muted-80"><?= e($job['company_name']) ?><?= $job['deadline'] ? ' · Hạn nộp ' . e(format_date($job['deadline'])) : '' ?></p>
    </div>
  </div>

  <?php if ($cvs === []): ?>
    <div class="card flex flex-col items-center px-6 py-12 text-center">
      <span class="rounded-full bg-canvas-parchment p-4 text-ink-muted-48"><?= icon('file', 'h-6 w-6') ?></span>
      <p class="mt-4 font-semibold">Bạn cần có ít nhất một CV để ứng tuyển</p>
      <p class="mt-1 text-sm text-ink-muted-48">Tải CV lên, sau đó bạn sẽ được đưa về trang này.</p>
      <a href="<?= e(url('/candidate/cvs', ['return' => $applyPath])) ?>" class="btn btn-primary mt-5"><?= icon('upload') ?>Tải CV lên</a>
    </div>
  <?php else: ?>
    <form action="<?= e(url($applyPath)) ?>" method="post" class="card space-y-6 p-6">
      <?= csrf_field() ?>
      <fieldset<?= error('cv_id') ? ' aria-describedby="cv_id-error"' : '' ?>>
        <legend class="form-label">Chọn CV <span class="text-red-600">*</span></legend>
        <p class="form-hint -mt-1 mb-3">Hệ thống lưu bản sao CV tại thời điểm nộp; sửa CV sau này không làm thay đổi hồ sơ đã gửi.</p>
        <div class="space-y-2">
          <?php foreach ($cvs as $cv): ?>
            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-hairline p-4 transition hover:border-primary/40 has-checked:border-primary has-checked:bg-primary/5">
              <input type="radio" name="cv_id" value="<?= (int) $cv['id'] ?>" <?= (int) $cv['id'] === $selectedCv ? 'checked' : '' ?> required class="h-4 w-4 accent-primary">
              <span class="rounded-lg p-2 <?= $cv['mime_type'] === 'application/pdf' ? 'bg-red-50 text-red-600' : 'bg-sky-50 text-sky-600' ?>"><?= icon('file', 'h-5 w-5') ?></span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium"><?= e($cv['title']) ?>
                  <?php if ((int) $cv['is_default'] === 1): ?><span class="badge ml-1 bg-primary/10 text-primary ring-primary/20">Mặc định</span><?php endif; ?>
                </span>
                <span class="block truncate text-xs text-ink-muted-48"><?= e($cv['original_name']) ?> · Cập nhật <?= e(format_date($cv['updated_at'])) ?></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <?= field_error('cv_id') ?>
        <a href="<?= e(url('/candidate/cvs', ['return' => $applyPath])) ?>" class="mt-3 inline-flex items-center gap-1 text-sm text-primary hover:underline"><?= icon('upload') ?>Tải CV mới</a>
      </fieldset>

      <div>
        <label for="cover_letter" class="form-label">Thư giới thiệu</label>
        <textarea id="cover_letter" name="cover_letter" maxlength="<?= ApplicationService::COVER_LETTER_MAX ?>" rows="6"
                  class="form-textarea<?= invalid_class('cover_letter') ?>"<?= invalid_attrs('cover_letter') ?>
                  placeholder="Giới thiệu ngắn về bản thân và lý do bạn phù hợp với vị trí này..."><?= e(old('cover_letter')) ?></textarea>
        <?= field_error('cover_letter') ?>
        <p class="form-hint">Không bắt buộc · Tối đa <?= number_format(ApplicationService::COVER_LETTER_MAX, 0, ',', '.') ?> ký tự.</p>
      </div>

      <div class="flex flex-col-reverse gap-2 border-t border-divider-soft pt-5 sm:flex-row sm:justify-end">
        <a href="<?= e($jobUrl) ?>" class="btn btn-secondary">Hủy</a>
        <button type="submit" class="btn btn-primary" data-submit-once>Gửi hồ sơ ứng tuyển</button>
      </div>
    </form>
  <?php endif; ?>
</main>
