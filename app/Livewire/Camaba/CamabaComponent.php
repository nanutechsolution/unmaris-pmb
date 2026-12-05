<?php

namespace App\Livewire\Camaba;

use App\Models\Application;
use App\Services\ApplicationService;
use Livewire\Component;
use RuntimeException;

abstract class CamabaComponent extends Component
{
    public ?Application $application = null;

    public ?string $setupError = null;

    /**
     * Default portal behaviour is read-only: opening the dashboard (or any
     * other portal page) must never create an application. A freshly
     * registered account simply has no application yet (`null`), which the
     * views render as "akun dibuat, pendaftaran belum dimulai".
     */
    public function mount(): void
    {
        $this->resolveApplication(createDraft: false);
    }

    /**
     * Explicit form entry point used by the wizard: starting the form is
     * the moment a draft application may be created (without any default
     * path, wave, or study program choices).
     */
    protected function mountWithDraft(): void
    {
        $this->resolveApplication(createDraft: true);
    }

    private function resolveApplication(bool $createDraft): void
    {
        try {
            $service = app(ApplicationService::class);
            $user = auth()->user();

            $this->application = $createDraft
                ? $service->startDraftFor($user)
                : $service->currentFor($user);

            if ($this->application === null && $service->openPeriod() === null) {
                // No application and nothing open to start one in: surface
                // the same closed-registration message the wizard throws.
                $this->setupError = 'Pendaftaran sedang ditutup. Silakan cek jadwal penerimaan berikutnya.';
            }
        } catch (RuntimeException $exception) {
            $this->setupError = $exception->getMessage();
        }
    }

    protected function refreshApplication(): void
    {
        if ($this->application) {
            $this->application = $this->application->fresh([
                'user.profile',
                'user.education',
                'user.family',
                'payment.method',
                'payment.verifier',
                'payment.submissions.method',
                'payment.submissions.verifier',
                'documents.requirement',
                'documents.verifier',
                'documents.activeVersion',
                'documentVersions.requirement',
                'selection.application',
                'admissionPeriod.academicYear',
                'admissionPath',
                'admissionWave',
                'firstChoice',
                'secondChoice',
                'acceptedProgram',
                'statusHistories.actor',
            ]);
        }
    }
}

