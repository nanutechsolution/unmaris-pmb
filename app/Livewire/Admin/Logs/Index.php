<?php

namespace App\Livewire\Admin\Logs;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Log Aktivitas', 'section' => 'Sistem'])]
class Index extends Component
{
    use WithPagination;

    public int $perPage = 30;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $action = '';

    #[Url(history: true)]
    public string $userId = '';

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    public function mount(): void
    {
        Gate::authorize('activity.view');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'action', 'userId', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'action', 'userId', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $scoped = $user && ! $user->isSuperAdmin() && ! $user->hasAllDataScope();

        $logs = ActivityLog::query()
            ->with(['user', 'application'])
            ->when($scoped, fn ($query) => $query->where(function ($query) use ($user) {
                $query->whereNull('application_id')
                    ->orWhereHas('application', fn ($application) => $application->visibleTo($user));
            }))
            ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
            ->when($this->userId !== '', fn ($query) => $query->where('user_id', (int) $this->userId))
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->where(function ($log) use ($term) {
                    $log->whereRaw('LOWER(action) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term]));
                });
            })
            ->latest('id')
            ->paginate($this->perPage);

        return view('livewire.admin.logs.index', [
            'logs' => $logs,
            'actions' => ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
