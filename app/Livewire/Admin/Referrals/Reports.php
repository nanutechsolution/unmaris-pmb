<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\AdmissionPeriod;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Services\CommissionReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Laporan Komisi Referer', 'section' => 'Referensi & Komisi'])]
class Reports extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $periodId = '';

    #[Url(history: true)]
    public string $referrerId = '';

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    #[Url(history: true)]
    public string $txKind = 'payment';

    #[Url(history: true)]
    public string $txStatus = '';

    #[Url(history: true)]
    public string $txSearch = '';

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['periodId', 'referrerId', 'dateFrom', 'dateTo', 'txKind', 'txStatus', 'txSearch'], true)) {
            $this->resetPage();
        }
    }

    public function setTxKind(string $kind): void
    {
        $this->txKind = $kind;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['periodId', 'referrerId', 'dateFrom', 'dateTo', 'txKind', 'txStatus', 'txSearch']);
        $this->txKind = 'payment';
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $user = auth()->user();
        $service = app(CommissionReportService::class);

        $filters = [
            'period_id' => $this->periodId !== '' ? (int) $this->periodId : null,
            'referrer_id' => $this->referrerId !== '' ? (int) $this->referrerId : null,
            'date_from' => $this->dateFrom !== '' ? $this->dateFrom : null,
            'date_to' => $this->dateTo !== '' ? $this->dateTo : null,
        ];

        $report = $service->buildReport($user, $filters);

        $visibleReferrerIds = ReferralCommission::query()
            ->visibleTo($user)
            ->whereNotNull('referrer_id')
            ->distinct()
            ->pluck('referrer_id');

        return view('livewire.admin.referrals.reports', [
            'report' => $report,
            'transactions' => $service->transactions($user, $filters + [
                'kind' => $this->txKind !== '' ? $this->txKind : null,
                'status' => $this->txStatus !== '' ? $this->txStatus : null,
                'search' => $this->txSearch !== '' ? $this->txSearch : null,
            ], $this->perPage),
            'periods' => AdmissionPeriod::query()->orderByDesc('id')->get(),
            'referrers' => Referrer::query()->whereIn('id', $visibleReferrerIds->all())->orderBy('name')->get(),
            'formatRupiah' => fn ($value): string => $this->formatRupiah($value),
        ]);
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
