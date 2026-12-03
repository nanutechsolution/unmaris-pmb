<div class="adm-page">
    <x-admin.page-header eyebrow="Master PMB" title="Gelombang Pendaftaran"
        subtitle="Atur periode pendaftaran, tahun akademik, dan status buka/tutup gelombang." />

    @if (session()->has('message'))
        <x-admin.alert type="success">{{ session('message') }}</x-admin.alert>
    @endif
    @if (session()->has('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Form --}}
        <div class="lg:col-span-1">
            <x-admin.card title="Buat Gelombang" subtitle="Gelombang baru tersimpan sebagai belum dibuka.">
                <form wire:submit.prevent="store" class="space-y-4">
                    <div>
                        <label class="adm-label">Nama gelombang</label>
                        <input type="text" wire:model="nama_gelombang" class="adm-input" placeholder="Contoh: Gelombang 1">
                        @error('nama_gelombang') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Tahun akademik</label>
                        <input type="text" wire:model="tahun_akademik" class="adm-input" placeholder="2026/2027">
                        @error('tahun_akademik') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label">Tanggal mulai</label>
                            <input type="date" wire:model="tgl_mulai" class="adm-input">
                            @error('tgl_mulai') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label">Tanggal selesai</label>
                            <input type="date" wire:model="tgl_selesai" class="adm-input">
                            @error('tgl_selesai') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <button type="submit" class="adm-btn-primary w-full">
                        <x-admin.icon name="plus" class="h-4 w-4" />
                        Simpan gelombang
                    </button>
                </form>
            </x-admin.card>
        </div>

        {{-- List --}}
        <div class="lg:col-span-2">
            <x-admin.card title="Daftar Gelombang" :subtitle="'Total ' . $gelombangs->count() . ' gelombang pada seluruh tahun akademik.'">
                <div class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <select wire:model.live="filterTahunAkademik" class="adm-select text-xs" aria-label="Filter tahun akademik">
                        <option value="">Semua tahun</option>
                        @foreach ($tahunAkademikOptions as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="filterStatus" class="adm-select text-xs" aria-label="Filter status gelombang">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari gelombang..."
                        class="adm-input text-xs" aria-label="Cari gelombang">

                    <button type="button" wire:click="resetFilters" class="adm-btn-secondary adm-btn-sm">
                        Reset filter
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead">
                            <tr>
                                <th class="adm-th">Gelombang</th>
                                <th class="adm-th">Tahun Akademik</th>
                                <th class="adm-th">Periode</th>
                                <th class="adm-th text-center">Status</th>
                                <th class="adm-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($gelombangs as $g)
                                <tr class="adm-tr align-top">
                                    <td class="adm-td">
                                        <p class="font-semibold text-slate-900">{{ $g->nama_gelombang }}</p>
                                    </td>
                                    <td class="adm-td">
                                        <div class="flex items-center gap-1.5">
                                            <input type="text" wire:model="tahunAkademikPerGelombang.{{ $g->id }}"
                                                placeholder="2026/2027" class="adm-input w-28 px-2 py-1 text-xs">
                                            <button wire:click="saveTahunAkademik({{ $g->id }})"
                                                class="text-xs font-semibold text-unmaris-blue hover:underline">
                                                Simpan
                                            </button>
                                        </div>
                                        @error("tahunAkademikPerGelombang.{$g->id}")
                                            <span class="adm-error">{{ $message }}</span>
                                        @enderror
                                    </td>
                                    <td class="adm-td whitespace-nowrap text-slate-600">
                                        {{ $g->tgl_mulai->format('d M Y') }}
                                        <span class="text-slate-300">&ndash;</span>
                                        {{ $g->tgl_selesai->format('d M Y') }}
                                    </td>
                                    <td class="adm-td text-center">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide {{ $g->statusBadgeClasses() }}">
                                            {{ $g->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="adm-td text-right">
                                        <div class="flex flex-col items-end gap-1.5">
                                            <button wire:click="toggleActive({{ $g->id }})"
                                                class="adm-btn-sm adm-btn {{ $g->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-200' }}">
                                                {{ $g->is_active ? 'Tutup' : 'Buka' }}
                                            </button>
                                            <button wire:click="delete({{ $g->id }})"
                                                wire:confirm="Hapus gelombang {{ $g->nama_gelombang }}? Tindakan ini tidak dapat dibatalkan."
                                                class="text-xs font-medium text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-admin.empty-state icon="calendar" title="Tidak ada gelombang"
                                            description="Belum ada gelombang yang cocok dengan filter saat ini.">
                                            <x-slot:action>
                                                <button type="button" wire:click="resetFilters" class="adm-btn-secondary adm-btn-sm">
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
            </x-admin.card>
        </div>
    </div>
</div>
