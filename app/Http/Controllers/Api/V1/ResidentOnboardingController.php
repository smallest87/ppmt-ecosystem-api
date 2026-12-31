<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\OwnershipVerification;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use App\Models\UserGovernanceRole;
use App\Models\VerificationVoucher;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ResidentOnboardingController extends Controller
{
    use HandlesGovernanceContext;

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
}