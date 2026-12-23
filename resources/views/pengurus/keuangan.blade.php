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
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border border-sky-200/80 dark:border-sky-800/40">
                            Format Postur (Mockup)
                        </span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Perancangan Kategori &amp; Pagu Anggaran
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Klik isian / nominal pagu pada baris anggaran untuk membuka modal <strong>Musyawarah Nominal PAGU</strong>.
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

        <!-- Ringkasan Posisi Keuangan -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Ringkasan Pagu &amp; Buku Besar</div>
                    <h2 class="text-base sm:text-lg font-extrabold">Pagu Disiapkan, Realisasi &amp; Sisa Anggaran</h2>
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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold"
                         x-text="plan?.status === 'established' ? 'Pagu Disiapkan (Sah)' : 'Total Rancangan Pagu'"></div>
                    <div class="text-lg sm:text-xl font-extrabold text-white mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(summary.total_pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5" x-text="posList.length + ' kategori anggaran'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Realisasi Pembayaran</div>
                    <div class="text-lg sm:text-xl font-extrabold text-rose-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(summary.total_realized)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="realizedItemsCount + ' item sudah terealisasi • ' + overallAbsorptionText()"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Sisa Pagu Tersedia</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(summary.remaining_pagu)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5">Ruang pagu tersisa periode ini</div>
                </div>
            </div>
        </section>

        <!-- Section 1: Postur Anggaran Terintegrasi (Format Kemenkeu / DJPK) -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <!-- Kop Postur Ala Kemenkeu -->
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
                            Keterangan: Rancangan pagu &amp; realisasi terintegrasi Buku Besar — klik nominal Pagu untuk musyawarah. (Mockup format DJPK)
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                @click="notify('Mockup: Ekspor CSV/XLSX Postur Anggaran akan dihubungkan ke endpoint laporan.', 'success')"
                                title="Mockup ekspor"
                                class="px-3 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-700 dark:text-[#EAE4D7] text-[11px] font-bold transition cursor-pointer">
                            Export Sheet (Mockup)
                        </button>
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
                    </div>
                </div>
            </div>

            <!-- Tampilan Desktop Format Postur (Akun | Anggaran/Pagu | Realisasi | % | Sisa Pagu) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] text-[11px] font-bold text-slate-600 dark:text-[#B5ADA0] bg-slate-50/70 dark:bg-[#26231F]/60">
                            <th class="py-3 pl-5 pr-3 min-w-[260px]">Akun</th>
                            <th class="py-3 px-3.5 text-right whitespace-nowrap w-32">Anggaran/Pagu</th>
                            <th class="py-3 px-3.5 text-right whitespace-nowrap w-32">Realisasi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap w-20">%</th>
                            <th class="py-3 pl-3.5 pr-5 text-right whitespace-nowrap w-32 border-l border-slate-200/70 dark:border-[#38332C]/70">Sisa Pagu</th>
                        </tr>
                    </thead>

                    <!-- I. PENDAPATAN LINGKUNGAN (MOCKUP) -->
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3">
                                <div class="flex items-center gap-2">
                                    <span>Pendapatan Lingkungan</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-sky-200/80 dark:bg-sky-900/60 text-sky-900 dark:text-sky-200">Mockup</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupIncomeSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576]" x-text="formatRupiah(mockupIncomeSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(mockupIncomeSummary.realized, mockupIncomeSummary.pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-slate-200/70 dark:border-[#38332C]/70">—</td>
                        </tr>

                        <template x-for="incGroup in mockupIncomeGroups" :key="'inc-grp-' + incGroup.code">
                            <template x-if="true">
                                <tr class="bg-amber-50/75 dark:bg-[#2E2514]/45 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                    <td class="py-2 pl-9 pr-3" x-text="incGroup.name"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(incGroup.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(incGroup.items.reduce((s, x) => s + Number(x.realized || 0), 0))"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums"
                                        x-text="percentText(incGroup.items.reduce((s, x) => s + Number(x.realized || 0), 0), incGroup.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></td>
                                    <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]">—</td>
                                </tr>
                            </template>
                        </template>

                        <template x-for="inc in mockupIncomeFlat" :key="'inc-' + inc.code">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                <td class="py-2 pl-14 pr-3 text-slate-700 dark:text-[#EAE4D7]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span x-text="inc.name"></span>
                                        <span x-show="inc.is_non_target"
                                              class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] text-slate-500 dark:text-[#9E9587] text-[9px] font-semibold">
                                            Non-Target
                                        </span>
                                        <span x-show="inc.note"
                                              class="text-[10px] italic text-slate-400 dark:text-[#8E8577]"
                                              x-text="'• ' + inc.note"></span>
                                    </div>
                                </td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums text-slate-600 dark:text-[#B5ADA0]"
                                    x-text="inc.is_non_target ? '—' : formatRupiah(inc.pagu)"></td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums text-emerald-700 dark:text-[#9CB576] font-semibold"
                                    x-text="formatRupiah(inc.realized)"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-600 dark:text-[#B5ADA0]"
                                    x-text="inc.is_non_target ? '—' : percentText(inc.realized, inc.pagu)"></td>
                                <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums text-slate-400 border-l border-slate-100 dark:border-[#322E28]">—</td>
                            </tr>
                        </template>

                        <!-- II. BELANJA / PAGU ANGGARAN (DATA ASLI TERINTEGRASI) -->
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6] border-t-2 border-slate-200 dark:border-[#38332C]">
                            <td class="py-2.5 pl-5 pr-3">Belanja &amp; Pagu Anggaran (Data Asli)</td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(summary.total_pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-rose-700 dark:text-rose-300" x-text="formatRupiah(summary.total_realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(summary.total_realized, summary.total_pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums text-emerald-800 dark:text-[#C5DC9E] border-l border-slate-200/70 dark:border-[#38332C]/70"
                                x-text="formatRupiah(summary.remaining_pagu)"></td>
                        </tr>
                    </tbody>

                    <tbody x-show="posList.length === 0">
                        <tr>
                            <td colspan="5" class="py-8 px-4 text-center space-y-1">
                                <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Kategori Anggaran</div>
                                <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                    Tekan <strong>+ Tambah Kategori Baru</strong> untuk membuat kategori dari nol sesuai konteks Anda.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <template x-for="pos in posList" :key="pos.id">
                        <tbody class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">

                            <!-- Sub-Kelompok Kategori (Nuansa Krem/Amber Ala Kemenkeu) -->
                            <tr class="bg-amber-50/90 dark:bg-[#2E2514]/55 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span x-text="pos.name"></span>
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

                            <!-- Baris Rincian Item -->
                            <template x-for="sub in (pos.items || [])" :key="sub.id">
                                <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></span>
                                            <span x-show="hasLedgerLink(sub)"
                                                  class="px-1.5 py-0.5 rounded bg-amber-100/80 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] text-[10px] font-semibold leading-none">
                                                Terkait Buku Besar
                                            </span>
                                            <span x-show="sub.note || pos.purpose"
                                                  class="text-[10px] italic text-slate-400 dark:text-[#8E8577] truncate max-w-[220px]"
                                                  x-text="'• ' + (sub.note || pos.purpose)"></span>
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

                            <!-- Kategori Tanpa Rincian Item -->
                            <template x-if="!pos.items || pos.items.length === 0">
                                <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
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

                            <!-- Baris Tambah Item Cepat -->
                            <tr x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                class="bg-white/60 dark:bg-[#1D1B18]/60">
                                <td colspan="5" class="py-1.5 pl-14 pr-4">
                                    <template x-if="quickAddPosId !== pos.id">
                                        <button type="button"
                                                @click="startQuickAddItem(pos)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] hover:border-emerald-600 dark:hover:border-[#9CB576] hover:bg-emerald-50/50 dark:hover:bg-[#242C1A]/50 text-[11px] font-medium text-slate-500 dark:text-[#B5ADA0] hover:text-emerald-800 dark:hover:text-[#C5DC9E] transition cursor-pointer">
                                            <span>+ klik untuk menambahkan item lainnya</span>
                                        </button>
                                    </template>

                                    <template x-if="quickAddPosId === pos.id">
                                        <div class="flex flex-wrap items-center gap-2 py-0.5">
                                            <span class="text-slate-400 dark:text-[#6E6558] font-mono text-[11px] select-none">&lfloor;</span>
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
                                                    class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold transition cursor-pointer">
                                                Simpan
                                            </button>
                                            <button type="button"
                                                    @click="cancelQuickAddItem()"
                                                    :disabled="busy"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] text-[11px] font-semibold text-slate-600 dark:text-[#B5ADA0] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                                Batal
                                            </button>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </template>

                    <!-- II-B. CONTOH POSTUR BELANJA RUTIN PERUMAHAN (MOCKUP) -->
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28] border-t-2 border-slate-200 dark:border-[#38332C]">
                        <tr class="bg-sky-50/90 dark:bg-sky-950/25 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3">
                                <div class="flex items-center gap-2">
                                    <span>Referensi Postur Belanja Umum Perumahan</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-sky-200/80 dark:bg-sky-900/60 text-sky-900 dark:text-sky-200">Mockup</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupExpenseSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-rose-700 dark:text-rose-300" x-text="formatRupiah(mockupExpenseSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums" x-text="percentText(mockupExpenseSummary.realized, mockupExpenseSummary.pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums text-emerald-800 dark:text-[#C5DC9E] border-l border-slate-200/70 dark:border-[#38332C]/70"
                                x-text="formatRupiah(mockupExpenseSummary.remaining)"></td>
                        </tr>

                        <template x-for="grp in mockupExpenseGroups" :key="'exp-grp-' + grp.code">
                            <template x-if="true">
                                <tr class="bg-amber-50/75 dark:bg-[#2E2514]/45 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                    <td class="py-2 pl-9 pr-3" x-text="grp.name"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(grp.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></td>
                                    <td class="py-2 px-3.5 text-right font-mono tabular-nums"
                                        x-text="formatRupiah(grp.items.reduce((s, x) => s + Number(x.realized || 0), 0))"></td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums"
                                        x-text="percentText(grp.items.reduce((s, x) => s + Number(x.realized || 0), 0), grp.items.reduce((s, x) => s + Number(x.pagu || 0), 0))"></td>
                                    <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-amber-200/50 dark:border-[#38332C]"
                                        x-text="formatRupiah(grp.items.reduce((s, x) => s + (Number(x.pagu || 0) - Number(x.realized || 0)), 0))"></td>
                                </tr>
                            </template>
                        </template>

                        <template x-for="exp in mockupExpenseFlat" :key="'exp-' + exp.code">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                <td class="py-2 pl-14 pr-3 text-slate-700 dark:text-[#EAE4D7]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span x-text="exp.name"></span>
                                        <span x-show="exp.note"
                                              class="text-[10px] italic text-slate-400 dark:text-[#8E8577]"
                                              x-text="'• ' + exp.note"></span>
                                    </div>
                                </td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums text-slate-600 dark:text-[#B5ADA0]"
                                    x-text="formatRupiah(exp.pagu)"></td>
                                <td class="py-2 px-3.5 text-right font-mono tabular-nums text-slate-700 dark:text-[#CFC8BA]"
                                    x-text="formatRupiah(exp.realized)"></td>
                                <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-600 dark:text-[#B5ADA0]"
                                    x-text="percentText(exp.realized, exp.pagu)"></td>
                                <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums font-semibold text-emerald-700 dark:text-[#9CB576] border-l border-slate-100 dark:border-[#322E28]"
                                    x-text="formatRupiah(Number(exp.pagu || 0) - Number(exp.realized || 0))"></td>
                            </tr>
                        </template>
                    </tbody>

                    <!-- III. PEMBIAYAAN / PENYESUAIAN KAS (MOCKUP) -->
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28] border-t-2 border-slate-200 dark:border-[#38332C]">
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3">
                                <div class="flex items-center gap-2">
                                    <span>Pembiayaan &amp; SILPA (Mockup)</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-sky-200/80 dark:bg-sky-900/60 text-sky-900 dark:text-sky-200">Mockup</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupFinancingSummary.pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupFinancingSummary.realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums">—</td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-slate-200/70 dark:border-[#38332C]/70">—</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 text-slate-600 dark:text-[#B5ADA0]">
                            <td class="py-2 pl-12 pr-3">Sisa Lebih Perhitungan Anggaran (SILPA)</td>
                            <td class="py-2 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupFinancingSummary.pagu)"></td>
                            <td class="py-2 px-3.5 text-right font-mono tabular-nums" x-text="formatRupiah(mockupFinancingSummary.realized)"></td>
                            <td class="py-2 px-3 text-right font-mono tabular-nums">—</td>
                            <td class="py-2 pl-3.5 pr-5 text-right font-mono tabular-nums border-l border-slate-100 dark:border-[#322E28]">—</td>
                        </tr>
                    </tbody>

                    <tfoot x-show="posList.length > 0">
                        <tr class="bg-slate-100/95 dark:bg-[#26231F] border-t-2 border-slate-300 dark:border-[#38332C] font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2.5 pl-5 pr-3 text-[11px] uppercase tracking-wider">
                                TOTAL BELANJA (<span x-text="posList.length"></span> KATEGORI &bull; <span x-text="unfilledPosCount"></span> BELUM DIISI)
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap" x-text="formatRupiah(summary.total_pagu)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-rose-600 dark:text-rose-400" x-text="formatRupiah(summary.total_realized)"></td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs whitespace-nowrap" x-text="percentText(summary.total_realized, summary.total_pagu)"></td>
                            <td class="py-2.5 pl-3.5 pr-5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-emerald-700 dark:text-[#9CB576] border-l border-slate-200/80 dark:border-[#38332C]"
                                x-text="formatRupiah(summary.remaining_pagu)"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tampilan Mobile Ringkas (Sinkron dengan Struktur Postur Desktop) -->
            <div class="md:hidden divide-y divide-slate-200 dark:divide-[#38332C] text-xs">
                <!-- 1. Pendapatan Lingkungan (Header + Expandable Sub-rows) -->
                <div class="bg-sky-100/75 dark:bg-sky-950/35">
                    <button type="button"
                            @click="toggleMobileItem('inc_group')"
                            class="w-full px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="flex items-center gap-1.5 text-left">
                            <span class="text-slate-500 dark:text-[#9E9587] font-mono text-[11px]"
                                  x-text="expandedMobileItems['inc_group'] ? 'v' : '>'"></span>
                            <span>Pendapatan Lingkungan</span>
                            <span class="text-[9px] uppercase opacity-75">(Mockup)</span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap text-emerald-700 dark:text-[#9CB576]"
                              x-text="formatRupiah(mockupIncomeSummary.realized)"></span>
                    </button>
                    <div x-show="expandedMobileItems['inc_group']"
                         x-cloak
                         class="bg-white/85 dark:bg-[#1D1B18]/85 divide-y divide-slate-100 dark:divide-[#322E28] border-t border-sky-200/70 dark:border-sky-900/50">
                        <template x-for="inc in mockupIncomeFlat" :key="'mob-inc-' + inc.code">
                            <div class="px-4 py-2 pl-7 flex items-center justify-between gap-2 text-[11px]">
                                <div class="min-w-0">
                                    <span class="text-slate-700 dark:text-[#EAE4D7]" x-text="inc.name"></span>
                                    <span x-show="inc.is_non_target" class="ml-1 text-[9px] text-slate-400">(Non-Target)</span>
                                </div>
                                <span class="font-mono tabular-nums font-semibold text-emerald-700 dark:text-[#9CB576] whitespace-nowrap"
                                      x-text="formatRupiah(inc.realized)"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 2. Header Kelompok Belanja & Pagu Anggaran -->
                <div class="bg-sky-100/75 dark:bg-sky-950/35 px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6]">
                    <span>Belanja &amp; Pagu Anggaran</span>
                    <span class="font-mono tabular-nums whitespace-nowrap"
                          x-text="formatRupiah(summary.total_pagu)"></span>
                </div>

                <div x-show="posList.length === 0" class="py-8 px-4 text-center space-y-1">
                    <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Kategori Anggaran</div>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Tekan <strong>+ Tambah Kategori Baru</strong> untuk membuat kategori dari nol sesuai konteks Anda.
                    </p>
                </div>

                <template x-for="pos in posList" :key="'mob-pos-' + pos.id">
                    <div class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <div class="bg-amber-50/90 dark:bg-[#2E2514]/55 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-extrabold text-xs tracking-wide text-slate-900 dark:text-[#F3EFE6]"
                                  x-text="pos.name"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/80 dark:bg-[#1D1B18] text-slate-600 dark:text-[#B5ADA0]"
                                  x-text="originLabel(pos.origin)"></span>
                        </div>

                        <div class="bg-slate-100/70 dark:bg-[#26231F]/50 px-4 py-2 flex items-center justify-between gap-2 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <span>ITEM</span>
                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                <span class="sr-only">Pilih metrik kolom</span>
                                <select x-model="mobileMetric"
                                        class="rounded-lg border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#EAE4D7] text-[10px] font-extrabold py-0.5 pl-2 pr-6 focus:border-emerald-600 focus:ring-emerald-600">
                                    <option value="pagu">PAGU</option>
                                    <option value="realized">REALISASI</option>
                                    <option value="remaining">SISA PAGU</option>
                                </select>
                            </label>
                        </div>

                        <template x-for="sub in (pos.items || [])" :key="'mob-sub-' + sub.id">
                            <div class="bg-white dark:bg-[#1D1B18]">
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                    <button type="button"
                                            @click="toggleMobileItem('sub_' + sub.id)"
                                            class="flex items-center gap-1.5 text-left min-w-0 flex-1 cursor-pointer">
                                        <span class="text-slate-400 dark:text-[#8E8577] font-mono text-[11px] shrink-0"
                                              x-text="expandedMobileItems['sub_' + sub.id] ? 'v' : '>'"></span>
                                        <span class="font-medium text-slate-800 dark:text-[#EAE4D7] leading-snug"
                                              x-text="sub.name"></span>
                                    </button>

                                    <button type="button"
                                            @click="openMusyawarahModal(pos, sub)"
                                            :class="mobileSubRowClass(sub)"
                                            class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                            x-text="mobileSubRowValue(sub)"></button>
                                </div>

                                <div x-show="expandedMobileItems['sub_' + sub.id]"
                                     x-cloak
                                     class="px-4 pb-3 pt-1.5 ml-4 border-l-2 border-slate-200 dark:border-[#38332C] bg-slate-50/60 dark:bg-[#23201C]/60 space-y-2 text-[11px]">
                                    <div class="grid grid-cols-3 gap-2 font-mono tabular-nums">
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Pagu</div>
                                            <div :class="paguCellClass(sub)" x-text="paguCellText(sub)"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Realisasi</div>
                                            <div :class="realizedCellClass(sub)" x-text="realizedCellText(sub)"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Serapan</div>
                                            <div class="font-semibold text-slate-700 dark:text-[#EAE4D7]" x-text="percentText(sub.realized_amount, sub.amount)"></div>
                                        </div>
                                    </div>

                                    <div class="text-slate-500 dark:text-[#9E9587] italic">
                                        <span class="not-italic font-semibold text-slate-600 dark:text-[#CFC8BA]">Rujukan / Catatan: </span>
                                        <span x-text="sub.note || pos.purpose || '—'"></span>
                                    </div>

                                    <div x-show="hasLedgerLink(sub)">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100/80 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] text-[10px] font-semibold">
                                            Terkait Buku Besar
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="!pos.items || pos.items.length === 0">
                            <div class="bg-white dark:bg-[#1D1B18]">
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                    <button type="button"
                                            @click="toggleMobileItem('pos_' + pos.id)"
                                            class="flex items-center gap-1.5 text-left min-w-0 flex-1 cursor-pointer">
                                        <span class="text-slate-400 dark:text-[#8E8577] font-mono text-[11px] shrink-0"
                                              x-text="expandedMobileItems['pos_' + pos.id] ? 'v' : '>'"></span>
                                        <span class="font-medium text-slate-800 dark:text-[#EAE4D7] leading-snug"
                                              x-text="pos.name"></span>
                                    </button>

                                    <button type="button"
                                            @click="openMusyawarahModal(pos, null)"
                                            :class="mobileSubRowClass({ amount: pos.pagu_amount, _agreed: pos._agreed, realized_amount: pos.realized_amount, remaining_pagu: pos.remaining_pagu })"
                                            class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                            x-text="mobileSubRowValue({ amount: pos.pagu_amount, _agreed: pos._agreed, realized_amount: pos.realized_amount, remaining_pagu: pos.remaining_pagu })"></button>
                                </div>

                                <div x-show="expandedMobileItems['pos_' + pos.id]"
                                     x-cloak
                                     class="px-4 pb-3 pt-1.5 ml-4 border-l-2 border-slate-200 dark:border-[#38332C] bg-slate-50/60 dark:bg-[#23201C]/60 space-y-2 text-[11px]">
                                    <div class="grid grid-cols-3 gap-2 font-mono tabular-nums">
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Pagu</div>
                                            <div :class="paguCellClass({ amount: pos.pagu_amount, _agreed: pos._agreed })"
                                                 x-text="paguCellText({ amount: pos.pagu_amount, _agreed: pos._agreed })"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Realisasi</div>
                                            <div :class="realizedCellClass({ amount: pos.pagu_amount, realized_amount: pos.realized_amount })"
                                                 x-text="realizedCellText({ amount: pos.pagu_amount, realized_amount: pos.realized_amount })"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Serapan</div>
                                            <div class="font-semibold text-slate-700 dark:text-[#EAE4D7]"
                                                 x-text="percentText(pos.realized_amount, pos.pagu_amount)"></div>
                                        </div>
                                    </div>

                                    <div class="text-slate-500 dark:text-[#9E9587] italic">
                                        <span class="not-italic font-semibold text-slate-600 dark:text-[#CFC8BA]">Rujukan / Catatan: </span>
                                        <span x-text="pos.purpose || '—'"></span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                             class="px-4 py-2 bg-white/70 dark:bg-[#1D1B18]/70">
                            <template x-if="quickAddPosId !== pos.id">
                                <button type="button"
                                        @click="startQuickAddItem(pos)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] text-[11px] font-medium text-slate-500 dark:text-[#B5ADA0] cursor-pointer">
                                    <span>+ klik untuk menambahkan item lainnya</span>
                                </button>
                            </template>

                            <template x-if="quickAddPosId === pos.id">
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="text"
                                           x-model="quickAddName"
                                           :disabled="busy"
                                           placeholder="Nama pos item baru..."
                                           @keydown.enter.prevent="submitQuickAddItem(pos)"
                                           @keydown.escape.prevent="cancelQuickAddItem()"
                                           class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1 px-2.5 flex-1 min-w-[160px]">
                                    <button type="button"
                                            @click="submitQuickAddItem(pos)"
                                            :disabled="busy"
                                            class="px-3 py-1 rounded-lg bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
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
                        </div>

                        <div class="bg-slate-50 dark:bg-[#26231F]/80 px-4 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-slate-800 dark:text-[#EAE4D7]">
                            <span>SUBTOTAL <span class="text-[10px] font-semibold text-slate-500 dark:text-[#9E9587]" x-text="'(' + mobileMetricLabel() + ')'"></span></span>
                            <span :class="mobilePosSubtotalClass(pos)" x-text="mobilePosSubtotalValue(pos)"></span>
                        </div>
                    </div>
                </template>

                <!-- 2b. Referensi Postur Belanja Umum Perumahan (Mockup Mobile) -->
                <div class="bg-sky-50/90 dark:bg-sky-950/25">
                    <button type="button"
                            @click="toggleMobileItem('exp_mockup_group')"
                            class="w-full px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="flex items-center gap-1.5 text-left">
                            <span class="text-slate-500 dark:text-[#9E9587] font-mono text-[11px]"
                                  x-text="expandedMobileItems['exp_mockup_group'] ? 'v' : '>'"></span>
                            <span>Belanja Umum Perumahan</span>
                            <span class="text-[9px] uppercase opacity-75">(Mockup)</span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap"
                              x-text="formatRupiah(mockupExpenseSummary.pagu)"></span>
                    </button>
                    <div x-show="expandedMobileItems['exp_mockup_group']"
                         x-cloak
                         class="bg-white/85 dark:bg-[#1D1B18]/85 divide-y divide-slate-100 dark:divide-[#322E28] border-t border-sky-200/70 dark:border-sky-900/50">
                        <template x-for="exp in mockupExpenseFlat" :key="'mob-exp-' + exp.code">
                            <div class="px-4 py-2 pl-7 flex items-center justify-between gap-2 text-[11px]">
                                <span class="text-slate-700 dark:text-[#EAE4D7]" x-text="exp.name"></span>
                                <span class="font-mono tabular-nums text-slate-600 dark:text-[#CFC8BA] whitespace-nowrap"
                                      x-text="formatRupiah(exp.pagu)"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3. Pembiayaan & SILPA (Mockup) -->
                <div class="bg-sky-100/75 dark:bg-sky-950/35">
                    <button type="button"
                            @click="toggleMobileItem('fin_group')"
                            class="w-full px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="flex items-center gap-1.5 text-left">
                            <span class="text-slate-500 dark:text-[#9E9587] font-mono text-[11px]"
                                  x-text="expandedMobileItems['fin_group'] ? 'v' : '>'"></span>
                            <span>Pembiayaan &amp; SILPA</span>
                            <span class="text-[9px] uppercase opacity-75">(Mockup)</span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap"
                              x-text="formatRupiah(mockupFinancingSummary.realized)"></span>
                    </button>
                    <div x-show="expandedMobileItems['fin_group']"
                         x-cloak
                         class="bg-white/85 dark:bg-[#1D1B18]/85 px-4 py-2 pl-7 flex items-center justify-between gap-2 text-[11px] border-t border-sky-200/70 dark:border-sky-900/50">
                        <span class="text-slate-600 dark:text-[#B5ADA0]">Sisa Lebih Perhitungan Anggaran (SILPA)</span>
                        <span class="font-mono tabular-nums whitespace-nowrap"
                              x-text="formatRupiah(mockupFinancingSummary.realized)"></span>
                    </div>
                </div>

                <!-- Total Keseluruhan Mobile -->
                <div x-show="posList.length > 0"
                     class="bg-slate-100/95 dark:bg-[#26231F] px-4 py-3 space-y-1.5 text-xs font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] uppercase">TOTAL PAGU</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(summary.total_pagu)"></span>
                    </div>
                    <div class="flex items-center justify-between text-rose-600 dark:text-rose-400">
                        <span class="text-[11px] uppercase">TOTAL REALISASI</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(summary.total_realized)"></span>
                    </div>
                    <div class="flex items-center justify-between text-emerald-700 dark:text-[#9CB576]">
                        <span class="text-[11px] uppercase">SISA PAGU</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(summary.remaining_pagu)"></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Mockup Panel Evaluasi Non-Pagu & Berita Acara Musyawarah -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-dashed border-slate-300 dark:border-[#4A4339] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-[#EAE4D7]">
                        Usulan Pos dari Mutasi Non-Pagu (Mockup)
                    </h4>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A]">Draft</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                    Menampilkan transaksi berulang di Buku Besar yang belum memiliki pos pagu agar mudah diangkat ke musyawarah periode berikutnya.
                </p>
                <div class="pt-1 flex items-center justify-between text-[11px] text-slate-600 dark:text-[#CFC8BA]">
                    <span>Catatan mutasi tercatat periode ini: <strong class="font-mono" x-text="ledgerEntries.length"></strong></span>
                    <a :href="ledgerPageUrl" class="font-bold text-emerald-700 dark:text-[#9CB576] hover:underline">Tinjau di Buku Besar &rarr;</a>
                </div>
            </div>

            <div class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-dashed border-slate-300 dark:border-[#4A4339] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-[#EAE4D7]">
                        Lampiran Berita Acara &amp; Penetapan (Mockup)
                    </h4>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-[#26231F] text-slate-600 dark:text-[#B5ADA0]">Placeholder</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                    Area rencana tautan notulensi rapat warga, kuorum kehadiran, dan nomor BA penetapan pagu bulanan.
                </p>
                <div class="pt-1 text-[11px] text-slate-500 dark:text-[#9E9587] italic">
                    Status penetapan saat ini: <span class="not-italic font-bold" x-text="plan?.status === 'established' ? 'Sah / Ditetapkan' : 'Draf'"></span>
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
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                        Daftarkan nama pos item pada tiap kategori anggaran selama musyawarah; nominal pagunya dapat diisi dan dimusyawarahkan di tabel atas.
                    </p>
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
                            <td colspan="4" class="py-10 px-4 text-center space-y-1.5">
                                <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Rincian Pos Item Terdaftar</div>
                                <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                    Tambahkan rincian item ke salah satu kategori melalui tombol <strong>+ Tambah Pos Item</strong> di atas.
                                </p>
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
                                                :disabled="busy || hasLedgerLink(row)"
                                                :title="hasLedgerLink(row) ? 'Terkunci karena sudah tercatat di Buku Besar' : 'Hapus rincian item'"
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

        <!-- Modal Musyawarah Nominal PAGU -->
        <div x-show="showMusyawarahModal"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="musyawarah-pagu-title"
             @click.self="closeMusyawarahModal()"
             @keydown.escape.window="closeMusyawarahModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg my-auto bg-white dark:bg-[#1D1B18] rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-[#38332C] shadow-2xl space-y-5">
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 id="musyawarah-pagu-title"
                            class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6] tracking-tight">
                            Musyawarah Nominal PAGU
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/40">
                            Musyawarah
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-800 dark:text-[#EAE4D7]">
                        <span class="font-bold">Item:</span>
                        <span class="italic" x-text="musyawarahForm.itemLabel"></span>
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#23201C] p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-[#9E9587]">
                            PENETAPAN
                        </span>
                        <div class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                            <span>Usulan:</span>
                            <button type="button"
                                    @click="if (musyawarahForm.suggestedAmount > 0) musyawarahForm.nominal = musyawarahForm.suggestedAmount"
                                    class="font-bold text-slate-700 dark:text-[#EAE4D7] hover:text-indigo-600 dark:hover:text-indigo-400 cursor-pointer"
                                    x-text="musyawarahForm.suggestedAmount > 0 ? formatRupiah(musyawarahForm.suggestedAmount) : '-'"></button>
                        </div>
                    </div>

                    <div class="flex items-baseline justify-end gap-2 py-1">
                        <span class="text-sm font-mono font-bold text-slate-400 dark:text-[#8E8577]">Rp</span>
                        <input type="number"
                               x-model="musyawarahForm.nominal"
                               min="0"
                               step="5000"
                               class="w-full text-right bg-transparent border-0 focus:ring-0 p-0 font-mono text-2xl sm:text-3xl font-bold tracking-wider text-slate-900 dark:text-[#F3EFE6]"
                               @keydown.enter.prevent="applyMusyawarahModal()">
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="text-xs leading-snug">
                            <div class="font-bold text-slate-800 dark:text-[#EAE4D7]">Status:</div>
                            <div :class="musyawarahForm.isEstablished
                                    ? 'text-emerald-600 dark:text-emerald-400 font-bold'
                                    : 'text-amber-600 dark:text-amber-400 font-bold'"
                                 x-text="musyawarahForm.isEstablished ? 'Ditetapkan' : 'Belum ditetapkan'"></div>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <button type="button"
                                    @click="closeMusyawarahModal()"
                                    class="px-5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] hover:bg-slate-50 dark:hover:bg-[#2A2622] text-xs font-extrabold text-slate-900 dark:text-[#F3EFE6] transition cursor-pointer">
                                Batal
                            </button>
                            <button type="button"
                                    @click="applyMusyawarahModal()"
                                    :disabled="busy"
                                    class="px-5 py-2 rounded-xl bg-indigo-500 hover:bg-indigo-600 disabled:opacity-60 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                Tetapkan
                            </button>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-[#322E28] space-y-2">
                        <label class="block text-xs font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            Catatan Penetapan (Opsional):
                        </label>
                        <textarea x-model="musyawarahForm.note"
                                  rows="2"
                                  placeholder="Contoh: Disepakati dalam musyawarah warga / rujukan proposal..."
                                  class="w-full rounded-xl border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-xs text-slate-800 dark:text-[#EAE4D7] focus:border-indigo-400 focus:ring-indigo-400"></textarea>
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
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tambah Kategori Anggaran</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">Buat kategori baru dari nol sesuai kebutuhan konteks Anda.</p>
                    </div>
                    <button type="button"
                            @click="closeAddPosModal()"
                            class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-500 dark:text-[#B5ADA0] text-sm font-bold cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="addManualPosition()" class="p-5 space-y-3.5">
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
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nominal Awal (Opsional)</label>
                            <input type="number"
                                   x-model="newPos.pagu_amount"
                                   min="0"
                                   step="10000"
                                   placeholder="Kosongkan jika diisi nanti"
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
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Dasar Rujukan / Aturan atau Prinsip Acuan</label>
                        <input type="text"
                               x-model="newPos.purpose"
                               placeholder="Contoh: Kesepakatan musyawarah untuk tagihan rutin lingkungan"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button"
                                @click="closeAddPosModal()"
                                class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="busy"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            Simpan Kategori
                        </button>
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
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                            x-text="itemForm.id ? 'Edit Rincian Pos Item' : 'Tambah Rincian Pos Item'"></h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Daftarkan nama pos item; nominal pagunya diisi dan dimusyawarahkan di tabel atas.
                        </p>
                    </div>
                    <button type="button"
                            @click="closeItemModal()"
                            class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-500 dark:text-[#B5ADA0] text-sm font-bold cursor-pointer">
                        ✕
                    </button>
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
                               placeholder="Contoh: Beban Listrik Masjid Baitus Sujud"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button"
                                @click="closeItemModal()"
                                class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="busy"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer"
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
        mobileMetric: 'pagu',
        expandedMobileItems: {},

        plan: null,
        posList: [],
        budgetItemsFlat: [],
        ledgerEntries: [],
        summary: { total_pagu: 0, total_realized: 0, remaining_pagu: 0 },
        permissions: { can_manage_budget: false, can_establish_budget: false },

        // Mockup postur pendapatan lingkungan perumahan
        mockupIncomeGroups: [
            {
                code: 'pad',
                name: 'PAD (Pendapatan Asli Lingkungan)',
                items: [
                    { code: 'iuran_wajib', name: 'Iuran Wajib (Keamanan & Kebersihan)', pagu: 4400000, realized: 3900000, note: 'Target 88 kavling', is_non_target: false },
                    { code: 'iuran_kas', name: 'Iuran Kas RT & Sosial', pagu: 880000, realized: 760000, note: 'Rp10.000 / kavling', is_non_target: false }
                ]
            },
            {
                code: 'lain',
                name: 'Pendapatan Lain-lain',
                items: [
                    { code: 'donasi', name: 'Donasi Sukarela Warga', pagu: 0, realized: 350000, note: 'Insidental', is_non_target: true },
                    { code: 'hibah_takmir', name: 'Hibah / Bantuan Takmir', pagu: 0, realized: 0, note: 'Non-target, butuh BA kesepakatan', is_non_target: true }
                ]
            }
        ],

        // Mockup postur belanja umum lingkungan perumahan
        mockupExpenseGroups: [
            {
                code: 'pegawai',
                name: 'Belanja Pegawai / Honor Petugas',
                items: [
                    { code: 'satpam_1', name: 'Honor Satpam 1 (Shift Malam 19:00–07:00)', pagu: 800000, realized: 800000, note: 'Rutin bulanan' },
                    { code: 'satpam_2', name: 'Honor Satpam 2 (Shift Malam 19:00–07:00)', pagu: 800000, realized: 800000, note: 'Rutin bulanan' }
                ]
            },
            {
                code: 'barjas',
                name: 'Belanja Barang & Jasa',
                items: [
                    { code: 'sampah', name: 'Iuran Sampah Harian (Bu Kopek)', pagu: 1760000, realized: 1760000, note: '88 kavling × Rp20.000' },
                    { code: 'pln_pos', name: 'Token Listrik Pos Satpam', pagu: 150000, realized: 103500, note: 'Operasional pos' },
                    { code: 'pdam_pos', name: 'PDAM Pos Satpam', pagu: 75000, realized: 52000, note: 'Tagihan bulanan' },
                    { code: 'fasum', name: 'Perawatan Lampu Jalan & Fasum', pagu: 250000, realized: 120000, note: 'Habis pakai' }
                ]
            },
            {
                code: 'lainnya',
                name: 'Belanja Lainnya / Sosial',
                items: [
                    { code: 'sosial', name: 'Dana Sosial & Takziah Warga', pagu: 300000, realized: 0, note: 'Cadangan insidental' }
                ]
            }
        ],

        mockupFinancingSummary: { pagu: 0, realized: 0 },

        musyawarahForm: {
            posId: null,
            subId: null,
            itemLabel: '',
            suggestedAmount: 0,
            nominal: 0,
            isEstablished: false,
            note: ''
        },

        newPos: {
            name: '',
            pagu_amount: '',
            origin: 'board_proposal',
            purpose: ''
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

        get mockupIncomeFlat() {
            return this.mockupIncomeGroups.flatMap(g => g.items);
        },

        get mockupIncomeSummary() {
            const pagu = this.mockupIncomeFlat.reduce((s, x) => s + Number(x.pagu || 0), 0);
            const realized = this.mockupIncomeFlat.reduce((s, x) => s + Number(x.realized || 0), 0);
            return { pagu, realized };
        },

        get mockupExpenseFlat() {
            return this.mockupExpenseGroups.flatMap(g => g.items);
        },

        get mockupExpenseSummary() {
            const pagu = this.mockupExpenseFlat.reduce((s, x) => s + Number(x.pagu || 0), 0);
            const realized = this.mockupExpenseFlat.reduce((s, x) => s + Number(x.realized || 0), 0);
            return { pagu, realized, remaining: pagu - realized };
        },

        get realizedItemsCount() {
            return this.budgetItemsFlat.filter(i => Number(i.realized_amount || 0) > 0).length;
        },

        get unfilledPosCount() {
            return this.posList.filter(item => {
                if (item.items && item.items.length > 0) {
                    return item.items.some(sub => !this.hasNumericPagu(sub.amount));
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
            const p = Number(this.summary?.total_pagu || 0);
            const r = Number(this.summary?.total_realized || 0);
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

        toggleMobileItem(key) {
            this.expandedMobileItems = {
                ...this.expandedMobileItems,
                [key]: !this.expandedMobileItems[key]
            };
        },

        mobileMetricLabel() {
            if (this.mobileMetric === 'realized') return 'REALISASI';
            if (this.mobileMetric === 'remaining') return 'SISA PAGU';
            return 'PAGU';
        },

        mobileSubRowValue(sub) {
            if (this.mobileMetric === 'realized') return this.realizedCellText(sub);
            if (this.mobileMetric === 'remaining') return this.remainingCellText(sub);
            return this.paguCellText(sub);
        },

        mobileSubRowClass(sub) {
            if (this.mobileMetric === 'realized') return this.realizedCellClass(sub);
            if (this.mobileMetric === 'remaining') return this.remainingCellClass(sub);
            return this.paguCellClass(sub);
        },

        mobilePosSubtotalValue(pos) {
            const paguTotal = this.posSubtotalPagu(pos);
            const realizedTotal = this.posSubtotalRealized(pos);
            const remainingTotal = paguTotal - realizedTotal;

            if (this.mobileMetric === 'realized') return this.formatRupiah(realizedTotal);
            if (this.mobileMetric === 'remaining') return this.formatRupiah(remainingTotal);
            return this.formatRupiah(paguTotal);
        },

        mobilePosSubtotalClass(pos) {
            const paguTotal = this.posSubtotalPagu(pos);
            const realizedTotal = this.posSubtotalRealized(pos);
            const remainingTotal = paguTotal - realizedTotal;

            if (this.mobileMetric === 'realized') return 'text-rose-600 dark:text-rose-400 font-mono font-extrabold';
            if (this.mobileMetric === 'remaining') {
                return remainingTotal < 0
                    ? 'text-rose-600 dark:text-rose-400 font-mono font-extrabold'
                    : 'text-emerald-700 dark:text-[#9CB576] font-mono font-extrabold';
            }
            return 'text-slate-900 dark:text-[#F3EFE6] font-mono font-extrabold';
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
                    pagu_amount: pos.pagu_amount ?? '',
                    _agreed: Boolean(pos.is_agreed),
                    items: (pos.items || []).map(sub => ({
                        ...sub,
                        amount: sub.amount ?? '',
                        _agreed: Boolean(sub.is_agreed)
                    }))
                }));
                this.budgetItemsFlat = data.budget_items_flat || [];
                this.ledgerEntries = data.ledger_entries || [];
                this.summary = data.summary || { total_pagu: 0, total_realized: 0, remaining_pagu: 0 };
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };

                // Sinkronkan realisasi pemasukan asli ke baris mockup PAD jika tersedia
                const totalInc = (this.ledgerEntries || [])
                    .filter(e => e.type === 'income')
                    .reduce((s, e) => s + Number(e.amount || 0), 0);
                if (totalInc > 0) {
                    this.mockupIncomeGroups[0].items[0].realized = totalInc;
                }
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
            if (!name) {
                this.notify('Nama pos item tidak boleh kosong.', 'error');
                return;
            }

            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/positions/${pos.id}/items`, {
                    method: 'POST',
                    body: JSON.stringify({ name, amount: null, is_agreed: false })
                });
                if (ok) {
                    this.cancelQuickAddItem();
                    await this.loadOverview();
                    this.notify(json.message || `Item "${name}" ditambahkan ke ${pos.name}. Klik nominal pagunya untuk musyawarah.`);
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
                itemLabel: sub ? sub.name : pos.name,
                suggestedAmount: suggested,
                nominal: currentAmount,
                isEstablished: Boolean(target._agreed) || this.plan?.status === 'established',
                note: sub ? (sub.note || '') : (pos.purpose || '')
            };
            this.showMusyawarahModal = true;
        },

        closeMusyawarahModal() {
            this.showMusyawarahModal = false;
        },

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
                    this.notify(json.message || 'Gagal menetapkan nominal pagu.', 'error');
                    return;
                }

                this.closeMusyawarahModal();
                await this.loadOverview();
                this.notify(`Nominal pagu "${this.musyawarahForm.itemLabel}" ditetapkan sebesar ${this.formatRupiah(parsedNominal)}.`);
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
                        name,
                        purpose: (this.newPos.purpose || '').trim() || null,
                        origin: this.newPos.origin,
                        pagu_amount: this.parseOptionalInt(this.newPos.pagu_amount),
                        suggested_amount: null,
                        sub_items: []
                    })
                });
                if (ok) {
                    this.newPos.name = '';
                    this.newPos.pagu_amount = '';
                    this.newPos.purpose = '';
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
                    this.notify(json.message || `Rincian "${row.name}" tidak dapat dihapus karena sudah memiliki catatan realisasi di Buku Besar.`, 'error');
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