<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Application;
use App\Services\ApplicationService;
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

    public string $correctionSection = 'profile';

    public string $correctionReason = '';

    /** @var array<string, mixed> */
    public array $correctionForm = [];

    public function mount(Application $application): void
    {
        Gate::authorize('view', $application);

        $this->application = $application->load($this->relations());
    }

    public function syncVerification(WorkflowService $workflow): void
    {
        Gate::authorize('verify', $this->application);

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
        Gate::authorize('verify', $this->application);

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
        Gate::authorize('verify', $this->application);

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
            'canVerify' => $user->hasPermission(\App\Enums\Permission::ApplicationsVerify),
            'canViewSensitive' => $user->id === $this->application->user_id
                || $user->hasPermission(\App\Enums\Permission::ApplicationsViewSensitive),
            'canSelect' => $user->hasPermission(\App\Enums\Permission::SelectionManage),
            'canVerifyPayments' => $user->hasPermission(\App\Enums\Permission::PaymentsVerify),
            'canVerifyDocuments' => $user->hasPermission(\App\Enums\Permission::DocumentsVerify),
            'progress' => $this->application->progress(),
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
