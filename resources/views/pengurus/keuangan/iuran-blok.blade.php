@extends('layouts.app')

@section('title', 'Pemungutan Iuran & Wallet Blok — Panel Pengurus PPMT')
@section('subpage_title', 'Iuran & Wallet Blok')
@section('subpage_back_url', '/pengurus/keuangan')

@section('content')
<div x-data="ppmtBlockDuesPage()"
     x-init="init()"
     class="max-w-6xl mx-auto px-4 py-4 sm:py-6 space-y-5">

    <!-- Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
         class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center gap-3 shadow-sm">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
    </div>

    <!-- Header & Filter -->
    <section class="bg-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
            <div>
                <h1 class="text-base sm:text-lg font-extrabold">Pemungutan Iuran &amp; Rekonsiliasi Blok</h1>
                <p class="text-[11px] text-emerald-300">
                    RT.05B RW.02 Perumahan Pesona Mandiri &bull; Blok A, B, C, D (Setoran per kavling, belum masuk Kas RT sebelum verifikasi batch)
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="blockCode"
                        @change="refreshAll()"
                        class="rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1.5 px-2.5">
                    <option value="">Semua Blok</option>
                    <option value="A">Blok A</option>
                    <option value="B">Blok B</option>
                    <option value="C">Blok C</option>
                    <option value="D">Blok D</option>
                </select>
                <input type="month"
                       x-model="periodMonth"
                       @change="refreshAll()"
                       class="w-36 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1.5 px-2">
                <button type="button"
                        @click="refreshAll()"
                        class="px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-xs font-bold cursor-pointer">
                    Muat Ulang
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Pending Setor Blok</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-amber-200 mt-0.5"
                     x-text="formatRupiah(pendingSummary.total_amount)"></div>
                <div class="text-[10px] text-emerald-200/80"
                     x-text="pendingSummary.count + ' transaksi siap dibatch'"></div>
            </div>
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Batch Menunggu Verifikasi</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-white mt-0.5"
                     x-text="submittedBatchCount"></div>
                <div class="text-[10px] text-emerald-200/80">Dari total <span x-text="batches.length"></span> batch</div>
            </div>
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Kavling Terpilih di Batch</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-emerald-300 mt-0.5"
                     x-text="formatRupiah(selectedPendingTotal)"></div>
                <div class="text-[10px] text-emerald-200/80"
                     x-text="selectedTxIds.length + ' transaksi dicentang'"></div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Form Catat Setoran / Top-up -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6] border-b border-slate-100 dark:border-[#322E28] pb-2">
                Catat Setoran / Top-up Kavling
            </h2>

            <form @submit.prevent="submitTopup()" class="space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Blok</label>
                        <select x-model="form.block_code" required
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs font-semibold">
                            <option value="A">Blok A</option>
                            <option value="B">Blok B</option>
                            <option value="C">Blok C</option>
                            <option value="D">Blok D</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kode Kavling</label>
                        <input type="text" x-model="form.unit_code" required placeholder="Contoh: C-21"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs font-mono uppercase">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nama Pembayar</label>
                        <input type="text" x-model="form.payer_name" required placeholder="Siapa yang menyerahkan"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Peran Pembayar</label>
                        <select x-model="form.payer_role"
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs">
                            <option value="penghuni">Penghuni</option>
                            <option value="keluarga">Keluarga</option>
                            <option value="penyewa">Penyewa</option>
                            <option value="titipan">Titipan</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nominal (Rp)</label>
                        <input type="number" x-model.number="form.amount" min="1" required
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kanal</label>
                        <select x-model="form.collection_channel"
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs">
                            <option value="door_to_door">Door-to-door</option>
                            <option value="block_coordinator">Datang ke Korblok</option>
                            <option value="treasurer_direct">Langsung ke Bendahara</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">No. Referensi / Catatan</label>
                    <input type="text" x-model="form.reference_code" placeholder="Opsional (ref transfer / kwitansi)"
                           class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-xs">
                </div>

                <button type="submit"
                        :disabled="submittingTopup"
                        class="w-full py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-60">
                    <span x-text="submittingTopup ? 'Menyimpan...' : 'Simpan Setoran ke Wallet'"></span>
                </button>
            </form>
        </section>

        <!-- Antrean Pending Setor Blok & Pembuatan Batch -->
        <section class="lg:col-span-2 bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-[#322E28] pb-2">
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                    Antrean Setoran Blok (Belum Disetor ke Bendahara)
                </h2>
                <button type="button"
                        @click="toggleSelectAllPending()"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#38332C] text-xs font-bold cursor-pointer">
                    Pilih Semua
                </button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] text-slate-500">
                            <th class="py-2 px-2.5 w-8"></th>
                            <th class="py-2 px-2.5">Kavling</th>
                            <th class="py-2 px-2.5">Pembayar</th>
                            <th class="py-2 px-2.5">Kanal</th>
                            <th class="py-2 px-2.5">Konfirmasi</th>
                            <th class="py-2 px-2.5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-if="pendingItems.length === 0">
                            <tr>
                                <td colspan="6" class="py-5 text-center text-slate-500">Tidak ada setoran blok yang menunggu dibatch.</td>
                            </tr>
                        </template>
                        <template x-for="tx in pendingItems" :key="tx.id">
                            <tr>
                                <td class="py-2 px-2.5">
                                    <input type="checkbox" :value="tx.id" x-model="selectedTxIds" class="rounded">
                                </td>
                                <td class="py-2 px-2.5 font-mono font-bold" x-text="tx.unit_code"></td>
                                <td class="py-2 px-2.5">
                                    <span x-text="tx.payer_name || '-'"></span>
                                    <span class="text-[10px] text-slate-500" x-text="' (' + (tx.payer_role || 'penghuni') + ')'"></span>
                                </td>
                                <td class="py-2 px-2.5 text-[11px]" x-text="tx.collection_channel"></td>
                                <td class="py-2 px-2.5 text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full font-semibold"
                                          :class="tx.confirmation_status === 'disputed'
                                                ? 'bg-rose-100 text-rose-700'
                                                : (tx.confirmation_status === 'pending_resident'
                                                    ? 'bg-amber-100 text-amber-800'
                                                    : 'bg-emerald-100 text-emerald-800')"
                                          x-text="tx.confirmation_status"></span>
                                </td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold" x-text="formatRupiah(tx.amount)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1 text-xs">
                <input type="number" x-model.number="batchForm.submitted_amount" min="0"
                       placeholder="Total uang/transfer diserahkan"
                       class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] font-mono">
                <input type="text" x-model="batchForm.proof_reference"
                       placeholder="No. bukti transfer / catatan setor"
                       class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F]">
                <button type="button"
                        @click="submitBatch()"
                        :disabled="selectedTxIds.length === 0 || submittingBatch"
                        class="py-2 px-3 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold cursor-pointer disabled:opacity-50">
                    Ajukan Batch Setoran
                </button>
            </div>
        </section>
    </div>

    <!-- Daftar Batch Setoran Blok (Verifikasi Bendahara) -->
    <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">
            Riwayat Batch Setoran Blok &amp; Verifikasi Bendahara
        </h2>
        <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] text-slate-500">
                        <th class="py-2 px-3">Periode</th>
                        <th class="py-2 px-3">Blok</th>
                        <th class="py-2 px-3 text-right">Ekspektasi</th>
                        <th class="py-2 px-3 text-right">Disetor</th>
                        <th class="py-2 px-3">Bukti Ref</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                    <template x-if="batches.length === 0">
                        <tr>
                            <td colspan="7" class="py-5 text-center text-slate-500">Belum ada batch setoran blok.</td>
                        </tr>
                    </template>
                    <template x-for="b in batches" :key="b.id">
                        <tr>
                            <td class="py-2 px-3 font-mono" x-text="b.period_month"></td>
                            <td class="py-2 px-3 font-bold" x-text="'Blok ' + b.block_code"></td>
                            <td class="py-2 px-3 text-right font-mono" x-text="formatRupiah(b.expected_amount)"></td>
                            <td class="py-2 px-3 text-right font-mono font-bold" x-text="formatRupiah(b.submitted_amount)"></td>
                            <td class="py-2 px-3 font-mono text-[11px]" x-text="b.proof_reference || '-'"></td>
                            <td class="py-2 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                      :class="b.status === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                      x-text="b.status"></span>
                            </td>
                            <td class="py-2 px-3 text-right">
                                <button x-show="b.status !== 'verified'"
                                        type="button"
                                        @click="verifyBatch(b.id)"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                    Verifikasi &amp; Posting
                                </button>
                                <span x-show="b.status === 'verified'" class="text-[11px] text-slate-400">Masuk Buku Besar</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function ppmtBlockDuesPage() {
    return {
        token: localStorage.getItem('ppmt_token'),
        toastMessage: '',
        toastType: 'success',
        blockCode: '',
        periodMonth: new Date().toISOString().slice(0, 7),
        pendingItems: [],
        pendingSummary: { count: 0, total_amount: 0 },
        selectedTxIds: [],
        batches: [],
        submittingTopup: false,
        submittingBatch: false,
        form: {
            block_code: 'C',
            unit_code: '',
            payer_name: '',
            payer_role: 'penghuni',
            amount: 50000,
            collection_channel: 'door_to_door',
            reference_code: '',
        },
        batchForm: {
            submitted_amount: 0,
            proof_reference: '',
        },

        headers() {
            const h = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
            if (this.token) h['Authorization'] = 'Bearer ' + this.token;
            return h;
        },

        notify(msg, type = 'success') {
            this.toastType = type;
            this.toastMessage = msg;
        },

        formatRupiah(v) {
            return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
        },

        get submittedBatchCount() {
            return this.batches.filter(b => b.status === 'submitted').length;
        },

        get selectedPendingTotal() {
            const set = new Set(this.selectedTxIds.map(Number));
            return this.pendingItems
                .filter(tx => set.has(Number(tx.id)))
                .reduce((s, tx) => s + Number(tx.amount || 0), 0);
        },

        toggleSelectAllPending() {
            if (this.selectedTxIds.length === this.pendingItems.length) {
                this.selectedTxIds = [];
            } else {
                this.selectedTxIds = this.pendingItems.map(tx => String(tx.id));
            }
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.refreshAll();
        },

        async refreshAll() {
            await Promise.all([this.loadPending(), this.loadBatches()]);
        },

        async loadPending() {
            const params = new URLSearchParams({ period_month: this.periodMonth });
            if (this.blockCode) params.set('block_code', this.blockCode);
            const res = await fetch('/api/v1/wallets/settlements/pending?' + params.toString(), { headers: this.headers() });
            if (!res.ok) return;
            const json = await res.json();
            this.pendingItems = json.data?.items || [];
            this.pendingSummary = {
                count: json.data?.count || 0,
                total_amount: json.data?.total_amount || 0,
            };
            this.selectedTxIds = [];
        },

        async loadBatches() {
            const params = new URLSearchParams({ period_month: this.periodMonth });
            if (this.blockCode) params.set('block_code', this.blockCode);
            const res = await fetch('/api/v1/wallets/settlements/batches?' + params.toString(), { headers: this.headers() });
            if (!res.ok) return;
            const json = await res.json();
            this.batches = json.data || [];
        },

        async submitTopup() {
            this.submittingTopup = true;
            try {
                const res = await fetch('/api/v1/wallets/topups', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        ...this.form,
                        period_month: this.periodMonth,
                    }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal mencatat setoran.', 'error');
                    return;
                }
                this.notify(json.message || 'Setoran tersimpan.');
                this.form.unit_code = '';
                this.form.payer_name = '';
                this.form.reference_code = '';
                await this.loadPending();
            } finally {
                this.submittingTopup = false;
            }
        },

        async submitBatch() {
            const targetBlock = this.blockCode || this.pendingItems.find(t => this.selectedTxIds.map(Number).includes(Number(t.id)))?.block_code || 'A';
            this.submittingBatch = true;
            try {
                const res = await fetch('/api/v1/wallets/settlements/batches', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        period_month: this.periodMonth,
                        block_code: targetBlock,
                        transaction_ids: this.selectedTxIds.map(Number),
                        submitted_amount: Number(this.batchForm.submitted_amount || this.selectedPendingTotal),
                        proof_reference: this.batchForm.proof_reference || null,
                    }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal mengajukan batch setoran.', 'error');
                    return;
                }
                this.notify(json.message || 'Batch setoran diajukan.');
                this.batchForm.submitted_amount = 0;
                this.batchForm.proof_reference = '';
                await this.refreshAll();
            } finally {
                this.submittingBatch = false;
            }
        },

        async verifyBatch(batchId) {
            const res = await fetch(`/api/v1/wallets/settlements/batches/${batchId}/verify`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({}),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.notify(json.message || 'Gagal memverifikasi batch.', 'error');
                return;
            }
            this.notify(json.message || 'Batch terverifikasi.');
            await this.refreshAll();
        },
    };
}
</script>
@endpush