<?php
use App\Model\Job;

$value = static fn (string $key, string $default = ''): string => (string) old($key, $job[$key] ?? $default);
$inputs = [
    'title' => ['Tên vị trí', 'text'],
    'department' => ['Phòng ban', 'text'],
    'location' => ['Địa điểm', 'text'],
    'salary_min' => ['Lương tối thiểu (VND/tháng)', 'number'],
    'salary_max' => ['Lương tối đa (VND/tháng)', 'number'],
    'vacancies' => ['Số lượng tuyển', 'number'],
    'deadline' => ['Hạn nộp', 'date'],
];
$selects = [
    'category_id' => ['Ngành nghề', ['' => '-- Chọn --'] + array_column($categories, 'name', 'id')],
    'level' => ['Cấp bậc', ['' => '-- Chọn --'] + Job::LEVELS],
    'employment_type' => ['Hình thức', Job::EMPLOYMENT_TYPES],
];
?>
<div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
    <?= \Core\View::partial('partials/manage-nav') ?>

    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($title) ?></h1>
            <p class="mt-1 text-sm text-ink-muted-48">Điền đầy đủ thông tin để thu hút ứng viên phù hợp.</p>
        </div>
        <a href="<?= e(url('/hr/jobs')) ?>" class="btn btn-secondary btn-sm">← Quay lại</a>
    </div>

    <form class="card space-y-5 p-6" method="post" action="<?= e(url($job ? '/hr/jobs/' . $job['id'] : '/hr/jobs')) ?>">
        <?= csrf_field() ?>

        <div class="grid gap-4 sm:grid-cols-2">
            <?php foreach ($inputs as $key => [$label, $type]): ?>
                <div class="<?= $key === 'title' ? 'sm:col-span-2' : '' ?>">
                    <label for="job-<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                    <input id="job-<?= e($key) ?>" class="form-input<?= invalid_class($key) ?>" type="<?= e($type) ?>" name="<?= e($key) ?>"
                           value="<?= e($value($key, $key === 'vacancies' ? '1' : '')) ?>">
                    <?= field_error($key) ?>
                </div>
            <?php endforeach ?>

            <?php foreach ($selects as $key => [$label, $options]): ?>
                <div>
                    <label for="job-<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                    <select id="job-<?= e($key) ?>" class="form-input<?= invalid_class($key) ?>" name="<?= e($key) ?>">
                        <?php foreach ($options as $k => $text): ?>
                            <option value="<?= e($k) ?>" <?= $value($key) === (string) $k ? 'selected' : '' ?>><?= e($text) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="space-y-4 border-t border-hairline pt-4">
            <?php foreach (['description' => 'Mô tả công việc', 'requirements' => 'Yêu cầu', 'benefits' => 'Quyền lợi'] as $key => $label): ?>
                <div>
                    <label for="job-<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                    <textarea id="job-<?= e($key) ?>" class="form-textarea<?= invalid_class($key) ?>" rows="5" name="<?= e($key) ?>"><?= e($value($key)) ?></textarea>
                    <?= field_error($key) ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="flex justify-end gap-2 border-t border-hairline pt-4">
            <a href="<?= e(url('/hr/jobs')) ?>" class="btn btn-secondary">Hủy bỏ</a>
            <button type="submit" class="btn btn-primary">Lưu tin</button>
        </div>
    </form>
</div>
