<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\GovernanceRoleDefinition;
use App\Models\UserGovernanceRole;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GovernanceRoleDefinitionController extends Controller
{
    use HandlesGovernanceContext;

    public function accessMatrix(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->isSystemAdmin()) {
            return response()->json([
                'message' => 'Akses ditolak. Halaman Role Management & Audit Hak Akses hanya untuk Admin Sistem & Operator Aplikasi.',
            ], 403);
        }

        $activeAssignments = UserGovernanceRole::query()
            ->where('is_active', true)
            ->with(['user:id,name,username', 'user.profile:user_id,display_name,phone', 'user.unitMemberships.unit:id,code', 'assignedBy:id,name'])
            ->latest()
            ->get();

        $holders = $activeAssignments
            ->groupBy('user_id')
            ->map(function ($roles) use ($actor) {
                $first = $roles->first();
                $u = $first->user;

                return [
                    'user_id' => $u->id,
                    'name' => $u->name,
                    'display_name' => $u->profile?->display_name,
                    'contact' => $u->profile?->phone ?: ($u->username ? '@' . $u->username : '-'),
                    'unit_codes' => $u->unitMemberships->pluck('unit.code')->filter()->unique()->join(', ') ?: '-',
                    'roles' => $roles->map(fn (UserGovernanceRole $r) => [
                        'id' => $r->id,
                        'role_code' => $r->role_code,
                        'display_label' => $r->display_label,
                        'domain' => UserGovernanceRole::domainFor($r->role_code),
                        'scope_type' => $r->scope_type,
                        'scope_value' => $r->scope_value,
                        'assigned_by' => $r->assignedBy?->name ?? 'Sistem Genesis',
                        'can_revoke' => $actor->canRevokeGovernanceRole($r),
                        'entity_type' => $r->entity_type ?? UserGovernanceRole::entityTypeFor($r->role_code),
                    ])->values(),
                ];
            })
            ->values();

        return response()->json([
            'data' => [
                'matrix' => UserGovernanceRole::permissionMatrix(),
                'holders' => $holders,
            ],
        ]);
    }

    public function storeRoleDefinition(Request $request): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Pembuatan definisi role baru dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canManageRoleDefinitions()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya Admin Sistem atau Operator Aplikasi yang berhak menambahkan definisi role baru.',
            ], 403);
        }

        $request->merge([
            'role_code' => strtolower(trim((string) $request->input('role_code'))),
        ]);

        $validated = $request->validate([
            'role_code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_]{2,49}$/',
                'unique:governance_role_definitions,role_code',
            ],
            'label' => ['required', 'string', 'max:100'],
            'domain' => ['required', Rule::in(['system', 'organization'])],
            'domain_label' => ['nullable', 'string', 'max:100'],
            'scope' => ['required', Rule::in(['global', 'zone', 'block'])],
            'appointed_by' => ['nullable', 'string', 'max:150'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'max:300'],
            'restrictions' => ['required', 'array', 'min:1'],
            'restrictions.*' => ['required', 'string', 'max:300'],
            'entity_type' => ['sometimes', Rule::in(['system', 'formatur', 'paguyuban'])],
        ], [
            'role_code.regex' => 'Kode role harus diawali huruf kecil dan hanya boleh berisi huruf kecil, angka, serta garis bawah (_).',
            'role_code.unique' => 'Kode role tersebut sudah terdaftar di sistem.',
        ]);

        $domain = $validated['domain'];
        $entityType = $validated['entity_type']
            ?? ($domain === 'system' ? 'system' : 'paguyuban');

        if (! $actor->isPureSystemAdmin() && ($domain === 'system' || $entityType === 'system')) {
            return response()->json([
                'message' => 'Akses ditolak. Operator Aplikasi tidak berhak membuat definisi role pada domain teknis sistem.',
            ], 403);
        }

        $defaultDomainLabel = match ($entityType) {
            'system' => 'Teknis & Infrastruktur Sistem',
            'formatur' => 'Tim Formatur (Pra-Paguyuban)',
            default => 'Kabinet / Bidang Operasional',
        };

        $defaultAppointedBy = match ($entityType) {
            'system' => 'Admin Sistem',
            'formatur' => 'Koordinator Tim Formatur',
            default => 'Ketua Paguyuban',
        };

        $def = GovernanceRoleDefinition::create([
            'role_code' => $validated['role_code'],
            'label' => trim($validated['label']),
            'domain' => $domain,
            'entity_type' => $entityType,
            'domain_label' => trim($validated['domain_label'] ?? '') ?: $defaultDomainLabel,
            'scope' => $validated['scope'],
            'appointed_by' => trim($validated['appointed_by'] ?? '') ?: $defaultAppointedBy,
            'permissions' => array_values(array_filter(array_map('trim', $validated['permissions']))),
            'restrictions' => array_values(array_filter(array_map('trim', $validated['restrictions']))),
            'is_core' => false,
            'is_active' => true,
        ]);

        GovernanceRoleDefinition::flushCache();

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'role_definition.create',
            summary: "Membuat definisi role {$def->label} ({$def->role_code})",
            subject: $def,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            after: $def->only(['role_code', 'label', 'domain', 'entity_type', 'scope', 'is_core']),
        );

        return response()->json([
            'message' => "Role baru '{$def->label}' ({$def->role_code}) berhasil dibuat dan masuk ke matriks sistem.",
            'data' => $def,
        ], 201);
    }

    public function updateRoleDefinition(Request $request, GovernanceRoleDefinition $definition): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan matriks role dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canManageRoleDefinition($definition)) {
            return response()->json([
                'message' => $definition->is_core
                    ? "Akses ditolak. Role '{$definition->label}' berstatus Inti Sistem dan hanya dapat diubah oleh Admin Sistem."
                    : 'Akses ditolak. Anda tidak memiliki wewenang untuk mengubah matriks role ini.',
            ], 403);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'domain_label' => ['required', 'string', 'max:100'],
            'scope' => ['sometimes', Rule::in(['global', 'zone', 'block'])],
            'appointed_by' => ['required', 'string', 'max:150'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'max:300'],
            'restrictions' => ['required', 'array', 'min:1'],
            'restrictions.*' => ['required', 'string', 'max:300'],
        ]);

        $before = $definition->only(['label', 'domain_label', 'scope', 'appointed_by']);

        $definition->update([
            'label' => trim($validated['label']),
            'domain_label' => trim($validated['domain_label']),
            'scope' => $definition->is_core ? $definition->scope : ($validated['scope'] ?? $definition->scope),
            'appointed_by' => trim($validated['appointed_by']),
            'permissions' => array_values(array_filter(array_map('trim', $validated['permissions']))),
            'restrictions' => array_values(array_filter(array_map('trim', $validated['restrictions']))),
        ]);

        GovernanceRoleDefinition::flushCache();

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'role_definition.update',
            summary: "Memperbarui definisi role {$definition->label} ({$definition->role_code})",
            subject: $definition,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: $definition->only(['label', 'domain_label', 'scope', 'appointed_by']),
        );

        return response()->json([
            'message' => "Matriks role '{$definition->label}' berhasil diperbarui.",
            'data' => $definition,
        ]);
    }

    public function toggleRoleDefinitionCore(Request $request, GovernanceRoleDefinition $definition): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan status inti role dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->isPureSystemAdmin()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya Admin Sistem yang berhak mengubah status Inti Sistem (is_core).',
            ], 403);
        }

        $validated = $request->validate([
            'is_core' => ['required', 'boolean'],
        ]);

        $nextCore = (bool) $validated['is_core'];

        if (! $nextCore && $definition->role_code === 'admin') {
            $activeAdminCount = UserGovernanceRole::whereIn('role_code', ['admin', 'operator_aplikasi'])
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return response()->json([
                    'message' => 'Tidak dapat melepas status inti Admin saat jumlah pemegang aktif Admin/Operator tinggal 1.',
                ], 422);
            }
        }

        $before = ['is_core' => (bool) $definition->is_core];
        $definition->update(['is_core' => $nextCore]);
        GovernanceRoleDefinition::flushCache();

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'role_definition.toggle_core',
            summary: "Mengubah is_core role {$definition->role_code} menjadi " . ($nextCore ? 'true' : 'false'),
            subject: $definition,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: ['is_core' => $nextCore],
        );

        $statusLabel = $nextCore ? 'Inti Sistem' : 'Role Kustom (non-inti)';

        return response()->json([
            'message' => "Status definisi '{$definition->label}' diubah menjadi {$statusLabel}.",
            'data' => $definition,
        ]);
    }

    public function destroyRoleDefinition(Request $request, GovernanceRoleDefinition $definition): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Penghapusan definisi role dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canManageRoleDefinition($definition)) {
            return response()->json([
                'message' => $definition->is_core
                    ? "Role '{$definition->label}' adalah role inti bawaan arsitektur sistem sehingga tidak dapat dihapus."
                    : 'Akses ditolak. Anda tidak memiliki wewenang untuk menghapus definisi role ini.',
            ], 403);
        }

        if ($definition->is_core) {
            return response()->json([
                'message' => "Role '{$definition->label}' adalah role inti bawaan arsitektur sistem sehingga tidak dapat dihapus.",
            ], 422);
        }

        $activeHoldersCount = UserGovernanceRole::where('role_code', $definition->role_code)
            ->where('is_active', true)
            ->count();

        if ($activeHoldersCount > 0) {
            return response()->json([
                'message' => "Tidak dapat menghapus role '{$definition->label}' karena masih dipegang oleh {$activeHoldersCount} warga aktif. Cabut jabatan warga terkait terlebih dahulu.",
            ], 422);
        }

        $before = $definition->only(['id', 'role_code', 'label', 'domain', 'entity_type', 'scope']);
        $label = $definition->label;
        $definition->delete();
        GovernanceRoleDefinition::flushCache();

        ActivityLogger::record(
            domain: 'tata_kelola',
            action: 'role_definition.delete',
            summary: "Menghapus definisi role kustom {$label} ({$before['role_code']})",
            subject: $definition,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
        );

        return response()->json([
            'message' => "Definisi role kustom '{$label}' telah dihapus dari sistem.",
        ]);
    }
}