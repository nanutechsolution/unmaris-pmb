<?php

namespace App\Exports;

use App\Exports\Sheets\AnomaliesSheet;
use App\Exports\Sheets\ItemsSheet;
use App\Exports\Sheets\PerPeriodSheet;
use App\Exports\Sheets\PerReferrerSheet;
use App\Exports\Sheets\SummarySheet;
use App\Exports\Sheets\TransactionsSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CommissionReportWorkbook implements WithMultipleSheets
{
    /**
     * @param  array<int, array<string, mixed>>  $summaryRows
     * @param  array<int, array<string, mixed>>  $perReferrerRows
     * @param  array<int, array<string, mixed>>  $perPeriodRows
     * @param  array<int, array<string, mixed>>  $transactionRows
     * @param  array<int, array<string, mixed>>  $itemRows
     * @param  array<int, array<string, mixed>>  $anomalyRows
     */
    public function __construct(
        private readonly array $summaryRows,
        private readonly array $perReferrerRows,
        private readonly array $perPeriodRows,
        private readonly array $transactionRows,
        private readonly array $itemRows,
        private readonly array $anomalyRows,
    ) {}

    public function sheets(): array
    {
        return [
            new SummarySheet($this->summaryRows),
            new PerReferrerSheet($this->perReferrerRows),
            new PerPeriodSheet($this->perPeriodRows),
            new TransactionsSheet($this->transactionRows),
            new ItemsSheet($this->itemRows),
            new AnomaliesSheet($this->anomalyRows),
        ];
    }
}
