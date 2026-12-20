<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Insight;
use App\Model\Interview;

final class InsightService
{
    public function __construct(private readonly Insight $data = new Insight())
    {
    }

    public function companyInterviews(int $companyId, string $status): array
    {
        return $this->data->companyInterviews($companyId, array_key_exists($status, Interview::STATUS_LABELS) ? $status : null);
    }

    public function candidateInterviews(int $candidateId): array
    {
        return $this->data->candidateInterviews($candidateId);
    }

    public function notifications(int $userId): array
    {
        return $this->data->notifications($userId);
    }

    /** Đánh dấu đã đọc; trả về đường dẫn của thông báo. */
    public function open(int $id, int $userId): string
    {
        $item = $this->data->notification($id, $userId) ?? throw new ServiceException('Không tìm thấy thông báo.');
        $this->data->markRead($userId, $id);

        return $item['link'] ?? '';
    }

    public function readAll(int $userId): void
    {
        $this->data->markRead($userId);
    }

    /** @return array{from: string, to: string, rows: array, totals: array<string, int>} */
    public function report(int $companyId, string $from = '', string $to = ''): array
    {
        $from = self::date($from) ?? '2000-01-01';
        $to = self::date($to) ?? date('Y-m-d');
        $rows = $this->data->report($companyId, $from, $to);
        $totals = [];
        foreach (['total', 'pending', 'reviewing', 'interview', 'passed', 'rejected', 'withdrawn'] as $key) {
            $totals[$key] = (int) array_sum(array_column($rows, $key));
        }

        return ['from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals];
    }

    public function dashboard(int $companyId): array
    {
        $upcoming = array_filter(
            $this->data->companyInterviews($companyId, 'scheduled'),
            static fn (array $i): bool => $i['scheduled_at'] >= date('Y-m-d H:i:s'),
        );

        return $this->report($companyId) + [
            'jobs' => $this->data->jobCounts($companyId),
            'upcoming' => array_slice(array_reverse($upcoming), 0, 5),
        ];
    }

    /** CSV có BOM cho Excel; chặn ô bắt đầu bằng ký tự công thức. */
    public static function csv(array $rows): string
    {
        $safe = static fn (mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Tin', 'Trạng thái', 'Lượt xem', 'Tổng hồ sơ', 'Chờ', 'Xem xét', 'Phỏng vấn', 'Đạt', 'Không đạt', 'Đã rút']);
        foreach ($rows as $row) {
            fputcsv($out, array_map($safe, array_values($row)));
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    private static function date(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
