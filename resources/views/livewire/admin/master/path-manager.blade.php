<div class="adm-page">
    <x-admin.page-header title="Jalur Penerimaan & Biaya" eyebrow="Master PMB" subtitle="Atur jalur pendaftaran dan biaya pendaftaran per jalur pada setiap periode.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Jalur
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('delete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-6 xl:grid-cols-[1fr_0.8fr]">
        <x-admin.card title="Daftar Jalur" :padding="false">
            @if ($paths->isEmpty())
                <x-admin.empty-state icon="map" title="Belum ada jalur" description="Tambahkan jalur penerimaan terlebih dahulu." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($paths as $path)
                        <div class="flex items-start justify-between gap-3 px-5 py-4" wire:key="path-{{ $path->id }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $path->name }}</p>
                                    <x-admin.badge :tone="$path->is_active ? 'green' : 'slate'" dot>{{ $path->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $path->code }} · {{ $path->fees_count }} nominal biaya</p>
                                @if ($path->description)<p class="mt-1 text-xs text-slate-500">{{ $path->description }}</p>@endif
                            </div>
                            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                <button type="button" wire:click="edit({{ $path->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                <button type="button" wire:click="openConfirmToggle({{ $path->id }})" class="adm-btn-ghost adm-btn-sm">{{ $path->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="delete({{ $path->id }})" wire:confirm="Hapus jalur ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        <x-admin.card title="Biaya per Jalur" subtitle="Nominal biaya pendaftaran sesuai periode dan jalur.">
            @if ($periods->isEmpty())
                <p class="text-sm text-slate-500">Belum ada periode penerimaan.</p>
            @else
                <div class="space-y-3">
                    <div>
                        <label class="adm-label" for="fee-period">Periode</label>
                        <select id="fee-period" wire:model.live="feePeriodId" class="adm-select">
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @error('feeForm') <span class="adm-error">{{ $message }}</span> @enderror
                    @error('feeForm.*') <span class="adm-error">{{ $message }}</span> @enderror

                    <div class="space-y-2">
                        @foreach ($paths as $path)
                            <div class="flex items-center gap-3" wire:key="fee-{{ $path->id }}">
                                <label class="min-w-0 flex-1 text-sm text-slate-700" for="fee-{{ $path->id }}">{{ $path->name }}</label>
                                <div class="relative w-44">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-xs text-slate-400">Rp</span>
                                    <input id="fee-{{ $path->id }}" type="number" min="0" step="1000" wire:model="feeForm.{{ $path->id }}" class="adm-input pl-9 text-right">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" wire:click="saveFees" wire:loading.attr="disabled" class="adm-btn-primary w-full">Simpan Biaya</button>
                    <p class="text-xs text-slate-500">Isi 0 atau kosongkan jika jalur tidak dikenakan biaya.</p>
                </div>
            @endif
        </x-admin.card>
    </div>

    <x-admin.card title="Ketersediaan Program Studi per Jalur" subtitle="Program studi yang dapat dipilih pendaftar pada masing-masing jalur dalam periode terpilih." class="mt-6">
        @if ($periods->isEmpty())
            <p class="text-sm text-slate-500">Belum ada periode penerimaan.</p>
        @else
            <div class="max-w-sm">
                <label class="adm-label" for="availability-period">Periode</label>
                <select id="availability-period" wire:model.live="availabilityPeriodId" class="adm-select">
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-5 space-y-5">
                @foreach ($paths as $path)
                    <div wire:key="availability-path-{{ $path->id }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $path->name }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse ($programs as $program)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-medium transition {{ ($programAvailability[$path->id][$program->id] ?? false) ? 'border-royal-200 bg-royal-50 text-royal-800' : 'border-slate-200 bg-white text-slate-500' }}">
                                    <input type="checkbox"
                                           wire:click="toggleProgram({{ $path->id }}, {{ $program->id }})"
                                           @checked($programAvailability[$path->id][$program->id] ?? false)
                                           class="adm-checkbox">
                                    {{ $program->name }} ({{ $program->degree }})
                                </label>
                            @empty
                                <p class="text-xs text-slate-500">Belum ada program studi aktif.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-500">Program yang tidak dicentang tidak dapat dipilih pendaftar pada jalur tersebut. Jalur tanpa program sama sekali tidak ditawarkan.</p>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Jalur' : 'Tambah Jalur' }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 px-5 py-4">
                    <div>
                        <label class="adm-label" for="path-code">Kode</label>
                        <input id="path-code" type="text" wire:model="form.code" class="adm-input" placeholder="contoh: reguler">
                        @error('form.code') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="path-name">Nama Jalur</label>
                        <input id="path-name" type="text" wire:model="form.name" class="adm-input">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="path-description">Deskripsi</label>
                        <textarea id="path-description" rows="3" wire:model="form.description" class="adm-textarea"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="path-sort">Urutan</label>
                        <input id="path-sort" type="number" min="0" wire:model="form.sort_order" class="adm-input">
                        @error('form.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        Jalur aktif dan dapat dipilih pendaftar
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
        :title="$confirmingActive ? 'Nonaktifkan Jalur' : 'Aktifkan Jalur'"
        :identity="$confirmingName"
        :consequence="$confirmingActive
            ? 'Jalur ini tidak akan ditawarkan kepada calon mahasiswa selama dinonaktifkan.'
            : 'Jalur ini dapat kembali dipilih calon mahasiswa pada halaman mulai pendaftaran.'"
        :confirm-label="$confirmingActive ? 'Nonaktifkan Jalur' : 'Aktifkan Jalur'"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
