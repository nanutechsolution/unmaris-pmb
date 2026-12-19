<?php

namespace App\Livewire\Profile;

use App\Exceptions\WhatsAppOtpException;
use App\Models\User;
use App\Services\WhatsAppOtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class WhatsAppVerification extends Component
{
    public string $code = '';

    public string $status = '';

    public string $error = '';

    public function sendCode(WhatsAppOtpService $service): void
    {
        $this->resetMessages();

        /** @var User $user */
        $user = Auth::user();

        try {
            $service->send($user);
            $this->status = 'Kode OTP telah dikirim ke WhatsApp '.$user->nomor_hp.'. Kode berlaku '
                .$this->ttlMinutes.' menit.';
        } catch (WhatsAppOtpException $e) {
            $this->error = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $this->error = 'Kode OTP gagal dikirim. Coba lagi beberapa saat lagi.';
        }
    }

    public function verify(WhatsAppOtpService $service): void
    {
        $this->resetMessages();

        $this->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $result = $service->verify($user, trim($this->code));

        if ($result === WhatsAppOtpService::VERIFIED) {
            $this->code = '';
            $this->status = 'Nomor WhatsApp berhasil diverifikasi.';

            return;
        }

        $this->error = match ($result) {
            WhatsAppOtpService::INVALID => 'Kode OTP salah. Periksa kembali kode yang dikirim ke WhatsApp Anda.',
            WhatsAppOtpService::EXPIRED => 'Kode OTP sudah kedaluwarsa. Minta kode baru.',
            WhatsAppOtpService::LOCKED => 'Terlalu banyak percobaan kode salah. Minta kode OTP baru.',
            WhatsAppOtpService::TAKEN => 'Nomor WhatsApp ini sudah terverifikasi pada akun lain.',
            default => 'Kode OTP tidak ditemukan atau sudah tidak berlaku. Minta kode baru.',
        };
    }

    private function resetMessages(): void
    {
        $this->resetErrorBag('code');
        $this->status = '';
        $this->error = '';
    }

    #[Computed]
    public function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    #[Computed]
    public function resendIn(): int
    {
        if ($this->user->hasVerifiedPhone()) {
            return 0;
        }

        return app(WhatsAppOtpService::class)->remainingResendSeconds($this->user);
    }

    #[Computed]
    public function ttlMinutes(): int
    {
        return max(1, (int) config('pmb.whatsapp_otp.ttl_minutes', 5));
    }

    public function render()
    {
        return view('livewire.profile.whatsapp-verification');
    }
}
