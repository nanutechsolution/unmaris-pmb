<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Portal Camaba UNMARIS') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- icon --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
</head>

<body class="font-sans antialiased bg-white">

    <!-- Root Alpine State -->
    <div x-data="{ sidebarOpen: false }" class="min-h-screen relative">

        <!-- Mobile Menu / Sidebar (hanya muncul di mobile) -->
        <div x-show="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed top-0 left-0 right-0 bottom-0 z-40 bg-white border-r border-black/10 overflow-y-auto transition-transform duration-300 transform @if(sidebarOpen)translate-x-0@else -translate-full[0.5]md:translate-x-full[0.5]@endif"
            style="display: none;">
            
            <!-- Close button -->
            <button @click="sidebarOpen = false"
                class="absolute top-4 right-4 p-2 text-unmaris-blue hover:text-red-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            <!-- Menu links -->
            <nav class="p-6 pt-12 space-y-6">
                <a href="{{ route('camaba.dashboard') }}"
                    class="font-black text-unmaris-blue text-lg block mb-3 hover:text-unmaris-blue-dark transition">
                    🏠 Beranda
                </a>
                <a href="{{ route('camaba.formulir') }}"
                    class="font-black text-unmaris-blue text-lg block mb-3 hover:text-unmaris-blue-dark transition">
                    📝 Formulir
                </a>
                <a href="{{ route('camaba.pembayaran') }}"
                    class="font-black text-unmaris-blue text-lg block mb-3 hover:text-unmaris-blue-dark transition">
                    💸 Pembayaran
                </a>
                <a href="{{ route('camaba.pengumuman') }}"
                    class="font-black text-unmaris-blue text-lg block mb-3 hover:text-unmaris-blue-dark transition">
                    📢 Pengumuman
                </a>
                <a href="{{ route('camaba.helpdesk') }}"
                    class="font-black text-unmaris-blue text-lg block mb-3 hover:text-unmaris-blue-dark transition">
                    💬 Bantuan
                </a>

                <!-- Separator -->
                <div class="border-t-2 border-black/10 my-6"></div>

                <!-- Logout -->
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center px-4 py-3 font-black border-2 border-black rounded-lg bg-red-500 text-white hover:bg-red-600 transition">
                        <span class="text-xl mr-3">🚪</span>
                        Keluar
                    </button>
                </form>
            </nav>
        </div>

        <!-- Top Navbar -->
        <header class="bg-white border-b border-black/10 sticky top-0 z-30">

            <!-- Mobile Hamburger -->
            <button @click="sidebarOpen = !sidebarOpen"
                class="md:hidden flex items-center px-4 py-2 text-unmaris-blue">
                <svg class="w-5 h-5 fill-none stroke-current" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>

            <!-- Logo + Title -->
            <div class="flex items-center">
                <img src="{{ asset('images/logo.png') }}"
                    alt="UNMARIS"
                    class="h-8 w-8 mr-3 rounded-full object-cover">
                <h1 class="font-black text-unmaris-blue text-sm uppercase tracking-tight">Portal Camaba UNMARIS</h1>
            </div>

            <!-- User Profile (right) -->
            <div class="flex items-center gap-2 md:hidden">
                <button @click="sidebarOpen = true"
                    class="p-2 text-unmaris-blue hover:text-unmaris-blue-dark focus:outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="hidden md:block text-right">
                <div class="font-black text-sm text-unmaris-blue truncate max-w-[150px]">{{ Auth::user()->name }}</div>
                <div class="text-xs font-bold text-gray-500 uppercase">Calon Mahasiswa</div>
            </div>

            <div class="h-8 w-8 rounded-full bg-gray-100 border-2 border-black shadow overflow-hidden md:hidden">
                @if(Auth::user()->pendaftar && Auth::user()->pendaftar->foto_path)
                    <img src="{{ asset('storage/'.Auth::user()->pendaftar->foto_path) }}"
                        class="w-full h-full object-cover">
                @else
                    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}&background=1e3a8a&color=facc15&size=48"
                        alt="Camaba">
                @endif
            </div>
        </header>

        <!-- Main Content -->
        <main class="p-4 md:p-6 max-w-xl mx-auto">

            <!-- Flash Alerts -->
            @if (session('message'))
                <div class="bg-green-50 border-l-4 border-green-400 text-green-800 p-4 mb-6 rounded-tl-lg shadow-sm animate-fade-in-up">
                    <p class="font-black text-sm">✅ {{ session('message') }}</p>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-400 text-red-800 p-4 mb-6 rounded-tl-lg shadow-sm animate-fade-in-up">
                    <p class="font-black text-sm">❌ {{ session('error') }}</p>
                </div>
            @endif

            <!-- Page Slot -->
            @stack('content')

        </main>
    </div>

</body>

</html>