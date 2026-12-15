<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AccountAuditLog;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionUnitVoter;
use App\Models\UnitMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class OnlineElectionController extends Controller
{
    private function isImpersonationToken($token): bool
    {
        if (! $token) {
            return false;
        }

        return str_starts_with((string) $token->name, 'impersonated-by:')
            || in_array('impersonated', $token->abilities ?? [], true);
    }

    /**
     * Mengambil sesi pemilihan aktif/terpilih & memeriksa hak suara kavling milik user yang login.
     * Endpoint: GET /api/v1/elections/online/status
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($this->isImpersonationToken($user->currentAccessToken())) {
            return response()->json([
                'message' => 'Panel pemungutan suara tidak dapat diakses melalui sesi bantuan teknis (impersonation).',
                'code' => 'IMPERSONATION_FORBIDDEN',
            ], 403);
        }

        $orderedElectionsQuery = Election::query()
            ->whereIn('status', ['open', 'draft', 'closed'])
            ->orderByRaw("
                CASE
                    WHEN status = 'open' THEN 1
                    WHEN status = 'draft' AND EXISTS (
                        SELECT 1 FROM election_unit_voters WHERE election_unit_voters.election_id = elections.id
                    ) THEN 2
                    WHEN status = 'closed' THEN 3
                    ELSE 4
                END
            ")
            ->latest('id');

        $availableElections = (clone $orderedElectionsQuery)
            ->get(['id', 'title', 'status', 'allow_online', 'starts_at', 'ends_at']);

        $requestedElectionId = $request->query('election_id');
        $election = null;

        if ($requestedElectionId !== null && $requestedElectionId !== '') {
            $election = Election::query()
                ->with('candidates')
                ->whereIn('status', ['open', 'draft', 'closed'])
                ->where('id', (int) $requestedElectionId)
                ->first();
        }

        if (! $election) {
            $election = (clone $orderedElectionsQuery)
                ->with('candidates')
                ->first();
        }

        if (! $election) {
            return response()->json([
                'data' => [
                    'has_election' => false,
                    'elections' => [],
                    'message' => 'Belum ada agenda pemungutan suara yang dijadwalkan.',
                ],
            ]);
        }

        // Cari seluruh kavling aktif di mana user ini tercatat sebagai anggota terverifikasi
        $today = now()->toDateString();
        $activeMemberships = UnitMembership::query()
            ->with(['unit:id,code,block,zone,unit_type'])
            ->where('user_id', $user->id)
            ->where('is_approved', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $today);
            })
            ->whereHas('unit', fn ($q) => $q->where('unit_type', '!=', 'fasum'))
            ->get();

        $unitIds = $activeMemberships->pluck('unit_id')->unique()->values();

        // Ambil data hak pilih per kavling pada pemilihan ini
        $unitVoters = ElectionUnitVoter::query()
            ->with([
                'unit:id,code,block,zone',
                'voterUser:id,name',
                'voterUser.profile:user_id,display_name',
            ])
            ->where('election_id', $election->id)
            ->whereIn('unit_id', $unitIds)
            ->get()
            ->map(function (ElectionUnitVoter $uv) use ($user) {
                $isMyVotingRight = (int) $uv->voter_user_id === (int) $user->id;
                $representativeName = $uv->voterUser?->profile?->display_name ?: $uv->voterUser?->name;

                return [
                    'unit_voter_id' => $uv->id,
                    'unit_id' => $uv->unit_id,
                    'unit_code' => $uv->unit?->code,
                    'zone' => $uv->unit?->zone,
                    'voting_mode' => $uv->voting_mode ?? 'onsite',
                    'is_my_voting_right' => $isMyVotingRight,
                    'requires_access_token' => ! empty($uv->access_token_hash),
                    'representative_name' => $representativeName ?: 'Belum ditetapkan',
                    'has_voted' => (bool) $uv->has_voted,
                    'voted_at' => $uv->voted_at?->format('d M Y H:i') . ($uv->voted_at ? ' WIB' : ''),
                ];
            })
            ->values();

        // Hitung partisipasi global (tanpa membocorkan perolehan suara kandidat saat belum ditutup)
        $totalEligibleUnits = ElectionUnitVoter::where('election_id', $election->id)
            ->whereNotNull('voter_user_id')
            ->count();
        $totalVotedUnits = ElectionUnitVoter::where('election_id', $election->id)
            ->where('has_voted', true)
            ->count();

        return response()->json([
            'data' => [
                'has_election' => true,
                'elections' => $availableElections->map(fn (Election $item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'status' => $item->status,
                    'allow_online' => (bool) $item->allow_online,
                    'is_currently_open' => $item->isCurrentlyOpen(),
                ])->values(),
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
                'participation' => [
                    'eligible_units' => $totalEligibleUnits,
                    'voted_units' => $totalVotedUnits,
                ],
                'my_active_units_count' => $unitIds->count(),
                'my_units' => $unitVoters,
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
     * Mengeksekusi pemungutan suara daring untuk 1 kavling yang diwakili user.
     * Endpoint: POST /api/v1/elections/{election}/vote
     */
    public function castVote(Request $request, Election $election): JsonResponse
    {
        $user = $request->user();

        if ($this->isImpersonationToken($user->currentAccessToken())) {
            return response()->json([
                'message' => 'Pengiriman suara dilarang dilakukan menggunakan sesi bantuan teknis.',
            ], 403);
        }

        if (! $election->isCurrentlyOpen()) {
            return response()->json([
                'message' => 'Sesi pemungutan suara daring saat ini belum dibuka atau sudah berakhir.',
            ], 422);
        }

        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
            'access_token' => ['nullable', 'string', 'max:20'],
        ], [
            'unit_id.required' => 'Pilih kavling yang Anda wakili.',
            'candidate_id.required' => 'Pilih salah satu kandidat terlebih dahulu.',
        ]);

        // Pastikan kandidat benar-benar milik sesi pemilihan ini
        $candidateExists = ElectionCandidate::where('id', $validated['candidate_id'])
            ->where('election_id', $election->id)
            ->exists();

        if (! $candidateExists) {
            return response()->json([
                'message' => 'Kandidat tidak terdaftar pada sesi pemilihan ini.',
            ], 422);
        }

        try {
            $unitCode = DB::transaction(function () use ($election, $user, $validated) {
                // Kunci baris hak suara kavling hingga transaksi selesai
                $unitVoter = ElectionUnitVoter::with('unit:id,code')
                    ->where('election_id', $election->id)
                    ->where('unit_id', $validated['unit_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $unitVoter) {
                    throw new \RuntimeException('Kavling tidak terdaftar dalam daftar pemilih.');
                }

                if ((int) $unitVoter->voter_user_id !== (int) $user->id) {
                    throw new \RuntimeException('Anda tidak tercatat sebagai pemegang hak suara (kontak utama) untuk kavling ini.');
                }

                if ($unitVoter->has_voted) {
                    throw new \RuntimeException("Hak suara untuk Kavling {$unitVoter->unit->code} sudah digunakan sebelumnya.");
                }

                // Jika panitia menerbitkan token akses khusus untuk kavling ini, wajib cocok
                if (! empty($unitVoter->access_token_hash)) {
                    $plainToken = trim((string) ($validated['access_token'] ?? ''));

                    if ($plainToken === '') {
                        throw new \RuntimeException('Masukkan 6-digit Kode Token Pemilih yang dikirimkan panitia ke WhatsApp Anda.');
                    }

                    if ($unitVoter->token_expires_at && now()->gt($unitVoter->token_expires_at)) {
                        throw new \RuntimeException('Kode Token Pemilih sudah kedaluwarsa. Hubungi panitia/formatur untuk menerbitkan ulang.');
                    }

                    if (! Hash::check($plainToken, $unitVoter->access_token_hash)) {
                        throw new \RuntimeException('Kode Token Pemilih tidak sesuai. Periksa kembali pesan WhatsApp dari panitia.');
                    }
                }

                // 1. Masukkan surat suara secara ANONIM (tanpa user_id & tanpa unit_id)
                ElectionBallot::create([
                    'election_id' => $election->id,
                    'candidate_id' => $validated['candidate_id'],
                    'channel' => 'online',
                    'created_at' => now(),
                ]);

                // 2. Tandai hak suara kavling sudah terpakai & hanguskan seluruh token
                $unitVoter->update([
                    'has_voted' => true,
                    'voted_at' => now(),
                    'voted_by_user_id' => $user->id,
                    'access_token_hash' => null,
                    'token_expires_at' => null,
                    'magic_token_hash' => null,
                    'magic_token_expires_at' => null,
                ]);

                return $unitVoter->unit->code;
            });

            // Catat jejak audit partisipasi (TANPA mencatat kandidat yang dipilih)
            AccountAuditLog::create([
                'target_user_id' => $user->id,
                'actor_user_id' => $user->id,
                'action' => 'election_online_vote_cast',
                'reason' => "Menggunakan hak suara daring untuk Kavling {$unitCode} pada '{$election->title}'.",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'message' => "Terima kasih! Suara sah untuk Kavling {$unitCode} telah tercatat secara rahasia.",
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Mengubah preferensi mode pemilihan (onsite / online) oleh pemegang hak suara kavling.
     * Endpoint: PATCH /api/v1/elections/{election}/units/{unit}/voting-mode
     */
    public function updateVotingMode(Request $request, Election $election, int $unitId): JsonResponse
    {
        $user = $request->user();

        if ($this->isImpersonationToken($user->currentAccessToken())) {
            return response()->json([
                'message' => 'Pengaturan mode pemilihan tidak dapat dilakukan menggunakan sesi bantuan teknis.',
            ], 403);
        }

        if ($election->status === 'closed') {
            return response()->json([
                'message' => 'Sesi pemilihan sudah ditutup; mode pemilihan tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'voting_mode' => ['required', Rule::in(['onsite', 'online'])],
        ]);

        $unitVoter = ElectionUnitVoter::with('unit:id,code')
            ->where('election_id', $election->id)
            ->where('unit_id', $unitId)
            ->first();

        if (! $unitVoter) {
            return response()->json([
                'message' => 'Kavling tidak terdaftar pada daftar pemilih sesi ini.',
            ], 404);
        }

        if ((int) $unitVoter->voter_user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Hanya pemegang hak suara sah kavling yang dapat mengatur mode pemilihan.',
            ], 403);
        }

        if ($unitVoter->has_voted) {
            return response()->json([
                'message' => 'Mode pemilihan tidak dapat diubah karena hak suara kavling sudah digunakan.',
            ], 422);
        }

        $unitVoter->update([
            'voting_mode' => $validated['voting_mode'],
        ]);

        $label = $validated['voting_mode'] === 'online' ? 'Daring (Online)' : 'Luring (Onsite)';

        return response()->json([
            'message' => "Preferensi mode Kavling {$unitVoter->unit?->code} diperbarui menjadi {$label}.",
            'data' => [
                'unit_id' => $unitVoter->unit_id,
                'voting_mode' => $unitVoter->voting_mode,
            ],
        ]);
    }
}