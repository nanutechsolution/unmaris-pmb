<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\User;

final class Audit
{
    /**
     * Write a single audit entry. Keeping this in one place ensures every
     * sensitive action records the actor, target, IP address and request
     * metadata in the same shape.
     *
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function log(
        string $action,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
        ?Application $application = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?array $before = null,
        ?array $after = null,
    ): ActivityLog {
        $actor ??= auth()->user();

        return ActivityLog::create([
            'user_id' => $actor?->id,
            'application_id' => $application?->id,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'before' => $before,
            'after' => $after,
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
