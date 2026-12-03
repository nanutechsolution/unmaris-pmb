<?php

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com.',
        ]);

        $status = Password::sendResetLink($this->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            $this->addError('email', match ($status) {
                Password::INVALID_USER => 'Kami tidak menemukan akun dengan alamat email tersebut. Periksa kembali atau daftar akun baru.',
                Password::RESET_THROTTLED => 'Permintaan reset password terlalu sering. Tunggu beberapa saat, lalu coba lagi.',
                default => 'Link reset password belum bisa dikirim. Silakan coba lagi.',
            });

            return;
        }

        $this->reset('email');

        session()->flash('status', 'Link reset password sudah dikirim. Periksa kotak masuk dan folder spam email Anda.');
    }
}; ?>

<div>
    <div class="mb-7">
        <span class="inline-flex items-center gap-2 rounded-full border border-unmaris-blue/15 bg-unmaris-blue/5 px-3 py-1 text-[11px] font-black uppercase tracking-[0.16em] text-unmaris-blue">
            Pemulihan Akun
        </span>
        <h2 class="mt-4 text-2xl font-black tracking-tight text-unmaris-blue sm:text-3xl">
            Lupa Password?
        </h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Masukkan email akun Anda. Kami akan mengirimkan link untuk membuat password baru.
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A1.5 1.5 0 003.38 20h17.24a1.5 1.5 0 001.3-2.24l-8.2-14.2a1.5 1.5 0 00-2.6 0z" />
            </svg>
            <div>
                <p class="text-sm font-bold text-red-800">Permintaan belum bisa diproses</p>
                <p class="mt-1 text-sm leading-relaxed text-red-700">Periksa kembali alamat email yang Anda masukkan.</p>
            </div>
        </div>
    @endif

    <form wire:submit="sendPasswordResetLink" class="space-y-5" novalidate>
        <div>
            <label for="email" class="block text-sm font-bold text-slate-800">Alamat Email Terdaftar</label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <input wire:model="email" id="email" type="email" inputmode="email"
                    autocomplete="email" required autofocus
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-4 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('email'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('email'),
                    ])
                    placeholder="nama@email.com" />
            </div>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="sendPasswordResetLink"
            class="group flex w-full items-center justify-center gap-2 rounded-xl border-2 border-black bg-unmaris-blue px-5 py-3.5 text-sm font-black uppercase tracking-wider text-white shadow-neo transition-all hover:translate-x-[2px] hover:translate-y-[2px] hover:bg-blue-900 hover:shadow-none focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 disabled:shadow-none disabled:translate-x-[2px] disabled:translate-y-[2px]">
            <span wire:loading.remove wire:target="sendPasswordResetLink" class="flex items-center gap-2">
                Kirim Link Reset
                <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                </svg>
            </span>
            <span wire:loading wire:target="sendPasswordResetLink" class="flex items-center gap-2">
                <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Mengirim...
            </span>
        </button>
    </form>

    <div class="mt-7 border-t border-slate-200 pt-6 text-center">
        <a href="{{ route('login') }}" wire:navigate
            class="inline-flex items-center justify-center gap-2 text-sm font-bold text-slate-500 transition hover:text-unmaris-blue">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
            </svg>
            Kembali ke Halaman Login
        </a>
    </div>
</div>
