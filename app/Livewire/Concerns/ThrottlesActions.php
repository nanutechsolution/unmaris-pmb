<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait ThrottlesActions
{
    /**
     * Throw a validation error when a sensitive Livewire action is called too
     * often. The key is scoped to the authenticated user (or guest IP) so one
     * applicant cannot exhaust another applicant's quota.
     */
    protected function throttleAction(
        string $key,
        string $errorKey,
        int $maxAttempts = 5,
        int $decaySeconds = 300,
        ?string $message = null,
    ): void {
        $bucket = 'livewire:'.$key.'|'.(auth()->id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($bucket, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($bucket);

            throw ValidationException::withMessages([
                $errorKey => $message ?? "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($bucket, $decaySeconds);
    }
}
