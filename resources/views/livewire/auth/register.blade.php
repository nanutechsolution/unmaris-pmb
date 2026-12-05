<div>
    <div class="mb-7">
        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">
            <span class="h-px w-8 bg-unmaris-yellow" aria-hidden="true"></span>
            Buat Akun PMB
        </p>
        <h1 class="mt-3 text-[28px] font-black leading-tight tracking-tight text-slate-900">Daftar calon mahasiswa</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">Gunakan email aktif — tautan verifikasi akan dikirim ke kotak masuk Anda untuk mengaktifkan akun.</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <div>
            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nama Lengkap</label>
            <input id="name" type="text" wire:model="name" autocomplete="name" required autofocus
                   class="block min-h-[46px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-2 focus:ring-unmaris-yellow/50 sm:text-sm"
                   placeholder="Sesuai dokumen resmi">
            @error('name') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nomor_hp" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nomor HP / WhatsApp</label>
            <input id="nomor_hp" type="tel" wire:model="nomor_hp" autocomplete="tel" required
                   class="block min-h-[46px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-2 focus:ring-unmaris-yellow/50 sm:text-sm"
                   placeholder="08xxxxxxxxxx">
            @error('nomor_hp') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" required
                   class="block min-h-[46px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-2 focus:ring-unmaris-yellow/50 sm:text-sm"
                   placeholder="nama@email.com">
            @error('email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-password-input id="password" label="Kata Sandi" model="password" autocomplete="new-password" placeholder="Min. 8 karakter" class="min-h-[46px] text-base sm:text-sm" />
            <x-password-input id="password_confirmation" label="Ulangi Kata Sandi" model="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi" class="min-h-[46px] text-base sm:text-sm" />
        </div>

        <p class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">Dengan mendaftar, Anda menyetujui data yang diisi digunakan untuk proses penerimaan mahasiswa baru UNMARIS.</p>

        <button type="submit" wire:loading.attr="disabled"
                class="inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-gradient-to-r from-unmaris-blue to-royal-800 px-5 py-2.5 text-[15px] font-bold text-white shadow-lg shadow-unmaris-blue/25 transition hover:brightness-110 disabled:opacity-60">
            <span wire:loading.remove wire:target="register">Daftar</span>
            <span wire:loading wire:target="register">Memproses...</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-bold text-unmaris-blue hover:underline">Masuk</a>
    </p>
</div>
