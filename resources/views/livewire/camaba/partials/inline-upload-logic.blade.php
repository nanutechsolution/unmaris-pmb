<form wire:submit.prevent="save" class="space-y-3"
    x-data="{ uploading: false, progress: 0 }"
    x-init="$watch('$wire.bukti_transfer', (value) => { if (value) { uploading = false; progress = 100 } })"
    x-on:livewire-upload-start.window="uploading = true; progress = 0"
    x-on:livewire-upload-finish.window="uploading = false; progress = 100"
    x-on:livewire-upload-error.window="uploading = false; progress = 0"
    x-on:livewire-upload-cancel.window="uploading = false; progress = 0"
    x-on:livewire-upload-progress.window="progress = $event.detail.progress">

    {{-- Input file selalu ada di DOM agar event upload tetap terkirim ke form. --}}
    <input id="bukti-transfer" type="file" wire:model="bukti_transfer" class="sr-only"
        accept="image/png,image/jpeg,image/jpg">

    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
        @if ($bukti_transfer)
            @php
                $bisaPratinjau = false;
                try {
                    $bisaPratinjau = str_starts_with((string) $bukti_transfer->getMimeType(), 'image/');
                } catch (\Throwable $e) {
                    $bisaPratinjau = false;
                }
            @endphp

            <div class="flex items-center gap-3">
                @if ($bisaPratinjau)
                    <img src="{{ $bukti_transfer->temporaryUrl() }}" alt="Pratinjau bukti transfer"
                        class="h-20 w-20 shrink-0 rounded-lg border border-slate-200 bg-white object-cover">
                @else
                    <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500">
                        <x-camaba.icon name="document" />
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-slate-900">{{ $bukti_transfer->getClientOriginalName() }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ number_format($bukti_transfer->getSize() / 1024, 0, ',', '.') }} KB</p>

                    <button type="button" wire:click="$set('bukti_transfer', null)"
                        class="mt-1 inline-flex min-h-[44px] items-center text-sm font-medium text-red-600 hover:text-red-700">
                        Ganti atau hapus file
                    </button>
                </div>
            </div>
        @else
            <label for="bukti-transfer"
                class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg px-3 py-6 text-center focus-within:ring-2 focus-within:ring-brand-500">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-600 ring-1 ring-slate-200">
                    <x-camaba.icon name="upload" />
                </span>
                <span class="text-sm font-medium text-brand-700">Pilih file bukti transfer</span>
                <span class="text-xs text-slate-500">JPG atau PNG, ukuran maksimal 2 MB.</span>
            </label>
        @endif

        @if (! $bukti_transfer)
            <div x-cloak x-show="uploading" class="mt-3">
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span>Mengunggah file...</span>
                    <span x-text="progress + '%'"></span>
                </div>
                <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-brand-600 transition-all" :style="'width: ' + progress + '%'"></div>
                </div>
            </div>
        @endif
    </div>

    @error('bukti_transfer')
        <x-camaba.alert tone="danger">{{ $message }}</x-camaba.alert>
    @enderror

    @if ($bukti_transfer)
        <button type="submit"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
            <span wire:loading.remove wire:target="save">Kirim bukti pembayaran</span>
            <span wire:loading wire:target="save" x-cloak>Menyimpan data...</span>
        </button>
    @else
        <p class="text-xs text-slate-500">Tombol kirim aktif setelah kamu memilih file.</p>
    @endif
</form>
