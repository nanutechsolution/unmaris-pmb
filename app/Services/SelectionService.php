<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\Permission;
use App\Enums\SelectionStatus;
use App\Enums\StatusStage;
use App\Models\Application;
use App\Models\SelectionResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SelectionService
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function decide(
        Application $application,
        SelectionStatus $status,
        ?float $writtenScore,
        ?float $interviewScore,
        ?string $notes,
        User $actor,
        ?int $acceptedProgramId = null,
        ?string $correctionReason = null,
    ): SelectionResult {
        if ($status === SelectionStatus::Pending) {
            throw new RuntimeException('Pilih keputusan Lulus atau Tidak Lulus.');
        }

        if (! $actor->hasPermission(Permission::SelectionManage)
            || ! $actor->canPerformTask($application, AssignmentTaskType::Selection)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk mengelola keputusan seleksi.');
        }

        if ($writtenScore !== null && ! $actor->hasPermission(Permission::SelectionAssess)) {
            throw new RuntimeException('Anda tidak memiliki izin untuk menilai ujian tulis.');
        }

        if ($interviewScore !== null && ! $actor->hasPermission(Permission::WawancaraAssess)) {
            throw new RuntimeException('Anda tidak memiliki izin untuk menilai wawancara.');
        }

        $correctionReason = $correctionReason !== null ? trim($correctionReason) : null;
        if ($correctionReason === '') {
            $correctionReason = null;
        }

        return DB::transaction(function () use ($application, $status, $writtenScore, $interviewScore, $notes, $actor, $acceptedProgramId, $correctionReason) {
            // Same application-row lock as recordScores(): decision writes
            // and assessor score writes are serialized per application.
            $application = Application::query()->lockForUpdate()->with(['selection', 'payment', 'documents'])->findOrFail($application->id);

            $selection = $application->selection;
            $hasDecision = $selection !== null
                && $selection->status !== null
                && $selection->status !== SelectionStatus::Pending;

            if ($application->status === ApplicationStatus::Withdrawn) {
                throw new RuntimeException('Pendaftaran sudah dibatalkan. Keputusan seleksi tidak dapat diubah.');
            }

            // A first decision is only allowed after the application has passed
            // administrative verification. Corrections of an existing decision
            // are allowed on accepted/rejected applications, but never on a
            // withdrawn one (checked above).
            if (! $hasDecision && $application->status !== ApplicationStatus::Verified) {
                throw new RuntimeException('Pendaftaran belum terverifikasi. Selesaikan verifikasi pembayaran dan dokumen terlebih dahulu.');
            }

            $finalScore = collect([$writtenScore, $interviewScore])->filter(fn ($v) => $v !== null)->avg();
            $finalScore = $finalScore !== null ? round($finalScore, 2) : null;
            $acceptedProgram = $status === SelectionStatus::Passed
                ? ($acceptedProgramId ?? $application->study_program_choice_1_id)
                : null;
            $normalizedNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

            $before = $hasDecision ? $this->decisionSnapshot($selection, $application) : null;
            $after = [
                'status' => $status->value,
                'written_score' => $writtenScore !== null ? (float) $writtenScore : null,
                'interview_score' => $interviewScore !== null ? (float) $interviewScore : null,
                'final_score' => $finalScore,
                'decision_notes' => $normalizedNotes,
                'accepted_study_program_id' => $acceptedProgram,
            ];

            $changed = $hasDecision && $before !== $after;

            // Changing an existing (including already announced) decision is an
            // official correction. It must be justified and auditable.
            if ($changed && $correctionReason === null) {
                throw new RuntimeException('Alasan koreksi keputusan seleksi wajib diisi.');
            }

            // Re-saving the same decision is a no-op. Do not silently reset an
            // announcement when nothing actually changed.
            if ($hasDecision && ! $changed) {
                return $selection->fresh();
            }

            $wasAnnounced = $hasDecision && $selection->announced_at !== null;
            $from = $selection?->status?->value ?? SelectionStatus::Pending->value;

            $selection = $selection ?? new SelectionResult(['application_id' => $application->id]);
            $selection->fill([
                'written_score' => $writtenScore,
                'interview_score' => $interviewScore,
                'final_score' => $finalScore,
                'decision_notes' => $normalizedNotes,
            ]);
            $selection->forceFill([
                'status' => $status,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                // A changed decision must be announced again; it is never
                // pushed to the applicant automatically.
                'announced_at' => null,
                'announced_by' => null,
            ]);
            $selection->application_id = $application->id;
            $selection->save();

            $previousApplication = $application->status;
            $application->forceFill([
                'status' => $status === SelectionStatus::Passed ? ApplicationStatus::Accepted : ApplicationStatus::Rejected,
                'accepted_study_program_id' => $acceptedProgram,
            ])->save();

            $historyNote = $changed
                ? 'Koreksi keputusan seleksi: '.$correctionReason
                : $normalizedNotes;

            $this->workflow->record($application, StatusStage::Selection, $from, $status->value, $historyNote);
            $this->workflow->record(
                $application,
                StatusStage::Application,
                $previousApplication->value,
                $application->status->value,
                $changed ? 'Koreksi keputusan seleksi: '.$correctionReason : 'Keputusan seleksi ditetapkan.',
            );

            if ($changed) {
                ActivityLogger::log('selection.corrected', 'Koreksi keputusan seleksi: '.$correctionReason, $application, [
                    'selection_id' => $selection->id,
                    'reason' => $correctionReason,
                    'before' => $before,
                    'after' => $after,
                    'was_announced' => $wasAnnounced,
                    'announcement_reset' => $wasAnnounced,
                ]);
            } else {
                ActivityLogger::log('selection.decided', 'Keputusan seleksi: '.$status->label(), $application, [
                    'selection_id' => $selection->id,
                    'final_score' => $selection->final_score,
                ]);
            }

            return $selection->fresh();
        });
    }

    /**
     * Normalise the decision fields so before/after comparisons are stable.
     *
     * @return array<string, mixed>
     */
    private function decisionSnapshot(SelectionResult $selection, Application $application): array
    {
        return [
            'status' => $selection->status?->value,
            'written_score' => $selection->written_score !== null ? (float) $selection->written_score : null,
            'interview_score' => $selection->interview_score !== null ? (float) $selection->interview_score : null,
            'final_score' => $selection->final_score !== null ? (float) $selection->final_score : null,
            'decision_notes' => $selection->decision_notes,
            'accepted_study_program_id' => $application->accepted_study_program_id,
        ];
    }

    /**
     * Record assessor scores without granting decision/manage rights. Only
     * the score types the actor is permitted to assess (permission + task
     * assignment) may be written, and only before a final decision exists;
     * changing the basis of a decided result remains the manager-only
     * correction flow in decide(). Scores are stored only on
     * selection_results (the single source of truth); exam participant
     * rows keep operational attendance data and their legacy score column
     * is never written or read by selection logic. A null score leaves
     * that field unchanged.
     */
    public function recordScores(Application $application, User $actor, ?float $writtenScore, ?float $interviewScore): SelectionResult
    {
        if ($writtenScore !== null && (! $actor->hasPermission(Permission::SelectionAssess)
            || ! $actor->canPerformTask($application, AssignmentTaskType::WrittenExam))) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk menilai ujian tulis pendaftar ini.');
        }

        if ($interviewScore !== null && (! $actor->hasPermission(Permission::WawancaraAssess)
            || ! $actor->canPerformTask($application, AssignmentTaskType::Interview))) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk menilai wawancara pendaftar ini.');
        }

        if ($writtenScore === null && $interviewScore === null) {
            throw new RuntimeException('Tidak ada nilai yang perlu disimpan.');
        }

        return DB::transaction(function () use ($application, $writtenScore, $interviewScore) {
            // Serialize every selection-score writer on the application row:
            // recordScores and decide() both lock it first, so concurrent
            // writes are serialized and re-read under the lock instead of
            // silently overwriting each other.
            $application = Application::query()->lockForUpdate()->with('selection')->findOrFail($application->id);

            if ($application->status === ApplicationStatus::Withdrawn) {
                throw new RuntimeException('Pendaftaran sudah dibatalkan. Nilai seleksi tidak dapat dicatat.');
            }

            $selection = $application->selection;

            if ($selection && $selection->status !== SelectionStatus::Pending) {
                throw new RuntimeException('Keputusan seleksi sudah ditetapkan. Nilai hanya dapat diubah melalui koreksi keputusan oleh panitia seleksi.');
            }

            if (! $selection) {
                if ($application->status !== ApplicationStatus::Verified) {
                    throw new RuntimeException('Pendaftaran belum terverifikasi. Selesaikan verifikasi pembayaran dan dokumen terlebih dahulu.');
                }

                $selection = new SelectionResult([
                    'application_id' => $application->id,
                    'status' => SelectionStatus::Pending,
                ]);
            }

            $before = [
                'written_score' => $selection->written_score !== null ? (float) $selection->written_score : null,
                'interview_score' => $selection->interview_score !== null ? (float) $selection->interview_score : null,
                'final_score' => $selection->final_score !== null ? (float) $selection->final_score : null,
            ];

            if ($writtenScore !== null) {
                $selection->written_score = $writtenScore;
            }

            if ($interviewScore !== null) {
                $selection->interview_score = $interviewScore;
            }

            $scores = collect([$selection->written_score, $selection->interview_score])
                ->filter(fn ($value) => $value !== null);
            $selection->final_score = $scores->isNotEmpty() ? round($scores->avg(), 2) : null;
            $selection->save();

            ActivityLogger::log('selection.scored', 'Nilai seleksi dicatat oleh penilai.', $application, [
                'selection_id' => $selection->id,
                'before' => $before,
                'after' => [
                    'written_score' => $selection->written_score !== null ? (float) $selection->written_score : null,
                    'interview_score' => $selection->interview_score !== null ? (float) $selection->interview_score : null,
                    'final_score' => $selection->final_score !== null ? (float) $selection->final_score : null,
                ],
            ]);

            return $selection->fresh();
        });
    }

    public function announce(Application $application, User $actor): SelectionResult
    {
        if (! $actor->hasPermission(Permission::SelectionManage)
            || ! $actor->hasPermission(Permission::SelectionPublish)
            || ! $actor->canPerformTask($application, AssignmentTaskType::Selection)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk mengumumkan hasil seleksi.');
        }

        return DB::transaction(function () use ($application, $actor) {
            $application = Application::query()->lockForUpdate()->with(['selection', 'user', 'firstChoice', 'acceptedProgram'])->findOrFail($application->id);
            $selection = $application->selection;

            if (! $selection || $selection->status === SelectionStatus::Pending) {
                throw new RuntimeException('Keputusan seleksi belum ditetapkan.');
            }
            if ($selection->announced_at) {
                return $selection;
            }

            $selection->forceFill([
                'announced_at' => now(),
                'announced_by' => $actor->id,
            ])->save();

            $this->workflow->record($application, StatusStage::Selection, $selection->status->value, $selection->status->value, 'Hasil seleksi diumumkan.');

            $program = $application->acceptedProgram?->label() ?? $application->firstChoice?->label() ?? '-';
            $message = $selection->status === SelectionStatus::Passed
                ? "Selamat! Anda dinyatakan LULUS pada program studi {$program}."
                : 'Mohon maaf, Anda dinyatakan belum lulus pada seleksi ini.';

            $this->workflow->notify($application, 'Pengumuman Hasil Seleksi', $message, route('camaba.hasil'));

            ActivityLogger::log('selection.announced', 'Hasil seleksi diumumkan.', $application, ['selection_id' => $selection->id]);

            return $selection->fresh();
        });
    }
}
