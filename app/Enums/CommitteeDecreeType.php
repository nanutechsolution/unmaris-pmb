<?php

namespace App\Enums;

enum CommitteeDecreeType: string
{
    case Initial = 'initial';
    case Change = 'change';
    case Addendum = 'addendum';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'SK Awal',
            self::Change => 'SK Perubahan',
            self::Addendum => 'Addendum',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Initial => 'blue',
            self::Change => 'yellow',
            self::Addendum => 'violet',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
