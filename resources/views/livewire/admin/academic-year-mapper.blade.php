<div class="space-y-6 pb-24 md:pb-10 max-w-7xl mx-auto font-sans text-gray-800">

    <!-- HEADER -->
    <div class="bg-white p-4 md:p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-gray-900 font-bold text-xl md:text-2xl tracking-tight">Pemetaan Tahun Akademik</h2>
            <p class="text-sm text-gray-500 mt-1">
                Hubungkan pendaftar lama yang belum punya gelombang ke tahun akademik yang benar.
            </p>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-3">
            <p class="text-[10px] font-black uppercase tracking-widest text-blue-600">Belum terpetakan</p>
            <p class="text-2xl font-black text-blue-800">{{ number_format($totalUnmapped, 0, ',', '.') }} data</p>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    @if (session()->has('message'))
    <div class="bg-green-50 border border-green-200 text-green-800 p-4 rounded-xl flex items-center gap-3 text-sm font-medium shadow-sm">
        <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        {{ session('message') }}
    </div>
    @endif

    @if ($gelombangTanpaTahun > 0)
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-900 p-4 rounded-xl flex items-start gap-3 text-sm">
        <svg class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
        <div>
            <p class="font-semibold">{{ $gelombangTanpaTahun }} gelombang belum punya tahun akademik.</p>
            <p class="mt-0.5">
                Isi tahun akademiknya di
                <a href="{{ route('admin.gelombang.index') }}" class="font-semibold underline">Menu Gelombang</a>
                agar pendaftar yang sudah terhubung ke gelombang tersebut ikut terpetakan.
            </p>
        </div>
    </div>
    @endif

    <!-- FORM PEMETAAN -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4 md:p-6 space-y-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wide">
                    Gelombang / Tahun Akademik Tujuan
                </label>
                <select wire:model.live="targetGelombangId"
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white outline-none transition-all">
                    <option value="">-- Pilih gelombang tujuan --</option>
                    @foreach ($gelombangs as $gelombang)
                        <option value="{{ $gelombang->id }}">
                            {{ $gelombang->nama_gelombang }} &mdash; TA {{ $gelombang->tahun_akademik }}
                        </option>
                    @endforeach
                </select>
                @error('targetGelombangId')
                    <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1.5 uppercase tracking-wide">
                    Cari Data
                </label>
                <input wire:model.live.debounce.400ms="search" type="text"
                    placeholder="Nama / email / NISN / no. HP"
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-all">
            </div>
        </div>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-t border-gray-100 pt-4">
            <div class="flex flex-wrap gap-2">
                <button wire:click="mapSelected"
                    wire:confirm="Petakan {{ count($selected) }} data terpilih ke gelombang ini?"
                    @disabled(empty($selected) || ! $targetGelombangId)
                    class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-medium px-4 py-2.5 rounded-xl transition-all text-sm shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    Petakan Terpilih ({{ count($selected) }})
                </button>

                <button wire:click="mapAll"
                    wire:confirm="Petakan semua {{ $totalUnmapped }} data yang belum terpetakan? Pastikan gelombang tujuan sudah benar."
                    @disabled($totalUnmapped === 0 || ! $targetGelombangId)
                    class="inline-flex items-center justify-center gap-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-medium px-4 py-2.5 rounded-xl transition-all text-sm shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    Petakan Semua ({{ $totalUnmapped }})
                </button>
            </div>

            @error('selected')
                <span class="text-red-500 text-xs font-medium">{{ $message }}</span>
            @enderror

            <p class="text-xs text-gray-500">
                Pilih gelombang dulu, lalu centang data atau gunakan &ldquo;Petakan Semua&rdquo;.
            </p>
        </div>
    </div>

    <!-- TABEL DATA BELUM TERPETAKAN -->
    <div class="bg-white border border-gray-200 shadow-sm rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="p-4 text-center w-12 whitespace-nowrap">
                            <input type="checkbox" wire:model.live="selectAll"
                                class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer">
                        </th>
                        <th class="p-4 font-semibold text-gray-600 text-xs uppercase tracking-wider text-left whitespace-nowrap">Nama / Email</th>
                        <th class="p-4 font-semibold text-gray-600 text-xs uppercase tracking-wider text-left whitespace-nowrap">NISN</th>
                        <th class="p-4 font-semibold text-gray-600 text-xs uppercase tracking-wider text-left whitespace-nowrap">No. HP</th>
                        <th class="p-4 font-semibold text-gray-600 text-xs uppercase tracking-wider text-left whitespace-nowrap">Tanggal Daftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($pendaftars as $pendaftar)
                    <tr wire:key="unmapped-{{ $pendaftar->id }}" class="hover:bg-gray-50/50 transition-colors">
                        <td class="p-4 text-center">
                            <input type="checkbox" wire:model.live="selected" value="{{ $pendaftar->id }}"
                                class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer">
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            <p class="font-semibold text-sm text-gray-900">{{ $pendaftar->user?->name ?? 'Tanpa nama' }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $pendaftar->user?->email ?? '-' }}</p>
                        </td>
                        <td class="p-4 text-sm text-gray-700 whitespace-nowrap">{{ $pendaftar->nisn ?: '-' }}</td>
                        <td class="p-4 text-sm text-gray-700 whitespace-nowrap">{{ $pendaftar->nomor_hp ?: '-' }}</td>
                        <td class="p-4 text-sm text-gray-700 whitespace-nowrap">
                            {{ $pendaftar->created_at?->format('d M Y') ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-12 text-center">
                            <p class="text-sm font-medium text-gray-500">
                                @if (trim($search) !== '')
                                    Tidak ada data belum terpetakan yang cocok dengan pencarian.
                                @else
                                    Semua pendaftar sudah punya gelombang. Tidak ada yang perlu dipetakan.
                                @endif
                            </p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 bg-gray-50 border-t border-gray-100">
            {{ $pendaftars->links() }}
        </div>
    </div>
</div>
