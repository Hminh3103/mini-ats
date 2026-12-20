<?php
use App\Model\Application;

$cards = [
    ['Tin đang tuyển', $jobs['open'], 'text-emerald-700 bg-emerald-50'],
    ['Tin hết hạn', $jobs['expired'], 'text-red-700 bg-red-50'],
    ['Bản nháp', $jobs['draft'], 'text-gray-700 bg-gray-100'],
    ['Tin đã đóng', $jobs['closed'], 'text-ink-muted-80 bg-canvas-parchment'],
    ['Tổng hồ sơ', $totals['total'], 'text-primary bg-primary/10'],
];
$barColors = [
    'pending' => 'bg-amber-500',
    'reviewing' => 'bg-sky-500',
    'interview' => 'bg-violet-500',
    'passed' => 'bg-emerald-500',
    'rejected' => 'bg-red-500',
    'withdrawn' => 'bg-gray-400',
];
?>
<div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Tổng quan</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Theo dõi tin tuyển dụng, hồ sơ ứng tuyển và lịch phỏng vấn sắp tới.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <?php foreach ($cards as [$label, $number, $tone]): ?>
            <div class="card p-5">
                <p class="text-sm text-ink-muted-48"><?= e($label) ?></p>
                <p class="mt-3 font-display text-3xl font-semibold tracking-tight"><?= (int) $number ?></p>
                <span class="mt-2 inline-block rounded-full px-2 py-0.5 text-xs font-medium <?= $tone ?>">Cập nhật</span>
            </div>
        <?php endforeach ?>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="border-b border-hairline px-5 py-4">
                <h2 class="font-semibold">Hồ sơ theo trạng thái</h2>
            </div>
            <ul class="space-y-4 p-5">
                <?php $max = max(1, (int) $totals['total']); ?>
                <?php foreach (Application::STATUS_LABELS as $key => $label):
                    $count = (int) ($totals[$key] ?? 0);
                    $pct = min(100, (int) round(($count / $max) * 100));
                ?>
                    <li>
                        <div class="mb-1.5 flex justify-between text-sm">
                            <span><?= e($label) ?></span>
                            <span class="font-semibold"><?= $count ?></span>
                        </div>
                        <div class="h-2 rounded-full bg-canvas-parchment">
                            <div class="h-2 rounded-full <?= $barColors[$key] ?? 'bg-primary' ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
                <h2 class="font-semibold">Phỏng vấn sắp tới</h2>
                <a href="<?= e(url('/hr/interviews')) ?>" class="text-sm text-primary hover:underline">Xem tất cả</a>
            </div>
            <?php if ($upcoming === []): ?>
                <p class="px-5 py-8 text-center text-sm text-ink-muted-48">Không có lịch sắp tới.</p>
            <?php else: ?>
                <ul class="divide-y divide-divider-soft">
                    <?php foreach ($upcoming as $iv): ?>
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium"><?= e($iv['full_name']) ?></p>
                                <p class="truncate text-xs text-ink-muted-48"><?= e(format_datetime($iv['scheduled_at'])) ?> · <?= e($iv['job_title']) ?></p>
                            </div>
                            <a href="<?= e(url('/hr/applications/' . $iv['application_id'])) ?>" class="btn btn-secondary btn-sm shrink-0">Xem</a>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </div>
</div>
