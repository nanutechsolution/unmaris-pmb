<div class="adm-page">
    <x-admin.page-header title="Laporan PMB" eyebrow="Laporan" subtitle="Ringkasan penerimaan mahasiswa baru untuk panitia, Rektor, dan Yayasan — selalu dihitung dari data aktual sesuai filter.">
        <x-slot:actions>
            <div class="adm-no-print flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.pmb.export', ['format' => 'xlsx'] + $exportParams) }}" target="_blank" rel="noopener" class="adm-btn-secondary">
                    <x-admin.icon name="download" class="h-4 w-4" /> Excel
                </a>
                <a href="{{ route('admin.reports.pmb.export', ['format' => 'csv'] + $exportParams) }}" target="_blank" rel="noopener" class="adm-btn-secondary">
                    <x-admin.icon name="document" class="h-4 w-4" /> CSV
                </a>
                <a href="{{ route('admin.reports.pmb.export', ['format' => 'pdf'] + $exportParams) }}" target="_blank" rel="noopener" class="adm-btn-primary">
                    <x-admin.icon name="printer" class="h-4 w-4" /> PDF
                </a>
                <button type="button" onclick="window.print()" class="adm-btn-ghost">
                    <x-admin.icon name="printer" class="h-4 w-4" /> Cetak
                </button>
            </div>
        </x-slot:actions>
    </x-admin.page-header>

    @push('head')
        <style>
            @media print {
                .adm-sidebar, .adm-topbar, .adm-no-print { display: none !important; }
                body { background: #ffffff !important; }
                main { padding: 0 !important; }
            }
        </style>
    @endpush

    <div wire:loading class="adm-no-print h-1 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
        <div class="h-full w-1/3 animate-pulse bg-unmaris-blue"></div>
    </div>

    <div class="adm-no-print flex flex-wrap gap-2 border-b border-slate-200 pb-1" role="tablist" aria-label="Jenis laporan">
        @php
            $reportTabs = ['eksekutif' => 'Ringkasan', 'pendaftar' => 'Pendaftar', 'keuangan' => 'Keuangan'];
            if ($canFinance) {
                $reportTabs['rincian_pembayaran'] = 'Rincian Pembayaran';
            }
            $reportTabs += [
                'verifikasi' => 'Verifikasi Berkas',
                'ujian' => 'Ujian & Seleksi',
                'kelulusan' => 'Kelulusan',
                'aktivitas' => 'Aktivitas Panitia',
            ];
        @endphp
        @foreach ($reportTabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    class="adm-tab {{ $tab === $key ? 'adm-tab-active' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    <x-admin.card title="Filter Laporan" subtitle="Filter dapat dikombinasikan dan langsung mengubah seluruh angka di bawah ini." class="adm-no-print">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="adm-label" for="f-period">Periode Penerimaan</label>
                <select id="f-period" wire:model.live="periodId" class="adm-select">
                    <option value="">Semua Periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-wave">Gelombang</label>
                <select id="f-wave" wire:model.live="waveId" class="adm-select">
                    <option value="">Semua Gelombang</option>
                    @foreach ($waves as $wave)
                        <option value="{{ $wave->id }}">{{ $wave->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-program">Program Studi (Pilihan 1)</label>
                <select id="f-program" wire:model.live="programId" class="adm-select">
                    <option value="">Semua Program</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}">{{ $program->name }} ({{ $program->degree }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-path">Jalur Masuk</label>
                <select id="f-path" wire:model.live="pathId" class="adm-select">
                    <option value="">Semua Jalur</option>
                    @foreach ($paths as $path)
                        <option value="{{ $path->id }}">{{ $path->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-status">Status Pendaftaran</label>
                <select id="f-status" wire:model.live="status" class="adm-select">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-pay-status">Status Pembayaran</label>
                <select id="f-pay-status" wire:model.live="paymentStatus" class="adm-select">
                    <option value="">Semua Status</option>
                    @foreach ($paymentStatuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="adm-label" for="f-from">Tanggal Awal</label>
                <input id="f-from" type="date" wire:model.live="dateFrom" class="adm-input">
            </div>
            <div>
                <label class="adm-label" for="f-to">Tanggal Akhir</label>
                <input id="f-to" type="date" wire:model.live="dateTo" class="adm-input">
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" wire:click="resetFilters" class="adm-btn-ghost">
                <x-admin.icon name="refresh" class="h-4 w-4" /> Atur Ulang Filter
            </button>
        </div>
    </x-admin.card>

    @if ($tab === 'eksekutif')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Total Pendaftar" :value="$executive['total']" hint="Seluruh pengajuan sesuai filter" icon="users" tone="blue" />
            <x-admin.stat label="Memenuhi Persyaratan" :value="$executive['memenuhi']" hint="Terverifikasi atau lulus" icon="check-circle" tone="teal" />
            <x-admin.stat label="Peserta Ujian" :value="$executive['ujian']" hint="Pendaftar dengan penempatan ujian" icon="clipboard" tone="violet" />
            <x-admin.stat label="Lulus" :value="$executive['lulus']" hint="Status akhir Lulus" icon="academic-cap" tone="green" />
            <x-admin.stat label="Daftar Ulang" value="—" hint="Belum tersedia di sistem" icon="receipt" tone="slate" />
            <x-admin.stat label="Target Penerimaan" :value="$executive['target'] ?? '—'" :hint="$executive['target'] !== null ? 'Total kuota program pada filter' : 'Kuota program belum ditetapkan'" icon="target" tone="yellow" />
            <x-admin.stat label="Konversi Kelulusan" :value="$executive['conversion'].'%'" hint="Lulus dari total pendaftar" icon="trending-up" tone="blue" />
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <x-admin.card title="Distribusi Pendaftar per Program Studi" subtitle="Berdasarkan pilihan program pertama.">
                @if ($byProgram->isEmpty())
                    <x-admin.empty-state icon="chart-bar" title="Belum ada data" description="Tidak ada pendaftar pada filter ini." />
                @else
                    @php($maxProgram = max(1, $byProgram->max('total')))
                    <div class="space-y-3">
                        @foreach ($byProgram as $row)
                            <div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate font-medium text-slate-700">{{ $row['name'] }} <span class="text-slate-400">({{ $row['degree'] }})</span></span>
                                    <span class="font-bold text-slate-900">{{ $row['total'] }}</span>
                                </div>
                                <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $row['name'] }}: {{ $row['total'] }} pendaftar">
                                    <div class="h-full rounded-full bg-unmaris-blue" style="width: {{ (int) round($row['total'] / $maxProgram * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Tren Pendaftaran Harian" subtitle="Berdasarkan tanggal pendaftaran dibuat.">
                @include('livewire.admin.reports.partials.trend-chart', ['trend' => $trend])
            </x-admin.card>
        </div>
    @endif

    @if ($tab === 'pendaftar')
        <x-admin.card title="Tren Pendaftaran Harian" subtitle="Berdasarkan tanggal pendaftaran dibuat.">
            @include('livewire.admin.reports.partials.trend-chart', ['trend' => $trend])
        </x-admin.card>

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ([['Pendaftar per Program Studi', $byProgram], ['Pendaftar per Jalur Masuk', $byPath], ['Pendaftar per Gelombang', $byWave], ['Pendaftar per Jenis Kelamin', $byGender]] as [$title, $rows])
                <x-admin.card :title="$title" :padding="false">
                    @if ($rows->isEmpty())
                        <x-admin.empty-state icon="users" title="Belum ada data" description="Tidak ada pendaftar pada filter ini." />
                    @else
                        @php($maxRow = max(1, $rows->max('total')))
                        <div class="space-y-3 p-5">
                            @foreach ($rows as $row)
                                <div>
                                    <div class="flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate font-medium text-slate-700">{{ $row['name'] }}{{ isset($row['degree']) ? ' ('.$row['degree'].')' : '' }}</span>
                                        <span class="font-bold text-slate-900">{{ $row['total'] }}</span>
                                    </div>
                                    <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $row['name'] }}: {{ $row['total'] }} pendaftar">
                                        <div class="h-full rounded-full bg-unmaris-blue" style="width: {{ (int) round($row['total'] / $maxRow * 100) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-admin.card>
            @endforeach
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ([['Asal Sekolah Terbanyak', $bySchool], ['Kabupaten/Kota Terbanyak', $byRegency]] as [$title, $rows])
                <x-admin.card :title="$title" :padding="false">
                    @if ($rows->isEmpty())
                        <x-admin.empty-state icon="building" title="Belum ada data" description="Tidak ada pendaftar pada filter ini." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="adm-table">
                                <thead class="adm-thead"><tr><th class="adm-th">Rincian</th><th class="adm-th text-right">Jumlah</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($rows as $row)
                                        <tr class="adm-tr"><td class="adm-td">{{ $row['name'] }}</td><td class="adm-td text-right font-bold">{{ $row['total'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-admin.card>
            @endforeach
        </div>
    @endif

    @if ($tab === 'keuangan')
        @if ($canFinance && isset($finance))
            @php($rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'))
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-admin.stat label="Total Tagihan" :value="$rp($finance['total_tagihan'])" hint="Seluruh tagihan pendaftaran sesuai filter" icon="receipt" tone="blue" />
                <x-admin.stat label="Terverifikasi (Lunas)" :value="$rp($finance['verified']['amount'])" :hint="$finance['verified']['count'].' transaksi'" icon="banknotes" tone="green" />
                <x-admin.stat label="Menunggu Verifikasi" :value="$rp($finance['pending']['amount'])" :hint="$finance['pending']['count'].' transaksi'" icon="clock" tone="yellow" />
                <x-admin.stat label="Ditolak" :value="$rp($finance['rejected']['amount'])" :hint="$finance['rejected']['count'].' transaksi'" icon="x-circle" tone="red" />
            </div>

            <x-admin.card title="Rekonsiliasi Pembayaran" subtitle="Satu transaksi dihitung satu kali berdasarkan status terakhirnya." :padding="false">
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Status</th><th class="adm-th text-right">Transaksi</th><th class="adm-th text-right">Total (Rp)</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (\App\Enums\PaymentStatus::cases() as $s)
                                <tr class="adm-tr">
                                    <td class="adm-td"><x-admin.badge :tone="$s->tone()">{{ $s->label() }}</x-admin.badge></td>
                                    <td class="adm-td text-right">{{ $finance['by_status'][$s->value]['count'] ?? 0 }}</td>
                                    <td class="adm-td text-right font-bold">{{ $rp($finance['by_status'][$s->value]['amount'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            <div class="grid gap-4 xl:grid-cols-2">
                <x-admin.card title="Pembayaran Terverifikasi per Program Studi" :padding="false">
                    @if ($finance['by_program']->isEmpty())
                        <x-admin.empty-state icon="banknotes" title="Belum ada data" description="Tidak ada pembayaran pada filter ini." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="adm-table">
                                <thead class="adm-thead"><tr><th class="adm-th">Program Studi</th><th class="adm-th text-right">Lunas</th><th class="adm-th text-right">Total Lunas</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($finance['by_program'] as $row)
                                        <tr class="adm-tr"><td class="adm-td">{{ $row['name'] }}</td><td class="adm-td text-right">{{ $row['verified_count'] }} / {{ $row['total_count'] }}</td><td class="adm-td text-right font-bold">{{ $rp($row['verified_amount']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-admin.card>

                <x-admin.card title="Pembayaran Terverifikasi per Gelombang & Metode" :padding="false">
                    @if ($finance['by_wave']->isEmpty() && $finance['by_method']->isEmpty())
                        <x-admin.empty-state icon="banknotes" title="Belum ada data" description="Tidak ada pembayaran pada filter ini." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="adm-table">
                                <thead class="adm-thead"><tr><th class="adm-th">Gelombang</th><th class="adm-th text-right">Lunas</th><th class="adm-th text-right">Total Lunas</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($finance['by_wave'] as $row)
                                        <tr class="adm-tr"><td class="adm-td">{{ $row['name'] }}</td><td class="adm-td text-right">{{ $row['verified_count'] }} / {{ $row['total_count'] }}</td><td class="adm-td text-right font-bold">{{ $rp($row['verified_amount']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($finance['by_method']->isNotEmpty())
                            <div class="border-t border-slate-100 px-4 py-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Per Metode (Terverifikasi)</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($finance['by_method'] as $row)
                                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">{{ $row['name'] }} &middot; {{ $rp($row['verified_amount']) }} ({{ $row['verified_count'] }})</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </x-admin.card>
            </div>
        @else
            <x-admin.alert type="warning" title="Bagian keuangan terkunci">
                Ringkasan keuangan hanya dapat dibuka oleh pengguna dengan izin **Melihat data pembayaran** (`payments.view`). Data pendaftar lain pada laporan ini tetap mengikuti cakupan akses Anda.
            </x-admin.alert>
        @endif
    @endif

    @if ($tab === 'rincian_pembayaran')
        @if ($canFinance && isset($paymentSummary, $transactions))
            @php($rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'))
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-admin.stat label="Total Transaksi" :value="$paymentSummary['total_count']" :hint="'Total tagihan '.$rp($paymentSummary['total_amount'])" icon="receipt" tone="blue" />
                <x-admin.stat label="Lunas (Terverifikasi)" :value="$paymentSummary['verified_count']" :hint="$rp($paymentSummary['verified_amount']).' · menunggu '.$paymentSummary['pending_count'].' transaksi'" icon="check-circle" tone="green" />
                <x-admin.stat label="Tunai (Lunas)" :value="$paymentSummary['cash_count']" :hint="$rp($paymentSummary['cash_amount'])" icon="banknotes" tone="teal" />
                <x-admin.stat label="Transfer (Lunas)" :value="$paymentSummary['transfer_count']" :hint="$rp($paymentSummary['transfer_amount'])" icon="building" tone="violet" />
            </div>

            <x-admin.card title="Rincian Pembayaran Tunai & Transfer" subtitle="Satu baris per transaksi. Filter tanggal bayar menggunakan tanggal yang diisi saat pembayaran." :padding="false">
                <div class="border-b border-slate-100 px-4 py-4">
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                        <div class="xl:col-span-2">
                            <label class="adm-label" for="pay-search">Cari Pendaftar</label>
                            <input id="pay-search" type="search" wire:model.live.debounce.400ms="search" placeholder="Nama, email, NIK, no. HP, invoice, kuitansi, atau no. pendaftaran..." class="adm-input">
                        </div>
                        <div>
                            <label class="adm-label" for="pay-type">Jenis Pembayaran</label>
                            <select id="pay-type" wire:model.live="paymentType" class="adm-select">
                                <option value="">Semua Jenis</option>
                                <option value="cash">Tunai</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>
                        <div>
                            <label class="adm-label" for="pay-method">Metode Pembayaran</label>
                            <select id="pay-method" wire:model.live="methodId" class="adm-select">
                                <option value="">Semua Metode</option>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->id }}">{{ $method->name }} ({{ $method->is_cash ? 'Tunai' : 'Transfer' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="adm-label" for="pay-from">Bayar Dari</label>
                                <input id="pay-from" type="date" wire:model.live="paidFrom" class="adm-input">
                            </div>
                            <div>
                                <label class="adm-label" for="pay-to">Sampai</label>
                                <input id="pay-to" type="date" wire:model.live="paidTo" class="adm-input">
                            </div>
                        </div>
                    </div>
                </div>

                @if ($transactions->isEmpty())
                    <x-admin.empty-state icon="banknotes" title="Belum ada transaksi" description="Tidak ada pembayaran yang cocok dengan filter saat ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="adm-table">
                            <thead class="adm-thead">
                                <tr>
                                    <th class="adm-th">Tanggal Bayar</th>
                                    <th class="adm-th">Pendaftar</th>
                                    <th class="adm-th">Program Studi / Gelombang</th>
                                    <th class="adm-th">Metode</th>
                                    <th class="adm-th text-right">Nominal</th>
                                    <th class="adm-th">Status</th>
                                    <th class="adm-th">Verifikasi</th>
                                    <th class="adm-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($transactions as $payment)
                                    @php($application = $payment->application)
                                    <tr class="adm-tr" wire:key="payment-row-{{ $payment->id }}">
                                        <td class="adm-td whitespace-nowrap">
                                            {{ $payment->paid_at?->translatedFormat('d M Y') ?? '-' }}
                                            <span class="block font-mono text-[10px] text-slate-400">{{ $payment->invoice_number }}</span>
                                        </td>
                                        <td class="adm-td">
                                            @if ($application)
                                                <a href="{{ route('admin.applications.show', $application) }}?tab=pembayaran" class="font-semibold text-slate-900 hover:text-unmaris-blue hover:underline">{{ $application->applicantName() }}</a>
                                            @else
                                                <span class="font-semibold text-slate-900">-</span>
                                            @endif
                                            <span class="block text-xs text-slate-500">{{ $application?->user?->email ?? $application?->snapshotProfile?->email ?? '-' }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $application?->registration_number ?? '-' }}@if ($application?->snapshotProfile?->phone) · {{ $application->snapshotProfile->phone }}@endif</span>
                                        </td>
                                        <td class="adm-td">
                                            {{ $application?->firstChoice?->name ?? '-' }}
                                            <span class="block text-xs text-slate-500">{{ $application?->admissionWave?->name ?? '-' }}</span>
                                        </td>
                                        <td class="adm-td">
                                            {{ $payment->method?->name ?? '-' }}
                                            @if ($payment->method)
                                                <span class="mt-0.5 block"><x-admin.badge :tone="$payment->method->is_cash ? 'teal' : 'violet'">{{ $payment->method->is_cash ? 'Tunai' : 'Transfer' }}</x-admin.badge></span>
                                            @endif
                                        </td>
                                        <td class="adm-td whitespace-nowrap text-right font-bold text-slate-900">{{ $rp($payment->amount) }}</td>
                                        <td class="adm-td"><x-admin.badge :tone="$payment->status->tone()" dot>{{ $payment->status->label() }}</x-admin.badge></td>
                                        <td class="adm-td text-xs text-slate-600">
                                            @if ($payment->verified_at)
                                                {{ $payment->verified_at->format('d M Y H:i') }}
                                                <span class="block text-slate-400">{{ $payment->verifier?->name ?? '-' }}</span>
                                            @else
                                                -
                                            @endif
                                            @if ($payment->receipt_number)
                                                <span class="block font-mono text-[10px] text-slate-400">{{ $payment->receipt_number }}</span>
                                            @endif
                                        </td>
                                        <td class="adm-td whitespace-nowrap text-right">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                @if ($payment->status === \App\Enums\PaymentStatus::Verified && $payment->receipt_number)
                                                    <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">
                                                        <x-admin.icon name="printer" class="h-3.5 w-3.5" /> Kuitansi PDF
                                                    </a>
                                                @endif
                                                @if ($payment->hasProof())
                                                    <a href="{{ route('files.payment', $payment) }}" target="_blank" rel="noopener" class="adm-btn-ghost adm-btn-sm">Bukti</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                        @include('livewire.admin.partials.per-page-select')
                        {{ $transactions->links() }}
                    </div>
                @endif
            </x-admin.card>
        @else
            <x-admin.alert type="warning" title="Bagian rincian pembayaran terkunci">
                Rincian pembayaran hanya dapat dibuka oleh pengguna dengan izin **Melihat data pembayaran** (`payments.view`).
            </x-admin.alert>
        @endif
    @endif

    @if ($tab === 'verifikasi')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Menunggu Verifikasi" :value="$verification['pending']" hint="Berkas terkirim belum diperiksa" icon="clock" tone="yellow" />
            <x-admin.stat label="Terverifikasi" :value="$verification['approved']" hint="Berkas diterima" icon="check-circle" tone="green" />
            <x-admin.stat label="Ditolak / Perlu Perbaikan" :value="$verification['rejected']" hint="Pendaftar diminta mengganti berkas" icon="x-circle" tone="red" />
            <x-admin.stat label="Belum Dikirim (Draf)" :value="$verification['draft']" hint="Baru tersimpan, belum diajukan" icon="document" tone="slate" />
        </div>

        <x-admin.card title="Rekap Verifikator" subtitle="Keputusan terakhir per berkas berdasarkan petugas yang memverifikasi." :padding="false">
            @if ($verification['by_officer']->isEmpty())
                <x-admin.empty-state icon="document-check" title="Belum ada verifikasi" description="Belum ada berkas yang diputuskan pada filter ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Petugas</th><th class="adm-th text-right">Disetujui</th><th class="adm-th text-right">Ditolak</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($verification['by_officer'] as $officer)
                                <tr class="adm-tr"><td class="adm-td font-semibold text-slate-900">{{ $officer['name'] }}</td><td class="adm-td text-right">{{ $officer['approved'] }}</td><td class="adm-td text-right">{{ $officer['rejected'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Riwayat Perubahan Status Berkas" subtitle="Versi berkas terbaru lebih dulu." :padding="false">
            @if ($verificationHistory->isEmpty())
                <x-admin.empty-state icon="document-check" title="Belum ada riwayat" description="Belum ada versi berkas pada filter ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Pendaftar</th><th class="adm-th">Dokumen</th><th class="adm-th">Status</th><th class="adm-th">Petugas</th><th class="adm-th">Waktu Verifikasi</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($verificationHistory as $version)
                                <tr class="adm-tr">
                                    <td class="adm-td font-semibold text-slate-900">{{ $version->application?->applicantName() }}</td>
                                    <td class="adm-td">{{ $version->requirement?->name ?? '-' }} <span class="text-slate-400">v{{ $version->version_number }}</span></td>
                                    <td class="adm-td"><x-admin.badge :tone="$version->status->tone()">{{ $version->status->label() }}</x-admin.badge></td>
                                    <td class="adm-td">{{ $version->verifier?->name ?? '—' }}</td>
                                    <td class="adm-td">{{ $version->verified_at?->format('d M Y H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    @include('livewire.admin.partials.per-page-select')
                    {{ $verificationHistory->links() }}
                </div>
            @endif
        </x-admin.card>
    @endif

    @if ($tab === 'ujian')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Peserta Terjadwal" :value="$exam['by_status']['scheduled'] ?? 0" hint="Penempatan aktif belum dihadiri" icon="calendar" tone="blue" />
            <x-admin.stat label="Hadir" :value="$exam['by_status']['attended'] ?? 0" hint="Tercatat mengikuti ujian" icon="check-circle" tone="green" />
            <x-admin.stat label="Tidak Hadir" :value="$exam['by_status']['absent'] ?? 0" hint="Tanpa keterangan kehadiran" icon="x-circle" tone="red" />
            <x-admin.stat label="Rata-rata Nilai Ujian" :value="$exam['exam_average'] !== null ? number_format((float) $exam['exam_average'], 1, ',', '.') : '—'" hint="Dari peserta hadir yang dinilai" icon="chart-bar" tone="violet" />
        </div>

        <x-admin.card title="Rata-rata Nilai yang Tercatat pada Hasil Seleksi" subtitle="Hanya nilai yang sudah tercatat di sistem; mekanisme penilaian mengikuti modul seleksi yang berjalan.">
            <div class="grid gap-4 sm:grid-cols-3">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ujian Tulis</p><p class="mt-1 text-xl font-black text-slate-900">{{ $exam['written_average'] !== null ? number_format((float) $exam['written_average'], 1, ',', '.') : '—' }}</p></div>
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wawancara</p><p class="mt-1 text-xl font-black text-slate-900">{{ $exam['interview_average'] !== null ? number_format((float) $exam['interview_average'], 1, ',', '.') : '—' }}</p></div>
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Akhir</p><p class="mt-1 text-xl font-black text-slate-900">{{ $exam['final_average'] !== null ? number_format((float) $exam['final_average'], 1, ',', '.') : '—' }}</p></div>
            </div>
        </x-admin.card>

        <x-admin.card title="Daftar Peserta Ujian" subtitle="Kehadiran dan nilai mengikuti penempatan sesi yang berjalan." :padding="false">
            @if ($participants->isEmpty())
                <x-admin.empty-state icon="clipboard" title="Belum ada peserta" description="Belum ada penempatan ujian pada filter ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Peserta</th><th class="adm-th">Program Studi</th><th class="adm-th">Gelombang</th><th class="adm-th">Jenis Ujian</th><th class="adm-th">Status</th><th class="adm-th text-right">Nilai</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($participants as $participant)
                                <tr class="adm-tr">
                                    <td class="adm-td font-semibold text-slate-900">{{ $participant->application?->applicantName() }}</td>
                                    <td class="adm-td">{{ $participant->application?->firstChoice?->name ?? '-' }}</td>
                                    <td class="adm-td">{{ $participant->application?->admissionWave?->name ?? '-' }}</td>
                                    <td class="adm-td">{{ $participant->exam_type->label() }}</td>
                                    <td class="adm-td"><x-admin.badge :tone="$participant->status->tone()">{{ $participant->status->label() }}</x-admin.badge></td>
                                    <td class="adm-td text-right font-bold">{{ $participant->score !== null ? number_format((float) $participant->score, 1, ',', '.') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    @include('livewire.admin.partials.per-page-select')
                    {{ $participants->links() }}
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Rekap Keputusan per Program Studi" :padding="false">
            @if ($graduationByProgram->isEmpty())
                <x-admin.empty-state icon="target" title="Belum ada data" description="Tidak ada pendaftar pada filter ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Program Studi</th><th class="adm-th text-right">Lulus</th><th class="adm-th text-right">Tidak Lulus</th><th class="adm-th text-right">Belum Diputuskan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($graduationByProgram as $row)
                                <tr class="adm-tr"><td class="adm-td">{{ $row['name'] }}</td><td class="adm-td text-right font-bold">{{ $row['passed'] }}</td><td class="adm-td text-right">{{ $row['failed'] }}</td><td class="adm-td text-right">{{ $row['undecided'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    @endif

    @if ($tab === 'kelulusan')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat label="Lulus" :value="$graduation['passed']" hint="Keputusan seleksi passed" icon="check-circle" tone="green" />
            <x-admin.stat label="Tidak Lulus" :value="$graduation['failed']" hint="Keputusan seleksi failed" icon="x-circle" tone="red" />
            <x-admin.stat label="Belum Memiliki Keputusan" :value="$graduation['undecided']" hint="Belum diputuskan atau pending" icon="clock" tone="yellow" />
            <x-admin.stat label="Sudah Daftar Ulang" value="—" hint="Belum tersedia di sistem" icon="receipt" tone="slate" />
        </div>

        <x-admin.alert type="info">
            Pencatatan **daftar ulang belum tersedia di sistem PMB**, sehingga jumlah dan persentase daftar ulang tidak ditampilkan. Konversi yang ditampilkan adalah kelulusan dari pendaftar ({{ $graduation['conversion_from_applicants'] }}%) dan dari peserta yang hadir ujian ({{ $graduation['conversion_from_examined'] }}% dari {{ $graduation['examined'] }} peserta hadir).
        </x-admin.alert>

        <x-admin.card title="Rekap Kelulusan per Program Studi" :padding="false">
            @if ($graduationByProgram->isEmpty())
                <x-admin.empty-state icon="target" title="Belum ada data" description="Tidak ada pendaftar pada filter ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead"><tr><th class="adm-th">Program Studi</th><th class="adm-th text-right">Total</th><th class="adm-th text-right">Lulus</th><th class="adm-th text-right">Tidak Lulus</th><th class="adm-th text-right">Belum Diputuskan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($graduationByProgram as $row)
                                <tr class="adm-tr">
                                    <td class="adm-td font-semibold text-slate-900">{{ $row['name'] }}</td>
                                    <td class="adm-td text-right">{{ $row['total'] }}</td>
                                    <td class="adm-td text-right font-bold">{{ $row['passed'] }}</td>
                                    <td class="adm-td text-right">{{ $row['failed'] }}</td>
                                    <td class="adm-td text-right">{{ $row['undecided'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    @endif

    @if ($tab === 'aktivitas')
        <div class="grid gap-4 xl:grid-cols-3">
            <x-admin.card title="Aktivitas Terbanyak" :padding="false">
                @if ($activityCounts->isEmpty())
                    <x-admin.empty-state icon="chart-bar" title="Belum ada aktivitas" description="Belum ada aktivitas pada filter ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="adm-table">
                            <thead class="adm-thead"><tr><th class="adm-th">Jenis Aktivitas</th><th class="adm-th text-right">Jumlah</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($activityCounts as $row)
                                    <tr class="adm-tr"><td class="adm-td font-mono text-xs">{{ $row->action }}</td><td class="adm-td text-right font-bold">{{ $row->total }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>

            <div class="xl:col-span-2">
                <x-admin.card title="Riwayat Aktivitas Panitia" subtitle="Aktivitas terkait pendaftar dalam filter. Nama pengguna, waktu, dan jenis aktivitas." :padding="false">
                    @if ($activities->isEmpty())
                        <x-admin.empty-state icon="clipboard" title="Belum ada aktivitas" description="Belum ada aktivitas terkait pendaftar pada filter ini." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="adm-table">
                                <thead class="adm-thead"><tr><th class="adm-th">Waktu</th><th class="adm-th">Pengguna</th><th class="adm-th">Aktivitas</th><th class="adm-th">Pendaftar</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($activities as $log)
                                        <tr class="adm-tr">
                                            <td class="adm-td whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                            <td class="adm-td font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                                            <td class="adm-td">
                                                <span class="font-mono text-xs">{{ $log->action }}</span>
                                                @if ($log->description)<span class="block text-xs font-normal text-slate-500">{{ $log->description }}</span>@endif
                                            </td>
                                            <td class="adm-td">{{ $log->application?->applicantName() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                            @include('livewire.admin.partials.per-page-select')
                            {{ $activities->links() }}
                        </div>
                    @endif
                </x-admin.card>
            </div>
        </div>
    @endif
</div>
