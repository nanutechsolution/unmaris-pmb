<aside x-cloak
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    aria-label="Navigasi portal camaba">

    {{-- Identitas portal --}}
    <div class="flex h-16 items-center justify-between gap-3 border-b border-slate-200 px-4">
        <a href="{{ route('camaba.dashboard') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="Logo UNMARIS"
                class="h-9 w-9 shrink-0 rounded-full object-cover ring-1 ring-slate-200">
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">Portal Camaba</span>
                <span class="block truncate text-xs text-slate-500">UNMARIS</span>
            </span>
        </a>

        <button type="button" @click="sidebarOpen = false"
            class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden"
            aria-label="Tutup menu navigasi">
            <x-camaba.icon name="x-mark" size="lg" />
        </button>
    </div>

    {{-- Menu --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4">
        @php
            $pendaftarSidebar = auth()->user()?->pendaftar;
            $canPrintCard = $pendaftarSidebar
                && $pendaftarSidebar->status_pembayaran === 'lunas'
                && $pendaftarSidebar->jadwal_ujian;

            $menu = [
                ['route' => 'camaba.dashboard', 'label' => 'Beranda', 'icon' => 'home', 'enabled' => true],
                ['route' => 'camaba.formulir', 'label' => 'Formulir', 'icon' => 'document', 'enabled' => true],
                ['route' => 'camaba.documents', 'label' => 'Dokumen', 'icon' => 'photo', 'enabled' => true],
                ['route' => 'camaba.pembayaran', 'label' => 'Pembayaran', 'icon' => 'banknotes', 'enabled' => true],
                ['route' => 'camaba.cetak-kartu', 'label' => 'Kartu Ujian', 'icon' => 'ticket', 'enabled' => (bool) $canPrintCard],
                ['route' => 'camaba.pengumuman', 'label' => 'Pengumuman', 'icon' => 'megaphone', 'enabled' => true],
                ['route' => 'camaba.helpdesk', 'label' => 'Bantuan', 'icon' => 'chat', 'enabled' => true],
            ];
        @endphp

        <ul class="space-y-1">
            @foreach ($menu as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp

                <li>
                    @if ($item['enabled'])
                        <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500',
                                'bg-brand-50 text-brand-700' => $isActive,
                                'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $isActive,
                            ])>
                            <x-camaba.icon :name="$item['icon']" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span aria-disabled="true"
                            class="flex min-h-[44px] cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500"
                            title="Kartu ujian tersedia setelah pembayaran lunas dan jadwal ujian terbit.">
                            <x-camaba.icon :name="$item['icon']" />
                            <span>{{ $item['label'] }}</span>
                            <x-camaba.icon name="lock-closed" size="sm" class="ml-auto" />
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Akun --}}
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

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex min-h-[44px] w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <x-camaba.icon name="logout" />
                <span>Keluar</span>
            </button>
        </form>

        <p class="mt-2 px-3 text-[11px] text-slate-500">&copy; {{ date('Y') }} PMB UNMARIS</p>
    </div>
</aside>
