<div class="adm-page">
    <x-admin.page-header title="Referensi & Komisi" eyebrow="Komisi Referral PMB" subtitle="Kelola kategori pemberi referensi, aturan komisi, serta persetujuan dan pembayaran komisi yang lahir dari pembayaran pendaftaran terverifikasi." />

    @include('livewire.admin.referrals.partials.subnav')

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('commissions') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.card>
            <a href="{{ route('admin.referrals.index', ['status' => 'pending_approval']) }}#daftar-komisi" class="block">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Persetujuan</p>
                <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['pending_amount'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $totals['pending_count'] }} komisi belum disetujui</p>
                <p class="mt-1 text-[11px] font-semibold text-unmaris-blue">Buka antrean persetujuan →</p>
            </a>
        </x-admin.card>
        <x-admin.card>
            <a href="{{ route('admin.referrals.payouts.create') }}" class="block">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Siap Dibayarkan (Belum Masuk Batch)</p>
                <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['eligible_amount'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $totals['eligible_count'] }} komisi memenuhi syarat batch</p>
                <p class="mt-1 text-[11px] font-semibold text-unmaris-blue">Buat draft pembayaran →</p>
            </a>
        </x-admin.card>
        <x-admin.card>
            <a href="{{ route('admin.referrals.index', ['allocationStatus' => 'reserved']) }}#daftar-komisi" class="block">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dalam Batch Draft</p>
                <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['draft_amount'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $totals['draft_count'] }} komisi sedang ter-reservasi</p>
                <p class="mt-1 text-[11px] font-semibold text-unmaris-blue">Buka antrean batch →</p>
            </a>
        </x-admin.card>
        <x-admin.card>
            <a href="{{ route('admin.referrals.index', ['status' => 'paid']) }}#daftar-komisi" class="block">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sudah Dibayarkan</p>
                <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['paid_amount'], 0, ',', '.') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $totals['paid_count'] }} komisi selesai dibayarkan</p>
                <p class="mt-1 text-[11px] font-semibold text-unmaris-blue">Buka riwayat pembayaran →</p>
            </a>
        </x-admin.card>
    </div>

    <x-admin.card title="Daftar Komisi" subtitle="Komisi lahir otomatis setelah pembayaran pendaftaran terverifikasi dan tidak dapat dibuat ganda untuk satu pendaftaran." :padding="false">
        <div class="adm-toolbar scroll-mt-24" id="daftar-komisi">
            <div class="adm-filter sm:min-w-[240px] sm:flex-1">
                <label for="commission-search" class="sr-only">Cari komisi</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-admin.icon name="search" class="h-4 w-4" />
                    </span>
                    <input id="commission-search" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama pendaftar, pemberi referensi, atau nomor pendaftaran..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-48">
                <label for="commission-status" class="sr-only">Status komisi</label>
                <select id="commission-status" wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="commission-path" class="sr-only">Jalur</label>
                <select id="commission-path" wire:model.live="pathId" class="adm-select">
                    <option value="">Semua jalur</option>
                    @foreach ($paths as $path)
                        <option value="{{ $path->id }}">{{ $path->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-48">
                <label for="commission-category" class="sr-only">Kategori pemberi referensi</label>
                <select id="commission-category" wire:model.live="categoryId" class="adm-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-48">
                <label for="commission-referrer" class="sr-only">Referer</label>
                <select id="commission-referrer" wire:model.live="referrerId" class="adm-select">
                    <option value="">Semua referer</option>
                    @foreach ($referrers as $referrerOption)
                        <option value="{{ $referrerOption->id }}">{{ $referrerOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <label for="commission-period" class="sr-only">Periode penerimaan</label>
                <select id="commission-period" wire:model.live="periodId" class="adm-select">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name ?? ('Periode '.$period->id) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-48">
                <label for="commission-allocation" class="sr-only">Tahap batch</label>
                <select id="commission-allocation" wire:model.live="allocationStatus" class="adm-select">
                    <option value="">Semua tahap batch</option>
                    @foreach ($allocationStatuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">
                <x-admin.icon name="refresh" class="h-4 w-4" /> Reset
            </button>
        </div>

        <div class="border-b border-slate-100 px-5 py-3 text-xs leading-relaxed text-slate-600">
            <p><span class="font-semibold text-slate-800">Status komisi:</span> Menunggu Persetujuan → Disetujui → Sudah Dibayarkan / Dibatalkan. Penandaan “Siap Dibayarkan” bersifat opsional — komisi berstatus Disetujui maupun Siap Dibayarkan sama-sama dapat dimasukkan ke batch pembayaran.</p>
            <p class="mt-1"><span class="font-semibold text-slate-800">Tahap batch:</span> Belum masuk batch = belum berada dalam draft pembayaran · Dalam batch = terkunci dalam draft pembayaran bernomor batch · Sudah dibayar = batch telah lunas · Sedang direversal = batch asal sedang dikompensasi lewat reversal.</p>
        </div>

        @if ($cancellingId)
            <div class="border-b border-slate-100 bg-amber-50 px-5 py-4">
                <label class="adm-label" for="cancel-reason">Alasan Pembatalan Komisi</label>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                    <input id="cancel-reason" type="text" wire:model="cancelReason" class="adm-input flex-1" placeholder="Contoh: pembayaran pendaftaran dibatalkan / data referensi keliru">
                    <button type="button" wire:click="cancelCommission({{ $cancellingId }})" wire:loading.attr="disabled" class="adm-btn-danger">Konfirmasi Batalkan</button>
                    <button type="button" wire:click="$set('cancellingId', null)" class="adm-btn-secondary">Kembali</button>
                </div>
                @error('cancelReason') <span class="adm-error">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($commissions->isEmpty())
            <x-admin.empty-state icon="banknotes" title="Tidak ada komisi" description="Belum ada komisi yang tercatat dengan filter ini. Komisi muncul setelah pembayaran pendaftaran terverifikasi." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Pendaftar</th>
                            <th class="adm-th">Pemberi Referensi</th>
                            <th class="adm-th">Nominal</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($commissions as $commission)
                            <tr class="adm-tr" wire:key="commission-{{ $commission->id }}">
                            @php
                                $alloc = $commission->payoutAllocation;
                                $allocState = $alloc?->state;
                                $payLabel = match (true) {
                                    $allocState === 'paid_legacy' => 'Dibayar manual lama',
                                    $allocState === 'reserved' => 'Dalam batch '.($alloc->currentItem?->payout?->payout_number ?? '-').' (Draft)',
                                    $allocState === 'reversing' => 'Sedang direversal',
                                    $allocState === 'paid' => 'Sudah dibayar',
                                    default => $commission->status->value === 'paid' ? 'Dibayar manual lama' : 'Belum masuk batch',
                                };
                            @endphp
                                <td class="adm-td">
                                    <p class="font-semibold text-slate-900"><a href="{{ route('admin.referrals.commissions.show', $commission) }}" class="hover:text-unmaris-blue hover:underline">{{ $commission->application?->user?->name ?? '-' }}</a></p>
                                    <p class="text-xs text-slate-500">{{ $commission->application?->registration_number ?? '-' }} &middot; {{ $commission->admissionPath?->name ?? '-' }}</p>
                                </td>
                                <td class="adm-td">
                                    <p class="font-medium text-slate-800">{{ $commission->referrer_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $commission->referral_category_name ?? $commission->referralCategory?->name ?? '-' }}</p>
                                </td>
                                <td class="adm-td">
                                    <p class="font-bold text-slate-900">Rp {{ number_format((float) $commission->amount, 0, ',', '.') }}</p>
                                </td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="$commission->status->tone()" dot>{{ $commission->status->label() }}</x-admin.badge>
                                    <p class="mt-1 text-[11px] font-medium text-slate-500">{{ $payLabel }}</p>
                                    @if ($alloc?->is_anomalous)
                                        <x-admin.badge tone="red" class="mt-1">Anomali</x-admin.badge>
                                    @endif
                                    @if ($commission->status->value === 'paid')
                                        <p class="mt-1 text-[11px] text-slate-400">Dibayar {{ $commission->paid_at?->translatedFormat('d M Y') ?? '-' }} oleh {{ $commission->payer?->name ?? '-' }}</p>
                                    @elseif ($commission->status->value === 'cancelled')
                                        <p class="mt-1 max-w-[220px] text-[11px] text-slate-400">{{ $commission->cancellation_reason }}</p>
                                    @endif
                                </td>
                                <td class="adm-td">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        @if ($commission->status->value === 'pending_approval')
                                            <button type="button" wire:click="openConfirmCommission({{ $commission->id }}, 'approve')" class="adm-btn-primary adm-btn-sm">Setujui</button>
                                        @elseif ($commission->status->value === 'approved')
                                            <button type="button" wire:click="openConfirmCommission({{ $commission->id }}, 'ready')" class="adm-btn-secondary adm-btn-sm">Siap Dibayarkan</button>
                                        @endif
                                        @if (! in_array($commission->status->value, ['paid', 'cancelled']) && ! in_array($allocState, ['reserved', 'reversing']))
                                            <button type="button" wire:click="startCancel({{ $commission->id }})" class="adm-btn-danger-soft adm-btn-sm">Batalkan</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($commissions as $commission)
                    <div class="px-4 py-4" wire:key="commission-mobile-{{ $commission->id }}">
                        @php
                            $alloc = $commission->payoutAllocation;
                            $allocState = $alloc?->state;
                            $payLabel = match (true) {
                                $allocState === 'paid_legacy' => 'Dibayar manual lama',
                                $allocState === 'reserved' => 'Dalam batch '.($alloc->currentItem?->payout?->payout_number ?? '-').' (Draft)',
                                $allocState === 'reversing' => 'Sedang direversal',
                                $allocState === 'paid' => 'Sudah dibayar',
                                default => $commission->status->value === 'paid' ? 'Dibayar manual lama' : 'Belum masuk batch',
                            };
                        @endphp
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $commission->application?->user?->name ?? '-' }}</p>
                                <p class="truncate text-xs text-slate-500"><a href="{{ route('admin.referrals.commissions.show', $commission) }}" class="font-medium text-slate-700 hover:text-unmaris-blue hover:underline">{{ $commission->referrer_name }}</a> &middot; {{ $commission->referral_category_name ?? '-' }}</p>
                            </div>
                            <x-admin.badge :tone="$commission->status->tone()" dot>{{ $commission->status->label() }}</x-admin.badge>
                        </div>
                        <p class="mt-2 text-sm font-bold text-slate-900">Rp {{ number_format((float) $commission->amount, 0, ',', '.') }}</p>
                        <p class="mt-0.5 text-[11px] font-medium text-slate-500">{{ $payLabel }}@if ($alloc?->is_anomalous) &middot; <span class="font-bold text-red-600">Anomali</span>@endif</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @if ($commission->status->value === 'pending_approval')
                                <button type="button" wire:click="openConfirmCommission({{ $commission->id }}, 'approve')" class="adm-btn-primary adm-btn-sm">Setujui</button>
                            @elseif ($commission->status->value === 'approved')
                                <button type="button" wire:click="openConfirmCommission({{ $commission->id }}, 'ready')" class="adm-btn-secondary adm-btn-sm">Siap Dibayarkan</button>
                            @endif
                            @if (! in_array($commission->status->value, ['paid', 'cancelled']) && ! in_array($allocState, ['reserved', 'reversing']))
                                <button type="button" wire:click="startCancel({{ $commission->id }})" class="adm-btn-danger-soft adm-btn-sm">Batalkan</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                @include('livewire.admin.partials.per-page-select')
                {{ $commissions->links() }}
            </div>
        @endif
    </x-admin.card>

    <x-admin.confirm-modal
        :show="$confirmingCommissionId !== null"
        :title="$confirmKind === 'ready' ? 'Tandai Siap Dibayarkan' : 'Setujui Komisi'"
        :identity="$confirmIdentity"
        :consequence="$confirmKind === 'ready'
            ? 'Status komisi akan berubah menjadi Siap Dibayarkan. Penandaan ini opsional: komisi berstatus Disetujui pun sudah dapat dimasukkan ke batch pembayaran. Tindakan ini tidak membayar komisi.'
            : 'Status komisi akan berubah dari Menunggu Persetujuan menjadi Disetujui. Komisi dapat dimasukkan ke batch pembayaran baik berstatus Disetujui maupun setelah ditandai Siap Dibayarkan. Komisi tetap belum dibayarkan.'"
        :confirm-label="$confirmKind === 'ready' ? 'Tandai Siap Dibayarkan' : 'Setujui Komisi'"
        confirm-action="confirmCommission"
        error-key="commissions" />
</div>
