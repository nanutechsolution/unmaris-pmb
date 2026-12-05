<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\FormatsExportValues;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class AnomaliesSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    use FormatsExportValues;

    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return ['No Pendaftaran', 'Referer (Snapshot Commission)', 'Nominal (Rp)', 'State Derivasi', 'Catatan Anomali'];
    }

    public function map($row): array
    {
        return [
            $row['registration_number'] ? $this->safeText($row['registration_number']) : null,
            $row['referrer_name'] ? $this->safeText($row['referrer_name']) : null,
            $this->numericOrText($row['amount']),
            $row['derived_state'],
            $row['note'] ? $this->safeText($row['note']) : null,
        ];
    }

    public function title(): string
    {
        return 'Legacy & Anomali';
    }
}
