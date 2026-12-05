<?php

namespace App\Enums;

enum AssignmentTaskType: string
{
    case ApplicationVerification = 'application_verification';
    case DocumentVerification = 'document_verification';
    case PaymentVerification = 'payment_verification';
    case WrittenExam = 'written_exam';
    case Interview = 'interview';
    case Selection = 'selection';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationVerification => 'Verifikasi Data Pendaftaran',
            self::DocumentVerification => 'Verifikasi Berkas',
            self::PaymentVerification => 'Verifikasi Pembayaran',
            self::WrittenExam => 'Penguji Ujian Tulis',
            self::Interview => 'Pewawancara',
            self::Selection => 'Penetapan Seleksi',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
