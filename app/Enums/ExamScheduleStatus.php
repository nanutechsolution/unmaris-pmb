<?php

namespace App\Enums;

enum ExamScheduleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Dipublikasikan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Published => 'green',
            self::Cancelled => 'red',
        };
    }

    public function isPublished(): bool
    {
        return $this === self::Published;
    }

    public function isCancelled(): bool
    {
        return $this === self::Cancelled;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
