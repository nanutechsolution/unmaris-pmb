<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\FormatsExportValues;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SummarySheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    use FormatsExportValues;

    /**
     * @param  array<int, array{metric: string, count: ?int, amount: ?string}>  $rows
     */
    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return ['Metrik', 'Jumlah', 'Nominal (Rp)'];
    }

    public function map($row): array
    {
        return [
            $this->safeText($row['metric']),
            $row['count'],
            $row['amount'] === null ? null : $this->numericOrText($row['amount']),
        ];
    }

    public function title(): string
    {
        return 'Ringkasan';
    }
}
