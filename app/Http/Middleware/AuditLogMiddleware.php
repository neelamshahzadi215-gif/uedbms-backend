<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    public function handle(Request $request, Closure $next, string $action = 'api_access'): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            AuditLog::create([
                'user_id'       => $request->user()?->id,
                'action'        => $action,
                'ip_address'    => $request->ip(),
                'user_agent'    => substr((string) $request->userAgent(), 0, 500),
                'metadata_json' => [
                    'method' => $request->method(),
                    'path'   => $request->path(),
                    'status' => $response->getStatusCode(),
                ],
                'created_at'    => now(),
            ]);
        }

        return $response;
    }
}
