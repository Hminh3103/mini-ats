<?php
/**
 * Các ô nhập lịch phỏng vấn, dùng chung cho form đặt lịch và đổi lịch.
 *
 * @var array|null $interview lịch đang sửa; null khi đặt lịch mới
 */
use App\Model\Interview;

$scheduledAt = $interview ? date('Y-m-d\TH:i', strtotime($interview['scheduled_at'])) : '';
$mode = old('mode', $interview['mode'] ?? '');
?>
<div class="grid gap-4 sm:grid-cols-2">
  <div>
    <label for="scheduled_at" class="form-label">Thời gian</label>
    <input id="scheduled_at" class="form-input<?= invalid_class('scheduled_at') ?>" type="datetime-local" name="scheduled_at" value="<?= e(old('scheduled_at', $scheduledAt)) ?>" required<?= invalid_attrs('scheduled_at') ?>>
    <?= field_error('scheduled_at') ?>
  </div>
  <div>
    <label for="duration_minutes" class="form-label">Thời lượng (phút)</label>
    <input id="duration_minutes" class="form-input<?= invalid_class('duration_minutes') ?>" type="number" name="duration_minutes" min="5" max="600" value="<?= e((string) old('duration_minutes', $interview['duration_minutes'] ?? '60')) ?>"<?= invalid_attrs('duration_minutes') ?>>
    <?= field_error('duration_minutes') ?>
  </div>
  <div>
    <label for="mode" class="form-label">Hình thức</label>
    <select id="mode" class="form-input<?= invalid_class('mode') ?>" name="mode"<?= invalid_attrs('mode') ?>>
      <?php foreach (Interview::MODES as $key => $label): ?>
        <option value="<?= e($key) ?>" <?= $mode === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach ?>
    </select>
    <?= field_error('mode') ?>
  </div>
  <div>
    <label for="location" class="form-label">Địa điểm / link họp</label>
    <input id="location" class="form-input<?= invalid_class('location') ?>" name="location" maxlength="255" value="<?= e(old('location', $interview['location'] ?? '')) ?>"<?= invalid_attrs('location') ?>>
    <?= field_error('location') ?>
  </div>
  <div class="sm:col-span-2">
    <label for="note" class="form-label">Lời nhắn cho ứng viên</label>
    <textarea id="note" class="form-textarea<?= invalid_class('note') ?>" name="note" maxlength="2000"<?= invalid_attrs('note') ?>><?= e(old('note', $interview['note'] ?? '')) ?></textarea>
    <?= field_error('note') ?>
  </div>
</div>
