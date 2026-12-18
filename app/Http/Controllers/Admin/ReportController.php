<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $reportKey = $request->string('report')->toString() ?: 'sales';
        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;

        $reportData = $this->reportService->generate($reportKey, $fromDate, $toDate);

        return view('admin.reports.index', [
            'reportKey' => $reportKey,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'reportData' => $reportData,
            'availableReports' => [
                'sales' => '1. Sales & Brokerage Report',
                'associate_directory' => '2. Associate Commission Directory',
                'commission_detail' => '3. Commission & Reversals',
                'payout' => '4. Payout Reconciliation',
                'audit' => '5. Audit & Compliance Trail',
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $reportKey = $request->string('report')->toString() ?: 'sales';
        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;

        $reportData = $this->reportService->generate($reportKey, $fromDate, $toDate);
        $filename = 'report-'.$reportKey.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($reportData): void {
            $handle = fopen('php://output', 'wb');
            if ($handle !== false) {
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, $reportData['columns']);
                foreach ($reportData['rows'] as $row) {
                    fputcsv($handle, $row);
                }
                fclose($handle);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
