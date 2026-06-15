<?php

namespace App\Http\Middleware;

use App\Services\TenantContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTenantActive
{
    public function __construct(private readonly TenantContextService $tenantContextService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || auth()->user()->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $this->tenantContextService->getTenant();
        if (!$tenant || !$tenant->is_active) {
            abort(403, 'Tenant is inactive.');
        }

        return $next($request);
    }
}

