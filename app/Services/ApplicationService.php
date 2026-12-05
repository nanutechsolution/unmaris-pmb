<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\StatusStage;
use App\Models\AdmissionFee;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ApplicationDataCorrection;
use App\Models\ApplicationEducation;
use App\Models\ApplicationFamily;
use App\Models\ApplicationProfile;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ApplicationService
{
    public function __construct(
        private readonly WorkflowService $workflow,
        private readonly SettingService $settings,
        private readonly DocumentService $documents,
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

            $application->user->forceFill(['nomor_hp' => $profile->phone])->save();
        });
    }

    public function saveEducation(Application $application, array $data): void
    {
        $this->guardEditable($application);

        $application->user->education()->updateOrCreate(
            ['user_id' => $application->user_id],
            [
                'school_name' => $data['school_name'],
                'school_type' => $data['school_type'],
                'graduation_year' => $data['graduation_year'],
                'school_address' => $data['school_address'] ?? null,
            ],
        );
    }

    public function saveFamily(Application $application, array $data): void
    {
        $this->guardEditable($application);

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
    }

    public function saveChoices(Application $application, array $data): void
    {
        $this->guardEditable($application);

        $application->update([
            'admission_path_id' => $data['admission_path_id'],
            'admission_wave_id' => $data['admission_wave_id'] ?? null,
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

            $errors = [];
            if (! $application->profileComplete()) {
                $errors[] = 'Data pribadi belum lengkap.';
            }
            if (! $application->educationComplete()) {
                $errors[] = 'Data pendidikan belum lengkap.';
            }
            if (! $application->familyComplete()) {
                $errors[] = 'Data orang tua/wali belum lengkap.';
            }
            // A submitted application must reflect choices the applicant
            // actually made and saved — never a default. Drafts may carry
            // nulls (see startDraftFor()), but submission may not.
            if (! $application->admission_path_id) {
                $errors[] = 'Jalur penerimaan belum dipilih.';
            }
            if (! $application->study_program_choice_1_id) {
                $errors[] = 'Pilihan program studi pertama belum dipilih.';
            }
            if ($application->study_program_choice_2_id
                && (int) $application->study_program_choice_2_id === (int) $application->study_program_choice_1_id) {
                $errors[] = 'Pilihan program studi kedua harus berbeda dari pilihan pertama.';
            }
            if (! $application->requiredDocumentsComplete()) {
                $errors[] = 'Seluruh dokumen wajib belum diunggah.';
            }

            $requiredIds = $application->requiredDocumentRequirements()->pluck('id');
            $rejected = $application->documents()
                ->whereIn('document_requirement_id', $requiredIds)
                ->where('status', DocumentStatus::Rejected->value)
                ->with('requirement')
                ->get();

            if ($rejected->isNotEmpty()) {
                $names = $rejected->pluck('requirement.name')->filter()->implode(', ');
                $errors[] = 'Dokumen berikut masih perlu diperbaiki: '.$names.'.';
            }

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
            $this->workflow->notify($application, 'Pendaftaran Diterima', 'Pendaftaran Anda telah kami terima. Silakan selesaikan pembayaran dan tunggu verifikasi.', route('camaba.dashboard'));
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
            'payment_method_id' => PaymentMethod::active()->first()?->id,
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
