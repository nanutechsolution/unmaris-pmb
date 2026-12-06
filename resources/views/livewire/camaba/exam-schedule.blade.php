<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    <div>
        <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Seleksi</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Jadwal Ujian</h1>
        <p class="mt-1 text-sm text-slate-600">Jadwal ujian tulis dan wawancara Anda beserta kartu ujian resmi.</p>
    </div>

    @if (! $application)
        <x-camaba.card class="text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <x-camaba.icon name="calendar" size="lg" />
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-900">Belum ada jadwal</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                {{ $setupError ?? 'Belum ada pendaftaran aktif. Selesaikan pendaftaran Anda terlebih dahulu.' }}
            </p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @elseif ($participants->isEmpty())
        @php $examStageReached = in_array($application->status, [\App\Enums\ApplicationStatus::Verified, \App\Enums\ApplicationStatus::Accepted, \App\Enums\ApplicationStatus::Rejected], true); @endphp
        <x-camaba.card class="text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <x-camaba.icon name="clock" size="lg" />
            </span>
            @if ($examStageReached)
                <h2 class="mt-4 text-lg font-bold text-slate-900">Jadwal ujian belum tersedia</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                    Pendaftaran Anda sudah terverifikasi panitia. Panitia belum menetapkan jadwal atau penempatan ujian untuk Anda — pantau halaman ini dan notifikasi Anda, jadwal akan muncul di sini setelah ditetapkan.
                </p>
            @else
                <h2 class="mt-4 text-lg font-bold text-slate-900">Belum masuk tahap ujian</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                    Jadwal ujian tersedia setelah pendaftaran Anda terverifikasi panitia. Status pendaftaran Anda saat ini: {{ $application->status->label() }}. Selesaikan tahap pendaftaran Anda terlebih dahulu.
                </p>
            @endif
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        @php
            $active = $participants->filter(fn ($participant) => $participant->isActive());
            $history = $participants->filter(fn ($participant) => ! $participant->isActive());
        @endphp

        @if ($active->isEmpty())
            <x-camaba.alert tone="info">Saat ini tidak ada penempatan ujian aktif. Riwayat penempatan sebelumnya tetap ditampilkan di bawah.</x-camaba.alert>
        @endif

        @foreach ($active as $participant)
            @php
                $session = $participant->examSession;
                $schedule = $session?->examSchedule;
                $published = $schedule?->isPublished() ?? false;
            @endphp

            <x-camaba.card wire:key="active-exam-{{ $participant->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-camaba.badge :tone="$participant->status->value === 'attended' ? 'valid' : 'info'">
                                {{ $participant->status->label() }}
                            </x-camaba.badge>
                            <x-camaba.badge tone="neutral">{{ $schedule?->exam_type?->label() ?? 'Ujian' }}</x-camaba.badge>
                            @unless ($published)
                                <x-camaba.badge tone="pending">Menunggu publikasi</x-camaba.badge>
                            @endunless
                        </div>
                        <h2 class="mt-2 text-lg font-bold text-slate-900">{{ $schedule?->title ?? 'Jadwal Ujian' }}</h2>
                        <p class="text-sm text-slate-600">{{ $session?->name }}</p>
                    </div>

                    @if ($published && $participant->isActive())
                        <x-camaba.button :href="route('camaba.exam-card', $participant)" variant="primary" class="w-full sm:w-auto">
                            <x-camaba.icon name="document" size="sm" /> Unduh Kartu Ujian
                        </x-camaba.button>
                    @endif
                </div>

                @if ($published)
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div class="flex items-start gap-2">
                            <span class="mt-0.5 text-slate-400"><x-camaba.icon name="calendar" size="sm" /></span>
                            <div>
                                <dt class="text-xs text-slate-500">Tanggal</dt>
                                <dd class="font-semibold text-slate-800">{{ $schedule?->exam_date?->translatedFormat('l, d F Y') }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="mt-0.5 text-slate-400"><x-camaba.icon name="clock" size="sm" /></span>
                            <div>
                                <dt class="text-xs text-slate-500">Waktu</dt>
                                <dd class="font-semibold text-slate-800">{{ $session?->timeRange() }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2 sm:col-span-2">
                            <span class="mt-0.5 text-slate-400"><x-camaba.icon name="map-pin" size="sm" /></span>
                            <div>
                                <dt class="text-xs text-slate-500">Lokasi</dt>
                                <dd class="font-semibold text-slate-800">
                                    {{ $session?->location }}
                                    @if ($session?->building) &middot; {{ $session->building }} @endif
                                    @if ($session?->room) &middot; Ruang {{ $session->room }} @endif
                                </dd>
                            </div>
                        </div>
                    </dl>

                    @if ($schedule?->instructions)
                        <div class="mt-4 rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Petunjuk Peserta</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $schedule->instructions }}</p>
                        </div>
                    @endif
                @else
                    <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                        Detail jadwal akan tampil setelah panitia mempublikasikan jadwal ujian.
                    </p>
                @endif
            </x-camaba.card>
        @endforeach

        @if ($history->isNotEmpty())
            <x-camaba.card :padding="false">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Penempatan Ujian</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Penempatan lama tetap ditampilkan untuk transparansi.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($history as $participant)
                        @php
                            $session = $participant->examSession;
                            $schedule = $session?->examSchedule;
                            $tone = match ($participant->status->value) {
                                'attended' => 'valid',
                                'absent' => 'rejected',
                                'rescheduled' => 'pending',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="px-5 py-3" wire:key="history-exam-{{ $participant->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">
                                        {{ $schedule?->exam_type?->label() ?? 'Ujian' }} · {{ $schedule?->exam_date?->translatedFormat('d M Y') ?? '-' }}
                                    </p>
                                    <p class="text-xs text-slate-500">{{ $session?->name }} · {{ $session?->timeRange() }}</p>
                                </div>
                                <x-camaba.badge :tone="$tone">{{ $participant->status->label() }}</x-camaba.badge>
                            </div>
                            {{-- Participant notes are internal operational/admin records and are
                                 intentionally not rendered here. Reasons for reschedule/cancellation
                                 are delivered through notifications instead. --}}
                        </div>
                    @endforeach
                </div>
            </x-camaba.card>
        @endif

        <x-camaba.card>
            <h2 class="text-sm font-bold text-slate-900">Informasi Pendaftaran</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Nomor Pendaftaran</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-slate-800">{{ $application->registration_number ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Nama</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $application->applicantName() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Program Studi Pilihan 1</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $application->firstChoice?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Jalur</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $application->admissionPath?->name ?? '-' }}</dd>
                </div>
            </dl>
        </x-camaba.card>
    @endif
</div>
