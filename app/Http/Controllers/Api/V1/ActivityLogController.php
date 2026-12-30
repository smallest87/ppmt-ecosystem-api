<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    private function canViewLogs(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        foreach (['canViewAuditLogs', 'isAdminSystem', 'isKetuaPaguyuban', 'isSekretarisPaguyuban'] as $method) {
            if (method_exists($user, $method) && $user->{$method}()) {
                return true;
            }
        }

        return (bool) ($user->can_view_audit_logs ?? $user->is_admin ?? false);
    }

    public function index(Request $request): JsonResponse
    {
        if (! $this->canViewLogs($request)) {
            return response()->json(['message' => 'Akses log aktivitas ditolak.'], 403);
        }

        $validated = $request->validate([
            'domain' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:100'],
            'kavling_code' => ['nullable', 'string', 'max:20'],
            'actor' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $query = ActivityLog::query()
            ->select([
                'id',
                'actor_user_id',
                'actor_name_snapshot',
                'actor_role_snapshot',
                'kavling_code',
                'domain',
                'action',
                'subject_type',
                'subject_id',
                'summary',
                'ip_address',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($validated['domain'])) {
            $query->where('domain', $validated['domain']);
        }

        if (! empty($validated['action'])) {
            $query->where('action', 'like', '%' . $validated['action'] . '%');
        }

        if (! empty($validated['kavling_code'])) {
            $query->where('kavling_code', 'like', '%' . strtoupper(trim($validated['kavling_code'])) . '%');
        }

        if (! empty($validated['actor'])) {
            $actor = trim($validated['actor']);
            $query->where(function ($q) use ($actor) {
                $q->where('actor_name_snapshot', 'like', '%' . $actor . '%')
                    ->orWhere('actor_role_snapshot', 'like', '%' . $actor . '%');
            });
        }

        if (! empty($validated['date_from'])) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        $logs = $query->paginate((int) ($validated['per_page'] ?? 25))->withQueryString();

        return response()->json($logs);
    }

    public function show(Request $request, ActivityLog $activityLog): JsonResponse
    {
        if (! $this->canViewLogs($request)) {
            return response()->json(['message' => 'Akses log aktivitas ditolak.'], 403);
        }

        return response()->json([
            'data' => [
                'id' => $activityLog->id,
                'actor_user_id' => $activityLog->actor_user_id,
                'actor_name_snapshot' => $activityLog->actor_name_snapshot,
                'actor_role_snapshot' => $activityLog->actor_role_snapshot,
                'kavling_code' => $activityLog->kavling_code,
                'domain' => $activityLog->domain,
                'action' => $activityLog->action,
                'subject_type' => $activityLog->subject_type,
                'subject_id' => $activityLog->subject_id,
                'summary' => $activityLog->summary,
                'before_json' => $activityLog->before_json,
                'after_json' => $activityLog->after_json,
                'ip_address' => $activityLog->ip_address,
                'created_at' => $activityLog->created_at?->toIso8601String(),
            ],
        ]);
    }
}