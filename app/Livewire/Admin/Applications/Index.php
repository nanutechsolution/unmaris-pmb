<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\StudyProgram;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Data Pendaftar', 'section' => 'Data Pendaftar'])]
class Index extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $period = '';

    #[Url(history: true)]
    public string $path = '';

    #[Url(history: true)]
    public string $program = '';

    public function mount(): void
    {
        Gate::authorize('applications.viewAny');

        if ($this->period === '') {
            $this->period = (string) (AdmissionPeriod::current()?->id ?? '');
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'period', 'path', 'program'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'path', 'program');
        $this->period = (string) (AdmissionPeriod::current()?->id ?? '');
        $this->resetPage();
    }

    public function render()
    {
        $applications = Application::query()
            ->visibleTo(auth()->user())
            ->with(['user', 'firstChoice', 'secondChoice', 'admissionPath', 'admissionWave', 'payment', 'selection'])
            ->search($this->search)
            ->status($this->status ?: null)
            ->forPeriod($this->period !== '' ? (int) $this->period : null)
            ->when($this->path !== '', fn ($query) => $query->where('admission_path_id', $this->path))
            ->when($this->program !== '', fn ($query) => $query->where('study_program_choice_1_id', $this->program))
            ->latest('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin.applications.index', [
            'applications' => $applications,
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'paths' => AdmissionPath::query()->orderBy('sort_order')->get(),
            'programs' => StudyProgram::query()->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => ApplicationStatus::options(),
        ]);
    }
}
