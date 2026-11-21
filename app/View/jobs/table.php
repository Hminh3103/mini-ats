<?php $jobs = $data['jobs']; ?>
<?php if ($jobs === null): ?>
    <div class="empty" role="status">
        <strong>Chưa thể tải danh sách vị trí.</strong>
        <p>Vui lòng tải lại trang sau.</p>
    </div>
<?php elseif ($jobs === []): ?>
    <?php $filtered = ($data['filters']['q'] ?? '') !== '' || ($data['filters']['status'] ?? '') !== ''; ?>
    <div class="empty">
        <strong><?= $filtered ? 'Không tìm thấy vị trí phù hợp.' : 'Chưa có vị trí tuyển dụng.' ?></strong>
        <p><?= $filtered ? 'Thử từ khóa khác hoặc xóa bộ lọc.' : 'Tạo vị trí đầu tiên để bắt đầu quản lý tuyển dụng.' ?></p>
        <?php if (!$filtered): ?>
            <a class="text-link" href="<?= e(app_path('/jobs/create')) ?>">Thêm vị trí <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Bảng vị trí tuyển dụng">
        <table>
            <thead>
                <tr>
                    <th scope="col">Vị trí</th>
                    <th scope="col">Phòng ban</th>
                    <th scope="col">Địa điểm</th>
                    <th scope="col">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <th scope="row"><?= e($job['title']) ?></th>
                        <td><?= e(($job['department'] ?? '') !== '' ? $job['department'] : '—') ?></td>
                        <td><?= e(($job['location'] ?? '') !== '' ? $job['location'] : '—') ?></td>
                        <td><span class="status status-<?= e($job['status']) ?>"><?= e($data['statuses'][$job['status']] ?? 'Không xác định') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
