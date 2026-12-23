@extends('layouts.app')

@section('title', 'Perancangan Pagu Anggaran — Panel Pengurus PPMT')
@section('subpage_title', 'Perancangan Pagu Anggaran')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtBudgetPlanningPage()"
     x-init="init()"
     class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat rencana anggaran...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Header & Navigasi Halaman -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]">
                            /pengurus/keuangan
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/40">
                            Musyawarah Pagu Aktif
                        </span>
                        <span :class="plan?.status === 'established'
                                ? 'bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]'
                                : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35'"
                              class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan via Musyawarah' : 'Draf Rancangan (Menunggu Penetapan)'"></span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border border-sky-200/80 dark:border-sky-800/40">
                            Format Postur Terintegrasi
                        </span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Perancangan Kategori &amp; Pagu Anggaran
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Klik nominal pada baris untuk membuka modal <strong>Estimasi Pendapatan</strong> atau <strong>Pagu Belanja</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a :href="ledgerPageUrl"
                       class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">
                        Buka Buku Besar &amp; Realisasi &rarr;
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
                       aria-current="page"
                       class="px-4 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-2 bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs">
                        <span>1. Perancangan &amp; Tabel Terintegrasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 dark:bg-[#322E28]"
                              x-text="posList.length + ' Kategori'"></span>
                    </a>

                    <a :href="ledgerPageUrl"
                       class="px-4 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-2 text-slate-600 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6]">
                        <span>2. Buku Besar &amp; Realisasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-100 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E]"
                              x-text="ledgerEntries.length + ' Catatan'"></span>
                    </a>
                </nav>

                <div class="text-[11px] text-slate-500 dark:text-[#B5ADA0] shrink-0">
                    Periode: <strong class="text-slate-700 dark:text-[#EAE4D7]" x-text="treasuryMonth"></strong> &bull; Tersimpan di Database
                </div>
            </div>
        </section>

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex flex-wrap justify-between items-center gap-3 shadow-sm">
            <span x-text="toastMessage"></span>
            <div class="flex items-center gap-2 shrink-0">
                <a x-show="toastType === 'error' && blockedLedgerUrl"
                   :href="blockedLedgerUrl"
                   class="px-2.5 py-1 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold">
                    Lihat di Buku Besar &rarr;
                </a>
                <button type="button"
                        @click="toastMessage = ''; blockedLedgerUrl = ''"
                        class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
            </div>
        </div>

        <!-- Ringkasan Posisi Keuangan (4 Kartu Terpisah: Pendapatan vs Belanja) -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Ringkasan Pagu &amp; Buku Besar</div>
                    <h2 class="text-base sm:text-lg font-extrabold">Estimasi Pendapatan, Pagu Belanja &amp; Realisasi</h2>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <label for="planning-month-input" class="text-xs text-emerald-200 font-semibold">Periode:</label>
                    <input id="planning-month-input"
                           type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="w-40 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1.5 px-2.5 focus:border-amber-400 focus:ring-amber-400">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Estimasi Pendapatan</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-200 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(incomePosList.length > 0 ? realIncomeSummary.pagu : mockupIncomeSummary.pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="'Masuk: ' + formatRupiah(incomePosList.length > 0 ? realIncomeSummary.realized : mockupIncomeSummary.realized)"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold"
                         x-text="plan?.status === 'established' ? 'Pagu Belanja (Sah)' : 'Total Rancangan Pagu Belanja'"></div>
                    <div class="text-lg sm:text-xl font-extrabold text-white mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="incomePosList.length + ' pendapatan • ' + expensePosList.length + ' belanja'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Realisasi Belanja</div>
                    <div class="text-lg sm:text-xl font-extrabold text-rose-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.realized)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="realizedItemsCount + ' item sudah terealisasi • ' + overallAbsorptionText()"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Sisa Pagu Belanja</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.remaining)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5">Ruang pagu belanja tersisa</div>
                </div>
            </div>
        </section>

        <!-- Section 1: Postur Anggaran Terintegrasi -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <div class="px-4 py-4 sm:px-6 border-b border-slate-200 dark:border-[#38332C] space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-0.5">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#9E9587]">
                            Postur Anggaran Lingkungan
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            RT.05B RW.02 Perumahan Pesona Mandiri
                        </h3>
                        <p class="text-xs font-semibold text-slate-700 dark:text-[#CFC8BA]">
                            Periode <span x-text="treasuryMonth"></span>
                        </p>
                        <p class="text-[11px] italic text-slate-500 dark:text-[#9E9587] pt-0.5">
                            Keterangan: Estimasi pendapatan (target penerimaan) &amp; pagu belanja (batas atas) terpisah perhitungannya &amp; terintegrasi Buku Besar.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                type="button"
                                @click="openAddPosModal()"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            + Tambah Kategori Baru
                        </button>
                        <button x-show="permissions.can_establish_budget && posList.length > 0 && plan?.status !== 'established'"
                                type="button"
                                @click="establishPlan()"
                                :disabled="busy"
                                class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-slate-950 text-xs font-extrabold shadow-sm transition cursor-pointer">
                            Tetapkan via Musyawarah
                        </button>
                        <button x-show="permissions.can_establish_budget && plan?.status === 'established'"
                                type="button"
                                @click="reopenPlan()"
                                :disabled="busy"
                                class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] disabled:opacity-60 text-slate-700 dark:text-[#EAE4D7] text-xs font-bold transition cursor-pointer">
                            Buka Draf Revisi
                        </button>
                        <button type="button"
                                @click="toggleAllAccordions()"
                                class="px-3 py-2 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-700 dark:text-[#EAE4D7] text-xs font-bold transition cursor-pointer"
                                x-text="allCollapsed ? 'Buka Semua' : 'Lipat Semua'"></button>
                    </div>
                </div>
            </div>

            <!-- Tampilan Desktop Format Postur -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] text-[11px] font-bold text-slate-600 dark:text-[#B5ADA0] bg-slate-50/70 dark:bg-[#26231F]/60">
                            <th class="py-3 pl-5 pr-3 min-w-[260px]">Akun</th>
                            <th class="py-3 px-3.5 text-right whitespace-nowrap w-36">Estimasi / Pagu</th>
                            <th class="py-3 px-3.5 text-right whitespace-nowrap w-32">Realisasi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap w-20">%</th>
                            <th class="py-3 pl-3.5 pr-5 text-right whitespace-nowrap w-32 border-l border-slate-200/70 dark:border-[#38332C]/70">Sisa Pagu</th>
                        </tr>
                    </thead>

                    <!-- I. PENDAPATAN LINGKUNGAN -->
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3">
                                <button type="button"
                                        @click="toggleAccordion('sec-income')"
                                        class="inline-flex items-center gap-2 text-left cursor-pointer hover:opacity-80">
                                    <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-income') ? '▸' : '▾'"></span>
                                    <span>Pendapatan Lingkungan</span>
                                    <span x-show="incomePosList.length === 0"
                                          class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-sky-200/80 dark:bg-sky-900/60 text-sky-900 dark:text-sky-200">
                                        Referensi
                                    </span>
                                </button>
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums"
                                x-text="formatRupiah(incomePosList.length > 0 ? realIncomeSummary.pagu : mockupIncomeSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]"
                                x-text="formatRupiah(incomePosList.length > 0 ? realIncomeSummary.realized : mockupIncomeSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums"
                                x-text="percentText(incomePosList.length > 0 ? realIncomeSummary.realized : mockupIncomeSummary.realized, incomePosList.length > 0 ? realIncomeSummary.pagu : mockupIncomeSummary.pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-slate-200/70 dark:border-[#38332C]/70">—</td>
                        </tr>

                        <template x-if="!isCollapsed('sec-income') && incomePosList.length === 0">
                            <template x-for="incGroup in mockupIncomeGroups" :key="'inc-grp-' + incGroup.code">
                                <tr class="bg-amber-50/75 dark:bg-[#2E2514]/45 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                    <td class="py-2 pl-9 pr-3" x-text="incGroup.name"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(incGroup.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(incGroup.items.reduce((s, x) => s + Number(x.realized || 0), 0))"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums">—</td>
                                    <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]">—</td>
                                </tr>
                            </template>
                        </template>
                    </tbody>

                    <!-- Kategori Pendapatan Asli -->
                    <template x-for="pos in incomePosList" :key="'inc-pos-' + pos.id">
                        <tbody x-show="!isCollapsed('sec-income')" class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">
                            <tr class="bg-amber-50/90 dark:bg-[#2E2514]/55 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span x-text="pos.name"></span>
                                        <span x-show="pos.is_non_target"
                                              class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-500 dark:text-[#9E9587] text-[9px] font-semibold">
                                            Non-Target
                                        </span>
                                        <span x-show="pos.is_locked"
                                              class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] text-[9px] font-semibold">
                                            Terkunci
                                        </span>
                                    </div>
                                </td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums">
                                    <template x-if="pos.is_non_target && (!pos.items || pos.items.length === 0)">
                                        <span class="text-slate-400">—</span>
                                    </template>
                                    <template x-if="!(pos.is_non_target && (!pos.items || pos.items.length === 0))">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, null)"
                                                :class="paguCellClass({ amount: posSubtotalPagu(pos), _agreed: pos._agreed })"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText({ amount: posSubtotalPagu(pos), _agreed: pos._agreed })"></button>
                                    </template>
                                </td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]"
                                    x-text="formatRupiah(posSubtotalRealized(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums"
                                    x-text="percentText(posSubtotalRealized(pos), posSubtotalPagu(pos))"></td>
                                <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]">—</td>
                            </tr>

                            <template x-for="sub in (pos.items || [])" :key="'inc-sub-' + sub.id">
                                <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></span>
                                            <span x-show="sub.is_non_target || pos.is_non_target"
                                                  class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-500 dark:text-[#9E9587] text-[9px] font-semibold">
                                                Non-Target
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, sub)"
                                                :class="paguCellClass(sub)"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText(sub)"></button>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs text-emerald-700 dark:text-[#9CB576]"
                                        x-text="formatRupiah(sub.income_realized_amount ?? sub.realized_amount ?? 0)"></td>
                                    <td class="py-2 px-3 text-right whitespace-nowrap font-mono tabular-nums text-[11px] text-slate-600 dark:text-[#B5ADA0]"
                                        x-text="percentText(sub.income_realized_amount ?? sub.realized_amount ?? 0, sub.amount)"></td>
                                    <td class="py-2 pl-3.5 pr-5 text-right whitespace-nowrap font-mono tabular-nums text-xs border-l border-slate-100 dark:border-[#322E28]">—</td>
                                </tr>
                            </template>
                        </tbody>
                    </template>

                    <!-- II. BELANJA & PAGU ANGGARAN -->
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6] border-t-2 border-slate-200 dark:border-[#38332C]">
                            <td class="py-2.5 pl-5 pr-3">
                                <button type="button"
                                        @click="toggleAccordion('sec-expense')"
                                        class="inline-flex items-center gap-2 text-left cursor-pointer hover:opacity-80">
                                    <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-expense') ? '▸' : '▾'"></span>
                                    <span>Belanja Lingkungan Perumahan</span>
                                </button>
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(expenseSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-rose-700 dark:text-rose-300" x-text="formatRupiah(expenseSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(expenseSummary.realized, expenseSummary.pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums text-emerald-800 dark:text-[#C5DC9E] border-l border-slate-200/70 dark:border-[#38332C]/70"
                                x-text="formatRupiah(expenseSummary.remaining)"></td>
                        </tr>
                    </tbody>

                    <tbody x-show="!isCollapsed('sec-expense') && expensePosList.length === 0">
                        <tr>
                            <td colspan="5" class="py-8 px-4 text-center space-y-1">
                                <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Kategori Belanja</div>
                                <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                    Tekan <strong>+ Tambah Kategori Baru</strong> untuk membuat kategori belanja sesuai konteks Anda.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <template x-for="pos in expensePosList" :key="pos.id">
                        <tbody x-show="!isCollapsed('sec-expense')" class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">
                            <tr class="bg-amber-50/90 dark:bg-[#2E2514]/55 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button"
                                                @click="toggleAccordion('pos-' + pos.id)"
                                                class="inline-flex items-center gap-1.5 text-left cursor-pointer hover:opacity-80">
                                            <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('pos-' + pos.id) ? '▸' : '▾'"></span>
                                            <span x-text="pos.name"></span>
                                        </button>
                                        <span x-show="pos.is_non_target"
                                              class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-500 dark:text-[#9E9587] text-[9px] font-semibold">
                                            Non-Target
                                        </span>
                                        <span x-show="pos.is_locked"
                                              class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] text-[9px] font-semibold">
                                            Terkunci
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/80 dark:bg-[#1D1B18] text-slate-600 dark:text-[#B5ADA0]"
                                              x-text="originLabel(pos.origin)"></span>
                                    </div>
                                </td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalPagu(pos))"></td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalRealized(pos))"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums"
                                    x-text="percentText(posSubtotalRealized(pos), posSubtotalPagu(pos))"></td>
                                <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]"
                                    x-text="formatRupiah(posSubtotalPagu(pos) - posSubtotalRealized(pos))"></td>
                            </tr>

                            <template x-for="sub in (pos.items || [])" :key="sub.id">
                                <tr x-show="!isCollapsed('pos-' + pos.id)" class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></span>
                                            <span x-show="sub.is_non_target"
                                                  class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-500 dark:text-[#9E9587] text-[9px] font-semibold">
                                                Non-Target
                                            </span>
                                            <span x-show="sub.is_locked"
                                                  class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] text-[9px] font-semibold">
                                                Terkunci
                                            </span>
                                            <span x-show="hasLedgerLink(sub)"
                                                  class="px-1.5 py-0.5 rounded bg-amber-100/80 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] text-[10px] font-semibold leading-none">
                                                Terkait Buku Besar
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, sub)"
                                                :class="paguCellClass(sub)"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText(sub)"></button>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs"
                                        :class="realizedCellClass(sub)"
                                        x-text="realizedCellText(sub)"></td>
                                    <td class="py-2 px-3 text-right whitespace-nowrap font-mono tabular-nums text-[11px] text-slate-600 dark:text-[#B5ADA0]"
                                        x-text="percentText(sub.realized_amount, sub.amount)"></td>
                                    <td class="py-2 pl-3.5 pr-5 text-right whitespace-nowrap font-mono tabular-nums text-xs border-l border-slate-100 dark:border-[#322E28]"
                                        :class="remainingCellClass(sub)"
                                        x-text="remainingCellText(sub)"></td>
                                </tr>
                            </template>

                            <template x-if="!pos.items || pos.items.length === 0">
                                <tr x-show="!isCollapsed('pos-' + pos.id)" class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="pos.name"></span>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, null)"
                                                :class="paguCellClass({ amount: pos.pagu_amount, _agreed: pos._agreed })"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText({ amount: pos.pagu_amount, _agreed: pos._agreed })"></button>
                                    </td>
                                    <td class="py-2 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs"
                                        :class="realizedCellClass({ amount: pos.pagu_amount, realized_amount: pos.realized_amount })"
                                        x-text="realizedCellText({ amount: pos.pagu_amount, realized_amount: pos.realized_amount })"></td>
                                    <td class="py-2 px-3 text-right whitespace-nowrap font-mono tabular-nums text-[11px] text-slate-600 dark:text-[#B5ADA0]"
                                        x-text="percentText(pos.realized_amount, pos.pagu_amount)"></td>
                                    <td class="py-2 pl-3.5 pr-5 text-right whitespace-nowrap font-mono tabular-nums text-xs border-l border-slate-100 dark:border-[#322E28]"
                                        :class="remainingCellClass({ amount: pos.pagu_amount, realized_amount: pos.realized_amount, remaining_pagu: pos.remaining_pagu })"
                                        x-text="remainingCellText({ amount: pos.pagu_amount, realized_amount: pos.realized_amount, remaining_pagu: pos.remaining_pagu })"></td>
                                </tr>
                            </template>

                            <tr x-show="!isCollapsed('pos-' + pos.id) && permissions.can_manage_budget && plan?.status !== 'established'"
                                class="bg-white/60 dark:bg-[#1D1B18]/60">
                                <td colspan="5" class="py-1.5 pl-14 pr-4">
                                    <template x-if="quickAddPosId !== pos.id">
                                        <button type="button"
                                                @click="startQuickAddItem(pos)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] hover:border-emerald-600 dark:hover:border-[#9CB576] text-[11px] font-medium text-slate-500 dark:text-[#B5ADA0] cursor-pointer">
                                            <span>+ klik untuk menambahkan item lainnya</span>
                                        </button>
                                    </template>

                                    <template x-if="quickAddPosId === pos.id">
                                        <div class="flex flex-wrap items-center gap-2 py-0.5">
                                            <input type="text"
                                                   x-model="quickAddName"
                                                   :disabled="busy"
                                                   placeholder="Nama pos item baru, lalu tekan Enter..."
                                                   @keydown.enter.prevent="submitQuickAddItem(pos)"
                                                   @keydown.escape.prevent="cancelQuickAddItem()"
                                                   class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1 px-2.5 w-64 sm:w-72">
                                            <button type="button"
                                                    @click="submitQuickAddItem(pos)"
                                                    :disabled="busy"
                                                    class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold cursor-pointer">
                                                Simpan
                                            </button>
                                            <button type="button"
                                                    @click="cancelQuickAddItem()"
                                                    :disabled="busy"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] text-[11px] font-semibold cursor-pointer">
                                                Batal
                                            </button>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </template>

                    <tfoot x-show="expensePosList.length > 0">
                        <tr class="bg-slate-100/95 dark:bg-[#26231F] border-t-2 border-slate-300 dark:border-[#38332C] font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3 text-[11px] uppercase tracking-wider">
                                TOTAL BELANJA (<span x-text="expensePosList.length"></span> KATEGORI &bull; <span x-text="unfilledPosCount"></span> BELUM DIISI)
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap" x-text="formatRupiah(expenseSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-rose-600 dark:text-rose-400" x-text="formatRupiah(expenseSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs whitespace-nowrap" x-text="percentText(expenseSummary.realized, expenseSummary.pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-emerald-700 dark:text-[#9CB576] border-l border-slate-200/80 dark:border-[#38332C]"
                                x-text="formatRupiah(expenseSummary.remaining)"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tampilan Mobile Terintegrasi (Selaras dengan Desktop + Accordion) -->
            <div class="md:hidden divide-y divide-slate-200 dark:divide-[#38332C] text-xs">
                <!-- I. Pendapatan Lingkungan (Mobile) -->
                <div>
                    <button type="button"
                            @click="toggleAccordion('sec-income')"
                            class="w-full bg-sky-100/75 dark:bg-sky-950/35 px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="inline-flex items-center gap-2 text-left">
                            <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-income') ? '▸' : '▾'"></span>
                            <span>Pendapatan Lingkungan</span>
                            <span x-show="incomePosList.length === 0"
                                  class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-sky-200/80 text-sky-900">
                                Referensi
                            </span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap text-emerald-700 dark:text-[#9CB576]"
                              x-text="formatRupiah(incomePosList.length > 0 ? realIncomeSummary.pagu : mockupIncomeSummary.pagu)"></span>
                    </button>

                    <div x-show="!isCollapsed('sec-income')" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-if="incomePosList.length === 0">
                            <template x-for="incGroup in mockupIncomeGroups" :key="'mob-inc-grp-' + incGroup.code">
                                <div class="bg-amber-50/60 dark:bg-[#2E2514]/40">
                                    <div class="px-4 py-2 flex items-center justify-between gap-2 font-bold text-slate-800 dark:text-[#EAE4D7]">
                                        <span x-text="incGroup.name"></span>
                                        <span class="font-mono tabular-nums whitespace-nowrap"
                                              x-text="formatRupiah(incGroup.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></span>
                                    </div>
                                    <template x-for="incItem in incGroup.items" :key="'mob-inc-item-' + incItem.code">
                                        <div class="bg-white dark:bg-[#1D1B18] pl-7 pr-4 py-2 flex items-center justify-between gap-3 text-[11px]">
                                            <span class="text-slate-700 dark:text-[#CFC8BA]" x-text="incItem.name"></span>
                                            <span class="font-mono tabular-nums text-emerald-700 dark:text-[#9CB576] whitespace-nowrap"
                                                  x-text="'Masuk ' + formatRupiah(incItem.realized)"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </template>

                        <template x-for="pos in incomePosList" :key="'mob-inc-pos-' + pos.id">
                            <div class="divide-y divide-slate-100 dark:divide-[#322E28]">
                                <div class="bg-amber-50/70 dark:bg-[#2E2514]/40 px-4 py-2.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 dark:text-[#F3EFE6] truncate" x-text="pos.name"></div>
                                        <div class="text-[10px] text-emerald-700 dark:text-[#9CB576] font-mono tabular-nums"
                                             x-text="'Masuk: ' + formatRupiah(posSubtotalRealized(pos))"></div>
                                    </div>
                                    <button type="button"
                                            @click="openMusyawarahModal(pos, null)"
                                            :class="paguCellClass({ amount: posSubtotalPagu(pos), _agreed: pos._agreed })"
                                            class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                            x-text="paguCellText({ amount: posSubtotalPagu(pos), _agreed: pos._agreed })"></button>
                                </div>

                                <template x-for="sub in (pos.items || [])" :key="'mob-inc-sub-' + sub.id">
                                    <div class="bg-white dark:bg-[#1D1B18] pl-7 pr-4 py-2 flex items-center justify-between gap-3 text-[11px]">
                                        <span class="text-slate-700 dark:text-[#CFC8BA]" x-text="sub.name"></span>
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, sub)"
                                                :class="paguCellClass(sub)"
                                                class="font-mono tabular-nums whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                                x-text="paguCellText(sub)"></button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- II. Belanja & Pagu Anggaran (Mobile) -->
                <div>
                    <button type="button"
                            @click="toggleAccordion('sec-expense')"
                            class="w-full bg-sky-100/75 dark:bg-sky-950/35 px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="inline-flex items-center gap-2 text-left">
                            <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-expense') ? '▸' : '▾'"></span>
                            <span>Belanja &amp; Pagu Anggaran</span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap"
                              x-text="formatRupiah(expenseSummary.pagu)"></span>
                    </button>

                    <div x-show="!isCollapsed('sec-expense')" class="divide-y divide-slate-200 dark:divide-[#38332C]">
                        <template x-for="pos in expensePosList" :key="'mob-pos-' + pos.id">
                            <div class="divide-y divide-slate-100 dark:divide-[#322E28]">
                                <button type="button"
                                        @click="toggleAccordion('pos-' + pos.id)"
                                        class="w-full bg-amber-50/90 dark:bg-[#2E2514]/55 px-4 py-2.5 flex items-center justify-between gap-2 cursor-pointer text-left">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('pos-' + pos.id) ? '▸' : '▾'"></span>
                                        <span class="font-extrabold text-xs tracking-wide text-slate-900 dark:text-[#F3EFE6]"
                                              x-text="pos.name"></span>
                                        <span x-show="pos.is_non_target" class="px-1.5 py-0.5 rounded bg-slate-100 text-[9px] font-semibold">Non-Target</span>
                                        <span x-show="pos.is_locked" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-semibold">Terkunci</span>
                                    </div>
                                    <span class="font-mono tabular-nums text-[11px] font-bold text-slate-700 dark:text-[#EAE4D7] whitespace-nowrap"
                                          x-text="formatRupiah(posSubtotalPagu(pos))"></span>
                                </button>

                                <div x-show="!isCollapsed('pos-' + pos.id)" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                                    <template x-for="sub in (pos.items || [])" :key="'mob-sub-' + sub.id">
                                        <div class="bg-white dark:bg-[#1D1B18] px-4 py-2.5 flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></div>
                                                <div class="text-[10px] text-slate-500 dark:text-[#B5ADA0] font-mono tabular-nums"
                                                     x-text="'Realisasi: ' + formatRupiah(sub.realized_amount || 0)"></div>
                                            </div>
                                            <button type="button"
                                                    @click="openMusyawarahModal(pos, sub)"
                                                    :class="paguCellClass(sub)"
                                                    class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                                    x-text="paguCellText(sub)"></button>
                                        </div>
                                    </template>

                                    <template x-if="!pos.items || pos.items.length === 0">
                                        <div class="bg-white dark:bg-[#1D1B18] px-4 py-2.5 flex items-center justify-between gap-3">
                                            <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="pos.name"></span>
                                            <button type="button"
                                                    @click="openMusyawarahModal(pos, null)"
                                                    :class="paguCellClass({ amount: pos.pagu_amount, _agreed: pos._agreed })"
                                                    class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                                    x-text="paguCellText({ amount: pos.pagu_amount, _agreed: pos._agreed })"></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 2: Manajemen Rincian Pos Items Terdaftar -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Daftar Rincian Pos Items Terdaftar</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7]"
                              x-text="registeredPosItems.length + ' Item Terdaftar'"></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select x-model="itemFilterPosId"
                            class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold">
                        <option value="">Semua Kategori</option>
                        <template x-for="pos in posList" :key="pos.id">
                            <option :value="String(pos.id)" x-text="pos.name"></option>
                        </template>
                    </select>

                    <button x-show="permissions.can_manage_budget && plan?.status !== 'established' && posList.length > 0"
                            type="button"
                            @click="openItemModal()"
                            class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        + Tambah Pos Item
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2.5 px-4">Kategori</th>
                            <th class="py-2.5 px-3">Nama Pos Item</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Nominal Pagu (Rp)</th>
                            <th class="py-2.5 px-4 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>

                    <tbody x-show="filteredRegisteredPosItems.length === 0">
                        <tr>
                            <td colspan="4" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-[#B5ADA0]">
                                Belum Ada Rincian Pos Item Terdaftar.
                            </td>
                        </tr>
                    </tbody>

                    <tbody x-show="filteredRegisteredPosItems.length > 0" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="row in filteredRegisteredPosItems" :key="row.id">
                            <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50 transition">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-[#26231F] border border-slate-200 dark:border-[#38332C] text-[11px] font-bold text-slate-700 dark:text-[#EAE4D7]"
                                          x-text="row.position_name"></span>
                                </td>
                                <td class="py-3 px-3 min-w-[220px]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="row.name"></span>
                                        <span x-show="row.is_non_target"
                                              class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                            Non-Target
                                        </span>
                                        <span x-show="row.is_locked"
                                              class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">
                                            Terkunci
                                        </span>
                                        <span x-show="hasLedgerLink(row)"
                                              class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35 text-[10px] font-semibold">
                                            Terkait Buku Besar
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap font-mono tabular-nums font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                                    x-text="row.amount !== '' && row.amount !== null ? formatRupiah(row.amount) : 'Belum ada'"></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openEditItemModal(row)"
                                                class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] text-[11px] font-bold text-slate-700 dark:text-[#EAE4D7] transition cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button"
                                                @click="deletePositionItem(row)"
                                                :disabled="busy || hasLedgerLink(row) || Boolean(row.is_locked)"
                                                :title="row.is_locked ? 'Terkunci (is_locked)' : (hasLedgerLink(row) ? 'Terkunci karena sudah tercatat di Buku Besar' : 'Hapus rincian item')"
                                                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#38332C] hover:bg-rose-50 dark:hover:bg-rose-950/30 disabled:opacity-45 disabled:cursor-not-allowed text-[11px] font-semibold text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Modal Musyawarah Dinamis (Estimasi Pendapatan vs Pagu Belanja) -->
        <div x-show="showMusyawarahModal"
             x-cloak
             role="dialog"
             aria-modal="true"
             @click.self="closeMusyawarahModal()"
             @keydown.escape.window="closeMusyawarahModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg my-auto bg-white dark:bg-[#1D1B18] rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-[#38332C] shadow-2xl space-y-5">
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                            x-text="musyawarahForm.type === 'income' ? 'Musyawarah Estimasi Pendapatan' : 'Musyawarah Pagu Belanja'"></h3>
                        <span :class="musyawarahForm.type === 'income'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-indigo-50 text-indigo-700 border-indigo-200'"
                              class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                              x-text="musyawarahForm.type === 'income' ? 'Target Penerimaan' : 'Plafon Belanja'"></span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-800 dark:text-[#EAE4D7]">
                        <span class="font-bold">Item:</span> <span class="italic" x-text="musyawarahForm.itemLabel"></span>
                    </p>
                    <p x-show="musyawarahForm.isNonTarget"
                       class="text-[11px] text-amber-700 dark:text-[#F3D28A] italic">
                        Pos Non-Target (insidental): estimasi 0 diperbolehkan; saat mutasi masuk di Buku Besar wajib ada nomor berita acara/referensi.
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#23201C] p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-[#9E9587]"
                              x-text="musyawarahForm.type === 'income' ? 'ESTIMASI PENDAPATAN' : 'PENETAPAN PAGU'"></span>
                        <div class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                            <span>Usulan:</span>
                            <button type="button"
                                    @click="if (musyawarahForm.suggestedAmount > 0) musyawarahForm.nominal = musyawarahForm.suggestedAmount"
                                    class="font-bold text-slate-700 dark:text-[#EAE4D7] hover:text-indigo-600 cursor-pointer"
                                    x-text="musyawarahForm.suggestedAmount > 0 ? formatRupiah(musyawarahForm.suggestedAmount) : '-'"></button>
                        </div>
                    </div>

                    <div class="flex items-baseline justify-end gap-2 py-1">
                        <span class="text-sm font-mono font-bold text-slate-400">Rp</span>
                        <input type="number"
                               x-model="musyawarahForm.nominal"
                               min="0"
                               step="5000"
                               class="w-full text-right bg-transparent border-0 focus:ring-0 p-0 font-mono text-2xl sm:text-3xl font-bold text-slate-900 dark:text-[#F3EFE6]"
                               @keydown.enter.prevent="applyMusyawarahModal()">
                    </div>

                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button"
                                @click="closeMusyawarahModal()"
                                class="px-5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-xs font-extrabold cursor-pointer">
                            Batal
                        </button>
                        <button type="button"
                                @click="applyMusyawarahModal()"
                                :disabled="busy"
                                class="px-5 py-2 rounded-xl bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-extrabold cursor-pointer">
                            Tetapkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Kategori Baru -->
        <div x-show="showAddPosModal"
             x-cloak
             @click.self="closeAddPosModal()"
             @keydown.escape.window="closeAddPosModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tambah Kategori Anggaran</h3>
                    <button type="button" @click="closeAddPosModal()" class="w-8 h-8 rounded-lg text-slate-500 font-bold cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="addManualPosition()" class="p-5 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Jenis Kelompok *</label>
                            <select x-model="newPos.type"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="expense">Belanja Umum (Pengeluaran)</option>
                                <option value="income">Pendapatan Lingkungan (Pemasukan)</option>
                            </select>
                        </div>
                        <div class="flex items-end pb-1">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                                <input type="checkbox" x-model="newPos.is_non_target" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <span>Pos Non-Target (Insidental)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Kategori *</label>
                        <input type="text"
                               x-model="newPos.name"
                               required
                               placeholder="Contoh: Operasional Lingkungan"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1"
                                   x-text="newPos.type === 'income' ? 'Estimasi Awal (Opsional)' : 'Pagu Awal (Opsional)'"></label>
                            <input type="number"
                                   x-model="newPos.pagu_amount"
                                   min="0"
                                   step="10000"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Asal Usul / Sumber</label>
                            <select x-model="newPos.origin"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="board_proposal">Usulan Pengurus / Pengelola</option>
                                <option value="resident_input">Masukan Anggota / Warga</option>
                                <option value="manual">Input Manual</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Dasar Rujukan / Aturan</label>
                        <input type="text"
                               x-model="newPos.purpose"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button" @click="closeAddPosModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">Simpan Kategori</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Pos Item -->
        <div x-show="showItemModal"
             x-cloak
             @click.self="closeItemModal()"
             @keydown.escape.window="closeItemModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-md bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                        x-text="itemForm.id ? 'Edit Rincian Pos Item' : 'Tambah Rincian Pos Item'"></h3>
                    <button type="button" @click="closeItemModal()" class="w-8 h-8 rounded-lg text-slate-500 font-bold cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="savePositionItemForm()" class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Kategori *</label>
                        <select x-model="itemForm.budget_position_id"
                                :disabled="Boolean(itemForm.id)"
                                required
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs disabled:opacity-70">
                            <option value="">-- Pilih Kategori --</option>
                            <template x-for="pos in posList" :key="pos.id">
                                <option :value="String(pos.id)" x-text="pos.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Pos Item *</label>
                        <input type="text"
                               x-model="itemForm.name"
                               required
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button" @click="closeItemModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer"
                                x-text="itemForm.id ? 'Simpan Perubahan' : 'Tambahkan Item'"></button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtBudgetPlanningPage() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = urlParams.get('month') || new Date().toISOString().slice(0, 7);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        busy: false,
        toastMessage: '',
        toastType: 'success',
        blockedLedgerUrl: '',
        treasuryMonth: initialMonth,
        showAddPosModal: false,
        showItemModal: false,
        showMusyawarahModal: false,
        itemFilterPosId: '',
        quickAddPosId: null,
        quickAddName: '',
        collapsedGroups: {},

        plan: null,
        posList: [],
        incomePosList: [],
        expensePosList: [],
        budgetItemsFlat: [],
        ledgerEntries: [],
        summary: { total_pagu: 0, total_realized: 0, remaining_pagu: 0 },
        permissions: { can_manage_budget: false, can_establish_budget: false },

        mockupIncomeGroups: [
            {
                code: 'pad',
                name: 'PAD (Pendapatan Asli Lingkungan)',
                items: [
                    { code: 'iuran_wajib', name: 'Iuran Wajib (Keamanan & Kebersihan)', pagu: 4400000, realized: 3900000, is_non_target: false },
                    { code: 'iuran_kas', name: 'Iuran Kas RT & Sosial', pagu: 880000, realized: 760000, is_non_target: false }
                ]
            },
            {
                code: 'lain',
                name: 'Pendapatan Lain-lain',
                items: [
                    { code: 'donasi', name: 'Donasi Sukarela Warga', pagu: 0, realized: 350000, is_non_target: true },
                    { code: 'hibah_takmir', name: 'Hibah / Bantuan Takmir', pagu: 0, realized: 0, is_non_target: true }
                ]
            }
        ],

        musyawarahForm: {
            posId: null,
            subId: null,
            type: 'expense',
            isNonTarget: false,
            itemLabel: '',
            suggestedAmount: 0,
            nominal: 0,
            isEstablished: false,
            note: ''
        },

        newPos: {
            type: 'expense',
            name: '',
            pagu_amount: '',
            origin: 'board_proposal',
            purpose: '',
            is_non_target: false
        },

        itemForm: {
            id: null,
            budget_position_id: '',
            name: '',
            note: '',
            amount: '',
            suggested_amount: ''
        },

        get planningPageUrl() {
            return '/pengurus/keuangan?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get ledgerPageUrl() {
            return '/pengurus/keuangan/buku-besar?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get accordionKeys() {
            return ['sec-income', 'sec-expense', ...this.expensePosList.map(p => 'pos-' + p.id)];
        },

        get allCollapsed() {
            const keys = this.accordionKeys;
            return keys.length > 0 && keys.every(k => Boolean(this.collapsedGroups[k]));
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

        get mockupIncomeFlat() {
            return this.mockupIncomeGroups.flatMap(g => g.items);
        },

        get mockupIncomeSummary() {
            const pagu = this.mockupIncomeFlat.reduce((s, x) => s + Number(x.pagu || 0), 0);
            const realized = this.mockupIncomeFlat.reduce((s, x) => s + Number(x.realized || 0), 0);
            return { pagu, realized };
        },

        get realIncomeSummary() {
            const pagu = this.incomePosList
                .filter(p => !p.is_non_target)
                .reduce((s, p) => s + this.posSubtotalPagu(p), 0);
            const realized = this.incomePosList
                .reduce((s, p) => s + this.posSubtotalRealized(p), 0);
            return { pagu, realized };
        },

        get expenseSummary() {
            const pagu = this.expensePosList
                .reduce((s, p) => s + this.posSubtotalPagu(p), 0);
            const realized = this.expensePosList
                .reduce((s, p) => s + this.posSubtotalRealized(p), 0);
            return {
                pagu,
                realized,
                remaining: pagu - realized
            };
        },

        get realizedItemsCount() {
            return this.budgetItemsFlat.filter(i => i.type !== 'income' && Number(i.realized_amount || 0) > 0).length;
        },

        get unfilledPosCount() {
            return this.expensePosList.filter(item => {
                if (item.is_non_target) return false;
                if (item.items && item.items.length > 0) {
                    return item.items.some(sub => !sub.is_non_target && !this.hasNumericPagu(sub.amount));
                }
                return !this.hasNumericPagu(item.pagu_amount);
            }).length;
        },

        get registeredPosItems() {
            const list = [];
            (this.posList || []).forEach(pos => {
                (pos.items || []).forEach(sub => {
                    list.push({
                        ...sub,
                        budget_position_id: pos.id,
                        position_type: pos.type || 'expense',
                        position_name: pos.name
                    });
                });
            });
            return list;
        },

        get filteredRegisteredPosItems() {
            if (!this.itemFilterPosId) return this.registeredPosItems;
            return this.registeredPosItems.filter(
                row => String(row.budget_position_id) === String(this.itemFilterPosId)
            );
        },

        hasLedgerLink(row) {
            if (row?.position_type === 'income' || row?.type === 'income') {
                return Number(row?.ledger_entries_count || 0) > 0 || Number(row?.income_realized_amount || 0) > 0;
            }
            return Number(row?.ledger_entries_count || 0) > 0 || Number(row?.realized_amount || 0) > 0;
        },

        headers() {
            const h = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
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

        overallAbsorptionText() {
            const p = Number(this.expenseSummary.pagu || 0);
            const r = Number(this.expenseSummary.realized || 0);
            if (p <= 0) return '0,00% serapan';
            return ((r / p) * 100).toFixed(2).replace('.', ',') + '% serapan';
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

        originLabel(origin) {
            const map = {
                reference_previous: 'Referensi Periode Lalu',
                resident_input: 'Masukan Anggota / Warga',
                board_proposal: 'Usulan Pengurus / Pengelola',
                manual: 'Input Manual'
            };
            return map[origin] || origin;
        },

        parseOptionalInt(val) {
            return (val === '' || val === null) ? null : Number(val);
        },

        async apiRequest(url, options = {}) {
            const res = await fetch(url, {
                ...options,
                headers: { ...this.headers(), ...(options.headers || {}) }
            });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return { ok: false, unauthorized: true, json: {} };
            }
            const json = await res.json().catch(() => ({}));
            return { ok: res.ok, unauthorized: false, json };
        },

        async runBusyAction(fn) {
            if (this.busy) return;
            this.busy = true;
            this.blockedLedgerUrl = '';
            try {
                await fn();
            } finally {
                this.busy = false;
            }
        },

        hasNumericPagu(amount) {
            return amount !== '' && amount !== null && Number.isFinite(Number(amount)) && Number(amount) > 0;
        },

        paguCellText(row) {
            if (!this.hasNumericPagu(row.amount)) return 'Belum ada';
            if (!row._agreed && this.plan?.status !== 'established') return 'Proses';
            return this.formatRupiah(row.amount);
        },

        paguCellClass(row) {
            if (!this.hasNumericPagu(row.amount)) return 'text-rose-500/90 dark:text-rose-400/90 font-medium';
            if (!row._agreed && this.plan?.status !== 'established') return 'text-amber-600 dark:text-amber-400 font-semibold';
            return 'text-slate-800 dark:text-[#EAE4D7] font-semibold';
        },

        realizedCellText(row) {
            const rel = Number(row.realized_amount || 0);
            if (!this.hasNumericPagu(row.amount)) return 'Menunggu';
            if (rel <= 0) return 'Proses';
            return this.formatRupiah(rel);
        },

        realizedCellClass(row) {
            const rel = Number(row.realized_amount || 0);
            if (!this.hasNumericPagu(row.amount)) return 'text-slate-400 dark:text-[#8E8577] font-medium';
            if (rel <= 0) return 'text-amber-600 dark:text-amber-400 font-medium';
            return 'text-slate-700 dark:text-[#CFC8BA] font-medium';
        },

        remainingCellText(row) {
            const rel = Number(row.realized_amount || 0);
            if (!this.hasNumericPagu(row.amount) || rel <= 0) return 'Menunggu';
            const rem = row.remaining_pagu ?? (Number(row.amount) - rel);
            return this.formatRupiah(rem);
        },

        remainingCellClass(row) {
            const rel = Number(row.realized_amount || 0);
            if (!this.hasNumericPagu(row.amount) || rel <= 0) return 'text-slate-400 dark:text-[#8E8577] font-medium';
            const rem = row.remaining_pagu ?? (Number(row.amount) - rel);
            return rem < 0
                ? 'text-rose-600 dark:text-rose-400 font-bold'
                : 'text-emerald-700 dark:text-[#9CB576] font-bold';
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
                const { ok, unauthorized, json } = await this.apiRequest('/api/v1/budget/overview?' + params.toString());
                if (unauthorized) return;
                if (!ok) {
                    this.notify(json.message || 'Gagal memuat data anggaran.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.posList = (data.positions || []).map(pos => ({
                    ...pos,
                    type: pos.type || 'expense',
                    is_locked: Boolean(pos.is_locked),
                    is_non_target: Boolean(pos.is_non_target),
                    pagu_amount: pos.pagu_amount ?? '',
                    _agreed: Boolean(pos.is_agreed),
                    items: (pos.items || []).map(sub => ({
                        ...sub,
                        is_locked: Boolean(sub.is_locked),
                        is_non_target: Boolean(sub.is_non_target),
                        amount: sub.amount ?? '',
                        _agreed: Boolean(sub.is_agreed)
                    }))
                }));
                this.incomePosList = this.posList.filter(p => p.type === 'income');
                this.expensePosList = this.posList.filter(p => p.type !== 'income');
                this.budgetItemsFlat = data.budget_items_flat || [];
                this.ledgerEntries = data.ledger_entries || [];
                this.summary = data.summary || { total_pagu: 0, total_realized: 0, remaining_pagu: 0 };
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat anggaran.', 'error');
            } finally {
                this.loading = false;
            }
        },

        startQuickAddItem(pos) {
            this.quickAddPosId = pos.id;
            this.quickAddName = '';
        },

        cancelQuickAddItem() {
            this.quickAddPosId = null;
            this.quickAddName = '';
        },

        async submitQuickAddItem(pos) {
            const name = (this.quickAddName || '').trim();
            if (!name) return;
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/positions/${pos.id}/items`, {
                    method: 'POST',
                    body: JSON.stringify({ name, amount: null, is_agreed: false })
                });
                if (ok) {
                    this.cancelQuickAddItem();
                    await this.loadOverview();
                    this.notify(json.message || `Item "${name}" ditambahkan.`);
                } else {
                    this.notify(json.message || 'Gagal menambahkan pos item.', 'error');
                }
            });
        },

        openMusyawarahModal(pos, sub) {
            const target = sub || pos;
            const suggested = Number(target.suggested_amount || 0);
            const currentAmount = (target.amount !== '' && target.amount !== null)
                ? Number(target.amount)
                : (pos.pagu_amount !== '' && pos.pagu_amount !== null && !sub ? Number(pos.pagu_amount) : suggested);

            this.musyawarahForm = {
                posId: pos.id,
                subId: sub ? sub.id : null,
                type: pos.type || 'expense',
                isNonTarget: Boolean(sub?.is_non_target || pos.is_non_target),
                itemLabel: sub ? sub.name : pos.name,
                suggestedAmount: suggested,
                nominal: currentAmount,
                isEstablished: Boolean(target._agreed) || this.plan?.status === 'established',
                note: sub ? (sub.note || '') : (pos.purpose || '')
            };
            this.showMusyawarahModal = true;
        },

        closeMusyawarahModal() { this.showMusyawarahModal = false; },

        async applyMusyawarahModal() {
            const parsedNominal = Math.max(0, Number(this.musyawarahForm.nominal || 0));
            const trimmedNote = (this.musyawarahForm.note || '').trim() || null;

            await this.runBusyAction(async () => {
                const url = this.musyawarahForm.subId !== null
                    ? `/api/v1/budget/position-items/${this.musyawarahForm.subId}`
                    : `/api/v1/budget/positions/${this.musyawarahForm.posId}`;
                const payload = this.musyawarahForm.subId !== null
                    ? { name: this.musyawarahForm.itemLabel, amount: parsedNominal, note: trimmedNote, is_agreed: true }
                    : { pagu_amount: parsedNominal, purpose: trimmedNote, is_agreed: true };

                const { ok, json } = await this.apiRequest(url, {
                    method: 'PATCH',
                    body: JSON.stringify(payload)
                });
                if (!ok) {
                    this.notify(json.message || 'Gagal menetapkan nominal.', 'error');
                    return;
                }
                this.closeMusyawarahModal();
                await this.loadOverview();
                this.notify(
                    this.musyawarahForm.type === 'income'
                        ? `Estimasi pendapatan "${this.musyawarahForm.itemLabel}" ditetapkan sebesar ${this.formatRupiah(parsedNominal)}.`
                        : `Pagu belanja "${this.musyawarahForm.itemLabel}" ditetapkan sebesar ${this.formatRupiah(parsedNominal)}.`
                );
            });
        },

        openAddPosModal() { this.showAddPosModal = true; },
        closeAddPosModal() { this.showAddPosModal = false; },

        async addManualPosition() {
            if (!this.plan?.id) return;
            const name = (this.newPos.name || '').trim();
            if (!name) return;

            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest('/api/v1/budget/positions', {
                    method: 'POST',
                    body: JSON.stringify({
                        budget_plan_id: this.plan.id,
                        type: this.newPos.type,
                        is_non_target: Boolean(this.newPos.is_non_target),
                        name,
                        purpose: (this.newPos.purpose || '').trim() || null,
                        origin: this.newPos.origin,
                        pagu_amount: this.parseOptionalInt(this.newPos.pagu_amount),
                        suggested_amount: null,
                        sub_items: []
                    })
                });
                if (ok) {
                    this.newPos = { type: 'expense', name: '', pagu_amount: '', origin: 'board_proposal', purpose: '', is_non_target: false };
                    this.showAddPosModal = false;
                    await this.loadOverview();
                    this.notify(`Kategori "${name}" ditambahkan.`);
                } else {
                    this.notify(json.message || 'Gagal menambah kategori.', 'error');
                }
            });
        },

        openItemModal() {
            const defaultPosId = this.itemFilterPosId || (this.posList[0]?.id ? String(this.posList[0].id) : '');
            this.itemForm = { id: null, budget_position_id: defaultPosId, name: '', note: '', amount: '', suggested_amount: '' };
            this.showItemModal = true;
        },

        openEditItemModal(row) {
            this.itemForm = {
                id: row.id,
                budget_position_id: String(row.budget_position_id),
                name: row.name || '',
                note: row.note || '',
                amount: row.amount ?? '',
                suggested_amount: row.suggested_amount ?? ''
            };
            this.showItemModal = true;
        },

        closeItemModal() { this.showItemModal = false; },

        async savePositionItemForm() {
            const name = (this.itemForm.name || '').trim();
            if (!name || !this.itemForm.budget_position_id) return;

            await this.runBusyAction(async () => {
                const isEdit = Boolean(this.itemForm.id);
                const url = isEdit
                    ? `/api/v1/budget/position-items/${this.itemForm.id}`
                    : `/api/v1/budget/positions/${this.itemForm.budget_position_id}/items`;

                const payload = isEdit
                    ? {
                        name,
                        note: (this.itemForm.note || '').trim() || null,
                        amount: this.parseOptionalInt(this.itemForm.amount),
                        suggested_amount: this.parseOptionalInt(this.itemForm.suggested_amount)
                    }
                    : { name };

                const { ok, json } = await this.apiRequest(url, {
                    method: isEdit ? 'PATCH' : 'POST',
                    body: JSON.stringify(payload)
                });
                if (ok) {
                    this.showItemModal = false;
                    await this.loadOverview();
                    this.notify(json.message || (isEdit ? 'Pos item diperbarui.' : 'Pos item ditambahkan.'));
                } else {
                    this.notify(json.message || 'Gagal menyimpan rincian pos item.', 'error');
                }
            });
        },

        async deletePositionItem(row) {
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/position-items/${row.id}`, {
                    method: 'DELETE'
                });
                if (ok) {
                    await this.loadOverview();
                    this.notify(json.message || `Rincian "${row.name}" dihapus.`);
                } else {
                    const matched = this.budgetItemsFlat.find(i => Number(i.budget_position_item_id) === Number(row.id));
                    if (matched) {
                        this.blockedLedgerUrl = this.ledgerPageUrl + '&item=' + encodeURIComponent(matched.key);
                    }
                    this.notify(json.message || `Rincian "${row.name}" tidak dapat dihapus.`, 'error');
                }
            });
        },

        async establishPlan() {
            if (!this.plan?.id) return;
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/plans/${this.plan.id}/establish`, {
                    method: 'POST',
                    body: JSON.stringify({})
                });
                if (ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Pagu ditetapkan via musyawarah.');
                } else {
                    this.notify(json.message || 'Gagal menetapkan pagu.', 'error');
                }
            });
        },

        async reopenPlan() {
            if (!this.plan?.id) return;
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/plans/${this.plan.id}/reopen`, {
                    method: 'POST',
                    body: JSON.stringify({})
                });
                if (ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Rencana dikembalikan ke draf.');
                } else {
                    this.notify(json.message || 'Gagal membuka draf revisi.', 'error');
                }
            });
        }
    };
}
</script>
@endpush