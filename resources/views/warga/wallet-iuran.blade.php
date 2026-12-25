@extends('layouts.app')

@section('title', 'Wallet Kavling & Iuran — PPMT')
@section('subpage_title', 'Wallet Kavling & Iuran')
@section('subpage_back_url', '/warga')

@section('content')
<div x-data="ppmtResidentWalletPage()"
     x-init="init()"
     class="max-w-5xl mx-auto px-4 py-4 sm:py-6 space-y-5">

    <!-- Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
         class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center gap-3 shadow-sm">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
    </div>

    <!-- Header & Kavling -->
    <section class="bg-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
            <div>
                <h1 class="text-base sm:text-lg font-extrabold">Dompet Kavling &amp; Riwayat Iuran</h1>
                <p class="text-[11px] text-emerald-300">
                    RT.05B RW.02 Perumahan Pesona Mandiri &bull; Buku saldo internal tertutup (semua alokasi &amp; penarikan perlu konfirmasi)
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text"
                       x-model="unitCode"
                       @keydown.enter.prevent="loadWallet()"
                       placeholder="Kavling (mis. C-21)"
                       class="w-28 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-mono font-bold uppercase py-1.5 px-2.5">
                <input type="month"
                       x-model="periodMonth"
                       @change="loadWallet()"
                       class="w-36 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1.5 px-2">
                <button type="button"
                        @click="loadWallet()"
                        class="px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-xs font-bold cursor-pointer">
                    Cek
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Saldo Tersedia</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-emerald-300 mt-0.5"
                     x-text="formatRupiah(wallet.available_balance)"></div>
                <div class="text-[10px] text-emerald-200/80">Siap dialokasikan ke iuran atau ditarik</div>
            </div>
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Menunggu Konfirmasi</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-amber-200 mt-0.5"
                     x-text="formatRupiah(wallet.pending_balance)"></div>
                <div class="text-[10px] text-emerald-200/80">Konfirmasi setoran di tabel bawah</div>
            </div>
            <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                <div class="text-[11px] text-emerald-300 font-semibold">Terkunci / Proses Tarik</div>
                <div class="text-lg font-extrabold font-mono tabular-nums text-white mt-0.5"
                     x-text="formatRupiah(wallet.locked_balance)"></div>
                <div class="text-[10px] text-emerald-200/80">Menunggu pencairan Bendahara</div>
            </div>
        </div>
    </section>

    <!-- Panel Aksi Warga: Alokasi Iuran & Tarik Kelebihan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">Bayar / Alokasikan Iuran dari Wallet</h2>
            <form @submit.prevent="submitAllocation()" class="space-y-2.5 text-xs">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Periode Tagihan</label>
                        <input type="month" x-model="allocForm.period_month" required
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nominal (Rp)</label>
                        <input type="number" x-model.number="allocForm.amount" min="1" required
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] font-mono">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Catatan (Opsional)</label>
                    <input type="text" x-model="allocForm.notes" placeholder="Misal: Alokasi iuran bulanan"
                           class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F]">
                </div>
                <button type="submit"
                        :disabled="busy || Number(wallet.available_balance || 0) <= 0"
                        class="w-full py-2 rounded-xl bg-emerald-800 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50">
                    Konfirmasi &amp; Alokasikan Iuran
                </button>
            </form>
        </section>

        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">Ajukan Penarikan Kelebihan Saldo</h2>
            <form @submit.prevent="submitWithdrawal()" class="space-y-2.5 text-xs">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nominal Tarik (Rp)</label>
                        <input type="number" x-model.number="withdrawForm.amount" min="1" required
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kanal Terima</label>
                        <select x-model="withdrawForm.collection_channel"
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F]">
                            <option value="treasurer_direct">Tunai ke Bendahara</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Keterangan / Rekening Tujuan</label>
                    <input type="text" x-model="withdrawForm.notes" placeholder="Pastikan kewajiban iuran sudah terpenuhi"
                           class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F]">
                </div>
                <button type="submit"
                        :disabled="busy || Number(wallet.available_balance || 0) <= 0"
                        class="w-full py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold cursor-pointer disabled:opacity-50">
                    Ajukan Penarikan Saldo
                </button>
            </form>
        </section>
    </div>

    <!-- Riwayat Mutasi & Jejak "Dulu Dibayar Siapa?" -->
    <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-slate-200 dark:border-[#38332C] shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-[#322E28] pb-2">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                Riwayat Mutasi Kavling <span class="font-mono text-emerald-700" x-text="unitCode.toUpperCase()"></span>
            </h2>
            <span class="text-[11px] text-slate-500">Menampilkan jejak pembayar &amp; status setor Buku Besar</span>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] text-slate-500">
                        <th class="py-2 px-3">Periode</th>
                        <th class="py-2 px-3">Jenis</th>
                        <th class="py-2 px-3">Dibayar Oleh</th>
                        <th class="py-2 px-3">Kanal / Ref</th>
                        <th class="py-2 px-3">Konfirmasi</th>
                        <th class="py-2 px-3">Buku Besar</th>
                        <th class="py-2 px-3 text-right">Nominal</th>
                        <th class="py-2 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                    <template x-if="transactions.length === 0">
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-500">Belum ada mutasi wallet untuk kavling ini.</td>
                        </tr>
                    </template>
                    <template x-for="tx in transactions" :key="tx.id">
                        <tr>
                            <td class="py-2 px-3 font-mono" x-text="tx.period_month || '-'"></td>
                            <td class="py-2 px-3 font-semibold" x-text="tx.entry_type"></td>
                            <td class="py-2 px-3">
                                <span x-text="tx.payer_name || '-'"></span>
                                <span x-show="tx.payer_role" class="text-[10px] text-slate-500" x-text="' (' + tx.payer_role + ')'"></span>
                            </td>
                            <td class="py-2 px-3 text-[11px]">
                                <span x-text="tx.collection_channel"></span>
                                <span x-show="tx.reference_code" class="block font-mono text-[10px] text-slate-500" x-text="tx.reference_code"></span>
                            </td>
                            <td class="py-2 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="tx.confirmation_status === 'disputed'
                                            ? 'bg-rose-100 text-rose-700'
                                            : (tx.confirmation_status === 'pending_resident'
                                                ? 'bg-amber-100 text-amber-800'
                                                : 'bg-emerald-100 text-emerald-800')"
                                      x-text="tx.confirmation_status"></span>
                            </td>
                            <td class="py-2 px-3 font-mono text-[11px]" x-text="tx.settlement_status"></td>
                            <td class="py-2 px-3 text-right font-mono font-bold" x-text="formatRupiah(tx.amount)"></td>
                            <td class="py-2 px-3 text-right whitespace-nowrap">
                                <template x-if="tx.confirmation_status === 'pending_resident'">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button"
                                                @click="confirmTx(tx.id)"
                                                class="px-2 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[10px] font-bold cursor-pointer">
                                            Konfirmasi
                                        </button>
                                        <button type="button"
                                                @click="disputeTx(tx.id)"
                                                class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold cursor-pointer">
                                            Tolak
                                        </button>
                                    </div>
                                </template>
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
function ppmtResidentWalletPage() {
    const params = new URLSearchParams(window.location.search);
    const initialMonth = params.get('month') || new Date().toISOString().slice(0, 7);

    return {
        token: localStorage.getItem('ppmt_token'),
        busy: false,
        toastMessage: '',
        toastType: 'success',
        unitCode: (params.get('unit') || 'C-21').toUpperCase(),
        periodMonth: initialMonth,
        wallet: { available_balance: 0, pending_balance: 0, locked_balance: 0 },
        transactions: [],
        allocForm: { period_month: initialMonth, amount: 50000, notes: '' },
        withdrawForm: { amount: 0, collection_channel: 'treasurer_direct', notes: '' },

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

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            try {
                const meRes = await fetch('/api/v1/me', { headers: this.headers() });
                if (meRes.ok) {
                    const meJson = await meRes.json();
                    const firstUnit = meJson.data?.memberships?.[0]?.unit?.code || meJson.data?.memberships?.[0]?.unit_code;
                    if (!params.get('unit') && firstUnit) {
                        this.unitCode = String(firstUnit).toUpperCase();
                    }
                }
            } catch (_) {}
            await this.loadWallet();
        },

        async loadWallet() {
            const code = (this.unitCode || '').trim().toUpperCase();
            if (!code) return;
            this.unitCode = code;
            const q = new URLSearchParams({ period_month: this.periodMonth });
            const res = await fetch(`/api/v1/wallets/${encodeURIComponent(code)}?` + q.toString(), {
                headers: this.headers()
            });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.notify(json.message || 'Gagal memuat wallet kavling.', 'error');
                return;
            }
            this.wallet = json.data?.wallet || { available_balance: 0, pending_balance: 0, locked_balance: 0 };
            this.transactions = json.data?.transactions || [];
        },

        async confirmTx(id) {
            this.busy = true;
            try {
                const res = await fetch(`/api/v1/wallets/transactions/${id}/confirm`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({}),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal mengonfirmasi setoran.', 'error');
                    return;
                }
                this.notify(json.message || 'Setoran dikonfirmasi.');
                await this.loadWallet();
            } finally {
                this.busy = false;
            }
        },

        async disputeTx(id) {
            const reason = prompt('Alasan penolakan / ketidaksesuaian setoran:');
            if (!reason || !reason.trim()) return;
            this.busy = true;
            try {
                const res = await fetch(`/api/v1/wallets/transactions/${id}/dispute`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ reason: reason.trim() }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal menandai sengketa.', 'error');
                    return;
                }
                this.notify(json.message || 'Transaksi ditandai sengketa.');
                await this.loadWallet();
            } finally {
                this.busy = false;
            }
        },

        async submitAllocation() {
            this.busy = true;
            try {
                const res = await fetch('/api/v1/wallets/allocations', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_code: this.unitCode,
                        period_month: this.allocForm.period_month,
                        amount: Number(this.allocForm.amount),
                        notes: this.allocForm.notes || null,
                    }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal mengalokasikan iuran.', 'error');
                    return;
                }
                this.notify(json.message || 'Alokasi iuran berhasil.');
                this.allocForm.notes = '';
                await this.loadWallet();
            } finally {
                this.busy = false;
            }
        },

        async submitWithdrawal() {
            this.busy = true;
            try {
                const res = await fetch('/api/v1/wallets/withdrawals', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_code: this.unitCode,
                        period_month: this.periodMonth,
                        amount: Number(this.withdrawForm.amount),
                        collection_channel: this.withdrawForm.collection_channel,
                        notes: this.withdrawForm.notes || null,
                    }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal mengajukan penarikan.', 'error');
                    return;
                }
                this.notify(json.message || 'Pengajuan penarikan terkirim.');
                this.withdrawForm.amount = 0;
                this.withdrawForm.notes = '';
                await this.loadWallet();
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endpush