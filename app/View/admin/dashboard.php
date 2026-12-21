<?php
/**
 * @var int $users
 * @var int $newUsers
 * @var int $companies
 * @var int $pendingCount
 * @var array{jobs: int, companies: int} $openJobs
 * @var int $applications
 * @var int $newApplications
 * @var array $pendingList
 * @var array $roleShares
 */
$number = static fn (int $n): string => number_format($n, 0, ',', '.');
$cards = [
    ['Người dùng', 'users', $users, '+' . $number($newUsers) . ' trong 7 ngày'],
    ['Công ty', 'building', $companies, $number($pendingCount) . ' chờ xác minh'],
    ['Tin đang tuyển', 'briefcase', $openJobs['jobs'], 'Trên ' . $number($openJobs['companies']) . ' công ty'],
    ['Hồ sơ ứng tuyển', 'inbox', $applications, '+' . $number($newApplications) . ' trong 30 ngày'],
];
$roleRows = [
    'candidate' => ['Ứng viên', 'bg-primary'],
    'hr' => ['HR', 'bg-amber-500'],
    'company' => ['Tài khoản công ty', 'bg-sky-500'],
    'admin' => ['Admin', 'bg-violet-500'],
];
?>
<div class="mb-6">
    <h1 class="font-display text-2xl font-semibold tracking-tight">Tổng quan hệ thống</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Giám sát người dùng, công ty và hoạt động tuyển dụng.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <?php foreach ($cards as [$label, $cardIcon, $value, $hint]): ?>
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm text-ink-muted-48"><?= e($label) ?></p>
                <span class="rounded-lg bg-primary/10 p-2 text-primary"><?= icon($cardIcon) ?></span>
            </div>
            <p class="mt-3 font-display text-3xl font-semibold tracking-tight"><?= e($number($value)) ?></p>
            <p class="mt-1 text-xs text-ink-muted-48"><?= e($hint) ?></p>
        </div>
    <?php endforeach ?>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-hairline px-5 py-4">
            <h2 class="font-semibold">Công ty chờ xác minh</h2>
            <a href="<?= e(url('/admin/companies', ['status' => 'pending'])) ?>" class="text-sm text-primary hover:underline">Xem tất cả</a>
        </div>
        <ul class="divide-y divide-divider-soft">
            <?php if ($pendingList === []): ?>
                <li class="px-5 py-6 text-center text-sm text-ink-muted-48">Không có công ty nào đang chờ xác minh.</li>
            <?php endif ?>
            <?php foreach ($pendingList as $company): ?>
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-surface-pearl font-semibold text-primary ring-1 ring-divider-soft"><?= e(mb_strtoupper(mb_substr($company['name'], 0, 1))) ?></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium"><?= e($company['name']) ?></p>
                        <p class="text-xs text-ink-muted-48">Đăng ký <?= e(format_date($company['created_at'])) ?></p>
                    </div>
                    <a href="<?= e(url('/admin/companies', ['status' => 'pending'])) ?>" class="btn btn-secondary btn-sm">Xem xét</a>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

    <section class="card overflow-hidden">
        <div class="border-b border-hairline px-5 py-4"><h2 class="font-semibold">Phân bố tài khoản</h2></div>
        <ul class="space-y-4 p-5">
            <?php foreach ($roleRows as $role => [$label, $barClass]): $share = $roleShares[$role]; ?>
                <li>
                    <div class="mb-1.5 flex justify-between text-sm"><span><?= e($label) ?></span><span class="font-semibold"><?= e($number($share['count'])) ?></span></div>
                    <div class="h-2 rounded-full bg-canvas-parchment"><div class="h-2 rounded-full <?= $barClass ?>" style="width: <?= (int) $share['percent'] ?>%"></div></div>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
</div>
