<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\AdmissionPath;
use App\Models\ReferralCategory;
use App\Models\ReferralCommissionRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Pengaturan Komisi', 'section' => 'Referensi & Komisi'])]
class Settings extends Component
{
    // Category form
    public string $categoryName = '';

    public int $categorySort = 0;

    public ?int $editingCategoryId = null;

    // Commission rule form
    public ?int $rulePathId = null;

    public ?int $ruleCategoryId = null;

    public string $ruleAmount = '';

    public ?int $editingRuleId = null;

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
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

    public function render()
    {
        return view('livewire.admin.referrals.settings', [
            'categories' => ReferralCategory::query()->withCount(['applications', 'commissionRules'])->orderBy('sort_order')->orderBy('name')->get(),
            'rules' => ReferralCommissionRule::query()->with(['admissionPath', 'referralCategory'])->orderBy('admission_path_id')->orderBy('referral_category_id')->get(),
            'paths' => AdmissionPath::query()->orderBy('sort_order')->get(),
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
