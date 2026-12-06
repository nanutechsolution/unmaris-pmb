<div class="adm-page">
    <x-admin.page-header title="Persyaratan Dokumen" eyebrow="Master PMB" subtitle="Tentukan dokumen yang wajib diunggah calon mahasiswa beserta ketentuan berkas.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Persyaratan
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('delete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        @if ($requirements->isEmpty())
            <x-admin.empty-state icon="document-check" title="Belum ada persyaratan" description="Tambahkan persyaratan dokumen yang harus dilengkapi pendaftar." />
        @else
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Dokumen</th>
                            <th class="adm-th">Periode</th>
                            <th class="adm-th">Format</th>
                            <th class="adm-th">Maks.</th>
                            <th class="adm-th">Wajib</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($requirements as $requirement)
                            <tr class="adm-tr" wire:key="requirement-{{ $requirement->id }}">
                                <td class="adm-td">
                                    <p class="font-semibold text-slate-900">{{ $requirement->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $requirement->code }}</p>
                                </td>
                                <td class="adm-td text-sm text-slate-600">{{ $requirement->admissionPeriod?->name ?? 'Semua periode' }}</td>
                                <td class="adm-td text-xs uppercase text-slate-500">{{ $requirement->allowed_extensions }}</td>
                                <td class="adm-td text-sm text-slate-600">{{ number_format($requirement->max_size_kb / 1024, 1) }} MB</td>
                                <td class="adm-td"><x-admin.badge :tone="$requirement->is_required ? 'blue' : 'slate'">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</x-admin.badge></td>
                                <td class="adm-td"><x-admin.badge :tone="$requirement->is_active ? 'green' : 'slate'" dot>{{ $requirement->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                                <td class="adm-td">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="edit({{ $requirement->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="openConfirmToggle({{ $requirement->id }})" class="adm-btn-ghost adm-btn-sm">{{ $requirement->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" wire:click="delete({{ $requirement->id }})" wire:confirm="Hapus persyaratan ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Persyaratan' : 'Tambah Persyaratan' }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="req-name">Nama Dokumen</label>
                        <input id="req-name" type="text" wire:model="form.name" class="adm-input" placeholder="contoh: Kartu Tanda Penduduk">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="req-code">Kode</label>
                        <input id="req-code" type="text" wire:model="form.code" class="adm-input" placeholder="contoh: ktp">
                        @error('form.code') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="req-period">Periode</label>
                        <select id="req-period" wire:model="form.admission_period_id" class="adm-select">
                            <option value="">Semua periode</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }}</option>
                            @endforeach
                        </select>
                        @error('form.admission_period_id') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="req-ext">Ekstensi Diizinkan</label>
                        <input id="req-ext" type="text" wire:model="form.allowed_extensions" class="adm-input" placeholder="jpg,jpeg,png,pdf">
                        @error('form.allowed_extensions') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="req-size">Ukuran Maks. (KB)</label>
                        <input id="req-size" type="number" min="64" max="51200" wire:model="form.max_size_kb" class="adm-input">
                        @error('form.max_size_kb') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="req-description">Keterangan</label>
                        <textarea id="req-description" rows="3" wire:model="form.description" class="adm-textarea"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="req-sort">Urutan</label>
                        <input id="req-sort" type="number" min="0" wire:model="form.sort_order" class="adm-input">
                        @error('form.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col justify-end gap-2">
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="form.is_required" class="adm-checkbox">
                            Wajib diunggah
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                            Aktif
                        </label>
                    </div>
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
        :title="$confirmingActive ? 'Nonaktifkan Persyaratan' : 'Aktifkan Persyaratan'"
        :identity="$confirmingName"
        :consequence="$confirmingActive
            ? 'Persyaratan dokumen ini tidak lagi diminta dalam pengajuan selama dinonaktifkan.'
            : 'Persyaratan dokumen ini kembali diminta dari pendaftar sesuai periode berlakunya.'"
        :confirm-label="$confirmingActive ? 'Nonaktifkan Persyaratan' : 'Aktifkan Persyaratan'"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
