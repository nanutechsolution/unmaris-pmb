<?php

namespace App\Livewire\Admin\Selection;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\Permission;
use App\Enums\SelectionStatus;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Services\SelectionService;
use Illuminate\Auth\Access\AuthorizationException;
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

    public int $perPage = 12;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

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

    public ?int $assessingId = null;

    public string $assess_written = '';

    public string $assess_interview = '';

    public bool $assessCanWritten = false;

    public bool $assessCanInterview = false;

    public ?int $announcingId = null;

    public string $announceIdentity = '';

    public string $announcePeriodLabel = '';

    public string $announceWaveLabel = '';

    public string $announceDecisionLabel = '';

    public string $announceProgramLabel = '';

    public int $announcePassedCount = 0;

    public int $announceFailedCount = 0;

    public function mount(): void
    {
        // Page access mirrors the route gate: holders of the view permission
        // may monitor, assessors may record their own scores, and only
        // selection managers may decide/announce (enforced per action).
        abort_unless(
            auth()->user()->hasPermission(Permission::SelectionView)
            || auth()->user()->hasPermission(Permission::SelectionManage)
            || auth()->user()->hasPermission(Permission::SelectionAssess)
            || auth()->user()->hasPermission(Permission::WawancaraAssess),
            403,
        );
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

    public function openAssess(int $applicationId): void
    {
        $application = Application::query()
            ->with(['selection'])
            ->findOrFail($applicationId);

        $user = auth()->user();
        $this->assessCanWritten = $user->hasPermission(Permission::SelectionAssess)
            && $user->canPerformTask($application, AssignmentTaskType::WrittenExam);
        $this->assessCanInterview = $user->hasPermission(Permission::WawancaraAssess)
            && $user->canPerformTask($application, AssignmentTaskType::Interview);

        if (! $this->assessCanWritten && ! $this->assessCanInterview) {
            $this->addError('assess', 'Anda tidak memiliki penugasan penilaian untuk pendaftar ini.');

            return;
        }

        if ($application->selection && $application->selection->status !== SelectionStatus::Pending) {
            $this->addError('assess', 'Keputusan seleksi sudah ditetapkan. Nilai hanya dapat diubah melalui koreksi keputusan oleh panitia seleksi.');

            return;
        }

        $this->assessingId = $application->id;
        // Single source of truth: prefill only from selection_results,
        // never from the legacy exam_participants.score column.
        $this->assess_written = $application->selection?->written_score !== null ? (string) $application->selection->written_score : '';
        $this->assess_interview = $application->selection?->interview_score !== null ? (string) $application->selection->interview_score : '';
        $this->resetErrorBag();
    }

    public function closeAssess(): void
    {
        $this->reset('assessingId', 'assess_written', 'assess_interview', 'assessCanWritten', 'assessCanInterview');
        $this->resetErrorBag();
    }

    public function saveAssess(SelectionService $service): void
    {
        $application = Application::query()->findOrFail($this->assessingId);

        $this->throttleAction('selection-assess', 'assess', 15, 300);

        $validated = $this->validate([
            'assess_written' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'assess_interview' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'assess_written.numeric' => 'Nilai tes tulis harus berupa angka.',
            'assess_interview.numeric' => 'Nilai wawancara harus berupa angka.',
        ]);

        try {
            $service->recordScores(
                $application,
                auth()->user(),
                $this->assessCanWritten && ($validated['assess_written'] ?? '') !== '' ? (float) $validated['assess_written'] : null,
                $this->assessCanInterview && ($validated['assess_interview'] ?? '') !== '' ? (float) $validated['assess_interview'] : null,
            );
            session()->flash('status', 'Nilai seleksi berhasil disimpan.');
        } catch (RuntimeException $exception) {
            $this->addError('assess', $exception->getMessage());

            return;
        }

        $this->closeAssess();
    }

    public function openAnnounce(int $applicationId): void
    {
        $application = Application::query()
            ->with(['user', 'selection', 'admissionPeriod', 'admissionWave', 'acceptedProgram'])
            ->findOrFail($applicationId);

        try {
            Gate::authorize('manageSelection', $application);
        } catch (AuthorizationException) {
            $this->addError('announce', 'Anda tidak memiliki kewenangan untuk mengumumkan hasil seleksi pendaftar ini.');

            return;
        }

        $pending = \App\Models\SelectionResult::query()
            ->whereIn('status', [SelectionStatus::Passed->value, SelectionStatus::Failed->value])
            ->whereNull('announced_at')
            ->whereHas('application', fn ($query) => $query->visibleTo(auth()->user()));

        $this->announcingId = $application->id;
        $this->announceIdentity = ($application->user?->name ?? '—').' · '.($application->registration_number ?? '—');
        $this->announcePeriodLabel = $application->admissionPeriod?->name ?? '—';
        $this->announceWaveLabel = $application->admissionWave?->name ?? 'Tidak memilih gelombang';
        $this->announceDecisionLabel = $application->selection?->status?->label() ?? '—';
        $this->announceProgramLabel = $application->acceptedProgram?->name ?? '';
        $this->announcePassedCount = (clone $pending)->where('status', SelectionStatus::Passed->value)->count();
        $this->announceFailedCount = (clone $pending)->where('status', SelectionStatus::Failed->value)->count();
        $this->resetErrorBag('announce');
    }

    public function closeAnnounce(): void
    {
        $this->announcingId = null;
        $this->resetErrorBag('announce');
    }

    public function confirmAnnounce(SelectionService $service): void
    {
        if (! $this->announcingId) {
            return;
        }

        try {
            $this->announce($this->announcingId, $service);
        } catch (AuthorizationException) {
            $this->addError('announce', 'Anda tidak memiliki kewenangan untuk mengumumkan hasil seleksi ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('announce')) {
            $this->closeAnnounce();
        }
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
            ->paginate($this->perPage);

        return view('livewire.admin.selection.index', [
            'applications' => $applications,
            'programs' => StudyProgram::active()->orderBy('name')->get(),
            'editing' => $this->editingId ? Application::with(['user', 'selection', 'firstChoice', 'secondChoice', 'acceptedProgram'])->find($this->editingId) : null,
            'editingAssess' => $this->assessingId ? Application::with(['user', 'selection'])->find($this->assessingId) : null,
            'statuses' => SelectionStatus::options(),
            'canPublish' => auth()->user()->hasPermission(\App\Enums\Permission::SelectionPublish),
        ]);
    }
}
