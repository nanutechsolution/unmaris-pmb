<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\FormatsExportValues;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class TransactionsSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    use FormatsExportValues;

    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return ['Nomor Batch', 'Jenis', 'Referer (Snapshot)', 'Status', 'Tanggal Bayar', 'Dibuat', 'Metode', 'Total Header (Rp)', 'Total Item (Rp)', 'Item', 'Header Mismatch', 'Snapshot Beda', 'Legacy', 'Mereversal Dari'];
    }

    public function map($row): array
    {
        return [
            $this->safeText($row['payout_number']),
            $row['kind'] === 'reversal' ? 'Reversal' : 'Pembayaran',
            $this->safeText($row['referrer_name']),
            $row['status'],
            $row['paid_at'],
            $row['created_at'],
            $this->safeText($row['method_name']),
            $this->numericOrText($row['total_header']),
            $this->numericOrText($row['computed_total']),
            $row['item_count'],
            $row['header_mismatch'] ? 'ya' : 'tidak',
            $row['snapshot_mismatch'] ? 'ya' : 'tidak',
            $row['is_legacy'] ? 'ya' : 'tidak',
            $row['reverses_payout_number'] ? $this->safeText($row['reverses_payout_number']) : null,
        ];
    }

    public function title(): string
    {
        return 'Transaksi';
    }
}
