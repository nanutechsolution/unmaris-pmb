@php
    $role = auth()->user()->role ?? 'camaba';
    $isAdmin = $role === 'admin';
    $isAkademik = in_array($role, ['admin', 'akademik'], true);
    $isKeuangan = in_array($role, ['admin', 'keuangan'], true);
@endphp

{{-- Mobile drawer --}}
<aside x-cloak class="adm-sidebar lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white/95 ring-1 ring-white/20">
                <img src="{{ asset('images/logo.png') }}" alt="UNMARIS"
                    onerror="this.style.display='none';this.parentElement.classList.add('bg-unmaris-yellow')"
                    class="h-8 w-8 object-contain">
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold leading-tight text-white">PMB UNMARIS</span>
                <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
                    Panel Admin
                </span>
            </span>
        </a>

        <button type="button" @click="sidebarOpen = false"
            class="ml-auto rounded-md p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Tutup menu">
            <x-admin.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="adm-scrollbar flex-1 space-y-0.5 overflow-y-auto px-3 py-3" aria-label="Navigasi utama">
        <x-admin.nav-link :href="route('admin.dashboard')" icon="home" :active="request()->routeIs('admin.dashboard')">
            Dashboard
        </x-admin.nav-link>

        <p class="adm-nav-section">Pendaftaran</p>

        <x-admin.nav-link :href="route('admin.pendaftar.index')" icon="users" :active="request()->routeIs('admin.pendaftar.index') || request()->routeIs('admin.pendaftar.show')">
            Data Pendaftar
        </x-admin.nav-link>
        <x-admin.nav-link :href="route('admin.pendaftar.create')" icon="user-plus" :active="request()->routeIs('admin.pendaftar.create')">
            Tambah Pendaftar
        </x-admin.nav-link>

        @if ($isAkademik)
            <x-admin.nav-link :href="route('admin.seleksi.index')" icon="target" :active="request()->routeIs('admin.seleksi.*')">
                Seleksi &amp; Ujian
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.wawancara.index')" icon="microphone" :active="request()->routeIs('admin.wawancara.*')">
                Wawancara
            </x-admin.nav-link>
        @endif

        @if ($isKeuangan)
            <p class="adm-nav-section">Keuangan</p>
            <x-admin.nav-link :href="route('admin.payment-report')" icon="banknotes" :active="request()->routeIs('admin.payment-report')">
                Pembayaran &amp; Keuangan
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.referral')" icon="chart-pie" :active="request()->routeIs('admin.referral')">
                Komisi Referral
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.referral-manager.index')" icon="ticket" :active="request()->routeIs('admin.referral-manager.*')">
                Manajemen Referral
            </x-admin.nav-link>
        @endif

        @if ($isAkademik)
            <p class="adm-nav-section">Master PMB</p>
            <x-admin.nav-link :href="route('admin.gelombang.index')" icon="calendar" :active="request()->routeIs('admin.gelombang.*')">
                Gelombang PMB
            </x-admin.nav-link>
            @if ($isAdmin)
                <x-admin.nav-link :href="route('admin.prodi.index')" icon="building" :active="request()->routeIs('admin.prodi.*')">
                    Program Studi
                </x-admin.nav-link>
            @endif
            <x-admin.nav-link :href="route('admin.beasiswa.index')" icon="gift" :active="request()->routeIs('admin.beasiswa.*')">
                Beasiswa
            </x-admin.nav-link>
        @endif

        @if ($isAkademik)
            <p class="adm-nav-section">Laporan &amp; Informasi</p>
            <x-admin.nav-link :href="route('admin.laporan.index')" icon="printer" :active="request()->routeIs('admin.laporan.*')">
                Laporan PDF
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.announcements.index')" icon="megaphone" :active="request()->routeIs('admin.announcements.*')">
                Pengumuman
            </x-admin.nav-link>
            @if ($isAdmin)
                <x-admin.nav-link :href="route('admin.geographic.index')" icon="map" :active="request()->routeIs('admin.geographic.*')">
                    Peta Sebaran
                </x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.helpdesk.index')" icon="lifebuoy" :active="request()->routeIs('admin.helpdesk.*')">
                    Helpdesk
                </x-admin.nav-link>
            @endif
        @endif

        @if ($isAdmin)
            <p class="adm-nav-section">Sistem</p>
            <x-admin.nav-link :href="route('admin.users.index')" icon="shield" :active="request()->routeIs('admin.users.*')">
                Manajemen Pengguna
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.settings')" icon="cog" :active="request()->routeIs('admin.settings*')">
                Pengaturan Website
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.facilities')" icon="photo" :active="request()->routeIs('admin.facilities.*')">
                Fasilitas &amp; Slider
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.referral-scheme')" icon="adjustments" :active="request()->routeIs('admin.referral-scheme.*')">
                Skema Referral
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.academic-year-mapper')" icon="queue" :active="request()->routeIs('admin.academic-year-mapper')">
                Pemetaan Tahun Akademik
            </x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.logs.index')" icon="document" :active="request()->routeIs('admin.logs.*')">
                Log Aktivitas
            </x-admin.nav-link>
        @endif
    </nav>

    {{-- Footer --}}
    <div class="shrink-0 border-t border-white/10 p-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-[13px] font-medium text-slate-400 transition hover:bg-red-500/10 hover:text-red-300">
                <x-admin.icon name="logout" class="h-[18px] w-[18px]" />
                Keluar
            </button>
        </form>
        <p class="mt-2 px-3 text-[10px] font-medium uppercase tracking-wider text-slate-600">
            UNMARIS PMB &middot; v1.0
        </p>
    </div>
</aside>
