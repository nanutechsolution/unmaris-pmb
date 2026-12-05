<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\ExamType;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationSource;
use App\Enums\SelectionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Application extends Model
{
    protected $fillable = [
        'admission_period_id',
        'admission_wave_id',
        'admission_path_id',
        'study_program_choice_1_id',
        'study_program_choice_2_id',
    ];

    protected $casts = [
        'status' => ApplicationStatus::class,
        // registration_source stays a plain string: the media-source enum
        // changed over time and historical values must remain readable.
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'referrer_recorded_at' => 'datetime',
        'referrer_verified_at' => 'datetime',
    ];

    /**
     * Snapshot relations are loaded with every application so historical
     * displays never fall back to the live account data by accident.
     */
    protected $with = [
        'snapshotProfile',
        'snapshotEducation',
        'snapshotFamily',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function snapshotProfile(): HasOne
    {
        return $this->hasOne(ApplicationProfile::class);
    }

    public function snapshotEducation(): HasOne
    {
        return $this->hasOne(ApplicationEducation::class);
    }

    public function snapshotFamily(): HasOne
    {
        return $this->hasOne(ApplicationFamily::class);
    }

    public function dataCorrections(): HasMany
    {
        return $this->hasMany(ApplicationDataCorrection::class)->latest('id');
    }

    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->latest('version_number');
    }

    public function documentVersions(): HasMany
    {
        return $this->hasMany(ApplicationDocumentVersion::class)->latest('id');
    }

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function admissionWave(): BelongsTo
    {
        return $this->belongsTo(AdmissionWave::class);
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function firstChoice(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_choice_1_id');
    }

    public function secondChoice(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_choice_2_id');
    }

    public function acceptedProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'accepted_study_program_id');
    }

    public function referralCategory(): BelongsTo
    {
        return $this->belongsTo(ReferralCategory::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Referrer::class);
    }

    public function referrerLinkReviews(): HasMany
    {
        return $this->hasMany(ReferrerLinkReview::class)->latest('id');
    }

    public function referralCommission(): HasOne
    {
        return $this->hasOne(ReferralCommission::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function selection(): HasOne
    {
        return $this->hasOne(SelectionResult::class);
    }

    public function examParticipants(): HasMany
    {
        return $this->hasMany(ExamParticipant::class);
    }

    public function activeExamParticipant(ExamType $type): ?ExamParticipant
    {
        return $this->examParticipants()
            ->where('exam_type', $type->value)
            ->active()
            ->latest('id')
            ->first();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->latest('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class);
    }

    public function getProfileAttribute(): ApplicationProfile|ApplicantProfile|null
    {
        if ($this->snapshotProfile) {
            return $this->snapshotProfile;
        }

        // Only drafts read the account master. Submitted applications must
        // always use their snapshot, even if it is incomplete.
        return $this->status === ApplicationStatus::Draft
            ? $this->user?->profile
            : null;
    }

    public function getEducationAttribute(): ApplicationEducation|ApplicantEducation|null
    {
        if ($this->snapshotEducation) {
            return $this->snapshotEducation;
        }

        return $this->status === ApplicationStatus::Draft
            ? $this->user?->education
            : null;
    }

    public function getFamilyAttribute(): ApplicationFamily|ApplicantFamily|null
    {
        if ($this->snapshotFamily) {
            return $this->snapshotFamily;
        }

        return $this->status === ApplicationStatus::Draft
            ? $this->user?->family
            : null;
    }

    public function applicantName(): string
    {
        return $this->profile?->full_name
            ?: $this->user?->name
            ?: 'Pendaftar';
    }

    public function applicantEmail(): ?string
    {
        return $this->profile?->email ?: $this->user?->email;
    }

    public function scopeStatus(Builder $query, ApplicationStatus|string|null $status): Builder
    {
        return $status ? $query->where('status', $status instanceof ApplicationStatus ? $status->value : $status) : $query;
    }

    public function scopeForPeriod(Builder $query, ?int $periodId): Builder
    {
        return $periodId ? $query->where('admission_period_id', $periodId) : $query;
    }

    /**
     * Restrict a query to the applications visible to a staff member. This is
     * used by tables, dashboards, queues and reports so the same rules apply
     * everywhere a list is rendered.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->isSuperAdmin() || $user->hasAllDataScope()) {
            return $query;
        }

        if ($user->id === null) {
            return $query->whereRaw('1 = 0');
        }

        $scopes = $user->dataScopes()->get();

        if ($scopes->contains(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($user, $scopes) {
            $query->whereHas('staffAssignments', function (Builder $assignment) use ($user) {
                $assignment->where('user_id', $user->id)
                    ->whereIn('status', [
                        \App\Enums\AssignmentStatus::Assigned->value,
                        \App\Enums\AssignmentStatus::InProgress->value,
                    ]);
            });

            foreach ($scopes as $scope) {
                match ($scope->scope_type) {
                    UserDataScope::TYPE_PERIOD => $query->orWhere('admission_period_id', $scope->scope_id),
                    UserDataScope::TYPE_WAVE => $query->orWhere('admission_wave_id', $scope->scope_id),
                    UserDataScope::TYPE_STUDY_PROGRAM => $query->orWhere(function (Builder $program) use ($scope) {
                        $program->where('study_program_choice_1_id', $scope->scope_id)
                            ->orWhere('study_program_choice_2_id', $scope->scope_id)
                            ->orWhere('accepted_study_program_id', $scope->scope_id);
                    }),
                    default => null,
                };
            }
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $term = '%'.strtolower($term).'%';

        return $query->where(function (Builder $q) use ($term) {
            $q->whereRaw('LOWER(registration_number) LIKE ?', [$term])
                ->orWhereHas('user', fn (Builder $u) => $u->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
        });
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isDraft(): bool
    {
        return $this->status === ApplicationStatus::Draft;
    }

    /**
     * Whether the applicant has actually chosen and saved a first study
     * program. Drafts are created without a choice, so this distinguishes a
     * saved selection from an untouched draft.
     */
    public function hasSelectedFirstChoice(): bool
    {
        return $this->study_program_choice_1_id !== null;
    }

    public function registrationSourceLabel(): string
    {
        return RegistrationSource::labelFor($this->registration_source);
    }

    /**
     * Whether an officer has recorded a referrer for this registration.
     * Applicants never fill this in themselves.
     */
    public function hasReferrer(): bool
    {
        return filled($this->referrer_name)
            && $this->referral_category_id !== null;
    }

    public function referrerRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_recorded_by');
    }

    public function referrerVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_verified_by');
    }

    /**
     * Whether the configured path/program availability includes the chosen
     * programs. Periods whose availability was never configured fall back
     * to "any active program" so historical records keep working.
     */
    public function choiceIsAvailableOnPath(): bool
    {
        if (! $this->admission_path_id || ! $this->study_program_choice_1_id) {
            return false;
        }

        $configured = AdmissionPathProgram::query()
            ->where('admission_period_id', $this->admission_period_id)
            ->where('admission_path_id', $this->admission_path_id)
            ->exists();

        if (! $configured) {
            $program1 = StudyProgram::query()->whereKey($this->study_program_choice_1_id)->where('is_active', true)->exists();
            $program2 = ! $this->study_program_choice_2_id
                || StudyProgram::query()->whereKey($this->study_program_choice_2_id)->where('is_active', true)->exists();

            return $program1 && $program2;
        }

        $available = fn (?int $programId): bool => $programId === null || AdmissionPathProgram::query()
            ->available()
            ->where('admission_period_id', $this->admission_period_id)
            ->where('admission_path_id', $this->admission_path_id)
            ->where('study_program_id', $programId)
            ->exists();

        return $available($this->study_program_choice_1_id)
            && $available($this->study_program_choice_2_id);
    }

    public function isFinal(): bool
    {
        return $this->status->isFinal();
    }

    public function isSubmitted(): bool
    {
        return $this->status->isSubmitted();
    }

    /** @return Collection<int, DocumentRequirement> */
    public function requiredDocumentRequirements(): Collection
    {
        return DocumentRequirement::query()
            ->active()
            ->where('is_required', true)
            ->where(function (Builder $q) {
                $q->whereNull('admission_period_id')
                    ->orWhere('admission_period_id', $this->admission_period_id);
            })
            ->get();
    }

    /** @return Collection<int, DocumentRequirement> */
    public function allDocumentRequirements(): Collection
    {
        return DocumentRequirement::query()
            ->active()
            ->where(function (Builder $q) {
                $q->whereNull('admission_period_id')
                    ->orWhere('admission_period_id', $this->admission_period_id);
            })
            ->get();
    }

    public function documentFor(DocumentRequirement $requirement): ?ApplicationDocument
    {
        return $this->documents->firstWhere('document_requirement_id', $requirement->id);
    }

    public function uploadedRequiredDocumentsCount(): int
    {
        $ids = $this->requiredDocumentRequirements()->pluck('id');

        return $this->documents()
            ->whereIn('document_requirement_id', $ids)
            ->whereNotNull('file_path')
            ->count();
    }

    public function requiredDocumentsComplete(): bool
    {
        $required = $this->requiredDocumentRequirements();

        if ($required->isEmpty()) {
            return false;
        }

        return $this->uploadedRequiredDocumentsCount() === $required->count();
    }

    public function requiredDocumentsApproved(): bool
    {
        $ids = $this->requiredDocumentRequirements()->pluck('id');

        if ($ids->isEmpty()) {
            return false;
        }

        return $this->documents()
            ->whereIn('document_requirement_id', $ids)
            ->where('status', DocumentStatus::Approved->value)
            ->count() === $ids->count();
    }

    public function hasRejectedDocuments(): bool
    {
        return $this->documents()->where('status', DocumentStatus::Rejected->value)->exists();
    }

    public function paymentVerified(): bool
    {
        return $this->payment?->status === PaymentStatus::Verified;
    }

    public function readyForVerification(): bool
    {
        return $this->paymentVerified() && $this->requiredDocumentsApproved();
    }

    public function profileComplete(): bool
    {
        return $this->profile?->isComplete() ?? false;
    }

    public function educationComplete(): bool
    {
        return $this->education?->isComplete() ?? false;
    }

    public function familyComplete(): bool
    {
        return $this->family?->isComplete() ?? false;
    }

    /**
     * Required documents that have no stored file yet. Draft uploads count
     * as available: a document row with a file_path (status draft) is
     * exactly what submission promotes to a submitted version, so it must
     * not be required to be re-uploaded.
     *
     * @return Collection<int, DocumentRequirement>
     */
    public function missingRequiredDocuments(): Collection
    {
        $uploadedIds = $this->documents()
            ->whereNotNull('file_path')
            ->pluck('document_requirement_id')
            ->all();

        return $this->requiredDocumentRequirements()
            ->whereNotIn('id', $uploadedIds);
    }

    /**
     * Single source of truth for what still prevents submission, as
     * applicant-facing Indonesian reasons. The documents page uses this to
     * enable/disable the submit button and to explain what is missing;
     * ApplicationService::submit() re-validates with the same list, so the
     * frontend and backend can never disagree.
     *
     * @return array<int, string>
     */
    public function submissionBlockers(): array
    {
        $blockers = [];

        $missingProfile = $this->missingFieldLabels($this->profile, [
            'nik' => 'NIK',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'religion' => 'Agama',
            'phone' => 'Nomor HP/WhatsApp',
            'address' => 'Alamat sesuai KTP',
        ]);
        if ($missingProfile !== []) {
            $blockers[] = 'Data pribadi belum lengkap: '.implode(', ', $missingProfile).'.';
        } elseif (! $this->profileComplete()) {
            $blockers[] = 'Data pribadi belum lengkap.';
        }

        $missingEducation = $this->missingFieldLabels($this->education, [
            'school_name' => 'Nama sekolah',
            'graduation_year' => 'Tahun lulus',
        ]);
        if ($missingEducation !== []) {
            $blockers[] = 'Data pendidikan belum lengkap: '.implode(', ', $missingEducation).'.';
        } elseif (! $this->educationComplete()) {
            $blockers[] = 'Data pendidikan belum lengkap.';
        }

        $missingFamily = $this->missingFieldLabels($this->family, [
            'father_name' => 'Nama ayah',
            'mother_name' => 'Nama ibu',
        ]);
        if ($missingFamily !== []) {
            $blockers[] = 'Data keluarga belum lengkap: '.implode(', ', $missingFamily).'.';
        } elseif (! $this->familyComplete()) {
            $blockers[] = 'Data keluarga belum lengkap.';
        }

        // A submitted application must reflect choices the applicant
        // actually made and saved — never a default. Drafts may carry
        // nulls (see ApplicationService::startDraftFor()), but submission
        // may not.
        if (! $this->admission_path_id) {
            $blockers[] = 'Jalur penerimaan belum dipilih.';
        }
        if (! $this->study_program_choice_1_id) {
            $blockers[] = 'Pilihan program studi pertama belum dipilih.';
        } elseif ($this->study_program_choice_2_id
            && (int) $this->study_program_choice_2_id === (int) $this->study_program_choice_1_id) {
            $blockers[] = 'Pilihan program studi kedua harus berbeda dari pilihan pertama.';
        }

        if ($this->admission_path_id && $this->study_program_choice_1_id && ! $this->choiceIsAvailableOnPath()) {
            $blockers[] = 'Pilihan program studi tidak tersedia pada jalur yang dipilih.';
        }

        // Registration payment must be verified by an officer before the
        // application can be submitted (invoice is created at stage 2).
        if (! $this->payment) {
            $blockers[] = 'Tagihan pendaftaran belum dibuat.';
        } elseif ($this->payment->status !== PaymentStatus::Verified) {
            $blockers[] = 'Pembayaran pendaftaran belum terverifikasi.';
        }

        $missingDocuments = $this->missingRequiredDocuments();
        if ($missingDocuments->isNotEmpty()) {
            $blockers[] = 'Dokumen wajib belum diunggah: '.$missingDocuments->pluck('name')->implode(', ').'.';
        }

        $rejectedNames = $this->documents()
            ->whereIn('document_requirement_id', $this->requiredDocumentRequirements()->pluck('id'))
            ->where('status', DocumentStatus::Rejected->value)
            ->with('requirement')
            ->get()
            ->pluck('requirement.name')
            ->filter()
            ->implode(', ');
        if ($rejectedNames !== '') {
            $blockers[] = 'Dokumen berikut masih perlu diperbaiki: '.$rejectedNames.'.';
        }

        return $blockers;
    }

    public function isReadyForSubmission(): bool
    {
        return $this->isEditable() && $this->submissionBlockers() === [];
    }

    /**
     * Labels of the given fields that are blank on the model, in map order.
     *
     * @param  array<string, string>  $fields  field => label
     * @return array<int, string>
     */
    private function missingFieldLabels(mixed $model, array $fields): array
    {
        $missing = [];

        foreach ($fields as $field => $label) {
            if (blank($model->{$field} ?? null)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Human readable progress for dashboards.
     *
     * @return array<int, array{key: string, label: string, state: string, hint: string}>
     */
    public function progress(): array
    {
        $profile = $this->profileComplete();
        $education = $this->educationComplete();
        $family = $this->familyComplete();
        $docs = $this->requiredDocumentsComplete();
        $payment = $this->payment?->status ?? PaymentStatus::Unpaid;
        $selection = $this->selection?->status ?? SelectionStatus::Pending;

        return [
            ['key' => 'account', 'label' => 'Akun & email', 'state' => 'done', 'hint' => 'Akun terverifikasi'],
            ['key' => 'registration', 'label' => 'Jalur & program studi', 'state' => $this->admission_path_id && $this->study_program_choice_1_id ? 'done' : 'action', 'hint' => $this->admission_path_id && $this->study_program_choice_1_id ? ($this->admissionPath?->name ?? '-').' · '.($this->firstChoice?->name ?? '-') : 'Mulai pendaftaran untuk memilih jalur'],
            ['key' => 'profile', 'label' => 'Data pribadi', 'state' => $profile ? 'done' : 'action', 'hint' => $profile ? 'Lengkap' : 'Lengkapi identitas dan alamat'],
            ['key' => 'education', 'label' => 'Pendidikan', 'state' => $education ? 'done' : 'action', 'hint' => $education ? 'Lengkap' : 'Isi asal sekolah'],
            ['key' => 'family', 'label' => 'Orang tua/wali', 'state' => $family ? 'done' : 'action', 'hint' => $family ? 'Lengkap' : 'Isi data orang tua'],
            ['key' => 'documents', 'label' => 'Dokumen', 'state' => $docs ? 'done' : ($this->status === ApplicationStatus::NeedsRevision ? 'action' : 'pending'), 'hint' => $docs ? 'Semua dokumen terunggah' : 'Unggah dokumen wajib'],
            ['key' => 'payment', 'label' => 'Pembayaran', 'state' => match ($payment) {
                PaymentStatus::Verified => 'done',
                PaymentStatus::Pending => 'pending',
                PaymentStatus::Rejected => 'action',
                default => $this->hasSelectedFirstChoice() ? 'action' : 'pending',
            }, 'hint' => match ($payment) {
                PaymentStatus::Verified => 'Terverifikasi',
                PaymentStatus::Pending => 'Menunggu verifikasi',
                PaymentStatus::Rejected => 'Perbaiki bukti pembayaran',
                default => 'Belum dibayar',
            }],
            ['key' => 'review', 'label' => 'Verifikasi', 'state' => $this->status === ApplicationStatus::Verified ? 'done' : ($this->status === ApplicationStatus::NeedsRevision ? 'action' : 'pending'), 'hint' => $this->status->label()],
            ['key' => 'selection', 'label' => 'Seleksi & hasil', 'state' => $selection === SelectionStatus::Pending ? 'pending' : 'done', 'hint' => $selection->label()],
        ];
    }

    public function nextAction(): array
    {
        if ($this->status === ApplicationStatus::Withdrawn) {
            return ['label' => 'Pendaftaran dibatalkan', 'route' => 'camaba.dashboard'];
        }
        if ($this->status === ApplicationStatus::Rejected) {
            return ['label' => 'Lihat hasil seleksi', 'route' => 'camaba.hasil'];
        }
        if ($this->status === ApplicationStatus::Accepted) {
            return ['label' => 'Lihat hasil seleksi', 'route' => 'camaba.hasil'];
        }
        if ($this->status === ApplicationStatus::Draft) {
            if (! $this->admission_path_id || ! $this->study_program_choice_1_id) {
                return ['label' => 'Mulai pendaftaran: pilih jalur dan program studi', 'route' => 'camaba.mulai'];
            }
            if ($this->payment?->status !== PaymentStatus::Verified) {
                return ['label' => 'Selesaikan pembayaran pendaftaran', 'route' => 'camaba.pembayaran'];
            }
            if (! $this->profileComplete() || ! $this->educationComplete() || ! $this->familyComplete()) {
                return ['label' => 'Lengkapi formulir pendaftaran', 'route' => 'camaba.formulir'];
            }

            return ['label' => 'Unggah dokumen dan ajukan pendaftaran', 'route' => 'camaba.dokumen'];
        }
        if ($this->status === ApplicationStatus::NeedsRevision) {
            return ['label' => 'Perbaiki data/dokumen yang ditolak', 'route' => 'camaba.formulir'];
        }
        if ($this->payment === null || $this->payment->status === PaymentStatus::Unpaid) {
            return ['label' => 'Lakukan pembayaran pendaftaran', 'route' => 'camaba.pembayaran'];
        }
        if ($this->payment->status === PaymentStatus::Rejected) {
            return ['label' => 'Unggah ulang bukti pembayaran', 'route' => 'camaba.pembayaran'];
        }
        if ($this->payment->status === PaymentStatus::Pending) {
            return ['label' => 'Menunggu verifikasi pembayaran', 'route' => 'camaba.pembayaran'];
        }
        if (! $this->requiredDocumentsComplete()) {
            return ['label' => 'Unggah dokumen wajib', 'route' => 'camaba.dokumen'];
        }
        if ($this->hasRejectedDocuments()) {
            return ['label' => 'Perbaiki dokumen yang ditolak', 'route' => 'camaba.dokumen'];
        }
        if ($this->selection?->announced_at) {
            return ['label' => 'Lihat pengumuman hasil seleksi', 'route' => 'camaba.hasil'];
        }

        return ['label' => 'Menunggu proses verifikasi panitia', 'route' => 'camaba.dashboard'];
    }
}
