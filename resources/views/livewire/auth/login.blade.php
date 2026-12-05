<div>
    <div class="mb-7">
        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">
            <span class="h-px w-8 bg-unmaris-yellow" aria-hidden="true"></span>
            Masuk Portal PMB
        </p>
        <h1 class="mt-3 text-[28px] font-black leading-tight tracking-tight text-slate-900">Selamat datang kembali</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">Masuk untuk melanjutkan pendaftaran dan memantau status seleksi Anda.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="form.email" autocomplete="username" required autofocus
                   class="block min-h-[46px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-2 focus:ring-unmaris-yellow/50 sm:text-sm"
                   placeholder="nama@email.com">
            @error('form.email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <x-password-input id="password" model="form.password" autocomplete="current-password" placeholder="Kata sandi" class="min-h-[46px] text-base sm:text-sm">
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
                class="inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-gradient-to-r from-unmaris-blue to-royal-800 px-5 py-2.5 text-[15px] font-bold text-white shadow-lg shadow-unmaris-blue/25 transition hover:brightness-110 disabled:opacity-60">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses...</span>
        </button>

        <p class="text-center text-xs leading-relaxed text-slate-400">Gunakan perangkat pribadi dan jangan bagikan kata sandi Anda kepada siapa pun.</p>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-bold text-unmaris-blue hover:underline">Daftar sekarang</a>
    </p>
</div>
