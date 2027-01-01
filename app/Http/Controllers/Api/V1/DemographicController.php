<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesGovernanceContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemographicController extends Controller
{
    use HandlesGovernanceContext;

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

        $pyramidKeys = [
            '0_4', '5_9', '10_14', '15_19', '20_24', '25_29', '30_34',
            '35_39', '40_44', '45_49', '50_54', '55_59', '60_64', '65_69',
            '70_74', '75_plus', 'unknown',
        ];
        $pyramid5Yr = array_fill_keys($pyramidKeys, ['male' => 0, 'female' => 0, 'unknown' => 0]);

        $healthKeys = [
            'batita_0_2', 'balita_0_4', 'anak_5_11', 'remaja_12_17',
            'dewasa_18_59', 'lansia_60_plus', 'unknown',
        ];
        $healthGroups = array_fill_keys($healthKeys, ['male' => 0, 'female' => 0, 'unknown' => 0]);

        $generationKeys = [
            'pre_boomer', 'baby_boomer', 'gen_x', 'milenial',
            'gen_z', 'post_gen_z', 'unknown',
        ];
        $generationsBps = array_fill_keys($generationKeys, ['male' => 0, 'female' => 0, 'unknown' => 0]);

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
                $uid = (int) $m->user_id;
                if ($uid <= 0) {
                    continue;
                }

                $isOwner = (bool) ($m->is_owner ?? ($m->entity_type === 'owner'));
                $occFlag = $this->normalizeOccupantValue($m->is_occupant);
                $profile = $m->user?->profile;
                $gender = $profile?->gender;
                $genderNorm = in_array($gender, ['male', 'female'], true) ? $gender : 'unknown';
                $birthDateStr = $this->formatBirthDate($profile?->birth_date);
                $ageYears = $this->calculateAgeYears($birthDateStr);
                $ageBucket = $this->ageGroupKey($ageYears);
                $pyramidKey = $this->pyramid5YearKey($ageYears);
                $healthBuckets = $this->healthGroupKeys($ageYears);
                $genKey = $this->bpsGenerationKey($birthDateStr);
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

                $blockMap[$blockKey]['unique_user_ids'][$uid] = true;
                $zoneMap[$zoneKey]['unique_user_ids'][$uid] = true;

                if (! isset($uniqueUsers[$uid])) {
                    $uniqueUsers[$uid] = [
                        'gender' => $genderNorm,
                        'age_bucket' => $ageBucket,
                        'pyramid_key' => $pyramidKey,
                        'health_buckets' => $healthBuckets,
                        'gen_key' => $genKey,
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
            $g = $u['gender'];
            $genderUnique[$g]++;
            $ageGroups[$u['age_bucket']]++;
            $ageGenderUnique[$u['age_bucket']][$g]++;

            if (isset($pyramid5Yr[$u['pyramid_key']])) {
                $pyramid5Yr[$u['pyramid_key']][$g]++;
            }

            foreach ($u['health_buckets'] as $hb) {
                if (isset($healthGroups[$hb])) {
                    $healthGroups[$hb][$g]++;
                }
            }

            if (isset($generationsBps[$u['gen_key']])) {
                $generationsBps[$u['gen_key']][$g]++;
            }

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
                'pyramid_5yr' => $pyramid5Yr,
                'health_groups' => $healthGroups,
                'generations_bps' => $generationsBps,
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