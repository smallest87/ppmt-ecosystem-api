<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\MeetingMinute;
use App\Models\OwnershipVerification;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OccupancyRegistryController extends Controller
{
    use HandlesGovernanceContext;

    public function pendingOwnershipVerifications(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAdminAccess()) {
            return response()->json(['data' => []]);
        }

        $canSeeRawNib = $actor->canViewPlainNibShm();

        $items = UnitMembership::query()
            ->where('is_owner', true)
            ->whereNotNull('nib_shm_encrypted')
            ->where('nib_shm_encrypted', '!=', '')
            ->where('ownership_verification_status', '!=', 'verified_shm')
            ->whereHas('user.profile', fn ($q) => $q->whereNotNull('claimed_at'))
            ->with([
                'unit:id,code,block,zone',
                'user:id,name,username',
                'user.profile:id,user_id,display_name,phone',
                'ownershipVerifications.verifier:id,name',
            ])
            ->latest('updated_at')
            ->get()
            ->filter(function (UnitMembership $m) use ($actor) {
                if (empty($m->nib_shm_encrypted)) {
                    return false;
                }

                if (! $m->unit || ! $actor->canVouchUnit($m->unit)) {
                    return false;
                }

                $alreadyEndorsedByMe = $m->ownershipVerifications->contains(
                    fn (OwnershipVerification $v) => (int) $v->user_id === (int) $actor->id
                );

                return ! $alreadyEndorsedByMe;
            })
            ->map(function (UnitMembership $m) use ($canSeeRawNib) {
                $fullName = $m->user?->name ?? 'Warga';
                $displayName = $m->user?->profile?->display_name;

                return [
                    'membership_id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $displayName && $displayName !== $fullName
                        ? "{$fullName} ({$displayName})"
                        : $fullName,
                    'contact' => $m->user?->profile?->phone ?: ($m->user?->username ? '@' . $m->user->username : '-'),
                    'unit_code' => $m->unit->code,
                    'zone' => $m->unit->zone,
                    'owner_role_label' => ($m->owner_role === 'co_owner') ? 'Pemilik Bersama' : 'Pemilik Utama',
                    'can_see_raw_nib' => $canSeeRawNib,
                    'nib_shm_plain' => $canSeeRawNib ? $m->nib_shm_encrypted : null,
                    'nib_shm_masked' => '•••••••••••••••• (Nomor NIB SHM Terisi & Terenkripsi)',
                    'endorsement_count' => $m->ownershipVerifications->count(),
                    'endorsed_by_sentence' => $m->endorsed_by_sentence,
                    'submitted_at' => $m->updated_at?->diffForHumans(),
                ];
            })
            ->values();

        return response()->json([
            'data' => $items,
        ]);
    }

    public function occupancyRegistry(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif PPMT yang dapat mengakses buku induk hunian.',
            ], 403);
        }

        $units = $actor->accessibleUnitsQuery()
            ->with([
                'memberships' => fn ($q) => $q->orderByDesc('is_approved')->orderByDesc('is_primary_contact'),
                'memberships.user:id,name,username',
                'memberships.user.profile:id,user_id,gender,birth_date,display_name,phone,is_verified',
                'memberships.ownershipVerifications.verifier:id,name',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $subRoleLabels = [
            'primary_owner' => 'Pemilik Utama',
            'co_owner' => 'Pemilik Bersama',
            'primary_resident' => 'Penghuni Utama',
            'family_member' => 'Anggota Keluarga',
            'co_resident' => 'Penghuni Bersama',
            'tenant' => 'Penyewa / Kontrak',
            'caretaker' => 'Penjaga Rumah',
        ];

        $totalUnits = $units->count();
        $occupiedCount = $units->where('occupancy_status', 'occupied')->count();
        $rentedCount = $units->where('occupancy_status', 'rented')->count();
        $pendingCount = $units->where('occupancy_status', 'pending')->count();
        $unclaimedCount = $units->where('occupancy_status', 'unclaimed')->count();

        $verifiedResidentIds = $units->flatMap(function (Unit $unit) {
            return $unit->memberships
                ->filter(fn ($m) => $m->is_approved && $m->user?->profile?->is_verified)
                ->pluck('user_id');
        })->unique()->count();

        $canSeeRawNib = $actor->canViewPlainNibShm();

        $formattedUnits = $units->map(function (Unit $unit) use ($subRoleLabels, $actor, $canSeeRawNib) {
            $canVerifyUnit = $actor->canVouchUnit($unit);

            $members = $unit->memberships->map(function ($m) use ($subRoleLabels, $canVerifyUnit, $actor, $canSeeRawNib) {
                $fullName = $m->user?->name ?? 'Warga';
                $displayName = $m->user?->profile?->display_name;
                $isOwner = (bool) ($m->is_owner ?? ($m->entity_type === 'owner'));
                $isOccupant = $this->normalizeOccupantValue($m->is_occupant);
                $hasOccupant = $isOccupant === 1;
                $hasNib = ! empty($m->nib_shm_encrypted);
                $birthDate = $this->formatBirthDate($m->user?->profile?->birth_date);

                $roleParts = [];
                if ($isOwner) {
                    $roleParts[] = $subRoleLabels[$m->owner_role ?: 'primary_owner'] ?? 'Pemilik';
                }
                if ($hasOccupant) {
                    $roleParts[] = $subRoleLabels[$m->resident_role ?: 'primary_resident'] ?? 'Penghuni';
                } elseif ($isOccupant === 0) {
                    $roleParts[] = 'Tidak Menghuni';
                } else {
                    $roleParts[] = 'Status Menghuni Belum Ditentukan';
                }

                $isEndorsedByMe = $m->ownershipVerifications->contains(
                    fn (OwnershipVerification $v) => (int) $v->user_id === (int) $actor->id
                );

                return [
                    'membership_id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $displayName && $displayName !== $fullName
                        ? "{$fullName} ({$displayName})"
                        : $fullName,
                    'raw_name' => $fullName,
                    'gender' => $m->user?->profile?->gender,
                    'birth_date' => $birthDate,
                    'age_years' => $this->calculateAgeYears($birthDate),
                    'raw_phone' => $m->user?->profile?->phone ?? '',
                    'contact' => $m->user?->profile?->phone ?: ($m->user?->username ? '@' . $m->user->username : '-'),
                    'is_owner' => $isOwner,
                    'owner_role' => $m->owner_role ?: 'primary_owner',
                    'is_occupant' => $isOccupant,
                    'resident_role' => $hasOccupant ? ($m->resident_role ?: 'primary_resident') : null,
                    'ownership_verification_status' => $m->ownership_verification_status ?: ($isOwner ? 'unverified_claim' : 'none'),
                    'has_nib_shm' => $hasNib,
                    'can_see_raw_nib' => $canSeeRawNib,
                    'nib_shm_plain' => ($canVerifyUnit && $canSeeRawNib) ? $m->nib_shm_encrypted : null,
                    'nib_shm_masked' => $hasNib ? '•••••••••••••••• (Terenkripsi & Tertutup)' : null,
                    'endorsement_count' => $m->ownershipVerifications->count(),
                    'endorsed_by_sentence' => $m->endorsed_by_sentence,
                    'is_endorsed_by_me' => $isEndorsedByMe,
                    'can_verify_ownership' => $canVerifyUnit,
                    'entity_type' => $m->entity_type,
                    'sub_role' => $m->sub_role,
                    'sub_role_label' => implode(' • ', $roleParts),
                    'is_approved' => (bool) $m->is_approved,
                    'is_primary_contact' => (bool) $m->is_primary_contact,
                    'valid_until' => $m->valid_until?->format('d M Y'),
                    'valid_until_iso' => $m->valid_until?->format('Y-m-d'),
                ];
            })->values();

            return [
                'id' => $unit->id,
                'code' => $unit->code,
                'block' => $unit->block,
                'zone' => $unit->zone,
                'unit_type' => $unit->unit_type,
                'occupancy_status' => $unit->occupancy_status,
                'members' => $members,
            ];
        })->values();

        return response()->json([
            'data' => [
                'scope_is_central' => $actor->hasCentralOccupancyAccess(),
                'stats' => [
                    'total_units' => $totalUnits,
                    'filled_units' => $occupiedCount + $rentedCount,
                    'occupied_units' => $occupiedCount,
                    'rented_units' => $rentedCount,
                    'pending_units' => $pendingCount,
                    'unclaimed_units' => $unclaimedCount,
                    'verified_residents' => $verifiedResidentIds,
                    'published_announcements' => Announcement::where('is_published', true)->count(),
                    'total_minutes' => MeetingMinute::count(),
                ],
                'units' => $formattedUnits,
            ],
        ]);
    }

    public function setPrimaryContact(Request $request, UnitMembership $membership): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan wakil kavling dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        $canManage = (method_exists($actor, 'canViewOccupancyRegistry') && $actor->canViewOccupancyRegistry())
            || (method_exists($actor, 'canManageVoterRegistry') && $actor->canManageVoterRegistry())
            || (method_exists($actor, 'isGlobalGovernor') && $actor->isGlobalGovernor());

        if (! $canManage) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki wewenang untuk mengubah wakil kavling.',
            ], 403);
        }

        $membership->loadMissing('unit');

        if (! $membership->unit || $membership->unit->unit_type === 'fasum') {
            return response()->json([
                'message' => 'Unit fasilitas umum tidak memiliki wakil kavling warga.',
            ], 422);
        }

        $beforePrimaryId = UnitMembership::where('unit_id', $membership->unit_id)
            ->where('is_primary_contact', true)
            ->value('id');

        DB::transaction(function () use ($membership) {
            UnitMembership::where('unit_id', $membership->unit_id)
                ->where('id', '!=', $membership->id)
                ->update(['is_primary_contact' => false]);

            $membership->update([
                'is_primary_contact' => true,
            ]);
        });

        $membership->load('user:id,name');

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'unit_membership.set_primary_contact',
            summary: 'Menetapkan ' . ($membership->user?->name ?? 'Warga') . " sebagai wakil Kavling {$membership->unit->code}",
            subject: $membership,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: ['primary_membership_id' => $beforePrimaryId],
            after: [
                'primary_membership_id' => $membership->id,
                'user_id' => $membership->user_id,
                'unit_code' => $membership->unit->code,
            ],
        );

        return response()->json([
            'message' => ($membership->user?->name ?? 'Warga') . " ditetapkan sebagai wakil kavling {$membership->unit->code}.",
            'data' => [
                'membership_id' => $membership->id,
                'unit_id' => $membership->unit_id,
                'is_primary_contact' => (bool) $membership->fresh()->is_primary_contact,
            ],
        ]);
    }

    public function updateUnitOccupancy(Request $request, string $unit_code): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan data kavling dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif yang dapat mengubah data kavling.',
            ], 403);
        }

        $unit = Unit::where('code', $unit_code)->firstOrFail();

        if (! $actor->canVouchUnit($unit) && ! $actor->hasCentralOccupancyAccess()) {
            return response()->json([
                'message' => 'Anda tidak memiliki cakupan wilayah untuk mengubah kavling ini.',
            ], 403);
        }

        $validated = $request->validate([
            'unit_type' => ['required', Rule::in(['rumah', 'ruko', 'fasum'])],
            'occupancy_status' => ['required', Rule::in(['unclaimed', 'pending', 'occupied', 'rented'])],
            'owner_membership_id' => ['nullable', 'integer'],
            'occupant_membership_ids' => ['present', 'array'],
            'occupant_membership_ids.*' => ['integer', 'distinct'],
        ]);

        $validMembershipIds = UnitMembership::where('unit_id', $unit->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $occupantIds = collect($validated['occupant_membership_ids'])
            ->map(fn ($id) => (int) $id)
            ->values();

        $invalidOccupants = $occupantIds->diff($validMembershipIds);
        if ($invalidOccupants->isNotEmpty()) {
            return response()->json([
                'message' => 'Terdapat tag penghuni yang tidak terdaftar pada kavling ini. Daftarkan warga terlebih dahulu.',
            ], 422);
        }

        $ownerId = $validated['owner_membership_id'] !== null ? (int) $validated['owner_membership_id'] : null;
        if ($ownerId !== null && ! in_array($ownerId, $validMembershipIds, true)) {
            return response()->json([
                'message' => 'Pemilik yang dipilih tidak terdaftar pada kavling ini.',
            ], 422);
        }

        $before = [
            'unit_type' => $unit->unit_type,
            'occupancy_status' => $unit->occupancy_status,
            'owner_membership_id' => UnitMembership::where('unit_id', $unit->id)->where('is_owner', true)->value('id'),
            'occupant_membership_ids' => UnitMembership::where('unit_id', $unit->id)->where('is_occupant', 1)->pluck('id')->all(),
        ];

        DB::transaction(function () use ($unit, $validated, $ownerId, $occupantIds) {
            $unit->update([
                'unit_type' => $validated['unit_type'],
                'occupancy_status' => $validated['occupancy_status'],
            ]);

            $memberships = UnitMembership::where('unit_id', $unit->id)->get();
            foreach ($memberships as $m) {
                $isOwner = $ownerId !== null && (int) $m->id === $ownerId;
                $isOccupant = $occupantIds->contains((int) $m->id) ? 1 : 0;

                $updateData = [
                    'is_owner' => $isOwner,
                    'is_occupant' => $isOccupant,
                    'entity_type' => $isOwner ? 'owner' : 'resident',
                ];

                if ($isOwner && ! $m->owner_role) {
                    $updateData['owner_role'] = 'primary_owner';
                }
                if (! $isOwner) {
                    $updateData['owner_role'] = null;
                }
                if ($isOccupant === 1 && ! $m->resident_role) {
                    $updateData['resident_role'] = 'primary_resident';
                }
                if ($isOccupant === 0) {
                    $updateData['resident_role'] = null;
                }

                $m->update($updateData);
            }
        });

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'unit.update_occupancy',
            summary: "Memperbarui kavling {$unit->code} (tipe: {$validated['unit_type']}, status: {$validated['occupancy_status']})",
            subject: $unit,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: [
                'unit_type' => $validated['unit_type'],
                'occupancy_status' => $validated['occupancy_status'],
                'owner_membership_id' => $ownerId,
                'occupant_membership_ids' => $occupantIds->all(),
            ],
        );

        return response()->json([
            'message' => "Data Kavling {$unit->code} berhasil diperbarui.",
        ]);
    }

    public function destroyMembership(Request $request, UnitMembership $membership): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Penghapusan keanggotaan kavling dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif yang dapat mengeluarkan warga dari kavling.',
            ], 403);
        }

        $membership->loadMissing(['unit', 'user']);
        $unit = $membership->unit;
        $targetUser = $membership->user;

        if (! $unit || (! $actor->canVouchUnit($unit) && ! $actor->hasCentralOccupancyAccess())) {
            return response()->json([
                'message' => 'Anda tidak memiliki cakupan wilayah untuk mengeluarkan warga dari kavling ini.',
            ], 403);
        }

        $before = [
            'membership_id' => $membership->id,
            'unit_id' => $unit->id,
            'unit_code' => $unit->code,
            'user_id' => $membership->user_id,
            'user_name' => $targetUser?->name,
            'entity_type' => $membership->entity_type,
            'sub_role' => $membership->sub_role,
            'is_owner' => (bool) $membership->is_owner,
            'owner_role' => $membership->owner_role,
            'is_occupant' => $this->normalizeOccupantValue($membership->is_occupant),
            'resident_role' => $membership->resident_role,
            'is_primary_contact' => (bool) $membership->is_primary_contact,
            'ownership_verification_status' => $membership->ownership_verification_status,
            'has_nib_shm' => ! empty($membership->nib_shm_encrypted),
            'unit_occupancy_status' => $unit->occupancy_status,
        ];

        $wasPrimary = (bool) $membership->is_primary_contact;
        $remainingMembershipsCount = 0;
        $revokedTokensCount = 0;

        DB::transaction(function () use (
            $membership,
            $unit,
            $wasPrimary,
            &$remainingMembershipsCount,
            &$revokedTokensCount
        ) {
            $userId = $membership->user_id;

            $membership->delete();

            if ($wasPrimary) {
                $replacement = UnitMembership::where('unit_id', $unit->id)
                    ->orderByDesc('is_approved')
                    ->orderByDesc('is_owner')
                    ->orderByDesc('is_occupant')
                    ->orderBy('id')
                    ->first();

                if ($replacement) {
                    $replacement->update(['is_primary_contact' => true]);
                }
            }

            $remainingActiveOccupants = UnitMembership::where('unit_id', $unit->id)
                ->where('is_occupant', 1)
                ->count();

            if ($remainingActiveOccupants === 0 && in_array($unit->occupancy_status, ['occupied', 'rented'], true)) {
                $unit->update(['occupancy_status' => 'unclaimed']);
            }

            $remainingMembershipsCount = UnitMembership::where('user_id', $userId)->count();

            if ($remainingMembershipsCount === 0 && $membership->user) {
                $revokedTokensCount = $membership->user->tokens()->count();
                $membership->user->tokens()->delete();
            }
        });

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'unit_membership.destroy',
            summary: 'Mengeluarkan ' . ($targetUser?->name ?? "user #{$membership->user_id}") . " dari Kavling {$unit->code}",
            subject: $unit,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: [
                'deleted_membership_id' => $membership->id,
                'remaining_user_memberships' => $remainingMembershipsCount,
                'unit_occupancy_status' => $unit->fresh()->occupancy_status,
                'revoked_tokens_count' => $revokedTokensCount,
            ],
        );

        return response()->json([
            'message' => ($targetUser?->name ?? 'Warga') . " telah dikeluarkan dari Kavling {$unit->code}.",
            'data' => [
                'user_id' => $membership->user_id,
                'unit_code' => $unit->code,
                'remaining_memberships' => $remainingMembershipsCount,
                'is_unassigned_user' => $remainingMembershipsCount === 0,
            ],
        ]);
    }
}