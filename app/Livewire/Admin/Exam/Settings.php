<?php

namespace App\Livewire\Admin\Exam;

use App\Enums\SelectionFlow;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionSelectionSetting;
use App\Services\SelectionFlowService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Alur Seleksi Ujian', 'section' => 'Jadwal Ujian'])]
class Settings extends Component
{
    public ?int $periodId = null;

    public string $pathId = '';

    public string $selection_flow = SelectionFlow::WrittenThenInterview->value;

    public bool $written_pass_enabled = false;

    public string $written_pass_score = '';

    public string $written_weight = '';

    public string $interview_weight = '';

    public bool $hasOverride = false;

    public function mount(): void
    {
        Gate::authorize('exam.schedules.manage');

        $this->periodId = AdmissionPeriod::current()?->id
            ?? AdmissionPeriod::query()->orderByDesc('registration_start')->value('id');

        $this->loadSetting();
    }

    public function updatedPeriodId(): void
    {
        $this->pathId = '';
        $this->loadSetting();
    }

    public function updatedPathId(): void
    {
        $this->loadSetting();
    }

    public function save(SelectionFlowService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $validated = $this->validate([
            'periodId' => ['required', 'exists:admission_periods,id'],
            'pathId' => ['nullable', 'exists:admission_paths,id'],
            'selection_flow' => ['required', 'in:'.implode(',', array_keys(SelectionFlow::options()))],
            'written_pass_enabled' => ['boolean'],
            'written_pass_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'written_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interview_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'selection_flow.required' => 'Pilih alur seleksi.',
            'selection_flow.in' => 'Alur seleksi tidak valid.',
            'written_pass_score.numeric' => 'Nilai minimum harus berupa angka.',
        ]);

        $period = AdmissionPeriod::findOrFail($validated['periodId']);
        $path = $validated['pathId'] ? AdmissionPath::findOrFail($validated['pathId']) : null;

        try {
            $service->updateSetting($period, $path, [
                'selection_flow' => $validated['selection_flow'],
                'written_pass_enabled' => (bool) $validated['written_pass_enabled'],
                'written_pass_score' => $validated['written_pass_score'] ?: null,
                'written_weight' => $validated['written_weight'] ?: null,
                'interview_weight' => $validated['interview_weight'] ?: null,
            ], auth()->user());
        } catch (RuntimeException $exception) {
            $this->addError('settings', $exception->getMessage());

            return;
        }

        $this->loadSetting();
        session()->flash('status', $path
            ? 'Override alur seleksi jalur '.$path->name.' berhasil disimpan.'
            : 'Alur seleksi default periode berhasil disimpan.');
    }

    public function removeOverride(SelectionFlowService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $period = AdmissionPeriod::find($this->periodId);
        $path = AdmissionPath::find($this->pathId);

        if (! $period || ! $path) {
            $this->addError('settings', 'Pilih periode dan jalur terlebih dahulu.');

            return;
        }

        $service->deleteOverride($period, $path, auth()->user());
        $this->loadSetting();
        session()->flash('status', 'Override jalur dihapus. Jalur ini kembali mengikuti alur default periode.');
    }

    private function loadSetting(): void
    {
        $this->hasOverride = false;
        $this->resetErrorBag();

        if (! $this->periodId) {
            return;
        }

        $period = AdmissionPeriod::find($this->periodId);

        if (! $period) {
            return;
        }

        $setting = AdmissionSelectionSetting::query()
            ->where('admission_period_id', $period->id)
            ->where('admission_path_id', $this->pathId !== '' ? (int) $this->pathId : null)
            ->first();

        if ($setting) {
            $this->hasOverride = $setting->admission_path_id !== null;
        } else {
            $setting = app(SelectionFlowService::class)->defaultSetting($period);
        }

        $this->selection_flow = $setting->selection_flow?->value ?? SelectionFlow::WrittenThenInterview->value;
        $this->written_pass_enabled = (bool) $setting->written_pass_enabled;
        $this->written_pass_score = $setting->written_pass_score !== null ? (string) $setting->written_pass_score : '';
        $this->written_weight = $setting->written_weight !== null ? (string) $setting->written_weight : '';
        $this->interview_weight = $setting->interview_weight !== null ? (string) $setting->interview_weight : '';
    }

    public function render()
    {
        $periods = AdmissionPeriod::query()->orderByDesc('registration_start')->get();
        $paths = AdmissionPath::query()->orderBy('sort_order')->orderBy('name')->get();

        $overrides = $this->periodId
            ? AdmissionSelectionSetting::query()
                ->with('admissionPath')
                ->where('admission_period_id', $this->periodId)
                ->whereNotNull('admission_path_id')
                ->get()
            : collect();

        return view('livewire.admin.exam.settings', [
            'periods' => $periods,
            'paths' => $paths,
            'overrides' => $overrides,
            'flows' => SelectionFlow::options(),
        ]);
    }
}
