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

    public function assistedRegister(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->isGlobalGovernor()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya Admin, Operator Aplikasi, atau Ketua Paguyuban yang dapat mendaftarkan warga secara langsung.',
            ], 403);
        }

        $request->merge([
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'username' => $request->filled('username') ? strtolower(trim((string) $request->input('username'))) : null,
            'is_occupant' => $this->normalizeOccupantValue($request->input('is_occupant')),
        ]);

        $validated = $request->validate([
            'unit_code' => ['required', 'string', 'exists:units,code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'nullable',
                'required_without:username',
                'string',
                'max:20',
                'regex:/^[0-9+]{8,20}$/',
                'unique:resident_profiles,phone',
            ],
            'username' => [
                'nullable',
                'required_without:phone',
                'string',
                'max:40',
                'regex:/^(?=.*[a-z])[a-z0-9._]{3,40}$/',
                'unique:users,username',
            ],
            'password' => ['required', 'string', 'min:8'],
            'is_owner' => ['required', 'boolean'],
            'owner_role' => ['nullable', Rule::in(['primary_owner', 'co_owner'])],
            'is_occupant' => ['required', 'integer', Rule::in([0, 1])],
            'resident_role' => ['nullable', Rule::in([
                'primary_resident', 'family_member', 'co_resident', 'tenant', 'caretaker',
            ])],
            'nib_shm' => ['nullable', 'string', 'max:60'],
        ], [
            'phone.required_without' => 'Isi minimal Nomor WhatsApp atau Username untuk warga tersebut.',
            'username.required_without' => 'Isi minimal Username atau Nomor WhatsApp untuk warga tersebut.',
            'phone.regex' => 'Nomor WhatsApp harus berupa angka 8–20 digit.',
            'username.regex' => 'Username minimal 3 karakter, wajib mengandung huruf, dan hanya boleh huruf kecil, angka, titik (.), atau garis bawah (_).',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar di akun warga lain.',
            'username.unique' => 'Username ini sudah digunakan warga lain.',
        ]);

        $isOwner = (bool) $validated['is_owner'];
        $isOccupant = (int) $validated['is_occupant'] === 1 ? 1 : 0;

        if (! $isOwner && $isOccupant === 0) {
            return response()->json([
                'message' => 'Centang minimal satu peran: Pemilik Kavling, Penghuni Kavling, atau keduanya.',
            ], 422);
        }

        $unit = Unit::where('code', $validated['unit_code'])->firstOrFail();

        if ($unit->unit_type === 'fasum') {
            return response()->json(['message' => 'Unit fasilitas umum tidak dapat didaftarkan sebagai hunian warga.'], 422);
        }

        $newUser = DB::transaction(function () use ($validated, $unit, $actor, $isOwner, $isOccupant) {
            $syntheticIdentifier = $validated['phone'] ?: $validated['username'];
            $ownerRole = $isOwner ? ($validated['owner_role'] ?? 'primary_owner') : null;
            $residentRole = $isOccupant === 1 ? ($validated['resident_role'] ?? 'primary_resident') : null;
            $nibShm = $isOwner && ! empty($validated['nib_shm']) ? strtoupper(trim($validated['nib_shm'])) : null;
            $ownershipStatus = ! $isOwner ? 'none' : ($nibShm ? 'verified_shm' : 'unverified_claim');

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $syntheticIdentifier . '@ppmt.local',
                'password' => Hash::make($validated['password']),
            ]);

            $user->profile()->create([
                'phone' => $validated['phone'],
                'global_role' => 'warga_ppmt',
                'is_verified' => true,
                'claimed_at' => now(),
                'is_ownership_doc_verified' => $ownershipStatus === 'verified_shm',
                'privacy_settings' => [
                    'show_phone' => false,
                    'show_ownership' => false,
                    'show_full_name' => false,
                ],
            ]);

            $membership = $user->unitMemberships()->create([
                'unit_id' => $unit->id,
                'is_owner' => $isOwner,
                'owner_role' => $ownerRole,
                'is_occupant' => $isOccupant,
                'resident_role' => $residentRole,
                'ownership_verification_status' => $ownershipStatus,
                'nib_shm_encrypted' => $nibShm,
                'ownership_verified_at' => $ownershipStatus === 'verified_shm' ? now() : null,
                'ownership_verified_by_user_id' => $ownershipStatus === 'verified_shm' ? $actor->id : null,
                'entity_type' => $isOwner ? 'owner' : 'resident',
                'sub_role' => $isOwner ? $ownerRole : $residentRole,
                'is_primary_contact' => $ownerRole === 'primary_owner' || $residentRole === 'primary_resident',
                'is_approved' => true,
            ]);

            if ($ownershipStatus === 'verified_shm') {
                $roleInfo = $actor->resolveVerifierRoleForUnit($unit);
                OwnershipVerification::create([
                    'unit_membership_id' => $membership->id,
                    'user_id' => $actor->id,
                    'role_code' => $roleInfo['role_code'],
                    'role_label' => $roleInfo['role_label'],
                    'verified_at' => now(),
                ]);
            }

            VerificationVoucher::create([
                'target_user_id' => $user->id,
                'unit_id' => $unit->id,
                'voucher_user_id' => $actor->id,
                'method' => 'in_person_vouch',
            ]);

            if ($isOccupant === 1 && ($unit->occupancy_status === 'unclaimed' || $unit->occupancy_status === 'pending')) {
                $unit->update([
                    'occupancy_status' => $residentRole === 'tenant' ? 'rented' : 'occupied',
                ]);
            }

            ActivityLogger::record(
                domain: 'kependudukan',
                action: 'resident.assisted_register',
                summary: "Mendaftarkan warga {$user->name} pada Kavling {$unit->code}",
                subject: $membership,
                actor: $actor,
                roleSnapshot: $this->roleSnapshot($actor),
                after: [
                    'user_id' => $user->id,
                    'unit_code' => $unit->code,
                    'is_owner' => $isOwner,
                    'is_occupant' => $isOccupant,
                    'ownership_verification_status' => $ownershipStatus,
                    'has_nib_shm' => (bool) $nibShm,
                ],
            );

            return $user;
        });

        return response()->json([
            'message' => "Warga {$newUser->name} berhasil didaftarkan dan langsung aktif pada Kavling {$unit->code}.",
            'data' => [
                'user_id' => $newUser->id,
                'name' => $newUser->name,
                'unit_code' => $unit->code,
            ],
        ], 201);
    }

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

    public function updateVoterRegistryUnit(Request $request, string $unit_code): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Perubahan data pendataan pemilih dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canManageVoterRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur ini khusus untuk Tim Formatur bagian Pendataan Pemilih.',
            ], 403);
        }

        $unit = Unit::where('code', $unit_code)->firstOrFail();

        if ($unit->unit_type === 'fasum') {
            return response()->json([
                'message' => 'Unit fasilitas umum tidak termasuk objek pendataan pemilih.',
            ], 422);
        }

        $request->merge([
            'members' => collect($request->input('members', []))->map(function ($m) {
                $arr = is_array($m) ? $m : [];

                return array_merge($arr, [
                    'is_occupant' => $this->normalizeOccupantValue($arr['is_occupant'] ?? null),
                ]);
            })->all(),
            'new_members' => collect($request->input('new_members', []))->map(function ($m) {
                $arr = is_array($m) ? $m : [];
                $phone = isset($arr['phone']) && trim((string) $arr['phone']) !== '' ? trim((string) $arr['phone']) : null;
                $username = isset($arr['username']) && trim((string) $arr['username']) !== '' ? strtolower(trim((string) $arr['username'])) : null;

                return array_merge($arr, [
                    'phone' => $phone,
                    'username' => $username,
                    'is_occupant' => $this->normalizeOccupantValue($arr['is_occupant'] ?? null),
                ]);
            })->all(),
        ]);

        $validated = $request->validate([
            'occupancy_status' => ['required', Rule::in(['unclaimed', 'pending', 'occupied', 'rented'])],
            'members' => ['present', 'array'],
            'members.*.membership_id' => ['required', 'integer'],
            'members.*.name' => ['required', 'string', 'max:150'],
            'members.*.phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'members.*.is_owner' => ['required', 'boolean'],
            'members.*.owner_role' => ['nullable', Rule::in(['primary_owner', 'co_owner'])],
            'members.*.is_occupant' => ['required', 'integer', Rule::in([0, 1])],
            'members.*.resident_role' => ['nullable', Rule::in([
                'primary_resident', 'family_member', 'co_resident', 'tenant', 'caretaker',
            ])],
            'members.*.is_primary_contact' => ['required', 'boolean'],
            'members.*.is_approved' => ['required', 'boolean'],
            'members.*.valid_until' => ['nullable', 'date'],

            'new_members' => ['sometimes', 'array'],
            'new_members.*.name' => ['required', 'string', 'max:150'],
            'new_members.*.phone' => ['nullable', 'required_without:new_members.*.username', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'new_members.*.username' => ['nullable', 'required_without:new_members.*.phone', 'string', 'max:40', 'regex:/^(?=.*[a-z])[a-z0-9._]{3,40}$/'],
            'new_members.*.is_owner' => ['required', 'boolean'],
            'new_members.*.owner_role' => ['nullable', Rule::in(['primary_owner', 'co_owner'])],
            'new_members.*.is_occupant' => ['required', 'integer', Rule::in([0, 1])],
            'new_members.*.resident_role' => ['nullable', Rule::in([
                'primary_resident', 'family_member', 'co_resident', 'tenant', 'caretaker',
            ])],
            'new_members.*.is_primary_contact' => ['required', 'boolean'],
            'new_members.*.is_approved' => ['required', 'boolean'],
            'new_members.*.valid_until' => ['nullable', 'date'],
        ], [
            'members.*.name.required' => 'Nama warga tidak boleh kosong.',
            'members.*.phone.regex' => 'Nomor WhatsApp harus berupa angka 8–20 digit.',
            'new_members.*.name.required' => 'Nama lengkap warga baru wajib diisi.',
            'new_members.*.phone.required_without' => 'Isi minimal Nomor WhatsApp atau Username untuk warga baru.',
            'new_members.*.username.required_without' => 'Isi minimal Username atau Nomor WhatsApp untuk warga baru.',
            'new_members.*.phone.regex' => 'Nomor WhatsApp warga baru harus berupa angka 8–20 digit.',
            'new_members.*.username.regex' => 'Username minimal 3 karakter, wajib huruf kecil, angka, titik (.), atau garis bawah (_).',
        ]);

        foreach ($validated['members'] as $idx => $item) {
            $itemOccupant = (int) $item['is_occupant'] === 1 ? 1 : 0;
            if (! $item['is_owner'] && $itemOccupant === 0) {
                return response()->json([
                    'message' => 'Warga #' . ($idx + 1) . ' minimal harus berstatus Pemilik atau Penghuni kavling.',
                ], 422);
            }
        }

        foreach ($validated['new_members'] ?? [] as $idx => $newItem) {
            $newOccupant = (int) $newItem['is_occupant'] === 1 ? 1 : 0;
            if (! $newItem['is_owner'] && $newOccupant === 0) {
                return response()->json([
                    'message' => 'Warga baru #' . ($idx + 1) . ' minimal harus berstatus Pemilik atau Penghuni kavling.',
                ], 422);
            }
        }

        try {
            $addedCount = 0;
            $beforeUnitStatus = $unit->occupancy_status;

            DB::transaction(function () use ($unit, $validated, $actor, &$addedCount) {
                $unit->update([
                    'occupancy_status' => $validated['occupancy_status'],
                ]);

                foreach ($validated['members'] as $item) {
                    $membership = UnitMembership::where('id', $item['membership_id'])
                        ->where('unit_id', $unit->id)
                        ->with('user.profile')
                        ->firstOrFail();

                    $cleanPhone = isset($item['phone']) && trim((string) $item['phone']) !== ''
                        ? trim((string) $item['phone'])
                        : null;

                    if ($cleanPhone !== null) {
                        $duplicatePhone = ResidentProfile::where('phone', $cleanPhone)
                            ->where('user_id', '!=', $membership->user_id)
                            ->exists();

                        if ($duplicatePhone) {
                            throw new \RuntimeException("Nomor WhatsApp {$cleanPhone} sudah terdaftar pada warga lain.");
                        }
                    }

                    $membership->user->update([
                        'name' => trim($item['name']),
                    ]);

                    if ($membership->user->profile) {
                        $membership->user->profile->update([
                            'phone' => $cleanPhone,
                        ]);
                    }

                    $isOwner = (bool) $item['is_owner'];
                    $isOccupant = (int) $item['is_occupant'] === 1 ? 1 : 0;
                    $ownerRole = $isOwner ? ($item['owner_role'] ?: 'primary_owner') : null;
                    $residentRole = $isOccupant === 1 ? ($item['resident_role'] ?: 'primary_resident') : null;

                    $membership->update([
                        'is_owner' => $isOwner,
                        'owner_role' => $ownerRole,
                        'is_occupant' => $isOccupant,
                        'resident_role' => $residentRole,
                        'entity_type' => $isOwner ? 'owner' : 'resident',
                        'sub_role' => $isOwner ? $ownerRole : $residentRole,
                        'is_primary_contact' => (bool) $item['is_primary_contact'],
                        'is_approved' => (bool) $item['is_approved'],
                        'valid_until' => $isOccupant === 1 ? ($item['valid_until'] ?? null) : null,
                    ]);
                }

                foreach ($validated['new_members'] ?? [] as $newItem) {
                    $phone = $newItem['phone'] ?? null;
                    $username = $newItem['username'] ?? null;

                    $existingUser = null;
                    if ($phone) {
                        $profileMatch = ResidentProfile::where('phone', $phone)->first();
                        if ($profileMatch) {
                            $existingUser = User::find($profileMatch->user_id);
                        }
                    }
                    if (! $existingUser && $username) {
                        $existingUser = User::where('username', $username)->first();
                    }

                    $isOwner = (bool) $newItem['is_owner'];
                    $isOccupant = (int) $newItem['is_occupant'] === 1 ? 1 : 0;
                    $ownerRole = $isOwner ? ($newItem['owner_role'] ?: 'primary_owner') : null;
                    $residentRole = $isOccupant === 1 ? ($newItem['resident_role'] ?: 'primary_resident') : null;

                    if (! $existingUser) {
                        $syntheticIdentifier = $phone ?: $username;
                        $existingUser = User::create([
                            'name' => trim($newItem['name']),
                            'username' => $username,
                            'email' => $syntheticIdentifier . '@ppmt.local',
                            'password' => Hash::make('ppmt12345'),
                        ]);

                        $existingUser->profile()->create([
                            'phone' => $phone,
                            'global_role' => 'warga_ppmt',
                            'is_verified' => true,
                            'claimed_at' => null,
                            'is_ownership_doc_verified' => false,
                            'privacy_settings' => [
                                'show_phone' => false,
                                'show_ownership' => false,
                                'show_full_name' => false,
                            ],
                        ]);
                    }

                    $alreadyInUnit = UnitMembership::where('unit_id', $unit->id)
                        ->where('user_id', $existingUser->id)
                        ->exists();

                    if ($alreadyInUnit) {
                        throw new \RuntimeException("{$existingUser->name} sudah tercatat pada Kavling {$unit->code}.");
                    }

                    $existingUser->unitMemberships()->create([
                        'unit_id' => $unit->id,
                        'is_owner' => $isOwner,
                        'owner_role' => $ownerRole,
                        'is_occupant' => $isOccupant,
                        'resident_role' => $residentRole,
                        'ownership_verification_status' => $isOwner ? 'unverified_claim' : 'none',
                        'entity_type' => $isOwner ? 'owner' : 'resident',
                        'sub_role' => $isOwner ? $ownerRole : $residentRole,
                        'is_primary_contact' => (bool) $newItem['is_primary_contact'],
                        'is_approved' => (bool) $newItem['is_approved'],
                        'valid_until' => $isOccupant === 1 ? ($newItem['valid_until'] ?? null) : null,
                    ]);

                    VerificationVoucher::create([
                        'target_user_id' => $existingUser->id,
                        'unit_id' => $unit->id,
                        'voucher_user_id' => $actor->id,
                        'method' => 'in_person_vouch',
                    ]);

                    $addedCount++;
                }
            });

            ActivityLogger::record(
                domain: 'kependudukan',
                action: 'voter_registry.update_unit',
                summary: "Memperbarui pendataan Kavling {$unit->code} (" . count($validated['members']) . " anggota, +{$addedCount} baru)",
                subject: $unit,
                actor: $actor,
                roleSnapshot: $this->roleSnapshot($actor),
                before: ['occupancy_status' => $beforeUnitStatus],
                after: [
                    'occupancy_status' => $validated['occupancy_status'],
                    'updated_members_count' => count($validated['members']),
                    'added_members_count' => $addedCount,
                ],
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Data pendataan pemilih & hunian Kavling {$unit->code} berhasil diperbarui.",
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
            summary: "Menetapkan " . ($membership->user?->name ?? 'Warga') . " sebagai wakil Kavling {$membership->unit->code}",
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
            summary: "Mengeluarkan " . ($targetUser?->name ?? "user #{$membership->user_id}") . " dari Kavling {$unit->code}",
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

    public function unassignedResidents(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif yang dapat melihat daftar warga tanpa kavling.',
            ], 403);
        }

        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->whereDoesntHave('unitMemberships')
            ->with([
                'profile:id,user_id,phone,is_verified,claimed_at',
                'governanceRoles' => fn ($query) => $query->where(function ($sub) {
                    $sub->whereNull('is_active')->orWhere('is_active', true);
                }),
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhereHas('profile', fn ($p) => $p->where('phone', 'like', "%{$q}%"));
                });
            })
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $roles = $u->governanceRoles->pluck('display_label')->filter()->values()->all();

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'phone' => $u->profile?->phone ?? '',
                    'contact' => $u->profile?->phone ?: ($u->username ? '@' . $u->username : '-'),
                    'is_verified' => (bool) $u->profile?->is_verified,
                    'is_claimed' => $u->profile?->claimed_at !== null,
                    'has_governance_role' => count($roles) > 0,
                    'governance_roles' => $roles,
                    'created_at' => $u->created_at?->format('d M Y'),
                ];
            })
            ->values();

        return response()->json([
            'data' => $users,
        ]);
    }

    public function assignUnassignedResidentUnit(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Penetapan kavling dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->canViewOccupancyRegistry()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus aktif yang dapat menetapkan kavling.',
            ], 403);
        }

        $request->merge([
            'is_occupant' => $this->normalizeOccupantValue($request->input('is_occupant')),
        ]);

        $validated = $request->validate([
            'unit_code' => ['required', 'string', 'exists:units,code'],
            'is_owner' => ['required', 'boolean'],
            'owner_role' => ['nullable', Rule::in(['primary_owner', 'co_owner'])],
            'is_occupant' => ['required', 'integer', Rule::in([0, 1])],
            'resident_role' => ['nullable', Rule::in([
                'primary_resident', 'family_member', 'co_resident', 'tenant', 'caretaker',
            ])],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'is_approved' => ['sometimes', 'boolean'],
        ]);

        $isOwner = (bool) $validated['is_owner'];
        $isOccupant = (int) $validated['is_occupant'] === 1 ? 1 : 0;

        if (! $isOwner && $isOccupant === 0) {
            return response()->json([
                'message' => 'Pilih minimal satu peran: Pemilik Kavling atau Penghuni Kavling.',
            ], 422);
        }

        $unit = Unit::where('code', $validated['unit_code'])->firstOrFail();

        if ($unit->unit_type === 'fasum') {
            return response()->json([
                'message' => 'Unit fasilitas umum tidak dapat ditetapkan sebagai hunian warga.',
            ], 422);
        }

        if (! $actor->canVouchUnit($unit) && ! $actor->hasCentralOccupancyAccess()) {
            return response()->json([
                'message' => 'Anda tidak memiliki cakupan wilayah untuk menetapkan kavling ini.',
            ], 403);
        }

        $ownerRole = $isOwner ? ($validated['owner_role'] ?? 'primary_owner') : null;
        $residentRole = $isOccupant === 1 ? ($validated['resident_role'] ?? 'primary_resident') : null;
        $isApproved = array_key_exists('is_approved', $validated) ? (bool) $validated['is_approved'] : true;

        $membership = DB::transaction(function () use (
            $user,
            $unit,
            $actor,
            $validated,
            $isOwner,
            $ownerRole,
            $isOccupant,
            $residentRole,
            $isApproved
        ) {
            $hasExistingPrimary = UnitMembership::where('unit_id', $unit->id)
                ->where('is_primary_contact', true)
                ->exists();

            $setPrimary = array_key_exists('is_primary_contact', $validated)
                ? (bool) $validated['is_primary_contact']
                : ! $hasExistingPrimary;

            if ($setPrimary) {
                UnitMembership::where('unit_id', $unit->id)->update(['is_primary_contact' => false]);
            }

            $membership = UnitMembership::updateOrCreate(
                [
                    'unit_id' => $unit->id,
                    'user_id' => $user->id,
                    'entity_type' => $isOwner ? 'owner' : 'resident',
                ],
                [
                    'sub_role' => $isOwner ? $ownerRole : $residentRole,
                    'is_owner' => $isOwner,
                    'owner_role' => $ownerRole,
                    'is_occupant' => $isOccupant,
                    'resident_role' => $residentRole,
                    'ownership_verification_status' => $isOwner ? 'unverified_claim' : 'none',
                    'is_primary_contact' => $setPrimary,
                    'is_approved' => $isApproved,
                ]
            );

            VerificationVoucher::firstOrCreate(
                [
                    'target_user_id' => $user->id,
                    'unit_id' => $unit->id,
                ],
                [
                    'voucher_user_id' => $actor->id,
                    'method' => 'in_person_vouch',
                ]
            );

            if ($isOccupant === 1 && in_array($unit->occupancy_status, ['unclaimed', 'pending'], true)) {
                $unit->update([
                    'occupancy_status' => $residentRole === 'tenant' ? 'rented' : 'occupied',
                ]);
            }

            return $membership;
        });

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'unassigned_resident.assign_unit',
            summary: "Menetapkan warga {$user->name} ke Kavling {$unit->code}",
            subject: $membership,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: ['unit_memberships_count' => 0],
            after: [
                'membership_id' => $membership->id,
                'unit_code' => $unit->code,
                'is_owner' => $isOwner,
                'is_occupant' => $isOccupant,
                'is_primary_contact' => (bool) $membership->is_primary_contact,
            ],
        );

        return response()->json([
            'message' => "Warga {$user->name} berhasil ditetapkan ke Kavling {$unit->code}.",
        ]);
    }

    public function destroyUnassignedResident(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        if ($this->isImpersonationToken($actor->currentAccessToken())) {
            return response()->json([
                'message' => 'Penghapusan akun dilarang dilakukan menggunakan sesi pinjam akun.',
            ], 403);
        }

        if (! $actor->isGlobalGovernor()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pengurus pusat/admin yang dapat menghapus akun warga tanpa kavling.',
            ], 403);
        }

        if ((int) $user->id === (int) $actor->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        $membershipCount = UnitMembership::where('user_id', $user->id)->count();
        if ($membershipCount > 0) {
            return response()->json([
                'message' => "Akun {$user->name} masih memiliki {$membershipCount} keanggotaan kavling. Keluarkan dari kavling terlebih dahulu.",
            ], 422);
        }

        $hasActiveGovernanceRole = UserGovernanceRole::where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', true);
            })
            ->exists();

        if ($hasActiveGovernanceRole) {
            return response()->json([
                'message' => "Akun {$user->name} masih memegang jabatan pengurus aktif. Cabut jabatan terlebih dahulu sebelum menghapus akun.",
            ], 422);
        }

        $user->loadMissing('profile');

        $before = [
            'user_id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'phone' => $user->profile?->phone,
            'is_verified' => (bool) $user->profile?->is_verified,
        ];

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        ActivityLogger::record(
            domain: 'kependudukan',
            action: 'unassigned_resident.delete_account',
            summary: "Menghapus akun warga tanpa kavling: {$before['name']} (#{$before['user_id']})",
            subject: $actor,
            actor: $actor,
            roleSnapshot: $this->roleSnapshot($actor),
            before: $before,
            after: ['deleted' => true],
        );

        return response()->json([
            'message' => "Akun {$before['name']} berhasil dihapus.",
        ]);
    }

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