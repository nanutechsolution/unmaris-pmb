<?php

namespace App\Livewire\Admin\Master;

use App\Models\StudyProgram;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Program Studi', 'section' => 'Master PMB'])]
class ProgramManager extends Component
{
    public string $search = '';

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

        $program = StudyProgram::findOrFail($id);
        $this->editingId = $program->id;
        $this->form = [
            'code' => $program->code,
            'name' => $program->name,
            'degree' => $program->degree,
            'faculty' => $program->faculty,
            'accreditation' => $program->accreditation,
            'quota' => $program->quota,
            'tuition_fee' => $program->tuition_fee,
            'description' => $program->description,
            'sort_order' => $program->sort_order,
            'is_active' => (bool) $program->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $validated = $this->validate([
            'form.code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('study_programs', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255', Rule::unique('study_programs', 'name')->ignore($this->editingId)],
            'form.degree' => ['required', 'in:D3,D4,S1,S2,S3'],
            'form.faculty' => ['nullable', 'string', 'max:255'],
            'form.accreditation' => ['nullable', 'string', 'max:50'],
            'form.quota' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'form.tuition_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'form.is_active' => ['boolean'],
        ], [
            'form.code.unique' => 'Kode program studi sudah digunakan.',
            'form.name.unique' => 'Nama program studi sudah terdaftar.',
            'form.code.alpha_dash' => 'Kode hanya boleh berisi huruf, angka, strip, dan garis bawah.',
        ]);

        $payload = $validated['form'];
        $payload['code'] = strtolower(trim($payload['code']));
        $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);
        $payload['quota'] = $payload['quota'] !== '' ? (int) $payload['quota'] : null;
        $payload['tuition_fee'] = ($payload['tuition_fee'] ?? '') !== '' ? (float) $payload['tuition_fee'] : null;

        StudyProgram::updateOrCreate(['id' => $this->editingId], $payload);

        session()->flash('status', $this->editingId ? 'Program studi berhasil diperbarui.' : 'Program studi berhasil ditambahkan.');

        $this->closeForm();
    }

    public ?int $confirmingToggleId = null;

    public string $confirmingName = '';

    public bool $confirmingActive = false;

    public function openConfirmToggle(int $id): void
    {
        $program = \App\Models\StudyProgram::query()->findOrFail($id);

        $this->confirmingToggleId = $program->id;
        $this->confirmingName = $program->name;
        $this->confirmingActive = (bool) $program->is_active;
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
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah program studi ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $program = StudyProgram::findOrFail($id);
        $program->forceFill(['is_active' => ! $program->is_active])->save();

        session()->flash('status', 'Status program studi '.$program->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $program = StudyProgram::findOrFail($id);

        if (
            $program->firstChoiceApplications()->exists()
            || $program->secondChoiceApplications()->exists()
            || $program->acceptedApplications()->exists()
        ) {
            $this->addError('delete', 'Program studi sudah dipilih pendaftar sehingga tidak dapat dihapus. Nonaktifkan saja.');

            return;
        }

        $program->delete();
        session()->flash('status', 'Program studi berhasil dihapus.');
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
            'degree' => 'S1',
            'faculty' => '',
            'accreditation' => '',
            'quota' => '',
            'tuition_fee' => '',
            'description' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.master.program-manager', [
            'programs' => StudyProgram::query()
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%'))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
