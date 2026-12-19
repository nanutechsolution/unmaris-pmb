<?php

namespace App\Livewire\Camaba;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationSource;
use App\Models\AdmissionWave;
use App\Services\ApplicationService;
use App\Support\ApplicationRules;
use Livewire\Attributes\Layout;
use RuntimeException;

/**
 * Stage 2 of the new PMB flow: confirm the current period, admission path,
 * study-program choices, registration fee, and referral source/referrer.
 * Confirming creates the draft (if needed) and its registration invoice,
 * then continues to payment. Official availability/fee rules are enforced
 * again in ApplicationService::startApplication().
 */
#[Layout('layouts.camaba')]
class Start extends CamabaComponent
{
    public ?int $admission_path_id = null;

    public ?int $admission_wave_id = null;

    public ?int $study_program_choice_1_id = null;

    public ?int $study_program_choice_2_id = null;

    public string $registration_source = '';

    public string $registration_source_notes = '';

    public function mount(): void
    {
        // Opening this page is the explicit act of starting the form.
        $this->mountWithDraft();

        if (! $this->application) {
            return;
        }

        $this->admission_path_id = $this->application->admission_path_id;
        $storedWaveId = $this->application->admission_wave_id;
        $this->admission_wave_id = $storedWaveId && AdmissionWave::query()
            ->where('admission_period_id', $this->application->admission_period_id)
            ->open()
            ->whereKey($storedWaveId)
            ->exists()
            ? (int) $storedWaveId
            : null;
        $this->study_program_choice_1_id = $this->application->study_program_choice_1_id;
        $this->study_program_choice_2_id = $this->application->study_program_choice_2_id;
        // Historical source values from the previous flow are kept in the
        // database but are not selectable anymore; the applicant picks a
        // current media source when re-confirming this stage.
        $storedSource = (string) ($this->application->registration_source ?? '');
        $this->registration_source = RegistrationSource::tryFrom($storedSource)?->value ?? '';
        $this->registration_source_notes = (string) ($this->application->registration_source_notes ?? '');
    }

    public function updatedAdmissionPathId($value): void
    {
        if (! $value || ! $this->application) {
            return;
        }

        $availableIds = app(ApplicationService::class)
            ->programsAvailableFor($this->application->admission_period_id, (int) $value)
            ->pluck('id')
            ->all();

        if ($this->study_program_choice_1_id && ! in_array($this->study_program_choice_1_id, $availableIds, true)) {
            $this->study_program_choice_1_id = null;
        }
        if ($this->study_program_choice_2_id && ! in_array($this->study_program_choice_2_id, $availableIds, true)) {
            $this->study_program_choice_2_id = null;
        }
    }

    public function updatedRegistrationSource($value): void
    {
        if ($value !== RegistrationSource::Lainnya->value) {
            $this->registration_source_notes = '';
        }
    }

    public function confirm(ApplicationService $service): void
    {
        if (! $this->application || ! $this->application->isEditable()) {
            $this->addError('form', 'Pendaftaran sudah diajukan dan tidak dapat diubah.');

            return;
        }

        $validated = $this->validate(
            ApplicationRules::start((int) $this->application->admission_period_id, $this->registration_source),
            ApplicationRules::messages(),
            ApplicationRules::attributes(),
        );

        try {
            $service->startApplication(auth()->user(), $validated);
        } catch (RuntimeException $exception) {
            $this->addError('form', $exception->getMessage());

            return;
        }

        $this->redirect(route('camaba.pembayaran', absolute: false), navigate: true);
    }

    public function render()
    {
        $service = app(ApplicationService::class);
        $periodId = $this->application?->admission_period_id ?? $service->openPeriod()?->id;
        $payment = $this->application?->payment;
        $paymentLocked = $payment && in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Verified], true);

        return view('livewire.camaba.start', [
            'period' => $this->application?->admissionPeriod ?? $service->openPeriod(),
            'paths' => $periodId ? $service->pathsAvailableFor($periodId) : collect(),
            'waves' => $periodId ? AdmissionWave::query()->where('admission_period_id', $periodId)->open()->orderBy('sort_order')->orderBy('id')->get() : collect(),
            'programs' => $periodId && $this->admission_path_id
                ? $service->programsAvailableFor($periodId, $this->admission_path_id)
                : collect(),
            'fee' => $periodId && $this->admission_path_id
                ? $service->feeFor($periodId, $this->admission_path_id)
                : null,
            'sources' => RegistrationSource::options(),
            'isReadOnly' => $this->application !== null && ! $this->application->isEditable(),
            'paymentLocked' => (bool) $paymentLocked,
        ]);
    }
}
