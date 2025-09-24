<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of audit logs.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $query = AuditLog::with('user')
            ->orderBy('created_at', 'desc');

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by action
        if ($request->has('action')) {
            $query->where('action', $request->action);
        }

        // Filter by target type
        if ($request->has('target_type')) {
            $query->where('target_type', $request->target_type);
        }

        // Filter by target ID
        if ($request->has('target_id')) {
            $query->where('target_id', $request->target_id);
        }

        // Filter by date range
        if ($request->has('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Filter by IP address
        if ($request->has('ip_address')) {
            $query->where('ip_address', 'like', '%' . $request->ip_address . '%');
        }

        $logs = $query->paginate(50);

        return response()->json($logs);
    }

    /**
     * Display the specified audit log.
     */
    public function show(AuditLog $auditLog): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        return response()->json($auditLog->load('user', 'target'));
    }

    /**
     * Get audit log statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $query = AuditLog::query();

        // Filter by date range if provided
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
        }

        $stats = [
            'total_logs' => $query->count(),
            'by_action' => $query->groupBy('action')
                ->selectRaw('action, count(*) as count')
                ->pluck('count', 'action'),
            'by_target_type' => $query->groupBy('target_type')
                ->selectRaw('target_type, count(*) as count')
                ->pluck('count', 'target_type'),
            'by_user' => $query->with('user')
                ->groupBy('user_id')
                ->selectRaw('user_id, count(*) as count')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->user->name ?? 'Unknown' => $item->count];
                }),
            'by_date' => $query->selectRaw('DATE(created_at) as date, count(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date'),
            'unique_ips' => $query->distinct('ip_address')->count('ip_address'),
        ];

        return response()->json($stats);
    }

    /**
     * Get audit logs for a specific document.
     */
    public function forDocument(Request $request, int $documentId): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $logs = AuditLog::with('user')
            ->where('target_type', 'document')
            ->where('target_id', $documentId)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($logs);
    }

    /**
     * Get audit logs for a specific user.
     */
    public function forUser(Request $request, int $userId): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $logs = AuditLog::with('user')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($logs);
    }

    /**
     * Export audit logs to CSV.
     */
    public function export(Request $request): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $query = AuditLog::with('user');

        // Apply filters
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('action')) {
            $query->where('action', $request->action);
        }

        if ($request->has('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $logs = $query->orderBy('created_at', 'desc')->get();

        $csvData = [];
        $csvData[] = [
            'ID',
            'User',
            'Action',
            'Target Type',
            'Target ID',
            'IP Address',
            'User Agent',
            'Created At',
            'Metadata'
        ];

        foreach ($logs as $log) {
            $csvData[] = [
                $log->id,
                $log->user->name ?? 'Unknown',
                $log->action,
                $log->target_type,
                $log->target_id,
                $log->ip_address,
                $log->user_agent,
                $log->created_at->format('Y-m-d H:i:s'),
                json_encode($log->metadata)
            ];
        }

        $filename = 'audit_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('app/exports/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        $file = fopen($filepath, 'w');
        foreach ($csvData as $row) {
            fputcsv($file, $row);
        }
        fclose($file);

        return response()->json([
            'message' => 'Audit logs exported successfully',
            'filename' => $filename,
            'download_url' => url('/api/audit-logs/export/' . $filename)
        ]);
    }

    /**
     * Download exported audit logs.
     */
    public function downloadExport(string $filename): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        Gate::authorize('view-audit-logs');

        $filepath = storage_path('app/exports/' . $filename);

        if (!file_exists($filepath)) {
            abort(404, 'Export file not found');
        }

        return response()->download($filepath, $filename);
    }

    /**
     * Get recent activity for dashboard.
     */
    public function recentActivity(): JsonResponse
    {
        Gate::authorize('view-audit-logs');

        $activities = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'user' => $log->user->name ?? 'Unknown',
                    'action' => $log->getActionDescription(),
                    'target' => $log->getTargetDescription(),
                    'created_at' => $log->created_at->diffForHumans(),
                    'ip_address' => $log->ip_address,
                ];
            });

        return response()->json($activities);
    }
}
