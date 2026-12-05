<?php

namespace App\Enums;

enum UserType: string
{
    case Camaba = 'camaba';
    case Internal = 'internal';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Camaba => 'Calon Mahasiswa',
            self::Internal => 'Internal Kampus',
            self::External => 'Eksternal',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Camaba;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
