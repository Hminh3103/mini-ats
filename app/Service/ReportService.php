<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Interview;
use App\Model\Job;

/** Số liệu tổng quan và báo cáo tuyển dụng của một công ty. */
final class ReportService
{
    public function __construct(
        private readonly Job $jobs = new Job(),
        private readonly Interview $interviews = new Interview(),
    ) {
    }

    /** @return array{from: string, to: string, rows: array, totals: array<string, int>} */
    public function report(int $companyId, string $from = '', string $to = ''): array
    {
        $from = self::date($from) ?? '2000-01-01';
        $to = self::date($to) ?? date('Y-m-d');
        $rows = $this->jobs->reportForCompany($companyId, $from, $to);
        $totals = [];
        foreach (['total', 'pending', 'reviewing', 'interview', 'passed', 'rejected', 'withdrawn'] as $key) {
            $totals[$key] = (int) array_sum(array_column($rows, $key));
        }

        return ['from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals];
    }

    public function dashboard(int $companyId): array
    {
        $upcoming = array_filter(
            $this->interviews->listForCompany($companyId, 'scheduled'),
            static fn (array $i): bool => $i['scheduled_at'] >= date('Y-m-d H:i:s'),
        );

        return $this->report($companyId) + [
            'jobs' => $this->jobs->countByStatusForCompany($companyId),
            'upcoming' => array_slice(array_reverse($upcoming), 0, 5),
        ];
    }

    /** CSV có BOM cho Excel; chặn ô bắt đầu bằng ký tự công thức. */
    public static function csv(array $rows): string
    {
        $safe = static fn (mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        // Truyền rõ escape rỗng (đúng RFC 4180 mà Excel đọc); bỏ trống thì PHP 8.4+ in cảnh báo Deprecated vào giữa file.
        fputcsv($out, ['Tin', 'Trạng thái', 'Lượt xem', 'Tổng hồ sơ', 'Chờ', 'Xem xét', 'Phỏng vấn', 'Đạt', 'Không đạt', 'Đã rút'], escape: '');
        foreach ($rows as $row) {
            fputcsv($out, array_map($safe, array_values($row)), escape: '');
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
