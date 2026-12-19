<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\ExamParticipant;
use App\Models\Payment;
use App\Models\SelectionResult;
use App\Models\StudyProgram;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Read-only aggregates for the integrated PMB report module.
 *
 * Every query starts from Application::visibleTo($user) so the caller's
 * data scopes always apply, and money is aggregated from the payments
 * table (one row per application, one current status per payment), which
 * makes double counting structurally impossible.
 */
class PmbReportService
{
    public const EXPORT_LIMIT = 10000;

    public const REPORTS = [
        'eksekutif' => 'Laporan Eksekutif',
        'pendaftar' => 'Laporan Pendaftar',
        'keuangan' => 'Laporan Keuangan',
        'rincian_pembayaran' => 'Rincian Pembayaran',
        'verifikasi' => 'Laporan Verifikasi Berkas',
        'ujian' => 'Laporan Ujian dan Seleksi',
        'kelulusan' => 'Laporan Kelulusan',
        'aktivitas' => 'Laporan Aktivitas Panitia',
    ];

    /**
     * Base application query with every active filter applied.
     *
     * @param  array<string, mixed>  $filters
     */
    public function filteredApplications(User $user, array $filters): Builder
    {
        $query = Application::query()->visibleTo($user)
            ->with(['firstChoice', 'admissionPath', 'admissionWave', 'admissionPeriod']);

        if (! empty($filters['period_id'])) {
            $query->where('admission_period_id', (int) $filters['period_id']);
        }
        if (! empty($filters['wave_id'])) {
            $query->where('admission_wave_id', (int) $filters['wave_id']);
        }
        if (! empty($filters['program_id'])) {
            $query->where('study_program_choice_1_id', (int) $filters['program_id']);
        }
        if (! empty($filters['path_id'])) {
            $query->where('admission_path_id', (int) $filters['path_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['payment_status'])) {
            $query->whereHas('payment', fn (Builder $q) => $q->where('status', $filters['payment_status']));
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        return $query;
    }

    /**
     * Subquery of application ids matching the filters, for joining other
     * tables (payments, documents, exam participants) without loading rows.
     *
     * @param  array<string, mixed>  $filters
     */
    private function filteredApplicationIds(User $user, array $filters): Builder
    {
        return $this->filteredApplications($user, $filters)
            ->select('applications.id')
            ->withoutGlobalScopes();
    }

    /** @param array<string, mixed> $filters */
    public function periodLabel(User $user, array $filters): string
    {
        $parts = [];

        $period = ! empty($filters['period_id'])
            ? \App\Models\AdmissionPeriod::find($filters['period_id'])
            : null;
        $parts[] = $period ? 'Periode: '.$period->name : 'Semua periode';

        if (! empty($filters['wave_id'])) {
            $wave = AdmissionWave::find($filters['wave_id']);
            if ($wave) {
                $parts[] = 'Gelombang: '.$wave->name;
            }
        }
        if (! empty($filters['program_id'])) {
            $program = StudyProgram::find($filters['program_id']);
            if ($program) {
                $parts[] = 'Program: '.$program->label();
            }
        }
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $parts[] = 'Tanggal dibuat: '.($filters['date_from'] ?? '...').' s/d '.($filters['date_to'] ?? '...');
        }
        if (! empty($filters['paid_from']) || ! empty($filters['paid_to'])) {
            $parts[] = 'Tanggal bayar: '.($filters['paid_from'] ?? '...').' s/d '.($filters['paid_to'] ?? '...');
        }
        if (! empty($filters['payment_type'])) {
            $parts[] = 'Jenis pembayaran: '.($filters['payment_type'] === 'cash' ? 'Tunai' : 'Transfer');
        }
        if (! empty($filters['method_id'])) {
            $method = \App\Models\PaymentMethod::find($filters['method_id']);
            if ($method) {
                $parts[] = 'Metode: '.$method->name;
            }
        }
        if (! empty($filters['payment_status'])) {
            $status = PaymentStatus::tryFrom((string) $filters['payment_status']);
            if ($status) {
                $parts[] = 'Status pembayaran: '.$status->label();
            }
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Pencarian: '.$filters['search'];
        }

        return implode(' · ', $parts);
    }

    // ------------------------------------------------------------------
    // Executive summary (F)
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $filters */
    public function executive(User $user, array $filters): array
    {
        $base = $this->filteredApplications($user, $filters);
        $total = (clone $base)->count();
        $memenuhi = (clone $base)->whereIn('status', [
            ApplicationStatus::Verified->value,
            ApplicationStatus::Accepted->value,
        ])->count();
        $ujian = (clone $base)->whereHas('examParticipants')->count();
        $lulus = (clone $base)->where('status', ApplicationStatus::Accepted->value)->count();

        $targetPrograms = StudyProgram::query()->active()
            ->when(! empty($filters['program_id']), fn (Builder $q) => $q->whereKey((int) $filters['program_id']));
        $targetAvailable = (clone $targetPrograms)->whereNotNull('quota')->exists();
        $target = (int) (clone $targetPrograms)->sum('quota');

        return [
            'total' => $total,
            'memenuhi' => $memenuhi,
            'ujian' => $ujian,
            'lulus' => $lulus,
            'daftar_ulang' => null,
            'target' => $targetAvailable ? $target : null,
            'conversion' => $total > 0 ? round($lulus / $total * 100, 1) : 0.0,
        ];
    }

    // ------------------------------------------------------------------
    // Applicants (A)
    // ------------------------------------------------------------------

    /** Applicants per first-choice program, including zero-count programs. */
    public function applicantsByProgram(User $user, array $filters): Collection
    {
        $counts = $this->filteredApplications($user, $filters)
            ->selectRaw('study_program_choice_1_id as program_id, COUNT(*) as total')
            ->groupBy('study_program_choice_1_id')
            ->pluck('total', 'program_id');

        return StudyProgram::query()->active()
            ->when(! empty($filters['program_id']), fn (Builder $q) => $q->whereKey((int) $filters['program_id']))
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (StudyProgram $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'degree' => $p->degree,
                'quota' => $p->quota,
                'total' => (int) ($counts[$p->id] ?? 0),
            ]);
    }

    public function applicantsByPath(User $user, array $filters): Collection
    {
        $names = \App\Models\AdmissionPath::query()->pluck('name', 'id');

        return $this->filteredApplications($user, $filters)
            ->selectRaw('admission_path_id as path_id, COUNT(*) as total')
            ->groupBy('admission_path_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->path_id ? ($names[$r->path_id] ?? 'Jalur #'.$r->path_id) : 'Belum dipilih',
                'total' => (int) $r->total,
            ]);
    }

    public function applicantsByWave(User $user, array $filters): Collection
    {
        $names = AdmissionWave::query()->pluck('name', 'id');

        return $this->filteredApplications($user, $filters)
            ->selectRaw('admission_wave_id as wave_id, COUNT(*) as total')
            ->groupBy('admission_wave_id')
            ->orderBy('wave_id')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->wave_id ? ($names[$r->wave_id] ?? 'Gelombang #'.$r->wave_id) : 'Tanpa gelombang',
                'total' => (int) $r->total,
            ]);
    }

    public function applicantsByGender(User $user, array $filters): Collection
    {
        $labels = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

        return $this->filteredApplications($user, $filters)
            ->leftJoin('application_profiles', 'application_profiles.application_id', '=', 'applications.id')
            ->selectRaw('application_profiles.gender as gender_key, COUNT(*) as total')
            ->groupBy('application_profiles.gender')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'name' => $labels[$r->gender_key] ?? ($r->gender_key ?: 'Belum diisi'),
                'total' => (int) $r->total,
            ]);
    }

    public function applicantsBySchool(User $user, array $filters, int $limit = 15): Collection
    {
        return $this->filteredApplications($user, $filters)
            ->leftJoin('application_educations', 'application_educations.application_id', '=', 'applications.id')
            ->selectRaw('application_educations.school_name as school, COUNT(*) as total')
            ->groupBy('application_educations.school_name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->school ?: 'Belum diisi',
                'total' => (int) $r->total,
            ]);
    }

    public function applicantsByRegency(User $user, array $filters, int $limit = 15): Collection
    {
        return $this->filteredApplications($user, $filters)
            ->leftJoin('application_profiles', 'application_profiles.application_id', '=', 'applications.id')
            ->selectRaw('application_profiles.regency as regency, COUNT(*) as total')
            ->groupBy('application_profiles.regency')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->regency ?: 'Belum diisi',
                'total' => (int) $r->total,
            ]);
    }

    /**
     * Daily applicant trend. Long ranges are capped to the most recent
     * 62 days so the chart stays readable.
     *
     * @return array{series: array<int, array{date: string, label: string, total: int}>, truncated: bool}
     */
    public function applicantTrend(User $user, array $filters): array
    {
        $rows = $this->filteredApplications($user, $filters)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('day')
            ->pluck('total', 'day');

        if ($rows->isEmpty()) {
            return ['series' => [], 'truncated' => false];
        }

        $end = ! empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])
            : Carbon::parse($rows->keys()->last());
        $start = ! empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])
            : Carbon::parse($rows->keys()->first());

        $truncated = false;
        if ($start->diffInDays($end) > 61) {
            $start = $end->copy()->subDays(61);
            $truncated = true;
        }

        $series = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $series[] = [
                'date' => $key,
                'label' => $day->translatedFormat('d M'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return ['series' => $series, 'truncated' => $truncated];
    }

    // ------------------------------------------------------------------
    // Finance (B) — one payment row per application, one status each.
    // ------------------------------------------------------------------

    private function filteredPayments(User $user, array $filters): Builder
    {
        return Payment::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters));
    }

    /** @param array<string, mixed> $filters */
    public function finance(User $user, array $filters): array
    {
        $byStatus = $this->filteredPayments($user, $filters)
            ->selectRaw('status, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($r) => [
                $r->status->value => ['count' => (int) $r->total_count, 'amount' => (float) $r->total_amount],
            ]);

        $sum = fn (PaymentStatus $s) => $byStatus[$s->value] ?? ['count' => 0, 'amount' => 0.0];

        return [
            'total_tagihan' => $this->filteredPayments($user, $filters)->sum('amount'),
            'verified' => $sum(PaymentStatus::Verified),
            'pending' => $sum(PaymentStatus::Pending),
            'rejected' => $sum(PaymentStatus::Rejected),
            'unpaid' => $sum(PaymentStatus::Unpaid),
            'by_status' => $byStatus,
            'by_program' => $this->financeByProgram($user, $filters),
            'by_wave' => $this->financeByWave($user, $filters),
            'by_method' => $this->financeByMethod($user, $filters),
        ];
    }

    private function financeByProgram(User $user, array $filters): Collection
    {
        $names = StudyProgram::query()->pluck('name', 'id');

        return $this->filteredPayments($user, $filters)
            ->join('applications', 'applications.id', '=', 'payments.application_id')
            ->selectRaw("applications.study_program_choice_1_id as program_id,
                COUNT(*) as total_count,
                SUM(CASE WHEN payments.status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                COALESCE(SUM(CASE WHEN payments.status = 'verified' THEN payments.amount ELSE 0 END), 0) as verified_amount,
                COALESCE(SUM(payments.amount), 0) as total_amount")
            ->groupBy('applications.study_program_choice_1_id')
            ->orderByDesc('verified_amount')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->program_id ? ($names[$r->program_id] ?? 'Program #'.$r->program_id) : 'Belum memilih',
                'total_count' => (int) $r->total_count,
                'verified_count' => (int) $r->verified_count,
                'verified_amount' => (float) $r->verified_amount,
                'total_amount' => (float) $r->total_amount,
            ]);
    }

    private function financeByWave(User $user, array $filters): Collection
    {
        $names = AdmissionWave::query()->pluck('name', 'id');

        return $this->filteredPayments($user, $filters)
            ->join('applications', 'applications.id', '=', 'payments.application_id')
            ->selectRaw("applications.admission_wave_id as wave_id,
                COUNT(*) as total_count,
                SUM(CASE WHEN payments.status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                COALESCE(SUM(CASE WHEN payments.status = 'verified' THEN payments.amount ELSE 0 END), 0) as verified_amount,
                COALESCE(SUM(payments.amount), 0) as total_amount")
            ->groupBy('applications.admission_wave_id')
            ->orderBy('wave_id')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->wave_id ? ($names[$r->wave_id] ?? 'Gelombang #'.$r->wave_id) : 'Tanpa gelombang',
                'total_count' => (int) $r->total_count,
                'verified_count' => (int) $r->verified_count,
                'verified_amount' => (float) $r->verified_amount,
                'total_amount' => (float) $r->total_amount,
            ]);
    }

    private function financeByMethod(User $user, array $filters): Collection
    {
        $names = \App\Models\PaymentMethod::query()->pluck('name', 'id');

        return $this->filteredPayments($user, $filters)
            ->selectRaw('payment_method_id as method_id,
                COUNT(*) as total_count,
                SUM(CASE WHEN status = \'verified\' THEN 1 ELSE 0 END) as verified_count,
                COALESCE(SUM(CASE WHEN status = \'verified\' THEN amount ELSE 0 END), 0) as verified_amount')
            ->groupBy('payment_method_id')
            ->orderByDesc('verified_amount')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->method_id ? ($names[$r->method_id] ?? 'Metode #'.$r->method_id) : 'Belum dipilih',
                'total_count' => (int) $r->total_count,
                'verified_count' => (int) $r->verified_count,
                'verified_amount' => (float) $r->verified_amount,
            ]);
    }

    // ------------------------------------------------------------------
    // Payment detail (B2) — transaction-level list for cash/transfer
    // ------------------------------------------------------------------

    /**
     * Base query for individual payment transactions, always scoped through
     * the caller's visible applications and every report filter.
     *
     * @param  array<string, mixed>  $filters
     */
    private function paymentReportQuery(User $user, array $filters): Builder
    {
        return Payment::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->when(! empty($filters['payment_type']), function (Builder $query) use ($filters) {
                if ($filters['payment_type'] === 'cash') {
                    $query->whereHas('method', fn (Builder $method) => $method->where('is_cash', true));
                } elseif ($filters['payment_type'] === 'transfer') {
                    $query->whereHas('method', fn (Builder $method) => $method->where('is_cash', false));
                }
            })
            ->when(! empty($filters['method_id']), fn (Builder $query) => $query->where('payment_method_id', (int) $filters['method_id']))
            ->when(! empty($filters['paid_from']), fn (Builder $query) => $query->whereDate('paid_at', '>=', $filters['paid_from']))
            ->when(! empty($filters['paid_to']), fn (Builder $query) => $query->whereDate('paid_at', '<=', $filters['paid_to']))
            ->when(! empty($filters['search']), function (Builder $query) use ($filters) {
                $term = '%'.strtolower(trim((string) $filters['search'])).'%';

                $query->where(function (Builder $payment) use ($term) {
                    $payment->whereRaw('LOWER(invoice_number) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(receipt_number, \'\')) LIKE ?', [$term])
                        ->orWhereHas('application', function (Builder $application) use ($term) {
                            $application->whereRaw('LOWER(COALESCE(registration_number, \'\')) LIKE ?', [$term])
                                ->orWhereHas('user', fn (Builder $user) => $user
                                    ->whereRaw('LOWER(name) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(COALESCE(nomor_hp, \'\')) LIKE ?', [$term]))
                                ->orWhereHas('snapshotProfile', fn (Builder $profile) => $profile
                                    ->whereRaw('LOWER(COALESCE(full_name, \'\')) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(COALESCE(nik, \'\')) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$term]));
                        });
                });
            })
            ->when(! empty($filters['payment_status']), fn (Builder $query) => $query->where('status', $filters['payment_status']));
    }

    /**
     * Totals for the current transaction filter, split into cash/transfer.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float>
     */
    public function paymentSummary(User $user, array $filters): array
    {
        $row = $this->paymentReportQuery($user, $filters)
            ->leftJoin('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->selectRaw("COUNT(*) as total_count,
                COALESCE(SUM(payments.amount), 0) as total_amount,
                SUM(CASE WHEN payments.status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                COALESCE(SUM(CASE WHEN payments.status = 'verified' THEN payments.amount ELSE 0 END), 0) as verified_amount,
                SUM(CASE WHEN payments.status = 'verified' AND COALESCE(payment_methods.is_cash, 0) = 1 THEN 1 ELSE 0 END) as cash_count,
                COALESCE(SUM(CASE WHEN payments.status = 'verified' AND COALESCE(payment_methods.is_cash, 0) = 1 THEN payments.amount ELSE 0 END), 0) as cash_amount,
                SUM(CASE WHEN payments.status = 'verified' AND COALESCE(payment_methods.is_cash, 0) = 0 THEN 1 ELSE 0 END) as transfer_count,
                COALESCE(SUM(CASE WHEN payments.status = 'verified' AND COALESCE(payment_methods.is_cash, 0) = 0 THEN payments.amount ELSE 0 END), 0) as transfer_amount,
                SUM(CASE WHEN payments.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                COALESCE(SUM(CASE WHEN payments.status = 'pending' THEN payments.amount ELSE 0 END), 0) as pending_amount")
            ->first();

        return [
            'total_count' => (int) ($row->total_count ?? 0),
            'total_amount' => (float) ($row->total_amount ?? 0),
            'verified_count' => (int) ($row->verified_count ?? 0),
            'verified_amount' => (float) ($row->verified_amount ?? 0),
            'cash_count' => (int) ($row->cash_count ?? 0),
            'cash_amount' => (float) ($row->cash_amount ?? 0),
            'transfer_count' => (int) ($row->transfer_count ?? 0),
            'transfer_amount' => (float) ($row->transfer_amount ?? 0),
            'pending_count' => (int) ($row->pending_count ?? 0),
            'pending_amount' => (float) ($row->pending_amount ?? 0),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function paymentTransactions(User $user, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->paymentReportQuery($user, $filters)
            ->with([
                'application.user',
                'application.snapshotProfile',
                'application.firstChoice',
                'application.admissionWave',
                'application.admissionPath',
                'method',
                'verifier',
            ])
            ->orderByRaw('paid_at IS NULL')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    private function exportPaymentTransactions(User $user, array $filters): array
    {
        $rows = $this->paymentReportQuery($user, $filters)
            ->with([
                'application.user',
                'application.snapshotProfile',
                'application.firstChoice',
                'application.admissionWave',
                'method',
                'verifier',
            ])
            ->orderByRaw('paid_at IS NULL')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(self::EXPORT_LIMIT)
            ->get()
            ->map(function (Payment $payment) {
                $method = $payment->method;
                $isCash = $method?->is_cash;

                return [
                    $payment->paid_at?->format('d-m-Y') ?? '-',
                    $payment->application?->applicantName() ?? '-',
                    $payment->application?->registration_number ?? '-',
                    $payment->application?->user?->email ?? $payment->application?->snapshotProfile?->email ?? '-',
                    $payment->application?->firstChoice?->name ?? '-',
                    $payment->application?->admissionWave?->name ?? '-',
                    $method?->name ?? '-',
                    $method ? ($isCash ? 'Tunai' : 'Transfer') : '-',
                    (float) $payment->amount,
                    $payment->status->label(),
                    $payment->invoice_number ?? '-',
                    $payment->receipt_number ?? '-',
                    $payment->verified_at?->format('d-m-Y H:i') ?? '-',
                    $payment->verifier?->name ?? '-',
                ];
            })
            ->all();

        return [
            'title' => self::REPORTS['rincian_pembayaran'],
            'headings' => [
                'Tanggal Bayar',
                'Nama Pendaftar',
                'Nomor Pendaftaran',
                'Email',
                'Program Studi',
                'Gelombang',
                'Metode Pembayaran',
                'Jenis',
                'Nominal (Rp)',
                'Status',
                'No. Invoice',
                'No. Kuitansi',
                'Tanggal Verifikasi',
                'Petugas Verifikasi',
            ],
            'rows' => $rows,
        ];
    }

    // ------------------------------------------------------------------
    // Document verification (C)
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $filters */
    public function verification(User $user, array $filters): array
    {
        $docs = ApplicationDocument::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters));

        $byStatus = (clone $docs)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $officers = (clone $docs)
            ->whereNotNull('verified_by')
            ->whereIn('status', ['approved', 'rejected'])
            ->selectRaw("verified_by,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->groupBy('verified_by')
            ->orderByDesc('approved_count')
            ->get();

        $names = User::query()
            ->whereIn('id', $officers->pluck('verified_by'))
            ->pluck('name', 'id');

        return [
            'pending' => (int) ($byStatus['pending'] ?? 0),
            'approved' => (int) ($byStatus['approved'] ?? 0),
            'rejected' => (int) ($byStatus['rejected'] ?? 0),
            'draft' => (int) ($byStatus['draft'] ?? 0),
            'by_officer' => $officers->map(fn ($r) => [
                'name' => $names[$r->verified_by] ?? 'Petugas #'.$r->verified_by,
                'approved' => (int) $r->approved_count,
                'rejected' => (int) $r->rejected_count,
            ])->values(),
        ];
    }

    /** Latest document-version status history for the filtered applicants. */
    public function verificationHistory(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        return ApplicationDocumentVersion::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->with(['requirement', 'application.user', 'verifier'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    // ------------------------------------------------------------------
    // Exam & graduation (D, E)
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $filters */
    public function exam(User $user, array $filters): array
    {
        $participants = ExamParticipant::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters));

        $byStatus = (clone $participants)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $selectionBase = SelectionResult::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters));

        $avg = fn ($value) => $value === null ? null : (float) $value;

        return [
            'by_status' => $byStatus,
            'exam_average' => $avg((clone $participants)
                ->where('status', 'attended')->whereNotNull('score')->avg('score')),
            'written_average' => $avg((clone $selectionBase)->whereNotNull('written_score')->avg('written_score')),
            'interview_average' => $avg((clone $selectionBase)->whereNotNull('interview_score')->avg('interview_score')),
            'final_average' => $avg((clone $selectionBase)->whereNotNull('final_score')->avg('final_score')),
        ];
    }

    public function examParticipants(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        return ExamParticipant::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->with(['application.user', 'application.firstChoice', 'application.admissionWave', 'examSession'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** Passed/failed/undecided per first-choice program. */
    public function graduationByProgram(User $user, array $filters): Collection
    {
        $names = StudyProgram::query()->pluck('name', 'id');

        return $this->filteredApplications($user, $filters)
            ->leftJoin('selection_results', 'selection_results.application_id', '=', 'applications.id')
            ->selectRaw("applications.study_program_choice_1_id as program_id, COUNT(*) as total,
                SUM(CASE WHEN selection_results.status = 'passed' THEN 1 ELSE 0 END) as passed_count,
                SUM(CASE WHEN selection_results.status = 'failed' THEN 1 ELSE 0 END) as failed_count")
            ->groupBy('applications.study_program_choice_1_id')
            ->orderBy('program_id')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->program_id ? ($names[$r->program_id] ?? 'Program #'.$r->program_id) : 'Belum memilih',
                'total' => (int) $r->total,
                'passed' => (int) $r->passed_count,
                'failed' => (int) $r->failed_count,
                'undecided' => max(0, (int) $r->total - (int) $r->passed_count - (int) $r->failed_count),
            ]);
    }

    /** @param array<string, mixed> $filters */
    public function graduation(User $user, array $filters): array
    {
        $base = $this->filteredApplications($user, $filters);
        $total = (clone $base)->count();

        $selectionBase = SelectionResult::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters));
        $passed = (clone $selectionBase)->where('status', 'passed')->count();
        $failed = (clone $selectionBase)->where('status', 'failed')->count();

        $examined = (clone $base)->whereHas('examParticipants', fn (Builder $q) => $q->where('status', 'attended'))->count();

        return [
            'total' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'undecided' => max(0, $total - $passed - $failed),
            'daftar_ulang' => null,
            'conversion_from_applicants' => $total > 0 ? round($passed / $total * 100, 1) : 0.0,
            'conversion_from_examined' => $examined > 0 ? round($passed / $examined * 100, 1) : 0.0,
            'examined' => $examined,
        ];
    }

    // ------------------------------------------------------------------
    // Committee activity (G)
    // ------------------------------------------------------------------

    public function activities(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->whereNotNull('application_id')
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->with(['user', 'application.user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** @param array<string, mixed> $filters */
    public function activityCounts(User $user, array $filters): Collection
    {
        return ActivityLog::query()
            ->whereNotNull('application_id')
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->orderByDesc('total')
            ->limit(12)
            ->get();
    }

    // ------------------------------------------------------------------
    // Export rows (single source for xlsx/csv/pdf/print)
    // ------------------------------------------------------------------

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function exportRows(User $user, array $filters, string $report): array
    {
        return match ($report) {
            'pendaftar' => $this->exportApplicants($user, $filters),
            'keuangan' => $this->exportFinance($user, $filters),
            'rincian_pembayaran' => $this->exportPaymentTransactions($user, $filters),
            'verifikasi' => $this->exportVerification($user, $filters),
            'ujian' => $this->exportExam($user, $filters),
            'kelulusan' => $this->exportGraduation($user, $filters),
            'aktivitas' => $this->exportActivities($user, $filters),
            default => $this->exportExecutive($user, $filters),
        };
    }

    private function exportExecutive(User $user, array $filters): array
    {
        $s = $this->executive($user, $filters);

        $rows = [
            ['Total Pendaftar', $s['total']],
            ['Memenuhi Persyaratan (Terverifikasi/Lulus)', $s['memenuhi']],
            ['Peserta Ujian', $s['ujian']],
            ['Lulus', $s['lulus']],
            ['Target Penerimaan (Kuota)', $s['target'] ?? 'Belum tersedia'],
            ['Daftar Ulang', 'Belum tersedia di sistem'],
            ['Konversi Pendaftar Menjadi Lulus (%)', $s['conversion']],
        ];

        foreach ($this->applicantsByProgram($user, $filters) as $program) {
            $rows[] = ['Pendaftar Program: '.$program['name'].' ('.$program['degree'].')', $program['total']];
        }

        return ['title' => self::REPORTS['eksekutif'], 'headings' => ['Metrik', 'Jumlah'], 'rows' => $rows];
    }

    private function exportApplicants(User $user, array $filters): array
    {
        $rows = [];
        foreach ($this->applicantsByProgram($user, $filters) as $r) {
            $rows[] = ['Program Studi', $r['name'].' ('.$r['degree'].')', $r['total']];
        }
        foreach ($this->applicantsByPath($user, $filters) as $r) {
            $rows[] = ['Jalur Masuk', $r['name'], $r['total']];
        }
        foreach ($this->applicantsByWave($user, $filters) as $r) {
            $rows[] = ['Gelombang', $r['name'], $r['total']];
        }
        foreach ($this->applicantsByGender($user, $filters) as $r) {
            $rows[] = ['Jenis Kelamin', $r['name'], $r['total']];
        }
        foreach ($this->applicantsByRegency($user, $filters) as $r) {
            $rows[] = ['Kabupaten/Kota', $r['name'], $r['total']];
        }
        foreach ($this->applicantsBySchool($user, $filters) as $r) {
            $rows[] = ['Asal Sekolah', $r['name'], $r['total']];
        }

        return ['title' => self::REPORTS['pendaftar'], 'headings' => ['Kategori', 'Rincian', 'Jumlah'], 'rows' => $rows];
    }

    private function exportFinance(User $user, array $filters): array
    {
        $f = $this->finance($user, $filters);
        $rows = [
            ['Ringkasan', 'Total Tagihan', (float) $f['total_tagihan']],
            ['Ringkasan', 'Total Terverifikasi', $f['verified']['amount']],
            ['Ringkasan', 'Menunggu Verifikasi (Pending)', $f['pending']['amount']],
            ['Ringkasan', 'Ditolak', $f['rejected']['amount']],
            ['Ringkasan', 'Belum Dibayar', $f['unpaid']['amount']],
        ];
        foreach ($f['by_program'] as $r) {
            $rows[] = ['Per Program Studi', $r['name'], $r['verified_amount']];
        }
        foreach ($f['by_wave'] as $r) {
            $rows[] = ['Per Gelombang', $r['name'], $r['verified_amount']];
        }
        foreach ($f['by_method'] as $r) {
            $rows[] = ['Per Metode (Terverifikasi)', $r['name'], $r['verified_amount']];
        }

        return ['title' => self::REPORTS['keuangan'], 'headings' => ['Kategori', 'Rincian', 'Total (Rp)'], 'rows' => $rows];
    }

    private function exportVerification(User $user, array $filters): array
    {
        $v = $this->verification($user, $filters);
        $rows = [
            ['Ringkasan', 'Menunggu Verifikasi', $v['pending']],
            ['Ringkasan', 'Terverifikasi', $v['approved']],
            ['Ringkasan', 'Ditolak / Perlu Perbaikan', $v['rejected']],
            ['Ringkasan', 'Belum Dikirim (Draf)', $v['draft']],
        ];
        foreach ($v['by_officer'] as $o) {
            $rows[] = ['Petugas: '.$o['name'], 'Disetujui', $o['approved']];
            $rows[] = ['Petugas: '.$o['name'], 'Ditolak', $o['rejected']];
        }

        return ['title' => self::REPORTS['verifikasi'], 'headings' => ['Kategori', 'Rincian', 'Jumlah'], 'rows' => $rows];
    }

    private function exportExam(User $user, array $filters): array
    {
        $rows = ExamParticipant::query()
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->with(['application.user', 'application.firstChoice', 'application.admissionWave'])
            ->orderByDesc('id')
            ->limit(self::EXPORT_LIMIT)
            ->get()
            ->map(fn (ExamParticipant $p) => [
                $p->application?->applicantName(),
                $p->application?->firstChoice?->name ?? '-',
                $p->application?->admissionWave?->name ?? '-',
                $p->exam_type->label(),
                $p->status->label(),
                $p->score !== null ? (float) $p->score : '',
            ])
            ->all();

        return [
            'title' => self::REPORTS['ujian'],
            'headings' => ['Nama Peserta', 'Program Studi', 'Gelombang', 'Jenis Ujian', 'Status', 'Nilai'],
            'rows' => $rows,
        ];
    }

    private function exportGraduation(User $user, array $filters): array
    {
        $g = $this->graduation($user, $filters);
        $rows = [
            ['Ringkasan', 'Lulus', $g['passed']],
            ['Ringkasan', 'Tidak Lulus', $g['failed']],
            ['Ringkasan', 'Belum Memiliki Keputusan', $g['undecided']],
            ['Ringkasan', 'Sudah Daftar Ulang', 'Belum tersedia di sistem'],
            ['Ringkasan', 'Belum Daftar Ulang', 'Belum tersedia di sistem'],
        ];
        foreach ($this->graduationByProgram($user, $filters) as $r) {
            $rows[] = ['Per Program Studi: '.$r['name'], 'Lulus', $r['passed']];
            $rows[] = ['Per Program Studi: '.$r['name'], 'Tidak Lulus', $r['failed']];
            $rows[] = ['Per Program Studi: '.$r['name'], 'Belum Memiliki Keputusan', $r['undecided']];
        }

        return ['title' => self::REPORTS['kelulusan'], 'headings' => ['Kategori', 'Rincian', 'Jumlah'], 'rows' => $rows];
    }

    private function exportActivities(User $user, array $filters): array
    {
        $rows = ActivityLog::query()
            ->whereNotNull('application_id')
            ->whereIn('application_id', $this->filteredApplicationIds($user, $filters))
            ->with(['user', 'application.user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::EXPORT_LIMIT)
            ->get()
            ->map(fn (ActivityLog $log) => [
                $log->created_at?->format('Y-m-d H:i:s'),
                $log->user?->name ?? '-',
                $log->action,
                $log->description ?? '',
                $log->application?->applicantName(),
            ])
            ->all();

        return [
            'title' => self::REPORTS['aktivitas'],
            'headings' => ['Waktu', 'Pengguna', 'Aktivitas', 'Keterangan', 'Pendaftar'],
            'rows' => $rows,
        ];
    }
}
