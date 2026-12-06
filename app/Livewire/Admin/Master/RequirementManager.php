<?php

namespace App\Livewire\Admin\Master;

use App\Models\AdmissionPeriod;
use App\Models\DocumentRequirement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Persyaratan Dokumen', 'section' => 'Master PMB'])]
class RequirementManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('master.manage');
        $this->resetForm();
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

        $requirement = DocumentRequirement::findOrFail($id);
        $this->editingId = $requirement->id;
        $this->form = [
            'admission_period_id' => $requirement->admission_period_id,
            'code' => $requirement->code,
            'name' => $requirement->name,
            'description' => $requirement->description,
            'is_required' => (bool) $requirement->is_required,
            'allowed_extensions' => $requirement->allowed_extensions,
            'max_size_kb' => $requirement->max_size_kb,
            'sort_order' => $requirement->sort_order,
            'is_active' => (bool) $requirement->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $this->form['allowed_extensions'] = strtolower(str_replace(' ', '', (string) $this->form['allowed_extensions']));

        $validated = $this->validate([
            'form.admission_period_id' => ['nullable', 'exists:admission_periods,id'],
            'form.code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('document_requirements', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:1000'],
            'form.is_required' => ['boolean'],
            'form.allowed_extensions' => ['required', 'string', 'regex:/^[a-z0-9]+(,[a-z0-9]+)*$/'],
            'form.max_size_kb' => ['required', 'integer', 'min:64', 'max:51200'],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'form.is_active' => ['boolean'],
        ], [
            'form.allowed_extensions.regex' => 'Format ekstensi tidak valid. Contoh: jpg,jpeg,png,pdf.',
            'form.code.unique' => 'Kode persyaratan sudah digunakan.',
        ]);

        $payload = $validated['form'];
        $payload['code'] = strtolower(trim($payload['code']));
        $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);
        $payload['max_size_kb'] = (int) $payload['max_size_kb'];

        DocumentRequirement::updateOrCreate(['id' => $this->editingId], $payload);

        session()->flash('status', $this->editingId ? 'Persyaratan dokumen berhasil diperbarui.' : 'Persyaratan dokumen berhasil ditambahkan.');

        $this->closeForm();
    }

    public ?int $confirmingToggleId = null;

    public string $confirmingName = '';

    public bool $confirmingActive = false;

    public function openConfirmToggle(int $id): void
    {
        $requirement = \App\Models\DocumentRequirement::query()->findOrFail($id);

        $this->confirmingToggleId = $requirement->id;
        $this->confirmingName = $requirement->name;
        $this->confirmingActive = (bool) $requirement->is_active;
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
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah persyaratan ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $requirement = DocumentRequirement::findOrFail($id);
        $requirement->forceFill(['is_active' => ! $requirement->is_active])->save();

        session()->flash('status', 'Status persyaratan '.$requirement->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $requirement = DocumentRequirement::findOrFail($id);

        if ($requirement->documents()->exists()) {
            $this->addError('delete', 'Persyaratan sudah memiliki dokumen unggahan. Nonaktifkan saja.');

            return;
        }

        $requirement->delete();
        session()->flash('status', 'Persyaratan dokumen berhasil dihapus.');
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
            'admission_period_id' => null,
            'code' => '',
            'name' => '',
            'description' => '',
            'is_required' => true,
            'allowed_extensions' => 'jpg,jpeg,png,pdf',
            'max_size_kb' => 5120,
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.master.requirement-manager', [
            'requirements' => DocumentRequirement::query()->with('admissionPeriod')->orderBy('sort_order')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
        ]);
    }
}
