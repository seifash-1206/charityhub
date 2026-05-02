<?php

namespace App;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogTransactionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $response = $next($request);
        $duration = microtime(true) - $startTime;

        if (auth()->check() && $request->isMethod('post', 'put', 'delete')) {
            try {
                \App\Models\AuditLog::log(
                    action: strtoupper($request->getMethod()),
                    model: class_basename($request->route()?->getController()),
                    modelId: $request->route('id'),
                    description: "{$request->getMethod()} {$request->path()}"
                );
            } catch (\Exception $e) {
                // Silent fail - don't break request
            }
        }

        return $response;
    }
}
