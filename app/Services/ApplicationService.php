<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationSource;
use App\Enums\StatusStage;
use App\Models\AdmissionFee;
use App\Models\AdmissionPath;
use App\Models\AdmissionPathProgram;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\ApplicationDataCorrection;
use App\Models\ApplicationEducation;
use App\Models\ApplicationFamily;
use App\Models\ApplicationProfile;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ApplicationService
{
    use \App\Services\Concerns\RetriesTransactionsOnDeadlock;

    public function __construct(
        private readonly WorkflowService $workflow,
        private readonly SettingService $settings,
        private readonly DocumentService $documents,
        private readonly CommissionService $commissions,
    ) {}

    public function openPeriod(): ?AdmissionPeriod
    {
        return AdmissionPeriod::query()->open()->with(['academicYear', 'waves'])->orderByDesc('registration_start')->first();
    }

    /**
     * Relations every portal page needs to render an application.
     *
     * @return array<int, string>
     */
    private function applicationRelations(): array
    {
        return ['user.profile', 'user.education', 'user.family', 'payment.submissions.method', 'payment.submissions.verifier', 'documents.requirement', 'documents.activeVersion', 'documentVersions.requirement', 'selection', 'admissionPeriod', 'admissionPath', 'admissionWave', 'firstChoice', 'secondChoice'];
    }

    /**
     * Read-only lookup of the applicant's application. This is what portal
     * pages (dashboard, payment, documents, result, exam schedule) must use:
     * merely opening a page must never create an application or invent
     * choices for an account that has only just been registered.
     *
     * Returns the application for the currently open period when one exists.
     * When no period is open it returns the most recent application as
     * read-only history. Otherwise it returns null — the account exists,
     * but the applicant has not started (or submitted) a PMB application.
     */
    public function currentFor(User $user): ?Application
    {
        $relations = $this->applicationRelations();
        $period = $this->openPeriod();

        if ($period) {
            $existing = $user->applications()
                ->where('admission_period_id', $period->id)
                ->latest('id')
                ->first();

            return $existing?->load($relations);
        }

        // No open period: show the most recent application as read-only
        // history instead of silently reusing it for a future intake.
        $existing = $user->applications()->latest('id')->first();

        return $existing?->load($relations);
    }

    /**
     * Get-or-create the applicant's draft for the currently open period.
     *
     * This is the ONLY entry point that creates an application record, and
     * it must be called explicitly when the applicant starts the form —
     * never as a side effect of reading a portal page. A fresh draft carries
     * no admission path, no wave, and no study program choices: those fields
     * stay null until the applicant actually picks and saves them in the
     * wizard (saveChoices()).
     *
     * Each admission period gets its own application so a new academic year
     * never reuses or mutates the previous year's record.
     */
    public function startDraftFor(User $user): Application
    {
        $relations = $this->applicationRelations();
        $period = $this->openPeriod();

        if ($period) {
            $existing = $user->applications()
                ->where('admission_period_id', $period->id)
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing->load($relations);
            }

            $application = DB::transaction(function () use ($user, $period) {
                $application = new Application([
                    'admission_period_id' => $period->id,
                    'admission_wave_id' => null,
                    'admission_path_id' => null,
                    'study_program_choice_1_id' => null,
                    'study_program_choice_2_id' => null,
                ]);
                $application->forceFill([
                    'user_id' => $user->id,
                    'status' => ApplicationStatus::Draft,
                ])->save();

                return $application;
            });

            ActivityLogger::log('application.draft_created', 'Draf pendaftaran dimulai oleh calon mahasiswa.', $application);

            return $application->fresh($relations);
        }

        // No open period: show the most recent application as read-only
        // history instead of silently reusing it for a future intake.
        $existing = $user->applications()->latest('id')->first();
        if ($existing) {
            return $existing->load($relations);
        }

        throw new RuntimeException('Pendaftaran sedang ditutup. Silakan cek jadwal penerimaan berikutnya.');
    }

    /**
     * Backward-compatible alias of startDraftFor().
     *
     * Kept for existing callers/tests that explicitly need the applicant to
     * start a draft. Portal read pages must use currentFor() instead so a
     * freshly registered account is never treated as already registered.
     */
    public function draftFor(User $user): Application
    {
        return $this->startDraftFor($user);
    }

    /**
     * Admission paths an applicant may choose in the given period: active
     * paths with an active registration fee configured and at least one
     * study program available on that path.
     *
     * @return Collection<int, AdmissionPath>
     */
    public function pathsAvailableFor(int $periodId): Collection
    {
        return AdmissionPath::query()
            ->active()
            ->whereHas('fees', fn ($query) => $query
                ->where('admission_period_id', $periodId)
                ->where('is_active', true)
                ->where('amount', '>', 0))
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (AdmissionPath $path) => $this->programsAvailableFor($periodId, $path->id)->isNotEmpty())
            ->values();
    }

    /**
     * Study programs available on a path in a period. When no availability
     * has been configured for the period+path yet (legacy periods), every
     * active program is available so historical flows keep working.
     *
     * @return Collection<int, StudyProgram>
     */
    public function programsAvailableFor(int $periodId, int $pathId): Collection
    {
        $configured = AdmissionPathProgram::query()
            ->where('admission_period_id', $periodId)
            ->where('admission_path_id', $pathId)
            ->exists();

        if (! $configured) {
            return StudyProgram::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        }

        return StudyProgram::query()
            ->whereHas('pathPrograms', fn ($query) => $query
                ->available()
                ->where('admission_period_id', $periodId)
                ->where('admission_path_id', $pathId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function feeFor(int $periodId, int $pathId): ?AdmissionFee
    {
        return AdmissionFee::query()
            ->where('admission_period_id', $periodId)
            ->where('admission_path_id', $pathId)
            ->where('is_active', true)
            ->where('amount', '>', 0)
            ->first();
    }

    /**
     * Backend enforcement of path/program availability (never rely on the
     * frontend hiding options).
     */
    public function assertChoicesAvailable(int $periodId, int $pathId, ?int $choice1, ?int $choice2): void
    {
        $path = AdmissionPath::query()->active()->whereKey($pathId)->first();
        if (! $path) {
            throw new RuntimeException('Jalur penerimaan tidak tersedia.');
        }

        if (! $this->feeFor($periodId, $pathId)) {
            throw new RuntimeException('Biaya pendaftaran untuk jalur ini belum dikonfigurasi. Hubungi panitia PMB.');
        }

        $availableIds = $this->programsAvailableFor($periodId, $pathId)->pluck('id')->all();

        if ($choice1 && ! in_array((int) $choice1, $availableIds, true)) {
            throw new RuntimeException('Program studi pilihan pertama tidak tersedia pada jalur yang dipilih.');
        }

        if ($choice2 && ! in_array((int) $choice2, $availableIds, true)) {
            throw new RuntimeException('Program studi pilihan kedua tidak tersedia pada jalur yang dipilih.');
        }
    }

    public function assertWaveAvailable(int $periodId, ?int $waveId): void
    {
        if ($waveId && ! AdmissionWave::query()
            ->where('admission_period_id', $periodId)
            ->open()
            ->whereKey($waveId)
            ->exists()) {
            throw new RuntimeException('Gelombang yang dipilih tidak aktif atau sudah di luar jadwal pendaftaran.');
        }
    }

    /**
     * Stage 2 of the new flow: confirm period/path/programs and the
     * registration source/referrer, then create the registration invoice.
     *
     * Changing path/programs/source is allowed only while no payment proof
     * is pending verification or verified; afterwards those fields lock so
     * the invoice amount and commission entitlement stay consistent.
     *
     * @param  array<string, mixed>  $data  validated input (see ApplicationRules::start())
     */
    public function startApplication(User $user, array $data): Application
    {
        $period = $this->openPeriod();
        if (! $period) {
            throw new RuntimeException('Pendaftaran sedang ditutup. Silakan cek jadwal penerimaan berikutnya.');
        }

        $existing = $user->applications()
            ->where('admission_period_id', $period->id)
            ->latest('id')
            ->first();

        if ($existing && ! $existing->isEditable()) {
            throw new RuntimeException('Pendaftaran sudah diajukan dan tidak dapat diubah.');
        }

        $pathId = (int) ($data['admission_path_id'] ?? 0);
        $choice1 = isset($data['study_program_choice_1_id']) && $data['study_program_choice_1_id'] !== '' ? (int) $data['study_program_choice_1_id'] : null;
        $choice2 = isset($data['study_program_choice_2_id']) && $data['study_program_choice_2_id'] !== '' ? (int) $data['study_program_choice_2_id'] : null;
        $waveId = isset($data['admission_wave_id']) && $data['admission_wave_id'] !== '' ? (int) $data['admission_wave_id'] : null;

        $this->assertChoicesAvailable($period->id, $pathId, $choice1, $choice2);
        $fee = $this->feeFor($period->id, $pathId);

        $this->assertWaveAvailable($period->id, $waveId);

        $source = RegistrationSource::tryFrom((string) ($data['registration_source'] ?? ''));
        if (! $source) {
            throw new RuntimeException('Sumber informasi tidak valid.');
        }

        // Referrer identity is internal officer data (recordReferrer()):
        // applicants only describe how they heard about PMB here, and any
        // referrer keys in $data are deliberately ignored.
        $sourceNotes = $source === RegistrationSource::Lainnya
            ? (trim((string) ($data['registration_source_notes'] ?? '')) ?: null)
            : null;
        if ($source === RegistrationSource::Lainnya && $sourceNotes === null) {
            throw new RuntimeException('Keterangan sumber informasi wajib diisi untuk pilihan Lainnya.');
        }

        $fields = [
            'admission_wave_id' => $waveId,
            'admission_path_id' => $pathId,
            'study_program_choice_1_id' => $choice1,
            'study_program_choice_2_id' => $choice2,
        ];

        if ($existing) {
            $existing->loadMissing('payment');

            $changed = (int) $existing->admission_path_id !== $pathId
                || (int) $existing->admission_wave_id !== (int) ($waveId ?? 0)
                || (int) $existing->study_program_choice_1_id !== (int) ($choice1 ?? 0)
                || (int) $existing->study_program_choice_2_id !== (int) ($choice2 ?? 0)
                || ((string) ($existing->registration_source ?? '')) !== $source->value
                || ((string) ($existing->registration_source_notes ?? '')) !== (string) ($sourceNotes ?? '');

            $payment = $existing->payment;
            if ($changed && $payment && in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Verified], true)) {
                throw new RuntimeException('Jalur, program studi, dan sumber informasi tidak dapat diubah setelah bukti pembayaran diunggah. Hubungi panitia PMB untuk perubahan.');
            }
        }

        return DB::transaction(function () use ($user, $period, $existing, $fields, $source, $sourceNotes, $fee) {
            $isNew = $existing === null;

            if ($isNew) {
                $application = new Application($fields);
                $application->forceFill([
                    'user_id' => $user->id,
                    'admission_period_id' => $period->id,
                    'status' => ApplicationStatus::Draft,
                ])->save();
            } else {
                $application = $existing;
            }

            $application->forceFill([
                'registration_source' => $source->value,
                'registration_source_notes' => $sourceNotes,
            ])->save();

            if ($isNew) {
                $application->update(array_merge($fields, ['admission_period_id' => $period->id]));
                ActivityLogger::log('application.started', 'Pendaftaran dimulai: jalur '.$application->admissionPath?->name.', pilihan pertama '.$application->firstChoice?->name.'.', $application);
            } else {
                $application->update($fields);
            }

            $application->refresh()->loadMissing('payment');

            if (! $application->payment) {
                $this->ensureInvoice($application);
            } elseif (in_array($application->payment->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true)
                && $fee && (float) $application->payment->amount !== (float) $fee->amount) {
                $from = $application->payment->amount;
                $application->payment->forceFill(['amount' => $fee->amount])->save();
                ActivityLogger::log('payment.amount_updated', 'Nominal tagihan diperbarui dari Rp'.number_format((float) $from, 0, ',', '.').' menjadi Rp'.number_format((float) $fee->amount, 0, ',', '.').' mengikuti jalur yang dipilih.', $application, [
                    'payment_id' => $application->payment->id,
                    'from_amount' => (float) $from,
                    'to_amount' => (float) $fee->amount,
                ]);
            }

            return $application->fresh($this->applicationRelations());
        });
    }

    /**
     * Record or correct the internal referrer for an application. This is
     * officer-only data (the component authorizes first): applicants never
     * fill it in. Changes are audited with before/after values, and a
     * verified payment generates the commission entitlement if a rule
     * matches (the generated commission keeps its own snapshot).
     *
     * @param  array<string, mixed>  $data  referrer_name, referral_category_id, referrer_identity, referrer_internal_id, referrer_notes, referrer_verified (bool)
     */
    public function recordReferrer(Application $application, array $data, User $actor): Application
    {
        $saved = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $data, $actor) {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $locked->loadMissing(['referralCommission', 'payment']);

            if ($locked->referralCommission
                && $locked->referralCommission->status === \App\Enums\ReferralCommissionStatus::Paid) {
                throw new RuntimeException('Referensi tidak dapat diubah karena komisi sudah dibayarkan.');
            }

            if ($locked->referralCommission
                && $locked->referralCommission->status === \App\Enums\ReferralCommissionStatus::Cancelled
                && $locked->referralCommission->cancellation_type === 'final') {
                throw new RuntimeException('Komisi yang dibatalkan final tidak dapat diubah referernya.');
            }

            $name = trim((string) ($data['referrer_name'] ?? ''));
            if ($name === '') {
                throw new RuntimeException('Nama pemberi referensi wajib diisi.');
            }

            $categoryId = isset($data['referral_category_id']) && $data['referral_category_id'] !== '' ? (int) $data['referral_category_id'] : null;
            $category = $categoryId
                ? ReferralCategory::query()->active()->whereKey($categoryId)->first()
                : null;
            if (! $category) {
                throw new RuntimeException('Kategori pemberi referensi tidak valid.');
            }

            $verified = (bool) ($data['referrer_verified'] ?? false);
            $before = $locked->only([
                'referrer_name', 'referral_category_id', 'referral_category_name',
                'referrer_identity', 'referrer_internal_id', 'referrer_notes',
            ]);
            $referrerIdBefore = $locked->referrer_id;

            $after = [
                'referrer_name' => $name,
                'referral_category_id' => $category->id,
                'referral_category_name' => $category->name,
                'referrer_identity' => trim((string) ($data['referrer_identity'] ?? '')) ?: null,
                'referrer_internal_id' => trim((string) ($data['referrer_internal_id'] ?? '')) ?: null,
                'referrer_notes' => trim((string) ($data['referrer_notes'] ?? '')) ?: null,
            ];

            $locked->forceFill($after + [
                'referrer_recorded_by' => $actor->id,
                'referrer_recorded_at' => $locked->referrer_recorded_at ?? now(),
                'referrer_verified_by' => $verified ? $actor->id : null,
                'referrer_verified_at' => $verified ? ($locked->referrer_verified_at ?? now()) : null,
            ])->save();

            // Keep the commission snapshot and approval state consistent with
            // the corrected identity (invalidates approval on change, links
            // an exact-match master when one exists).
            $linkService = app(ReferrerLinkService::class);
            $exactMaster = $linkService->resolveExactMaster(
                $name,
                $category->id,
                $after['referrer_internal_id'],
            );
            $linkService->syncAfterSnapshotCorrection(
                $locked,
                $actor,
                $before,
                $after,
                $exactMaster,
                'Koreksi referer oleh petugas.',
            );

            ActivityLogger::log('application.referrer_recorded', 'Pemberi referensi dicatat petugas: '.$name.' ('.$category->name.').', $locked, [
                'before' => $before,
                'after' => $locked->only(array_keys($before)),
                'referrer_id_before' => $referrerIdBefore,
                'referrer_id_after' => $locked->referrer_id,
                'verified' => $verified,
            ]);

            if ($locked->payment?->status === PaymentStatus::Verified) {
                $this->commissions->generateForApplication($locked->fresh());
            }

            return $locked;
        }));

        return $saved->fresh(['referralCategory', 'referrerRecorder', 'referrerVerifier', 'referralCommission', 'referrer']);
    }

    /**
     * Remove a mistakenly recorded referrer (officer-only, audited). An
     * unpaid generated commission is cancelled alongside; a paid commission
     * blocks removal so payout history stays intact.
     */
    public function clearReferrer(Application $application, User $actor, string $reason): Application
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan penghapusan referensi wajib diisi.');
        }

        // One transaction for the whole removal: either the commission is
        // cancelled and the snapshot cleared together, or neither happens.
        // An already-cancelled commission is left untouched (cancelling it
        // again would fail and strand the mistaken snapshot on the
        // application); a paid commission blocks the entire operation.
        $saved = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $actor, $reason) {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $commission = \App\Models\ReferralCommission::query()
                ->where('application_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($commission
                && $commission->status === \App\Enums\ReferralCommissionStatus::Paid) {
                throw new RuntimeException('Referensi tidak dapat dihapus karena komisi sudah dibayarkan.');
            }

            $before = $locked->only([
                'referrer_name', 'referral_category_id', 'referral_category_name',
                'referrer_identity', 'referrer_internal_id', 'referrer_notes',
            ]);

            if ($commission && $commission->status !== \App\Enums\ReferralCommissionStatus::Cancelled) {
                $this->commissions->cancel($commission, $actor, 'Referensi dihapus petugas: '.$reason);
            }

            $locked->forceFill([
                'referrer_id' => null,
                'referrer_name' => null,
                'referral_category_id' => null,
                'referral_category_name' => null,
                'referrer_identity' => null,
                'referrer_internal_id' => null,
                'referrer_notes' => null,
                'referrer_recorded_by' => null,
                'referrer_recorded_at' => null,
                'referrer_verified_by' => null,
                'referrer_verified_at' => null,
            ])->save();

            ActivityLogger::log('application.referrer_cleared', 'Pemberi referensi dihapus petugas: '.$reason, $locked, [
                'before' => $before,
                'commission_id' => $commission?->id,
                'commission_status' => $commission?->status->value,
            ]);

            return $locked;
        }));

        return $saved->fresh(['referralCategory', 'referrerRecorder', 'referrerVerifier', 'referralCommission', 'referrer']);
    }

    /**
     * Persist one wizard step. Input keys must already be validated.
     */
    public function saveProfile(Application $application, array $data): void
    {
        $this->guardEditable($application);

        DB::transaction(function () use ($application, $data) {
            $profile = $application->user->profile()->updateOrCreate(
                ['user_id' => $application->user_id],
                [
                    'nik' => $data['nik'],
                    'nisn' => $data['nisn'] ?? null,
                    'birth_place' => $data['birth_place'],
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'religion' => $data['religion'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'village' => $data['village'],
                    'district' => $data['district'],
                    'regency' => $data['regency'],
                    'province' => $data['province'],
                    'postal_code' => $data['postal_code'] ?? null,
                ],
            );

            $phoneChanged = $application->user->nomor_hp !== $profile->phone;
            $userAttributes = ['nomor_hp' => $profile->phone];
            if ($phoneChanged) {
                $userAttributes['nomor_hp_verified_at'] = null;
            }
            $application->user->forceFill($userAttributes)->save();

            // While an application is editable the applicant may correct
            // data the committee sent back (needs_revision). The snapshot
            // is the record the committee re-reviews on resubmission, so
            // validated corrections are mirrored into it. For a plain
            // draft no snapshot exists yet and nothing is mirrored. The
            // application status is never changed by saving a step.
            if ($application->snapshotProfile()->exists()) {
                $application->snapshotProfile()->update([
                    'full_name' => $application->user->name,
                    'email' => $application->user->email,
                    'nik' => $data['nik'],
                    'nisn' => $data['nisn'] ?? null,
                    'birth_place' => $data['birth_place'],
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'religion' => $data['religion'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'village' => $data['village'],
                    'district' => $data['district'],
                    'regency' => $data['regency'],
                    'province' => $data['province'],
                    'postal_code' => $data['postal_code'] ?? null,
                ]);
            }
        });
    }

    public function saveEducation(Application $application, array $data): void
    {
        $this->guardEditable($application);

        DB::transaction(function () use ($application, $data) {
            $application->user->education()->updateOrCreate(
                ['user_id' => $application->user_id],
                [
                    'school_name' => $data['school_name'],
                    'school_type' => $data['school_type'],
                    'graduation_year' => $data['graduation_year'],
                    'school_address' => $data['school_address'] ?? null,
                ],
            );

            if ($application->snapshotEducation()->exists()) {
                $application->snapshotEducation()->update([
                    'school_name' => $data['school_name'],
                    'school_type' => $data['school_type'],
                    'graduation_year' => $data['graduation_year'],
                    'school_address' => $data['school_address'] ?? null,
                ]);
            }
        });
    }

    public function saveFamily(Application $application, array $data): void
    {
        $this->guardEditable($application);

        DB::transaction(function () use ($application, $data) {
            $application->user->family()->updateOrCreate(
                ['user_id' => $application->user_id],
                [
                    'father_name' => $data['father_name'],
                    'father_nik' => $data['father_nik'] ?? null,
                    'father_status' => $data['father_status'],
                    'father_education' => $data['father_education'],
                    'father_occupation' => $data['father_occupation'],
                    'mother_name' => $data['mother_name'],
                    'mother_nik' => $data['mother_nik'] ?? null,
                    'mother_status' => $data['mother_status'],
                    'mother_education' => $data['mother_education'],
                    'mother_occupation' => $data['mother_occupation'],
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'guardian_relation' => $data['guardian_relation'] ?? null,
                    'guardian_phone' => $data['guardian_phone'] ?? null,
                    'guardian_occupation' => $data['guardian_occupation'] ?? null,
                ],
            );

            if ($application->snapshotFamily()->exists()) {
                $application->snapshotFamily()->update([
                    'father_name' => $data['father_name'],
                    'father_nik' => $data['father_nik'] ?? null,
                    'father_status' => $data['father_status'],
                    'father_education' => $data['father_education'],
                    'father_occupation' => $data['father_occupation'],
                    'mother_name' => $data['mother_name'],
                    'mother_nik' => $data['mother_nik'] ?? null,
                    'mother_status' => $data['mother_status'],
                    'mother_education' => $data['mother_education'],
                    'mother_occupation' => $data['mother_occupation'],
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'guardian_relation' => $data['guardian_relation'] ?? null,
                    'guardian_phone' => $data['guardian_phone'] ?? null,
                    'guardian_occupation' => $data['guardian_occupation'] ?? null,
                ]);
            }
        });
    }

    public function saveChoices(Application $application, array $data): void
    {
        $this->guardEditable($application);

        $this->assertChoicesAvailable(
            (int) $application->admission_period_id,
            (int) $data['admission_path_id'],
            isset($data['study_program_choice_1_id']) && $data['study_program_choice_1_id'] !== '' ? (int) $data['study_program_choice_1_id'] : null,
            isset($data['study_program_choice_2_id']) && $data['study_program_choice_2_id'] !== '' ? (int) $data['study_program_choice_2_id'] : null,
        );

        $waveId = isset($data['admission_wave_id']) && $data['admission_wave_id'] !== '' ? (int) $data['admission_wave_id'] : null;
        $this->assertWaveAvailable((int) $application->admission_period_id, $waveId);

        $application->update([
            'admission_path_id' => $data['admission_path_id'],
            'admission_wave_id' => $waveId,
            'study_program_choice_1_id' => $data['study_program_choice_1_id'],
            'study_program_choice_2_id' => $data['study_program_choice_2_id'] ?? null,
        ]);
    }

    public function submit(Application $application): Application
    {
        return DB::transaction(function () use ($application) {
            // Lock the row so double clicks or concurrent requests cannot
            // create duplicate versions or submission records.
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $application->load(['user.profile', 'user.education', 'user.family', 'payment', 'documents.requirement', 'selection']);

            $this->guardEditable($application);

            // One source of truth: the same blocker list the documents page
            // shows next to the (disabled) submit button is re-validated
            // here, so the frontend and backend can never disagree. Draft
            // uploads already stored (file_path set, status draft) count as
            // available documents — submission is what sends them.
            $errors = $application->submissionBlockers();

            if ($errors !== []) {
                throw new RuntimeException(implode(' ', $errors));
            }

            // Freeze the applicant master data into this application before it
            // leaves the draft state. Re-submitting after a revision never
            // overwrites the existing snapshot.
            $this->ensureSnapshot($application);
            $application->refresh();

            if (! $application->registration_number) {
                $application->forceFill([
                    'registration_number' => $this->generateNumber('PMB', 6, 'applications', 'registration_number'),
                ])->save();
            }

            // Draft files become official versions only at this point. This is
            // also where draft revision files are promoted to pending.
            $this->documents->finalizeForSubmission($application);

            $from = $application->status;
            $application->forceFill([
                'status' => ApplicationStatus::Submitted,
                'submitted_at' => $application->submitted_at ?? now(),
                'revision_notes' => null,
            ])->save();

            $this->ensureInvoice($application);

            $this->workflow->record($application, StatusStage::Application, $from->value, ApplicationStatus::Submitted->value, 'Pendaftaran diajukan oleh calon mahasiswa.');
            $this->workflow->notify($application, 'Pendaftaran Diterima', 'Pendaftaran Anda telah kami terima dan sedang menunggu pemeriksaan panitia.', route('camaba.dashboard'));
            ActivityLogger::log('application.submitted', 'Pendaftaran diajukan.', $application);

            return $application->fresh();
        });
    }

    /**
     * Create the immutable per-application snapshot from the account master.
     * Safe to call repeatedly; an existing snapshot is never modified here.
     */
    public function ensureSnapshot(Application $application): void
    {
        if ($application->snapshotProfile()->exists()) {
            return;
        }

        $application->loadMissing(['user.profile', 'user.education', 'user.family']);

        $user = $application->user;
        $profile = $user?->profile;
        $education = $user?->education;
        $family = $user?->family;

        ApplicationProfile::updateOrCreate(
            ['application_id' => $application->id],
            [
                'full_name' => $user?->name,
                'email' => $user?->email,
                'nik' => $profile?->nik,
                'nisn' => $profile?->nisn,
                'birth_place' => $profile?->birth_place,
                'birth_date' => $profile?->birth_date,
                'gender' => $profile?->gender,
                'religion' => $profile?->religion,
                'phone' => $profile?->phone,
                'address' => $profile?->address,
                'village' => $profile?->village,
                'district' => $profile?->district,
                'regency' => $profile?->regency,
                'province' => $profile?->province,
                'postal_code' => $profile?->postal_code,
                'photo_path' => $profile?->photo_path,
            ],
        );

        if ($education) {
            ApplicationEducation::updateOrCreate(
                ['application_id' => $application->id],
                [
                    'school_name' => $education->school_name,
                    'school_type' => $education->school_type,
                    'graduation_year' => $education->graduation_year,
                    'school_address' => $education->school_address,
                ],
            );
        }

        if ($family) {
            ApplicationFamily::updateOrCreate(
                ['application_id' => $application->id],
                [
                    'father_name' => $family->father_name,
                    'father_nik' => $family->father_nik,
                    'father_status' => $family->father_status,
                    'father_education' => $family->father_education,
                    'father_occupation' => $family->father_occupation,
                    'mother_name' => $family->mother_name,
                    'mother_nik' => $family->mother_nik,
                    'mother_status' => $family->mother_status,
                    'mother_education' => $family->mother_education,
                    'mother_occupation' => $family->mother_occupation,
                    'guardian_name' => $family->guardian_name,
                    'guardian_relation' => $family->guardian_relation,
                    'guardian_phone' => $family->guardian_phone,
                    'guardian_occupation' => $family->guardian_occupation,
                ],
            );
        }
    }

    /**
     * Official, audited correction of a frozen snapshot. Only staff with the
     * applications.verify permission call this through the admin panel.
     *
     * @param  array<string, mixed>  $data
     */
    public function correctSnapshot(Application $application, string $section, array $data, User $actor, string $reason): ApplicationDataCorrection
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan koreksi data wajib diisi.');
        }

        $allowed = match ($section) {
            'profile' => [
                'full_name', 'email', 'nik', 'nisn', 'birth_place', 'birth_date', 'gender',
                'religion', 'phone', 'address', 'village', 'district', 'regency', 'province',
                'postal_code', 'photo_path',
            ],
            'education' => ['school_name', 'school_type', 'graduation_year', 'school_address'],
            'family' => [
                'father_name', 'father_nik', 'father_status', 'father_education', 'father_occupation',
                'mother_name', 'mother_nik', 'mother_status', 'mother_education', 'mother_occupation',
                'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_occupation',
            ],
            default => throw new RuntimeException('Bagian data yang akan dikoreksi tidak dikenal.'),
        };

        $changes = array_intersect_key($data, array_flip($allowed));
        if ($changes === []) {
            throw new RuntimeException('Tidak ada data yang diubah.');
        }

        return DB::transaction(function () use ($application, $section, $changes, $actor, $reason) {
            $application = $application->fresh();

            $snapshot = match ($section) {
                'profile' => $application->snapshotProfile ?: ApplicationProfile::create(['application_id' => $application->id]),
                'education' => $application->snapshotEducation ?: ApplicationEducation::create(['application_id' => $application->id]),
                'family' => $application->snapshotFamily ?: ApplicationFamily::create(['application_id' => $application->id]),
            };

            $before = $snapshot->only(array_keys($changes));
            $snapshot->forceFill($changes)->save();

            $correction = ApplicationDataCorrection::create([
                'application_id' => $application->id,
                'section' => $section,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'before' => $before,
                'after' => $snapshot->only(array_keys($changes)),
            ]);

            ActivityLogger::log(
                'application.data_corrected',
                'Koreksi data '.$section.': '.$reason,
                $application,
                ['section' => $section, 'before' => $before, 'after' => $correction->after],
            );

            return $correction;
        });
    }

    public function withdraw(Application $application): void
    {
        if ($application->isFinal()) {
            throw new RuntimeException('Pendaftaran yang sudah final tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($application) {
            $from = $application->status;
            $application->forceFill(['status' => ApplicationStatus::Withdrawn])->save();
            $this->workflow->record($application, StatusStage::Application, $from->value, ApplicationStatus::Withdrawn->value, 'Pendaftaran dibatalkan oleh calon mahasiswa.');
            ActivityLogger::log('application.withdrawn', 'Pendaftaran dibatalkan.', $application);
        });
    }

    public function ensureInvoice(Application $application): Payment
    {
        $existing = $application->payment()->first();
        if ($existing) {
            return $existing;
        }

        $fee = AdmissionFee::query()
            ->where('admission_period_id', $application->admission_period_id)
            ->where('admission_path_id', $application->admission_path_id)
            ->where('is_active', true)
            ->first();

        $amount = $fee?->amount ?? 0;
        if ((float) $amount <= 0) {
            throw new RuntimeException('Biaya pendaftaran untuk jalur ini belum dikonfigurasi. Hubungi panitia PMB.');
        }

        $payment = Payment::create([
            'application_id' => $application->id,
            'invoice_number' => $this->generateNumber('INV', 8, 'payments', 'invoice_number'),
            'amount' => $amount,
            'payment_method_id' => PaymentMethod::transfer()->first()?->id,
            'status' => PaymentStatus::Unpaid,
        ]);

        ActivityLogger::log('payment.invoice_created', 'Tagihan pendaftaran dibuat: '.$payment->invoice_number, $application);

        return $payment;
    }

    public function guardEditable(Application $application): void
    {
        if (! $application->isEditable()) {
            throw new RuntimeException('Pendaftaran sudah dikirim dan tidak dapat diubah.');
        }
    }

    /**
     * Generate a unique human readable number. Runs inside a transaction when
     * called from a workflow; uniqueness is additionally enforced by the DB.
     */
    public function generateNumber(string $prefix, int $length, string $table, string $column): string
    {
        do {
            $candidate = $prefix.'-'.now()->format('Y').'-'.Str::upper(Str::random($length));
        } while (DB::table($table)->where($column, $candidate)->exists());

        return $candidate;
    }
}
