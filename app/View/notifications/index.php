<?php // Ứng viên dùng layouts/main (không có khung lề sẵn) nên view tự thêm lề. ?>
<div class="mx-auto w-full max-w-4xl space-y-5 <?= empty($inDashboard) ? 'px-4 py-8' : '' ?>">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold tracking-tight">Thông báo</h1>
            <p class="mt-1 text-sm text-ink-muted-48">Cập nhật mới nhất về hồ sơ và lịch phỏng vấn.</p>
        </div>
        <form method="post" action="<?= e(url('/notifications/read-all')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-sm">Đánh dấu tất cả đã đọc</button>
        </form>
    </div>

    <div class="card overflow-hidden">
        <?php if ($items === []): ?>
            <p class="px-6 py-10 text-center text-sm text-ink-muted-48">Chưa có thông báo.</p>
        <?php else: ?>
            <div class="divide-y divide-divider-soft">
                <?php foreach ($items as $n): $unread = $n['read_at'] === null; ?>
                    <form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/open')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-canvas-parchment <?= $unread ? 'bg-primary/5' : '' ?>">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full <?= $unread ? 'bg-primary' : 'bg-transparent' ?>" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm <?= $unread ? 'font-semibold text-ink' : 'font-medium text-ink-muted-80' ?>"><?= e($n['title']) ?></span>
                                <span class="mt-0.5 block text-sm text-ink-muted-80"><?= e($n['message']) ?></span>
                                <span class="mt-1 block text-xs text-ink-muted-48"><?= e(format_datetime($n['created_at'])) ?></span>
                            </span>
                        </button>
                    </form>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</div>
