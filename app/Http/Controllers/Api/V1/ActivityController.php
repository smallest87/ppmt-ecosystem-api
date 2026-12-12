<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityResource;
use App\Models\ActivityTask;
use App\Models\ActivityTeam;
use App\Models\ActivityAttendance;
use App\Models\User;
use App\Models\UserGovernanceRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    private const ACTIVITY_TYPES = ['event', 'program', 'routine', 'ad_hoc'];
    private const ACTIVITY_STATUSES = ['planned', 'active', 'completed', 'cancelled'];
    private const RESOURCE_CATEGORIES = ['consumable', 'equipment', 'facility', 'document_print', 'other'];
    private const ACQUISITION_TYPES = ['donation', 'loan', 'rental', 'purchase', 'internal_asset'];
    private const RESOURCE_STATUSES = ['planned', 'confirmed', 'received', 'in_use', 'returned', 'consumed', 'cancelled'];
    private const TASK_PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    private const TASK_STATUSES = ['todo', 'in_progress', 'done', 'cancelled'];
    private const ATTENDANCE_STATUSES = ['present', 'permission', 'sick', 'absent'];

    // --- Attendances (Daftar Hadir) ---

    public function attendances(Request $request, Activity $activity): JsonResponse
    {
        $query = $activity->attendances()
            ->with(['team:id,name', 'user:id,name,username'])
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id');

        if ($request->filled('team_id')) {
            $query->where('team_id', (int) $request->input('team_id'));
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), self::ATTENDANCE_STATUSES, true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $term = '%' . trim($request->string('search')->toString()) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('attendee_name', 'like', $term)
                ->orWhere('block_info', 'like', $term)
                ->orWhere('notes', 'like', $term);
            });
        }

        $items = $query->get();
        $all = $activity->attendances()->get();

        return response()->json([
            'data' => $items,
            'summary' => [
                'total_recorded' => $all->count(),
                'present_count' => $all->where('status', 'present')->count(),
                'permission_count' => $all->where('status', 'permission')->count(),
                'sick_count' => $all->where('status', 'sick')->count(),
                'absent_count' => $all->where('status', 'absent')->count(),
            ],
        ]);
    }

    public function storeAttendance(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $activity->id),
            ],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'attendee_name' => ['required', 'string', 'max:255'],
            'block_info' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(self::ATTENDANCE_STATUSES)],
            'checked_in_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $status = $validated['status'] ?? 'present';
        $checkedInAt = $validated['checked_in_at'] ?? ($status === 'present' ? now() : null);

        $attendance = $activity->attendances()->create([
            ...$validated,
            'attendee_name' => trim($validated['attendee_name']),
            'block_info' => isset($validated['block_info']) ? trim($validated['block_info']) : null,
            'status' => $status,
            'checked_in_at' => $checkedInAt,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Catatan kehadiran berhasil disimpan.',
            'data' => $attendance->load(['team:id,name', 'user:id,name,username']),
        ], 201);
    }

    public function updateAttendance(Request $request, ActivityAttendance $attendance): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $attendance->activity_id),
            ],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'attendee_name' => ['sometimes', 'required', 'string', 'max:255'],
            'block_info' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(self::ATTENDANCE_STATUSES)],
            'checked_in_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        if (array_key_exists('attendee_name', $validated) && is_string($validated['attendee_name'])) {
            $validated['attendee_name'] = trim($validated['attendee_name']);
        }

        if (array_key_exists('block_info', $validated) && is_string($validated['block_info'])) {
            $validated['block_info'] = trim($validated['block_info']);
        }

        $nextStatus = $validated['status'] ?? $attendance->status;
        if ($nextStatus === 'present' && is_null($attendance->checked_in_at) && empty($validated['checked_in_at'])) {
            $validated['checked_in_at'] = now();
        }

        $attendance->update($validated);

        return response()->json([
            'message' => 'Catatan kehadiran berhasil diperbarui.',
            'data' => $attendance->fresh(['team:id,name', 'user:id,name,username']),
        ]);
    }

    public function destroyAttendance(ActivityAttendance $attendance): JsonResponse
    {
        $attendance->delete();

        return response()->json([
            'message' => 'Catatan kehadiran berhasil dihapus.',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Activity::query()
            ->withCount(['resources', 'teams', 'tasks'])
            ->latest('starts_at')
            ->latest('id');

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->string('activity_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $term = '%' . trim($request->string('search')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                  ->orWhere('location', 'like', $term);
            });
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'activity_type' => ['nullable', 'string', Rule::in(self::ACTIVITY_TYPES)],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['nullable', 'string', Rule::in(self::ACTIVITY_STATUSES)],
            'meeting_minute_id' => ['nullable', 'integer'],
        ]);

        $activity = Activity::create([
            ...$validated,
            'activity_type' => $validated['activity_type'] ?? 'event',
            'status' => $validated['status'] ?? 'planned',
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Kegiatan/acara berhasil dibuat.',
            'data' => $activity->load(['resources', 'teams', 'tasks']),
        ], 201);
    }

    public function show(Activity $activity): JsonResponse
    {
        $activity->load([
            'resources' => fn ($q) => $q->with(['sourceUser:id,name,phone', 'team:id,name', 'task:id,title'])->orderBy('id'),
            'teams' => fn ($q) => $q->with('leadUser:id,name,username')->withCount(['tasks', 'resources'])->orderBy('id'),
            'tasks' => fn ($q) => $q->with(['team:id,name', 'assignedUser:id,name,username'])
                ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_at')
                ->orderBy('id'),
        ]);

        $pendingReturns = $activity->resources->filter(fn (ActivityResource $r) => $r->needs_return)->values();
        $donations = $activity->resources->where('acquisition_type', 'donation')->values();
        $openTasks = $activity->tasks->whereNotIn('status', ['done', 'cancelled'])->values();
        $overdueTasks = $activity->tasks->filter(fn (ActivityTask $t) => $t->is_overdue)->values();

        return response()->json([
            'data' => $activity,
            'summary' => [
                'total_resources' => $activity->resources->count(),
                'donations_count' => $donations->count(),
                'pending_returns_count' => $pendingReturns->count(),
                'pending_returns' => $pendingReturns,
                'total_teams' => $activity->teams->count(),
                'total_tasks' => $activity->tasks->count(),
                'open_tasks_count' => $openTasks->count(),
                'overdue_tasks_count' => $overdueTasks->count(),
            ],
        ]);
    }

    public function update(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'activity_type' => ['sometimes', 'string', Rule::in(self::ACTIVITY_TYPES)],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['sometimes', 'string', Rule::in(self::ACTIVITY_STATUSES)],
            'meeting_minute_id' => ['nullable', 'integer'],
        ]);

        $activity->update($validated);

        return response()->json([
            'message' => 'Kegiatan/acara berhasil diperbarui.',
            'data' => $activity->fresh(['resources', 'teams', 'tasks']),
        ]);
    }

    public function destroy(Activity $activity): JsonResponse
    {
        $activity->delete();

        return response()->json([
            'message' => 'Kegiatan/acara berhasil dihapus.',
        ]);
    }

    // --- Resources (Langkah 1 + relasi opsional ke Team & Task) ---

    public function storeResource(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $activity->id),
            ],
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_tasks', 'id')->where('activity_id', $activity->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'resource_category' => ['nullable', 'string', Rule::in(self::RESOURCE_CATEGORIES)],
            'acquisition_type' => ['nullable', 'string', Rule::in(self::ACQUISITION_TYPES)],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'string', Rule::in(self::RESOURCE_STATUSES)],
            'source_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'source_name' => ['nullable', 'string', 'max:255'],
            'source_contact' => ['nullable', 'string', 'max:64'],
            'due_return_at' => ['nullable', 'date'],
            'returned_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $resource = $activity->resources()->create([
            ...$validated,
            'resource_category' => $validated['resource_category'] ?? 'equipment',
            'acquisition_type' => $validated['acquisition_type'] ?? 'loan',
            'status' => $validated['status'] ?? 'planned',
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Item kebutuhan/sumber daya berhasil ditambahkan.',
            'data' => $resource->load(['sourceUser:id,name,phone', 'team:id,name', 'task:id,title']),
        ], 201);
    }

    public function updateResource(Request $request, ActivityResource $resource): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $resource->activity_id),
            ],
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_tasks', 'id')->where('activity_id', $resource->activity_id),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'resource_category' => ['sometimes', 'string', Rule::in(self::RESOURCE_CATEGORIES)],
            'acquisition_type' => ['sometimes', 'string', Rule::in(self::ACQUISITION_TYPES)],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:32'],
            'status' => ['sometimes', 'string', Rule::in(self::RESOURCE_STATUSES)],
            'source_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'source_name' => ['nullable', 'string', 'max:255'],
            'source_contact' => ['nullable', 'string', 'max:64'],
            'due_return_at' => ['nullable', 'date'],
            'returned_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        // Jika status diubah menjadi returned dan returned_at belum dikirim, isi otomatis waktu saat ini
        if (($validated['status'] ?? null) === 'returned' && empty($validated['returned_at']) && is_null($resource->returned_at)) {
            $validated['returned_at'] = now();
        }

        $resource->update($validated);

        return response()->json([
            'message' => 'Item kebutuhan/sumber daya berhasil diperbarui.',
            'data' => $resource->fresh(['sourceUser:id,name,phone', 'team:id,name', 'task:id,title']),
        ]);
    }

    public function destroyResource(ActivityResource $resource): JsonResponse
    {
        $resource->delete();

        return response()->json([
            'message' => 'Item kebutuhan/sumber daya berhasil dihapus.',
        ]);
    }

    // --- Teams (Langkah 2) ---

    public function teams(Activity $activity): JsonResponse
    {
        $teams = $activity->teams()
            ->with('leadUser:id,name,username')
            ->withCount(['tasks', 'resources'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $teams,
        ]);
    }

    public function storeTeam(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scope_notes' => ['nullable', 'string'],
            'lead_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'lead_name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['lead_user_id']) && empty($validated['lead_name'])) {
            $validated['lead_name'] = User::find($validated['lead_user_id'])?->name;
        }

        $team = $activity->teams()->create([
            ...$validated,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Tim kegiatan berhasil dibuat.',
            'data' => $team->load('leadUser:id,name,username'),
        ], 201);
    }

    public function updateTeam(Request $request, ActivityTeam $team): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'scope_notes' => ['nullable', 'string'],
            'lead_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'lead_name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['lead_user_id']) && ! array_key_exists('lead_name', $validated) && empty($team->lead_name)) {
            $validated['lead_name'] = User::find($validated['lead_user_id'])?->name;
        }

        $team->update($validated);

        return response()->json([
            'message' => 'Tim kegiatan berhasil diperbarui.',
            'data' => $team->fresh('leadUser:id,name,username'),
        ]);
    }

    public function destroyTeam(ActivityTeam $team): JsonResponse
    {
        $team->delete();

        return response()->json([
            'message' => 'Tim kegiatan berhasil dihapus.',
        ]);
    }

    // --- Tasks (Langkah 2) ---

    public function tasks(Request $request, Activity $activity): JsonResponse
    {
        $query = $activity->tasks()
            ->with(['team:id,name', 'assignedUser:id,name,username'])
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderBy('id');

        if ($request->filled('team_id')) {
            $query->where('team_id', (int) $request->input('team_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->boolean('overdue')) {
            $query->whereNotNull('due_at')
                ->where('due_at', '<', now())
                ->whereNotIn('status', ['done', 'cancelled']);
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function storeTask(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $activity->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', Rule::in(self::TASK_PRIORITIES)],
            'status' => ['nullable', 'string', Rule::in(self::TASK_STATUSES)],
            'due_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'assigned_name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['assigned_user_id']) && empty($validated['assigned_name'])) {
            $validated['assigned_name'] = User::find($validated['assigned_user_id'])?->name;
        }

        $status = $validated['status'] ?? 'todo';
        $completedAt = $validated['completed_at'] ?? ($status === 'done' ? now() : null);

        $task = $activity->tasks()->create([
            ...$validated,
            'priority' => $validated['priority'] ?? 'normal',
            'status' => $status,
            'completed_at' => $completedAt,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Tugas/task kegiatan berhasil dibuat.',
            'data' => $task->load(['team:id,name', 'assignedUser:id,name,username']),
        ], 201);
    }

    public function updateTask(Request $request, ActivityTask $task): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('activity_teams', 'id')->where('activity_id', $task->activity_id),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['sometimes', 'string', Rule::in(self::TASK_PRIORITIES)],
            'status' => ['sometimes', 'string', Rule::in(self::TASK_STATUSES)],
            'due_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'assigned_name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['assigned_user_id']) && ! array_key_exists('assigned_name', $validated) && empty($task->assigned_name)) {
            $validated['assigned_name'] = User::find($validated['assigned_user_id'])?->name;
        }

        $nextStatus = $validated['status'] ?? $task->status;

        if ($nextStatus === 'done') {
            if (empty($validated['completed_at']) && is_null($task->completed_at)) {
                $validated['completed_at'] = now();
            }
        } elseif (isset($validated['status']) && $task->status === 'done' && ! array_key_exists('completed_at', $validated)) {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        return response()->json([
            'message' => 'Tugas/task kegiatan berhasil diperbarui.',
            'data' => $task->fresh(['team:id,name', 'assignedUser:id,name,username']),
        ]);
    }

    public function destroyTask(ActivityTask $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'message' => 'Tugas/task kegiatan berhasil dihapus.',
        ]);
    }

    public function assignees(): JsonResponse
    {
        $activeRoles = UserGovernanceRole::query()
            ->where('is_active', true)
            ->with([
                'user:id,name,username',
                'user.profile:id,user_id,display_name',
            ])
            ->orderBy('id')
            ->get()
            ->filter(fn (UserGovernanceRole $r) => $r->user !== null);

        $roleGroups = $activeRoles
            ->groupBy(function (UserGovernanceRole $r) {
                $scopeSuffix = ($r->scope_type !== 'global' && $r->scope_value)
                    ? ':' . $r->scope_type . ':' . strtoupper((string) $r->scope_value)
                    : '';

                return $r->role_code . $scopeSuffix;
            })
            ->map(function ($group) {
                /** @var UserGovernanceRole $first */
                $first = $group->first();

                $members = $group->map(function (UserGovernanceRole $r) {
                    $u = $r->user;
                    $displayName = $u->profile?->display_name ?: $u->name;

                    return [
                        'user_id' => $u->id,
                        'name' => $displayName,
                        'username' => $u->username,
                    ];
                })->values();

                $memberNames = $members->pluck('name')->unique()->values()->all();
                $groupKey = ($first->scope_type !== 'global' && $first->scope_value)
                    ? $first->role_code . ':' . $first->scope_type . ':' . strtoupper((string) $first->scope_value)
                    : $first->role_code;

                return [
                    'group_key' => $groupKey,
                    'role_code' => $first->role_code,
                    'role_label' => $first->display_label,
                    'entity_type' => $first->entity_type ?? UserGovernanceRole::entityTypeFor($first->role_code),
                    'scope_type' => $first->scope_type,
                    'scope_value' => $first->scope_value,
                    'members_count' => $members->count(),
                    'member_names' => $memberNames,
                    'members' => $members,
                    'option_label' => $first->display_label
                        . ' (' . $members->count() . ' anggota'
                        . (! empty($memberNames) ? ': ' . implode(', ', $memberNames) : '')
                        . ')',
                ];
            })
            ->values();

        return response()->json([
            'data' => [
                'role_groups' => $roleGroups,
            ],
        ]);
    }
}