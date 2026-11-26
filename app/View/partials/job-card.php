<?php
/**
 * Thẻ công việc.
 *
 * @var array{id: int, title: string, location: ?string, salary_text: string,
 *            company_name: string, company_logo: ?string} $job
 */
$initial = mb_strtoupper(mb_substr(trim((string) $job['company_name']), 0, 1));
?>
<li class="flex flex-col rounded-2xl border border-hairline bg-canvas p-5 transition hover:border-primary/40 hover:shadow-md">
  <div class="flex items-start gap-4">
    <?php if (!empty($job['company_logo'])): ?>
      <img src="<?= e(asset($job['company_logo'])) ?>" alt="Logo <?= e($job['company_name']) ?>"
           class="h-14 w-14 shrink-0 rounded-xl border border-divider-soft bg-surface-pearl object-contain">
    <?php else: ?>
      <div aria-hidden="true"
           class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-divider-soft bg-surface-pearl font-display text-xl font-semibold text-primary">
        <?= e($initial) ?>
      </div>
    <?php endif; ?>

    <div class="min-w-0 flex-1">
      <h3 class="line-clamp-2 font-semibold leading-snug">
        <a href="<?= e(url('/jobs/show', ['id' => $job['id']])) ?>" class="hover:text-primary"><?= e($job['title']) ?></a>
      </h3>
      <p class="mt-1 truncate text-sm text-ink-muted-48"><?= e($job['company_name']) ?></p>
    </div>

    <button type="button" aria-label="Lưu tin tuyển dụng" aria-pressed="false" data-job-id="<?= e($job['id']) ?>"
            class="js-save-job shrink-0 rounded-full p-2 text-ink-muted-48 transition hover:bg-canvas-parchment hover:text-primary aria-pressed:text-primary">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/>
      </svg>
    </button>
  </div>

  <div class="mt-4 flex items-center justify-between gap-3 border-t border-divider-soft pt-3 text-sm">
    <span class="font-semibold text-primary"><?= e($job['salary_text']) ?></span>
    <?php if (!empty($job['location'])): ?>
      <span class="truncate text-ink-muted-48"><?= e($job['location']) ?></span>
    <?php endif; ?>
  </div>
</li>
