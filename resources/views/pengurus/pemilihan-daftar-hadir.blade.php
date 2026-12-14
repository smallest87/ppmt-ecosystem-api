@extends('layouts.app')

@section('title', 'Daftar Hadir Pemilihan — Panel Pengurus PPMT')
@section('subpage_title', 'Daftar Hadir Pemilihan')
@section('subpage_back_url', '/pengurus/pemilihan')

@section('content')
<div x-data="ppmtElectionAttendancePage()"
     x-init="init()"
     class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Toast Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
         class="p-4 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between shadow-2xs">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
    </div>

    <!-- Header Halaman & Pemilihan Sesi -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="flex-1 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                    Modul Absensi &amp; Daftar Hadir Pemilihan (Sumber: election_unit_voters)
                </div>
                <label for="attendanceElectionSelect" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                    Sesi Pemilihan
                </label>
                <select id="attendanceElectionSelect"
                        x-model="selectedElectionId"
                        @change="onElectionChange()"
                        class="w-full max-w-xl rounded-xl border-slate-300 text-sm font-bold text-slate-900">
                    <template x-for="el in elections" :key="el.id">
                        <option :value="String(el.id)"
                                x-text="el.title + (el.status ? ' (' + String(el.status).toUpperCase() + ')' : '')"></option>
                    </template>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="refreshAll()"
                        :disabled="loadingRoster || loadingAttendance"
                        class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 disabled:opacity-50 text-xs font-bold text-slate-700 cursor-pointer transition">
                    ↻ Muat Ulang
                </button>

                <a href="/pengurus/pemilihan/dpt"
                   class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-900 transition">
                    Kelola DPT Kavling
                </a>

                <a href="/pengurus/pemilihan"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    ← Kembali ke Kelola Pemilihan
                </a>
            </div>
        </div>

        <!-- Ringkasan, Filter & Pencarian (Collapsible) -->
        <div class="px-4 sm:px-6 py-3 border-b border-slate-200 bg-white">
            <button type="button"
                    @click="topInfoOpen = !topInfoOpen"
                    :aria-expanded="topInfoOpen"
                    class="w-full flex items-center justify-between gap-2 text-left text-xs sm:text-sm font-bold text-slate-900 cursor-pointer py-0.5">
                <span>Ringkasan, Filter &amp; Pencarian</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                    <span x-text="topInfoOpen ? 'Sembunyikan' : 'Tampilkan'"></span>
                    <svg class="w-4 h-4 transition-transform duration-150"
                         :class="topInfoOpen ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </span>
            </button>

            <div x-show="topInfoOpen"
                 x-cloak
                 class="mt-3 pt-3 border-t border-slate-200/80 space-y-2.5">

                <!-- Baris 1: Kavling Terwakili & Belum Terwakili -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                Kavling Hadir / Terwakili
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-emerald-900 mt-0.5 leading-tight"
                                 x-text="representedUnitsCount"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">
                                Belum Hadir
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-amber-950 mt-0.5 leading-tight"
                                 x-text="Math.max(0, totalUnitsCount - representedUnitsCount)"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Baris 2: Hadir & Tidak Hadir (Basis Pemilih Terdaftar di election_unit_voters) -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                Pemilih Hadir
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5 leading-tight"
                                 x-text="checkedInResidentCount"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700">
                                Pemilih Belum Hadir
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5 leading-tight"
                                 x-text="Math.max(0, totalRosterResidentsCount - checkedInResidentCount)"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Tab Blok -->
                <div class="flex flex-wrap items-center gap-1.5 pt-0.5" role="tablist" aria-label="Filter Blok">
                    <button type="button"
                            @click="rosterBlockFilter = ''"
                            :class="rosterBlockFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition">
                        Semua Blok
                    </button>

                    <template x-for="blk in blockTabs" :key="blk">
                        <button type="button"
                                @click="rosterBlockFilter = blk"
                                :class="rosterBlockFilter === blk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            <span x-text="blk"></span>
                        </button>
                    </template>
                </div>

                <!-- Pencarian & Filter Status Hadir -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <div class="sm:col-span-7">
                        <input type="text"
                               x-model="rosterSearch"
                               placeholder="Cari nomor kavling (misal: A-1, B-2, C-21) atau nama pemilih..."
                               class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                    </div>

                    <div class="sm:col-span-5 flex items-center gap-1.5">
                        <button type="button"
                                @click="rosterPresenceFilter = 'all'"
                                :class="rosterPresenceFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Semua
                        </button>
                        <button type="button"
                                @click="rosterPresenceFilter = 'unmarked'"
                                :class="rosterPresenceFilter === 'unmarked' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-900'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Belum Hadir
                        </button>
                        <button type="button"
                                @click="rosterPresenceFilter = 'present'"
                                :class="rosterPresenceFilter === 'present' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Hadir
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Kavling & Pemilih Terdaftar (dari election_unit_voters) -->
        <div class="px-4 sm:px-6 py-4">
            <div x-show="loadingRoster" class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                Memuat daftar pemilih dari election_unit_voters...
            </div>

            <div x-show="!loadingRoster && filteredUnitGroups.length === 0"
                 class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                Tidak ada data pada tabel election_unit_voters untuk sesi ini yang cocok dengan filter.
            </div>

            <div x-show="!loadingRoster && filteredUnitGroups.length > 0"
                 class="divide-y divide-slate-200/80 border border-slate-200 rounded-xl overflow-hidden">
                <template x-for="unitGroup in filteredUnitGroups" :key="unitGroup.key">
                    <div :class="groupHasAnyPresent(unitGroup) ? 'bg-emerald-50/35' : 'bg-white'"
                         class="p-3 sm:px-4 flex flex-col md:flex-row md:items-start justify-between gap-2.5 md:gap-3 hover:bg-slate-50/80">

                        <!-- Kode Kavling -->
                        <div class="flex items-center gap-1.5 shrink-0 md:w-32 md:pt-1">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-extrabold"
                                  x-text="unitGroup.unit_label || '-'"></span>
                        </div>

                        <!-- Pemilih Terdaftar pada election_unit_voters -->
                        <div class="flex-1 flex flex-col gap-1.5 sm:gap-2 min-w-0">
                            <template x-for="person in (unitGroup.members || [])" :key="person.key">
                                <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 py-1.5 px-2.5 rounded-xl bg-slate-50/80 border border-slate-200/60">
                                    <div class="min-w-0 flex-1 flex items-center gap-1.5 sm:gap-2">
                                        <span class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" x-text="person.name"></span>

                                        <span x-show="person.channel"
                                              class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold uppercase shrink-0"
                                              x-text="person.channel === 'online' ? 'Daring' : 'Luring'"></span>

                                        <span x-show="isPersonPresent(person)"
                                              class="hidden sm:inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold shrink-0">
                                            Hadir
                                        </span>

                                        <span x-show="isPersonPresent(person) && personAttendance(person)?.checked_in_at"
                                              class="hidden sm:inline text-[11px] text-slate-500 shrink-0"
                                              x-text="personAttendance(person)?.checked_in_at ? ('Pukul ' + formatTimeOnly(personAttendance(person).checked_in_at)) : ''"></span>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button"
                                                role="switch"
                                                :aria-checked="isPersonPresent(person)"
                                                :disabled="busyPersonKey === person.key"
                                                @click="togglePersonAttendance(person)"
                                                :class="isPersonPresent(person)
                                                    ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-700'
                                                    : 'bg-slate-200 hover:bg-slate-300 text-slate-700 border-slate-300'"
                                                class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full border text-[11px] sm:text-xs font-bold cursor-pointer transition disabled:opacity-50 shrink-0">
                                            <span :class="isPersonPresent(person) ? 'bg-white' : 'bg-slate-500'"
                                                  class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full transition"></span>
                                            <span x-text="isPersonPresent(person) ? 'Hadir' : 'Tidak Hadir'"></span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Input Manual / Tamu (Collapsible) -->
        <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50/80">
            <button type="button"
                    @click="manualInputOpen = !manualInputOpen"
                    :aria-expanded="manualInputOpen"
                    class="w-full flex items-center justify-between gap-2 text-left text-xs sm:text-sm font-bold text-slate-900 cursor-pointer py-0.5">
                <span>Input Manual / Tamu</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                    <span x-text="manualInputOpen ? 'Tutup Form' : 'Buka Form'"></span>
                    <svg class="w-4 h-4 transition-transform duration-150"
                         :class="manualInputOpen ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                    </svg>
                </span>
            </button>

            <div x-show="manualInputOpen"
                 x-cloak
                 class="mt-3 pt-3 border-t border-slate-200/80">
                <form @submit.prevent="addAttendance()" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Peserta / Tamu *</label>
                        <input type="text" x-model="form.attendee_name" required
                               placeholder="Contoh: Tamu Undangan"
                               class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Blok / Kavling / Ket.</label>
                        <input type="text" x-model="form.block_info"
                               placeholder="C-21 / Tamu"
                               class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                        <select x-model="form.status" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                            <option value="present">Hadir</option>
                            <option value="permission">Izin</option>
                            <option value="sick">Sakit</option>
                            <option value="absent">Tidak Hadir</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                        <input type="text" x-model="form.notes"
                               placeholder="Keterangan"
                               class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                    </div>
                    <div class="sm:col-span-12 flex justify-end">
                        <button type="submit"
                                class="w-full sm:w-auto py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer">
                            + Simpan Kehadiran
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </section>
</div>

@push('scripts')
<script>
function ppmtElectionAttendancePage() {
    const params = new URLSearchParams(window.location.search);
    const initialElectionParam = params.get('election_id') || params.get('eventid') || '';

    return {
        token: localStorage.getItem('ppmt_token'),
        topInfoOpen: false,
        manualInputOpen: false,
        elections: [],
        selectedElectionId: initialElectionParam,
        attendances: [],
        unitGroups: [],
        loadingRoster: false,
        loadingAttendance: false,
        rosterSearch: '',
        rosterBlockFilter: '',
        rosterPresenceFilter: 'all',
        busyPersonKey: '',
        toastMessage: '',
        toastType: 'success',
        form: {
            attendee_name: '',
            block_info: '',
            status: 'present',
            notes: ''
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        notify(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadElections();
            if (this.selectedElectionId) {
                await this.refreshAll();
            }
        },

        async loadElections() {
            const res = await fetch('/api/v1/elections/manage', { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json().catch(() => ({}));
            if (res.ok) {
                this.elections = json.data || [];
                if (!this.selectedElectionId && this.elections.length > 0) {
                    this.selectedElectionId = String(this.elections[0].id);
                }
            } else {
                this.notify(json.message || 'Gagal memuat sesi pemilihan.', 'error');
            }
        },

        async onElectionChange() {
            await this.refreshAll();
        },

        async refreshAll() {
            if (!this.selectedElectionId) return;
            await Promise.all([
                this.loadElectionUnitVoters(),
                this.loadAttendances()
            ]);
        },

        /**
         * Memuat baris dari tabel election_unit_voters untuk sesi pemilihan aktif.
         * Menormalisasi berbagai kemungkinan struktur field (unit/voter/user/dpt_candidates).
         */
        async loadElectionUnitVoters() {
            if (!this.selectedElectionId || this.loadingRoster) return;
            this.loadingRoster = true;
            try {
                // Endpoint khusus election_unit_voters bila tersedia; fallback ke dpt-candidates
                let res = await fetch(`/api/v1/elections/manage/${this.selectedElectionId}/unit-voters`, {
                    headers: this.headers()
                });
                if (!res.ok) {
                    res = await fetch(`/api/v1/elections/manage/${this.selectedElectionId}/dpt-candidates`, {
                        headers: this.headers()
                    });
                }

                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.unitGroups = [];
                    this.notify(json.message || 'Gagal memuat daftar election_unit_voters.', 'error');
                    return;
                }

                const rawRows = Array.isArray(json.data) ? json.data : [];
                const mapByUnit = new Map();

                for (const row of rawRows) {
                    // Kasus A: 1 row per unit dengan array members (seperti dpt-candidates)
                    if (Array.isArray(row.members)) {
                        const inDptMembers = row.members.filter(m => Boolean(m && m.in_dpt));
                        if (!row.in_dpt && inDptMembers.length === 0) continue;

                        const unitCode = row.unit_code || row.unit_label || '-';
                        const unitId = row.unit_id ?? row.id ?? unitCode;
                        const groupKey = `unit-${unitId}`;
                        const blockLabel = row.block ? `Blok ${row.block}` : (String(unitCode).split('-')[0] || '');

                        if (!mapByUnit.has(groupKey)) {
                            mapByUnit.set(groupKey, {
                                key: groupKey,
                                unit_id: row.unit_id ?? null,
                                unit_label: unitCode,
                                block_label: blockLabel,
                                members: []
                            });
                        }

                        const targetGroup = mapByUnit.get(groupKey);
                        const votersToAdd = inDptMembers.length > 0
                            ? inDptMembers
                            : [{
                                user_id: row.dpt_voter_user_id || null,
                                name: row.dpt_voter_name || 'Pemilih Terdaftar',
                                voting_channel: row.voting_channel || null
                            }];

                        for (const m of votersToAdd) {
                            const name = m.name || m.voter_name || 'Pemilih Terdaftar';
                            targetGroup.members.push({
                                key: `euv-${row.election_unit_voter_id || unitId}-${m.user_id || name}`,
                                election_unit_voter_id: row.election_unit_voter_id || null,
                                user_id: m.user_id || null,
                                name: name,
                                unit_label: unitCode,
                                block_label: blockLabel,
                                channel: m.voting_channel || row.voting_channel || null
                            });
                        }
                        continue;
                    }

                    // Kasus B: 1 row langsung merepresentasikan 1 record election_unit_voters
                    const unitCode = row.unit_code || row.unit?.code || row.unit_label || '-';
                    const unitId = row.unit_id ?? row.unit?.id ?? unitCode;
                    const groupKey = `unit-${unitId}`;
                    const blockLabel = row.block || row.unit?.block
                        ? `Blok ${row.block || row.unit.block}`
                        : (String(unitCode).split('-')[0] || '');

                    if (!mapByUnit.has(groupKey)) {
                        mapByUnit.set(groupKey, {
                            key: groupKey,
                            unit_id: row.unit_id ?? row.unit?.id ?? null,
                            unit_label: unitCode,
                            block_label: blockLabel,
                            members: []
                        });
                    }

                    const voterName = row.voter_name || row.user_name || row.user?.name || row.name || 'Pemilih Terdaftar';
                    mapByUnit.get(groupKey).members.push({
                        key: `euv-${row.id || unitId}-${row.user_id || voterName}`,
                        election_unit_voter_id: row.id || null,
                        user_id: row.user_id || row.user?.id || null,
                        name: voterName,
                        unit_label: unitCode,
                        block_label: blockLabel,
                        channel: row.voting_channel || null
                    });
                }

                this.unitGroups = this.sortGroupsByUnitId([...mapByUnit.values()]);
            } finally {
                this.loadingRoster = false;
            }
        },

        async loadAttendances() {
            if (!this.selectedElectionId || this.loadingAttendance) return;
            this.loadingAttendance = true;
            try {
                const res = await fetch(`/api/v1/activities/${this.selectedElectionId}/attendances`, {
                    headers: this.headers()
                });
                if (res.ok) {
                    const json = await res.json().catch(() => ({}));
                    this.attendances = json.data || [];
                }
            } finally {
                this.loadingAttendance = false;
            }
        },

        normalizeBlockLetter(groupOrPerson) {
            const rawBlock = String(groupOrPerson?.block_label || '').replace(/^blok\s+/i, '').trim();
            if (/^[A-Za-z]+$/.test(rawBlock)) {
                return rawBlock.toUpperCase();
            }
            const unitCode = String(groupOrPerson?.unit_label || '').trim();
            const match = unitCode.match(/^([A-Za-z]+)/);
            return match ? match[1].toUpperCase() : rawBlock.toUpperCase();
        },

        sortGroupsByUnitId(groups) {
            return [...groups].sort((a, b) => {
                const hasIdA = a?.unit_id !== null && a?.unit_id !== undefined && a?.unit_id !== '';
                const hasIdB = b?.unit_id !== null && b?.unit_id !== undefined && b?.unit_id !== '';

                if (hasIdA && hasIdB) {
                    const numA = Number(a.unit_id);
                    const numB = Number(b.unit_id);
                    if (!Number.isNaN(numA) && !Number.isNaN(numB) && numA !== numB) {
                        return numA - numB;
                    }
                } else if (hasIdA !== hasIdB) {
                    return hasIdA ? -1 : 1;
                }

                return String(a?.unit_label || '').localeCompare(String(b?.unit_label || ''), 'id');
            });
        },

        get blockTabs() {
            const baseBlocks = ['A', 'B', 'C', 'D'];
            const extras = new Set();
            for (const g of this.unitGroups) {
                const letter = this.normalizeBlockLetter(g);
                if (letter && !baseBlocks.includes(letter)) {
                    extras.add(letter);
                }
            }
            return [...baseBlocks, ...[...extras].sort((a, b) => a.localeCompare(b, 'id'))];
        },

        groupHasAnyPresent(unitGroup) {
            return (unitGroup?.members || []).some(p => this.isPersonPresent(p));
        },

        get totalUnitsCount() {
            return this.unitGroups.length;
        },

        get representedUnitsCount() {
            return this.unitGroups.filter(g => this.groupHasAnyPresent(g)).length;
        },

        get filteredUnitGroups() {
            const term = (this.rosterSearch || '').trim().toLowerCase();
            const filtered = this.unitGroups.filter(unitGroup => {
                if (this.rosterBlockFilter && this.normalizeBlockLetter(unitGroup) !== this.rosterBlockFilter) {
                    return false;
                }

                const members = unitGroup.members || [];
                if (this.rosterPresenceFilter === 'unmarked') {
                    const hasUnmarked = members.some(p => !this.isPersonPresent(p));
                    if (!hasUnmarked) return false;
                } else if (this.rosterPresenceFilter === 'present') {
                    const hasPresent = members.some(p => this.isPersonPresent(p));
                    if (!hasPresent) return false;
                }

                if (!term) return true;

                const unitMatch = [unitGroup.unit_label, unitGroup.block_label]
                    .filter(Boolean).join(' ').toLowerCase().includes(term);
                if (unitMatch) return true;

                return members.some(p =>
                    [p.name, p.unit_label, p.block_label]
                        .filter(Boolean).join(' ').toLowerCase().includes(term)
                );
            });

            return this.sortGroupsByUnitId(filtered);
        },

        get totalRosterResidentsCount() {
            return this.unitGroups.reduce((acc, g) => acc + (g.members || []).length, 0);
        },

        get checkedInResidentCount() {
            return this.unitGroups.reduce((acc, g) => {
                const presentInUnit = (g.members || []).filter(p => this.isPersonPresent(p)).length;
                return acc + presentInUnit;
            }, 0);
        },

        personAttendance(person) {
            if (!person) return null;
            if (person.user_id) {
                const byUser = this.attendances.find(a => Number(a.user_id) === Number(person.user_id));
                if (byUser) return byUser;
            }
            const normName = (person.name || '').trim().toLowerCase();
            const normUnit = (person.unit_label || '').trim().toLowerCase();
            return this.attendances.find(a =>
                (a.attendee_name || '').trim().toLowerCase() === normName &&
                (!normUnit || (a.block_info || '').trim().toLowerCase().includes(normUnit))
            ) || null;
        },

        isPersonPresent(person) {
            return this.personAttendance(person)?.status === 'present';
        },

        formatTimeOnly(val) {
            if (!val) return '';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        async togglePersonAttendance(person) {
            if (!this.selectedElectionId || !person) return;
            this.busyPersonKey = person.key;
            try {
                const existing = this.personAttendance(person);
                if (existing && existing.status === 'present') {
                    const res = await fetch(`/api/v1/activity-attendances/${existing.id}`, {
                        method: 'DELETE',
                        headers: this.headers()
                    });
                    if (res.ok) {
                        this.notify(`Catatan hadir ${person.name} (${person.unit_label || '-'}) dihapus.`);
                        await this.loadAttendances();
                    } else {
                        const json = await res.json().catch(() => ({}));
                        this.notify(json.message || 'Gagal menghapus catatan kehadiran.', 'error');
                    }
                    return;
                }

                const payload = {
                    user_id: person.user_id || null,
                    attendee_name: person.name,
                    block_info: person.unit_label || person.block_label || null,
                    status: 'present'
                };
                const res = await fetch(
                    existing ? `/api/v1/activity-attendances/${existing.id}` : `/api/v1/activities/${this.selectedElectionId}/attendances`,
                    { method: existing ? 'PATCH' : 'POST', headers: this.headers(), body: JSON.stringify(payload) }
                );
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.notify(`${person.name} (${person.unit_label || '-'}) dicatat Hadir.`);
                    await this.loadAttendances();
                } else {
                    this.notify(json.message || 'Gagal mencatat kehadiran.', 'error');
                }
            } finally {
                this.busyPersonKey = '';
            }
        },

        async addAttendance() {
            if (!this.selectedElectionId) return;
            const res = await fetch(`/api/v1/activities/${this.selectedElectionId}/attendances`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    attendee_name: this.form.attendee_name.trim(),
                    block_info: this.form.block_info ? this.form.block_info.trim() : null,
                    status: this.form.status || 'present',
                    notes: this.form.notes ? this.form.notes.trim() : null
                })
            });
            const json = await res.json().catch(() => ({}));
            if (res.ok) {
                this.notify(json.message || 'Kehadiran disimpan.');
                this.form = { attendee_name: '', block_info: '', status: 'present', notes: '' };
                await this.loadAttendances();
            } else {
                this.notify(json.message || 'Gagal menyimpan kehadiran.', 'error');
            }
        }
    };
}
</script>
@endpush
@endsection