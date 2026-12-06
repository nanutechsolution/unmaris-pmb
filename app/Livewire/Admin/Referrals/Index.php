<?php

namespace App\Livewire\Admin\Referrals;

use App\Enums\ReferralCommissionStatus;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionRule;
use App\Models\Referrer;
use App\Services\CommissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Referensi & Komisi', 'section' => 'Referensi & Komisi'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $pathId = '';

    #[Url(history: true)]
    public string $categoryId = '';

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $referrerId = '';

    #[Url(history: true)]
    public string $periodId = '';

    #[Url(history: true)]
    public string $allocationStatus = '';

    // Category form
    public string $categoryName = '';

    public int $categorySort = 0;

    public ?int $editingCategoryId = null;

    // Commission rule form
    public ?int $rulePathId = null;

    public ?int $ruleCategoryId = null;

    public string $ruleAmount = '';

    public ?int $editingRuleId = null;

    // Cancellation
    public ?int $cancellingId = null;

    public string $cancelReason = '';

    // Confirmation modal for approve / mark-ready-to-pay
    public ?int $confirmingCommissionId = null;

    public string $confirmKind = '';

    public string $confirmIdentity = '';

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['status', 'pathId', 'categoryId', 'search', 'referrerId', 'periodId', 'allocationStatus'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('status', 'pathId', 'categoryId', 'search', 'referrerId', 'periodId', 'allocationStatus');
        $this->resetPage();
    }

    public function saveCategory(): void
    {
        Gate::authorize('referrals.manage');

        $validated = $this->validate([
            'categoryName' => ['required', 'string', 'max:100', Rule::unique('referral_categories', 'name')->ignore($this->editingCategoryId)],
            'categorySort' => ['integer', 'min:0', 'max:999'],
        ], [
            'categoryName.required' => 'Nama kategori wajib diisi.',
            'categoryName.unique' => 'Kategori dengan nama ini sudah ada.',
        ]);

        ReferralCategory::updateOrCreate(
            ['id' => $this->editingCategoryId],
            ['name' => trim($validated['categoryName']), 'sort_order' => (int) $validated['categorySort'], 'is_active' => true],
        );

        $this->resetCategoryForm();
        session()->flash('status', 'Kategori pemberi referensi berhasil disimpan.');
    }

    public function editCategory(int $id): void
    {
        Gate::authorize('referrals.manage');

        $category = ReferralCategory::findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->categoryName = $category->name;
        $this->categorySort = $category->sort_order;
    }

    public function toggleCategory(int $id): void
    {
        Gate::authorize('referrals.manage');

        $category = ReferralCategory::findOrFail($id);
        $category->forceFill(['is_active' => ! $category->is_active])->save();

        session()->flash('status', 'Status kategori '.$category->name.' diperbarui.');
    }

    public function saveRule(): void
    {
        Gate::authorize('referrals.manage');

        $validated = $this->validate([
            'rulePathId' => ['required', Rule::exists('admission_paths', 'id')],
            'ruleCategoryId' => ['required', Rule::exists('referral_categories', 'id')],
            'ruleAmount' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ], [
            'rulePathId.required' => 'Jalur wajib dipilih.',
            'ruleCategoryId.required' => 'Kategori pemberi referensi wajib dipilih.',
            'ruleAmount.required' => 'Nominal komisi wajib diisi.',
            'ruleAmount.numeric' => 'Nominal komisi harus berupa angka.',
        ]);

        ReferralCommissionRule::updateOrCreate(
            $this->editingRuleId
                ? ['id' => $this->editingRuleId]
                : [
                    'admission_path_id' => (int) $validated['rulePathId'],
                    'referral_category_id' => (int) $validated['ruleCategoryId'],
                ],
            [
                'admission_path_id' => (int) $validated['rulePathId'],
                'referral_category_id' => (int) $validated['ruleCategoryId'],
                'amount' => (int) $validated['ruleAmount'],
                'is_active' => true,
            ],
        );

        $this->resetRuleForm();
        session()->flash('status', 'Aturan komisi berhasil disimpan.');
    }

    public function editRule(int $id): void
    {
        Gate::authorize('referrals.manage');

        $rule = ReferralCommissionRule::findOrFail($id);
        $this->editingRuleId = $rule->id;
        $this->rulePathId = $rule->admission_path_id;
        $this->ruleCategoryId = $rule->referral_category_id;
        $this->ruleAmount = (string) $rule->amount;
    }

    public function toggleRule(int $id): void
    {
        Gate::authorize('referrals.manage');

        $rule = ReferralCommissionRule::findOrFail($id);
        $rule->forceFill(['is_active' => ! $rule->is_active])->save();

        session()->flash('status', 'Aturan komisi diperbarui.');
    }

    public function openConfirmCommission(int $id, string $kind): void
    {
        if (! in_array($kind, ['approve', 'ready'], true)) {
            return;
        }

        $commission = ReferralCommission::query()->with('application.user')->findOrFail($id);

        $this->confirmingCommissionId = $commission->id;
        $this->confirmKind = $kind;
        $this->confirmIdentity = 'Komisi untuk '.($commission->referrer_name ?? '—')
            .' — pendaftar '.($commission->application?->user?->name ?? '—')
            .' · Rp '.number_format((float) $commission->amount, 0, ',', '.');
        $this->resetErrorBag('commissions');
    }

    public function closeConfirm(): void
    {
        $this->confirmingCommissionId = null;
        $this->confirmKind = '';
        $this->confirmIdentity = '';
        $this->resetErrorBag('commissions');
    }

    public function confirmCommission(CommissionService $service): void
    {
        if (! $this->confirmingCommissionId) {
            return;
        }

        try {
            if ($this->confirmKind === 'ready') {
                $this->markReady($this->confirmingCommissionId, $service);
            } else {
                $this->approve($this->confirmingCommissionId, $service);
            }
        } catch (AuthorizationException) {
            $this->addError('commissions', 'Anda tidak memiliki kewenangan untuk mengubah komisi ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('commissions')) {
            $this->closeConfirm();
        }
    }

    public function approve(int $id, CommissionService $service): void
    {
        Gate::authorize('referrals.manage');

        try {
            $service->approve(ReferralCommission::findOrFail($id), auth()->user());
            session()->flash('status', 'Komisi disetujui.');
        } catch (RuntimeException $exception) {
            $this->addError('commissions', $exception->getMessage());
        }
    }

    public function markReady(int $id, CommissionService $service): void
    {
        Gate::authorize('referrals.manage');

        try {
            $service->markReadyToPay(ReferralCommission::findOrFail($id), auth()->user());
            session()->flash('status', 'Komisi ditandai siap dibayarkan.');
        } catch (RuntimeException $exception) {
            $this->addError('commissions', $exception->getMessage());
        }
    }

    public function startCancel(int $id): void
    {
        Gate::authorize('referrals.manage');

        $this->cancellingId = $id;
        $this->cancelReason = '';
        $this->resetErrorBag('cancelReason');
    }

    public function cancelCommission(int $id, CommissionService $service): void
    {
        Gate::authorize('referrals.manage');

        $this->validate([
            'cancelReason' => ['required', 'string', 'max:500'],
        ], [
            'cancelReason.required' => 'Alasan pembatalan komisi wajib diisi.',
        ]);

        try {
            $service->cancel(ReferralCommission::findOrFail($id), auth()->user(), $this->cancelReason);
            session()->flash('status', 'Komisi dibatalkan.');
            $this->cancellingId = null;
            $this->cancelReason = '';
        } catch (RuntimeException $exception) {
            $this->addError('commissions', $exception->getMessage());
        }
    }

    public function render()
    {
        $user = auth()->user();

        $base = ReferralCommission::query()->visibleTo($user);

        $commissions = (clone $base)
            ->with(['application.user', 'admissionPath', 'referralCategory', 'approver', 'payer', 'referrer', 'payoutAllocation.currentItem.payout'])
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->pathId !== '', fn ($query) => $query->where('admission_path_id', $this->pathId))
            ->when($this->categoryId !== '', fn ($query) => $query->where('referral_category_id', $this->categoryId))
            ->when($this->referrerId !== '', fn ($query) => $query->where('referrer_id', $this->referrerId))
            ->when($this->periodId !== '', fn ($query) => $query->whereHas('application', fn ($q) => $q->where('admission_period_id', $this->periodId)))
            ->when($this->allocationStatus === 'anomalous', fn ($query) => $query->whereHas('payoutAllocation', fn ($q) => $q->where('is_anomalous', true)))
            ->when($this->allocationStatus !== '' && $this->allocationStatus !== 'anomalous', fn ($query) => $query->whereHas('payoutAllocation', fn ($q) => $q->where('state', $this->allocationStatus)))
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';
                $query->where(function ($commission) use ($term) {
                    $commission->whereRaw('LOWER(referrer_name) LIKE ?', [$term])
                        ->orWhereHas('application', fn ($application) => $application
                            ->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                            ->orWhereHas('user', fn ($applicant) => $applicant
                                ->whereRaw('LOWER(name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(email) LIKE ?', [$term])));
                });
            })
            ->latest('id')
            ->paginate(15);

        $totals = [
            'pending_amount' => (clone $base)->where('status', ReferralCommissionStatus::PendingApproval->value)->sum('amount'),
            'pending_count' => (clone $base)->where('status', ReferralCommissionStatus::PendingApproval->value)->count(),
            'approved_amount' => (clone $base)->whereIn('status', [
                ReferralCommissionStatus::Approved->value,
                ReferralCommissionStatus::ReadyToPay->value,
            ])->sum('amount'),
            'eligible_amount' => (clone $base)
                ->whereIn('status', [
                    ReferralCommissionStatus::Approved->value,
                    ReferralCommissionStatus::ReadyToPay->value,
                ])
                ->whereHas('payoutAllocation', fn ($q) => $q->where('state', 'unassigned')->where('is_anomalous', false))
                ->sum('referral_commissions.amount'),
            'eligible_count' => (clone $base)
                ->whereIn('status', [
                    ReferralCommissionStatus::Approved->value,
                    ReferralCommissionStatus::ReadyToPay->value,
                ])
                ->whereHas('payoutAllocation', fn ($q) => $q->where('state', 'unassigned')->where('is_anomalous', false))
                ->count(),
            'draft_amount' => (clone $base)
                ->whereHas('payoutAllocation', fn ($q) => $q->where('state', 'reserved'))
                ->sum('referral_commissions.amount'),
            'draft_count' => (clone $base)
                ->whereHas('payoutAllocation', fn ($q) => $q->where('state', 'reserved'))
                ->count(),
            'paid_amount' => (clone $base)->where('status', ReferralCommissionStatus::Paid->value)->sum('amount'),
            'paid_count' => (clone $base)->where('status', ReferralCommissionStatus::Paid->value)->count(),
        ];

        return view('livewire.admin.referrals.index', [
            'commissions' => $commissions,
            'totals' => $totals,
            'categories' => ReferralCategory::query()->withCount(['applications', 'commissionRules'])->orderBy('sort_order')->orderBy('name')->get(),
            'rules' => ReferralCommissionRule::query()->with(['admissionPath', 'referralCategory'])->orderBy('admission_path_id')->orderBy('referral_category_id')->get(),
            'paths' => AdmissionPath::query()->orderBy('sort_order')->get(),
            'statuses' => ReferralCommissionStatus::options(),
            'referrers' => Referrer::query()->orderBy('name')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('id')->get(),
            'allocationStatuses' => [
                'unassigned' => 'Belum masuk batch',
                'reserved' => 'Dalam batch draft',
                'paid' => 'Sudah dibayar',
                'reversing' => 'Sedang direversal',
                'paid_legacy' => 'Dibayar manual lama',
                'anomalous' => 'Anomali',
            ],
        ]);
    }

    private function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->categorySort = 0;
        $this->resetErrorBag(['categoryName', 'categorySort']);
    }

    private function resetRuleForm(): void
    {
        $this->editingRuleId = null;
        $this->rulePathId = null;
        $this->ruleCategoryId = null;
        $this->ruleAmount = '';
        $this->resetErrorBag(['rulePathId', 'ruleCategoryId', 'ruleAmount']);
    }
}
