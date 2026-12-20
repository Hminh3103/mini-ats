<?php
use App\Service\AdminJobService;

$badges = [
    'open' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'expired' => 'bg-red-50 text-red-700 ring-red-200',
    'closed' => 'bg-gray-200 text-gray-700 ring-gray-300',
];
$link = static fn (int $p): string => url('/admin/jobs', ['q' => $q, 'company' => $companyId ?: null, 'status' => $status, 'page' => $p]);
?>
<div class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold tracking-tight">Giám sát tin tuyển dụng</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Tin tuyển dụng của tất cả công ty. Admin chỉ đóng tin vi phạm, không chỉnh sửa nội dung thay HR.</p>
    </div>

    <form method="get" action="<?= e(url('/admin/jobs')) ?>" class="mb-4 grid gap-3 md:grid-cols-[minmax(0,1fr)_240px_180px_auto]">
        <label for="q" class="sr-only">Tìm tin</label>
        <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Tìm theo tiêu đề..." class="form-input">
        <label for="company" class="sr-only">Công ty</label>
        <select id="company" name="company" class="form-input">
            <option value="">Tất cả công ty</option>
            <?php foreach ($companies as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $companyId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <label for="status" class="sr-only">Trạng thái</label>
        <select id="status" name="status" class="form-input">
            <option value="">Tất cả trạng thái</option>
            <?php foreach (AdminJobService::STATUS_LABELS as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
        <button type="submit" class="btn btn-secondary h-11">Lọc</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[860px]">
            <thead>
                <tr>
                    <th scope="col">Tin tuyển dụng</th>
                    <th scope="col">Ngày đăng</th>
                    <th scope="col" class="text-right">Hồ sơ</th>
                    <th scope="col">Hạn nộp</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="6" class="py-8 text-center text-sm text-ink-muted-48">Không có tin phù hợp.</td></tr>
                <?php endif ?>
                <?php foreach ($items as $job):
                    $state = $job['status'] === 'closed' ? 'closed'
                        : ($job['deadline'] !== null && $job['deadline'] < date('Y-m-d') ? 'expired' : 'open');
                ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/admin/jobs/' . $job['id'])) ?>" class="font-medium hover:text-primary"><?= e($job['title']) ?></a>
                            <p class="text-xs text-ink-muted-48"><?= e($job['company_name']) ?></p>
                        </td>
                        <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_date($job['published_at'])) ?></td>
                        <td class="text-right"><?= (int) $job['total_applications'] ?></td>
                        <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_date($job['deadline'])) ?: 'Không giới hạn' ?></td>
                        <td><span class="badge <?= $badges[$state] ?>"><?= e(AdminJobService::STATUS_LABELS[$state]) ?></span></td>
                        <td class="text-right">
                            <div class="flex justify-end gap-1">
                                <a href="<?= e(url('/admin/jobs/' . $job['id'])) ?>" class="btn btn-ghost btn-sm">Xem</a>
                                <?php if ($state === 'open'): ?>
                                    <form method="post" action="<?= e(url('/admin/jobs/' . $job['id'] . '/close')) ?>" class="inline" onsubmit="return confirm('Đóng tin này?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost-danger btn-sm">Đóng tin</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav aria-label="Phân trang" class="mt-6 flex justify-center">
            <ul class="flex flex-wrap items-center gap-1 text-sm">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li>
                        <a href="<?= e($link($i)) ?>"
                           <?= $i === $page ? 'aria-current="page"' : '' ?>
                           class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 <?= $i === $page ? 'border border-hairline bg-canvas font-semibold text-primary' : 'hover:bg-canvas' ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor ?>
            </ul>
        </nav>
    <?php endif ?>
</div>
