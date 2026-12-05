<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Belum Dikirim',
            self::Pending => 'Menunggu Verifikasi',
            self::Approved => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Pending => 'yellow',
            self::Approved => 'green',
            self::Rejected => 'red',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }

    /**
     * Statuses an admin may filter in the verification queue. Draft files are
     * never part of the submission queue, so they are intentionally omitted.
     *
     * @return array<string, string>
     */
    public static function verificationOptions(): array
    {
        return collect(self::cases())
            ->reject(fn (self $s) => $s === self::Draft)
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
