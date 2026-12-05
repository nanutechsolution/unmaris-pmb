<?php

namespace App\Livewire\Admin\Assignments;

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\UserType;
use App\Models\Application;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Penugasan Petugas', 'section' => 'Sistem'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $task = '';

    #[Url(history: true)]
    public string $status = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('assignments.view');
        $this->resetForm();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('assignments.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('assignments.manage');

        $assignment = StaffAssignment::with('application')->findOrFail($id);

        abort_unless(auth()->user()->canAccessApplication($assignment->application), 403);

        $this->editingId = $assignment->id;
        $this->form = [
            'user_id' => $assignment->user_id,
            'application_id' => $assignment->application_id,
            'task_type' => $assignment->task_type->value,
            'due_at' => $assignment->due_at?->toDateString() ?? '',
            'notes' => $assignment->notes ?? '',
        ];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('assignments.manage');

        $validated = $this->validate([
            'form.user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'form.application_id' => ['required', 'integer', Rule::exists('applications', 'id')],
            'form.task_type' => ['required', Rule::in(array_keys(AssignmentTaskType::options()))],
            'form.due_at' => ['nullable', 'date'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = User::findOrFail($validated['form']['user_id']);
        $application = Application::findOrFail($validated['form']['application_id']);

        if (! $user->isStaff()) {
            $this->addError('form.user_id', 'Penugasan hanya dapat diberikan kepada akun petugas.');

            return;
        }

        if (! auth()->user()->canAccessApplication($application)) {
            $this->addError('form.application_id', 'Pendaftaran berada di luar cakupan data Anda.');

            return;
        }

        $duplicate = StaffAssignment::query()
            ->where('user_id', $user->id)
            ->where('application_id', $application->id)
            ->where('task_type', $validated['form']['task_type'])
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists();

        if ($duplicate) {
            $this->addError('form.task_type', 'Petugas sudah memiliki penugasan yang sama pada pendaftaran ini.');

            return;
        }

        $assignment = $this->editingId
            ? StaffAssignment::findOrFail($this->editingId)
            : new StaffAssignment;

        $before = $assignment->exists ? $assignment->only(['user_id', 'application_id', 'task_type', 'status', 'due_at', 'notes']) : null;

        $assignment->fill([
            'user_id' => $user->id,
            'application_id' => $application->id,
            'task_type' => $validated['form']['task_type'],
            'due_at' => $validated['form']['due_at'] ?: null,
            'notes' => $validated['form']['notes'] ?: null,
        ]);

        if (! $assignment->exists) {
            $assignment->status = AssignmentStatus::Assigned;
            $assignment->assigned_by = auth()->id();
            $assignment->assigned_at = now();
        }

        $assignment->save();

        Audit::log(
            $before ? 'assignment.updated' : 'assignment.created',
            ($before ? 'Memperbarui' : 'Membuat').' penugasan '.$assignment->task_type->label().' untuk '.$user->name.'.',
            ['application_id' => $application->id, 'task_type' => $assignment->task_type->value],
            application: $application,
            subjectType: StaffAssignment::class,
            subjectId: $assignment->id,
            before: $before,
            after: $assignment->only(['user_id', 'application_id', 'task_type', 'status', 'due_at', 'notes']),
        );

        session()->flash('status', 'Penugasan berhasil disimpan.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function updateStatus(int $id, string $status): void
    {
        Gate::authorize('assignments.manage');

        $assignment = StaffAssignment::with('application')->findOrFail($id);

        abort_unless(auth()->user()->canAccessApplication($assignment->application), 403);

        $newStatus = AssignmentStatus::tryFrom($status);

        if (! $newStatus) {
            $this->addError('action', 'Status penugasan tidak valid.');

            return;
        }

        $before = $assignment->status->value;
        $assignment->status = $newStatus;
        $assignment->completed_at = $newStatus === AssignmentStatus::Completed ? now() : null;
        $assignment->save();

        Audit::log(
            'assignment.status_changed',
            'Mengubah status penugasan menjadi '.$newStatus->label().'.',
            ['status' => $newStatus->value],
            application: $assignment->application,
            subjectType: StaffAssignment::class,
            subjectId: $assignment->id,
            before: ['status' => $before],
            after: ['status' => $newStatus->value],
        );

        session()->flash('status', 'Status penugasan diperbarui.');
    }

    public function close(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function render()
    {
        $assignments = StaffAssignment::query()
            ->whereHas('application', fn ($query) => $query->visibleTo(auth()->user()))
            ->with(['user', 'application.user'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->where(function ($query) use ($term) {
                    $query->whereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]))
                        ->orWhereHas('application', fn ($application) => $application->whereRaw('LOWER(registration_number) LIKE ?', [$term]));
                });
            })
            ->when($this->task !== '', fn ($query) => $query->where('task_type', $this->task))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.assignments.index', [
            'assignments' => $assignments,
            'staff' => User::query()
                ->whereIn('user_type', [UserType::Internal->value, UserType::External->value])
                ->whereHas('roles')
                ->orderBy('name')
                ->get(),
            'applications' => Application::query()
                ->visibleTo(auth()->user())
                ->with('user')
                ->latest('id')
                ->limit(100)
                ->get(),
            'taskOptions' => AssignmentTaskType::options(),
            'statusOptions' => AssignmentStatus::options(),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'user_id' => '',
            'application_id' => '',
            'task_type' => AssignmentTaskType::DocumentVerification->value,
            'due_at' => '',
            'notes' => '',
        ];
        $this->resetErrorBag();
    }
}
