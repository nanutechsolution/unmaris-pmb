<div class="adm-page">
    <x-admin.page-header title="Rekonsiliasi Ledger Komisi" eyebrow="Referensi & Komisi" subtitle="Periksa dan perbaiki allocation berdasarkan ledger payout. Ledger, item, dan status komisi tidak pernah diubah oleh halaman ini.">
        <x-slot:actions>
            <button type="button" wire:click="runReadOnly" wire:loading.attr="disabled" class="adm-btn-primary">Periksa Rekonsiliasi</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.referrals.index') }}" class="adm-btn-secondary adm-btn-sm">Daftar Komisi</a>
        <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary adm-btn-sm">Batch Pembayaran</a>
        <span class="adm-btn-primary adm-btn-sm">Rekonsiliasi</span>
        <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary adm-btn-sm">Pemetaan Referer Lama</a>
    </div>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('reconcile') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    @if ($report)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diperiksa</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['total'] ?? 0 }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Mode {{ $report['mode'] === 'write' ? 'perbaikan' : 'read-only' }} · {{ $lastRunAt ? \Illuminate\Support\Carbon::parse($lastRunAt)->translatedFormat('d M Y H:i:s') : '-' }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Konsisten</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['consistent'] ?? 0 }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Allocation sesuai derivasi ledger</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Perlu Perbaikan</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['mismatched'] ?? 0 }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Allocation berbeda dari ledger</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-900">Diperbaiki</p>
                <p class="mt-1 text-2xl font-black text-slate-900">{{ $report['repaired'] ?? 0 }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Pada mode perbaikan terakhir</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Anomali</p>
                <p class="mt-1 text-2xl font-black text-red-700">{{ $report['anomalous'] ?? 0 }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Memerlukan pemeriksaan manual</p>
            </x-admin.card>
        </div>

        <x-admin.card title="Perbaikan Allocation" subtitle="Hanya allocation yang ditulis. Ledger payout, item, dan status komisi tidak berubah.">
            <p class="text-sm text-slate-600">Jalankan perbaikan hanya setelah memeriksa hasil read-only di bawah. Anomalus tidak diperbaiki otomatis dan tetap ditandai untuk pemeriksaan manual.</p>
            <button type="button" wire:click="runWrite" wire:loading.attr="disabled" wire:confirm="Perbaiki allocation berdasarkan derivasi ledger? Hanya tabel allocation yang akan diperbarui." class="adm-btn-danger mt-4">
                Perbaiki Allocation
            </button>
        </x-admin.card>

        <x-admin.card title="Temuan Rekonsiliasi" subtitle="Allocation aktual dibandingkan dengan hasil derivasi ledger per komisi." :padding="false">
            @if (empty($details))
                <x-admin.empty-state icon="check-circle" title="Semua allocation konsisten" description="Tidak ditemukan perbedaan antara allocation dan derivasi ledger pada pemeriksaan terakhir." />
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="adm-table">
                        <thead class="adm-thead">
                            <tr>
                                <th class="adm-th">Komisi</th>
                                <th class="adm-th">Allocation Aktual</th>
                                <th class="adm-th">Seharusnya (Ledger)</th>
                                <th class="adm-th">Dasar Ledger</th>
                                <th class="adm-th">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($details as $detail)
                                @php
                                    $commission = $commissionsById->get($detail['commission_id']);
                                    $expectedItem = $detail['expected']['current_payout_item_id'] ?? $detail['expected']['pending_reversal_item_id'] ?? null;
                                @endphp
                                <tr class="adm-tr" wire:key="recon-{{ $detail['commission_id'] }}">
                                    <td class="adm-td">
                                        <p class="font-semibold text-slate-900">{{ $commission?->application?->user?->name ?? ('Komisi #'.$detail['commission_id']) }}</p>
                                        <p class="text-xs text-slate-500">{{ $commission?->application?->registration_number ?? '-' }}</p>
                                        @if ($detail['expected']['is_anomalous'])
                                            <x-admin.badge tone="red" class="mt-1">Anomali</x-admin.badge>
                                        @endif
                                        @if (($detail['expected']['state'] ?? null) === 'paid_legacy')
                                            <x-admin.badge tone="slate" class="mt-1">Legacy</x-admin.badge>
                                        @endif
                                    </td>
                                    <td class="adm-td text-slate-600">
                                        @if ($detail['missing'])
                                            <span class="font-bold text-red-700">Allocation hilang</span>
                                        @else
                                            {{ $detail['actual']['state'] }}
                                            @if ($detail['actual']['current_payout_item_id'])
                                                <p class="text-xs text-slate-500">Item #{{ $detail['actual']['current_payout_item_id'] }} ({{ $payoutNumberByItemId[$detail['actual']['current_payout_item_id']] ?? '-' }})</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="adm-td font-semibold text-slate-900">
                                        {{ $detail['expected']['state'] }}
                                        @if ($expectedItem)
                                            <p class="text-xs font-normal text-slate-500">Item #{{ $expectedItem }} ({{ $payoutNumberByItemId[$expectedItem] ?? '-' }})</p>
                                        @endif
                                    </td>
                                    <td class="adm-td text-xs text-slate-500">
                                        {{ $detail['expected']['current_payout_item_id'] ? 'Item efektif #'.$detail['expected']['current_payout_item_id'] : 'Tidak ada item efektif' }}
                                        @if ($detail['expected']['pending_reversal_item_id'])
                                            <br>Reversal berjalan #{{ $detail['expected']['pending_reversal_item_id'] }}
                                        @endif
                                    </td>
                                    <td class="adm-td max-w-xs text-xs text-slate-600">{{ $detail['expected']['anomaly_note'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-slate-100 md:hidden">
                    @foreach ($details as $detail)
                        @php
                            $commission = $commissionsById->get($detail['commission_id']);
                            $expectedItem = $detail['expected']['current_payout_item_id'] ?? $detail['expected']['pending_reversal_item_id'] ?? null;
                        @endphp
                        <div class="px-4 py-4 text-sm" wire:key="recon-mobile-{{ $detail['commission_id'] }}">
                            <p class="font-semibold text-slate-900">{{ $commission?->application?->user?->name ?? ('Komisi #'.$detail['commission_id']) }} <span class="font-normal text-slate-500">· {{ $commission?->application?->registration_number ?? '-' }}</span></p>
                            <p class="mt-1 text-xs text-slate-600">
                                Aktual: {{ $detail['missing'] ? 'Allocation hilang' : $detail['actual']['state'] }}
                                → Seharusnya: <strong>{{ $detail['expected']['state'] }}</strong>
                                @if ($expectedItem) (item #{{ $expectedItem }} · {{ $payoutNumberByItemId[$expectedItem] ?? '-' }}) @endif
                            </p>
                            @if ($detail['expected']['anomaly_note'])
                                <p class="mt-1 text-xs text-red-700">{{ $detail['expected']['anomaly_note'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>
    @else
        <x-admin.card title="Belum Diperiksa" subtitle="Pemeriksaan read-only tidak menulis perubahan apa pun ke database.">
            <p class="text-sm text-slate-600">Tekan “Periksa Rekonsiliasi” untuk menjalankan pemeriksaan allocation terhadap ledger saat ini tanpa mengubah data.</p>
        </x-admin.card>
    @endif

    <x-admin.card title="Data Legacy (paid_legacy)" subtitle="Komisi yang sudah dibayar manual sebelum ledger payout. Daftar ini read-only; penyelesaian masternya mengikuti alur pemetaan yang sudah ada." :padding="false">
        @if ($legacyCommissions->isEmpty())
            <x-admin.empty-state icon="check-circle" title="Tidak ada paid_legacy" description="Tidak ditemukan komisi pada lane pembayaran manual lama yang belum terpetakan." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($legacyCommissions as $legacy)
                    <div class="flex flex-col gap-1 px-5 py-3 text-sm sm:flex-row sm:items-center sm:justify-between" wire:key="legacy-{{ $legacy->id }}">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $legacy->application?->user?->name ?? '-' }} <span class="font-normal text-slate-500">· {{ $legacy->application?->registration_number ?? '-' }}</span></p>
                            <p class="text-xs text-slate-500">{{ $legacy->referrer_name }} · Rp {{ number_format((float) $legacy->amount, 0, ',', '.') }} · dibayar manual lama</p>
                        </div>
                        <x-admin.badge tone="slate">paid_legacy</x-admin.badge>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Anomali yang Memerlukan Pemeriksaan Manual" subtitle="Anomali tidak diperbaiki otomatis; ledger tidak diubah oleh reconciliation.">
        @php
            $anomalies = $report ? collect($report['details'] ?? [])->filter(fn ($d) => $d['expected']['is_anomalous'] ?? false) : collect();
        @endphp
        @if ($anomalies->isEmpty())
            <p class="py-4 text-center text-sm text-slate-500">Tidak ada anomali pada pemeriksaan terakhir.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($anomalies as $detail)
                    @php $commission = $commissionsById->get($detail['commission_id']); @endphp
                    <div class="px-5 py-3 text-sm" wire:key="anomaly-{{ $detail['commission_id'] }}">
                        <p class="font-semibold text-slate-900">{{ $commission?->application?->user?->name ?? ('Komisi #'.$detail['commission_id']) }} <span class="font-normal text-slate-500">· {{ $commission?->application?->registration_number ?? '-' }}</span></p>
                        <p class="mt-0.5 text-xs text-red-700">{{ $detail['expected']['anomaly_note'] ?? 'Anomali terdeteksi oleh derivasi ledger.' }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>
</div>
