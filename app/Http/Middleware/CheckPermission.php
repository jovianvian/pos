<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permissionCode): Response
    {
        if (!auth()->check()) {
            abort(401);
        }

        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $platformPermissions = [
            'tenants.manage',
            'permissions.manage',
            'app-settings.manage',
            'activity-logs.read',
        ];

        // Owner tenant is the highest role inside a business. Platform-level
        // controls stay restricted to Super Admin SaaS.
        if ($user->hasRole('owner_tenant') && ! in_array($permissionCode, $platformPermissions, true)) {
            return $next($request);
        }

        $hasPermission = $user->roles()
            ->whereHas('permissions', fn ($q) => $q->where('code', $permissionCode))
            ->exists();

        if (!$hasPermission) {
            abort(403, 'Anda tidak memiliki akses ke fitur ini.');
        }

        return $next($request);
    }
}
