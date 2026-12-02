<?php
/** @var string $status trạng thái hồ sơ ứng tuyển */
use App\Model\Application;
?>
<span class="badge <?= e(Application::STATUS_BADGES[$status] ?? 'bg-gray-100 text-gray-600 ring-gray-200') ?>"><?= e(Application::STATUS_LABELS[$status] ?? $status) ?></span>
