<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => 'Password yang Anda masukkan salah. Silakan coba lagi.',
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-7">
        <span class="inline-flex items-center gap-2 rounded-full border border-unmaris-blue/15 bg-unmaris-blue/5 px-3 py-1 text-[11px] font-black uppercase tracking-[0.16em] text-unmaris-blue">
            Area Aman
        </span>
        <h2 class="mt-4 text-2xl font-black tracking-tight text-unmaris-blue sm:text-3xl">
            Konfirmasi Password
        </h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Demi keamanan, masukkan password akun Anda sebelum melanjutkan.
        </p>
    </div>

    <form wire:submit="confirmPassword" class="space-y-5" novalidate>
        <div x-data="{ show: false }">
            <label for="password" class="block text-sm font-bold text-slate-800">Password</label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </span>
                <input wire:model="password" id="password" :type="show ? 'text' : 'password'"
                    autocomplete="current-password" required autofocus
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-12 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('password'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('password'),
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
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="confirmPassword"
            class="group flex w-full items-center justify-center gap-2 rounded-xl border-2 border-black bg-unmaris-blue px-5 py-3.5 text-sm font-black uppercase tracking-wider text-white shadow-neo transition-all hover:translate-x-[2px] hover:translate-y-[2px] hover:bg-blue-900 hover:shadow-none focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 disabled:shadow-none disabled:translate-x-[2px] disabled:translate-y-[2px]">
            <span wire:loading.remove wire:target="confirmPassword">Konfirmasi</span>
            <span wire:loading wire:target="confirmPassword" class="flex items-center gap-2">
                <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Memproses...
            </span>
        </button>
    </form>
</div>
