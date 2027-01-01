<?php

use App\Http\Controllers\Api\V1\AccountRecoveryController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\ActivityLogController;
use App\Http\Controllers\Api\V1\AgendaController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AspirationController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AuthClaimController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\DemographicController;
use App\Http\Controllers\Api\V1\ElectionAdminController;
use App\Http\Controllers\Api\V1\GovernanceController;
use App\Http\Controllers\Api\V1\GovernanceRoleController;
use App\Http\Controllers\Api\V1\GovernanceRoleDefinitionController;
use App\Http\Controllers\Api\V1\MagicElectionController;
use App\Http\Controllers\Api\V1\MeetingMinuteController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\OccupancyRegistryController;
use App\Http\Controllers\Api\V1\OnlineElectionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicUnitController;
use App\Http\Controllers\Api\V1\RegulationController;
use App\Http\Controllers\Api\V1\ResidentOnboardingController;
use App\Http\Controllers\Api\V1\SiteplanController;
use App\Http\Controllers\Api\V1\TreasuryController;
use App\Http\Controllers\Api\V1\UmkmStoreController;
use App\Http\Controllers\Api\V1\UnitInviteController;
use App\Http\Controllers\Api\V1\UnitWalletController;
use App\Http\Controllers\Api\V1\VerificationController;
use App\Http\Controllers\Api\V1\WhatsappContactReconciliationController;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionUnitVoter;
use App\Models\UserGovernanceRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/budget')->group(function () {
    Route::get('/overview', [BudgetController::class, 'overview']);
    Route::post('/positions', [BudgetController::class, 'storePosition']);
    Route::patch('/positions/{position}', [BudgetController::class, 'updatePosition']);
    Route::delete('/positions/{position}', [BudgetController::class, 'destroyPosition']);
    Route::post('/plans/{plan}/positions/reorder', [BudgetController::class, 'reorderPositions']);
    Route::post('/positions/{position}/items/reorder', [BudgetController::class, 'reorderPositionItems']);
    Route::delete('/position-items/{item}', [BudgetController::class, 'destroyPositionItem']);
    Route::post('/plans/{plan}/establish', [BudgetController::class, 'establish']);
    Route::post('/plans/{plan}/reopen', [BudgetController::class, 'reopen']);
    Route::post('/ledger', [BudgetController::class, 'storeLedgerEntry']);
    Route::post('/positions/{position}/items', [BudgetController::class, 'storePositionItem']);
    Route::patch('/position-items/{item}', [BudgetController::class, 'updatePositionItem']);
    Route::put('/ledger/{entry}', [BudgetController::class, 'updateLedgerEntry']);
    Route::patch('/ledger/{entry}', [BudgetController::class, 'updateLedgerEntry']);
    Route::put('/plans/{plan}/opening-balance', [BudgetController::class, 'updateOpeningBalance']);
    Route::patch('/plans/{plan}/opening-balance', [BudgetController::class, 'updateOpeningBalance']);
    Route::delete('/ledger/{entry}', [BudgetController::class, 'destroyLedgerEntry']);

    // Kontribusi Non-Kas / In-Kind (terpisah dari ledger kas RT)
    Route::post('/in-kind-contributions', [BudgetController::class, 'storeInKindContribution']);
    Route::patch('/in-kind-contributions/{contribution}', [BudgetController::class, 'updateInKindContribution']);
    Route::delete('/in-kind-contributions/{contribution}', [BudgetController::class, 'destroyInKindContribution']);
});

Route::prefix('v1')->group(function () {
    // 1. Endpoint Publik (Warga Umum, Form Registrasi, Pemulihan Sandi & Link Ajaib)
    Route::get('/public/units', [PublicUnitController::class, 'index']);
    Route::post('/auth/register-claim', [AuthClaimController::class, 'registerClaim']);
    Route::post('/auth/login', [AuthClaimController::class, 'login']);
    Route::post('/auth/forgot-password', [AccountRecoveryController::class, 'requestReset'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [AccountRecoveryController::class, 'confirmReset'])->middleware('throttle:5,1');

    // Surat Suara Langsung via Link Ajaib (Tanpa Wajib Login, Sekali Pakai)
    Route::get('/elections/magic/{token}', [MagicElectionController::class, 'show'])
        ->middleware('throttle:30,1');
    Route::post('/elections/magic/{token}/vote', [MagicElectionController::class, 'castVote'])
        ->middleware('throttle:10,1');

    // 2. Endpoint Terautentikasi Dasar (Termasuk akun Pending untuk cek status profil)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', function (Request $request) {
            $user = $request->user()->load(['profile', 'unitMemberships.unit', 'governanceRoles']);
            $token = $user->currentAccessToken();
            $isImpersonated = $token && (
                str_starts_with((string) $token->name, 'impersonated-by:')
                || in_array('impersonated', $token->abilities ?? [], true)
            );

            return response()->json([
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'display_name' => $user->profile?->display_name,
                    'username' => $user->username,
                    'phone' => $user->profile?->phone,
                    'birth_date' => $user->profile?->birth_date instanceof \Carbon\CarbonInterface
                        ? $user->profile->birth_date->format('Y-m-d')
                        : ($user->profile?->birth_date ? substr((string) $user->profile->birth_date, 0, 10) : null),
                    'gender' => $user->profile?->gender,
                    'global_role' => $user->profile?->global_role,
                    'is_verified' => $user->profile?->is_verified,
                    'requires_account_claim' => $user->requiresAccountClaim(),
                    'is_impersonated' => $isImpersonated,
                    'reputation_badge' => $user->profile?->reputation_badge,
                    'is_pure_system_admin' => $user->isPureSystemAdmin(),
                    'is_operator_aplikasi' => $user->isSystemAdmin(),
                    'can_manage_role_definitions' => $user->canManageRoleDefinitions(),
                    'is_ketua_paguyuban' => $user->isKetuaPaguyuban(),
                    'is_sekretaris_paguyuban' => $user->isSekretarisPaguyuban(),
                    'is_bendahara_paguyuban' => $user->isBendaharaPaguyuban(),
                    'is_seksi_ekonomi' => $user->isSeksiEkonomi(),
                    'can_manage_marketplace' => $user->canManageMarketplace(),
                    'assignable_role_options' => collect($user->assignableGovernanceRoles())->map(fn ($code) => [
                        'code' => $code,
                        'label' => UserGovernanceRole::labelFor($code),
                        'scope' => UserGovernanceRole::requiredScopeFor($code),
                        'scope_type' => UserGovernanceRole::requiredScopeFor($code),
                        'entity_type' => UserGovernanceRole::entityTypeFor($code),
                    ])->values(),
                    'can_manage_announcements' => $user->canManageAnnouncements(),
                    'can_manage_treasury' => $user->canManageTreasury(),
                    'can_view_treasury' => $user->canViewTreasury(),
                    'is_global_governor' => $user->isGlobalGovernor(),
                    'is_koordinator_formatur' => $user->isKoordinatorFormatur(),
                    'is_pendataan_pemilih_formatur' => $user->isPendataanPemilihFormatur(),
                    'can_manage_voter_registry' => $user->canManageVoterRegistry(),
                    'has_admin_access' => $user->hasAdminAccess(),
                    'assignable_governance_roles' => $user->assignableGovernanceRoles(),
                    'governance_roles' => $user->governanceRoles->map(fn ($r) => [
                        'id' => $r->id,
                        'role_code' => $r->role_code,
                        'display_label' => $r->display_label,
                        'entity_type' => $r->entity_type ?? UserGovernanceRole::entityTypeFor($r->role_code),
                    ]),
                    'vehicles' => $user->profile?->vehicles ?? [],
                    'privacy_settings' => array_merge([
                        'show_phone' => false,
                        'show_ownership' => false,
                        'show_full_name' => false,
                    ], $user->profile?->privacy_settings ?? []),
                    'has_nik' => ! empty($user->profile?->nik_encrypted),
                    'has_kk' => ! empty($user->profile?->kk_encrypted),
                    'has_identity_docs' => ! empty($user->profile?->nik_encrypted) && ! empty($user->profile?->kk_encrypted),
                    'memberships' => $user->unitMemberships,
                ],
            ]);
        });

        Route::get('/me/security-logs', [AccountRecoveryController::class, 'mySecurityLogs']);
        Route::post('/auth/stop-impersonation', [AccountRecoveryController::class, 'stopImpersonation']);
        Route::post('/auth/claim-preseeded', [AuthClaimController::class, 'completePreseededClaim']);
        Route::post('/auth/claim-account', [AuthClaimController::class, 'completePreseededClaim']);

        // Log Aktivitas Domain (Read-Only, otorisasi dicek di ActivityLogController)
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show']);

        // 3. Endpoint Eksklusif Warga PPMT Terverifikasi & Aktif
        Route::middleware('warga.ppmt')->group(function () {

            // Pemungutan Suara Daring Warga (1 Kavling = 1 Suara)
            Route::get('/elections/online/status', [OnlineElectionController::class, 'status']);
            Route::post('/elections/{election}/vote', [OnlineElectionController::class, 'castVote'])
                ->middleware('throttle:10,1');
            Route::patch('/elections/{election}/units/{unit}/voting-mode', [OnlineElectionController::class, 'updateVotingMode']);

            // Pengelolaan Pemilihan & Token Pemilih Daring (Panitia / Formatur / Pengurus Pusat)
            Route::prefix('elections/manage')->group(function () {
                Route::get('/', [ElectionAdminController::class, 'index']);
                Route::post('/', [ElectionAdminController::class, 'store']);
                Route::patch('/{election}', [ElectionAdminController::class, 'update']);
                Route::delete('/{election}', [ElectionAdminController::class, 'destroy']);
                Route::post('/{election}/candidates', [ElectionAdminController::class, 'storeCandidate']);
                Route::match(['put', 'patch', 'post'], '/{election}/candidates/{candidate}', [ElectionAdminController::class, 'updateCandidate']);
                Route::delete('/{election}/candidates/{candidate}', [ElectionAdminController::class, 'destroyCandidate']);
                Route::get('/{election}/dpt', [ElectionAdminController::class, 'masterDpt']);
                Route::get('/{election}/dpt-candidates', [ElectionAdminController::class, 'dptUnitList']);
                Route::post('/{election}/dpt-toggle', [ElectionAdminController::class, 'toggleDptMembership']);
                Route::patch('/{election}/dpt/voting-mode', [ElectionAdminController::class, 'updateDptVotingMode']);
                Route::delete('/{election}/dpt', [ElectionAdminController::class, 'clearAllDpt']);
                Route::patch('/{election}/status', [ElectionAdminController::class, 'updateStatus']);
                Route::get('/{election}/voters', [ElectionAdminController::class, 'unitVoters']);
                Route::patch('/{election}/voters/{unitVoter}/attendance', [ElectionAdminController::class, 'updateVoterAttendance']);
                Route::patch('/{election}/voters/{unitVoter}/handover-ballot', [ElectionAdminController::class, 'markBallotHandedOver']);
                Route::post('/{election}/sync-voters', [ElectionAdminController::class, 'syncVoters']);
                Route::post('/{election}/voters/{unitVoter}/token', [ElectionAdminController::class, 'issueOnlineToken']);
                Route::post('/{election}/voters/{unitVoter}/magic-link', [ElectionAdminController::class, 'issueMagicLink']);
                Route::post('/{election}/tally/candidate', [ElectionAdminController::class, 'tallyCandidateVote']);
                Route::post('/{election}/tally/invalid', [ElectionAdminController::class, 'tallyInvalidVote']);
                Route::get('/{election}/results', [ElectionAdminController::class, 'results']);
            });

            // Inventaris Aset (Mushola, Paguyuban & Fasum/PSU)
            Route::get('/assets', [AssetController::class, 'index']);
            Route::post('/assets', [AssetController::class, 'store']);
            Route::patch('/assets/{asset}', [AssetController::class, 'update']);
            Route::delete('/assets/{asset}', [AssetController::class, 'destroy']);

            Route::get('/verifications/pending', [VerificationController::class, 'pending']);
            Route::post('/verifications/approve', [VerificationController::class, 'approve']);
            Route::get('/verifications/ownership-pending', [OccupancyRegistryController::class, 'pendingOwnershipVerifications']);
            Route::post('/verifications/ownership/{membership}', [VerificationController::class, 'verifyOwnership']);

            Route::post('/units/{unit_code}/invites', [UnitInviteController::class, 'store']);
            Route::patch('/profile', [ProfileController::class, 'updateProgressiveProfile']);
            Route::patch('/memberships/{membership}', [ProfileController::class, 'updateMembershipRole']);
            Route::get('/residents/directory', [ProfileController::class, 'directory']);

            // Pasar Tetangga & Lapak Usaha Warga
            Route::get('/umkm/my-store', [UmkmStoreController::class, 'myStore']);
            Route::get('/umkm/stores', [UmkmStoreController::class, 'index']);
            Route::post('/umkm/stores', [UmkmStoreController::class, 'store']);
            Route::patch('/umkm/stores/{store}', [UmkmStoreController::class, 'update']);
            Route::patch('/umkm/stores/{store}/status', [UmkmStoreController::class, 'updateStatus']);
            Route::post('/umkm/stores/{store}/items/image', [UmkmStoreController::class, 'uploadItemImage']);

            // Kurasi & Moderasi Pasar Tetangga (Khusus Seksi Ekonomi & Ketua Paguyuban)
            Route::get('/umkm/governance/stores', [UmkmStoreController::class, 'governanceIndex']);
            Route::patch('/umkm/governance/stores/{store}/curate', [UmkmStoreController::class, 'curate']);

            // Papan Pengumuman Paguyuban
            Route::get('/announcements', [AnnouncementController::class, 'index']);
            Route::post('/announcements', [AnnouncementController::class, 'store']);
            Route::patch('/announcements/{announcement}', [AnnouncementController::class, 'update']);
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']);

            // Agenda & Jadwal Lingkungan (Sekretaris & Ketua Paguyuban)
            Route::get('/agendas', [AgendaController::class, 'index']);
            Route::post('/agendas', [AgendaController::class, 'store']);
            Route::patch('/agendas/{agenda}', [AgendaController::class, 'update']);
            Route::delete('/agendas/{agenda}', [AgendaController::class, 'destroy']);

            // Arsip Notulensi Rapat & Tata Tertib
            Route::get('/meeting-minutes', [MeetingMinuteController::class, 'index']);
            Route::post('/meeting-minutes', [MeetingMinuteController::class, 'store']);
            Route::patch('/meeting-minutes/{meetingMinute}', [MeetingMinuteController::class, 'update']);
            Route::delete('/meeting-minutes/{meetingMinute}', [MeetingMinuteController::class, 'destroy']);

            // Dokumen Tata Tertib, Pra-Aturan, Diskusi & Usulan Perubahan Pasal
            Route::prefix('regulations')->group(function () {
                Route::get('/', [RegulationController::class, 'index']);
                Route::post('/', [RegulationController::class, 'store']);
                Route::get('/{regulation}', [RegulationController::class, 'show']);
                Route::delete('/{regulation}', [RegulationController::class, 'destroy']);
                Route::post('/{regulation}/versions', [RegulationController::class, 'storeVersion']);
                Route::post('/{regulation}/transition', [RegulationController::class, 'transition']);

                Route::get('/{regulation}/discussions', [RegulationController::class, 'discussions']);
                Route::post('/{regulation}/discussions', [RegulationController::class, 'storeDiscussion']);
                Route::post('/discussions/{discussion}/comments', [RegulationController::class, 'storeComment']);

                Route::get('/{regulation}/amendments', [RegulationController::class, 'amendments']);
                Route::post('/{regulation}/amendments', [RegulationController::class, 'storeAmendment']);
                Route::post('/amendments/{amendment}/vote', [RegulationController::class, 'voteAmendment']);
                Route::patch('/amendments/{amendment}/review', [RegulationController::class, 'reviewAmendment']);
                Route::post('/{regulation}/amendments/merge-draft', [RegulationController::class, 'mergeAmendmentsDraft']);
            });
            Route::post('/regulation-versions/{version}/acknowledge', [RegulationController::class, 'acknowledgeVersion']);

            // Keuangan & Kas Paguyuban (Laporan Warga + Pembukuan Bendahara)
            Route::get('/treasury/public-report', [TreasuryController::class, 'publicReport']);
            Route::get('/treasury/overview', [TreasuryController::class, 'overview']);
            Route::post('/treasury/dues', [TreasuryController::class, 'setDuesStatus']);
            Route::post('/treasury/ledger', [TreasuryController::class, 'storeLedger']);
            Route::delete('/treasury/ledger/{entry}', [TreasuryController::class, 'destroyLedger']);

            // Tata Kelola Jabatan, Buku Induk, Demografi, Pemulihan Sandi & Bantuan Akses Terbatas
            Route::get('/governance/occupancy-registry', [OccupancyRegistryController::class, 'occupancyRegistry']);
            Route::get('/governance/demographics', [DemographicController::class, 'demographics']);
            Route::patch('/governance/voter-registry/{unit_code}', [GovernanceController::class, 'updateVoterRegistryUnit']);
            Route::patch('/governance/units/{unit_code}', [OccupancyRegistryController::class, 'updateUnitOccupancy']);
            Route::get('/governance/roles', [GovernanceRoleController::class, 'index']);
            Route::post('/governance/assign', [GovernanceRoleController::class, 'assign']);
            Route::delete('/governance/roles/{role}', [GovernanceRoleController::class, 'revoke']);
            Route::post('/governance/assisted-register', [ResidentOnboardingController::class, 'assistedRegister']);
            Route::get('/governance/access-matrix', [GovernanceRoleDefinitionController::class, 'accessMatrix']);
            Route::post('/governance/role-definitions', [GovernanceRoleDefinitionController::class, 'storeRoleDefinition']);
            Route::patch('/governance/role-definitions/{definition}', [GovernanceRoleDefinitionController::class, 'updateRoleDefinition']);
            Route::delete('/governance/role-definitions/{definition}', [GovernanceRoleDefinitionController::class, 'destroyRoleDefinition']);
            Route::patch('/governance/role-definitions/{definition}/core', [GovernanceRoleDefinitionController::class, 'toggleRoleDefinitionCore']);
            Route::patch('/governance/unit-memberships/{membership}/primary-contact', [OccupancyRegistryController::class, 'setPrimaryContact']);

            Route::patch('/governance/memberships/{membership}', [ResidentOnboardingController::class, 'updateResidentMembership']);
            Route::delete('/governance/memberships/{membership}', [OccupancyRegistryController::class, 'destroyMembership']);
            Route::get('/governance/unassigned-residents', [ResidentOnboardingController::class, 'unassignedResidents']);
            Route::post('/governance/unassigned-residents/{user}/assign-unit', [ResidentOnboardingController::class, 'assignUnassignedResidentUnit']);
            Route::delete('/governance/unassigned-residents/{user}', [ResidentOnboardingController::class, 'destroyUnassignedResident']);

            Route::get('/governance/recovery-tickets', [AccountRecoveryController::class, 'pendingTickets']);
            Route::post('/governance/recovery-tickets/{targetUser}', [AccountRecoveryController::class, 'issueTicketForUser']);
            Route::post('/governance/impersonate/{targetUser}', [AccountRecoveryController::class, 'startImpersonation']);

            // Aspirasi & Petisi Kolektif Warga
            Route::get('/aspirations', [AspirationController::class, 'index']);
            Route::post('/aspirations', [AspirationController::class, 'store']);
            Route::post('/aspirations/{aspiration}/sign', [AspirationController::class, 'sign']);
            Route::patch('/aspirations/{aspiration}/status', [AspirationController::class, 'updateStatus']);
            Route::delete('/aspirations/{aspiration}', [AspirationController::class, 'destroy']);

            Route::get('/news', [NewsController::class, 'index']);
            Route::get('/news/{slug}', [NewsController::class, 'show']);
            Route::post('/news', [NewsController::class, 'store']);

            Route::get('/admin/news', [NewsController::class, 'adminIndex']);
            Route::patch('/admin/news/{newsArticle}', [NewsController::class, 'update']);
            Route::delete('/admin/news/{newsArticle}', [NewsController::class, 'destroy']);

            // Pemadupadanan Kontak Grup WhatsApp (Khusus Admin Sistem)
            Route::get('/admin/wa-contacts', [WhatsappContactReconciliationController::class, 'index']);
            Route::post('/admin/wa-contacts/import', [WhatsappContactReconciliationController::class, 'importCsv']);
            Route::post('/admin/wa-contacts/reconcile', [WhatsappContactReconciliationController::class, 'reconcileAll']);
            Route::patch('/admin/wa-contacts/{contact}', [WhatsappContactReconciliationController::class, 'update']);

            // Peta Kavling / Siteplan Internal (Hanya Warga PPMT Terverifikasi & Pengurus)
            Route::get('/siteplan/units', [SiteplanController::class, 'index']);

            // Kegiatan/Acara & Sumber Daya (Konsumsi, Perlengkapan, Pinjaman, Sumbangan)
            Route::get('/activities/{activity}/attendances', [ActivityController::class, 'attendances']);
            Route::post('/activities/{activity}/attendances', [ActivityController::class, 'storeAttendance']);
            Route::patch('/activity-attendances/{attendance}', [ActivityController::class, 'updateAttendance']);
            Route::delete('/activity-attendances/{attendance}', [ActivityController::class, 'destroyAttendance']);

            Route::get('/activities', [ActivityController::class, 'index']);
            Route::post('/activities', [ActivityController::class, 'store']);
            Route::get('/activities/assignees', [ActivityController::class, 'assignees']);
            Route::get('/activities/{activity}', [ActivityController::class, 'show']);
            Route::patch('/activities/{activity}', [ActivityController::class, 'update']);
            Route::delete('/activities/{activity}', [ActivityController::class, 'destroy']);

            Route::post('/activities/{activity}/resources', [ActivityController::class, 'storeResource']);
            Route::patch('/activity-resources/{resource}', [ActivityController::class, 'updateResource']);
            Route::delete('/activity-resources/{resource}', [ActivityController::class, 'destroyResource']);

            // Tim & Task List Kegiatan
            Route::get('/activities/{activity}/teams', [ActivityController::class, 'teams']);
            Route::post('/activities/{activity}/teams', [ActivityController::class, 'storeTeam']);
            Route::patch('/activity-teams/{team}', [ActivityController::class, 'updateTeam']);
            Route::delete('/activity-teams/{team}', [ActivityController::class, 'destroyTeam']);

            Route::get('/activities/{activity}/tasks', [ActivityController::class, 'tasks']);
            Route::post('/activities/{activity}/tasks', [ActivityController::class, 'storeTask']);
            Route::patch('/activity-tasks/{task}', [ActivityController::class, 'updateTask']);
            Route::delete('/activity-tasks/{task}', [ActivityController::class, 'destroyTask']);

            // Wallet Kavling & Pemungutan Iuran (Blok A, B, C, D)
            Route::prefix('wallets')->group(function () {
                // Pemungut & Bendahara (letakkan sebelum /{unitCode})
                Route::post('/topups', [UnitWalletController::class, 'storeTopup']);
                Route::get('/settlements/pending', [UnitWalletController::class, 'pendingCollections']);
                Route::post('/settlements/batches', [UnitWalletController::class, 'submitSettlementBatch']);
                Route::get('/settlements/batches', [UnitWalletController::class, 'settlementBatches']);
                Route::post('/settlements/batches/{batchId}/verify', [UnitWalletController::class, 'verifySettlementBatch']);
                Route::post('/transactions/{transactionId}/assisted-confirm', [UnitWalletController::class, 'assistedConfirm']);
                Route::post('/withdrawals/{transactionId}/settle', [UnitWalletController::class, 'settleWithdrawal']);

                // Warga & Pengurus (per kavling)
                Route::post('/allocations', [UnitWalletController::class, 'allocateDues']);
                Route::post('/withdrawals', [UnitWalletController::class, 'requestWithdrawal']);
                Route::post('/transactions/{transactionId}/confirm', [UnitWalletController::class, 'confirmTransaction']);
                Route::post('/transactions/{transactionId}/dispute', [UnitWalletController::class, 'disputeTransaction']);
                Route::get('/{unitCode}', [UnitWalletController::class, 'showWallet']);
            });
        });
    });

    // Endpoint Publik Live Stats untuk OBS (Mendukung {election} di path atau fallback auto-resolve)
    $resolveLiveStats = function (Request $request, ?int $electionId = null) {
        $election = null;

        if ($electionId !== null) {
            $election = Election::with('candidates')->find($electionId);
            if (! $election) {
                return response()->json(['message' => 'Acara pemilihan tidak ditemukan.'], 404);
            }
        } else {
            $reqId = $request->query('election_id');
            if ($reqId !== null && ctype_digit((string) $reqId)) {
                $election = Election::with('candidates')->find((int) $reqId);
            }
        }

        if (! $election && $electionId === null) {
            $election = Election::with('candidates')
                ->where('status', 'open')
                ->latest('id')
                ->first()
                ?? Election::with('candidates')->latest('id')->first();
        }

        if (! $election) {
            return response()->json([
                'election' => null,
                'dpt_total' => 0,
                'dpt_online' => 0,
                'dpt_offline' => 0,
                'hadir_total' => 0,
                'hadir_onsite' => 0,
                'hadir_online' => 0,
                'voted_total' => 0,
                'voted_online' => 0,
                'voted_offline' => 0,
                'participation_pct' => 0,
                'results_locked' => true,
                'total_ballots' => null,
                'valid_votes_total' => null,
                'invalid_votes' => null,
                'incoming_votes_total' => null,
                'candidates' => [],
                'server_now' => now()->toIso8601String(),
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $voters = ElectionUnitVoter::query()
            ->where('election_id', $election->id)
            ->get(['voting_mode', 'is_present', 'has_voted']);

        $dptTotal = $voters->count();
        $dptOnline = $voters->filter(fn ($v) => ($v->voting_mode ?? 'onsite') === 'online')->count();
        $dptOffline = max(0, $dptTotal - $dptOnline);
        $hadirOnsite = $voters->filter(fn ($v) => ($v->voting_mode ?? 'onsite') !== 'online' && (bool) $v->is_present)->count();
        $hadirOnline = $voters->filter(fn ($v) => ($v->voting_mode ?? 'onsite') === 'online' && (bool) $v->is_present)->count();
        $hadirTotal = $voters->filter(fn ($v) => (bool) $v->is_present || (bool) $v->has_voted)->count();
        $votedTotal = $voters->where('has_voted', true)->count();
        $votedOnline = $voters->filter(fn ($v) => ($v->voting_mode ?? 'onsite') === 'online' && (bool) $v->has_voted)->count();
        $votedOffline = max(0, $votedTotal - $votedOnline);
        $participationPct = $dptTotal > 0 ? round(($votedTotal / $dptTotal) * 100, 1) : 0;

        $isClosed = $election->status === 'closed';
        $counts = $isClosed
            ? ElectionBallot::where('election_id', $election->id)
                ->selectRaw('candidate_id, COUNT(*) as total')
                ->groupBy('candidate_id')
                ->pluck('total', 'candidate_id')
            : collect();

        $validVotesTotal = $isClosed ? (int) $counts->sum() : null;
        $invalidVotes = $isClosed ? (int) ($election->invalid_votes ?? 0) : null;
        $incomingVotesTotal = $isClosed ? ($validVotesTotal + $invalidVotes) : null;

        $candidates = $election->candidates
            ->sortBy('number')
            ->values()
            ->map(fn ($c) => [
                'id' => $c->id,
                'number' => $c->number,
                'name' => $c->name,
                'votes' => $isClosed ? (int) ($counts[$c->id] ?? 0) : null,
            ]);

        return response()->json([
            'election' => [
                'id' => $election->id,
                'title' => $election->title,
                'status' => $election->status,
                'starts_at' => $election->starts_at?->toIso8601String(),
                'ends_at' => $election->ends_at?->toIso8601String(),
            ],
            'dpt_total' => $dptTotal,
            'dpt_online' => $dptOnline,
            'dpt_offline' => $dptOffline,
            'hadir_total' => $hadirTotal,
            'hadir_onsite' => $hadirOnsite,
            'hadir_online' => $hadirOnline,
            'voted_total' => $votedTotal,
            'voted_online' => $votedOnline,
            'voted_offline' => $votedOffline,
            'participation_pct' => $participationPct,
            'results_locked' => ! $isClosed,
            'total_ballots' => $validVotesTotal,
            'valid_votes_total' => $validVotesTotal,
            'invalid_votes' => $invalidVotes,
            'incoming_votes_total' => $incomingVotesTotal,
            'candidates' => $candidates,
            'server_now' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    };

    Route::get('/public/elections/live-stats', fn (Request $request) => $resolveLiveStats($request, null))
        ->middleware('throttle:300,1');

    Route::get('/public/elections/{election}/live-stats', fn (Request $request, int $election) => $resolveLiveStats($request, $election))
        ->where('election', '[0-9]+')
        ->middleware('throttle:300,1');
});