<?php
/**
 * Trang chủ: bộ lọc + danh sách việc làm + phân trang.
 *
 * @var array{category_id: ?int, location: ?string, keyword: ?string, page: int} $filters
 * @var list<array{id: int, name: string}> $categories
 * @var list<string> $locations
 * @var list<array<string, mixed>> $jobs
 * @var \Core\Paginator $pagination
 * @var string|null $error
 */
use Core\View;

$fieldClass = 'h-11 w-full rounded-xl border border-hairline bg-canvas px-3 text-sm focus:border-primary-focus focus:outline-none focus:ring-2 focus:ring-primary-focus/30';
?>
<!-- ===================== BỘ LỌC ===================== -->
<section class="border-b border-hairline bg-canvas">
  <div class="mx-auto max-w-6xl px-4 py-6">
    <h1 class="mb-4 font-display text-2xl font-semibold tracking-tight sm:text-3xl">
      Tìm công việc phù hợp với bạn
    </h1>

    <form action="<?= e(url('/')) ?>" method="get"
          class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_1fr_2fr_auto]">
      <label class="sr-only" for="category">Ngành nghề</label>
      <select id="category" name="category" class="<?= $fieldClass ?>">
        <option value="">Tất cả ngành nghề</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category['id']) ?>"
            <?= (int) $category['id'] === $filters['category_id'] ? 'selected' : '' ?>>
            <?= e($category['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label class="sr-only" for="location">Địa điểm làm việc</label>
      <select id="location" name="location" class="<?= $fieldClass ?>">
        <option value="">Tất cả địa điểm</option>
        <?php foreach ($locations as $location): ?>
          <option value="<?= e($location) ?>" <?= $location === $filters['location'] ? 'selected' : '' ?>>
            <?= e($location) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label class="sr-only" for="keyword">Từ khóa</label>
      <input id="keyword" name="q" type="search" maxlength="100"
             value="<?= e($filters['keyword']) ?>"
             placeholder="Vị trí, tên công ty..."
             class="<?= $fieldClass ?> placeholder:text-ink-muted-48">

      <button type="submit"
              class="h-11 rounded-xl bg-primary px-6 text-sm font-medium text-white transition hover:bg-primary-focus">
        Tìm kiếm
      </button>
    </form>
  </div>
</section>

<!-- ===================== NỘI DUNG CHÍNH ===================== -->
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
  <div class="mb-4 flex items-baseline justify-between gap-4">
    <h2 class="font-display text-xl font-semibold">Việc làm mới nhất</h2>
    <?php if ($pagination->total > 0): ?>
      <p class="text-sm text-ink-muted-48">
        Hiển thị <?= e($pagination->from()) ?>–<?= e($pagination->to()) ?> trong <?= e($pagination->total) ?> việc làm
      </p>
    <?php endif; ?>
  </div>

  <?php if ($error !== null): ?>
    <div role="alert" class="rounded-2xl border border-hairline bg-canvas p-6 text-sm text-ink-muted-80">
      <?= e($error) ?>
    </div>
  <?php elseif ($jobs === []): ?>
    <div class="rounded-2xl border border-hairline bg-canvas p-10 text-center">
      <p class="font-semibold">Không tìm thấy việc làm phù hợp.</p>
      <p class="mt-1 text-sm text-ink-muted-48">Hãy thử đổi ngành nghề, địa điểm hoặc từ khóa.</p>
    </div>
  <?php else: ?>
    <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($jobs as $job): ?>
        <?= View::partial('partials/job-card', ['job' => $job]) ?>
      <?php endforeach; ?>
    </ul>

    <?= View::partial('partials/pagination', [
        'paginator' => $pagination,
        'query'     => array_filter([
            'category' => $filters['category_id'],
            'location' => $filters['location'],
            'q'        => $filters['keyword'],
        ], static fn ($v) => $v !== null),
    ]) ?>
  <?php endif; ?>
</main>
