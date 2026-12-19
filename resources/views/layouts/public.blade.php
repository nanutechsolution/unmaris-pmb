@php($settings = $settings ?? app(\App\Services\SettingService::class)->all())
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Portal resmi Penerimaan Mahasiswa Baru Universitas Stella Maris Sumba (UNMARIS).">
    <meta name="theme-color" content="#1e3a8a">
    <title>@yield('title', 'PMB UNMARIS') &middot; Universitas Stella Maris Sumba</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @stack('head')
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/public.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#main-content"
       class="sr-only rounded-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-unmaris-blue focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-unmaris-blue">
        Lewati ke konten utama
    </a>

    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="flex min-h-screen flex-col">
        <header x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 8"
                :class="scrolled ? 'shadow-sm' : ''"
                class="sticky top-0 z-40 border-b border-slate-200 bg-white backdrop-blur"
                @click.outside="open = false">
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo UNMARIS" width="40" height="40" decoding="async"
                         class="h-10 w-10 shrink-0 rounded-full object-contain ring-1 ring-slate-200">
                    <span class="hidden min-w-0 min-[380px]:block">
                        <span class="block truncate text-sm font-extrabold tracking-wide text-unmaris-blue">PMB UNMARIS</span>
                        <span class="hidden truncate text-[11px] font-medium text-slate-500 sm:block">Universitas Stella Maris Sumba</span>
                    </span>
                </a>

                <nav class="ml-auto hidden items-center gap-0 xl:flex" aria-label="Navigasi utama">
                    @foreach ([
                        ['route' => 'public.programs', 'label' => 'Program Studi', 'active' => 'public.programs'],
                        ['route' => 'public.requirements', 'label' => 'Persyaratan', 'active' => 'public.requirements'],
                        ['route' => 'public.fees', 'label' => 'Biaya', 'active' => 'public.fees'],
                        ['route' => 'public.schedule', 'label' => 'Jadwal', 'active' => 'public.schedule'],
                        ['route' => 'public.announcements', 'label' => 'Pengumuman', 'active' => 'public.announcement*'],
                        ['route' => 'public.guide', 'label' => 'Panduan', 'active' => 'public.guide'],
                        ['route' => 'public.faq', 'label' => 'FAQ', 'active' => 'public.faq'],
                        ['route' => 'public.contact', 'label' => 'Kontak', 'active' => 'public.contact'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}"
                           @class([
                               'rounded-lg px-2.5 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2',
                               'bg-royal-50 text-unmaris-blue' => request()->routeIs($item['active']),
                               'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs($item['active']),
                           ])>{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                <div class="ml-auto flex items-center gap-2 xl:ml-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex min-h-[40px] items-center rounded-lg bg-unmaris-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-royal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2 xl:inline-flex">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}"
                           class="public-btn-primary whitespace-nowrap !min-h-[40px] !rounded-lg !px-3 !py-2 sm:!px-4">
                            Daftar Sekarang
                        </a>
                    @endauth

                    <button type="button" @click="open = !open"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue xl:hidden"
                            :aria-expanded="open.toString()" aria-controls="public-mobile-menu"
                            :aria-label="open ? 'Tutup menu' : 'Buka menu'">
                        <svg x-show="! open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                        <svg x-show="open" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div id="public-mobile-menu" x-show="open" x-cloak x-transition class="border-t border-slate-200 bg-white xl:hidden">
                <nav class="mx-auto grid w-full max-w-7xl gap-1 px-4 py-3 sm:px-6" aria-label="Navigasi seluler">
                    @foreach ([
                        ['route' => 'public.programs', 'label' => 'Program Studi'],
                        ['route' => 'public.requirements', 'label' => 'Persyaratan'],
                        ['route' => 'public.fees', 'label' => 'Biaya'],
                        ['route' => 'public.schedule', 'label' => 'Jadwal'],
                        ['route' => 'public.announcements', 'label' => 'Pengumuman'],
                        ['route' => 'public.guide', 'label' => 'Panduan'],
                        ['route' => 'public.faq', 'label' => 'FAQ'],
                        ['route' => 'public.contact', 'label' => 'Kontak'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}" @click="open = false"
                           class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">{{ $item['label'] }}</a>
                    @endforeach

                    @guest
                        <a href="{{ route('login') }}" @click="open = false"
                           class="mt-1 rounded-lg border-t border-slate-100 px-3 pt-3 pb-2.5 text-sm font-semibold text-unmaris-blue hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Masuk ke akun</a>
                    @endguest
                </nav>
            </div>
        </header>

        <main id="main-content" class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-4 lg:px-8">
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo.png') }}" alt="UNMARIS" width="44" height="44" loading="lazy" decoding="async"
                             class="h-11 w-11 rounded-full object-contain ring-1 ring-slate-200">
                        <div>
                            <p class="text-sm font-extrabold text-unmaris-blue">PMB UNMARIS</p>
                            <p class="text-xs text-slate-500">Universitas Stella Maris Sumba</p>
                        </div>
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-600">
                        Portal resmi penerimaan mahasiswa baru. Satu akun untuk mendaftar, melengkapi berkas, dan memantau hasil seleksi.
                    </p>
                    <a href="{{ route('register') }}" class="mt-5 public-btn-primary !min-h-[44px] !px-5 !py-2.5">
                        Daftar Sekarang
                    </a>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Navigasi</p>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <a href="{{ route('public.programs') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Program Studi</a>
                        <a href="{{ route('public.requirements') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Persyaratan</a>
                        <a href="{{ route('public.fees') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Biaya</a>
                        <a href="{{ route('public.schedule') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Jadwal</a>
                        <a href="{{ route('public.announcements') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Pengumuman</a>
                        <a href="{{ route('public.guide') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Panduan</a>
                        <a href="{{ route('public.faq') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">FAQ</a>
                        <a href="{{ route('public.contact') }}" class="rounded text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Kontak</a>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Kontak Panitia</p>
                    @php($footerContacts = collect($contacts ?? [])->take(4))
                    @if ($footerContacts->isNotEmpty())
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($footerContacts as $member)
                                <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                    <span class="font-semibold text-slate-800">{{ $member->user?->name ?? 'Panitia PMB' }}</span>
                                    <span class="text-xs text-slate-500">{{ $member->position->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('public.contact') }}" class="mt-3 inline-flex rounded text-sm font-semibold text-unmaris-blue hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Lihat semua kontak &rarr;</a>
                    @else
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">Hubungi panitia PMB melalui WhatsApp resmi kampus.</p>
                    @endif
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sekretariat PMB</p>
                    <address class="mt-3 not-italic text-sm leading-relaxed text-slate-600">
                        {{ $settings['campus_address'] ?? 'Jl. Karya Kasih No. 5, Tambolaka, Kabupaten Sumba Barat Daya' }}
                    </address>
                    <a href="mailto:{{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}"
                       class="mt-2 inline-flex rounded text-sm text-slate-600 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                        {{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}
                    </a>
                    <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener"
                       class="mt-2 inline-flex rounded text-sm font-semibold text-unmaris-blue hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                        WhatsApp Panitia PMB
                    </a>
                    @php($socialLinks = array_filter([
                        'Instagram' => $settings['campus_instagram'] ?? null,
                        'TikTok' => $settings['campus_tiktok'] ?? null,
                        'Facebook' => $settings['campus_facebook'] ?? null,
                        'YouTube' => $settings['campus_youtube'] ?? null,
                    ]))
                    @if ($socialLinks)
                        <p class="mt-5 text-xs font-bold uppercase tracking-wider text-slate-500">Media Sosial</p>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach ($socialLinks as $platform => $url)
                                <li>
                                    <a href="{{ $url }}" target="_blank" rel="noopener"
                                       class="inline-flex rounded font-semibold text-slate-700 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                                        {{ $platform }}
                                        <span class="ml-1.5 text-xs font-normal text-slate-500">{{ \Illuminate\Support\Str::afterLast(rtrim($url, '/'), '/') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="border-t border-slate-100 py-4 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Universitas Stella Maris Sumba. Seluruh hak dilindungi.
            </div>
        </footer>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
