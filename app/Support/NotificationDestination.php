<?php

namespace App\Support;

/**
 * Resolves the destination stored in a database notification payload to a
 * safe internal portal route. The payload URL is never trusted as-is: only
 * exact matches against the applicant portal's own paths are followed
 * (on the application's own host), everything else falls back to the
 * applicant dashboard.
 */
class NotificationDestination
{
    /** @var array<string, string> path => route name */
    private const ALLOWED = [
        '/portal/dashboard' => 'camaba.dashboard',
        '/portal/mulai' => 'camaba.mulai',
        '/portal/formulir' => 'camaba.formulir',
        '/portal/dokumen' => 'camaba.dokumen',
        '/portal/pembayaran' => 'camaba.pembayaran',
        '/portal/jadwal-ujian' => 'camaba.exam-schedule',
        '/portal/hasil' => 'camaba.hasil',
    ];

    public static function resolve(?string $url): string
    {
        $fallback = route('camaba.dashboard');

        if (! $url || trim($url) === '') {
            return $fallback;
        }

        $parts = parse_url($url);

        if ($parts === false || empty($parts['path'])) {
            return $fallback;
        }

        if (! empty($parts['host'])) {
            $expectedHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $host = $parts['host'];

            if ($expectedHost && strcasecmp($host, $expectedHost) !== 0) {
                return $fallback;
            }
        }

        $path = '/'.trim((string) $parts['path'], '/');
        $routeName = self::ALLOWED[$path] ?? null;

        return $routeName ? route($routeName) : $fallback;
    }
}
