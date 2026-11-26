<?php

declare(strict_types=1);

namespace App\Model;

use Core\Database;

/**
 * Truy vấn bảng job_categories (ngành nghề).
 */
final class JobCategory
{
    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function all(): array
    {
        $stmt = Database::connection()->query(
            'SELECT id, name, slug FROM job_categories ORDER BY name'
        );

        return $stmt->fetchAll();
    }
}
