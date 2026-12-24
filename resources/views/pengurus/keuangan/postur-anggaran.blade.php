@extends('layouts.app')

@section('title', 'Postur Anggaran — Panel Pengurus PPMT')
@section('subpage_title', 'Postur Anggaran')
@section('subpage_back_url', '/pengurus/keuangan')

@section('content')
<div x-data="ppmtBudgetPosturePage()"
     x-init="init()"
     class="max-w-6xl mx-auto px-4 py-4 sm:py-6 space-y-5">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat postur anggaran RT.05B RW.02...
    </div>

    <div x-show="!loading" x-cloak class="space-y-5">

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center gap-3 shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Ringkasan Postur (Header Utama) -->
        <section class="bg-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
                <div>
                    <h1 class="text-base sm:text-lg font-extrabold flex flex-wrap items-center gap-2">
                        <span>Postur Anggaran &amp; Realisasi</span>
                        <span :class="plan?.status === 'established'
                                ? 'bg-emerald-800 text-emerald-200 border border-emerald-700'
                                : 'bg-amber-600/70 text-amber-100 border border-amber-500/50'"
                              class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan' : 'Draf Rancangan'"></span>
                    </h1>
                    <p class="text-[11px] text-emerald-300">
                        RT.05B RW.02 Perumahan Pesona Mandiri &bull; Sumber data langsung dari API &amp; Buku Besar (Non-Kas terpisah dari Kas RT)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <label for="posture-month-input" class="text-xs text-emerald-200 font-semibold">Periode:</label>
                    <input id="posture-month-input"
                           type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="w-36 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1 px-2 focus:border-amber-400 focus:ring-amber-400">
                    <a :href="planningPageUrl"
                       class="px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-xs font-bold transition">
                        Atur Pagu &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Target / Estimasi Pendapatan</div>
                    <div class="text-base sm:text-lg font-extrabold text-emerald-200 mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(incomeSummary.pagu)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="'Masuk (Pos): ' + formatRupiah(incomeSummary.realized)"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Lapis 1 &bull; Pagu Belanja</div>
                    <div class="text-base sm:text-lg font-extrabold text-white mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.pagu)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="expensePosList.length + ' kategori belanja'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Lapis 2 &bull; Realisasi Kas RT</div>
                    <div class="text-base sm:text-lg font-extrabold text-rose-300 mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.realized)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="percentText(expenseSummary.realized, expenseSummary.pagu) + ' serapan kas RT'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Lapis 3 &bull; Subsidi Non-Kas</div>
                    <div class="text-base sm:text-lg font-extrabold text-teal-200 mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(inKindTotal)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="(inKindSummary.count || 0) + ' bukti donatur (memo)'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Surplus / Defisit Kas RT</div>
                    <div class="text-base sm:text-lg font-extrabold mt-0.5 font-mono tabular-nums"
                         :class="netRealizedBalance < 0 ? 'text-rose-300' : 'text-emerald-300'"
                         x-text="formatRupiah(netRealizedBalance)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="'Sisa pagu: ' + formatRupiah(expenseSummary.remaining)"></div>
                </div>
            </div>

            <!-- Baris Transparansi Nilai Ekonomi (Terpisah dari Kas RT) -->
            <div class="rounded-xl bg-teal-950/75 border border-teal-700/50 px-3.5 py-2.5 text-[11px] text-teal-100 flex flex-wrap items-center justify-between gap-2">
                <span>
                    <strong>Total Nilai Ekonomi Belanja</strong> (Kas RT + Non-Kas Donatur):
                    <strong class="font-mono text-white" x-text="formatRupiah(totalEconomicExpense)"></strong>
                </span>
                <span class="text-teal-200/90 font-mono"
                      x-text="'Kas RT ' + formatRupiah(expenseSummary.realized) + ' + Non-Kas ' + formatRupiah(inKindTotal)"></span>
            </div>

            <!-- Catatan Rekonsiliasi Kas Masuk vs Pos Pendapatan -->
            <div x-show="Math.abs(incomeDiscrepancy) > 0"
                 x-cloak
                 class="rounded-xl bg-amber-950/70 border border-amber-500/40 px-3.5 py-2.5 text-[11px] text-amber-100 flex flex-wrap items-center justify-between gap-2">
                <span>
                    Catatan rekonsiliasi: Kas masuk di Buku Besar (<strong class="font-mono" x-text="formatRupiah(ledgerIncomeTotal)"></strong>)
                    berbeda dengan realisasi Pos Pendapatan (<strong class="font-mono" x-text="formatRupiah(incomeSummary.realized)"></strong>).
                </span>
                <span class="font-mono font-bold"
                      x-text="'Selisih: ' + formatRupiah(incomeDiscrepancy)"></span>
            </div>
        </section>

        <!-- Tabel Postur Terintegrasi -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <div class="px-4 py-3.5 sm:px-5 border-b border-slate-200 dark:border-[#38332C] flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                    Rincian Postur Pendapatan &amp; Belanja
                </h2>
                <button type="button"
                        @click="toggleAllAccordions()"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7] text-xs font-bold cursor-pointer"
                        x-text="allCollapsed ? 'Buka Semua' : 'Lipat Semua'"></button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] text-[11px] font-bold text-slate-600 dark:text-[#B5ADA0] bg-slate-50/70 dark:bg-[#26231F]/60">
                            <th class="py-2.5 pl-5 pr-3 min-w-[240px]">Akun / Kategori</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap w-32">Estimasi / Pagu</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap w-32">Realisasi Kas RT</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap w-32">Non-Kas (Memo)</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap w-16">%</th>
                            <th class="py-2.5 pl-3 pr-5 text-right whitespace-nowrap w-32 border-l border-slate-200/70 dark:border-[#38332C]/70">Sisa Pagu</th>
                        </tr>
                    </thead>

                    <!-- Pendapatan -->
                    <tbody>
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3">
                                <button type="button"
                                        @click="toggleAccordion('sec-income')"
                                        class="inline-flex items-center gap-2 cursor-pointer">
                                    <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-income') ? '▸' : '▾'"></span>
                                    <span>Pendapatan Lingkungan</span>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(incomeSummary.pagu)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]" x-text="formatRupiah(incomeSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-slate-400">—</td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(incomeSummary.realized, incomeSummary.pagu)"></td>
                            <td class="py-2.5 pl-3 pr-5 text-right font-mono tabular-nums border-l border-slate-200/70 dark:border-[#38332C]/70">—</td>
                        </tr>
                    </tbody>

                    <tbody x-show="!isCollapsed('sec-income') && incomePosList.length === 0">
                        <tr>
                            <td colspan="6" class="py-5 px-4 text-center text-slate-500 dark:text-[#B5ADA0]">
                                Belum ada kategori pendapatan terdaftar pada API periode ini.
                            </td>
                        </tr>
                    </tbody>

                    <template x-for="pos in incomePosList" :key="'inc-' + pos.id">
                        <tbody x-show="!isCollapsed('sec-income')" class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">
                            <tr class="bg-amber-50/75 dark:bg-[#2E2514]/45 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3" x-text="pos.name"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalPagu(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]" x-text="formatRupiah(posSubtotalRealized(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-400">—</td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="percentText(posSubtotalRealized(pos), posSubtotalPagu(pos))"></td>
                                <td class="py-2 pl-3 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]">—</td>
                            </tr>
                            <template x-for="sub in (pos.items || [])" :key="'inc-sub-' + sub.id">
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                    <td class="py-2 pl-14 pr-3 text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(sub.amount)"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]"
                                        x-text="formatRupiah(sub.income_realized_amount ?? sub.realized_amount ?? 0)"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-400">—</td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums"
                                        x-text="percentText(sub.income_realized_amount ?? sub.realized_amount ?? 0, sub.amount)"></td>
                                    <td class="py-2 pl-3 pr-5 text-right font-mono tabular-nums border-l border-slate-100 dark:border-[#322E28]">—</td>
                                </tr>
                            </template>
                        </tbody>
                    </template>

                    <!-- Belanja -->
                    <tbody>
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6] border-t-2 border-slate-200 dark:border-[#38332C]">
                            <td class="py-2.5 pl-5 pr-3">
                                <button type="button"
                                        @click="toggleAccordion('sec-expense')"
                                        class="inline-flex items-center gap-2 cursor-pointer">
                                    <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-expense') ? '▸' : '▾'"></span>
                                    <span>Pagu Anggaran Belanja</span>
                                </button>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(expenseSummary.pagu)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-rose-700 dark:text-rose-300" x-text="formatRupiah(expenseSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-teal-700 dark:text-teal-300" x-text="formatRupiah(inKindTotal)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(expenseSummary.realized, expenseSummary.pagu)"></td>
                            <td class="py-2.5 pl-3 pr-5 text-right font-mono tabular-nums text-emerald-800 dark:text-[#C5DC9E] border-l border-slate-200/70 dark:border-[#38332C]/70"
                                x-text="formatRupiah(expenseSummary.remaining)"></td>
                        </tr>
                    </tbody>

                    <template x-for="pos in expensePosList" :key="'exp-' + pos.id">
                        <tbody x-show="!isCollapsed('sec-expense')" class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">
                            <tr class="bg-amber-50/90 dark:bg-[#2E2514]/55 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3" x-text="pos.name"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalPagu(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalRealized(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums text-teal-700 dark:text-teal-300"
                                    x-text="inKindByPosition(pos.id) > 0 ? formatRupiah(inKindByPosition(pos.id)) : '—'"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="percentText(posSubtotalRealized(pos), posSubtotalPagu(pos))"></td>
                                <td class="py-2 pl-3 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]"
                                    x-text="formatRupiah(posSubtotalPagu(pos) - posSubtotalRealized(pos))"></td>
                            </tr>
                            <template x-for="sub in (pos.items || [])" :key="'exp-sub-' + sub.id">
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                    <td class="py-2 pl-14 pr-3 text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(sub.amount)"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums text-rose-600 dark:text-rose-400" x-text="formatRupiah(sub.realized_amount || 0)"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums text-teal-700 dark:text-teal-300"
                                        x-text="inKindByItem(sub.id) > 0 ? formatRupiah(inKindByItem(sub.id)) : '—'"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="percentText(sub.realized_amount, sub.amount)"></td>
                                    <td class="py-2 pl-3 pr-5 text-right font-mono tabular-nums border-l border-slate-100 dark:border-[#322E28]"
                                        x-text="formatRupiah(Number(sub.amount || 0) - Number(sub.realized_amount || 0))"></td>
                                </tr>
                            </template>
                        </tbody>
                    </template>
                </table>
            </div>
        </section>

        <!-- Rincian Dukungan Non-Kas / Donatur (Memo di Luar Kas RT) -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-[#322E28] pb-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Dukungan Non-Kas / Donatur (Memo Transparansi)
                    </h2>
                    <p class="text-[11px] text-slate-500 dark:text-[#B5ADA0]">
                        Dicatat terpisah dari Buku Besar agar kredit donatur (seperti token listrik) tetap terlihat tanpa mengubah saldo kas RT.
                    </p>
                </div>
                <a :href="planningPageUrl"
                   class="px-3 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition">
                    Kelola di Pagu Anggaran &rarr;
                </a>
            </div>

            <div x-show="inKindEntries.length === 0"
                 class="py-6 px-4 text-center text-xs text-slate-500 dark:text-[#B5ADA0] rounded-xl border border-dashed border-slate-200 dark:border-[#38332C]">
                Belum ada bukti kontribusi non-kas pada periode ini.
            </div>

            <div x-show="inKindEntries.length > 0" class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2 px-3">Tanggal</th>
                            <th class="py-2 px-3">Donatur</th>
                            <th class="py-2 px-3">Item Anggaran</th>
                            <th class="py-2 px-3">No. Token / Bukti</th>
                            <th class="py-2 px-3 text-right">Nilai Acuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="entry in inKindEntries" :key="'ik-' + entry.id">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                <td class="py-2 px-3 font-mono whitespace-nowrap" x-text="String(entry.paid_at || '').slice(0, 10)"></td>
                                <td class="py-2 px-3">
                                    <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="entry.donor_name"></span>
                                    <span x-show="entry.donor_unit_code" class="ml-1 text-[10px] text-slate-500" x-text="'(' + entry.donor_unit_code + ')'"></span>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="entry.item?.name || '-'"></span>
                                    <span x-show="entry.position?.name" class="text-[10px] text-slate-500" x-text="' • ' + entry.position.name"></span>
                                </td>
                                <td class="py-2 px-3 font-mono text-[11px] text-slate-700 dark:text-[#B5ADA0]" x-text="entry.reference_code || '-'"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums font-bold text-teal-700 dark:text-teal-300 whitespace-nowrap"
                                    x-text="formatRupiah(entry.estimated_amount)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtBudgetPosturePage() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = urlParams.get('month') || new Date().toISOString().slice(0, 7);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        toastMessage: '',
        toastType: 'success',
        treasuryMonth: initialMonth,
        plan: null,
        incomePosList: [],
        expensePosList: [],
        ledgerEntries: [],
        inKindEntries: [],
        inKindSummary: { total_estimated: 0, count: 0, by_item: {}, by_position: {} },
        collapsedGroups: {},

        get planningPageUrl() {
            return '/pengurus/keuangan/pagu-anggaran?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get accordionKeys() {
            return ['sec-income', 'sec-expense'];
        },

        get allCollapsed() {
            return this.accordionKeys.every(k => Boolean(this.collapsedGroups[k]));
        },

        isCollapsed(key) {
            return Boolean(this.collapsedGroups[key]);
        },

        toggleAccordion(key) {
            this.collapsedGroups[key] = !this.collapsedGroups[key];
        },

        toggleAllAccordions() {
            const nextState = !this.allCollapsed;
            const updated = {};
            this.accordionKeys.forEach(k => { updated[k] = nextState; });
            this.collapsedGroups = updated;
        },

        inKindByItem(itemId) {
            return Number(this.inKindSummary?.by_item?.[String(itemId)] ?? this.inKindSummary?.by_item?.[itemId] ?? 0);
        },

        inKindByPosition(posId) {
            return Number(this.inKindSummary?.by_position?.[String(posId)] ?? this.inKindSummary?.by_position?.[posId] ?? 0);
        },

        get inKindTotal() {
            return Number(this.inKindSummary?.total_estimated || 0);
        },

        get totalEconomicExpense() {
            return Number(this.expenseSummary.realized || 0) + this.inKindTotal;
        },

        posSubtotalPagu(pos) {
            const items = pos.items || [];
            return items.length > 0
                ? items.reduce((s, sub) => s + Number(sub.amount || 0), 0)
                : Number(pos.pagu_amount || 0);
        },

        posSubtotalRealized(pos) {
            const items = pos.items || [];
            if (pos.type === 'income') {
                return items.length > 0
                    ? items.reduce((s, sub) => s + Number(sub.income_realized_amount ?? sub.realized_amount ?? 0), 0)
                    : Number(pos.income_realized_amount ?? pos.realized_amount ?? 0);
            }
            return items.length > 0
                ? items.reduce((s, sub) => s + Number(sub.realized_amount || 0), 0)
                : Number(pos.realized_amount || 0);
        },

        get incomeSummary() {
            const pagu = this.incomePosList
                .filter(p => !p.is_non_target)
                .reduce((s, p) => s + this.posSubtotalPagu(p), 0);
            const realized = this.incomePosList
                .reduce((s, p) => s + this.posSubtotalRealized(p), 0);
            return { pagu, realized };
        },

        get ledgerIncomeTotal() {
            return this.ledgerEntries
                .filter(e => e.type === 'income')
                .reduce((s, e) => s + Number(e.amount || 0), 0);
        },

        get incomeDiscrepancy() {
            return this.ledgerIncomeTotal - this.incomeSummary.realized;
        },

        get expenseSummary() {
            const pagu = this.expensePosList.reduce((s, p) => s + this.posSubtotalPagu(p), 0);
            const realized = this.expensePosList.reduce((s, p) => s + this.posSubtotalRealized(p), 0);
            return { pagu, realized, remaining: pagu - realized };
        },

        get netRealizedBalance() {
            return this.incomeSummary.realized - this.expenseSummary.realized;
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

        percentText(realized, pagu) {
            const p = Number(pagu || 0);
            const r = Number(realized || 0);
            if (p <= 0) return '—';
            return ((r / p) * 100).toFixed(2).replace('.', ',') + '%';
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadOverview();
        },

        async onMonthChange() {
            const nextUrl = new URL(window.location.href);
            nextUrl.searchParams.set('month', this.treasuryMonth);
            window.history.replaceState({}, '', nextUrl.toString());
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
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal memuat postur anggaran.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.inKindEntries = data.in_kind_entries || [];
                this.inKindSummary = data.in_kind_summary || { total_estimated: 0, count: 0, by_item: {}, by_position: {} };
                const positions = (data.positions || []).map(pos => ({
                    ...pos,
                    type: pos.type || 'expense',
                    is_non_target: Boolean(pos.is_non_target),
                    pagu_amount: pos.pagu_amount ?? 0,
                    realized_amount: pos.realized_amount ?? 0,
                    items: (pos.items || []).map(sub => ({
                        ...sub,
                        amount: sub.amount ?? 0,
                        realized_amount: sub.realized_amount ?? 0
                    }))
                }));
                this.incomePosList = positions.filter(p => p.type === 'income');
                this.expensePosList = positions.filter(p => p.type !== 'income');
                this.ledgerEntries = data.ledger_entries || [];
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat postur anggaran.', 'error');
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush