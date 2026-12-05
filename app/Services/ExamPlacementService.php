<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\ExamParticipantStatus;
use App\Enums\Permission;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamType;
use App\Models\Application;
use App\Models\ExamParticipant;
use App\Models\ExamParticipantHistory;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExamPlacementService
{
    public function __construct(
        private readonly SelectionFlowService $flows,
        private readonly WorkflowService $workflow,
    ) {}

    /**
     * Applications that can be considered for exam placement, optionally
     * filtered by period, wave, path, program, exam type, placement state, or
     * a free-text search.
     *
     * @param  array<string, mixed>  $filters
     */
    public function applicationsQuery(array $filters = []): Builder
    {
        $examType = $filters['exam_type'] ?? null;
        $placement = $filters['placement'] ?? '';

        return Application::query()
            ->with([
                'user',
                'firstChoice',
                'secondChoice',
                'admissionPeriod',
                'admissionWave',
                'admissionPath',
                'examParticipants.examSession.examSchedule',
            ])
            ->where('status', ApplicationStatus::Verified->value)
            ->when($filters['period_id'] ?? null, fn (Builder $query, $value) => $query->where('admission_period_id', $value))
            ->when($filters['wave_id'] ?? null, fn (Builder $query, $value) => $query->where('admission_wave_id', $value))
            ->when($filters['path_id'] ?? null, fn (Builder $query, $value) => $query->where('admission_path_id', $value))
            ->when($filters['program_id'] ?? null, fn (Builder $query, $value) => $query->where('study_program_choice_1_id', $value))
            ->when($filters['search'] ?? null, function (Builder $query, $term) {
                $term = '%'.strtolower($term).'%';

                $query->where(function (Builder $inner) use ($term) {
                    $inner->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn (Builder $user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
                });
            })
            ->when($placement === 'unplaced', function (Builder $query) use ($examType) {
                $query->whereDoesntHave('examParticipants', function (Builder $participant) use ($examType) {
                    $participant->when($examType, fn (Builder $p, $type) => $p->where('exam_type', $type))->active();
                });
            })
            ->when($placement === 'placed', function (Builder $query) use ($examType) {
                $query->whereHas('examParticipants', function (Builder $participant) use ($examType) {
                    $participant->when($examType, fn (Builder $p, $type) => $p->where('exam_type', $type))->active();
                });
            })
            ->orderBy('submitted_at')
            ->orderBy('id');
    }

    /**
     * Dry-run auto placement. No data is written.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function previewAutoPlacement(ExamSchedule $schedule, array $filters = [], ?User $viewer = null): array
    {
        $schedule = $schedule->fresh(['sessions']);
        $sessions = $schedule->sessions
            ->where('status', ExamSessionStatus::Active)
            ->values();

        $applications = $this->candidatesForSchedule($schedule, $filters, $viewer)->get();

        $remaining = [];
        foreach ($sessions as $session) {
            $remaining[$session->id] = $session->capacity === null
                ? PHP_INT_MAX
                : max(0, $session->capacity - $session->activeParticipants()->count());
        }

        $assignments = [];
        $skipped = [];
        $sessionIndex = 0;

        foreach ($applications as $application) {
            $eligibility = $this->eligibilityFor($application, $schedule);

            if (! $eligibility['eligible']) {
                $skipped[] = ['application' => $application, 'reason' => $eligibility['reason']];

                continue;
            }

            $placed = false;
            while ($sessionIndex < $sessions->count()) {
                $session = $sessions[$sessionIndex];

                if ($remaining[$session->id] > 0) {
                    $assignments[] = ['application' => $application, 'session' => $session];
                    $remaining[$session->id]--;
                    $placed = true;

                    break;
                }

                $sessionIndex++;
            }

            if (! $placed) {
                $skipped[] = ['application' => $application, 'reason' => 'Kapasitas seluruh sesi sudah penuh.'];
            }
        }

        return [
            'sessions' => $sessions,
            'assignments' => $assignments,
            'skipped' => $skipped,
            'total_assignable' => count($assignments),
            'total_skipped' => count($skipped),
        ];
    }

    /**
     * Commit an auto placement. Sessions are locked while capacity is checked
     * so two concurrent runs cannot overbook the same session.
     *
     * @param  array<string, mixed>  $filters
     * @return array{assigned: int, skipped: array<int, array{application: Application, reason: string}>}
     */
    public function autoPlace(ExamSchedule $schedule, array $filters, User $actor): array
    {
        return DB::transaction(function () use ($schedule, $filters, $actor) {
            $schedule = ExamSchedule::query()->findOrFail($schedule->id);

            $sessions = ExamSession::query()
                ->where('exam_schedule_id', $schedule->id)
                ->where('status', ExamSessionStatus::Active->value)
                ->orderBy('sort_order')
                ->orderBy('start_time')
                ->lockForUpdate()
                ->get();

            $applications = $this->candidatesForSchedule($schedule, $filters, $actor)->get();

            $assigned = 0;
            $skipped = [];
            $sessionIndex = 0;

            foreach ($applications as $application) {
                $eligibility = $this->eligibilityFor($application, $schedule);

                if (! $eligibility['eligible']) {
                    $skipped[] = ['application' => $application, 'reason' => $eligibility['reason']];

                    continue;
                }

                $placed = false;
                while ($sessionIndex < $sessions->count()) {
                    $session = $sessions[$sessionIndex];

                    if ($this->hasCapacity($session)) {
                        $this->createParticipant($session, $application, $actor, 'Penempatan otomatis.');
                        $assigned++;
                        $placed = true;

                        break;
                    }

                    $sessionIndex++;
                }

                if (! $placed) {
                    $skipped[] = ['application' => $application, 'reason' => 'Kapasitas seluruh sesi sudah penuh.'];
                }
            }

            ActivityLogger::log(
                'exam.participant.auto_placed',
                'Penempatan otomatis peserta ujian.',
                null,
                [
                    'schedule_id' => $schedule->id,
                    'assigned' => $assigned,
                    'skipped' => count($skipped),
                ],
                $actor,
            );

            return ['assigned' => $assigned, 'skipped' => $skipped];
        });
    }

    public function assign(
        ExamSession $session,
        Application $application,
        User $actor,
        ?string $notes = null,
    ): ExamParticipant {
        return DB::transaction(function () use ($session, $application, $actor, $notes) {
            $session = ExamSession::query()->with('examSchedule')->lockForUpdate()->findOrFail($session->id);
            $schedule = $session->examSchedule;

            if (! $actor->hasPermission(Permission::ExamSchedulesManage)
                || ! $actor->canPerformTask($application, $this->taskForExam($schedule->exam_type))) {
                throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk menempatkan peserta ini.');
            }

            $this->assertSessionUsable($session);

            $eligibility = $this->eligibilityFor($application, $schedule);
            if (! $eligibility['eligible']) {
                throw new RuntimeException($eligibility['reason']);
            }

            $this->assertNoActivePlacement($application, $schedule->exam_type);
            $this->assertCapacity($session);

            return $this->createParticipant($session, $application, $actor, $notes ?? 'Penempatan peserta.');
        });
    }

    /**
     * Move a participant to another session. The old placement is preserved
     * with status "rescheduled" and linked to the replacement row.
     */
    public function reschedule(
        ExamParticipant $participant,
        ExamSession $newSession,
        User $actor,
        string $reason,
    ): ExamParticipant {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan penjadwalan ulang wajib diisi.');
        }

        if (! $actor->hasPermission(Permission::ExamSchedulesManage)
            || ! $actor->canPerformTask($participant->application, $this->taskForExam($participant->exam_type))) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk menjadwalkan ulang peserta ini.');
        }

        return DB::transaction(function () use ($participant, $newSession, $actor, $reason) {
            $participant = ExamParticipant::query()
                ->with(['examSession.examSchedule', 'application'])
                ->lockForUpdate()
                ->findOrFail($participant->id);

            $newSession = ExamSession::query()
                ->with('examSchedule')
                ->lockForUpdate()
                ->findOrFail($newSession->id);

            if (! in_array($participant->status, [ExamParticipantStatus::Scheduled, ExamParticipantStatus::Absent], true)) {
                throw new RuntimeException('Penempatan ini tidak dapat dijadwalkan ulang.');
            }

            $oldSchedule = $participant->examSession->examSchedule;
            $newSchedule = $newSession->examSchedule;

            if ($newSchedule->exam_type !== $participant->exam_type) {
                throw new RuntimeException('Sesi tujuan harus memiliki jenis ujian yang sama.');
            }

            if ($newSchedule->admission_period_id !== $oldSchedule->admission_period_id) {
                throw new RuntimeException('Sesi tujuan harus berada pada periode yang sama.');
            }

            if ((int) $newSession->id === (int) $participant->exam_session_id) {
                throw new RuntimeException('Sesi tujuan harus berbeda dari sesi saat ini.');
            }

            $this->assertSessionUsable($newSession);
            $this->assertCapacity($newSession);

            $oldStatus = $participant->status;
            $oldSessionId = $participant->exam_session_id;

            $participant->forceFill([
                'status' => ExamParticipantStatus::Rescheduled,
                'notes' => $reason,
            ])->save();
            $this->recordHistory($participant, $oldStatus, ExamParticipantStatus::Rescheduled, $actor, $reason);

            $replacement = $this->createParticipant(
                $newSession,
                $participant->application,
                $actor,
                'Reschedule: '.$reason,
                notify: false,
            );

            $participant->forceFill(['replaced_by_id' => $replacement->id])->save();

            ActivityLogger::log(
                'exam.participant.rescheduled',
                'Peserta dijadwalkan ulang: '.$reason,
                $participant->application,
                [
                    'participant_id' => $participant->id,
                    'replacement_id' => $replacement->id,
                    'from_session_id' => $oldSessionId,
                    'to_session_id' => $newSession->id,
                    'reason' => $reason,
                ],
                $actor,
            );

            if ($newSchedule->isPublished()) {
                $this->notifyParticipant($replacement, 'Jadwal Ujian Diubah', 'Jadwal ujian Anda telah dijadwalkan ulang: '.$reason);
            }

            return $replacement->fresh(['examSession.examSchedule', 'application']);
        });
    }

    public function markAttendance(
        ExamParticipant $participant,
        ExamParticipantStatus $status,
        User $actor,
        ?string $notes = null,
    ): ExamParticipant {
        $allowed = [
            ExamParticipantStatus::Attended,
            ExamParticipantStatus::Absent,
            ExamParticipantStatus::Cancelled,
        ];

        if (! in_array($status, $allowed, true)) {
            throw new RuntimeException('Status kehadiran tidak valid.');
        }

        if (! $actor->hasPermission(Permission::ExamAttendanceManage)
            || ! $actor->canPerformTask($participant->application, $this->taskForExam($participant->exam_type))) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk mencatat kehadiran peserta ini.');
        }

        return DB::transaction(function () use ($participant, $status, $actor, $notes) {
            $participant = ExamParticipant::query()
                ->with('application')
                ->lockForUpdate()
                ->findOrFail($participant->id);

            if (in_array($participant->status, [ExamParticipantStatus::Rescheduled, ExamParticipantStatus::Cancelled], true)) {
                throw new RuntimeException('Penempatan ini sudah tidak aktif.');
            }

            $from = $participant->status;

            $participant->forceFill([
                'status' => $status,
                'checked_in_at' => $status === ExamParticipantStatus::Attended ? now() : $participant->checked_in_at,
                'checked_in_by' => $status === ExamParticipantStatus::Attended ? $actor->id : $participant->checked_in_by,
                'notes' => $notes ?? $participant->notes,
            ])->save();

            $this->recordHistory($participant, $from, $status, $actor, $notes);

            ActivityLogger::log(
                'exam.attendance.marked',
                'Kehadiran ujian diperbarui: '.$status->label().'.',
                $participant->application,
                [
                    'participant_id' => $participant->id,
                    'from' => $from->value,
                    'to' => $status->value,
                ],
                $actor,
            );

            return $participant->fresh();
        });
    }

    /**
     * Cancel every active participant of a cancelled schedule while keeping
     * their placement rows and histories.
     */
    public function cancelForSchedule(ExamSchedule $schedule, User $actor, string $reason): void
    {
        $participants = ExamParticipant::query()
            ->whereHas('examSession', fn (Builder $query) => $query->where('exam_schedule_id', $schedule->id))
            ->whereIn('status', [
                ExamParticipantStatus::Scheduled->value,
                ExamParticipantStatus::Attended->value,
            ])
            ->get();

        foreach ($participants as $participant) {
            $this->markAttendance($participant, ExamParticipantStatus::Cancelled, $actor, 'Jadwal dibatalkan: '.$reason);
        }
    }

    /** @return Collection<int, ExamParticipant> */
    public function historyForApplication(Application $application): Collection
    {
        return ExamParticipant::query()
            ->with(['examSession.examSchedule', 'histories.actor', 'replacedBy'])
            ->where('application_id', $application->id)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Check whether an application satisfies the schedule scope and the
     * configured selection flow.
     *
     * @return array{eligible: bool, reason: string}
     */
    public function eligibilityFor(Application $application, ExamSchedule $schedule): array
    {
        if ($application->status !== ApplicationStatus::Verified) {
            return ['eligible' => false, 'reason' => 'Pendaftaran belum terverifikasi.'];
        }

        if ((int) $application->admission_period_id !== (int) $schedule->admission_period_id) {
            return ['eligible' => false, 'reason' => 'Periode pendaftaran tidak sesuai dengan jadwal.'];
        }

        if ($schedule->admission_wave_id !== null && (int) $application->admission_wave_id !== (int) $schedule->admission_wave_id) {
            return ['eligible' => false, 'reason' => 'Gelombang pendaftaran tidak sesuai dengan jadwal.'];
        }

        if ($schedule->admission_path_id !== null && (int) $application->admission_path_id !== (int) $schedule->admission_path_id) {
            return ['eligible' => false, 'reason' => 'Jalur penerimaan tidak sesuai dengan jadwal.'];
        }

        $flow = $this->flows->flowFor($application);

        if ($schedule->exam_type === ExamType::Written && ! $flow->requiresWritten()) {
            return ['eligible' => false, 'reason' => 'Alur seleksi tidak membutuhkan ujian tulis.'];
        }

        if ($schedule->exam_type === ExamType::Interview) {
            if (! $flow->requiresInterview()) {
                return ['eligible' => false, 'reason' => 'Alur seleksi tidak membutuhkan wawancara.'];
            }

            return $this->flows->interviewEligibility($application);
        }

        return ['eligible' => true, 'reason' => 'Memenuhi syarat.'];
    }

    /** @param array<string, mixed> $filters */
    public function candidatesForSchedule(ExamSchedule $schedule, array $filters, ?User $viewer = null): Builder
    {
        return Application::query()
            ->visibleTo($viewer)
            ->with(['user', 'firstChoice', 'admissionPeriod', 'admissionWave', 'admissionPath'])
            ->where('status', ApplicationStatus::Verified->value)
            ->where('admission_period_id', $schedule->admission_period_id)
            ->when($schedule->admission_wave_id, fn (Builder $query, $value) => $query->where('admission_wave_id', $value))
            ->when($schedule->admission_path_id, fn (Builder $query, $value) => $query->where('admission_path_id', $value))
            ->when($filters['program_id'] ?? null, fn (Builder $query, $value) => $query->where('study_program_choice_1_id', $value))
            ->when($filters['search'] ?? null, function (Builder $query, $term) {
                $term = '%'.strtolower($term).'%';

                $query->where(function (Builder $inner) use ($term) {
                    $inner->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                        ->orWhereHas('user', fn (Builder $user) => $user->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
                });
            })
            ->whereDoesntHave('examParticipants', function (Builder $participant) use ($schedule) {
                $participant->where('exam_type', $schedule->exam_type->value)->active();
            })
            ->orderBy('submitted_at')
            ->orderBy('id');
    }

    private function taskForExam(ExamType $type): AssignmentTaskType
    {
        return $type === ExamType::Interview
            ? AssignmentTaskType::Interview
            : AssignmentTaskType::WrittenExam;
    }

    private function createParticipant(
        ExamSession $session,
        Application $application,
        User $actor,
        string $notes,
        bool $notify = true,
    ): ExamParticipant {
        $schedule = $session->examSchedule;

        $participant = ExamParticipant::create([
            'exam_session_id' => $session->id,
            'application_id' => $application->id,
            'exam_type' => $schedule->exam_type,
            'status' => ExamParticipantStatus::Scheduled,
            'assigned_by' => $actor->id,
            'assigned_at' => now(),
            'notes' => $notes,
        ]);

        $this->recordHistory($participant, null, ExamParticipantStatus::Scheduled, $actor, $notes);

        ActivityLogger::log(
            'exam.participant.assigned',
            'Peserta ditempatkan pada sesi '.$session->name.'.',
            $application,
            [
                'participant_id' => $participant->id,
                'schedule_id' => $schedule->id,
                'session_id' => $session->id,
            ],
            $actor,
        );

        if ($notify && $schedule->isPublished()) {
            $this->notifyParticipant($participant, 'Jadwal Ujian', 'Anda dijadwalkan mengikuti '.$schedule->exam_type->label().' pada '.$schedule->exam_date->format('d M Y').'.');
        }

        return $participant->fresh(['examSession.examSchedule', 'application']);
    }

    private function recordHistory(
        ExamParticipant $participant,
        ?ExamParticipantStatus $from,
        ExamParticipantStatus $to,
        User $actor,
        ?string $reason,
    ): void {
        ExamParticipantHistory::create([
            'exam_participant_id' => $participant->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);
    }

    private function assertSessionUsable(ExamSession $session): void
    {
        if (! $session->isActive()) {
            throw new RuntimeException('Sesi ujian sudah dibatalkan.');
        }

        if ($session->examSchedule?->isCancelled()) {
            throw new RuntimeException('Jadwal ujian sudah dibatalkan.');
        }
    }

    private function assertNoActivePlacement(Application $application, ExamType $examType): void
    {
        $exists = ExamParticipant::query()
            ->where('application_id', $application->id)
            ->where('exam_type', $examType->value)
            ->active()
            ->exists();

        if ($exists) {
            throw new RuntimeException('Peserta sudah memiliki penempatan aktif untuk jenis ujian ini.');
        }
    }

    private function assertCapacity(ExamSession $session): void
    {
        if (! $this->hasCapacity($session)) {
            throw new RuntimeException('Kapasitas sesi sudah penuh.');
        }
    }

    private function hasCapacity(ExamSession $session): bool
    {
        if ($session->capacity === null) {
            return true;
        }

        return $session->activeParticipants()->count() < $session->capacity;
    }

    private function notifyParticipant(ExamParticipant $participant, string $title, string $message): void
    {
        $application = $participant->relationLoaded('application')
            ? $participant->application
            : $participant->application()->first();

        if (! $application) {
            return;
        }

        $this->workflow->notify($application, $title, $message, route('camaba.exam-schedule'));
    }
}
