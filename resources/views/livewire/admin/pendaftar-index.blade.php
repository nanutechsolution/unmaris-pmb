<div class="adm-page" x-data="{
        monitoring: false,
        monitorInterval: null,
        toggleMonitor() {
            this.monitoring = !this.monitoring;
            if (this.monitoring) {
                this.monitorInterval = setInterval(() => { $wire.$refresh() }, 5000);
            } else {
                clearInterval(this.monitorInterval);
            }
        }
    }"
    x-on:livewire:navigated.window="clearInterval(monitorInterval)">

    <x-admin.page-header eyebrow="Manajemen PMB" title="Data Pendaftar"
        subtitle="Cari, filter, verifikasi, dan kelola data calon mahasiswa pada tahun akademik aktif.">
        <x-slot:actions>
            <button type="button" @click="toggleMonitor()"
                :class="monitoring ? 'adm-btn-danger-soft' : 'adm-btn-secondary'"
                class="adm-btn">
                <span class="relative flex h-2 w-2">
                    <span x-show="monitoring" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <span :class="monitoring ? 'bg-red-500' : 'bg-slate-400'" class="relative inline-flex h-2 w-2 rounded-full"></span>
                </span>
                <span x-text="monitoring ? 'Live monitor aktif' : 'Live monitor'"></span>
            </button>
            <a href="{{ route('admin.export') }}" target="_blank" class="adm-btn-primary">
                <x-admin.icon name="download" class="h-4 w-4" />
                Export Excel
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session()->has('success'))
        <x-admin.alert type="success">{{ session('success') }}</x-admin.alert>
    @endif
    @if (session()->has('error'))
        <x-admin.alert type="error">
            <span class="whitespace-pre-line">{{ session('error') }}</span>
        </x-admin.alert>
    @endif

    {{-- Filter --}}
    @php
        $hasFilter = $search !== '' || $filterStatus !== '' || $filterPembayaran !== '' || $filterSync !== '' || $filterProdi !== '';
    @endphp
    <section class="adm-card">
        <div class="adm-toolbar">
            <div class="relative w-full sm:max-w-xs">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-admin.icon name="search" class="h-4 w-4" />
                </span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama atau NISN..."
                    class="adm-input pl-9" aria-label="Cari pendaftar">
            </div>

            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap">
                <select wire:model.live="filterProdi" class="adm-select sm:w-48" aria-label="Filter program studi">
                    <option value="">Semua prodi</option>
                    @foreach ($prodiOptions as $prodi)
                        <option value="{{ $prodi }}">{{ $prodi }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterStatus" class="adm-select sm:w-40" aria-label="Filter status pendaftaran">
                    <option value="">Semua status</option>
                    <option value="draft">Draft</option>
                    <option value="submit">Submit</option>
                    <option value="verifikasi">Verifikasi</option>
                    <option value="lulus">Lulus</option>
                    <option value="gagal">Gagal</option>
                    <option value="perbaikan">Perbaikan</option>
                </select>

                <select wire:model.live="filterPembayaran" class="adm-select sm:w-44" aria-label="Filter pembayaran">
                    <option value="">Semua pembayaran</option>
                    <option value="belum_bayar">Belum bayar</option>
                    <option value="menunggu_verifikasi">Menunggu verifikasi</option>
                    <option value="lunas">Lunas</option>
                    <option value="ditolak">Ditolak</option>
                </select>

                <select wire:model.live="filterSync" class="adm-select sm:w-36" aria-label="Filter sinkronisasi SIAKAD">
                    <option value="">Semua sync</option>
                    <option value="0">Belum sync</option>
                    <option value="1">Sudah sync</option>
                </select>

                @if ($hasFilter)
                    <button type="button" wire:click="$set('search', ''); $set('filterStatus', ''); $set('filterPembayaran', ''); $set('filterSync', ''); $set('filterProdi', '')"
                        class="adm-btn-ghost col-span-2 sm:col-span-1">
                        <x-admin.icon name="x" class="h-4 w-4" />
                        Reset
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- Tabel (desktop) --}}
    <section class="adm-card relative overflow-hidden">
        <div wire:loading.flex class="absolute inset-0 z-10 hidden items-center justify-center bg-white/70 backdrop-blur-[1px]">
            <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 shadow-sm">
                <svg class="h-4 w-4 animate-spin text-unmaris-blue" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Memuat data...
            </span>
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th w-10">
                            <input type="checkbox" wire:model.live="selectAll" class="adm-checkbox"
                                aria-label="Pilih semua pada halaman ini">
                        </th>
                        <th class="adm-th">Calon Mahasiswa</th>
                        <th class="adm-th">Program Studi</th>
                        <th class="adm-th">Status</th>
                        <th class="adm-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($pendaftars as $p)
                        <tr class="adm-tr {{ in_array($p->id, $selected) ? 'bg-blue-50/60' : '' }}">
                            <td class="adm-td">
                                <input type="checkbox" wire:model.live="selected" value="{{ $p->id }}"
                                    class="adm-checkbox" aria-label="Pilih {{ $p->user->name ?? 'pendaftar' }}">
                            </td>
                            <td class="adm-td">
                                <div class="flex items-center gap-3">
                                    @if ($p->foto_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto_path))
                                        <img src="{{ asset('storage/' . $p->foto_path) }}" alt=""
                                            class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-slate-200">
                                    @else
                                        <x-admin.avatar :name="$p->user->name ?? '?'" />
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.pendaftar.show', $p->id) }}"
                                            class="block truncate font-semibold text-slate-900 hover:text-unmaris-blue">
                                            {{ $p->user->name ?? '-' }}
                                        </a>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ $p->user->email ?? '-' }} &middot; NISN {{ $p->nisn ?: '-' }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            {{ $p->jalur_pendaftaran ? ucfirst($p->jalur_pendaftaran) : '-' }}
                                            &middot; {{ $p->created_at?->format('d M Y') }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="adm-td">
                                <div class="space-y-1">
                                    <p class="max-w-[220px] truncate font-medium text-slate-700">{{ $p->pilihan_prodi_1 ?: '-' }}</p>
                                    @if ($p->pilihan_prodi_2)
                                        <p class="max-w-[220px] truncate text-xs text-slate-400">
                                            Pilihan 2: {{ $p->pilihan_prodi_2 }}
                                        </p>
                                    @endif
                                </div>
                            </td>
                            <td class="adm-td">
                                <div class="flex flex-col items-start gap-1.5">
                                    <x-admin.status type="pendaftaran" :value="$p->status_pendaftaran" />

                                    @if ($p->status_pembayaran === 'lunas')
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600">
                                            <x-admin.icon name="check-circle" class="h-3.5 w-3.5" /> Lunas
                                        </span>
                                    @elseif ($p->status_pembayaran === 'menunggu_verifikasi')
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-600">
                                            <x-admin.icon name="clock" class="h-3.5 w-3.5" /> Cek pembayaran
                                        </span>
                                    @elseif ($p->status_pembayaran === 'ditolak')
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-red-600">
                                            <x-admin.icon name="x-circle" class="h-3.5 w-3.5" /> Pembayaran ditolak
                                        </span>
                                    @endif

                                    @if ($p->is_synced)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-blue-600">
                                            <x-admin.icon name="refresh" class="h-3.5 w-3.5" /> SIAKAD tersinkron
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="adm-td">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.pendaftar.show', $p->id) }}" class="adm-btn-secondary adm-btn-sm">
                                        Detail
                                        <x-admin.icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                    <a href="{{ route('admin.pendaftar.cetak', $p->id) }}" target="_blank"
                                        class="adm-btn-icon" title="Cetak formulir">
                                        <x-admin.icon name="printer" class="h-4 w-4" />
                                    </a>
                                    @if (auth()->user()->role === 'admin')
                                        <button wire:click="deletePendaftar({{ $p->id }})"
                                            wire:confirm="PERINGATAN!&#10;&#10;Hapus permanen data {{ $p->user->name }} beserta akun dan seluruh berkasnya?&#10;Tindakan ini tidak dapat dibatalkan."
                                            class="adm-btn-icon hover:bg-red-50 hover:text-red-600" title="Hapus permanen">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="users" title="Tidak ada pendaftar"
                                    description="Tidak ada data yang cocok dengan filter saat ini.">
                                    <x-slot:action>
                                        <button type="button"
                                            wire:click="$set('search', ''); $set('filterStatus', ''); $set('filterPembayaran', ''); $set('filterSync', ''); $set('filterProdi', '')"
                                            class="adm-btn-secondary adm-btn-sm">
                                            Reset filter
                                        </button>
                                    </x-slot:action>
                                </x-admin.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar kartu (mobile) --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($pendaftars as $p)
                <div class="flex gap-3 p-4 {{ in_array($p->id, $selected) ? 'bg-blue-50/60' : '' }}">
                    <input type="checkbox" wire:model.live="selected" value="{{ $p->id }}" class="adm-checkbox mt-1"
                        aria-label="Pilih {{ $p->user->name ?? 'pendaftar' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('admin.pendaftar.show', $p->id) }}"
                                class="truncate font-semibold text-slate-900">{{ $p->user->name ?? '-' }}</a>
                            <x-admin.status type="pendaftaran" :value="$p->status_pendaftaran" />
                        </div>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $p->pilihan_prodi_1 ?: '-' }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">
                            NISN {{ $p->nisn ?: '-' }} &middot; {{ $p->created_at?->format('d M Y') }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            @if ($p->status_pembayaran === 'lunas')
                                <x-admin.badge tone="green" dot>Lunas</x-admin.badge>
                            @elseif ($p->status_pembayaran === 'menunggu_verifikasi')
                                <x-admin.badge tone="yellow" dot>Cek pembayaran</x-admin.badge>
                            @endif
                            @if ($p->is_synced)
                                <x-admin.badge tone="blue" dot>SIAKAD</x-admin.badge>
                            @endif
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <a href="{{ route('admin.pendaftar.show', $p->id) }}" class="adm-btn-secondary adm-btn-sm">
                                Detail
                            </a>
                            <a href="{{ route('admin.pendaftar.cetak', $p->id) }}" target="_blank" class="adm-btn-ghost adm-btn-sm">
                                Cetak
                            </a>
                            @if (auth()->user()->role === 'admin')
                                <button wire:click="deletePendaftar({{ $p->id }})"
                                    wire:confirm="Hapus permanen data {{ $p->user->name }} beserta seluruh berkasnya?"
                                    class="adm-btn-ghost adm-btn-sm ml-auto text-red-600 hover:bg-red-50">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state icon="users" title="Tidak ada pendaftar"
                    description="Tidak ada data yang cocok dengan filter saat ini." />
            @endforelse
        </div>

        @if ($pendaftars->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">
                {{ $pendaftars->links() }}
            </div>
        @endif
    </section>

    {{-- Bulk action bar --}}
    <div x-show="$wire.selected.length > 0" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-4 opacity-0"
        class="fixed inset-x-4 bottom-4 z-40 mx-auto max-w-3xl">
        <div class="flex flex-col gap-3 rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-white shadow-2xl sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-unmaris-yellow text-xs font-bold text-unmaris-blue"
                    x-text="$wire.selected.length"></span>
                <div class="leading-tight">
                    <p class="text-sm font-semibold">Data terpilih</p>
                    <p class="text-xs text-slate-400">Aksi massal untuk pendaftar terpilih</p>
                </div>
                <button type="button" wire:click="resetSelection"
                    class="ml-auto text-xs font-medium text-slate-400 transition hover:text-white sm:hidden">
                    Batal
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="resetSelection"
                    class="hidden text-xs font-medium text-slate-400 transition hover:text-white sm:block">
                    Batal
                </button>
                <button type="button" x-data
                    x-on:click.prevent="
                        let ids = $wire.selected;
                        if (ids.length === 0) { alert('Pilih minimal satu data untuk dicetak.'); return; }
                        if (ids.length > 100) { alert('Maksimal 100 data dalam sekali cetak.'); return; }
                        window.open('{{ route('admin.pendaftar.cetak-massal') }}?ids=' + ids.join(','), '_blank');
                    "
                    class="adm-btn adm-btn-sm border border-white/20 bg-white/10 text-white hover:bg-white hover:text-slate-900">
                    <x-admin.icon name="printer" class="h-4 w-4" />
                    Cetak massal
                </button>
                @if (auth()->user()->role === 'admin')
                    <button wire:click="bulkDelete" wire:loading.attr="disabled"
                        wire:confirm="PERINGATAN KRITIS!&#10;&#10;Hapus SEMUA data terpilih beserta akun dan berkasnya?&#10;Tindakan ini permanen."
                        class="adm-btn adm-btn-sm border border-red-500/30 bg-red-500/20 text-red-300 hover:bg-red-600 hover:text-white">
                        <span wire:loading.remove wire:target="bulkDelete">Hapus massal</span>
                        <span wire:loading wire:target="bulkDelete">Menghapus...</span>
                    </button>
                @endif
                <button wire:click="syncToSiakadBulk" wire:loading.attr="disabled"
                    class="adm-btn adm-btn-sm bg-unmaris-yellow text-unmaris-blue hover:bg-yellow-400">
                    <span wire:loading.remove wire:target="syncToSiakadBulk">Push SIAKAD</span>
                    <span wire:loading wire:target="syncToSiakadBulk">Memproses...</span>
                </button>
            </div>
        </div>
    </div>
</div>
