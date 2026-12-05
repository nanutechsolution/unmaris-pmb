<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\CommissionPayout;
use App\Models\CommissionPayoutItem;
use App\Models\PaymentMethod;
use App\Models\ReferralCommissionHistory;
use App\Services\CommissionPayoutService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Detail Pembayaran Komisi', 'section' => 'Referensi & Komisi'])]
class PayoutShow extends Component
{
    use WithFileUploads;

    public int $payoutId;

    /** @var array<int, int> */
    public array $eligibleSelectedIds = [];

    public string $eligibleSearch = '';

    public string $cancelReason = '';

    public ?int $methodId = null;

    public string $paidAt = '';

    public string $reference = '';

    public string $note = '';

    public $proof = null;

    public string $reversalReason = '';

    public string $reversalCancelReason = '';

    public ?int $reversalMethodId = null;

    public string $reversalPaidAt = '';

    public string $reversalReference = '';

    public string $reversalNote = '';

    public $reversalProof = null;

    public function mount(CommissionPayout $payout): void
    {
        Gate::authorize('referrals.manage');
        Gate::authorize('view', $payout);

        $this->payoutId = $payout->id;
        $this->paidAt = now()->format('Y-m-d\TH:i');
        $this->reversalPaidAt = now()->format('Y-m-d\TH:i');
    }

    public function createReversal(CommissionPayoutService $service): mixed
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'reversalReason' => ['required', 'string', 'max:500'],
        ], [
            'reversalReason.required' => 'Alasan reversal wajib diisi.',
        ]);

        try {
            $reversal = $service->createReversalDraft($payout, auth()->user(), $validated['reversalReason']);
        } catch (RuntimeException $e) {
            $this->addError('reversal', $e->getMessage());

            return null;
        }

        session()->flash('status', 'Draft reversal '.$reversal->payout_number.' berhasil dibuat.');

        return $this->redirect(route('admin.referrals.payouts.show', $reversal), navigate: true);
    }

    public function cancelReversal(CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'reversalCancelReason' => ['required', 'string', 'max:500'],
        ], [
            'reversalCancelReason.required' => 'Alasan pembatalan draft reversal wajib diisi.',
        ]);

        try {
            $service->cancelReversalDraft($payout, auth()->user(), $validated['reversalCancelReason']);
        } catch (RuntimeException $e) {
            $this->addError('reversalCancel', $e->getMessage());

            return;
        }

        $this->reversalCancelReason = '';
        session()->flash('status', 'Draft reversal '.$payout->payout_number.' dibatalkan. Pembayaran asal tetap efektif.');
    }

    public function completeReversal(CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'reversalMethodId' => ['required', 'exists:payment_methods,id'],
            'reversalPaidAt' => ['required', 'date'],
            'reversalReference' => ['nullable', 'string', 'max:100'],
            'reversalNote' => ['nullable', 'string', 'max:500'],
            'reversalProof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $service->completeReversal(
                $payout,
                auth()->user(),
                (int) $validated['reversalMethodId'],
                $this->reversalProof,
                $validated['reversalReference'] ?: null,
                $validated['reversalPaidAt'],
                $validated['reversalNote'] ?: null,
            );
        } catch (RuntimeException $e) {
            $this->addError('reversalComplete', $e->getMessage());

            return;
        }

        $this->reset(['reversalProof', 'reversalReference', 'reversalNote']);
        session()->flash('status', 'Reversal '.$payout->payout_number.' berhasil diselesaikan. Komisi kembali dapat diproses.');
    }

    public function addSelectedItems(CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'eligibleSelectedIds' => ['required', 'array', 'min:1'],
            'eligibleSelectedIds.*' => ['integer', 'exists:referral_commissions,id'],
        ], [
            'eligibleSelectedIds.required' => 'Pilih minimal satu komisi eligible untuk ditambahkan.',
        ]);

        try {
            $service->addItems($payout, $validated['eligibleSelectedIds'], auth()->user());
        } catch (RuntimeException $e) {
            $this->eligibleSelectedIds = [];
            $this->addError('addItems', $e->getMessage());

            return;
        }

        $this->eligibleSelectedIds = [];
        $this->eligibleSearch = '';
        session()->flash('status', 'Item ditambahkan ke draft batch '.$payout->payout_number.'.');
    }

    public function removeItem(int $itemId, CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();
        $item = CommissionPayoutItem::query()->findOrFail($itemId);

        try {
            $service->removeItem($payout, $item, auth()->user());
        } catch (RuntimeException $e) {
            $this->addError('items', $e->getMessage());

            return;
        }

        session()->flash('status', 'Item dikeluarkan dari draft batch.');
    }

    public function cancelDraft(CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'cancelReason' => ['required', 'string', 'max:500'],
        ], [
            'cancelReason.required' => 'Alasan pembatalan draft wajib diisi.',
        ]);

        try {
            $service->cancelDraft($payout, auth()->user(), $validated['cancelReason']);
        } catch (RuntimeException $e) {
            $this->addError('cancel', $e->getMessage());

            return;
        }

        $this->cancelReason = '';
        session()->flash('status', 'Draft batch '.$payout->payout_number.' dibatalkan.');
    }

    public function completePayment(CommissionPayoutService $service): void
    {
        $payout = $this->authorizedPayout();

        $validated = $this->validate([
            'methodId' => ['required', 'exists:payment_methods,id'],
            'paidAt' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $service->complete(
                $payout,
                auth()->user(),
                (int) $validated['methodId'],
                $this->proof,
                $validated['reference'] ?: null,
                $validated['paidAt'],
                $validated['note'] ?: null,
            );
        } catch (RuntimeException $e) {
            $this->addError('complete', $e->getMessage());

            return;
        }

        $this->reset(['proof', 'reference', 'note']);
        session()->flash('status', 'Pembayaran batch '.$payout->payout_number.' berhasil diselesaikan.');
    }

    public function render(): \Illuminate\View\View
    {
        $payout = CommissionPayout::query()
            ->with([
                'referrer',
                'paymentMethod',
                'creator',
                'payer',
                'canceller',
                'reversesPayout',
                'items.commission.application.user',
                'items.commission.admissionPath',
            ])
            ->findOrFail($this->payoutId);

        $isEditableDraft = $payout->kind === CommissionPayout::KIND_PAYMENT
            && $payout->status === CommissionPayout::STATUS_DRAFT
            && ! $payout->is_legacy;

        $eligibleToAdd = collect();
        if ($isEditableDraft) {
            $inBatchIds = $payout->items->pluck('commission_id')->all();
            $eligibleToAdd = app(CommissionPayoutService::class)
                ->eligibleCommissionsQuery($payout->referrer_id)
                ->visibleTo(auth()->user())
                ->whereNotIn('referral_commissions.id', $inBatchIds)
                ->with(['application.user', 'admissionPath'])
                ->when($this->eligibleSearch !== '', function ($query) {
                    $term = '%'.strtolower($this->eligibleSearch).'%';
                    $query->whereHas('application', fn ($a) => $a
                        ->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term])));
                })
                ->orderByDesc('referral_commissions.id')
                ->get();
        }

        $isReversalDraft = $payout->kind === CommissionPayout::KIND_REVERSAL
            && $payout->status === CommissionPayout::STATUS_DRAFT;

        $liveReversal = $payout->kind === CommissionPayout::KIND_PAYMENT
            ? CommissionPayout::query()
                ->where('kind', CommissionPayout::KIND_REVERSAL)
                ->where('reverses_payout_id', $payout->id)
                ->whereIn('status', [CommissionPayout::STATUS_DRAFT, CommissionPayout::STATUS_PAID])
                ->latest('id')
                ->first()
            : null;

        $makerCheckerWarning = ($isEditableDraft || $isReversalDraft) && $payout->items->contains(
            fn (CommissionPayoutItem $item) => $item->commission !== null
                && $item->commission->approved_by !== null
                && (int) $item->commission->approved_by === (int) auth()->id(),
        );

        $history = ReferralCommissionHistory::query()
            ->whereIn('referral_commission_id', $payout->items->pluck('commission_id')->all())
            ->where('meta->payout_id', $payout->id)
            ->with('commission.application')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('livewire.admin.referrals.payout-show', [
            'payout' => $payout,
            'isEditableDraft' => $isEditableDraft,
            'isReversalDraft' => $isReversalDraft,
            'liveReversal' => $liveReversal,
            'eligibleToAdd' => $eligibleToAdd,
            'makerCheckerWarning' => $makerCheckerWarning,
            'history' => $history,
            'methods' => PaymentMethod::query()->active()->orderBy('sort_order')->get(),
            'formatRupiah' => fn ($value): string => $this->formatRupiah($value),
        ]);
    }

    private function authorizedPayout(): CommissionPayout
    {
        $payout = CommissionPayout::query()->findOrFail($this->payoutId);
        Gate::authorize('view', $payout);

        return $payout;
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
