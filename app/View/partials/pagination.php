<?php
/**
 * Phân trang (theo cấu trúc <Pagination> của shadcn/ui):
 * nav landmark > ul > li gồm Trước, các số trang, "…" (PaginationEllipsis), Sau.
 * Số trang hiển thị luôn 1-based; các tham số lọc trong URL được giữ nguyên.
 *
 * @var \Core\Paginator      $paginator
 * @var array<string, mixed> $query     Tham số lọc cần giữ (không gồm page)
 */
if ($paginator->totalPages <= 1) {
    return;
}

// Trang 1 không cần ?page=1 để mỗi trang chỉ có một URL.
$pageUrl = static fn (int $page): string => url('/', $page > 1 ? $query + ['page' => $page] : $query);

$base = 'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-focus';
$linkClass = $base . ' text-ink hover:bg-canvas';
$activeClass = $base . ' border border-hairline bg-canvas font-semibold text-primary';
$disabledClass = $base . ' cursor-not-allowed text-body-muted';
?>
<nav aria-label="Phân trang"class="mx-auto mt-8 flex w-full justify-center">
  <ul class="flex flex-wrap items-center gap-1">
    <!-- PaginationPrevious -->
    <li>
      <?php if ($paginator->hasPrevious()): ?>
        <a href="<?= e($pageUrl($paginator->page - 1)) ?>" rel="prev"
           aria-label="Đến trang trước" class="<?= $linkClass ?>">
          <span aria-hidden="true">&lsaquo;</span><span>Trước</span>
        </a>
      <?php else: ?>
        <span aria-disabled="true" class="<?= $disabledClass ?>">
          <span aria-hidden="true">&lsaquo;</span><span>Trước</span>
        </span>
      <?php endif; ?>
    </li>

    <?php foreach ($paginator->pages() as $page): ?>
      <li>
        <?php if ($page === null): ?>
          <!-- PaginationEllipsis: dải trang bị thu gọn -->
          <span class="inline-flex h-9 w-9 items-center justify-center text-ink-muted-48">
            <span aria-hidden="true">&hellip;</span>
            <span class="sr-only">Thêm trang</span>
          </span>
        <?php elseif ($page === $paginator->page): ?>
          <a href="<?= e($pageUrl($page)) ?>" aria-current="page" class="<?= $activeClass ?>"><?= e($page) ?></a>
        <?php else: ?>
          <a href="<?= e($pageUrl($page)) ?>" class="<?= $linkClass ?>"><?= e($page) ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>

    <!-- PaginationNext -->
    <li>
      <?php if ($paginator->hasNext()): ?>
        <a href="<?= e($pageUrl($paginator->page + 1)) ?>" rel="next"
           aria-label="Đến trang sau" class="<?= $linkClass ?>">
          <span>Sau</span><span aria-hidden="true">&rsaquo;</span>
        </a>
      <?php else: ?>
        <span aria-disabled="true" class="<?= $disabledClass ?>">
          <span>Sau</span><span aria-hidden="true">&rsaquo;</span>
        </span>
      <?php endif; ?>
    </li>
  </ul>
</nav>
