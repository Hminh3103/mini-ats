<?php
/**
 * @var array $items
 * @var array<string, int> $counts
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var string|null $status
 */
use App\Model\Application;
use App\Service\ApplicationService;
use Core\View;

$tabs = ['' => 'Tất cả (' . array_sum($counts) . ')'];
foreach (Application::STATUS_LABELS as $value => $label) {
    $tabs[$value] = $label . (isset($counts[$value]) ? ' (' . $counts[$value] . ')' : '');
}
$currentPath = '/candidate/applications' . ($status ? '?status=' . $status : '') . ($page > 1 ? ($status ? '&' : '?') . 'page=' . $page : '');
?>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <h1 class="font-display text-2xl font-semibold tracking-tight">Hồ sơ ứng tuyển</h1>
  <p class="mb-6 mt-1 text-sm text-ink-muted-48">Theo dõi trạng thái các vị trí bạn đã ứng tuyển.</p>

  <nav aria-label="Lọc theo trạng thái" class="mb-4 overflow-x-auto">
    <ul class="flex gap-2 text-sm">
      <?php foreach ($tabs as $value => $label): $active = ($status ?? '') === $value; ?>
        <li>
          <a href="<?= e(url('/candidate/applications', ['status' => $value])) ?>" <?= $active ? 'aria-current="page"' : '' ?>
             class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= $active ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>"><?= e($label) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <?php if ($items === []): ?>
    <div class="card flex flex-col items-center px-6 py-14 text-center">
      <span class="rounded-full bg-canvas-parchment p-4 text-ink-muted-48"><?= icon('inbox', 'h-6 w-6') ?></span>
      <p class="mt-4 font-semibold"><?= $status ? 'Không có hồ sơ ở trạng thái này' : 'Bạn chưa ứng tuyển vị trí nào' ?></p>
      <a href="<?= e(url('/')) ?>" class="btn btn-primary mt-5"><?= icon('search') ?>Tìm việc làm</a>
    </div>
  <?php else: ?>
    <div class="card overflow-x-auto">
      <table class="data-table min-w-[720px]">
        <thead><tr><th scope="col">Vị trí</th><th scope="col">Ngày nộp</th><th scope="col">CV đã dùng</th><th scope="col">Trạng thái</th><th scope="col" class="text-right">Thao tác</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): $detailUrl = url('/candidate/applications/' . $item['id']); ?>
            <tr>
              <td><a href="<?= e($detailUrl) ?>" class="font-medium hover:text-primary"><?= e($item['job_title']) ?></a><p class="text-xs text-ink-muted-48"><?= e($item['company_name']) ?></p></td>
              <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_date($item['created_at'])) ?></td>
              <td class="text-ink-muted-80"><?= e($item['cv_title']) ?></td>
              <td><?= View::partial('partials/status-badge', ['status' => $item['status']]) ?></td>
              <td class="text-right">
                <div class="flex justify-end gap-1">
                  <a href="<?= e($detailUrl) ?>" class="btn btn-ghost btn-sm">Chi tiết</a>
                  <?php if (ApplicationService::canWithdraw($item['status'])): ?>
                    <button type="button" data-dialog-open="withdraw-<?= (int) $item['id'] ?>" class="btn btn-ghost-danger btn-sm">Rút hồ sơ</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?= View::partial('partials/pagination', [
        'page' => $page,
        'pages' => $pages,
        'path' => '/candidate/applications',
        'query' => ['status' => $status],
    ]) ?>
  <?php endif; ?>
</main>

<?php foreach ($items as $item): if (!ApplicationService::canWithdraw($item['status'])) { continue; } ?>
  <?= View::partial('partials/withdraw-dialog', ['application' => $item, 'jobTitle' => $item['job_title'], 'returnTo' => $currentPath]) ?>
<?php endforeach; ?>
