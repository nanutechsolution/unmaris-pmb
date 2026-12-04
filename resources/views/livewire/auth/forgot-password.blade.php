<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Reset Kata Sandi</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Lupa kata sandi?</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
    </div>

    @if ($status)
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $status }}</div>
    @endif

    <form wire:submit="sendResetLink" class="space-y-4">
        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="email" required autofocus
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
                   placeholder="nama@email.com">
            @error('email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            Kirim Tautan Reset
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-bold text-unmaris-blue hover:underline">Kembali ke halaman masuk</a>
    </p>
</div>
