<div class="adm-page pb-28">
    <x-admin.page-header eyebrow="Akademik" title="Wawancara"
        subtitle="Jadwalkan wawancara, tentukan pewawancara, dan catat hasil seleksi.">
        <x-slot:actions>
            <a href="{{ route('admin.seleksi.index') }}" class="adm-btn-secondary">
                <x-admin.icon name="target" class="h-4 w-4" />
                Seleksi &amp; Ujian
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session()->has('message'))
        <x-admin.alert type="success">{{ session('message') }}</x-admin.alert>
    @endif
    @if (session()->has('error'))
        <x-admin.alert type="error">{{ session('error') }}</x-admin.alert>
    @endif

    <section class="adm-card">
        <div class="adm-toolbar">
            <select wire:model.live="filterStatus" class="adm-select w-auto" aria-label="Filter status wawancara">
                <option value="belum_jadwal">Belum dijadwalkan</option>
                <option value="sudah_jadwal">Menunggu nilai</option>
                <option value="sudah_nilai">Selesai dinilai</option>
                <option value="">Semua data</option>
            </select>
            <div class="relative w-full sm:ml-auto sm:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-admin.icon name="search" class="h-4 w-4" />
                </span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama peserta..."
                    class="adm-input pl-9" aria-label="Cari peserta wawancara">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th w-10">
                            <input type="checkbox" wire:model.live="selectAll" class="adm-checkbox"
                                aria-label="Pilih semua peserta pada halaman ini">
                        </th>
                        <th class="adm-th">Peserta &amp; Prodi</th>
                        <th class="adm-th">Jadwal &amp; Pewawancara</th>
                        <th class="adm-th text-center">Skor</th>
                        <th class="adm-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($peserta as $p)
                        <tr class="adm-tr {{ in_array($p->id, $selected) ? 'bg-blue-50/60' : '' }}">
                            <td class="adm-td">
                                <input type="checkbox" wire:model.live="selected" value="{{ $p->id }}"
                                    class="adm-checkbox" aria-label="Pilih {{ $p->user->name }}">
                            </td>
                            <td class="adm-td">
                                <a href="{{ route('admin.pendaftar.show', $p->id) }}"
                                    class="font-semibold text-slate-900 hover:text-unmaris-blue">{{ $p->user->name }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $p->pilihan_prodi_1 ?: '-' }}</p>
                                @if ($p->nomor_hp)
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $p->nomor_hp }}</p>
                                @endif
                            </td>
                            <td class="adm-td">
                                @if ($p->jadwal_wawancara)
                                    <p class="flex items-center gap-1.5 font-medium text-slate-700">
                                        <x-admin.icon name="calendar" class="h-4 w-4 text-slate-400" />
                                        {{ $p->jadwal_wawancara->format('d M Y, H:i') }}
                                    </p>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                        <x-admin.icon name="user" class="h-3.5 w-3.5 text-slate-400" />
                                        {{ $p->pewawancara ?: 'Panitia' }}
                                    </p>
                                    @if ($p->nomor_hp)
                                        @php
                                            $waText = 'Halo ' . $p->user->name . ', berikut jadwal wawancara PMB UNMARIS Anda:%0a%0aTanggal: '
                                                . $p->jadwal_wawancara->format('d-m-Y') . '%0aJam: ' . $p->jadwal_wawancara->format('H:i')
                                                . '%0aPewawancara: ' . ($p->pewawancara ?? 'Panitia') . '%0a%0aHarap hadir tepat waktu. Terima kasih.';
                                            $waLink = 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $p->nomor_hp)) . '?text=' . $waText;
                                        @endphp
                                        <a href="{{ $waLink }}" target="_blank"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600 hover:text-emerald-700">
                                            <x-admin.icon name="chat" class="h-3.5 w-3.5" />
                                            Kirim jadwal via WA
                                        </a>
                                    @endif
                                @else
                                    <x-admin.badge tone="slate">Belum dijadwalkan</x-admin.badge>
                                @endif
                            </td>
                            <td class="adm-td text-center">
                                @if ($p->nilai_wawancara > 0)
                                    <span class="text-lg font-bold tabular-nums {{ $p->nilai_wawancara >= 70 ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $p->nilai_wawancara }}
                                    </span>
                                    <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wide {{ $p->nilai_wawancara >= 70 ? 'text-emerald-600' : 'text-red-500' }}">
                                        {{ $p->nilai_wawancara >= 70 ? 'Lulus' : 'Di bawah' }}
                                    </span>
                                @else
                                    <span class="text-slate-300">&mdash;</span>
                                @endif
                            </td>
                            <td class="adm-td text-right">
                                <button wire:click="edit({{ $p->id }})" class="adm-btn-secondary adm-btn-sm">
                                    <x-admin.icon name="adjustments" class="h-3.5 w-3.5" />
                                    {{ $p->nilai_wawancara > 0 ? 'Edit nilai' : 'Atur' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="microphone" title="Tidak ada peserta"
                                    description="Tidak ada peserta pada kategori ini. Ubah filter untuk melihat data lain." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($peserta->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">{{ $peserta->links() }}</div>
        @endif
    </section>

    {{-- Bulk schedule --}}
    <div x-show="$wire.selected.length > 0" x-cloak x-transition
        class="fixed inset-x-4 bottom-4 z-40 mx-auto max-w-4xl">
        <div class="rounded-xl border border-slate-700 bg-slate-900 p-4 text-white shadow-2xl">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-unmaris-yellow text-sm font-bold text-unmaris-blue"
                        x-text="$wire.selected.length"></span>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold">Peserta terpilih</p>
                        <p class="text-xs text-slate-400">Jadwalkan wawancara secara massal</p>
                    </div>
                </div>

                <div class="grid flex-1 gap-2 sm:grid-cols-2 lg:max-w-xl">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Waktu wawancara</label>
                        <input type="datetime-local" wire:model="bulk_jadwal_wawancara"
                            class="w-full rounded-lg border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-white focus:border-unmaris-yellow focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pewawancara</label>
                        <input type="text" wire:model="bulk_pewawancara" placeholder="Nama pewawancara..."
                            class="w-full rounded-lg border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-unmaris-yellow focus:outline-none">
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="flex items-center gap-2 text-xs text-slate-300">
                        <input type="checkbox" wire:model="send_wa_notification" class="adm-checkbox border-slate-500 bg-slate-800">
                        Kirim WA
                    </label>
                    <button wire:click="applyBulkSchedule" wire:loading.attr="disabled"
                        class="adm-btn bg-unmaris-yellow text-unmaris-blue hover:bg-yellow-400">
                        <span wire:loading.remove wire:target="applyBulkSchedule">Simpan jadwal</span>
                        <span wire:loading wire:target="applyBulkSchedule">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal edit --}}
    @if ($isModalOpen)
        <div class="adm-modal-backdrop" x-data @keydown.escape.window="$wire.closeModal()">
            <div class="adm-modal">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Atur Wawancara</h3>
                        <p class="text-xs text-slate-500">Tentukan jadwal, pewawancara, dan hasil wawancara.</p>
                    </div>
                    <button wire:click="closeModal" class="adm-btn-icon" aria-label="Tutup">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-5 p-5">
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <h4 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal &amp; pewawancara</h4>
                        <div class="space-y-3">
                            <div>
                                <label class="adm-label">Jadwal wawancara</label>
                                <input type="datetime-local" wire:model="jadwal_wawancara" class="adm-input">
                                @error('jadwal_wawancara') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label">Nama pewawancara</label>
                                <input type="text" wire:model="pewawancara" class="adm-input" placeholder="Nama dosen/panitia...">
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <button type="button" wire:click="setQuickInterviewer('Kaprodi TI')" class="adm-chip transition hover:bg-slate-200">Kaprodi TI</button>
                                    <button type="button" wire:click="setQuickInterviewer('Kaprodi Ekonomi')" class="adm-chip transition hover:bg-slate-200">Kaprodi Ekonomi</button>
                                    <button type="button" wire:click="setQuickInterviewer('Tim Panitia')" class="adm-chip transition hover:bg-slate-200">Tim Panitia</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <h4 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Hasil wawancara</h4>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="adm-label">Skor (0-100)</label>
                                <input type="number" wire:model="nilai_wawancara" min="0" max="100"
                                    class="adm-input text-center text-lg font-bold">
                                @error('nilai_wawancara') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="adm-label">Catatan</label>
                                <textarea wire:model="catatan_wawancara" rows="2" class="adm-textarea" placeholder="Catatan pewawancara..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button wire:click="closeModal" class="adm-btn-ghost">Batal</button>
                    <button wire:click="update" class="adm-btn-primary">
                        <x-admin.icon name="check" class="h-4 w-4" />
                        Simpan data
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
