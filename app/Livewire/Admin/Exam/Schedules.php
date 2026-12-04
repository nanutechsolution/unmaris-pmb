<?php

namespace App\Livewire\Admin\Exam;

use App\Enums\ExamScheduleStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamType;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Services\ExamScheduleService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.admin', ['title' => 'Jadwal Ujian', 'section' => 'Jadwal Ujian'])]
class Schedules extends Component
{
    public ?int $periodId = null;

    public string $filterType = '';

    public string $filterStatus = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?int $selectedScheduleId = null;

    /** @var array<string, mixed> */
    public array $sessionForm = [];

    public ?int $sessionEditingId = null;

    public string $reason = '';

    public function mount(): void
    {
        Gate::authorize('exam.schedules.manage');

        $this->periodId = AdmissionPeriod::current()?->id
            ?? AdmissionPeriod::query()->orderByDesc('registration_start')->value('id');

        $this->resetScheduleForm();
        $this->resetSessionForm();
    }

    public function create(): void
    {
        Gate::authorize('exam.schedules.manage');
        $this->resetScheduleForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('exam.schedules.manage');

        $schedule = ExamSchedule::findOrFail($id);
        $this->editingId = $schedule->id;
        $this->form = [
            'admission_period_id' => $schedule->admission_period_id,
            'admission_wave_id' => $schedule->admission_wave_id,
            'admission_path_id' => $schedule->admission_path_id,
            'exam_type' => $schedule->exam_type->value,
            'title' => $schedule->title,
            'exam_date' => $schedule->exam_date?->format('Y-m-d'),
            'instructions' => $schedule->instructions,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        $validated = $this->validate([
            'form.admission_period_id' => ['required', 'exists:admission_periods,id'],
            'form.admission_wave_id' => ['nullable', 'exists:admission_waves,id'],
            'form.admission_path_id' => ['nullable', 'exists:admission_paths,id'],
            'form.exam_type' => ['required', 'in:'.implode(',', array_keys(ExamType::options()))],
            'form.title' => ['required', 'string', 'max:255'],
            'form.exam_date' => ['required', 'date'],
            'form.instructions' => ['nullable', 'string', 'max:2000'],
        ], [
            'form.exam_type.required' => 'Pilih jenis ujian.',
            'form.title.required' => 'Judul jadwal wajib diisi.',
            'form.exam_date.required' => 'Tanggal ujian wajib diisi.',
        ]);

        $data = [
            'admission_period_id' => (int) $validated['form']['admission_period_id'],
            'admission_wave_id' => $validated['form']['admission_wave_id'] ?: null,
            'admission_path_id' => $validated['form']['admission_path_id'] ?: null,
            'exam_type' => $validated['form']['exam_type'],
            'title' => $validated['form']['title'],
            'exam_date' => $validated['form']['exam_date'],
            'instructions' => $validated['form']['instructions'] ?: null,
        ];

        try {
            if ($this->editingId) {
                $schedule = ExamSchedule::findOrFail($this->editingId);
                $service->update($schedule, $data, auth()->user(), $this->reason ?: null);
                session()->flash('status', 'Jadwal ujian berhasil diperbarui.');
            } else {
                $schedule = $service->create($data, auth()->user());
                $this->selectedScheduleId = $schedule->id;
                session()->flash('status', 'Jadwal ujian berhasil dibuat sebagai draf.');
            }
        } catch (RuntimeException $exception) {
            $this->addError('schedule', $exception->getMessage());

            return;
        }

        $this->periodId = $data['admission_period_id'];
        $this->closeForm();
    }

    public function publish(int $id, ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        try {
            $service->publish(ExamSchedule::findOrFail($id), auth()->user());
            session()->flash('status', 'Jadwal ujian berhasil dipublikasikan.');
        } catch (RuntimeException $exception) {
            $this->addError('schedule', $exception->getMessage());
        }
    }

    public function cancelSchedule(int $id, ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        if (trim($this->reason) === '') {
            $this->addError('reason', 'Alasan pembatalan wajib diisi.');

            return;
        }

        try {
            $service->cancel(ExamSchedule::findOrFail($id), auth()->user(), $this->reason);
            $this->reason = '';
            session()->flash('status', 'Jadwal ujian dibatalkan dan peserta telah diberi notifikasi.');
        } catch (RuntimeException $exception) {
            $this->addError('schedule', $exception->getMessage());
        }
    }

    public function deleteSchedule(int $id, ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        try {
            $service->delete(ExamSchedule::findOrFail($id), auth()->user());
            session()->flash('status', 'Draf jadwal ujian dihapus.');
        } catch (RuntimeException $exception) {
            $this->addError('schedule', $exception->getMessage());
        }
    }

    public function selectSchedule(int $id): void
    {
        $this->selectedScheduleId = $id;
        $this->resetSessionForm();
        $this->resetErrorBag();
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function editSession(int $id): void
    {
        Gate::authorize('exam.schedules.manage');

        $session = ExamSession::findOrFail($id);
        $this->selectedScheduleId = $session->exam_schedule_id;
        $this->sessionEditingId = $session->id;
        $this->sessionForm = [
            'name' => $session->name,
            'start_time' => substr((string) $session->start_time, 0, 5),
            'end_time' => substr((string) $session->end_time, 0, 5),
            'location' => $session->location,
            'building' => $session->building,
            'room' => $session->room,
            'capacity' => $session->capacity,
            'sort_order' => $session->sort_order,
        ];
        $this->resetErrorBag();
    }

    public function saveSession(ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        if (! $this->selectedScheduleId) {
            $this->addError('session', 'Pilih jadwal ujian terlebih dahulu.');

            return;
        }

        $validated = $this->validate([
            'sessionForm.name' => ['required', 'string', 'max:100'],
            'sessionForm.start_time' => ['required', 'date_format:H:i'],
            'sessionForm.end_time' => ['required', 'date_format:H:i', 'after:sessionForm.start_time'],
            'sessionForm.location' => ['required', 'string', 'max:255'],
            'sessionForm.building' => ['nullable', 'string', 'max:100'],
            'sessionForm.room' => ['nullable', 'string', 'max:100'],
            'sessionForm.capacity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sessionForm.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'sessionForm.end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'sessionForm.name.required' => 'Nama sesi wajib diisi.',
        ]);

        $data = $this->sessionForm;
        unset($data['capacity']);
        $data['capacity'] = $validated['sessionForm']['capacity'] !== null && $validated['sessionForm']['capacity'] !== ''
            ? (int) $validated['sessionForm']['capacity']
            : null;
        $data['sort_order'] = (int) ($validated['sessionForm']['sort_order'] ?? 0);

        try {
            $schedule = ExamSchedule::findOrFail($this->selectedScheduleId);

            if ($this->sessionEditingId) {
                $service->updateSession(
                    ExamSession::findOrFail($this->sessionEditingId),
                    $data,
                    auth()->user(),
                    $this->reason ?: null,
                );
                session()->flash('status', 'Sesi ujian berhasil diperbarui.');
            } else {
                $service->createSession($schedule, $data, auth()->user());
                session()->flash('status', 'Sesi ujian berhasil ditambahkan.');
            }
        } catch (RuntimeException $exception) {
            $this->addError('session', $exception->getMessage());

            return;
        }

        $this->resetSessionForm();
    }

    public function cancelSession(int $id, ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        if (trim($this->reason) === '') {
            $this->addError('reason', 'Alasan pembatalan wajib diisi.');

            return;
        }

        try {
            $service->cancelSession(ExamSession::findOrFail($id), auth()->user(), $this->reason);
            $this->reason = '';
            session()->flash('status', 'Sesi ujian dibatalkan.');
        } catch (RuntimeException $exception) {
            $this->addError('session', $exception->getMessage());
        }
    }

    public function deleteSession(int $id, ExamScheduleService $service): void
    {
        Gate::authorize('exam.schedules.manage');

        try {
            $service->deleteSession(ExamSession::findOrFail($id), auth()->user());
            session()->flash('status', 'Sesi ujian dihapus.');
        } catch (RuntimeException $exception) {
            $this->addError('session', $exception->getMessage());
        }
    }

    private function resetScheduleForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'admission_period_id' => $this->periodId,
            'admission_wave_id' => '',
            'admission_path_id' => '',
            'exam_type' => ExamType::Written->value,
            'title' => '',
            'exam_date' => '',
            'instructions' => '',
        ];
        $this->resetErrorBag();
    }

    private function resetSessionForm(): void
    {
        $this->sessionEditingId = null;
        $this->sessionForm = [
            'name' => '',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'location' => '',
            'building' => '',
            'room' => '',
            'capacity' => null,
            'sort_order' => 0,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        $schedules = ExamSchedule::query()
            ->with(['admissionWave', 'admissionPath'])
            ->withCount('sessions')
            ->when($this->periodId, fn ($query) => $query->where('admission_period_id', $this->periodId))
            ->when($this->filterType !== '', fn ($query) => $query->where('exam_type', $this->filterType))
            ->when($this->filterStatus !== '', fn ($query) => $query->where('status', $this->filterStatus))
            ->orderByDesc('exam_date')
            ->orderBy('id')
            ->get();

        $selectedSchedule = $this->selectedScheduleId
            ? ExamSchedule::query()
                ->with([
                    'admissionWave',
                    'admissionPath',
                    'sessions' => fn ($query) => $query->withCount('activeParticipants'),
                ])
                ->find($this->selectedScheduleId)
            : null;

        $formWaves = AdmissionWave::query()
            ->when($this->form['admission_period_id'] ?? null, fn ($query, $period) => $query->where('admission_period_id', $period))
            ->orderBy('sort_order')
            ->get();

        return view('livewire.admin.exam.schedules', [
            'schedules' => $schedules,
            'selectedSchedule' => $selectedSchedule,
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'paths' => AdmissionPath::query()->orderBy('name')->get(),
            'formWaves' => $formWaves,
            'types' => ExamType::options(),
            'statuses' => ExamScheduleStatus::options(),
            'sessionStatuses' => ExamSessionStatus::options(),
        ]);
    }
}
