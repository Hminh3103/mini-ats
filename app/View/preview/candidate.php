<?php
$candidateUrl = app_path('/preview/candidate');
$filters = $data['filters'];
?>
<section class="candidate-hero" aria-labelledby="candidate-title">
    <div class="wrap candidate-hero-inner">
        <div class="candidate-hero-copy">
            <p class="candidate-preview-label">Dữ liệu minh họa</p>
            <h1 id="candidate-title">Tìm việc làm<br> phù hợp với bạn</h1>
            <p>Khám phá cơ hội theo vị trí, công ty và nơi bạn muốn làm việc.</p>
            <form class="candidate-search" action="<?= e($candidateUrl) ?>#find-jobs" method="get">
                <input type="hidden" name="field" value="<?= e($filters['field']) ?>">
                <div class="search-input">
                    <input type="search" id="find-query" name="q" aria-label="Vị trí hoặc công ty" placeholder="Vị trí hoặc công ty" maxlength="150" value="<?= e($filters['q']) ?>">
                </div>
                <select id="find-location" name="location" aria-label="Địa điểm">
                    <option value="">Tất cả địa điểm</option>
                    <?php foreach ($data['locations'] as $location): ?>
                        <option value="<?= e($location) ?>" <?= $filters['location'] === $location ? 'selected' : '' ?>><?= e($location) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Tìm việc</button>
            </form>
        </div>
        <div class="candidate-hero-image" aria-hidden="true"></div>
    </div>
</section>

<div class="wrap candidate-page">
    <div class="candidate-columns">
        <section id="find-jobs" aria-labelledby="results-title">
            <div class="candidate-title-row">
                <div>
                    <h2 id="results-title"><?= $data['filtered'] ? 'Kết quả tìm kiếm' : 'Khám phá việc làm' ?></h2>
                    <p class="muted"><?= e(count($data['jobs'])) ?> vị trí</p>
                </div>
                <?php if ($data['filtered']): ?>
                    <a class="text-link" href="<?= e($candidateUrl) ?>#find-jobs">Xóa bộ lọc</a>
                <?php endif; ?>
            </div>
            <nav class="candidate-chips" aria-label="Lọc theo lĩnh vực">
                <?php foreach (['', ...$data['fields']] as $field): ?>
                    <?php $query = http_build_query([...$filters, 'field' => $field]); ?>
                    <a href="<?= e($candidateUrl . '?' . $query) ?>#find-jobs" <?= $filters['field'] === $field ? 'aria-current="true"' : '' ?>><?= e($field === '' ? 'Tất cả' : $field) ?></a>
                <?php endforeach; ?>
            </nav>

            <?php if ($data['jobs'] === []): ?>
                <div class="panel form-panel">
                    <strong>Không tìm thấy việc làm phù hợp.</strong>
                    <p class="muted">Thử từ khóa khác hoặc bỏ lọc theo địa điểm.</p>
                </div>
            <?php else: ?>
                <div class="candidate-jobs">
                    <?php foreach ($data['jobs'] as $index => [$jobTitle, $company, $initials, $location, $field, $salary, $description]): ?>
                        <article class="panel candidate-card" id="candidate-job-<?= e($index) ?>" aria-labelledby="candidate-title-<?= e($index) ?>">
                            <div class="candidate-card-heading">
                                <span class="company-mark" aria-hidden="true"><?= e($initials) ?></span>
                                <div>
                                    <h3 id="candidate-title-<?= e($index) ?>"><?= e($jobTitle) ?></h3>
                                    <p class="muted"><?= e($company) ?></p>
                                </div>
                            </div>
                            <ul class="candidate-meta" aria-label="Thông tin vị trí">
                                <li><?= e($salary) ?>/tháng</li><li><?= e($location) ?></li>
                            </ul>
                            <details class="candidate-job-detail" <?= count($data['jobs']) === 1 ? 'open' : '' ?>>
                                <summary>Chi tiết việc làm</summary>
                                <p class="muted"><?= e($field) ?> · Hạn ứng tuyển 30/11/2026</p>
                                <p><?= e($description) ?></p>
                                <div class="application-demo">
                                    <div>
                                        <label for="apply-cv-<?= e($index) ?>">CV dùng để ứng tuyển</label>
                                        <select id="apply-cv-<?= e($index) ?>"><option>CV thiết kế sản phẩm.pdf</option></select>
                                    </div>
                                    <div class="actions"><button class="button" type="button" disabled>Ứng tuyển</button><button class="button button-outline" type="button" disabled>Lưu tin</button></div>
                                </div>
                            </details>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="panel candidate-sidebar" aria-labelledby="candidate-space-title">
            <h2 id="candidate-space-title">Không gian ứng viên</h2>
            <nav aria-label="Quản lý hồ sơ ứng viên">
                <a href="#profile">Hồ sơ &amp; CV <span aria-hidden="true">↗</span></a>
                <a href="#saved">Tin đã lưu <span aria-hidden="true">↗</span></a>
                <a href="#applied">Hồ sơ đã nộp <span aria-hidden="true">↗</span></a>
                <a href="#calendar">Lịch phỏng vấn <span aria-hidden="true">↗</span></a>
                <a href="#notifications">Thông báo <span aria-hidden="true">↗</span></a>
            </nav>
        </aside>
    </div>

    <div class="preview-grid candidate-account">
        <section class="panel form-panel" id="saved">
            <h2>Tin đã lưu</h2>
            <p><strong>Chuyên viên thiết kế sản phẩm</strong><br><span class="muted">Studio Mộc · TP. Hồ Chí Minh</span></p>
            <div class="actions"><a class="text-link" href="<?= e($candidateUrl . '?' . http_build_query(['q' => 'Chuyên viên thiết kế sản phẩm'])) ?>#candidate-job-0">Xem tin</a><button class="button button-outline" type="button" disabled>Bỏ lưu</button></div>
        </section>
        <section class="panel form-panel" id="profile">
            <h2>Hồ sơ &amp; CV</h2>
            <p><strong>Nguyễn Minh Anh</strong><br><span class="muted">minhanh@example.com</span></p>
            <details class="preview-entry file-row">
                <summary>CV thiết kế sản phẩm.pdf</summary>
                <p>Nguyễn Minh Anh · Thiết kế giao diện và trải nghiệm người dùng</p>
            </details>
            <div class="actions"><button class="button button-outline" type="button" disabled>Cập nhật hồ sơ</button><button class="button button-outline" type="button" disabled>Tải CV lên</button><button class="button button-outline" type="button" disabled>Xóa CV</button></div>
        </section>
        <section class="panel form-panel full-row" id="applied">
            <h2>Hồ sơ đã nộp</h2>
            <div class="preview-entry detail-row">
                <div><strong>Thiết kế giao diện</strong><p class="muted">Studio Mộc · CV thiết kế sản phẩm.pdf</p></div>
                <span class="status status-open">Mời phỏng vấn</span>
            </div>
            <div class="preview-entry detail-row">
                <div><strong>Thiết kế trải nghiệm người dùng</strong><p class="muted">Northstar · CV thiết kế sản phẩm.pdf</p></div>
                <span class="status status-draft">Chờ xét duyệt</span>
                <button class="button button-outline" type="button" disabled>Rút hồ sơ</button>
            </div>
        </section>
        <section class="panel form-panel" id="calendar">
            <h2>Lịch phỏng vấn</h2>
            <p><strong>Phỏng vấn Thiết kế giao diện</strong><br><span class="muted">09:00 · 25/11/2026 · Trực tuyến</span></p>
        </section>
        <section class="panel form-panel" id="notifications">
            <h2>Thông báo</h2>
            <p><strong>Bạn có lịch phỏng vấn mới</strong><br><span class="muted">Studio Mộc đã gửi lời mời phỏng vấn.</span></p>
            <a class="text-link" href="#calendar">Xem lịch <span aria-hidden="true">→</span></a>
            <button class="button button-outline" type="button" disabled>Đánh dấu đã đọc</button>
        </section>
    </div>
</div>
