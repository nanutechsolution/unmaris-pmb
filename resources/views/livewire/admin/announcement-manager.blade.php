<div class="adm-page">
    <x-admin.page-header eyebrow="Informasi" title="Pusat Informasi"
        subtitle="Terbitkan pengumuman yang tampil di dashboard calon mahasiswa." />

    @if (session()->has('message'))
        <x-admin.alert type="success">{{ session('message') }}</x-admin.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <x-admin.card title="Tulis Pengumuman" subtitle="Pengumuman aktif langsung tampil di portal camaba.">
                <form wire:submit.prevent="store" class="space-y-4">
                    <div>
                        <label class="adm-label">Judul</label>
                        <input type="text" wire:model="title" class="adm-input" placeholder="Judul pengumuman">
                        @error('title') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Isi pesan</label>
                        <textarea wire:model="content" rows="5" class="adm-textarea" placeholder="Tulis isi pengumuman..."></textarea>
                        @error('content') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <span class="adm-label">Tipe informasi</span>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="type" value="info" class="peer sr-only">
                                <span class="flex items-center justify-center gap-1 rounded-lg border border-slate-300 px-2 py-2 text-xs font-medium text-slate-600 transition peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700">
                                    Info
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="type" value="warning" class="peer sr-only">
                                <span class="flex items-center justify-center gap-1 rounded-lg border border-slate-300 px-2 py-2 text-xs font-medium text-slate-600 transition peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-700">
                                    Penting
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="type" value="danger" class="peer sr-only">
                                <span class="flex items-center justify-center gap-1 rounded-lg border border-slate-300 px-2 py-2 text-xs font-medium text-slate-600 transition peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-700">
                                    Darurat
                                </span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="adm-btn-primary w-full">
                        <x-admin.icon name="megaphone" class="h-4 w-4" />
                        Terbitkan pengumuman
                    </button>
                </form>
            </x-admin.card>
        </div>

        <div class="space-y-3 lg:col-span-2">
            @forelse ($announcements as $a)
                <article class="adm-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($a->type === 'info')
                                    <x-admin.badge tone="blue">Info</x-admin.badge>
                                @elseif ($a->type === 'warning')
                                    <x-admin.badge tone="yellow">Penting</x-admin.badge>
                                @else
                                    <x-admin.badge tone="red">Darurat</x-admin.badge>
                                @endif
                                <x-admin.badge :tone="$a->is_active ? 'green' : 'slate'" dot>
                                    {{ $a->is_active ? 'Aktif' : 'Non-aktif' }}
                                </x-admin.badge>
                                <span class="text-xs text-slate-400">{{ $a->created_at->diffForHumans() }}</span>
                            </div>
                            <h3 class="mt-2 font-semibold text-slate-900">{{ $a->title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ Str::limit($a->content, 160) }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col gap-1.5">
                            <button wire:click="toggleStatus({{ $a->id }})" class="adm-btn-secondary adm-btn-sm">
                                {{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button wire:click="delete({{ $a->id }})"
                                wire:confirm="Hapus pengumuman ini?"
                                class="adm-btn-ghost adm-btn-sm text-red-600 hover:bg-red-50">
                                Hapus
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <x-admin.card>
                    <x-admin.empty-state icon="megaphone" title="Belum ada pengumuman"
                        description="Pengumuman yang Anda buat akan tampil di sini." />
                </x-admin.card>
            @endforelse
        </div>
    </div>
</div>
