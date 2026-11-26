<?php
/**
 * Logo trên cùng, căn giữa của form đăng nhập/đăng ký. Bấm vào để về trang chủ.
 */
$appName = (string) config('app.name', 'Mini ATS');
?>
<div class="mb-6 flex justify-center">
  <a href="<?= e(url('/')) ?>"
     class="rounded-field focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-focus">
    <img src="<?= e(asset('assets/images/Logo-ATS.png')) ?>" alt="<?= e($appName) ?> - Về trang chủ"
         class="h-12 w-auto">
  </a>
</div>
