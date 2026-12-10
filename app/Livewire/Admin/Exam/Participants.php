<?php

namespace App\Livewire\Admin\Exam;

use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ExamParticipant;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\StudyProgram;
use App\Services\ExamPlacementService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Peserta Ujian', 'section' => 'Jadwal Ujian'])]
class Participants extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage('candidatesPage');
    }

    public ?int $scheduleId = null;

    public ?int $programId = null;

    public string $search = '';

    public ?int $sessionId = null;

    public bool $hasPreview = false;

    /** @var array<int, array<string, mixed>> */
    public array $preview = [];

    /** @var array<int, array<string, mixed>> */
    public array $previewSkipped = [];

    public ?int $movingId = null;

    public ?int $moveSessionId = null;

    public string $reason = '';

    public function mount(): void
    {
        Gate::authorize('exam.schedules.manage');

        $periodId = AdmissionPeriod::current()?->id;

        $this->scheduleId = ExamSchedule::query()
            ->when($periodId, fn ($query) => $query->where('admission_period_id', $periodId))
            ->where('status', 'published')
            ->orderByDesc('exam_date')
            ->value('id')
            ?? ExamSchedule::query()->orderByDesc('exam_date')->value('id');
    }

    public function updatingSearch(): void
    {
        $this->resetPage('candidatesPage');
    }

    public function updatedProgramId(): void
    {
        $this->resetPage('candidatesPage');
    }

    public function updatedScheduleId(): void
    {
        $this->sessionId = null;
        $this->hasPreview = false;
        $this->preview = [];
        $this->previewSkipped = [];
        $this->resetPage('candidatesPage');
    }

    public function previewAuto(ExamPlacementService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $schedule = $this->schedule();

        if (! $schedule) {
            $this->addError('placement', 'Pilih jadwal ujian terlebih dahulu.');

            return;
        }

        $result = $service->previewAutoPlacement($schedule, $this->filters(), auth()->user());

        $this->preview = collect($result['assignments'])->map(fn (array $row) => [
            'application_id' => $row['application']->id,
            'name' => $row['application']->applicantName(),
            'registration_number' => $row['application']->registration_number,
            'session_id' => $row['session']->id,
            'session' => $row['session']->name,
        ])->all();

        $this->previewSkipped = collect($result['skipped'])->map(fn (array $row) => [
            'application_id' => $row['application']->id,
            'name' => $row['application']->applicantName(),
            'registration_number' => $row['application']->registration_number,
            'reason' => $row['reason'],
        ])->all();

        $this->hasPreview = true;
        $this->resetErrorBag();
    }

    public function runAuto(ExamPlacementService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $schedule = $this->schedule();

        if (! $schedule) {
            $this->addError('placement', 'Pilih jadwal ujian terlebih dahulu.');

            return;
        }

        try {
            $result = $service->autoPlace($schedule, $this->filters(), auth()->user());
        } catch (RuntimeException $exception) {
            $this->addError('placement', $exception->getMessage());

            return;
        }

        $this->hasPreview = false;
        $this->preview = [];
        $this->previewSkipped = [];

        session()->flash('status', $result['assigned'].' peserta berhasil ditempatkan otomatis'
            .(count($result['skipped']) > 0 ? ', '.count($result['skipped']).' peserta dilewati (lihat alasan pada pratinjau).' : '.'));

        $this->resetPage('candidatesPage');
    }

    public function assign(int $applicationId, ExamPlacementService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $schedule = $this->schedule();

        if (! $schedule || ! $this->sessionId) {
            $this->addError('placement', 'Pilih sesi ujian terlebih dahulu.');

            return;
        }

        $session = ExamSession::find($this->sessionId);

        if (! $session || (int) $session->exam_schedule_id !== (int) $schedule->id) {
            $this->addError('placement', 'Sesi tidak berada pada jadwal yang dipilih.');

            return;
        }

        try {
            $service->assign($session, Application::findOrFail($applicationId), auth()->user(), 'Penempatan manual.');
            session()->flash('status', 'Peserta berhasil ditempatkan pada sesi '.$session->name.'.');
        } catch (RuntimeException $exception) {
            $this->addError('placement', $exception->getMessage());
        }
    }

    public function openMove(int $participantId): void
    {
        $this->movingId = $participantId;
        $this->moveSessionId = null;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function closeMove(): void
    {
        $this->movingId = null;
        $this->moveSessionId = null;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function move(ExamPlacementService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        if (trim($this->reason) === '') {
            $this->addError('reason', 'Alasan penjadwalan ulang wajib diisi.');

            return;
        }

        if (! $this->movingId || ! $this->moveSessionId) {
            $this->addError('reason', 'Pilih sesi tujuan terlebih dahulu.');

            return;
        }

        try {
            $service->reschedule(
                ExamParticipant::findOrFail($this->movingId),
                ExamSession::findOrFail($this->moveSessionId),
                auth()->user(),
                $this->reason,
            );
            session()->flash('status', 'Peserta berhasil dijadwalkan ulang. Riwayat penempatan lama tetap tersimpan.');
            $this->closeMove();
        } catch (RuntimeException $exception) {
            $this->addError('reason', $exception->getMessage());
        }
    }

    /** @return array<string, mixed> */
    private function filters(): array
    {
        return [
            'program_id' => $this->programId ?: null,
            'search' => $this->search ?: null,
        ];
    }

    private function schedule(): ?ExamSchedule
    {
        return $this->scheduleId ? ExamSchedule::with(['sessions', 'admissionPeriod'])->find($this->scheduleId) : null;
    }

    public function render()
    {
        $schedule = $this->schedule();

        $candidates = $schedule
            ? app(ExamPlacementService::class)
                ->candidatesForSchedule($schedule, $this->filters(), auth()->user())
                ->paginate($this->perPage, ['*'], 'candidatesPage')
            : null;

        if ($candidates && $schedule) {
            $service = app(ExamPlacementService::class);

            $candidates->getCollection()->transform(function (Application $application) use ($service, $schedule) {
                $application->setAttribute('exam_eligibility', $service->eligibilityFor($application, $schedule));

                return $application;
            });
        }

        $participants = $schedule
            ? ExamParticipant::query()
                ->whereHas('application', fn ($query) => $query->visibleTo(auth()->user()))
                ->with(['application.user', 'application.firstChoice', 'examSession', 'replacedBy', 'histories.actor'])
                ->whereHas('examSession', fn ($query) => $query->where('exam_schedule_id', $schedule->id))
                ->when($this->search !== '', function ($query) {
                    $term = '%'.strtolower($this->search).'%';

                    $query->whereHas('application', fn ($application) => $application
                        ->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])));
                })
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        return view('livewire.admin.exam.participants', [
            'schedule' => $schedule,
            'candidates' => $candidates,
            'participants' => $participants,
            'schedules' => ExamSchedule::query()
                ->with(['admissionWave', 'admissionPath'])
                ->orderByDesc('exam_date')
                ->get(),
            'sessions' => $schedule ? $schedule->sessions->where('status', 'active')->values() : collect(),
            'programs' => StudyProgram::active()->orderBy('name')->get(),
            'moving' => $this->movingId ? ExamParticipant::with('application.user')->find($this->movingId) : null,
            'flowLabel' => $schedule?->admissionPeriod
                ? app(\App\Services\SelectionFlowService::class)->defaultSetting($schedule->admissionPeriod)->selection_flow?->label()
                : null,
        ]);
    }
}
