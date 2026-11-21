<div class="wrap page">
    <div class="page-heading">
        <h1><?= e($title) ?></h1>
        <p>Quản lý vị trí, phòng ban và trạng thái đăng tuyển.</p>
    </div>

    <?php if ($data['notice'] !== null): ?>
        <p class="notice" role="status"><span aria-hidden="true">✓</span> <?= e($data['notice']) ?></p>
    <?php endif; ?>

    <section class="panel" aria-labelledby="job-list-title">
        <div class="panel-heading">
            <div>
                <h2 id="job-list-title">Danh sách vị trí</h2>
                <?php if ($data['jobs'] !== null): ?>
                    <p><?= e(count($data['jobs'])) ?> kết quả</p>
                <?php endif; ?>
            </div>
        </div>
        <form action="<?= e(app_path('/jobs')) ?>" method="get" class="filters">
            <div class="search-field">
                <label for="q">Từ khóa</label>
                <div class="search-input">
                    <input type="search" id="q" name="q" maxlength="150" placeholder="Vị trí, phòng ban hoặc địa điểm" value="<?= e($data['filters']['q']) ?>">
                </div>
            </div>
            <div>
                <label for="job-status">Trạng thái</label>
                <select id="job-status" name="status">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($data['statuses'] as $status => $label): ?>
                        <option value="<?= e($status) ?>" <?= $data['filters']['status'] === $status ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button" type="submit">Tìm kiếm</button>
            <?php if ($data['filters']['q'] !== '' || $data['filters']['status'] !== ''): ?>
                <a class="text-link" href="<?= e(app_path('/jobs?q=&status=')) ?>">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>
        <?php require __DIR__ . '/table.php'; ?>
    </section>
</div>
