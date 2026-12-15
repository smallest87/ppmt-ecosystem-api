<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Suara Undangan — Pemungutan Suara PPMT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen antialiased">
    <div x-data='ppmtMagicVotingPanel(@json($magicToken))' x-init="init()" class="max-w-3xl mx-auto px-4 py-8 sm:py-10 space-y-6">

        <!-- Loading -->
        <div x-show="loading" class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200 shadow-2xs">
            Memverifikasi tautan undangan pemungutan suara...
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

            <!-- Jika Tautan Tidak Valid / Kedaluwarsa / Sudah Terpakai Sejak Awal -->
            <section x-show="!validLink && !voteSubmittedSuccess" class="bg-white rounded-2xl p-7 sm:p-8 border border-rose-200 shadow-sm text-center space-y-3">
                <div class="inline-flex px-3 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-extrabold">
                    Tautan Undangan Tidak Aktif
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">Akses Surat Suara Ditolak</h1>
                <p class="text-sm text-slate-600 max-w-xl mx-auto" x-text="errorMessage || 'Tautan undangan tidak valid atau masa berlakunya telah berakhir.'"></p>
                <div class="pt-2">
                    <a href="/" class="inline-flex px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                        Kembali ke Beranda
                    </a>
                </div>
            </section>

            <!-- Bilik Surat Suara Undangan -->
            <template x-if="(validLink || voteSubmittedSuccess) && election && voter">
                <div class="space-y-6">

                    <!-- Identitas Acara & Kavling -->
                    <section class="bg-slate-900 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-amber-400/20 text-amber-200 border border-amber-300/30 text-[11px] font-extrabold">
                                ⚡ Akses Undangan Langsung (Sekali Pakai)
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                                  :class="election.is_currently_open
                                      ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30'
                                      : 'bg-slate-500/20 text-slate-300 border border-slate-400/30'"
                                  x-text="election.is_currently_open ? '● Pemungutan Suara Dibuka' : 'Pemungutan Suara Belum Dibuka / Ditutup'">
                            </span>
                        </div>

                        <div class="space-y-1">
                            <h1 class="text-xl sm:text-2xl font-extrabold" x-text="election.title"></h1>
                            <p x-show="election.description" class="text-xs sm:text-sm text-slate-300 leading-relaxed" x-text="election.description"></p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-white/10 text-xs">
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-slate-400 text-[11px]">Kavling Terdaftar</div>
                                <div class="font-mono font-extrabold text-sm text-white mt-0.5" x-text="voter.unit_code"></div>
                            </div>
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-slate-400 text-[11px]">Pemegang Hak Suara</div>
                                <div class="font-bold text-sm text-white mt-0.5 truncate" x-text="voter.representative_name"></div>
                            </div>
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-slate-400 text-[11px]">Status Tautan</div>
                                <div class="font-mono font-bold text-xs mt-1"
                                     :class="(voter.has_voted || voteSubmittedSuccess) ? 'text-emerald-300' : 'text-amber-200'"
                                     x-text="(voter.has_voted || voteSubmittedSuccess) ? 'Selesai & Dinonaktifkan' : (voter.expires_at || election.ends_at || '-')"></div>
                            </div>
                        </div>
                    </section>

                    <!-- Status Sudah Memilih (Selesai dengan Jelas Tanpa Kartu Error Merah) -->
                    <section x-show="voter.has_voted || voteSubmittedSuccess"
                             class="bg-emerald-50 border-2 border-emerald-300 rounded-2xl p-6 sm:p-7 text-center space-y-3 shadow-2xs">
                        <div class="inline-flex px-3 py-1 rounded-full bg-emerald-200/80 text-emerald-950 text-xs font-extrabold">
                            ✓ Suara Sah Tercatat &amp; Tautan Dinonaktifkan
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-emerald-950">
                            Hak Suara Kavling <span class="font-mono" x-text="voter.unit_code"></span> Sudah Digunakan
                        </h2>
                        <p class="text-xs sm:text-sm text-emerald-900 max-w-xl mx-auto leading-relaxed">
                            Terima kasih atas partisipasi Anda. Demi menjaga integritas pemungutan suara (<strong>1 kavling = 1 suara</strong>), tautan undangan ini otomatis hangus dan tidak dapat digunakan kembali.
                        </p>
                        <p x-show="voter.voted_at" class="text-[11px] font-mono text-emerald-800" x-text="'Waktu tercatat: ' + voter.voted_at"></p>
                        <div class="pt-2">
                            <a href="/" class="inline-flex px-4 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold">
                                Kembali ke Beranda
                            </a>
                        </div>
                    </section>

                    <!-- Bilik Coblos Jika Masih Berhak & Sesi Sedang Dibuka -->
                    <section x-show="!voter.has_voted && !voteSubmittedSuccess"
                             class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-5">
                        <div class="border-b border-slate-100 pb-3">
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Bilik Pemungutan Suara</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pilih satu kandidat di bawah ini. Setelah dikirim, suara dicatat secara anonim dan tautan langsung hangus.
                            </p>
                        </div>

                        <div x-show="!election.is_currently_open"
                             class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs sm:text-sm text-amber-900">
                            Pemungutan suara belum dibuka atau sudah berakhir. Silakan hubungi panitia pemilihan bila membutuhkan bantuan.
                        </div>

                        <form x-show="election.is_currently_open" @submit.prevent="submitVote()" class="space-y-5">
                            <div class="grid grid-cols-1 gap-3.5">
                                <template x-for="cand in candidates" :key="cand.id">
                                    <label @click="selectedCandidateId = cand.id"
                                           :class="selectedCandidateId === cand.id
                                               ? 'border-emerald-700 bg-emerald-50/70 ring-2 ring-emerald-600/20'
                                               : 'border-slate-200 bg-white hover:border-slate-300'"
                                           class="p-4 rounded-2xl border-2 transition cursor-pointer flex items-start justify-between gap-4">
                                        <div class="space-y-1.5">
                                            <span class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-white font-mono font-extrabold text-xs"
                                                  x-text="'No. Urut ' + cand.number"></span>
                                            <div class="text-base font-extrabold text-slate-900" x-text="cand.name"></div>
                                            <p x-show="cand.vision_mission"
                                               class="text-xs text-slate-600 whitespace-pre-line leading-relaxed"
                                               x-text="cand.vision_mission"></p>
                                        </div>
                                        <input type="radio"
                                               name="magic_candidate_choice"
                                               :value="cand.id"
                                               :checked="selectedCandidateId === cand.id"
                                               class="mt-1 text-emerald-700 focus:ring-emerald-600">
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

    <script>
    function ppmtMagicVotingPanel(token) {
        return {
            magicToken: String(token || '').trim(),
            loading: true,
            submitting: false,
            validLink: false,
            voteSubmittedSuccess: false,
            errorMessage: '',
            election: null,
            voter: null,
            candidates: [],
            selectedCandidateId: null,
            toastMessage: '',
            toastType: 'success',

            notify(type, msg) {
                this.toastType = type;
                this.toastMessage = msg;
            },

            async init() {
                if (!this.magicToken) {
                    this.validLink = false;
                    this.errorMessage = 'Kode tautan undangan tidak ditemukan.';
                    this.loading = false;
                    return;
                }
                await this.loadMagicData();
                this.loading = false;
            },

            async loadMagicData() {
                const res = await fetch(`/api/v1/elections/magic/${encodeURIComponent(this.magicToken)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.validLink = false;
                    this.errorMessage = json.message || 'Tautan undangan tidak valid atau kedaluwarsa.';
                    return;
                }

                const data = json.data || {};
                this.validLink = true;
                this.election = data.election || null;
                this.voter = data.voter || null;
                this.candidates = data.candidates || [];
            },

            async submitVote() {
                if (!this.selectedCandidateId || this.submitting) return;
                const cand = this.candidates.find(c => c.id === this.selectedCandidateId);
                if (!confirm(`Kirim suara untuk Kavling ${this.voter?.unit_code} kepada kandidat No. ${cand?.number} - ${cand?.name}? Pilihan tidak dapat diubah dan tautan akan langsung hangus.`)) {
                    return;
                }

                this.submitting = true;
                try {
                    const res = await fetch(`/api/v1/elections/magic/${encodeURIComponent(this.magicToken)}/vote`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            candidate_id: this.selectedCandidateId
                        })
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok) {
                        this.voteSubmittedSuccess = true;
                        this.validLink = false;
                        this.selectedCandidateId = null;
                        if (this.voter) {
                            this.voter.has_voted = true;
                            this.voter.voted_at = new Date().toLocaleString('id-ID', {
                                day: '2-digit',
                                month: 'short',
                                year: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit'
                            }) + ' WIB';
                        }
                        this.notify('success', json.message || 'Suara berhasil direkam.');
                    } else {
                        this.notify('error', json.message || 'Gagal mengirim suara.');
                    }
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
    </script>
</body>
</html>