<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Konfirmasi</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Konfirmasi kata sandi</h1>
        <p class="mt-1 text-sm text-slate-500">Area ini membutuhkan konfirmasi kata sandi sebelum melanjutkan.</p>
    </div>

    <form wire:submit="confirm" class="space-y-4">
        <x-password-input id="password" model="password" autocomplete="current-password" placeholder="Kata sandi" :autofocus="true" />

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            Konfirmasi
        </button>
    </form>
</div>
