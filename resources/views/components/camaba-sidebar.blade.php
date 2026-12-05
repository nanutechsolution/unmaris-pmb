@php
    // Period-aware lookup (same source as the portal pages): in a new open
    // period with no application started yet this stays empty instead of
    // leaking the previous period's record into the sidebar.
    $application = auth()->user() ? app(\App\Services\ApplicationService::class)->currentFor(auth()->user()) : null;
    $menu = [
        ['route' => 'camaba.dashboard', 'label' => 'Beranda', 'icon' => 'home'],
        ['route' => 'camaba.mulai', 'label' => 'Mulai Pendaftaran', 'icon' => 'ticket'],
        ['route' => 'camaba.formulir', 'label' => 'Formulir', 'icon' => 'document'],
        ['route' => 'camaba.dokumen', 'label' => 'Dokumen', 'icon' => 'folder'],
        ['route' => 'camaba.pembayaran', 'label' => 'Pembayaran', 'icon' => 'banknotes'],
        ['route' => 'camaba.exam-schedule', 'label' => 'Jadwal Ujian', 'icon' => 'calendar'],
        ['route' => 'camaba.hasil', 'label' => 'Hasil Seleksi', 'icon' => 'academic-cap'],
    ];
@endphp

<aside x-cloak :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
       aria-label="Navigasi portal camaba">
    <div class="flex h-16 items-center justify-between gap-3 border-b border-slate-200 px-4">
        <a href="{{ route('camaba.dashboard') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="Logo UNMARIS" class="h-9 w-9 shrink-0 rounded-full object-contain ring-1 ring-slate-200">
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">Portal Camaba</span>
                <span class="block truncate text-xs text-slate-500">UNMARIS</span>
            </span>
        </a>

        <button type="button" @click="sidebarOpen = false"
                class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden"
                aria-label="Tutup menu navigasi">
            <x-camaba.icon name="x-mark" size="lg" />
        </button>
    </div>

    <div class="border-b border-slate-100 px-4 py-3">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status Pendaftaran</p>
        @if ($application)
            <div class="mt-1.5 flex items-center justify-between gap-2">
                <span class="truncate text-xs font-semibold text-slate-700">{{ $application->status->label() }}</span>
                <span class="shrink-0 text-[10px] font-medium text-slate-400">{{ $application->registration_number ?? 'Draft' }}</span>
            </div>
        @else
            <p class="mt-1.5 text-xs font-medium text-slate-500">Belum ada pendaftaran</p>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu portal">
        <ul class="space-y-1">
            @foreach ($menu as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}" @click="sidebarOpen = false" @if ($isActive) aria-current="page" @endif
                       @class([
                           'flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                           'bg-blue-50 text-unmaris-blue' => $isActive,
                           'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $isActive,
                       ])>
                        <x-camaba.icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p class="text-xs font-semibold text-slate-700">Butuh bantuan?</p>
            <a href="{{ route('public.contact') }}" class="mt-1 inline-flex text-xs font-semibold text-unmaris-blue hover:underline">Hubungi panitia PMB</a>
        </div>
    </nav>

    <div class="border-t border-slate-200 p-3">
        <div class="mb-2 flex items-center gap-3 rounded-lg px-3 py-2">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                <x-camaba.icon name="user" />
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium text-slate-900">{{ auth()->user()?->name }}</span>
                <span class="block text-xs text-slate-500">Calon Mahasiswa</span>
            </span>
        </div>

        <a href="{{ route('profile') }}" class="flex min-h-[40px] w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
            <x-camaba.icon name="user" /> Profil Saya
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex min-h-[44px] w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                <x-camaba.icon name="logout" />
                <span>Keluar</span>
            </button>
        </form>

        <p class="mt-2 px-3 text-[11px] text-slate-500">&copy; {{ date('Y') }} PMB UNMARIS</p>
    </div>
</aside>
