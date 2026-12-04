<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Verifikasi Email</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Periksa email Anda</h1>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">
            Tautan verifikasi telah dikirim ke <span class="font-semibold text-slate-700">{{ auth()->user()?->email }}</span>.
            Klik tautan tersebut untuk mengaktifkan akses portal.
        </p>
    </div>

    @if ($sent)
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Tautan verifikasi baru telah dikirim. Periksa juga folder spam.
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row">
        <button type="button" wire:click="sendVerification" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            Kirim Ulang Email
        </button>
        <button type="button" wire:click="logout"
                class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Keluar
        </button>
    </div>

    <p class="mt-6 text-xs text-slate-500">Email dikirim ke alamat yang Anda daftarkan. Jika alamat salah, keluar lalu daftar ulang dengan email yang benar.</p>
</div>
