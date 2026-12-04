<?php

namespace App\Enums;

enum StatusStage: string
{
    case Application = 'application';
    case Payment = 'payment';
    case Document = 'document';
    case Exam = 'exam';
    case Selection = 'selection';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'Pendaftaran',
            self::Payment => 'Pembayaran',
            self::Document => 'Dokumen',
            self::Exam => 'Ujian',
            self::Selection => 'Seleksi',
        };
    }
}
