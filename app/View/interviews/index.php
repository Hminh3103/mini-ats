<?php
use App\Model\Interview;

$badges = [
    'scheduled' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
];
?>
<?php // Ứng viên dùng layouts/main (không có khung lề sẵn) nên view tự thêm lề. ?>
<div class="mx-auto w-full max-w-6xl space-y-5 <?= empty($inDashboard) ? 'px-4 py-8' : '' ?>">
    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($title) ?></h1>
        <p class="mt-1 text-sm text-ink-muted-48">Theo dõi lịch phỏng vấn, hình thức và địa điểm.</p>
    </div>

    <?php if ($recruiter): ?>
        <nav aria-label="Lọc theo trạng thái" class="overflow-x-auto">
            <ul class="flex gap-2 text-sm">
                <li>
                    <a href="<?= e(url('/hr/interviews')) ?>" <?= empty($status) ? 'aria-current="page"' : '' ?>
                       class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= empty($status) ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                        Tất cả
                    </a>
                </li>
                <?php foreach (Interview::STATUS_LABELS as $key => $label): $active = $status === $key; ?>
                    <li>
                        <a href="<?= e(url('/hr/interviews', ['status' => $key])) ?>" <?= $active ? 'aria-current="page"' : '' ?>
                           class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= $active ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php if ($interviews === []): ?>
        <div class="card px-6 py-10 text-center text-sm text-ink-muted-48">Chưa có lịch phỏng vấn.</div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($interviews as $iv): ?>
                <div class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold"><?= e(format_datetime($iv['scheduled_at'])) ?></p>
                            <span class="text-xs text-ink-muted-48">(<?= (int) $iv['duration_minutes'] ?> phút)</span>
                            <span class="badge <?= $badges[$iv['status']] ?? 'bg-gray-100 text-gray-600 ring-gray-200' ?>">
                                <?= e(Interview::STATUS_LABELS[$iv['status']]) ?>
                            </span>
                        </div>
                        <p class="text-sm text-ink-muted-80">
                            <?= e($recruiter ? $iv['full_name'] : $iv['company_name']) ?> · <?= e($iv['job_title']) ?> · Vòng <?= (int) $iv['round_no'] ?>
                        </p>
                        <p class="text-xs text-ink-muted-48"><?= e(Interview::MODES[$iv['mode']]) ?><?= !empty($iv['location']) ? ' · ' . e($iv['location']) : '' ?></p>
                        <?php if (!$recruiter && !empty($iv['note'])): ?>
                            <p class="pt-1 text-sm text-ink-muted-80"><?= nl2br(e($iv['note'])) ?></p>
                        <?php endif ?>
                    </div>
                    <a class="btn btn-secondary btn-sm shrink-0" href="<?= e(url(($recruiter ? '/hr' : '/candidate') . '/applications/' . $iv['application_id'])) ?>">
                        Xem hồ sơ
                    </a>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
