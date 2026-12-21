<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Job;

final class AdminJobService
{
    public const PER_PAGE = 10;
    public const STATUS_LABELS = ['open' => 'Đang tuyển', 'expired' => 'Hết hạn', 'closed' => 'Đã đóng'];

    public function __construct(
        private readonly Job $jobs = new Job(),
        private readonly NotificationService $notifier = new NotificationService(),
    ) {
    }

    public function list(string $q, int $companyId, string $status, int $page): array
    {
        $q = mb_substr($q, 0, 100);
        $status = array_key_exists($status, self::STATUS_LABELS) ? $status : '';
        $page = min(max(1, $page), 100000);
        $result = $this->jobs->searchPublished($q, $companyId, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->jobs->searchPublished($q, $companyId, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        }

        return $result + [
            'page' => $page, 'pages' => $pages, 'q' => $q, 'companyId' => $companyId,
            'status' => $status, 'companies' => $this->jobs->companiesWithPublished(),
        ];
    }

    public function find(int $id): ?array
    {
        return $this->jobs->findPublished($id);
    }

    public function close(int $id): void
    {
        $job = $this->jobs->findPublished($id);
        if ($job === null || !$this->jobs->close($id)) {
            throw new ServiceException('Tin không tồn tại hoặc đã đóng.');
        }
        $this->notifier->notifyCompany((int) $job['company_id'], 'job_closed_by_admin', 'Tin bị quản trị viên đóng',
            "Tin \"{$job['title']}\" đã bị đóng.", '/hr/jobs');
    }
}
