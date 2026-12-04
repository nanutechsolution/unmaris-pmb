<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case NeedsRevision = 'needs_revision';
    case Verified = 'verified';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Sedang Diverifikasi',
            self::NeedsRevision => 'Perlu Perbaikan',
            self::Verified => 'Terverifikasi',
            self::Accepted => 'Lulus',
            self::Rejected => 'Tidak Lulus',
            self::Withdrawn => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft, self::Withdrawn => 'slate',
            self::Submitted => 'blue',
            self::UnderReview => 'yellow',
            self::NeedsRevision => 'orange',
            self::Verified => 'teal',
            self::Accepted => 'green',
            self::Rejected => 'red',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::NeedsRevision], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Accepted, self::Rejected, self::Withdrawn], true);
    }

    public function isSubmitted(): bool
    {
        return $this !== self::Draft;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
