<?php

namespace App\Livewire\Admin\Exam;

use App\Enums\ExamParticipantStatus;
use App\Models\AdmissionPeriod;
use App\Models\ExamParticipant;
use App\Models\ExamSchedule;
use App\Services\ExamPlacementService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;
use ValueError;

#[Layout('layouts.admin', ['title' => 'Kehadiran Ujian', 'section' => 'Jadwal Ujian'])]
class Attendance extends Component
{
    public ?int $scheduleId = null;

    public string $search = '';

    public string $status = '';

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('exam.attendance.manage');

        $periodId = AdmissionPeriod::current()?->id;

        $this->scheduleId = ExamSchedule::query()
            ->when($periodId, fn ($query) => $query->where('admission_period_id', $periodId))
            ->whereIn('status', ['published', 'draft'])
            ->orderByDesc('exam_date')
            ->value('id');
    }

    public function mark(int $participantId, string $status, ExamPlacementService $service): void
    {
        Gate::authorize('exam.attendance.manage');

        try {
            $target = ExamParticipantStatus::from($status);
        } catch (ValueError) {
            $this->addError('attendance', 'Status kehadiran tidak valid.');

            return;
        }

        try {
            $service->markAttendance(
                ExamParticipant::findOrFail($participantId),
                $target,
                auth()->user(),
                $this->notes ?: null,
            );
            session()->flash('status', 'Kehadiran peserta diperbarui menjadi '.$target->label().'.');
        } catch (RuntimeException $exception) {
            $this->addError('attendance', $exception->getMessage());
        }
    }

    public function render()
    {
        $schedule = $this->scheduleId ? ExamSchedule::with('sessions')->find($this->scheduleId) : null;

        $participants = $schedule
            ? ExamParticipant::query()
                ->whereHas('application', fn ($query) => $query->visibleTo(auth()->user()))
                ->with(['application.user', 'application.firstChoice', 'examSession', 'checker', 'histories.actor'])
                ->whereHas('examSession', fn ($query) => $query->where('exam_schedule_id', $schedule->id))
                ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
                ->when($this->search !== '', function ($query) {
                    $term = '%'.strtolower($this->search).'%';

                    $query->whereHas('application', fn ($application) => $application
                        ->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])));
                })
                ->orderBy('exam_session_id')
                ->orderBy('id')
                ->get()
            : collect();

        return view('livewire.admin.exam.attendance', [
            'schedule' => $schedule,
            'participants' => $participants,
            'schedules' => ExamSchedule::query()
                ->with(['admissionWave', 'admissionPath'])
                ->whereIn('status', ['published', 'draft'])
                ->orderByDesc('exam_date')
                ->get(),
            'statuses' => ExamParticipantStatus::options(),
            'markable' => [
                ExamParticipantStatus::Attended->value,
                ExamParticipantStatus::Absent->value,
                ExamParticipantStatus::Cancelled->value,
            ],
        ]);
    }
}
