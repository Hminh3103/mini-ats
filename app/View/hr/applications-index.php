<?php use App\Model\Application; ?>
<div class="mx-auto max-w-5xl space-y-4 p-4">
    <?= \Core\View::partial('partials/manage-nav') ?>
    <h1 class="text-2xl font-semibold">Hồ sơ ứng tuyển</h1>

    <form class="flex flex-wrap gap-2" method="get" action="<?= e(url('/hr/applications')) ?>">
        <input class="rounded border p-2" name="q" value="<?= e($q) ?>" placeholder="Tên hoặc email ứng viên">
        <?php if ($jobId): ?><input type="hidden" name="job" value="<?= (int) $jobId ?>"><?php endif ?>
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif ?>
        <button class="rounded border px-4">Tìm</button>
        <?php if ($jobId || $q !== ''): ?><a class="self-center underline" href="<?= e(url('/hr/applications')) ?>">Bỏ lọc</a><?php endif ?>
    </form>

    <nav class="flex flex-wrap gap-2 text-sm">
        <a class="rounded-full px-3 py-1 ring-1 <?= $status === null ? 'font-semibold' : '' ?>"
           href="<?= e(url('/hr/applications')) ?>">Tất cả (<?= array_sum($counts) ?>)</a>
        <?php foreach (Application::STATUS_LABELS as $key => $label): ?>
            <a class="rounded-full px-3 py-1 ring-1 <?= $status === $key ? 'font-semibold' : '' ?>"
               href="<?= e(url('/hr/applications', ['status' => $key, 'job' => $jobId ?: null, 'q' => $q])) ?>"><?= e($label) ?> (<?= $counts[$key] ?? 0 ?>)</a>
        <?php endforeach ?>
    </nav>

    <?php if ($items === []): ?>
        <p>Chưa có hồ sơ nào.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="p-2">Ứng viên</th><th class="p-2">Vị trí</th><th class="p-2">Ngày nộp</th><th class="p-2">Trạng thái</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr class="border-t">
                        <td class="p-2">
                            <a class="underline" href="<?= e(url('/hr/applications/' . $item['id'])) ?>"><?= e($item['full_name']) ?></a>
                            <div class="text-gray-500"><?= e($item['email']) ?></div>
                        </td>
                        <td class="p-2"><?= e($item['job_title']) ?></td>
                        <td class="p-2"><?= e(format_datetime($item['created_at'])) ?></td>
                        <td class="p-2"><span class="rounded-full px-2 py-1 ring-1 <?= e(Application::STATUS_BADGES[$item['status']]) ?>"><?= e(Application::STATUS_LABELS[$item['status']]) ?></span></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="flex gap-2">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a class="<?= $i === $page ? 'font-bold' : 'underline' ?>" href="<?= e(url('/hr/applications', ['status' => $status, 'page' => $i, 'job' => $jobId ?: null, 'q' => $q])) ?>"><?= $i ?></a>
                <?php endfor ?>
            </nav>
        <?php endif ?>
    <?php endif ?>
</div>
