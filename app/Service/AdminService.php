<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Application;
use App\Model\Company;
use App\Model\Job;
use App\Model\User;

/** Tổng quan hệ thống và quản lý tài khoản của Admin. */
final class AdminService
{
    public const PER_PAGE = 15;
    public const ROLE_LABELS = ['candidate' => 'Ứng viên', 'company' => 'Công ty', 'hr' => 'HR', 'admin' => 'Admin'];
    public const STATUS_LABELS = ['active' => 'Hoạt động', 'locked' => 'Đã khóa'];

    public function __construct(
        private readonly User $users = new User(),
        private readonly Company $companies = new Company(),
        private readonly Job $jobs = new Job(),
        private readonly Application $applications = new Application(),
    ) {
    }

    public function dashboard(): array
    {
        $roles = $this->users->countByRole();

        return [
            'users' => array_sum($roles),
            'newUsers' => $this->users->countCreatedSince(7),
            'companies' => $this->companies->countAll(),
            'pendingCount' => $this->companies->countByStatus('pending'),
            'openJobs' => $this->jobs->openStats(),
            'applications' => $this->applications->countAll(),
            'newApplications' => $this->applications->countSince(30),
            'pendingList' => $this->companies->oldestPending(5),
            'roleShares' => self::roleShares($roles),
        ];
    }

    /**
     * Tỉ lệ % của từng vai trò cho thanh phân bố tài khoản.
     * Vai trò có tài khoản luôn hiện tối thiểu 1% để thanh không biến mất khi số lượng quá nhỏ.
     */
    public static function roleShares(array $counts): array
    {
        $total = array_sum($counts);
        $shares = [];
        foreach ($counts as $role => $count) {
            $percent = $total > 0 ? (int) round($count * 100 / $total) : 0;
            $shares[$role] = ['count' => (int) $count, 'percent' => $count > 0 ? max(1, $percent) : 0];
        }

        return $shares;
    }

    /** Bỏ các giá trị lọc không hợp lệ thay vì báo lỗi, giống bộ lọc tin tuyển dụng. */
    public static function normalizeUserFilters(string $q, string $role, string $status, int $page): array
    {
        return [
            'q' => mb_substr($q, 0, 100),
            'role' => array_key_exists($role, self::ROLE_LABELS) ? $role : '',
            'status' => array_key_exists($status, self::STATUS_LABELS) ? $status : '',
            'page' => min(max(1, $page), 100000),
        ];
    }

    public function users(string $q, string $role, string $status, int $page): array
    {
        $f = self::normalizeUserFilters($q, $role, $status, $page);
        $search = fn (int $p): array => $this->users->searchForAdmin($f['q'], $f['role'], $f['status'], self::PER_PAGE, ($p - 1) * self::PER_PAGE);
        $result = $search($f['page']);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));
        if ($f['page'] > $pages) {
            $f['page'] = $pages;
            $result = $search($pages);
        }

        return $result + $f + ['pages' => $pages];
    }

    public function setUserStatus(int $id, string $status): void
    {
        if (!array_key_exists($status, self::STATUS_LABELS) || !$this->users->setStatusByAdmin($id, $status)) {
            throw new ServiceException('Không đổi được trạng thái tài khoản này.');
        }
    }
}
