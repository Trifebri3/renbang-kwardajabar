<?php

namespace App\Http\Middleware;

use App\Models\SystemTelemetryLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordSystemTelemetry
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $path = '/' . ltrim($request->path(), '/');

        // Skip recording IT Tools polling itself to avoid noisy self-logs
        if (str_starts_with($path, '/api/super-admin/it-tools')) {
            return $response;
        }

        // Record API calls, auth endpoints, and any error/security status codes
        $status = $response->getStatusCode();
        $isTrackedPath = str_starts_with($path, '/api/') || in_array($path, ['/login', '/logout', '/register'], true);
        if (! $isTrackedPath && $status < 400) {
            return $response;
        }

        $durationMs = (int) round((microtime(true) - $start) * 1000);
        $memoryMb = round(memory_get_peak_usage(true) / 1048576, 2);

        $type = 'request';
        $level = 'info';

        if ($status >= 500) {
            $type = 'error';
            $level = 'critical';
        } elseif (in_array($status, [401, 403, 419, 429], true)) {
            $type = 'security';
            $level = 'warning';
        } elseif ($status >= 400) {
            $type = 'error';
            $level = 'warning';
        } elseif ($durationMs >= 1000) {
            $level = 'warning';
        }

        try {
            SystemTelemetryLog::create([
                'type' => $type,
                'level' => $level,
                'method' => $request->method(),
                'path' => mb_substr($path, 0, 255),
                'status_code' => $status,
                'duration_ms' => $durationMs,
                'memory_mb' => $memoryMb,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'user_id' => $request->user()?->id,
                'message' => "{$request->method()} {$path} → HTTP {$status} ({$durationMs}ms)",
                'context' => [
                    'query' => $request->query(),
                ],
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never break application requests if telemetry table isn't migrated yet
        }

        return $response;
    }
}
