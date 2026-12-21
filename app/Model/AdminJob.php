<?php

declare(strict_types=1);

namespace App\Model;

/** Tin đã đăng của mọi công ty (bản nháp không thuộc phạm vi giám sát). */
final class AdminJob extends Model
{
    private const FROM = 'FROM jobs j JOIN companies c ON c.id = j.company_id WHERE j.status <> \'draft\'';

    private const STATUS = [
        'open' => " AND j.status = 'open' AND (j.deadline IS NULL OR j.deadline >= CURDATE())",
        'expired' => " AND j.status = 'open' AND j.deadline < CURDATE()",
        'closed' => " AND j.status = 'closed'",
    ];

    /** @return array{items: array, total: int} */
    public function search(string $q, int $companyId, string $status, int $limit, int $offset): array
    {
        $where = self::STATUS[$status] ?? '';
        $params = [];
        if ($q !== '') {
            $where .= ' AND j.title LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($companyId > 0) {
            $where .= ' AND c.id = ?';
            $params[] = $companyId;
        }
        $total = (int) $this->fetchValue('SELECT COUNT(*) ' . self::FROM . $where, $params);
        // $limit, $offset là số nguyên do Service tính nên ghép thẳng được.
        $items = $this->fetchAll(
            'SELECT j.id, j.title, j.status, j.deadline, j.published_at, c.name AS company_name,
                    (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS total_applications '
            . self::FROM . $where . " ORDER BY j.published_at DESC, j.id DESC LIMIT $limit OFFSET $offset",
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    public function find(int $id): ?array
    {
        return $this->fetch(
            'SELECT j.*, c.name AS company_name ' . str_replace('WHERE', 'WHERE j.id = ? AND', self::FROM),
            [$id],
        );
    }

    public function companies(): array
    {
        return $this->fetchAll('SELECT DISTINCT c.id, c.name ' . self::FROM . ' ORDER BY c.name');
    }

    public function close(int $id): bool
    {
        return $this->execute("UPDATE jobs SET status = 'closed' WHERE id = ? AND status = 'open'", [$id]) === 1;
    }
}
