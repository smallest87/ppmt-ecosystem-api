<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserGovernanceRole;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GovernanceRoleController extends Controller
{
    use HandlesGovernanceContext;

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->isGlobalGovernor()) {
            return response()->json(['message' => 'Akses ditolak. Hanya Admin, Operator Aplikasi, atau Ketua Paguyuban.'], 403);
        }

        $assignments = UserGovernanceRole::query()
            ->where('is_active', true)
            ->with(['user:id,name', 'user.unitMemberships.unit:id,code', 'assignedBy:id,name'])
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'user_name' => $r->user->name,
                'unit_codes' => $r->user->unitMemberships->pluck('unit.code')->join(', '),
                'role_code' => $r->role_code,
                'entity_type' => $r->entity_type ?? UserGovernanceRole::entityTypeFor($r->role_code),
                'display_label' => $r->display_label,
                'scope_type' => $r->scope_type,
                'scope_value' => $r->scope_value,
                'assigned_by' => $r->assignedBy?->name ?? 'Sistem Genesis',
                'can_revoke' => $actor->canRevokeGovernanceRole($r),
            ]);

        return response()->json(['data' => $assignments]);
    }

    public function assign(Request $request): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Penetapan jabatan pengurus dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->isGlobalGovernor()) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki wewenang pengurus pusat untuk menyematkan jabatan.',
            ], 403);
        }

        $validated = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'role_code' => ['required', Rule::in(UserGovernanceRole::validRoleCodes())],
            'scope_type' => ['required', Rule::in(['global', 'zone', 'block'])],
            'scope_value' => ['nullable', 'string', 'max:30'],
        ]);

        if (! $actor->canAssignGovernanceRole($validated['role_code'])) {
            $reason = $validated['role_code'] === 'ketua_paguyuban'
                ? 'Jabatan Ketua Paguyuban hanya dapat ditetapkan oleh Admin Sistem / Operator Aplikasi berdasarkan hasil musyawarah warga.'
                : 'Mandat jabatan Anda saat ini tidak memiliki wewenang untuk menyematkan jabatan tersebut.';

            return response()->json(['message' => $reason], 403);
        }

        $targetUser = User::with('profile')->findOrFail($validated['target_user_id']);

        if (! $targetUser->profile?->is_verified || $targetUser->profile?->claimed_at === null) {
            return response()->json([
                'message' => 'Jabatan pengurus hanya dapat disematkan kepada warga PPMT terverifikasi yang akunnya sudah diaktivasi/diklaim.',
            ], 422);
        }

        $enforcedScopeType = UserGovernanceRole::requiredScopeFor($validated['role_code']);
        $scopeValue = $enforcedScopeType === 'global'
            ? null
            : strtoupper(trim((string) ($validated['scope_value'] ?? '')));

        if ($enforcedScopeType !== 'global' && $scopeValue === '') {
            return response()->json([
                'message' => 'Pilih cakupan Zona atau Blok untuk jabatan koordinator ini.',
            ], 422);
        }

        $existing = UserGovernanceRole::where([
            'user_id' => $targetUser->id,
            'role_code' => $validated['role_code'],
            'scope_type' => $enforcedScopeType,
            'scope_value' => $scopeValue,
        ])->first();
        $before = $existing?->only(['is_active', 'entity_type', 'assigned_by_user_id']);

        $assignment = UserGovernanceRole::updateOrCreate(
            [
                'user_id' => $targetUser->id,
                'role_code' => $validated['role_code'],
                'scope_type' => $enforcedScopeType,
                'scope_value' => $scopeValue,
            ],
            [
                'assigned_by_user_id' => $actor->id,
                'is_active' => true,
                'entity_type' => UserGovernanceRole::entityTypeFor($validated['role_code']),
            ]
        );

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'governance_role.assign',
            summary: "Menyematkan jabatan {$assignment->display_label} kepada {$targetUser->name}",
            subject: $assignment,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: [
                'user_id' => $targetUser->id,
                'role_code' => $assignment->role_code,
                'scope_type' => $assignment->scope_type,
                'scope_value' => $assignment->scope_value,
                'is_active' => true,
            ],
        );

        return response()->json([
            'message' => "Jabatan '{$assignment->display_label}' berhasil disematkan kepada {$targetUser->name}.",
            'data' => $assignment,
        ], 201);
    }

    public function revoke(Request $request, UserGovernanceRole $role): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Pencabutan jabatan pengurus dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->isGlobalGovernor()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if (! $actor->canRevokeGovernanceRole($role)) {
            $isLastOwnRole = (int) $role->user_id === (int) $actor->id;

            return response()->json([
                'message' => $isLastOwnRole
                    ? 'Anda tidak dapat mencabut jabatan aktif terakhir milik Anda sendiri.'
                    : "Jabatan '{$role->display_label}' berada di luar batas kewenangan pencabutan Anda.",
            ], $isLastOwnRole ? 422 : 403);
        }

        if (in_array($role->role_code, ['admin', 'operator_aplikasi'], true)) {
            $activeAdminCount = UserGovernanceRole::whereIn('role_code', ['admin', 'operator_aplikasi'])
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return response()->json([
                    'message' => 'Sistem mewajibkan minimal 1 Admin aktif. Delegasikan jabatan Admin ke warga lain terlebih dahulu sebelum mencabut jabatan ini.',
                ], 422);
            }
        }

        $before = $role->only(['user_id', 'role_code', 'scope_type', 'scope_value', 'is_active']);
        $role->update(['is_active' => false]);

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'governance_role.revoke',
            summary: "Mencabut jabatan {$role->display_label} (user #{$role->user_id})",
            subject: $role,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: ['is_active' => false],
        );

        return response()->json([
            'message' => "Jabatan '{$role->display_label}' telah dicabut.",
        ]);
    }
}