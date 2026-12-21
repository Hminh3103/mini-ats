<?php
/**
 * @var array $application
 * @var array $histories
 * @var array $interviews
 */
use App\Model\Interview;
use App\Service\ApplicationService;
use Core\View;

$id = (int) $application['id'];
$canWithdraw = ApplicationService::canWithdraw($application['status']);
$isLink = static fn (?string $value): bool => $value !== null && preg_match('#^https?://#i', $value) === 1;
?>
<main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8">
  <a href="<?= e(url('/candidate/applications')) ?>" class="mb-4 inline-flex items-center gap-1 text-sm text-ink-muted-48 hover:text-primary"><?= icon('arrow-left') ?>Hồ sơ ứng tuyển</a>

  <section class="card mb-6 flex flex-col gap-4 p-6 sm:flex-row sm:items-center">
    <?= \Core\View::partial('partials/company-logo', ['class' => 'flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-divider-soft bg-surface-pearl font-display text-xl font-semibold text-primary', 'name' => $application['company_name'], 'companyId' => $application['company_id'] ?? null, 'logoPath' => $application['company_logo'] ?? null]) ?>
    <div class="min-w-0 flex-1">
      <h1 class="font-display text-xl font-semibold"><a href="<?= e(url('/jobs/' . $application['job_id'])) ?>" class="hover:text-primary"><?= e($application['job_title']) ?></a></h1>
      <p class="text-sm text-ink-muted-80"><?= e($application['company_name']) ?> · Nộp ngày <?= e(format_date($application['created_at'])) ?></p>
    </div>
    <div class="flex items-center gap-2">
      <?= View::partial('partials/status-badge', ['status' => $application['status']]) ?>
      <?php if ($canWithdraw): ?>
        <button type="button" data-dialog-open="withdraw-<?= $id ?>" class="btn btn-ghost-danger btn-sm">Rút hồ sơ</button>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($application['status'] === 'withdrawn' && $application['withdrawn_at']): ?>
    <p class="mb-6 rounded-xl border border-hairline bg-canvas px-4 py-3 text-sm text-ink-muted-80">Bạn đã rút hồ sơ này lúc <?= e(format_datetime($application['withdrawn_at'])) ?>.</p>
  <?php endif; ?>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="space-y-6">
      <section class="card p-6">
        <h2 class="mb-4 font-semibold">Lịch phỏng vấn</h2>
        <?php if ($interviews === []): ?>
          <p class="text-sm text-ink-muted-48">Chưa có lịch phỏng vấn cho hồ sơ này.</p>
        <?php else: ?>
          <div class="space-y-3">
            <?php foreach ($interviews as $interview): ?>
              <div class="rounded-xl border p-4 <?= $interview['status'] === 'scheduled' ? 'border-violet-200 bg-violet-50/50' : 'border-hairline' ?>">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <p class="font-semibold">Vòng <?= (int) $interview['round_no'] ?></p>
                  <span class="badge <?= e(Interview::STATUS_BADGES[$interview['status']] ?? '') ?>"><?= e(Interview::STATUS_LABELS[$interview['status']] ?? $interview['status']) ?></span>
                </div>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                  <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon('clock') ?><span class="sr-only">Thời gian</span></dt><dd><?= e(format_datetime($interview['scheduled_at'])) ?> (<?= (int) $interview['duration_minutes'] ?> phút)</dd></div>
                  <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon($interview['mode'] === 'online' ? 'video' : ($interview['mode'] === 'phone' ? 'phone' : 'pin')) ?><span class="sr-only">Hình thức</span></dt>
                    <dd class="min-w-0"><?= e(Interview::MODES[$interview['mode']] ?? '') ?>
                      <?php if ($interview['location']): ?> ·
                        <?php if ($isLink($interview['location'])): ?>
                          <a href="<?= e($interview['location']) ?>" target="_blank" rel="noopener noreferrer" class="break-all text-primary hover:underline"><?= e($interview['location']) ?></a>
                        <?php else: ?><?= e($interview['location']) ?><?php endif; ?>
                      <?php endif; ?>
                    </dd>
                  </div>
                </dl>
                <?php if ($interview['note']): ?><p class="mt-3 text-sm text-ink-muted-80">Ghi chú: <?= e($interview['note']) ?></p><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="card p-6">
        <h2 class="mb-4 font-semibold">Hồ sơ đã gửi</h2>
        <div class="flex items-center gap-3 rounded-xl border border-hairline p-4">
          <span class="rounded-lg bg-red-50 p-2 text-red-600"><?= icon('file', 'h-5 w-5') ?></span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium"><?= e($application['cv_original_name']) ?></p>
            <p class="text-xs text-ink-muted-48">Bản sao tại thời điểm nộp<?= $application['cv_title'] ? ' · từ CV “' . e($application['cv_title']) . '”' : '' ?></p>
          </div>
          <a href="<?= e(url('/candidate/applications/' . $id . '/cv')) ?>" class="btn btn-ghost btn-sm"><?= icon('download') ?>Tải xuống</a>
        </div>
        <h3 class="mb-2 mt-5 text-sm font-medium">Thư giới thiệu</h3>
        <?php if ($application['cover_letter']): ?>
          <p class="text-sm leading-relaxed text-ink-muted-80"><?= nl2br(e($application['cover_letter'])) ?></p>
        <?php else: ?>
          <p class="text-sm text-ink-muted-48">Không có thư giới thiệu.</p>
        <?php endif; ?>
      </section>
    </div>

    <section class="card h-fit p-6">
      <h2 class="mb-4 font-semibold">Tiến trình</h2>
      <ol class="relative space-y-6 border-l border-hairline pl-6">
        <?php foreach ($histories as $index => $history): ?>
          <li class="relative">
            <span class="absolute -left-[31px] top-0.5 h-3.5 w-3.5 rounded-full border-2 border-canvas <?= $index === 0 ? 'bg-primary' : 'bg-hairline' ?>"></span>
            <?= View::partial('partials/status-badge', ['status' => $history['to_status']]) ?>
            <?php if ($history['note']): ?><p class="mt-1 text-sm"><?= e($history['note']) ?></p><?php endif; ?>
            <p class="text-xs text-ink-muted-48"><?= e(format_datetime($history['created_at'])) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>
</main>

<?php if ($canWithdraw): ?>
  <?= View::partial('partials/withdraw-dialog', ['application' => $application, 'jobTitle' => $application['job_title'], 'returnTo' => '/candidate/applications/' . $id]) ?>
<?php endif; ?>
