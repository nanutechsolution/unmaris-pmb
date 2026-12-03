<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Portal Penerimaan Mahasiswa Baru Universitas Stella Maris Sumba.">

        <title>PMB UNMARIS - Universitas Stella Maris Sumba</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}" />
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-50 selection:bg-unmaris-blue selection:text-white">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-unmaris-yellow/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-unmaris-blue/10 blur-3xl"></div>

            <div class="relative z-10 mx-auto flex min-h-screen w-full max-w-6xl flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
                <div class="grid items-center gap-8 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">
                    <aside class="hidden lg:block">
                        <a href="/" wire:navigate class="group inline-flex items-center gap-4">
                            <img src="{{ asset('images/logo.png') }}"
                                onerror="this.src='https://ui-avatars.com/api/?name=UN&background=1e3a8a&color=facc15&size=128'"
                                alt="Logo Universitas Stella Maris Sumba"
                                class="h-16 w-16 rounded-2xl border-4 border-black bg-white object-contain shadow-neo-sm transition group-hover:-translate-y-0.5">
                            <span>
                                <span class="block text-sm font-black uppercase tracking-[0.2em] text-unmaris-blue">PMB UNMARIS</span>
                                <span class="mt-0.5 block text-xs font-semibold text-slate-500">Universitas Stella Maris Sumba</span>
                            </span>
                        </a>

                        <h1 class="mt-10 max-w-lg text-4xl font-black leading-[1.1] tracking-tight text-unmaris-blue">
                            Mulai perjalanan
                            <span class="relative inline-block">
                                <span class="relative z-10">kuliah Anda</span>
                                <span class="absolute bottom-1 left-0 z-0 h-3 w-full rounded-full bg-unmaris-yellow"></span>
                            </span>
                            di UNMARIS.
                        </h1>
                        <p class="mt-5 max-w-md text-base leading-relaxed text-slate-600">
                            Satu akun untuk mendaftar, melengkapi berkas, memantau seleksi, dan menerima pengumuman resmi PMB.
                        </p>

                        <ul class="mt-8 space-y-5">
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-black bg-unmaris-yellow text-unmaris-blue shadow-neo-sm">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">Pendaftaran online 24 jam</span>
                                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">Daftar kapan saja tanpa perlu antre.</span>
                                </span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-black bg-unmaris-yellow text-unmaris-blue shadow-neo-sm">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">Pantau proses seleksi</span>
                                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">Lihat status berkas dan hasil seleksi secara transparan.</span>
                                </span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-black bg-unmaris-yellow text-unmaris-blue shadow-neo-sm">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">Informasi resmi terpusat</span>
                                    <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">Semua pengumuman PMB tersimpan dalam satu portal.</span>
                                </span>
                            </li>
                        </ul>

                        <div class="mt-10 rounded-2xl border-2 border-black/10 bg-white/70 p-5 backdrop-blur">
                            <p class="text-sm font-bold text-slate-800">Butuh bantuan?</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                Hubungi panitia PMB melalui nomor WhatsApp yang tersedia di halaman beranda.
                            </p>
                        </div>
                    </aside>

                    <main class="w-full">
                        <div class="mb-6 flex justify-center lg:hidden">
                            <a href="/" wire:navigate class="group inline-flex flex-col items-center gap-3">
                                <img src="{{ asset('images/logo.png') }}"
                                    onerror="this.src='https://ui-avatars.com/api/?name=UN&background=1e3a8a&color=facc15&size=128'"
                                    alt="Logo Universitas Stella Maris Sumba"
                                    class="h-20 w-20 rounded-2xl border-4 border-black bg-white object-contain shadow-neo-sm transition group-hover:-translate-y-0.5">
                                <span class="text-center">
                                    <span class="block text-lg font-black uppercase tracking-[0.18em] text-unmaris-blue">PMB UNMARIS</span>
                                    <span class="mt-0.5 block text-xs font-semibold text-slate-500">Universitas Stella Maris Sumba</span>
                                </span>
                            </a>
                        </div>

                        <div class="rounded-3xl border-4 border-black bg-white p-6 shadow-neo-lg sm:p-8 lg:p-10">
                            {{ $slot }}
                        </div>

                        <div class="mt-6 flex items-center justify-center">
                            <a href="/" wire:navigate
                                class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 transition hover:text-unmaris-blue">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
                                </svg>
                                Kembali ke Beranda
                            </a>
                        </div>

                        <p class="mt-4 text-center text-xs font-medium text-slate-400">
                            &copy; {{ date('Y') }} Universitas Stella Maris Sumba
                        </p>
                    </main>
                </div>
            </div>
        </div>
    </body>
</html>
