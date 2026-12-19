<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'PMB UNMARIS' }} &middot; Panel Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="font-sans antialiased">
    <div x-data="{ sidebarOpen: false }" class="adm-shell">

        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            x-transition:enter="transition-opacity ease-linear duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-linear duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

        <x-admin-sidebar />

        <div class="flex min-h-screen flex-col lg:pl-64">

            <header class="adm-topbar">
                <button type="button" @click="sidebarOpen = true"
                    class="-ml-1 rounded-lg p-2 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                    aria-label="Buka menu">
                    <x-admin.icon name="menu" class="h-5 w-5" />
                </button>

                <div class="min-w-0 flex-1">
                    @if (isset($header))
                        <div class="truncate text-sm font-semibold text-slate-900">{{ $header }}</div>
                    @else
                        <div class="hidden items-center gap-2 text-sm text-slate-500 sm:flex">
                            <span class="font-semibold text-slate-900">Penerimaan Mahasiswa Baru</span>
                            <span class="text-slate-300">/</span>
                            <span class="truncate">{{ $section ?? 'Panel Admin' }}</span>
                        </div>
                        <span class="text-sm font-semibold text-slate-900 sm:hidden">PMB UNMARIS</span>
                    @endif
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    @php($activePeriod = \App\Models\AdmissionPeriod::current())
                    @if ($activePeriod)
                        <span class="hidden items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full {{ $activePeriod->isOpen() ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            {{ $activePeriod->name }}
                        </span>
                    @endif

                    <div class="hidden h-8 w-px bg-slate-200 sm:block"></div>

                    <livewire:auth.role-switcher />

                    <div x-data="{ open: false }" @click.outside="open = false" class="relative">
                        <button type="button" @click="open = !open"
                            class="flex items-center gap-2 rounded-lg p-1 pr-1.5 transition hover:bg-slate-100"
                            :aria-expanded="open" aria-haspopup="menu">
                            <x-admin.avatar :name="auth()->user()->name ?? 'Admin'" size="sm" />
                            <span class="hidden text-left sm:block">
                                <span class="block max-w-[140px] truncate text-xs font-semibold text-slate-800">
                                    {{ auth()->user()->name ?? 'Admin' }}
                                </span>
                                <span class="block text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                    {{ auth()->user()->activeRole()?->displayName() ?? auth()->user()->roleSummary() }}
                                </span>
                            </span>
                            <x-admin.icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>

                        <div x-show="open" x-cloak x-transition.origin.top.right
                            class="adm-user-menu" role="menu">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name ?? 'Admin' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email ?? '' }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('profile') }}" class="adm-user-menu-item" role="menuitem">
                                    <x-admin.icon name="user" class="h-4 w-4 text-slate-400" />
                                    Profil Saya
                                </a>
                                @if (auth()->user()?->hasPermission(\App\Enums\Permission::ApplicationsViewAny))
                                    <a href="{{ route('admin.dashboard') }}" class="adm-user-menu-item" role="menuitem">
                                        <x-admin.icon name="home" class="h-4 w-4 text-slate-400" />
                                        Dashboard
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-slate-100 py-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="adm-user-menu-item w-full text-red-600 hover:bg-red-50 hover:text-red-700" role="menuitem">
                                        <x-admin.icon name="logout" class="h-4 w-4" />
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="adm-content flex-1">
                {{ $slot ?? '' }}@yield('content')
            </main>

            <footer class="border-t border-slate-200/70 px-4 py-4 text-center text-[11px] text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} Universitas Stella Maris Sumba &middot; Sistem PMB
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
