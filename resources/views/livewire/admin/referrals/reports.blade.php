<div class="adm-page">
    <x-admin.page-header title="Laporan Komisi Referer" eyebrow="Referensi & Komisi" subtitle="Angka transaksi dihitung dari item ledger; legacy manual bersih ditampilkan terpisah dan tidak masuk Net Ledger.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.reports.export', array_filter(['format' => 'xlsx', 'period_id' => $periodId, 'referrer_id' => $referrerId, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'kind' => $txKind, 'status' => $txStatus, 'search' => $txSearch])) }}" class="adm-btn-secondary">Unduh Excel</a>
            <a href="{{ route('admin.referrals.reports.export', array_filter(['format' => 'csv', 'period_id' => $periodId, 'referrer_id' => $referrerId, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'kind' => $txKind, 'status' => $txStatus, 'search' => $txSearch])) }}" class="adm-btn-secondary">Unduh CSV</a>
            <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary">Batch Pembayaran</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.referrals.index') }}" class="adm-btn-secondary adm-btn-sm">Daftar Komisi</a>
        <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary adm-btn-sm">Batch Pembayaran</a>
        <span class="adm-btn-primary adm-btn-sm">Laporan</span>
        <a href="{{ route('admin.referrals.reconciliation') }}" class="adm-btn-secondary adm-btn-sm">Rekonsiliasi</a>
        <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary adm-btn-sm">Pemetaan Referer Lama</a>
    </div>

    <x-admin.card title="Filter Laporan" subtitle="Filter periode dan referer berlaku untuk metrik commission dan ledger. Rentang tanggal berlaku untuk transaksi berdasarkan tanggal pembayaran.">
        <div class="flex flex-wrap items-end gap-3">
            <div class="adm-filter sm:w-52">
                <label class="adm-label" for="report-period">Periode penerimaan</label>
                <select id="report-period" wire:model.live="periodId" class="adm-select">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name ?? ('Periode '.$period->id) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-52">
                <label class="adm-label" for="report-referrer">Referer</label>
                <select id="report-referrer" wire:model.live="referrerId" class="adm-select">
                    <option value="">Semua referer</option>
                    @foreach ($referrers as $referrerOption)
                        <option value="{{ $referrerOption->id }}">{{ $referrerOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-40">
                <label class="adm-label" for="report-from">Tanggal bayar dari</label>
                <input id="report-from" type="date" wire:model.live="dateFrom" class="adm-input">
            </div>
            <div class="adm-filter sm:w-40">
                <label class="adm-label" for="report-to">Tanggal bayar sampai</label>
                <input id="report-to" type="date" wire:model.live="dateTo" class="adm-input">
            </div>
            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">Reset Filter</button>
        </div>
    </x-admin.card>

    <div>
        <h2 class="mb-3 text-base font-bold text-slate-900">Ringkasan Operasional</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Persetujuan</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['awaiting_approval']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($report['operational']['awaiting_approval']['total']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Disetujui &amp; Belum Dibayar</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['approved_unpaid']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($report['operational']['approved_unpaid']['total']) }} · siap dibayarkan {{ $report['operational']['ready_to_pay']['count'] }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Siap Dibayarkan (Eligible)</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['eligible']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($report['operational']['eligible']['total']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Direservasi dalam Draft</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['reserved']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($report['operational']['reserved_items']['total']) }} dari {{ $report['operational']['reserved_items']['count'] }} item draft</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sedang Direversal</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['reversing']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Pembayaran asal tetap efektif selama reversal draft</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cancelled</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['operational']['cancelled']['count'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Di luar total belum dibayar</p>
            </x-admin.card>
        </div>
    </div>

    <div>
        <h2 class="mb-3 text-base font-bold text-slate-900">Ringkasan Ledger (berdasarkan item)</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gross Ledger Normal</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($report['ledger']['gross_normal']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gross Ledger Legacy Tersintesis</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($report['ledger']['gross_legacy']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Gross Ledger</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($report['ledger']['gross_total']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reversal Ledger</p>
                <p class="mt-1 text-2xl font-black text-red-700">{{ $formatRupiah($report['ledger']['reversal_signed']) }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Net Ledger</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($report['ledger']['net']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Gross + reversal; belum termasuk legacy manual belum terledger</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Legacy Manual Belum Teratribusi</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($report['legacy']['unattributed_clean']['total']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $report['legacy']['unattributed_clean']['count'] }} komisi · terpisah dari Net Ledger</p>
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Per Referer" subtitle="Identitas transaksi memakai referrer_id item; label memakai snapshot item terbaru referer tersebut." :padding="false">
        @if (empty($report['per_referrer']))
            <x-admin.empty-state icon="banknotes" title="Tidak ada transaksi" description="Tidak ada item ledger pada filter ini." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Referer</th>
                            <th class="adm-th">Gross Normal</th>
                            <th class="adm-th">Gross Legacy</th>
                            <th class="adm-th">Reversal</th>
                            <th class="adm-th">Net Ledger</th>
                            <th class="adm-th">Item</th>
                            <th class="adm-th">Anomali</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($report['per_referrer'] as $row)
                            <tr class="adm-tr" wire:key="per-referrer-{{ $row['referrer_id'] }}">
                                <td class="adm-td font-semibold text-slate-900">{{ $row['referrer_name'] }}</td>
                                <td class="adm-td">{{ $formatRupiah($row['gross_normal']) }}</td>
                                <td class="adm-td">{{ $formatRupiah($row['gross_legacy']) }}</td>
                                <td class="adm-td text-red-700">{{ $row['reversal_abs'] === '0' ? $formatRupiah('0') : '−'.$formatRupiah($row['reversal_abs']) }}</td>
                                <td class="adm-td font-bold text-slate-900">{{ $formatRupiah($row['net']) }}</td>
                                <td class="adm-td">{{ $row['item_count'] }}</td>
                                <td class="adm-td">
                                    @if ($row['anomaly_count'] > 0)
                                        <x-admin.badge tone="red">{{ $row['anomaly_count'] }} anomali</x-admin.badge>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($report['per_referrer'] as $row)
                    <div class="px-4 py-3 text-sm" wire:key="per-referrer-mobile-{{ $row['referrer_id'] }}">
                        <p class="font-semibold text-slate-900">{{ $row['referrer_name'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Net {{ $formatRupiah($row['net']) }} · {{ $row['item_count'] }} item @if ($row['anomaly_count'] > 0) · <span class="font-bold text-red-600">{{ $row['anomaly_count'] }} anomali</span>@endif</p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Per Periode Penerimaan" subtitle="Item dikelompokkan melalui commission ke periode penerimaan pendaftarnya." :padding="false">
        @if (empty($report['per_period']))
            <x-admin.empty-state icon="banknotes" title="Tidak ada transaksi" description="Tidak ada item ledger pada filter ini." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Periode</th>
                            <th class="adm-th">Gross Normal</th>
                            <th class="adm-th">Gross Legacy</th>
                            <th class="adm-th">Reversal</th>
                            <th class="adm-th">Net Ledger</th>
                            <th class="adm-th">Item</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($report['per_period'] as $row)
                            <tr class="adm-tr" wire:key="per-period-{{ $row['period_id'] ?? 'unknown' }}">
                                <td class="adm-td font-semibold text-slate-900">{{ $row['period_name'] }}</td>
                                <td class="adm-td">{{ $formatRupiah($row['gross_normal']) }}</td>
                                <td class="adm-td">{{ $formatRupiah($row['gross_legacy']) }}</td>
                                <td class="adm-td text-red-700">{{ $row['reversal_abs'] === '0' ? $formatRupiah('0') : '−'.$formatRupiah($row['reversal_abs']) }}</td>
                                <td class="adm-td font-bold text-slate-900">{{ $formatRupiah($row['net']) }}</td>
                                <td class="adm-td">{{ $row['item_count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($report['per_period'] as $row)
                    <div class="px-4 py-3 text-sm" wire:key="per-period-mobile-{{ $row['period_id'] ?? 'unknown' }}">
                        <p class="font-semibold text-slate-900">{{ $row['period_name'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Net {{ $formatRupiah($row['net']) }} · {{ $row['item_count'] }} item</p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Legacy dan Anomali" subtitle="Legacy manual bersih terpisah dari anomali; nominal anomali hanya untuk investigasi dan tidak masuk total bersih.">
        <p class="text-sm text-slate-600">Legacy manual belum teratribusi bersih: <strong class="text-slate-900">{{ $report['legacy']['unattributed_clean']['count'] }} komisi · {{ $formatRupiah($report['legacy']['unattributed_clean']['total']) }}</strong> (di luar Net Ledger). Anomali tersimpan pada allocation: <strong class="text-slate-900">{{ $report['stored_anomaly_count'] }}</strong>.</p>
        @if (empty($report['anomalies']))
            <p class="mt-3 text-sm text-slate-500">Tidak ada komisi anomalus pada cakupan filter ini menurut derivasi reconciler.</p>
        @else
            <div class="mt-3 divide-y divide-slate-100">
                @foreach ($report['anomalies'] as $anomaly)
                    <div class="py-3 text-sm" wire:key="report-anomaly-{{ $anomaly['commission_id'] }}">
                        <p class="font-semibold text-slate-900">
                            {{ $anomaly['registration_number'] ?? ('Komisi #'.$anomaly['commission_id']) }}
                            <span class="font-normal text-slate-500">· {{ $anomaly['referrer_name'] ?? 'Referer belum tertaut' }} · {{ $formatRupiah($anomaly['amount']) }} · derivasi: {{ $anomaly['derived_state'] }}</span>
                        </p>
                        <p class="mt-0.5 text-xs text-red-700">{{ $anomaly['note'] ?? 'Anomali terdeteksi oleh derivasi ledger.' }}</p>
                    </div>
                @endforeach
            </div>
        @endif
        <a href="{{ route('admin.referrals.reconciliation') }}" class="adm-btn-secondary adm-btn-sm mt-4 inline-flex">Buka Halaman Rekonsiliasi</a>
    </x-admin.card>

    <x-admin.card title="Riwayat Transaksi Ledger" subtitle="Total hitung item dibandingkan dengan total header tersimpan pada setiap batch." :padding="false">
        <div class="adm-toolbar">
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="setTxKind('payment')" class="{{ $txKind === 'payment' ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">Pembayaran</button>
                <button type="button" wire:click="setTxKind('reversal')" class="{{ $txKind === 'reversal' ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">Reversal</button>
                <button type="button" wire:click="setTxKind('')" class="{{ $txKind === '' ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">Semua</button>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="tx-status" class="sr-only">Status transaksi</label>
                <select id="tx-status" wire:model.live="txStatus" class="adm-select">
                    <option value="">Semua status</option>
                    <option value="draft">Draft</option>
                    <option value="paid">Lunas</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="adm-filter sm:min-w-[200px] sm:flex-1">
                <label for="tx-search" class="sr-only">Cari nomor atau referer</label>
                <input id="tx-search" type="search" wire:model.live.debounce.400ms="txSearch" class="adm-input" placeholder="Nomor batch atau referer...">
            </div>
        </div>

        @if ($transactions->isEmpty())
            <x-admin.empty-state icon="banknotes" title="Tidak ada transaksi" description="Tidak ada batch ledger yang sesuai dengan filter ini." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Nomor Batch</th>
                            <th class="adm-th">Jenis</th>
                            <th class="adm-th">Referer</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th">Tanggal Bayar</th>
                            <th class="adm-th">Metode</th>
                            <th class="adm-th">Total Header</th>
                            <th class="adm-th">Total Item</th>
                            <th class="adm-th">Penanda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($transactions as $payout)
                            <tr class="adm-tr" wire:key="tx-{{ $payout->id }}">
                                <td class="adm-td">
                                    <a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="font-semibold text-slate-900 underline-offset-2 hover:underline">{{ $payout->payout_number }}</a>
                                    @if ($payout->is_legacy)
                                        <x-admin.badge tone="slate" class="mt-1">Legacy</x-admin.badge>
                                    @endif
                                </td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="$payout->kind === 'reversal' ? 'amber' : 'blue'">{{ $payout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }}</x-admin.badge>
                                </td>
                                <td class="adm-td font-medium text-slate-800">{{ $payout->referrer_name_snapshot }}</td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="match ($payout->status) { 'paid' => 'green', 'cancelled' => 'red', default => 'amber' }" dot>
                                        {{ match ($payout->status) { 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', default => 'Draft' } }}
                                    </x-admin.badge>
                                </td>
                                <td class="adm-td text-slate-600">{{ $payout->paid_at?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td class="adm-td text-slate-600">{{ $payout->payment_method_name_snapshot ?? $payout->paymentMethod?->name ?? 'Metode tidak tercatat (legacy)' }}</td>
                                <td class="adm-td">{{ $formatRupiah($payout->total_amount) }}</td>
                                <td class="adm-td font-semibold text-slate-900">{{ $formatRupiah($payout->getAttribute('computed_total')) }}</td>
                                <td class="adm-td">
                                    @if ($payout->getAttribute('header_mismatch'))
                                        <x-admin.badge tone="red">Total tidak konsisten</x-admin.badge>
                                    @endif
                                    @if ($payout->getAttribute('snapshot_mismatch'))
                                        <x-admin.badge tone="red">Snapshot berbeda</x-admin.badge>
                                    @endif
                                    @if (! $payout->getAttribute('header_mismatch') && ! $payout->getAttribute('snapshot_mismatch'))
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($transactions as $payout)
                    <div class="px-4 py-3 text-sm" wire:key="tx-mobile-{{ $payout->id }}">
                        <p class="font-semibold text-slate-900">
                            <a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="underline-offset-2 hover:underline">{{ $payout->payout_number }}</a>
                            <span class="font-normal text-slate-500">· {{ $payout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }} · {{ $payout->referrer_name_snapshot }}</span>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Header {{ $formatRupiah($payout->total_amount) }}
                            · Item {{ $formatRupiah($payout->getAttribute('computed_total')) }}
                            @if ($payout->getAttribute('header_mismatch')) <span class="font-bold text-red-600">· Total tidak konsisten</span>@endif
                            @if ($payout->getAttribute('snapshot_mismatch')) <span class="font-bold text-red-600">· Snapshot berbeda</span>@endif
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="border-t border-slate-100 px-4 py-3">
            {{ $transactions->links() }}
        </div>
    </x-admin.card>
</div>
