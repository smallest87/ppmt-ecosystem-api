@extends('layouts.app')

@section('title', 'Buku Besar — Panel Pengurus PPMT')
@section('subpage_title', 'Buku Besar')
@section('subpage_back_url', '/pengurus/keuangan')

@section('content')
<div x-data="ppmtBudgetLedgerPage()" x-init="init()" class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat buku besar kas...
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
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0]">
                            Kebenaran Tunggal Aliran Kas
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                              :class="permissions.can_manage_budget
                                  ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/40'
                                  : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35'"
                              x-text="permissions.can_manage_budget ? 'Bendahara (CRUD)' : 'Ketua RT / Sekretaris (Read-Only)'"></span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Buku Besar Kas
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Catat mutasi kas masuk &amp; keluar langsung di tabel Buku Besar. Tautan pos pagu bersifat opsional untuk memantau pos rutin/akumulasi ke perancangan pagu.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a :href="planningPageUrl"
                       class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold transition">
                        &larr; Perancangan Pagu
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
                        <span>1. Perancangan Pagu</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 dark:bg-[#322E28]"
                              x-text="posList.length + ' Pos'"></span>
                    </a>

                    <a :href="ledgerPageUrl"
                       aria-current="page"
                       class="px-4 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-2 bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs">
                        <span>2. Buku Besar</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-100 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E]"
                              x-text="enrichedLedgerRows.length + ' Mutasi'"></span>
                    </a>
                </nav>

                <div class="flex items-center gap-2">
                    <label class="text-xs text-slate-500 dark:text-[#B5ADA0] font-semibold">Periode:</label>
                    <input type="month"
                           x-model="treasuryMonth"
                           @change="onMonthChange()"
                           class="rounded-xl border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold">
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

        <!-- Ringkasan Aliran Kas Buku Besar -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Kartu Saldo Awal Periode -->
                <div @click="openOpeningBalanceModal()"
                     :class="permissions.can_manage_budget ? 'cursor-pointer hover:border-emerald-500/80 transition' : ''"
                     class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[11px] text-emerald-300 font-semibold">Saldo Awal Periode</div>
                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold"
                              :class="openingBalanceMeta.mode === 'manual'
                                  ? 'bg-amber-400/20 text-amber-200 border border-amber-300/40'
                                  : 'bg-emerald-800 text-emerald-200'"
                              x-text="openingBalanceMeta.mode === 'manual' ? 'Input Manual' : 'Otomatis Sistem'"></span>
                    </div>
                    <div class="text-lg sm:text-xl font-extrabold text-white font-mono tabular-nums"
                         x-text="formatRupiah(openingBalance)"></div>
                    <div class="text-[11px] text-emerald-200/80">
                        <template x-if="openingBalanceMeta.mode === 'manual'">
                            <span x-text="'Sistem: ' + formatRupiah(openingBalanceMeta.systemCalculated) + ' • Klik untuk detail'"></span>
                        </template>
                        <template x-if="openingBalanceMeta.mode !== 'manual'">
                            <span x-text="permissions.can_manage_budget ? 'Periode ' + treasuryMonth + ' • Klik untuk atur' : 'Periode ' + treasuryMonth"></span>
                        </template>
                    </div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Total Kas Masuk</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(cashFlowSummary.totalIncome)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5" x-text="cashFlowSummary.incomeCount + ' transaksi masuk'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Total Kas Keluar</div>
                    <div class="text-lg sm:text-xl font-extrabold text-rose-300 mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(cashFlowSummary.totalExpense)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5"
                         x-text="nonPaguCount + ' baris tanpa tautan pagu'"></div>
                </div>

                <div class="bg-emerald-900/70 rounded-xl p-4 border border-emerald-800">
                    <div class="text-[11px] text-emerald-300 font-semibold">Saldo Kas Akhir</div>
                    <div class="text-lg sm:text-xl font-extrabold text-white mt-1 font-mono tabular-nums"
                         x-text="formatRupiah(cashFlowSummary.closingBalance)"></div>
                    <div class="text-[11px] text-emerald-200/80 mt-0.5">Saldo berjalan mutasi kas</div>
                </div>
            </div>
        </section>

        <!-- Tabel Buku Besar Terintegrasi (Dengan Inline Quick-Add Row) -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 px-4 py-3.5 sm:px-5 border-b border-slate-200 dark:border-[#38332C]">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tabel Buku Besar</h2>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                        Klik baris mutasi untuk melihat detail bukti &amp; mengedit transaksi, atau tambah transaksi langsung di baris paling bawah tabel.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 shrink-0">
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari uraian / no. bukti / pos..."
                           class="w-full sm:w-52 rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">

                    <select x-model="filterType"
                            class="w-full sm:w-36 rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold">
                        <option value="">Semua Arus Kas</option>
                        <option value="income">Kas Masuk</option>
                        <option value="expense">Kas Keluar</option>
                    </select>

                    <select x-model="filterPaguMode"
                            class="w-full sm:w-44 rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold">
                        <option value="">Semua Tautan Pagu</option>
                        <option value="linked">Tertaut Pos Pagu</option>
                        <option value="non_pagu">Non-Pagu (Akumulasi)</option>
                    </select>
                </div>
            </div>

            <!-- Datalist Pos / Kategori Kas -->
            <datalist id="ledger-cash-categories">
                <template x-for="cat in availableCashCategories" :key="cat">
                    <option :value="cat"></option>
                </template>
            </datalist>

            <!-- Tampilan Desktop 8 Kolom -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/90 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-2.5 pl-4 pr-3 whitespace-nowrap">TANGGAL</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">NO. BUKTI / REF</th>
                            <th class="py-2.5 px-3 min-w-[230px]">URAIAN TRANSAKSI</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">POS / KATEGORI KAS</th>
                            <th class="py-2.5 px-3.5 text-right whitespace-nowrap w-28">KAS MASUK</th>
                            <th class="py-2.5 px-3.5 text-right whitespace-nowrap w-28">KAS KELUAR</th>
                            <th class="py-2.5 px-3.5 text-right whitespace-nowrap w-32">SALDO</th>
                            <th class="py-2.5 pl-5 pr-4 whitespace-nowrap border-l border-slate-200/70 dark:border-[#38332C]/70">STATUS / BUKTI</th>
                        </tr>
                    </thead>

                    <tbody x-show="displayedLedgerRows.length === 0 && !isAddingRow">
                        <tr>
                            <td colspan="8" class="py-8 px-4 text-center space-y-1">
                                <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Mutasi Buku Besar</div>
                                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                                    Klik tombol <strong>+ Klik di sini untuk menambah transaksi</strong> di bawah untuk mulai mencatat.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <tbody x-show="displayedLedgerRows.length > 0" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="row in displayedLedgerRows" :key="row.id">
                            <tr @click="openEntryDetail(row)"
                                class="align-middle hover:bg-slate-50/70 dark:hover:bg-[#26231F]/40 cursor-pointer transition">
                                <td class="py-2.5 pl-4 pr-3 whitespace-nowrap font-semibold text-slate-800 dark:text-[#EAE4D7]"
                                    x-text="formatDateTimeLabel(row.realized_at)"></td>

                                <td class="py-2.5 px-3 whitespace-nowrap font-mono tabular-nums text-[11px] text-slate-600 dark:text-[#B5ADA0]"
                                    x-text="row.reference_code"></td>

                                <td class="py-2.5 px-3 space-y-1">
                                    <div class="font-medium text-slate-800 dark:text-[#EAE4D7]" x-text="row.description"></div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span x-show="row.pagu_label"
                                              class="py-0 text-[10px] dark:bg-[#242C1A] text-slate-500 dark:text-[#C5DC9E]"
                                              x-text="'Pagu: ' + row.pagu_label"></span>
                                        <span x-show="!row.pagu_label"
                                              class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200/80 dark:border-[#E6B85C]/30">
                                            Non-Pagu
                                        </span>
                                        <span x-show="row.mandate_holder"
                                              class="text-[10px] text-slate-500 dark:text-[#9E9587]"
                                              x-text="'• Mandat: ' + row.mandate_holder"></span>
                                    </div>
                                </td>

                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/80 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0]"
                                          x-text="row.cash_category"></span>
                                </td>

                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs font-semibold text-emerald-700 dark:text-[#9CB576]"
                                    x-text="row.type === 'income' ? formatRupiah(row.amount) : '—'"></td>

                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs font-semibold text-rose-600 dark:text-rose-400"
                                    x-text="row.type === 'expense' ? formatRupiah(row.amount) : '—'"></td>

                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-xs font-bold text-slate-900 dark:text-[#F3EFE6]"
                                    x-text="formatRupiah(row.running_balance)"></td>

                                <td class="py-2.5 pl-5 pr-4 whitespace-nowrap border-l border-slate-100 dark:border-[#322E28]">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="row.proof_status === 'verified'
                                              ? 'bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]'
                                              : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200/80 dark:border-[#E6B85C]/35'"
                                          x-text="row.proof_status === 'verified' ? 'Bukti Lengkap' : 'Perlu Bukti'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>

                    <!-- Baris Input Inline & Tombol Dashed-Line di Paling Bawah -->
                    <tbody x-show="permissions.can_manage_budget"
                           class="border-t border-slate-200 dark:border-[#38332C] bg-white/80 dark:bg-[#1D1B18]/80">

                        <!-- State 1: Kotak Dashed-Line Pemicu Tambah Transaksi -->
                        <tr x-show="!isAddingRow">
                            <td colspan="8" class="py-2.5 pl-4 pr-4">
                                <button type="button"
                                        @click="startAddRow()"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] hover:border-emerald-600 dark:hover:border-[#9CB576] hover:bg-emerald-50/50 dark:hover:bg-[#242C1A]/50 text-[11px] font-semibold text-slate-500 dark:text-[#B5ADA0] hover:text-emerald-800 dark:hover:text-[#C5DC9E] transition cursor-pointer">
                                    <span>+ Klik di sini untuk menambah transaksi</span>
                                </button>
                            </td>
                        </tr>

                        <!-- State 2: Kotak Input di Tiap Kolom -->
                        <tr x-show="isAddingRow"
                            x-cloak
                            @keydown.escape.prevent="cancelAddRow()"
                            class="align-top bg-emerald-50/35 dark:bg-[#242C1A]/25">
                            <td class="py-2.5 pl-4 pr-2 whitespace-nowrap">
                                <input type="datetime-local"
                                       x-model="newRowForm.realized_at"
                                       :disabled="busy"
                                       aria-label="Tanggal transaksi"
                                       class="w-40 rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] py-1 px-2">
                            </td>

                            <td class="py-2.5 px-2 whitespace-nowrap">
                                <input type="text"
                                       x-model="newRowForm.reference_code"
                                       :disabled="busy"
                                       placeholder="No. Bukti..."
                                       aria-label="Nomor bukti atau referensi"
                                       class="w-28 rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] font-mono py-1 px-2">
                            </td>

                            <td class="py-2.5 px-2 space-y-1">
                                <input type="text"
                                       x-model="newRowForm.description"
                                       :disabled="busy"
                                       placeholder="Uraian transaksi wajib diisi *"
                                       @keydown.enter.prevent="submitNewRow()"
                                       class="w-full min-w-[200px] rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] py-1 px-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <select x-model="newRowForm.budget_item_key"
                                            :disabled="busy"
                                            aria-label="Tautan pos pagu opsional"
                                            class="max-w-[200px] rounded-lg border-slate-200 dark:border-[#322E28] dark:bg-[#23201C] dark:text-[#B5ADA0] text-[10px] py-0.5 px-2">
                                        <option value="">Tautan Pagu: Non-Pagu</option>
                                        <template x-for="item in budgetItemsFlat" :key="item.key">
                                            <option :value="item.key"
                                                    x-text="(item.parent_name ? item.parent_name + ' › ' : '') + item.label"></option>
                                        </template>
                                    </select>
                                    <input type="text"
                                           x-model="newRowForm.mandate_holder"
                                           :disabled="busy"
                                           placeholder="Mandat/pelapor (opsional)"
                                           @keydown.enter.prevent="submitNewRow()"
                                           class="flex-1 min-w-[120px] rounded-lg border-slate-200 dark:border-[#322E28] dark:bg-[#23201C] dark:text-[#B5ADA0] text-[10px] py-0.5 px-2">
                                </div>
                            </td>

                            <td class="py-2.5 px-2 whitespace-nowrap">
                                <input type="text"
                                       x-model="newRowForm.cash_category"
                                       :disabled="busy"
                                       list="ledger-cash-categories"
                                       placeholder="Pos/Kategori *"
                                       @keydown.enter.prevent="submitNewRow()"
                                       class="w-32 rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] py-1 px-2">
                            </td>

                            <td class="py-2.5 px-2 whitespace-nowrap">
                                <input type="number"
                                       x-model="newRowForm.income_amount"
                                       @input="onIncomeInput()"
                                       @keydown.enter.prevent="submitNewRow()"
                                       :disabled="busy"
                                       min="0"
                                       step="100"
                                       placeholder="0"
                                       aria-label="Kas Masuk"
                                       class="w-24 text-right rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-emerald-700 dark:text-[#9CB576] font-mono tabular-nums text-[11px] font-bold py-1 px-2">
                            </td>

                            <td class="py-2.5 px-2 whitespace-nowrap">
                                <input type="number"
                                       x-model="newRowForm.expense_amount"
                                       @input="onExpenseInput()"
                                       @keydown.enter.prevent="submitNewRow()"
                                       :disabled="busy"
                                       min="0"
                                       step="100"
                                       placeholder="0"
                                       aria-label="Kas Keluar"
                                       class="w-24 text-right rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-rose-600 dark:text-rose-400 font-mono tabular-nums text-[11px] font-bold py-1 px-2">
                            </td>

                            <td class="py-2.5 px-3.5 text-right whitespace-nowrap font-mono tabular-nums text-[11px] font-bold text-slate-600 dark:text-[#B5ADA0]"
                                x-text="formatRupiah(previewNewRowBalance)"></td>

                            <td class="py-2.5 pl-4 pr-4 whitespace-nowrap border-l border-slate-200/70 dark:border-[#38332C]/70 space-y-1.5">
                                <select x-model="newRowForm.proof_status"
                                        :disabled="busy"
                                        aria-label="Status bukti"
                                        class="w-full rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[10px] font-semibold py-1 px-1.5">
                                    <option value="verified">Bukti Lengkap</option>
                                    <option value="pending_proof">Perlu Bukti</option>
                                </select>

                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="submitNewRow()"
                                            :disabled="busy || !isNewRowValid"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 dark:disabled:bg-[#322E28] disabled:text-slate-500 text-white text-[10px] font-bold transition cursor-pointer disabled:cursor-not-allowed">
                                        Simpan
                                    </button>
                                    <button type="button"
                                            @click="cancelAddRow()"
                                            :disabled="busy"
                                            class="px-2 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] text-[10px] font-semibold text-slate-600 dark:text-[#B5ADA0] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                        Batal
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>

                    <tfoot x-show="displayedLedgerRows.length > 0">
                        <tr class="bg-slate-100/95 dark:bg-[#26231F] border-t-2 border-slate-300 dark:border-[#38332C] font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            <td colspan="4" class="py-2.5 pl-4 pr-3 text-[11px] uppercase tracking-wider">
                                RINGKASAN MUTASI TAMPIL (<span x-text="displayedLedgerRows.length"></span> BARIS) &bull; SALDO AKHIR PERIODE
                            </td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-emerald-700 dark:text-[#9CB576]"
                                x-text="formatRupiah(displayedTotals.income)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap text-rose-600 dark:text-rose-400"
                                x-text="formatRupiah(displayedTotals.expense)"></td>
                            <td class="py-2.5 px-3.5 text-right font-mono tabular-nums text-xs sm:text-sm whitespace-nowrap"
                                x-text="formatRupiah(cashFlowSummary.closingBalance)"></td>
                            <td class="py-2.5 pl-5 pr-4 text-right whitespace-nowrap border-l border-slate-200/80 dark:border-[#38332C]">
                                <a :href="planningPageUrl"
                                   class="text-xs font-bold text-emerald-700 dark:text-[#9CB576] hover:underline">
                                    Evaluasi Pagu &rarr;
                                </a>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tampilan Mobile Ala Financisto -->
            <div class="md:hidden divide-y divide-slate-100 dark:divide-[#322E28] text-xs">
                <div x-show="displayedLedgerRows.length === 0 && !isAddingRow" class="py-8 px-4 text-center space-y-1">
                    <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Mutasi Buku Besar</div>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Klik tombol <strong>+ Klik di sini untuk menambah transaksi</strong> di bawah untuk mulai mencatat.
                    </p>
                </div>

                <div x-show="displayedLedgerRows.length > 0"
                     class="bg-slate-50/90 dark:bg-[#26231F]/60 px-4 py-2 flex items-center justify-between gap-2 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                    <span>MUTASI</span>
                    <span>NOMINAL / SALDO</span>
                </div>

                <template x-for="row in displayedLedgerRows" :key="'mob-row-' + row.id">
                    <div class="bg-white dark:bg-[#1D1B18]">
                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                            <button type="button"
                                    @click="toggleMobileRow(row.id)"
                                    class="flex items-start gap-2.5 text-left min-w-0 flex-1 cursor-pointer">
                                <span class="text-slate-400 dark:text-[#8E8577] font-mono text-[11px] shrink-0 mt-0.5 w-3 text-center"
                                      x-text="expandedMobileRows[row.id] ? 'v' : '>'"></span>
                                <span class="min-w-0 space-y-0.5">
                                    <span class="block font-semibold text-slate-800 dark:text-[#EAE4D7] leading-snug"
                                          x-text="row.description"></span>
                                    <span class="block text-[10px] text-slate-500 dark:text-[#9E9587] truncate"
                                          x-text="formatDateTimeLabel(row.realized_at) + ' • ' + row.cash_category"></span>
                                </span>
                            </button>

                            <button type="button"
                                    @click="openEntryDetail(row)"
                                    class="text-right shrink-0 cursor-pointer flex flex-col items-end leading-none gap-0.5 pl-1">
                                <span class="inline-flex items-center justify-end opacity-85"
                                      :class="row.type === 'income'
                                          ? 'text-emerald-700 dark:text-[#9CB576]'
                                          : 'text-rose-600 dark:text-rose-400'">
                                    <svg x-show="row.type === 'income'"
                                         class="w-2.5 h-2.5 shrink-0"
                                         viewBox="0 0 16 16"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="2"
                                         stroke-linecap="round"
                                         stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M13 3L3 13" />
                                        <path d="M10.5 13H3V5.5" />
                                    </svg>
                                    <svg x-show="row.type !== 'income'"
                                         class="w-2.5 h-2.5 shrink-0"
                                         viewBox="0 0 16 16"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="2"
                                         stroke-linecap="round"
                                         stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M3 13L13 3" />
                                        <path d="M5.5 3H13V10.5" />
                                    </svg>
                                </span>
                                <span class="font-mono tabular-nums text-[12px] font-bold whitespace-nowrap tracking-tight leading-tight"
                                      :class="row.type === 'income'
                                          ? 'text-emerald-700 dark:text-[#9CB576]'
                                          : 'text-rose-600 dark:text-rose-400'"
                                      x-text="(row.type === 'income' ? '+' : '-') + formatRupiah(row.amount)"></span>
                                <span class="font-mono tabular-nums text-[10px] font-medium text-slate-500 dark:text-[#9E9587] whitespace-nowrap leading-tight"
                                      x-text="formatRupiah(row.running_balance)"></span>
                            </button>
                        </div>

                        <div x-show="expandedMobileRows[row.id]"
                             x-cloak
                             class="px-4 pb-3 pt-1.5 ml-4 border-l-2 border-slate-200 dark:border-[#38332C] bg-slate-50/60 dark:bg-[#23201C]/60 space-y-2 text-[11px]">
                            <div class="grid grid-cols-3 gap-2 font-mono tabular-nums">
                                <div>
                                    <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Kas Masuk</div>
                                    <div class="text-emerald-700 dark:text-[#9CB576] font-semibold"
                                         x-text="row.type === 'income' ? formatRupiah(row.amount) : '—'"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Kas Keluar</div>
                                    <div class="text-rose-600 dark:text-rose-400 font-semibold"
                                         x-text="row.type === 'expense' ? formatRupiah(row.amount) : '—'"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-400 dark:text-[#9E9587] font-sans">Saldo</div>
                                    <div class="font-bold text-slate-900 dark:text-[#F3EFE6]"
                                         x-text="formatRupiah(row.running_balance)"></div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-[10px]">
                                <span class="font-mono text-slate-500 dark:text-[#9E9587]" x-text="'Ref: ' + row.reference_code"></span>
                                <span class="px-2 py-0.5 rounded-full font-semibold"
                                      :class="row.pagu_label
                                          ? 'bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]'
                                          : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A]'"
                                      x-text="row.pagu_label ? ('Pagu: ' + row.pagu_label) : 'Non-Pagu'"></span>
                                <button type="button"
                                        @click="openEntryDetail(row)"
                                        class="font-bold text-emerald-700 dark:text-[#9CB576] underline cursor-pointer">
                                    Detail / Edit
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Tombol Dashed-Line & Form Inline Mobile -->
                <div x-show="permissions.can_manage_budget" class="p-4 bg-white/80 dark:bg-[#1D1B18]/80 space-y-3">
                    <template x-if="!isAddingRow">
                        <button type="button"
                                @click="startAddRow()"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg border border-dashed border-slate-300 dark:border-[#4A4339] hover:border-emerald-600 dark:hover:border-[#9CB576] text-[11px] font-semibold text-slate-500 dark:text-[#B5ADA0] cursor-pointer">
                            <span>+ Klik di sini untuk menambah transaksi</span>
                        </button>
                    </template>

                    <template x-if="isAddingRow">
                        <div class="space-y-2.5 p-3 rounded-xl border border-dashed border-emerald-500/60 bg-emerald-50/30 dark:bg-[#242C1A]/20">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="datetime-local"
                                       x-model="newRowForm.realized_at"
                                       class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] py-1 px-2">
                                <input type="text"
                                       x-model="newRowForm.reference_code"
                                       placeholder="No. Bukti (Opsional)"
                                       class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-[11px] font-mono py-1 px-2">
                            </div>

                            <input type="text"
                                   x-model="newRowForm.description"
                                   placeholder="Uraian transaksi wajib diisi *"
                                   class="w-full rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">

                            <div class="grid grid-cols-2 gap-2">
                                <input type="text"
                                       x-model="newRowForm.cash_category"
                                       list="ledger-cash-categories"
                                       placeholder="Pos / Kategori Kas *"
                                       class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                                <select x-model="newRowForm.budget_item_key"
                                        class="rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2">
                                    <option value="">Non-Pagu</option>
                                    <template x-for="item in budgetItemsFlat" :key="'mob-opt-' + item.key">
                                        <option :value="item.key" x-text="item.label"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] text-slate-500 mb-0.5">Kas Masuk (Rp)</label>
                                    <input type="number"
                                           x-model="newRowForm.income_amount"
                                           @input="onIncomeInput()"
                                           min="0"
                                           step="100"
                                           placeholder="0"
                                           class="w-full text-right rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-emerald-700 dark:text-[#9CB576] font-mono text-xs font-bold py-1.5 px-2">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-500 mb-0.5">Kas Keluar (Rp)</label>
                                    <input type="number"
                                           x-model="newRowForm.expense_amount"
                                           @input="onExpenseInput()"
                                           min="0"
                                           step="100"
                                           placeholder="0"
                                           class="w-full text-right rounded-lg border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-rose-600 dark:text-rose-400 font-mono text-xs font-bold py-1.5 px-2">
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <span class="text-[10px] text-slate-500 dark:text-[#9E9587]"
                                      x-text="isNewRowValid ? 'Siap disimpan' : 'Lengkapi uraian, pos kas & nominal'"></span>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            @click="cancelAddRow()"
                                            class="px-3 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] text-[11px] font-semibold cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button"
                                            @click="submitNewRow()"
                                            :disabled="busy || !isNewRowValid"
                                            class="px-3.5 py-1 rounded-lg bg-emerald-700 disabled:bg-slate-300 dark:disabled:bg-[#322E28] disabled:text-slate-500 text-white text-[11px] font-bold cursor-pointer disabled:cursor-not-allowed">
                                        Simpan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="displayedLedgerRows.length > 0"
                     class="bg-slate-100/95 dark:bg-[#26231F] px-4 py-3 space-y-1.5 text-xs font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                    <div class="flex items-center justify-between text-emerald-700 dark:text-[#9CB576]">
                        <span class="text-[11px] uppercase">TOTAL KAS MASUK (TAMPIL)</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(displayedTotals.income)"></span>
                    </div>
                    <div class="flex items-center justify-between text-rose-600 dark:text-rose-400">
                        <span class="text-[11px] uppercase">TOTAL KAS KELUAR (TAMPIL)</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(displayedTotals.expense)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] uppercase">SALDO KAS AKHIR PERIODE</span>
                        <span class="font-mono tabular-nums" x-text="formatRupiah(cashFlowSummary.closingBalance)"></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Modal Atur Saldo Awal Periode -->
        <div x-show="showOpeningBalanceModal"
             x-cloak
             @click.self="closeOpeningBalanceModal()"
             @keydown.escape.prevent="closeOpeningBalanceModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white dark:bg-[#1D1B18] rounded-3xl max-w-md w-full p-6 border border-slate-200 dark:border-[#38332C] shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-[#9CB576]">
                            Rekonsiliasi Saldo Awal
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                            Atur Saldo Awal Periode <span x-text="treasuryMonth"></span>
                        </h3>
                    </div>
                    <button type="button"
                            @click="closeOpeningBalanceModal()"
                            class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-sm font-bold cursor-pointer">✕</button>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F] text-xs flex items-center justify-between">
                    <span class="text-slate-600 dark:text-[#B5ADA0]">Hitungan Sistem (Carry-Over):</span>
                    <span class="font-mono font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                          x-text="formatRupiah(openingBalanceMeta.systemCalculated)"></span>
                </div>

                <div class="space-y-2 text-xs">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-[#38332C] cursor-pointer">
                        <input type="radio" value="auto" x-model="openingForm.mode" class="text-emerald-700 focus:ring-emerald-600">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-[#F3EFE6]">Ikuti Hitungan Sistem</div>
                            <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Otomatis dari saldo akhir periode sebelumnya</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-[#38332C] cursor-pointer">
                        <input type="radio" value="manual" x-model="openingForm.mode" class="text-emerald-700 focus:ring-emerald-600">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-[#F3EFE6]">Input Manual (Penyesuaian Teraudit)</div>
                            <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Wajib menyertakan alasan &amp; dasar rujukan</div>
                        </div>
                    </label>
                </div>

                <div x-show="openingForm.mode === 'manual'" class="space-y-3 text-xs">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nominal Saldo Awal Manual (Rp) *</label>
                        <input type="number"
                               x-model="openingForm.manualAmount"
                               step="100"
                               class="w-full text-right rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] font-mono font-bold text-sm py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Alasan / Dasar Rujukan *</label>
                        <textarea x-model="openingForm.note"
                                  rows="2"
                                  placeholder="Contoh: Serah terima kas fisik sesuai BA No. 02..."
                                  class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-2 px-3"></textarea>
                    </div>
                </div>

                <div x-show="openingBalanceMeta.note" class="text-[11px] text-slate-500 dark:text-[#9E9587] italic">
                    Catatan aktif: <span x-text="openingBalanceMeta.note"></span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-[#322E28]">
                    <button type="button"
                            @click="closeOpeningBalanceModal()"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-xs font-bold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                        Batal
                    </button>
                    <button type="button"
                            @click="saveOpeningBalance()"
                            :disabled="busy || (openingForm.mode === 'manual' && !(openingForm.note || '').trim())"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 dark:disabled:bg-[#322E28] disabled:text-slate-500 text-white text-xs font-extrabold cursor-pointer disabled:cursor-not-allowed">
                        Terapkan
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Detail, Edit & Hapus Aman -->
        <div x-show="selectedEntry"
             x-cloak
             @click.self="closeEntryModal()"
             @keydown.escape.prevent="closeEntryModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="bg-white dark:bg-[#1D1B18] rounded-3xl max-w-lg w-full p-6 sm:p-7 border border-slate-200 dark:border-[#38332C] shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3">
                    <div>
                        <div class="text-[11px] font-mono tabular-nums text-slate-500 dark:text-[#9E9587]"
                             x-text="(selectedEntry?.reference_code || '') + ' • ' + formatDateTimeLabel(selectedEntry?.realized_at)"></div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                            x-text="isEditingEntry ? 'Edit Transaksi Buku Besar' : selectedEntry?.description"></h3>
                    </div>
                    <button type="button"
                            @click="closeEntryModal()"
                            class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-sm font-bold cursor-pointer">✕</button>
                </div>

                <!-- Mode Lihat Detail -->
                <template x-if="!isEditingEntry">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F]">
                                <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Pos / Kategori Kas</div>
                                <div class="font-bold text-slate-800 dark:text-[#EAE4D7] mt-0.5"
                                     x-text="selectedEntry?.cash_category"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F]">
                                <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Tautan Pos Pagu</div>
                                <div class="font-bold text-slate-800 dark:text-[#EAE4D7] mt-0.5"
                                     x-text="selectedEntry?.pagu_label || 'Non-Pagu (Akumulasi)'"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F]">
                                <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Pelapor / Mandat Lapangan</div>
                                <div class="font-bold text-slate-800 dark:text-[#EAE4D7] mt-0.5"
                                     x-text="selectedEntry?.mandate_holder || 'Bendahara / Langsung'"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F]">
                                <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Saldo Berjalan</div>
                                <div class="font-bold text-slate-800 dark:text-[#EAE4D7] mt-0.5 font-mono tabular-nums"
                                     x-text="formatRupiah(selectedEntry?.running_balance)"></div>
                            </div>

                            <div class="col-span-2 p-3 rounded-xl bg-slate-50 dark:bg-[#26231F] space-y-1">
                                <div class="text-[10px] text-slate-500 dark:text-[#9E9587]">Catatan Evaluasi &amp; Bukti</div>
                                <p class="text-slate-700 dark:text-[#EAE4D7]"
                                   x-text="selectedEntry?.entry_note"></p>
                            </div>
                        </div>

                        <!-- Konfirmasi Inline Hapus Aman (Soft-Delete) -->
                        <div x-show="confirmDeleteEntry"
                             x-cloak
                             class="p-3.5 rounded-2xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/90 dark:bg-rose-950/30 space-y-2.5 text-xs">
                            <div class="font-extrabold text-rose-800 dark:text-rose-300">
                                Konfirmasi Hapus Transaksi
                            </div>
                            <p class="text-rose-700 dark:text-rose-200/90 leading-relaxed">
                                Baris <strong class="font-mono" x-text="selectedEntry?.reference_code"></strong> —
                                <strong x-text="selectedEntry?.description"></strong>
                                (<strong class="font-mono" x-text="formatRupiah(selectedEntry?.amount)"></strong>)
                                akan diarsipkan (soft-delete) dari daftar aktif dan saldo berjalan dihitung ulang.
                            </p>
                            <div class="flex items-center justify-end gap-2">
                                <button type="button"
                                        @click="confirmDeleteEntry = false"
                                        class="px-3 py-1.5 rounded-lg border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 font-bold cursor-pointer">
                                    Batal
                                </button>
                                <button type="button"
                                        @click="deleteEntry()"
                                        :disabled="busy"
                                        class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white font-extrabold cursor-pointer">
                                    Ya, Hapus
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-[#322E28]">
                            <div class="flex items-center gap-2">
                                <button x-show="permissions.can_manage_budget"
                                        type="button"
                                        @click="startEditEntry()"
                                        class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition cursor-pointer">
                                    Edit Transaksi
                                </button>
                                <button x-show="permissions.can_manage_budget && !confirmDeleteEntry"
                                        type="button"
                                        @click="confirmDeleteEntry = true"
                                        class="px-3.5 py-2 rounded-xl border border-rose-200 dark:border-rose-900/60 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-rose-600 dark:text-rose-400 text-xs font-bold transition cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                            <button type="button"
                                    @click="closeEntryModal()"
                                    class="px-5 py-2 rounded-xl bg-slate-900 dark:bg-[#26231F] text-white dark:text-[#F3EFE6] text-xs font-extrabold cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>

                <!-- Mode Edit Transaksi -->
                <template x-if="isEditingEntry">
                    <form @submit.prevent="submitEditEntry()" class="space-y-3 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Tanggal &amp; Waktu *</label>
                                <input type="datetime-local"
                                       x-model="editRowForm.realized_at"
                                       :disabled="busy"
                                       class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">No. Bukti / Ref</label>
                                <input type="text"
                                       x-model="editRowForm.reference_code"
                                       :disabled="busy"
                                       placeholder="No. Bukti..."
                                       class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-mono py-1.5 px-2.5">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Uraian Transaksi *</label>
                            <input type="text"
                                   x-model="editRowForm.description"
                                   :disabled="busy"
                                   placeholder="Uraian transaksi wajib diisi *"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Pos / Kategori Kas *</label>
                                <input type="text"
                                       x-model="editRowForm.cash_category"
                                       :disabled="busy"
                                       list="ledger-cash-categories"
                                       placeholder="Pos/Kategori *"
                                       class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Tautan Pos Pagu (Opsional)</label>
                                <select x-model="editRowForm.budget_item_key"
                                        :disabled="busy"
                                        class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                                    <option value="">Non-Pagu</option>
                                    <template x-for="item in budgetItemsFlat" :key="'edit-opt-' + item.key">
                                        <option :value="item.key"
                                                x-text="(item.parent_name ? item.parent_name + ' › ' : '') + item.label"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kas Masuk (Rp)</label>
                                <input type="number"
                                       x-model="editRowForm.income_amount"
                                       @input="onEditIncomeInput()"
                                       :disabled="busy"
                                       min="0"
                                       step="100"
                                       placeholder="0"
                                       class="w-full text-right rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-emerald-700 dark:text-[#9CB576] font-mono tabular-nums text-xs font-bold py-1.5 px-2.5">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kas Keluar (Rp)</label>
                                <input type="number"
                                       x-model="editRowForm.expense_amount"
                                       @input="onEditExpenseInput()"
                                       :disabled="busy"
                                       min="0"
                                       step="100"
                                       placeholder="0"
                                       class="w-full text-right rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] text-rose-600 dark:text-rose-400 font-mono tabular-nums text-xs font-bold py-1.5 px-2.5">
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Status Bukti</label>
                                <select x-model="editRowForm.proof_status"
                                        :disabled="busy"
                                        class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs font-semibold py-1.5 px-2.5">
                                    <option value="verified">Bukti Lengkap</option>
                                    <option value="pending_proof">Perlu Bukti</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Mandat / Pelapor (Opsional)</label>
                            <input type="text"
                                   x-model="editRowForm.mandate_holder"
                                   :disabled="busy"
                                   placeholder="Mandat/pelapor (opsional)"
                                   class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs py-1.5 px-2.5">
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-[#322E28]">
                            <span class="text-[10px] text-slate-500 dark:text-[#9E9587]"
                                  x-text="isEditRowValid ? 'Perubahan siap disimpan' : 'Lengkapi tanggal, uraian, pos kas & nominal masuk/keluar'"></span>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="cancelEditEntry()"
                                        :disabled="busy"
                                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-xs font-bold text-slate-700 dark:text-[#EAE4D7] hover:bg-slate-100 dark:hover:bg-[#26231F] cursor-pointer">
                                    Batal Edit
                                </button>
                                <button type="submit"
                                        :disabled="busy || !isEditRowValid"
                                        class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-300 dark:disabled:bg-[#322E28] disabled:text-slate-500 text-white text-xs font-extrabold transition cursor-pointer disabled:cursor-not-allowed">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </div>
                    </form>
                </template>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtBudgetLedgerPage() {
    const urlParams = new URLSearchParams(window.location.search);
    const initialMonth = urlParams.get('month') || new Date().toISOString().slice(0, 7);
    const initialItemKey = urlParams.get('item') || '';

    const currentLocalDateTime = () => {
        const now = new Date();
        return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    };

    const pad2 = (n) => String(n).padStart(2, '0');

    const toDateTimeLocalInput = (val) => {
        if (!val) return currentLocalDateTime();
        const str = String(val).trim();

        if (/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?$/.test(str)) {
            return str.replace(' ', 'T').slice(0, 16);
        }

        const d = new Date(str);
        if (Number.isNaN(d.getTime())) return currentLocalDateTime();

        return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}T${pad2(d.getHours())}:${pad2(d.getMinutes())}`;
    };

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        busy: false,
        toastMessage: '',
        toastType: 'success',
        treasuryMonth: initialMonth,
        filterType: '',
        filterPaguMode: '',
        searchQuery: '',
        selectedEntry: null,
        isEditingEntry: false,
        confirmDeleteEntry: false,
        expandedMobileRows: {},

        isAddingRow: false,
        newRowForm: {
            realized_at: currentLocalDateTime(),
            reference_code: '',
            description: '',
            mandate_holder: '',
            cash_category: '',
            budget_item_key: initialItemKey,
            income_amount: '',
            expense_amount: '',
            proof_status: 'verified'
        },

        editRowForm: {
            id: null,
            realized_at: currentLocalDateTime(),
            reference_code: '',
            description: '',
            mandate_holder: '',
            cash_category: '',
            budget_item_key: '',
            income_amount: '',
            expense_amount: '',
            proof_status: 'verified'
        },

        openingBalance: 0,
        openingBalanceMeta: {
            mode: 'auto',
            systemCalculated: 0,
            manualAmount: null,
            note: ''
        },
        showOpeningBalanceModal: false,
        openingForm: {
            mode: 'auto',
            manualAmount: 0,
            note: ''
        },

        plan: null,
        posList: [],
        budgetItemsFlat: [],
        ledgerEntries: [],
        permissions: {
            can_manage_budget: false,
            can_establish_budget: false
        },

        get planningPageUrl() {
            return '/pengurus/keuangan/pagu-anggaran?month=' + encodeURIComponent(this.treasuryMonth);
        },

        get ledgerPageUrl() {
            return '/pengurus/keuangan/buku-besar?month=' + encodeURIComponent(this.treasuryMonth);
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

        openOpeningBalanceModal() {
            if (!this.permissions.can_manage_budget) return;
            this.openingForm = {
                mode: this.openingBalanceMeta.mode || 'auto',
                manualAmount: this.openingBalanceMeta.manualAmount ?? this.openingBalance,
                note: this.openingBalanceMeta.note || ''
            };
            this.showOpeningBalanceModal = true;
        },

        closeOpeningBalanceModal() {
            this.showOpeningBalanceModal = false;
        },

        async saveOpeningBalance() {
            if (!this.plan?.id || !this.permissions.can_manage_budget || this.busy) return;

            const mode = this.openingForm.mode;
            const note = (this.openingForm.note || '').trim();
            if (mode === 'manual' && !note) {
                this.notify('Alasan / dasar rujukan wajib diisi untuk saldo awal manual.', 'error');
                return;
            }

            this.busy = true;
            try {
                const { ok, unauthorized, json } = await this.apiRequest(
                    '/api/v1/budget/plans/' + encodeURIComponent(this.plan.id) + '/opening-balance',
                    {
                        method: 'PUT',
                        body: JSON.stringify({
                            mode,
                            manual_amount: mode === 'manual' ? Number(this.openingForm.manualAmount || 0) : null,
                            note: mode === 'manual' ? note : null
                        })
                    }
                );
                if (unauthorized) return;
                if (!ok) {
                    this.notify(json.message || 'Gagal menyimpan saldo awal periode.', 'error');
                    return;
                }
                this.closeOpeningBalanceModal();
                await this.loadOverview();
                this.notify(json.message || 'Saldo awal periode berhasil diperbarui.');
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat menyimpan saldo awal.', 'error');
            } finally {
                this.busy = false;
            }
        },

        validateLedgerForm(form) {
            const hasDate = Boolean((form.realized_at || '').trim());
            const hasDesc = Boolean((form.description || '').trim());
            const hasCat = Boolean((form.cash_category || '').trim());
            const inc = Number(form.income_amount || 0);
            const exp = Number(form.expense_amount || 0);
            const hasValidAmount = (inc > 0 && exp === 0) || (exp > 0 && inc === 0);
            return hasDate && hasDesc && hasCat && hasValidAmount;
        },

        get isNewRowValid() {
            return this.validateLedgerForm(this.newRowForm);
        },

        get isEditRowValid() {
            return this.validateLedgerForm(this.editRowForm);
        },

        get previewNewRowBalance() {
            const base = Number(this.cashFlowSummary.closingBalance || 0);
            const inc = Number(this.newRowForm.income_amount || 0);
            const exp = Number(this.newRowForm.expense_amount || 0);
            return base + inc - exp;
        },

        get availableCashCategories() {
            const set = new Set([
                'Iuran Sampah',
                'Kas Blok',
                'Patungan Kegiatan',
                'Operasional Lingkungan'
            ]);
            this.posList.forEach(p => { if (p.name) set.add(p.name); });
            this.ledgerEntries.forEach(e => {
                if (e.cash_category) set.add(e.cash_category);
                if (e.category_name) set.add(e.category_name);
            });
            return Array.from(set);
        },

        get enrichedLedgerRows() {
            const sortedAsc = [...this.ledgerEntries].sort((a, b) => {
                const diff = new Date(a.realized_at) - new Date(b.realized_at);
                if (diff !== 0) return diff;
                return Number(a.id || 0) - Number(b.id || 0);
            });
            let running = Number(this.openingBalance || 0);

            const rows = sortedAsc.map((entry, idx) => {
                const amt = Number(entry.amount || 0);
                running = entry.type === 'income' ? running + amt : running - amt;

                const matchedItem = this.budgetItemsFlat.find(i =>
                    entry.budget_position_item_id
                        ? Number(i.budget_position_item_id) === Number(entry.budget_position_item_id)
                        : (entry.budget_position_id && !entry.budget_position_item_id && Number(i.budget_position_id) === Number(entry.budget_position_id))
                );

                const paguLabel = matchedItem
                    ? ((matchedItem.parent_name ? matchedItem.parent_name + ' › ' : '') + matchedItem.label)
                    : (entry.pagu_label || '');

                return {
                    ...entry,
                    budget_item_key: matchedItem ? matchedItem.key : '',
                    reference_code: entry.reference_code || entry.ref_code || ('KAS-' + String(entry.id ?? idx + 1).padStart(3, '0')),
                    cash_category: entry.cash_category || entry.category_name || (matchedItem ? matchedItem.label : 'Kas Umum'),
                    mandate_holder: entry.mandate_holder || entry.coordinator_name || '',
                    proof_status: entry.proof_status || 'verified',
                    pagu_label: paguLabel,
                    is_linked_pagu: Boolean(paguLabel),
                    running_balance: running,
                    entry_note: entry.entry_note || (paguLabel
                        ? ('Tertaut ke pos pagu "' + paguLabel + '". Siap dicocokkan dengan nota atau bukti transfer.')
                        : 'Transaksi non-pagu. Tercatat untuk memantau frekuensi & akumulasi sebelum diusulkan ke pagu.')
                };
            });

            return rows.reverse();
        },

        get displayedLedgerRows() {
            return this.enrichedLedgerRows.filter(row => {
                if (this.filterType && row.type !== this.filterType) return false;
                if (this.filterPaguMode === 'linked' && !row.is_linked_pagu) return false;
                if (this.filterPaguMode === 'non_pagu' && row.is_linked_pagu) return false;

                if (this.searchQuery.trim()) {
                    const q = this.searchQuery.trim().toLowerCase();
                    const hay = [
                        row.description,
                        row.reference_code,
                        row.cash_category,
                        row.pagu_label,
                        row.mandate_holder
                    ].join(' ').toLowerCase();
                    if (!hay.includes(q)) return false;
                }

                return true;
            });
        },

        get displayedTotals() {
            let income = 0;
            let expense = 0;
            this.displayedLedgerRows.forEach(r => {
                const amt = Number(r.amount || 0);
                if (r.type === 'income') income += amt;
                else expense += amt;
            });
            return { income, expense };
        },

        get cashFlowSummary() {
            let totalIncome = 0;
            let totalExpense = 0;
            let incomeCount = 0;
            this.ledgerEntries.forEach(e => {
                const amt = Number(e.amount || 0);
                if (e.type === 'income') {
                    totalIncome += amt;
                    incomeCount += 1;
                } else {
                    totalExpense += amt;
                }
            });
            return {
                totalIncome,
                totalExpense,
                incomeCount,
                closingBalance: Number(this.openingBalance || 0) + totalIncome - totalExpense
            };
        },

        get nonPaguCount() {
            return this.enrichedLedgerRows.filter(r => !r.is_linked_pagu).length;
        },

        openEntryDetail(row) {
            this.selectedEntry = row;
            this.isEditingEntry = false;
            this.confirmDeleteEntry = false;
        },

        closeEntryModal() {
            this.selectedEntry = null;
            this.isEditingEntry = false;
            this.confirmDeleteEntry = false;
        },

        async deleteEntry() {
            if (!this.selectedEntry || !this.permissions.can_manage_budget || this.busy) return;
            const targetId = this.selectedEntry.id;
            const label = this.selectedEntry.reference_code || this.selectedEntry.description;

            this.busy = true;
            try {
                const { ok, unauthorized, json } = await this.apiRequest(
                    '/api/v1/budget/ledger/' + encodeURIComponent(targetId),
                    { method: 'DELETE' }
                );
                if (unauthorized) return;
                if (!ok) {
                    this.notify(json.message || 'Gagal menghapus transaksi Buku Besar.', 'error');
                    return;
                }
                this.closeEntryModal();
                await this.loadOverview();
                this.notify(json.message || `Transaksi "${label}" dihapus (soft-delete).`);
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat menghapus transaksi.', 'error');
            } finally {
                this.busy = false;
            }
        },

        startEditEntry() {
            if (!this.selectedEntry) return;
            const row = this.selectedEntry;
            const amt = Number(row.amount || 0);
            this.confirmDeleteEntry = false;
            this.editRowForm = {
                id: row.id,
                realized_at: toDateTimeLocalInput(row.realized_at),
                reference_code: row.reference_code || '',
                description: row.description || '',
                mandate_holder: row.mandate_holder || '',
                cash_category: row.cash_category || '',
                budget_item_key: row.budget_item_key || '',
                income_amount: row.type === 'income' ? amt : '',
                expense_amount: row.type === 'expense' ? amt : '',
                proof_status: row.proof_status || 'verified'
            };
            this.isEditingEntry = true;
        },

        cancelEditEntry() {
            this.isEditingEntry = false;
        },

        onEditIncomeInput() {
            if (Number(this.editRowForm.income_amount || 0) > 0) {
                this.editRowForm.expense_amount = '';
            }
        },

        onEditExpenseInput() {
            if (Number(this.editRowForm.expense_amount || 0) > 0) {
                this.editRowForm.income_amount = '';
            }
        },

        startAddRow() {
            this.newRowForm = {
                realized_at: currentLocalDateTime(),
                reference_code: '',
                description: '',
                mandate_holder: '',
                cash_category: '',
                budget_item_key: initialItemKey,
                income_amount: '',
                expense_amount: '',
                proof_status: 'verified'
            };
            this.isAddingRow = true;
        },

        cancelAddRow() {
            this.isAddingRow = false;
        },

        onIncomeInput() {
            if (Number(this.newRowForm.income_amount || 0) > 0) {
                this.newRowForm.expense_amount = '';
            }
        },

        onExpenseInput() {
            if (Number(this.newRowForm.expense_amount || 0) > 0) {
                this.newRowForm.income_amount = '';
            }
        },

        toggleMobileRow(id) {
            this.expandedMobileRows = {
                ...this.expandedMobileRows,
                [id]: !this.expandedMobileRows[id]
            };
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
                const { ok, unauthorized, json } = await this.apiRequest('/api/v1/budget/overview?' + params.toString());
                if (unauthorized) return;
                if (!ok) {
                    this.notify(json.message || 'Gagal memuat data buku besar.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.posList = data.positions || [];
                this.budgetItemsFlat = data.budget_items_flat || [];
                this.ledgerEntries = data.ledger_entries || [];
                const sysOpening = Number(data.opening_balance ?? 0);
                const meta = data.opening_balance_meta || {};
                this.openingBalance = sysOpening;
                this.openingBalanceMeta = {
                    mode: meta.mode || 'auto',
                    systemCalculated: Number(meta.system_calculated ?? sysOpening),
                    manualAmount: meta.manual_amount ?? null,
                    note: meta.note || ''
                };
                this.permissions = data.permissions || { can_manage_budget: false, can_establish_budget: false };
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memuat buku besar.', 'error');
            } finally {
                this.loading = false;
            }
        },

        resolveBudgetTarget(itemKey) {
            if (!itemKey) return { posId: null, itemId: null };
            const target = this.budgetItemsFlat.find(i => i.key === itemKey);
            if (!target) return { posId: null, itemId: null };
            return {
                posId: target.budget_position_id,
                itemId: target.budget_position_item_id
            };
        },

        async submitNewRow() {
            if (this.busy) return;
            if (!this.isNewRowValid) {
                this.notify('Syarat minimum belum terpenuhi: lengkapi tanggal, uraian transaksi, pos/kategori kas, serta nominal Kas Masuk atau Kas Keluar.', 'error');
                return;
            }

            const inc = Number(this.newRowForm.income_amount || 0);
            const exp = Number(this.newRowForm.expense_amount || 0);
            const type = inc > 0 ? 'income' : 'expense';
            const amount = inc > 0 ? inc : exp;
            const { posId, itemId } = this.resolveBudgetTarget(this.newRowForm.budget_item_key);

            this.busy = true;
            try {
                const { ok, unauthorized, json } = await this.apiRequest('/api/v1/budget/ledger', {
                    method: 'POST',
                    body: JSON.stringify({
                        budget_plan_id: this.plan?.id ?? null,
                        budget_position_id: posId,
                        budget_position_item_id: itemId,
                        type: type,
                        amount: amount,
                        reference_code: (this.newRowForm.reference_code || '').trim() || null,
                        cash_category: (this.newRowForm.cash_category || '').trim(),
                        mandate_holder: (this.newRowForm.mandate_holder || '').trim() || null,
                        proof_status: this.newRowForm.proof_status,
                        description: (this.newRowForm.description || '').trim(),
                        realized_at: this.newRowForm.realized_at
                    })
                });
                if (unauthorized) return;
                if (ok) {
                    this.isAddingRow = false;
                    await this.loadOverview();
                    this.notify(json.message || 'Transaksi berhasil ditambahkan ke Buku Besar.');
                } else {
                    this.notify(json.message || 'Gagal menyimpan transaksi ke Buku Besar.', 'error');
                }
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat menyimpan transaksi.', 'error');
            } finally {
                this.busy = false;
            }
        },

        async submitEditEntry() {
            if (this.busy || !this.editRowForm.id) return;
            if (!this.isEditRowValid) {
                this.notify('Syarat minimum belum terpenuhi: lengkapi tanggal, uraian transaksi, pos/kategori kas, serta nominal Kas Masuk atau Kas Keluar.', 'error');
                return;
            }

            const inc = Number(this.editRowForm.income_amount || 0);
            const exp = Number(this.editRowForm.expense_amount || 0);
            const type = inc > 0 ? 'income' : 'expense';
            const amount = inc > 0 ? inc : exp;
            const { posId, itemId } = this.resolveBudgetTarget(this.editRowForm.budget_item_key);

            this.busy = true;
            try {
                const { ok, unauthorized, json } = await this.apiRequest(
                    '/api/v1/budget/ledger/' + encodeURIComponent(this.editRowForm.id),
                    {
                        method: 'PUT',
                        body: JSON.stringify({
                            budget_plan_id: this.plan?.id ?? null,
                            budget_position_id: posId,
                            budget_position_item_id: itemId,
                            type: type,
                            amount: amount,
                            reference_code: (this.editRowForm.reference_code || '').trim() || null,
                            cash_category: (this.editRowForm.cash_category || '').trim(),
                            mandate_holder: (this.editRowForm.mandate_holder || '').trim() || null,
                            proof_status: this.editRowForm.proof_status,
                            description: (this.editRowForm.description || '').trim(),
                            realized_at: this.editRowForm.realized_at
                        })
                    }
                );
                if (unauthorized) return;
                if (ok) {
                    this.closeEntryModal();
                    await this.loadOverview();
                    this.notify(json.message || 'Perubahan transaksi Buku Besar berhasil disimpan.');
                } else {
                    this.notify(json.message || 'Gagal memperbarui transaksi Buku Besar.', 'error');
                }
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat memperbarui transaksi.', 'error');
            } finally {
                this.busy = false;
            }
        }
    }
}
</script>
@endpush