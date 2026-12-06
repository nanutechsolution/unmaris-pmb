<?php

namespace App\Services;

use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionSelectionSetting;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SelectionFlowService
{
    /**
     * The default configuration for a period (no path override). Returns an
     * unsaved model with sane defaults when the admin has not configured one.
     */
    public function defaultSetting(AdmissionPeriod $period): AdmissionSelectionSetting
    {
        return AdmissionSelectionSetting::query()
            ->where('admission_period_id', $period->id)
            ->whereNull('admission_path_id')
            ->first()
            ?? new AdmissionSelectionSetting([
                'admission_period_id' => $period->id,
                'admission_path_id' => null,
                'selection_flow' => SelectionFlow::WrittenThenInterview,
                'written_pass_enabled' => false,
                'written_pass_score' => null,
                'written_weight' => null,
                'interview_weight' => null,
            ]);
    }

    /**
     * Resolve the effective configuration: path override wins, otherwise the
     * period default. A missing configuration behaves like
     * written_then_interview with no minimum score.
     */
    public function forApplication(Application $application): AdmissionSelectionSetting
    {
        if ($application->admission_path_id !== null) {
            $override = AdmissionSelectionSetting::query()
                ->where('admission_period_id', $application->admission_period_id)
                ->where('admission_path_id', $application->admission_path_id)
                ->first();

            if ($override) {
                return $override;
            }
        }

        $period = $application->relationLoaded('admissionPeriod')
            ? $application->admissionPeriod
            : $application->admissionPeriod()->first();

        if (! $period) {
            return new AdmissionSelectionSetting([
                'admission_period_id' => $application->admission_period_id,
                'admission_path_id' => null,
                'selection_flow' => SelectionFlow::WrittenThenInterview,
                'written_pass_enabled' => false,
            ]);
        }

        return $this->defaultSetting($period);
    }

    public function flowFor(Application $application): SelectionFlow
    {
        return $this->forApplication($application)->selection_flow;
    }

    /**
     * Determine whether an application may be placed in an interview session.
     *
     * @return array{eligible: bool, reason: string}
     */
    public function interviewEligibility(Application $application): array
    {
        $setting = $this->forApplication($application);
        $flow = $setting->selection_flow;

        if (! $flow->requiresInterview()) {
            return ['eligible' => false, 'reason' => 'Alur seleksi tidak membutuhkan wawancara.'];
        }

        if ($flow === SelectionFlow::InterviewOnly) {
            return ['eligible' => true, 'reason' => 'Alur seleksi wawancara saja.'];
        }

        // written_then_interview: the applicant must have attended the written
        // exam. A minimum score is only enforced when the admin enables it.
        $written = $application->examParticipants()
            ->where('exam_type', ExamType::Written->value)
            ->where('status', ExamParticipantStatus::Attended->value)
            ->latest('id')
            ->first();

        if (! $written) {
            return ['eligible' => false, 'reason' => 'Peserta belum menghadiri ujian tulis.'];
        }

        if ($setting->written_pass_enabled) {
            $threshold = (float) $setting->written_pass_score;

            // Single source of truth: the threshold reads the score stored
            // on selection_results, never exam_participants.score.
            $writtenScore = $application->selection?->written_score;

            if ($writtenScore === null) {
                return ['eligible' => false, 'reason' => 'Nilai ujian tulis belum diisi.'];
            }

            if ((float) $writtenScore < $threshold) {
                return ['eligible' => false, 'reason' => 'Nilai ujian tulis belum mencapai batas '.$threshold.'.'];
            }
        }

        return ['eligible' => true, 'reason' => 'Memenuhi syarat untuk mengikuti wawancara.'];
    }

    /**
     * Create or update the period default (path = null) or a path override.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSetting(
        AdmissionPeriod $period,
        ?AdmissionPath $path,
        array $data,
        User $actor,
    ): AdmissionSelectionSetting {
        $this->assertValidSetting($data);

        return DB::transaction(function () use ($period, $path, $data, $actor) {
            $setting = AdmissionSelectionSetting::query()
                ->where('admission_period_id', $period->id)
                ->where('admission_path_id', $path?->id)
                ->first();

            $before = $setting ? $this->snapshot($setting) : null;

            $setting ??= new AdmissionSelectionSetting([
                'admission_period_id' => $period->id,
                'admission_path_id' => $path?->id,
            ]);

            $setting->fill([
                'selection_flow' => $data['selection_flow'],
                'written_pass_enabled' => (bool) ($data['written_pass_enabled'] ?? false),
                'written_pass_score' => $this->nullableDecimal($data['written_pass_score'] ?? null),
                'written_weight' => $this->nullableDecimal($data['written_weight'] ?? null),
                'interview_weight' => $this->nullableDecimal($data['interview_weight'] ?? null),
            ])->save();

            ActivityLogger::log(
                'exam.selection_setting.updated',
                'Pengaturan alur seleksi diperbarui.',
                null,
                [
                    'admission_period_id' => $period->id,
                    'admission_path_id' => $path?->id,
                    'before' => $before,
                    'after' => $this->snapshot($setting),
                ],
                $actor,
            );

            return $setting->fresh();
        });
    }

    public function deleteOverride(AdmissionPeriod $period, AdmissionPath $path, User $actor): void
    {
        DB::transaction(function () use ($period, $path, $actor) {
            $setting = AdmissionSelectionSetting::query()
                ->where('admission_period_id', $period->id)
                ->where('admission_path_id', $path->id)
                ->first();

            if (! $setting) {
                return;
            }

            $before = $this->snapshot($setting);
            $setting->delete();

            ActivityLogger::log(
                'exam.selection_setting.deleted',
                'Override alur seleksi jalur dihapus.',
                null,
                ['admission_period_id' => $period->id, 'admission_path_id' => $path->id, 'before' => $before],
                $actor,
            );
        });
    }

    /** @param array<string, mixed> $data */
    private function assertValidSetting(array $data): void
    {
        $flow = $data['selection_flow'] instanceof SelectionFlow
            ? $data['selection_flow']
            : SelectionFlow::from((string) $data['selection_flow']);

        $enabled = (bool) ($data['written_pass_enabled'] ?? false);
        $score = $data['written_pass_score'] ?? null;

        if ($enabled && $flow->requiresWritten()) {
            if ($score === null || $score === '') {
                throw new RuntimeException('Nilai minimum ujian tulis wajib diisi saat aturan nilai minimum diaktifkan.');
            }

            if ((float) $score < 0 || (float) $score > 100) {
                throw new RuntimeException('Nilai minimum ujian tulis harus antara 0 dan 100.');
            }
        }

        foreach (['written_weight', 'interview_weight'] as $field) {
            $value = $data[$field] ?? null;

            if ($value !== null && $value !== '' && ((float) $value < 0 || (float) $value > 100)) {
                throw new RuntimeException('Bobot nilai harus antara 0 dan 100.');
            }
        }
    }

    private function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }

    /** @return array<string, mixed> */
    private function snapshot(AdmissionSelectionSetting $setting): array
    {
        return [
            'selection_flow' => $setting->selection_flow?->value,
            'written_pass_enabled' => (bool) $setting->written_pass_enabled,
            'written_pass_score' => $setting->written_pass_score !== null ? (float) $setting->written_pass_score : null,
            'written_weight' => $setting->written_weight !== null ? (float) $setting->written_weight : null,
            'interview_weight' => $setting->interview_weight !== null ? (float) $setting->interview_weight : null,
        ];
    }
}
