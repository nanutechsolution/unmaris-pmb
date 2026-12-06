<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Application;
use App\Models\ReferralCategory;
use App\Services\ApplicationService;
use App\Services\PaymentService;
use App\Services\WorkflowService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Detail Pendaftar', 'section' => 'Data Pendaftar'])]
class Show extends Component
{
    use ThrottlesActions;

    public Application $application;

    public bool $showingCorrection = false;

    public bool $showingVerification = false;

    public string $correctionSection = 'profile';

    public string $correctionReason = '';

    /** @var array<string, mixed> */
    public array $correctionForm = [];

    // Internal referrer form (officer-recorded only).
    public string $referrerName = '';

    public ?int $referralCategoryId = null;

    public string $referrerIdentity = '';

    public string $referrerInternalId = '';

    public string $referrerNotes = '';

    public bool $referrerVerified = false;

    public bool $showClearReferrer = false;

    public string $clearReferrerReason = '';

    // Cash payment form.
    public string $cashPaidAt = '';

    public string $cashNotes = '';

    public bool $showCashCancel = false;

    public string $cashCancelReason = '';

    public function mount(Application $application): void
    {
        Gate::authorize('view', $application);

        $this->application = $application->load($this->relations());
        $this->fillReferrerForm();
        $this->cashPaidAt = now()->format('Y-m-d\TH:i');
    }

    private function fillReferrerForm(): void
    {
        $this->referrerName = (string) ($this->application->referrer_name ?? '');
        $this->referralCategoryId = $this->application->referral_category_id;
        $this->referrerIdentity = (string) ($this->application->referrer_identity ?? '');
        $this->referrerInternalId = (string) ($this->application->referrer_internal_id ?? '');
        $this->referrerNotes = (string) ($this->application->referrer_notes ?? '');
        $this->referrerVerified = $this->application->referrer_verified_at !== null;
    }

    public function saveReferrer(ApplicationService $service): void
    {
        Gate::authorize('verify', $this->application);

        $this->validate([
            'referrerName' => ['required', 'string', 'max:255'],
            'referralCategoryId' => ['required', \Illuminate\Validation\Rule::exists('referral_categories', 'id')->where('is_active', true)],
            'referrerIdentity' => ['nullable', 'string', 'max:100'],
            'referrerInternalId' => ['nullable', 'string', 'max:100'],
            'referrerNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'referrerName.required' => 'Nama pemberi referensi wajib diisi.',
            'referralCategoryId.required' => 'Kategori pemberi referensi wajib dipilih.',
        ]);

        try {
            $service->recordReferrer($this->application, [
                'referrer_name' => $this->referrerName,
                'referral_category_id' => $this->referralCategoryId,
                'referrer_identity' => $this->referrerIdentity,
                'referrer_internal_id' => $this->referrerInternalId,
                'referrer_notes' => $this->referrerNotes,
                'referrer_verified' => $this->referrerVerified,
            ], auth()->user());
            session()->flash('status', 'Pemberi referensi berhasil dicatat.');
        } catch (\RuntimeException $exception) {
            $this->addError('referrer', $exception->getMessage());

            return;
        }

        $this->reloadApplication();
        $this->fillReferrerForm();
    }

    public function clearReferrer(ApplicationService $service): void
    {
        Gate::authorize('verify', $this->application);

        $this->validate([
            'clearReferrerReason' => ['required', 'string', 'max:500'],
        ], [
            'clearReferrerReason.required' => 'Alasan penghapusan referensi wajib diisi.',
        ]);

        try {
            $service->clearReferrer($this->application, auth()->user(), $this->clearReferrerReason);
            session()->flash('status', 'Pemberi referensi dihapus.');
        } catch (\RuntimeException $exception) {
            $this->addError('referrer', $exception->getMessage());

            return;
        }

        $this->showClearReferrer = false;
        $this->clearReferrerReason = '';
        $this->reloadApplication();
        $this->fillReferrerForm();
    }

    public function recordCash(PaymentService $service): void
    {
        $payment = $this->application->payment;
        if (! $payment) {
            $this->addError('cash', 'Tagihan pembayaran belum tersedia untuk pendaftar ini.');

            return;
        }

        try {
            Gate::authorize('verify', $payment);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('cash', 'Anda tidak memiliki penugasan untuk memverifikasi pembayaran ini. Tindakan tidak dijalankan; periksa kembali penugasan Anda.');

            return;
        }

        $this->validate([
            'cashPaidAt' => ['required', 'date'],
            'cashNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'cashPaidAt.required' => 'Waktu pembayaran tunai wajib diisi.',
        ]);

        try {
            $recorded = $service->recordCash($payment, auth()->user(), [
                'paid_at' => $this->cashPaidAt,
                'notes' => $this->cashNotes ?: null,
            ]);
            session()->flash('status', 'Pembayaran tunai tercatat lunas. Kuitansi '.$recorded->receipt_number.' diterbitkan.');
        } catch (\RuntimeException $exception) {
            $this->addError('cash', $exception->getMessage());

            return;
        }

        $this->cashNotes = '';
        $this->reloadApplication();
    }

    public function cancelCash(PaymentService $service): void
    {
        $payment = $this->application->payment;
        if (! $payment) {
            return;
        }

        try {
            Gate::authorize('verify', $payment);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('cash', 'Anda tidak memiliki penugasan untuk memverifikasi pembayaran ini. Tindakan tidak dijalankan; periksa kembali penugasan Anda.');

            return;
        }

        $this->validate([
            'cashCancelReason' => ['required', 'string', 'max:500'],
        ], [
            'cashCancelReason.required' => 'Alasan pembatalan pembayaran tunai wajib diisi.',
        ]);

        try {
            $service->cancelCashPayment($payment, auth()->user(), $this->cashCancelReason);
            session()->flash('status', 'Pembayaran tunai dibatalkan dan tercatat di audit log.');
        } catch (\RuntimeException $exception) {
            $this->addError('cash', $exception->getMessage());

            return;
        }

        $this->showCashCancel = false;
        $this->cashCancelReason = '';
        $this->reloadApplication();
    }

    public function openVerification(): void
    {
        try {
            Gate::authorize('verify', $this->application);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('verification', 'Anda tidak memiliki penugasan untuk memverifikasi pendaftaran ini.');

            return;
        }

        $this->resetErrorBag('verification');
        $this->showingVerification = true;
    }

    public function closeVerification(): void
    {
        $this->showingVerification = false;
    }

    public function confirmVerification(WorkflowService $workflow): void
    {
        if (! $this->showingVerification) {
            return;
        }

        $this->syncVerification($workflow);

        if ($this->application->status === ApplicationStatus::Verified) {
            $this->showingVerification = false;
        }
    }

    public function syncVerification(WorkflowService $workflow): void
    {
        try {
            Gate::authorize('verify', $this->application);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('verification', 'Anda tidak memiliki penugasan untuk memverifikasi pendaftaran ini.');

            return;
        }

        $workflow->syncApplicationStatus($this->application);
        $this->reloadApplication();

        if ($this->application->status === ApplicationStatus::Verified) {
            session()->flash('status', 'Pendaftaran berhasil diverifikasi dan siap masuk tahap seleksi.');
        } else {
            $this->addError('verification', 'Pendaftaran belum dapat diverifikasi. Pastikan seluruh dokumen wajib disetujui dan pembayaran sudah lunas.');
        }
    }

    public function openCorrection(string $section): void
    {
        try {
            Gate::authorize('verify', $this->application);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('verification', 'Anda tidak memiliki penugasan untuk mengoreksi data pendaftaran ini.');

            return;
        }

        if (! in_array($section, ['profile', 'education', 'family'], true)) {
            return;
        }

        $this->correctionSection = $section;
        $this->correctionReason = '';
        // Load from the same accessors the detail page displays
        // ($application->profile/education/family): submitted applications
        // resolve to their frozen snapshot, while drafts (which have no
        // snapshot yet) resolve to the applicant master data shown on the
        // page. Reading the snapshot relations directly left the modal
        // empty for drafts even though the detail page showed data.
        $this->correctionForm = match ($section) {
            'profile' => $this->profileCorrectionForm(),
            'education' => $this->application->education?->only($this->educationFields()) ?? [],
            'family' => $this->application->family?->only($this->familyFields()) ?? [],
        };
        $this->resetErrorBag();
        $this->showingCorrection = true;
    }

    public function closeCorrection(): void
    {
        $this->showingCorrection = false;
        $this->correctionForm = [];
        $this->correctionReason = '';
        $this->resetErrorBag();
    }

    public function saveCorrection(ApplicationService $service): void
    {
        try {
            Gate::authorize('verify', $this->application);
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->addError('correctionReason', 'Anda tidak memiliki penugasan untuk mengoreksi data pendaftaran ini. Tindakan tidak dijalankan; periksa kembali penugasan Anda.');

            return;
        }

        $this->throttleAction('application-correction', 'correctionReason', 10, 300);

        $this->validate([
            'correctionReason' => ['required', 'string', 'max:500'],
            'correctionForm' => ['required', 'array'],
        ], [
            'correctionReason.required' => 'Alasan koreksi wajib diisi.',
            'correctionReason.max' => 'Alasan koreksi maksimal 500 karakter.',
        ]);

        try {
            $service->correctSnapshot(
                $this->application,
                $this->correctionSection,
                $this->correctionForm,
                auth()->user(),
                $this->correctionReason,
            );
        } catch (\RuntimeException $exception) {
            $this->addError('correctionReason', $exception->getMessage());

            return;
        }

        $this->reloadApplication();
        $this->closeCorrection();
        session()->flash('status', 'Koreksi data tersimpan dan tercatat pada audit log.');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.admin.applications.show', [
            // Action visibility mirrors the service gates exactly
            // (permission + task assignment via policies), so buttons are
            // never shown to staff who could only fail with a 403.
            'canVerify' => $user->can('verify', $this->application),
            'canViewSensitive' => $user->id === $this->application->user_id
                || $user->hasPermission(\App\Enums\Permission::ApplicationsViewSensitive),
            'canSelect' => $user->can('manageSelection', $this->application),
            'canVerifyPayments' => $this->application->payment
                ? $user->can('verify', $this->application->payment)
                : false,
            'referralCategories' => ReferralCategory::query()
                ->where(fn ($query) => $query->where('is_active', true)
                    ->orWhere('id', $this->application->referral_category_id))
                ->orderBy('sort_order')->orderBy('name')->get(),
            'canVerifyDocuments' => $user->hasPermission(\App\Enums\Permission::DocumentsVerify),
            'progress' => $this->application->progress(),
            'verificationReadiness' => $this->verificationReadiness(),
            'correctionSectionLabels' => $this->correctionSectionLabels(),
            'profileFields' => $this->profileFields(),
            'educationFields' => $this->educationFields(),
            'familyFields' => $this->familyFields(),
        ]);
    }

    private function reloadApplication(): void
    {
        $this->application = $this->application->fresh()->load($this->relations());
    }

    /**
     * Readiness summary for the verification confirmation modal, derived
     * from the same predicate the workflow service uses to verify.
     *
     * @return array{ready: bool, paymentLabel: string, paymentVerified: bool, docsApproved: int, docsRequired: int, blockingDocs: string}
     */
    private function verificationReadiness(): array
    {
        $required = $this->application->requiredDocumentRequirements();
        $approvedIds = $this->application->documents()
            ->whereIn('document_requirement_id', $required->pluck('id'))
            ->where('status', DocumentStatus::Approved->value)
            ->pluck('document_requirement_id')
            ->unique();

        return [
            'ready' => $this->application->readyForVerification(),
            'paymentLabel' => $this->application->payment?->status?->label() ?? 'Belum ada tagihan',
            'paymentVerified' => $this->application->payment?->status === PaymentStatus::Verified,
            'docsApproved' => $approvedIds->count(),
            'docsRequired' => $required->count(),
            'blockingDocs' => $required->whereNotIn('id', $approvedIds)->pluck('name')->implode(', '),
        ];
    }

    /** @return array<string, string> */
    private function correctionSectionLabels(): array
    {
        return [
            'profile' => 'Data Pribadi',
            'education' => 'Data Pendidikan',
            'family' => 'Data Keluarga',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function profileCorrectionForm(): array
    {
        $form = $this->application->profile?->only($this->profileFields()) ?? [];

        // Nama/email hanya ada pada snapshot; untuk draft (data master
        // pendaftar) tampilkan nilai yang sama seperti header detail.
        $form['full_name'] = $form['full_name'] ?? $this->application->user?->name ?? '';
        $form['email'] = $form['email'] ?? $this->application->user?->email ?? '';

        // Input tanggal membutuhkan string Y-m-d, bukan objek tanggal.
        if (($form['birth_date'] ?? null) instanceof \DateTimeInterface) {
            $form['birth_date'] = $form['birth_date']->format('Y-m-d');
        }

        return $form;
    }

    /** @return array<int, string> */
    private function relations(): array
    {
        return [
            'snapshotProfile',
            'snapshotEducation',
            'snapshotFamily',
            'dataCorrections.actor',
            'admissionPeriod.academicYear',
            'admissionPath',
            'admissionWave',
            'referralCategory',
            'referrerRecorder',
            'referrerVerifier',
            'referralCommission',
            'firstChoice',
            'secondChoice',
            'acceptedProgram',
            'payment.method',
            'payment.verifier',
            'paymentSubmissions.method',
            'paymentSubmissions.verifier',
            'documents.requirement',
            'documents.verifier',
            'documents.activeVersion',
            'documentVersions.requirement',
            'documentVersions.verifier',
            'selection.decider',
            'selection.announcer',
            'selection.acceptedProgram',
            'verifier',
            'statusHistories.actor',
            'statusHistories.documentVersion',
            'statusHistories.paymentSubmission',
            'activityLogs.user',
        ];
    }

    /** @return array<int, string> */
    private function profileFields(): array
    {
        return [
            'full_name', 'email', 'nik', 'nisn', 'birth_place', 'birth_date', 'gender',
            'religion', 'phone', 'address', 'village', 'district', 'regency', 'province', 'postal_code',
        ];
    }

    /** @return array<int, string> */
    private function educationFields(): array
    {
        return ['school_name', 'school_type', 'graduation_year', 'school_address'];
    }

    /** @return array<int, string> */
    private function familyFields(): array
    {
        return [
            'father_name', 'father_nik', 'father_status', 'father_education', 'father_occupation',
            'mother_name', 'mother_nik', 'mother_status', 'mother_education', 'mother_occupation',
            'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_occupation',
        ];
    }
}
