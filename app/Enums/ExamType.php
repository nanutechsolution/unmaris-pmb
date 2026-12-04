<?php

namespace App\Enums;

enum ExamType: string
{
    case Written = 'written';
    case Interview = 'interview';

    public function label(): string
    {
        return match ($this) {
            self::Written => 'Ujian Tulis',
            self::Interview => 'Wawancara',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Written => 'blue',
            self::Interview => 'teal',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
