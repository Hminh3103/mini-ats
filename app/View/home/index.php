<?php
/**
 * @var array $filters bộ lọc đang áp dụng (đã chuẩn hóa)
 * @var bool $restored bộ lọc được khôi phục từ Session
 * @var array $result
 * @var array $categories
 * @var array $locations
 * @var array<string, string> $levels
 * @var array<string, string> $types
 */
use Core\View;

$selectClass = 'h-11 w-full rounded-xl border border-hairline bg-canvas px-3 text-sm focus:border-primary-focus focus:outline-none focus:ring-2 focus:ring-primary-focus/30';
$from = $result['total'] === 0 ? 0 : ($result['page'] - 1) * \App\Service\JobSearchService::PER_PAGE + 1;
$to = min($result['total'], $result['page'] * \App\Service\JobSearchService::PER_PAGE);
$categoryNames = array_column($categories, 'name', 'id');

// Nhãn của từng bộ lọc đang áp dụng, hiển thị dạng "chip".
$chips = [];
if (isset($filters['q'])) { $chips[] = '“' . $filters['q'] . '”'; }
if (isset($filters['category'])) { $chips[] = $categoryNames[$filters['category']] ?? 'Ngành nghề'; }
if (isset($filters['location'])) { $chips[] = $filters['location']; }
if (isset($filters['level'])) { $chips[] = $levels[$filters['level']]; }
if (isset($filters['type'])) { $chips[] = $types[$filters['type']]; }
?>
<section class="border-b border-hairline bg-canvas">
  <div class="mx-auto max-w-6xl px-4 py-6">
    <h1 class="mb-4 font-display text-2xl font-semibold tracking-tight sm:text-3xl">Tìm công việc phù hợp với bạn</h1>

    <form action="<?= e(url('/')) ?>" method="get" class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-[minmax(0,2fr)_repeat(4,minmax(0,1fr))_auto]">
      <div class="col-span-2 lg:col-span-1">
        <label class="sr-only" for="keyword">Từ khóa</label>
        <input id="keyword" name="q" type="search" maxlength="100" placeholder="Vị trí, phòng ban, tên công ty..." value="<?= e($filters['q'] ?? '') ?>"
               class="<?= $selectClass ?> placeholder:text-ink-muted-48">
      </div>

      <div>
        <label class="sr-only" for="category">Ngành nghề</label>
        <select id="category" name="category" class="<?= $selectClass ?>">
          <option value="">Tất cả ngành nghề</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>" <?= ($filters['category'] ?? null) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="sr-only" for="location">Địa điểm làm việc</label>
        <select id="location" name="location" class="<?= $selectClass ?>">
          <option value="">Tất cả địa điểm</option>
          <?php
          // Giữ địa điểm đã lưu trong bộ lọc dù hiện không còn tin nào ở đó.
          $locationOptions = $locations;
          if (isset($filters['location']) && !in_array($filters['location'], $locationOptions, true)) {
              $locationOptions[] = $filters['location'];
          }
          foreach ($locationOptions as $location): ?>
            <option <?= ($filters['location'] ?? null) === $location ? 'selected' : '' ?>><?= e($location) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="sr-only" for="level">Cấp bậc</label>
        <select id="level" name="level" class="<?= $selectClass ?>">
          <option value="">Tất cả cấp bậc</option>
          <?php foreach ($levels as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($filters['level'] ?? null) === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="sr-only" for="type">Hình thức làm việc</label>
        <select id="type" name="type" class="<?= $selectClass ?>">
          <option value="">Mọi hình thức</option>
          <?php foreach ($types as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($filters['type'] ?? null) === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-white transition hover:bg-primary-focus sm:col-span-1 lg:col-span-1">
        <?= icon('search') ?>Tìm kiếm
      </button>
    </form>

    <?php if ($chips): ?>
      <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="inline-flex items-center gap-1 text-ink-muted-48"><?= icon('filter') ?><?= $restored ? 'Bộ lọc đã lưu trong phiên:' : 'Đang lọc:' ?></span>
        <?php foreach ($chips as $chip): ?>
          <span class="rounded-full bg-primary/10 px-3 py-1 text-primary"><?= e($chip) ?></span>
        <?php endforeach; ?>
        <a href="<?= e(url('/', ['reset' => 1])) ?>" class="ml-1 text-ink-muted-80 underline-offset-2 hover:text-primary hover:underline">Xóa bộ lọc</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <div class="mb-4 flex items-baseline justify-between gap-4">
    <h2 class="font-display text-xl font-semibold"><?= $filters ? 'Kết quả tìm kiếm' : 'Việc làm mới nhất' ?></h2>
    <p class="text-sm text-ink-muted-48">
      <?= $result['total'] > 0 ? 'Hiển thị ' . $from . '–' . $to . ' trong ' . number_format($result['total'], 0, ',', '.') . ' việc làm' : '' ?>
    </p>
  </div>

  <?php if ($result['items'] === []): ?>
    <div class="card flex flex-col items-center px-6 py-16 text-center">
      <span class="rounded-full bg-canvas-parchment p-4 text-ink-muted-48"><?= icon('search', 'h-6 w-6') ?></span>
      <p class="mt-4 font-semibold">Không tìm thấy việc làm phù hợp</p>
      <p class="mt-1 text-sm text-ink-muted-48">Hãy thử từ khóa khác hoặc bỏ bớt tiêu chí lọc.</p>
      <?php if ($filters): ?>
        <a href="<?= e(url('/', ['reset' => 1])) ?>" class="btn btn-secondary mt-5">Xóa bộ lọc</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($result['items'] as $job): $jobUrl = url('/jobs/' . $job['id']); ?>
        <li class="flex flex-col rounded-2xl border border-hairline bg-canvas p-5 transition hover:border-primary/40 hover:shadow-md">
          <div class="flex items-start gap-4">
            <?= \Core\View::partial('partials/company-logo', ['class' => 'flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-divider-soft bg-surface-pearl font-display text-xl font-semibold text-primary', 'name' => $job['company_name'], 'companyId' => $job['company_id'] ?? null, 'logoPath' => $job['company_logo'] ?? null]) ?>
            <div class="min-w-0 flex-1">
              <h3 class="line-clamp-2 font-semibold leading-snug"><a href="<?= e($jobUrl) ?>" class="hover:text-primary"><?= e($job['title']) ?></a></h3>
              <p class="mt-1 truncate text-sm text-ink-muted-48"><?= e($job['company_name']) ?></p>
            </div>
            <?= View::partial('partials/save-job-button', ['job' => $job, 'saved' => isset($result['saved'][(int) $job['id']])]) ?>
          </div>
          <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
            <?php if ($job['level']): ?><span class="rounded-full bg-canvas-parchment px-2 py-0.5 text-ink-muted-80"><?= e($levels[$job['level']] ?? $job['level']) ?></span><?php endif; ?>
            <span class="rounded-full bg-canvas-parchment px-2 py-0.5 text-ink-muted-80"><?= e($types[$job['employment_type']] ?? '') ?></span>
            <?php if (isset($result['applied'][(int) $job['id']])): ?><span class="badge bg-emerald-50 text-emerald-700 ring-emerald-200">Đã ứng tuyển</span><?php endif; ?>
          </div>
          <div class="flex-1"></div>
          <div class="mt-4 flex items-center justify-between gap-3 border-t border-divider-soft pt-3 text-sm">
            <span class="font-semibold text-primary"><?= e(format_salary($job['salary_min'], $job['salary_max'])) ?></span>
            <span class="truncate text-ink-muted-48"><?= e($job['location'] ?? '') ?></span>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <?= View::partial('partials/pagination', [
        'page' => $result['page'],
        'pages' => $result['pages'],
        'path' => '/',
        'query' => $filters,
    ]) ?>
  <?php endif; ?>
</main>
