<div class="adm-page">
    <x-admin.page-header title="Pembayaran Komisi Referer" eyebrow="Referensi & Komisi" subtitle="Batch pembayaran per referer dan batch reversal sebagai transaksi kompensasi yang tercatat.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.payouts.create') }}" class="adm-btn-primary">Buat Draft Pembayaran</a>
        </x-slot:actions>
    </x-admin.page-header>

    @include('livewire.admin.referrals.partials.subnav')

    <div class="flex flex-wrap gap-2" role="group" aria-label="Jenis batch">
        <button type="button" wire:click="$set('kindTab', 'payment')" aria-pressed="{{ $kindTab === 'payment' ? 'true' : 'false' }}" class="{{ $kindTab === 'payment' ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">Pembayaran</button>
        <button type="button" wire:click="$set('kindTab', 'reversal')" aria-pressed="{{ $kindTab === 'reversal' ? 'true' : 'false' }}" class="{{ $kindTab === 'reversal' ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm">Reversal</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $kindTab === 'reversal' ? 'Draft Reversal' : 'Draft' }}</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $totals['draft']->c }} batch</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($totals['draft']->s) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $kindTab === 'reversal' ? 'Lunas Reversal' : 'Lunas' }}</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $totals['paid']->c }} batch</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($totals['paid']->s) }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $kindTab === 'reversal' ? 'Dibatalkan Reversal' : 'Dibatalkan' }}</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $totals['cancelled']->c }} batch</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($totals['cancelled']->s) }}</p>
        </x-admin.card>
    </div>

    @if ($kindTab === 'reversal')
        <p class="text-xs text-slate-500">Nominal pada tab Reversal adalah lawan (kompensasi) dari pembayaran asal yang tetap tercatat lunas.</p>
    @endif

    <x-admin.card title="Daftar Batch" subtitle="Batch legacy berasal dari pembayaran manual lama dan bersifat read-only." :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[220px] sm:flex-1">
                <label for="payout-search" class="sr-only">Cari nomor batch atau referer</label>
                <input id="payout-search" type="search" wire:model.live.debounce.400ms="search" class="adm-input" placeholder="Nomor batch atau nama referer...">
            </div>
            <div class="adm-filter sm:w-40">
                <label for="payout-status" class="sr-only">Status batch</label>
                <select id="payout-status" wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    <option value="draft">Draft</option>
                    <option value="paid">Lunas</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="payout-referrer" class="sr-only">Referer</label>
                <select id="payout-referrer" wire:model.live="referrerId" class="adm-select">
                    <option value="">Semua referer</option>
                    @foreach ($referrers as $referrerOption)
                        <option value="{{ $referrerOption->id }}">{{ $referrerOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="payout-period" class="sr-only">Periode penerimaan</label>
                <select id="payout-period" wire:model.live="periodId" class="adm-select">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name ?? ('Periode '.$period->id) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="payout-method" class="sr-only">Metode pembayaran</label>
                <select id="payout-method" wire:model.live="methodId" class="adm-select">
                    <option value="">Semua metode</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}">{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-40">
                <label for="payout-from" class="sr-only">Tanggal mulai</label>
                <input id="payout-from" type="date" wire:model.live="dateFrom" class="adm-input">
            </div>
            <div class="adm-filter sm:w-40">
                <label for="payout-to" class="sr-only">Tanggal selesai</label>
                <input id="payout-to" type="date" wire:model.live="dateTo" class="adm-input">
            </div>
            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">Reset</button>
        </div>

        @if ($payouts->isEmpty())
            <x-admin.empty-state icon="banknotes" title="Tidak ada batch" description="Belum ada batch pembayaran dengan filter ini." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Nomor Batch</th>
                            <th class="adm-th">Referer</th>
                            <th class="adm-th">Jenis</th>
                            <th class="adm-th">Jumlah Komisi</th>
                            <th class="adm-th">Total</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th">Metode</th>
                            <th class="adm-th">Tanggal Bayar</th>
                            <th class="adm-th">Petugas</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($payouts as $payout)
                            <tr class="adm-tr" wire:key="payout-{{ $payout->id }}">
                                <td class="adm-td">
                                    <a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="font-semibold text-slate-900 underline-offset-2 hover:underline">{{ $payout->payout_number }}</a>
                                    @if ($payout->is_legacy)
                                        <x-admin.badge tone="slate" class="mt-1">Legacy</x-admin.badge>
                                    @endif
                                </td>
                                <td class="adm-td font-medium text-slate-800">{{ $payout->referrer_name_snapshot }}</td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="$payout->kind === 'reversal' ? 'amber' : 'blue'">{{ $payout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }}</x-admin.badge>
                                </td>
                                <td class="adm-td">{{ $payout->items_count }}</td>
                                <td class="adm-td font-bold text-slate-900">{{ $formatRupiah($payout->total_amount) }}</td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="match ($payout->status) { 'paid' => 'green', 'cancelled' => 'red', default => 'amber' }" dot>
                                        {{ match ($payout->status) { 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', default => 'Draft' } }}
                                    </x-admin.badge>
                                </td>
                                <td class="adm-td text-slate-600">{{ $payout->payment_method_name_snapshot ?? $payout->paymentMethod?->name ?? 'Metode tidak tercatat (legacy)' }}</td>
                                <td class="adm-td text-slate-600">{{ $payout->paid_at?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td class="adm-td text-xs text-slate-500">
                                    <p>Pembuat: {{ $payout->creator?->name ?? '-' }}</p>
                                    <p>Penyelesai: {{ $payout->payer?->name ?? '-' }}</p>
                                </td>
                                <td class="adm-td text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="adm-btn-secondary adm-btn-sm">Lihat Detail</a>
                                        @if ($payout->kind === 'payment' && $payout->status === 'paid')
                                            <a href="{{ route('admin.referrals.payouts.show', $payout) }}#reversal-panel" class="adm-btn-danger-soft adm-btn-sm">
                                                {{ $payout->reversalPayouts->isNotEmpty() ? 'Lihat Reversal' : 'Buat Reversal' }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($payouts as $payout)
                    <div class="px-4 py-4" wire:key="payout-mobile-{{ $payout->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900"><a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="underline-offset-2 hover:underline">{{ $payout->payout_number }}</a>@if ($payout->is_legacy) <span class="text-xs font-normal text-slate-400">· Legacy</span>@endif</p>
                                <p class="truncate text-xs text-slate-500">{{ $payout->referrer_name_snapshot }} · {{ $payout->items_count }} komisi</p>
                            </div>
                            <x-admin.badge :tone="match ($payout->status) { 'paid' => 'green', 'cancelled' => 'red', default => 'amber' }" dot>
                                {{ match ($payout->status) { 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', default => 'Draft' } }}
                            </x-admin.badge>
                        </div>
                        <p class="mt-2 text-sm font-bold text-slate-900">{{ $formatRupiah($payout->total_amount) }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $payout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }} · {{ $payout->payment_method_name_snapshot ?? $payout->paymentMethod?->name ?? 'Metode tidak tercatat (legacy)' }} · {{ $payout->paid_at?->translatedFormat('d M Y') ?? '-' }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <a href="{{ route('admin.referrals.payouts.show', $payout) }}" class="adm-btn-secondary adm-btn-sm inline-flex">Lihat Detail</a>
                            @if ($payout->kind === 'payment' && $payout->status === 'paid')
                                <a href="{{ route('admin.referrals.payouts.show', $payout) }}#reversal-panel" class="adm-btn-danger-soft adm-btn-sm inline-flex">
                                    {{ $payout->reversalPayouts->isNotEmpty() ? 'Lihat Reversal' : 'Buat Reversal' }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
            @include('livewire.admin.partials.per-page-select')
            {{ $payouts->links() }}
        </div>
    </x-admin.card>
</div>
