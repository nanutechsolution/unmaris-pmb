<?php

namespace App\Livewire\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationSource;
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
        $canViewPayments = $user->hasPermission(\App\Enums\Permission::PaymentsView);
        $canVerifyPayments = $user->hasPermission(\App\Enums\Permission::PaymentsVerify);
        $canVerifyDocuments = $user->hasPermission(\App\Enums\Permission::DocumentsVerify);
        $canSelect = $user->hasPermission(\App\Enums\Permission::SelectionManage);
        $canViewLogs = $user->hasPermission(\App\Enums\Permission::ActivityView);
        $canManageReferrals = $user->hasPermission(\App\Enums\Permission::ReferralsManage);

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
        // Submitted and under-review are separate cards because the
        // applications index filters by a single status: each card must
        // land on exactly the list its number describes.
        $submittedNew = (clone $applications)->where('status', ApplicationStatus::Submitted->value)->count();
        $underReview = (clone $applications)->where('status', ApplicationStatus::UnderReview->value)->count();
        $needsRevision = (clone $applications)->where('status', ApplicationStatus::NeedsRevision->value)->count();

        $stats = [
            ['label' => 'Total Pendaftar', 'value' => number_format($total, 0, ',', '.'), 'hint' => $period?->name ?? 'Semua periode', 'icon' => 'users', 'tone' => 'blue', 'href' => route('admin.applications.index')],
            ['label' => 'Baru Diajukan', 'value' => number_format($submittedNew, 0, ',', '.'), 'hint' => 'Pendaftaran baru dikirim, menunggu pemeriksaan pertama', 'icon' => 'clock', 'tone' => 'yellow', 'href' => route('admin.applications.index', ['status' => ApplicationStatus::Submitted->value])],
            ['label' => 'Sedang Diverifikasi', 'value' => number_format($underReview, 0, ',', '.'), 'hint' => 'Pemeriksaan administrasi sedang berlangsung', 'icon' => 'clock', 'tone' => 'yellow', 'href' => route('admin.applications.index', ['status' => ApplicationStatus::UnderReview->value])],
            ['label' => 'Menunggu Perbaikan Pendaftar', 'value' => number_format($needsRevision, 0, ',', '.'), 'hint' => 'Pendaftaran dikembalikan untuk diperbaiki camaba', 'icon' => 'alert', 'tone' => 'red', 'href' => route('admin.applications.index', ['status' => ApplicationStatus::NeedsRevision->value])],
        ];

        if ($canVerifyPayments && $canViewPayments) {
            $stats[] = ['label' => 'Pembayaran Pending', 'value' => number_format((clone $payments)->where('status', PaymentStatus::Pending->value)->count(), 0, ',', '.'), 'hint' => 'Bukti transfer menunggu dicek', 'icon' => 'banknotes', 'tone' => 'yellow', 'href' => route('admin.payments.index', ['status' => PaymentStatus::Pending->value])];
            $verifiedTotal = (clone $payments)->where('status', PaymentStatus::Verified->value)->sum('amount');
            $stats[] = ['label' => 'Pembayaran Terverifikasi', 'value' => 'Rp '.number_format((float) $verifiedTotal, 0, ',', '.'), 'hint' => 'Total biaya pendaftaran terverifikasi', 'icon' => 'banknotes', 'tone' => 'green', 'href' => route('admin.payments.index', ['status' => PaymentStatus::Verified->value])];
            $cashToday = (clone $payments)
                ->where('status', PaymentStatus::Verified->value)
                ->whereHas('method', fn ($query) => $query->where('is_cash', true))
                ->whereDate('verified_at', today());
            // The queue filters by status only, so the cash subset cannot be
            // expressed as a destination filter; the card links to the full
            // verified list and says so instead of implying an exact match.
            $stats[] = ['label' => 'Tunai Hari Ini', 'value' => 'Rp '.number_format((float) (clone $cashToday)->sum('amount'), 0, ',', '.'), 'hint' => (clone $cashToday)->count().' transaksi tunai terverifikasi hari ini (rekonsiliasi kas) · tujuan menampilkan semua pembayaran terverifikasi', 'icon' => 'banknotes', 'tone' => 'blue', 'href' => route('admin.payments.index', ['status' => PaymentStatus::Verified->value])];
        }

        $commissionMetrics = null;
        if ($canManageReferrals) {
            $commissionMetrics = app(\App\Services\CommissionReportService::class)
                ->dashboardMetrics($user, $period?->id);
        }

        if ($canVerifyDocuments) {
            $stats[] = ['label' => 'Dokumen Pending', 'value' => number_format((clone $documents)->where('status', DocumentStatus::Pending->value)->count(), 0, ',', '.'), 'hint' => 'Berkas menunggu diverifikasi', 'icon' => 'document-check', 'tone' => 'violet', 'href' => route('admin.documents.index', ['status' => DocumentStatus::Pending->value])];
        }

        if ($canSelect) {
            $stats[] = ['label' => 'Terverifikasi', 'value' => number_format((clone $applications)->where('status', ApplicationStatus::Verified->value)->count(), 0, ',', '.'), 'hint' => 'Siap masuk tahap seleksi', 'icon' => 'check-circle', 'tone' => 'green', 'href' => route('admin.selection.index', ['filter' => 'ready'])];
            $stats[] = ['label' => 'Lulus Seleksi', 'value' => number_format((clone $applications)->where('status', ApplicationStatus::Accepted->value)->count(), 0, ',', '.'), 'hint' => 'Keputusan lulus ditetapkan', 'icon' => 'academic-cap', 'tone' => 'green', 'href' => route('admin.selection.index', ['filter' => 'passed'])];
        }

        $recentApplications = Application::query()
            ->visibleTo($user)
            ->with(['user', 'firstChoice', 'admissionPath', 'payment', 'selection'])
            ->when($period, fn ($query) => $query->where('admission_period_id', $period->id))
            ->latest('updated_at')
            ->take(8)
            ->get();

        $decidedNotAnnounced = SelectionResult::query()
            ->whereIn('status', ['passed', 'failed'])
            ->whereNull('announced_at')
            ->whereHas('application', fn ($query) => $query
                ->visibleTo($user)
                ->when($period, fn ($query) => $query->where('admission_period_id', $period->id)))
            ->count();

        // Mirror the Logs page scoping exactly: non-global staff only see
        // logs for applications inside their data scope (plus system logs
        // without an application), so the dashboard cannot leak cross-scope
        // activity that the Logs page itself would hide.
        $scopedLogs = ! $user->isSuperAdmin() && ! $user->hasAllDataScope();
        $recentLogs = $canViewLogs
            ? ActivityLog::query()
                ->with(['user', 'application'])
                ->when($scopedLogs, fn ($query) => $query->where(fn ($query) => $query->whereNull('application_id')
                    ->orWhereHas('application', fn ($application) => $application->visibleTo($user))))
                ->latest('id')->take(10)->get()
            : collect();

        $breakdown = function (string $column, string $relation, string $fallback) use ($applications) {
            return (clone $applications)
                ->with($relation)
                ->selectRaw("{$column}, COUNT(*) as total")
                ->groupBy($column)
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'label' => $row->{$relation}?->name ?? $fallback,
                    'total' => (int) $row->total,
                ])
                ->values();
        };

        $breakdowns = [
            'Per Jalur Masuk' => $breakdown('admission_path_id', 'admissionPath', 'Jalur belum dipilih'),
            'Per Program Studi' => $breakdown('study_program_choice_1_id', 'firstChoice', 'Belum memilih'),
            'Per Sumber Pendaftaran' => (clone $applications)
                ->selectRaw('registration_source as bucket, COUNT(*) as total')
                ->groupBy('registration_source')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'label' => RegistrationSource::labelFor($row->bucket),
                    'total' => (int) $row->total,
                ])
                ->values(),
        ];

        // Referrer-category distribution is internal referral data: only
        // computed (and rendered) for referrals.manage holders.
        if ($canManageReferrals) {
            $breakdowns['Per Kategori Pemberi Referensi'] = (clone $applications)
                ->whereNotNull('referral_category_name')
                ->selectRaw('referral_category_name as bucket, COUNT(*) as total')
                ->groupBy('referral_category_name')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => ['label' => $row->bucket, 'total' => (int) $row->total])
                ->values();
        }

        // Revenue aggregates are payment finances: only computed (and
        // rendered) for payments.view holders, never for other roles.
        if ($canViewPayments) {
            $breakdowns['Penerimaan per Metode (Rp)'] = collect([
                ['label' => 'Transfer (bank)', 'total' => (int) (clone $payments)->where('status', PaymentStatus::Verified->value)->whereHas('method', fn ($query) => $query->where('is_cash', false))->sum('amount')],
                ['label' => 'Tunai (cash)', 'total' => (int) (clone $payments)->where('status', PaymentStatus::Verified->value)->whereHas('method', fn ($query) => $query->where('is_cash', true))->sum('amount')],
            ])->filter(fn ($row) => $row['total'] > 0)->values();
            $breakdowns['Penerimaan per Petugas (Rp)'] = (clone $payments)
                ->with('verifier')
                ->where('status', PaymentStatus::Verified->value)
                ->whereNotNull('verified_by')
                ->selectRaw('verified_by, SUM(amount) as total')
                ->groupBy('verified_by')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => ['label' => $row->verifier?->name ?? 'Petugas', 'total' => (int) $row->total])
                ->values();
        }

        return view('livewire.admin.dashboard', [
            'period' => $period,
            'stats' => $stats,
            'recentApplications' => $recentApplications,
            'decidedNotAnnounced' => $decidedNotAnnounced,
            'recentLogs' => $recentLogs,
            'canSelect' => $canSelect,
            'canVerifyPayments' => $canVerifyPayments,
            'canVerifyDocuments' => $canVerifyDocuments,
            'canViewLogs' => $canViewLogs,
            'canManageReferrals' => $canManageReferrals,
            'commissionMetrics' => $commissionMetrics,
            'breakdowns' => $breakdowns,
        ]);
    }
}
