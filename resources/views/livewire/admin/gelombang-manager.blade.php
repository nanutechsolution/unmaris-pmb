<div class="p-6">
    <div class="flex flex-col md:flex-row gap-8">

        <!-- FORM INPUT (KIRI) -->
        <div class="w-full md:w-1/3">
            <div class="bg-white border-4 border-unmaris-blue shadow-neo rounded-xl p-6">
                <h3 class="text-xl font-black text-unmaris-blue mb-1 uppercase">
                    Buat Gelombang
                </h3>
                <p class="text-xs font-medium text-gray-500 mb-4">
                    Gelombang baru tersimpan sebagai belum dibuka. Buka manual saat jadwalnya tiba.
                </p>

                @if (session()->has('message'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm font-bold">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm font-bold">
                        {{ session('error') }}
                    </div>
                @endif

                <form wire:submit.prevent="store">
                    <div class="mb-4">
                        <label class="block text-sm font-bold text-unmaris-blue mb-1">Nama Gelombang</label>
                        <input type="text" wire:model="nama_gelombang" placeholder="Contoh: Gelombang 1" class="w-full border-2 border-unmaris-blue rounded px-3 py-2 font-bold focus:shadow-neo transition-all outline-none">
                        @error('nama_gelombang') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-bold text-unmaris-blue mb-1">Tahun Akademik</label>
                        <input type="text" wire:model="tahun_akademik" placeholder="Contoh: 2026/2027" class="w-full border-2 border-unmaris-blue rounded px-3 py-2 font-bold focus:shadow-neo transition-all outline-none">
                        @error('tahun_akademik') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-bold text-unmaris-blue mb-1">Tanggal Mulai</label>
                        <input type="date" wire:model="tgl_mulai" class="w-full border-2 border-unmaris-blue rounded px-3 py-2 font-bold focus:shadow-neo transition-all outline-none">
                        @error('tgl_mulai') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-bold text-unmaris-blue mb-1">Tanggal Selesai</label>
                        <input type="date" wire:model="tgl_selesai" class="w-full border-2 border-unmaris-blue rounded px-3 py-2 font-bold focus:shadow-neo transition-all outline-none">
                        @error('tgl_selesai') <span class="text-red-500 text-xs font-bold">{{ $message }}</span> @enderror
                    </div>

                    <button type="submit" class="w-full bg-unmaris-yellow hover:bg-yellow-400 text-unmaris-blue font-black py-2 px-4 rounded border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover hover:translate-x-[2px] hover:translate-y-[2px] transition-all">
                        SIMPAN JADWAL
                    </button>
                </form>
            </div>
        </div>

        <!-- LIST GELOMBANG (KANAN) -->
        <div class="w-full md:w-2/3">
            <div class="bg-white border-4 border-unmaris-blue shadow-neo rounded-xl p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-xl font-black text-unmaris-blue uppercase">
                            Daftar Jadwal PMB
                        </h3>
                        <p class="text-xs font-medium text-gray-500">
                            Seluruh riwayat tetap tersimpan. Status dihitung dari tanggal dan tombol buka/tutup.
                        </p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-black text-unmaris-blue">
                        {{ $gelombangs->count() }} gelombang
                    </span>
                </div>

                <!-- FILTER (SERVER-SIDE) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 mb-4">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wide text-gray-500 mb-1">Tahun Akademik</label>
                        <select wire:model.live="filterTahunAkademik" class="w-full border-2 border-unmaris-blue rounded px-2 py-1.5 text-xs font-bold">
                            <option value="">Semua Tahun</option>
                            @foreach ($tahunAkademikOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wide text-gray-500 mb-1">Status</label>
                        <select wire:model.live="filterStatus" class="w-full border-2 border-unmaris-blue rounded px-2 py-1.5 text-xs font-bold">
                            <option value="">Semua Status</option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wide text-gray-500 mb-1">Cari Gelombang</label>
                        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Nama gelombang..."
                            class="w-full border-2 border-unmaris-blue rounded px-2 py-1.5 text-xs font-bold">
                    </div>

                    <div class="flex items-end">
                        <button type="button" wire:click="resetFilters"
                            class="w-full rounded border-2 border-gray-300 bg-gray-100 px-2 py-1.5 text-xs font-black text-gray-600 hover:bg-gray-200 transition">
                            Reset Filter
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left border-collapse">
                        <thead>
                            <tr class="bg-blue-50 border-b-2 border-unmaris-blue text-unmaris-blue">
                                <th class="p-3 font-black uppercase text-sm">Gelombang</th>
                                <th class="p-3 font-black uppercase text-sm">Tahun Akademik</th>
                                <th class="p-3 font-black uppercase text-sm">Periode</th>
                                <th class="p-3 font-black uppercase text-sm text-center">Status</th>
                                <th class="p-3 font-black uppercase text-sm text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($gelombangs as $g)
                                <tr class="border-b border-gray-200 hover:bg-yellow-50 transition align-top">
                                    <td class="p-3 font-bold text-unmaris-blue">
                                        {{ $g->nama_gelombang }}
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center gap-1">
                                            <input type="text"
                                                wire:model="tahunAkademikPerGelombang.{{ $g->id }}"
                                                placeholder="2026/2027"
                                                class="w-28 border-2 border-unmaris-blue rounded px-2 py-1 text-xs font-bold">
                                            <button wire:click="saveTahunAkademik({{ $g->id }})"
                                                class="text-xs font-black text-unmaris-blue underline">
                                                Simpan
                                            </button>
                                        </div>
                                        @error("tahunAkademikPerGelombang.{$g->id}")
                                            <span class="text-red-500 text-[10px] font-bold">{{ $message }}</span>
                                        @enderror
                                    </td>
                                    <td class="p-3 text-sm font-medium text-gray-600">
                                        {{ $g->tgl_mulai->format('d M Y') }} <span class="font-bold">-</span> {{ $g->tgl_selesai->format('d M Y') }}
                                    </td>
                                    <td class="p-3 text-center">
                                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-wide {{ $g->statusBadgeClasses() }}">
                                            {{ $g->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-right">
                                        <div class="flex flex-col items-end gap-1">
                                            <button wire:click="toggleActive({{ $g->id }})"
                                                class="text-xs font-black px-3 py-1 rounded-full border-2 transition-all transform hover:scale-105
                                                {{ $g->is_active
                                                    ? 'bg-unmaris-green text-white border-green-700 shadow-sm'
                                                    : 'bg-gray-200 text-gray-600 border-gray-400' }}">
                                                {{ $g->is_active ? 'TUTUP' : 'BUKA' }}
                                            </button>
                                            <button wire:click="delete({{ $g->id }})" onclick="return confirm('Hapus gelombang ini?')" class="text-red-500 hover:text-red-700 font-bold text-xs underline">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-gray-500 font-bold italic">
                                        @if ($filterTahunAkademik !== '' || $filterStatus !== '' || $search !== '')
                                            Tidak ada gelombang yang cocok dengan filter.
                                            <button type="button" wire:click="resetFilters" class="text-unmaris-blue underline not-italic">Reset filter</button>
                                        @else
                                            Belum ada jadwal gelombang. Silakan buat baru.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
