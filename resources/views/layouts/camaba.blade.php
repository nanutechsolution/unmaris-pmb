<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Portal Camaba' }} &middot; {{ config('app.name', 'UNMARIS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-full">

        {{-- Overlay untuk drawer mobile --}}
        <div x-cloak x-show="sidebarOpen" x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
            aria-hidden="true"></div>

        <x-camaba-sidebar />

        <div class="flex min-h-screen flex-col lg:pl-72">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" @click="sidebarOpen = true"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden"
                        aria-label="Buka menu navigasi">
                        <x-camaba.icon name="bars" size="lg" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $title ?? 'Portal Camaba' }}</p>
                        <p class="hidden truncate text-xs text-slate-500 sm:block">Penerimaan Mahasiswa Baru UNMARIS</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="max-w-[16rem] truncate text-sm font-medium text-slate-900">{{ auth()->user()?->name }}</p>
                            <p class="text-xs text-slate-500">Calon Mahasiswa</p>
                        </div>

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                            @if (auth()->user()?->pendaftar?->foto_path)
                                <img src="{{ asset('storage/' . auth()->user()->pendaftar->foto_path) }}"
                                    alt="Foto {{ auth()->user()->name }}" class="h-full w-full object-cover">
                            @else
                                <x-camaba.icon name="user" />
                            @endif
                        </span>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="space-y-4">
                    @if (session('message'))
                        <x-camaba.alert tone="info">{{ session('message') }}</x-camaba.alert>
                    @endif

                    @if (session('success'))
                        <x-camaba.alert tone="success">{{ session('success') }}</x-camaba.alert>
                    @endif

                    @if (session('warning'))
                        <x-camaba.alert tone="warning">{{ session('warning') }}</x-camaba.alert>
                    @endif

                    @if (session('error'))
                        <x-camaba.alert tone="danger">{{ session('error') }}</x-camaba.alert>
                    @endif
                </div>

                {{ $slot }}
            </main>

            <footer class="mx-auto w-full max-w-5xl px-4 pb-8 pt-2 text-xs text-slate-500 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} Panitia PMB Universitas Stella Maris Sumba
            </footer>
        </div>
    </div>
</body>

</html>
