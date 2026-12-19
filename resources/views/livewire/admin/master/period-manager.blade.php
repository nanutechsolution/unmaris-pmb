<div class="adm-page">
    <x-admin.page-header title="Periode & Gelombang" eyebrow="Master PMB" subtitle="Kelola periode penerimaan, gelombang pendaftaran, dan jadwal penting.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Periode
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('delete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-6 xl:grid-cols-[1fr_0.9fr]">
        <x-admin.card title="Daftar Periode" :padding="false">
            @if ($periods->isEmpty())
                <x-admin.empty-state icon="calendar" title="Belum ada periode" description="Buat periode penerimaan agar calon mahasiswa dapat mendaftar." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($periods as $period)
                        <div class="flex items-start justify-between gap-3 px-5 py-4" wire:key="period-{{ $period->id }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $period->name }}</p>
                                    <x-admin.badge :tone="$period->is_active ? 'green' : 'slate'" dot>{{ $period->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                    @if ($period->isOpen())
                                        <x-admin.badge tone="blue">Sedang dibuka</x-admin.badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $period->academicYear?->name ?? '-' }} · {{ $period->registration_start?->translatedFormat('d M Y') }} – {{ $period->registration_end?->translatedFormat('d M Y') }}</p>
                                <p class="text-xs text-slate-500">{{ $period->applications_count }} pendaftar</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                <button type="button" wire:click="selectPeriod({{ $period->id }})" class="adm-btn-ghost adm-btn-sm">Kelola</button>
                                <button type="button" wire:click="edit({{ $period->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                <button type="button" wire:click="openConfirmToggle({{ $period->id }})" class="adm-btn-ghost adm-btn-sm">{{ $period->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="delete({{ $period->id }})" wire:confirm="Hapus periode ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        <div class="space-y-6">
            @if ($selectedPeriod)
                <x-admin.card :title="'Gelombang · '.$selectedPeriod->name" subtitle="Gelombang pendaftaran pada periode ini.">
                    @error('waveForm.name') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

                    @if ($selectedPeriod->waves->isEmpty())
                        <p class="text-sm text-slate-500">Belum ada gelombang.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($selectedPeriod->waves as $wave)
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2" wire:key="wave-{{ $wave->id }}">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-slate-800">{{ $wave->name }}</p>
                                            <x-admin.badge :tone="$wave->is_active ? 'green' : 'slate'" dot>{{ $wave->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                            @if ($wave->isOpen())
                                                <x-admin.badge tone="blue">Sedang dibuka</x-admin.badge>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500">{{ $wave->registration_start?->translatedFormat('d M Y') }} – {{ $wave->registration_end?->translatedFormat('d M Y') }}</p>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        <button type="button" wire:click="editWave({{ $wave->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="deleteWave({{ $wave->id }})" wire:confirm="Hapus gelombang ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 space-y-3 rounded-lg border border-dashed border-slate-300 p-3">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $waveEditingId ? 'Edit Gelombang' : 'Tambah Gelombang' }}</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="adm-label" for="wave-name">Nama</label>
                                <input id="wave-name" type="text" wire:model="waveForm.name" class="adm-input" placeholder="contoh: Gelombang 1">
                                @error('waveForm.name') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="wave-start">Mulai</label>
                                <input id="wave-start" type="date" wire:model="waveForm.registration_start" class="adm-input">
                                @error('waveForm.registration_start') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="wave-end">Selesai</label>
                                <input id="wave-end" type="date" wire:model="waveForm.registration_end" class="adm-input">
                                @error('waveForm.registration_end') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="waveForm.is_active" class="adm-checkbox">
                            Gelombang aktif (dapat dipilih camaba pada rentang tanggalnya)
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="saveWave" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Simpan Gelombang</button>
                            <button type="button" wire:click="createWave" class="adm-btn-secondary adm-btn-sm">Reset</button>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card :title="'Jadwal · '.$selectedPeriod->name" subtitle="Tahapan penting penerimaan.">
                    @error('scheduleForm.title') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

                    @if ($selectedPeriod->scheduleItems->isEmpty())
                        <p class="text-sm text-slate-500">Belum ada jadwal.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($selectedPeriod->scheduleItems as $item)
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2" wire:key="schedule-{{ $item->id }}">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800">{{ $item->title }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $item->starts_on?->translatedFormat('d M Y') ?? '-' }}
                                            @if ($item->ends_on) – {{ $item->ends_on->translatedFormat('d M Y') }} @endif
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        <button type="button" wire:click="editSchedule({{ $item->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="deleteSchedule({{ $item->id }})" wire:confirm="Hapus jadwal ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 space-y-3 rounded-lg border border-dashed border-slate-300 p-3">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $scheduleEditingId ? 'Edit Jadwal' : 'Tambah Jadwal' }}</p>
                        <div>
                            <label class="adm-label" for="schedule-title">Judul</label>
                            <input id="schedule-title" type="text" wire:model="scheduleForm.title" class="adm-input" placeholder="contoh: Pengumuman hasil seleksi">
                            @error('scheduleForm.title') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="adm-label" for="schedule-start">Mulai</label>
                                <input id="schedule-start" type="date" wire:model="scheduleForm.starts_on" class="adm-input">
                                @error('scheduleForm.starts_on') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="schedule-end">Selesai</label>
                                <input id="schedule-end" type="date" wire:model="scheduleForm.ends_on" class="adm-input">
                                @error('scheduleForm.ends_on') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="adm-label" for="schedule-description">Keterangan</label>
                            <textarea id="schedule-description" rows="2" wire:model="scheduleForm.description" class="adm-textarea"></textarea>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="saveSchedule" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Simpan Jadwal</button>
                            <button type="button" wire:click="createSchedule" class="adm-btn-secondary adm-btn-sm">Reset</button>
                        </div>
                    </div>
                </x-admin.card>
            @else
                <x-admin.card title="Gelombang & Jadwal">
                    <p class="text-sm text-slate-500">Pilih salah satu periode untuk mengelola gelombang dan jadwal.</p>
                </x-admin.card>
            @endif
        </div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Periode' : 'Tambah Periode' }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="per-name">Nama Periode</label>
                        <input id="per-name" type="text" wire:model="form.name" class="adm-input" placeholder="contoh: Penerimaan Mahasiswa Baru 2026/2027">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="per-year">Tahun Akademik</label>
                        <input id="per-year" type="text" wire:model="form.academic_year_name" class="adm-input" placeholder="2026/2027">
                        @error('form.academic_year_name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label" for="per-year-start">Awal</label>
                            <input id="per-year-start" type="date" wire:model="form.academic_year_start" class="adm-input">
                            @error('form.academic_year_start') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="per-year-end">Akhir</label>
                            <input id="per-year-end" type="date" wire:model="form.academic_year_end" class="adm-input">
                            @error('form.academic_year_end') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="adm-label" for="per-start">Pendaftaran Dibuka</label>
                        <input id="per-start" type="date" wire:model="form.registration_start" class="adm-input">
                        @error('form.registration_start') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="per-end">Pendaftaran Ditutup</label>
                        <input id="per-end" type="date" wire:model="form.registration_end" class="adm-input">
                        @error('form.registration_end') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="per-announcement">Tanggal Pengumuman</label>
                        <input id="per-announcement" type="date" wire:model="form.announcement_date" class="adm-input">
                        @error('form.announcement_date') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="per-description">Deskripsi</label>
                        <textarea id="per-description" rows="3" wire:model="form.description" class="adm-textarea"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        Jadikan periode aktif (periode aktif lain akan dinonaktifkan)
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
        :title="$confirmingActive ? 'Nonaktifkan Periode' : 'Aktifkan Periode'"
        :identity="$confirmingName"
        :consequence="$confirmingActive
            ? 'Periode ini dinonaktifkan dan tidak lagi menjadi periode aktif penerimaan.'
            : 'Periode ini menjadi satu-satunya periode aktif penerimaan. Periode aktif lain yang ada akan dinonaktifkan.'"
        :confirm-label="$confirmingActive ? 'Nonaktifkan Periode' : 'Aktifkan Periode'"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
