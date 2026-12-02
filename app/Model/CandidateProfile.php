<?php

declare(strict_types=1);

namespace App\Model;

final class CandidateProfile extends Model
{
    public function create(int $userId): void
    {
        $this->execute('INSERT INTO candidate_profiles (user_id) VALUES (?)', [$userId]);
    }
}
