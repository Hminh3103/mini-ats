<?php
/**
 * @var int $status
 * @var Throwable|null $debug chỉ có khi APP_DEBUG=true
 */
$messages = [
    403 => ['Bạn không có quyền truy cập trang này', 'Trang này chỉ dành cho vai trò khác, hoặc dữ liệu không thuộc về bạn.'],
    404 => ['Không tìm thấy trang', 'Trang bạn tìm không tồn tại, đã bị xóa hoặc tin tuyển dụng đã ngừng hiển thị.'],
    405 => ['Phương thức không được hỗ trợ', 'Thao tác này không thể thực hiện bằng cách mở trực tiếp đường dẫn.'],
    500 => ['Đã có lỗi xảy ra', 'Hệ thống đang gặp sự cố. Vui lòng thử lại sau ít phút.'],
];
[$heading, $message] = $messages[$status] ?? $messages[500];
$title = $heading;
?>
<main class="mx-auto flex w-full max-w-6xl flex-1 flex-col items-center justify-center px-4 py-20 text-center">
  <p class="font-display text-7xl font-semibold tracking-tight text-primary"><?= (int) $status ?></p>
  <h1 class="mt-4 font-display text-2xl font-semibold"><?= e($heading) ?></h1>
  <p class="mt-2 max-w-md text-sm text-ink-muted-80"><?= e($message) ?></p>
  <div class="mt-6 flex justify-center gap-2">
    <a href="<?= e(url('/')) ?>" class="btn btn-primary">Về trang chủ</a>
    <?php if ($status === 403): ?>
      <form action="<?= e(url('/logout')) ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-secondary">Đăng nhập tài khoản khác</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!empty($debug)): ?>
    <pre class="mt-8 max-w-full overflow-x-auto rounded-xl border border-red-200 bg-red-50 p-4 text-left text-xs text-red-800"><?= e(get_class($debug) . ': ' . $debug->getMessage() . "\n" . $debug->getFile() . ':' . $debug->getLine()) ?></pre>
  <?php endif; ?>
</main>
