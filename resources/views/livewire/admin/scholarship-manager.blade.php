<div class="adm-page">
    <x-admin.page-header eyebrow="Master PMB" title="Program Beasiswa"
        subtitle="Kelola program bantuan biaya pendidikan, kuota, dan periode pendaftaran.">
        <x-slot:actions>
            <button wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" />
                Buat Program
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session()->has('message'))
        <x-admin.alert type="success">{{ session('message') }}</x-admin.alert>
    @endif

    @if ($scholarships->isEmpty())
        <x-admin.card>
            <x-admin.empty-state icon="gift" title="Belum ada program beasiswa"
                description="Buat program beasiswa pertama untuk mulai menerima pendaftar.">
                <x-slot:action>
                    <button wire:click="create" class="adm-btn-primary adm-btn-sm">Buat Program</button>
                </x-slot:action>
            </x-admin.empty-state>
        </x-admin.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($scholarships as $s)
                <article class="adm-card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-semibold text-slate-900">{{ $s->name }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $s->start_date->format('d M Y') }} &ndash; {{ $s->end_date->format('d M Y') }}
                            </p>
                        </div>
                        <button wire:click="toggleActive({{ $s->id }})" class="shrink-0">
                            <x-admin.badge :tone="$s->is_active ? 'green' : 'slate'" dot>
                                {{ $s->is_active ? 'Aktif' : 'Non-aktif' }}
                            </x-admin.badge>
                        </button>
                    </div>

                    <p class="mt-3 line-clamp-2 min-h-[2.5rem] text-sm text-slate-600">
                        {{ $s->description ?: 'Tidak ada keterangan.' }}
                    </p>

                    <div class="mt-4 grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3 text-center">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kuota</p>
                            <p class="text-lg font-bold text-slate-900">{{ $s->quota }}</p>
                        </div>
                        <div class="border-l border-slate-200">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pendaftar</p>
                            <p class="text-lg font-bold {{ $s->pendaftars_count > $s->quota ? 'text-red-600' : 'text-emerald-600' }}">
                                {{ $s->pendaftars_count }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <button wire:click="edit({{ $s->id }})" class="adm-btn-secondary adm-btn-sm flex-1">
                            Edit
                        </button>
                        <button wire:click="delete({{ $s->id }})"
                            wire:confirm="Hapus program beasiswa {{ $s->name }}?"
                            class="adm-btn-ghost adm-btn-sm text-red-600 hover:bg-red-50">
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($isModalOpen)
        <div class="adm-modal-backdrop" x-data @keydown.escape.window="$wire.closeModal()">
            <div class="adm-modal max-w-lg">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $selectedId ? 'Edit Program Beasiswa' : 'Program Beasiswa Baru' }}</h3>
                        <p class="text-xs text-slate-500">Lengkapi detail program dan periode pendaftaran.</p>
                    </div>
                    <button wire:click="closeModal" class="adm-btn-icon" aria-label="Tutup">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <div>
                        <label class="adm-label">Nama beasiswa</label>
                        <input type="text" wire:model="name" class="adm-input" placeholder="Contoh: KIP Kuliah 2026">
                        @error('name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label">Kuota penerima</label>
                            <input type="number" wire:model="quota" class="adm-input" min="1">
                            @error('quota') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label">Status</label>
                            <select wire:model="is_active" class="adm-select">
                                <option value="1">Aktif</option>
                                <option value="0">Non-aktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label">Tanggal mulai</label>
                            <input type="date" wire:model="start_date" class="adm-input">
                            @error('start_date') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label">Tanggal selesai</label>
                            <input type="date" wire:model="end_date" class="adm-input">
                            @error('end_date') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="adm-label">Keterangan / syarat</label>
                        <textarea wire:model="description" rows="3" class="adm-textarea" placeholder="Jelaskan syarat khusus..."></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button wire:click="closeModal" class="adm-btn-ghost">Batal</button>
                    <button wire:click="store" class="adm-btn-primary">
                        <x-admin.icon name="check" class="h-4 w-4" />
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
