@extends('layouts.app')

@section('title', 'Pendaftaran Tetangga & Jabatan — Kependudukan PPMT')
@section('subpage_title', 'Pendaftaran Tetangga & Jabatan')
@section('subpage_back_url', '/pengurus/kependudukan')

@section('content')
<div x-data="ppmtGovernanceAssignmentPanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat data pendaftaran &amp; jabatan...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-5">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-sm opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Navigasi Halaman Kependudukan -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            <a href="/pengurus/kependudukan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Buku Induk Kavling
            </a>
            <a href="/pengurus/kependudukan/pendaftaran-jabatan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-slate-900 text-white transition">
                Pendaftaran Tetangga &amp; Jabatan
            </a>
            <a href="/pengurus/kependudukan/demografi"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Demografi
            </a>
        </div>

        <!-- Antrean Pemulihan Sandi Aktif -->
        <div x-show="recoveryTickets.length > 0"
             x-cloak
             class="bg-amber-50 border border-amber-300 rounded-2xl p-4 sm:p-5 space-y-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold text-amber-950">🔑 Permintaan Pemulihan Kata Sandi Aktif</h3>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-200 text-amber-950"
                      x-text="recoveryTickets.length + ' tiket'"></span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <template x-for="t in recoveryTickets" :key="t.id">
                    <div class="bg-white rounded-xl p-3 border border-amber-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 truncate" x-text="t.user_name + ' (' + (t.unit_code || '-') + ')'"></div>
                            <div class="text-xs text-slate-500 font-mono" x-text="t.contact + ' • Sisa ' + t.expires_in_minutes + ' mnt'"></div>
                        </div>
                        <div class="px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 font-mono font-extrabold text-base tracking-widest shrink-0"
                             x-text="t.recovery_code"></div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Konten Utama Gubernur -->
        <div x-show="user?.is_global_governor" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Kolom Kiri: Daftarkan Tetangga Terkenal -->
            <section id="assisted-register"
                     class="lg:col-span-5 bg-emerald-50/60 rounded-2xl p-5 sm:p-6 shadow-sm border border-emerald-200 space-y-4">
                <div class="border-b border-emerald-200/70 pb-3">
                    <h2 class="text-base sm:text-lg font-bold text-emerald-950">Daftarkan Tetangga Terkenal</h2>
                    <p class="text-xs sm:text-sm text-emerald-800 mt-0.5">Otomatis aktif sebagai <strong>Warga PPMT</strong> tanpa menunggu antrean verifikasi.</p>
                </div>

                <form @submit.prevent="submitAssistedRegister()" class="space-y-3.5">
                    <div class="space-y-3 p-3.5 rounded-xl bg-white/90 border border-emerald-200">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Nomor WhatsApp</label>
                            <input type="tel" x-model="assistForm.phone" placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Username <span class="text-slate-400 font-normal text-xs">(opsional jika isi WA)</span></label>
                            <input type="text"
                                   x-model="assistForm.username"
                                   @input="assistForm.username = (assistForm.username || '').toLowerCase().replace(/[^a-z0-9._]/g, '')"
                                   placeholder="paksugeng.b12a"
                                   class="w-full rounded-xl border-slate-300 text-sm font-mono lowercase">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kata Sandi Sementara (Min. 8 Karakter) *</label>
                        <input type="text" x-model="assistForm.password" required minlength="8" placeholder="ppmt12345"
                               class="w-full rounded-xl border-slate-300 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" x-model="assistForm.name" required placeholder="Ahmad Fauzi"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kavling *</label>
                        <select x-model="assistForm.unit_code" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Pilih Kavling --</option>
                            <template x-for="u in allUnits" :key="u.id">
                                <option :value="u.code"
                                        x-text="u.code + ' (' + (u.zone || '-') + ') • ' + (u.occupancy_status ? formatUnitStatusShort(u.occupancy_status) : '-')">
                                </option>
                            </template>
                        </select>
                    </div>

                    <div class="space-y-3 p-3.5 rounded-xl bg-white/95 border border-emerald-200 text-sm">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" x-model="assistForm.is_owner" class="mt-1 rounded text-amber-600 focus:ring-amber-500">
                            <div class="flex-1 space-y-2">
                                <span class="font-semibold text-slate-900">Pemilik Kavling</span>
                                <div x-show="assistForm.is_owner" class="space-y-2">
                                    <select x-model="assistForm.owner_role" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="primary_owner">Pemilik Utama</option>
                                        <option value="co_owner">Pemilik Bersama</option>
                                    </select>
                                    <input type="text" x-model="assistForm.nib_shm"
                                           placeholder="Nomor NIB SHM (opsional)"
                                           class="w-full rounded-lg border-slate-300 text-sm font-mono uppercase">
                                </div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 cursor-pointer pt-2 border-t border-slate-100">
                            <input type="checkbox" x-model="assistForm.is_occupant" class="mt-1 rounded text-emerald-600 focus:ring-emerald-600">
                            <div class="flex-1 space-y-2">
                                <span class="font-semibold text-slate-900">Menghuni / Tinggal di Kavling</span>
                                <div x-show="assistForm.is_occupant">
                                    <select x-model="assistForm.resident_role" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="primary_resident">Penghuni Utama</option>
                                        <option value="family_member">Anggota Keluarga</option>
                                        <option value="co_resident">Penghuni Bersama</option>
                                        <option value="tenant" x-show="!assistForm.is_owner">Penyewa / Kontrak</option>
                                        <option value="caretaker" x-show="!assistForm.is_owner">Penjaga Rumah</option>
                                    </select>
                                </div>
                            </div>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold transition cursor-pointer">
                        Daftarkan &amp; Aktifkan Warga
                    </button>
                </form>
            </section>

            <!-- Kolom Kanan: Struktur Jabatan & Hak Akses -->
            <section class="lg:col-span-7 bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 space-y-5">
                <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Struktur Jabatan &amp; Hak Akses</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Pemisahan peran transisi <strong>Tim Formatur</strong> dan kepengurusan definitif <strong>Paguyuban</strong>.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold shrink-0"
                          x-text="governanceList.length + ' Jabatan Aktif'"></span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">◆ Tim Formatur (Transisi)</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold"
                                  x-text="formaturGovernanceList.length + ' aktif'"></span>
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                            <template x-for="gov in formaturGovernanceList" :key="gov.id">
                                <div class="p-2.5 rounded-lg bg-white border border-emerald-200 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="gov.user_name"></div>
                                        <div class="text-emerald-800 font-semibold" x-text="gov.display_label"></div>
                                        <div class="text-[11px] text-slate-500" x-text="gov.unit_codes ? 'Kavling ' + gov.unit_codes : 'Warga PPMT'"></div>
                                    </div>
                                    <button x-show="availableRoleOptions.length > 0 && gov.can_revoke !== false"
                                            type="button" @click="revokeGovernance(gov.id)"
                                            class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                                        Cabut
                                    </button>
                                </div>
                            </template>
                            <div x-show="formaturGovernanceList.length === 0" class="text-[11px] text-slate-500 italic py-2">
                                Belum ada anggota Tim Formatur yang ditetapkan.
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-amber-50/40 border border-amber-200 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-900">★ Paguyuban &amp; Sistem</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold"
                                  x-text="paguyubanGovernanceList.length + ' aktif'"></span>
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                            <template x-for="gov in paguyubanGovernanceList" :key="gov.id">
                                <div class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="gov.user_name"></div>
                                        <div class="text-amber-800 font-semibold" x-text="gov.display_label"></div>
                                        <div class="text-[11px] text-slate-500" x-text="gov.unit_codes ? 'Kavling ' + gov.unit_codes : 'Warga PPMT'"></div>
                                    </div>
                                    <button x-show="availableRoleOptions.length > 0 && gov.can_revoke !== false && !['admin', 'admin_sistem'].includes(gov.role_code)"
                                            type="button" @click="revokeGovernance(gov.id)"
                                            class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                                        Cabut
                                    </button>
                                </div>
                            </template>
                            <div x-show="paguyubanGovernanceList.length === 0" class="text-[11px] text-slate-500 italic py-2">
                                Struktur pengurus Paguyuban belum terbentuk.
                            </div>
                        </div>
                    </div>
                </div>

                <div x-show="availableRoleOptions.length > 0" class="pt-4 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">+ Tetapkan Jabatan Baru</h3>
                    <form @submit.prevent="assignGovernance()" class="space-y-3">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Pilih Warga Terverifikasi</label>
                            <select x-model="govForm.target_user_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="">-- Pilih Warga --</option>
                                <template x-for="u in verifiedResidents" :key="u.id">
                                    <option :value="u.id"
                                            x-text="(u.display_name || u.name) + ' (' + (Array.isArray(u.units) && u.units.length ? u.units.map(x => x.unit_code).join(', ') : (u.unit_codes || '-')) + ')'">
                                    </option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Jabatan / Peran</label>
                            <select x-model="govForm.role_code" @change="updateGovScopeDefault()" required class="w-full rounded-xl border-slate-300 text-sm">
                                <optgroup label="Tim Formatur (Masa Transisi)" x-show="formaturRoleOptions.length > 0">
                                    <template x-for="opt in formaturRoleOptions" :key="opt.code">
                                        <option :value="opt.code" x-text="opt.label"></option>
                                    </template>
                                </optgroup>
                                <optgroup label="Pengurus Paguyuban &amp; Teknis Sistem" x-show="nonFormaturRoleOptions.length > 0">
                                    <template x-for="opt in nonFormaturRoleOptions" :key="opt.code">
                                        <option :value="opt.code" x-text="opt.label"></option>
                                    </template>
                                </optgroup>
                            </select>
                        </div>

                        <div x-show="govForm.scope_type === 'zone'">
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Cakupan Wilayah Zona</label>
                            <select x-model="govForm.scope_value" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="ZONA-1">ZONA-1</option>
                                <option value="ZONA-2">ZONA-2</option>
                                <option value="ZONA-3">ZONA-3</option>
                                <option value="ZONA-4">ZONA-4</option>
                            </select>
                        </div>

                        <div x-show="govForm.scope_type === 'block'">
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Cakupan Blok Spesifik</label>
                            <select x-model="govForm.scope_value" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="R">Blok R</option>
                                <option value="A">Blok A</option>
                                <option value="B">Blok B</option>
                                <option value="C">Blok C</option>
                                <option value="D">Blok D</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold transition cursor-pointer">
                            Tetapkan Jabatan
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div x-show="!user?.is_global_governor" class="bg-white rounded-2xl p-8 border border-slate-200 text-center space-y-2">
            <div class="text-sm font-bold text-slate-800">Akses Terbatas</div>
            <p class="text-xs text-slate-500">Halaman pendaftaran tetangga dan penetapan jabatan hanya tersedia untuk Gubernur / Pengurus Pusat.</p>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtGovernanceAssignmentPanel() {
    const ALL_ROLE_OPTIONS = [
        { code: 'koordinator_formatur', label: 'Koordinator Tim Formatur', entity_type: 'formatur', scope_type: 'global' },
        { code: 'sekretaris_formatur', label: 'Sekretaris Tim Formatur', entity_type: 'formatur', scope_type: 'global' },
        { code: 'korzona_formatur', label: 'Koordinator Zona (Formatur)', entity_type: 'formatur', scope_type: 'zone' },
        { code: 'korblok_formatur', label: 'Koordinator Blok (Formatur)', entity_type: 'formatur', scope_type: 'block' },
        { code: 'admin_sistem', label: 'Admin Sistem', entity_type: 'system', scope_type: 'global' },
        { code: 'admin', label: 'Admin Sistem', entity_type: 'system', scope_type: 'global' },
        { code: 'operator_aplikasi', label: 'Operator Aplikasi', entity_type: 'system', scope_type: 'global' },
        { code: 'ketua_paguyuban', label: 'Ketua Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'sekretaris_paguyuban', label: 'Sekretaris Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'bendahara_paguyuban', label: 'Bendahara Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'seksi_ekonomi', label: 'Seksi Ekonomi & UMKM', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'koordinator_zona', label: 'Koordinator Zona', entity_type: 'paguyuban', scope_type: 'zone' },
        { code: 'koordinator_blok', label: 'Koordinator Blok', entity_type: 'paguyuban', scope_type: 'block' },
        { code: 'keamanan_lingkungan', label: 'Keamanan Lingkungan', entity_type: 'paguyuban', scope_type: 'global' }
    ];

    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        toastMessage: '',
        toastType: 'success',
        recoveryTickets: [],
        verifiedResidents: [],
        governanceList: [],
        allUnits: [],
        govForm: { target_user_id: '', role_code: '', scope_type: 'global', scope_value: '' },
        assistForm: {
            unit_code: '', name: '', phone: '', username: '',
            is_owner: true, owner_role: 'primary_owner',
            is_occupant: true, resident_role: 'primary_resident',
            nib_shm: '', password: ''
        },

        get availableRoleOptions() {
            if (Array.isArray(this.user?.assignable_role_options) && this.user.assignable_role_options.length > 0) {
                return this.user.assignable_role_options;
            }
            const allowed = Array.isArray(this.user?.assignable_governance_roles) ? this.user.assignable_governance_roles : [];
            return ALL_ROLE_OPTIONS.filter(opt => allowed.includes(opt.code));
        },
        get formaturRoleOptions() {
            return this.availableRoleOptions.filter(o => o.entity_type === 'formatur' || String(o.code).includes('formatur'));
        },
        get nonFormaturRoleOptions() {
            return this.availableRoleOptions.filter(o => o.entity_type !== 'formatur' && !String(o.code).includes('formatur'));
        },
        get formaturGovernanceList() {
            return this.governanceList.filter(g => g.entity_type === 'formatur' || String(g.role_code).includes('formatur'));
        },
        get paguyubanGovernanceList() {
            return this.governanceList.filter(g => g.entity_type !== 'formatur' && !String(g.role_code).includes('formatur'));
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },
        formatUnitStatusShort(status) {
            return ({ unclaimed: 'Belum Terdata', pending: 'Pending', occupied: 'Terdata', rented: 'Disewakan' })[status] || status;
        },

        async init() {
            if (!this.token) { window.location.href = '/'; return; }
            await this.loadMe();
            if (!this.user?.has_admin_access) { window.location.href = '/dashboard'; return; }
            if (!this.user?.is_global_governor) { window.location.href = '/pengurus/kependudukan'; return; }

            if (this.availableRoleOptions.length > 0) {
                this.govForm.role_code = this.availableRoleOptions[0].code;
                this.updateGovScopeDefault();
            }

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('prefill_phone') || urlParams.has('prefill_name') || urlParams.has('prefill_unit')) {
                this.assistForm.phone = urlParams.get('prefill_phone') || '';
                this.assistForm.name = urlParams.get('prefill_name') || '';
                this.assistForm.unit_code = urlParams.get('prefill_unit') || '';
                this.toastType = 'success';
                this.toastMessage = 'Data kontak dari Grup WhatsApp telah diisikan ke formulir pendaftaran.';
                window.history.replaceState({}, '', '/pengurus/kependudukan/pendaftaran-jabatan#assisted-register');
            }

            await Promise.all([this.loadRecoveryTickets(), this.loadGovernanceData()]);
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) throw new Error('Unauthorized');
                this.user = (await res.json()).data;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        },
        async loadRecoveryTickets() {
            const res = await fetch('/api/v1/governance/recovery-tickets', { headers: this.headers() });
            if (res.ok) this.recoveryTickets = (await res.json()).data || [];
        },
        async loadGovernanceData() {
            const [govRes, dirRes, unitsRes] = await Promise.all([
                fetch('/api/v1/governance/roles', { headers: this.headers() }),
                fetch('/api/v1/residents/directory', { headers: this.headers() }),
                fetch('/api/v1/public/units')
            ]);
            if (govRes.ok) this.governanceList = (await govRes.json()).data || [];
            if (dirRes.ok) this.verifiedResidents = (await dirRes.json()).data || [];
            if (unitsRes.ok) this.allUnits = ((await unitsRes.json()).data || []).filter(u => u.unit_type !== 'fasum');
        },
        updateGovScopeDefault() {
            const selected = this.availableRoleOptions.find(o => o.code === this.govForm.role_code);
            const scope = selected?.scope_type || (
                ['koordinator_zona', 'korzona_formatur'].includes(this.govForm.role_code) ? 'zone' :
                (['koordinator_blok', 'korblok_formatur'].includes(this.govForm.role_code) ? 'block' : 'global')
            );
            this.govForm.scope_type = scope;
            this.govForm.scope_value = scope === 'zone' ? 'ZONA-1' : (scope === 'block' ? 'R' : '');
        },
        async assignGovernance() {
            const res = await fetch('/api/v1/governance/assign', { method: 'POST', headers: this.headers(), body: JSON.stringify(this.govForm) });
            const json = await res.json();
            this.toastType = res.ok ? 'success' : 'error';
            this.toastMessage = json.message || (res.ok ? 'Jabatan ditetapkan.' : 'Gagal menyematkan jabatan.');
            if (res.ok) await Promise.all([this.loadMe(), this.loadGovernanceData()]);
        },
        async revokeGovernance(roleId) {
            const res = await fetch(`/api/v1/governance/roles/${roleId}`, { method: 'DELETE', headers: this.headers() });
            const json = await res.json();
            this.toastType = res.ok ? 'success' : 'error';
            this.toastMessage = json.message || (res.ok ? 'Jabatan dicabut.' : 'Gagal mencabut jabatan.');
            if (res.ok) await Promise.all([this.loadMe(), this.loadGovernanceData()]);
        },
        async submitAssistedRegister() {
            if (!this.assistForm.phone && !this.assistForm.username) {
                this.toastType = 'error'; this.toastMessage = 'Isi minimal Nomor WhatsApp atau Username.'; return;
            }
            if (!this.assistForm.is_owner && !this.assistForm.is_occupant) {
                this.toastType = 'error'; this.toastMessage = 'Centang minimal satu peran: Pemilik atau Penghuni.'; return;
            }
            const payload = {
                unit_code: this.assistForm.unit_code, name: this.assistForm.name,
                phone: this.assistForm.phone || null, username: this.assistForm.username || null,
                is_owner: Boolean(this.assistForm.is_owner), owner_role: this.assistForm.is_owner ? this.assistForm.owner_role : null,
                is_occupant: Boolean(this.assistForm.is_occupant), resident_role: this.assistForm.is_occupant ? this.assistForm.resident_role : null,
                nib_shm: this.assistForm.is_owner && (this.assistForm.nib_shm || '').trim() !== '' ? this.assistForm.nib_shm.trim() : null,
                password: this.assistForm.password
            };
            const res = await fetch('/api/v1/governance/assisted-register', { method: 'POST', headers: this.headers(), body: JSON.stringify(payload) });
            const json = await res.json();
            this.toastType = res.ok ? 'success' : 'error';
            this.toastMessage = json.message || (res.ok ? 'Warga terdaftar.' : 'Gagal mendaftarkan tetangga.');
            if (res.ok) {
                this.assistForm = { unit_code: '', name: '', phone: '', username: '', is_owner: true, owner_role: 'primary_owner', is_occupant: true, resident_role: 'primary_resident', nib_shm: '', password: '' };
                await this.loadGovernanceData();
            }
        }
    };
}
</script>
@endpush
@endsection