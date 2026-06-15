<?php

namespace App\Http\Middleware;

use App\Models\TenantSubscription;
use App\Services\TenantContextService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function __construct(private readonly TenantContextService $tenantContextService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || auth()->user()->isSuperAdmin()) {
            return $next($request);
        }

        $tenantId = $this->tenantContextService->getTenantId();
        $subscription = TenantSubscription::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (!$subscription) {
            abort(403, 'No active subscription.');
        }

        if ($subscription->expires_at && Carbon::parse($subscription->expires_at)->isPast()) {
            abort(403, 'Subscription expired.');
        }

        return $next($request);
    }
}

