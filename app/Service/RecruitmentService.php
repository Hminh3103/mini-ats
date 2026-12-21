<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Application;
use App\Model\ApplicationStatusHistory;
use App\Model\Interview;
use Core\Database;
use Core\Storage;

final class RecruitmentService
{
    /** Trạng thái HR được chuyển tay. 'interview' chỉ đạt được bằng cách đặt lịch. */
    public const TRANSITIONS = [
        'pending' => ['reviewing', 'rejected'],
        'reviewing' => ['rejected'],
        'interview' => ['passed', 'rejected'],
    ];
    public const SCHEDULABLE = ['reviewing', 'interview'];
    public const PER_PAGE = 10;
    public const TEXT_MAX = 2000;

    public function __construct(
        private readonly Application $applications = new Application(),
        private readonly ApplicationStatusHistory $histories = new ApplicationStatusHistory(),
        private readonly Interview $interviews = new Interview(),
        private readonly NotificationService $notifier = new NotificationService(),
    ) {
    }

    public function list(int $companyId, string $status, int $page, int $jobId = 0, string $q = ''): array
    {
        $status = array_key_exists($status, Application::STATUS_LABELS) ? $status : null;
        $counts = $this->applications->countByStatusForCompany($companyId, $jobId, $q = mb_substr($q, 0, 100));
        $total = $status === null ? array_sum($counts) : ($counts[$status] ?? 0);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        return [
            'items' => $this->applications->listForCompany($companyId, $status, $jobId, $q, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'counts' => $counts,
            'status' => $status,
            'page' => $page,
            'pages' => $pages,
            'jobId' => $jobId,
            'q' => $q,
        ];
    }

    public function companyInterviews(int $companyId, string $status): array
    {
        return $this->interviews->listForCompany($companyId, array_key_exists($status, Interview::STATUS_LABELS) ? $status : null);
    }

    public function candidateInterviews(int $candidateId): array
    {
        return $this->interviews->listForCandidate($candidateId);
    }

    public function detail(int $applicationId, int $companyId): ?array
    {
        $application = $this->applications->findForCompany($applicationId, $companyId);
        if ($application === null) {
            return null;
        }

        return [
            'application' => $application,
            'histories' => $this->histories->listForApplication($applicationId),
            'interviews' => $this->interviews->listForApplication($applicationId),
        ];
    }

    public function submittedCv(int $applicationId, int $companyId): ?array
    {
        $application = $this->applications->findForCompany($applicationId, $companyId);

        return $application !== null && Storage::exists($application['cv_file_path']) ? $application : null;
    }

    public function changeStatus(int $applicationId, int $companyId, int $userId, string $to): void
    {
        Database::transaction(function () use ($applicationId, $companyId, $userId, $to): void {
            $application = $this->lockOrFail($applicationId, $companyId);
            $from = $application['status'];
            if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
                throw new ServiceException('Không thể chuyển hồ sơ sang trạng thái này.');
            }
            // Có kết quả cuối thì hủy các lịch còn hẹn.
            if ($to === 'passed' || $to === 'rejected') {
                $this->interviews->cancelScheduled($applicationId);
            }
            $this->moveTo($application, $to, $userId);
        });
    }

    /** @return array{0: array<string, string>, 1: array} [lỗi, dữ liệu đã chuẩn hóa] */
    public static function validateInterview(array $input, ?\DateTimeImmutable $now = null): array
    {
        $text = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $errors = [];

        $raw = $text('scheduled_at');
        $at = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw);
        if ($at === false || $at->format('Y-m-d\TH:i') !== $raw) {
            $errors['scheduled_at'] = 'Vui lòng chọn thời gian phỏng vấn.';
        } elseif ($at <= ($now ?? new \DateTimeImmutable())) {
            $errors['scheduled_at'] = 'Thời gian phỏng vấn phải ở tương lai.';
        }
        $duration = $text('duration_minutes');
        if (!ctype_digit($duration) || (int) $duration < 5 || (int) $duration > 600) {
            $errors['duration_minutes'] = 'Thời lượng từ 5 đến 600 phút.';
        }
        $mode = $text('mode');
        if (!array_key_exists($mode, Interview::MODES)) {
            $errors['mode'] = 'Hình thức không hợp lệ.';
        }
        $location = $text('location');
        if ($mode !== 'phone' && $location === '') {
            $errors['location'] = 'Vui lòng nhập địa điểm hoặc link họp.';
        } elseif (mb_strlen($location) > 255) {
            $errors['location'] = 'Tối đa 255 ký tự.';
        }
        $note = $text('note');
        if (mb_strlen($note) > self::TEXT_MAX) {
            $errors['note'] = 'Tối đa ' . self::TEXT_MAX . ' ký tự.';
        }

        return [$errors, [
            'scheduled_at' => $errors === [] ? $at->format('Y-m-d H:i:s') : null,
            'duration_minutes' => (int) $duration,
            'mode' => $mode,
            'location' => $location !== '' ? $location : null,
            'note' => $note !== '' ? $note : null,
        ]];
    }

    public function schedule(int $applicationId, int $companyId, int $userId, array $input): void
    {
        [$errors, $data] = self::validateInterview($input);
        if ($errors) {
            throw new ValidationException($errors);
        }

        Database::transaction(function () use ($applicationId, $companyId, $userId, $data): void {
            $application = $this->lockOrFail($applicationId, $companyId);
            if (!in_array($application['status'], self::SCHEDULABLE, true)) {
                throw new ServiceException('Chỉ đặt lịch cho hồ sơ đang xem xét hoặc đang phỏng vấn.');
            }
            if ($this->interviews->hasScheduled($applicationId)) {
                throw new ServiceException('Hồ sơ đang có lịch chưa hoàn thành.');
            }
            $this->interviews->create($data + [
                'application_id' => $applicationId,
                'round_no' => $this->interviews->nextRound($applicationId),
                'created_by' => $userId,
            ]);
            if ($application['status'] !== 'interview') {
                $this->moveTo($application, 'interview', $userId);
            } else {
                $this->notifier->notify(
                    (int) $application['candidate_id'],
                    'interview_scheduled',
                    'Lịch phỏng vấn mới',
                    "Bạn có lịch phỏng vấn mới cho vị trí {$application['job_title']}.",
                    '/candidate/applications/' . $applicationId,
                );
            }
        });
    }

    public function complete(int $applicationId, int $companyId, int $interviewId, string $result, string $feedback): void
    {
        $feedback = trim($feedback);
        if (!in_array($result, ['passed', 'failed'], true) || mb_strlen($feedback) > self::TEXT_MAX) {
            throw new ServiceException('Kết quả hoặc nhận xét không hợp lệ.');
        }

        Database::transaction(function () use ($applicationId, $companyId, $interviewId, $result, $feedback): void {
            $this->lockOrFail($applicationId, $companyId);
            if (!$this->interviews->complete($interviewId, $applicationId, $result, $feedback ?: null)) {
                throw new ServiceException('Lịch phỏng vấn không còn ở trạng thái đã lên lịch.');
            }
        });
    }

    /** Đổi lịch còn hẹn. */
    public function reschedule(int $applicationId, int $companyId, int $interviewId, array $input): void
    {
        [$errors, $data] = self::validateInterview($input);
        if ($errors) {
            throw new ServiceException(implode(' ', $errors));
        }
        Database::transaction(function () use ($applicationId, $companyId, $interviewId, $data): void {
            $application = $this->lockOrFail($applicationId, $companyId);
            $this->scheduledOrFail($interviewId, $applicationId);
            $this->interviews->reschedule($interviewId, $data);
            $this->tell($application, 'interview_rescheduled', 'Lịch phỏng vấn đã thay đổi',
                "Lịch phỏng vấn vị trí {$application['job_title']} được đổi sang " . format_datetime($data['scheduled_at']) . '.');
        });
    }

    public function cancel(int $applicationId, int $companyId, int $interviewId): void
    {
        Database::transaction(function () use ($applicationId, $companyId, $interviewId): void {
            $application = $this->lockOrFail($applicationId, $companyId);
            $this->scheduledOrFail($interviewId, $applicationId);
            $this->interviews->cancel($interviewId);
            $this->tell($application, 'interview_cancelled', 'Lịch phỏng vấn đã hủy',
                "Lịch phỏng vấn vị trí {$application['job_title']} đã bị hủy.");
        });
    }

    private function scheduledOrFail(int $interviewId, int $applicationId): void
    {
        if (($this->interviews->findForApplication($interviewId, $applicationId)['status'] ?? null) !== 'scheduled') {
            throw new ServiceException('Lịch phỏng vấn không còn ở trạng thái đã lên lịch.');
        }
    }

    private function tell(array $application, string $type, string $title, string $message): void
    {
        $this->notifier->notify((int) $application['candidate_id'], $type, $title, $message,
            '/candidate/applications/' . $application['id']);
    }

    private function lockOrFail(int $applicationId, int $companyId): array
    {
        return $this->applications->lockForCompany($applicationId, $companyId)
            ?? throw new ServiceException('Không tìm thấy hồ sơ ứng tuyển.');
    }

    private function moveTo(array $application, string $to, int $userId): void
    {
        $id = (int) $application['id'];
        $this->applications->setStatus($id, $to);
        // Ứng viên đọc được lịch sử nên không ghi nhận xét nội bộ vào đây.
        $this->histories->add($id, $application['status'], $to, $userId);
        $this->notifier->notify(
            (int) $application['candidate_id'],
            'application_status_changed',
            'Hồ sơ được cập nhật',
            "Hồ sơ vị trí {$application['job_title']}: " . Application::STATUS_LABELS[$to] . '.',
            '/candidate/applications/' . $id,
        );
    }
}
