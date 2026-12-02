<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\FavoriteJob;
use App\Model\Job;

final class FavoriteJobService
{
    public function __construct(
        private readonly FavoriteJob $favorites = new FavoriteJob(),
        private readonly Job $jobs = new Job(),
    ) {
    }

    /**
     * Lưu hoặc bỏ lưu tin. Chỉ lưu được tin đang công khai; bỏ lưu thì luôn được
     * (kể cả tin đã đóng/hết hạn còn nằm trong danh sách).
     *
     * @param bool|null $save true = lưu, false = bỏ lưu, null = đảo trạng thái hiện tại
     * @return bool trạng thái sau thao tác (true = đang được lưu)
     */
    public function toggle(int $candidateId, int $jobId, ?bool $save = null): bool
    {
        $isSaved = $this->favorites->exists($candidateId, $jobId);
        $save ??= !$isSaved;

        if (!$save) {
            $this->favorites->remove($candidateId, $jobId);

            return false;
        }
        if ($isSaved) {
            return true;
        }
        if ($this->jobs->findVisible($jobId) === null) {
            throw new ServiceException('Tin tuyển dụng không tồn tại hoặc đã ngừng nhận hồ sơ.');
        }
        $this->favorites->add($candidateId, $jobId);

        return true;
    }

    public function listForCandidate(int $candidateId): array
    {
        return $this->favorites->listForCandidate($candidateId);
    }
}
