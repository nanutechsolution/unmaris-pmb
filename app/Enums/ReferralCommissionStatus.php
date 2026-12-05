<?php

namespace App\Enums;

enum ReferralCommissionStatus: string
{
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case ReadyToPay = 'ready_to_pay';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::ReadyToPay => 'Siap dibayarkan',
            self::Paid => 'Sudah dibayarkan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PendingApproval => 'amber',
            self::Approved => 'blue',
            self::ReadyToPay => 'teal',
            self::Paid => 'green',
            self::Cancelled => 'red',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
