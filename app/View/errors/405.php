<?php
/** @var string $title */
?>
<main class="mx-auto flex w-full max-w-6xl flex-1 flex-col items-center justify-center px-4 py-20 text-center">
  <p class="font-display text-6xl font-semibold text-primary">405</p>
  <h1 class="mt-4 font-display text-2xl font-semibold"><?= e($title) ?></h1>
  <p class="mt-2 text-sm text-ink-muted-48">Phương thức yêu cầu không được hỗ trợ cho đường dẫn này.</p>
  <a href="<?= e(url('/')) ?>"
     class="mt-6 rounded-full bg-primary px-5 py-2 text-sm font-medium text-white transition hover:bg-primary-focus">
    Về trang chủ
  </a>
</main>
