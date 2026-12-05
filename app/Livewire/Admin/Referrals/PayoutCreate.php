<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Services\CommissionPayoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Buat Draft Pembayaran Komisi', 'section' => 'Referensi & Komisi'])]
class PayoutCreate extends Component
{
    #[Url(history: true)]
    public ?int $referrerId = null;

    /** @var array<int, int> */
    public array $selectedIds = [];

    public string $search = '';

    public string $note = '';

    public ?string $createdPayoutNumber = null;

    public ?int $createdPayoutId = null;

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function updatedReferrerId(): void
    {
        $this->selectedIds = [];
        $this->createdPayoutNumber = null;
    }

    public function saveDraft(CommissionPayoutService $service): void
    {
        Gate::authorize('referrals.manage');

        $validated = $this->validate([
            'referrerId' => ['required', 'exists:referrers,id'],
            'selectedIds' => ['required', 'array', 'min:1'],
            'selectedIds.*' => ['integer', 'exists:referral_commissions,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payout = $service->createDraft(
                Referrer::query()->findOrFail($validated['referrerId']),
                $validated['selectedIds'],
                auth()->user(),
                $validated['note'] ?: null,
            );
        } catch (RuntimeException $e) {
            // Eligibility may have changed since the list was rendered; the
            // re-render below reloads it from the backend query.
            $this->selectedIds = [];
            $this->addError('create', $e->getMessage());

            return;
        }

        $this->createdPayoutNumber = $payout->payout_number;
        $this->createdPayoutId = $payout->id;
        $this->selectedIds = [];
        $this->note = '';
        session()->flash('status', 'Draft batch '.$payout->payout_number.' berhasil dibuat.');
    }

    public function render(): \Illuminate\View\View
    {
        $service = app(CommissionPayoutService::class);
        $user = auth()->user();

        $referrerOptions = $this->referrerOptions($service, $user);

        $commissions = collect();
        $summaryCount = 0;
        $summaryTotal = '0';

        if ($this->referrerId !== null) {
            $commissions = $service->eligibleCommissionsQuery($this->referrerId)
                ->visibleTo($user)
                ->with(['application.user', 'application.payment', 'admissionPath', 'referralCategory'])
                ->when($this->search !== '', function ($query) {
                    $term = '%'.strtolower($this->search).'%';
                    $query->where(function ($q) use ($term) {
                        $q->whereRaw('LOWER(referral_commissions.referrer_name) LIKE ?', [$term])
                            ->orWhereHas('application', fn ($a) => $a
                                ->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                                ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term])));
                    });
                })
                ->orderByDesc('referral_commissions.id')
                ->get();

            if ($this->selectedIds !== []) {
                $amounts = DB::table('referral_commissions')
                    ->whereIn('id', $this->selectedIds)
                    ->where('referrer_id', $this->referrerId)
                    ->pluck('amount');
                $summaryCount = $amounts->count();
                foreach ($amounts as $amount) {
                    $summaryTotal = bcadd($summaryTotal, (string) $amount, 0);
                }
            }
        }

        return view('livewire.admin.referrals.payout-create', [
            'referrerOptions' => $referrerOptions,
            'commissions' => $commissions,
            'summaryCount' => $summaryCount,
            'summaryTotal' => $summaryTotal,
            'formatRupiah' => fn ($value): string => $this->formatRupiah($value),
        ]);
    }

    /**
     * Active referrers that currently have eligible commissions, with the
     * eligible count/sum for display only. The authoritative eligibility
     * decision is always revalidated by the service on save.
     */
    private function referrerOptions(CommissionPayoutService $service, $user): \Illuminate\Support\Collection
    {
        $candidateIds = ReferralCommission::query()
            ->whereNotNull('referrer_id')
            ->whereIn('status', ['approved', 'ready_to_pay'])
            ->join('commission_payout_allocations', 'commission_payout_allocations.commission_id', '=', 'referral_commissions.id')
            ->where('commission_payout_allocations.state', 'unassigned')
            ->where('commission_payout_allocations.is_anomalous', false)
            ->visibleTo($user)
            ->distinct()
            ->pluck('referral_commissions.referrer_id');

        return Referrer::query()
            ->active()
            ->whereIn('id', $candidateIds->all())
            ->orderBy('name')
            ->get()
            ->map(function (Referrer $referrer) use ($service, $user) {
                $eligible = $service->eligibleCommissionsQuery($referrer->id)->visibleTo($user);
                $referrer->eligible_count = (clone $eligible)->count();
                $referrer->eligible_total = (string) ((clone $eligible)->sum('referral_commissions.amount') ?? 0);

                return $referrer;
            })
            ->filter(fn (Referrer $referrer) => $referrer->eligible_count > 0)
            ->values();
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
