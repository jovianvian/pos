<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Throwable;

class ActivityLogger
{
    public function log(string $event, array $properties = [], ?Request $request = null): void
    {
        $request ??= request();
        $user = $request->user();

        try {
            ActivityLog::query()->create([
                'user_id' => $user?->id,
                'tenant_id' => $user?->tenant_id,
                'event' => $event,
                'method' => $request->method(),
                'route_name' => $request->route()?->getName(),
                'path' => $request->path(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'subject_type' => $properties['subject_type'] ?? null,
                'subject_id' => $properties['subject_id'] ?? null,
                'properties' => Arr::except($properties, ['subject_type', 'subject_id']),
            ]);
        } catch (Throwable) {
            // Activity logging must never break the main user flow.
        }
    }
}
