<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\PaymentMethod;
use App\Models\StudyProgram;
use App\Services\PmbReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Laporan PMB', 'section' => 'Laporan'])]
class PmbReport extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public string $tab = 'eksekutif';

    public string $periodId = '';

    public string $waveId = '';

    public string $programId = '';

    public string $pathId = '';

    public string $status = '';

    public string $paymentStatus = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $paymentType = '';

    public string $methodId = '';

    public string $paidFrom = '';

    public string $paidTo = '';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(Gate::any([
            'applications.viewAny',
            'payments.view',
            'selection.view',
            'documents.view',
        ]), 403, 'Anda tidak memiliki izin untuk membuka laporan PMB.');
    }

    public function updated($property): void
    {
        if (in_array($property, ['tab', 'periodId', 'waveId', 'programId', 'pathId', 'status', 'paymentStatus', 'dateFrom', 'dateTo', 'paymentType', 'methodId', 'paidFrom', 'paidTo', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset([
            'periodId', 'waveId', 'programId', 'pathId', 'status', 'paymentStatus',
            'dateFrom', 'dateTo', 'paymentType', 'methodId', 'paidFrom', 'paidTo', 'search',
        ]);
        $this->resetPage();
    }

    private function filters(): array
    {
        return [
            'period_id' => $this->periodId !== '' ? (int) $this->periodId : null,
            'wave_id' => $this->waveId !== '' ? (int) $this->waveId : null,
            'program_id' => $this->programId !== '' ? (int) $this->programId : null,
            'path_id' => $this->pathId !== '' ? (int) $this->pathId : null,
            'status' => $this->status !== '' ? $this->status : null,
            'payment_status' => $this->paymentStatus !== '' ? $this->paymentStatus : null,
            'date_from' => $this->dateFrom !== '' ? $this->dateFrom : null,
            'date_to' => $this->dateTo !== '' ? $this->dateTo : null,
            'payment_type' => $this->paymentType !== '' ? $this->paymentType : null,
            'method_id' => $this->methodId !== '' ? (int) $this->methodId : null,
            'paid_from' => $this->paidFrom !== '' ? $this->paidFrom : null,
            'paid_to' => $this->paidTo !== '' ? $this->paidTo : null,
            'search' => $this->search !== '' ? trim($this->search) : null,
        ];
    }

    public function render(PmbReportService $service)
    {
        $user = auth()->user();
        $filters = $this->filters();
        $canFinance = Gate::allows('payments.view');

        $data = [
            'canFinance' => $canFinance,
            'periods' => AdmissionPeriod::query()->orderByDesc('id')->get(),
            'waves' => AdmissionWave::query()
                ->when($this->periodId !== '', fn ($q) => $q->where('admission_period_id', (int) $this->periodId))
                ->orderBy('sort_order')->get(),
            'programs' => StudyProgram::active()->orderBy('sort_order')->orderBy('name')->get(),
            'paths' => AdmissionPath::active()->orderBy('sort_order')->get(),
            'statuses' => ApplicationStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'paymentMethods' => $canFinance
                ? PaymentMethod::query()->orderByDesc('is_cash')->orderBy('sort_order')->orderBy('name')->get()
                : collect(),
            'executive' => $service->executive($user, $filters),
            'exportParams' => array_filter([
                'report' => $this->tab,
                'period_id' => $filters['period_id'],
                'wave_id' => $filters['wave_id'],
                'program_id' => $filters['program_id'],
                'path_id' => $filters['path_id'],
                'status' => $filters['status'],
                'payment_status' => $filters['payment_status'],
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'payment_type' => $filters['payment_type'],
                'method_id' => $filters['method_id'],
                'paid_from' => $filters['paid_from'],
                'paid_to' => $filters['paid_to'],
                'search' => $filters['search'],
            ], fn ($v) => $v !== null && $v !== ''),
        ];

        if ($this->tab === 'eksekutif') {
            $data['byProgram'] = $service->applicantsByProgram($user, $filters);
            $data['trend'] = $service->applicantTrend($user, $filters);
        }

        if ($this->tab === 'pendaftar') {
            $data['byProgram'] = $service->applicantsByProgram($user, $filters);
            $data['byPath'] = $service->applicantsByPath($user, $filters);
            $data['byWave'] = $service->applicantsByWave($user, $filters);
            $data['byGender'] = $service->applicantsByGender($user, $filters);
            $data['bySchool'] = $service->applicantsBySchool($user, $filters);
            $data['byRegency'] = $service->applicantsByRegency($user, $filters);
            $data['trend'] = $service->applicantTrend($user, $filters);
        }

        if ($this->tab === 'keuangan' && $canFinance) {
            $data['finance'] = $service->finance($user, $filters);
        }

        if ($this->tab === 'rincian_pembayaran' && $canFinance) {
            $data['paymentSummary'] = $service->paymentSummary($user, $filters);
            $data['transactions'] = $service->paymentTransactions($user, $filters, $this->perPage);
        }

        if ($this->tab === 'verifikasi') {
            $data['verification'] = $service->verification($user, $filters);
            $data['verificationHistory'] = $service->verificationHistory($user, $filters, $this->perPage);
        }

        if ($this->tab === 'ujian') {
            $data['exam'] = $service->exam($user, $filters);
            $data['participants'] = $service->examParticipants($user, $filters, $this->perPage);
            $data['graduationByProgram'] = $service->graduationByProgram($user, $filters);
        }

        if ($this->tab === 'kelulusan') {
            $data['graduation'] = $service->graduation($user, $filters);
            $data['graduationByProgram'] = $service->graduationByProgram($user, $filters);
        }

        if ($this->tab === 'aktivitas') {
            $data['activities'] = $service->activities($user, $filters, $this->perPage);
            $data['activityCounts'] = $service->activityCounts($user, $filters);
        }

        return view('livewire.admin.reports.pmb-report', $data);
    }
}
