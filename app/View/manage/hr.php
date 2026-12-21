<?php
$fields = [
    'full_name' => ['Họ tên', 'text'],
    'email' => ['Email', 'email'],
    'phone' => ['Điện thoại', 'text'],
    'password' => ['Mật khẩu', 'password'],
    'password_confirmation' => ['Nhập lại mật khẩu', 'password'],
];
?>
<div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Tài khoản HR</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Quản lý và cấp tài khoản cho nhân viên tuyển dụng thuộc công ty.</p>
    </div>

    <div class="card overflow-x-auto">
        <table class="data-table min-w-[640px]">
            <thead>
                <tr>
                    <th scope="col">Nhân viên</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($accounts === []): ?>
                    <tr><td colspan="3" class="py-8 text-center text-sm text-ink-muted-48">Chưa có tài khoản HR.</td></tr>
                <?php endif ?>
                <?php foreach ($accounts as $hr): $isActive = $hr['status'] === 'active'; ?>
                    <tr>
                        <td>
                            <p class="font-medium"><?= e($hr['full_name']) ?></p>
                            <p class="text-xs text-ink-muted-48"><?= e($hr['email']) ?></p>
                        </td>
                        <td>
                            <span class="badge <?= $isActive ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-red-50 text-red-700 ring-red-200' ?>">
                                <?= $isActive ? 'Hoạt động' : 'Đã khóa' ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <form method="post" action="<?= e(url('/company/hr/' . $hr['id'] . '/status')) ?>" class="inline" onsubmit="return confirm('Xác nhận?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="<?= $isActive ? 'locked' : 'active' ?>">
                                <button type="submit" class="btn <?= $isActive ? 'btn-ghost-danger' : 'btn-ghost' ?> btn-sm">
                                    <?= $isActive ? 'Khóa' : 'Mở khóa' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <form class="card space-y-4 p-6" method="post" action="<?= e(url('/company/hr')) ?>">
        <?= csrf_field() ?>
        <div class="border-b border-hairline pb-3">
            <h2 class="font-display text-lg font-semibold">Thêm tài khoản HR</h2>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <?php foreach ($fields as $key => [$label, $type]): ?>
                <div class="<?= $key === 'full_name' ? 'sm:col-span-2' : '' ?>">
                    <label for="hr-<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                    <input id="hr-<?= e($key) ?>" class="form-input<?= invalid_class($key) ?>" type="<?= e($type) ?>" name="<?= e($key) ?>"
                           value="<?= $type === 'password' ? '' : e(old($key)) ?>" <?= $key === 'phone' ? '' : 'required' ?>>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="flex justify-end border-t border-hairline pt-4">
            <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
        </div>
    </form>
</div>
