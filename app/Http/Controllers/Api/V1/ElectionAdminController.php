<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionUnitVoter;
use App\Services\ElectionVoterResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ElectionAdminController extends Controller
{
    private function canManageElection($user): bool
    {
        return $user && (
            $user->isGlobalGovernor()
            || $user->isPendataanPemilihFormatur()
            || $user->hasGovernanceRole('sekretaris_formatur')
            || $user->hasGovernanceRole('sekretaris_paguyuban')
        );
    }

    /**
     * Daftar sesi pemilihan & ringkasan status
     */
    public function index(Request $request): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses khusus Panitia Pemilihan / Tim Formatur / Pengurus Pusat.'], 403);
        }

        $elections = Election::with('candidates')
            ->withCount([
                'unitVoters as eligible_units_count' => fn ($q) => $q->whereNotNull('voter_user_id'),
                'unitVoters as voted_units_count' => fn ($q) => $q->where('has_voted', true),
                'ballots',
            ])
            ->latest('id')
            ->get();

        return response()->json(['data' => $elections]);
    }

    /**
     * Membuat sesi pemilihan baru & langsung menyinkronkan DPT kavling
     */
    public function store(Request $request, ElectionVoterResolver $resolver): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'allow_online' => ['sometimes', 'boolean'],
        ]);

        $election = Election::create([
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'status' => 'draft',
            'allow_online' => $validated['allow_online'] ?? true,
        ]);

        $syncSummary = $resolver->syncUnitVotersForElection($election);

        return response()->json([
            'message' => 'Sesi pemilihan berhasil dibuat dan DPT kavling telah disinkronkan.',
            'data' => $election,
            'sync_summary' => $syncSummary,
        ], 201);
    }

    /**
     * Menambahkan kandidat pada sesi pemilihan
     */
    public function storeCandidate(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($election->status === 'closed') {
            return response()->json(['message' => 'Sesi pemilihan sudah ditutup.'], 422);
        }

        $validated = $request->validate([
            'number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('election_candidates', 'number')->where('election_id', $election->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'vision_mission' => ['nullable', 'string', 'max:3000'],
        ], [
            'number.unique' => 'Nomor urut kandidat sudah digunakan pada sesi pemilihan ini.',
        ]);

        $candidate = $election->candidates()->create([
            'number' => $validated['number'],
            'name' => trim($validated['name']),
            'vision_mission' => $validated['vision_mission'] ?? null,
            'sort_order' => $validated['number'],
        ]);

        return response()->json([
            'message' => "Kandidat nomor urut {$candidate->number} ({$candidate->name}) berhasil ditambahkan.",
            'data' => $candidate,
        ], 201);
    }

    /**
     * Mengubah status sesi pemilihan (draft / open / closed)
     */
    public function updateStatus(Request $request, Election $election, ElectionVoterResolver $resolver): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'open', 'closed'])],
        ]);

        if ($validated['status'] === 'open') {
            if ($election->candidates()->count() < 2) {
                return response()->json([
                    'message' => 'Minimal harus ada 2 kandidat sebelum pemungutan suara dibuka.',
                ], 422);
            }

            // Pastikan daftar pemilih kavling mutakhir sebelum dibuka
            $resolver->syncUnitVotersForElection($election);
        }

        $election->update(['status' => $validated['status']]);

        return response()->json([
            'message' => "Status sesi pemilihan '{$election->title}' diperbarui menjadi: {$validated['status']}.",
            'data' => $election,
        ]);
    }

    /**
     * Daftar pemilih per kavling untuk dipantau panitia (siapa wakilnya, sudah memilih/belum)
     */
    public function unitVoters(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $rows = ElectionUnitVoter::query()
            ->with([
                'unit:id,code,block,zone,occupancy_status,sort_order',
                'voterUser:id,name,username',
                'voterUser.profile:user_id,display_name,phone',
            ])
            ->where('election_id', $election->id)
            ->get()
            ->sortBy(fn (ElectionUnitVoter $r) => $r->unit?->sort_order ?? 9999)
            ->map(function (ElectionUnitVoter $r) {
                return [
                    'id' => $r->id,
                    'unit_id' => $r->unit_id,
                    'unit_code' => $r->unit?->code,
                    'block' => $r->unit?->block,
                    'zone' => $r->unit?->zone,
                    'occupancy_status' => $r->unit?->occupancy_status,
                    'voter_user_id' => $r->voter_user_id,
                    'voter_name' => $r->voterUser?->name,
                    'voter_phone' => $r->voterUser?->profile?->phone,
                    'voter_username' => $r->voterUser?->username,
                    'has_active_token' => ! empty($r->access_token_hash)
                        && (! $r->token_expires_at || $r->token_expires_at->isFuture()),
                    'token_expires_at' => $r->token_expires_at?->format('d M Y H:i'),
                    'has_voted' => (bool) $r->has_voted,
                    'voted_at' => $r->voted_at?->format('d M Y H:i'),
                ];
            })
            ->values();

        return response()->json(['data' => $rows]);
    }

    /**
     * Sinkronisasi ulang daftar pemilih kavling dari kolom is_primary_contact
     */
    public function syncVoters(Request $request, Election $election, ElectionVoterResolver $resolver): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $summary = $resolver->syncUnitVotersForElection($election);

        return response()->json([
            'message' => 'Daftar pemilih per kavling berhasil disinkronkan.',
            'data' => $summary,
        ]);
    }

    /**
     * Menerbitkan 6-digit Kode Token Pemilih Daring per kavling + draf pesan WhatsApp manual
     */
    public function issueOnlineToken(Request $request, Election $election, ElectionUnitVoter $unitVoter): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $unitVoter->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kavling tidak cocok dengan sesi pemilihan.'], 422);
        }

        if ($unitVoter->has_voted) {
            return response()->json(['message' => 'Kavling ini sudah menggunakan hak suaranya.'], 422);
        }

        $unitVoter->loadMissing(['unit', 'voterUser.profile']);

        if (! $unitVoter->voterUser) {
            return response()->json([
                'message' => "Kavling {$unitVoter->unit?->code} belum memiliki Pemegang Suara (Kontak Utama) yang terverifikasi.",
            ], 422);
        }

        $plainToken = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = $election->ends_at ?: now()->addHours(12);

        $unitVoter->update([
            'access_token_hash' => Hash::make($plainToken),
            'token_expires_at' => $expiresAt,
        ]);

        $voterName = $unitVoter->voterUser->name;
        $unitCode = $unitVoter->unit->code;
        $loginId = $unitVoter->voterUser->profile?->phone ?: $unitVoter->voterUser->username;
        $panelUrl = url('/warga/pemilihan');

        $waMessage = implode("\n", [
            "_Assalamualaikum warahmatullahi wabarakatuh._",
            "",
            "Yth. Bapak/Ibu *{$voterName}* (Perwakilan Suara Kavling *{$unitCode}*),",
            "Berikut akses pemungutan suara daring untuk *{$election->title}*:",
            "",
            "- Tautan Panel: {$panelUrl}",
            "- ID Masuk Akun: *{$loginId}*",
            "- Kode Token Pemilih: *{$plainToken}*",
            "",
            "Mohon jaga kerahasiaan kode ini. Satu kavling memiliki 1 hak suara sah. Terima kasih.",
        ]);

        $rawPhone = (string) ($unitVoter->voterUser->profile?->phone ?? '');
        $digits = preg_replace('/\D+/', '', $rawPhone);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        $waUrl = $digits !== ''
            ? 'https://wa.me/' . $digits . '?text=' . rawurlencode($waMessage)
            : null;

        return response()->json([
            'message' => "Token pemilih daring untuk Kavling {$unitCode} berhasil diterbitkan.",
            'data' => [
                'unit_code' => $unitCode,
                'voter_name' => $voterName,
                'plain_token' => $plainToken,
                'expires_at' => $expiresAt->format('d M Y H:i') . ' WIB',
                'wa_message' => $waMessage,
                'wa_url' => $waUrl,
            ],
        ]);
    }

    /**
     * Rekapitulasi hasil suara (hanya terbuka setelah sesi pemilihan ditutup / closed)
     */
    public function results(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($election->status !== 'closed') {
            return response()->json([
                'message' => 'Perolehan suara per kandidat hanya dapat dibuka setelah sesi pemungutan suara ditutup (closed).',
            ], 422);
        }

        $counts = ElectionBallot::where('election_id', $election->id)
            ->selectRaw('candidate_id, COUNT(*) as total')
            ->groupBy('candidate_id')
            ->pluck('total', 'candidate_id');

        $candidates = $election->candidates->map(fn (ElectionCandidate $c) => [
            'id' => $c->id,
            'number' => $c->number,
            'name' => $c->name,
            'votes' => (int) ($counts[$c->id] ?? 0),
        ])->values();

        return response()->json([
            'data' => [
                'election_id' => $election->id,
                'title' => $election->title,
                'total_ballots' => $candidates->sum('votes'),
                'candidates' => $candidates,
            ],
        ]);
    }
}