<?php
$columns = [
    'total' => 'Tổng',
    'pending' => 'Chờ',
    'reviewing' => 'Xem xét',
    'interview' => 'Phỏng vấn',
    'passed' => 'Đạt',
    'rejected' => 'Không đạt',
    'withdrawn' => 'Đã rút',
];
?>
<div class="mx-auto w-full max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Thống kê và báo cáo</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Hiệu quả tuyển dụng theo từng vị trí và khoảng thời gian.</p>
    </div>

    <form class="card flex flex-wrap items-end gap-3 p-4" method="get" action="<?= e(url('/hr/reports')) ?>">
        <div>
            <label for="report-from" class="form-label">Nộp từ</label>
            <input id="report-from" class="form-input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div>
            <label for="report-to" class="form-label">Đến</label>
            <input id="report-to" class="form-input" type="date" name="to" value="<?= e($to) ?>">
        </div>
        <button type="submit" class="btn btn-primary h-11">Lọc</button>
        <a class="btn btn-secondary h-11" href="<?= e(url('/hr/reports/export', ['from' => $from, 'to' => $to])) ?>">Xuất CSV</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[820px]">
            <thead>
                <tr>
                    <th scope="col">Tin tuyển dụng</th>
                    <th scope="col" class="text-right">Lượt xem</th>
                    <?php foreach ($columns as $label): ?>
                        <th scope="col" class="text-right"><?= e($label) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= count($columns) + 2 ?>" class="py-8 text-center text-sm text-ink-muted-48">Không có dữ liệu trong khoảng thời gian này.</td></tr>
                <?php endif ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="font-medium"><?= e($row['title']) ?></td>
                        <td class="text-right text-ink-muted-80"><?= (int) $row['view_count'] ?></td>
                        <?php foreach (array_keys($columns) as $key): ?>
                            <td class="text-right"><?= (int) $row[$key] ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                <tr class="bg-canvas-parchment font-semibold">
                    <td>Tổng cộng</td>
                    <td class="text-right">—</td>
                    <?php foreach (array_keys($columns) as $key): ?>
                        <td class="text-right"><?= (int) $totals[$key] ?></td>
                    <?php endforeach ?>
                </tr>
            </tbody>
        </table>
    </div>
</div>
