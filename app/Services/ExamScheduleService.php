<?php

namespace App\Services;

use App\Enums\ExamScheduleStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamType;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExamScheduleService
{
    public function __construct(
        private readonly ExamPlacementService $placement,
        private readonly WorkflowService $workflow,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): ExamSchedule
    {
        $this->assertScope($data);

        return DB::transaction(function () use ($data, $actor) {
            $schedule = ExamSchedule::create([
                'admission_period_id' => $data['admission_period_id'],
                'admission_wave_id' => $data['admission_wave_id'] ?: null,
                'admission_path_id' => $data['admission_path_id'] ?: null,
                'exam_type' => $data['exam_type'],
                'title' => $data['title'],
                'exam_date' => $data['exam_date'],
                'instructions' => $data['instructions'] ?? null,
                'status' => ExamScheduleStatus::Draft,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            ActivityLogger::log(
                'exam.schedule.created',
                'Jadwal ujian dibuat: '.$schedule->title,
                null,
                ['schedule_id' => $schedule->id, 'after' => $this->snapshot($schedule)],
                $actor,
            );

            return $schedule->fresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function update(ExamSchedule $schedule, array $data, User $actor, ?string $reason = null): ExamSchedule
    {
        $schedule = $schedule->fresh();

        if ($schedule->isCancelled()) {
            throw new RuntimeException('Jadwal yang sudah dibatalkan tidak dapat diubah.');
        }

        if ($schedule->isPublished() && trim((string) $reason) === '') {
            throw new RuntimeException('Alasan perubahan jadwal wajib diisi.');
        }

        $this->assertScope($data);
        $this->assertScopeUnchangedWhenPlaced($schedule, $data);

        return DB::transaction(function () use ($schedule, $data, $actor, $reason) {
            $before = $this->snapshot($schedule);

            $schedule->fill([
                'admission_period_id' => $data['admission_period_id'],
                'admission_wave_id' => $data['admission_wave_id'] ?: null,
                'admission_path_id' => $data['admission_path_id'] ?: null,
                'exam_type' => $data['exam_type'],
                'title' => $data['title'],
                'exam_date' => $data['exam_date'],
                'instructions' => $data['instructions'] ?? null,
                'updated_by' => $actor->id,
            ])->save();

            ActivityLogger::log(
                'exam.schedule.updated',
                'Jadwal ujian diperbarui: '.$schedule->title,
                null,
                [
                    'schedule_id' => $schedule->id,
                    'reason' => $reason,
                    'before' => $before,
                    'after' => $this->snapshot($schedule),
                ],
                $actor,
            );

            if ($schedule->isPublished()) {
                $this->notifyScheduleParticipants(
                    $schedule,
                    'Jadwal Ujian Diperbarui',
                    'Jadwal ujian '.$schedule->exam_type->label().' Anda telah diperbarui. Silakan periksa portal.',
                );
            }

            return $schedule->fresh();
        });
    }

    public function publish(ExamSchedule $schedule, User $actor): ExamSchedule
    {
        $schedule = $schedule->fresh(['sessions']);

        if ($schedule->isCancelled()) {
            throw new RuntimeException('Jadwal yang sudah dibatalkan tidak dapat dipublikasikan.');
        }

        if ($schedule->isPublished()) {
            return $schedule;
        }

        if ($schedule->sessions->where('status', ExamSessionStatus::Active)->isEmpty()) {
            throw new RuntimeException('Tambahkan minimal satu sesi aktif sebelum mempublikasikan jadwal.');
        }

        return DB::transaction(function () use ($schedule, $actor) {
            $schedule->forceFill([
                'status' => ExamScheduleStatus::Published,
                'updated_by' => $actor->id,
            ])->save();

            ActivityLogger::log(
                'exam.schedule.published',
                'Jadwal ujian dipublikasikan: '.$schedule->title,
                null,
                ['schedule_id' => $schedule->id],
                $actor,
            );

            $this->notifyScheduleParticipants(
                $schedule,
                'Jadwal Ujian Terbit',
                'Jadwal ujian '.$schedule->exam_type->label().' telah dipublikasikan. Silakan periksa portal untuk detail jadwal.',
            );

            return $schedule->fresh();
        });
    }

    public function cancel(ExamSchedule $schedule, User $actor, string $reason): ExamSchedule
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan jadwal wajib diisi.');
        }

        return DB::transaction(function () use ($schedule, $actor, $reason) {
            $schedule = ExamSchedule::query()->with('sessions')->findOrFail($schedule->id);

            if ($schedule->isCancelled()) {
                return $schedule;
            }

            // Capture recipients before placements are cancelled, otherwise the
            // active-participant query would return nobody.
            $applications = $this->scheduleApplications($schedule);

            $schedule->forceFill([
                'status' => ExamScheduleStatus::Cancelled,
                'updated_by' => $actor->id,
            ])->save();

            foreach ($schedule->sessions as $session) {
                $session->forceFill(['status' => ExamSessionStatus::Cancelled])->save();
            }

            $this->placement->cancelForSchedule($schedule, $actor, $reason);

            ActivityLogger::log(
                'exam.schedule.cancelled',
                'Jadwal ujian dibatalkan: '.$reason,
                null,
                ['schedule_id' => $schedule->id, 'reason' => $reason],
                $actor,
            );

            $this->notifyScheduleParticipants(
                $schedule,
                'Jadwal Ujian Dibatalkan',
                'Jadwal ujian '.$schedule->exam_type->label().' dibatalkan. Alasan: '.$reason,
                $applications,
            );

            return $schedule->fresh();
        });
    }

    public function delete(ExamSchedule $schedule, User $actor): void
    {
        $schedule = $schedule->fresh();

        if (! $schedule->isDraft()) {
            throw new RuntimeException('Hanya jadwal berstatus draf yang dapat dihapus. Batalkan jadwal terlebih dahulu.');
        }

        if ($schedule->participants()->exists()) {
            throw new RuntimeException('Jadwal sudah memiliki peserta sehingga tidak dapat dihapus.');
        }

        DB::transaction(function () use ($schedule, $actor) {
            $before = $this->snapshot($schedule);
            $scheduleId = $schedule->id;
            $schedule->delete();

            ActivityLogger::log(
                'exam.schedule.deleted',
                'Jadwal ujian draf dihapus.',
                null,
                ['schedule_id' => $scheduleId, 'before' => $before],
                $actor,
            );
        });
    }

    /** @param array<string, mixed> $data */
    public function createSession(ExamSchedule $schedule, array $data, User $actor): ExamSession
    {
        $schedule = $schedule->fresh();

        if ($schedule->isCancelled()) {
            throw new RuntimeException('Jadwal yang sudah dibatalkan tidak dapat ditambah sesi.');
        }

        $this->assertValidSession($data);

        return DB::transaction(function () use ($schedule, $data, $actor) {
            $session = ExamSession::create([
                'exam_schedule_id' => $schedule->id,
                'name' => $data['name'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'location' => $data['location'],
                'building' => $data['building'] ?? null,
                'room' => $data['room'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'status' => ExamSessionStatus::Active,
            ]);

            ActivityLogger::log(
                'exam.session.created',
                'Sesi ujian dibuat: '.$session->name,
                null,
                ['schedule_id' => $schedule->id, 'session_id' => $session->id, 'after' => $this->sessionSnapshot($session)],
                $actor,
            );

            return $session->fresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function updateSession(ExamSession $session, array $data, User $actor, ?string $reason = null): ExamSession
    {
        $session = $session->fresh(['examSchedule']);
        $schedule = $session->examSchedule;

        if ($schedule->isCancelled()) {
            throw new RuntimeException('Jadwal yang sudah dibatalkan tidak dapat diubah.');
        }

        if ($schedule->isPublished() && trim((string) $reason) === '') {
            throw new RuntimeException('Alasan perubahan sesi wajib diisi.');
        }

        $this->assertValidSession($data);

        $activeCount = $session->activeParticipants()->count();
        if (isset($data['capacity']) && $data['capacity'] !== null && (int) $data['capacity'] < $activeCount) {
            throw new RuntimeException('Kapasitas tidak boleh lebih kecil dari jumlah peserta aktif ('.$activeCount.').');
        }

        return DB::transaction(function () use ($session, $data, $actor, $reason) {
            $before = $this->sessionSnapshot($session);

            $session->fill([
                'name' => $data['name'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'location' => $data['location'],
                'building' => $data['building'] ?? null,
                'room' => $data['room'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ])->save();

            ActivityLogger::log(
                'exam.session.updated',
                'Sesi ujian diperbarui: '.$session->name,
                null,
                [
                    'schedule_id' => $session->exam_schedule_id,
                    'session_id' => $session->id,
                    'reason' => $reason,
                    'before' => $before,
                    'after' => $this->sessionSnapshot($session),
                ],
                $actor,
            );

            if ($session->examSchedule?->isPublished()) {
                $this->notifySessionParticipants(
                    $session,
                    'Jadwal Ujian Diperbarui',
                    'Sesi ujian '.$session->name.' Anda telah diperbarui. Silakan periksa portal.',
                );
            }

            return $session->fresh();
        });
    }

    public function cancelSession(ExamSession $session, User $actor, string $reason): ExamSession
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan sesi wajib diisi.');
        }

        return DB::transaction(function () use ($session, $actor, $reason) {
            $session = ExamSession::query()->with('examSchedule')->findOrFail($session->id);

            if (! $session->isActive()) {
                return $session;
            }

            $applications = $this->sessionApplications($session);

            $session->forceFill(['status' => ExamSessionStatus::Cancelled])->save();

            foreach ($session->participants()->active()->get() as $participant) {
                $this->placement->markAttendance(
                    $participant,
                    \App\Enums\ExamParticipantStatus::Cancelled,
                    $actor,
                    'Sesi dibatalkan: '.$reason,
                );
            }

            ActivityLogger::log(
                'exam.session.cancelled',
                'Sesi ujian dibatalkan: '.$reason,
                null,
                ['session_id' => $session->id, 'reason' => $reason],
                $actor,
            );

            $this->notifySessionParticipants(
                $session,
                'Sesi Ujian Dibatalkan',
                'Sesi ujian '.$session->name.' dibatalkan. Alasan: '.$reason,
                $applications,
            );

            return $session->fresh();
        });
    }

    public function deleteSession(ExamSession $session, User $actor): void
    {
        $session = $session->fresh();

        if ($session->participants()->exists()) {
            throw new RuntimeException('Sesi sudah memiliki peserta sehingga tidak dapat dihapus.');
        }

        DB::transaction(function () use ($session, $actor) {
            $before = $this->sessionSnapshot($session);
            $sessionId = $session->id;
            $scheduleId = $session->exam_schedule_id;
            $session->delete();

            ActivityLogger::log(
                'exam.session.deleted',
                'Sesi ujian dihapus.',
                null,
                ['schedule_id' => $scheduleId, 'session_id' => $sessionId, 'before' => $before],
                $actor,
            );
        });
    }

    /** @param array<string, mixed> $data */
    private function assertScope(array $data): void
    {
        $periodId = (int) $data['admission_period_id'];
        $waveId = $data['admission_wave_id'] ?? null;

        if ($waveId) {
            $wave = AdmissionWave::find($waveId);

            if (! $wave || (int) $wave->admission_period_id !== $periodId) {
                throw new RuntimeException('Gelombang tidak berada pada periode yang dipilih.');
            }
        }

        if (! in_array($data['exam_type'], array_column(ExamType::cases(), 'value'), true)
            && ! $data['exam_type'] instanceof ExamType) {
            throw new RuntimeException('Jenis ujian tidak valid.');
        }
    }

    /** @param array<string, mixed> $data */
    private function assertScopeUnchangedWhenPlaced(ExamSchedule $schedule, array $data): void
    {
        if (! $schedule->participants()->exists()) {
            return;
        }

        $current = [
            'admission_period_id' => (int) $schedule->admission_period_id,
            'admission_wave_id' => $schedule->admission_wave_id !== null ? (int) $schedule->admission_wave_id : null,
            'admission_path_id' => $schedule->admission_path_id !== null ? (int) $schedule->admission_path_id : null,
            'exam_type' => $schedule->exam_type->value,
        ];

        $incoming = [
            'admission_period_id' => (int) $data['admission_period_id'],
            'admission_wave_id' => ! empty($data['admission_wave_id']) ? (int) $data['admission_wave_id'] : null,
            'admission_path_id' => ! empty($data['admission_path_id']) ? (int) $data['admission_path_id'] : null,
            'exam_type' => $data['exam_type'] instanceof ExamType ? $data['exam_type']->value : $data['exam_type'],
        ];

        if ($current !== $incoming) {
            throw new RuntimeException('Periode, gelombang, jalur, dan jenis ujian tidak dapat diubah karena jadwal sudah memiliki peserta.');
        }
    }

    /** @param array<string, mixed> $data */
    private function assertValidSession(array $data): void
    {
        if (strtotime((string) $data['end_time']) <= strtotime((string) $data['start_time'])) {
            throw new RuntimeException('Jam selesai harus lebih besar dari jam mulai.');
        }

        if (isset($data['capacity']) && $data['capacity'] !== null && (int) $data['capacity'] < 0) {
            throw new RuntimeException('Kapasitas tidak boleh negatif.');
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(ExamSchedule $schedule): array
    {
        return [
            'admission_period_id' => $schedule->admission_period_id,
            'admission_wave_id' => $schedule->admission_wave_id,
            'admission_path_id' => $schedule->admission_path_id,
            'exam_type' => $schedule->exam_type?->value,
            'title' => $schedule->title,
            'exam_date' => $schedule->exam_date?->format('Y-m-d'),
            'instructions' => $schedule->instructions,
            'status' => $schedule->status?->value,
        ];
    }

    /** @return array<string, mixed> */
    private function sessionSnapshot(ExamSession $session): array
    {
        return [
            'name' => $session->name,
            'start_time' => $session->start_time,
            'end_time' => $session->end_time,
            'location' => $session->location,
            'building' => $session->building,
            'room' => $session->room,
            'capacity' => $session->capacity,
            'status' => $session->status?->value,
        ];
    }

    private function notifyScheduleParticipants(ExamSchedule $schedule, string $title, string $message, ?Collection $applications = null): void
    {
        $applications ??= $this->scheduleApplications($schedule);

        foreach ($applications as $application) {
            $this->workflow->notify($application, $title, $message, route('camaba.exam-schedule'));
        }
    }

    private function notifySessionParticipants(ExamSession $session, string $title, string $message, ?Collection $applications = null): void
    {
        $applications ??= $this->sessionApplications($session);

        foreach ($applications as $application) {
            $this->workflow->notify($application, $title, $message, route('camaba.exam-schedule'));
        }
    }

    /** @return Collection<int, Application> */
    private function scheduleApplications(ExamSchedule $schedule): Collection
    {
        return Application::query()
            ->whereHas('examParticipants', function ($participant) use ($schedule) {
                $participant->whereHas('examSession', fn ($session) => $session->where('exam_schedule_id', $schedule->id))
                    ->whereIn('status', ['scheduled', 'attended']);
            })
            ->with('user')
            ->get();
    }

    /** @return Collection<int, Application> */
    private function sessionApplications(ExamSession $session): Collection
    {
        return Application::query()
            ->whereHas('examParticipants', function ($participant) use ($session) {
                $participant->where('exam_session_id', $session->id)
                    ->whereIn('status', ['scheduled', 'attended']);
            })
            ->with('user')
            ->get();
    }
}
