<?php

namespace App\Services;

use App\Models\AppErrorLog;
use App\Models\DbErrorLog;
use App\Models\ObGalleryItem;
use App\Models\ObProduct;
use App\Models\ObReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorLogService
{
    /**
     * Sensitive input keys that must never be persisted into log payloads.
     *
     * @var array<int, string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        '_token',
        'token',
        'secret',
        'api_key',
        'authorization',
    ];

    /**
     * Capture an application exception and persist it to both structured file log (.log) and database.
     */
    public function captureException(
        Throwable $exception,
        ?Request $request = null,
        ?int $statusCode = null,
        string $level = 'error',
        array $extraContext = [],
    ): void {
        $req = $request ?? (app()->bound('request') ? request() : null);

        if ($req instanceof Request && $req->attributes->get('_ob_exception_logged') === spl_object_id($exception)) {
            return;
        }

        $resolvedStatus = $statusCode
            ?? ($exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);

        $payload = [
            'level' => strtolower($level),
            'http_method' => $req?->getMethod(),
            'endpoint' => $this->truncate($req?->fullUrl() ?? 'cli://artisan', 500),
            'status_code' => $resolvedStatus,
            'exception_class' => $exception::class,
            'message' => $exception->getMessage() !== '' ? $exception->getMessage() : class_basename($exception),
            'file_path' => $this->relativePath($exception->getFile()),
            'line_number' => $exception->getLine(),
            'stack_trace' => $this->truncate($exception->getTraceAsString(), 8000),
            'ip_address' => $req?->ip(),
            'user_agent' => $this->truncate((string) ($req?->userAgent() ?? ''), 500),
            'user_id' => $this->resolveUserId(),
            'context' => array_merge($this->sanitizeRequestInput($req), $extraContext),
            'logged_at' => now(),
        ];

        $this->writeToStructuredLogFile($payload);
        $this->writeToDatabase($payload);

        if ($req instanceof Request) {
            $req->attributes->set('_ob_exception_logged', spl_object_id($exception));
        }
    }

    /**
     * Record a non-exception operational/security event (e.g. HTTP 5xx, rate-limit 429, or manual test event).
     */
    public function recordEvent(
        string $message,
        string $level = 'warning',
        ?Request $request = null,
        int $statusCode = 400,
        array $context = [],
    ): void {
        $req = $request ?? (app()->bound('request') ? request() : null);

        $payload = [
            'level' => strtolower($level),
            'http_method' => $req?->getMethod(),
            'endpoint' => $this->truncate($req?->fullUrl() ?? 'system://event', 500),
            'status_code' => $statusCode,
            'exception_class' => $context['event_type'] ?? 'ApplicationEvent',
            'message' => $message,
            'file_path' => null,
            'line_number' => null,
            'stack_trace' => null,
            'ip_address' => $req?->ip(),
            'user_agent' => $this->truncate((string) ($req?->userAgent() ?? ''), 500),
            'user_id' => $this->resolveUserId(),
            'context' => array_merge($this->sanitizeRequestInput($req), $context),
            'logged_at' => now(),
        ];

        $this->writeToStructuredLogFile($payload);
        $this->writeToDatabase($payload);
    }

    /**
     * Build aggregated operational & error monitoring telemetry for the Admin Reporting Service.
     *
     * @return array<string, mixed>
     */
    public function getReportingSummary(int $limit = 30): array
    {
        $products = collect();
        $galleryTotal = 0;
        $galleryVisible = 0;
        $reviewsTotal = 0;
        $reviewsApproved = 0;
        $reviewsPending = 0;
        $avgRating = 0.0;

        try {
            $products = ObProduct::orderBy('sort_order')->orderBy('id')->get();
            $galleryTotal = ObGalleryItem::count();
            $galleryVisible = ObGalleryItem::visible()->count();
            $reviewsTotal = ObReview::count();
            $reviewsApproved = ObReview::approved()->count();
            $reviewsPending = ObReview::where('status', ObReview::STATUS_PENDING)->count();
            $avgRating = $reviewsApproved > 0
                ? round((float) ObReview::approved()->avg('rating'), 2)
                : 0.0;
        } catch (Throwable) {
            // Keep reporting endpoint resilient even if a catalog table is unavailable.
        }

        $appLogs = collect();
        $appErrorTotal = 0;
        $appErrorLast24h = 0;

        try {
            if (Schema::hasTable('ob_app_error_logs')) {
                $appErrorTotal = AppErrorLog::count();
                $appErrorLast24h = AppErrorLog::where('logged_at', '>=', now()->subDay())->count();
                $appLogs = AppErrorLog::orderByDesc('logged_at')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get();
            }
        } catch (Throwable) {
            // Fall back to file logs below if database table is not yet migrated.
        }

        $dbLogs = collect();
        $dbErrorTotal = 0;

        try {
            if (Schema::hasTable('db_error_logs')) {
                $dbErrorTotal = DbErrorLog::count();
                $dbLogs = DbErrorLog::orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get();
            }
        } catch (Throwable) {
            // Gracefully handle if db_error_logs is not yet created.
        }

        $fileEntries = $this->readRecentFileLogs(15);

        return [
            'generated_at' => now()->toIso8601String(),
            'environment' => config('app.env'),
            'catalog_report' => [
                'total_products' => $products->count(),
                'ready_count' => $products->where('stock_status', ObProduct::STOCK_READY)->count(),
                'low_stock_count' => $products->where('stock_status', ObProduct::STOCK_MENIPIS)->count(),
                'sold_out_count' => $products->where('stock_status', ObProduct::STOCK_HABIS)->count(),
                'attention_products' => $products
                    ->whereIn('stock_status', [ObProduct::STOCK_MENIPIS, ObProduct::STOCK_HABIS])
                    ->map(fn (ObProduct $p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'category' => $p->category,
                        'brand' => $p->brand,
                        'stock_status' => $p->stock_status,
                        'stock_label' => $p->stock_label,
                    ])->values()->all(),
            ],
            'engagement_report' => [
                'gallery_total' => $galleryTotal,
                'gallery_visible' => $galleryVisible,
                'reviews_total' => $reviewsTotal,
                'reviews_approved' => $reviewsApproved,
                'reviews_pending' => $reviewsPending,
                'average_rating' => $avgRating,
            ],
            'error_telemetry' => [
                'app_errors_total' => $appErrorTotal,
                'app_errors_last_24h' => $appErrorLast24h,
                'db_trigger_logs_total' => $dbErrorTotal,
                'log_file_path' => $this->relativePath($this->logFilePath()),
                'log_file_entries_loaded' => count($fileEntries),
            ],
            'app_logs' => $appLogs,
            'db_logs' => $dbLogs,
            'file_logs' => $fileEntries,
        ];
    }

    public function logFilePath(): string
    {
        return storage_path('logs/app_errors.log');
    }

    /**
     * Clear stored application error logs from both database and app_errors.log file.
     */
    public function clearApplicationLogs(): void
    {
        try {
            if (Schema::hasTable('ob_app_error_logs')) {
                AppErrorLog::query()->delete();
            }
        } catch (Throwable) {
            // Ignore database delete errors.
        }

        $path = $this->logFilePath();
        if (is_file($path)) {
            @file_put_contents($path, '');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function writeToStructuredLogFile(array $payload): void
    {
        try {
            $path = $this->logFilePath();
            $dir = dirname($path);
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            $record = $payload;
            $record['logged_at'] = now()->toIso8601String();

            $jsonLine = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($jsonLine !== false) {
                @file_put_contents($path, $jsonLine.PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        } catch (Throwable) {
            // Never interrupt request execution if filesystem is read-only.
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function writeToDatabase(array $payload): void
    {
        try {
            if (! Schema::hasTable('ob_app_error_logs')) {
                return;
            }

            AppErrorLog::create($payload);
        } catch (Throwable) {
            // Fail-safe: never throw secondary exceptions inside error logging.
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readRecentFileLogs(int $limit = 15): array
    {
        $path = $this->logFilePath();
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || $lines === []) {
            return [];
        }

        $slice = array_reverse(array_slice($lines, -$limit));
        $entries = [];

        foreach ($slice as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizeRequestInput(?Request $request): array
    {
        if (! $request instanceof Request) {
            return [];
        }

        $input = $request->except(self::REDACTED_KEYS);
        $sanitized = [];

        foreach ($input as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_scalar($value) || $value === null) {
                $sanitized[$key] = is_string($value) ? $this->truncate($value, 300) : $value;
            }
        }

        return [
            'route' => $request->route()?->getName(),
            'query_keys' => array_keys($request->query()),
            'input' => $sanitized,
        ];
    }

    private function resolveUserId(): ?int
    {
        try {
            $id = Auth::id();

            return $id !== null ? (int) $id : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function relativePath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $base = rtrim(str_replace('\\', '/', base_path()), '/').'/';
        $normalized = str_replace('\\', '/', $path);

        return str_starts_with($normalized, $base)
            ? substr($normalized, strlen($base))
            : $normalized;
    }

    private function truncate(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_strlen($value) > $maxLength
            ? mb_substr($value, 0, $maxLength).'...'
            : $value;
    }
}
