<?php

namespace App\Http\Controllers;

use App\Exports\CommissionReportWorkbook;
use App\Exports\Concerns\FormatsExportValues;
use App\Services\CommissionReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommissionReportExportController extends Controller
{
    use FormatsExportValues;

    public function __invoke(Request $request, CommissionReportService $service): mixed
    {
        Gate::authorize('referrals.manage');

        $validated = $request->validate([
            'format' => ['required', 'in:xlsx,csv'],
            'period_id' => ['nullable', 'integer'],
            'referrer_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'kind' => ['nullable', 'in:payment,reversal'],
            'status' => ['nullable', 'in:draft,paid,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $limit = (int) config('commission.exports.max_rows', 10000);
        $filters = [
            'period_id' => isset($validated['period_id']) ? (int) $validated['period_id'] : null,
            'referrer_id' => isset($validated['referrer_id']) ? (int) $validated['referrer_id'] : null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'kind' => $validated['kind'] ?? null,
            'status' => $validated['status'] ?? null,
            'search' => $validated['search'] ?? null,
        ];

        try {
            $report = $service->buildReport($user, $filters);
            $transactionRows = $service->exportPayoutRows($user, $filters, $limit);
            $itemRows = $service->exportItemRows($user, $filters, $limit);
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $export = new CommissionReportWorkbook(
            $service->exportSummaryRows($report),
            $report['per_referrer'],
            $report['per_period'],
            $transactionRows,
            $itemRows,
            $report['anomalies'],
        );

        $filename = 'laporan-komisi-'.now()->format('Ymd-His').'.'.$validated['format'];

        if ($validated['format'] === 'csv') {
            return $this->csvResponse($export, $report, $filename);
        }

        return Excel::download($export, $filename);
    }

    private function csvResponse(CommissionReportWorkbook $export, array $report, string $filename): StreamedResponse
    {
        $sheets = $export->sheets();

        return response()->streamDownload(function () use ($sheets) {
            $handle = fopen('php://output', 'w');

            foreach ($sheets as $sheet) {
                fputcsv($handle, ['Bagian: '.$sheet->title()]);
                fputcsv($handle, $sheet->headings());
                foreach ($sheet->collection() as $row) {
                    $cells = [];
                    foreach ($sheet->map($row) as $cell) {
                        $cells[] = is_string($cell) ? $this->safeText($cell) : $cell;
                    }
                    fputcsv($handle, $cells);
                }
                fputcsv($handle, []);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
