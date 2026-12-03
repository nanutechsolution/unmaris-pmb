<div class="adm-page">
    <x-admin.page-header eyebrow="Master PMB" title="Program Studi"
        subtitle="Kelola program studi, jenjang, biaya kuliah, dan status penerimaan.">
        <x-slot:actions>
            <button wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" />
                Tambah Prodi
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session()->has('message'))
        <x-admin.alert type="success">{{ session('message') }}</x-admin.alert>
    @endif

    <section class="adm-card">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th">Nama Prodi</th>
                        <th class="adm-th">Jenjang</th>
                        <th class="adm-th">Biaya Kuliah</th>
                        <th class="adm-th text-center">Status</th>
                        <th class="adm-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($prodis as $prodi)
                        <tr class="adm-tr">
                            <td class="adm-td">
                                <p class="font-semibold text-slate-900">{{ $prodi->name }}</p>
                                <p class="mt-0.5 text-[11px] uppercase tracking-wide text-slate-400">
                                    Kode: {{ $prodi->code ?: '-' }}
                                </p>
                            </td>
                            <td class="adm-td">
                                <x-admin.badge :tone="$prodi->degree === 'S1' ? 'blue' : 'violet'">
                                    {{ $prodi->degree }}
                                </x-admin.badge>
                            </td>
                            <td class="adm-td whitespace-nowrap font-medium text-slate-700">
                                Rp {{ number_format($prodi->tuition_fee, 0, ',', '.') }}
                            </td>
                            <td class="adm-td text-center">
                                <x-admin.badge :tone="$prodi->is_active ? 'green' : 'slate'" dot>
                                    {{ $prodi->is_active ? 'Aktif' : 'Non-aktif' }}
                                </x-admin.badge>
                            </td>
                            <td class="adm-td text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button wire:click="edit({{ $prodi->id }})" class="adm-btn-ghost adm-btn-sm">
                                        Edit
                                    </button>
                                    <button wire:click="delete({{ $prodi->id }})"
                                        wire:confirm="Hapus program studi {{ $prodi->name }}?"
                                        class="adm-btn-ghost adm-btn-sm text-red-600 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="building" title="Belum ada program studi"
                                    description="Tambahkan program studi atau sinkronkan data dari SIAKAD.">
                                    <x-slot:action>
                                        <button wire:click="create" class="adm-btn-primary adm-btn-sm">Tambah Prodi</button>
                                    </x-slot:action>
                                </x-admin.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($prodis->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">{{ $prodis->links() }}</div>
        @endif
    </section>

    @if ($isOpen)
        <div class="adm-modal-backdrop" x-data @keydown.escape.window="$wire.closeModal()">
            <div class="adm-modal max-w-md">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $prodi_id ? 'Edit Program Studi' : 'Tambah Program Studi' }}</h3>
                        <p class="text-xs text-slate-500">Lengkapi informasi program studi.</p>
                    </div>
                    <button wire:click="closeModal" class="adm-btn-icon" aria-label="Tutup">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <div>
                        <label class="adm-label">Nama program studi</label>
                        <input type="text" wire:model="name" class="adm-input" placeholder="Contoh: Teknik Informatika">
                        @error('name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label">Jenjang</label>
                            <select wire:model="degree" class="adm-select">
                                <option value="S1">S1 (Sarjana)</option>
                                <option value="D3">D3 (Diploma)</option>
                            </select>
                            @error('degree') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label">Biaya (Rp)</label>
                            <input type="number" wire:model="tuition_fee" class="adm-input" placeholder="0">
                            @error('tuition_fee') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="adm-label">Status penerimaan</label>
                        <select wire:model="is_active" class="adm-select">
                            <option value="1">Aktif (dibuka)</option>
                            <option value="0">Non-aktif (ditutup)</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button wire:click="closeModal" class="adm-btn-ghost">Batal</button>
                    <button wire:click="store" class="adm-btn-primary">
                        <x-admin.icon name="check" class="h-4 w-4" />
                        Simpan data
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
