<div class="adm-page">
    <x-admin.page-header title="Referensi & Komisi" eyebrow="Komisi Referral PMB" subtitle="Kelola kategori pemberi referensi, aturan komisi, serta persetujuan dan pembayaran komisi yang lahir dari pembayaran pendaftaran terverifikasi.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.reports') }}" class="adm-btn-secondary">Laporan Komisi</a>
            <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary">Pemetaan Referer Lama</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('commissions') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Menunggu Persetujuan</p>
            <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['pending_amount'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $totals['pending_count'] }} komisi belum disetujui</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Siap Dibayarkan (Belum Masuk Batch)</p>
            <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['eligible_amount'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $totals['eligible_count'] }} komisi memenuhi syarat batch</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dalam Batch Draft</p>
            <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['draft_amount'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $totals['draft_count'] }} komisi sedang ter-reservasi</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sudah Dibayarkan</p>
            <p class="mt-1 text-2xl font-black text-slate-900">Rp {{ number_format((float) $totals['paid_amount'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $totals['paid_count'] }} komisi selesai dibayarkan</p>
        </x-admin.card>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-admin.card title="Kategori Pemberi Referensi" subtitle="Kategori orang yang membawa atau merekomendasikan calon mahasiswa.">
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="flex-1">
                    <label class="adm-label" for="category-name">Nama Kategori</label>
                    <input id="category-name" type="text" wire:model="categoryName" class="adm-input" placeholder="Contoh: Alumni">
                    @error('categoryName') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:w-28">
                    <label class="adm-label" for="category-sort">Urutan</label>
                    <input id="category-sort" type="number" min="0" wire:model="categorySort" class="adm-input">
                </div>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="saveCategory" wire:loading.attr="disabled" class="adm-btn-primary">{{ $editingCategoryId ? 'Simpan Perubahan' : 'Tambah Kategori' }}</button>
                    @if ($editingCategoryId)
                        <button type="button" wire:click="$set('editingCategoryId', null)" class="adm-btn-secondary">Batal</button>
                    @endif
                </div>
            </div>

            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <div class="flex items-center justify-between gap-3 py-3" wire:key="category-{{ $category->id }}">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $category->name }}</p>
                            <p class="text-xs text-slate-500">{{ $category->applications_count }} pendaftaran &middot; {{ $category->commission_rules_count }} aturan komisi</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-admin.badge :tone="$category->is_active ? 'green' : 'slate'" dot>{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            <button type="button" wire:click="editCategory({{ $category->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            <button type="button" wire:click="toggleCategory({{ $category->id }})" class="adm-btn-ghost adm-btn-sm">{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Belum ada kategori pemberi referensi.</p>
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card title="Aturan Komisi" subtitle="Nominal komisi per jalur masuk dan kategori pemberi referensi.">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="adm-label" for="rule-path">Jalur Masuk</label>
                    <select id="rule-path" wire:model="rulePathId" class="adm-select">
                        <option value="">Pilih jalur</option>
                        @foreach ($paths as $path)
                            <option value="{{ $path->id }}">{{ $path->name }}</option>
                        @endforeach
                    </select>
                    @error('rulePathId') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="adm-label" for="rule-category">Kategori Pemberi Referensi</label>
                    <select id="rule-category" wire:model="ruleCategoryId" class="adm-select">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('ruleCategoryId') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label class="adm-label" for="rule-amount">Nominal Komisi (Rp)</label>
                    <input id="rule-amount" type="number" min="0" step="1000" wire:model="ruleAmount" class="adm-input" placeholder="100000">
                    @error('ruleAmount') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <button type="button" wire:click="saveRule" wire:loading.attr="disabled" class="adm-btn-primary">{{ $editingRuleId ? 'Simpan Perubahan' : 'Simpan Aturan' }}</button>
                @if ($editingRuleId)
                    <button type="button" wire:click="$set('editingRuleId', null)" class="adm-btn-secondary">Batal</button>
                @endif
            </div>

            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($rules as $rule)
                    <div class="flex items-center justify-between gap-3 py-3" wire:key="rule-{{ $rule->id }}">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $rule->admissionPath?->name ?? '-' }} &middot; {{ $rule->referralCategory?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">Rp {{ number_format((float) $rule->amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-admin.badge :tone="$rule->is_active ? 'green' : 'slate'" dot>{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            <button type="button" wire:click="editRule({{ $rule->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            <button type="button" wire:click="toggleRule({{ $rule->id }})" class="adm-btn-ghost adm-btn-sm">{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-slate-500">Belum ada aturan komisi. Pendaftaran dengan referensi tanpa aturan tidak menghasilkan komisi.</p>
                @endforelse
            </div>
        </x-admin.card>
    </div>

    <x-admin.card title="Daftar Komisi" subtitle="Komisi lahir otomatis setelah pembayaran pendaftaran terverifikasi dan tidak dapat dibuat ganda untuk satu pendaftaran." :padding="false">
        <div class="adm-toolbar">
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
                <label for="commission-allocation" class="sr-only">Status allocation</label>
                <select id="commission-allocation" wire:model.live="allocationStatus" class="adm-select">
                    <option value="">Semua status allocation</option>
                    @foreach ($allocationStatuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">
                <x-admin.icon name="refresh" class="h-4 w-4" /> Reset
            </button>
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
                                    <p class="font-semibold text-slate-900">{{ $commission->application?->user?->name ?? '-' }}</p>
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
                                <p class="truncate text-xs text-slate-500">{{ $commission->referrer_name }} &middot; {{ $commission->referral_category_name ?? '-' }}</p>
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

            <div class="border-t border-slate-100 px-4 py-3">
                {{ $commissions->links() }}
            </div>
        @endif
    </x-admin.card>

    <x-admin.confirm-modal
        :show="$confirmingCommissionId !== null"
        :title="$confirmKind === 'ready' ? 'Tandai Siap Dibayarkan' : 'Setujui Komisi'"
        :identity="$confirmIdentity"
        :consequence="$confirmKind === 'ready'
            ? 'Status komisi akan berubah menjadi Siap Dibayarkan sehingga dapat dimasukkan ke batch pembayaran. Tindakan ini tidak membayar komisi.'
            : 'Status komisi akan berubah dari Menunggu Persetujuan menjadi Disetujui. Komisi tetap belum dibayarkan dan baru dapat dimasukkan ke batch pembayaran setelah ditandai siap dibayarkan.'"
        :confirm-label="$confirmKind === 'ready' ? 'Tandai Siap Dibayarkan' : 'Setujui Komisi'"
        confirm-action="confirmCommission"
        error-key="commissions" />
</div>
