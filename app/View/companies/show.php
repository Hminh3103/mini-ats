<?php
/**
 * @var array $company
 * @var array $jobs
 * @var array<int, int> $applied job_id => application_id của ứng viên đang đăng nhập
 */
use Core\Auth;
use Core\View;

$isCandidate = Auth::hasRole('candidate');
$isGuest = !Auth::check();
$subtitle = implode(' · ', array_filter([$company['industry'], $company['company_size']]));
$contacts = array_filter([
    'Địa chỉ' => $company['address'],
    'Email' => $company['email'],
    'Điện thoại' => $company['phone'],
]);
?>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <section class="card overflow-hidden">
    <div class="h-28 bg-gradient-to-r from-primary to-primary-on-dark sm:h-36"></div>
    <div class="px-6 pb-6">
      <?php // Chỉ logo lấn lên dải màu; tên công ty nằm dưới dải để chữ tối không bị đè lên nền xanh. ?>
      <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
        <?= View::partial('partials/company-logo', ['class' => '-mt-10 flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border-4 border-canvas bg-surface-pearl font-display text-3xl font-semibold text-primary shadow-sm', 'name' => $company['name'], 'companyId' => $company['id'], 'logoPath' => $company['logo_path']]) ?>
        <div class="min-w-0 flex-1 sm:pt-3">
          <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($company['name']) ?></h1>
          <?php if ($subtitle !== ''): ?>
            <p class="text-sm text-ink-muted-48"><?= e($subtitle) ?></p>
          <?php endif; ?>
        </div>
        <?php if ($company['website']): ?>
          <a href="<?= e($company['website']) ?>" rel="noopener noreferrer" target="_blank" class="btn btn-secondary self-start sm:mt-3"><?= icon('globe') ?>Website</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
    <section>
      <h2 class="mb-3 font-display text-lg font-semibold">Đang tuyển (<?= count($jobs) ?>)</h2>
      <?php if ($jobs === []): ?>
        <div class="card p-8 text-center text-sm text-ink-muted-48">Công ty hiện chưa có tin tuyển dụng nào đang mở.</div>
      <?php else: ?>
        <ul class="space-y-3">
          <?php foreach ($jobs as $job): ?>
            <?php $applicationId = $applied[(int) $job['id']] ?? null; ?>
            <li class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-center">
              <div class="min-w-0 flex-1">
                <a href="<?= e(url('/jobs/' . $job['id'])) ?>" class="font-semibold hover:text-primary"><?= e($job['title']) ?></a>
                <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted-48">
                  <span class="font-semibold text-primary"><?= e(format_salary($job['salary_min'], $job['salary_max'])) ?></span>
                  <?php if ($job['location']): ?><span><?= e($job['location']) ?></span><?php endif; ?>
                  <span>Hạn: <?= $job['deadline'] ? e(format_date($job['deadline'])) : 'Không giới hạn' ?></span>
                </p>
              </div>
              <?php if ($applicationId !== null): ?>
                <a href="<?= e(url('/candidate/applications/' . $applicationId)) ?>" class="btn btn-secondary btn-sm"><?= icon('check') ?>Đã ứng tuyển</a>
              <?php elseif ($isCandidate): ?>
                <a href="<?= e(url('/jobs/' . $job['id'] . '/apply')) ?>" class="btn btn-primary btn-sm">Ứng tuyển</a>
              <?php elseif ($isGuest): ?>
                <a href="<?= e(url('/login', ['next' => '/jobs/' . $job['id'] . '/apply'])) ?>" class="btn btn-primary btn-sm">Ứng tuyển</a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <aside class="card h-fit p-5 text-sm">
      <h2 class="font-semibold">Giới thiệu</h2>
      <?php if ($company['description']): ?>
        <p class="mt-2 leading-relaxed text-ink-muted-80"><?= nl2br(e($company['description'])) ?></p>
      <?php else: ?>
        <p class="mt-2 text-ink-muted-48">Công ty chưa cập nhật phần giới thiệu.</p>
      <?php endif; ?>
      <?php if ($contacts !== []): ?>
        <dl class="mt-4 space-y-3 border-t border-divider-soft pt-4">
          <?php foreach ($contacts as $label => $value): ?>
            <div>
              <dt class="text-xs text-ink-muted-48"><?= e($label) ?></dt>
              <dd class="break-words"><?= e($value) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>
    </aside>
  </div>
</main>
