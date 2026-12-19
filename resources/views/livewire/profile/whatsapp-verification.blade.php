@php
    // Keep this view self-contained: it must also render when an older
    // component instance does not pass variables from render() (e.g. a
    // partially deployed or opcache-stale production server).
    $user = $user ?? auth()->user();
    $status = $status ?? '';
    $error = $error ?? '';
    $ttlMinutes = $ttlMinutes ?? max(1, (int) config('pmb.whatsapp_otp.ttl_minutes', 5));
    $resendIn = $resendIn ?? ($user && ! $user->hasVerifiedPhone()
        ? app(\App\Services\WhatsAppOtpService::class)->remainingResendSeconds($user)
        : 0);
@endphp
<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Verifikasi WhatsApp</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">Verifikasi nomor WhatsApp Anda untuk menerima informasi penting PMB.</p>
        </div>
        @if ($user->hasVerifiedPhone())
            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">Terverifikasi</span>
        @elseif ($user->nomor_hp)
            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 ring-1 ring-inset ring-amber-200">Belum terverifikasi</span>
        @endif
    </div>

    @if ($status)
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $status }}</div>
    @endif

    @if ($error)
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $error }}</div>
    @endif

    @if ($user->hasVerifiedPhone())
        <p class="mt-4 text-sm text-slate-600">
            Nomor <span class="font-semibold text-slate-800">{{ $user->nomor_hp }}</span> terverifikasi pada
            {{ $user->nomor_hp_verified_at?->translatedFormat('d F Y, H:i') }} WITA.
        </p>
    @elseif (! $user->nomor_hp)
        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Nomor WhatsApp belum diisi. Lengkapi kolom <strong>Nomor HP</strong> pada Informasi Akun lalu tekan Simpan Perubahan.
        </p>
    @else
        <p class="mt-4 text-sm text-slate-600">
            Nomor tujuan: <span class="font-semibold text-slate-800">{{ $user->nomor_hp }}</span>.
            Kode OTP 6 digit berlaku {{ $ttlMinutes }} menit.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="button" wire:click="sendCode" wire:loading.attr="disabled" wire:target="sendCode"
                    @disabled($resendIn > 0)
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-60">
                <span wire:loading.remove wire:target="sendCode">{{ $resendIn > 0 ? "Kirim Ulang ({$resendIn} dtk)" : 'Kirim Kode OTP' }}</span>
                <span wire:loading wire:target="sendCode">Mengirim…</span>
            </button>
            <span class="text-xs text-slate-500">Pastikan aplikasi WhatsApp aktif pada nomor tersebut.</span>
        </div>

        <form wire:submit="verify" class="mt-5 border-t border-slate-100 pt-4">
            <label for="whatsapp-otp-code" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Masukkan Kode OTP</label>
            <div class="flex flex-wrap items-start gap-2">
                <input id="whatsapp-otp-code" type="text" wire:model="code" inputmode="numeric" required pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code"
                       placeholder="6 digit"
                       class="w-36 rounded-lg border border-slate-300 px-3 py-2.5 text-center text-sm tracking-[0.3em] focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                <button type="submit" wire:loading.attr="disabled" wire:target="verify"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-unmaris-blue px-5 py-2.5 text-sm font-semibold text-unmaris-blue transition hover:bg-blue-50 disabled:opacity-60">
                    <span wire:loading.remove wire:target="verify">Verifikasi</span>
                    <span wire:loading wire:target="verify">Memeriksa…</span>
                </button>
            </div>
            @error('code')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
        </form>
    @endif
</div>
