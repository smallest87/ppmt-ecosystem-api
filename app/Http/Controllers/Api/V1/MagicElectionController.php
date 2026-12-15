<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AccountAuditLog;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionUnitVoter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MagicElectionController extends Controller
{
    private function resolveVoterByMagicToken(string $plainToken): ?ElectionUnitVoter
    {
        $cleanToken = trim($plainToken);
        if ($cleanToken === '' || strlen($cleanToken) < 24) {
            return null;
        }

        $tokenHash = hash('sha256', $cleanToken);

        return ElectionUnitVoter::query()
            ->with([
                'election.candidates',
                'unit:id,code,block,zone',
                'voterUser:id,name',
                'voterUser.profile:user_id,display_name',
            ])
            ->where('magic_token_hash', $tokenHash)
            ->first();
    }

    /**
     * Memeriksa validitas Link Ajaib & memuat data surat suara tanpa wajib login.
     * Endpoint: GET /api/v1/elections/magic/{token}
     */
    public function show(string $token): JsonResponse
    {
        $unitVoter = $this->resolveVoterByMagicToken($token);

        if (! $unitVoter || ! $unitVoter->election) {
            return response()->json([
                'message' => 'Tautan undangan pemungutan suara tidak valid, sudah digunakan, atau telah dicabut panitia.',
            ], 404);
        }

        $election = $unitVoter->election;

        if ($unitVoter->magic_token_expires_at && now()->gt($unitVoter->magic_token_expires_at)) {
            return response()->json([
                'message' => 'Masa berlaku tautan undangan pemungutan suara ini telah berakhir.',
            ], 410);
        }

        $representativeName = $unitVoter->voterUser?->profile?->display_name
            ?: $unitVoter->voterUser?->name
            ?: 'Perwakilan Sah Kavling';

        $totalEligibleUnits = ElectionUnitVoter::where('election_id', $election->id)
            ->whereNotNull('voter_user_id')
            ->count();
        $totalVotedUnits = ElectionUnitVoter::where('election_id', $election->id)
            ->where('has_voted', true)
            ->count();

        return response()->json([
            'data' => [
                'election' => [
                    'id' => $election->id,
                    'title' => $election->title,
                    'description' => $election->description,
                    'status' => $election->status,
                    'allow_online' => (bool) $election->allow_online,
                    'is_currently_open' => $election->isCurrentlyOpen(),
                    'starts_at' => $election->starts_at?->format('d M Y H:i') . ($election->starts_at ? ' WIB' : ''),
                    'ends_at' => $election->ends_at?->format('d M Y H:i') . ($election->ends_at ? ' WIB' : ''),
                ],
                'voter' => [
                    'unit_code' => $unitVoter->unit?->code ?? '-',
                    'zone' => $unitVoter->unit?->zone,
                    'representative_name' => $representativeName,
                    'has_voted' => (bool) $unitVoter->has_voted,
                    'voted_at' => $unitVoter->voted_at?->format('d M Y H:i') . ($unitVoter->voted_at ? ' WIB' : ''),
                    'expires_at' => $unitVoter->magic_token_expires_at?->format('d M Y H:i') . ($unitVoter->magic_token_expires_at ? ' WIB' : ''),
                ],
                'participation' => [
                    'eligible_units' => $totalEligibleUnits,
                    'voted_units' => $totalVotedUnits,
                ],
                'candidates' => $election->candidates->map(fn (ElectionCandidate $c) => [
                    'id' => $c->id,
                    'number' => $c->number,
                    'name' => $c->name,
                    'photo_path' => $c->photo_path,
                    'vision_mission' => $c->vision_mission,
                ])->values(),
            ],
        ]);
    }

    /**
     * Mengirim suara sah melalui Link Ajaib (sekali pakai, langsung hangus setelah submit).
     * Endpoint: POST /api/v1/elections/magic/{token}/vote
     */
    public function castVote(Request $request, string $token): JsonResponse
    {
        $cleanToken = trim($token);
        if ($cleanToken === '' || strlen($cleanToken) < 24) {
            return response()->json([
                'message' => 'Tautan undangan pemungutan suara tidak valid.',
            ], 404);
        }

        $validated = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
        ], [
            'candidate_id.required' => 'Pilih salah satu kandidat terlebih dahulu.',
        ]);

        $tokenHash = hash('sha256', $cleanToken);

        try {
            $result = DB::transaction(function () use ($tokenHash, $validated) {
                $unitVoter = ElectionUnitVoter::with(['election', 'unit:id,code', 'voterUser:id,name'])
                    ->where('magic_token_hash', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                if (! $unitVoter || ! $unitVoter->election) {
                    throw new \RuntimeException('Tautan undangan tidak valid, sudah digunakan, atau telah dicabut panitia.');
                }

                $election = $unitVoter->election;

                if (! $election->isCurrentlyOpen()) {
                    throw new \RuntimeException('Pemungutan suara daring saat ini belum dibuka atau sudah berakhir.');
                }

                if ($unitVoter->magic_token_expires_at && now()->gt($unitVoter->magic_token_expires_at)) {
                    throw new \RuntimeException('Masa berlaku tautan undangan pemungutan suara ini telah berakhir.');
                }

                if ($unitVoter->has_voted) {
                    throw new \RuntimeException("Hak suara untuk Kavling {$unitVoter->unit?->code} sudah digunakan sebelumnya.");
                }

                $candidateExists = ElectionCandidate::where('id', $validated['candidate_id'])
                    ->where('election_id', $election->id)
                    ->exists();

                if (! $candidateExists) {
                    throw new \RuntimeException('Kandidat tidak terdaftar pada sesi pemilihan ini.');
                }

                // 1. Catat surat suara secara anonim
                ElectionBallot::create([
                    'election_id' => $election->id,
                    'candidate_id' => $validated['candidate_id'],
                    'channel' => 'online',
                    'created_at' => now(),
                ]);

                // 2. Kunci hak suara kavling & hanguskan seluruh token (magic maupun reguler)
                $unitVoter->update([
                    'voting_mode' => 'online',
                    'is_present' => true,
                    'attended_at' => $unitVoter->attended_at ?? now(),
                    'has_voted' => true,
                    'voted_at' => now(),
                    'voted_by_user_id' => $unitVoter->voter_user_id,
                    'access_token_hash' => null,
                    'token_expires_at' => null,
                    'magic_token_hash' => null,
                    'magic_token_expires_at' => null,
                ]);

                return [
                    'election_title' => $election->title,
                    'unit_code' => $unitVoter->unit?->code ?? '-',
                    'voter_user_id' => $unitVoter->voter_user_id,
                ];
            });

            if (! empty($result['voter_user_id'])) {
                AccountAuditLog::create([
                    'target_user_id' => $result['voter_user_id'],
                    'actor_user_id' => $result['voter_user_id'],
                    'action' => 'election_magic_link_vote_cast',
                    'reason' => "Menggunakan hak suara melalui Link Ajaib untuk Kavling {$result['unit_code']} pada '{$result['election_title']}'.",
                    'ip_address' => $request->ip(),
                ]);
            }

            return response()->json([
                'message' => "Terima kasih! Suara sah untuk Kavling {$result['unit_code']} telah tercatat secara rahasia.",
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}