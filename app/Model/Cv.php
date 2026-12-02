<?php

declare(strict_types=1);

namespace App\Model;

final class Cv extends Model
{
    /** CV của ứng viên kèm số hồ sơ đã dùng CV đó; CV mặc định lên đầu. */
    public function listForCandidate(int $candidateId): array
    {
        return $this->fetchAll(
            'SELECT cv.*, (SELECT COUNT(*) FROM applications a WHERE a.cv_id = cv.id) AS usage_count
             FROM cvs cv WHERE cv.candidate_id = ?
             ORDER BY cv.is_default DESC, cv.created_at DESC, cv.id DESC',
            [$candidateId],
        );
    }

    public function countForCandidate(int $candidateId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM cvs WHERE candidate_id = ?', [$candidateId]);
    }

    /** Tìm CV theo id và chủ sở hữu, để ứng viên không thao tác được CV của người khác. */
    public function findForCandidate(int $id, int $candidateId): ?array
    {
        return $this->fetch('SELECT * FROM cvs WHERE id = ? AND candidate_id = ?', [$id, $candidateId]);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO cvs (candidate_id, title, file_path, original_name, mime_type, file_size, is_default)
             VALUES (:candidate_id, :title, :file_path, :original_name, :mime_type, :file_size, 0)',
            $data,
        );
    }

    public function updateTitle(int $id, string $title): void
    {
        $this->execute('UPDATE cvs SET title = ? WHERE id = ?', [$title, $id]);
    }

    public function replaceFile(int $id, array $file): void
    {
        $this->execute(
            'UPDATE cvs SET file_path = ?, original_name = ?, mime_type = ?, file_size = ? WHERE id = ?',
            [$file['file_path'], $file['original_name'], $file['mime_type'], $file['file_size'], $id],
        );
    }

    /** Bỏ mặc định cũ trước rồi mới đặt mặc định mới để không vi phạm UNIQUE (default_owner_id). */
    public function setDefault(int $id, int $candidateId): void
    {
        $this->execute('UPDATE cvs SET is_default = 0 WHERE candidate_id = ? AND is_default = 1', [$candidateId]);
        $this->execute('UPDATE cvs SET is_default = 1 WHERE id = ? AND candidate_id = ?', [$id, $candidateId]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM cvs WHERE id = ?', [$id]);
    }

    public function newestId(int $candidateId): ?int
    {
        $id = $this->fetchValue(
            'SELECT id FROM cvs WHERE candidate_id = ? ORDER BY created_at DESC, id DESC LIMIT 1',
            [$candidateId],
        );

        return $id === null ? null : (int) $id;
    }
}
