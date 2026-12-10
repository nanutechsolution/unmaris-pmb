<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\AdmissionPeriod;
use App\Models\CommissionPayout;
use App\Models\PaymentMethod;
use App\Models\Referrer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Pembayaran Komisi Referer', 'section' => 'Referensi & Komisi'])]
class Payouts extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $kindTab = 'payment';

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $referrerId = '';

    #[Url(history: true)]
    public string $periodId = '';

    #[Url(history: true)]
    public string $methodId = '';

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['kindTab', 'search', 'status', 'referrerId', 'periodId', 'methodId', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function setKindTab(string $kind): void
    {
        $this->kindTab = $kind;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'referrerId', 'periodId', 'methodId', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $user = auth()->user();

        $base = $this->visiblePayoutsQuery($user);

        $payouts = (clone $base)
            ->with(['referrer', 'paymentMethod', 'creator', 'payer', 'canceller', 'reversalPayouts' => fn ($q) => $q->whereIn('status', ['draft', 'paid'])])
            ->withCount('items')
            ->when($this->search !== '', function (Builder $query) {
                $term = '%'.strtolower($this->search).'%';
                $query->where(function (Builder $q) use ($term) {
                    $q->whereRaw('LOWER(commission_payouts.payout_number) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(commission_payouts.referrer_name_snapshot) LIKE ?', [$term]);
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('commission_payouts.status', $this->status))
            ->when($this->referrerId !== '', fn (Builder $query) => $query->where('commission_payouts.referrer_id', $this->referrerId))
            ->when($this->methodId !== '', fn (Builder $query) => $query->where('commission_payouts.payment_method_id', $this->methodId))
            ->when($this->periodId !== '', fn (Builder $query) => $query->whereHas('items.commission.application', fn (Builder $q) => $q->where('admission_period_id', $this->periodId)))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->where(function (Builder $q) {
                $q->whereDate('commission_payouts.paid_at', '>=', $this->dateFrom)
                    ->orWhere(function (Builder $q2) {
                        $q2->whereNull('commission_payouts.paid_at')
                            ->whereDate('commission_payouts.created_at', '>=', $this->dateFrom);
                    });
            }))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->where(function (Builder $q) {
                $q->whereDate('commission_payouts.paid_at', '<=', $this->dateTo)
                    ->orWhere(function (Builder $q2) {
                        $q2->whereNull('commission_payouts.paid_at')
                            ->whereDate('commission_payouts.created_at', '<=', $this->dateTo);
                    });
            }))
            ->latest('id')
            ->paginate($this->perPage);

        $totals = [
            'draft' => (clone $base)->where('status', CommissionPayout::STATUS_DRAFT)
                ->selectRaw('COUNT(*) as c, COALESCE(SUM(total_amount), 0) as s')->first(),
            'paid' => (clone $base)->where('status', CommissionPayout::STATUS_PAID)
                ->selectRaw('COUNT(*) as c, COALESCE(SUM(total_amount), 0) as s')->first(),
            'cancelled' => (clone $base)->where('status', CommissionPayout::STATUS_CANCELLED)
                ->selectRaw('COUNT(*) as c, COALESCE(SUM(total_amount), 0) as s')->first(),
        ];

        return view('livewire.admin.referrals.payouts', [
            'payouts' => $payouts,
            'totals' => $totals,
            'referrers' => Referrer::query()->orderBy('name')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('id')->get(),
            'methods' => PaymentMethod::query()->orderBy('sort_order')->get(),
            'formatRupiah' => fn ($value): string => $this->formatRupiah($value),
        ]);
    }

    /**
     * Payouts are listable only when every commission inside them is
     * visible to the user (same all-items rule as the payout policy).
     */
    private function visiblePayoutsQuery($user): Builder
    {
        return CommissionPayout::query()
            ->when($this->kindTab === 'payment', fn (Builder $q) => $q->where('commission_payouts.kind', CommissionPayout::KIND_PAYMENT))
            ->when($this->kindTab === 'reversal', fn (Builder $q) => $q->where('commission_payouts.kind', CommissionPayout::KIND_REVERSAL))
            ->whereHas('items')
            ->whereHas('items.commission', fn (Builder $q) => $q->visibleTo($user))
            ->whereDoesntHave('items', function (Builder $q) use ($user) {
                $q->whereDoesntHave('commission', fn (Builder $c) => $c->visibleTo($user));
            });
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
