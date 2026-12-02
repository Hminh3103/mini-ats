<?php
/**
 * @var array $cvs
 * @var int $maxCount
 * @var int $maxBytes
 * @var string $returnTo
 */
$accept = '.pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document';
$fileIconClass = static fn (string $mime): string => $mime === 'application/pdf' ? 'bg-red-50 text-red-600' : 'bg-sky-50 text-sky-600';
$openForm = (string) old('_form');
$isFull = count($cvs) >= $maxCount;
$fileHint = 'Chọn tệp PDF, DOC, DOCX (tối đa ' . format_bytes($maxBytes) . ')';
?>
<main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8">
  <div class="mb-6">
    <h1 class="font-display text-2xl font-semibold tracking-tight">Quản lý CV</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Lưu tối đa <?= (int) $maxCount ?> CV. CV mặc định được chọn sẵn khi ứng tuyển.</p>
  </div>

  <?php if ($returnTo !== ''): ?>
    <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
      <p>Tải CV lên xong, bạn sẽ được đưa về trang ứng tuyển.</p>
      <a href="<?= e(url($returnTo)) ?>" class="shrink-0 font-medium hover:underline">Quay lại ứng tuyển</a>
    </div>
  <?php endif; ?>

  <form action="<?= e(url('/candidate/cvs')) ?>" method="post" enctype="multipart/form-data" class="card mb-6 p-6">
    <?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e($returnTo) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $maxBytes ?>">
    <h2 class="mb-4 font-semibold">Tải CV mới</h2>
    <?php if ($isFull): ?>
      <p class="text-sm text-ink-muted-80">Bạn đã lưu đủ <?= (int) $maxCount ?> CV. Hãy xóa bớt CV cũ để tải CV mới.</p>
    <?php else: ?>
      <?php $uploadErrors = $openForm === 'upload'; ?>
      <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_1.4fr_auto] md:items-start">
        <div>
          <label for="cv_title" class="form-label">Tên CV <span class="text-red-600">*</span></label>
          <input id="cv_title" name="title" required maxlength="150" placeholder="VD: CV Backend PHP" value="<?= $uploadErrors ? e(old('title')) : '' ?>"
                 class="form-input<?= $uploadErrors ? invalid_class('title') : '' ?>"<?= $uploadErrors ? invalid_attrs('title') : '' ?>>
          <?= $uploadErrors ? field_error('title') : '' ?>
        </div>
        <div>
          <span class="form-label">Tệp CV <span class="text-red-600">*</span></span>
          <label for="cv_file" class="flex h-11 cursor-pointer items-center gap-3 rounded-xl border border-dashed bg-surface-pearl px-3 text-sm hover:border-primary focus-within:ring-2 focus-within:ring-primary-focus/30 <?= $uploadErrors && error('cv_file') ? 'border-red-400' : 'border-hairline' ?>">
            <span class="text-primary"><?= icon('upload') ?></span>
            <span id="cv_file_name" data-empty="<?= e($fileHint) ?>" class="truncate text-ink-muted-48"><?= e($fileHint) ?></span>
          </label>
          <input id="cv_file" name="cv_file" type="file" required accept="<?= e($accept) ?>" data-file-input="cv_file_name" data-max-bytes="<?= (int) $maxBytes ?>"
                 class="sr-only"<?= $uploadErrors ? invalid_attrs('cv_file') : '' ?>>
          <?= $uploadErrors ? field_error('cv_file') : '' ?>
        </div>
        <button type="submit" class="btn btn-primary h-11 md:mt-[26px]"><?= icon('upload') ?>Tải lên</button>
      </div>
      <label class="mt-4 flex items-center gap-2 text-sm text-ink-muted-80">
        <input type="checkbox" name="is_default" value="1" class="h-4 w-4 accent-primary" <?= $uploadErrors && old('is_default') === '1' ? 'checked' : '' ?>> Đặt làm CV mặc định
      </label>
    <?php endif; ?>
  </form>

  <?php if ($cvs === []): ?>
    <div class="card flex flex-col items-center px-6 py-14 text-center">
      <span class="rounded-full bg-canvas-parchment p-4 text-ink-muted-48"><?= icon('file', 'h-6 w-6') ?></span>
      <p class="mt-4 font-semibold">Bạn chưa có CV nào</p>
      <p class="mt-1 text-sm text-ink-muted-48">Tải CV lên để bắt đầu ứng tuyển.</p>
    </div>
  <?php else: ?>
    <ul class="space-y-3">
      <?php foreach ($cvs as $cv): $id = (int) $cv['id']; ?>
        <li class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <span class="w-fit rounded-xl p-3 <?= $fileIconClass($cv['mime_type']) ?>"><?= icon('file', 'h-6 w-6') ?></span>
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2 font-semibold">
              <?= e($cv['title']) ?>
              <?php if ((int) $cv['is_default'] === 1): ?><span class="badge bg-primary/10 text-primary ring-primary/20">Mặc định</span><?php endif; ?>
            </p>
            <p class="mt-0.5 truncate text-xs text-ink-muted-48">
              <?= e($cv['original_name']) ?> · <?= e(format_bytes((int) $cv['file_size'])) ?>
              · Cập nhật <?= e(format_date($cv['updated_at'])) ?> · Đã dùng cho <?= (int) $cv['usage_count'] ?> hồ sơ
            </p>
          </div>
          <div class="flex flex-wrap gap-1">
            <a href="<?= e(url('/candidate/cvs/' . $id . '/download')) ?>" class="btn btn-ghost btn-sm" aria-label="Tải xuống <?= e($cv['title']) ?>"><?= icon('download') ?>Tải xuống</a>
            <button type="button" data-dialog-open="edit-cv-<?= $id ?>" class="btn btn-ghost btn-sm" aria-label="Sửa <?= e($cv['title']) ?>"><?= icon('edit') ?>Sửa</button>
            <?php if ((int) $cv['is_default'] !== 1): ?>
              <form action="<?= e(url('/candidate/cvs/' . $id . '/default')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-sm">Đặt mặc định</button>
              </form>
            <?php endif; ?>
            <button type="button" data-dialog-open="delete-cv-<?= $id ?>" class="btn btn-ghost-danger btn-sm" aria-label="Xóa <?= e($cv['title']) ?>"><?= icon('trash') ?>Xóa</button>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>

<?php foreach ($cvs as $cv): $id = (int) $cv['id']; $editing = $openForm === 'edit-' . $id; ?>
  <dialog id="edit-cv-<?= $id ?>" class="modal" aria-labelledby="edit-cv-<?= $id ?>-title" <?= $editing ? 'data-open-on-load' : '' ?>>
    <form action="<?= e(url('/candidate/cvs/' . $id . '/update')) ?>" method="post" enctype="multipart/form-data" class="space-y-4 p-6">
      <?= csrf_field() ?>
      <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $maxBytes ?>">
      <h2 id="edit-cv-<?= $id ?>-title" class="font-display text-lg font-semibold">Cập nhật CV</h2>
      <div>
        <label for="edit-title-<?= $id ?>" class="form-label">Tên CV</label>
        <input id="edit-title-<?= $id ?>" name="title" required maxlength="150" value="<?= e($editing ? old('title', $cv['title']) : $cv['title']) ?>"
               class="form-input<?= $editing ? invalid_class('title') : '' ?>">
        <?= $editing ? field_error('title') : '' ?>
      </div>
      <div>
        <span class="form-label">Thay tệp CV (không bắt buộc)</span>
        <label for="edit-file-<?= $id ?>" class="flex h-11 cursor-pointer items-center gap-3 rounded-xl border border-dashed border-hairline bg-surface-pearl px-3 text-sm hover:border-primary focus-within:ring-2 focus-within:ring-primary-focus/30">
          <span class="text-primary"><?= icon('upload') ?></span>
          <span id="edit-file-name-<?= $id ?>" data-empty="Giữ tệp hiện tại: <?= e($cv['original_name']) ?>" class="truncate text-ink-muted-48">Giữ tệp hiện tại: <?= e($cv['original_name']) ?></span>
        </label>
        <input id="edit-file-<?= $id ?>" name="cv_file" type="file" accept="<?= e($accept) ?>" data-file-input="edit-file-name-<?= $id ?>" data-max-bytes="<?= (int) $maxBytes ?>" class="sr-only">
        <?= $editing ? field_error('cv_file') : '' ?>
        <p class="form-hint">Hồ sơ đã nộp trước đó vẫn giữ bản CV tại thời điểm ứng tuyển.</p>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-dialog-close class="btn btn-secondary">Hủy bỏ</button>
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
      </div>
    </form>
  </dialog>

  <dialog id="delete-cv-<?= $id ?>" class="modal" aria-labelledby="delete-cv-<?= $id ?>-title">
    <form action="<?= e(url('/candidate/cvs/' . $id . '/delete')) ?>" method="post" class="p-6">
      <?= csrf_field() ?>
      <h2 id="delete-cv-<?= $id ?>-title" class="font-display text-lg font-semibold">Xóa CV “<?= e($cv['title']) ?>”?</h2>
      <p class="mt-2 text-sm text-ink-muted-80">CV sẽ bị xóa khỏi danh sách. Các hồ sơ đã nộp trước đó vẫn giữ bản sao CV tại thời điểm ứng tuyển.</p>
      <?php if ((int) $cv['is_default'] === 1 && count($cvs) > 1): ?>
        <p class="mt-2 text-sm text-ink-muted-80">Đây là CV mặc định; CV mới nhất còn lại sẽ trở thành mặc định.</p>
      <?php endif; ?>
      <div class="mt-6 flex justify-end gap-2">
        <button type="button" data-dialog-close class="btn btn-secondary">Hủy bỏ</button>
        <button type="submit" class="btn btn-danger">Xóa CV</button>
      </div>
    </form>
  </dialog>
<?php endforeach; ?>
