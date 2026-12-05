<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\FormatsExportValues;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class PerReferrerSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    use FormatsExportValues;

    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return ['Referer (Snapshot Item Terbaru)', 'Gross Normal (Rp)', 'Gross Legacy (Rp)', 'Reversal (Rp)', 'Net Ledger (Rp)', 'Item', 'Anomali'];
    }

    public function map($row): array
    {
        $reversalSigned = ($row['reversal_abs'] ?? '0') === '0' ? '0' : '-'.$row['reversal_abs'];

        return [
            $this->safeText($row['referrer_name']),
            $this->numericOrText($row['gross_normal']),
            $this->numericOrText($row['gross_legacy']),
            $this->numericOrText($reversalSigned),
            $this->numericOrText($row['net']),
            $row['item_count'],
            $row['anomaly_count'],
        ];
    }

    public function title(): string
    {
        return 'Per Referer';
    }
}
