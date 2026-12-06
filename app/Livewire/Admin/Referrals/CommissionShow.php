<?php

namespace App\Livewire\Admin\Referrals;

use App\Enums\ReferralCommissionStatus;
use App\Models\CommissionPayoutAllocation;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Detail Komisi', 'section' => 'Referensi & Komisi'])]
class CommissionShow extends Component
{
    public int $commissionId;

    /**
     * Loaded lazily per request and kept out of the public (dehydrated)
     * component state: masking contact details on screen would be
     * defeated if the full model were serialized into the page snapshot.
     */
    protected ?ReferralCommission $commission = null;

    public function mount(string $commission): void
    {
        Gate::authorize('referrals.manage');

        // visibleTo + findOrFail: commissions outside the officer's data
        // scope answer 404, so ids cannot be enumerated across scopes.
        $this->commissionId = (int) ReferralCommission::query()
            ->visibleTo(auth()->user())
            ->findOrFail($commission)
            ->getKey();
    }

    private function commission(): ReferralCommission
    {
        // Re-apply the same scope on every request: mount() alone does not
        // run again on subsequent Livewire requests for this page.
        return $this->commission ??= ReferralCommission::query()
            ->visibleTo(auth()->user())
            ->with([
                'application.user',
                'application.firstChoice',
                'application.admissionPeriod',
                'admissionPath',
                'referralCategory',
                'commissionRule',
                'referrer.referralCategory',
                'approver',
                'payer',
                'canceller',
                'referrerChanger',
                'payoutAllocation.currentItem.payout',
                'payoutItems.payout',
            ])
            ->findOrFail($this->commissionId);
    }

    public function render()
    {
        $commission = $this->commission();

        $timeline = ReferralCommissionHistory::query()
            ->where('referral_commission_id', $commission->id)
            ->orderBy('id')
            ->get();

        return view('livewire.admin.referrals.commission-show', [
            'commission' => $commission,
            'timeline' => $timeline,
            'batchStageLabel' => $this->batchStageLabel(),
            'nextActionText' => $this->nextActionText(),
            'allocationAnomalous' => (bool) ($commission->payoutAllocation?->is_anomalous),
            'canViewApplication' => $commission->application
                ? auth()->user()->can('view', $commission->application)
                : false,
            'formatRupiah' => fn ($value): string => $this->formatRupiah($value),
            'maskPhone' => fn (?string $value): ?string => $this->maskPhone($value),
            'maskEmail' => fn (?string $value): ?string => $this->maskEmail($value),
        ]);
    }

    /**
     * Plain-language batch stage derived from the allocation projection —
     * the same derivation the commission list uses for its secondary label.
     */
    private function batchStageLabel(): string
    {
        $state = $this->commission()->payoutAllocation?->state;

        return match ($state) {
            CommissionPayoutAllocation::STATE_PAID_LEGACY => 'Dibayar manual lama',
            CommissionPayoutAllocation::STATE_RESERVED => 'Dalam draft batch',
            CommissionPayoutAllocation::STATE_REVERSING => 'Sedang direversal',
            CommissionPayoutAllocation::STATE_PAID => 'Sudah dibayar',
            default => $this->commission()->status === ReferralCommissionStatus::Paid
                ? 'Dibayar manual lama'
                : 'Belum masuk batch',
        };
    }

    /**
     * Informational next-step explanation mirroring the guards the services
     * already enforce (status lifecycle, allocation state, identity-based
     * separation of duties). Presentation only — no rule is defined here.
     */
    private function nextActionText(): string
    {
        $commission = $this->commission();
        $user = auth()->user();
        $allocationState = $commission->payoutAllocation?->state;
        $currentPayout = $commission->payoutAllocation?->currentItem?->payout;

        if ($commission->status === ReferralCommissionStatus::Cancelled) {
            return $commission->cancellation_type === 'final'
                ? 'Komisi dibatalkan final dan tidak dapat dibuka kembali.'
                : 'Komisi dibatalkan sementara dan hanya dapat dibuka kembali oleh petugas selain pembatalnya.';
        }

        if ($commission->status === ReferralCommissionStatus::Paid) {
            return $allocationState === CommissionPayoutAllocation::STATE_REVERSING
                ? 'Pembayaran sedang direversal — pembayaran asal tetap efektif sampai reversal diselesaikan dari detail batch.'
                : 'Selesai — komisi ini telah dibayarkan.';
        }

        if ($allocationState === CommissionPayoutAllocation::STATE_REVERSING
            || $allocationState === CommissionPayoutAllocation::STATE_RESERVED
            && $currentPayout?->kind === 'reversal') {
            return 'Komisi sedang berada dalam proses reversal — pembayaran asal tetap efektif sampai reversal diselesaikan dari detail batch.';
        }

        if ($commission->status === ReferralCommissionStatus::PendingApproval) {
            if ($commission->referrer_changed_by !== null
                && (int) $commission->referrer_changed_by === (int) $user->id) {
                return 'Menunggu persetujuan petugas lain — Anda tercatat sebagai petugas yang mengubah referrer, sehingga persetujuan harus dilakukan petugas yang berbeda.';
            }

            return 'Menunggu persetujuan petugas komisi.';
        }

        // Approved / ready_to_pay.
        if ($allocationState === CommissionPayoutAllocation::STATE_RESERVED) {
            $text = 'Berada dalam draft batch '.($currentPayout?->payout_number ?? '-').' — penyelesaian pembayaran dilakukan dari halaman detail batch.';

            if ($commission->approved_by !== null && (int) $commission->approved_by === (int) $user->id) {
                $text .= ' Anda menyetujui komisi ini, jadi penyelesaian batch harus dilakukan petugas lain.';
            }

            return $text;
        }

        return $commission->status === ReferralCommissionStatus::Approved
            ? 'Dapat dimasukkan ke batch pembayaran oleh petugas komisi — status Disetujui sudah memenuhi syarat, penandaan Siap Dibayarkan bersifat opsional.'
            : 'Siap dimasukkan ke batch pembayaran oleh petugas komisi.';
    }

    private function maskPhone(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (strlen($value) <= 6) {
            return '****';
        }

        return substr($value, 0, 4).'****'.substr($value, -2);
    }

    private function maskEmail(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || ! str_contains($value, '@')) {
            return $value === '' ? null : '****';
        }

        [$local, $domain] = explode('@', $value, 2);

        return substr($local, 0, 1).'***@'.$domain;
    }

    private function formatRupiah($value): string
    {
        $string = (string) $value;
        $negative = str_starts_with($string, '-');
        $digits = ltrim(str_replace('-', '', $string), '0');

        if ($digits === '') {
            $digits = '0';
            $negative = false;
        }

        $grouped = strrev(implode('.', str_split(strrev($digits), 3)));

        return ($negative ? '−' : '').'Rp '.$grouped;
    }
}
