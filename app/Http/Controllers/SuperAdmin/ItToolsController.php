<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SystemTelemetryLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ItToolsController extends Controller
{
    private const SESSION_KEY = 'it_tools_unlocked_until';
    private const SESSION_TTL_SECONDS = 900; // 15 menit batas sesi otomatis keluar

    public function status(Request $request): JsonResponse
    {
        $remaining = $this->remainingSeconds($request);

        return response()->json([
            'unlocked' => $remaining > 0,
            'expires_in_seconds' => $remaining,
        ]);
    }

    public function unlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $expected = (string) env('IT_TOOLS_ACCESS_CODE', '030204');

        if (! hash_equals($expected, trim($validated['code']))) {
            $this->recordSecurityEvent($request, 'warning', 'Percobaan akses IT Tools gagal (kode akses salah).');

            return response()->json([
                'locked' => true,
                'message' => 'Kode akses IT Tools tidak valid.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $expiresAt = now()->addSeconds(self::SESSION_TTL_SECONDS)->timestamp;
        $request->session()->put(self::SESSION_KEY, $expiresAt);

        $this->recordSecurityEvent($request, 'info', 'IT Tools dibuka oleh Super Admin (sesi 15 menit).');

        return response()->json([
            'unlocked' => true,
            'expires_in_seconds' => self::SESSION_TTL_SECONDS,
            'message' => 'IT Tools berhasil dibuka. Sesi akan terkunci otomatis dalam 15 menit.',
        ]);
    }

    public function lock(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $this->recordSecurityEvent($request, 'info', 'IT Tools dikunci secara manual.');

        return response()->json([
            'unlocked' => false,
            'expires_in_seconds' => 0,
            'message' => 'IT Tools telah dikunci kembali.',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $remaining = $this->remainingSeconds($request);
        if ($remaining <= 0) {
            $request->session()->forget(self::SESSION_KEY);

            return response()->json([
                'locked' => true,
                'message' => 'Sesi IT Tools terkunci atau telah berakhir. Silakan masukkan kode akses.',
            ], Response::HTTP_LOCKED);
        }

        $dbStart = microtime(true);
        $dbStatus = 'OK';
        try {
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $dbStatus = 'ERROR: ' . $e->getMessage();
        }
        $dbLatencyMs = (int) round((microtime(true) - $dbStart) * 1000);

        $diskFreeGb = @disk_free_space(base_path()) ? round((float) disk_free_space(base_path()) / 1073741824, 2) : null;
        $diskTotalGb = @disk_total_space(base_path()) ? round((float) disk_total_space(base_path()) / 1073741824, 2) : null;

        $securityLogs = SystemTelemetryLog::query()
            ->with('user:id,name,email')
            ->where('type', 'security')
            ->latest('id')
            ->limit(60)
            ->get();

        $errorLogs = SystemTelemetryLog::query()
            ->with('user:id,name,email')
            ->where('type', 'error')
            ->latest('id')
            ->limit(60)
            ->get();

        $performanceLogs = SystemTelemetryLog::query()
            ->with('user:id,name,email')
            ->latest('id')
            ->limit(80)
            ->get();

        return response()->json([
            'unlocked' => true,
            'expires_in_seconds' => $remaining,
            'system' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'app_env' => config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'app_url' => config('app.url'),
                'db_connection' => config('database.default'),
                'db_status' => $dbStatus,
                'db_latency_ms' => $dbLatencyMs,
                'session_driver' => config('session.driver'),
                'cache_driver' => config('cache.default'),
                'queue_driver' => config('queue.default'),
                'memory_limit' => ini_get('memory_limit'),
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'disk_free_gb' => $diskFreeGb,
                'disk_total_gb' => $diskTotalGb,
            ],
            'metrics' => [
                'total_recorded' => SystemTelemetryLog::count(),
                'avg_duration_ms' => (int) round((float) (SystemTelemetryLog::avg('duration_ms') ?? 0)),
                'max_duration_ms' => (int) (SystemTelemetryLog::max('duration_ms') ?? 0),
                'security_count' => SystemTelemetryLog::where('type', 'security')->count(),
                'error_count' => SystemTelemetryLog::where('type', 'error')->count(),
            ],
            'security_logs' => $securityLogs,
            'error_logs' => $errorLogs,
            'performance_logs' => $performanceLogs,
            'laravel_log_tail' => $this->readLaravelLogTail(60),
        ]);
    }

    public function clearLogs(Request $request): JsonResponse
    {
        if ($this->remainingSeconds($request) <= 0) {
            return response()->json([
                'locked' => true,
                'message' => 'Sesi IT Tools telah berakhir.',
            ], Response::HTTP_LOCKED);
        }

        $target = (string) $request->input('target', 'telemetry');

        if ($target === 'laravel') {
            $logPath = storage_path('logs/laravel.log');
            if (file_exists($logPath)) {
                file_put_contents($logPath, '');
            }

            return response()->json(['message' => 'Berkas storage/logs/laravel.log berhasil dibersihkan.']);
        }

        SystemTelemetryLog::query()->truncate();
        $this->recordSecurityEvent($request, 'info', 'Log telemetri sistem dibersihkan oleh IT Tools.');

        return response()->json(['message' => 'Log telemetri sistem berhasil dibersihkan.']);
    }

    private function remainingSeconds(Request $request): int
    {
        $until = (int) $request->session()->get(self::SESSION_KEY, 0);
        if ($until <= 0) {
            return 0;
        }

        return max(0, $until - now()->timestamp);
    }

    private function recordSecurityEvent(Request $request, string $level, string $message): void
    {
        SystemTelemetryLog::create([
            'type' => 'security',
            'level' => $level,
            'method' => $request->method(),
            'path' => '/' . ltrim($request->path(), '/'),
            'status_code' => $level === 'warning' ? 422 : 200,
            'duration_ms' => 0,
            'memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'user_id' => $request->user()?->id,
            'message' => $message,
            'created_at' => now(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function readLaravelLogTail(int $linesCount): array
    {
        $path = storage_path('logs/laravel.log');
        if (! file_exists($path) || ! is_readable($path)) {
            return [];
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_slice($lines, -$linesCount));
    }
}
