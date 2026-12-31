<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\GovernanceRoleDefinition;
use App\Models\MeetingMinute;
use App\Models\OwnershipVerification;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use App\Models\UserGovernanceRole;
use App\Models\VerificationVoucher;
use App\Services\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class GovernanceController extends Controller
{
    private function normalizeOccupantValue(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_int($value) || (is_string($value) && is_numeric($value))) {
            $intVal = (int) $value;
            if ($intVal === 1) {
                return 1;
            }
            if ($intVal === 0) {
                return 0;
            }
        }

        return null;
    }

    private function extractBirthDateRaw(mixed $birthDate): ?string
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }

        if (is_object($birthDate) && method_exists($birthDate, 'toDateString')) {
            return (string) $birthDate->toDateString();
        }

        return (string) $birthDate;
    }

    private function formatBirthDate(mixed $birthDate): ?string
    {
        $raw = $this->extractBirthDateRaw($birthDate);
        if (! $raw) {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function calculateAgeYears(mixed $birthDate): ?int
    {
        $formatted = $this->formatBirthDate($birthDate);
        if (! $formatted) {
            return null;
        }

        try {
            $dob = CarbonImmutable::createFromFormat('Y-m-d', $formatted)->startOfDay();
            $today = CarbonImmutable::now()->startOfDay();
            if ($dob->gt($today)) {
                return null;
            }

            return (int) $dob->diffInYears($today);
        } catch (\Throwable) {
            return null;
        }
    }

    private function ageGroupKey(?int $ageYears): string
    {
        if ($ageYears === null) {
            return 'unknown';
        }
        if ($ageYears < 5) {
            return 'balita_0_4';
        }
        if ($ageYears < 12) {
            return 'anak_5_11';
        }
        if ($ageYears < 18) {
            return 'remaja_12_17';
        }
        if ($ageYears < 60) {
            return 'dewasa_18_59';
        }

        return 'lansia_60_plus';
    }

    private function roleSnapshot(User $user): ?string
    {
        if (method_exists($user, 'governanceRoles')) {
            $codes = $user->governanceRoles()
                ->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', true);
                })
                ->pluck('role_code')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($codes)) {
                $labels = array_map(function (string $code): string {
                    if (class_exists(UserGovernanceRole::class) && method_exists(UserGovernanceRole::class, 'labelFor')) {
                        return (string) (UserGovernanceRole::labelFor($code) ?: $code);
                    }

                    return $code;
                }, $codes);

                return mb_substr(implode(', ', array_unique($labels)), 0, 100);
            }
        }

        if (method_exists($user, 'isSystemAdmin') && $user->isSystemAdmin()) {
            return 'Admin Sistem';
        }
        if (method_exists($user, 'isKetuaPaguyuban') && $user->isKetuaPaguyuban()) {
            return 'Ketua RT';
        }
        if (method_exists($user, 'isSekretarisPaguyuban') && $user->isSekretarisPaguyuban()) {
            return 'Sekretaris';
        }

        return 'Warga';
    }

    private function isImpersonationToken($token): bool
    {
        if (! $token) {
            return false;
        }

        return str_starts_with((string) $token->name, 'impersonated-by:')
            || in_array('impersonated', $token->abilities ?? [], true);
    }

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

    // ... (method index, assign, revoke, assistedRegister, accessMatrix, storeRoleDefinition,
    //      updateRoleDefinition, toggleRoleDefinitionCore, destroyRoleDefinition,
    //      updateVoterRegistryUnit, setPrimaryContact, updateUnitOccupancy,
    //      destroyMembership, unassignedResidents, assignUnassignedResidentUnit,
    //      destroyUnassignedResident tetap sama seperti sebelumnya) ...

    public function updateResidentMembership(Request $request, UnitMembership $membership): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan data warga dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif yang dapat mengubah data warga.',
            ], 403);
        }

        $membership->loadMissing(['unit', 'user.profile']);
        $unit = $membership->unit;

        if (! $unit || (! $actor->canVouchUnit($unit) && ! $actor->hasCentralOccupancyAccess())) {
            return response()->json([
                'message' => 'Anda tidak memiliki cakupan wilayah untuk mengubah warga ini.',
            ], 403);
        }

        $request->merge([
            'is_occupant' => $this->normalizeOccupantValue($request->input('is_occupant')),
            'birth_date' => $request->filled('birth_date') ? trim((string) $request->input('birth_date')) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'is_owner' => ['required', 'boolean'],
            'owner_role' => ['nullable', Rule::in(['primary_owner', 'co_owner'])],
            'is_occupant' => ['required', 'integer', Rule::in([0, 1])],
            'resident_role' => ['nullable', Rule::in([
                'primary_resident', 'family_member', 'co_resident', 'tenant', 'caretaker',
            ])],
        ], [
            'phone.regex' => 'Nomor WhatsApp harus berupa angka 8–20 digit.',
            'birth_date.date_format' => 'Format tanggal lahir harus YYYY-MM-DD.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
        ]);

        $isOwner = (bool) $validated['is_owner'];
        $isOccupant = (int) $validated['is_occupant'] === 1 ? 1 : 0;

        if (! $isOwner && $isOccupant === 0) {
            return response()->json([
                'message' => 'Warga minimal harus berstatus Pemilik atau Penghuni kavling.',
            ], 422);
        }

        $cleanPhone = isset($validated['phone']) && trim((string) $validated['phone']) !== ''
            ? trim((string) $validated['phone'])
            : null;

        $cleanGender = $validated['gender'] ?? null;
        $cleanBirthDate = $validated['birth_date'] ?? null;

        if ($cleanPhone !== null) {
            $duplicate = ResidentProfile::where('phone', $cleanPhone)
                ->where('user_id', '!=', $membership->user_id)
                ->exists();

            if ($duplicate) {
                return response()->json([
                    'message' => "Nomor WhatsApp {$cleanPhone} sudah terdaftar pada warga lain.",
                ], 422);
            }
        }

        $before = [
            'name' => $membership->user?->name,
            'phone' => $membership->user?->profile?->phone,
            'gender' => $membership->user?->profile?->gender,
            'birth_date' => $this->formatBirthDate($membership->user?->profile?->birth_date),
            'is_owner' => (bool) $membership->is_owner,
            'owner_role' => $membership->owner_role,
            'is_occupant' => $this->normalizeOccupantValue($membership->is_occupant),
            'resident_role' => $membership->resident_role,
        ];

        $ownerRole = $isOwner ? ($validated['owner_role'] ?: 'primary_owner') : null;
        $residentRole = $isOccupant === 1 ? ($validated['resident_role'] ?: 'primary_resident') : null;

        DB::transaction(function () use ($membership, $validated, $cleanPhone, $cleanGender, $cleanBirthDate, $isOwner, $ownerRole, $isOccupant, $residentRole) {
            $membership->user?->update([
                'name' => trim($validated['name']),
            ]);

            if ($membership->user) {
                $profile = $membership->user->profile()->firstOrCreate([
                    'user_id' => $membership->user->id,
                ]);
                $profile->update([
                    'phone' => $cleanPhone,
                    'gender' => $cleanGender,
                    'birth_date' => $cleanBirthDate,
                ]);
            }

            $membership->update([
                'is_owner' => $isOwner,
                'owner_role' => $ownerRole,
                'is_occupant' => $isOccupant,
                'resident_role' => $residentRole,
                'entity_type' => $isOwner ? 'owner' : 'resident',
                'sub_role' => $isOwner ? $ownerRole : $residentRole,
            ]);
        });

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'resident.update_membership',
            summary: "Memperbarui data warga {$validated['name']} pada Kavling {$unit->code}",
            subject: $membership,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: [
                'name' => trim($validated['name']),
                'phone' => $cleanPhone,
                'gender' => $cleanGender,
                'birth_date' => $cleanBirthDate,
                'is_owner' => $isOwner,
                'owner_role' => $ownerRole,
                'is_occupant' => $isOccupant,
                'resident_role' => $residentRole,
            ],
        );

        return response()->json([
            'message' => "Data warga {$validated['name']} berhasil diperbarui.",
        ]);
    }

    public function demographics(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif PPMT yang dapat mengakses data demografi.',
            ], 403);
        }

        $blockFilter = strtoupper(trim((string) $request->query('block', '')));
        $zoneFilter = strtoupper(trim((string) $request->query('zone', '')));

        $units = $actor->accessibleUnitsQuery()
            ->when($blockFilter !== '', fn ($q) => $q->where('block', $blockFilter))
            ->when($zoneFilter !== '', fn ($q) => $q->where('zone', $zoneFilter))
            ->with([
                'memberships:id,unit_id,user_id,is_owner,owner_role,is_occupant,resident_role,entity_type,is_approved,ownership_verification_status,nib_shm_encrypted',
                'memberships.user:id,name',
                'memberships.user.profile:id,user_id,gender,birth_date,is_verified,claimed_at',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $unitStatusCounts = [
            'occupied' => 0,
            'rented' => 0,
            'pending' => 0,
            'unclaimed' => 0,
        ];
        $unitTypeCounts = [
            'rumah' => 0,
            'ruko' => 0,
            'fasum' => 0,
        ];

        $roleCounts = [
            'primary_owner' => 0,
            'co_owner' => 0,
            'primary_resident' => 0,
            'family_member' => 0,
            'co_resident' => 0,
            'tenant' => 0,
            'caretaker' => 0,
        ];

        $occupantFlagCounts = [
            'occupant' => 0,
            'non_occupant' => 0,
            'unspecified' => 0,
        ];

        $ownershipVerificationCounts = [
            'verified_shm' => 0,
            'unverified_claim' => 0,
            'none' => 0,
        ];

        $ageGroups = [
            'balita_0_4' => 0,
            'anak_5_11' => 0,
            'remaja_12_17' => 0,
            'dewasa_18_59' => 0,
            'lansia_60_plus' => 0,
            'unknown' => 0,
        ];

        $ageGenderUnique = [
            'balita_0_4' => ['male' => 0, 'female' => 0, 'unknown' => 0],
            'anak_5_11' => ['male' => 0, 'female' => 0, 'unknown' => 0],
            'remaja_12_17' => ['male' => 0, 'female' => 0, 'unknown' => 0],
            'dewasa_18_59' => ['male' => 0, 'female' => 0, 'unknown' => 0],
            'lansia_60_plus' => ['male' => 0, 'female' => 0, 'unknown' => 0],
            'unknown' => ['male' => 0, 'female' => 0, 'unknown' => 0],
        ];

        $uniqueUsers = [];
        $blockMap = [];
        $zoneMap = [];

        $ensureBucket = function (array &$map, string $key, string $label): void {
            if (! isset($map[$key])) {
                $map[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'units_total' => 0,
                    'units_filled' => 0,
                    'units_rented' => 0,
                    'units_pending' => 0,
                    'units_unclaimed' => 0,
                    'memberships_total' => 0,
                    'owners_count' => 0,
                    'occupants_count' => 0,
                    'tenants_count' => 0,
                    'male_count' => 0,
                    'female_count' => 0,
                    'gender_missing_count' => 0,
                    'birth_date_missing_count' => 0,
                    'unique_user_ids' => [],
                ];
            }
        };

        foreach ($units as $unit) {
            $status = (string) ($unit->occupancy_status ?: 'unclaimed');
            if (array_key_exists($status, $unitStatusCounts)) {
                $unitStatusCounts[$status]++;
            }

            $type = (string) ($unit->unit_type ?: 'rumah');
            if (array_key_exists($type, $unitTypeCounts)) {
                $unitTypeCounts[$type]++;
            }

            $blockKey = (string) ($unit->block ?: '-');
            $zoneKey = (string) ($unit->zone ?: '-');
            $ensureBucket($blockMap, $blockKey, 'Blok ' . $blockKey);
            $ensureBucket($zoneMap, $zoneKey, $zoneKey);

            $blockMap[$blockKey]['units_total']++;
            $zoneMap[$zoneKey]['units_total']++;

            if ($status === 'occupied') {
                $blockMap[$blockKey]['units_filled']++;
                $zoneMap[$zoneKey]['units_filled']++;
            } elseif ($status === 'rented') {
                $blockMap[$blockKey]['units_rented']++;
                $zoneMap[$zoneKey]['units_rented']++;
            } elseif ($status === 'pending') {
                $blockMap[$blockKey]['units_pending']++;
                $zoneMap[$zoneKey]['units_pending']++;
            } else {
                $blockMap[$blockKey]['units_unclaimed']++;
                $zoneMap[$zoneKey]['units_unclaimed']++;
            }

            foreach ($unit->memberships as $m) {
                $isOwner = (bool) ($m->is_owner ?? ($m->entity_type === 'owner'));
                $occFlag = $this->normalizeOccupantValue($m->is_occupant);
                $profile = $m->user?->profile;
                $gender = $profile?->gender;
                $genderNorm = in_array($gender, ['male', 'female'], true) ? $gender : 'unknown';
                $birthDateStr = $this->formatBirthDate($profile?->birth_date);
                $ageBucket = $this->ageGroupKey($this->calculateAgeYears($birthDateStr));
                $resRole = $m->resident_role ?: 'primary_resident';

                if ($occFlag === 1) {
                    $occupantFlagCounts['occupant']++;
                } elseif ($occFlag === 0) {
                    $occupantFlagCounts['non_occupant']++;
                } else {
                    $occupantFlagCounts['unspecified']++;
                }

                if ($isOwner) {
                    $ownerRole = $m->owner_role ?: 'primary_owner';
                    if (isset($roleCounts[$ownerRole])) {
                        $roleCounts[$ownerRole]++;
                    }
                    $verStatus = $m->ownership_verification_status ?: 'unverified_claim';
                    if (isset($ownershipVerificationCounts[$verStatus])) {
                        $ownershipVerificationCounts[$verStatus]++;
                    }
                } else {
                    $ownershipVerificationCounts['none']++;
                }

                if ($occFlag === 1 && isset($roleCounts[$resRole])) {
                    $roleCounts[$resRole]++;
                }

                $blockMap[$blockKey]['memberships_total']++;
                $zoneMap[$zoneKey]['memberships_total']++;

                if ($isOwner) {
                    $blockMap[$blockKey]['owners_count']++;
                    $zoneMap[$zoneKey]['owners_count']++;
                }
                if ($occFlag === 1) {
                    $blockMap[$blockKey]['occupants_count']++;
                    $zoneMap[$zoneKey]['occupants_count']++;
                    if ($resRole === 'tenant') {
                        $blockMap[$blockKey]['tenants_count']++;
                        $zoneMap[$zoneKey]['tenants_count']++;
                    }
                }

                if ($genderNorm === 'male') {
                    $blockMap[$blockKey]['male_count']++;
                    $zoneMap[$zoneKey]['male_count']++;
                } elseif ($genderNorm === 'female') {
                    $blockMap[$blockKey]['female_count']++;
                    $zoneMap[$zoneKey]['female_count']++;
                } else {
                    $blockMap[$blockKey]['gender_missing_count']++;
                    $zoneMap[$zoneKey]['gender_missing_count']++;
                }

                if ($ageBucket === 'unknown') {
                    $blockMap[$blockKey]['birth_date_missing_count']++;
                    $zoneMap[$zoneKey]['birth_date_missing_count']++;
                }

                $uid = (int) $m->user_id;
                $blockMap[$blockKey]['unique_user_ids'][$uid] = true;
                $zoneMap[$zoneKey]['unique_user_ids'][$uid] = true;

                if (! isset($uniqueUsers[$uid])) {
                    $uniqueUsers[$uid] = [
                        'gender' => $genderNorm,
                        'age_bucket' => $ageBucket,
                        'is_verified' => (bool) $profile?->is_verified,
                        'is_claimed' => $profile?->claimed_at !== null,
                        'is_owner_any' => false,
                        'is_occupant_any' => false,
                        'is_non_occupant_any' => false,
                        'has_unspecified_occupant' => false,
                    ];
                }
                if ($isOwner) {
                    $uniqueUsers[$uid]['is_owner_any'] = true;
                }
                if ($occFlag === 1) {
                    $uniqueUsers[$uid]['is_occupant_any'] = true;
                } elseif ($occFlag === 0) {
                    $uniqueUsers[$uid]['is_non_occupant_any'] = true;
                } else {
                    $uniqueUsers[$uid]['has_unspecified_occupant'] = true;
                }
            }
        }

        $genderUnique = ['male' => 0, 'female' => 0, 'unknown' => 0];
        $verifiedUnique = 0;
        $claimedUnique = 0;
        $ownersUnique = 0;
        $occupantsUnique = 0;
        $nonOccupantsOnlyUnique = 0;
        $unspecifiedOccupantUnique = 0;

        foreach ($uniqueUsers as $u) {
            $genderUnique[$u['gender']]++;
            $ageGroups[$u['age_bucket']]++;
            $ageGenderUnique[$u['age_bucket']][$u['gender']]++;

            if ($u['is_verified']) {
                $verifiedUnique++;
            }
            if ($u['is_claimed']) {
                $claimedUnique++;
            }
            if ($u['is_owner_any']) {
                $ownersUnique++;
            }
            if ($u['is_occupant_any']) {
                $occupantsUnique++;
            } elseif ($u['has_unspecified_occupant']) {
                $unspecifiedOccupantUnique++;
            } elseif ($u['is_non_occupant_any']) {
                $nonOccupantsOnlyUnique++;
            }
        }

        $finalizeBuckets = function (array $map, array $order = []): array {
            $rows = array_values(array_map(function (array $row) {
                $row['unique_residents_count'] = count($row['unique_user_ids']);
                unset($row['unique_user_ids']);

                return $row;
            }, $map));

            usort($rows, function (array $a, array $b) use ($order): int {
                $posA = array_search($a['key'], $order, true);
                $posB = array_search($b['key'], $order, true);
                $rankA = $posA === false ? 999 : $posA;
                $rankB = $posB === false ? 999 : $posB;
                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }

                return strcmp($a['key'], $b['key']);
            });

            return $rows;
        };

        $isCentral = $actor->hasCentralOccupancyAccess();
        $unassignedUsersCount = ($isCentral && $blockFilter === '' && $zoneFilter === '')
            ? User::query()->whereDoesntHave('unitMemberships')->count()
            : null;

        $totalUnits = $units->count();
        $filledUnits = $unitStatusCounts['occupied'] + $unitStatusCounts['rented'];
        $totalUnique = count($uniqueUsers);

        return response()->json([
            'data' => [
                'scope_is_central' => $isCentral,
                'filters' => [
                    'block' => $blockFilter ?: null,
                    'zone' => $zoneFilter ?: null,
                ],
                'summary' => [
                    'total_units' => $totalUnits,
                    'filled_units' => $filledUnits,
                    'occupancy_rate_pct' => $totalUnits > 0 ? round(($filledUnits / $totalUnits) * 100, 1) : 0,
                    'unique_residents' => $totalUnique,
                    'verified_residents' => $verifiedUnique,
                    'claimed_residents' => $claimedUnique,
                    'owners_unique' => $ownersUnique,
                    'occupants_unique' => $occupantsUnique,
                    'non_occupants_only_unique' => $nonOccupantsOnlyUnique,
                    'unspecified_occupant_unique' => $unspecifiedOccupantUnique,
                    'unassigned_users' => $unassignedUsersCount,
                ],
                'units_by_status' => $unitStatusCounts,
                'units_by_type' => $unitTypeCounts,
                'gender_unique' => $genderUnique,
                'age_groups_unique' => $ageGroups,
                'age_gender_unique' => $ageGenderUnique,
                'occupant_flags' => $occupantFlagCounts,
                'roles' => $roleCounts,
                'ownership_verification' => $ownershipVerificationCounts,
                'by_block' => $finalizeBuckets($blockMap, ['R', 'A', 'B', 'C', 'D']),
                'by_zone' => $finalizeBuckets($zoneMap, ['ZONA-1', 'ZONA-2', 'ZONA-3', 'ZONA-4']),
                'data_quality' => [
                    'gender_missing_unique' => $genderUnique['unknown'],
                    'birth_date_missing_unique' => $ageGroups['unknown'],
                    'occupant_unspecified_unique' => $unspecifiedOccupantUnique,
                    'unclaimed_units' => $unitStatusCounts['unclaimed'],
                    'pending_units' => $unitStatusCounts['pending'],
                    'unverified_owner_claims' => $ownershipVerificationCounts['unverified_claim'],
                ],
            ],
        ]);
    }
}