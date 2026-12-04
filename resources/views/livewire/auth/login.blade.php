<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Masuk</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Selamat datang kembali</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan pendaftaran dan memantau status.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="form.email" autocomplete="username" required autofocus
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
                   placeholder="nama@email.com">
            @error('form.email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <x-password-input id="password" model="form.password" autocomplete="current-password" placeholder="Kata sandi">
            <x-slot:aside>
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-unmaris-blue hover:underline">Lupa kata sandi?</a>
            </x-slot:aside>
        </x-password-input>

        @error('form.credentials')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" wire:model="form.remember" class="h-4 w-4 rounded border-slate-300 text-unmaris-blue focus:ring-unmaris-blue">
            Ingat saya
        </label>

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses...</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-bold text-unmaris-blue hover:underline">Daftar sekarang</a>
    </p>
</div>
