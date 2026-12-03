<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';

    public string $nomor_hp = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $this->name = trim(preg_replace('/\s+/', ' ', $this->name) ?? '');
        $this->email = Str::lower(trim($this->email));
        $this->nomor_hp = $this->normalizePhone($this->nomor_hp);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'nomor_hp' => ['required', 'string', 'digits_between:10,15'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap terlalu panjang. Maksimal 255 karakter.',
            'nomor_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_hp.digits_between' => 'Nomor WhatsApp harus terdiri dari 10 sampai 15 angka. Contoh: 081234567890.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'email.max' => 'Alamat email terlalu panjang. Maksimal 255 karakter.',
            'password.required' => 'Password wajib dibuat.',
            'password.confirmed' => 'Konfirmasi password belum sama. Ketik ulang password yang sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol.',
            'password.uncompromised' => 'Password terlalu umum atau pernah bocor. Gunakan password lain.',
        ], [
            'name' => 'nama lengkap',
            'nomor_hp' => 'nomor WhatsApp',
            'email' => 'alamat email',
            'password' => 'password',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Normalize Indonesian phone numbers so users can type +62, 62, or 08.
     */
    protected function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0'.ltrim(substr($digits, 2), '0');
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }
}; ?>

<div>
    <div class="mb-7">
        <span class="inline-flex items-center gap-2 rounded-full border border-unmaris-blue/15 bg-unmaris-blue/5 px-3 py-1 text-[11px] font-black uppercase tracking-[0.16em] text-unmaris-blue">
            Pendaftaran Mahasiswa Baru
        </span>
        <h2 class="mt-4 text-2xl font-black tracking-tight text-unmaris-blue sm:text-3xl">
            Buat Akun Pendaftaran
        </h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Satu akun untuk mendaftar, melengkapi berkas, dan memantau hasil seleksi.
        </p>
    </div>

    <div class="mb-5 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3" role="note">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-unmaris-blue" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-sm leading-relaxed text-blue-900">
            Isi data dengan benar. Nama harus sesuai ijazah dan nomor WhatsApp harus aktif.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A1.5 1.5 0 003.38 20h17.24a1.5 1.5 0 001.3-2.24l-8.2-14.2a1.5 1.5 0 00-2.6 0z" />
            </svg>
            <div>
                <p class="text-sm font-bold text-red-800">Pendaftaran belum bisa diproses</p>
                <p class="mt-1 text-sm leading-relaxed text-red-700">Periksa kembali kolom yang ditandai merah, lalu coba lagi.</p>
            </div>
        </div>
    @endif

    <form wire:submit="register" class="space-y-5" novalidate>
        <div>
            <label for="name" class="block text-sm font-bold text-slate-800">
                Nama Lengkap <span class="text-red-500">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </span>
                <input wire:model="name" id="name" type="text" maxlength="255"
                    autocomplete="name" required autofocus
                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-4 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('name'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('name'),
                    ])
                    placeholder="Sesuai ijazah terakhir" />
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Gunakan nama lengkap tanpa singkatan.</p>
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="nomor_hp" class="block text-sm font-bold text-slate-800">
                Nomor WhatsApp <span class="text-red-500">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.27.98l-1.516 1.515a16.001 16.001 0 006.586 6.586l1.515-1.516a1 1 0 01.98-.27l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-2C7.716 21 3 16.284 3 10V5z" />
                    </svg>
                </span>
                <input wire:model="nomor_hp" id="nomor_hp" type="tel" inputmode="tel" maxlength="18"
                    autocomplete="tel" required
                    @if ($errors->has('nomor_hp')) aria-invalid="true" aria-describedby="nomor-hp-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-4 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('nomor_hp'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('nomor_hp'),
                    ])
                    placeholder="Contoh: 081234567890" />
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Boleh diawali 08, 62, atau +62. Digunakan untuk informasi seleksi.</p>
            <x-input-error id="nomor-hp-error" :messages="$errors->get('nomor_hp')" />
        </div>

        <div>
            <label for="email" class="block text-sm font-bold text-slate-800">
                Alamat Email <span class="text-red-500">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <input wire:model="email" id="email" type="email" inputmode="email" maxlength="255"
                    autocomplete="email" required
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                    @class([
                        'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-4 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                        'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('email'),
                        'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('email'),
                    ])
                    placeholder="nama@email.com" />
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Gunakan email aktif. Link verifikasi akan dikirim ke alamat ini.</p>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div x-data="{
            showPassword: false,
            showConfirmation: false,
            password: @js($password),
            confirmation: @js($password_confirmation),
        }" class="space-y-5">
            <div>
                <label for="password" class="block text-sm font-bold text-slate-800">
                    Buat Password <span class="text-red-500">*</span>
                </label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>
                    <input wire:model="password" id="password" x-on:input="password = $event.target.value"
                        :type="showPassword ? 'text' : 'password'" autocomplete="new-password" required
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        @class([
                            'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-12 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                            'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('password'),
                            'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('password'),
                        ])
                        placeholder="Minimal 8 karakter" />
                    <button type="button" @click="showPassword = !showPassword"
                        aria-label="Tampilkan password"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        title="Tampilkan atau sembunyikan password"
                        :aria-pressed="showPassword"
                        data-password-toggle
                        class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-500 transition hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-inset">
                        <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <div class="mt-1.5 grid gap-1 sm:grid-cols-2">
                    <p class="flex items-center gap-1.5 text-xs font-medium" :class="password.length >= 8 ? 'text-green-700' : 'text-slate-500'">
                        <span class="h-1.5 w-1.5 rounded-full" :class="password.length >= 8 ? 'bg-green-500' : 'bg-slate-300'"></span>
                        Minimal 8 karakter
                    </p>
                    <p class="flex items-center gap-1.5 text-xs font-medium" :class="confirmation.length > 0 && confirmation === password ? 'text-green-700' : 'text-slate-500'">
                        <span class="h-1.5 w-1.5 rounded-full" :class="confirmation.length > 0 && confirmation === password ? 'bg-green-500' : 'bg-slate-300'"></span>
                        Konfirmasi password sama
                    </p>
                </div>
                <x-input-error id="password-error" :messages="$errors->get('password')" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-bold text-slate-800">
                    Ulangi Password <span class="text-red-500">*</span>
                </label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </span>
                    <input wire:model="password_confirmation" id="password_confirmation"
                        x-on:input="confirmation = $event.target.value"
                        :type="showConfirmation ? 'text' : 'password'" autocomplete="new-password" required
                        @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif
                        @class([
                            'block w-full rounded-xl border-2 bg-slate-50 py-3 pl-10 pr-12 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2',
                            'border-slate-200 focus:border-unmaris-blue focus:ring-unmaris-blue/20' => ! $errors->has('password_confirmation'),
                            'border-red-400 bg-red-50 focus:border-red-500 focus:ring-red-500/20' => $errors->has('password_confirmation'),
                        ])
                        placeholder="Ketik ulang password yang sama" />
                    <button type="button" @click="showConfirmation = !showConfirmation"
                        aria-label="Tampilkan konfirmasi password"
                        :aria-label="showConfirmation ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                        title="Tampilkan atau sembunyikan konfirmasi password"
                        :aria-pressed="showConfirmation"
                        data-password-toggle
                        class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-500 transition hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-inset">
                        <svg x-show="!showConfirmation" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showConfirmation" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <p class="text-xs leading-relaxed text-slate-500">
            Dengan membuat akun, Anda menyetujui data digunakan untuk proses Penerimaan Mahasiswa Baru UNMARIS.
        </p>

        <button type="submit" wire:loading.attr="disabled" wire:target="register"
            class="group flex w-full items-center justify-center gap-2 rounded-xl border-2 border-black bg-unmaris-yellow px-5 py-3.5 text-sm font-black uppercase tracking-wider text-unmaris-blue shadow-neo transition-all hover:translate-x-[2px] hover:translate-y-[2px] hover:bg-yellow-400 hover:shadow-none focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 disabled:shadow-none disabled:translate-x-[2px] disabled:translate-y-[2px]">
            <span wire:loading.remove wire:target="register" class="flex items-center gap-2">
                Buat Akun
                <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                </svg>
            </span>
            <span wire:loading wire:target="register" class="flex items-center gap-2">
                <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Mendaftar...
            </span>
        </button>
    </form>

    <div class="mt-7 border-t border-slate-200 pt-6 text-center">
        <p class="text-sm text-slate-600">Sudah punya akun?</p>
        <a href="{{ route('login') }}" wire:navigate
            class="mt-2 inline-flex items-center justify-center gap-1.5 text-sm font-black text-unmaris-blue underline decoration-2 underline-offset-4 transition hover:text-blue-700">
            Masuk ke portal
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
        </a>
    </div>
</div>
