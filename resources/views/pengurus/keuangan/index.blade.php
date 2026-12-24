@extends('layouts.app')

@section('title', 'Keuangan Pengurus — Panel Pengurus PPMT')
@section('subpage_title', 'Keuangan Pengurus')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtFinanceHubPage()"
     x-init="init()"
     class="max-w-6xl mx-auto px-4 py-5 sm:py-7 space-y-6">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat ringkasan keuangan RT.05B RW.02...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center gap-3 shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Header Ringkas & Filter Periode -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-emerald-800/80 pb-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                            Hub Keuangan Pengurus
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="permissions.can_manage_budget
                                  ? 'bg-emerald-800 text-emerald-200 border border-emerald-700'
                                  : 'bg-amber-600/70 text-amber-100 border border-amber-500/50'"
                              x-text="permissions.can_manage_budget ? 'Bendahara (CRUD)' : 'Ketua RT / Sekretaris (Pantau)'"></span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold">
                        RT.05B RW.02 Perumahan Pesona Mandiri
                    </h1>
                    <p class="text-xs text-emerald-200/85">
                        Pilih modul kerja untuk merancang pagu belanja, memantau postur anggaran, atau mencatat mutasi kas di Buku Besar.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <label for="hub-month-input" class="text-xs text-emerald-200 font-semibold">Periode:</label>
                    <input id="hub-month-input"
                           type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="w-36 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1.5 px-2.5 focus:border-amber-400 focus:ring-amber-400">
                </div>
            </div>

            <!-- 4 Kartu Ringkasan Cepat -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Saldo Kas Akhir</div>
                    <div class="text-lg font-extrabold font-mono tabular-nums mt-0.5"
                         x-text="formatRupiah(closingBalance)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="'Saldo awal: ' + formatRupiah(openingBalance)"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Kas Masuk Periode</div>
                    <div class="text-lg font-extrabold text-emerald-300 font-mono tabular-nums mt-0.5"
                         x-text="formatRupiah(totalIncome)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="incomeEntriesCount + ' kas masuk (' + ledgerEntries.length + ' total mutasi)'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Pagu Anggaran</div>
                    <div class="text-lg font-extrabold text-white font-mono tabular-nums mt-0.5"
                         x-text="formatRupiah(expenseSummary.pagu)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="plan?.status === 'established' ? 'Status: Sah (Musyawarah)' : 'Status: Draf Rancangan'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Sisa Ruang Pagu</div>
                    <div class="text-lg font-extrabold font-mono tabular-nums mt-0.5"
                         :class="expenseSummary.remaining < 0 ? 'text-rose-300' : 'text-emerald-300'"
                         x-text="formatRupiah(expenseSummary.remaining)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="'Realisasi: ' + formatRupiah(expenseSummary.realized)"></div>
                </div>
            </div>
        </section>

        <!-- Kartu Navigasi Modul Utama -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Modul 1: Pagu Anggaran -->
            <a :href="planningPageUrl"
               class="group bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-slate-200 dark:border-[#38332C] hover:border-emerald-600 dark:hover:border-[#9CB576] shadow-sm transition flex flex-col justify-between gap-4 cursor-pointer">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border border-amber-200/80 dark:border-[#E6B85C]/30">
                            Modul 1
                        </span>
                        <span class="text-xs font-bold text-slate-500 dark:text-[#B5ADA0]"
                              x-text="expensePosList.length + ' Kategori'"></span>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6] group-hover:text-emerald-700 dark:group-hover:text-[#C5DC9E] transition">
                        Perancangan Pagu Anggaran
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-[#B5ADA0] leading-relaxed">
                        Susun kategori belanja, tetapkan plafon via musyawarah, dan kelola rincian pos item.
                    </p>
                </div>
                <div class="text-xs font-extrabold text-emerald-700 dark:text-[#C5DC9E]">
                    Buka Pagu Anggaran &rarr;
                </div>
            </a>

            <!-- Modul 2: Postur Anggaran -->
            <a :href="posturePageUrl"
               class="group bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-slate-200 dark:border-[#38332C] hover:border-emerald-600 dark:hover:border-[#9CB576] shadow-sm transition flex flex-col justify-between gap-4 cursor-pointer">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 dark:bg-sky-950/40 text-sky-900 dark:text-sky-200 border border-sky-200/80 dark:border-sky-800/60">
                            Modul 2
                        </span>
                        <span class="text-xs font-bold text-slate-500 dark:text-[#B5ADA0]"
                              x-text="expenseSummary.pagu > 0 ? Math.round((expenseSummary.realized / expenseSummary.pagu) * 100) + '% Serapan' : '0% Serapan'"></span>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6] group-hover:text-emerald-700 dark:group-hover:text-[#C5DC9E] transition">
                        Postur Anggaran
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-[#B5ADA0] leading-relaxed">
                        Pantau perbandingan target pendapatan, pagu belanja, realisasi, % serapan, dan surplus/defisit periode.
                    </p>
                </div>
                <div class="text-xs font-extrabold text-emerald-700 dark:text-[#C5DC9E]">
                    Buka Postur Anggaran &rarr;
                </div>
            </a>

            <!-- Modul 3: Buku Besar Kas -->
            <a :href="ledgerPageUrl"
               class="group bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-slate-200 dark:border-[#38332C] hover:border-emerald-600 dark:hover:border-[#9CB576] shadow-sm transition flex flex-col justify-between gap-4 cursor-pointer">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]">
                            Modul 3
                        </span>
                        <span class="text-xs font-bold text-slate-500 dark:text-[#B5ADA0]"
                              x-text="ledgerEntries.length + ' Mutasi'"></span>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6] group-hover:text-emerald-700 dark:group-hover:text-[#C5DC9E] transition">
                        Buku Besar Kas
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-[#B5ADA0] leading-relaxed">
                        Catat kas masuk &amp; keluar, atur saldo awal periode, verifikasi bukti transaksi, dan hitung saldo berjalan.
                    </p>
                </div>
                <div class="text-xs font-extrabold text-emerald-700 dark:text-[#C5DC9E]">
                    Buka Buku Besar &rarr;
                </div>
            </a>

            <!-- Transparansi: Tampilan Pantau Warga -->
            <a href="/warga/keuangan"
               class="group bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-slate-200 dark:border-[#38332C] hover:border-slate-400 dark:hover:border-[#5A5246] shadow-sm transition flex flex-col justify-between gap-4 cursor-pointer">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0]">
                            Transparansi
                        </span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-[#B5ADA0]">Publik Warga</span>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6] group-hover:text-emerald-700 dark:group-hover:text-[#C5DC9E] transition">
                        Tampilan Pantau Warga
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-[#B5ADA0] leading-relaxed">
                        Cek sudut pandang laporan keuangan yang dilihat warga untuk memastikan keterbukaan informasi lingkungan.
                    </p>
                </div>
                <div class="text-xs font-extrabold text-slate-700 dark:text-[#EAE4D7]">
                    Buka Pantau Warga &rarr;
                </div>
            </a>
        </section>

    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtFinanceHubPage() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = urlParams.get('month') || new Date().toISOString().slice(0, 7);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        toastMessage: '',
        toastType: 'success',
        treasuryMonth: initialMonth,
        plan: null,
        expensePosList: [],
        ledgerEntries: [],
        openingBalance: 0,
        permissions: { can_manage_budget: false, can_establish_budget: false },

        get planningPageUrl() {
            return '/pengurus/keuangan/pagu-anggaran?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get posturePageUrl() {
            return '/pengurus/keuangan/postur-anggaran?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get ledgerPageUrl() {
            return '/pengurus/keuangan/buku-besar?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get incomeEntriesCount() {
            return this.ledgerEntries.filter(e => e.type === 'income').length;
        },

        get totalIncome() {
            return this.ledgerEntries
                .filter(e => e.type === 'income')
                .reduce((s, e) => s + Number(e.amount || 0), 0);
        },

        get totalExpense() {
            return this.ledgerEntries
                .filter(e => e.type === 'expense')
                .reduce((s, e) => s + Number(e.amount || 0), 0);
        },

        get closingBalance() {
            return Number(this.openingBalance || 0) + this.totalIncome - this.totalExpense;
        },

        get expenseSummary() {
            const pagu = this.expensePosList.reduce((s, p) => {
                const items = p.items || [];
                return s + (items.length > 0
                    ? items.reduce((subSum, sub) => subSum + Number(sub.amount || 0), 0)
                    : Number(p.pagu_amount || 0));
            }, 0);

            const realized = this.expensePosList.reduce((s, p) => {
                const items = p.items || [];
                return s + (items.length > 0
                    ? items.reduce((subSum, sub) => subSum + Number(sub.realized_amount || 0), 0)
                    : Number(p.realized_amount || 0));
            }, 0);

            return { pagu, realized, remaining: pagu - realized };
        },

        headers() {
            const h = { 'Accept': 'application/json' };
            if (this.token) h['Authorization'] = 'Bearer ' + this.token;
            return h;
        },

        notify(msg, type = 'success') {
            this.toastType = type;
            this.toastMessage = msg;
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadSummary();
        },

        async onMonthChange() {
            const nextUrl = new URL(window.location.href);
            nextUrl.searchParams.set('month', this.treasuryMonth);
            window.history.replaceState({}, '', nextUrl.toString());
            await this.loadSummary();
        },

        async loadSummary() {
            this.loading = true;
            try {
                const params = new URLSearchParams({ month: this.treasuryMonth });
                const res = await fetch('/api/v1/budget/overview?' + params.toString(), {
                    headers: this.headers()
                });
                if (res.status === 401) {
                    localStorage.removeItem('ppmt_token');
                    window.location.href = '/';
                    return;
                }
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal memuat ringkasan keuangan.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                const positions = data.positions || [];
                this.expensePosList = positions.filter(p => (p.type || 'expense') !== 'income');
                this.ledgerEntries = data.ledger_entries || [];
                this.openingBalance = Number(data.opening_balance ?? 0);
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat ringkasan keuangan.', 'error');
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush