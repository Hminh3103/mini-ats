<?php
/**
 * @var array $job
 * @var array $similar
 * @var bool $saved
 * @var int|null $application_id
 */
use App\Model\Job;
use Core\Auth;
use Core\View;

$facts = [
    ['money', 'Mức lương', format_salary($job['salary_min'], $job['salary_max'])],
    ['pin', 'Địa điểm', $job['location'] ?: 'Chưa cập nhật'],
    ['briefcase', 'Hình thức', Job::EMPLOYMENT_TYPES[$job['employment_type']] ?? ''],
    ['user', 'Cấp bậc', $job['level'] ? (Job::LEVELS[$job['level']] ?? $job['level']) : 'Không yêu cầu'],
    ['users', 'Số lượng', (int) $job['vacancies'] . ' người'],
    ['clock', 'Hạn nộp', $job['deadline'] ? format_date($job['deadline']) : 'Không giới hạn'],
];

/** Mô tả nhiều dòng: mỗi dòng không rỗng thành một gạch đầu dòng, giống giao diện thiết kế. */
$renderList = static function (?string $text): string {
    $lines = array_filter(array_map(static fn ($l) => trim(ltrim(trim($l), '-•*')), preg_split('/\R/u', (string) $text) ?: []));
    if ($lines === []) {
        return '<p class="text-ink-muted-48">Chưa cập nhật.</p>';
    }
    $items = array_map(static fn ($l) => '<li>' . e($l) . '</li>', $lines);

    return '<ul class="list-disc space-y-1 pl-5">' . implode('', $items) . '</ul>';
};
$isCandidate = Auth::hasRole('candidate');
$isGuest = !Auth::check();
?>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <nav aria-label="Breadcrumb" class="mb-4 text-sm text-ink-muted-48">
    <a href="<?= e(url('/')) ?>" class="hover:text-primary">Việc làm</a>
    <?php if ($job['category_name']): ?>
      <span aria-hidden="true">/</span>
      <a href="<?= e(url('/', ['category' => $job['category_id']])) ?>" class="hover:text-primary"><?= e($job['category_name']) ?></a>
    <?php endif; ?>
  </nav>

  <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
    <div class="space-y-6">
      <section class="card p-6">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
          <?= \Core\View::partial('partials/company-logo', ['class' => 'flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-divider-soft bg-surface-pearl font-display text-2xl font-semibold text-primary', 'name' => $job['company_name'], 'companyId' => $job['company_id'] ?? null, 'logoPath' => $job['company_logo'] ?? null]) ?>
          <div class="min-w-0 flex-1">
            <h1 class="font-display text-2xl font-semibold tracking-tight"><?= e($job['title']) ?></h1>
            <p class="mt-1 text-sm text-ink-muted-80"><a href="<?= e(url('/companies/' . $job['company_id'])) ?>" class="hover:text-primary"><?= e($job['company_name']) ?></a></p>
            <p class="mt-2 text-xs text-ink-muted-48">
              Đăng ngày <?= e(format_date($job['published_at'] ?? $job['created_at'])) ?>
              <?= $job['department'] ? ' · ' . e($job['department']) : '' ?>
              · <?= number_format((int) $job['view_count'], 0, ',', '.') ?> lượt xem
            </p>
          </div>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-divider-soft pt-6 sm:grid-cols-3">
          <?php foreach ($facts as [$factIcon, $label, $value]): ?>
            <div class="flex items-start gap-3">
              <span class="rounded-lg bg-primary/10 p-2 text-primary"><?= icon($factIcon) ?></span>
              <div><dt class="text-xs text-ink-muted-48"><?= e($label) ?></dt><dd class="text-sm font-semibold"><?= e($value) ?></dd></div>
            </div>
          <?php endforeach; ?>
        </dl>
        <div class="mt-6 flex flex-wrap gap-2">
          <?php if ($application_id !== null): ?>
            <a href="<?= e(url('/candidate/applications/' . $application_id)) ?>" class="btn btn-secondary h-11 flex-1 sm:flex-none sm:px-8"><?= icon('check') ?>Đã ứng tuyển · Xem hồ sơ</a>
          <?php elseif ($isCandidate): ?>
            <a href="<?= e(url('/jobs/' . $job['id'] . '/apply')) ?>" class="btn btn-primary h-11 flex-1 sm:flex-none sm:px-8">Ứng tuyển ngay</a>
          <?php elseif ($isGuest): ?>
            <a href="<?= e(url('/login', ['next' => '/jobs/' . $job['id'] . '/apply'])) ?>" class="btn btn-primary h-11 flex-1 sm:flex-none sm:px-8">Đăng nhập để ứng tuyển</a>
          <?php else: ?>
            <p class="text-sm text-ink-muted-48">Chỉ tài khoản ứng viên mới có thể ứng tuyển.</p>
          <?php endif; ?>
          <?= View::partial('partials/save-job-button', ['job' => $job, 'saved' => $saved, 'variant' => 'button']) ?>
        </div>
      </section>

      <section class="card space-y-6 p-6 text-sm leading-relaxed text-ink-muted-80">
        <div>
          <h2 class="mb-2 font-display text-lg font-semibold text-ink">Mô tả công việc</h2>
          <?= $renderList($job['description']) ?>
        </div>
        <div>
          <h2 class="mb-2 font-display text-lg font-semibold text-ink">Yêu cầu ứng viên</h2>
          <?= $renderList($job['requirements']) ?>
        </div>
        <div>
          <h2 class="mb-2 font-display text-lg font-semibold text-ink">Quyền lợi</h2>
          <?= $renderList($job['benefits']) ?>
        </div>
      </section>
    </div>

    <aside class="space-y-6">
      <section class="card p-5">
        <h2 class="font-semibold">Về công ty</h2>
        <p class="mt-1 text-sm font-medium"><a href="<?= e(url('/companies/' . $job['company_id'])) ?>" class="hover:text-primary"><?= e($job['company_name']) ?></a></p>
        <?php if ($job['company_description']): ?>
          <p class="mt-2 text-sm text-ink-muted-80"><?= nl2br(e($job['company_description'])) ?></p>
        <?php endif; ?>
        <dl class="mt-4 space-y-2 text-sm">
          <?php if ($job['company_size']): ?>
            <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon('users') ?><span class="sr-only">Quy mô</span></dt><dd><?= e($job['company_size']) ?></dd></div>
          <?php endif; ?>
          <?php if ($job['company_address']): ?>
            <div class="flex gap-2"><dt class="text-ink-muted-48"><?= icon('pin') ?><span class="sr-only">Địa chỉ</span></dt><dd><?= e($job['company_address']) ?></dd></div>
          <?php endif; ?>
        </dl>
      </section>
      <?php if ($similar): ?>
        <section class="card p-5">
          <h2 class="mb-3 font-semibold">Việc làm tương tự</h2>
          <ul class="space-y-3 text-sm">
            <?php foreach ($similar as $item): ?>
              <li>
                <a href="<?= e(url('/jobs/' . $item['id'])) ?>" class="font-medium hover:text-primary"><?= e($item['title']) ?></a>
                <p class="text-xs text-ink-muted-48"><?= e($item['company_name']) ?> · <?= e(format_salary($item['salary_min'], $item['salary_max'])) ?></p>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>
    </aside>
  </div>
</main>
