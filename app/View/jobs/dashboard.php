<div class="wrap dashboard">
    <section class="hero" aria-labelledby="dashboard-title">
        <div class="hero-copy">
            <h1 id="dashboard-title">Tổng quan<br> tuyển dụng</h1>
            <p>Theo dõi tin đang tuyển, quản lý bản nháp và tạo vị trí mới.</p>
            <div class="actions">
                <a class="button" href="<?= e(app_path('/jobs/create')) ?>"><span aria-hidden="true">+</span> Tạo tin tuyển dụng</a>
                <a class="button button-outline" href="<?= e(app_path('/jobs')) ?>">Xem danh sách</a>
            </div>
        </div>
        <div class="hero-image"></div>
    </section>

    <section class="dashboard-section" aria-labelledby="stats-title">
        <h2 id="stats-title">Tình hình tuyển dụng</h2>
        <div class="metric-grid">
            <?php foreach (['open' => 'Tin đang tuyển', 'draft' => 'Bản nháp', 'closed' => 'Tin đã đóng'] as $status => $label): ?>
                <a class="metric panel" href="<?= e(app_path('/jobs?q=&status=' . $status)) ?>">
                    <span class="metric-icon metric-<?= e($status) ?>" aria-hidden="true"><span></span></span>
                    <span class="metric-label"><?= e($label) ?></span>
                    <strong><?= e($data['jobs'] === null ? '—' : ($data['counts'][$status] ?? 0)) ?></strong>
                    <span class="metric-arrow" aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel dashboard-section" aria-labelledby="recent-title">
        <div class="panel-heading">
            <div>
                <h2 id="recent-title">Vị trí mới nhất</h2>
                <p>Các tin được tạo gần đây.</p>
            </div>
            <a class="text-link" href="<?= e(app_path('/jobs?q=&status=')) ?>">Xem tất cả <span aria-hidden="true">→</span></a>
        </div>
        <?php require __DIR__ . '/table.php'; ?>
    </section>
</div>
<section class="role-band" aria-labelledby="preview-title">
    <div class="wrap role-inner">
        <h2 id="preview-title">Giao diện theo vai trò</h2>
        <p>Xem các luồng nghiệp vụ qua dữ liệu minh họa.</p>
        <div class="role-links">
            <a href="<?= e(app_path('/preview/candidate')) ?>">Ứng viên <span aria-hidden="true">↗</span></a>
            <a href="<?= e(app_path('/preview/recruitment')) ?>">Nhân sự tuyển dụng <span aria-hidden="true">↗</span></a>
            <a href="<?= e(app_path('/preview/company')) ?>">Tài khoản công ty <span aria-hidden="true">↗</span></a>
            <a href="<?= e(app_path('/preview/admin')) ?>">Quản trị viên <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</section>
