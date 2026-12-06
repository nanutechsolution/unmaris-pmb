@props([
    'show' => false,
    'title' => 'Konfirmasi',
    'identity' => '',
    'consequence' => '',
    'confirmLabel' => 'Konfirmasi',
    'confirmAction' => '',
    'closeAction' => 'closeConfirm',
    'errorKey' => 'action',
    'confirmDisabled' => false,
    'confirmClass' => 'adm-btn-primary',
])

@if ($show)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="{{ $title }}">
        <div class="absolute inset-0" wire:click="{{ $closeAction }}"></div>
        <div class="relative max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">{{ $title }}</h2>
                <button type="button" wire:click="{{ $closeAction }}" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
            </div>

            <div class="space-y-3 px-5 py-4">
                @error($errorKey)
                    <x-admin.alert type="warning">{{ $message }}</x-admin.alert>
                @enderror
                @if ($identity !== '')
                    <p class="text-sm font-semibold text-slate-800">{{ $identity }}</p>
                @endif
                @if ($consequence !== '')
                    <p class="text-sm leading-relaxed text-slate-600">{{ $consequence }}</p>
                @endif
                {{ $slot }}
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="{{ $closeAction }}" class="adm-btn-secondary">Batal</button>
                <button type="button" wire:click="{{ $confirmAction }}" wire:loading.attr="disabled" @disabled($confirmDisabled)
                        class="{{ $confirmClass }}">
                    <span wire:loading.remove wire:target="{{ $confirmAction }}">{{ $confirmLabel }}</span>
                    <span wire:loading wire:target="{{ $confirmAction }}">Memproses...</span>
                </button>
            </div>
        </div>
    </div>
@endif
