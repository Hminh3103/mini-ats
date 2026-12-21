<?php
/** @var array $jobs */
use App\Model\Job;
?>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <div class="mb-6 flex items-end justify-between gap-4">
    <div>
      <h1 class="font-display text-2xl font-semibold tracking-tight">Việc đã lưu</h1>
      <p class="mt-1 text-sm text-ink-muted-48"><?= $jobs ? 'Bạn đã lưu ' . count($jobs) . ' tin tuyển dụng.' : 'Lưu tin để xem lại và ứng tuyển sau.' ?></p>
    </div>
    <a href="<?= e(url('/')) ?>" class="btn btn-secondary"><?= icon('search') ?>Tìm thêm việc</a>
  </div>

  <?php if ($jobs === []): ?>
    <div class="card flex flex-col items-center px-6 py-14 text-center">
      <span class="rounded-full bg-canvas-parchment p-4 text-ink-muted-48"><?= icon('bookmark', 'h-6 w-6') ?></span>
      <p class="mt-4 font-semibold">Chưa có tin nào được lưu</p>
      <p class="mt-1 text-sm text-ink-muted-48">Bấm biểu tượng dấu trang trên tin tuyển dụng để lưu lại.</p>
    </div>
  <?php else: ?>
    <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($jobs as $job): $open = Job::isAcceptingApplications($job); ?>
        <li class="card flex flex-col p-5 <?= $open ? '' : 'opacity-70' ?>">
          <div class="flex items-start gap-4">
            <?= \Core\View::partial('partials/company-logo', ['class' => 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-divider-soft bg-surface-pearl font-display text-lg font-semibold text-primary', 'name' => $job['company_name'], 'companyId' => $job['company_id'] ?? null, 'logoPath' => $job['company_logo'] ?? null]) ?>
            <div class="min-w-0 flex-1">
              <h2 class="line-clamp-2 font-semibold leading-snug">
                <?php if ($open): ?>
                  <a href="<?= e(url('/jobs/' . $job['id'])) ?>" class="hover:text-primary"><?= e($job['title']) ?></a>
                <?php else: ?>
                  <?= e($job['title']) ?>
                <?php endif; ?>
              </h2>
              <p class="mt-1 truncate text-sm text-ink-muted-48"><?= e($job['company_name']) ?></p>
            </div>
            <form action="<?= e(url('/jobs/' . $job['id'] . '/save')) ?>" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="unsave">
              <button type="submit" aria-label="Bỏ lưu <?= e($job['title']) ?>" class="rounded-full p-2 text-primary hover:bg-canvas-parchment">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/></svg>
              </button>
            </form>
          </div>
          <div class="mt-4 flex items-center justify-between gap-3 text-sm">
            <span class="font-semibold text-primary"><?= e(format_salary($job['salary_min'], $job['salary_max'])) ?></span><span class="truncate text-ink-muted-48"><?= e($job['location'] ?? '') ?></span>
          </div>
          <div class="flex-1"></div>
          <div class="mt-4 flex items-center justify-between gap-3 border-t border-divider-soft pt-3">
            <?php if ($job['application_id']): ?>
              <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-200">Đã ứng tuyển</span>
              <a href="<?= e(url('/candidate/applications/' . $job['application_id'])) ?>" class="btn btn-ghost btn-sm">Xem hồ sơ</a>
            <?php elseif ($open): ?>
              <span class="text-xs text-ink-muted-48"><?= $job['deadline'] ? 'Hạn nộp: ' . e(format_date($job['deadline'])) : 'Không giới hạn hạn nộp' ?></span>
              <a href="<?= e(url('/jobs/' . $job['id'] . '/apply')) ?>" class="btn btn-primary btn-sm">Ứng tuyển</a>
            <?php else: ?>
              <span class="badge bg-red-50 text-red-700 ring-red-200"><?= $job['status'] === 'open' && $job['deadline'] !== null && $job['deadline'] < date('Y-m-d') ? 'Hết hạn' : 'Đã đóng' ?></span>
              <span class="text-xs text-ink-muted-48">Không còn nhận hồ sơ</span>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
