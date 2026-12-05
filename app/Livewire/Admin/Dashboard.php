<?php

namespace App\Livewire\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Payment;
use App\Models\SelectionResult;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Dashboard', 'section' => 'Dashboard'])]
class Dashboard extends Component
{
    public function mount(): void
    {
        Gate::authorize('applications.viewAny');
    }

    public function render()
    {
        $user = auth()->user();
        $canVerifyPayments = $user->hasPermission(\App\Enums\Permission::PaymentsVerify);
        $canVerifyDocuments = $user->hasPermission(\App\Enums\Permission::DocumentsVerify);
        $canSelect = $user->hasPermission(\App\Enums\Permission::SelectionManage);
        $canViewLogs = $user->hasPermission(\App\Enums\Permission::ActivityView);

        $period = AdmissionPeriod::current();

        $applications = Application::query()
            ->visibleTo($user)
            ->when($period, fn ($query) => $query->where('admission_period_id', $period->id));

        $payments = Payment::query()
            ->whereHas('application', fn ($query) => $query
                ->visibleTo($user)
                ->when($period, fn ($query) => $query->where('admission_period_id', $period->id)));

        $documents = ApplicationDocument::query()
            ->whereHas('application', fn ($query) => $query
                ->visibleTo($user)
                ->where('status', '!=', ApplicationStatus::Draft->value)
                ->when($period, fn ($query) => $query->where('admission_period_id', $period->id)));

        $total = (clone $applications)->count();
        $submitted = (clone $applications)->whereIn('status', [
            ApplicationStatus::Submitted->value,
            ApplicationStatus::UnderReview->value,
            ApplicationStatus::NeedsRevision->value,
        ])->count();

        $stats = [
            ['label' => 'Total Pendaftar', 'value' => number_format($total, 0, ',', '.'), 'hint' => $period?->name ?? 'Semua periode', 'icon' => 'users', 'tone' => 'blue', 'href' => route('admin.applications.index')],
            ['label' => 'Menunggu Verifikasi', 'value' => number_format($submitted, 0, ',', '.'), 'hint' => 'Pendaftaran dalam proses', 'icon' => 'clipboard', 'tone' => 'yellow', 'href' => route('admin.applications.index')],
        ];

        if ($canVerifyPayments) {
            $stats[] = ['label' => 'Pembayaran Pending', 'value' => number_format((clone $payments)->where('status', PaymentStatus::Pending->value)->count(), 0, ',', '.'), 'hint' => 'Bukti transfer menunggu dicek', 'icon' => 'banknotes', 'tone' => 'yellow', 'href' => route('admin.payments.index')];
        }

        if ($canVerifyDocuments) {
            $stats[] = ['label' => 'Dokumen Pending', 'value' => number_format((clone $documents)->where('status', DocumentStatus::Pending->value)->count(), 0, ',', '.'), 'hint' => 'Berkas menunggu diverifikasi', 'icon' => 'document-check', 'tone' => 'violet', 'href' => route('admin.documents.index')];
        }

        if ($canSelect) {
            $stats[] = ['label' => 'Terverifikasi', 'value' => number_format((clone $applications)->where('status', ApplicationStatus::Verified->value)->count(), 0, ',', '.'), 'hint' => 'Siap masuk tahap seleksi', 'icon' => 'check-circle', 'tone' => 'green', 'href' => route('admin.selection.index')];
            $stats[] = ['label' => 'Lulus Seleksi', 'value' => number_format((clone $applications)->where('status', ApplicationStatus::Accepted->value)->count(), 0, ',', '.'), 'hint' => 'Keputusan lulus ditetapkan', 'icon' => 'academic-cap', 'tone' => 'green', 'href' => route('admin.selection.index')];
        }

        $recentApplications = Application::query()
            ->visibleTo($user)
            ->with(['user', 'firstChoice', 'admissionPath', 'payment', 'selection'])
            ->when($period, fn ($query) => $query->where('admission_period_id', $period->id))
            ->latest('updated_at')
            ->take(8)
            ->get();

        $pendingSelections = SelectionResult::query()
            ->where('status', 'pending')
            ->whereHas('application', fn ($query) => $query
                ->visibleTo($user)
                ->when($period, fn ($query) => $query->where('admission_period_id', $period->id)))
            ->count();

        $decidedNotAnnounced = SelectionResult::query()
            ->whereIn('status', ['passed', 'failed'])
            ->whereNull('announced_at')
            ->whereHas('application', fn ($query) => $query->visibleTo($user))
            ->count();

        $recentLogs = $canViewLogs
            ? ActivityLog::query()->with(['user', 'application'])->latest('id')->take(10)->get()
            : collect();

        return view('livewire.admin.dashboard', [
            'period' => $period,
            'stats' => $stats,
            'recentApplications' => $recentApplications,
            'pendingSelections' => $pendingSelections,
            'decidedNotAnnounced' => $decidedNotAnnounced,
            'recentLogs' => $recentLogs,
            'canSelect' => $canSelect,
            'canVerifyPayments' => $canVerifyPayments,
            'canVerifyDocuments' => $canVerifyDocuments,
            'canViewLogs' => $canViewLogs,
        ]);
    }
}
