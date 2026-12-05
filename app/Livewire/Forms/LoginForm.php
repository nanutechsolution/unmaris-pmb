<?php

namespace App\Livewire\Forms;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only(['email', 'password']), $this->remember)) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'form.credentials' => 'Email atau password yang Anda masukkan salah. Periksa kembali, lalu coba lagi.',
            ]);
        }

        $user = auth()->user();

        if (! $user->is_active || $user->accountExpired()) {
            $reason = ! $user->is_active
                ? 'Akun Anda dinonaktifkan. Hubungi panitia PMB.'
                : 'Masa akses akun Anda telah berakhir. Hubungi panitia PMB.';

            \App\Support\Audit::log(
                'auth.access_revoked',
                $reason,
                ['reason' => $user->is_active ? 'expired' : 'inactive'],
                $user,
            );

            Auth::logout();

            throw ValidationException::withMessages([
                'form.credentials' => $reason,
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $wait = $seconds >= 60
            ? ceil($seconds / 60).' menit'
            : $seconds.' detik';

        throw ValidationException::withMessages([
            'form.credentials' => 'Terlalu banyak percobaan masuk. Demi keamanan akun Anda, silakan coba lagi dalam '.$wait.'.',
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
