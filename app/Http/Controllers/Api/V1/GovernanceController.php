<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use App\Models\VerificationVoucher;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class GovernanceController extends Controller
{
    use HandlesGovernanceContext;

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
}