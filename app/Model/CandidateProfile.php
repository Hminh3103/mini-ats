<?php

declare(strict_types=1);

namespace App\Model;

final class CandidateProfile extends Model
{
    public function create(int $userId): void
    {
        $this->execute('INSERT INTO candidate_profiles (user_id) VALUES (?)', [$userId]);
    }

    /** Thông tin tài khoản kèm hồ sơ; LEFT JOIN vì tài khoản cũ có thể chưa có dòng candidate_profiles. */
    public function findWithUser(int $userId): ?array
    {
        return $this->fetch(
            "SELECT u.id, u.email, u.full_name, u.phone,
                    p.headline, p.date_of_birth, p.gender, p.address, p.summary
             FROM users u LEFT JOIN candidate_profiles p ON p.user_id = u.id
             WHERE u.id = ? AND u.role = 'candidate'",
            [$userId],
        );
    }

    public function save(int $userId, array $data): void
    {
        $this->execute(
            'INSERT INTO candidate_profiles (user_id, headline, date_of_birth, gender, address, summary)
             VALUES (:user_id, :headline, :date_of_birth, :gender, :address, :summary)
             ON DUPLICATE KEY UPDATE headline = VALUES(headline), date_of_birth = VALUES(date_of_birth),
                 gender = VALUES(gender), address = VALUES(address), summary = VALUES(summary)',
            [
                'user_id' => $userId,
                'headline' => $data['headline'],
                'date_of_birth' => $data['date_of_birth'],
                'gender' => $data['gender'],
                'address' => $data['address'],
                'summary' => $data['summary'],
            ],
        );
    }
}
