<?php
/**
 * Logo công ty; khi chưa có ảnh thì hiển thị chữ cái đầu của tên công ty.
 *
 * @var string $class lớp CSS của khung (kích thước, bo góc, viền)
 * @var string $name
 * @var int|string|null $companyId
 * @var string|null $logoPath
 */
$logoUrl = company_logo_url($companyId ?? null, $logoPath ?? null);
?>
<?php if ($logoUrl !== null): ?>
  <div aria-hidden="true" class="<?= e($class) ?> overflow-hidden bg-white p-1"><img src="<?= e($logoUrl) ?>" alt="" loading="lazy" class="h-full w-full object-contain"></div>
<?php else: ?>
  <div aria-hidden="true" class="<?= e($class) ?>"><?= e(initial($name)) ?></div>
<?php endif; ?>
