<?php

namespace App\Enums;

enum ExamParticipantStatus: string
{
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case Absent = 'absent';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Attended => 'Hadir',
            self::Absent => 'Tidak Hadir',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'blue',
            self::Attended => 'green',
            self::Absent => 'red',
            self::Rescheduled => 'yellow',
            self::Cancelled => 'slate',
        };
    }

    /**
     * An active placement still occupies a session seat. Rescheduled,
     * cancelled, and absent placements are historical and no longer active.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Scheduled, self::Attended], true);
    }

    public function canBeMarked(): bool
    {
        return $this === self::Scheduled;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
