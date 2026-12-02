<?php

declare(strict_types=1);

namespace App\Model;

final class JobCategory extends Model
{
    public function all(): array
    {
        return $this->fetchAll('SELECT id, name, slug FROM job_categories ORDER BY id');
    }
}
