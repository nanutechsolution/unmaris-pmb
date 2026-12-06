<div class="space-y-5">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Informasi Pendaftaran</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-600">Perubahan penting pada pembayaran, dokumen, jadwal ujian, dan hasil seleksi akan muncul di sini.</p>
        </div>
        @if ($unreadCount > 0)
            <button type="button" wire:click="markAllAsRead" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Tandai semua dibaca ({{ $unreadCount }})
            </button>
        @endif
    </div>

    @if ($errorMessage)
        <x-camaba.alert tone="danger">{{ $errorMessage }}</x-camaba.alert>
    @endif

    <x-camaba.card>
        @if ($notifications->isEmpty())
            <div class="py-8 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <x-camaba.icon name="bell" size="lg" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">Belum ada notifikasi</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">Saat ini belum ada informasi baru untuk pendaftaran Anda. Notifikasi akan muncul setelah panitia memperbarui pembayaran, dokumen, jadwal ujian, atau hasil seleksi.</p>
                <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    <li class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                        <span @class([
                            'mt-2 h-2.5 w-2.5 shrink-0 rounded-full',
                            'bg-unmaris-blue' => ! $notification->read_at,
                            'bg-slate-200' => $notification->read_at,
                        ]) aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <button type="button" wire:click="open('{{ $notification->id }}')" class="block w-full text-left">
                                <span @class([
                                    'block text-sm text-slate-900',
                                    'font-bold' => ! $notification->read_at,
                                    'font-semibold' => $notification->read_at,
                                ])>{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="mt-0.5 block text-sm leading-relaxed text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                                <span class="mt-1 block text-xs text-slate-400" title="{{ $notification->created_at?->translatedFormat('d M Y H:i') }}">{{ $notification->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </button>
                        </div>
                        @if (! $notification->read_at)
                            <button type="button" wire:click="markAsRead('{{ $notification->id }}')" class="shrink-0 rounded-lg px-2 py-2 text-xs font-semibold text-unmaris-blue hover:bg-blue-50">
                                Tandai dibaca
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $notifications->links('livewire.camaba.pagination') }}
            </div>
        @endif
    </x-camaba.card>
</div>
