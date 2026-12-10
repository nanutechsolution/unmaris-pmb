@extends('layouts.public')

@section('title', 'Penerimaan Mahasiswa Baru')

@push('head')
    <link rel="preload" as="image" href="{{ asset('images/hero/hero-pmb-almamater-mobile-1080.webp') }}"
          media="(max-width: 767px)"
          imagesrcset="{{ asset('images/hero/hero-pmb-almamater-mobile-1080.webp') }} 1080w"
          imagesizes="100vw">
    <link rel="preload" as="image" href="{{ asset('images/hero/hero-pmb-almamater-mobile-1080.webp') }}"
          media="(min-width: 768px) and (max-width: 1023px)"
          imagesrcset="{{ asset('images/hero/hero-pmb-almamater-mobile-1080.webp') }} 1080w"
          imagesizes="100vw">
    <link rel="preload" as="image" href="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }}"
          media="(min-width: 1024px)"
          imagesrcset="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }} 2560w"
          imagesizes="100vw">
@endpush

@section('content')
    <section class="relative isolate overflow-hidden bg-[#081a48] lg:bg-unmaris-blue">
        {{-- Copy first in the DOM so it sits above the photo on small screens.
             From lg the photo is absolutely positioned underneath this copy. --}}
        <div class="public-hero relative z-10 px-4 py-10 sm:px-6 lg:mx-auto lg:flex lg:w-full lg:max-w-7xl lg:items-center lg:px-8 lg:py-20">
            <div class="max-w-[560px] text-white">
                <span class="inline-flex flex-wrap items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white">
                    <span class="h-1.5 w-1.5 rounded-full {{ $period?->isOpen() ? 'bg-emerald-300' : 'bg-amber-300' }}" aria-hidden="true"></span>
                    PMB {{ $period?->academicYear?->name ?? date('Y').'/'.(date('Y') + 1) }}
                    @if ($period)
                        <span class="text-white/50" aria-hidden="true">&middot;</span>
                        <span>{{ $period->isOpen() ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</span>
                    @endif
                </span>

                <h1 class="public-hero-title mt-5 font-bold tracking-tight">
                    Mulai Kuliah di <span class="text-unmaris-yellow">UNMARIS</span>.
                </h1>
                <p class="mt-4 max-w-[520px] text-base leading-relaxed text-blue-50 sm:text-lg">
                    Daftar online, lengkapi dokumen, dan pantau hasil seleksi.
                </p>
                @if (!empty($settings['pmb_tagline']))
                    <p class="mt-3 max-w-[520px] text-sm font-semibold italic leading-relaxed text-unmaris-yellow">&ldquo;{{ $settings['pmb_tagline'] }}&rdquo;</p>
                @endif

                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="public-btn-primary">
                        Daftar Sekarang
                    </a>
                    <a href="{{ route('public.guide') }}" class="public-btn-secondary">
                        Lihat Panduan
                    </a>
                </div>
            </div>
        </div>

        {{-- One <picture> for both modes: a full-bleed background layer. --}}
        <div class="absolute inset-0" aria-hidden="true">
            <picture class="block h-full">
                <source media="(max-width: 1023px)" type="image/webp"
                        srcset="{{ asset('images/hero/hero-pmb-almamater-mobile-1080.webp') }} 1080w"
                        sizes="100vw">
                <img src="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }}"
                     srcset="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }} 2560w"
                     sizes="100vw"
                     width="2560" height="1440" fetchpriority="high" decoding="async"
                     alt=""
                     class="public-hero-media h-full w-full object-cover">
            </picture>
            <div class="public-hero-scrim absolute inset-0"></div>
        </div>
    </section>

    <div class="relative z-20 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xl sm:p-6 lg:-mt-20">
            @if ($period)
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto] lg:items-center lg:gap-6">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Periode</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $period->name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $period->registration_start->translatedFormat('d M Y') }} – {{ $period->registration_end->translatedFormat('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Gelombang Aktif</p>
                        @if ($activeWave)
                            <p class="mt-1 text-sm font-bold text-slate-900">{{ $activeWave->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $activeWave->registration_start->translatedFormat('d M Y') }} – {{ $activeWave->registration_end->translatedFormat('d M Y') }}</p>
                        @else
                            <p class="mt-1 text-sm font-semibold text-slate-600">Belum ditetapkan</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Pengumuman</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $period->announcement_date?->translatedFormat('d M Y') ?? 'Menyusul' }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $period->isOpen() ? 'Pendaftaran sedang dibuka' : 'Pendaftaran ditutup' }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1 lg:text-right">
                        <a href="{{ route('public.schedule') }}" class="public-link text-sm">Lihat jadwal lengkap &rarr;</a>
                    </div>
                </div>
            @else
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Status Pendaftaran</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">Belum ada periode aktif</p>
                        <p class="mt-0.5 text-xs text-slate-500">Hubungi panitia PMB untuk informasi jadwal penerimaan berikutnya.</p>
                    </div>
                    <a href="{{ route('public.contact') }}" class="public-btn-outline shrink-0">Hubungi Panitia</a>
                </div>
            @endif
        </div>
    </div>

    <section class="public-container py-14 sm:py-16">
        <x-public.section-heading eyebrow="Jalur Masuk" title="Pilih jalur pendaftaran Anda"
            description="Setiap jalur memiliki proses seleksi dan biaya yang berbeda. Pastikan Anda memilih jalur yang sesuai.">
            <x-slot:link>
                <a href="{{ route('public.fees') }}" class="public-link text-sm">Lihat rincian biaya &rarr;</a>
            </x-slot:link>
        </x-public.section-heading>

        <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($paths as $path)
                <article class="public-card flex flex-col p-6">
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-royal-50 text-unmaris-blue" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-slate-600">{{ $path->code }}</span>
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $path->name }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $path->description ?: 'Informasi jalur pendaftaran akan diumumkan oleh panitia PMB.' }}</p>
                    <a href="{{ route('register') }}" class="mt-4 public-link text-sm">Daftar jalur {{ $path->name }} &rarr;</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center md:col-span-2 lg:col-span-3">
                    <p class="text-sm font-semibold text-slate-700">Jalur pendaftaran belum tersedia.</p>
                    <p class="mt-1 text-xs text-slate-500">Hubungi panitia PMB untuk informasi jalur yang dibuka.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="border-y border-slate-200 bg-white">
        <div class="public-container py-14 sm:py-16">
            <x-public.section-heading eyebrow="Program Studi" title="Pilihan program studi"
                description="Program studi yang dibuka pada penerimaan mahasiswa baru tahun ini.">
                <x-slot:link>
                    <a href="{{ route('public.programs') }}" class="public-link text-sm">Lihat semua {{ $programs->count() }} program studi &rarr;</a>
                </x-slot:link>
            </x-public.section-heading>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($programs as $program)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-royal-200 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-royal-50 text-unmaris-blue" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5"/></svg>
                            </span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">{{ $program->degree }}</span>
                        </div>
                        <h3 class="mt-4 text-base font-bold text-slate-900">{{ $program->name }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $program->faculty ?: 'Fakultas belum dicantumkan' }}</p>
                        @if ($program->accreditation)
                            <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                Terakreditasi {{ $program->accreditation }}
                            </span>
                        @endif
                        @if ($program->tuition_fee)
                            <p class="mt-1 text-xs text-slate-500">Biaya pendidikan <span class="font-bold text-slate-800">Rp {{ number_format((float) $program->tuition_fee, 0, ',', '.') }}</span></p>
                        @endif
                        @if ($program->description)
                            <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-600">{{ $program->description }}</p>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center sm:col-span-2 lg:col-span-3">
                        <p class="text-sm font-semibold text-slate-700">Data program studi belum tersedia.</p>
                        <p class="mt-1 text-xs text-slate-500">Hubungi panitia PMB untuk informasi program studi yang dibuka.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="public-container py-14 sm:py-16">
        <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
            <div>
                <p class="public-eyebrow">Alur Pendaftaran</p>
                <h2 class="mt-1 public-section-title">Empat langkah, satu portal.</h2>
                <p class="mt-3 max-w-md public-prose">Semua proses dilakukan online. Anda dapat kembali kapan saja untuk melanjutkan formulir dan memantau status.</p>
                <a href="{{ route('public.guide') }}" class="mt-5 public-btn-outline">Baca panduan lengkap</a>
            </div>
            <ol class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['Buat akun', 'Daftar dengan email aktif dan verifikasi alamat email.'],
                    ['Lengkapi data', 'Isi biodata, pendidikan, orang tua/wali, dan pilihan program studi.'],
                    ['Unggah & bayar', 'Unggah dokumen wajib, ajukan pendaftaran, lalu unggah bukti pembayaran.'],
                    ['Pantau hasil', 'Tunggu verifikasi panitia dan lihat pengumuman hasil seleksi.'],
                ] as $index => $step)
                    <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-unmaris-blue text-xs font-bold text-white">{{ $index + 1 }}</span>
                        <p class="mt-3 text-sm font-bold text-slate-900">{{ $step[0] }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $step[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @push('head')
        <style>
            #facilities-track { scrollbar-width: none; -ms-overflow-style: none; }
            #facilities-track::-webkit-scrollbar { display: none; }
        </style>
    @endpush

    <section class="public-container pb-14 sm:pb-16" aria-label="Fasilitas unggulan kampus">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="public-eyebrow">Fasilitas Unggulan</p>
                <h2 class="mt-1 public-section-title">Belajar di lingkungan yang mendukung</h2>
                <p class="mt-3 max-w-xl public-prose">Fasilitas kampus yang menunjang pembelajaran dan praktik mahasiswa Universitas Stella Maris Sumba.</p>
            </div>
            @if ($facilities->count() > 3)
                <div id="facilities-controls" class="flex gap-2">
                    <button type="button" id="facilities-prev" aria-controls="facilities-track" aria-label="Fasilitas sebelumnya"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full border border-slate-300 bg-white text-unmaris-blue transition hover:border-royal-300 hover:bg-royal-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-300 disabled:hover:bg-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    </button>
                    <button type="button" id="facilities-next" aria-controls="facilities-track" aria-label="Fasilitas berikutnya"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full border border-slate-300 bg-white text-unmaris-blue transition hover:border-royal-300 hover:bg-royal-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-300 disabled:hover:bg-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>
                </div>
            @endif
        </div>

        @if ($facilities->isNotEmpty())
            <div id="facilities-track" tabindex="0" role="region" aria-roledescription="carousel" aria-label="Fasilitas unggulan"
                 class="mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto rounded-3xl pb-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue motion-safe:scroll-smooth">
                @foreach ($facilities as $facility)
                    <figure data-facility-card role="group" aria-roledescription="slide"
                            aria-label="{{ $loop->iteration }} dari {{ $facilities->count() }}: {{ $facility->name }}"
                            class="public-card w-[86%] shrink-0 snap-start overflow-hidden sm:w-[48%] lg:w-[31.8%]">
                        @if ($facility->image_path)
                            <img src="{{ $facility->imageUrl() }}" alt="{{ $facility->name }}" width="1200" height="750" loading="lazy" decoding="async"
                                 class="aspect-[16/10] w-full object-cover">
                        @else
                            <div class="flex aspect-[16/10] w-full items-center justify-center bg-gradient-to-br from-royal-50 via-white to-slate-100" aria-hidden="true">
                                <svg class="h-14 w-14 text-royal-200" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.902 59.902 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.702 50.702 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" /></svg>
                            </div>
                        @endif
                        <figcaption class="p-5">
                            <h3 class="text-sm font-bold text-slate-900">{{ $facility->name }}</h3>
                            @if ($facility->description)
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600">{{ $facility->description }}</p>
                            @endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>

            @if ($facilities->count() > 3)
                <div id="facilities-progress-wrap" class="mt-4 flex items-center gap-4">
                    <div class="h-1 flex-1 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                        <div id="facilities-progress" class="h-full w-0 rounded-full bg-unmaris-blue transition-[width] duration-150"></div>
                    </div>
                    <span id="facilities-counter" class="text-xs font-semibold tabular-nums text-slate-500" aria-hidden="true">1 / {{ $facilities->count() }}</span>
                </div>
                <p class="sr-only">Gunakan tombol sebelumnya dan berikutnya, atau geser area fasilitas untuk melihat fasilitas lainnya.</p>
            @endif

            @push('scripts')
                <script>
                    (function () {
                        var track = document.getElementById('facilities-track');
                        if (!track) return;
                        var prev = document.getElementById('facilities-prev');
                        var next = document.getElementById('facilities-next');
                        var bar = document.getElementById('facilities-progress');
                        var counter = document.getElementById('facilities-counter');
                        var wrap = document.getElementById('facilities-progress-wrap');
                        var controls = document.getElementById('facilities-controls');
                        var cards = track.querySelectorAll('[data-facility-card]');
                        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        function step() {
                            var card = cards[0];
                            return card ? card.getBoundingClientRect().width + 16 : 320;
                        }
                        function update() {
                            var max = track.scrollWidth - track.clientWidth;
                            if (max <= 4) {
                                if (wrap) wrap.style.display = 'none';
                                if (controls) controls.style.display = 'none';
                                return;
                            }
                            if (bar) bar.style.width = ((track.scrollLeft / max) * 100).toFixed(1) + '%';
                            if (counter) {
                                var idx = Math.min(cards.length, Math.max(1, Math.round(track.scrollLeft / step()) + 1));
                                counter.textContent = idx + ' / ' + cards.length;
                            }
                            if (prev) prev.disabled = track.scrollLeft <= 4;
                            if (next) next.disabled = track.scrollLeft >= max - 4;
                        }
                        if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: reduced ? 'auto' : 'smooth' }); });
                        if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: reduced ? 'auto' : 'smooth' }); });
                        track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
                        window.addEventListener('resize', update);
                        update();
                    })();
                </script>
            @endpush
        @else
            <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Fasilitas kampus belum diatur.</div>
        @endif
    </section>

    <section class="public-container pb-14 sm:pb-16" aria-label="Beasiswa, fasilitas, dan kegiatan mahasiswa">
        <x-public.section-heading eyebrow="Kehidupan Mahasiswa" title="Lebih dari sekadar kuliah"
            description="Belajar, praktik, berkarya, dan berprestasi — kembangkan potensi dan raih masa depan bersama Universitas Stella Maris Sumba.">
        </x-public.section-heading>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <article class="public-card p-6">
                <h3 class="text-base font-bold text-slate-900">Beasiswa Pendidikan</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-600">
                    <li><strong class="text-slate-800">KIP Kuliah</strong></li>
                    <li><strong class="text-slate-800">Beasiswa PEMDA</strong> — Pemerintah Kabupaten Sumba Barat Daya, Sumba Barat, dan Sumba Tengah</li>
                </ul>
                <p class="mt-3 text-xs leading-relaxed text-slate-500">Hubungi panitia PMB untuk informasi dan ketentuan masing-masing beasiswa.</p>
            </article>

            <article class="public-card p-6">
                <h3 class="text-base font-bold text-slate-900">Kegiatan Mahasiswa</h3>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-600">
                    <li><strong class="text-slate-800">Olahraga:</strong> futsal, voli, dan kegiatan olahraga lainnya</li>
                    <li><strong class="text-slate-800">Seni dan budaya:</strong> tari tradisional, musik, dan kreativitas seni</li>
                    <li><strong class="text-slate-800">Organisasi:</strong> BEM, kepemimpinan, dan pengembangan karakter</li>
                    <li><strong class="text-slate-800">Multimedia:</strong> fotografi, videografi, desain grafis, dan jurnalistik</li>
                    <li><strong class="text-slate-800">Pengembangan diri:</strong> pelatihan, seminar, kompetisi, dan kegiatan sosial</li>
                </ul>
            </article>
        </div>
    </section>

    <section class="border-y border-slate-200 bg-white">
        <div class="public-container py-14 sm:py-16">
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="public-card p-6 sm:p-8">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="public-eyebrow">Biaya</p>
                            <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Biaya pendaftaran</h2>
                        </div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m3-9.75c0-1.036-1.343-1.875-3-1.875s-3 .839-3 1.875 1.343 1.875 3 1.875 3 .839 3 1.875-1.343 1.875-3 1.875-3-.839-3-1.875"/></svg>
                        </span>
                    </div>
                    <dl class="mt-5 divide-y divide-slate-100">
                        @forelse ($fees as $fee)
                            <div class="flex items-center justify-between gap-4 py-3 first:pt-0">
                                <dt class="text-sm text-slate-600">{{ $fee->admissionPath?->name ?? 'Jalur pendaftaran' }}</dt>
                                <dd class="text-sm font-bold text-slate-900">Rp {{ number_format((float) $fee->amount, 0, ',', '.') }}</dd>
                            </div>
                        @empty
                            <p class="py-3 text-sm text-slate-500">Biaya pendaftaran belum dikonfigurasi untuk periode aktif.</p>
                        @endforelse
                    </dl>
                    @if (!empty($settings['registration_fee_note']))
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">{{ $settings['registration_fee_note'] }}</p>
                    @endif
                    <a href="{{ route('public.fees') }}" class="mt-4 public-link text-sm">Detail biaya &rarr;</a>
                </div>

                <div class="public-card p-6 sm:p-8">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="public-eyebrow">Jadwal</p>
                            <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Tahapan penting</h2>
                        </div>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-royal-50 text-unmaris-blue" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        </span>
                    </div>
                    <ol class="mt-5 space-y-3">
                        @forelse ($scheduleItems as $item)
                            <li class="flex gap-3">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-unmaris-yellow ring-4 ring-yellow-100" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">{{ $item->title }}</p>
                                    <p class="text-xs text-slate-500">
                                        @if ($item->starts_on && $item->ends_on && $item->starts_on->ne($item->ends_on))
                                            {{ $item->starts_on->translatedFormat('d M Y') }} – {{ $item->ends_on->translatedFormat('d M Y') }}
                                        @elseif ($item->starts_on)
                                            {{ $item->starts_on->translatedFormat('d M Y') }}
                                        @else
                                            Menyusul
                                        @endif
                                    </p>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Rincian jadwal belum diatur.</li>
                        @endforelse
                    </ol>
                    <a href="{{ route('public.schedule') }}" class="mt-4 public-link text-sm">Jadwal lengkap &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    @if ($faqs->isNotEmpty())
        <section class="public-container py-14 sm:py-16">
            <x-public.section-heading eyebrow="FAQ" title="Pertanyaan yang sering diajukan"
                description="Belum menemukan jawaban? Hubungi panitia melalui halaman kontak.">
                <x-slot:link>
                    <a href="{{ route('public.faq') }}" class="public-link text-sm">Semua FAQ &rarr;</a>
                </x-slot:link>
            </x-public.section-heading>

            <div class="mt-6 grid gap-3 lg:grid-cols-2">
                @foreach ($faqs as $faq)
                    <details class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <summary class="cursor-pointer list-none rounded text-sm font-bold text-slate-900 marker:hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            <span class="flex items-center justify-between gap-4">
                                {{ $faq->question }}
                                <span class="text-slate-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                            </span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if ($announcements->isNotEmpty())
        <section class="border-y border-slate-200 bg-white">
            <div class="public-container py-14 sm:py-16">
                <x-public.section-heading eyebrow="Informasi" title="Pengumuman terbaru">
                    <x-slot:link>
                        <a href="{{ route('public.announcements') }}" class="public-link text-sm">Lihat semua &rarr;</a>
                    </x-slot:link>
                </x-public.section-heading>

                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach ($announcements as $announcement)
                        <a href="{{ route('public.announcement', $announcement->slug) }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-royal-200 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            <p class="text-xs font-medium text-slate-500">{{ $announcement->published_at?->translatedFormat('d M Y') }}</p>
                            <h3 class="mt-2 text-base font-bold text-slate-900 group-hover:text-unmaris-blue">{{ $announcement->title }}</h3>
                            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 140) }}</p>
                            <span class="mt-4 text-xs font-semibold text-unmaris-blue">Baca selengkapnya &rarr;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="public-container py-14 sm:py-16">
        <div class="relative overflow-hidden rounded-3xl bg-unmaris-blue px-6 py-10 text-white sm:px-10 sm:py-12">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-unmaris-yellow/20 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-unmaris-yellow">Butuh bantuan?</p>
                    <h2 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Hubungi panitia sebelum mendaftar</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-blue-100">Tim PMB siap membantu proses pendaftaran, dokumen, dan pembayaran Anda melalui WhatsApp resmi.</p>
                </div>
                <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                    <a href="{{ route('public.contact') }}" class="public-btn-primary">Hubungi Panitia</a>
                    <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener" class="public-btn-secondary">
                        WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
