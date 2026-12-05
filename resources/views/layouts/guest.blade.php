@php($settings = app(\App\Services\SettingService::class)->all())
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Portal Penerimaan Mahasiswa Baru Universitas Stella Maris Sumba.">
        <meta name="theme-color" content="#1e3a8a">

        <title>PMB UNMARIS - Universitas Stella Maris Sumba</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
        <link rel="preload" as="image" href="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }}" media="(min-width: 1024px)">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}" />
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased selection:bg-unmaris-blue selection:text-white">
        <div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden overflow-hidden bg-unmaris-blue lg:block">
                <img src="{{ asset('images/hero/hero-pmb-almamater-desktop-2560.webp') }}"
                     alt="Almamater Universitas Stella Maris Sumba"
                     width="2560" height="1440" fetchpriority="high" decoding="async"
                     class="absolute inset-0 h-full w-full object-cover opacity-40">
                <div class="absolute inset-0 bg-gradient-to-br from-unmaris-blue/95 via-unmaris-blue/85 to-royal-900/90" aria-hidden="true"></div>

                <div class="relative z-10 flex h-full min-h-screen flex-col justify-between p-10 text-white xl:p-14">
                    <a href="/" wire:navigate class="inline-flex w-fit items-center gap-4 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-yellow focus-visible:ring-offset-2 focus-visible:ring-offset-unmaris-blue">
                        <img src="{{ asset('images/logo.png') }}"
                             alt="Logo Universitas Stella Maris Sumba"
                             width="56" height="56" decoding="async"
                             class="h-14 w-14 rounded-2xl bg-white object-contain p-1 ring-1 ring-white/30">
                        <span>
                            <span class="block text-sm font-black uppercase tracking-[0.2em] text-unmaris-yellow">PMB UNMARIS</span>
                            <span class="mt-0.5 block text-xs font-semibold text-blue-100">Universitas Stella Maris Sumba</span>
                        </span>
                    </a>

                    <div class="max-w-lg">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-yellow">PMB {{ config('pmb.period.academic_year') }}</p>
                        <h1 class="mt-4 text-4xl font-black leading-[1.1] tracking-tight xl:text-5xl">
                            Mulai perjalanan kuliah Anda di <span class="text-unmaris-yellow">UNMARIS</span>.
                        </h1>
                        <p class="mt-5 text-base leading-relaxed text-blue-100">
                            Satu akun untuk mendaftar, melengkapi berkas, memantau seleksi, dan menerima pengumuman resmi PMB.
                        </p>

                        <ul class="mt-8 space-y-4">
                            @foreach ([
                                ['Pendaftaran online 24 jam', 'Daftar kapan saja tanpa perlu antre.'],
                                ['Pantau proses seleksi', 'Lihat status berkas dan hasil seleksi secara transparan.'],
                                ['Informasi resmi terpusat', 'Semua pengumuman PMB tersimpan dalam satu portal.'],
                            ] as $feature)
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-unmaris-yellow text-unmaris-blue" aria-hidden="true">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    <span>
                                        <span class="block text-sm font-bold text-white">{{ $feature[0] }}</span>
                                        <span class="mt-0.5 block text-sm leading-relaxed text-blue-100">{{ $feature[1] }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-8 rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                            <p class="text-sm font-bold text-white">Butuh bantuan?</p>
                            <p class="mt-1 text-sm leading-relaxed text-blue-100">Hubungi panitia PMB melalui WhatsApp resmi kampus.</p>
                            <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener"
                               class="mt-2 inline-flex rounded text-sm font-semibold text-unmaris-yellow hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-yellow">
                                WhatsApp Panitia &rarr;
                            </a>
                        </div>
                    </div>

                    <p class="text-xs text-blue-200">&copy; {{ date('Y') }} Universitas Stella Maris Sumba</p>
                </div>
            </aside>

            <main class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-6 lg:px-10 xl:px-16">
                <div class="mx-auto w-full max-w-md">
                    <div class="mb-6 flex justify-center lg:hidden">
                        <a href="/" wire:navigate class="inline-flex flex-col items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            <img src="{{ asset('images/logo.png') }}"
                                 alt="Logo Universitas Stella Maris Sumba"
                                 width="72" height="72" decoding="async"
                                 class="h-[72px] w-[72px] rounded-2xl bg-white object-contain p-1 ring-1 ring-slate-200">
                            <span class="text-center">
                                <span class="block text-lg font-black uppercase tracking-[0.18em] text-unmaris-blue">PMB UNMARIS</span>
                                <span class="mt-0.5 block text-xs font-semibold text-slate-500">Universitas Stella Maris Sumba</span>
                            </span>
                        </a>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl sm:p-8 lg:p-9">
                        {{ $slot }}
                    </div>

                    <div class="mt-6 flex items-center justify-center">
                        <a href="/" wire:navigate
                           class="inline-flex items-center gap-2 rounded text-sm font-bold text-slate-500 transition hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                            </svg>
                            Kembali ke Beranda
                        </a>
                    </div>

                    <p class="mt-4 text-center text-xs font-medium text-slate-500">
                        &copy; {{ date('Y') }} Universitas Stella Maris Sumba
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>
