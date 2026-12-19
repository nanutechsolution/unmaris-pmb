<div>
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-unmaris-blue">Verifikasi Email</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight text-slate-900">Periksa email Anda</h1>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">
            Tautan verifikasi telah dikirim ke <span class="font-semibold text-slate-700">{{ auth()->user()?->email }}</span>.
            Klik tautan tersebut untuk mengaktifkan akses portal.
        </p>
    </div>

    @if (session('status') && ! session('verification_mail_failed') && $sendError === '')
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('verification_mail_failed') || $sendError !== '')
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
            {{ $sendError !== '' ? $sendError : (session('status') ?? 'Email verifikasi belum berhasil dikirim. Periksa koneksi lalu tekan Kirim Ulang Email.') }}
        </div>
    @endif

    @error('resend')
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
            {{ $message }}
        </div>
    @enderror

    @if ($sent)
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            Tautan verifikasi baru telah dikirim. Periksa kotak masuk dan folder spam.
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row">
        <button type="button" wire:click="sendVerification" wire:loading.attr="disabled"
                class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60">
            <span wire:loading.remove wire:target="sendVerification">Kirim Ulang Email</span>
            <span wire:loading wire:target="sendVerification">Mengirim...</span>
        </button>
        <button type="button" wire:click="logout"
                class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Keluar
        </button>
    </div>

    <p class="mt-6 text-xs leading-relaxed text-slate-500">
        Email dikirim ke alamat yang Anda daftarkan. Bila alamat salah atau tidak menerima email, Anda dapat
        menggantinya di
        <a href="{{ route('profile') }}" class="font-semibold text-unmaris-blue underline underline-offset-2 hover:text-blue-900">halaman Profil</a>.
        Jika email benar tetapi tetap belum masuk, periksa folder spam atau kirim ulang setelah 1 menit.
    </p>
</div>
