<?php

namespace App\Livewire\Admin\Master;

use App\Models\AdmissionFee;
use App\Models\AdmissionPath;
use App\Models\AdmissionPathProgram;
use App\Models\AdmissionPeriod;
use App\Models\StudyProgram;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Jalur Penerimaan', 'section' => 'Master PMB'])]
class PathManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?int $feePeriodId = null;

    /** @var array<int|string, mixed> */
    public array $feeForm = [];

    public ?int $availabilityPeriodId = null;

    /** @var array<int, array<int, bool>> pathId => [programId => available] */
    public array $programAvailability = [];

    public function mount(): void
    {
        Gate::authorize('master.manage');
        $this->resetForm();

        $this->feePeriodId = AdmissionPeriod::current()?->id
            ?? AdmissionPeriod::query()->orderByDesc('registration_start')->value('id');
        $this->availabilityPeriodId = $this->feePeriodId;
        $this->loadFees();
        $this->loadAvailability();
    }

    public function selectFeePeriod(int $periodId): void
    {
        $this->feePeriodId = $periodId;
        $this->loadFees();
    }

    public function updatedFeePeriodId($value): void
    {
        $this->availabilityPeriodId = $value ? (int) $value : null;
        $this->loadFees();
        $this->loadAvailability();
    }

    public function updatedAvailabilityPeriodId($value): void
    {
        $this->loadAvailability();
    }

    private function loadAvailability(): void
    {
        $this->programAvailability = [];

        if (! $this->availabilityPeriodId) {
            return;
        }

        foreach (AdmissionPathProgram::query()
            ->where('admission_period_id', $this->availabilityPeriodId)
            ->get() as $row) {
            $this->programAvailability[$row->admission_path_id][$row->study_program_id] = (bool) $row->is_active;
        }
    }

    public function toggleProgram(int $pathId, int $programId): void
    {
        Gate::authorize('master.manage');

        $periodId = $this->availabilityPeriodId ?? $this->feePeriodId;
        if (! $periodId) {
            session()->flash('status', 'Pilih periode terlebih dahulu.');

            return;
        }

        $row = AdmissionPathProgram::query()
            ->where('admission_period_id', $periodId)
            ->where('admission_path_id', $pathId)
            ->where('study_program_id', $programId)
            ->first();

        AdmissionPathProgram::updateOrCreate(
            [
                'admission_period_id' => $periodId,
                'admission_path_id' => $pathId,
                'study_program_id' => $programId,
            ],
            ['is_active' => ! ($row?->is_active ?? false)],
        );

        $this->loadAvailability();
        session()->flash('status', 'Ketersediaan program studi pada jalur berhasil diperbarui.');
    }

    private function loadFees(): void
    {
        $this->feeForm = [];

        if (! $this->feePeriodId) {
            return;
        }

        $fees = AdmissionFee::query()
            ->where('admission_period_id', $this->feePeriodId)
            ->get()
            ->keyBy('admission_path_id');

        foreach (AdmissionPath::query()->orderBy('sort_order')->get() as $path) {
            $fee = $fees->get($path->id);
            $this->feeForm[$path->id] = $fee && $fee->is_active ? (string) (int) $fee->amount : '';
        }
    }

    public function saveFees(): void
    {
        Gate::authorize('master.manage');

        if (! $this->feePeriodId) {
            $this->addError('feeForm', 'Pilih periode terlebih dahulu.');

            return;
        }

        $validated = $this->validate([
            'feeForm' => ['array'],
            'feeForm.*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ], [
            'feeForm.*.numeric' => 'Nominal biaya harus berupa angka.',
        ]);

        foreach (AdmissionPath::query()->get() as $path) {
            $amount = $validated['feeForm'][$path->id] ?? null;

            AdmissionFee::updateOrCreate(
                ['admission_period_id' => $this->feePeriodId, 'admission_path_id' => $path->id],
                [
                    'amount' => $amount !== null && $amount !== '' ? (float) $amount : 0,
                    'is_active' => $amount !== null && $amount !== '' && (float) $amount > 0,
                ],
            );
        }

        $this->loadFees();
        session()->flash('status', 'Biaya pendaftaran per jalur berhasil disimpan.');
    }

    public function create(): void
    {
        Gate::authorize('master.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('master.manage');

        $path = AdmissionPath::findOrFail($id);
        $this->editingId = $path->id;
        $this->form = [
            'code' => $path->code,
            'name' => $path->name,
            'description' => $path->description,
            'sort_order' => $path->sort_order,
            'is_active' => (bool) $path->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $validated = $this->validate([
            'form.code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('admission_paths', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255', Rule::unique('admission_paths', 'name')->ignore($this->editingId)],
            'form.description' => ['nullable', 'string', 'max:1000'],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'form.is_active' => ['boolean'],
        ]);

        $payload = $validated['form'];
        $payload['code'] = strtolower(trim($payload['code']));
        $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);

        AdmissionPath::updateOrCreate(['id' => $this->editingId], $payload);

        session()->flash('status', $this->editingId ? 'Jalur penerimaan berhasil diperbarui.' : 'Jalur penerimaan berhasil ditambahkan.');

        $this->closeForm();
    }

    public ?int $confirmingToggleId = null;

    public string $confirmingName = '';

    public bool $confirmingActive = false;

    public function openConfirmToggle(int $id): void
    {
        $path = \App\Models\AdmissionPath::query()->findOrFail($id);

        $this->confirmingToggleId = $path->id;
        $this->confirmingName = $path->name;
        $this->confirmingActive = (bool) $path->is_active;
        $this->resetErrorBag('action');
    }

    public function closeConfirm(): void
    {
        $this->confirmingToggleId = null;
        $this->resetErrorBag('action');
    }

    public function confirmToggle(): void
    {
        if (! $this->confirmingToggleId) {
            return;
        }

        try {
            $this->toggle($this->confirmingToggleId);
        } catch (AuthorizationException) {
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah jalur ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $path = AdmissionPath::findOrFail($id);
        $path->forceFill(['is_active' => ! $path->is_active])->save();

        session()->flash('status', 'Status jalur '.$path->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $path = AdmissionPath::findOrFail($id);

        if ($path->applications()->exists() || $path->fees()->exists()) {
            $this->addError('delete', 'Jalur sudah dipakai pendaftar atau memiliki biaya. Nonaktifkan saja.');

            return;
        }

        $path->delete();
        session()->flash('status', 'Jalur penerimaan berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'code' => '',
            'name' => '',
            'description' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.master.path-manager', [
            'paths' => AdmissionPath::query()->withCount('fees')->orderBy('sort_order')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'programs' => StudyProgram::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
