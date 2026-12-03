<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->form->email = Str::lower(trim($this->form->email));

        $this->validate([
            'form.email' => ['required', 'string', 'email'],
            'form.password' => ['required', 'string'],
        ], [
            'form.email.required' => 'Alamat email wajib diisi.',
            'form.email.email' => 'Format email belum benar. Contoh: nama@email.com.',
            'form.password.required' => 'Password wajib diisi.',
        ]);

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-7">
        <span class="inline-flex items-center gap-2 rounded-full border border-unmaris-blue/15 bg-unmaris-blue/5 px-3 py-1 text-[11px] font-black uppercase tracking-[0.16em] text-unmaris-blue">
            Portal Calon Mahasiswa
        </span>
        <h2 class="mt-4 text-2xl font-black tracking-tight text-unmaris-blue sm:text-3xl">
            Masuk ke Portal
        </h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Gunakan email dan password akun PMB Anda untuk melanjutkan pendaftaran.
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    @if ($errors->has('form.credentials'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A1.5 1.5 0 003.38 20h17.24a1.5 1.5 0 001.3-2.24l-8.2-14.2a1.5 1.5 0 00-2.6 0z" />
            </svg>
            <div>
                <p class="text-sm font-bold text-red-800">Tidak dapat masuk</p>
                <p class="mt-1 text-sm leading-relaxed text-red-700">{{ $errors->first('form.credentials') }}</p>
            </div>
        </div>
    @elseif ($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A1.5 1.5 0 003.38 20h17.24a1.5 1.5 0 001.3-2.24l-8.2-14.2a1.5 1.5 0 00-2.6 0z" />
            </svg>
            <div>
                <p class="text-sm font-bold text-amber-800">Periksa kembali data Anda</p>
                <p class="mt-1 text-sm leading-relaxed text-amber-700">Beberapa kolom belum sesuai. Lihat keterangan di bawah kolom terkait.</p>
            </div>
        </div>
    @endif

    <form wire:submit="login" class="space-y-5" novalidate>
        <div>
            <label for="email" class="block text-sm font-bold text-slate-800">Alamat Email</label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <input wire:model="form.email" id="email" type="email" inputmode="email"
                    autocomplete="username" required autofocus
                    @if ($errors->has('form.email')) aria-invalid="true" aria-describedby="email-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-4 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('form.email'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('form.email'),
                    ])
                    placeholder="nama@email.com" />
            </div>
            <x-input-error id="email-error" :messages="$errors->get('form.email')" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-bold text-slate-800">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-bold text-unmaris-blue underline decoration-2 underline-offset-4 transition hover:text-blue-700"
                        href="{{ route('password.request') }}" wire:navigate>
                        Lupa password?
                    </a>
                @endif
            </div>

            <div x-data="{ show: false, capsLock: false }">
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>
                    <input wire:model="form.password" id="password" :type="show ? 'text' : 'password'"
                        autocomplete="current-password" required
                        @keyup="capsLock = $event.getModifierState('CapsLock')"
                        @keydown="capsLock = $event.getModifierState('CapsLock')"
                        @if ($errors->has('form.password')) aria-invalid="true" aria-describedby="password-error" @endif
                        @class([
                            'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-12 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                            'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('form.password'),
                            'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('form.password'),
                        ])
                        placeholder="Masukkan password akun" />
                    <button type="button" @click="show = !show"
                        aria-label="Tampilkan password"
                        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                        title="Tampilkan atau sembunyikan password"
                        :aria-pressed="show"
                        data-password-toggle
                        class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-500 transition hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-inset">
                        <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <p x-show="capsLock" x-cloak class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-amber-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01" />
                    </svg>
                    Caps Lock sedang aktif.
                </p>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('form.password')" />
        </div>

        <label for="remember" class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-600">
            <input wire:model="form.remember" id="remember" type="checkbox"
                class="h-4 w-4 rounded border-slate-300 text-unmaris-blue focus:ring-unmaris-blue" name="remember">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" wire:loading.attr="disabled" wire:target="login"
            class="group flex w-full items-center justify-center gap-2 rounded-xl border-2 border-black bg-unmaris-blue px-5 py-3.5 text-sm font-black uppercase tracking-wider text-white shadow-neo transition-all hover:translate-x-[2px] hover:translate-y-[2px] hover:bg-blue-900 hover:shadow-none focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 disabled:shadow-none disabled:translate-x-[2px] disabled:translate-y-[2px]">
            <span wire:loading.remove wire:target="login" class="flex items-center gap-2">
                Masuk ke Portal
                <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                </svg>
            </span>
            <span wire:loading wire:target="login" class="flex items-center gap-2">
                <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Memproses...
            </span>
        </button>
    </form>

    <div class="mt-7 border-t border-slate-200 pt-6 text-center">
        <p class="text-sm text-slate-600">Belum punya akun pendaftaran?</p>
        <a href="{{ route('register') }}" wire:navigate
            class="mt-2 inline-flex items-center justify-center gap-1.5 text-sm font-black text-unmaris-blue underline decoration-2 underline-offset-4 transition hover:text-blue-700">
            Buat akun baru
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
        </a>
    </div>
</div>
