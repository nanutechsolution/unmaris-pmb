<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppNotificationService
{
    /**
     * Send a PMB information message to a verified applicant's WhatsApp
     * number through Fonnte. Failures are logged and never interrupt the
     * surrounding application workflow.
     */
    public function sendToUser(User $user, string $title, string $message, ?string $url = null): bool
    {
        if (! $this->shouldSend($user)) {
            return false;
        }

        $cooldownKey = $this->cooldownKey($user, $title, $message, $url);
        if (Cache::has($cooldownKey)) {
            return false;
        }

        $token = trim((string) config('services.fonnte.token'));
        $urlEndpoint = (string) config('services.fonnte.url', 'https://api.fonnte.com/send');
        $timeout = max(1, (int) config('pmb.whatsapp_notifications.timeout_seconds', 10));

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withHeaders(['Authorization' => $token])
                ->connectTimeout(min(5, $timeout))
                ->timeout($timeout)
                ->post($urlEndpoint, [
                    'target' => $this->fonnteTarget((string) $user->nomor_hp),
                    'message' => $this->composeMessage($title, $message, $url),
                ]);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        $data = $response->json();

        if (! $response->successful() || ! is_array($data) || ! ($data['status'] ?? false)) {
            Log::warning('Fonnte notification request failed', [
                'user_id' => $user->getKey(),
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            return false;
        }

        $cooldown = max(0, (int) config('pmb.whatsapp_notifications.cooldown_seconds', 30));
        if ($cooldown > 0) {
            Cache::put($cooldownKey, now()->getTimestamp(), $cooldown);
        }

        return true;
    }

    private function shouldSend(User $user): bool
    {
        if (! config('pmb.whatsapp_notifications.enabled', true)) {
            return false;
        }

        if (trim((string) config('services.fonnte.token')) === '') {
            return false;
        }

        return $user->hasVerifiedPhone() && trim((string) $user->nomor_hp) !== '';
    }

    private function composeMessage(string $title, string $message, ?string $url): string
    {
        $text = "*PMB UNMARIS*\n*{$title}*\n\n{$message}";

        if ($url !== null && trim($url) !== '') {
            $text .= "\n\nBuka: {$url}";
        }

        return $text;
    }

    private function cooldownKey(User $user, string $title, string $message, ?string $url): string
    {
        return 'whatsapp-notification:cooldown:'.$user->getKey().':'.hash('sha256', $title.'|'.$message.'|'.(string) $url);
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
}
