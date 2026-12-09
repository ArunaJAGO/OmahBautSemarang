<?php

namespace App\Http\Middleware;

use App\Services\ErrorLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ErrorLoggingMiddleware
{
    public function __construct(
        private readonly ErrorLogService $errorLogService,
    ) {}

    /**
     * Monitor HTTP request execution and log uncaught exceptions, 5xx errors, or rate-limit events.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $durationMs = round((microtime(true) - $startedAt) * 1000, 2);
            $this->errorLogService->captureException(
                exception: $exception,
                request: $request,
                extraContext: ['duration_ms' => $durationMs],
            );

            throw $exception;
        }

        $statusCode = $response->getStatusCode();
        $alreadyLogged = $request->attributes->has('_ob_exception_logged');

        if (! $alreadyLogged && $statusCode >= 500) {
            $durationMs = round((microtime(true) - $startedAt) * 1000, 2);
            $this->errorLogService->recordEvent(
                message: "HTTP {$statusCode} Server Error pada {$request->getMethod()} {$request->path()}",
                level: 'error',
                request: $request,
                statusCode: $statusCode,
                context: [
                    'event_type' => 'HttpServerError',
                    'duration_ms' => $durationMs,
                ],
            );
        } elseif (! $alreadyLogged && $statusCode === 429) {
            $this->errorLogService->recordEvent(
                message: "Rate limit (HTTP 429) terpicu pada {$request->getMethod()} {$request->path()}",
                level: 'warning',
                request: $request,
                statusCode: 429,
                context: ['event_type' => 'ThrottleExceeded'],
            );
        }

        return $response;
    }
}
