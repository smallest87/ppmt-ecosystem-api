<?php

use App\Http\Controllers\Api\V1\AccountRecoveryController;
use App\Http\Controllers\Api\V1\AgendaController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AspirationController;
use App\Http\Controllers\Api\V1\AuthClaimController;
use App\Http\Controllers\Api\V1\GovernanceController;
use App\Http\Controllers\Api\V1\MeetingMinuteController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicUnitController;
use App\Http\Controllers\Api\V1\SiteplanController;
use App\Http\Controllers\Api\V1\TreasuryController;
use App\Http\Controllers\Api\V1\UmkmStoreController;
use App\Http\Controllers\Api\V1\UnitInviteController;
use App\Http\Controllers\Api\V1\VerificationController;
use App\Http\Controllers\Api\V1\WhatsappContactReconciliationController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\ActivityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/budget')->group(function () {
    Route::get('/overview', [BudgetController::class, 'overview']);
    Route::post('/positions', [BudgetController::class, 'storePosition']);
    Route::patch('/positions/{position}', [BudgetController::class, 'updatePosition']);
    Route::delete('/positions/{position}', [BudgetController::class, 'destroyPosition']);
    Route::delete('/position-items/{item}', [BudgetController::class, 'destroyPositionItem']);
    Route::post('/plans/{plan}/establish', [BudgetController::class, 'establish']);
    Route::post('/plans/{plan}/reopen', [BudgetController::class, 'reopen']);
    Route::post('/ledger', [BudgetController::class, 'storeLedgerEntry']);
    Route::post('/positions/{position}/items', [BudgetController::class, 'storePositionItem']);
    Route::patch('/position-items/{item}', [BudgetController::class, 'updatePositionItem']);
    Route::put('/ledger/{entry}', [BudgetController::class, 'updateLedgerEntry']);
    Route::patch('/ledger/{entry}', [BudgetController::class, 'updateLedgerEntry']);
});

Route::prefix('v1')->group(function () {
    // 1. Endpoint Publik (Warga Umum, Form Registrasi, Pemulihan Sandi & Link Ajaib)
    Route::get('/public/units', [PublicUnitController::class, 'index']);
    Route::post('/auth/register-claim', [AuthClaimController::class, 'registerClaim']);
    Route::post('/auth/login', [AuthClaimController::class, 'login']);
    Route::post('/auth/forgot-password', [AccountRecoveryController::class, 'requestReset'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [AccountRecoveryController::class, 'confirmReset'])->middleware('throttle:5,1');

    // Surat Suara Langsung via Link Ajaib (Tanpa Wajib Login, Sekali Pakai)
    Route::get('/elections/magic/{token}', [\App\Http\Controllers\Api\V1\MagicElectionController::class, 'show'])
        ->middleware('throttle:30,1');
    Route::post('/elections/magic/{token}/vote', [\App\Http\Controllers\Api\V1\MagicElectionController::class, 'castVote'])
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
                    'global_role' => $user->profile?->global_role,
                    'is_verified' => $user->profile?->is_verified,
                    'requires_account_claim' => $user->requiresAccountClaim(),
                    'is_impersonated' => $isImpersonated,
                    'reputation_badge' => $user->profile?->reputation_badge,
                    'is_pure_system_admin' => $user->isPureSystemAdmin(),
                    'is_operator_aplikasi' => $user->isSystemAdmin(),
                    'is_ketua_paguyuban' => $user->isKetuaPaguyuban(),
                    'is_sekretaris_paguyuban' => $user->isSekretarisPaguyuban(),
                    'is_bendahara_paguyuban' => $user->isBendaharaPaguyuban(),
                    'is_seksi_ekonomi' => $user->isSeksiEkonomi(),
                    'can_manage_marketplace' => $user->canManageMarketplace(),
                    'assignable_role_options' => collect($user->assignableGovernanceRoles())->map(fn ($code) => [
                        'code' => $code,
                        'label' => \App\Models\UserGovernanceRole::labelFor($code),
                        'scope' => \App\Models\UserGovernanceRole::requiredScopeFor($code),
                        'scope_type' => \App\Models\UserGovernanceRole::requiredScopeFor($code),
                        'entity_type' => \App\Models\UserGovernanceRole::entityTypeFor($code),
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
                        'entity_type' => $r->entity_type ?? \App\Models\UserGovernanceRole::entityTypeFor($r->role_code),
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

        // 3. Endpoint Eksklusif Warga PPMT Terverifikasi & Aktif
        Route::middleware('warga.ppmt')->group(function () {

            // Pemungutan Suara Daring Warga (1 Kavling = 1 Suara)
            Route::get('/elections/online/status', [\App\Http\Controllers\Api\V1\OnlineElectionController::class, 'status']);
            Route::post('/elections/{election}/vote', [\App\Http\Controllers\Api\V1\OnlineElectionController::class, 'castVote'])
                ->middleware('throttle:10,1');
            Route::patch('/elections/{election}/units/{unit}/voting-mode', [\App\Http\Controllers\Api\V1\OnlineElectionController::class, 'updateVotingMode']);

            // Pengelolaan Pemilihan & Token Pemilih Daring (Panitia / Formatur / Pengurus Pusat)
            Route::prefix('elections/manage')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'index']);
                Route::post('/', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'store']);
                Route::patch('/{election}', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'update']);
                Route::delete('/{election}', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'destroy']);
                Route::post('/{election}/candidates', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'storeCandidate']);
                Route::post('/{election}/candidates', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'storeCandidate']);
                Route::match(['put', 'patch', 'post'], '/{election}/candidates/{candidate}', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'updateCandidate']);
                Route::delete('/{election}/candidates/{candidate}', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'destroyCandidate']);
                Route::get('/{election}/dpt', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'masterDpt']);
                Route::get('/{election}/dpt-candidates', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'dptUnitList']);
                Route::post('/{election}/dpt-toggle', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'toggleDptMembership']);
                Route::patch('/{election}/dpt/voting-mode', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'updateDptVotingMode']);
                Route::delete('/{election}/dpt', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'clearAllDpt']);
                Route::patch('/{election}/status', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'updateStatus']);
                Route::get('/{election}/voters', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'unitVoters']);
                Route::patch('/{election}/voters/{unitVoter}/attendance', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'updateVoterAttendance']);
                Route::post('/{election}/sync-voters', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'syncVoters']);
                Route::post('/{election}/voters/{unitVoter}/token', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'issueOnlineToken']);
                Route::post('/{election}/voters/{unitVoter}/magic-link', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'issueMagicLink']);
                Route::get('/{election}/results', [\App\Http\Controllers\Api\V1\ElectionAdminController::class, 'results']);
            });

            // Inventaris Aset (Mushola, Paguyuban & Fasum/PSU)
            Route::get('/assets', [AssetController::class, 'index']);
            Route::post('/assets', [AssetController::class, 'store']);
            Route::patch('/assets/{asset}', [AssetController::class, 'update']);
            Route::delete('/assets/{asset}', [AssetController::class, 'destroy']);

            Route::get('/verifications/pending', [VerificationController::class, 'pending']);
            Route::post('/verifications/approve', [VerificationController::class, 'approve']);
            Route::get('/verifications/ownership-pending', [GovernanceController::class, 'pendingOwnershipVerifications']);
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

            // Keuangan & Kas Paguyuban (Laporan Warga + Pembukuan Bendahara)
            Route::get('/treasury/public-report', [TreasuryController::class, 'publicReport']);
            Route::get('/treasury/overview', [TreasuryController::class, 'overview']);
            Route::post('/treasury/dues', [TreasuryController::class, 'setDuesStatus']);
            Route::post('/treasury/ledger', [TreasuryController::class, 'storeLedger']);
            Route::delete('/treasury/ledger/{entry}', [TreasuryController::class, 'destroyLedger']);

            // Tata Kelola Jabatan, Buku Induk, Pemulihan Sandi & Bantuan Akses Terbatas
            Route::get('/governance/occupancy-registry', [GovernanceController::class, 'occupancyRegistry']);
            Route::patch('/governance/voter-registry/{unit_code}', [GovernanceController::class, 'updateVoterRegistryUnit']);
            Route::get('/governance/roles', [GovernanceController::class, 'index']);
            Route::post('/governance/assign', [GovernanceController::class, 'assign']);
            Route::delete('/governance/roles/{role}', [GovernanceController::class, 'revoke']);
            Route::post('/governance/assisted-register', [GovernanceController::class, 'assistedRegister']);
            Route::get('/governance/access-matrix', [GovernanceController::class, 'accessMatrix']);
            Route::post('/governance/role-definitions', [GovernanceController::class, 'storeRoleDefinition']);
            Route::patch('/governance/role-definitions/{definition}', [GovernanceController::class, 'updateRoleDefinition']);
            Route::delete('/governance/role-definitions/{definition}', [GovernanceController::class, 'destroyRoleDefinition']);
            Route::patch('/governance/unit-memberships/{membership}/primary-contact', [GovernanceController::class, 'setPrimaryContact']);

            Route::get('/governance/recovery-tickets', [AccountRecoveryController::class, 'pendingTickets']);
            Route::post('/governance/recovery-tickets/{targetUser}', [AccountRecoveryController::class, 'issueTicketForUser']);
            Route::post('/governance/impersonate/{targetUser}', [AccountRecoveryController::class, 'startImpersonation']);

            // Aspirasi & Petisi Kolektif Warga
            Route::get('/aspirations', [AspirationController::class, 'index']);
            Route::post('/aspirations', [AspirationController::class, 'store']);
            Route::post('/aspirations/{aspiration}/sign', [AspirationController::class, 'sign']);
            Route::patch('/aspirations/{aspiration}/status', [AspirationController::class, 'updateStatus']);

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
        });
    });
});