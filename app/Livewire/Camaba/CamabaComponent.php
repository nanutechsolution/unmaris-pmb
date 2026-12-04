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

    public function mount(): void
    {
        try {
            $this->application = app(ApplicationService::class)
                ->draftFor(auth()->user());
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

