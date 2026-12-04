<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Buat Akun</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Daftar calon mahasiswa</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan email aktif. Tautan verifikasi akan dikirim setelah pendaftaran.</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <div>
            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nama Lengkap</label>
            <input id="name" type="text" wire:model="name" autocomplete="name" required autofocus
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
                   placeholder="Sesuai dokumen resmi">
            @error('name') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nomor_hp" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nomor HP / WhatsApp</label>
            <input id="nomor_hp" type="tel" wire:model="nomor_hp" autocomplete="tel" required
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
                   placeholder="08xxxxxxxxxx">
            @error('nomor_hp') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" required
                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
                   placeholder="nama@email.com">
            @error('email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-password-input id="password" label="Kata Sandi" model="password" autocomplete="new-password" placeholder="Min. 8 karakter" />
            <x-password-input id="password_confirmation" label="Ulangi Kata Sandi" model="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi" />
        </div>

        <p class="text-xs leading-relaxed text-slate-500">Dengan mendaftar, Anda menyetujui data yang diisi digunakan untuk proses penerimaan mahasiswa baru UNMARIS.</p>

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            <span wire:loading.remove wire:target="register">Daftar</span>
            <span wire:loading wire:target="register">Memproses...</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-bold text-unmaris-blue hover:underline">Masuk</a>
    </p>
</div>
