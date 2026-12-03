<div class="space-y-5">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pusat Bantuan</h1>
            <p class="mt-1 text-sm text-slate-600">Punya kendala? Kirim tiket dan panitia akan membalas di sini.</p>
        </div>

        @if ($viewState === 'list')
            <button type="button" wire:click="openCreate"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                <x-camaba.icon name="chat" size="sm" />
                Tiket baru
            </button>
        @else
            <button type="button" wire:click="cancel"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <x-camaba.icon name="arrow-left" size="sm" />
                Kembali
            </button>
        @endif
    </header>

    @if (session()->has('message'))
        <x-camaba.alert tone="success">{{ session('message') }}</x-camaba.alert>
    @endif

    {{-- Daftar tiket --}}
    @if ($viewState === 'list')
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            @forelse ($tickets as $ticket)
                @php
                    $iconKategori = match ($ticket->category) {
                        'pembayaran' => 'banknotes',
                        'berkas' => 'folder',
                        default => 'chat',
                    };

                    $toneStatus = match ($ticket->status) {
                        'answered' => 'valid',
                        'open' => 'pending',
                        default => 'neutral',
                    };
                @endphp

                <button type="button" wire:click="show({{ $ticket->id }})"
                    class="flex min-h-[44px] w-full items-center justify-between gap-3 border-b border-slate-100 p-4 text-left transition-colors last:border-b-0 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                            <x-camaba.icon :name="$iconKategori" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-900">{{ $ticket->subject }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                {{ $ticket->created_at->diffForHumans() }} &middot; {{ ucfirst($ticket->category) }}
                            </span>
                        </span>
                    </span>

                    <x-camaba.badge :tone="$toneStatus" class="shrink-0">{{ ucfirst($ticket->status) }}</x-camaba.badge>
                </button>
            @empty
                <div class="p-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <x-camaba.icon name="chat" size="lg" />
                    </span>
                    <p class="mt-3 font-medium text-slate-900">Belum ada tiket bantuan</p>
                    <p class="mt-1 text-sm text-slate-600">Kirim tiket pertama jika kamu mengalami kendala.</p>
                </div>
            @endforelse
        </section>
    @endif

    {{-- Form tiket baru --}}
    @if ($viewState === 'create')
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <form wire:submit.prevent="store" class="space-y-4">
                <div>
                    <label for="subject" class="mb-1 block text-sm font-medium text-slate-700">Judul kendala</label>
                    <input id="subject" type="text" wire:model="subject"
                        placeholder="Contoh: Gagal mengunggah bukti bayar"
                        class="min-h-[44px] w-full rounded-lg border-slate-300 text-sm text-slate-900 placeholder:text-slate-500 focus:border-brand-500 focus:ring-brand-500">
                    @error('subject')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <select id="category" wire:model="category"
                        class="min-h-[44px] w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-500 focus:ring-brand-500">
                        <option value="umum">Umum</option>
                        <option value="pembayaran">Pembayaran</option>
                        <option value="berkas">Berkas atau dokumen</option>
                        <option value="akun">Masalah akun</option>
                    </select>
                    @error('category')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="message" class="mb-1 block text-sm font-medium text-slate-700">Detail masalah</label>
                    <textarea id="message" wire:model="message" rows="4"
                        placeholder="Jelaskan masalahmu secara rinci..."
                        class="w-full rounded-lg border-slate-300 text-sm text-slate-900 placeholder:text-slate-500 focus:border-brand-500 focus:ring-brand-500"></textarea>
                    @error('message')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="store">
                    <span wire:loading.remove wire:target="store">Kirim tiket</span>
                    <span wire:loading wire:target="store">Mengirim...</span>
                </button>
            </form>
        </section>
    @endif

    {{-- Detail tiket --}}
    @if ($viewState === 'detail' && $activeTicket)
        @php
            $toneStatus = match ($activeTicket->status) {
                'answered' => 'valid',
                'open' => 'pending',
                default => 'neutral',
            };
        @endphp

        <section class="flex h-[70vh] min-h-[420px] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 p-4">
                <div class="min-w-0">
                    <h2 class="truncate font-semibold text-slate-900">{{ $activeTicket->subject }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Tiket #{{ $activeTicket->id }} &middot; {{ ucfirst($activeTicket->category) }}
                    </p>
                </div>
                <x-camaba.badge :tone="$toneStatus" class="shrink-0">{{ ucfirst($activeTicket->status) }}</x-camaba.badge>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto bg-slate-50 p-4">
                @foreach ($activeTicket->replies as $reply)
                    @php $milikSaya = $reply->user_id === auth()->id(); @endphp

                    <div class="flex {{ $milikSaya ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] sm:max-w-[75%]">
                            <div @class([
                                'rounded-2xl border px-3 py-2 text-sm',
                                'rounded-tr-sm border-brand-200 bg-brand-600 text-white' => $milikSaya,
                                'rounded-tl-sm border-slate-200 bg-white text-slate-700' => ! $milikSaya,
                            ])>
                                {{ $reply->message }}
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500 {{ $milikSaya ? 'text-right' : 'text-left' }}">
                                {{ $reply->user->name }} &middot; {{ $reply->created_at->format('H:i') }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-slate-200 p-4">
                @if ($activeTicket->status === 'closed')
                    <p class="mb-3 rounded-lg bg-slate-100 px-3 py-2 text-center text-sm font-medium text-slate-600">
                        Tiket ini sudah ditutup. Kirim balasan untuk membukanya kembali.
                    </p>
                @endif

                <form wire:submit.prevent="sendReply" class="flex items-center gap-2">
                    <label for="replyMessage" class="sr-only">Tulis balasan</label>
                    <input id="replyMessage" type="text" wire:model="replyMessage" placeholder="Tulis balasan..."
                        class="min-h-[44px] flex-1 rounded-lg border-slate-300 text-sm text-slate-900 placeholder:text-slate-500 focus:border-brand-500 focus:ring-brand-500">
                    <button type="submit"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white transition-colors hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="sendReply" aria-label="Kirim balasan">
                        <x-camaba.icon name="paper-airplane" size="sm" />
                    </button>
                </form>

                @error('replyMessage')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>
    @endif
</div>
