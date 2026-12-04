@php($settings = $settings ?? app(\App\Services\SettingService::class)->all())
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Portal resmi Penerimaan Mahasiswa Baru Universitas Stella Maris Sumba (UNMARIS).">
    <title>@yield('title', 'PMB UNMARIS') &middot; Universitas Stella Maris Sumba</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/public.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur" @click.outside="open = false">
            <div class="mx-auto flex h-16 w-full max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo UNMARIS" class="h-10 w-10 shrink-0 rounded-full object-contain ring-1 ring-slate-200">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-extrabold tracking-wide text-unmaris-blue">PMB UNMARIS</span>
                        <span class="block truncate text-[11px] font-medium text-slate-500">Universitas Stella Maris Sumba</span>
                    </span>
                </a>

                <nav class="ml-auto hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                    @foreach ([
                        ['route' => 'public.programs', 'label' => 'Program Studi'],
                        ['route' => 'public.requirements', 'label' => 'Persyaratan'],
                        ['route' => 'public.fees', 'label' => 'Biaya'],
                        ['route' => 'public.schedule', 'label' => 'Jadwal'],
                        ['route' => 'public.guide', 'label' => 'Panduan'],
                        ['route' => 'public.faq', 'label' => 'FAQ'],
                        ['route' => 'public.contact', 'label' => 'Kontak'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}"
                           @class([
                               'rounded-lg px-3 py-2 text-sm font-semibold transition',
                               'bg-blue-50 text-unmaris-blue' => request()->routeIs($item['route']),
                               'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! request()->routeIs($item['route']),
                           ])>{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                <div class="ml-auto flex items-center gap-2 lg:ml-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex rounded-lg bg-unmaris-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-900">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 sm:inline-flex">Masuk</a>
                        <a href="{{ route('register') }}" class="inline-flex rounded-lg bg-unmaris-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-900">Daftar</a>
                    @endauth

                    <button type="button" @click="open = !open"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue lg:hidden"
                            :aria-expanded="open.toString()" aria-controls="public-mobile-menu"
                            :aria-label="open ? 'Tutup menu' : 'Buka menu'">
                        <svg x-show="! open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                        <svg x-show="open" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div id="public-mobile-menu" x-show="open" x-cloak x-transition class="border-t border-slate-200 bg-white lg:hidden">
                <nav class="mx-auto grid w-full max-w-7xl gap-1 px-4 py-3 sm:px-6" aria-label="Navigasi seluler">
                    @foreach ([
                        ['route' => 'public.programs', 'label' => 'Program Studi'],
                        ['route' => 'public.requirements', 'label' => 'Persyaratan'],
                        ['route' => 'public.fees', 'label' => 'Biaya'],
                        ['route' => 'public.schedule', 'label' => 'Jadwal'],
                        ['route' => 'public.guide', 'label' => 'Panduan'],
                        ['route' => 'public.faq', 'label' => 'FAQ'],
                        ['route' => 'public.contact', 'label' => 'Kontak'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}" @click="open = false"
                           class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ $item['label'] }}</a>
                    @endforeach

                    @guest
                        <a href="{{ route('login') }}" @click="open = false"
                           class="mt-1 rounded-lg border-t border-slate-100 px-3 pt-3 pb-2.5 text-sm font-semibold text-unmaris-blue hover:bg-slate-50">Masuk ke akun</a>
                    @endguest
                </nav>
            </div>
        </header>

        <main class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto grid w-full max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div>
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo.png') }}" alt="UNMARIS" class="h-11 w-11 rounded-full object-contain ring-1 ring-slate-200">
                        <div>
                            <p class="text-sm font-extrabold text-unmaris-blue">PMB UNMARIS</p>
                            <p class="text-xs text-slate-500">Universitas Stella Maris Sumba</p>
                        </div>
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-600">
                        Portal resmi penerimaan mahasiswa baru. Satu akun untuk mendaftar, melengkapi berkas, dan memantau hasil seleksi.
                    </p>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Navigasi</p>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <a href="{{ route('public.programs') }}" class="text-slate-600 hover:text-unmaris-blue">Program Studi</a>
                        <a href="{{ route('public.requirements') }}" class="text-slate-600 hover:text-unmaris-blue">Persyaratan</a>
                        <a href="{{ route('public.fees') }}" class="text-slate-600 hover:text-unmaris-blue">Biaya</a>
                        <a href="{{ route('public.schedule') }}" class="text-slate-600 hover:text-unmaris-blue">Jadwal</a>
                        <a href="{{ route('public.guide') }}" class="text-slate-600 hover:text-unmaris-blue">Panduan</a>
                        <a href="{{ route('public.faq') }}" class="text-slate-600 hover:text-unmaris-blue">FAQ</a>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Kontak Panitia</p>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $settings['campus_address'] ?? 'Jl. Karya Kasih No. 5, Tambolaka, Kabupaten Sumba Barat Daya' }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}</p>
                    <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener"
                       class="mt-2 inline-flex text-sm font-semibold text-unmaris-blue hover:underline">WhatsApp Panitia PMB</a>
                </div>
            </div>
            <div class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} Universitas Stella Maris Sumba. Seluruh hak dilindungi.
            </div>
        </footer>
    </div>
</body>
</html>
