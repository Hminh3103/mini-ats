<?php
/**
 * @var int $page
 * @var int $pages
 * @var string $path
 * @var array $query tham số giữ nguyên khi chuyển trang (bộ lọc...)
 */
if ($pages <= 1) {
    return;
}
$linkClass = 'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus';
$pageUrl = static fn (int $p): string => url($path, $query + ['page' => $p > 1 ? $p : null]);

// Hiển thị trang đầu, cuối và 1 trang hai bên trang hiện tại; khoảng trống thay bằng "…".
$visible = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], static fn ($p) => $p >= 1 && $p <= $pages));
sort($visible);
?>
<nav aria-label="Phân trang" class="mx-auto mt-8 flex w-full justify-center">
  <ul class="flex flex-wrap items-center gap-1">
    <li>
      <?php if ($page > 1): ?>
        <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev" class="<?= $linkClass ?> text-ink hover:bg-canvas"><span aria-hidden="true">&lsaquo;</span><span>Trước</span></a>
      <?php else: ?>
        <span aria-disabled="true" class="<?= $linkClass ?> cursor-not-allowed text-body-muted"><span aria-hidden="true">&lsaquo;</span><span>Trước</span></span>
      <?php endif; ?>
    </li>
    <?php $previous = 0; foreach ($visible as $p): ?>
      <?php if ($p - $previous > 1): ?>
        <li><span class="inline-flex h-9 min-w-9 items-center justify-center text-ink-muted-48" aria-hidden="true">&hellip;</span></li>
      <?php endif; ?>
      <li>
        <?php if ($p === $page): ?>
          <a href="<?= e($pageUrl($p)) ?>" aria-current="page" class="<?= $linkClass ?> border border-hairline bg-canvas font-semibold text-primary"><?= $p ?></a>
        <?php else: ?>
          <a href="<?= e($pageUrl($p)) ?>" class="<?= $linkClass ?> text-ink hover:bg-canvas"><?= $p ?></a>
        <?php endif; ?>
      </li>
    <?php $previous = $p; endforeach; ?>
    <li>
      <?php if ($page < $pages): ?>
        <a href="<?= e($pageUrl($page + 1)) ?>" rel="next" class="<?= $linkClass ?> text-ink hover:bg-canvas"><span>Sau</span><span aria-hidden="true">&rsaquo;</span></a>
      <?php else: ?>
        <span aria-disabled="true" class="<?= $linkClass ?> cursor-not-allowed text-body-muted"><span>Sau</span><span aria-hidden="true">&rsaquo;</span></span>
      <?php endif; ?>
    </li>
  </ul>
</nav>
