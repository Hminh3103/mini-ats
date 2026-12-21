<?php
use App\Service\JobManageService;

$badges = [
    'draft' => 'bg-gray-100 text-gray-600 ring-gray-200',
    'open' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'closed' => 'bg-gray-200 text-gray-700 ring-gray-300',
];
?>
<div class="mx-auto w-full max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold tracking-tight">Tin tuyển dụng</h1>
            <p class="mt-1 text-sm text-ink-muted-48">Quản lý bản nháp, tin đang tuyển và tin đã đóng.</p>
        </div>
        <a class="btn btn-primary shrink-0" href="<?= e(url('/hr/jobs/create')) ?>">+ Tạo tin</a>
    </div>

    <nav aria-label="Lọc theo trạng thái" class="overflow-x-auto">
        <ul class="flex gap-2 text-sm">
            <li>
                <a href="<?= e(url('/hr/jobs')) ?>" <?= empty($status) ? 'aria-current="page"' : '' ?>
                   class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= empty($status) ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                    Tất cả
                </a>
            </li>
            <?php foreach (JobManageService::STATUS_LABELS as $key => $label): $active = $status === $key; ?>
                <li>
                    <a href="<?= e(url('/hr/jobs', ['status' => $key])) ?>" <?= $active ? 'aria-current="page"' : '' ?>
                       class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= $active ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                        <?= e($label) ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[780px]">
            <thead>
                <tr>
                    <th scope="col">Vị trí tuyển dụng</th>
                    <th scope="col">Hạn nộp</th>
                    <th scope="col" class="text-right">Hồ sơ</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($jobs === []): ?>
                    <tr><td colspan="5" class="py-8 text-center text-sm text-ink-muted-48">Chưa có tin nào.</td></tr>
                <?php endif ?>
                <?php foreach ($jobs as $job):
                    $expired = $job['status'] === 'open' && $job['deadline'] !== null && $job['deadline'] < date('Y-m-d');
                    $actions = $job['status'] === 'open' ? ['close' => ['Đóng tin', 'btn-ghost-danger']] : ['publish' => ['Đăng tin', 'btn-primary']];
                    if ($job['status'] === 'draft') {
                        $actions['delete'] = ['Xóa', 'btn-ghost-danger'];
                    }
                ?>
                    <tr>
                        <td class="font-medium"><?= e($job['title']) ?></td>
                        <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_date($job['deadline'])) ?: 'Không giới hạn' ?></td>
                        <td class="text-right">
                            <a class="font-medium text-primary hover:underline" href="<?= e(url('/hr/applications', ['job' => $job['id']])) ?>">
                                <?= (int) $job['total_applications'] ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge <?= $expired ? 'bg-red-50 text-red-700 ring-red-200' : ($badges[$job['status']] ?? 'bg-gray-100 text-gray-600 ring-gray-200') ?>">
                                <?= e(JobManageService::STATUS_LABELS[$job['status']]) ?><?= $expired ? ' (hết hạn)' : '' ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <div class="flex justify-end gap-1">
                                <a class="btn btn-ghost btn-sm" href="<?= e(url('/hr/jobs/' . $job['id'] . '/edit')) ?>">Sửa</a>
                                <?php foreach ($actions as $action => [$text, $btnClass]): ?>
                                    <form method="post" action="<?= e(url('/hr/jobs/' . $job['id'] . '/action')) ?>" class="inline" onsubmit="return confirm('Xác nhận?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="<?= e($action) ?>">
                                        <button type="submit" class="btn <?= $btnClass ?> btn-sm"><?= e($text) ?></button>
                                    </form>
                                <?php endforeach ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
