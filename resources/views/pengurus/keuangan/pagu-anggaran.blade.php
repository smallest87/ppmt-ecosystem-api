@extends('layouts.app')

@section('title', 'Perancangan Pagu Anggaran — Panel Pengurus PPMT')
@section('subpage_title', 'Perancangan Pagu Anggaran')
@section('subpage_back_url', '/pengurus/keuangan')

@section('content')
<div x-data="ppmtBudgetPlanningPage()"
     x-init="init()"
     @keydown.escape.window="closeAllModalsAndMenus()"
     class="max-w-6xl mx-auto px-4 py-4 sm:py-6 space-y-5">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat rencana pagu anggaran...
    </div>

    <div x-show="!loading" x-cloak class="space-y-5">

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

        <!-- Header Utama Pagu Anggaran -->
        <section class="bg-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-800/80 pb-3">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold flex flex-wrap items-center gap-2">
                        <span>Perancangan Pagu Anggaran</span>
                        <span :class="plan?.status === 'established'
                                ? 'bg-emerald-800 text-emerald-200 border border-emerald-700'
                                : 'bg-amber-600/70 text-amber-100 border border-amber-500/50'"
                              class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan' : 'Draf Rancangan'"></span>
                    </h2>
                    <p class="text-[11px] text-emerald-300">
                        Klik nominal baris untuk Musyawarah Pagu atau buka menu ⋮ di kanan untuk urutkan, edit, catat non-kas &amp; hapus &bull; RT.05B RW.02 Pesona Mandiri
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <label for="planning-month-input" class="text-xs text-emerald-200 font-semibold">Periode:</label>
                    <input id="planning-month-input"
                           type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="w-36 rounded-xl border-emerald-700 bg-emerald-900 text-white text-xs font-bold py-1 px-2 focus:border-amber-400 focus:ring-amber-400">
                    <a :href="posturePageUrl"
                       class="px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-xs font-bold transition">
                        Lihat Postur &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold"
                         x-text="plan?.status === 'established' ? 'Total Pagu (Sah)' : 'Total Rancangan Pagu'"></div>
                    <div class="text-base sm:text-lg font-extrabold text-white mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(expenseSummary.pagu)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="expensePosList.length + ' pos anggaran'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Item Anggaran Terdaftar</div>
                    <div class="text-base sm:text-lg font-extrabold text-emerald-200 mt-0.5 font-mono tabular-nums"
                         x-text="registeredPosItems.length + ' item'"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="unfilledPosCount + ' pos anggaran belum terisi pagu'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-3.5 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Dukungan Non-Kas (Memo)</div>
                    <div class="text-base sm:text-lg font-extrabold text-amber-200 mt-0.5 font-mono tabular-nums"
                         x-text="formatRupiah(inKindSummary.total_estimated || 0)"></div>
                    <div class="text-[10px] text-emerald-200/80"
                         x-text="(inKindSummary.count || 0) + ' bukti donatur &bull; di luar kas RT'"></div>
                </div>
            </div>
        </section>

        <!-- Section 1: Tabel Alokasi Pagu Anggaran -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-slate-200 dark:border-[#38332C] overflow-visible">
            <div class="px-4 py-3.5 sm:px-5 border-b border-slate-200 dark:border-[#38332C] rounded-t-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            Tabel Alokasi Pagu Anggaran
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        <button x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                type="button"
                                @click="openAddPosModal()"
                                class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            + Tambah Pos
                        </button>
                        <button x-show="permissions.can_establish_budget && expensePosList.length > 0 && plan?.status !== 'established'"
                                type="button"
                                @click="establishPlan()"
                                :disabled="busy"
                                class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-slate-950 text-xs font-extrabold shadow-sm transition cursor-pointer">
                            Tetapkan via Musyawarah
                        </button>
                        <button x-show="permissions.can_establish_budget && plan?.status === 'established'"
                                type="button"
                                @click="reopenPlan()"
                                :disabled="busy"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] disabled:opacity-60 text-slate-700 dark:text-[#EAE4D7] text-xs font-bold transition cursor-pointer">
                            Buka Draf Revisi
                        </button>
                        <button type="button"
                                @click="toggleAllAccordions()"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-700 dark:text-[#EAE4D7] text-xs font-bold transition cursor-pointer"
                                x-text="allCollapsed ? 'Buka Semua' : 'Lipat Semua'"></button>
                    </div>
                </div>
            </div>

            <!-- Tampilan Desktop -->
            <div class="hidden md:block overflow-x-auto overflow-y-visible">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] text-[11px] font-bold text-slate-600 dark:text-[#B5ADA0] bg-slate-50/70 dark:bg-[#26231F]/60">
                            <th class="py-2.5 pl-5 pr-3">Uraian / Pos Anggaran / Item Anggaran</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap w-44">Pagu Anggaran</th>
                            <th x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                class="py-2.5 px-5 text-right whitespace-nowrap w-16">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <tr class="bg-sky-100/75 dark:bg-sky-950/35 font-bold text-slate-900 dark:text-[#F3EFE6]">
                            <td class="py-2 pl-5 pr-3">
                                <button type="button"
                                        @click="toggleAccordion('sec-expense')"
                                        class="inline-flex items-center gap-2 text-left cursor-pointer hover:opacity-80">
                                    <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-expense') ? '▸' : '▾'"></span>
                                    <span>Pagu Anggaran</span>
                                </button>
                            </td>
                            <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(expenseSummary.pagu)"></td>
                            <td x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="py-2 px-5"></td>
                        </tr>
                    </tbody>

                    <tbody x-show="!isCollapsed('sec-expense') && expensePosList.length === 0">
                        <tr>
                            <td :colspan="(permissions.can_manage_budget && plan?.status !== 'established') ? 3 : 2"
                                class="py-8 px-4 text-center space-y-1">
                                <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Pos Anggaran</div>
                                <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                    Tekan <strong>+ Tambah Pos</strong> untuk membuat pos anggaran sesuai kebutuhan lingkungan.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <template x-for="(pos, posIndex) in expensePosList" :key="pos.id">
                        <tbody x-show="!isCollapsed('sec-expense')" class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200 dark:border-[#38332C]">
                            <!-- Baris Pos Anggaran -->
                            <tr class="bg-amber-50/90 dark:bg-[#2E2514]/55 font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2 pl-9 pr-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button"
                                                @click="toggleAccordion('pos-' + pos.id)"
                                                class="inline-flex items-center gap-1.5 text-left cursor-pointer hover:opacity-80">
                                            <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('pos-' + pos.id) ? '▸' : '▾'"></span>
                                            <span x-text="pos.name"></span>
                                        </button>
                                        <span x-show="inKindByPosition(pos.id) > 0"
                                              class="px-1.5 py-0.5 rounded bg-teal-50 dark:bg-teal-950/50 text-teal-800 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800 text-[9px] font-semibold font-mono tabular-nums"
                                              x-text="'Non-Kas: ' + formatRupiah(inKindByPosition(pos.id))"></span>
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
                                <td class="py-2 px-3 text-right font-mono tabular-nums" x-text="formatRupiah(posSubtotalPagu(pos))"></td>
                                <td x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                    class="py-2 px-5 text-right whitespace-nowrap">
                                    <div class="relative inline-block text-left"
                                         @click.outside="closeActionMenu('pos-' + pos.id)">
                                        <button type="button"
                                                @click.stop="toggleActionMenu('pos-' + pos.id)"
                                                :aria-expanded="isActionMenuOpen('pos-' + pos.id)"
                                                title="Menu aksi pos anggaran"
                                                class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7] font-bold transition cursor-pointer">
                                            ⋮
                                        </button>
                                        <div x-show="isActionMenuOpen('pos-' + pos.id)"
                                             x-cloak
                                             class="absolute right-0 mt-1.5 w-40 rounded-xl bg-white dark:bg-[#23201C] border border-slate-200 dark:border-[#38332C] shadow-xl py-1 z-40 text-left font-normal">
                                            <button type="button"
                                                    @click="closeAllMenus(); movePosition(pos, -1)"
                                                    :disabled="busy || posIndex === 0"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer">
                                                <span>Naikkan</span>
                                                <span class="font-mono">↑</span>
                                            </button>
                                            <button type="button"
                                                    @click="closeAllMenus(); movePosition(pos, 1)"
                                                    :disabled="busy || posIndex === expensePosList.length - 1"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer">
                                                <span>Turunkan</span>
                                                <span class="font-mono">↓</span>
                                            </button>
                                            <button type="button"
                                                    @click="closeAllMenus(); openEditPosModal(pos)"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] font-semibold cursor-pointer">
                                                <span>Edit Pos</span>
                                            </button>
                                            <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                            <button type="button"
                                                    @click="closeAllMenus(); deletePosition(pos)"
                                                    :disabled="busy || hasPosLedgerLink(pos) || inKindByPosition(pos.id) > 0 || Boolean(pos.is_locked)"
                                                    :title="pos.is_locked ? 'Terkunci (is_locked)' : (inKindByPosition(pos.id) > 0 ? 'Terkunci karena punya bukti kontribusi non-kas' : (hasPosLedgerLink(pos) ? 'Terkunci karena sudah terkait Buku Besar' : 'Hapus pos anggaran'))"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Baris Item Anggaran -->
                            <template x-for="(sub, subIndex) in (pos.items || [])" :key="sub.id">
                                <tr x-show="!isCollapsed('pos-' + pos.id)" class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></span>
                                            <button x-show="inKindByItem(sub.id) > 0"
                                                    type="button"
                                                    @click="openInKindModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                    class="px-1.5 py-0.5 rounded bg-teal-50 dark:bg-teal-950/50 text-teal-800 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800 text-[9px] font-semibold font-mono tabular-nums cursor-pointer hover:underline"
                                                    x-text="'Non-Kas: ' + formatRupiah(inKindByItem(sub.id))"></button>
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
                                    <td class="py-2 px-3 text-right whitespace-nowrap font-mono tabular-nums text-xs">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, sub)"
                                                :class="paguCellClass(sub)"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText(sub)"></button>
                                    </td>
                                    <td x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                        class="py-2 px-5 text-right whitespace-nowrap">
                                        <div class="relative inline-block text-left"
                                             @click.outside="closeActionMenu('sub-' + sub.id)">
                                            <button type="button"
                                                    @click.stop="toggleActionMenu('sub-' + sub.id)"
                                                    :aria-expanded="isActionMenuOpen('sub-' + sub.id)"
                                                    title="Menu aksi item anggaran"
                                                    class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7] font-bold transition cursor-pointer">
                                                ⋮
                                            </button>
                                            <div x-show="isActionMenuOpen('sub-' + sub.id)"
                                                 x-cloak
                                                 class="absolute right-0 mt-1.5 w-44 rounded-xl bg-white dark:bg-[#23201C] border border-slate-200 dark:border-[#38332C] shadow-xl py-1 z-40 text-left font-normal">
                                                <button type="button"
                                                        @click="closeAllMenus(); openInKindModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                        class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/30 font-semibold cursor-pointer">
                                                    <span>Catat Non-Kas</span>
                                                    <span class="text-[10px]">+</span>
                                                </button>
                                                <button type="button"
                                                        @click="closeAllMenus(); movePositionItem(pos, sub, -1)"
                                                        :disabled="busy || subIndex === 0"
                                                        class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer">
                                                    <span>Naikkan</span>
                                                    <span class="font-mono">↑</span>
                                                </button>
                                                <button type="button"
                                                        @click="closeAllMenus(); movePositionItem(pos, sub, 1)"
                                                        :disabled="busy || subIndex === (pos.items?.length || 0) - 1"
                                                        class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer">
                                                    <span>Turunkan</span>
                                                    <span class="font-mono">↓</span>
                                                </button>
                                                <button type="button"
                                                        @click="closeAllMenus(); openEditItemModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                        class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] font-semibold cursor-pointer">
                                                    <span>Edit Item</span>
                                                </button>
                                                <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                                <button type="button"
                                                        @click="closeAllMenus(); deletePositionItem(sub)"
                                                        :disabled="busy || hasLedgerLink(sub) || inKindByItem(sub.id) > 0 || Boolean(sub.is_locked)"
                                                        :title="sub.is_locked ? 'Terkunci (is_locked)' : (inKindByItem(sub.id) > 0 ? 'Terkunci karena punya bukti kontribusi non-kas' : (hasLedgerLink(sub) ? 'Terkunci karena sudah tercatat di Buku Besar' : 'Hapus item anggaran'))"
                                                        class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                                    <span>Hapus</span>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <!-- Jika Pos belum punya Item Anggaran -->
                            <template x-if="!pos.items || pos.items.length === 0">
                                <tr x-show="!isCollapsed('pos-' + pos.id)" class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 transition">
                                    <td class="py-2 pl-14 pr-3">
                                        <span class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="pos.name"></span>
                                    </td>
                                    <td class="py-2 px-3 text-right whitespace-nowrap font-mono tabular-nums text-xs">
                                        <button type="button"
                                                @click="openMusyawarahModal(pos, null)"
                                                :class="paguCellClass({ amount: pos.pagu_amount, _agreed: pos._agreed })"
                                                class="hover:underline cursor-pointer font-mono tabular-nums"
                                                x-text="paguCellText({ amount: pos.pagu_amount, _agreed: pos._agreed })"></button>
                                    </td>
                                    <td x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="py-2 px-5"></td>
                                </tr>
                            </template>

                            <!-- Quick Add Item Anggaran -->
                            <tr x-show="!isCollapsed('pos-' + pos.id) && permissions.can_manage_budget && plan?.status !== 'established'"
                                class="bg-white/60 dark:bg-[#1D1B18]/60">
                                <td :colspan="(permissions.can_manage_budget && plan?.status !== 'established') ? 3 : 2" class="py-1.5 pl-14 pr-4">
                                    <template x-if="quickAddPosId !== pos.id">
                                        <button type="button"
                                                @click="startQuickAddItem(pos)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] hover:border-emerald-600 dark:hover:border-[#9CB576] text-[11px] font-medium text-slate-500 dark:text-[#B5ADA0] cursor-pointer">
                                            <span>+ klik untuk menambahkan item anggaran lainnya</span>
                                        </button>
                                    </template>

                                    <template x-if="quickAddPosId === pos.id">
                                        <div class="flex flex-wrap items-center gap-2 py-0.5">
                                            <input type="text"
                                                   x-model="quickAddName"
                                                   :disabled="busy"
                                                   placeholder="Nama item anggaran baru, lalu tekan Enter..."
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
                                TOTAL PAGU ANGGARAN (<span x-text="expensePosList.length"></span> POS &bull; <span x-text="unfilledPosCount"></span> BELUM DIISI)
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap" x-text="formatRupiah(expenseSummary.pagu)"></td>
                            <td x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="py-2.5 px-5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tampilan Mobile -->
            <div class="md:hidden divide-y divide-slate-200 dark:divide-[#38332C] text-xs">
                <div>
                    <button type="button"
                            @click="toggleAccordion('sec-expense')"
                            class="w-full bg-sky-100/75 dark:bg-sky-950/35 px-4 py-2.5 flex items-center justify-between gap-2 font-bold text-slate-900 dark:text-[#F3EFE6] cursor-pointer">
                        <span class="inline-flex items-center gap-2 text-left">
                            <span class="text-[10px] w-3 text-slate-500" x-text="isCollapsed('sec-expense') ? '▸' : '▾'"></span>
                            <span>Pagu Anggaran</span>
                        </span>
                        <span class="font-mono tabular-nums whitespace-nowrap"
                              x-text="formatRupiah(expenseSummary.pagu)"></span>
                    </button>

                    <div x-show="!isCollapsed('sec-expense')" class="divide-y divide-slate-200 dark:divide-[#38332C]">
                        <template x-for="(pos, posIndex) in expensePosList" :key="'mob-pos-' + pos.id">
                            <div class="divide-y divide-slate-100 dark:divide-[#322E28]">
                                <div class="w-full bg-amber-50/90 dark:bg-[#2E2514]/55 px-4 py-2.5 flex items-center justify-between gap-2">
                                    <button type="button"
                                            @click="toggleAccordion('pos-' + pos.id)"
                                            class="flex-1 flex items-center justify-between gap-2 cursor-pointer text-left min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <span class="text-[10px] w-3 text-slate-500 shrink-0" x-text="isCollapsed('pos-' + pos.id) ? '▸' : '▾'"></span>
                                            <span class="font-extrabold text-xs tracking-wide text-slate-900 dark:text-[#F3EFE6]"
                                                  x-text="pos.name"></span>
                                            <span x-show="inKindByPosition(pos.id) > 0" class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 text-[9px] font-semibold font-mono" x-text="'NK ' + formatRupiah(inKindByPosition(pos.id))"></span>
                                            <span x-show="pos.is_non_target" class="px-1.5 py-0.5 rounded bg-slate-100 text-[9px] font-semibold">Non-Target</span>
                                            <span x-show="pos.is_locked" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-semibold">Terkunci</span>
                                        </div>
                                        <span class="font-mono tabular-nums text-[11px] font-bold text-slate-700 dark:text-[#EAE4D7] whitespace-nowrap shrink-0"
                                              x-text="formatRupiah(posSubtotalPagu(pos))"></span>
                                    </button>

                                    <div x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                         class="relative shrink-0"
                                         @click.outside="closeActionMenu('mob-pos-' + pos.id)">
                                        <button type="button"
                                                @click.stop="toggleActionMenu('mob-pos-' + pos.id)"
                                                :aria-expanded="isActionMenuOpen('mob-pos-' + pos.id)"
                                                title="Menu aksi pos anggaran"
                                                class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#EAE4D7] font-bold cursor-pointer">
                                            ⋮
                                        </button>
                                        <div x-show="isActionMenuOpen('mob-pos-' + pos.id)"
                                             x-cloak
                                             class="absolute right-0 mt-1.5 w-40 rounded-xl bg-white dark:bg-[#23201C] border border-slate-200 dark:border-[#38332C] shadow-xl py-1 z-40 text-left">
                                            <button type="button"
                                                    @click="closeAllMenus(); movePosition(pos, -1)"
                                                    :disabled="busy || posIndex === 0"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] disabled:opacity-35 cursor-pointer">
                                                <span>Naikkan</span>
                                                <span class="font-mono">↑</span>
                                            </button>
                                            <button type="button"
                                                    @click="closeAllMenus(); movePosition(pos, 1)"
                                                    :disabled="busy || posIndex === expensePosList.length - 1"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] disabled:opacity-35 cursor-pointer">
                                                <span>Turunkan</span>
                                                <span class="font-mono">↓</span>
                                            </button>
                                            <button type="button"
                                                    @click="closeAllMenus(); openEditPosModal(pos)"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] font-semibold cursor-pointer">
                                                <span>Edit Pos</span>
                                            </button>
                                            <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                            <button type="button"
                                                    @click="closeAllMenus(); deletePosition(pos)"
                                                    :disabled="busy || hasPosLedgerLink(pos) || inKindByPosition(pos.id) > 0 || Boolean(pos.is_locked)"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-rose-600 dark:text-rose-400 disabled:opacity-40 cursor-pointer">
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="!isCollapsed('pos-' + pos.id)" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                                    <template x-for="(sub, subIndex) in (pos.items || [])" :key="'mob-sub-' + sub.id">
                                        <div class="bg-white dark:bg-[#1D1B18] px-4 py-2.5 flex items-center justify-between gap-2">
                                            <div class="flex items-center justify-between gap-3 flex-1 min-w-0">
                                                <div class="min-w-0">
                                                    <div class="font-medium text-slate-800 dark:text-[#EAE4D7] truncate" x-text="sub.name"></div>
                                                    <button x-show="inKindByItem(sub.id) > 0"
                                                            type="button"
                                                            @click="openInKindModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                            class="text-[10px] font-mono text-teal-700 dark:text-teal-300 hover:underline cursor-pointer"
                                                            x-text="'Non-Kas: ' + formatRupiah(inKindByItem(sub.id))"></button>
                                                </div>
                                                <button type="button"
                                                        @click="openMusyawarahModal(pos, sub)"
                                                        :class="paguCellClass(sub)"
                                                        class="font-mono tabular-nums text-xs whitespace-nowrap shrink-0 hover:underline cursor-pointer"
                                                        x-text="paguCellText(sub)"></button>
                                            </div>
                                            <div x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                                 class="relative shrink-0"
                                                 @click.outside="closeActionMenu('mob-sub-' + sub.id)">
                                                <button type="button"
                                                        @click.stop="toggleActionMenu('mob-sub-' + sub.id)"
                                                        :aria-expanded="isActionMenuOpen('mob-sub-' + sub.id)"
                                                        title="Menu aksi item anggaran"
                                                        class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#EAE4D7] font-bold cursor-pointer">
                                                    ⋮
                                                </button>
                                                <div x-show="isActionMenuOpen('mob-sub-' + sub.id)"
                                                     x-cloak
                                                     class="absolute right-0 mt-1.5 w-44 rounded-xl bg-white dark:bg-[#23201C] border border-slate-200 dark:border-[#38332C] shadow-xl py-1 z-40 text-left">
                                                    <button type="button"
                                                            @click="closeAllMenus(); openInKindModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                            class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-teal-700 dark:text-teal-300 font-semibold cursor-pointer">
                                                        <span>Catat Non-Kas</span>
                                                        <span class="text-[10px]">+</span>
                                                    </button>
                                                    <button type="button"
                                                            @click="closeAllMenus(); movePositionItem(pos, sub, -1)"
                                                            :disabled="busy || subIndex === 0"
                                                            class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] disabled:opacity-35 cursor-pointer">
                                                        <span>Naikkan</span>
                                                        <span class="font-mono">↑</span>
                                                    </button>
                                                    <button type="button"
                                                            @click="closeAllMenus(); movePositionItem(pos, sub, 1)"
                                                            :disabled="busy || subIndex === (pos.items?.length || 0) - 1"
                                                            class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] disabled:opacity-35 cursor-pointer">
                                                        <span>Turunkan</span>
                                                        <span class="font-mono">↓</span>
                                                    </button>
                                                    <button type="button"
                                                            @click="closeAllMenus(); openEditItemModal({ ...sub, budget_position_id: pos.id, position_name: pos.name })"
                                                            class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] font-semibold cursor-pointer">
                                                        <span>Edit Item</span>
                                                    </button>
                                                    <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                                    <button type="button"
                                                            @click="closeAllMenus(); deletePositionItem(sub)"
                                                            :disabled="busy || hasLedgerLink(sub) || inKindByItem(sub.id) > 0 || Boolean(sub.is_locked)"
                                                            class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-rose-600 dark:text-rose-400 disabled:opacity-40 cursor-pointer">
                                                        <span>Hapus</span>
                                                    </button>
                                                </div>
                                            </div>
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

        <!-- Section 2: Manajemen Item Anggaran Terdaftar -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Daftar Item Anggaran Terdaftar</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7]"
                          x-text="registeredPosItems.length + ' Item'"></span>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select x-model="itemFilterPosId"
                            class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold py-1 px-2.5">
                        <option value="">Semua Pos Anggaran</option>
                        <template x-for="pos in expensePosList" :key="pos.id">
                            <option :value="String(pos.id)" x-text="pos.name"></option>
                        </template>
                    </select>

                    <button x-show="permissions.can_manage_budget && plan?.status !== 'established' && expensePosList.length > 0"
                            type="button"
                            @click="openItemModal()"
                            class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        + Tambah Item
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2.5 px-4">Pos Anggaran</th>
                            <th class="py-2.5 px-3">Nama Item Anggaran</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Nominal Pagu (Rp)</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Non-Kas (Memo)</th>
                            <th class="py-2.5 px-4 text-right whitespace-nowrap w-16">Aksi</th>
                        </tr>
                    </thead>

                    <tbody x-show="filteredRegisteredPosItems.length === 0">
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-xs text-slate-500 dark:text-[#B5ADA0]">
                                Belum Ada Item Anggaran Terdaftar.
                            </td>
                        </tr>
                    </tbody>

                    <tbody x-show="filteredRegisteredPosItems.length > 0" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="row in filteredRegisteredPosItems" :key="row.id">
                            <tr class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50 transition">
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] border border-slate-200 dark:border-[#38332C] text-[10px] font-bold text-slate-700 dark:text-[#EAE4D7]"
                                          x-text="row.position_name"></span>
                                </td>
                                <td class="py-2.5 px-3 min-w-[220px]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="row.name"></span>
                                        <span x-show="row.is_non_target"
                                              class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-semibold">
                                            Non-Target
                                        </span>
                                        <span x-show="row.is_locked"
                                              class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-semibold">
                                            Terkunci
                                        </span>
                                        <span x-show="hasLedgerLink(row)"
                                              class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35 text-[9px] font-semibold">
                                            Terkait Buku Besar
                                        </span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono tabular-nums font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                                    x-text="row.amount !== '' && row.amount !== null ? formatRupiah(row.amount) : 'Belum ada'"></td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono tabular-nums">
                                    <button type="button"
                                            @click="openInKindModal(row)"
                                            :class="inKindByItem(row.id) > 0 ? 'text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-400 dark:text-[#9E9587]'"
                                            class="hover:underline cursor-pointer"
                                            x-text="inKindByItem(row.id) > 0 ? formatRupiah(inKindByItem(row.id)) : '+ Catat'"></button>
                                </td>
                                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                    <div x-show="permissions.can_manage_budget && plan?.status !== 'established'"
                                         class="relative inline-block text-left"
                                         @click.outside="closeActionMenu('list-' + row.id)">
                                        <button type="button"
                                                @click.stop="toggleActionMenu('list-' + row.id)"
                                                :aria-expanded="isActionMenuOpen('list-' + row.id)"
                                                title="Menu aksi item anggaran"
                                                class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7] font-bold transition cursor-pointer">
                                            ⋮
                                        </button>
                                        <div x-show="isActionMenuOpen('list-' + row.id)"
                                             x-cloak
                                             class="absolute right-0 mt-1.5 w-44 rounded-xl bg-white dark:bg-[#23201C] border border-slate-200 dark:border-[#38332C] shadow-xl py-1 z-40 text-left">
                                            <button type="button"
                                                    @click="closeAllMenus(); openInKindModal(row)"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/30 font-semibold cursor-pointer">
                                                <span>Catat Non-Kas</span>
                                                <span class="text-[10px]">+</span>
                                            </button>
                                            <button type="button"
                                                    @click="closeAllMenus(); openEditItemModal(row)"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#2D2924] font-semibold cursor-pointer">
                                                <span>Edit Item</span>
                                            </button>
                                            <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                            <button type="button"
                                                    @click="closeAllMenus(); deletePositionItem(row)"
                                                    :disabled="busy || hasLedgerLink(row) || inKindByItem(row.id) > 0 || Boolean(row.is_locked)"
                                                    :title="row.is_locked ? 'Terkunci (is_locked)' : (inKindByItem(row.id) > 0 ? 'Terkunci karena punya bukti kontribusi non-kas' : (hasLedgerLink(row) ? 'Terkunci karena sudah tercatat di Buku Besar' : 'Hapus item anggaran'))"
                                                    class="w-full px-3 py-1.5 text-[11px] flex items-center justify-between text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 3: Rekap Kontribusi Non-Kas / Donatur (Di Luar Kas RT) -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-[#F3EFE6]">
                        Jejak Kontribusi Non-Kas / Donatur (Memo di Luar Kas RT)
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-[#B5ADA0]">
                        Menjaga kredit donatur &amp; bukti spesifik (no. token/struk) tanpa menggelembungkan saldo Buku Besar Kas RT.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-950/50 text-teal-800 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800 text-xs font-extrabold font-mono tabular-nums"
                          x-text="formatRupiah(inKindSummary.total_estimated || 0)"></span>
                    <button x-show="permissions.can_manage_budget && registeredPosItems.length > 0"
                            type="button"
                            @click="openInKindModal(registeredPosItems[0])"
                            class="px-3 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold cursor-pointer transition">
                        + Catat Bukti
                    </button>
                </div>
            </div>

            <div x-show="inKindEntries.length === 0"
                 class="py-8 px-4 text-center text-xs text-slate-500 dark:text-[#B5ADA0] bg-slate-50/70 dark:bg-[#26231F]/40 rounded-xl border border-dashed border-slate-200 dark:border-[#38332C]">
                Belum ada catatan kontribusi non-kas pada periode ini.
            </div>

            <div x-show="inKindEntries.length > 0" class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Donatur</th>
                            <th class="py-2.5 px-3">Item Anggaran</th>
                            <th class="py-2.5 px-3">No. Token / Bukti</th>
                            <th class="py-2.5 px-3 text-right">Nilai Acuan</th>
                            <th x-show="permissions.can_manage_budget" class="py-2.5 px-3 text-right w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="entry in inKindEntries" :key="entry.id">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40">
                                <td class="py-2.5 px-3 font-mono whitespace-nowrap" x-text="String(entry.paid_at || '').slice(0, 10)"></td>
                                <td class="py-2.5 px-3">
                                    <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="entry.donor_name"></span>
                                    <span x-show="entry.donor_unit_code" class="ml-1 text-[10px] text-slate-500" x-text="'(' + entry.donor_unit_code + ')'"></span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="entry.item?.name || '-'"></div>
                                    <div class="text-[10px] text-slate-500" x-text="entry.position?.name || ''"></div>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-700 dark:text-[#B5ADA0]" x-text="entry.reference_code || '-'"></td>
                                <td class="py-2.5 px-3 text-right font-mono tabular-nums font-bold text-teal-800 dark:text-teal-300 whitespace-nowrap"
                                    x-text="formatRupiah(entry.estimated_amount)"></td>
                                <td x-show="permissions.can_manage_budget" class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openEditInKindModal(entry)"
                                                class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button"
                                                @click="deleteInKindContribution(entry)"
                                                class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer">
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

        <!-- Modal Kontribusi Non-Kas (In-Kind) -->
        <div x-show="showInKindModal"
             x-cloak
             @click.self="closeInKindModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                            x-text="inKindForm.id ? 'Edit Kontribusi Non-Kas' : 'Catat Kontribusi Non-Kas (In-Kind)'"></h3>
                        <p class="text-[11px] text-slate-500 dark:text-[#B5ADA0]">Di luar Buku Besar Kas RT &bull; kredit donatur tetap melekat</p>
                    </div>
                    <button type="button" @click="closeInKindModal()" class="w-8 h-8 rounded-lg text-slate-500 font-bold cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="saveInKindForm()" class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Item Anggaran *</label>
                        <select x-model="inKindForm.budget_position_item_id"
                                required
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                            <option value="">-- Pilih Item Anggaran --</option>
                            <template x-for="row in registeredPosItems" :key="'ik-item-' + row.id">
                                <option :value="String(row.id)" x-text="row.position_name + ' — ' + row.name"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Donatur *</label>
                            <input type="text"
                                   x-model="inKindForm.donor_name"
                                   required
                                   placeholder="Contoh: Bilal"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Kavling / Unit</label>
                            <input type="text"
                                   x-model="inKindForm.donor_unit_code"
                                   placeholder="C-12"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Tanggal Bayar *</label>
                            <input type="date"
                                   x-model="inKindForm.paid_at"
                                   required
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nilai Acuan (Rp) *</label>
                            <input type="number"
                                   x-model="inKindForm.estimated_amount"
                                   min="100"
                                   required
                                   placeholder="20000"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-bold font-mono tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Jenis Dukungan</label>
                            <select x-model="inKindForm.contribution_type"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="direct_payment">Bayar Langsung (Token/PDAM)</option>
                                <option value="goods">Sumbangan Barang</option>
                                <option value="loan_valuation">Valuasi Pinjaman</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nomor Token PLN / No. Bukti</label>
                        <input type="text"
                               x-model="inKindForm.reference_code"
                               placeholder="Contoh: 4821-9901-xxxx"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Catatan</label>
                        <input type="text"
                               x-model="inKindForm.notes"
                               placeholder="Tidak menyentuh kas RT, tanpa penggantian..."
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button" @click="closeInKindModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold cursor-pointer"
                                x-text="inKindForm.id ? 'Simpan Perubahan' : 'Simpan Bukti Non-Kas'"></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Musyawarah Pagu Belanja -->
        <div x-show="showMusyawarahModal"
             x-cloak
             role="dialog"
             aria-modal="true"
             @click.self="closeMusyawarahModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg my-auto bg-white dark:bg-[#1D1B18] rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-[#38332C] shadow-2xl space-y-5">
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            Musyawarah Pagu Belanja
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-indigo-50 text-indigo-700 border-indigo-200">
                            Plafon Belanja
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-800 dark:text-[#EAE4D7]">
                        <span class="font-bold">Item Anggaran:</span> <span class="italic" x-text="musyawarahForm.itemLabel"></span>
                    </p>
                    <p x-show="musyawarahForm.isNonTarget"
                       class="text-[11px] text-amber-700 dark:text-[#F3D28A] italic">
                        Pos Non-Target (insidental): pagu 0 diperbolehkan; saat mutasi masuk di Buku Besar wajib ada nomor berita acara/referensi.
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#23201C] p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-[#9E9587]">
                            PENETAPAN PAGU
                        </span>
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

        <!-- Modal Tambah / Edit Pos Anggaran -->
        <div x-show="showPosModal"
             x-cloak
             @click.self="closePosModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-lg bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                        x-text="posForm.id ? 'Edit Pos Anggaran' : 'Tambah Pos Anggaran'"></h3>
                    <button type="button" @click="closePosModal()" class="w-8 h-8 rounded-lg text-slate-500 font-bold cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="savePositionForm()" class="p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-slate-700 dark:text-[#EAE4D7]">Jenis: Belanja Umum (Pagu)</span>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                            <input type="checkbox" x-model="posForm.is_non_target" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                            <span>Pos Non-Target (Insidental)</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Pos Anggaran *</label>
                        <input type="text"
                               x-model="posForm.name"
                               :disabled="Boolean(posForm.is_locked)"
                               required
                               placeholder="Contoh: Operasional Fasilitas Bersama"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs disabled:opacity-65">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1"
                                   x-text="posForm.id ? 'Nominal Pagu Pos (Rp)' : 'Pagu Awal (Opsional)'"></label>
                            <input type="number"
                                   x-model="posForm.pagu_amount"
                                   min="0"
                                   step="10000"
                                   placeholder="0"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-bold font-mono tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Asal Usul / Sumber</label>
                            <select x-model="posForm.origin"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="board_proposal">Usulan Pengurus / Pengelola</option>
                                <option value="resident_input">Masukan Anggota / Warga</option>
                                <option value="reference_previous">Referensi Periode Lalu</option>
                                <option value="manual">Input Manual</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Dasar Rujukan / Keterangan</label>
                        <input type="text"
                               x-model="posForm.purpose"
                               placeholder="Catatan atau dasar musyawarah..."
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button" @click="closePosModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer"
                                x-text="posForm.id ? 'Simpan Perubahan' : 'Simpan Pos Anggaran'"></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Item Anggaran -->
        <div x-show="showItemModal"
             x-cloak
             @click.self="closeItemModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-md bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                        x-text="itemForm.id ? 'Edit Item Anggaran' : 'Tambah Item Anggaran'"></h3>
                    <button type="button" @click="closeItemModal()" class="w-8 h-8 rounded-lg text-slate-500 font-bold cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="savePositionItemForm()" class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Pos Anggaran *</label>
                        <select x-model="itemForm.budget_position_id"
                                :disabled="Boolean(itemForm.id)"
                                required
                                class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs disabled:opacity-70">
                            <option value="">-- Pilih Pos Anggaran --</option>
                            <template x-for="pos in expensePosList" :key="pos.id">
                                <option :value="String(pos.id)" x-text="pos.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Item Anggaran *</label>
                        <input type="text"
                               x-model="itemForm.name"
                               :disabled="Boolean(itemForm.is_locked)"
                               required
                               placeholder="Contoh: Belanja Operasional Mushola"
                               class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs disabled:opacity-65">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nominal Pagu (Rp)</label>
                            <input type="number"
                                   x-model="itemForm.amount"
                                   min="0"
                                   step="5000"
                                   placeholder="0"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-bold font-mono tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Usulan / Referensi (Rp)</label>
                            <input type="number"
                                   x-model="itemForm.suggested_amount"
                                   min="0"
                                   step="5000"
                                   placeholder="Opsional"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-mono tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Catatan / Keterangan</label>
                        <input type="text"
                               x-model="itemForm.note"
                               placeholder="Keterangan tambahan item anggaran..."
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
        showPosModal: false,
        showItemModal: false,
        showMusyawarahModal: false,
        showInKindModal: false,
        openActionMenuKey: null,
        itemFilterPosId: '',
        quickAddPosId: null,
        quickAddName: '',
        collapsedGroups: {},

        plan: null,
        posList: [],
        expensePosList: [],
        budgetItemsFlat: [],
        inKindEntries: [],
        inKindSummary: { total_estimated: 0, count: 0, by_item: {}, by_position: {} },
        permissions: { can_manage_budget: false, can_establish_budget: false },

        inKindForm: {
            id: null,
            budget_position_item_id: '',
            donor_name: '',
            donor_unit_code: '',
            contribution_type: 'direct_payment',
            reference_code: '',
            estimated_amount: '',
            paid_at: '',
            notes: ''
        },

        musyawarahForm: {
            posId: null,
            subId: null,
            isNonTarget: false,
            itemLabel: '',
            suggestedAmount: 0,
            nominal: 0,
            isEstablished: false,
            note: ''
        },

        posForm: {
            id: null,
            name: '',
            pagu_amount: '',
            origin: 'board_proposal',
            purpose: '',
            is_non_target: false,
            is_locked: false
        },

        itemForm: {
            id: null,
            budget_position_id: '',
            name: '',
            note: '',
            amount: '',
            suggested_amount: '',
            is_locked: false
        },

        isActionMenuOpen(key) {
            return this.openActionMenuKey === key;
        },

        toggleActionMenu(key) {
            this.openActionMenuKey = this.openActionMenuKey === key ? null : key;
        },

        closeActionMenu(key) {
            if (this.openActionMenuKey === key) {
                this.openActionMenuKey = null;
            }
        },

        closeAllMenus() {
            this.openActionMenuKey = null;
        },

        closeAllModalsAndMenus() {
            this.closeAllMenus();
            this.showPosModal = false;
            this.showItemModal = false;
            this.showMusyawarahModal = false;
            this.showInKindModal = false;
        },

        inKindByItem(itemId) {
            return Number(this.inKindSummary?.by_item?.[String(itemId)] ?? this.inKindSummary?.by_item?.[itemId] ?? 0);
        },

        inKindByPosition(posId) {
            return Number(this.inKindSummary?.by_position?.[String(posId)] ?? this.inKindSummary?.by_position?.[posId] ?? 0);
        },

        get posturePageUrl() {
            return '/pengurus/keuangan/postur-anggaran?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get ledgerPageUrl() {
            return '/pengurus/keuangan/buku-besar?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get accordionKeys() {
            return ['sec-expense', ...this.expensePosList.map(p => 'pos-' + p.id)];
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

        get expenseSummary() {
            const pagu = this.expensePosList
                .reduce((s, p) => s + this.posSubtotalPagu(p), 0);
            return { pagu };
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
            (this.expensePosList || []).forEach(pos => {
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
            return Number(row?.ledger_entries_count || 0) > 0 || Number(row?.realized_amount || 0) > 0;
        },

        hasPosLedgerLink(pos) {
            if (Number(pos?.realized_amount || 0) > 0) return true;
            return (pos?.items || []).some(sub => this.hasLedgerLink(sub));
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

        posSubtotalPagu(pos) {
            const items = pos.items || [];
            return items.length > 0
                ? items.reduce((s, sub) => s + Number(sub.amount || 0), 0)
                : Number(pos.pagu_amount || 0);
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

        defaultPaidDateForMonth() {
            const today = new Date().toISOString().slice(0, 10);
            if (today.startsWith(this.treasuryMonth + '-')) return today;
            return this.treasuryMonth + '-01';
        },

        openInKindModal(row = null) {
            this.inKindForm = {
                id: null,
                budget_position_item_id: row?.id ? String(row.id) : (this.registeredPosItems[0]?.id ? String(this.registeredPosItems[0].id) : ''),
                donor_name: '',
                donor_unit_code: '',
                contribution_type: 'direct_payment',
                reference_code: '',
                estimated_amount: '',
                paid_at: this.defaultPaidDateForMonth(),
                notes: ''
            };
            this.showInKindModal = true;
        },

        openEditInKindModal(entry) {
            this.inKindForm = {
                id: entry.id,
                budget_position_item_id: String(entry.budget_position_item_id || ''),
                donor_name: entry.donor_name || '',
                donor_unit_code: entry.donor_unit_code || '',
                contribution_type: entry.contribution_type || 'direct_payment',
                reference_code: entry.reference_code || '',
                estimated_amount: entry.estimated_amount ?? '',
                paid_at: String(entry.paid_at || '').slice(0, 10) || this.defaultPaidDateForMonth(),
                notes: entry.notes || ''
            };
            this.showInKindModal = true;
        },

        closeInKindModal() {
            this.showInKindModal = false;
        },

        async saveInKindForm() {
            if (!this.inKindForm.budget_position_item_id || !this.inKindForm.donor_name.trim()) return;
            await this.runBusyAction(async () => {
                const isEdit = Boolean(this.inKindForm.id);
                const url = isEdit
                    ? `/api/v1/budget/in-kind-contributions/${this.inKindForm.id}`
                    : '/api/v1/budget/in-kind-contributions';
                const payload = {
                    budget_position_item_id: Number(this.inKindForm.budget_position_item_id),
                    donor_name: this.inKindForm.donor_name.trim(),
                    donor_unit_code: (this.inKindForm.donor_unit_code || '').trim() || null,
                    contribution_type: this.inKindForm.contribution_type,
                    reference_code: (this.inKindForm.reference_code || '').trim() || null,
                    estimated_amount: Number(this.inKindForm.estimated_amount || 0),
                    paid_at: this.inKindForm.paid_at,
                    notes: (this.inKindForm.notes || '').trim() || null
                };
                const { ok, json } = await this.apiRequest(url, {
                    method: isEdit ? 'PATCH' : 'POST',
                    body: JSON.stringify(payload)
                });
                if (ok) {
                    this.showInKindModal = false;
                    await this.loadOverview();
                    this.notify(json.message || (isEdit ? 'Kontribusi non-kas diperbarui.' : 'Kontribusi non-kas dicatat.'));
                } else {
                    this.notify(json.message || 'Gagal menyimpan kontribusi non-kas.', 'error');
                }
            });
        },

        async deleteInKindContribution(entry) {
            if (!confirm(`Hapus bukti kontribusi non-kas dari "${entry.donor_name}"?`)) return;
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/in-kind-contributions/${entry.id}`, {
                    method: 'DELETE'
                });
                if (ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Kontribusi non-kas dihapus.');
                } else {
                    this.notify(json.message || 'Gagal menghapus kontribusi non-kas.', 'error');
                }
            });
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
            this.openActionMenuKey = null;
            try {
                const params = new URLSearchParams({ month: this.treasuryMonth });
                const { ok, unauthorized, json } = await this.apiRequest('/api/v1/budget/overview?' + params.toString());
                if (unauthorized) return;
                if (!ok) {
                    this.notify(json.message || 'Gagal memuat data pagu anggaran.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.inKindEntries = data.in_kind_entries || [];
                this.inKindSummary = data.in_kind_summary || { total_estimated: 0, count: 0, by_item: {}, by_position: {} };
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
                this.expensePosList = this.posList.filter(p => p.type !== 'income');
                this.budgetItemsFlat = (data.budget_items_flat || []).filter(i => i.type !== 'income');
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat pagu anggaran.', 'error');
            } finally {
                this.loading = false;
            }
        },

        async movePosition(pos, delta) {
            const idx = this.expensePosList.findIndex(p => p.id === pos.id);
            const targetIdx = idx + delta;
            if (idx < 0 || targetIdx < 0 || targetIdx >= this.expensePosList.length || !this.plan?.id) return;

            const reordered = [...this.expensePosList];
            const [moved] = reordered.splice(idx, 1);
            reordered.splice(targetIdx, 0, moved);
            this.expensePosList = reordered;

            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/plans/${this.plan.id}/positions/reorder`, {
                    method: 'POST',
                    body: JSON.stringify({ order: reordered.map(p => p.id) })
                });
                if (!ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Gagal menyimpan urutan Pos Anggaran.', 'error');
                }
            });
        },

        async movePositionItem(pos, sub, delta) {
            const items = pos.items || [];
            const idx = items.findIndex(i => i.id === sub.id);
            const targetIdx = idx + delta;
            if (idx < 0 || targetIdx < 0 || targetIdx >= items.length) return;

            const reordered = [...items];
            const [moved] = reordered.splice(idx, 1);
            reordered.splice(targetIdx, 0, moved);
            pos.items = reordered;

            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/positions/${pos.id}/items/reorder`, {
                    method: 'POST',
                    body: JSON.stringify({ order: reordered.map(i => i.id) })
                });
                if (!ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Gagal menyimpan urutan Item Anggaran.', 'error');
                }
            });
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
                    this.notify(json.message || `Item anggaran "${name}" ditambahkan.`);
                } else {
                    this.notify(json.message || 'Gagal menambahkan item anggaran.', 'error');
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
                    this.notify(json.message || 'Gagal menetapkan nominal pagu.', 'error');
                    return;
                }
                this.closeMusyawarahModal();
                await this.loadOverview();
                this.notify(`Pagu "${this.musyawarahForm.itemLabel}" ditetapkan sebesar ${this.formatRupiah(parsedNominal)}.`);
            });
        },

        openAddPosModal() {
            this.posForm = {
                id: null,
                name: '',
                pagu_amount: '',
                origin: 'board_proposal',
                purpose: '',
                is_non_target: false,
                is_locked: false
            };
            this.showPosModal = true;
        },

        openEditPosModal(pos) {
            this.posForm = {
                id: pos.id,
                name: pos.name || '',
                pagu_amount: pos.pagu_amount ?? '',
                origin: pos.origin || 'board_proposal',
                purpose: pos.purpose || '',
                is_non_target: Boolean(pos.is_non_target),
                is_locked: Boolean(pos.is_locked)
            };
            this.showPosModal = true;
        },

        closePosModal() { this.showPosModal = false; },

        async savePositionForm() {
            const name = (this.posForm.name || '').trim();
            if (!name) return;

            await this.runBusyAction(async () => {
                const isEdit = Boolean(this.posForm.id);
                if (!isEdit && !this.plan?.id) return;

                const url = isEdit
                    ? `/api/v1/budget/positions/${this.posForm.id}`
                    : '/api/v1/budget/positions';

                const payload = isEdit
                    ? {
                        name,
                        origin: this.posForm.origin,
                        purpose: (this.posForm.purpose || '').trim() || null,
                        pagu_amount: this.parseOptionalInt(this.posForm.pagu_amount),
                        is_non_target: Boolean(this.posForm.is_non_target)
                    }
                    : {
                        budget_plan_id: this.plan.id,
                        type: 'expense',
                        is_non_target: Boolean(this.posForm.is_non_target),
                        name,
                        purpose: (this.posForm.purpose || '').trim() || null,
                        origin: this.posForm.origin,
                        pagu_amount: this.parseOptionalInt(this.posForm.pagu_amount),
                        suggested_amount: null,
                        sub_items: []
                    };

                const { ok, json } = await this.apiRequest(url, {
                    method: isEdit ? 'PATCH' : 'POST',
                    body: JSON.stringify(payload)
                });
                if (ok) {
                    this.showPosModal = false;
                    await this.loadOverview();
                    this.notify(json.message || (isEdit ? `Pos Anggaran "${name}" diperbarui.` : `Pos Anggaran "${name}" ditambahkan.`));
                } else {
                    this.notify(json.message || 'Gagal menyimpan pos anggaran.', 'error');
                }
            });
        },

        async deletePosition(pos) {
            if (!confirm(`Hapus Pos Anggaran "${pos.name}" beserta item di dalamnya (jika kosong)?`)) return;
            await this.runBusyAction(async () => {
                const { ok, json } = await this.apiRequest(`/api/v1/budget/positions/${pos.id}`, {
                    method: 'DELETE'
                });
                if (ok) {
                    await this.loadOverview();
                    this.notify(json.message || `Pos Anggaran "${pos.name}" dihapus.`);
                } else {
                    this.notify(json.message || `Pos Anggaran "${pos.name}" tidak dapat dihapus.`, 'error');
                }
            });
        },

        openItemModal() {
            const defaultPosId = this.itemFilterPosId || (this.expensePosList[0]?.id ? String(this.expensePosList[0].id) : '');
            this.itemForm = { id: null, budget_position_id: defaultPosId, name: '', note: '', amount: '', suggested_amount: '', is_locked: false };
            this.showItemModal = true;
        },

        openEditItemModal(row) {
            this.itemForm = {
                id: row.id,
                budget_position_id: String(row.budget_position_id),
                name: row.name || '',
                note: row.note || '',
                amount: row.amount ?? '',
                suggested_amount: row.suggested_amount ?? '',
                is_locked: Boolean(row.is_locked)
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

                const payload = {
                    name,
                    note: (this.itemForm.note || '').trim() || null,
                    amount: this.parseOptionalInt(this.itemForm.amount),
                    suggested_amount: this.parseOptionalInt(this.itemForm.suggested_amount)
                };

                const { ok, json } = await this.apiRequest(url, {
                    method: isEdit ? 'PATCH' : 'POST',
                    body: JSON.stringify(payload)
                });
                if (ok) {
                    this.showItemModal = false;
                    await this.loadOverview();
                    this.notify(json.message || (isEdit ? 'Item anggaran diperbarui.' : 'Item anggaran ditambahkan.'));
                } else {
                    this.notify(json.message || 'Gagal menyimpan item anggaran.', 'error');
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
                    this.notify(json.message || `Item anggaran "${row.name}" dihapus.`);
                } else {
                    const matched = this.budgetItemsFlat.find(i => Number(i.budget_position_item_id) === Number(row.id));
                    if (matched) {
                        this.blockedLedgerUrl = this.ledgerPageUrl + '&item=' + encodeURIComponent(matched.key);
                    }
                    this.notify(json.message || `Item anggaran "${row.name}" tidak dapat dihapus.`, 'error');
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