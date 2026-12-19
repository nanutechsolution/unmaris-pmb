<div class="adm-page">
    <x-admin.page-header title="Rekening Pembayaran" eyebrow="Master PMB" subtitle="Kelola rekening bank tujuan transfer dan metode pembayaran tunai yang dicatat petugas.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Rekening
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('delete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    @if ($methods->isEmpty())
        <x-admin.card>
            <x-admin.empty-state icon="banknotes" title="Belum ada rekening" description="Tambahkan rekening bank agar pendaftar mengetahui tujuan transfer." />
        </x-admin.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($methods as $method)
                <x-admin.card :padding="false" wire:key="method-{{ $method->id }}">
                    <div class="space-y-3 p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $method->name }}</p>
                                <p class="text-xs text-slate-500">{{ $method->code }}</p>
                            </div>
                            <div class="flex flex-wrap justify-end gap-1.5">
                                @if ($method->is_cash)
                                    <x-admin.badge tone="blue">Tunai (petugas)</x-admin.badge>
                                @endif
                                <x-admin.badge :tone="$method->is_active ? 'green' : 'slate'" dot>{{ $method->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                            </div>
                        </div>
                        @if ($method->is_cash)
                            <div class="rounded-lg bg-amber-50 px-3 py-2">
                                <p class="text-xs font-semibold text-amber-800">Pembayaran tunai dicatat petugas</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-amber-700">Tidak tampil sebagai pilihan unggah bukti di portal camaba. Petugas mencatatnya dari detail pendaftar (tab Pembayaran) selama metode ini aktif.</p>
                            </div>
                        @else
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="font-mono text-sm font-bold tracking-wide text-slate-900">{{ $method->account_number }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">a.n. {{ $method->account_holder }}</p>
                            </div>
                        @endif
                        @if ($method->instructions)
                            <p class="text-xs leading-relaxed text-slate-500">{{ $method->instructions }}</p>
                        @endif
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" wire:click="edit({{ $method->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                            <button type="button" wire:click="openConfirmToggle({{ $method->id }})" class="adm-btn-ghost adm-btn-sm">{{ $method->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            @if (! $method->is_cash)
                                <button type="button" wire:click="delete({{ $method->id }})" wire:confirm="Hapus rekening ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            @endif
                        </div>
                    </div>
                </x-admin.card>
            @endforeach
        </div>
    @endif

    @if ($showForm)
        @php $editingMethod = $editingId ? $methods->firstWhere('id', $editingId) : null; @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingMethod?->is_cash ? 'Edit Metode Pembayaran Tunai' : ($editingId ? 'Edit Rekening' : 'Tambah Rekening') }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="pm-code">Kode</label>
                        <input id="pm-code" type="text" wire:model="form.code" class="adm-input" placeholder="contoh: BRI" @readonly($editingMethod?->is_cash)>
                        @if ($editingMethod?->is_cash)
                            <p class="mt-1 text-[11px] text-slate-500">Kode sistem metode tunai tidak dapat diubah.</p>
                        @endif
                        @error('form.code') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="pm-sort">Urutan</label>
                        <input id="pm-sort" type="number" min="0" wire:model="form.sort_order" class="adm-input">
                        @error('form.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="pm-name">{{ $editingMethod?->is_cash ? 'Nama Metode' : 'Nama Bank' }}</label>
                        <input id="pm-name" type="text" wire:model="form.name" class="adm-input" placeholder="{{ $editingMethod?->is_cash ? 'contoh: Tunai (Cash)' : 'contoh: Bank Rakyat Indonesia (BRI)' }}">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    @if (! $editingMethod?->is_cash)
                        <div class="sm:col-span-2">
                            <label class="adm-label" for="pm-account">Nomor Rekening</label>
                            <input id="pm-account" type="text" wire:model="form.account_number" class="adm-input">
                            @error('form.account_number') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="adm-label" for="pm-holder">Nama Pemilik Rekening</label>
                            <input id="pm-holder" type="text" wire:model="form.account_holder" class="adm-input">
                            @error('form.account_holder') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="pm-instructions">{{ $editingMethod?->is_cash ? 'Instruksi Pembayaran Tunai' : 'Instruksi Transfer' }}</label>
                        <textarea id="pm-instructions" rows="3" wire:model="form.instructions" class="adm-textarea"></textarea>
                        @error('form.instructions') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        {{ $editingMethod?->is_cash ? 'Metode tunai aktif dan dapat dicatat petugas' : 'Tampilkan rekening ini pada halaman pembayaran' }}
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    <x-admin.confirm-modal
        :show="$confirmingToggleId !== null"
        :title="$confirmingIsCash
            ? ($confirmingActive ? 'Nonaktifkan Metode Tunai' : 'Aktifkan Metode Tunai')
            : ($confirmingActive ? 'Nonaktifkan Rekening' : 'Aktifkan Rekening')"
        :identity="$confirmingName"
        :consequence="$confirmingIsCash
            ? ($confirmingActive
                ? 'Petugas tidak dapat mencatat pembayaran tunai baru sampai metode ini diaktifkan kembali. Transaksi tunai yang sudah tercatat tetap tersimpan.'
                : 'Petugas dapat kembali mencatat pembayaran tunai dari detail pendaftar. Pendaftar tetap tidak mengunggah bukti untuk metode tunai.')
            : ($confirmingActive
                ? 'Rekening ini tidak lagi ditampilkan sebagai tujuan pembayaran selama dinonaktifkan.'
                : 'Rekening ini dapat kembali dipilih sebagai tujuan pembayaran pendaftar.')"
        :confirm-label="$confirmingIsCash
            ? ($confirmingActive ? 'Nonaktifkan Metode Tunai' : 'Aktifkan Metode Tunai')
            : ($confirmingActive ? 'Nonaktifkan Rekening' : 'Aktifkan Rekening')"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
