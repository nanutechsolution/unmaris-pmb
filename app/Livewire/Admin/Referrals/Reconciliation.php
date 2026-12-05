<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\CommissionPayoutAllocation;
use App\Models\CommissionPayoutItem;
use App\Models\ReferralCommission;
use App\Services\CommissionPayoutAllocationReconciler;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Rekonsiliasi Ledger Komisi', 'section' => 'Referensi & Komisi'])]
class Reconciliation extends Component
{
    /** @var array<string, mixed>|null */
    public ?array $report = null;

    public ?string $lastRunAt = null;

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function runReadOnly(CommissionPayoutAllocationReconciler $reconciler): void
    {
        Gate::authorize('referrals.manage');

        $this->report = $reconciler->reconcile(false, $this->visibleCommissionIds());
        $this->lastRunAt = now()->format('Y-m-d\TH:i:s');
    }

    public function runWrite(CommissionPayoutAllocationReconciler $reconciler): void
    {
        Gate::authorize('referrals.manage');

        if ($this->report === null) {
            $this->addError('reconcile', 'Jalankan pemeriksaan read-only terlebih dahulu sebelum perbaikan allocation.');

            return;
        }

        $visibleIds = $this->visibleCommissionIds();
        $writeReport = $reconciler->reconcile(true, $visibleIds);

        // Refresh the displayed state with a fresh read-only pass; the
        // write counts are reported in the flash message.
        $this->report = $reconciler->reconcile(false, $visibleIds);
        $this->lastRunAt = now()->format('Y-m-d\TH:i:s');

        session()->flash('status', sprintf(
            'Perbaikan allocation selesai: %d diperbaiki, %d anomalus tetap memerlukan pemeriksaan manual.',
            $writeReport['repaired'],
            $writeReport['anomalous'],
        ));
    }

    public function render(): \Illuminate\View\View
    {
        $user = auth()->user();

        $details = $this->report['details'] ?? [];
        $commissionIds = collect($details)->pluck('commission_id')->map(fn ($id) => (int) $id)->all();

        $commissionsById = $commissionIds === []
            ? collect()
            : ReferralCommission::query()
                ->with(['application.user'])
                ->whereIn('id', $commissionIds)
                ->get()
                ->keyBy('id');

        $itemIds = collect($details)
            ->flatMap(fn (array $detail) => [
                $detail['expected']['current_payout_item_id'] ?? null,
                $detail['expected']['pending_reversal_item_id'] ?? null,
                $detail['actual']['current_payout_item_id'] ?? null,
                $detail['actual']['pending_reversal_item_id'] ?? null,
            ])
            ->filter()
            ->unique()
            ->all();

        $payoutNumberByItemId = $itemIds === []
            ? []
            : CommissionPayoutItem::query()
                ->with('payout:id,payout_number')
                ->whereIn('id', $itemIds)
                ->get()
                ->mapWithKeys(fn (CommissionPayoutItem $item) => [$item->id => $item->payout?->payout_number]);

        $legacyCommissions = ReferralCommission::query()
            ->visibleTo($user)
            ->whereHas('payoutAllocation', fn ($q) => $q->where('state', CommissionPayoutAllocation::STATE_PAID_LEGACY))
            ->with(['application.user'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('livewire.admin.referrals.reconciliation', [
            'details' => $details,
            'commissionsById' => $commissionsById,
            'payoutNumberByItemId' => $payoutNumberByItemId,
            'legacyCommissions' => $legacyCommissions,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function visibleCommissionIds(): array
    {
        return ReferralCommission::query()
            ->visibleTo(auth()->user())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
