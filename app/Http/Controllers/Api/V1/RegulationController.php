<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Regulation;
use App\Models\RegulationAcknowledgement;
use App\Models\RegulationAmendment;
use App\Models\RegulationAmendmentVote;
use App\Models\RegulationAuditLog;
use App\Models\RegulationComment;
use App\Models\RegulationDiscussion;
use App\Models\RegulationVersion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegulationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isManager = $this->isManager($user);

        $query = Regulation::query()
            ->with(['currentVersion:id,regulation_id,version_number,version_label,status,effective_at'])
            ->withCount(['amendments', 'discussions']);

        if (! $isManager) {
            $query->whereIn('status', [
                Regulation::STATUS_PUBLIC_CONSULTATION,
                Regulation::STATUS_DELIBERATION,
                Regulation::STATUS_PUBLISHED,
                Regulation::STATUS_ARCHIVED,
            ]);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', (string) $request->string('category'));
        }

        return response()->json([
            'data' => $query->orderByDesc('id')->get(),
        ]);
    }

    public function show(Request $request, Regulation $regulation): JsonResponse
    {
        if (! $request->user()->can('view', $regulation)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $regulation->load([
            'currentVersion',
            'versions' => fn ($q) => $q->select([
                'id', 'regulation_id', 'version_number', 'version_label', 'status',
                'source_type', 'effective_at', 'approved_at', 'changelog_note', 'created_at',
            ]),
        ]);

        return response()->json(['data' => $regulation]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->isManager($user)) {
            return response()->json(['message' => 'Hanya pengurus berwenang yang dapat membuat dokumen.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:regulations,slug'],
            'code' => ['nullable', 'string', 'max:64'],
            'category' => ['required', Rule::in(['tata_tertib', 'sk_keamanan', 'lampiran_iuran', 'pedoman'])],
            'scope' => ['nullable', 'string', 'max:40'],
            'summary' => ['nullable', 'string'],
            'version_label' => ['nullable', 'string', 'max:40'],
            'content_json' => ['required', 'array'],
            'content_json.chapters' => ['required', 'array'],
            'consultation_opens_at' => ['nullable', 'date'],
            'consultation_closes_at' => ['nullable', 'date', 'after_or_equal:consultation_opens_at'],
        ]);

        $regulation = DB::transaction(function () use ($data, $user) {
            $slug = $data['slug'] ?? Str::slug($data['title']);
            if (Regulation::withTrashed()->where('slug', $slug)->exists()) {
                $slug .= '-' . Str::lower(Str::random(4));
            }

            $regulation = Regulation::create([
                'slug' => $slug,
                'code' => $data['code'] ?? null,
                'title' => $data['title'],
                'category' => $data['category'],
                'scope' => $data['scope'] ?? 'rt_05b',
                'summary' => $data['summary'] ?? null,
                'status' => Regulation::STATUS_DRAFT,
                'consultation_opens_at' => $data['consultation_opens_at'] ?? null,
                'consultation_closes_at' => $data['consultation_closes_at'] ?? null,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $version = $this->createVersionSnapshot(
                regulation: $regulation,
                contentJson: $data['content_json'],
                versionLabel: $data['version_label'] ?? 'v1.0-draft',
                sourceType: 'manual',
                parentVersionId: null,
                changelogNote: 'Draf awal dibuat.',
                actorId: $user->id,
            );

            $regulation->update(['current_version_id' => $version->id]);
            $this->logAudit($regulation->id, $version->id, $user->id, 'regulation_created', ['slug' => $slug]);

            return $regulation->fresh(['currentVersion']);
        });

        return response()->json(['data' => $regulation], 201);
    }

    public function storeVersion(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $this->isManager($user)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'version_label' => ['required', 'string', 'max:40'],
            'content_json' => ['required', 'array'],
            'content_json.chapters' => ['required', 'array'],
            'changelog_note' => ['nullable', 'string'],
            'parent_version_id' => ['nullable', 'integer', 'exists:regulation_versions,id'],
            'set_as_current' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['parent_version_id'])) {
            $belongsToRegulation = RegulationVersion::query()
                ->where('id', (int) $data['parent_version_id'])
                ->where('regulation_id', $regulation->id)
                ->exists();

            if (! $belongsToRegulation) {
                return response()->json([
                    'message' => 'Versi induk tidak sesuai dengan dokumen peraturan ini.',
                ], 422);
            }
        }

        $version = DB::transaction(function () use ($regulation, $data, $user) {
            $version = $this->createVersionSnapshot(
                regulation: $regulation,
                contentJson: $data['content_json'],
                versionLabel: $data['version_label'],
                sourceType: 'manual',
                parentVersionId: $data['parent_version_id'] ?? $regulation->current_version_id,
                changelogNote: $data['changelog_note'] ?? null,
                actorId: $user->id,
            );

            if ($data['set_as_current'] ?? true) {
                $regulation->update([
                    'current_version_id' => $version->id,
                    'updated_by' => $user->id,
                ]);
            }

            $this->logAudit($regulation->id, $version->id, $user->id, 'version_created', [
                'version_number' => $version->version_number,
                'version_label' => $version->version_label,
            ]);

            return $version;
        });

        return response()->json(['data' => $version], 201);
    }

    public function transition(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $this->isManager($user)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Regulation::STATUS_DRAFT,
                Regulation::STATUS_IN_REVIEW,
                Regulation::STATUS_PUBLIC_CONSULTATION,
                Regulation::STATUS_DELIBERATION,
                Regulation::STATUS_PUBLISHED,
                Regulation::STATUS_ARCHIVED,
            ])],
            'is_locked_for_discussion' => ['nullable', 'boolean'],
            'consultation_opens_at' => ['nullable', 'date'],
            'consultation_closes_at' => ['nullable', 'date'],
            'meeting_minute_id' => ['nullable', 'integer'],
        ]);

        if ($data['status'] === Regulation::STATUS_PUBLISHED && ! ($user->isSystemAdmin() || $user->isKetuaPaguyuban())) {
            return response()->json(['message' => 'Pengesahan (published) hanya untuk Ketua Paguyuban atau Admin.'], 403);
        }

        DB::transaction(function () use ($regulation, $data, $user) {
            $oldStatus = $regulation->status;
            $isLocked = $data['is_locked_for_discussion']
                ?? ($data['status'] === Regulation::STATUS_DELIBERATION);

            $regulation->update([
                'status' => $data['status'],
                'is_locked_for_discussion' => $isLocked,
                'consultation_opens_at' => $data['consultation_opens_at'] ?? $regulation->consultation_opens_at,
                'consultation_closes_at' => $data['consultation_closes_at'] ?? $regulation->consultation_closes_at,
                'updated_by' => $user->id,
            ]);

            if ($regulation->currentVersion) {
                $payload = ['status' => $data['status']];
                if ($data['status'] === Regulation::STATUS_PUBLISHED) {
                    $payload['approved_by'] = $user->id;
                    $payload['approved_at'] = now();
                    $payload['effective_at'] = $regulation->currentVersion->effective_at ?? now();
                    if (! empty($data['meeting_minute_id'])) {
                        $payload['meeting_minute_id'] = (int) $data['meeting_minute_id'];
                    }
                }
                $regulation->currentVersion->update($payload);
            }

            $this->logAudit($regulation->id, $regulation->current_version_id, $user->id, 'status_changed', [
                'from' => $oldStatus,
                'to' => $data['status'],
            ]);
        });

        return response()->json(['data' => $regulation->fresh(['currentVersion'])]);
    }

    public function destroy(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('delete', $regulation)) {
            return response()->json([
                'message' => 'Hanya draf internal yang dapat dihapus oleh Ketua Paguyuban atau Admin. Dokumen aktif/terpublikasi harus diarsipkan.',
            ], 403);
        }

        DB::transaction(function () use ($regulation, $user) {
            $versionId = $regulation->current_version_id;
            $slug = $regulation->slug;

            RegulationDiscussion::where('regulation_id', $regulation->id)
                ->update(['status' => 'closed']);

            RegulationAmendment::where('regulation_id', $regulation->id)
                ->where('status', 'pending')
                ->whereNull('merged_version_id')
                ->update([
                    'status' => 'rejected',
                    'reviewer_note' => 'Dibatalkan otomatis karena dokumen draf dihapus.',
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                ]);

            $this->logAudit($regulation->id, $versionId, $user->id, 'regulation_deleted', [
                'slug' => $slug,
                'status_before_delete' => $regulation->status,
            ]);

            $regulation->update(['updated_by' => $user->id]);
            $regulation->delete();
        });

        return response()->json(['message' => 'Draf peraturan berhasil dihapus (soft delete).']);
    }

    public function discussions(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $request->user()->can('view', $regulation)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $query = RegulationDiscussion::query()
            ->where('regulation_id', $regulation->id)
            ->with([
                'creator:id,name',
                'comments' => fn ($q) => $q->where('is_hidden', false)->with('author:id,name'),
            ]);

        if (! $this->isManager($user)) {
            $query->where('visibility', RegulationDiscussion::VISIBILITY_RESIDENTS);
        }

        if ($request->filled('target_path')) {
            $query->where('target_path', (string) $request->string('target_path'));
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function storeDiscussion(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'target_path' => ['nullable', 'string', 'max:120'],
            'visibility' => ['nullable', Rule::in(['pengurus_only', 'residents'])],
            'title' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:4000'],
            'stance' => ['nullable', Rule::in(['support', 'question', 'objection', 'suggestion'])],
        ]);

        $visibility = $data['visibility'] ?? RegulationDiscussion::VISIBILITY_RESIDENTS;
        if ($visibility === RegulationDiscussion::VISIBILITY_PENGURUS_ONLY && ! $this->isManager($user)) {
            return response()->json(['message' => 'Utas internal hanya untuk pengurus.'], 403);
        }

        if (! $this->isManager($user) && $regulation->status !== Regulation::STATUS_PUBLIC_CONSULTATION) {
            return response()->json(['message' => 'Pembahasan warga sedang ditutup.'], 422);
        }

        $discussion = DB::transaction(function () use ($regulation, $data, $visibility, $user) {
            $discussion = RegulationDiscussion::create([
                'regulation_id' => $regulation->id,
                'regulation_version_id' => $regulation->current_version_id,
                'target_path' => $data['target_path'] ?? 'GENERAL',
                'visibility' => $visibility,
                'title' => $data['title'] ?? null,
                'status' => 'open',
                'created_by' => $user->id,
            ]);

            RegulationComment::create([
                'discussion_id' => $discussion->id,
                'author_id' => $user->id,
                'body' => $data['body'],
                'stance' => $data['stance'] ?? 'suggestion',
            ]);

            return $discussion->load('comments.author:id,name');
        });

        return response()->json(['data' => $discussion], 201);
    }

    public function storeComment(Request $request, RegulationDiscussion $discussion): JsonResponse
    {
        $user = $request->user();
        $discussion->loadMissing('regulation');

        if (! $discussion->regulation || ! $user->can('view', $discussion->regulation)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($discussion->visibility === RegulationDiscussion::VISIBILITY_PENGURUS_ONLY && ! $this->isManager($user)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($discussion->status === 'resolved' && ! $this->isManager($user)) {
            return response()->json(['message' => 'Utas pembahasan sudah ditutup.'], 422);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
            'stance' => ['nullable', Rule::in(['support', 'question', 'objection', 'suggestion'])],
            'parent_id' => ['nullable', 'integer', 'exists:regulation_comments,id'],
        ]);

        $comment = RegulationComment::create([
            'discussion_id' => $discussion->id,
            'parent_id' => $data['parent_id'] ?? null,
            'author_id' => $user->id,
            'body' => $data['body'],
            'stance' => $data['stance'] ?? 'suggestion',
        ]);

        return response()->json(['data' => $comment->load('author:id,name')], 201);
    }

    public function amendments(Request $request, Regulation $regulation): JsonResponse
    {
        if (! $request->user()->can('view', $regulation)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $items = RegulationAmendment::query()
            ->where('regulation_id', $regulation->id)
            ->with(['proposer:id,name', 'reviewer:id,name'])
            ->withCount([
                'votes as endorse_count' => fn ($q) => $q->where('vote', 'endorse'),
                'votes as neutral_count' => fn ($q) => $q->where('vote', 'neutral'),
                'votes as oppose_count' => fn ($q) => $q->where('vote', 'oppose'),
            ])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function storeAmendment(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $regulation->isConsultationOpen() && ! $this->isManager($user)) {
            return response()->json(['message' => 'Pengajuan usulan pasal hanya dibuka saat masa pembahasan warga.'], 422);
        }

        $data = $request->validate([
            'target_path' => ['required', 'string', 'max:120'],
            'change_type' => ['required', Rule::in(['edit', 'insert', 'delete', 'clarification'])],
            'original_text' => ['nullable', 'string'],
            'proposed_text' => ['required', 'string'],
            'rationale' => ['required', 'string'],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $amendment = RegulationAmendment::create([
            'regulation_id' => $regulation->id,
            'regulation_version_id' => $regulation->current_version_id,
            'target_path' => $data['target_path'],
            'proposed_by' => $user->id,
            'unit_id' => $data['unit_id'] ?? null,
            'change_type' => $data['change_type'],
            'original_text' => $data['original_text'] ?? null,
            'proposed_text' => $data['proposed_text'],
            'rationale' => $data['rationale'],
            'status' => 'pending',
        ]);

        return response()->json(['data' => $amendment], 201);
    }

    public function voteAmendment(Request $request, RegulationAmendment $amendment): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'vote' => ['required', Rule::in(['endorse', 'neutral', 'oppose'])],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $vote = RegulationAmendmentVote::updateOrCreate(
            ['amendment_id' => $amendment->id, 'user_id' => $user->id],
            ['unit_id' => $data['unit_id'] ?? null, 'vote' => $data['vote']]
        );

        return response()->json(['data' => $vote]);
    }

    public function reviewAmendment(Request $request, RegulationAmendment $amendment): JsonResponse
    {
        $user = $request->user();
        if (! $this->isManager($user)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'accepted', 'partial', 'rejected', 'adopted_in_meeting'])],
            'reviewer_note' => ['nullable', 'string'],
        ]);

        $amendment->update([
            'status' => $data['status'],
            'reviewer_note' => $data['reviewer_note'] ?? null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return response()->json(['data' => $amendment]);
    }

    public function mergeAmendmentsDraft(Request $request, Regulation $regulation): JsonResponse
    {
        $user = $request->user();
        if (! $this->isManager($user)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'version_label' => ['required', 'string', 'max:40'],
            'amendment_ids' => ['nullable', 'array'],
            'amendment_ids.*' => ['integer', 'exists:regulation_amendments,id'],
        ]);

        $baseVersion = $regulation->currentVersion;
        if (! $baseVersion) {
            return response()->json(['message' => 'Belum ada versi dasar untuk digabungkan.'], 422);
        }

        $version = DB::transaction(function () use ($regulation, $baseVersion, $data, $user) {
            $query = RegulationAmendment::query()
                ->where('regulation_id', $regulation->id)
                ->whereNull('merged_version_id')
                ->whereIn('status', ['accepted', 'partial', 'adopted_in_meeting']);

            if (! empty($data['amendment_ids'])) {
                $query->whereIn('id', $data['amendment_ids']);
            }

            $accepted = $query->get();
            $content = $baseVersion->content_json ?? ['chapters' => []];
            $content['merged_amendments'] = $accepted->map(fn ($a) => [
                'id' => $a->id,
                'target_path' => $a->target_path,
                'change_type' => $a->change_type,
                'proposed_text' => $a->proposed_text,
                'status' => $a->status,
            ])->values()->all();

            $newVersion = $this->createVersionSnapshot(
                regulation: $regulation,
                contentJson: $content,
                versionLabel: $data['version_label'],
                sourceType: 'amendment_merge',
                parentVersionId: $baseVersion->id,
                changelogNote: 'Hasil merge ' . $accepted->count() . ' usulan redaksi.',
                actorId: $user->id,
            );

            if ($accepted->isNotEmpty()) {
                RegulationAmendment::whereIn('id', $accepted->pluck('id'))
                    ->update(['merged_version_id' => $newVersion->id]);
            }

            $regulation->update([
                'current_version_id' => $newVersion->id,
                'updated_by' => $user->id,
            ]);

            $this->logAudit($regulation->id, $newVersion->id, $user->id, 'amendment_merged', [
                'from_version_id' => $baseVersion->id,
                'amendment_ids' => $accepted->pluck('id')->all(),
            ]);

            return $newVersion;
        });

        return response()->json(['data' => $version], 201);
    }

    public function acknowledgeVersion(Request $request, RegulationVersion $version): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'ack_type' => ['required', Rule::in(['read_draft', 'endorsed_draft', 'acknowledged_active'])],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $ack = RegulationAcknowledgement::updateOrCreate(
            [
                'regulation_version_id' => $version->id,
                'user_id' => $user->id,
                'ack_type' => $data['ack_type'],
            ],
            [
                'unit_id' => $data['unit_id'] ?? null,
                'acknowledged_at' => now(),
            ]
        );

        return response()->json(['data' => $ack]);
    }

    private function createVersionSnapshot(
        Regulation $regulation,
        array $contentJson,
        string $versionLabel,
        string $sourceType,
        ?int $parentVersionId,
        ?string $changelogNote,
        int $actorId,
    ): RegulationVersion {
        $nextNumber = (int) RegulationVersion::where('regulation_id', $regulation->id)->max('version_number') + 1;
        $canonical = json_encode($contentJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return RegulationVersion::create([
            'regulation_id' => $regulation->id,
            'version_number' => $nextNumber,
            'version_label' => $versionLabel,
            'status' => $regulation->status,
            'source_type' => $sourceType,
            'parent_version_id' => $parentVersionId,
            'content_json' => $contentJson,
            'content_hash' => hash('sha256', (string) $canonical),
            'changelog_note' => $changelogNote,
            'created_by' => $actorId,
        ]);
    }

    private function logAudit(int $regulationId, ?int $versionId, int $actorId, string $action, array $meta = []): void
    {
        RegulationAuditLog::create([
            'regulation_id' => $regulationId,
            'regulation_version_id' => $versionId,
            'actor_id' => $actorId,
            'action' => $action,
            'meta_json' => $meta,
            'created_at' => now(),
        ]);
    }

    private function isManager(User $user): bool
    {
        return $user->isSystemAdmin()
            || $user->isKetuaPaguyuban()
            || $user->isSekretarisPaguyuban()
            || $user->isKoordinatorFormatur();
    }
}