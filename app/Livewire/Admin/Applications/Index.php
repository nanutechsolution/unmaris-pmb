<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Data Pendaftar', 'section' => 'Data Pendaftar'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $period = '';

    public function mount(): void
    {
        Gate::authorize('applications.viewAny');

        if ($this->period === '') {
            $this->period = (string) (AdmissionPeriod::current()?->id ?? '');
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'period'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status');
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
            ->latest('created_at')
            ->paginate(15);

        return view('livewire.admin.applications.index', [
            'applications' => $applications,
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'statuses' => ApplicationStatus::options(),
        ]);
    }
}
