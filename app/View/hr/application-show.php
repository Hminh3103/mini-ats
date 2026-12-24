<?php
/**
 * @var array $application
 * @var array $histories
 * @var array $interviews
 */
use App\Model\Application;
use App\Model\Interview;
use App\Service\RecruitmentService;
use Core\View;

$base = '/hr/applications/' . $application['id'];
$next = RecruitmentService::TRANSITIONS[$application['status']] ?? [];
$hasScheduled = in_array('scheduled', array_column($interviews, 'status'), true);
$canSchedule = in_array($application['status'], RecruitmentService::SCHEDULABLE, true) && !$hasScheduled;
$contact = implode(' · ', array_filter([$application['email'], $application['phone']]));
$isLink = static fn (?string $value): bool => $value !== null && preg_match('#^https?://#i', $value) === 1;
?>
<div class="mx-auto w-full max-w-6xl">
  <a href="<?= e(url('/hr/applications')) ?>" class="mb-4 inline-flex items-center gap-1 text-sm text-ink-muted-48 hover:text-primary"><?= icon('arrow-left') ?>Hồ sơ ứng tuyển</a>

  <section class="card mb-6 flex flex-col gap-4 p-6 sm:flex-row sm:items-center">
    <div class="min-w-0 flex-1 space-y-1">
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($application['full_name']) ?></h1>
        <?= View::partial('partials/status-badge', ['status' => $application['status']]) ?>
      </div>
      <p class="text-sm text-ink-muted-80"><?= e($application['job_title']) ?> · Nộp ngày <?= e(format_date($application['created_at'])) ?></p>
      <p class="text-sm text-ink-muted-48"><?= e($contact) ?></p>
    </div>
    <?php if ($next !== []): ?>
      <div class="flex flex-wrap gap-2">
        <?php foreach ($next as $to): ?>
          <form method="post" action="<?= e(url($base . '/status')) ?>" onsubmit="return confirm('Xác nhận đổi trạng thái?')">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= e($to) ?>">
            <button type="submit" class="btn <?= $to === 'rejected' ? 'btn-ghost-danger' : 'btn-primary' ?>"><?= e(Application::STATUS_LABELS[$to]) ?></button>
          </form>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </section>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="space-y-6">
      <section class="card p-6">
        <h2 class="mb-4 font-semibold">Hồ sơ đã nộp</h2>
        <div class="flex items-center gap-3 rounded-xl border border-hairline p-4">
          <span class="rounded-lg bg-red-50 p-2 text-red-600"><?= icon('file', 'h-5 w-5') ?></span>
          <p class="min-w-0 flex-1 truncate text-sm font-medium"><?= e($application['cv_original_name']) ?></p>
          <a href="<?= e(url($base . '/cv')) ?>" class="btn btn-ghost btn-sm"><?= icon('download') ?>Tải CV</a>
        </div>
        <h3 class="mb-2 mt-5 text-sm font-medium">Thư giới thiệu</h3>
        <?php if ($application['cover_letter']): ?>
          <p class="text-sm leading-relaxed text-ink-muted-80"><?= nl2br(e($application['cover_letter'])) ?></p>
        <?php else: ?>
          <p class="text-sm text-ink-muted-48">Không có thư giới thiệu.</p>
        <?php endif ?>
      </section>

      <section class="card p-6">
        <h2 class="mb-4 font-semibold">Phỏng vấn</h2>
        <?php if ($interviews === []): ?>
          <p class="text-sm text-ink-muted-48">Chưa có lịch phỏng vấn cho hồ sơ này.</p>
        <?php endif ?>
        <div class="space-y-3">
          <?php foreach ($interviews as $iv): $scheduled = $iv['status'] === 'scheduled'; ?>
            <div class="rounded-xl border p-4 <?= $scheduled ? 'border-violet-200 bg-violet-50/50' : 'border-hairline' ?>">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold">Vòng <?= (int) $iv['round_no'] ?></p>
                <span class="badge <?= e(Interview::STATUS_BADGES[$iv['status']] ?? '') ?>"><?= e(Interview::STATUS_LABELS[$iv['status']]) ?></span>
              </div>
              <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon('clock') ?><span class="sr-only">Thời gian</span></dt><dd><?= e(format_datetime($iv['scheduled_at'])) ?> (<?= (int) $iv['duration_minutes'] ?> phút)</dd></div>
                <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon($iv['mode'] === 'online' ? 'video' : ($iv['mode'] === 'phone' ? 'phone' : 'pin')) ?><span class="sr-only">Hình thức</span></dt>
                  <dd class="min-w-0"><?= e(Interview::MODES[$iv['mode']]) ?>
                    <?php if ($iv['location']): ?> ·
                      <?php if ($isLink($iv['location'])): ?>
                        <a href="<?= e($iv['location']) ?>" target="_blank" rel="noopener noreferrer" class="break-all text-primary hover:underline"><?= e($iv['location']) ?></a>
                      <?php else: ?><?= e($iv['location']) ?><?php endif ?>
                    <?php endif ?>
                  </dd>
                </div>
              </dl>
              <?php if ($iv['status'] === 'completed'): $passed = $iv['result'] === 'passed'; ?>
                <p class="mt-3 text-sm text-ink-muted-80"><span class="font-medium <?= $passed ? 'text-emerald-700' : 'text-red-700' ?>"><?= $passed ? 'Đạt' : 'Không đạt' ?></span><?= $iv['feedback'] ? ' · ' . nl2br(e($iv['feedback'])) : '' ?></p>
              <?php elseif ($scheduled): ?>
                <form class="mt-4 space-y-4 border-t border-hairline pt-4" method="post" action="<?= e(url($base . '/interviews/complete')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                  <div>
                    <label for="result" class="form-label">Kết quả</label>
                    <select id="result" class="form-input" name="result">
                      <option value="passed">Đạt vòng này</option>
                      <option value="failed">Không đạt vòng này</option>
                    </select>
                  </div>
                  <div>
                    <label for="feedback" class="form-label">Nhận xét nội bộ</label>
                    <textarea id="feedback" class="form-textarea" name="feedback" maxlength="2000"></textarea>
                  </div>
                  <div class="flex justify-end"><button type="submit" class="btn btn-primary">Lưu kết quả</button></div>
                </form>
                <details class="mt-4 border-t border-hairline pt-4">
                  <summary class="cursor-pointer text-sm font-medium text-primary">Đổi lịch</summary>
                  <form class="mt-4 space-y-4" method="post" action="<?= e(url($base . '/interviews/reschedule')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                    <?= View::partial('partials/interview-fields', ['interview' => $iv]) ?>
                    <div class="flex justify-end"><button type="submit" class="btn btn-primary">Lưu lịch mới</button></div>
                  </form>
                </details>
                <form class="mt-4 flex justify-end border-t border-hairline pt-4" method="post" action="<?= e(url($base . '/interviews/cancel')) ?>" onsubmit="return confirm('Hủy lịch phỏng vấn này?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                  <button type="submit" class="btn btn-ghost-danger btn-sm">Hủy lịch</button>
                </form>
              <?php endif ?>
            </div>
          <?php endforeach ?>
        </div>

        <?php if ($canSchedule): ?>
          <form class="mt-5 space-y-4 border-t border-hairline pt-4" method="post" action="<?= e(url($base . '/interviews')) ?>">
            <?= csrf_field() ?>
            <h3 class="text-sm font-medium">Đặt lịch phỏng vấn</h3>
            <?= View::partial('partials/interview-fields', ['interview' => null]) ?>
            <div class="flex justify-end"><button type="submit" class="btn btn-primary">Đặt lịch</button></div>
          </form>
        <?php endif ?>
      </section>
    </div>

    <section class="card h-fit p-6">
      <h2 class="mb-4 font-semibold">Lịch sử</h2>
      <ol class="relative space-y-6 border-l border-hairline pl-6">
        <?php foreach ($histories as $index => $h): ?>
          <li class="relative">
            <span class="absolute -left-[31px] top-0.5 h-3.5 w-3.5 rounded-full border-2 border-canvas <?= $index === 0 ? 'bg-primary' : 'bg-hairline' ?>"></span>
            <?= View::partial('partials/status-badge', ['status' => $h['to_status']]) ?>
            <p class="mt-1 text-xs text-ink-muted-48"><?= e(format_datetime($h['created_at'])) ?></p>
          </li>
        <?php endforeach ?>
      </ol>
    </section>
  </div>
</div>
