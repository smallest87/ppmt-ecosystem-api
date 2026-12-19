<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionUnitVoter;
use App\Models\UnitMembership;
use App\Models\Unit;
use App\Models\AccountAuditLog;
use App\Services\ElectionVoterResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    private function storeCandidatePhoto($request, int $electionId): string
    {
        $storedPath = $request->file('photo')->store(
            "elections/candidates/{$electionId}",
            'public'
        );

        return '/storage/' . ltrim($storedPath, '/');
    }

    private function deleteCandidatePhoto(?string $photoPath): void
    {
        if (! $photoPath) {
            return;
        }

        $normalized = ltrim($photoPath, '/');
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        if ($normalized !== '' && Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'number.unique' => 'Nomor urut kandidat sudah digunakan pada sesi pemilihan ini.',
            'photo.image' => 'File foto kandidat harus berupa gambar.',
            'photo.mimes' => 'Format foto kandidat harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto kandidat maksimal 2 MB.',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeCandidatePhoto($request, $election->id);
        }

        $candidate = $election->candidates()->create([
            'number' => $validated['number'],
            'name' => trim($validated['name']),
            'photo_path' => $photoPath,
            'vision_mission' => $validated['vision_mission'] ?? null,
            'sort_order' => $validated['number'],
        ]);

        return response()->json([
            'message' => "Kandidat nomor urut {$candidate->number} ({$candidate->name}) berhasil ditambahkan.",
            'data' => $candidate,
        ], 201);
    }

    /**
     * Memperbarui data kandidat pada sesi pemilihan
     */
    public function updateCandidate(Request $request, Election $election, ElectionCandidate $candidate): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $candidate->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kandidat tidak cocok dengan sesi pemilihan.'], 422);
        }

        if ($election->status === 'closed') {
            return response()->json(['message' => 'Sesi pemilihan sudah ditutup; data kandidat tidak dapat diubah.'], 422);
        }

        $validated = $request->validate([
            'number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('election_candidates', 'number')
                    ->where('election_id', $election->id)
                    ->ignore($candidate->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'vision_mission' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
        ], [
            'number.unique' => 'Nomor urut kandidat sudah digunakan pada sesi pemilihan ini.',
            'photo.image' => 'File foto kandidat harus berupa gambar.',
            'photo.mimes' => 'Format foto kandidat harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto kandidat maksimal 2 MB.',
        ]);

        $photoPath = $candidate->photo_path;
        $removePhoto = filter_var($request->input('remove_photo', false), FILTER_VALIDATE_BOOLEAN);

        if ($request->hasFile('photo')) {
            $this->deleteCandidatePhoto($candidate->photo_path);
            $photoPath = $this->storeCandidatePhoto($request, $election->id);
        } elseif ($removePhoto) {
            $this->deleteCandidatePhoto($candidate->photo_path);
            $photoPath = null;
        }

        $candidate->update([
            'number' => $validated['number'],
            'name' => trim($validated['name']),
            'photo_path' => $photoPath,
            'vision_mission' => $validated['vision_mission'] ?? null,
            'sort_order' => $validated['number'],
        ]);

        return response()->json([
            'message' => "Data kandidat nomor urut {$candidate->number} ({$candidate->name}) berhasil diperbarui.",
            'data' => $candidate->fresh(),
        ]);
    }

    /**
     * Menghapus kandidat dari sesi pemilihan
     */
    public function destroyCandidate(Request $request, Election $election, ElectionCandidate $candidate): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $candidate->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kandidat tidak cocok dengan sesi pemilihan.'], 422);
        }

        if ($election->status === 'closed') {
            return response()->json(['message' => 'Sesi pemilihan sudah ditutup; kandidat tidak dapat dihapus.'], 422);
        }

        $hasBallots = ElectionBallot::where('election_id', $election->id)
            ->where('candidate_id', $candidate->id)
            ->exists();

        if ($hasBallots) {
            return response()->json([
                'message' => 'Kandidat tidak dapat dihapus karena sudah memiliki suara masuk.',
            ], 422);
        }

        $this->deleteCandidatePhoto($candidate->photo_path);
        $info = "No. {$candidate->number} — {$candidate->name}";
        $candidate->delete();

        return response()->json([
            'message' => "Kandidat {$info} berhasil dihapus.",
        ]);
    }

    /**
     * Mengubah status sesi pemilihan (draft / open / closed)
     */
    public function updateStatus(Request $request, Election $election): JsonResponse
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

            if ($election->unitVoters()->whereNotNull('voter_user_id')->count() === 0) {
                return response()->json([
                    'message' => 'Minimal harus ada 1 DPT kavling dengan pemegang suara sebelum pemungutan suara dibuka.',
                ], 422);
            }
        }

        $election->update(['status' => $validated['status']]);

        return response()->json([
            'message' => "Status sesi pemilihan '{$election->title}' diperbarui menjadi: {$validated['status']}.",
            'data' => $election,
        ]);
    }

    /**
     * Memperbarui detail acara pemilihan (judul, deskripsi, jadwal, opsi daring, dan status)
     */
    public function update(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'allow_online' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['draft', 'open', 'closed'])],
        ]);

        $nextStatus = $validated['status'] ?? $election->status;

        if ($nextStatus === 'open') {
            if ($election->candidates()->count() < 2) {
                return response()->json([
                    'message' => 'Minimal harus ada 2 kandidat sebelum status sesi diatur menjadi OPEN.',
                ], 422);
            }

            if ($election->unitVoters()->whereNotNull('voter_user_id')->count() === 0) {
                return response()->json([
                    'message' => 'Minimal harus ada 1 DPT kavling dengan pemegang suara sebelum status sesi diatur menjadi OPEN.',
                ], 422);
            }
        }

        $election->update([
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'allow_online' => array_key_exists('allow_online', $validated)
                ? (bool) $validated['allow_online']
                : (bool) $election->allow_online,
            'status' => $nextStatus,
        ]);

        $fresh = $election->fresh('candidates')->loadCount([
            'unitVoters as eligible_units_count' => fn ($q) => $q->whereNotNull('voter_user_id'),
            'unitVoters as voted_units_count' => fn ($q) => $q->where('has_voted', true),
            'ballots',
        ]);

        return response()->json([
            'message' => "Acara pemilihan '{$fresh->title}' berhasil diperbarui.",
            'data' => $fresh,
        ]);
    }

    /**
     * Menghapus acara pemilihan jika belum memiliki hak suara terpakai atau surat suara masuk
     */
    public function destroy(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $ballotsCount = ElectionBallot::where('election_id', $election->id)->count();
        $votedUnitsCount = ElectionUnitVoter::where('election_id', $election->id)
            ->where('has_voted', true)
            ->count();

        if ($ballotsCount > 0 || $votedUnitsCount > 0) {
            return response()->json([
                'message' => 'Acara pemilihan tidak dapat dihapus karena sudah ada hak suara yang tercatat/masuk.',
            ], 422);
        }

        $title = $election->title;
        $electionId = $election->id;

        DB::transaction(function () use ($election) {
            ElectionBallot::where('election_id', $election->id)->delete();
            ElectionUnitVoter::where('election_id', $election->id)->delete();
            ElectionCandidate::where('election_id', $election->id)->delete();
            $election->delete();
        });

        AccountAuditLog::create([
            'target_user_id' => $request->user()->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'election_deleted',
            'reason' => "Menghapus acara pemilihan #{$electionId} ('{$title}').",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => "Acara pemilihan '{$title}' berhasil dihapus.",
        ]);
    }

    private function matchAttendanceForUnitVoter(
        ElectionUnitVoter $r,
        Collection $attendanceByUserId,
        Collection $attendanceByBlockNorm,
        Collection $membersByUnitId,
        callable $normalizeCode
    ): ?ActivityAttendance {
        if ($r->voter_user_id && $attendanceByUserId->has((int) $r->voter_user_id)) {
            return $attendanceByUserId->get((int) $r->voter_user_id)->first();
        }

        $unitMemberUserIds = ($membersByUnitId->get($r->unit_id) ?? collect())
            ->pluck('user_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($unitMemberUserIds as $uid) {
            if ($attendanceByUserId->has($uid)) {
                return $attendanceByUserId->get($uid)->first();
            }
        }

        if ($r->unit?->code) {
            $normUnitCode = $normalizeCode($r->unit->code);
            if ($normUnitCode !== '' && $attendanceByBlockNorm->has($normUnitCode)) {
                return $attendanceByBlockNorm->get($normUnitCode)->first();
            }
        }

        return null;
    }

    private function buildPresentRowsForActivity(
        int $activityId,
        Collection $rawVoters,
        Collection $membersByUnitId,
        callable $normalizeCode
    ): Collection {
        $presentAttendances = ActivityAttendance::query()
            ->where('activity_id', $activityId)
            ->where('status', 'present')
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id')
            ->get();

        $attendanceByUserId = $presentAttendances
            ->whereNotNull('user_id')
            ->groupBy(fn (ActivityAttendance $a) => (int) $a->user_id);

        $attendanceByBlockNorm = $presentAttendances
            ->filter(fn (ActivityAttendance $a) => trim((string) $a->block_info) !== '')
            ->groupBy(fn (ActivityAttendance $a) => $normalizeCode($a->block_info));

        return $rawVoters
            ->map(function (ElectionUnitVoter $r) use ($attendanceByUserId, $attendanceByBlockNorm, $membersByUnitId, $normalizeCode) {
                $matchedAttendance = $this->matchAttendanceForUnitVoter(
                    $r,
                    $attendanceByUserId,
                    $attendanceByBlockNorm,
                    $membersByUnitId,
                    $normalizeCode
                );

                $attendanceBlockInfo = trim((string) ($matchedAttendance?->block_info ?? ''));
                $resolvedUnitCode = $attendanceBlockInfo !== '' ? $attendanceBlockInfo : $r->unit?->code;

                return [
                    'id' => $r->id,
                    'unit_id' => $r->unit_id,
                    'unit_code' => $resolvedUnitCode,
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
                    'is_present_offline' => (bool) $matchedAttendance,
                    'is_present_online' => (bool) $matchedAttendance,
                    'attendance_name' => $matchedAttendance?->attendee_name,
                    'attendance_block_info' => $matchedAttendance?->block_info,
                    'checked_in_at' => $matchedAttendance?->checked_in_at?->format('d M Y H:i'),
                ];
            })
            ->filter(fn (array $row) => $row['is_present_offline'])
            ->sortBy(fn (array $row) => $row['unit_code'] ?? '')
            ->values();
    }

    /**
     * Daftar DPT kavling yang tercatat hadir (dari election_unit_voters)
     * serta daftar pemilih mode daring (online)
     */
    public function unitVoters(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $rawVoters = ElectionUnitVoter::query()
            ->select('election_unit_voters.*')
            ->join('units', 'units.id', '=', 'election_unit_voters.unit_id')
            ->with([
                'unit:id,code,block,zone,occupancy_status,sort_order',
                'voterUser:id,name,username',
                'voterUser.profile:user_id,display_name,phone',
            ])
            ->where('election_unit_voters.election_id', $election->id)
            ->orderBy('units.sort_order')
            ->orderBy('units.id')
            ->get();

        $presentRows = $rawVoters
            ->filter(fn (ElectionUnitVoter $r) => (bool) $r->is_present)
            ->map(function (ElectionUnitVoter $r) {
                $voterName = $r->voterUser?->name ?: 'Belum ditetapkan';
                $attendedFormatted = $r->attended_at?->format('d M Y H:i');

                return [
                    'id' => $r->id,
                    'unit_id' => $r->unit_id,
                    'unit_code' => $r->unit?->code ?? '-',
                    'block' => $r->unit?->block,
                    'zone' => $r->unit?->zone,
                    'occupancy_status' => $r->unit?->occupancy_status,
                    'voting_mode' => $r->voting_mode ?? 'onsite',
                    'voter_user_id' => $r->voter_user_id,
                    'voter_name' => $voterName,
                    'voter_phone' => $r->voterUser?->profile?->phone,
                    'voter_username' => $r->voterUser?->username,
                    'is_present' => true,
                    'attended_at' => $attendedFormatted,
                    'checked_in_at' => $attendedFormatted,
                    'has_active_token' => ! empty($r->access_token_hash)
                        && (! $r->token_expires_at || $r->token_expires_at->isFuture()),
                    'token_expires_at' => $r->token_expires_at?->format('d M Y H:i'),
                    'has_voted' => (bool) $r->has_voted,
                    'voted_at' => $r->voted_at?->format('d M Y H:i'),
                ];
            })
            ->values();

        $onlineRows = $rawVoters
            ->filter(fn (ElectionUnitVoter $r) => ($r->voting_mode ?? 'onsite') === 'online' || ! empty($r->magic_token_hash))
            ->map(function (ElectionUnitVoter $r) {
                $voterName = $r->voterUser?->name;

                return [
                    'id' => $r->id,
                    'unit_id' => $r->unit_id,
                    'unit_code' => $r->unit?->code,
                    'block' => $r->unit?->block,
                    'zone' => $r->unit?->zone,
                    'occupancy_status' => $r->unit?->occupancy_status,
                    'voter_user_id' => $r->voter_user_id,
                    'voter_name' => $voterName,
                    'voter_phone' => $r->voterUser?->profile?->phone,
                    'voter_username' => $r->voterUser?->username,
                    'voting_mode' => $r->voting_mode ?? 'onsite',
                    'is_present' => (bool) $r->is_present,
                    'is_present_online' => true,
                    'attendance_name' => $voterName,
                    'attendance_block_info' => $r->unit?->code,
                    'checked_in_at' => $r->attended_at?->format('d M Y H:i'),
                    'has_active_token' => ! empty($r->access_token_hash)
                        && (! $r->token_expires_at || $r->token_expires_at->isFuture()),
                    'token_expires_at' => $r->token_expires_at?->format('d M Y H:i'),
                    'has_active_magic_link' => ! empty($r->magic_token_hash)
                        && (! $r->magic_token_expires_at || $r->magic_token_expires_at->isFuture()),
                    'magic_link_expires_at' => $r->magic_token_expires_at?->format('d M Y H:i'),
                    'has_voted' => (bool) $r->has_voted,
                    'voted_at' => $r->voted_at?->format('d M Y H:i'),
                ];
            })
            ->values();

        return response()->json([
            'data' => $presentRows,
            'online_voters' => $onlineRows,
            'meta' => [
                'present_units_count' => $presentRows->count(),
                'online_present_units_count' => $onlineRows->count(),
            ],
        ]);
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
     * Menerbitkan 6-digit Kode Token Pemilih Daring untuk DPT bermode daring (online)
     */
    public function issueOnlineToken(Request $request, Election $election, ElectionUnitVoter $unitVoter): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $unitVoter->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kavling tidak cocok dengan sesi pemilihan.'], 422);
        }

        if ($election->status === 'closed') {
            return response()->json(['message' => 'Sesi pemilihan sudah ditutup.'], 422);
        }

        if ($unitVoter->has_voted) {
            return response()->json(['message' => 'Kavling ini sudah menggunakan hak suaranya / token sudah terpakai.'], 422);
        }

        $unitVoter->loadMissing(['unit', 'voterUser.profile']);

        if (! $unitVoter->voterUser) {
            return response()->json([
                'message' => "Kavling {$unitVoter->unit?->code} belum memiliki Pemegang Suara (Kontak Utama) yang terverifikasi.",
            ], 422);
        }

        if (($unitVoter->voting_mode ?? 'onsite') !== 'online') {
            return response()->json([
                'message' => "Mode pemilihan Kavling {$unitVoter->unit?->code} masih Luring (onsite). Ubah ke Daring (online) terlebih dahulu.",
            ], 422);
        }

        $plainToken = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = $election->ends_at ?: now()->addHours(2);

        $unitVoter->update([
            'access_token_hash' => Hash::make($plainToken),
            'token_expires_at' => $expiresAt,
        ]);

        $voterName = $unitVoter->voterUser->name;
        $unitCode = $unitVoter->unit?->code ?? '-';
        $loginId = $unitVoter->voterUser->profile?->phone ?: $unitVoter->voterUser->username;
        $panelUrl = url('/warga/pemilihan?election_id=' . $election->id);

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
                'token_type' => 'regular_otp',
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

    /**
     * Daftar DPT master seluruh kavling pada sesi pemilihan (tanpa filter kehadiran absensi)
     */
    public function masterDpt(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $rows = ElectionUnitVoter::query()
            ->select('election_unit_voters.*')
            ->join('units', 'units.id', '=', 'election_unit_voters.unit_id')
            ->with([
                'unit:id,code,block,number,zone,unit_type,occupancy_status,sort_order',
                'voterUser:id,name,username',
                'voterUser.profile:user_id,display_name,phone,is_verified',
            ])
            ->where('election_unit_voters.election_id', $election->id)
            ->orderBy('units.sort_order')
            ->orderBy('units.id')
            ->get()
            ->map(function (ElectionUnitVoter $r) {
                return [
                    'id' => $r->id,
                    'unit_id' => $r->unit_id,
                    'unit_code' => $r->unit?->code,
                    'block' => $r->unit?->block,
                    'number' => $r->unit?->number,
                    'zone' => $r->unit?->zone,
                    'unit_type' => $r->unit?->unit_type,
                    'occupancy_status' => $r->unit?->occupancy_status,
                    'voter_user_id' => $r->voter_user_id,
                    'voter_name' => $r->voterUser?->name,
                    'voter_phone' => $r->voterUser?->profile?->phone,
                    'voter_username' => $r->voterUser?->username,
                    'voter_is_verified' => (bool) ($r->voterUser?->profile?->is_verified ?? false),
                    'has_active_token' => ! empty($r->access_token_hash)
                        && (! $r->token_expires_at || $r->token_expires_at->isFuture()),
                    'token_expires_at' => $r->token_expires_at?->format('d M Y H:i'),
                    'has_voted' => (bool) $r->has_voted,
                    'voted_at' => $r->voted_at?->format('d M Y H:i'),
                    'voting_mode' => $r->voting_mode ?? 'onsite',
                    'is_present' => (bool) $r->is_present,
                    'attended_at' => $r->attended_at?->toIso8601String(),
                    'attended_at_formatted' => $r->attended_at?->format('d M Y H:i'),
                ];
            })
            ->values();

        $totalUnits = $rows->count();
        $assignedVoters = $rows->whereNotNull('voter_user_id')->count();
        $unassignedUnits = $totalUnits - $assignedVoters;
        $votedUnits = $rows->where('has_voted', true)->count();

        return response()->json([
            'data' => $rows,
            'summary' => [
                'total_units' => $totalUnits,
                'assigned_voters' => $assignedVoters,
                'unassigned_units' => $unassignedUnits,
                'voted_units' => $votedUnits,
            ],
        ]);
    }

    public function dptUnitList(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $units = Unit::query()
            ->where('unit_type', 'rumah')
            ->with([
                'memberships' => function ($q) {
                    $q->where('is_approved', true)
                        ->with(['user:id,name,username', 'user.profile:user_id,display_name,phone,is_verified'])
                        ->orderByDesc('is_primary_contact')
                        ->orderByDesc('is_owner')
                        ->orderBy('id');
                },
            ])
            ->orderBy('id')
            ->get();

        $dptByUnit = ElectionUnitVoter::query()
            ->where('election_id', $election->id)
            ->get()
            ->keyBy('unit_id');

        $extraVoterIds = $dptByUnit->pluck('voter_user_id')->filter()->unique()->values();
        $extraVoterNames = $extraVoterIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $extraVoterIds)->pluck('name', 'id')
            : collect();

        $rows = $units->map(function (Unit $unit) use ($dptByUnit, $extraVoterNames) {
            /** @var ?ElectionUnitVoter $dpt */
            $dpt = $dptByUnit->get($unit->id);
            $inDpt = (bool) $dpt;

            $members = $unit->memberships->map(function (UnitMembership $m) use ($dpt) {
                $isSelectedVoter = $dpt && (int) $dpt->voter_user_id === (int) $m->user_id;

                return [
                    'membership_id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user?->name,
                    'username' => $m->user?->username,
                    'phone' => $m->user?->profile?->phone,
                    'is_primary_contact' => (bool) $m->is_primary_contact,
                    'is_owner' => (bool) $m->is_owner,
                    'is_verified' => (bool) ($m->user?->profile?->is_verified ?? false),
                    'in_dpt' => $isSelectedVoter,
                    'has_voted' => $isSelectedVoter ? (bool) $dpt->has_voted : false,
                ];
            })->values();

            $selectedMember = $members->firstWhere('in_dpt', true);
            $unlistedVoterName = ($inDpt && $dpt->voter_user_id && ! $selectedMember)
                ? ($extraVoterNames->get((int) $dpt->voter_user_id) ?? ('User #' . $dpt->voter_user_id))
                : null;

            return [
                'unit_id' => $unit->id,
                'unit_code' => $unit->code,
                'block' => $unit->block,
                'number' => $unit->number,
                'zone' => $unit->zone,
                'occupancy_status' => $unit->occupancy_status,
                'in_dpt' => $inDpt,
                'dpt_id' => $dpt?->id,
                'dpt_voter_user_id' => $dpt?->voter_user_id,
                'dpt_voter_name' => $selectedMember['name'] ?? $unlistedVoterName,
                'voting_mode' => $dpt?->voting_mode ?? 'onsite',
                'has_voted' => (bool) ($dpt?->has_voted ?? false),
                'members' => $members,
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'summary' => [
                'total_rumah' => $rows->count(),
                'in_dpt' => $rows->where('in_dpt', true)->count(),
                'not_in_dpt' => $rows->where('in_dpt', false)->count(),
                'no_member' => $rows->filter(fn ($r) => count($r['members']) === 0)->count(),
                'voted_count' => $rows->where('has_voted', true)->count(),
            ],
        ]);
    }

    /**
     * Memasukkan, mengganti 1 nama perwakilan, atau mengeluarkan kavling rumah dari election_unit_voters
     */
    public function toggleDptMembership(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'voter_user_id' => ['required_if:include,true', 'nullable', 'integer', 'exists:users,id'],
            'include' => ['required', 'boolean'],
        ], [
            'voter_user_id.required_if' => 'Kavling kosong atau belum memiliki warga terdaftar tidak dapat dimasukkan ke DPT.',
        ]);

        $unit = Unit::where('id', $validated['unit_id'])
            ->where('unit_type', 'rumah')
            ->first();

        if (! $unit) {
            return response()->json(['message' => 'Hanya unit bertipe rumah yang dapat dikelola pada DPT ini.'], 422);
        }

        $existing = ElectionUnitVoter::where('election_id', $election->id)
            ->where('unit_id', $unit->id)
            ->first();

        if ($validated['include']) {
            if ($existing && $existing->has_voted) {
                return response()->json([
                    'message' => "Hak suara Kavling {$unit->code} sudah digunakan sehingga perwakilan DPT tidak dapat diubah.",
                ], 422);
            }

            $voterUserId = $validated['voter_user_id'] ?? null;

            if ($existing) {
                $existing->update([
                    'voter_user_id' => $voterUserId,
                ]);
            } else {
                ElectionUnitVoter::create([
                    'election_id' => $election->id,
                    'unit_id' => $unit->id,
                    'voter_user_id' => $voterUserId,
                    'has_voted' => false,
                    'voting_mode' => 'onsite',
                ]);
            }

            return response()->json([
                'message' => "Kavling {$unit->code} berhasil disimpan ke DPT (1 kavling = 1 suara).",
            ]);
        }

        if ($existing) {
            if ($existing->has_voted) {
                return response()->json([
                    'message' => "Kavling {$unit->code} tidak dapat dikeluarkan karena hak suara sudah digunakan.",
                ], 422);
            }
            $existing->delete();
        }

        return response()->json([
            'message' => "Kavling {$unit->code} dikeluarkan dari DPT.",
        ]);
    }

    /**
     * Mengubah mode pemilihan kavling pada DPT (onsite = Luring, online = Daring)
     */
    public function updateDptVotingMode(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'voting_mode' => ['required', Rule::in(['onsite', 'online'])],
        ]);

        $unit = Unit::where('id', $validated['unit_id'])
            ->where('unit_type', 'rumah')
            ->first();

        if (! $unit) {
            return response()->json(['message' => 'Unit kavling tidak valid.'], 422);
        }

        $voter = ElectionUnitVoter::where('election_id', $election->id)
            ->where('unit_id', $unit->id)
            ->first();

        if (! $voter) {
            return response()->json([
                'message' => "Kavling {$unit->code} belum terdaftar di DPT.",
            ], 422);
        }

        if ($voter->has_voted) {
            return response()->json([
                'message' => "Hak suara Kavling {$unit->code} sudah digunakan sehingga mode pemilihan tidak dapat diubah.",
            ], 422);
        }

        $voter->update([
            'voting_mode' => $validated['voting_mode'],
        ]);

        $label = $validated['voting_mode'] === 'online' ? 'Daring (Online)' : 'Luring (Onsite)';

        return response()->json([
            'message' => "Mode pemilihan Kavling {$unit->code} diperbarui menjadi {$label}.",
            'data' => [
                'unit_id' => $unit->id,
                'voting_mode' => $voter->voting_mode,
            ],
        ]);
    }

    /**
     * Mencatat kehadiran langsung pada election_unit_voters
     * Tanpa mengubah kanal hak suara (voting_mode)
     * attendance: 'absent' (Belum Hadir) | 'present' (Hadir)
     */
    public function updateVoterAttendance(Request $request, Election $election, ElectionUnitVoter $unitVoter): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $unitVoter->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kavling tidak cocok dengan sesi pemilihan.'], 422);
        }

        $validated = $request->validate([
            'attendance' => ['required', Rule::in(['absent', 'present'])],
        ]);

        if ($unitVoter->has_voted && $validated['attendance'] === 'absent') {
            return response()->json([
                'message' => 'Status kehadiran tidak dapat dibatalkan karena kavling ini sudah menggunakan hak suaranya.',
            ], 422);
        }

        $unitVoter->loadMissing(['unit:id,code', 'voterUser:id,name']);

        if ($validated['attendance'] === 'absent') {
            $unitVoter->update([
                'is_present' => false,
                'attended_at' => null,
                'attended_by_user_id' => null,
            ]);

            return response()->json([
                'message' => "Catatan hadir Kavling {$unitVoter->unit?->code} dibatalkan (Belum Hadir).",
                'data' => [
                    'id' => $unitVoter->id,
                    'is_present' => false,
                    'attended_at' => null,
                    'voting_mode' => $unitVoter->voting_mode ?? 'onsite',
                ],
            ]);
        }

        $unitVoter->update([
            'is_present' => true,
            'attended_at' => $unitVoter->attended_at ?? now(),
            'attended_by_user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => "Kavling {$unitVoter->unit?->code} dicatat Hadir.",
            'data' => [
                'id' => $unitVoter->id,
                'is_present' => true,
                'attended_at' => $unitVoter->attended_at?->toIso8601String(),
                'voting_mode' => $unitVoter->voting_mode ?? 'onsite',
            ],
        ]);
    }

    /**
     * Menghapus seluruh daftar DPT pada sesi pemilihan dengan mekanisme konfirmasi aman
     */
    public function clearAllDpt(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($election->status === 'closed') {
            return response()->json([
                'message' => 'Sesi pemilihan sudah ditutup (closed). DPT tidak dapat dihapus.',
            ], 422);
        }

        $validated = $request->validate([
            'confirm_phrase' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_phrase']) !== 'HAPUS SEMUA DPT') {
            return response()->json([
                'message' => 'Frasa konfirmasi tidak sesuai. Ketik persis: HAPUS SEMUA DPT',
            ], 422);
        }

        $votedCount = ElectionUnitVoter::where('election_id', $election->id)
            ->where('has_voted', true)
            ->count();

        if ($votedCount > 0) {
            return response()->json([
                'message' => "Penghapusan ditolak karena sudah ada {$votedCount} kavling yang menggunakan hak suaranya.",
            ], 422);
        }

        $deletedCount = ElectionUnitVoter::where('election_id', $election->id)->delete();

        AccountAuditLog::create([
            'target_user_id' => $request->user()->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'election_dpt_cleared',
            'reason' => "Menghapus seluruh DPT ({$deletedCount} kavling) pada sesi '{$election->title}'.",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => "Seluruh DPT ({$deletedCount} kavling) pada sesi '{$election->title}' berhasil dihapus.",
            'deleted_count' => $deletedCount,
        ]);
    }

    /**
     * Jurus Pamungkas: Menerbitkan Link Ajaib (/pemilihan/undangan/{token}) tanpa wajib login.
     * Hanya aktif ketika pemungutan suara sedang dibuka (open) hingga berakhir.
     */
    public function issueMagicLink(Request $request, Election $election, ElectionUnitVoter $unitVoter): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $unitVoter->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kavling tidak cocok dengan sesi pemilihan.'], 422);
        }

        if (! $election->isCurrentlyOpen()) {
            return response()->json([
                'message' => 'Link Ajaib hanya dapat diterbitkan dan digunakan ketika sesi pemilihan berstatus OPEN dan sedang berlangsung.',
            ], 422);
        }

        if ($unitVoter->has_voted) {
            return response()->json([
                'message' => 'Kavling ini sudah menggunakan hak suaranya.',
            ], 422);
        }

        $unitVoter->loadMissing(['unit', 'voterUser.profile']);

        if (! $unitVoter->voterUser) {
            return response()->json([
                'message' => "Kavling {$unitVoter->unit?->code} belum memiliki Pemegang Suara di DPT.",
            ], 422);
        }

        $plainMagicToken = Str::random(48);
        $expiresAt = $election->ends_at ?: now()->addHour();

        $unitVoter->update([
            'voting_mode' => 'online',
            'magic_token_hash' => hash('sha256', $plainMagicToken),
            'magic_token_expires_at' => $expiresAt,
        ]);

        $voterName = $unitVoter->voterUser->name;
        $unitCode = $unitVoter->unit?->code ?? '-';
        $magicUrl = url('/pemilihan/undangan/' . $plainMagicToken);

        $waMessage = implode("\n", [
            "_Assalamualaikum warahmatullahi wabarakatuh._",
            "",
            "Yth. Bapak/Ibu *{$voterName}* (Perwakilan Suara Kavling *{$unitCode}*),",
            "Berikut *Tautan Undangan Pemungutan Suara Langsung* (tanpa perlu login akun) untuk *{$election->title}*:",
            "",
            $magicUrl,
            "",
            "• Berlaku s/d: *" . $expiresAt->format('d M Y H:i') . " WIB*",
            "• Bersifat *sekali pakai* & rahasia khusus untuk Kavling *{$unitCode}*.",
            "",
            "Mohon tidak meneruskan tautan ini kepada pihak lain. Terima kasih.",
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

        AccountAuditLog::create([
            'target_user_id' => $unitVoter->voter_user_id,
            'actor_user_id' => $request->user()->id,
            'action' => 'election_magic_link_issued',
            'reason' => "Menerbitkan Link Ajaib pemungutan suara untuk Kavling {$unitCode} pada '{$election->title}'.",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => "Link Ajaib pemungutan suara untuk Kavling {$unitCode} berhasil diterbitkan.",
            'data' => [
                'token_type' => 'magic_link',
                'unit_code' => $unitCode,
                'voter_name' => $voterName,
                'magic_url' => $magicUrl,
                'expires_at' => $expiresAt->format('d M Y H:i') . ' WIB',
                'wa_message' => $waMessage,
                'wa_url' => $waUrl,
            ],
        ]);
    }

    /**
     * Menandai surat suara luring telah diserahkan (mengisi has_voted = true)
     */
    public function markBallotHandedOver(Request $request, Election $election, ElectionUnitVoter $unitVoter): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ((int) $unitVoter->election_id !== (int) $election->id) {
            return response()->json(['message' => 'Data kavling tidak cocok dengan sesi pemilihan.'], 422);
        }

        if ($election->status !== 'open') {
            return response()->json([
                'message' => 'Penyerahan surat suara hanya dapat dilakukan saat sesi pemilihan berstatus OPEN.',
            ], 422);
        }

        if (($unitVoter->voting_mode ?? 'onsite') === 'online') {
            return response()->json([
                'message' => 'Kavling ini menggunakan kanal Daring; gunakan penerbitan Token WA atau Link Ajaib.',
            ], 422);
        }

        $unitVoter->loadMissing(['unit:id,code']);

        if (! $unitVoter->is_present) {
            return response()->json([
                'message' => "Kavling {$unitVoter->unit?->code} belum tercatat Hadir.",
            ], 422);
        }

        if ($unitVoter->has_voted) {
            return response()->json([
                'message' => "Surat suara Kavling {$unitVoter->unit?->code} sudah tercatat diserahkan.",
            ], 422);
        }

        $now = now();
        $unitVoter->update([
            'has_voted' => true,
            'voted_at' => $now,
            'voted_by_user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => "Surat suara Kavling {$unitVoter->unit?->code} telah diserahkan.",
            'data' => [
                'id' => $unitVoter->id,
                'has_voted' => true,
                'voted_at' => $now->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * Tambah (+1) atau koreksi (-1) suara sah untuk satu kandidat secara atomik.
     */
    public function tallyCandidateVote(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
            'delta' => ['sometimes', 'integer', Rule::in([-1, 1])],
            'channel' => ['sometimes', 'string', 'max:30'],
        ]);

        $delta = (int) ($validated['delta'] ?? 1);
        $channel = $validated['channel'] ?? 'manual_tally';

        $candidate = ElectionCandidate::where('id', $validated['candidate_id'])
            ->where('election_id', $election->id)
            ->first();

        if (! $candidate) {
            return response()->json(['message' => 'Kandidat tidak terdaftar pada pemilihan ini.'], 422);
        }

        try {
            $summary = DB::transaction(function () use ($election, $candidate, $delta, $channel, $request) {
                $lockedElection = Election::where('id', $election->id)->lockForUpdate()->firstOrFail();

                if ($delta === 1) {
                    ElectionBallot::create([
                        'election_id' => $lockedElection->id,
                        'candidate_id' => $candidate->id,
                        'channel' => $channel,
                        'created_at' => now(),
                    ]);
                } else {
                    $latestManualBallot = ElectionBallot::where('election_id', $lockedElection->id)
                        ->where('candidate_id', $candidate->id)
                        ->where('channel', '!=', 'online')
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->first();

                    if (! $latestManualBallot) {
                        throw new \RuntimeException('Tidak ada surat suara rekap manual yang dapat dikurangi untuk kandidat ini.');
                    }

                    $latestManualBallot->delete();
                }

                $counts = ElectionBallot::where('election_id', $lockedElection->id)
                    ->selectRaw('candidate_id, COUNT(*) as total')
                    ->groupBy('candidate_id')
                    ->pluck('total', 'candidate_id');

                $validTotal = (int) $counts->sum();
                $invalidTotal = (int) ($lockedElection->invalid_votes ?? 0);

                AccountAuditLog::create([
                    'target_user_id' => $request->user()->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => 'election_tally_candidate',
                    'reason' => ($delta > 0 ? '+1 suara sah' : '-1 koreksi suara sah') . " No. {$candidate->number} ({$candidate->name}) pada '{$lockedElection->title}'.",
                    'ip_address' => $request->ip(),
                ]);

                return [
                    'candidate_id' => $candidate->id,
                    'candidate_votes' => (int) ($counts[$candidate->id] ?? 0),
                    'valid_votes_total' => $validTotal,
                    'invalid_votes' => $invalidTotal,
                    'incoming_votes_total' => $validTotal + $invalidTotal,
                ];
            });

            return response()->json([
                'message' => $delta > 0
                    ? "+1 suara sah untuk No. {$candidate->number} {$candidate->name} tercatat."
                    : "Koreksi -1 suara sah untuk No. {$candidate->number} {$candidate->name} tercatat.",
                'data' => $summary,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Tambah (+1) atau koreksi (-1) suara tidak sah secara atomik.
     */
    public function tallyInvalidVote(Request $request, Election $election): JsonResponse
    {
        if (! $this->canManageElection($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'delta' => ['sometimes', 'integer', Rule::in([-1, 1])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $delta = (int) ($validated['delta'] ?? 1);

        try {
            $summary = DB::transaction(function () use ($election, $delta, $validated, $request) {
                $lockedElection = Election::where('id', $election->id)->lockForUpdate()->firstOrFail();
                $currentInvalid = (int) ($lockedElection->invalid_votes ?? 0);

                if ($delta < 0 && $currentInvalid <= 0) {
                    throw new \RuntimeException('Jumlah suara tidak sah sudah 0.');
                }

                $nextInvalid = max(0, $currentInvalid + $delta);
                $lockedElection->update(['invalid_votes' => $nextInvalid]);

                $validTotal = (int) ElectionBallot::where('election_id', $lockedElection->id)->count();

                AccountAuditLog::create([
                    'target_user_id' => $request->user()->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => 'election_tally_invalid',
                    'reason' => ($delta > 0 ? '+1 suara tidak sah' : '-1 koreksi suara tidak sah')
                        . " pada '{$lockedElection->title}'"
                        . (! empty($validated['reason']) ? " ({$validated['reason']})" : '.'),
                    'ip_address' => $request->ip(),
                ]);

                return [
                    'valid_votes_total' => $validTotal,
                    'invalid_votes' => $nextInvalid,
                    'incoming_votes_total' => $validTotal + $nextInvalid,
                ];
            });

            return response()->json([
                'message' => $delta > 0 ? '+1 suara tidak sah tercatat.' : 'Koreksi -1 suara tidak sah tercatat.',
                'data' => $summary,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}