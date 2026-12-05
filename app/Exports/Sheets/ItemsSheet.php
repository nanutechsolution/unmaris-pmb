<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\FormatsExportValues;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ItemsSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    use FormatsExportValues;

    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return ['Nomor Batch', 'Jenis', 'Referer (Snapshot Item)', 'No Pendaftaran', 'Nominal (Rp)', 'Status Item', 'Mereversal Item'];
    }

    public function map($row): array
    {
        return [
            $this->safeText($row['payout_number']),
            $row['kind'] === 'reversal' ? 'Reversal' : 'Pembayaran',
            $this->safeText($row['referrer_name']),
            $row['registration_number'] ? $this->safeText($row['registration_number']) : null,
            $this->numericOrText($row['amount']),
            $row['item_status'],
            $row['reverses_item_id'],
        ];
    }

    public function title(): string
    {
        return 'Item';
    }
}
