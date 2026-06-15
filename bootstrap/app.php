<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\CheckTenantActive;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckAnyPermission;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\LogActivity;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            PreventBackHistory::class,
            LogActivity::class,
        ]);

        $middleware->alias([
            'tenant.context' => EnsureTenantContext::class,
            'tenant.active' => CheckTenantActive::class,
            'tenant.subscription' => CheckSubscription::class,
            'permission' => CheckPermission::class,
            'permission.any' => CheckAnyPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
