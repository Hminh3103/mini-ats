<?php
$labels = ['pending' => 'Chờ duyệt', 'active' => 'Hoạt động', 'suspended' => 'Tạm ngừng'];
$badgeClasses = [
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'suspended' => 'bg-red-50 text-red-700 ring-red-200',
];
$actions = [
    'pending' => ['approve', 'Duyệt', 'btn-primary'],
    'active' => ['suspend', 'Tạm ngừng', 'btn-ghost-danger'],
    'suspended' => ['restore', 'Mở lại', 'btn-ghost'],
];
?>
<div class="mx-auto w-full max-w-6xl">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-semibold tracking-tight">Quản lý công ty</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Xác minh công ty mới đăng ký và tạm ngừng công ty vi phạm.</p>
    </div>

    <nav aria-label="Lọc theo trạng thái" class="mb-4 overflow-x-auto">
        <ul class="flex gap-2 text-sm">
            <li>
                <a href="<?= e(url('/admin/companies')) ?>"
                   <?= empty($status) ? 'aria-current="page"' : '' ?>
                   class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= empty($status) ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                    Tất cả
                </a>
            </li>
            <?php foreach ($labels as $key => $label): $active = $status === $key; ?>
                <li>
                    <a href="<?= e(url('/admin/companies', ['status' => $key])) ?>"
                       <?= $active ? 'aria-current="page"' : '' ?>
                       class="block whitespace-nowrap rounded-full border px-3 py-1.5 <?= $active ? 'border-primary bg-primary text-white' : 'border-hairline bg-canvas text-ink-muted-80 hover:border-primary/40' ?>">
                        <?= e($label) ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[720px]">
            <thead>
                <tr>
                    <th scope="col">Công ty</th>
                    <th scope="col">Lĩnh vực</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($companies === []): ?>
                    <tr>
                        <td colspan="4" class="py-8 text-center text-sm text-ink-muted-48">Không có công ty nào.</td>
                    </tr>
                <?php endif ?>
                <?php foreach ($companies as $c):
                    [$action, $text, $btnClass] = $actions[$c['status']];
                    $initial = mb_strtoupper(mb_substr((string) $c['name'], 0, 1));
                ?>
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-pearl font-semibold text-primary ring-1 ring-divider-soft">
                                    <?= e($initial) ?>
                                </span>
                                <div class="min-w-0">
                                    <?php if ($c['status'] === 'active'): ?>
                                        <a href="<?= e(url('/companies/' . $c['id'])) ?>" target="_blank" class="block truncate font-medium hover:text-primary"><?= e($c['name']) ?></a>
                                    <?php else: ?>
                                        <p class="truncate font-medium"><?= e($c['name']) ?></p>
                                    <?php endif; ?>
                                    <p class="truncate text-xs text-ink-muted-48"><?= e($c['owner_email']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="text-ink-muted-80"><?= e($c['industry'] ?: '—') ?></td>
                        <td>
                            <span class="badge <?= $badgeClasses[$c['status']] ?? 'bg-gray-100 text-gray-600 ring-gray-200' ?>">
                                <?= e($labels[$c['status']]) ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <form method="post" action="<?= e(url('/admin/companies/' . $c['id'] . '/status')) ?>" class="inline" onsubmit="return confirm('Xác nhận?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= e($action) ?>">
                                <button type="submit" class="btn <?= $btnClass ?> btn-sm"><?= e($text) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
