<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning" title="Pendaftaran belum dapat dimulai">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application && $setupError)
        <x-camaba.card class="text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <x-camaba.icon name="information-circle" size="lg" />
            </span>
            <h1 class="mt-4 text-xl font-bold text-slate-900">Belum ada periode pendaftaran</h1>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">{{ $setupError ?? 'Silakan cek jadwal penerimaan atau hubungi panitia PMB.' }}</p>
            <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                <x-camaba.button href="{{ route('public.schedule') }}" variant="primary">Lihat Jadwal</x-camaba.button>
                <x-camaba.button href="{{ route('public.contact') }}" variant="secondary">Hubungi Panitia</x-camaba.button>
            </div>
        </x-camaba.card>
    @elseif (! $application)
        {{-- Akun baru: registrasi akun selesai, pendaftaran PMB belum dimulai.
             Tidak ada ringkasan pilihan program studi atau gelombang di sini
             karena calon mahasiswa belum memilih apa pun. --}}
        <x-camaba.card class="text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <x-camaba.icon name="check-circle" size="lg" />
            </span>
            <h1 class="mt-4 text-xl font-bold text-slate-900">Akun Anda berhasil dibuat</h1>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">Halo, {{ auth()->user()->name }}. Anda <strong>belum memulai pendaftaran</strong> — tahap ini baru pembuatan akun. Pilihan program studi dan gelombang akan Anda tentukan sendiri saat mengisi formulir pendaftaran.</p>
            <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                <x-camaba.button href="{{ route('camaba.formulir') }}" variant="primary">Mulai Mengisi Formulir</x-camaba.button>
                <x-camaba.button href="{{ route('public.schedule') }}" variant="secondary">Lihat Jadwal</x-camaba.button>
            </div>
        </x-camaba.card>
    @else
        <section class="overflow-hidden rounded-2xl bg-unmaris-blue text-white">
            <div class="relative p-5 sm:p-6">
                <div class="pointer-events-none absolute -right-16 -top-20 h-52 w-52 rounded-full bg-unmaris-yellow/20 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-200">Portal Calon Mahasiswa</p>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Halo, {{ auth()->user()->name }}</h1>
                        <p class="mt-1 text-sm text-blue-100">{{ $application->admissionPeriod?->name ?? 'Pendaftaran' }} &middot; {{ $application->admissionPath?->name ?? 'Belum memilih jalur' }}</p>
                    </div>
                    <div class="shrink-0 rounded-xl bg-white/10 px-4 py-3 text-left ring-1 ring-inset ring-white/15">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Nomor Pendaftaran</p>
                        <p class="mt-1 font-mono text-sm font-bold">{{ $application->registration_number ?? 'Belum diterbitkan' }}</p>
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-bold">
                            <span class="h-1.5 w-1.5 rounded-full bg-unmaris-yellow"></span>
                            {{ $application->status->label() }}
                        </p>
                    </div>
                </div>

                <div class="relative mt-5 flex flex-col gap-3 rounded-xl bg-white/10 p-4 ring-1 ring-inset ring-white/10 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Langkah berikutnya</p>
                        <p class="mt-1 text-sm font-semibold">{{ $nextAction['label'] ?? 'Tidak ada tindakan' }}</p>
                    </div>
                    @if ($nextAction)
                        <a href="{{ route($nextAction['route']) }}" class="inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-lg bg-unmaris-yellow px-4 py-2 text-sm font-bold text-unmaris-blue hover:bg-yellow-400">
                            Lanjutkan
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-[1.35fr_0.65fr]">
            <x-camaba.card>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Progres Pendaftaran</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Selesaikan setiap tahap secara berurutan.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                        {{ collect($progress)->where('state', 'done')->count() }}/{{ count($progress) }}
                    </span>
                </div>

                <ol class="mt-4 space-y-3">
                    @foreach ($progress as $item)
                        <li class="flex items-start gap-3">
                            <span @class([
                                'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full',
                                'bg-emerald-100 text-emerald-700' => $item['state'] === 'done',
                                'bg-amber-100 text-amber-700' => $item['state'] === 'action',
                                'bg-slate-100 text-slate-400' => $item['state'] === 'pending',
                            ])>
                                @if ($item['state'] === 'done')
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                @else
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800">{{ $item['label'] }}</p>
                                <p class="text-xs text-slate-500">{{ $item['hint'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-camaba.card>

            <div class="space-y-4">
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Pendaftaran Anda
                        @if ($application->isDraft())
                            <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700">Draf — belum diajukan</span>
                        @endif
                    </h2>
                    @if ($application->isDraft() && ! $application->hasSelectedFirstChoice())
                        <p class="mt-3 text-xs leading-relaxed text-slate-600">Anda belum memulai pendaftaran. Pilih jalur masuk dan program studi agar tagihan biaya pendaftaran diterbitkan.</p>
                        <a href="{{ route('camaba.mulai') }}" class="mt-4 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Mulai pendaftaran &rarr;</a>
                    @else
                        <dl class="mt-3 space-y-3 text-sm">
                            <div><dt class="text-xs text-slate-500">Jalur Masuk</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->admissionPath?->name ?? 'Belum memilih' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Pilihan 1</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->firstChoice?->name ?? 'Belum memilih' }} ({{ $application->firstChoice?->degree ?? '-' }})</dd></div>
                            <div><dt class="text-xs text-slate-500">Pilihan 2</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->secondChoice?->name ?? 'Tidak memilih' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Gelombang</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->admissionWave?->name ?? 'Belum memilih' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Biaya Pendaftaran</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->payment ? 'Rp '.number_format((float) $application->payment->amount, 0, ',', '.') : 'Tagihan belum dibuat' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Sumber Informasi</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->registrationSourceLabel() }}@if ($application->registration_source_notes) &middot; {{ $application->registration_source_notes }} @endif</dd></div>
                        </dl>
                        @if ($application->isDraft())
                            <p class="mt-3 text-xs leading-relaxed text-slate-500">Pendaftaran ini masih berupa draf dan belum dikirim. Pendaftaran baru dianggap final setelah Anda mengajukannya.</p>
                            @if ($application->payment?->status->value !== 'verified')
                                <a href="{{ route('camaba.pembayaran') }}" class="mt-4 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Lanjutkan pembayaran &rarr;</a>
                            @else
                                <a href="{{ route('camaba.formulir') }}" class="mt-4 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Lanjutkan formulir &rarr;</a>
                            @endif
                        @else
                            <a href="{{ route('camaba.formulir') }}" class="mt-4 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Lihat formulir &rarr;</a>
                        @endif
                    @endif
                </x-camaba.card>

                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Pembayaran</h2>
                    @if ($application->payment)
                        <p class="mt-2 text-xs text-slate-500">Tagihan {{ $application->payment->invoice_number }}</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format((float) $application->payment->amount, 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs font-semibold {{ $application->payment->status->tone() === 'green' ? 'text-emerald-700' : ($application->payment->status->tone() === 'red' ? 'text-red-600' : 'text-amber-700') }}">{{ $application->payment->status->label() }}</p>
                        <a href="{{ route('camaba.pembayaran') }}" class="mt-3 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Buka pembayaran &rarr;</a>
                    @else
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">Tagihan dibuat setelah Anda mengajukan pendaftaran.</p>
                    @endif
                </x-camaba.card>
            </div>
        </div>

        <x-camaba.card>
            <h2 class="text-sm font-bold text-slate-900">Riwayat Status</h2>
            @if ($application->statusHistories->isEmpty())
                <p class="mt-2 text-xs text-slate-500">Belum ada riwayat. Riwayat muncul setelah Anda mengajukan pendaftaran.</p>
            @else
                <ol class="mt-4 space-y-4">
                    @foreach ($application->statusHistories->take(8) as $history)
                        <li class="flex gap-3">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-unmaris-blue"></span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800">{{ $history->stage->label() }}: {{ ucfirst(str_replace('_', ' ', $history->to_status)) }}</p>
                                @if ($history->notes)<p class="mt-0.5 text-xs text-slate-500">{{ $history->notes }}</p>@endif
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $history->created_at?->translatedFormat('d M Y H:i') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-camaba.card>
    @endif
</div>
