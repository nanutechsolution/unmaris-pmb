<?php

namespace App\Livewire\Auth;

use App\Enums\UserType;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest', [
    'authImage' => 'images/auth/gedung-register-desktop.webp',
    'authMobileImage' => 'images/auth/gedung-register-mobile.webp',
    'authImageAlt' => 'Gedung Universitas Stella Maris Sumba',
    'authImagePosition' => 'center',
])]
class Register extends Component
{
    use ThrottlesActions;

    public string $name = '';

    public string $nomor_hp = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $this->throttleAction('register', 'email', 5, 600, 'Terlalu banyak percobaan pendaftaran. Coba lagi beberapa menit lagi.');

        $this->name = trim(preg_replace('/\s+/', ' ', $this->name) ?? '');
        $this->email = Str::lower(trim($this->email));
        $this->nomor_hp = $this->normalizePhone($this->nomor_hp);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'nomor_hp' => ['required', 'string', 'regex:/^0[0-9]{9,14}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nomor_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = new User([
            'name' => $validated['name'],
            'nomor_hp' => $validated['nomor_hp'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->forceFill([
            'user_type' => UserType::Camaba,
            'is_active' => true,
        ])->save();

        Auth::login($user);
        session()->regenerate();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            // The account is already created; never fail registration because
            // the SMTP server is slow or unreachable. The applicant can resend
            // the verification link from the notice page.
            report($e);
            session()->flash('verification_mail_failed', true);
        }

        $this->redirect(route('verification.notice', absolute: false), navigate: true);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
