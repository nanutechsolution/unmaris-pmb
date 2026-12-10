<div class="adm-page">
    <x-admin.page-header title="Peserta Ujian" eyebrow="Jadwal Ujian"
        subtitle="Tempatkan peserta secara manual atau otomatis, pindahkan sesi dengan alasan, dan tinjau riwayat penempatan.">
        <x-slot:actions>
            <a href="{{ route('admin.exam.schedules.index') }}" class="adm-btn-secondary">
                <x-admin.icon name="calendar" class="h-4 w-4" /> Jadwal
            </a>
            <a href="{{ route('admin.exam.attendance') }}" class="adm-btn-secondary">
                <x-admin.icon name="clipboard" class="h-4 w-4" /> Kehadiran
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('placement') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('reason') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar flex-wrap gap-3">
            <div class="adm-filter sm:min-w-[260px]">
                <label class="sr-only" for="participant-schedule">Jadwal</label>
                <select id="participant-schedule" wire:model.live="scheduleId" class="adm-input">
                    <option value="">Pilih jadwal</option>
                    @foreach ($schedules as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->title }} · {{ $item->exam_type->label() }} · {{ $item->exam_date?->format('d/m/Y') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:min-w-[180px]">
                <select wire:model.live="programId" class="adm-input" aria-label="Program studi">
                    <option value="">Semua prodi</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}">{{ $program->name }}</option>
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
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="previewAuto" wire:loading.attr="disabled" class="adm-btn-secondary adm-btn-sm">Pratinjau Otomatis</button>
                <button type="button" wire:click="runAuto" wire:confirm="Jalankan penempatan otomatis sekarang?" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Tempatkan Otomatis</button>
            </div>
        </div>

        @if (! $schedule)
            <x-admin.empty-state icon="target" title="Pilih jadwal ujian"
                description="Pilih salah satu jadwal untuk mulai menempatkan peserta." />
        @else
            <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs text-slate-600">
                    <span class="font-semibold text-slate-800">{{ $schedule->title }}</span>
                    <span>{{ $schedule->exam_type->label() }} · {{ $schedule->exam_date?->translatedFormat('d M Y') }}</span>
                    <span>{{ $sessions->count() }} sesi aktif</span>
                    <span>Alur default: {{ $flowLabel ?? '-' }}</span>
                </div>
            </div>
        @endif
    </x-admin.card>

    @if ($hasPreview)
        <div class="grid gap-6 xl:grid-cols-2">
            <x-admin.card :title="'Pratinjau Penempatan ('.count($preview).' peserta)'" subtitle="Belum ada data yang disimpan." :padding="false">
                @if (count($preview) === 0)
                    <x-admin.empty-state icon="users" title="Tidak ada peserta yang dapat ditempatkan" description="Semua kandidat dilewati atau kapasitas sudah penuh." />
                @else
                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                        @foreach ($preview as $row)
                            <div class="flex items-center justify-between gap-3 px-5 py-2.5" wire:key="preview-{{ $row['application_id'] }}">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $row['name'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $row['registration_number'] ?? '-' }}</p>
                                </div>
                                <x-admin.badge tone="blue">{{ $row['session'] }}</x-admin.badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card :title="'Dilewati ('.count($previewSkipped).' peserta)'" subtitle="Peserta yang tidak memenuhi syarat atau kapasitas penuh." :padding="false">
                @if (count($previewSkipped) === 0)
                    <x-admin.empty-state icon="check-circle" title="Semua kandidat dapat ditempatkan" description="Tidak ada peserta yang dilewati." />
                @else
                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                        @foreach ($previewSkipped as $row)
                            <div class="px-5 py-2.5" wire:key="skipped-{{ $row['application_id'] }}">
                                <p class="text-sm font-medium text-slate-800">{{ $row['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $row['registration_number'] ?? '-' }} · {{ $row['reason'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>
        </div>
    @endif

    @if ($moving)
        <x-admin.card title="Jadwalkan Ulang Peserta" :subtitle="'Peserta: '.($moving->application->applicantName() ?? '-')">
            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label class="adm-label" for="move-session">Sesi tujuan</label>
                    <select id="move-session" wire:model="moveSessionId" class="adm-input">
                        <option value="">Pilih sesi tujuan</option>
                        @foreach ($sessions as $session)
                            @if ((int) $session->id !== (int) $moving->exam_session_id)
                                <option value="{{ $session->id }}">{{ $session->name }} · {{ $session->timeRange() }} · {{ $session->room ?? $session->location }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="adm-label" for="move-reason">Alasan</label>
                    <input id="move-reason" type="text" wire:model="reason" class="adm-input" placeholder="contoh: bentrok jadwal">
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="move" class="adm-btn-primary adm-btn-sm">Simpan</button>
                    <button type="button" wire:click="closeMove" class="adm-btn-secondary adm-btn-sm">Batal</button>
                </div>
            </div>
        </x-admin.card>
    @endif

    @if ($schedule)
        <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
            <x-admin.card title="Kandidat Peserta" subtitle="Pendaftar terverifikasi yang belum memiliki penempatan aktif pada jenis ujian ini." :padding="false">
                <div class="border-b border-slate-100 px-5 py-3">
                    <label class="adm-label" for="manual-session">Sesi untuk penempatan manual</label>
                    <select id="manual-session" wire:model="sessionId" class="adm-input">
                        <option value="">Pilih sesi</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}">
                                {{ $session->name }} · sisa {{ $session->capacity === null ? 'tak terbatas' : max(0, $session->capacity - $session->active_participants_count) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($candidates->isEmpty())
                    <x-admin.empty-state icon="users" title="Tidak ada kandidat" description="Semua pendaftar terverifikasi sudah ditempatkan atau tidak ada yang cocok dengan filter." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($candidates as $candidate)
                            <div class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between" wire:key="candidate-{{ $candidate->id }}">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $candidate->applicantName() }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $candidate->registration_number ?? '-' }} · {{ $candidate->firstChoice?->name ?? '-' }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($candidate->getAttribute('exam_eligibility')['eligible'])
                                        <x-admin.badge tone="green">Memenuhi syarat</x-admin.badge>
                                    @else
                                        <x-admin.badge tone="yellow">{{ $candidate->getAttribute('exam_eligibility')['reason'] }}</x-admin.badge>
                                    @endif
                                    <button type="button" wire:click="assign({{ $candidate->id }})" wire:loading.attr="disabled" class="adm-btn-secondary adm-btn-sm">Tempatkan</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $candidates->links() }}</div>
                @endif
            </x-admin.card>

            <x-admin.card title="Peserta Terdaftar" subtitle="Riwayat penempatan tetap tersimpan walau peserta dipindahkan." :padding="false">
                @if ($participants->isEmpty())
                    <x-admin.empty-state icon="clipboard" title="Belum ada peserta" description="Peserta yang ditempatkan akan tampil di sini." />
                @else
                    <div class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                        @foreach ($participants as $participant)
                            <div class="px-5 py-3" wire:key="participant-{{ $participant->id }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $participant->application?->applicantName() ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $participant->application?->registration_number ?? '-' }} · {{ $participant->examSession?->name }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <x-admin.badge :tone="$participant->status->tone()">{{ $participant->status->label() }}</x-admin.badge>
                                        @if (in_array($participant->status->value, ['scheduled', 'absent'], true))
                                            <button type="button" wire:click="openMove({{ $participant->id }})" class="adm-btn-ghost adm-btn-sm">Pindahkan</button>
                                        @endif
                                    </div>
                                </div>

                                @if ($participant->histories->isNotEmpty())
                                    <details class="mt-1.5">
                                        <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-slate-700">
                                            Riwayat ({{ $participant->histories->count() }})
                                        </summary>
                                        <ul class="mt-1.5 space-y-1 border-l-2 border-slate-200 pl-3">
                                            @foreach ($participant->histories as $history)
                                                <li class="text-xs text-slate-500">
                                                    <span class="font-medium text-slate-700">{{ $history->to_status }}</span>
                                                    @if ($history->from_status) dari {{ $history->from_status }} @endif
                                                    · {{ $history->actor?->name ?? 'Sistem' }}
                                                    · {{ $history->created_at?->translatedFormat('d M Y H:i') }}
                                                    @if ($history->reason) — {{ $history->reason }} @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>
        </div>
    @endif
</div>
