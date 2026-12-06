<?php

namespace App\Livewire\Admin\Master;

use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionScheduleItem;
use App\Models\AdmissionWave;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Periode & Gelombang', 'section' => 'Master PMB'])]
class PeriodManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?int $selectedPeriodId = null;

    public ?int $waveEditingId = null;

    /** @var array<string, mixed> */
    public array $waveForm = [];

    public ?int $scheduleEditingId = null;

    /** @var array<string, mixed> */
    public array $scheduleForm = [];

    public function mount(): void
    {
        Gate::authorize('master.manage');

        $this->selectedPeriodId = AdmissionPeriod::current()?->id
            ?? AdmissionPeriod::query()->orderByDesc('registration_start')->value('id');

        $this->resetPeriodForm();
        $this->resetWaveForm();
        $this->resetScheduleForm();
    }

    public function create(): void
    {
        Gate::authorize('master.manage');
        $this->resetPeriodForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('master.manage');

        $period = AdmissionPeriod::with('academicYear')->findOrFail($id);
        $this->editingId = $period->id;
        $this->form = [
            'academic_year_name' => $period->academicYear?->name ?? '',
            'academic_year_start' => $period->academicYear?->starts_on?->format('Y-m-d') ?? '',
            'academic_year_end' => $period->academicYear?->ends_on?->format('Y-m-d') ?? '',
            'name' => $period->name,
            'description' => $period->description,
            'registration_start' => $period->registration_start?->format('Y-m-d'),
            'registration_end' => $period->registration_end?->format('Y-m-d'),
            'announcement_date' => $period->announcement_date?->format('Y-m-d'),
            'is_active' => (bool) $period->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('master.manage');

        $validated = $this->validate([
            'form.academic_year_name' => ['required', 'string', 'max:20'],
            'form.academic_year_start' => ['required', 'date'],
            'form.academic_year_end' => ['required', 'date', 'after:form.academic_year_start'],
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.registration_start' => ['required', 'date'],
            'form.registration_end' => ['required', 'date', 'after_or_equal:form.registration_start'],
            'form.announcement_date' => ['nullable', 'date', 'after_or_equal:form.registration_end'],
            'form.is_active' => ['boolean'],
        ], [
            'form.registration_end.after_or_equal' => 'Tanggal akhir pendaftaran tidak boleh sebelum tanggal mulai.',
            'form.announcement_date.after_or_equal' => 'Tanggal pengumuman tidak boleh sebelum akhir pendaftaran.',
        ]);

        $academicYear = AcademicYear::updateOrCreate(
            ['name' => trim($validated['form']['academic_year_name'])],
            [
                'starts_on' => $validated['form']['academic_year_start'],
                'ends_on' => $validated['form']['academic_year_end'],
            ],
        );

        if ($validated['form']['is_active']) {
            AdmissionPeriod::query()->whereKeyNot($this->editingId ?? 0)->update(['is_active' => false]);
            AcademicYear::query()->whereKeyNot($academicYear->id)->update(['is_active' => false]);
            $academicYear->forceFill(['is_active' => true])->save();
        }

        $slugBase = Str::slug($validated['form']['name']);
        $slug = $slugBase;
        $suffix = 2;
        while (AdmissionPeriod::query()->where('slug', $slug)->whereKeyNot($this->editingId ?? 0)->exists()) {
            $slug = $slugBase.'-'.$suffix++;
        }

        $period = AdmissionPeriod::updateOrCreate(
            ['id' => $this->editingId],
            [
                'academic_year_id' => $academicYear->id,
                'name' => $validated['form']['name'],
                'slug' => $slug,
                'description' => $validated['form']['description'] ?: null,
                'registration_start' => $validated['form']['registration_start'],
                'registration_end' => $validated['form']['registration_end'],
                'announcement_date' => $validated['form']['announcement_date'] ?: null,
                'is_active' => (bool) $validated['form']['is_active'],
            ],
        );

        $this->selectedPeriodId = $period->id;
        session()->flash('status', $this->editingId ? 'Periode penerimaan berhasil diperbarui.' : 'Periode penerimaan berhasil ditambahkan.');

        $this->closeForm();
    }

    public ?int $confirmingToggleId = null;

    public string $confirmingName = '';

    public bool $confirmingActive = false;

    public function openConfirmToggle(int $id): void
    {
        $period = AdmissionPeriod::query()->findOrFail($id);

        $this->confirmingToggleId = $period->id;
        $this->confirmingName = $period->name;
        $this->confirmingActive = (bool) $period->is_active;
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
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah periode ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggle(int $id): void
    {
        Gate::authorize('master.manage');

        $period = AdmissionPeriod::findOrFail($id);
        $period->forceFill(['is_active' => ! $period->is_active])->save();

        if ($period->is_active) {
            AdmissionPeriod::query()->whereKeyNot($period->id)->update(['is_active' => false]);
        }

        session()->flash('status', 'Status periode '.$period->name.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $period = AdmissionPeriod::findOrFail($id);

        if ($period->applications()->exists()) {
            $this->addError('delete', 'Periode sudah memiliki pendaftar sehingga tidak dapat dihapus. Nonaktifkan saja.');

            return;
        }

        $period->delete();

        if ($this->selectedPeriodId === $id) {
            $this->selectedPeriodId = AdmissionPeriod::query()->orderByDesc('registration_start')->value('id');
        }

        session()->flash('status', 'Periode penerimaan berhasil dihapus.');
    }

    public function selectPeriod(int $id): void
    {
        $this->selectedPeriodId = $id;
        $this->resetWaveForm();
        $this->resetScheduleForm();
    }

    public function createWave(): void
    {
        Gate::authorize('master.manage');
        $this->resetWaveForm();
    }

    public function editWave(int $id): void
    {
        Gate::authorize('master.manage');

        $wave = AdmissionWave::findOrFail($id);
        $this->waveEditingId = $wave->id;
        $this->waveForm = [
            'name' => $wave->name,
            'registration_start' => $wave->registration_start?->format('Y-m-d'),
            'registration_end' => $wave->registration_end?->format('Y-m-d'),
            'sort_order' => $wave->sort_order,
            'is_active' => (bool) $wave->is_active,
        ];
        $this->resetErrorBag('waveForm');
    }

    public function saveWave(): void
    {
        Gate::authorize('master.manage');

        if (! $this->selectedPeriodId) {
            $this->addError('waveForm.name', 'Pilih periode terlebih dahulu.');

            return;
        }

        $validated = $this->validate([
            'waveForm.name' => ['required', 'string', 'max:100', Rule::unique('admission_waves', 'name')->where('admission_period_id', $this->selectedPeriodId)->ignore($this->waveEditingId)],
            'waveForm.registration_start' => ['required', 'date'],
            'waveForm.registration_end' => ['required', 'date', 'after_or_equal:waveForm.registration_start'],
            'waveForm.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'waveForm.is_active' => ['boolean'],
        ]);

        AdmissionWave::updateOrCreate(
            ['id' => $this->waveEditingId],
            [
                'admission_period_id' => $this->selectedPeriodId,
                'name' => $validated['waveForm']['name'],
                'registration_start' => $validated['waveForm']['registration_start'],
                'registration_end' => $validated['waveForm']['registration_end'],
                'sort_order' => (int) ($validated['waveForm']['sort_order'] ?? 0),
                'is_active' => (bool) $validated['waveForm']['is_active'],
            ],
        );

        session()->flash('status', $this->waveEditingId ? 'Gelombang berhasil diperbarui.' : 'Gelombang berhasil ditambahkan.');
        $this->resetWaveForm();
    }

    public function deleteWave(int $id): void
    {
        Gate::authorize('master.manage');

        $wave = AdmissionWave::findOrFail($id);

        if ($wave->admissionPeriod?->applications()->where('admission_wave_id', $wave->id)->exists()) {
            $this->addError('waveForm.name', 'Gelombang sudah dipakai pendaftar sehingga tidak dapat dihapus. Nonaktifkan saja.');

            return;
        }

        $wave->delete();
        session()->flash('status', 'Gelombang berhasil dihapus.');
    }

    public function createSchedule(): void
    {
        Gate::authorize('master.manage');
        $this->resetScheduleForm();
    }

    public function editSchedule(int $id): void
    {
        Gate::authorize('master.manage');

        $item = AdmissionScheduleItem::findOrFail($id);
        $this->scheduleEditingId = $item->id;
        $this->scheduleForm = [
            'title' => $item->title,
            'description' => $item->description,
            'starts_on' => $item->starts_on?->format('Y-m-d'),
            'ends_on' => $item->ends_on?->format('Y-m-d'),
            'sort_order' => $item->sort_order,
        ];
        $this->resetErrorBag('scheduleForm');
    }

    public function saveSchedule(): void
    {
        Gate::authorize('master.manage');

        if (! $this->selectedPeriodId) {
            $this->addError('scheduleForm.title', 'Pilih periode terlebih dahulu.');

            return;
        }

        $validated = $this->validate([
            'scheduleForm.title' => ['required', 'string', 'max:255'],
            'scheduleForm.description' => ['nullable', 'string', 'max:1000'],
            'scheduleForm.starts_on' => ['nullable', 'date'],
            'scheduleForm.ends_on' => ['nullable', 'date', 'after_or_equal:scheduleForm.starts_on'],
            'scheduleForm.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        AdmissionScheduleItem::updateOrCreate(
            ['id' => $this->scheduleEditingId],
            [
                'admission_period_id' => $this->selectedPeriodId,
                'title' => $validated['scheduleForm']['title'],
                'description' => $validated['scheduleForm']['description'] ?: null,
                'starts_on' => $validated['scheduleForm']['starts_on'] ?: null,
                'ends_on' => $validated['scheduleForm']['ends_on'] ?: null,
                'sort_order' => (int) ($validated['scheduleForm']['sort_order'] ?? 0),
            ],
        );

        session()->flash('status', $this->scheduleEditingId ? 'Jadwal berhasil diperbarui.' : 'Jadwal berhasil ditambahkan.');
        $this->resetScheduleForm();
    }

    public function deleteSchedule(int $id): void
    {
        Gate::authorize('master.manage');

        AdmissionScheduleItem::findOrFail($id)->delete();
        session()->flash('status', 'Jadwal berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetPeriodForm();
    }

    private function resetPeriodForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'academic_year_name' => '',
            'academic_year_start' => '',
            'academic_year_end' => '',
            'name' => '',
            'description' => '',
            'registration_start' => '',
            'registration_end' => '',
            'announcement_date' => '',
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    private function resetWaveForm(): void
    {
        $this->waveEditingId = null;
        $this->waveForm = [
            'name' => '',
            'registration_start' => '',
            'registration_end' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag('waveForm');
    }

    private function resetScheduleForm(): void
    {
        $this->scheduleEditingId = null;
        $this->scheduleForm = [
            'title' => '',
            'description' => '',
            'starts_on' => '',
            'ends_on' => '',
            'sort_order' => 0,
        ];
        $this->resetErrorBag('scheduleForm');
    }

    public function render()
    {
        $selectedPeriod = $this->selectedPeriodId
            ? AdmissionPeriod::with(['waves', 'scheduleItems'])->find($this->selectedPeriodId)
            : null;

        return view('livewire.admin.master.period-manager', [
            'periods' => AdmissionPeriod::query()->with('academicYear')->withCount('applications')->orderByDesc('registration_start')->get(),
            'selectedPeriod' => $selectedPeriod,
        ]);
    }
}
