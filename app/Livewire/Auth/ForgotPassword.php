<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesActions;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ForgotPassword extends Component
{
    use ThrottlesActions;

    public string $email = '';

    public string $status = '';

    public function sendResetLink(): void
    {
        $this->throttleAction('password-reset', 'email', 5, 600, 'Terlalu banyak permintaan reset. Coba lagi beberapa menit lagi.');

        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink(['email' => $this->email]);

        // Always return the same message so the form cannot be used to check
        // whether a given email address is registered.
        $this->status = 'Jika email tersebut terdaftar, kami telah mengirim tautan reset kata sandi. Periksa kotak masuk Anda.';
        $this->reset('email');
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
