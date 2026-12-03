@extends('layouts.app')

@section('title', 'Buku Besar & Realisasi — Panel Pengurus PPMT')
@section('subpage_title', 'Buku Besar & Realisasi')
@section('subpage_back_url', '/pengurus/keuangan')

@section('content')
<div x-data="ppmtBudgetLedgerPage()" x-init="init()" class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat buku besar &amp; realisasi anggaran...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Header & Navigasi Halaman -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]">
                            /pengurus/keuangan/buku-besar
                        </span>
                        <span :class="plan?.status === 'established'
                                ? 'bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]'
                                : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35'"
                              class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan via Musyawarah' : 'Draf Rancangan (Menunggu Penetapan)'"></span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Buku Besar &amp; Realisasi Anggaran
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Catat realisasi pembayaran &amp; mutasi kas per kategori/item serta pantau sisa pagu secara transparan di <strong>/warga/keuangan</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a :href="planningPageUrl"
                       class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold transition">
                        &larr; Kembali ke Perancangan Pagu
                    </a>
                    <a href="/warga/keuangan"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold transition">
                        Pantau Warga &rarr;
                    </a>
                </div>
            </div>

            <!-- Navigasi Antar-Halaman Keuangan Pengurus + Periode -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-[#322E28]">
                <nav aria-label="Navigasi Keuangan Pengurus"
                     class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-[#26231F] border border-slate-200/80 dark:border-[#38332C] self-start">
                    <a :href="planningPageUrl"
                       class="px-4 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-2 text-slate-600 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6]">
                        <span>1. Perancangan &amp; Tabel Terintegrasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 dark:bg-[#322E28]"
                              x-text="posList.length + ' Kategori'"></span>
                    </a>

                    <a :href="ledgerPageUrl"
                       aria-current="page"
                       class="px-4 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-2 bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs">
                        <span>2. Buku Besar &amp; Realisasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-100 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E]"
                              x-text="ledgerEntries.length + ' Catatan'"></span>
                    </a>
                </nav>

                <div class="text-[11px] text-slate-500 dark:text-[#B5ADA0]">
                    Periode: <strong class="text-slate-700 dark:text-[#EAE4D7]" x-text="treasuryMonth"></strong> &bull; Tersimpan di Database
                </div>
            </div>
        </section>

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Ringkasan Posisi Keuangan -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-emerald-800/80 pb-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Ringkasan Pagu &amp; Buku Besar</div>
                    <h2 class="text-base sm:text-lg font-extrabold">Pagu Disiapkan, Realisasi &amp; Sisa Anggaran</h2>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-emerald-200 font-semibold">Periode:</label>
                    <input type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold focus:border-amber-400 focus:ring-amber-400">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold"
                         x-text="plan?.status === 'established' ? 'Pagu Disiapkan (Sah)' : 'Total Rancangan Pagu'"></div>
                    <div class="text-lg sm:text-xl font-extrabold text-white mt-1"
                         x-text="formatRupiah(summary.total_pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5" x-text="posList.length + ' kategori anggaran'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Realisasi Pembayaran</div>
                    <div class="text-lg sm:text-xl font-extrabold text-rose-300 mt-1"
                         x-text="formatRupiah(summary.total_realized)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="budgetItemsFlat.filter(i => i.realized_amount > 0).length + ' item sudah terealisasi'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Sisa Pagu Tersedia</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-300 mt-1"
                         x-text="formatRupiah(summary.remaining_pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5">Ruang pagu tersisa periode ini</div>
                </div>
            </div>
        </section>

        <!-- Tabel Kontrol Pagu Disiapkan & Waktu Realisasi Pembayaran -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Kendali Pagu &amp; Waktu Realisasi Tiap Kategori / Item</h3>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                    Memantau pagu yang disiapkan, waktu realisasi pembayaran terakhir, total realisasi, dan sisa pagu per kategori/rincian.
                </p>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2.5 px-4">Kategori / Item Anggaran</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Pagu Disiapkan</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Waktu Realisasi Terakhir</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Total Realisasi</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Sisa Pagu</th>
                            <th class="py-2.5 px-4 text-right whitespace-nowrap">Status</th>
                        </tr>
                    </thead>

                    <tbody x-show="budgetItemsFlat.length === 0">
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-[#B5ADA0]">
                                Belum ada kategori anggaran pada periode ini. Tambahkan kategori di halaman <a :href="planningPageUrl" class="font-bold text-emerald-700 dark:text-[#9CB576] underline">1. Perancangan &amp; Tabel Terintegrasi</a>.
                            </td>
                        </tr>
                    </tbody>

                    <tbody x-show="budgetItemsFlat.length > 0" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="item in budgetItemsFlat" :key="item.key">
                            <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50 transition">
                                <td class="py-3 px-4 min-w-[210px]">
                                    <div class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="item.label"></div>
                                    <div x-show="item.parent_name"
                                         class="text-[10px] text-slate-500 dark:text-[#9E9587]"
                                         x-text="'Kategori: ' + item.parent_name"></div>
                                </td>

                                <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-bold text-slate-900 dark:text-[#F3EFE6]"
                                    x-text="formatRupiah(item.pagu_amount)"></td>

                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span x-show="item.last_realized_at"
                                          class="text-[11px] font-semibold text-slate-700 dark:text-[#EAE4D7]"
                                          x-text="item.last_realized_at"></span>
                                    <span x-show="!item.last_realized_at"
                                          class="text-[11px] text-slate-400 dark:text-[#9E9587] italic">Belum direalisasikan</span>
                                </td>

                                <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-semibold text-rose-600 dark:text-rose-400"
                                    x-text="formatRupiah(item.realized_amount)"></td>

                                <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-extrabold"
                                    :class="item.remaining_pagu < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-[#9CB576]'"
                                    x-text="formatRupiah(item.remaining_pagu)"></td>

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <span :class="realizationStatusClass(item)"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                          x-text="realizationStatusLabel(item)"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Form Catat Realisasi/Mutasi Buku Besar & Kronologi Jurnal -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <div class="lg:col-span-5 bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
                <div class="border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Catat Realisasi / Mutasi Buku Besar</h3>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                        Ikatkan pengeluaran ke kategori/item terkait beserta waktu realisasi pembayarannya.
                    </p>
                </div>

                <div x-show="!permissions.can_manage_budget" class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F] text-xs text-slate-500 dark:text-[#B5ADA0]">
                    Mode pantau aktif untuk jabatan Anda.
                </div>

                <form x-show="permissions.can_manage_budget" @submit.prevent="recordLedgerEntry()" class="space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Jenis Transaksi *</label>
                            <select x-model="ledgerForm.type"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold">
                                <option value="expense">Realisasi Belanja (-)</option>
                                <option value="income">Pemasukan Kas (+)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Waktu Realisasi *</label>
                            <input type="datetime-local"
                                   x-model="ledgerForm.realized_at"
                                   required
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                        </div>
                    </div>

                    <div x-show="ledgerForm.type === 'expense'">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Kategori / Item Anggaran Terkait *</label>
                        <select x-model="ledgerForm.budget_item_key"
                                :required="ledgerForm.type === 'expense'"
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                            <option value="">-- Pilih Kategori / Sub-Item --</option>
                            <template x-for="item in budgetItemsFlat" :key="item.key">
                                <option :value="item.key"
                                        x-text="(item.parent_name ? item.parent_name + ' › ' : '') + item.label + ' (Sisa: ' + formatRupiah(item.remaining_pagu) + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nominal (Rp) *</label>
                            <input type="number"
                                   x-model.number="ledgerForm.amount"
                                   required
                                   min="100"
                                   step="100"
                                   placeholder="650000"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-bold font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Metode Bayar</label>
                            <select x-model="ledgerForm.payment_method"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="Transfer / QRIS">Transfer / QRIS</option>
                                <option value="Tunai Kas">Tunai Kas</option>
                                <option value="Autodebet / PPOB">Autodebet / PPOB</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Keterangan / Bukti *</label>
                        <input type="text"
                               x-model="ledgerForm.description"
                               required
                               placeholder="Contoh: Bayar tagihan rutin periode berjalan"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <button type="submit"
                            :disabled="busy"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        Simpan ke Buku Besar
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Jurnal Kronologis Buku Besar</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Tersimpan di database dan memengaruhi sisa pagu kategori/item terkait.
                        </p>
                    </div>
                    <select x-model="ledgerFilterPosKey"
                            class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                        <option value="">Semua Kategori &amp; Pemasukan</option>
                        <template x-for="item in budgetItemsFlat" :key="item.key">
                            <option :value="item.key" x-text="item.label"></option>
                        </template>
                    </select>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                                <th class="py-2.5 px-3.5 whitespace-nowrap">Waktu Realisasi</th>
                                <th class="py-2.5 px-3">Uraian Transaksi</th>
                                <th class="py-2.5 px-3.5 text-right whitespace-nowrap">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                            <template x-for="entry in filteredLedgerEntries" :key="entry.id">
                                <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50">
                                    <td class="py-3 px-3.5 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 dark:text-[#EAE4D7]" x-text="formatDateTimeLabel(entry.realized_at)"></div>
                                        <div class="text-[10px] text-slate-400" x-text="entry.payment_method || '-'"></div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-900 dark:text-[#F3EFE6]" x-text="entry.description"></div>
                                    </td>
                                    <td class="py-3 px-3.5 text-right whitespace-nowrap font-mono font-extrabold"
                                        :class="entry.type === 'income' ? 'text-emerald-700 dark:text-[#9CB576]' : 'text-rose-600 dark:text-rose-400'"
                                        x-text="(entry.type === 'income' ? '+ ' : '- ') + formatRupiah(entry.amount)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtBudgetLedgerPage() {
    const now = new Date();
    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = urlParams.get('month') || now.toISOString().slice(0, 7);
    const initialItemKey = urlParams.get('item') || '';
    const localDateTimeStr = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        busy: false,
        toastMessage: '',
        toastType: 'success',
        treasuryMonth: initialMonth,
        ledgerFilterPosKey: initialItemKey,

        plan: null,
        posList: [],
        budgetItemsFlat: [],
        ledgerEntries: [],
        summary: {
            total_pagu: 0,
            total_realized: 0,
            remaining_pagu: 0
        },
        permissions: {
            can_manage_budget: true,
            can_establish_budget: true
        },

        ledgerForm: {
            type: 'expense',
            realized_at: localDateTimeStr,
            budget_item_key: initialItemKey,
            amount: '',
            payment_method: 'Transfer / QRIS',
            description: ''
        },

        get planningPageUrl() {
            return '/pengurus/keuangan?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get ledgerPageUrl() {
            return '/pengurus/keuangan/buku-besar?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get filteredLedgerEntries() {
            if (!this.ledgerFilterPosKey) return this.ledgerEntries;
            const target = this.budgetItemsFlat.find(i => i.key === this.ledgerFilterPosKey);
            if (!target) return this.ledgerEntries;
            return this.ledgerEntries.filter(e => {
                if (target.budget_position_item_id) {
                    return Number(e.budget_position_item_id) === Number(target.budget_position_item_id);
                }
                return Number(e.budget_position_id) === Number(target.budget_position_id) && !e.budget_position_item_id;
            });
        },

        headers() {
            const h = {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
            if (this.token) {
                h['Authorization'] = 'Bearer ' + this.token;
            }
            return h;
        },

        notify(msg, type = 'success') {
            this.toastType = type;
            this.toastMessage = msg;
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        },

        formatDateTimeLabel(dtStr) {
            if (!dtStr) return '-';
            const d = new Date(dtStr);
            if (Number.isNaN(d.getTime())) return dtStr;
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                + ', ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        async onMonthChange() {
            const nextUrl = new URL(window.location.href);
            nextUrl.searchParams.set('month', this.treasuryMonth);
            window.history.replaceState({}, '', nextUrl.toString());
            await this.loadOverview();
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadOverview();
        },

        async loadOverview() {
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
                const json = await res.json();
                if (!res.ok) {
                    this.notify(json.message || 'Gagal memuat data buku besar.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.posList = data.positions || [];
                this.budgetItemsFlat = data.budget_items_flat || [];
                this.ledgerEntries = data.ledger_entries || [];
                this.summary = data.summary || { total_pagu: 0, total_realized: 0, remaining_pagu: 0 };
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };

                if (this.ledgerFilterPosKey && !this.budgetItemsFlat.some(i => i.key === this.ledgerFilterPosKey)) {
                    this.ledgerFilterPosKey = '';
                }
                if (this.ledgerForm.budget_item_key && !this.budgetItemsFlat.some(i => i.key === this.ledgerForm.budget_item_key)) {
                    this.ledgerForm.budget_item_key = '';
                }
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat buku besar.', 'error');
            } finally {
                this.loading = false;
            }
        },

        realizationStatusLabel(item) {
            if (item.pagu_amount <= 0) return 'Pagu 0';
            if (item.remaining_pagu < 0) return 'Melebihi Pagu';
            if (item.realized_amount === item.pagu_amount) return 'Terealisasi Penuh';
            if (item.realized_amount > 0) return 'Sebagian Terbayar';
            return 'Siap Direalisasikan';
        },

        realizationStatusClass(item) {
            if (item.remaining_pagu < 0) return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40';
            if (item.realized_amount > 0) return 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-[#242C1A] dark:text-[#C5DC9E] dark:border-[#8FA66A]/35';
            return 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-[#26231F] dark:text-[#B5ADA0] dark:border-[#38332C]';
        },

        async recordLedgerEntry() {
            if (this.busy) return;
            const amount = Number(this.ledgerForm.amount || 0);
            const desc = (this.ledgerForm.description || '').trim();
            if (!desc || amount <= 0) return;

            let posId = null;
            let itemId = null;

            if (this.ledgerForm.type === 'expense') {
                const target = this.budgetItemsFlat.find(i => i.key === this.ledgerForm.budget_item_key);
                if (!target) {
                    this.notify('Pilih kategori atau item anggaran yang direalisasikan.', 'error');
                    return;
                }
                posId = target.budget_position_id;
                itemId = target.budget_position_item_id;
            }

            this.busy = true;
            try {
                const res = await fetch('/api/v1/budget/ledger', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        budget_plan_id: this.plan?.id ?? null,
                        budget_position_id: posId,
                        budget_position_item_id: itemId,
                        type: this.ledgerForm.type,
                        amount: amount,
                        payment_method: this.ledgerForm.payment_method,
                        description: desc,
                        realized_at: this.ledgerForm.realized_at
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.ledgerForm.amount = '';
                    this.ledgerForm.description = '';
                    await this.loadOverview();
                    this.notify(json.message || 'Realisasi dicatat ke Buku Besar.');
                } else {
                    this.notify(json.message || 'Gagal mencatat ke Buku Besar.', 'error');
                }
            } finally {
                this.busy = false;
            }
        }
    }
}
</script>
@endpush