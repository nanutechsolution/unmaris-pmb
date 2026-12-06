<div class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
            aria-label="Notifikasi{{ $unreadCount > 0 ? ' ('.$unreadCount.' belum dibaca)' : '' }}">
        <x-camaba.icon name="bell" size="lg" />
        @if ($unreadCount > 0)
            <span class="absolute right-1 top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold leading-none text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-cloak x-show="open" x-transition.opacity.scale.origin.top.right
         class="fixed inset-x-4 top-[4.5rem] z-50 flex max-h-[calc(100dvh-6rem)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:max-h-[70vh] sm:w-96"
         role="menu" aria-label="Daftar notifikasi terbaru">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-bold text-slate-900">Notifikasi</p>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-semibold text-unmaris-blue hover:underline">Tandai semua dibaca</button>
            @endif
        </div>

        @if ($errorMessage)
            <p class="border-b border-red-100 bg-red-50 px-4 py-2 text-xs font-medium text-red-700">{{ $errorMessage }}</p>
        @endif

        @if ($notifications->isEmpty())
            <div class="px-4 py-8 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <x-camaba.icon name="bell" size="lg" />
                </span>
                <p class="mt-3 text-sm font-semibold text-slate-800">Belum ada notifikasi</p>
                <p class="mx-auto mt-1 max-w-[16rem] text-xs leading-relaxed text-slate-500">Informasi pembayaran, dokumen, jadwal ujian, dan hasil seleksi akan muncul di sini.</p>
            </div>
        @else
            <ul class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto">
                @foreach ($notifications as $notification)
                    <li>
                        <button type="button" wire:click="open('{{ $notification->id }}')"
                                class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50">
                            <span @class([
                                'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                                'bg-unmaris-blue' => ! $notification->read_at,
                                'bg-transparent' => $notification->read_at,
                            ]) aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span @class([
                                    'block truncate text-sm text-slate-900',
                                    'font-bold' => ! $notification->read_at,
                                    'font-medium' => $notification->read_at,
                                ])>{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-600 line-clamp-3">{{ $notification->data['message'] ?? '' }}</span>
                                <span class="mt-1 block text-[11px] text-slate-400" title="{{ $notification->created_at?->translatedFormat('d M Y H:i') }}">{{ $notification->created_at?->diffForHumans() }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="shrink-0 border-t border-slate-100 px-4 py-2.5">
            <a href="{{ route('camaba.notifications') }}" class="text-xs font-semibold text-unmaris-blue hover:underline">Lihat semua notifikasi</a>
        </div>
    </div>
</div>
