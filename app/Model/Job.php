<?php
declare(strict_types=1);

namespace App\Model;

use Core\Database;

final class Job
{
    public function all(string $keyword = '', string $status = ''): array
    {
        $conditions = [];
        $parameters = [];
        if ($keyword !== '') {
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(title LIKE ? ESCAPE '!' OR department LIKE ? ESCAPE '!' OR location LIKE ? ESCAPE '!')";
            $parameters = [$pattern, $pattern, $pattern];
        }
        if ($status !== '') {
            $conditions[] = 'status = ?';
            $parameters[] = $status;
        }

        $sql = 'SELECT id, title, department, location, status FROM jobs';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $statement = Database::connect()->prepare($sql . ' ORDER BY id DESC');
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function create(array $job): void
    {
        $statement = Database::connect()->prepare(
            'INSERT INTO jobs (title, department, location, status, description)
             VALUES (:title, :department, :location, :status, :description)'
        );
        $statement->execute($job);
    }
}
