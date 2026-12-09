<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ErrorLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SystemLogController extends Controller
{
    public function __construct(
        private readonly ErrorLogService $errorLogService,
    ) {}

    /**
     * Display the Admin Error Log & Operational Reporting Dashboard.
     */
    public function index(): View
    {
        $report = $this->errorLogService->getReportingSummary(30);

        return view('admin.logs.index', compact('report'));
    }

    /**
     * JSON endpoint for the Reporting Service (telemetry, catalog stock alerts, app & DB error logs).
     */
    public function reportJson(): JsonResponse
    {
        $report = $this->errorLogService->getReportingSummary(25);

        return response()->json([
            'ok' => true,
            'service' => 'OmahBautSemarang Reporting & Error Log Service',
            'generated_at' => $report['generated_at'],
            'environment' => $report['environment'],
            'catalog_report' => $report['catalog_report'],
            'engagement_report' => $report['engagement_report'],
            'error_telemetry' => $report['error_telemetry'],
            'recent_app_errors' => collect($report['app_logs'])->map(fn ($log) => [
                'id' => $log->id,
                'level' => $log->level,
                'http_method' => $log->http_method,
                'endpoint' => $log->endpoint,
                'status_code' => $log->status_code,
                'exception_class' => $log->exception_class,
                'message' => $log->message,
                'file_path' => $log->file_path,
                'line_number' => $log->line_number,
                'logged_at' => optional($log->logged_at)->toIso8601String(),
            ])->values(),
            'recent_db_trigger_logs' => collect($report['db_logs'])->map(fn ($log) => [
                'id' => $log->id,
                'trigger_name' => $log->trigger_name,
                'table_name' => $log->table_name,
                'operation' => $log->operation,
                'record_id' => $log->record_id,
                'error_code' => $log->error_code,
                'severity' => $log->severity,
                'error_message' => $log->error_message,
                'created_at' => optional($log->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Trigger a safe simulated RuntimeException to verify Application-Level Error Logging.
     */
    public function simulate(Request $request): RedirectResponse
    {
        try {
            throw new RuntimeException('Simulasi pengujian ErrorLogService: percobaan akses stok katalog gagal diverifikasi (Uji Diagnostik Admin).');
        } catch (RuntimeException $simulated) {
            $this->errorLogService->captureException(
                exception: $simulated,
                request: $request,
                statusCode: 500,
                level: 'error',
                extraContext: ['simulation' => true, 'triggered_by' => 'admin_panel'],
            );
        }

        return redirect()
            ->route('admin.logs.index')
            ->with('status', 'Simulasi error berhasil dicatat ke file storage/logs/app_errors.log dan tabel ob_app_error_logs.');
    }

    /**
     * Clear stored application error logs.
     */
    public function clear(): RedirectResponse
    {
        $this->errorLogService->clearApplicationLogs();

        return redirect()
            ->route('admin.logs.index')
            ->with('status', 'Riwayat Application Error Log berhasil dibersihkan.');
    }
}
