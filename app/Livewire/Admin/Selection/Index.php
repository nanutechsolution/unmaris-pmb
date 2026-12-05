<?php

namespace App\Livewire\Admin\Selection;

use App\Enums\ApplicationStatus;
use App\Enums\SelectionStatus;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Services\SelectionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Seleksi & Kelulusan', 'section' => 'Seleksi & Kelulusan'])]
class Index extends Component
{
    use ThrottlesActions;
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filter = 'ready';

    public ?int $editingId = null;

    public string $decision = SelectionStatus::Passed->value;

    public string $written_score = '';

    public string $interview_score = '';

    public string $notes = '';

    public ?int $accepted_program_id = null;

    public bool $isCorrection = false;

    public string $correction_reason = '';

    public function mount(): void
    {
        Gate::authorize('selection.manage');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function openDecision(int $applicationId): void
    {
        $application = Application::query()
            ->with(['selection', 'firstChoice', 'secondChoice', 'acceptedProgram'])
            ->findOrFail($applicationId);

        Gate::authorize('manageSelection', $application);

        $this->editingId = $application->id;
        $this->isCorrection = $application->selection !== null
            && $application->selection->status !== null
            && $application->selection->status !== SelectionStatus::Pending;
        $this->decision = $application->selection?->status?->value === SelectionStatus::Failed->value
            ? SelectionStatus::Failed->value
            : SelectionStatus::Passed->value;
        $this->written_score = $application->selection?->written_score !== null ? (string) $application->selection->written_score : '';
        $this->interview_score = $application->selection?->interview_score !== null ? (string) $application->selection->interview_score : '';
        $this->notes = (string) ($application->selection?->decision_notes ?? '');
        $this->accepted_program_id = $application->accepted_study_program_id ?? $application->study_program_choice_1_id;
        $this->correction_reason = '';
        $this->resetErrorBag();
    }

    public function closeDecision(): void
    {
        $this->reset('editingId', 'written_score', 'interview_score', 'notes', 'accepted_program_id', 'correction_reason');
        $this->isCorrection = false;
        $this->resetErrorBag();
    }

    public function saveDecision(SelectionService $service): void
    {
        $application = Application::query()->findOrFail($this->editingId);

        Gate::authorize('manageSelection', $application);

        $this->throttleAction('selection-decision', 'decision', 15, 300);

        $validated = $this->validate([
            'decision' => ['required', 'in:passed,failed'],
            'written_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interview_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'accepted_program_id' => ['nullable', 'exists:study_programs,id'],
            'correction_reason' => [$this->isCorrection ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [
            'decision.required' => 'Pilih keputusan seleksi.',
            'written_score.numeric' => 'Nilai tes tulis harus berupa angka.',
            'interview_score.numeric' => 'Nilai wawancara harus berupa angka.',
            'correction_reason.required' => 'Alasan koreksi wajib diisi saat mengubah keputusan yang sudah ditetapkan.',
        ]);

        try {
            $service->decide(
                $application,
                SelectionStatus::from($validated['decision']),
                $validated['written_score'] !== null && $validated['written_score'] !== '' ? (float) $validated['written_score'] : null,
                $validated['interview_score'] !== null && $validated['interview_score'] !== '' ? (float) $validated['interview_score'] : null,
                $validated['notes'] ?: null,
                auth()->user(),
                $validated['accepted_program_id'] ?? null,
                $validated['correction_reason'] ?: null,
            );

            session()->flash('status', $this->isCorrection
                ? 'Koreksi keputusan seleksi berhasil disimpan. Hasil akan tampil kembali setelah diumumkan ulang.'
                : 'Keputusan seleksi berhasil disimpan. Hasil belum tampil ke pendaftar sampai diumumkan.');
        } catch (RuntimeException $exception) {
            $this->addError('decision', $exception->getMessage());

            return;
        }

        $this->closeDecision();
    }

    public function announce(int $applicationId, SelectionService $service): void
    {
        $application = Application::query()->findOrFail($applicationId);

        Gate::authorize('manageSelection', $application);

        $this->throttleAction('selection-announce', 'announce', 15, 300);

        try {
            $service->announce($application, auth()->user());
            session()->flash('status', 'Hasil seleksi berhasil diumumkan ke pendaftar.');
        } catch (RuntimeException $exception) {
            $this->addError('announce', $exception->getMessage());
        }
    }

    public function render()
    {
        $applications = Application::query()
            ->visibleTo(auth()->user())
            ->with(['user', 'firstChoice', 'secondChoice', 'acceptedProgram', 'selection', 'payment', 'documents.requirement'])
            ->whereIn('status', [
                ApplicationStatus::Verified->value,
                ApplicationStatus::Accepted->value,
                ApplicationStatus::Rejected->value,
            ])
            ->when($this->filter === 'ready', fn ($query) => $query->where('status', ApplicationStatus::Verified->value))
            ->when($this->filter === 'passed', fn ($query) => $query->where('status', ApplicationStatus::Accepted->value))
            ->when($this->filter === 'failed', fn ($query) => $query->where('status', ApplicationStatus::Rejected->value))
            ->when($this->filter === 'unannounced', fn ($query) => $query->whereHas('selection', fn ($selection) => $selection->whereNull('announced_at')))
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->where(function ($application) use ($term) {
                    $application->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
                });
            })
            ->orderBy('submitted_at')
            ->paginate(12);

        return view('livewire.admin.selection.index', [
            'applications' => $applications,
            'programs' => StudyProgram::active()->orderBy('name')->get(),
            'editing' => $this->editingId ? Application::with(['user', 'selection', 'firstChoice', 'secondChoice', 'acceptedProgram'])->find($this->editingId) : null,
            'statuses' => SelectionStatus::options(),
            'canPublish' => auth()->user()->hasPermission(\App\Enums\Permission::SelectionPublish),
        ]);
    }
}
