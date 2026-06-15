<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $this->activityLogger->log('request.'.$request->method(), [
                'status' => $response->getStatusCode(),
                'input' => $this->safeInput($request),
            ], $request);
        }

        return $response;
    }

    private function safeInput(Request $request): array
    {
        return collect($request->except([
            '_token',
            '_method',
            'password',
            'password_confirmation',
            'verification_auth_photo',
            'close_verification_auth_photo',
        ]))->take(30)->all();
    }
}
