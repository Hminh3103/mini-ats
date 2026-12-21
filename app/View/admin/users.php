<?php
/**
 * @var array $items
 * @var string $q
 * @var string $role
 * @var string $status
 * @var int $page
 * @var int $pages
 */
use App\Service\AdminService;
use Core\View;

$roleBadges = [
    'candidate' => 'bg-gray-100 text-gray-600 ring-gray-200',
    'hr' => 'bg-amber-50 text-amber-700 ring-amber-200',
    'company' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
];
$statusBadges = [
    'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'locked' => 'bg-red-50 text-red-700 ring-red-200',
];
$filters = ['q' => $q, 'role' => $role, 'status' => $status];
// Sau khi khóa/mở khóa thì quay về đúng trang và bộ lọc đang xem.
$query = array_filter($filters + ['page' => $page > 1 ? $page : null], static fn ($v) => $v !== null && $v !== '');
$back = '/admin/users' . ($query ? '?' . http_build_query($query) : '');
?>
<div class="mb-6">
    <h1 class="font-display text-2xl font-semibold tracking-tight">Quản lý tài khoản</h1>
    <p class="mt-1 text-sm text-ink-muted-48">Tất cả tài khoản trên hệ thống. Admin có thể khóa/mở khóa nhưng không thao tác nghiệp vụ thay HR.</p>
</div>

<form action="<?= e(url('/admin/users')) ?>" method="get" class="mb-4 grid gap-3 md:grid-cols-[minmax(0,1fr)_180px_180px_auto]">
    <label for="q" class="sr-only">Tìm tài khoản</label>
    <input id="q" name="q" type="search" value="<?= e($q) ?>" maxlength="100" placeholder="Tìm theo tên hoặc email..." class="form-input">
    <label for="role" class="sr-only">Vai trò</label>
    <select id="role" name="role" class="form-input">
        <option value="">Tất cả vai trò</option>
        <?php foreach (AdminService::ROLE_LABELS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
    </select>
    <label for="status" class="sr-only">Trạng thái</label>
    <select id="status" name="status" class="form-input">
        <option value="">Tất cả trạng thái</option>
        <?php foreach (AdminService::STATUS_LABELS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
    </select>
    <button type="submit" class="btn btn-secondary h-11">Lọc</button>
</form>

<div class="card overflow-x-auto">
    <table class="data-table min-w-[880px]">
        <thead>
            <tr>
                <th scope="col">Tài khoản</th>
                <th scope="col">Vai trò</th>
                <th scope="col">Công ty</th>
                <th scope="col">Ngày tạo</th>
                <th scope="col">Trạng thái</th>
                <th scope="col" class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="6" class="py-8 text-center text-sm text-ink-muted-48">Không có tài khoản phù hợp.</td></tr>
            <?php endif ?>
            <?php foreach ($items as $u): $id = (int) $u['id']; ?>
                <tr>
                    <td><p class="font-medium"><?= e($u['full_name']) ?></p><p class="text-xs text-ink-muted-48"><?= e($u['email']) ?></p></td>
                    <td><span class="badge <?= $roleBadges[$u['role']] ?>"><?= e(AdminService::ROLE_LABELS[$u['role']]) ?></span></td>
                    <td class="text-ink-muted-80"><?= e($u['company_name'] ?? '—') ?></td>
                    <td class="whitespace-nowrap text-ink-muted-80"><?= e(format_date($u['created_at'])) ?></td>
                    <td><span class="badge <?= $statusBadges[$u['status']] ?>"><?= e(AdminService::STATUS_LABELS[$u['status']]) ?></span></td>
                    <td class="text-right">
                        <?php if ($u['role'] === 'admin'): ?>
                            <span class="text-xs text-ink-muted-48">—</span>
                        <?php elseif ($u['status'] === 'locked'): ?>
                            <form action="<?= e(url('/admin/users/' . $id . '/status')) ?>" method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="active">
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn-ghost btn-sm"><?= icon('unlock') ?>Mở khóa</button>
                            </form>
                        <?php else: ?>
                            <button type="button" data-dialog-open="lock-user-<?= $id ?>" class="btn btn-ghost-danger btn-sm"><?= icon('lock') ?>Khóa</button>
                            <dialog id="lock-user-<?= $id ?>" class="modal text-left" aria-labelledby="lock-user-title-<?= $id ?>">
                                <form action="<?= e(url('/admin/users/' . $id . '/status')) ?>" method="post" class="p-6">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="locked">
                                    <input type="hidden" name="back" value="<?= e($back) ?>">
                                    <h2 id="lock-user-title-<?= $id ?>" class="font-display text-lg font-semibold">Khóa tài khoản?</h2>
                                    <p class="mt-2 text-sm text-ink-muted-80">
                                        <strong><?= e($u['full_name']) ?></strong> sẽ bị đăng xuất và không thể đăng nhập cho đến khi được mở khóa.
                                    </p>
                                    <div class="mt-6 flex justify-end gap-2">
                                        <button type="button" data-dialog-close class="btn btn-secondary">Hủy bỏ</button>
                                        <button type="submit" class="btn btn-danger">Khóa tài khoản</button>
                                    </div>
                                </form>
                            </dialog>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>

<?= View::partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'path' => '/admin/users', 'query' => $filters]) ?>
