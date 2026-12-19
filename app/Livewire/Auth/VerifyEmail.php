<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesActions;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class VerifyEmail extends Component
{
    use ThrottlesActions;

    public bool $sent = false;

    public string $sendError = '';

    public function mount(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirect(route('dashboard', absolute: false), navigate: true);
        }
    }

    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        $this->sent = false;
        $this->sendError = '';

        $this->throttleAction(
            'verify-email-resend',
            'resend',
            1,
            60,
            'Email verifikasi baru saja dikirim. Tunggu sekitar 1 menit sebelum mengirim ulang.',
        );

        try {
            Auth::user()->sendEmailVerificationNotification();
            $this->sent = true;
        } catch (\Throwable $e) {
            report($e);
            $this->sendError = 'Email verifikasi gagal dikirim. Periksa koneksi Anda lalu coba lagi beberapa saat lagi.';
        }
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->redirect(route('home', absolute: false), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.verify-email');
    }
}
