<?php

namespace App\Http\Middleware;

use App\Services\TenantContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function __construct(private readonly TenantContextService $tenantContextService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();
        if (!$user->isSuperAdmin() && empty($user->tenant_id)) {
            abort(403, 'Tenant context is required.');
        }

        $this->tenantContextService->setTenantId($user->tenant_id);

        return $next($request);
    }
}

