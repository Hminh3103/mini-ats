<?php
/**
 * Flash Message: lấy toàn bộ thông báo tạm thời trong Session rồi xóa ngay,
 * nên mỗi thông báo chỉ hiển thị đúng một lần.
 */
$flashStyles = [
    'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'check', 'status'],
    'error' => ['border-red-200 bg-red-50 text-red-800', 'x', 'alert'],
    'warning' => ['border-amber-200 bg-amber-50 text-amber-800', 'alert', 'alert'],
    'info' => ['border-sky-200 bg-sky-50 text-sky-800', 'info', 'status'],
];
$flashMessages = \Core\Session::pullFlashes();
?>
<?php foreach ($flashMessages as $flash): [$classes, $flashIcon, $role] = $flashStyles[$flash['type']] ?? $flashStyles['info']; ?>
  <div data-flash role="<?= e($role) ?>"
       class="mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-left text-sm <?= e($classes) ?>">
    <?= icon($flashIcon, 'mt-0.5 h-4 w-4 shrink-0') ?>
    <p class="flex-1"><?= e($flash['message']) ?></p>
    <button type="button" data-dismiss aria-label="Đóng thông báo" class="-m-1 rounded-md p-1 opacity-70 hover:opacity-100">
      <?= icon('x') ?>
    </button>
  </div>
<?php endforeach; ?>
