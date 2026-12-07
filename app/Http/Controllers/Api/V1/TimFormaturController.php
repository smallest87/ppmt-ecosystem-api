<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserGovernanceRole;
use Illuminate\View\View;

class TimFormaturController extends Controller
{
    public function __invoke(): View
    {
        $rows = UserGovernanceRole::query()
            ->with(['user:id,name,username'])
            ->leftJoin(
                'governance_role_definitions',
                'user_governance_roles.role_code',
                '=',
                'governance_role_definitions.role_code'
            )
            ->where('user_governance_roles.entity_type', 'formatur')
            ->orderByRaw('governance_role_definitions.id IS NULL')
            ->orderBy('governance_role_definitions.id')
            ->orderBy('user_governance_roles.id')
            ->select([
                'user_governance_roles.*',
                'governance_role_definitions.id as role_definition_id',
                'governance_role_definitions.label as definition_label',
                'governance_role_definitions.permissions as role_permissions',
            ])
            ->get();

        $groupedRoles = $rows
            ->groupBy('role_code')
            ->map(function ($group, string $roleCode) {
                $first = $group->first();

                $rawPermissions = $first->role_permissions;
                if (is_string($rawPermissions)) {
                    $decoded = json_decode($rawPermissions, true);
                    $permissions = is_array($decoded) ? $decoded : [$rawPermissions];
                } elseif (is_array($rawPermissions)) {
                    $permissions = $rawPermissions;
                } else {
                    $permissions = [];
                }

                $members = $group->map(function (UserGovernanceRole $role) {
                    return [
                        'id' => $role->id,
                        'user_id' => $role->user_id,
                        'member_name' => $role->user?->name ?? $role->user?->username ?? ('User #' . $role->user_id),
                        'scope_type' => $role->scope_type,
                        'scope_value' => $role->scope_value,
                        'is_active' => (bool) $role->is_active,
                    ];
                })->values()->all();

                return [
                    'role_code' => $roleCode,
                    'role_definition_id' => $first->role_definition_id,
                    'role_label' => $first->definition_label ?: UserGovernanceRole::labelFor($roleCode),
                    'permissions' => array_values(array_filter($permissions, fn ($p) => is_string($p) && trim($p) !== '')),
                    'members' => $members,
                    'total_members' => count($members),
                    'active_members' => count(array_filter($members, fn ($m) => $m['is_active'])),
                ];
            })
            ->values();

        return view('pengurus.tim-formatur', [
            'formaturGroups' => $groupedRoles,
            'totalMandates' => $rows->count(),
            'totalActiveMandates' => $rows->where('is_active', true)->count(),
        ]);
    }
}