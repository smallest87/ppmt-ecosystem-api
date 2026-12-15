@extends('layouts.app')

@section('title', 'Panel Pemungutan Suara Daring — Warga PPMT')
@section('subpage_title', 'Pemungutan Suara Daring')
@section('subpage_back_url', '/dashboard')

@section('content')
<div x-data="ppmtOnlineVotingPanel()" x-init="init()" class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat status hak suara &amp; panel pemilihan...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Jika Belum Ada Sesi Pemilihan -->
        <div x-show="!hasElection" class="bg-white rounded-2xl p-8 text-center border border-slate-200 space-y-2">
            <h1 class="text-lg font-extrabold text-slate-900">Belum Ada Pemungutan Suara Aktif</h1>
            <p class="text-sm text-slate-500" x-text="emptyMessage || 'Silakan pantau pengumuman resmi pengurus/formatur.'"></p>
        </div>

        <template x-if="hasElection && election">
            <div class="space-y-6">

                <!-- Pemilih Sesi Jika Tersedia > 1 Acara Pemilihan (Opsi A) -->
                <section x-show="elections.length > 1"
                         class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-extrabold text-slate-900">Pilih Acara Pemilihan</div>
                        <p class="text-[11px] text-slate-500">
                            Sesi berstatus <strong>DIBUKA (OPEN)</strong> diprioritaskan otomatis. Sesi lain hanya dapat ditinjau sesuai statusnya.
                        </p>
                    </div>

                    <select :value="String(election.id)"
                            @change="switchElection($event.target.value)"
                            class="w-full sm:w-80 rounded-xl border-slate-300 bg-slate-50 text-xs font-bold text-slate-800">
                        <template x-for="item in elections" :key="item.id">
                            <option :value="String(item.id)"
                                    x-text="`[#${item.id}] ${item.title} — ${statusLabel(item)}`"></option>
                        </template>
                    </select>
                </section>

                <!-- Header Sesi Pemilihan -->
                <section class="bg-slate-900 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 text-slate-200 font-mono text-xs font-bold"
                                  x-text="'Acara #' + election.id"></span>

                            <span class="px-3 py-1 rounded-full text-xs font-bold border"
                                  :class="election.is_currently_open
                                      ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/30'
                                      : (election.status === 'draft'
                                          ? 'bg-amber-500/20 text-amber-200 border-amber-400/30'
                                          : 'bg-slate-500/20 text-slate-200 border-slate-400/30')"
                                  x-text="election.is_currently_open ? '● Pemungutan Suara Daring Dibuka' : ('Status Sesi: ' + statusLabel(election))">
                            </span>
                        </div>

                        <span class="text-xs text-slate-300 font-mono"
                              x-text="'Partisipasi Kavling: ' + (participation.voted_units ?? 0) + ' / ' + (participation.eligible_units ?? 0)">
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-extrabold" x-text="election.title"></h1>
                    <p x-show="election.description" class="text-xs sm:text-sm text-slate-300 leading-relaxed" x-text="election.description"></p>

                    <div class="flex flex-wrap gap-4 text-xs text-slate-300 pt-1">
                        <span x-show="election.starts_at">Mulai: <strong class="text-white" x-text="election.starts_at"></strong></span>
                        <span x-show="election.ends_at">Berakhir: <strong class="text-white" x-text="election.ends_at"></strong></span>
                    </div>
                </section>

                <!-- Status Hak Suara Kavling Milik Akun Ini -->
                <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Status Hak Suara Kavling Anda</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Aturan: <strong>1 kavling = 1 suara</strong>, diwakili oleh pemegang suara (kontak utama) kavling yang sah.
                            </p>
                        </div>
                        <button type="button"
                                @click="loadStatus(election?.id)"
                                class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                            Muat Ulang
                        </button>
                    </div>

                    <div x-show="myUnits.length === 0"
                         class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900"
                         x-text="myActiveUnitsCount === 0
                             ? 'Akun Anda belum memiliki keanggotaan kavling yang disetujui & aktif pada pendataan. Hubungi Tim Formatur / Pengurus jika ini kekeliruan.'
                             : 'Kavling Anda belum terdaftar pada DPT sesi pemilihan ini (atau DPT sesi ini belum disusun oleh panitia).'">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="u in myUnits" :key="u.unit_voter_id">
                            <div @click="selectVotingUnit(u)"
                                 :class="selectedUnitId === u.unit_id
                                     ? 'border-emerald-600 bg-emerald-50/60 ring-2 ring-emerald-500/20'
                                     : 'border-slate-200 bg-slate-50/50 hover:bg-white'"
                                 class="p-4 rounded-xl border transition cursor-pointer space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-900 text-white font-mono font-extrabold text-xs"
                                          x-text="u.unit_code"></span>

                                    <span x-show="u.has_voted"
                                          class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                                        ✓ Suara Sudah Masuk
                                    </span>
                                    <span x-show="!u.has_voted && u.is_my_voting_right"
                                          class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[11px] font-bold">
                                        Berhak Memilih
                                    </span>
                                    <span x-show="!u.has_voted && !u.is_my_voting_right"
                                          class="px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[11px] font-bold">
                                        Diwakili Anggota Lain
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2 text-xs text-slate-700">
                                    <span>
                                        Perwakilan Suara: <strong x-text="u.representative_name"></strong>
                                    </span>

                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase"
                                          :class="(u.voting_mode || 'onsite') === 'online'
                                              ? 'bg-sky-50 text-sky-700 border border-sky-200'
                                              : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                          x-text="(u.voting_mode || 'onsite') === 'online' ? 'Mode: Daring' : 'Mode: Luring'">
                                    </span>
                                </div>

                                <div x-show="u.is_my_voting_right && !u.has_voted && election.status !== 'closed'"
                                     @click.stop
                                     class="pt-2 border-t border-slate-200/80 flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-slate-600">Pilih Rencana Mode:</span>
                                    <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                                        <button type="button"
                                                :disabled="updatingModeUnitId === u.unit_id"
                                                @click="setMyVotingMode(u, 'onsite')"
                                                :class="(u.voting_mode || 'onsite') === 'onsite'
                                                    ? 'bg-amber-500 text-white'
                                                    : 'text-slate-700 hover:bg-slate-100'"
                                                class="px-2.5 py-1 rounded-md text-[11px] font-bold cursor-pointer transition disabled:opacity-40">
                                            Luring
                                        </button>
                                        <button type="button"
                                                :disabled="updatingModeUnitId === u.unit_id"
                                                @click="setMyVotingMode(u, 'online')"
                                                :class="u.voting_mode === 'online'
                                                    ? 'bg-sky-600 text-white'
                                                    : 'text-slate-700 hover:bg-slate-100'"
                                                class="px-2.5 py-1 rounded-md text-[11px] font-bold cursor-pointer transition disabled:opacity-40">
                                            Daring
                                        </button>
                                    </div>
                                </div>

                                <div x-show="u.has_voted && u.voted_at" class="text-[11px] text-emerald-700 font-medium"
                                     x-text="'Tercatat pada ' + u.voted_at"></div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- Panel Bilik Suara Daring -->
                <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Bilik Pemungutan Suara</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Pilih kandidat di bawah ini. Suara dicatat secara rahasia/anonim dan tidak dapat diubah setelah dikirim.
                        </p>
                    </div>

                    <!-- Pesan Jika Tidak Bisa Memilih -->
                    <div x-show="!canVoteSelectedUnit"
                         class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-700"
                         x-text="voteBlockedReason">
                    </div>

                    <!-- Form Pemilihan Bila Memenuhi Syarat -->
                    <form x-show="canVoteSelectedUnit" @submit.prevent="submitVote()" class="space-y-5">
                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 flex flex-wrap items-center justify-between gap-2">
                            <span>
                                Kavling terpilih: <strong class="font-mono text-sm" x-text="selectedUnitObj?.unit_code || '-'"></strong>
                            </span>
                            <span x-show="selectedUnitObj?.requires_access_token" class="font-bold text-emerald-800">
                                🔒 Memerlukan Kode Token Pemilih
                            </span>
                        </div>

                        <!-- Input Token 6-Digit Jika Diaktifkan Panitia -->
                        <div x-show="selectedUnitObj?.requires_access_token" class="max-w-xs">
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Kode Token Pemilih (6 Digit) *
                            </label>
                            <input type="text"
                                   x-model="accessToken"
                                   maxlength="10"
                                   placeholder="Contoh: 482910"
                                   class="w-full rounded-xl border-slate-300 text-sm font-mono tracking-widest uppercase">
                            <p class="text-[11px] text-slate-500 mt-1">
                                Masukkan kode yang dikirimkan panitia ke WhatsApp Anda.
                            </p>
                        </div>

                        <!-- Daftar Kandidat -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <template x-for="cand in candidates" :key="cand.id">
                                <label @click="selectedCandidateId = cand.id"
                                       :class="selectedCandidateId === cand.id
                                           ? 'border-emerald-700 bg-emerald-50/70 ring-2 ring-emerald-600/20'
                                           : 'border-slate-200 bg-white hover:border-slate-300'"
                                       class="p-4 rounded-2xl border-2 transition cursor-pointer flex flex-col justify-between gap-3">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono font-extrabold text-xs"
                                                  x-text="'No. Urut ' + cand.number"></span>
                                            <input type="radio"
                                                   name="candidate_choice"
                                                   :value="cand.id"
                                                   :checked="selectedCandidateId === cand.id"
                                                   class="text-emerald-700 focus:ring-emerald-600">
                                        </div>
                                        <div class="text-base font-extrabold text-slate-900" x-text="cand.name"></div>
                                        <p x-show="cand.vision_mission"
                                           class="text-xs text-slate-600 whitespace-pre-line leading-relaxed"
                                           x-text="cand.vision_mission"></p>
                                    </div>
                                </label>
                            </template>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit"
                                    :disabled="submitting || !selectedCandidateId"
                                    class="px-6 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-sm font-extrabold shadow-sm transition cursor-pointer">
                                <span x-text="submitting ? 'Mengirim Suara...' : 'Kirim Suara Sah Kavling'"></span>
                            </button>
                        </div>
                    </form>
                </section>

            </div>
        </template>

    </div>
</div>

@push('scripts')
<script>
function ppmtOnlineVotingPanel() {
    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        submitting: false,
        updatingModeUnitId: null,
        hasElection: false,
        emptyMessage: '',
        elections: [],
        election: null,
        participation: {},
        myUnits: [],
        myActiveUnitsCount: 0,
        candidates: [],
        selectedUnitId: null,
        selectedCandidateId: null,
        accessToken: '',
        toastMessage: '',
        toastType: 'success',

        statusLabel(el) {
            if (!el) return '-';
            if (el.is_currently_open) return 'DIBUKA (OPEN)';
            if (el.status === 'open') return 'OPEN (DI LUAR JADWAL)';
            if (el.status === 'draft') return 'DRAFT (PERSIAPAN)';
            if (el.status === 'closed') return 'DITUTUP (CLOSED)';
            return String(el.status || '').toUpperCase();
        },

        syncUrlElectionId(id) {
            if (!id || typeof window === 'undefined') return;
            const url = new URL(window.location.href);
            url.searchParams.set('election_id', String(id));
            window.history.replaceState({}, '', url.toString());
        },

        get selectedUnitObj() {
            return this.myUnits.find(u => u.unit_id === this.selectedUnitId) || null;
        },

        get canVoteSelectedUnit() {
            if (!this.election?.is_currently_open) return false;
            const u = this.selectedUnitObj;
            if (!u) return false;
            return Boolean(u.is_my_voting_right && !u.has_voted);
        },

        get voteBlockedReason() {
            if (this.election?.status === 'draft') {
                return 'Sesi pemilihan ini masih berstatus DRAFT (persiapan panitia). Bilik suara belum dibuka.';
            }
            if (this.election?.status === 'closed') {
                return 'Sesi pemilihan ini sudah DITUTUP (CLOSED).';
            }
            if (!this.election?.allow_online) {
                return 'Pemungutan suara daring tidak diaktifkan untuk sesi pemilihan ini.';
            }
            if (!this.election?.is_currently_open) {
                return 'Pemungutan suara daring sedang tidak dibuka atau berada di luar jadwal waktu pemilihan.';
            }
            const u = this.selectedUnitObj;
            if (!u) {
                return 'Pilih kavling terlebih dahulu.';
            }
            if (u.has_voted) {
                return `Hak suara untuk Kavling ${u.unit_code} sudah digunakan (${u.voted_at || 'tercatat'}).`;
            }
            if (!u.is_my_voting_right) {
                return `Hak suara Kavling ${u.unit_code} dipegang oleh ${u.representative_name} (Kontak Utama kavling).`;
            }
            return 'Hak suara tidak tersedia.';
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
            const params = new URLSearchParams(window.location.search);
            const preferredId = Number(params.get('election_id') || 0) || null;
            await this.loadStatus(preferredId);
            this.loading = false;
        },

        async switchElection(electionId) {
            const id = Number(electionId || 0) || null;
            if (!id || id === this.election?.id) return;
            this.selectedCandidateId = null;
            this.accessToken = '';
            await this.loadStatus(id);
        },

        async loadStatus(preferredElectionId = null) {
            const query = preferredElectionId ? `?election_id=${encodeURIComponent(preferredElectionId)}` : '';
            const res = await fetch(`/api/v1/elections/online/status${query}`, { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json();
            if (!res.ok) {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal memuat status pemilihan.';
                return;
            }

            const data = json.data || {};
            this.hasElection = Boolean(data.has_election);
            this.emptyMessage = data.message || '';
            this.elections = data.elections || [];
            this.election = data.election || null;
            this.participation = data.participation || {};
            this.myUnits = data.my_units || [];
            this.candidates = data.candidates || [];
            this.myActiveUnitsCount = Number(data.my_active_units_count ?? 0);

            if (this.election?.id) {
                this.syncUrlElectionId(this.election.id);
            }

            if (this.myUnits.length > 0) {
                const currentStillExists = this.myUnits.some(u => u.unit_id === this.selectedUnitId);
                if (!currentStillExists) {
                    const firstEligible = this.myUnits.find(u => u.is_my_voting_right && !u.has_voted)
                        || this.myUnits.find(u => u.is_my_voting_right)
                        || this.myUnits[0];
                    this.selectedUnitId = firstEligible.unit_id;
                }
            } else {
                this.selectedUnitId = null;
            }
        },

        selectVotingUnit(unit) {
            this.selectedUnitId = unit.unit_id;
            this.accessToken = '';
        },

        async setMyVotingMode(unit, mode) {
            if (!unit || !this.election?.id || this.updatingModeUnitId) return;
            this.updatingModeUnitId = unit.unit_id;
            try {
                const res = await fetch(`/api/v1/elections/${this.election.id}/units/${unit.unit_id}/voting-mode`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({ voting_mode: mode })
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || `Mode pemilihan Kavling ${unit.unit_code} diperbarui.`;
                    await this.loadStatus(this.election.id);
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal memperbarui mode pemilihan.';
                }
            } catch (e) {
                this.toastType = 'error';
                this.toastMessage = 'Terjadi kesalahan jaringan saat menyimpan mode pemilihan.';
            } finally {
                this.updatingModeUnitId = null;
            }
        },

        async submitVote() {
            if (!this.canVoteSelectedUnit || !this.selectedCandidateId) return;

            const cand = this.candidates.find(c => c.id === this.selectedCandidateId);
            const unit = this.selectedUnitObj;
            if (!confirm(`Kirim suara untuk Kavling ${unit?.unit_code} kepada kandidat No. ${cand?.number} - ${cand?.name}? Pilihan tidak dapat diubah setelah dikirim.`)) {
                return;
            }

            this.submitting = true;
            try {
                const res = await fetch(`/api/v1/elections/${this.election.id}/vote`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_id: this.selectedUnitId,
                        candidate_id: this.selectedCandidateId,
                        access_token: (this.accessToken || '').trim() || null
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Suara berhasil direkam.';
                    this.selectedCandidateId = null;
                    this.accessToken = '';
                    await this.loadStatus(this.election.id);
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal mengirim suara.';
                }
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>
@endpush
@endsection