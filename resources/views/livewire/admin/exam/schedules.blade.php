<div class="adm-page">
    <x-admin.page-header title="Jadwal Ujian" eyebrow="Jadwal Ujian"
        subtitle="Kelola jadwal ujian tulis dan wawancara, sesi, ruang, kapasitas, serta publikasi ke pendaftar.">
        <x-slot:actions>
            <a href="{{ route('admin.exam.settings') }}" class="adm-btn-secondary">
                <x-admin.icon name="adjustments" class="h-4 w-4" /> Alur Seleksi
            </a>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Jadwal
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('schedule') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('session') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('reason') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar flex-wrap gap-3">
            <div class="adm-filter sm:min-w-[220px]">
                <label class="sr-only" for="schedule-period">Periode</label>
                <select id="schedule-period" wire:model.live="periodId" class="adm-input">
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:min-w-[160px]">
                <select wire:model.live="filterType" class="adm-input" aria-label="Jenis ujian">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:min-w-[160px]">
                <select wire:model.live="filterStatus" class="adm-input" aria-label="Status jadwal">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[220px] flex-1">
                <label class="adm-label" for="schedule-reason">Alasan perubahan / pembatalan</label>
                <input id="schedule-reason" type="text" wire:model="reason" class="adm-input" placeholder="Wajib diisi saat mengubah jadwal terbit atau membatalkan">
            </div>
        </div>

        @if ($schedules->isEmpty())
            <x-admin.empty-state icon="calendar" title="Belum ada jadwal ujian"
                description="Buat jadwal ujian tulis atau wawancara untuk periode ini." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($schedules as $schedule)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" wire:key="schedule-{{ $schedule->id }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $schedule->title }}</p>
                                <x-admin.badge :tone="$schedule->exam_type->tone()">{{ $schedule->exam_type->label() }}</x-admin.badge>
                                <x-admin.badge :tone="$schedule->status->tone()" dot>{{ $schedule->status->label() }}</x-admin.badge>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $schedule->exam_date?->translatedFormat('d M Y') }}
                                &middot; {{ $schedule->sessions_count }} sesi
                                @if ($schedule->admissionWave) &middot; {{ $schedule->admissionWave->name }} @endif
                                @if ($schedule->admissionPath) &middot; {{ $schedule->admissionPath->name }} @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-1.5">
                            <button type="button" wire:click="selectSchedule({{ $schedule->id }})" class="adm-btn-ghost adm-btn-sm">Sesi</button>
                            <button type="button" wire:click="edit({{ $schedule->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                            @if ($schedule->isDraft())
                                <button type="button" wire:click="publish({{ $schedule->id }})" wire:confirm="Publikasikan jadwal ini ke peserta?" class="adm-btn-primary adm-btn-sm">Terbitkan</button>
                                <button type="button" wire:click="deleteSchedule({{ $schedule->id }})" wire:confirm="Hapus draf jadwal ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            @endif
                            @if (! $schedule->isCancelled())
                                <button type="button" wire:click="cancelSchedule({{ $schedule->id }})" wire:confirm="Batalkan jadwal ini? Peserta akan menerima notifikasi." class="adm-btn-danger-soft adm-btn-sm">Batalkan</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    @if ($selectedSchedule)
        <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <x-admin.card :title="'Sesi · '.$selectedSchedule->title" subtitle="Atur waktu, lokasi, ruang, dan kapasitas setiap sesi." :padding="false">
                @if ($selectedSchedule->sessions->isEmpty())
                    <x-admin.empty-state icon="clock" title="Belum ada sesi"
                        description="Tambahkan minimal satu sesi aktif sebelum jadwal dapat dipublikasikan." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($selectedSchedule->sessions as $session)
                            <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" wire:key="session-{{ $session->id }}">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $session->name }}</p>
                                        <x-admin.badge :tone="$session->status->tone()" dot>{{ $session->status->label() }}</x-admin.badge>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $session->timeRange() }} &middot; {{ $session->location }}
                                        @if ($session->building) &middot; {{ $session->building }} @endif
                                        @if ($session->room) &middot; Ruang {{ $session->room }} @endif
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Kapasitas: {{ $session->capacity ?? 'Tidak dibatasi' }}
                                        &middot; Peserta aktif: {{ $session->active_participants_count }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-1.5">
                                    <button type="button" wire:click="editSession({{ $session->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                                    @if ($session->isActive())
                                        <button type="button" wire:click="cancelSession({{ $session->id }})" wire:confirm="Batalkan sesi ini?" class="adm-btn-danger-soft adm-btn-sm">Batalkan</button>
                                    @endif
                                    <button type="button" wire:click="deleteSession({{ $session->id }})" wire:confirm="Hapus sesi ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card :title="$sessionEditingId ? 'Edit Sesi' : 'Tambah Sesi'" subtitle="Jam menggunakan format 24 jam.">
                <div class="space-y-3">
                    <div>
                        <label class="adm-label" for="session-name">Nama sesi</label>
                        <input id="session-name" type="text" wire:model="sessionForm.name" class="adm-input" placeholder="contoh: Sesi 1">
                        @error('sessionForm.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="adm-label" for="session-start">Mulai</label>
                            <input id="session-start" type="time" wire:model="sessionForm.start_time" class="adm-input">
                            @error('sessionForm.start_time') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="session-end">Selesai</label>
                            <input id="session-end" type="time" wire:model="sessionForm.end_time" class="adm-input">
                            @error('sessionForm.end_time') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="adm-label" for="session-location">Lokasi</label>
                        <input id="session-location" type="text" wire:model="sessionForm.location" class="adm-input" placeholder="contoh: Kampus UNMARIS">
                        @error('sessionForm.location') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="adm-label" for="session-building">Gedung</label>
                            <input id="session-building" type="text" wire:model="sessionForm.building" class="adm-input">
                            @error('sessionForm.building') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="session-room">Ruang</label>
                            <input id="session-room" type="text" wire:model="sessionForm.room" class="adm-input">
                            @error('sessionForm.room') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="adm-label" for="session-capacity">Kapasitas</label>
                            <input id="session-capacity" type="number" min="0" wire:model="sessionForm.capacity" class="adm-input" placeholder="Kosongkan bila tidak dibatasi">
                            @error('sessionForm.capacity') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="session-sort">Urutan</label>
                            <input id="session-sort" type="number" min="0" wire:model="sessionForm.sort_order" class="adm-input">
                            @error('sessionForm.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="saveSession" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Simpan Sesi</button>
                        <button type="button" wire:click="$set('sessionEditingId', null)" class="adm-btn-secondary adm-btn-sm">Reset</button>
                    </div>
                </div>
            </x-admin.card>
        </div>
    @endif

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Jadwal Ujian' : 'Tambah Jadwal Ujian' }}</h2>
                        <p class="text-xs text-slate-500">Jadwal baru tersimpan sebagai draf sampai dipublikasikan.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <div class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="adm-label" for="form-period">Periode</label>
                            <select id="form-period" wire:model.live="form.admission_period_id" class="adm-input">
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}">{{ $period->name }}</option>
                                @endforeach
                            </select>
                            @error('form.admission_period_id') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="form-type">Jenis ujian</label>
                            <select id="form-type" wire:model="form.exam_type" class="adm-input">
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('form.exam_type') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="form-wave">Gelombang</label>
                            <select id="form-wave" wire:model="form.admission_wave_id" class="adm-input">
                                <option value="">Semua gelombang</option>
                                @foreach ($formWaves as $wave)
                                    <option value="{{ $wave->id }}">{{ $wave->name }}</option>
                                @endforeach
                            </select>
                            @error('form.admission_wave_id') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="form-path">Jalur</label>
                            <select id="form-path" wire:model="form.admission_path_id" class="adm-input">
                                <option value="">Semua jalur</option>
                                @foreach ($paths as $path)
                                    <option value="{{ $path->id }}">{{ $path->name }}</option>
                                @endforeach
                            </select>
                            @error('form.admission_path_id') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="adm-label" for="form-title">Judul jadwal</label>
                        <input id="form-title" type="text" wire:model="form.title" class="adm-input" placeholder="contoh: Ujian Tulis Gelombang 1">
                        @error('form.title') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="form-date">Tanggal ujian</label>
                        <input id="form-date" type="date" wire:model="form.exam_date" class="adm-input">
                        @error('form.exam_date') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="form-instructions">Petunjuk peserta</label>
                        <textarea id="form-instructions" rows="3" wire:model="form.instructions" class="adm-textarea" placeholder="contoh: Bawa kartu ujian dan KTP asli, hadir 30 menit sebelum ujian."></textarea>
                        @error('form.instructions') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4">
                    <button type="button" wire:click="closeForm" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Jadwal</button>
                </div>
            </div>
        </div>
    @endif
</div>
