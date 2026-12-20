<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Application;
use App\Model\ApplicationStatusHistory;
use App\Model\Cv;
use App\Model\Interview;
use App\Model\Job;
use App\Model\User;
use Core\Database;
use Core\Storage;
use PDOException;

final class ApplicationService
{
    /**
     * Trạng thái còn cho ứng viên rút hồ sơ: chưa có kết quả cuối cùng.
     * Hồ sơ đã Đạt / Không đạt / Đã rút thì không rút được nữa.
     */
    public const WITHDRAWABLE = ['pending', 'reviewing', 'interview'];

    public const COVER_LETTER_MAX = 3000;
    public const NOTE_MAX = 500;
    public const PER_PAGE = 10;

    public function __construct(
        private readonly Application $applications = new Application(),
        private readonly ApplicationStatusHistory $histories = new ApplicationStatusHistory(),
        private readonly Job $jobs = new Job(),
        private readonly Cv $cvs = new Cv(),
        private readonly Interview $interviews = new Interview(),
        private readonly User $users = new User(),
        private readonly NotificationService $notifier = new NotificationService(),
    ) {
    }

    public static function canWithdraw(string $status): bool
    {
        return in_array($status, self::WITHDRAWABLE, true);
    }

    /** @return array<string, string> lỗi theo trường */
    public static function validateApplyInput(int $cvId, string $coverLetter): array
    {
        $errors = [];
        if ($cvId <= 0) {
            $errors['cv_id'] = 'Vui lòng chọn CV để ứng tuyển.';
        }
        if (mb_strlen($coverLetter) > self::COVER_LETTER_MAX) {
            $errors['cover_letter'] = 'Thư giới thiệu tối đa ' . number_format(self::COVER_LETTER_MAX, 0, ',', '.') . ' ký tự.';
        }

        return $errors;
    }

    /**
     * Dữ liệu cho form ứng tuyển. Ném ServiceException nếu tin không còn nhận hồ sơ;
     * trả về 'application_id' nếu ứng viên đã nộp vào tin này.
     */
    public function prepareApply(int $jobId, int $candidateId): array
    {
        $job = $this->jobs->findVisible($jobId);
        if ($job === null) {
            throw new ServiceException('Tin tuyển dụng không tồn tại hoặc đã ngừng nhận hồ sơ.');
        }

        return [
            'job' => $job,
            'application_id' => $this->applications->findIdByJobAndCandidate($jobId, $candidateId),
            'cvs' => $this->cvs->listForCandidate($candidateId),
        ];
    }

    /** Nộp hồ sơ; trả về id hồ sơ mới. */
    public function apply(int $jobId, int $candidateId, int $cvId, string $coverLetter): int
    {
        $errors = self::validateApplyInput($cvId, $coverLetter);
        $cv = $cvId > 0 ? $this->cvs->findForCandidate($cvId, $candidateId) : null;
        if (!isset($errors['cv_id']) && $cv === null) {
            $errors['cv_id'] = 'CV đã chọn không tồn tại.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        if (!Storage::exists($cv['file_path'])) {
            throw new ServiceException('Không tìm thấy tệp của CV đã chọn. Vui lòng tải lại CV.');
        }

        // Sao chép CV trước: hồ sơ giữ bản tại thời điểm nộp dù ứng viên sửa/xóa CV sau này.
        $snapshot = Storage::copy($cv['file_path'], 'applications');
        try {
            return Database::transaction(function () use ($jobId, $candidateId, $cv, $coverLetter, $snapshot): int {
                $job = $this->jobs->lockVisible($jobId);
                if ($job === null) {
                    throw new ServiceException('Tin tuyển dụng đã đóng hoặc hết hạn nộp hồ sơ.');
                }
                if ($this->applications->findIdByJobAndCandidate($jobId, $candidateId) !== null) {
                    throw new ServiceException('Bạn đã ứng tuyển vị trí này rồi.');
                }

                $applicationId = $this->applications->create([
                    'job_id' => $jobId,
                    'candidate_id' => $candidateId,
                    'cv_id' => (int) $cv['id'],
                    'cv_file_path' => $snapshot,
                    'cv_original_name' => $cv['original_name'],
                    'cover_letter' => $coverLetter !== '' ? $coverLetter : null,
                ]);
                $this->histories->add($applicationId, null, 'pending', $candidateId, 'Ứng viên nộp hồ sơ.');

                $candidate = $this->users->find($candidateId);
                $this->notifier->notify(
                    $candidateId,
                    'application_submitted',
                    'Nộp hồ sơ thành công',
                    "Bạn đã ứng tuyển vị trí {$job['title']}.",
                    '/candidate/applications/' . $applicationId,
                );
                $this->notifier->notifyCompany(
                    (int) $job['company_id'],
                    'application_received',
                    'Hồ sơ ứng tuyển mới',
                    ($candidate['full_name'] ?? 'Ứng viên') . " vừa ứng tuyển vị trí {$job['title']}.",
                    '/hr/applications/' . $applicationId,
                );

                return $applicationId;
            });
        } catch (PDOException $e) {
            Storage::delete($snapshot);
            // UNIQUE (job_id, candidate_id) chặn trường hợp bấm gửi hai lần đồng thời.
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ServiceException('Bạn đã ứng tuyển vị trí này rồi.');
            }
            throw $e;
        } catch (\Throwable $e) {
            Storage::delete($snapshot);
            throw $e;
        }
    }

    /** @return array{items: array, counts: array<string, int>, total: int, page: int, pages: int, status: ?string} */
    public function listForCandidate(int $candidateId, string $status, int $page): array
    {
        $status = array_key_exists($status, Application::STATUS_LABELS) ? $status : null;
        $counts = $this->applications->countByStatus($candidateId);
        $total = $status === null ? array_sum($counts) : ($counts[$status] ?? 0);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        return [
            'items' => $this->applications->listForCandidate($candidateId, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'counts' => $counts,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'status' => $status,
        ];
    }

    public function detailForCandidate(int $applicationId, int $candidateId): ?array
    {
        $application = $this->applications->findForCandidate($applicationId, $candidateId);
        if ($application === null) {
            return null;
        }

        return [
            'application' => $application,
            'histories' => $this->histories->listForApplication($applicationId),
            // Nhận xét phỏng vấn là nội bộ của nhà tuyển dụng.
            'interviews' => array_map(
                static fn (array $i): array => array_replace($i, ['feedback' => null]),
                $this->interviews->listForApplication($applicationId),
            ),
        ];
    }

    /** Rút hồ sơ: đổi trạng thái, ghi lịch sử, hủy lịch phỏng vấn còn hẹn và báo cho công ty. */
    public function withdraw(int $applicationId, int $candidateId, string $note): void
    {
        $note = trim($note);
        if (mb_strlen($note) > self::NOTE_MAX) {
            throw new ValidationException(['note' => 'Ghi chú tối đa ' . self::NOTE_MAX . ' ký tự.']);
        }

        Database::transaction(function () use ($applicationId, $candidateId, $note): void {
            $application = $this->applications->lockForCandidate($applicationId, $candidateId);
            if ($application === null) {
                throw new ServiceException('Không tìm thấy hồ sơ ứng tuyển.');
            }
            if (!self::canWithdraw($application['status'])) {
                throw new ServiceException(
                    'Hồ sơ ở trạng thái "' . Application::STATUS_LABELS[$application['status']] . '" nên không thể rút.',
                );
            }

            $this->applications->markWithdrawn($applicationId);
            $this->histories->add(
                $applicationId,
                $application['status'],
                'withdrawn',
                $candidateId,
                $note !== '' ? $note : 'Ứng viên rút hồ sơ.',
            );
            $cancelled = $this->interviews->cancelScheduled($applicationId);

            $candidate = $this->users->find($candidateId);
            $message = ($candidate['full_name'] ?? 'Ứng viên') . " đã rút hồ sơ ứng tuyển vị trí {$application['job_title']}.";
            if ($cancelled > 0) {
                $message .= " $cancelled lịch phỏng vấn đã được hủy tự động.";
            }
            $this->notifier->notifyCompany(
                (int) $application['company_id'],
                'application_withdrawn',
                'Ứng viên rút hồ sơ',
                $message,
                '/hr/applications/' . $applicationId,
            );
        });
    }

    /** Bản sao CV đã nộp của hồ sơ thuộc ứng viên (để tải xuống). */
    public function submittedCv(int $applicationId, int $candidateId): ?array
    {
        $application = $this->applications->findForCandidate($applicationId, $candidateId);
        if ($application === null || !Storage::exists($application['cv_file_path'])) {
            return null;
        }

        return $application;
    }
}
