<div class="wrap page">
    <div class="page-heading">
        <h1><?= e($title) ?></h1>
        <p>Nhập thông tin công việc và chọn trạng thái cho tin mới.</p>
    </div>

    <div class="form-layout">
        <section class="panel form-panel" aria-labelledby="job-form-title">
            <h2 id="job-form-title">Thông tin vị trí</h2>
            <p class="muted">Các trường có dấu * là bắt buộc.</p>

            <?php if ($data['message'] !== ''): ?>
                <p class="errors" role="alert"><?= e($data['message']) ?></p>
            <?php endif; ?>

            <?php if ($data['errors'] !== []): ?>
                <div class="errors" role="alert">
                    <strong>Vui lòng kiểm tra lại thông tin.</strong>
                    <ul>
                        <?php foreach ($data['errors'] as $field => $error): ?>
                            <li id="<?= e($field) ?>-error"><a href="#<?= e($field) ?>"><?= e($error) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(app_path('/jobs')) ?>" method="post" class="job-form">
                <input type="hidden" name="_token" value="<?= e($data['token']) ?>">

                <?php foreach ([
                    'title' => ['Tên vị trí *', 150, 'Chuyên viên tuyển dụng'],
                    'department' => ['Phòng ban', 100, 'Nhân sự'],
                    'location' => ['Địa điểm', 100, 'TP. Hồ Chí Minh'],
                ] as $field => [$label, $limit, $placeholder]): ?>
                    <div class="<?= $field === 'title' ? 'full-row' : '' ?>">
                        <label for="<?= e($field) ?>"><?= e($label) ?></label>
                        <input id="<?= e($field) ?>" name="<?= e($field) ?>" maxlength="<?= e($limit) ?>"
                               placeholder="<?= e($placeholder) ?>" value="<?= e($data['job'][$field] ?? '') ?>"
                               <?= $field === 'title' ? 'required' : '' ?>
                               <?php if (isset($data['errors'][$field])): ?>aria-invalid="true" aria-describedby="<?= e($field) ?>-error"<?php endif; ?>>
                    </div>
                <?php endforeach; ?>

                <div>
                    <label for="status">Trạng thái *</label>
                    <select id="status" name="status" required
                            <?php if (isset($data['errors']['status'])): ?>aria-invalid="true" aria-describedby="status-error"<?php endif; ?>>
                        <?php if (isset($data['errors']['status'])): ?>
                            <option value="" selected disabled>Chọn trạng thái</option>
                        <?php endif; ?>
                        <?php foreach ($data['statuses'] as $status => $label): ?>
                            <option value="<?= e($status) ?>" <?= ($data['job']['status'] ?? 'draft') === $status ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="full-row">
                    <label for="description">Mô tả công việc</label>
                    <textarea id="description" name="description" rows="6" placeholder="Trách nhiệm, yêu cầu và quyền lợi"
                              <?php if (isset($data['errors']['description'])): ?>aria-invalid="true" aria-describedby="description-error"<?php endif; ?>><?= e($data['job']['description'] ?? '') ?></textarea>
                </div>

                <div class="actions full-row">
                    <button class="button" type="submit">Lưu vị trí</button>
                    <a class="button button-outline" href="<?= e(app_path('/jobs')) ?>">Hủy</a>
                </div>
            </form>
        </section>

        <aside class="panel form-panel" aria-labelledby="status-guide">
            <h2 id="status-guide">Trạng thái của tin</h2>
            <dl class="status-guide">
                <dt><span class="status status-draft">Bản nháp</span></dt>
                <dd>Tin đang được soạn hoặc cần bổ sung thông tin.</dd>
                <dt><span class="status status-open">Đang tuyển</span></dt>
                <dd>Vị trí đang trong đợt tuyển dụng.</dd>
                <dt><span class="status status-closed">Đã đóng</span></dt>
                <dd>Vị trí đã kết thúc đợt tuyển dụng.</dd>
            </dl>
        </aside>
    </div>
</div>
