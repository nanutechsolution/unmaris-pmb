<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(
        string $action,
        ?string $description = null,
        ?Application $application = null,
        array $metadata = [],
        ?User $actor = null,
    ): void {
        ActivityLog::create([
            'user_id' => $actor?->id ?? Auth::id(),
            'application_id' => $application?->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
