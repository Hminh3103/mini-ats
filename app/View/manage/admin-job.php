<div class="mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8">
    <a class="mb-4 inline-block text-sm text-primary hover:underline" href="<?= e(url('/admin/jobs')) ?>">← Danh sách tin</a>

    <div class="card overflow-hidden">
        <div class="border-b border-hairline px-6 py-5">
            <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($job['title']) ?></h1>
            <p class="mt-1 text-sm text-ink-muted-80">
                <?= e($job['company_name']) ?> · <?= e($job['location']) ?> ·
                <?= e(format_salary($job['salary_min'] === null ? null : (int) $job['salary_min'], $job['salary_max'] === null ? null : (int) $job['salary_max'])) ?>
            </p>
        </div>

        <div class="space-y-6 p-6">
            <?php foreach (['description' => 'Mô tả công việc', 'requirements' => 'Yêu cầu', 'benefits' => 'Quyền lợi'] as $key => $label): ?>
                <section>
                    <h2 class="mb-2 text-base font-semibold"><?= e($label) ?></h2>
                    <div class="text-sm leading-relaxed text-ink-muted-80"><?= nl2br(e($job[$key])) ?></div>
                </section>
            <?php endforeach ?>
        </div>
    </div>
</div>
