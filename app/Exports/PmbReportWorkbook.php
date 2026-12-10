<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PmbReportWorkbook implements WithMultipleSheets
{
    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private string $title,
        private array $headings,
        private array $rows,
    ) {}

    public function sheets(): array
    {
        return [
            new PmbReportSheet($this->title, $this->headings, $this->rows),
        ];
    }
}
