<div class="adm-page">
    <x-admin.page-header title="Fasilitas Kampus" eyebrow="Master PMB" subtitle="Kelola fasilitas unggulan yang tampil pada halaman Beranda publik, termasuk fotonya.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Fasilitas
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[280px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama fasilitas..." class="adm-input pl-9">
                </div>
            </div>
        </div>

        @if (count($facilities) === 0)
            <x-admin.empty-state icon="photo" title="Belum ada fasilitas" description="Tambahkan fasilitas kampus agar tampil di halaman Beranda." />
        @else
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Foto</th>
                            <th class="adm-th">Fasilitas</th>
                            <th class="adm-th">Urutan</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($facilities as $facility)
                            <tr class="adm-tr" wire:key="facility-{{ $facility->id }}">
                                <td class="adm-td">
                                    @if ($facility->image_path)
                                        <img src="{{ $facility->imageUrl() }}" alt="{{ $facility->name }}" class="h-12 w-20 rounded-lg object-cover">
                                    @else
                                        <span class="inline-flex h-12 w-20 items-center justify-center rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-400">Belum ada foto</span>
                                    @endif
                                </td>
                                <td class="adm-td">
                                    <p class="font-semibold text-slate-900">{{ $facility->name }}</p>
                                    @if ($facility->description)<p class="mt-0.5 line-clamp-2 max-w-md text-xs text-slate-500">{{ $facility->description }}</p>@endif
                                </td>
                                <td class="adm-td text-sm text-slate-600">{{ $facility->sort_order }}</td>
                                <td class="adm-td">
                                    <x-admin.badge :tone="$facility->is_active ? 'green' : 'slate'" dot>{{ $facility->is_active ? 'Tampil' : 'Nonaktif' }}</x-admin.badge>
                                </td>
                                <td class="adm-td">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="edit({{ $facility->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="toggle({{ $facility->id }})" class="adm-btn-ghost adm-btn-sm">{{ $facility->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                        <button type="button" wire:click="delete({{ $facility->id }})" wire:confirm="Hapus fasilitas ini? Foto yang terunggah ikut dihapus." class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Fasilitas' : 'Tambah Fasilitas' }}</h2>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="f-name">Nama Fasilitas</label>
                        <input id="f-name" type="text" wire:model="form.name" class="adm-input" placeholder="contoh: Laboratorium Multimedia">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="f-desc">Deskripsi</label>
                        <textarea id="f-desc" rows="3" wire:model="form.description" class="adm-textarea" placeholder="Keterangan singkat (opsional)"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="f-photo">Foto Fasilitas</label>
                        <input id="f-photo" type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" class="adm-input">
                        <p class="mt-1 text-[11px] text-slate-500">JPG, PNG, atau WebP, maksimal 2 MB. Kosongkan bila tidak mengganti foto.</p>
                        @error('photo') <span class="adm-error">{{ $message }}</span> @enderror
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto baru" class="mt-3 aspect-[4/3] w-full max-w-sm rounded-xl object-cover">
                        @elseif (!empty($form['image_path'] ?? null))
                            <img src="{{ str_starts_with($form['image_path'], 'images/') ? asset($form['image_path']) : asset('storage/'.$form['image_path']) }}" alt="Foto fasilitas saat ini" class="mt-3 aspect-[4/3] w-full max-w-sm rounded-xl object-cover">
                        @endif
                    </div>
                    <div>
                        <label class="adm-label" for="f-sort">Urutan</label>
                        <input id="f-sort" type="number" min="0" wire:model="form.sort_order" class="adm-input">
                        @error('form.sort_order') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 self-end pb-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        Tampilkan di halaman Beranda
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    @endif
</div>
