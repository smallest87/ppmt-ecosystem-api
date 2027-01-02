@extends('layouts.pengurus')

@section('title', 'Panel Pengurus PPMT — PPMT Digital')
@section('page_heading', 'Panel Pengurus PPMT')

@section('content')
<div x-data="ppmtAdminHub()" x-init="init()" class="max-w-6xl mx-auto space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memverifikasi mandat jabatan pengurus PPMT...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Header Panel Pengurus -->
        <section class="bg-indigo-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-indigo-800/80 text-indigo-200 text-xs font-semibold">
                    <span>&#9733; Ruang Kerja Tata Kelola &amp; Administrasi PPMT</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold"
                    x-text="'Halo, ' + (user?.display_name || user?.name)"></h2>
                <p class="text-xs text-indigo-200">
                    Gunakan menu di sidebar kiri untuk berpindah modul sesuai bidang tugas Anda. Seluruh aktivitas kepengurusan tercatat dalam jejak audit lingkungan.
                </p>
            </div>

            <div class="flex flex-wrap gap-2 items-center">
                <template x-for="gov in (user?.governance_roles || [])" :key="gov.id">
                    <span :class="{
                                'bg-emerald-400 text-emerald-950 border-emerald-300': gov.entity_type === 'formatur',
                                'bg-amber-400 text-slate-950 border-amber-300': gov.entity_type === 'paguyuban',
                                'bg-rose-400 text-rose-950 border-rose-300': gov.entity_type === 'system'
                            }"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-extrabold shadow-sm">
                        <span x-text="gov.entity_type === 'formatur' ? '◆' : (gov.entity_type === 'system' ? '⚙' : '★')"></span>
                        <span x-text="gov.display_label"></span>
                        <span class="px-1.5 py-0.2 rounded bg-black/15 text-[10px] uppercase tracking-wider"
                            x-text="gov.entity_type === 'formatur' ? 'Formatur' : (gov.entity_type === 'system' ? 'Sistem' : 'Paguyuban')"></span>
                    </span>
                </template>

                <button type="button"
                        x-show="isFormaturMember"
                        x-cloak
                        @click="scheduleMockupOpen = true"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-emerald-950 text-xs font-extrabold shadow-sm transition cursor-pointer">
                    <span>Jadwal Pemilihan (Mockup)</span>
                </button>
            </div>
        </section>

        <!-- Stats Strip: Ringkasan Kondisi Hunian & Administrasi -->
        <section x-show="registryStats !== null" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Kavling Terdata</div>
                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-400" x-text="registryStats?.filled_units ?? 0"></span>
                    <span class="text-xs font-semibold text-slate-400" x-text="'/ ' + (registryStats?.total_units ?? 0) + ' unit'"></span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-1"
                     x-text="(registryStats?.occupied_units ?? 0) + ' Terdata • ' + (registryStats?.rented_units ?? 0) + ' Disewakan'">
                </div>
            </div>

            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Warga Terverifikasi</div>
                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900 dark:text-[#F3EFE6]" x-text="registryStats?.verified_residents ?? 0"></span>
                    <span class="text-xs font-semibold text-slate-400">akun aktif</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-1"
                     x-text="(registryStats?.unclaimed_units ?? 0) + ' kavling belum terdata'">
                </div>
            </div>

            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Antrean Verifikasi</div>
                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span :class="(pendingApprovals.length + pendingOwnerships.length) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-[#F3EFE6]'"
                          class="text-2xl font-extrabold"
                          x-text="pendingApprovals.length + pendingOwnerships.length"></span>
                    <span class="text-xs font-semibold text-slate-400">berkas</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-1"
                     x-text="pendingApprovals.length + ' warga baru • ' + pendingOwnerships.length + ' NIB SHM'">
                </div>
            </div>

            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Papan &amp; Arsip</div>
                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-indigo-700 dark:text-indigo-400" x-text="registryStats?.published_announcements ?? 0"></span>
                    <span class="text-xs font-semibold text-slate-400">pengumuman</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-1"
                     x-text="(registryStats?.total_minutes ?? 0) + ' dokumen notulensi & tatib'">
                </div>
            </div>
        </section>

        <!-- Antrean Tindak Lanjut Cepat: Verifikasi Warga & NIB SHM -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Antrean Verifikasi Sosial Warga Baru -->
            <section x-show="showVerificationPanel"
                     :class="pendingOwnerships.length > 0 ? 'lg:col-span-6' : 'lg:col-span-12'"
                     class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-3.5">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Antrean Verifikasi Warga Baru</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">Pengesahan klaim hunian/kepemilikan warga di wilayah cakupan Anda.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white text-xs font-bold shrink-0"
                          x-text="pendingApprovals.length"></span>
                </div>

                <div x-show="pendingApprovals.length === 0" class="text-xs text-slate-500 dark:text-[#B5ADA0] py-5 text-center bg-slate-50 dark:bg-[#26231F] rounded-xl border border-dashed border-slate-200 dark:border-[#38332C]">
                    Tidak ada antrean verifikasi warga baru saat ini.
                </div>

                <div class="space-y-2.5">
                    <template x-for="item in pendingApprovals" :key="item.membership_id">
                        <div class="bg-amber-50/60 dark:bg-[#2A2315] p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/50 flex items-center justify-between gap-2">
                            <div class="text-xs space-y-1 min-w-0">
                                <div class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="item.name + ' • Unit ' + item.unit_code"></div>
                                <div class="text-slate-600 dark:text-[#B5ADA0]"
                                     x-text="(item.phone ? 'WA: ' + item.phone : 'Username: @' + (item.username || '-')) + ' (' + item.sub_role.replace('_', ' ') + ')'">
                                </div>
                                <template x-if="item.guarantor_name">
                                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100/80 border border-emerald-200 text-[11px] font-semibold text-emerald-900">
                                        <span>Penjamin:</span>
                                        <span x-text="item.guarantor_name"></span>
                                    </div>
                                </template>
                            </div>
                            <button type="button" @click="approveResident(item)"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shrink-0 cursor-pointer">
                                ✓ Sahkan
                            </button>
                        </div>
                    </template>
                </div>
            </section>

            <!-- Antrean Pengesahan Bukti Kepemilikan NIB SHM -->
            <section x-show="pendingOwnerships.length > 0"
                     :class="showVerificationPanel ? 'lg:col-span-6' : 'lg:col-span-12'"
                     class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border-2 border-amber-300 space-y-3.5">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Pengesahan Bukti Kepemilikan (NIB SHM)</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">Tambahkan pengesahan jabatan Anda berdasarkan kecocokan data pemilik.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-slate-950 text-xs font-extrabold shrink-0"
                          x-text="pendingOwnerships.length"></span>
                </div>

                <div class="space-y-3">
                    <template x-for="item in pendingOwnerships" :key="item.membership_id">
                        <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-[#2A2315] border border-amber-300/70 space-y-2.5">
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-900 text-white font-extrabold"
                                              x-text="item.unit_code"></span>
                                        <span class="font-bold text-slate-900 dark:text-[#F3EFE6] text-sm" x-text="item.name"></span>
                                    </div>
                                    <span class="text-[11px] text-slate-500" x-text="item.submitted_at"></span>
                                </div>

                                <div class="text-slate-600 dark:text-[#B5ADA0]"
                                     x-text="item.owner_role_label + ' • ' + item.zone + ' • Kontak: ' + item.contact"></div>

                                <div class="p-2 rounded-lg bg-white dark:bg-[#1D1B18] border border-amber-200 dark:border-amber-800/60 text-xs flex items-center justify-between gap-2">
                                    <span>
                                        Berkas NIB SHM:
                                        <strong class="font-mono"
                                                x-text="item.can_see_raw_nib ? item.nib_shm_plain : item.nib_shm_masked"></strong>
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-600 dark:text-[#B5ADA0] text-[10px] font-semibold shrink-0"
                                          x-text="item.can_see_raw_nib ? 'Akses Legal' : 'Rahasia Tertutup'"></span>
                                </div>

                                <div x-show="item.endorsed_by_sentence"
                                     class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-semibold text-emerald-900">
                                    &#10003; <span x-text="item.endorsed_by_sentence"></span>
                                </div>
                            </div>

                            <div class="flex items-center justify-end pt-1 border-t border-amber-200/70">
                                <button type="button"
                                        @click="verifyUnitOwnership(item.unit_code, item, 'approve_shm')"
                                        class="px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                    <span x-text="item.endorsement_count > 0 ? '+ Tambahkan Pengesahan Saya' : '✓ Sahkan NIB SHM'"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

        </div>
    </div>

    <!-- Modal Mockup: Pengaturan Jadwal Pemilihan (Tim Formatur) -->
    <div x-show="scheduleMockupOpen"
         x-cloak
         @keydown.escape.window="scheduleMockupOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="scheduleMockupOpen = false"
             class="bg-white dark:bg-[#1D1B18] rounded-2xl max-w-2xl w-full border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
            <div class="bg-emerald-950 text-white px-5 py-4 flex items-center justify-between gap-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-emerald-800/80 text-emerald-200 text-[10px] font-bold uppercase tracking-wider">
                        Mockup Ruang Kerja Formatur
                    </div>
                    <h3 class="text-base sm:text-lg font-extrabold mt-1">Pengaturan Jadwal Pemilihan</h3>
                </div>
                <button type="button"
                        @click="scheduleMockupOpen = false"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white text-sm flex items-center justify-center cursor-pointer">
                    ✕
                </button>
            </div>

            <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-center justify-between gap-2">
                    <span>Data di bawah adalah <strong>contoh simulasi lokal</strong> sebelum dihubungkan ke API jadwal pemilihan.</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-950 font-bold shrink-0">Draft Formatur</span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-[#322E28] border border-slate-200 dark:border-[#38332C] rounded-xl overflow-hidden">
                    <template x-for="(stage, idx) in mockupSchedule" :key="stage.id">
                        <div class="p-3.5 bg-white dark:bg-[#1D1B18] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center"
                                          x-text="idx + 1"></span>
                                    <span class="font-bold text-slate-900 dark:text-[#F3EFE6] text-sm" x-text="stage.title"></span>
                                </div>
                                <div class="text-slate-500 dark:text-[#B5ADA0] pl-7" x-text="stage.date_range + ' • ' + stage.notes"></div>
                            </div>
                            <span :class="stage.locked ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                  class="px-2.5 py-1 rounded-full border text-[11px] font-bold self-start sm:self-center shrink-0"
                                  x-text="stage.locked ? '🔒 Terkunci' : '🔓 Terbuka'"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 dark:bg-[#26231F] border-t border-slate-200 dark:border-[#38332C] flex items-center justify-end gap-2">
                <button type="button"
                        @click="scheduleMockupOpen = false"
                        class="px-3.5 py-1.5 rounded-lg bg-white text-slate-700 border border-slate-300 text-xs font-semibold cursor-pointer">
                    Tutup Preview
                </button>
                <button type="button"
                        @click="saveScheduleMockup()"
                        class="px-4 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                    Simpan Simulasi Jadwal
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtAdminHub() {
    const loginBaseUrl = @json(route('login'));

    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        toastMessage: '',
        toastType: 'success',
        registryStats: null,
        pendingApprovals: [],
        pendingOwnerships: [],
        scheduleMockupOpen: false,
        mockupSchedule: [
            { id: 1, title: 'Pendataan & Pemutakhiran DPT', date_range: '10 – 16 Des 2026', notes: 'Sinkronisasi data warga & kavling', locked: true },
            { id: 2, title: 'Pendaftaran & Verifikasi Bakal Calon', date_range: '17 – 21 Des 2026', notes: 'Pemberkasan & syarat pencalonan', locked: false },
            { id: 3, title: 'Masa Sosialisasi & Penyampaian Visi', date_range: '22 – 26 Des 2026', notes: 'Publikasi profil & forum warga', locked: false },
            { id: 4, title: 'Hari-H Pemungutan & Rekapitulasi Suara', date_range: '27 Des 2026', notes: 'Pelaksanaan pemilihan & berita acara', locked: false }
        ],

        getIntendedTarget() {
            const raw = window.location.pathname + window.location.search;
            if (!raw.startsWith('/') || raw.startsWith('//')) {
                return '/pengurus';
            }
            try {
                const url = new URL(raw, window.location.origin);
                url.searchParams.delete('login');
                const qs = url.searchParams.toString();
                return url.pathname + (qs ? '?' + qs : '');
            } catch (e) {
                return '/pengurus';
            }
        },

        redirectToLogin() {
            const target = this.getIntendedTarget();
            try {
                localStorage.setItem('ppmt_intended_url', target);
            } catch (e) {}

            const sep = loginBaseUrl.includes('?') ? '&' : '?';
            window.location.href = loginBaseUrl + sep + 't=' + encodeURIComponent(target);
        },

        get isFormaturMember() {
            if (!this.user) return false;
            if (this.user.is_global_governor || this.user.is_operator_aplikasi) return true;
            return (this.user.governance_roles || []).some(r => r.entity_type === 'formatur');
        },

        get showVerificationPanel() {
            if (!this.user) return false;
            if (this.user.is_global_governor) return true;
            const roles = (this.user.governance_roles || []).map(r => r.role_code);
            return roles.some(code => [
                'koordinator_zona', 'koordinator_blok',
                'korzona_formatur', 'korblok_formatur'
            ].includes(code)) || this.pendingApprovals.length > 0;
        },

        saveScheduleMockup() {
            this.scheduleMockupOpen = false;
            this.toastType = 'success';
            this.toastMessage = 'Simulasi Pengaturan Jadwal Pemilihan diperbarui (mockup lokal).';
        },

        async init() {
            if (!this.token) {
                this.redirectToLogin();
                return;
            }
            await this.loadMe();
            if (!this.user?.has_admin_access) {
                window.location.href = '/dashboard';
                return;
            }

            await Promise.all([
                this.loadStatsSummary(),
                this.loadPendingApprovals(),
                this.loadPendingOwnerships()
            ]);

            window.dispatchEvent(new CustomEvent('ppmt-refresh-badges'));
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                this.user = json.data;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                this.redirectToLogin();
            } finally {
                this.loading = false;
            }
        },

        async loadStatsSummary() {
            const res = await fetch('/api/v1/governance/occupancy-registry', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.registryStats = json.data?.stats || null;
            }
        },

        async loadPendingApprovals() {
            const res = await fetch('/api/v1/verifications/pending', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.pendingApprovals = json.data || [];
            }
        },

        async loadPendingOwnerships() {
            const res = await fetch('/api/v1/verifications/ownership-pending', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.pendingOwnerships = json.data || [];
            }
        },

        async approveResident(item) {
            const res = await fetch('/api/v1/verifications/approve', {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    target_user_id: item.target_user_id,
                    unit_code: item.unit_code
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await Promise.all([this.loadPendingApprovals(), this.loadStatsSummary()]);
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal mengesahkan warga.';
            }
        },

        async verifyUnitOwnership(unitCode, member, action) {
            let nibInput = '';

            if (action === 'approve_shm') {
                if (member.can_see_raw_nib) {
                    const entered = prompt(
                        `Konfirmasi / masukkan Nomor NIB SHM untuk ${member.name} (Kavling ${unitCode}):`,
                        member.nib_shm_plain || ''
                    );
                    if (entered === null) return;
                    nibInput = entered.trim();
                } else {
                    if (!confirm(`Sahkan bukti kepemilikan NIB SHM untuk ${member.name} pada Kavling ${unitCode} atas nama jabatan Anda?`)) {
                        return;
                    }
                }
            }

            const res = await fetch(`/api/v1/verifications/ownership/${member.membership_id}`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    action: action,
                    nib_shm: nibInput || null
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await Promise.all([this.loadPendingOwnerships(), this.loadStatsSummary()]);
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal memproses pengesahan NIB SHM.';
            }
        }
    }
}
</script>
@endpush
@endsection