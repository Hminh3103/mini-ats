<?php
/**
 * Hộp thoại xác nhận rút hồ sơ.
 *
 * @var array $application cần 'id', 'status'
 * @var string $jobTitle
 * @var string $returnTo trang quay về sau khi rút
 */
use App\Service\ApplicationService;

$id = (int) $application['id'];
?>
<dialog id="withdraw-<?= $id ?>" class="modal" aria-labelledby="withdraw-<?= $id ?>-title">
  <form action="<?= e(url('/candidate/applications/' . $id . '/withdraw')) ?>" method="post" class="p-6">
    <?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e($returnTo) ?>">
    <h2 id="withdraw-<?= $id ?>-title" class="font-display text-lg font-semibold">Rút hồ sơ ứng tuyển?</h2>
    <p class="mt-1 text-sm font-medium"><?= e($jobTitle) ?></p>
    <p class="mt-2 text-sm text-ink-muted-80">
      Nhà tuyển dụng sẽ được thông báo và bạn không thể ứng tuyển lại vị trí này.
      <?php if ($application['status'] === 'interview'): ?>Lịch phỏng vấn đã hẹn sẽ bị hủy.<?php endif; ?>
    </p>
    <label for="withdraw-note-<?= $id ?>" class="form-label mt-4">Lý do (không bắt buộc)</label>
    <textarea id="withdraw-note-<?= $id ?>" name="note" maxlength="<?= ApplicationService::NOTE_MAX ?>" class="form-textarea min-h-20"></textarea>
    <div class="mt-6 flex justify-end gap-2">
      <button type="button" data-dialog-close class="btn btn-secondary">Hủy bỏ</button>
      <button type="submit" class="btn btn-danger">Rút hồ sơ</button>
    </div>
  </form>
</dialog>
