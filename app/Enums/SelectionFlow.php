<?php

namespace App\Enums;

enum SelectionFlow: string
{
    case WrittenOnly = 'written_only';
    case InterviewOnly = 'interview_only';
    case WrittenThenInterview = 'written_then_interview';

    public function label(): string
    {
        return match ($this) {
            self::WrittenOnly => 'Ujian Tulis Saja',
            self::InterviewOnly => 'Wawancara Saja',
            self::WrittenThenInterview => 'Ujian Tulis dilanjutkan Wawancara',
        };
    }

    public function requiresWritten(): bool
    {
        return in_array($this, [self::WrittenOnly, self::WrittenThenInterview], true);
    }

    public function requiresInterview(): bool
    {
        return in_array($this, [self::InterviewOnly, self::WrittenThenInterview], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $flow) => [$flow->value => $flow->label()])->all();
    }
}
