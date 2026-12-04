<div class="adm-page">
    <x-admin.page-header title="Kehadiran Ujian" eyebrow="Jadwal Ujian"
        subtitle="Catat kehadiran peserta per sesi. Setiap perubahan menyimpan petugas, waktu, dan riwayat.">
        <x-slot:actions>
            <a href="{{ route('admin.exam.schedules.index') }}" class="adm-btn-secondary">
                <x-admin.icon name="calendar" class="h-4 w-4" /> Jadwal
            </a>
            <a href="{{ route('admin.exam.participants') }}" class="adm-btn-secondary">
                <x-admin.icon name="users" class="h-4 w-4" /> Peserta
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('attendance') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar flex-wrap gap-3">
            <div class="adm-filter sm:min-w-[280px]">
                <label class="sr-only" for="attendance-schedule">Jadwal</label>
                <select id="attendance-schedule" wire:model.live="scheduleId" class="adm-input">
                    <option value="">Pilih jadwal</option>
                    @foreach ($schedules as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->title }} · {{ $item->exam_type->label() }} · {{ $item->exam_date?->format('d/m/Y') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:min-w-[170px]">
                <select wire:model.live="status" class="adm-input" aria-label="Status kehadiran">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:min-w-[220px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-admin.icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="search" wire:model.live.debounce.300ms="search" class="adm-input pl-9"
                        placeholder="Cari nama atau nomor pendaftaran">
                </div>
            </div>
            <div class="min-w-[220px]">
                <label class="adm-label" for="attendance-notes">Catatan (opsional)</label>
                <input id="attendance-notes" type="text" wire:model="notes" class="adm-input" placeholder="contoh: hadir terlambat">
            </div>
        </div>

        @if (! $schedule)
            <x-admin.empty-state icon="clipboard" title="Pilih jadwal ujian"
                description="Pilih jadwal untuk melihat dan mencatat kehadiran peserta." />
        @elseif ($participants->isEmpty())
            <x-admin.empty-state icon="users" title="Belum ada peserta"
                description="Tempatkan peserta terlebih dahulu pada menu Peserta Ujian." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($participants as $participant)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" wire:key="attendance-{{ $participant->id }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $participant->application?->applicantName() ?? '-' }}</p>
                                <x-admin.badge :tone="$participant->status->tone()">{{ $participant->status->label() }}</x-admin.badge>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $participant->application?->registration_number ?? '-' }}
                                &middot; {{ $participant->examSession?->name }} ({{ $participant->examSession?->timeRange() }})
                            </p>
                            @if ($participant->checked_in_at)
                                <p class="text-xs text-emerald-600">
                                    Dicatat {{ $participant->checked_in_at->translatedFormat('d M Y H:i') }}
                                    oleh {{ $participant->checker?->name ?? 'Sistem' }}
                                </p>
                            @endif
                            @if ($participant->notes)
                                <p class="text-xs text-slate-500">Catatan: {{ $participant->notes }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-1.5">
                            @if (! in_array($participant->status->value, ['rescheduled', 'cancelled'], true))
                                <button type="button" wire:click="mark({{ $participant->id }}, 'attended')" class="adm-btn-primary adm-btn-sm">Hadir</button>
                                <button type="button" wire:click="mark({{ $participant->id }}, 'absent')" class="adm-btn-secondary adm-btn-sm">Tidak Hadir</button>
                                <button type="button" wire:click="mark({{ $participant->id }}, 'cancelled')" class="adm-btn-danger-soft adm-btn-sm">Batalkan</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>
</div>
