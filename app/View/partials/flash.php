<?php
/**
 * Flash Message: lấy toàn bộ thông báo tạm thời trong Session rồi xóa ngay,
 * nên mỗi thông báo chỉ hiển thị đúng một lần.
 * Hiển thị dạng thông báo nổi ở góc dưới bên phải để không đẩy lệch bố cục trang.
 */
$flashStyles = [
    'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'check', 'status'],
    'error' => ['border-red-200 bg-red-50 text-red-800', 'x', 'alert'],
    'warning' => ['border-amber-200 bg-amber-50 text-amber-800', 'alert', 'alert'],
    'info' => ['border-sky-200 bg-sky-50 text-sky-800', 'info', 'status'],
];
$flashMessages = \Core\Session::pullFlashes();
?>
<?php if ($flashMessages !== []): ?>
  <?php // pointer-events-none ở khung bao để vùng trống giữa các thông báo không chặn thao tác bấm vào trang bên dưới. ?>
  <div data-flash-container class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2">
    <?php foreach ($flashMessages as $flash): [$classes, $flashIcon, $role] = $flashStyles[$flash['type']] ?? $flashStyles['info']; ?>
      <div data-flash role="<?= e($role) ?>"
           class="pointer-events-auto flex items-start gap-3 rounded-xl border px-4 py-3 text-left text-sm shadow-lg <?= e($classes) ?>">
        <?= icon($flashIcon, 'mt-0.5 h-4 w-4 shrink-0') ?>
        <p class="flex-1"><?= e($flash['message']) ?></p>
        <button type="button" data-dismiss aria-label="Đóng thông báo" class="-m-1 rounded-md p-1 opacity-70 hover:opacity-100">
          <?= icon('x') ?>
        </button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
