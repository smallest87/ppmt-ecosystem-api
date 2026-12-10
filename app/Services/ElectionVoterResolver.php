<?php

namespace App\Services;

use App\Models\Election;
use App\Models\ElectionUnitVoter;
use App\Models\Unit;
use App\Models\UnitMembership;
use Illuminate\Support\Facades\DB;

class ElectionVoterResolver
{
    /**
     * Mencari keanggotaan sah yang berhak mewakili unit/kavling.
     *
     * @return array{
     *   membership: ?UnitMembership,
     *   conflict_count: int
     * }
     */
    public function resolvePrimaryMembershipForUnit(Unit $unit): array
    {
        if ($unit->unit_type === 'fasum') {
            return [
                'membership' => null,
                'conflict_count' => 0,
            ];
        }

        $today = now()->toDateString();

        $primaries = UnitMembership::query()
            ->where('unit_id', $unit->id)
            ->where('is_approved', true)
            ->where('is_primary_contact', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $today);
            })
            ->whereHas('user.profile', fn ($q) => $q->where('is_verified', true))
            ->orderByDesc('is_owner')
            ->orderBy('id')
            ->get();

        if ($primaries->isEmpty()) {
            return [
                'membership' => null,
                'conflict_count' => 0,
            ];
        }

        return [
            'membership' => $primaries->first(),
            'conflict_count' => $primaries->count() > 1 ? $primaries->count() : 0,
        ];
    }

    /**
     * Sinkronisasi daftar hak suara per kavling untuk sebuah sesi pemilihan.
     * Jika kavling sudah memilih (has_voted = true), voter_user_id tidak ditimpa
     * demi menjaga konsistensi audit hak suara yang sudah terpakai.
     */
    public function syncUnitVotersForElection(Election $election): array
    {
        $units = Unit::query()
            ->where('unit_type', '!=', 'fasum')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $summary = [
            'total_units' => $units->count(),
            'assigned_voters' => 0,
            'unassigned_units' => 0,
            'primary_conflicts' => [],
        ];

        DB::transaction(function () use ($election, $units, &$summary) {
            foreach ($units as $unit) {
                $resolved = $this->resolvePrimaryMembershipForUnit($unit);

                if ($resolved['conflict_count'] > 1) {
                    $summary['primary_conflicts'][] = [
                        'unit_code' => $unit->code,
                        'primary_count' => $resolved['conflict_count'],
                    ];
                }

                $voterUserId = $resolved['membership']?->user_id;

                if ($voterUserId) {
                    $summary['assigned_voters']++;
                } else {
                    $summary['unassigned_units']++;
                }

                $existing = ElectionUnitVoter::where('election_id', $election->id)
                    ->where('unit_id', $unit->id)
                    ->first();

                if (! $existing) {
                    ElectionUnitVoter::create([
                        'election_id' => $election->id,
                        'unit_id' => $unit->id,
                        'voter_user_id' => $voterUserId,
                        'has_voted' => false,
                    ]);
                } elseif (! $existing->has_voted) {
                    $existing->update([
                        'voter_user_id' => $voterUserId,
                    ]);
                }
            }
        });

        return $summary;
    }
}