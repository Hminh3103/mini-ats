<?php
/**
 * Nút lưu/bỏ lưu tin. Không có JS vẫn hoạt động bằng form POST;
 * có JS thì app.js gửi bằng fetch và chỉ đổi trạng thái nút.
 *
 * @var array $job
 * @var bool $saved
 * @var string $variant 'icon' (thẻ trong danh sách) hoặc 'button' (trang chi tiết)
 */
$variant ??= 'icon';
$label = $saved ? 'Bỏ lưu tin ' . $job['title'] : 'Lưu tin ' . $job['title'];
$path = 'M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z';
$isCandidate = \Core\Auth::hasRole('candidate');
$isGuest = !\Core\Auth::check();
?>
<?php if ($isGuest): ?>
  <a href="<?= e(url('/login', ['next' => current_path() . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '')])) ?>" aria-label="Đăng nhập để lưu tin <?= e($job['title']) ?>"
     class="<?= $variant === 'icon'
         ? 'shrink-0 rounded-full p-2 text-ink-muted-48 transition hover:bg-canvas-parchment hover:text-primary'
         : 'btn btn-secondary h-11' ?>">
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $path ?>"/></svg>
    <?php if ($variant !== 'icon'): ?>Lưu tin<?php endif; ?>
  </a>
<?php elseif ($isCandidate): ?>
  <form action="<?= e(url('/jobs/' . $job['id'] . '/save')) ?>" method="post" class="js-save-form shrink-0">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $saved ? 'unsave' : 'save' ?>">
    <button type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>" aria-label="<?= e($label) ?>"
            data-label-save="<?= e('Lưu tin ' . $job['title']) ?>" data-label-unsave="<?= e('Bỏ lưu tin ' . $job['title']) ?>"
            class="<?= $variant === 'icon'
                ? 'rounded-full p-2 text-ink-muted-48 transition hover:bg-canvas-parchment hover:text-primary aria-pressed:text-primary'
                : 'btn btn-secondary h-11 aria-pressed:text-primary' ?>">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="<?= $saved ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $path ?>"/></svg>
      <?php if ($variant !== 'icon'): ?><span data-save-text><?= $saved ? 'Đã lưu' : 'Lưu tin' ?></span><?php endif; ?>
    </button>
  </form>
<?php endif; ?>
