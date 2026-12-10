@extends('layouts.app')

@section('title', 'Kelola Pemilihan & Token Daring — Panel Pengurus PPMT')
@section('subpage_title', 'Kelola Pemilihan Daring')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtElectionManagePanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat data pengelolaan pemilihan...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Toast -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Hasil Token Terbit (Siap Kirim Manual via WA) -->
        <div x-show="issuedTokenInfo"
             x-cloak
             class="bg-emerald-50 border-2 border-emerald-300 rounded-2xl p-4 sm:p-5 space-y-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold text-emerald-950">
                    🎟️ Token Pemilih Daring Diterbitkan — Kavling <span class="font-mono" x-text="issuedTokenInfo?.unit_code"></span>
                </h3>
                <button type="button" @click="issuedTokenInfo = null" class="text-xs text-emerald-900 font-bold cursor-pointer">✕</button>
            </div>

            <div class="flex flex-wrap items-center gap-4 text-xs text-emerald-950">
                <span>Pemegang Suara: <strong x-text="issuedTokenInfo?.voter_name"></strong></span>
                <span>Kode Token: <strong class="px-2.5 py-1 rounded bg-slate-900 text-amber-300 font-mono text-sm tracking-widest" x-text="issuedTokenInfo?.plain_token"></strong></span>
                <span>Berlaku s/d: <strong x-text="issuedTokenInfo?.expires_at"></strong></span>
            </div>

            <textarea readonly rows="7"
                      class="w-full rounded-xl border-emerald-200 bg-white text-xs font-mono text-slate-800"
                      x-text="issuedTokenInfo?.wa_message || ''"></textarea>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="copyWaMessage()"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                    Salin Teks WA
                </button>
                <a x-show="issuedTokenInfo?.wa_url"
                   :href="issuedTokenInfo?.wa_url"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                    Buka WhatsApp (wa.me) ↗
                </a>
            </div>
        </div>

        <!-- Bagian Atas: Buat Sesi Baru + Daftar Sesi -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Form Buat Sesi Pemilihan Baru (5 Kolom) -->
            <section class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                    + Buat Sesi Pemilihan Baru
                </h2>

                <form @submit.prevent="createElection()" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pemilihan *</label>
                        <input type="text" x-model="createForm.title" required
                               placeholder="Pemilihan Ketua RT.5B RW.02"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Tatib Singkat</label>
                        <textarea x-model="createForm.description" rows="2"
                                  placeholder="1 kavling = 1 suara melalui perwakilan kontak utama."
                                  class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Mulai</label>
                            <input type="datetime-local" x-model="createForm.starts_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Selesai</label>
                            <input type="datetime-local" x-model="createForm.ends_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold cursor-pointer">
                        Simpan &amp; Sinkronkan DPT Kavling
                    </button>
                </form>
            </section>

            <!-- Daftar Sesi Pemilihan (7 Kolom) -->
            <section class="lg:col-span-7 bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                    Daftar Sesi Pemilihan (<span x-text="elections.length"></span>)
                </h2>

                <div x-show="elections.length === 0" class="p-6 text-center text-xs text-slate-500">
                    Belum ada sesi pemilihan.
                </div>

                <div class="space-y-3">
                    <template x-for="el in elections" :key="el.id">
                        <div @click="selectElection(el)"
                             :class="activeElection?.id === el.id
                                 ? 'border-emerald-600 bg-emerald-50/40'
                                 : 'border-slate-200 hover:bg-slate-50'"
                             class="p-4 rounded-xl border transition cursor-pointer space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-extrabold text-sm text-slate-900" x-text="el.title"></div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase"
                                      :class="{
                                          'bg-emerald-100 text-emerald-800': el.status === 'open',
                                          'bg-amber-100 text-amber-900': el.status === 'draft',
                                          'bg-slate-200 text-slate-700': el.status === 'closed'
                                      }"
                                      x-text="el.status"></span>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                                <span>Kandidat: <strong x-text="(el.candidates || []).length"></strong></span>
                                <span>Kavling Berhak: <strong x-text="el.eligible_units_count ?? 0"></strong></span>
                                <span>Sudah Memilih: <strong x-text="el.voted_units_count ?? 0"></strong></span>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <!-- Detail Sesi Terpilih: Kontrol Status, Kandidat, Rekapitulasi, & DPT Kavling -->
        <template x-if="activeElection">
            <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-6">

                <!-- Header Sesi + Tombol Kontrol -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Sesi Terpilih</div>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900" x-text="activeElection.title"></h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="syncVoters()"
                                class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-800 cursor-pointer">
                            ↻ Sinkron DPT (is_primary_contact)
                        </button>
                        <button x-show="activeElection.status !== 'open'"
                                type="button"
                                @click="changeStatus('open')"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                            Buka Pemilihan (Open)
                        </button>
                        <button x-show="activeElection.status === 'open'"
                                type="button"
                                @click="changeStatus('closed')"
                                class="px-3.5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer">
                            Tutup Pemilihan (Closed)
                        </button>
                        <button x-show="activeElection.status === 'closed'"
                                type="button"
                                @click="loadResults()"
                                class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                            Lihat Rekapitulasi
                        </button>
                    </div>
                </div>

                <!-- Rekapitulasi Jika Sudah Closed -->
                <div x-show="resultsData" class="p-4 rounded-2xl bg-slate-900 text-white space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold">Rekapitulasi Suara Masuk</h3>
                        <span class="text-xs font-mono text-amber-300" x-text="'Total Suara: ' + (resultsData?.total_ballots ?? 0)"></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        <template x-for="r in (resultsData?.candidates || [])" :key="r.id">
                            <div class="p-3 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-between">
                                <div>
                                    <div class="text-[11px] text-slate-400" x-text="'No. ' + r.number"></div>
                                    <div class="text-sm font-bold" x-text="r.name"></div>
                                </div>
                                <div class="text-xl font-extrabold font-mono text-emerald-400" x-text="r.votes"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Form Tambah Kandidat -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">+ Tambah Kandidat</h3>
                    <form @submit.prevent="addCandidate()" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">No. Urut *</label>
                            <input type="number" min="1" x-model="candForm.number" required
                                   class="w-full rounded-xl border-slate-300 bg-white text-sm font-mono">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Kandidat *</label>
                            <input type="text" x-model="candForm.name" required
                                   class="w-full rounded-xl border-slate-300 bg-white text-sm">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Visi / Misi Singkat</label>
                            <input type="text" x-model="candForm.vision_mission"
                                   class="w-full rounded-xl border-slate-300 bg-white text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit"
                                    class="w-full py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                                Tambah
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Pemilih per Kavling & Penerbitan Token Daring -->
                <div class="space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900">
                            Daftar Pemilih per Kavling (<span x-text="filteredVoters.length"></span>)
                        </h3>
                        <input type="text"
                               x-model="voterSearch"
                               placeholder="Cari kavling / nama pemegang suara..."
                               class="w-full sm:w-64 rounded-xl border-slate-300 text-xs">
                    </div>

                    <div x-show="filteredVoters.length === 0"
                         class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
                        Tidak ada data pemilih kavling yang cocok.
                    </div>

                    <!-- MODE MOBILE (< md): Compact List + Collapse/Expand Detail -->
                    <div x-show="filteredVoters.length > 0"
                         class="md:hidden divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden bg-white">
                        <template x-for="v in filteredVoters" :key="'mob-' + v.id">
                            <div class="p-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <button type="button"
                                            @click="toggleVoterExpand(v.id)"
                                            class="min-w-0 flex-1 flex items-center gap-2 text-left cursor-pointer">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-extrabold text-xs shrink-0"
                                              x-text="v.unit_code"></span>
                                        <span class="text-xs font-bold text-slate-900 truncate"
                                              x-text="v.voter_name || 'Belum ada kontak utama'"></span>
                                    </button>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span x-show="v.has_voted"
                                              class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                            Sudah Memilih
                                        </span>
                                        <span x-show="!v.has_voted && v.voter_user_id"
                                              class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                            Belum
                                        </span>
                                        <span x-show="!v.voter_user_id"
                                              class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold text-[10px]">
                                            Kosong
                                        </span>

                                        <button type="button"
                                                @click="toggleVoterExpand(v.id)"
                                                :aria-expanded="isVoterExpanded(v.id)"
                                                class="px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[10px] font-bold text-slate-700 cursor-pointer">
                                            <span x-text="isVoterExpanded(v.id) ? 'Tutup ▲' : 'Detail ▼'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="isVoterExpanded(v.id)"
                                     x-cloak
                                     class="pt-2 border-t border-slate-100 space-y-2.5 text-xs bg-slate-50/70 -mx-3 px-3 pb-1">
                                    <div class="grid grid-cols-1 gap-1.5 text-slate-700">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Pemegang Suara:</span>
                                            <span class="font-bold text-slate-900 text-right"
                                                  x-text="v.voter_name || 'Belum ada kontak utama terverifikasi'"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">No. WhatsApp:</span>
                                            <span class="font-mono text-slate-800" x-text="v.voter_phone || '-'"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Status Suara:</span>
                                            <span class="font-semibold"
                                                  :class="v.has_voted ? 'text-emerald-700' : (v.voter_user_id ? 'text-slate-700' : 'text-amber-700')"
                                                  x-text="v.has_voted ? ('Sudah Memilih' + (v.voted_at ? ' • ' + v.voted_at : '')) : (v.voter_user_id ? 'Belum Memilih' : 'Kosong / Belum Diatur')"></span>
                                        </div>
                                    </div>

                                    <div x-show="!v.has_voted && v.voter_user_id" class="pt-1 flex justify-end">
                                        <button type="button"
                                                @click="issueToken(v)"
                                                class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer">
                                            Terbitkan Token WA
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- MODE DESKTOP (>= md): Tabel Penuh -->
                    <div x-show="filteredVoters.length > 0"
                         class="hidden md:block overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                                <tr>
                                    <th class="py-2.5 px-3">Kavling</th>
                                    <th class="py-2.5 px-3">Pemegang Suara (Kontak Utama)</th>
                                    <th class="py-2.5 px-3">No. WA</th>
                                    <th class="py-2.5 px-3">Status Suara</th>
                                    <th class="py-2.5 px-3 text-right">Aksi Token Daring</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="v in filteredVoters" :key="'desk-' + v.id">
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="py-2.5 px-3 font-mono font-extrabold text-slate-900" x-text="v.unit_code"></td>
                                        <td class="py-2.5 px-3">
                                            <span x-show="v.voter_name" class="font-bold text-slate-800" x-text="v.voter_name"></span>
                                            <span x-show="!v.voter_name" class="text-amber-700 italic">Belum ada kontak utama terverifikasi</span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-slate-600" x-text="v.voter_phone || '-'"></td>
                                        <td class="py-2.5 px-3">
                                            <span x-show="v.has_voted"
                                                  class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">
                                                Sudah Memilih
                                            </span>
                                            <span x-show="!v.has_voted && v.voter_user_id"
                                                  class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                                Belum Memilih
                                            </span>
                                            <span x-show="!v.voter_user_id"
                                                  class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold text-[11px]">
                                                Kosong / Belum Diatur
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <button x-show="!v.has_voted && v.voter_user_id"
                                                    type="button"
                                                    @click="issueToken(v)"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer">
                                                Terbitkan Token WA
                                            </button>
                                            <span x-show="v.has_voted || !v.voter_user_id" class="text-slate-400 text-[11px]">—</span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

            </section>
        </template>

    </div>
</div>

@push('scripts')
<script>
function ppmtElectionManagePanel() {
    const BLOCK_ORDER = { 'R': 1, 'A': 2, 'B': 3, 'C': 4, 'D': 5 };

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        elections: [],
        activeElection: null,
        voters: [],
        expandedVoterIds: [],
        voterSearch: '',
        resultsData: null,
        issuedTokenInfo: null,
        toastMessage: '',
        toastType: 'success',
        createForm: {
            title: '',
            description: '',
            starts_at: '',
            ends_at: ''
        },
        candForm: {
            number: 1,
            name: '',
            vision_mission: ''
        },

        toggleVoterExpand(id) {
            const idx = this.expandedVoterIds.indexOf(id);
            if (idx >= 0) {
                this.expandedVoterIds.splice(idx, 1);
            } else {
                this.expandedVoterIds.push(id);
            }
        },

        isVoterExpanded(id) {
            return this.expandedVoterIds.includes(id);
        },

        resolveBlockLetter(voter) {
            const rawBlock = String(voter?.block || '').trim().toUpperCase();
            if (rawBlock && BLOCK_ORDER[rawBlock] !== undefined) {
                return rawBlock;
            }
            const code = String(voter?.unit_code || '').trim().toUpperCase();
            const match = code.match(/^([A-Z]+)/);
            return match ? match[1] : rawBlock;
        },

        compareVoterUnits(a, b) {
            const blockA = this.resolveBlockLetter(a);
            const blockB = this.resolveBlockLetter(b);
            const orderA = BLOCK_ORDER[blockA] ?? 99;
            const orderB = BLOCK_ORDER[blockB] ?? 99;

            if (orderA !== orderB) {
                return orderA - orderB;
            }

            if (blockA !== blockB) {
                return blockA.localeCompare(blockB, 'id', { sensitivity: 'base' });
            }

            return String(a?.unit_code || '').localeCompare(String(b?.unit_code || ''), 'id', {
                numeric: true,
                sensitivity: 'base'
            });
        },

        get filteredVoters() {
            const q = (this.voterSearch || '').trim().toLowerCase();
            const list = !q
                ? [...this.voters]
                : this.voters.filter(v =>
                    (v.unit_code || '').toLowerCase().includes(q) ||
                    (v.voter_name || '').toLowerCase().includes(q) ||
                    (v.voter_phone || '').toLowerCase().includes(q)
                );

            return list.sort((a, b) => this.compareVoterUnits(a, b));
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadElections();
            this.loading = false;
        },

        notify(type, msg) {
            this.toastType = type;
            this.toastMessage = msg;
        },

        async loadElections() {
            const res = await fetch('/api/v1/elections/manage', { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json();
            if (res.ok) {
                this.elections = json.data || [];
                if (this.elections.length > 0) {
                    const target = this.activeElection
                        ? (this.elections.find(e => e.id === this.activeElection.id) || this.elections[0])
                        : this.elections[0];
                    await this.selectElection(target);
                }
            } else {
                this.notify('error', json.message || 'Gagal memuat daftar pemilihan.');
            }
        },

        async selectElection(el) {
            this.activeElection = el;
            this.resultsData = null;
            this.candForm.number = (el.candidates?.length || 0) + 1;
            await this.loadVoters();
            if (el.status === 'closed') {
                await this.loadResults();
            }
        },

        async loadVoters() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/voters`, {
                headers: this.headers()
            });
            if (res.ok) {
                const json = await res.json();
                this.voters = json.data || [];
            }
        },

        async createElection() {
            const res = await fetch('/api/v1/elections/manage', {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    title: this.createForm.title,
                    description: this.createForm.description || null,
                    starts_at: this.createForm.starts_at || null,
                    ends_at: this.createForm.ends_at || null,
                    allow_online: true
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.notify('success', json.message);
                this.createForm = { title: '', description: '', starts_at: '', ends_at: '' };
                await this.loadElections();
            } else {
                this.notify('error', json.message || 'Gagal membuat sesi pemilihan.');
            }
        },

        async addCandidate() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/candidates`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify(this.candForm)
            });
            const json = await res.json();
            if (res.ok) {
                this.notify('success', json.message);
                this.candForm = {
                    number: Number(this.candForm.number || 1) + 1,
                    name: '',
                    vision_mission: ''
                };
                await this.loadElections();
            } else {
                this.notify('error', json.message || 'Gagal menambah kandidat.');
            }
        },

        async syncVoters() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/sync-voters`, {
                method: 'POST',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                const conflicts = json.data?.primary_conflicts?.length || 0;
                const extra = conflicts > 0 ? ` (Peringatan: ${conflicts} kavling memiliki >1 kontak utama)` : '';
                this.notify('success', json.message + extra);
                await this.loadVoters();
            } else {
                this.notify('error', json.message || 'Gagal menyinkronkan DPT.');
            }
        },

        async changeStatus(newStatus) {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/status`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status: newStatus })
            });
            const json = await res.json();
            if (res.ok) {
                this.notify('success', json.message);
                await this.loadElections();
            } else {
                this.notify('error', json.message || 'Gagal mengubah status sesi.');
            }
        },

        async issueToken(voterRow) {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/voters/${voterRow.id}/token`, {
                method: 'POST',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.issuedTokenInfo = json.data;
                this.notify('success', json.message);
                await this.loadVoters();
            } else {
                this.notify('error', json.message || 'Gagal menerbitkan token.');
            }
        },

        async loadResults() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/results`, {
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.resultsData = json.data;
            } else {
                this.notify('error', json.message || 'Gagal memuat rekapitulasi.');
            }
        },

        async copyWaMessage() {
            const text = this.issuedTokenInfo?.wa_message || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                this.notify('success', 'Teks pesan WhatsApp berhasil disalin ke clipboard.');
            } catch (e) {
                this.notify('error', 'Gagal menyalin otomatis, silakan salin manual dari kotak teks.');
            }
        }
    }
}
</script>
@endpush
@endsection