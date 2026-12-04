<?php

namespace App\Enums;

enum CommitteePosition: string
{
    case Ketua = 'ketua';
    case WakilKetua = 'wakil_ketua';
    case Sekretaris = 'sekretaris';
    case Bendahara = 'bendahara';
    case Koordinator = 'koordinator';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::Ketua => 'Ketua',
            self::WakilKetua => 'Wakil Ketua',
            self::Sekretaris => 'Sekretaris',
            self::Bendahara => 'Bendahara',
            self::Koordinator => 'Koordinator',
            self::Anggota => 'Anggota',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Ketua => 'violet',
            self::WakilKetua => 'blue',
            self::Sekretaris => 'teal',
            self::Bendahara => 'orange',
            self::Koordinator => 'yellow',
            self::Anggota => 'slate',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $position) => [$position->value => $position->label()])->all();
    }
}
