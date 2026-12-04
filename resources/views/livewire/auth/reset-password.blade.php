<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Reset Kata Sandi</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Buat kata sandi baru</h1>
    </div>

    <form wire:submit="resetPassword" class="space-y-4">
        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="email" required autocomplete="username"
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
            @error('email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <x-password-input id="password" label="Kata Sandi Baru" model="password" autocomplete="new-password" placeholder="Min. 8 karakter" />

        <x-password-input id="password_confirmation" label="Ulangi Kata Sandi Baru" model="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi baru" />

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            Simpan Kata Sandi
        </button>
    </form>
</div>
