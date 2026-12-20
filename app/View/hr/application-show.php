<?php
use App\Model\Application;
use App\Model\Interview;
use App\Service\RecruitmentService;

$base = '/hr/applications/' . $application['id'];
$next = RecruitmentService::TRANSITIONS[$application['status']] ?? [];
$hasScheduled = in_array('scheduled', array_column($interviews, 'status'), true);
$canSchedule = in_array($application['status'], RecruitmentService::SCHEDULABLE, true) && !$hasScheduled;
$field = 'w-full rounded border p-2';
$button = 'rounded border px-4 py-2 font-medium';
?>
<div class="mx-auto max-w-3xl space-y-6 p-4">
    <?= \Core\View::partial('partials/manage-nav') ?>
    <a class="underline" href="<?= e(url('/hr/applications')) ?>">← Danh sách hồ sơ</a>

    <section class="space-y-1">
        <h1 class="text-2xl font-semibold"><?= e($application['full_name']) ?></h1>
        <p><?= e($application['job_title']) ?> ·
            <span class="rounded-full px-2 py-1 text-sm ring-1 <?= e(Application::STATUS_BADGES[$application['status']]) ?>"><?= e(Application::STATUS_LABELS[$application['status']]) ?></span></p>
        <p><?= e($application['email']) ?> <?= e($application['phone']) ?></p>
        <p><a class="underline" href="<?= e(url($base . '/cv')) ?>">Tải CV: <?= e($application['cv_original_name']) ?></a></p>
        <?php if ($application['cover_letter']): ?><p><?= nl2br(e($application['cover_letter'])) ?></p><?php endif ?>
    </section>

    <?php if ($next !== []): ?>
        <section class="flex flex-wrap gap-2">
            <?php foreach ($next as $to): ?>
                <form method="post" action="<?= e(url($base . '/status')) ?>" onsubmit="return confirm('Xác nhận đổi trạng thái?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="<?= e($to) ?>">
                    <button class="<?= $button ?>"><?= e(Application::STATUS_LABELS[$to]) ?></button>
                </form>
            <?php endforeach ?>
        </section>
    <?php endif ?>

    <section class="space-y-3">
        <h2 class="text-lg font-semibold">Phỏng vấn</h2>
        <?php foreach ($interviews as $iv): ?>
            <div class="space-y-2 rounded border p-3">
                <p>Vòng <?= (int) $iv['round_no'] ?> · <?= e(format_datetime($iv['scheduled_at'])) ?> · <?= e(Interview::MODES[$iv['mode']]) ?>
                    · <?= e(Interview::STATUS_LABELS[$iv['status']]) ?></p>
                <?php if ($iv['location']): ?><p><?= e($iv['location']) ?></p><?php endif ?>
                <?php if ($iv['status'] === 'completed'): ?>
                    <p><?= $iv['result'] === 'passed' ? 'Đạt' : 'Không đạt' ?>. <?= e($iv['feedback']) ?></p>
                <?php elseif ($iv['status'] === 'scheduled'): ?>
                    <form class="space-y-2" method="post" action="<?= e(url($base . '/interviews/complete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                        <select class="<?= $field ?>" name="result">
                            <option value="passed">Đạt vòng này</option>
                            <option value="failed">Không đạt vòng này</option>
                        </select>
                        <textarea class="<?= $field ?>" name="feedback" maxlength="2000" placeholder="Nhận xét nội bộ"></textarea>
                        <button class="<?= $button ?>">Lưu kết quả</button>
                    </form>
                    <details>
                        <summary class="cursor-pointer underline">Đổi lịch</summary>
                        <form class="mt-2 space-y-2" method="post" action="<?= e(url($base . '/interviews/reschedule')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                            <input class="<?= $field ?>" type="datetime-local" name="scheduled_at" value="<?= e(date('Y-m-d\TH:i', strtotime($iv['scheduled_at']))) ?>" required>
                            <input class="<?= $field ?>" type="number" name="duration_minutes" min="5" max="600" value="<?= (int) $iv['duration_minutes'] ?>">
                            <select class="<?= $field ?>" name="mode">
                                <?php foreach (Interview::MODES as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $iv['mode'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <input class="<?= $field ?>" name="location" maxlength="255" value="<?= e($iv['location']) ?>" placeholder="Địa điểm / link họp">
                            <textarea class="<?= $field ?>" name="note" maxlength="2000" placeholder="Lời nhắn cho ứng viên"><?= e($iv['note']) ?></textarea>
                            <button class="<?= $button ?>">Lưu lịch mới</button>
                        </form>
                    </details>
                    <form method="post" action="<?= e(url($base . '/interviews/cancel')) ?>" onsubmit="return confirm('Hủy lịch phỏng vấn này?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="interview_id" value="<?= (int) $iv['id'] ?>">
                        <button class="underline">Hủy lịch</button>
                    </form>
                <?php endif ?>
            </div>
        <?php endforeach ?>

        <?php if ($canSchedule): ?>
            <form class="space-y-2" method="post" action="<?= e(url($base . '/interviews')) ?>">
                <?= csrf_field() ?>
                <label class="block">Thời gian
                    <input class="<?= $field . invalid_class('scheduled_at') ?>" type="datetime-local" name="scheduled_at" value="<?= e(old('scheduled_at')) ?>" required></label>
                <?= field_error('scheduled_at') ?>
                <label class="block">Thời lượng (phút)
                    <input class="<?= $field ?>" type="number" name="duration_minutes" min="5" max="600" value="<?= e(old('duration_minutes', '60')) ?>"></label>
                <?= field_error('duration_minutes') ?>
                <label class="block">Hình thức
                    <select class="<?= $field ?>" name="mode">
                        <?php foreach (Interview::MODES as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= old('mode') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select></label>
                <?= field_error('mode') ?>
                <label class="block">Địa điểm / link họp
                    <input class="<?= $field . invalid_class('location') ?>" name="location" maxlength="255" value="<?= e(old('location')) ?>"></label>
                <?= field_error('location') ?>
                <label class="block">Lời nhắn cho ứng viên
                    <textarea class="<?= $field ?>" name="note" maxlength="2000"><?= e(old('note')) ?></textarea></label>
                <?= field_error('note') ?>
                <button class="<?= $button ?>">Đặt lịch</button>
            </form>
        <?php endif ?>
    </section>

    <section>
        <h2 class="text-lg font-semibold">Lịch sử</h2>
        <ul class="text-sm">
            <?php foreach ($histories as $h): ?>
                <li><?= e(format_datetime($h['created_at'])) ?>: <?= e(Application::STATUS_LABELS[$h['to_status']]) ?></li>
            <?php endforeach ?>
        </ul>
    </section>
</div>
