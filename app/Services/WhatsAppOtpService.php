<?php

namespace App\Services;

use App\Exceptions\WhatsAppOtpException;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppOtpService
{
    public const VERIFIED = 'verified';

    public const INVALID = 'invalid';

    public const EXPIRED = 'expired';

    public const LOCKED = 'locked';

    public const NO_CODE = 'no_code';

    public const TAKEN = 'taken';

    /**
     * Generate a one-time code, send it through Fonnte, and remember only its
     * hash plus expiry/attempt counters in the cache.
     *
     * @throws WhatsAppOtpException
     */
    public function send(User $user): void
    {
        $phone = trim((string) $user->nomor_hp);

        if ($phone === '') {
            throw new WhatsAppOtpException('Nomor WhatsApp belum diisi. Lengkapi nomor HP di Informasi Akun lalu simpan.');
        }

        if ($user->hasVerifiedPhone()) {
            throw new WhatsAppOtpException('Nomor WhatsApp Anda sudah terverifikasi.');
        }

        if ($this->isPhoneClaimedByAnotherVerifiedUser($user)) {
            throw new WhatsAppOtpException('Nomor WhatsApp ini sudah terverifikasi pada akun lain.');
        }

        $wait = $this->remainingResendSeconds($user);
        if ($wait > 0) {
            throw new WhatsAppOtpException("Kode OTP baru saja dikirim. Tunggu {$wait} detik sebelum mengirim ulang.");
        }

        $token = trim((string) config('services.fonnte.token'));
        if ($token === '') {
            throw new WhatsAppOtpException('Layanan OTP WhatsApp belum dikonfigurasi. Hubungi panitia PMB.');
        }

        $digits = max(4, min(8, (int) config('pmb.whatsapp_otp.digits', 6)));
        $ttlMinutes = max(1, (int) config('pmb.whatsapp_otp.ttl_minutes', 5));
        $code = str_pad((string) random_int(0, (10 ** $digits) - 1), $digits, '0', STR_PAD_LEFT);

        $this->sendViaFonnte($phone, $code, $ttlMinutes, $token);

        Cache::put($this->codeKey($user), [
            'hash' => $this->hashCode($user, $code),
            'expires_at' => now()->addMinutes($ttlMinutes)->getTimestamp(),
            'attempts' => 0,
        ], ($ttlMinutes * 60) + 300);

        Cache::put($this->throttleKey($user), now()->getTimestamp(), $this->resendSeconds());
    }

    /**
     * Verify a submitted code. On success the phone number is marked verified
     * on the authenticated user's own record.
     */
    public function verify(User $user, string $code): string
    {
        if ($user->hasVerifiedPhone()) {
            return self::VERIFIED;
        }

        $key = $this->codeKey($user);
        $payload = Cache::get($key);

        if (! is_array($payload)) {
            return self::NO_CODE;
        }

        if (((int) ($payload['expires_at'] ?? 0)) < now()->getTimestamp()) {
            Cache::forget($key);

            return self::EXPIRED;
        }

        $maxAttempts = max(1, (int) config('pmb.whatsapp_otp.max_attempts', 5));
        if (((int) ($payload['attempts'] ?? 0)) >= $maxAttempts) {
            Cache::forget($key);

            return self::LOCKED;
        }

        if (! hash_equals((string) ($payload['hash'] ?? ''), $this->hashCode($user, $code))) {
            $payload['attempts'] = ((int) ($payload['attempts'] ?? 0)) + 1;

            if ($payload['attempts'] >= $maxAttempts) {
                Cache::forget($key);

                return self::LOCKED;
            }

            $remaining = max(1, ((int) $payload['expires_at']) - now()->getTimestamp());
            Cache::put($key, $payload, $remaining);

            return self::INVALID;
        }

        if ($this->isPhoneClaimedByAnotherVerifiedUser($user)) {
            Cache::forget($key);

            return self::TAKEN;
        }

        Cache::forget($key);
        $user->forceFill(['nomor_hp_verified_at' => now()])->save();

        return self::VERIFIED;
    }

    public function remainingResendSeconds(User $user): int
    {
        $sentAt = Cache::get($this->throttleKey($user));

        if (! is_numeric($sentAt)) {
            return 0;
        }

        $elapsed = now()->getTimestamp() - (int) $sentAt;

        return max(0, $this->resendSeconds() - $elapsed);
    }

    private function sendViaFonnte(string $phone, string $code, int $ttlMinutes, string $token): void
    {
        $message = "Kode OTP verifikasi WhatsApp akun PMB UNMARIS Anda: {$code}\n\n"
            ."Kode berlaku {$ttlMinutes} menit. Jangan bagikan kode ini kepada siapa pun, termasuk panitia.";

        $url = (string) config('services.fonnte.url', 'https://api.fonnte.com/send');

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withHeaders(['Authorization' => $token])
                ->timeout(15)
                ->post($url, [
                    'target' => $this->fonnteTarget($phone),
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            report($e);

            throw new WhatsAppOtpException('Kode OTP gagal dikirim karena layanan WhatsApp tidak dapat dihubungi. Coba lagi beberapa saat lagi.');
        }

        $data = $response->json();

        if (! $response->successful() || ! is_array($data) || ! ($data['status'] ?? false)) {
            Log::warning('Fonnte OTP request failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            throw new WhatsAppOtpException('Kode OTP gagal dikirim oleh layanan WhatsApp. Coba lagi beberapa saat lagi.');
        }
    }

    private function fonnteTarget(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    private function canonicalPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    private function isPhoneClaimedByAnotherVerifiedUser(User $user): bool
    {
        $own = $this->canonicalPhone($user->nomor_hp);

        if ($own === '') {
            return false;
        }

        return User::query()
            ->whereNotNull('nomor_hp_verified_at')
            ->whereKeyNot($user->getKey())
            ->whereNotNull('nomor_hp')
            ->pluck('nomor_hp')
            ->contains(fn ($other) => $this->canonicalPhone((string) $other) === $own);
    }

    private function hashCode(User $user, string $code): string
    {
        return hash_hmac(
            'sha256',
            $code.'|'.$user->getKey().'|'.trim((string) $user->nomor_hp),
            (string) config('app.key'),
        );
    }

    private function codeKey(User $user): string
    {
        return 'whatsapp-otp:code:'.$user->getKey();
    }

    private function throttleKey(User $user): string
    {
        return 'whatsapp-otp:throttle:'.$user->getKey();
    }

    private function resendSeconds(): int
    {
        return max(1, (int) config('pmb.whatsapp_otp.resend_seconds', 60));
    }
}
