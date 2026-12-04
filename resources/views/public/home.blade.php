@extends('layouts.public')

@section('title', 'Penerimaan Mahasiswa Baru')

@section('content')
    <section class="relative overflow-hidden bg-unmaris-blue text-white">
        <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-unmaris-yellow/20 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-blue-400/20 blur-3xl"></div>
        <div class="relative mx-auto grid w-full max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:px-8 lg:py-24">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-blue-100 ring-1 ring-inset ring-white/15">
                    <span class="h-1.5 w-1.5 rounded-full bg-unmaris-yellow"></span>
                    PMB {{ $period?->academicYear?->name ?? date('Y').'/'.(date('Y') + 1) }}
                </span>
                <h1 class="mt-5 max-w-2xl text-4xl font-black leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
                    Mulai kuliah di <span class="text-unmaris-yellow">UNMARIS</span>, bangun masa depan dari Sumba.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-blue-100 sm:text-lg">
                    Daftar secara online, lengkapi dokumen dari mana saja, dan pantau setiap tahap seleksi melalui satu portal resmi.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex min-h-[48px] items-center justify-center rounded-lg bg-unmaris-yellow px-6 py-3 text-sm font-bold text-unmaris-blue shadow-sm transition hover:bg-yellow-400">
                        Daftar Sekarang
                    </a>
                    <a href="{{ route('public.guide') }}" class="inline-flex min-h-[48px] items-center justify-center rounded-lg border border-white/25 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                        Lihat Panduan
                    </a>
                </div>

                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-xs font-medium text-blue-100">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Pendaftaran online 24 jam</span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Dokumen tersimpan privat</span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Status seleksi transparan</span>
                </div>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur sm:p-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-200">Status Pendaftaran</p>
                @if ($period)
                    <p class="mt-2 text-2xl font-bold">{{ $period->name }}</p>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <span class="text-blue-100">Periode</span>
                            <span class="text-right font-semibold">{{ $period->registration_start->translatedFormat('d M Y') }} – {{ $period->registration_end->translatedFormat('d M Y') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                            <span class="text-blue-100">Pengumuman</span>
                            <span class="text-right font-semibold">{{ $period->announcement_date?->translatedFormat('d M Y') ?? 'Menyusul' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-blue-100">Status</span>
                            <span @class([
                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold',
                                'bg-emerald-400/20 text-emerald-100' => $period->isOpen(),
                                'bg-amber-400/20 text-amber-100' => ! $period->isOpen(),
                            ])>
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $period->isOpen() ? 'Dibuka' : 'Ditutup' }}
                            </span>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-lg font-semibold">Belum ada periode aktif</p>
                    <p class="mt-2 text-sm text-blue-100">Silakan hubungi panitia PMB untuk informasi jadwal penerimaan berikutnya.</p>
                @endif

                <a href="{{ route('public.schedule') }}" class="mt-5 inline-flex text-sm font-semibold text-unmaris-yellow hover:underline">Lihat jadwal lengkap &rarr;</a>
            </div>
        </div>
    </section>

    <section class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Program Studi</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pilihan program studi</h2>
            </div>
            <a href="{{ route('public.programs') }}" class="text-sm font-semibold text-unmaris-blue hover:underline">Lihat semua &rarr;</a>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($programs as $program)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-unmaris-blue">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5"/></svg>
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">{{ $program->degree }}</span>
                    </div>
                    <h3 class="mt-4 text-base font-bold text-slate-900">{{ $program->name }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $program->faculty ?: 'Fakultas belum dicantumkan' }}</p>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center sm:col-span-2 lg:col-span-3">
                    <p class="text-sm font-semibold text-slate-700">Data program studi belum tersedia.</p>
                    <p class="mt-1 text-xs text-slate-500">Hubungi panitia PMB untuk informasi program studi yang dibuka.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="border-y border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Alur Pendaftaran</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Empat langkah, satu portal.</h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-600">Semua proses dilakukan online. Anda dapat kembali kapan saja untuk melanjutkan formulir dan memantau status.</p>
                </div>
                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['Buat akun', 'Daftar dengan email aktif dan verifikasi alamat email.'],
                        ['Lengkapi data', 'Isi biodata, pendidikan, orang tua/wali, dan pilihan program studi.'],
                        ['Unggah & bayar', 'Unggah dokumen wajib, ajukan pendaftaran, lalu unggah bukti pembayaran.'],
                        ['Pantau hasil', 'Tunggu verifikasi panitia dan lihat pengumuman hasil seleksi.'],
                    ] as $index => $step)
                        <li class="rounded-xl border border-slate-200 p-4">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-unmaris-blue text-xs font-bold text-white">{{ $index + 1 }}</span>
                            <p class="mt-3 text-sm font-bold text-slate-900">{{ $step[0] }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $step[1] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    @if ($announcements->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Informasi</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Pengumuman terbaru</h2>
                </div>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($announcements as $announcement)
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">{{ $announcement->published_at?->translatedFormat('d M Y') }}</p>
                        <h3 class="mt-2 text-base font-bold text-slate-900">{{ $announcement->title }}</h3>
                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 140) }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto w-full max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-unmaris-blue px-6 py-10 text-white sm:px-10">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Butuh bantuan sebelum mendaftar?</h2>
                    <p class="mt-2 max-w-xl text-sm text-blue-100">Hubungi panitia PMB melalui WhatsApp. Kami siap membantu proses pendaftaran Anda.</p>
                </div>
                <a href="{{ route('public.contact') }}" class="inline-flex min-h-[46px] shrink-0 items-center justify-center rounded-lg bg-unmaris-yellow px-6 py-3 text-sm font-bold text-unmaris-blue hover:bg-yellow-400">Hubungi Panitia</a>
            </div>
        </div>
    </section>
@endsection
