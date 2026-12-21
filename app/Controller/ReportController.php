<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\InsightService;
use Core\Request;
use Core\Response;

final class ReportController extends ManageController
{
    public function __construct(private readonly InsightService $insight = new InsightService())
    {
    }

    public function dashboard(Request $request): Response
    {
        return $this->view('manage/dashboard', $this->insight->dashboard($this->companyId()) + ['title' => 'Tổng quan']);
    }

    public function reports(Request $request): Response
    {
        $report = $this->insight->report($this->companyId(), $request->query('from'), $request->query('to'));

        return $this->view('manage/reports', $report + ['title' => 'Thống kê và báo cáo']);
    }

    public function export(Request $request): Response
    {
        $report = $this->insight->report($this->companyId(), $request->query('from'), $request->query('to'));

        return Response::html(InsightService::csv($report['rows']))
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="bao-cao.csv"')
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
