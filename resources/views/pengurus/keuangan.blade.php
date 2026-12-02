@extends('layouts.app')

@section('title', 'Keuangan & Buku Besar — Panel Pengurus PPMT')
@section('subpage_title', 'Keuangan & Buku Besar')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtTreasuryPanelApi()" x-init="init()" class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat rencana anggaran &amp; buku besar...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Header & Navigasi Tab Utama -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]">
                            /pengurus/keuangan
                        </span>
                        <span :class="plan?.status === 'established'
                                ? 'bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E]'
                                : 'bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35'"
                              class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan via Musyawarah' : 'Draf Rancangan (Menunggu Penetapan)'"></span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Pengelolaan Kategori Pagu &amp; Buku Besar
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Susun kategori anggaran dan rincian itemnya, tetapkan pagu, lalu catat realisasinya di Buku Besar untuk dipantau transparan di <strong>/warga/keuangan</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="/warga/keuangan"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold transition">
                        Pantau Warga &rarr;
                    </a>
                </div>
            </div>

            <!-- Tab Switcher + Periode -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-[#322E28]">
                <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-[#26231F] border border-slate-200/80 dark:border-[#38332C] self-start">
                    <button type="button"
                            @click="activeTab = 'perancangan'"
                            :class="activeTab === 'perancangan'
                                ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs'
                                : 'text-slate-600 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6]'"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer flex items-center gap-2">
                        <span>1. Perancangan &amp; Tabel Terintegrasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 dark:bg-[#322E28]"
                              x-text="posList.length + ' Kategori'"></span>
                    </button>

                    <button type="button"
                            @click="activeTab = 'buku_besar'"
                            :class="activeTab === 'buku_besar'
                                ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs'
                                : 'text-slate-600 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6]'"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer flex items-center gap-2">
                        <span>2. Buku Besar &amp; Realisasi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-100 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E]"
                              x-text="ledgerEntries.length + ' Catatan'"></span>
                    </button>
                </div>

                <div class="text-[11px] text-slate-500 dark:text-[#B5ADA0]">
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
                <button x-show="toastType === 'error' && deleteBlockItemKey"
                        type="button"
                        @click="jumpToLedgerForItem(deleteBlockItemKey)"
                        class="px-2.5 py-1 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer">
                    Lihat di Buku Besar &rarr;
                </button>
                <button type="button"
                        @click="toastMessage = ''; deleteBlockItemKey = ''"
                        class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
            </div>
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
                           @change="loadOverview()"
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

        <!-- =================================================================== -->
        <!-- TAB 1: PERANCANGAN & TABEL TERINTEGRASI                              -->
        <!-- =================================================================== -->
        <div x-show="activeTab === 'perancangan'" class="space-y-6">

            <!-- Section 1: Tabel Anggaran Terintegrasi -->
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-5">

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tabel Anggaran Terintegrasi</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Kategori &amp; rincian item serta pagu ditetapkan melalui musyawarah; realisasi &amp; sisa pagu ter-update otomatis dari Buku Besar.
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
                                class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-extrabold shadow-sm transition cursor-pointer">
                            Tetapkan via Musyawarah
                        </button>
                        <button x-show="permissions.can_establish_budget && plan?.status === 'established'"
                                type="button"
                                @click="reopenPlan()"
                                class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7] text-xs font-bold transition cursor-pointer">
                            Buka Draf Revisi
                        </button>
                    </div>
                </div>

                <!-- Referensi Kategori Periode Sebelumnya -->
                <div x-show="permissions.can_manage_budget && plan?.status !== 'established' && referencePool.length > 0"
                     class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#26231F]/80 border border-slate-200/80 dark:border-[#38332C] space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            Referensi Kategori Periode Sebelumnya (Klik untuk masuk ke tabel)
                        </span>
                        <span class="text-[11px] text-slate-400 dark:text-[#9E9587]"
                              x-text="availableReferencePos.length + ' referensi tersedia'"></span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <template x-for="ref in referencePool" :key="ref.code">
                            <button type="button"
                                    @click="addFromReference(ref)"
                                    :disabled="isReferenceAdded(ref.code) || busy"
                                    :class="isReferenceAdded(ref.code)
                                        ? 'bg-slate-100 dark:bg-[#1D1B18] text-slate-400 dark:text-[#787064] border-slate-200 dark:border-[#322E28] cursor-not-allowed'
                                        : 'bg-white dark:bg-[#1D1B18] hover:border-emerald-500 dark:hover:border-[#9CB576] text-slate-800 dark:text-[#F3EFE6] border-slate-300 dark:border-[#38332C] shadow-2xs cursor-pointer'"
                                    class="px-3 py-2 rounded-xl border text-left transition flex items-center gap-2.5">
                                <span class="text-xs font-bold" x-text="isReferenceAdded(ref.code) ? '✓ ' + ref.name : '+ ' + ref.name"></span>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] font-mono text-[10px] font-semibold text-slate-500 dark:text-[#B5ADA0]"
                                      x-text="'Ref: ' + formatRupiah(ref.suggested_amount)"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Tabel Terintegrasi (Kategori -> Item -> Pagu -> Realisasi -> Sisa -> Dasar Rujukan) -->
                <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                                <th class="py-3 px-4 min-w-[230px]">
                                    <div>Kategori &amp; Rincian Item</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">Keputusan Musyawarah</div>
                                </th>
                                <th class="py-3 px-3 text-right whitespace-nowrap">
                                    <div>Pagu Anggaran (Rp)</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">Penetapan Musyawarah</div>
                                </th>
                                <th class="py-3 px-3 text-right whitespace-nowrap">
                                    <div>Realisasi (Rp)</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">Otomatis Buku Besar</div>
                                </th>
                                <th class="py-3 px-3 text-right whitespace-nowrap">
                                    <div>Sisa Pagu (Rp)</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">Otomatis Sistem</div>
                                </th>
                                <th class="py-3 px-3 min-w-[200px]">
                                    <div>Dasar Rujukan / Ketetapan</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">Aturan &amp; Keputusan</div>
                                </th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>

                        <tbody x-show="posList.length === 0">
                            <tr>
                                <td colspan="6" class="py-10 px-4 text-center space-y-1.5">
                                    <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Belum Ada Kategori Anggaran</div>
                                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                        Tekan <strong>+ Tambah Kategori Baru</strong> untuk membuat kategori dari nol sesuai konteks Anda, atau pilih referensi periode lalu di atas.
                                    </p>
                                </td>
                            </tr>
                        </tbody>

                        <template x-for="pos in posList" :key="pos.id">
                            <tbody class="divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-200/80 dark:border-[#38332C]">

                                <!-- BARIS KATEGORI (INDUK) -->
                                <tr class="bg-slate-50/80 dark:bg-[#26231F]/70 align-middle">
                                    <td class="py-3 px-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-extrabold text-sm text-slate-900 dark:text-[#F3EFE6] uppercase tracking-tight"
                                                  x-text="pos.name"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-600 dark:text-[#B5ADA0]"
                                                  x-text="originLabel(pos.origin)"></span>
                                        </div>
                                        <div x-show="permissions.can_manage_budget && plan?.status !== 'established' && pos.items && pos.items.length > 0 && pos.items.some(s => (s.suggested_amount || 0) > 0)"
                                             class="mt-1">
                                            <button type="button"
                                                    @click="applyAllSubSuggestions(pos)"
                                                    class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-[#242C1A] hover:bg-emerald-100 text-emerald-800 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35 text-[10px] font-bold cursor-pointer">
                                                Pakai Semua Saran Item
                                            </button>
                                        </div>
                                    </td>

                                    <!-- Pagu Kategori -->
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <template x-if="permissions.can_manage_budget && plan?.status !== 'established' && (!pos.items || pos.items.length === 0)">
                                            <div class="space-y-1">
                                                <div class="inline-flex items-center gap-1">
                                                    <span class="text-[10px] text-slate-400">Rp</span>
                                                    <input type="number"
                                                           x-model="pos.pagu_amount"
                                                           min="0"
                                                           step="10000"
                                                           placeholder="Isi pagu..."
                                                           class="w-36 text-right rounded-lg border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-xs font-extrabold font-mono text-slate-900 dark:text-[#F3EFE6] py-1 px-2">
                                                </div>
                                                <div x-show="pos.suggested_amount > 0">
                                                    <button type="button"
                                                            @click="applySuggestedAmount(pos)"
                                                            class="text-[10px] font-bold text-emerald-700 dark:text-[#9CB576] hover:underline cursor-pointer"
                                                            x-text="'Gunakan Saran: ' + formatRupiah(pos.suggested_amount)"></button>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!(permissions.can_manage_budget && plan?.status !== 'established' && (!pos.items || pos.items.length === 0))">
                                            <div>
                                                <div class="font-mono font-extrabold text-sm text-slate-900 dark:text-[#F3EFE6]"
                                                     x-text="formatRupiah(pos.effective_pagu ?? pos.pagu_amount ?? 0)"></div>
                                                <div x-show="pos.items && pos.items.length > 0"
                                                     class="text-[10px] text-slate-400">Total <span x-text="pos.items.length"></span> item</div>
                                            </div>
                                        </template>
                                    </td>

                                    <!-- Realisasi Kategori (Otomatis dari Buku Besar) -->
                                    <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-bold text-rose-600 dark:text-rose-400"
                                        x-text="formatRupiah(pos.realized_amount || 0)"></td>

                                    <!-- Sisa Pagu Kategori -->
                                    <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-extrabold"
                                        :class="(pos.remaining_pagu ?? 0) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-[#9CB576]'"
                                        x-text="formatRupiah(pos.remaining_pagu ?? ((pos.effective_pagu ?? pos.pagu_amount ?? 0) - (pos.realized_amount || 0)))"></td>

                                    <!-- Dasar Rujukan Kategori -->
                                    <td class="py-3 px-3 text-[11px] text-slate-600 dark:text-[#B5ADA0]">
                                        <span x-text="pos.purpose || '-'"></span>
                                    </td>

                                    <!-- Aksi Kategori -->
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="savePositionAmounts(pos)"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold transition cursor-pointer">
                                                Simpan
                                            </button>
                                            <button type="button"
                                                    @click="deletePosition(pos)"
                                                    :title="(pos.realized_amount || 0) > 0 ? 'Tidak dapat dihapus: sudah memiliki realisasi di Buku Besar' : 'Hapus kategori'"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#38332C] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                        <span x-show="plan?.status === 'established'"
                                              class="px-2 py-0.5 rounded-full bg-emerald-100/80 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E] text-[10px] font-bold">
                                            Sah
                                        </span>
                                    </td>
                                </tr>

                                <!-- BARIS RINCIAN ITEM DI BAWAH KATEGORI (INDENTASI) -->
                                <template x-for="sub in (pos.items || [])" :key="sub.id">
                                    <tr class="align-middle hover:bg-slate-50/60 dark:hover:bg-[#26231F]/40 transition">
                                        <td class="py-2.5 pl-9 pr-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-slate-300 dark:text-[#4A443B]">&lfloor;</span>
                                                <span class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></span>
                                                <span x-show="(sub.ledger_entries_count || 0) > 0 || (sub.realized_amount || 0) > 0"
                                                      class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35 text-[10px] font-semibold"
                                                      title="Item ini terkunci dari penghapusan karena sudah memiliki catatan realisasi di Buku Besar">
                                                    Terkait Buku Besar
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Pagu Item -->
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <template x-if="permissions.can_manage_budget && plan?.status !== 'established'">
                                                <div class="space-y-1">
                                                    <div class="inline-flex items-center gap-1">
                                                        <span class="text-[10px] text-slate-400">Rp</span>
                                                        <input type="number"
                                                               x-model="sub.amount"
                                                               @input="syncPosAmountFromItems(pos)"
                                                               min="0"
                                                               step="5000"
                                                               placeholder="0"
                                                               class="w-32 text-right rounded-md border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-[11px] font-bold font-mono text-slate-900 dark:text-[#F3EFE6] py-1 px-2">
                                                    </div>
                                                    <div x-show="sub.suggested_amount > 0">
                                                        <button type="button"
                                                                @click="applySubSuggestion(pos, sub)"
                                                                class="text-[10px] font-semibold text-emerald-700 dark:text-[#9CB576] hover:underline cursor-pointer"
                                                                x-text="'Saran: ' + formatRupiah(sub.suggested_amount)"></button>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!(permissions.can_manage_budget && plan?.status !== 'established')">
                                                <span class="font-mono font-bold text-slate-800 dark:text-[#EAE4D7]"
                                                      x-text="formatRupiah(sub.amount || 0)"></span>
                                            </template>
                                        </td>

                                        <!-- Realisasi Item (Otomatis dari Buku Besar) -->
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <div class="font-mono font-semibold text-rose-600 dark:text-rose-400"
                                                 x-text="formatRupiah(sub.realized_amount || 0)"></div>
                                            <div x-show="sub.last_realized_at"
                                                 class="text-[10px] text-slate-400"
                                                 x-text="sub.last_realized_at"></div>
                                        </td>

                                        <!-- Sisa Pagu Item -->
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono font-bold"
                                            :class="(sub.remaining_pagu ?? 0) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-[#9CB576]'"
                                            x-text="formatRupiah(sub.remaining_pagu ?? ((Number(sub.amount) || 0) - (sub.realized_amount || 0)))"></td>

                                        <!-- Dasar Rujukan / Catatan Item -->
                                        <td class="py-2.5 px-3 text-[11px] text-slate-500 dark:text-[#9E9587]">
                                            <span x-text="sub.note || '-'"></span>
                                        </td>

                                        <!-- Aksi Item -->
                                        <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                            <div x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="inline-flex items-center gap-1">
                                                <button type="button"
                                                        @click="openEditItemModal(sub)"
                                                        class="px-2 py-0.5 rounded border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] text-[10px] font-bold text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                                                    Edit
                                                </button>
                                                <button type="button"
                                                        @click="deletePositionItem(sub)"
                                                        :title="((sub.ledger_entries_count || 0) > 0 || (sub.realized_amount || 0) > 0) ? 'Tidak dapat dihapus karena sudah tercatat di Buku Besar' : 'Hapus rincian item'"
                                                        class="px-2 py-0.5 rounded border border-slate-200 dark:border-[#38332C] hover:bg-rose-50 text-[10px] font-semibold text-rose-600 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </template>

                        <tfoot x-show="posList.length > 0">
                            <tr class="bg-slate-100/90 dark:bg-[#26231F] border-t-2 border-slate-300 dark:border-[#38332C] font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-3 px-4 text-[11px] uppercase tracking-wider">
                                    Total Keseluruhan (<span x-text="posList.length"></span> Kategori &bull; <span x-text="unfilledPosCount"></span> belum diisi)
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-sm whitespace-nowrap" x-text="formatRupiah(summary.total_pagu)"></td>
                                <td class="py-3 px-3 text-right font-mono text-sm whitespace-nowrap text-rose-600 dark:text-rose-400" x-text="formatRupiah(summary.total_realized)"></td>
                                <td class="py-3 px-3 text-right font-mono text-sm whitespace-nowrap text-emerald-700 dark:text-[#9CB576]" x-text="formatRupiah(summary.remaining_pagu)"></td>
                                <td colspan="2" class="py-3 px-4 text-right">
                                    <button type="button"
                                            @click="activeTab = 'buku_besar'"
                                            class="text-xs font-bold text-emerald-700 dark:text-[#9CB576] hover:underline cursor-pointer">
                                        Lanjut ke Buku Besar &amp; Realisasi &rarr;
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- Section 2: Manajemen Rincian Pos Items Terdaftar (Tambah, Edit, Hapus) -->
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-5">

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Daftar Rincian Pos Items Terdaftar</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#EAE4D7]"
                                  x-text="registeredPosItems.length + ' Item Terdaftar'"></span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Daftarkan nama pos item pada tiap kategori anggaran selama musyawarah; nominal pagunya dapat diisi langsung di tabel atas setelah disepakati.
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

                <!-- Tabel Pos Items -->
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
                                            <span x-show="(row.ledger_entries_count || 0) > 0 || (row.realized_amount || 0) > 0"
                                                  class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35 text-[10px] font-semibold">
                                                Terkait Buku Besar
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3 px-3 text-right whitespace-nowrap font-mono font-extrabold text-slate-900 dark:text-[#F3EFE6]"
                                        x-text="row.amount !== '' && row.amount !== null ? formatRupiah(row.amount) : 'Menunggu musyawarah'"></td>

                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div x-show="permissions.can_manage_budget && plan?.status !== 'established'" class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="openEditItemModal(row)"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-[#38332C] hover:bg-slate-100 dark:hover:bg-[#26231F] text-[11px] font-bold text-slate-700 dark:text-[#EAE4D7] transition cursor-pointer">
                                                Edit
                                            </button>
                                            <button type="button"
                                                    @click="deletePositionItem(row)"
                                                    :title="((row.ledger_entries_count || 0) > 0 || (row.realized_amount || 0) > 0) ? 'Tidak dapat dihapus karena sudah tercatat di Buku Besar' : 'Hapus rincian item'"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#38332C] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold text-rose-600 dark:text-rose-400 transition cursor-pointer">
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
        </div>

        <!-- =================================================================== -->
        <!-- TAB 2: BUKU BESAR & REALISASI PEMBAYARAN TIAP POS                   -->
        <!-- =================================================================== -->
        <div x-show="activeTab === 'buku_besar'" x-cloak class="space-y-6">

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
                                    Belum ada kategori anggaran pada periode ini. Tambahkan kategori di tab <strong>1. Perancangan &amp; Tabel Terintegrasi</strong>.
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

        <!-- Modal Tambah Kategori Baru (Netral Konteks + Panduan dari Nol) -->
        <div x-show="showAddPosModal"
             x-cloak
             @keydown.escape.window="closeAddPosModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.outside="closeAddPosModal()"
                 class="w-full max-w-lg bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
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
                    <!-- Panduan Inspirasi Kategori (Netral Konteks) -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#26231F]/80 border border-slate-200/80 dark:border-[#38332C] space-y-1.5 text-[11px]">
                        <div class="font-bold text-slate-700 dark:text-[#EAE4D7]">Panduan Membuat Kategori dari Nol:</div>
                        <p class="text-slate-500 dark:text-[#B5ADA0] leading-relaxed">
                            Kelompokkan anggaran ke wadah besar yang mudah dipantau—misalnya <strong>Kebutuhan Rutin / Operasional</strong>, <strong>Kegiatan / Agenda Khusus</strong>, <strong>Perawatan &amp; Perlengkapan</strong>, atau <strong>Dana Cadangan</strong>. Klik inspirasi di bawah jika ingin mengisi cepat:
                        </p>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <button type="button" @click="newPos.name = 'Kebutuhan Rutin & Operasional'"
                                    class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-700 dark:text-[#EAE4D7] hover:border-emerald-500 cursor-pointer">
                                + Kebutuhan Rutin
                            </button>
                            <button type="button" @click="newPos.name = 'Kegiatan & Agenda Khusus'"
                                    class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-700 dark:text-[#EAE4D7] hover:border-emerald-500 cursor-pointer">
                                + Kegiatan Khusus
                            </button>
                            <button type="button" @click="newPos.name = 'Perawatan & Perlengkapan'"
                                    class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-700 dark:text-[#EAE4D7] hover:border-emerald-500 cursor-pointer">
                                + Perawatan / Perlengkapan
                            </button>
                            <button type="button" @click="newPos.name = 'Dana Cadangan'"
                                    class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-700 dark:text-[#EAE4D7] hover:border-emerald-500 cursor-pointer">
                                + Dana Cadangan
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Kategori *</label>
                        <input type="text"
                               x-model="newPos.name"
                               required
                               placeholder="Contoh: Operasional Bulanan, Proyek Tim, atau Kegiatan Lingkungan"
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
                               placeholder="Contoh: Dasar aturan/kebijakan, keputusan musyawarah, atau peruntukan utama kategori"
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

        <!-- Modal Tambah / Edit Pos Item (Sederhana: Kategori & Nama Pos Item) -->
        <div x-show="showItemModal"
             x-cloak
             @keydown.escape.window="closeItemModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.outside="closeItemModal()"
                 class="w-full max-w-md bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]"
                            x-text="itemForm.id ? 'Edit Rincian Pos Item' : 'Tambah Rincian Pos Item'"></h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Daftarkan nama pos item; nominal pagunya diisi di tabel setelah disepakati musyawarah.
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
                               placeholder="Contoh: Tagihan Listrik Masjid atau Tagihan PDAM Masjid"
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
function ppmtTreasuryPanelApi() {
    const now = new Date();
    const currentMonthStr = now.toISOString().slice(0, 7);
    const localDateTimeStr = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        busy: false,
        toastMessage: '',
        toastType: 'success',
        deleteBlockItemKey: '',
        treasuryMonth: currentMonthStr,
        activeTab: 'perancangan',
        showAddPosModal: false,
        showItemModal: false,
        itemFilterPosId: '',
        ledgerFilterPosKey: '',

        plan: null,
        referencePool: [],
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

        ledgerForm: {
            type: 'expense',
            realized_at: localDateTimeStr,
            budget_item_key: '',
            amount: '',
            payment_method: 'Transfer / QRIS',
            description: ''
        },

        get availableReferencePos() {
            return this.referencePool.filter(ref => !this.isReferenceAdded(ref.code));
        },

        get unfilledPosCount() {
            return this.posList.filter(item => {
                if (item.items && item.items.length > 0) {
                    return item.items.some(sub => sub.amount === '' || sub.amount === null || Number(sub.amount) <= 0);
                }
                return item.pagu_amount === '' || item.pagu_amount === null || Number(item.pagu_amount) <= 0;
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

        jumpToLedgerForItem(key) {
            this.ledgerFilterPosKey = key;
            this.activeTab = 'buku_besar';
            this.toastMessage = '';
            this.deleteBlockItemKey = '';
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

        originLabel(origin) {
            const map = {
                'reference_previous': 'Referensi Periode Lalu',
                'resident_input': 'Masukan Anggota / Warga',
                'board_proposal': 'Usulan Pengurus / Pengelola',
                'manual': 'Input Manual'
            };
            return map[origin] || origin;
        },

        isReferenceAdded(refCode) {
            return this.posList.some(item => item.reference_code === refCode);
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
                    this.notify(json.message || 'Gagal memuat data anggaran.', 'error');
                    return;
                }
                const data = json.data || {};
                this.plan = data.plan || null;
                this.referencePool = data.reference_pool || [];
                this.posList = (data.positions || []).map(pos => ({
                    ...pos,
                    pagu_amount: pos.pagu_amount ?? '',
                    items: (pos.items || []).map(sub => ({
                        ...sub,
                        amount: sub.amount ?? ''
                    }))
                }));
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

        async addFromReference(ref) {
            if (!this.plan?.id || this.isReferenceAdded(ref.code) || this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const res = await fetch('/api/v1/budget/positions', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        budget_plan_id: this.plan.id,
                        reference_code: ref.code,
                        name: ref.name,
                        purpose: ref.purpose,
                        origin: 'reference_previous',
                        pagu_amount: null,
                        suggested_amount: ref.suggested_amount,
                        sub_items: (ref.sub_items || []).map(sub => ({
                            item_code: sub.id,
                            name: sub.name,
                            note: sub.note,
                            amount: null,
                            suggested_amount: sub.suggested_amount
                        }))
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(`Kategori "${ref.name}" ditambahkan ke tabel.`);
                } else {
                    this.notify(json.message || 'Gagal menambahkan kategori referensi.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        syncPosAmountFromItems(pos) {
            if (!pos.items || pos.items.length === 0) return;
            const hasAny = pos.items.some(sub => sub.amount !== '' && sub.amount !== null && Number(sub.amount) > 0);
            if (!hasAny) {
                pos.pagu_amount = '';
                return;
            }
            pos.pagu_amount = pos.items.reduce((sum, sub) => {
                const n = Number(sub.amount);
                return sum + (Number.isFinite(n) && n > 0 ? n : 0);
            }, 0);
        },

        applySubSuggestion(pos, sub) {
            sub.amount = Number(sub.suggested_amount || 0);
            this.syncPosAmountFromItems(pos);
        },

        applyAllSubSuggestions(pos) {
            if (!pos.items) return;
            pos.items.forEach(sub => {
                sub.amount = Number(sub.suggested_amount || 0);
            });
            this.syncPosAmountFromItems(pos);
        },

        applySuggestedAmount(pos) {
            if (!pos.suggested_amount) return;
            pos.pagu_amount = Number(pos.suggested_amount);
        },

        async savePositionAmounts(pos) {
            if (this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const payload = {};
                if (pos.items && pos.items.length > 0) {
                    payload.items = pos.items.map(sub => ({
                        id: sub.id,
                        amount: (sub.amount === '' || sub.amount === null) ? null : Number(sub.amount)
                    }));
                    const sumVal = pos.items.reduce((s, sub) => s + Number(sub.amount || 0), 0);
                    payload.pagu_amount = sumVal > 0 ? sumVal : null;
                } else {
                    payload.pagu_amount = (pos.pagu_amount === '' || pos.pagu_amount === null) ? null : Number(pos.pagu_amount);
                }

                const res = await fetch(`/api/v1/budget/positions/${pos.id}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(`Nominal kategori "${pos.name}" disimpan.`);
                } else {
                    this.notify(json.message || 'Gagal menyimpan nominal kategori.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        openAddPosModal() {
            this.showAddPosModal = true;
        },

        closeAddPosModal() {
            this.showAddPosModal = false;
        },

        async addManualPosition() {
            if (!this.plan?.id || this.busy) return;
            const name = (this.newPos.name || '').trim();
            if (!name) return;

            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const rawAmount = this.newPos.pagu_amount;
                const parsedAmount = (rawAmount === '' || rawAmount === null) ? null : Number(rawAmount);

                const res = await fetch('/api/v1/budget/positions', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        budget_plan_id: this.plan.id,
                        name: name,
                        purpose: (this.newPos.purpose || '').trim() || null,
                        origin: this.newPos.origin,
                        pagu_amount: parsedAmount,
                        suggested_amount: null,
                        sub_items: []
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.newPos.name = '';
                    this.newPos.pagu_amount = '';
                    this.newPos.purpose = '';
                    this.showAddPosModal = false;
                    await this.loadOverview();
                    this.notify(`Kategori "${name}" ditambahkan.`);
                } else {
                    this.notify(json.message || 'Gagal menambah kategori.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async deletePosition(pos) {
            if (this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const res = await fetch(`/api/v1/budget/positions/${pos.id}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(`Kategori "${pos.name}" dihapus.`);
                } else {
                    const matched = this.budgetItemsFlat.find(i => Number(i.budget_position_id) === Number(pos.id));
                    if (matched) {
                        this.deleteBlockItemKey = matched.key;
                    }
                    this.notify(json.message || `Kategori "${pos.name}" tidak dapat dihapus karena sudah terikat pada catatan realisasi di Buku Besar.`, 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        openItemModal() {
            const defaultPosId = this.itemFilterPosId || (this.posList[0]?.id ? String(this.posList[0].id) : '');
            this.itemForm = {
                id: null,
                budget_position_id: defaultPosId,
                name: '',
                note: '',
                amount: '',
                suggested_amount: ''
            };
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

        closeItemModal() {
            this.showItemModal = false;
        },

        async savePositionItemForm() {
            if (this.busy) return;
            const name = (this.itemForm.name || '').trim();
            if (!name || !this.itemForm.budget_position_id) return;

            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const isEdit = Boolean(this.itemForm.id);
                const url = isEdit
                    ? `/api/v1/budget/position-items/${this.itemForm.id}`
                    : `/api/v1/budget/positions/${this.itemForm.budget_position_id}/items`;

                const payload = isEdit
                    ? {
                        name: name,
                        note: (this.itemForm.note || '').trim() || null,
                        amount: (this.itemForm.amount === '' || this.itemForm.amount === null) ? null : Number(this.itemForm.amount),
                        suggested_amount: (this.itemForm.suggested_amount === '' || this.itemForm.suggested_amount === null) ? null : Number(this.itemForm.suggested_amount)
                    }
                    : {
                        name: name
                    };

                const res = await fetch(url, {
                    method: isEdit ? 'PATCH' : 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok) {
                    this.showItemModal = false;
                    await this.loadOverview();
                    this.notify(json.message || (isEdit ? 'Pos item diperbarui.' : 'Pos item ditambahkan.'));
                } else {
                    this.notify(json.message || 'Gagal menyimpan rincian pos item.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async deletePositionItem(row) {
            if (this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const res = await fetch(`/api/v1/budget/position-items/${row.id}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(json.message || `Rincian "${row.name}" dihapus.`);
                } else {
                    const matched = this.budgetItemsFlat.find(i => Number(i.budget_position_item_id) === Number(row.id));
                    if (matched) {
                        this.deleteBlockItemKey = matched.key;
                    }
                    this.notify(json.message || `Rincian "${row.name}" tidak dapat dihapus karena sudah memiliki catatan realisasi di Buku Besar.`, 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async establishPlan() {
            if (!this.plan?.id || this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const res = await fetch(`/api/v1/budget/plans/${this.plan.id}/establish`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({})
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Pagu ditetapkan via musyawarah.');
                } else {
                    this.notify(json.message || 'Gagal menetapkan pagu.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async reopenPlan() {
            if (!this.plan?.id || this.busy) return;
            this.busy = true;
            this.deleteBlockItemKey = '';
            try {
                const res = await fetch(`/api/v1/budget/plans/${this.plan.id}/reopen`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({})
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(json.message || 'Rencana dikembalikan ke draf.');
                } else {
                    this.notify(json.message || 'Gagal membuka draf revisi.', 'error');
                }
            } finally {
                this.busy = false;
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
            this.deleteBlockItemKey = '';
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