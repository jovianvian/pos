<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAnyPermission
{
    public function handle(Request $request, Closure $next, string ...$permissionCodes): Response
    {
        if (! auth()->check()) {
            abort(401);
        }

        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if ($user->hasRole('owner_tenant')) {
            return $next($request);
        }

        foreach ($permissionCodes as $permissionCode) {
            if ($user->hasPermission($permissionCode)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki akses ke fitur ini.');
    }
}
