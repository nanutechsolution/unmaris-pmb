<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Exports\Concerns\FormatsExportValues;
use App\Exports\PmbReportWorkbook;
use App\Services\ActivityLogger;
use App\Services\PmbReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PmbReportExportController extends Controller
{
    use FormatsExportValues;

    public function __invoke(Request $request, PmbReportService $service): mixed
    {
        abort_unless(Gate::any([
            'applications.viewAny',
            'payments.view',
            'selection.view',
            'documents.view',
        ]), 403, 'Anda tidak memiliki izin untuk mengekspor laporan PMB.');

        $validated = $request->validate([
            'format' => ['required', 'in:xlsx,csv,pdf'],
            'report' => ['required', Rule::in(array_keys(PmbReportService::REPORTS))],
            'period_id' => ['nullable', 'integer'],
            'wave_id' => ['nullable', 'integer'],
            'program_id' => ['nullable', 'integer'],
            'path_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_column(ApplicationStatus::cases(), 'value'))],
            'payment_status' => ['nullable', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'payment_type' => ['nullable', Rule::in(['cash', 'transfer'])],
            'method_id' => ['nullable', 'integer'],
            'paid_from' => ['nullable', 'date'],
            'paid_to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $report = $validated['report'];

        if (in_array($report, ['keuangan', 'rincian_pembayaran'], true)) {
            Gate::authorize('payments.view');
        }

        $filters = [
            'period_id' => isset($validated['period_id']) ? (int) $validated['period_id'] : null,
            'wave_id' => isset($validated['wave_id']) ? (int) $validated['wave_id'] : null,
            'program_id' => isset($validated['program_id']) ? (int) $validated['program_id'] : null,
            'path_id' => isset($validated['path_id']) ? (int) $validated['path_id'] : null,
            'status' => $validated['status'] ?? null,
            'payment_status' => $validated['payment_status'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'payment_type' => $validated['payment_type'] ?? null,
            'method_id' => isset($validated['method_id']) ? (int) $validated['method_id'] : null,
            'paid_from' => $validated['paid_from'] ?? null,
            'paid_to' => $validated['paid_to'] ?? null,
            'search' => $validated['search'] ?? null,
        ];

        $user = $request->user();
        $data = $service->exportRows($user, $filters, $report);
        $periodLabel = $service->periodLabel($user, $filters);
        $filename = 'laporan-pmb-'.$report.'-'.now()->format('Ymd-His').'.'.$validated['format'];

        ActivityLogger::log(
            'pmb_report.exported',
            'Laporan PMB diekspor: '.$data['title'].' ('.strtoupper($validated['format']).').',
            null,
            ['report' => $report, 'format' => $validated['format'], 'filters' => $filters],
        );

        return match ($validated['format']) {
            'csv' => $this->csvResponse($data, $periodLabel, $filename),
            'pdf' => $this->pdfResponse($data, $periodLabel, $filename),
            default => Excel::download(
                new PmbReportWorkbook($data['title'], $data['headings'], $data['rows']),
                $filename,
            ),
        };
    }

    private function csvResponse(array $data, string $periodLabel, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data, $periodLabel) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [$data['title']]);
            fputcsv($handle, [$periodLabel]);
            fputcsv($handle, ['Dicetak pada: '.now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);
            fputcsv($handle, $data['headings']);
            foreach ($data['rows'] as $row) {
                fputcsv($handle, array_map(
                    fn ($cell) => is_string($cell) ? $this->safeText($cell) : $cell,
                    $row,
                ));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pdfResponse(array $data, string $periodLabel, string $filename): mixed
    {
        $pdf = Pdf::loadView('pdf.pmb-report', [
            'title' => $data['title'],
            'headings' => $data['headings'],
            'rows' => $data['rows'],
            'periodLabel' => $periodLabel,
            'printedAt' => now()->format('d F Y H:i'),
            'campusName' => 'Universitas Stella Maris Sumba',
        ])->setPaper('a4', 'landscape');

        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_text(760, 560, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', null, 8, [0.42, 0.45, 0.52]);

        return $pdf->download($filename);
    }
}
