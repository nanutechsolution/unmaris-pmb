<div class="adm-page">
    <x-admin.page-header title="Program Studi" eyebrow="Master PMB" subtitle="Kelola daftar program studi yang ditawarkan pada penerimaan mahasiswa baru.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Program
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('delete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[280px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau kode program studi..." class="adm-input pl-9">
                </div>
            </div>
        </div>

        @if (count($programs) === 0)
            <x-admin.empty-state icon="academic-cap" title="Belum ada program studi" description="Tambahkan program studi agar dapat dipilih calon mahasiswa." />
        @else
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Program Studi</th>
                            <th class="adm-th">Jenjang</th>
                            <th class="adm-th">Akreditasi</th>
                            <th class="adm-th">Kuota</th>
                            <th class="adm-th">Biaya Pendidikan</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($programs as $program)
                            <tr class="adm-tr" wire:key="program-{{ $program->id }}">
                                <td class="adm-td">
                                    <p class="font-semibold text-slate-900">{{ $program->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $program->code }}@if ($program->faculty) · {{ $program->faculty }}@endif</p>
                                </td>
                                <td class="adm-td"><x-admin.badge tone="blue">{{ $program->degree }}</x-admin.badge></td>
                                <td class="adm-td text-sm text-slate-600">{{ $program->accreditation ?: '—' }}</td>
                                <td class="adm-td text-sm text-slate-600">{{ $program->quota ?? '—' }}</td>
                                <td class="adm-td text-sm text-slate-600">{{ $program->tuition_fee ? 'Rp '.number_format((float) $program->tuition_fee, 0, ',', '.') : '—' }}</td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="$program->is_active ? 'green' : 'slate'" dot>{{ $program->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                </td>
                                <td class="adm-td">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="edit({{ $program->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="openConfirmToggle({{ $program->id }})" class="adm-btn-ghost adm-btn-sm">{{ $program->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" wire:click="delete({{ $program->id }})" wire:confirm="Hapus program studi ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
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
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Program Studi' : 'Tambah Program Studi' }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="p-code">Kode</label>
                        <input id="p-code" type="text" wire:model="form.code" class="adm-input" placeholder="contoh: ti">
                        @error('form.code') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-degree">Jenjang</label>
                        <select id="p-degree" wire:model="form.degree" class="adm-select">
                            @foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $degree)
                                <option value="{{ $degree }}">{{ $degree }}</option>
                            @endforeach
                        </select>
                        @error('form.degree') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="p-name">Nama Program Studi</label>
                        <input id="p-name" type="text" wire:model="form.name" class="adm-input">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-faculty">Fakultas</label>
                        <input id="p-faculty" type="text" wire:model="form.faculty" class="adm-input">
                        @error('form.faculty') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-accreditation">Akreditasi</label>
                        <input id="p-accreditation" type="text" wire:model="form.accreditation" class="adm-input" placeholder="contoh: Baik Sekali">
                        @error('form.accreditation') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-quota">Kuota</label>
                        <input id="p-quota" type="number" min="0" wire:model="form.quota" class="adm-input">
                        @error('form.quota') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-tuition">Biaya Pendidikan (Rp)</label>
                        <input id="p-tuition" type="number" min="0" step="any" wire:model="form.tuition_fee" class="adm-input" placeholder="contoh: 3000000">
                        @error('form.tuition_fee') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="p-sort">Urutan</label>
                        <input id="p-sort" type="number" min="0" wire:model="form.sort_order" class="adm-input">
                        @error('form.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="p-description">Deskripsi</label>
                        <textarea id="p-description" rows="3" wire:model="form.description" class="adm-textarea"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        Tampilkan program studi pada portal pendaftaran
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
        :title="$confirmingActive ? 'Nonaktifkan Program Studi' : 'Aktifkan Program Studi'"
        :identity="$confirmingName"
        :consequence="$confirmingActive
            ? 'Program studi ini tidak akan dapat dipilih pada jalur mana pun selama dinonaktifkan. Pendaftar yang sudah memilihnya tidak berubah.'
            : 'Program studi ini dapat kembali dipilih pada jalur penerimaan.'"
        :confirm-label="$confirmingActive ? 'Nonaktifkan Program Studi' : 'Aktifkan Program Studi'"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
