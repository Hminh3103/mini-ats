<?php
$labels = [
    'name' => 'Tên công ty',
    'email' => 'Email',
    'phone' => 'Điện thoại',
    'website' => 'Website',
    'address' => 'Địa chỉ',
    'industry' => 'Lĩnh vực',
    'company_size' => 'Quy mô',
    'description' => 'Giới thiệu',
];
?>
<div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Hồ sơ công ty</h1>
        <p class="mt-1 text-sm text-ink-muted-48">Cập nhật thông tin hiển thị trên các tin tuyển dụng của công ty.</p>
    </div>

    <form class="card space-y-4 p-6" method="post" action="<?= e(url('/company/profile')) ?>">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <?php foreach ($labels as $key => $label): ?>
                <div class="<?= in_array($key, ['name', 'address', 'description'], true) ? 'sm:col-span-2' : '' ?>">
                    <label for="company-<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                    <?php if ($key === 'description'): ?>
                        <textarea id="company-description" rows="5" name="description" class="form-textarea<?= invalid_class($key) ?>"><?= e(old($key, $company[$key])) ?></textarea>
                    <?php else: ?>
                        <input id="company-<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e(old($key, $company[$key])) ?>" class="form-input<?= invalid_class($key) ?>">
                    <?php endif ?>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="flex justify-end border-t border-hairline pt-4">
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>
    </form>
</div>
