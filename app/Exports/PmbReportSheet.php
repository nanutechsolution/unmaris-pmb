<?php

namespace App\Exports;

use App\Exports\Concerns\FormatsExportValues;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;

class PmbReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    use FormatsExportValues;

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private string $title,
        private array $headings,
        private array $rows,
    ) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return array_map(fn (array $row) => array_map(
            fn ($cell) => is_string($cell) ? $this->safeText($cell) : $cell,
            $row,
        ), $this->rows);
    }

    public function styles($sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31) ?: 'Laporan PMB';
    }
}
