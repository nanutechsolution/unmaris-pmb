<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application)
        <x-camaba.card class="text-center">
            <h1 class="text-lg font-bold text-slate-900">Hasil belum tersedia</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $setupError ?? 'Belum ada pendaftaran aktif.' }}</p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Seleksi</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Hasil Seleksi</h1>
            <p class="mt-1 text-sm text-slate-600">Hasil hanya ditampilkan setelah panitia mengumumkan keputusan resmi.</p>
        </div>

        @php $selection = $application->selection; @endphp

        @if (! $selection || ! $selection->announced_at)
            <x-camaba.card class="text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <x-camaba.icon name="clock" size="lg" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">Hasil belum diumumkan</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                    @if ($selection)
                        Keputusan seleksi sedang diproses. Tanggal pengumuman mengikuti jadwal penerimaan yang berlaku.
                    @else
                        Pendaftaran Anda belum masuk tahap seleksi. Pastikan pembayaran dan dokumen sudah terverifikasi.
                    @endif
                </p>
                <div class="mt-4 flex flex-col justify-center gap-2 sm:flex-row">
                    <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="primary">Kembali ke Beranda</x-camaba.button>
                    <x-camaba.button href="{{ route('public.schedule') }}" variant="secondary">Lihat Jadwal</x-camaba.button>
                </div>
            </x-camaba.card>
        @else
            @php $passed = $selection->status->value === 'passed'; @endphp
            <section class="overflow-hidden rounded-2xl {{ $passed ? 'bg-emerald-700' : 'bg-slate-800' }} text-white">
                <div class="p-6 sm:p-8">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $passed ? 'text-emerald-200' : 'text-slate-300' }}">Pengumuman Resmi PMB</p>
                    <h2 class="mt-2 text-3xl font-black">{{ $passed ? 'Selamat, Anda Lulus!' : 'Belum Lulus Seleksi' }}</h2>
                    <p class="mt-2 max-w-2xl text-sm {{ $passed ? 'text-emerald-100' : 'text-slate-300' }}">
                        @if ($passed)
                            Anda dinyatakan lulus seleksi penerimaan mahasiswa baru pada program studi berikut.
                        @else
                            Mohon maaf, Anda belum lulus pada seleksi periode ini. Terima kasih telah mendaftar di UNMARIS.
                        @endif
                    </p>

                    @if ($passed)
                        <div class="mt-5 rounded-xl bg-white/10 p-4 ring-1 ring-inset ring-white/15">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-200">Program Studi Diterima</p>
                            <p class="mt-1 text-lg font-bold">{{ $application->acceptedProgram?->name ?? $application->firstChoice?->name ?? '-' }}</p>
                            <p class="text-sm text-emerald-100">{{ $application->acceptedProgram?->degree ?? $application->firstChoice?->degree ?? '' }}</p>
                        </div>
                    @endif

                    <p class="mt-5 text-xs {{ $passed ? 'text-emerald-200' : 'text-slate-400' }}">Diumumkan {{ $selection->announced_at->translatedFormat('d M Y H:i') }}</p>
                </div>
            </section>

            <x-camaba.card>
                <h3 class="text-sm font-bold text-slate-900">Informasi Pendaftaran</h3>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">Nomor Pendaftaran</dt><dd class="mt-0.5 font-mono font-semibold text-slate-800">{{ $application->registration_number }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Nama</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ auth()->user()->name }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Pilihan 1</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->firstChoice?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Pilihan 2</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->secondChoice?->name ?? '-' }}</dd></div>
                </dl>
                @if ($selection->decision_notes)
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $selection->decision_notes }}</p>
                @endif
            </x-camaba.card>
        @endif
    @endif
</div>
