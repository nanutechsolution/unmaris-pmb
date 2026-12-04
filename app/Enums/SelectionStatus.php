<?php

namespace App\Enums;

enum SelectionStatus: string
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Ditetapkan',
            self::Passed => 'Lulus Seleksi',
            self::Failed => 'Tidak Lulus',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'slate',
            self::Passed => 'green',
            self::Failed => 'red',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
