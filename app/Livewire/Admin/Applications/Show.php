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
        $this->correctionForm = match ($section) {
            'profile' => $this->application->snapshotProfile?->only($this->profileFields()) ?? [],
            'education' => $this->application->snapshotEducation?->only($this->educationFields()) ?? [],
            'family' => $this->application->snapshotFamily?->only($this->familyFields()) ?? [],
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
            'profileFields' => $this->profileFields(),
            'educationFields' => $this->educationFields(),
            'familyFields' => $this->familyFields(),
        ]);
    }

    private function reloadApplication(): void
    {
        $this->application = $this->application->fresh()->load($this->relations());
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
