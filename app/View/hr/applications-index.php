<?php
use App\Model\Application;
use Core\View;

$tabClass = static fn (bool $active): string => 'block whitespace-nowrap rounded-full border px-3 py-1.5 '
    . ($active ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40');
$filters = ['status' => $status, 'job' => $jobId ?: null, 'q' => $q];
?>
<div class="mx-auto w-full max-w-6xl space-y-5">
    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Hồ sơ ứng tuyển</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Tìm kiếm và xét duyệt hồ sơ ứng viên đã nộp vào công ty.</p>
    </div>

    <form class="flex flex-wrap gap-2" method="get" action="<?= e(url('/hr/applications')) ?>">
        <label for="q" class="sr-only">Tìm ứng viên</label>
        <div class="w-full max-w-sm">
            <input id="q" class="form-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Tên hoặc email ứng viên">
        </div>
        <?php if ($jobId): ?><input type="hidden" name="job" value="<?= (int) $jobId ?>"><?php endif ?>
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif ?>
        <button type="submit" class="btn btn-secondary h-11">Tìm</button>
        <?php if ($jobId || $q !== ''): ?><a class="btn btn-ghost h-11" href="<?= e(url('/hr/applications')) ?>">Bỏ lọc</a><?php endif ?>
    </form>

    <nav aria-label="Lọc theo trạng thái" class="overflow-x-auto">
        <ul class="flex gap-2 text-sm">
            <li>
                <a href="<?= e(url('/hr/applications')) ?>" <?= $status === null ? 'aria-current="page"' : '' ?>
                   class="<?= $tabClass($status === null) ?>">Tất cả (<?= array_sum($counts) ?>)</a>
            </li>
            <?php foreach (Application::STATUS_LABELS as $key => $label): $active = $status === $key; ?>
                <li>
                    <a href="<?= e(url('/hr/applications', ['status' => $key] + $filters)) ?>" <?= $active ? 'aria-current="page"' : '' ?>
                       class="<?= $tabClass($active) ?>"><?= e($label) ?> (<?= $counts[$key] ?? 0 ?>)</a>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[780px]">
            <thead>
                <tr>
                    <th scope="col">Ứng viên</th>
                    <th scope="col">Vị trí</th>
                    <th scope="col">Ngày nộp</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="5" class="py-8 text-center text-sm text-ink-muted-48">Chưa có hồ sơ nào.</td></tr>
                <?php endif ?>
                <?php foreach ($items as $item): $showUrl = url('/hr/applications/' . $item['id']); ?>
                    <tr>
                        <td>
                            <a class="font-medium hover:underline" href="<?= e($showUrl) ?>"><?= e($item['full_name']) ?></a>
                            <p class="text-xs text-ink-muted-48"><?= e($item['email']) ?></p>
                        </td>
                        <td class="text-ink-muted-80"><?= e($item['job_title']) ?></td>
                        <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_datetime($item['created_at'])) ?></td>
                        <td><?= View::partial('partials/status-badge', ['status' => $item['status']]) ?></td>
                        <td class="text-right"><a class="btn btn-secondary btn-sm" href="<?= e($showUrl) ?>">Xem hồ sơ</a></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <?= View::partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'path' => '/hr/applications', 'query' => $filters]) ?>
</div>
