@extends('layouts.app')

@section('title', 'Keuangan & Buku Besar — Panel Pengurus PPMT')
@section('subpage_title', 'Keuangan & Buku Besar')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtTreasuryPanelApi()" x-init="init()" class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-slate-500 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]">
        Memuat rencana anggaran &amp; buku besar paguyuban...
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
                              x-text="plan?.status === 'established' ? 'Pagu Ditetapkan via Musyawarah' : 'Draf Rancangan (Menunggu Penetapan Musyawarah)'"></span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6]">
                        Pengelolaan Pagu Anggaran &amp; Buku Besar Paguyuban
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                        Rancangan pos pagu terhubung dengan penetapan musyawarah, dicatat realisasinya di Buku Besar, dan dapat dipantau transparan di <strong>/warga/keuangan</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="/warga/keuangan"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#2F2B26] text-slate-800 dark:text-[#F3EFE6] text-xs font-bold transition">
                        Pantau Warga &rarr;
                    </a>
                </div>
            </div>

            <!-- Tab Switcher + Rujukan Ringkas -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-[#322E28]">
                <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-[#26231F] border border-slate-200/80 dark:border-[#38332C] self-start">
                    <button type="button"
                            @click="activeTab = 'perancangan'"
                            :class="activeTab === 'perancangan'
                                ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs'
                                : 'text-slate-600 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6]'"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer flex items-center gap-2">
                        <span>1. Perancangan Pagu</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200/80 dark:bg-[#322E28]"
                              x-text="posList.length + ' Pos'"></span>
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
                    <div class="text-[11px] text-emerald-200/80 mt-0.5" x-text="posList.length + ' pos anggaran'"></div>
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
        <!-- TAB 1: PERANCANGAN PAGU ANGGARAN                                    -->
        <!-- =================================================================== -->
        <div x-show="activeTab === 'perancangan'" class="space-y-6">
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-5">

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tabel Pos Anggaran</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Klik pos referensi periode sebelumnya untuk memasukkan ke tabel, lalu isi nominal dari saran atau manual dan simpan.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button x-show="permissions.can_manage_budget"
                                type="button"
                                @click="openAddPosModal()"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            + Tambah Pos Manual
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

                <!-- Referensi Pos Periode Sebelumnya -->
                <div x-show="permissions.can_manage_budget && referencePool.length > 0"
                     class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#26231F]/80 border border-slate-200/80 dark:border-[#38332C] space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            Pos Referensi Periode Sebelumnya (Klik untuk masuk ke tabel)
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

                <!-- Tabel Pos Anggaran -->
                <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                                <th class="py-2.5 px-4">Pos &amp; Rincian Peruntukan</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Nominal Anggaran (Rp)</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Saran Referensi Periode Lalu</th>
                                <th class="py-2.5 px-4 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>

                        <tbody x-show="posList.length === 0">
                            <tr>
                                <td colspan="4" class="py-10 px-4 text-center space-y-1.5">
                                    <div class="text-sm font-bold text-slate-700 dark:text-[#EAE4D7]">Tabel Pos Anggaran Masih Kosong</div>
                                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] max-w-md mx-auto">
                                        Klik salah satu <strong>Pos Referensi Periode Sebelumnya</strong> di atas untuk memasukkannya ke daftar, atau tekan <strong>+ Tambah Pos Manual</strong>.
                                    </p>
                                </td>
                            </tr>
                        </tbody>

                        <tbody x-show="posList.length > 0" class="divide-y divide-slate-100 dark:divide-[#322E28]">
                            <template x-for="pos in posList" :key="pos.id">
                                <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50 transition">
                                    <td class="py-3 px-4 min-w-[260px] space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-bold text-sm text-slate-900 dark:text-[#F3EFE6]" x-text="pos.name"></span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] border border-slate-200 dark:border-[#38332C] text-[10px] font-semibold text-slate-600 dark:text-[#B5ADA0]"
                                                      x-text="originLabel(pos.origin)"></span>
                                            </div>
                                            <button x-show="permissions.can_manage_budget && pos.items && pos.items.length > 0"
                                                    type="button"
                                                    @click="applyAllSubSuggestions(pos)"
                                                    class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-[#242C1A] hover:bg-emerald-100 dark:hover:bg-[#2E3822] text-emerald-800 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35 text-[10px] font-bold transition cursor-pointer">
                                                Pakai Semua Saran Rincian
                                            </button>
                                        </div>

                                        <div x-show="pos.purpose"
                                             class="text-[11px] text-slate-500 dark:text-[#B5ADA0]"
                                             x-text="pos.purpose"></div>

                                        <!-- Breakdown Sub-Item (Operasional Lingkungan: Listrik Masjid, PDAM Masjid, Listrik PJU) -->
                                        <div x-show="pos.items && pos.items.length > 0"
                                             class="rounded-lg border border-slate-200/80 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]/60 divide-y divide-slate-200/60 dark:divide-[#322E28]">
                                            <template x-for="sub in pos.items" :key="sub.id">
                                                <div class="px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px]">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-slate-800 dark:text-[#EAE4D7]" x-text="sub.name"></div>
                                                        <div class="text-[10px] text-slate-500 dark:text-[#9E9587]" x-text="sub.note"></div>
                                                    </div>
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <span class="text-[10px] text-slate-500 dark:text-[#B5ADA0]"
                                                              x-text="'Saran: ' + formatRupiah(sub.suggested_amount)"></span>
                                                        <button x-show="permissions.can_manage_budget"
                                                                type="button"
                                                                @click="applySubSuggestion(pos, sub)"
                                                                class="px-2 py-0.5 rounded bg-white dark:bg-[#1D1B18] hover:bg-emerald-50 dark:hover:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border border-slate-200 dark:border-[#38332C] text-[10px] font-bold transition cursor-pointer">
                                                            Isi Saran
                                                        </button>
                                                        <div class="inline-flex items-center gap-1">
                                                            <span class="text-[10px] text-slate-400">Rp</span>
                                                            <input type="number"
                                                                   x-model="sub.amount"
                                                                   @input="syncPosAmountFromItems(pos)"
                                                                   :disabled="!permissions.can_manage_budget"
                                                                   min="0"
                                                                   step="5000"
                                                                   placeholder="0"
                                                                   class="w-28 text-right rounded-md border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-[11px] font-bold font-mono text-slate-900 dark:text-[#F3EFE6] py-1 px-2">
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </td>

                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="text-[11px] font-semibold text-slate-400">Rp</span>
                                            <input type="number"
                                                   x-model="pos.pagu_amount"
                                                   :disabled="!permissions.can_manage_budget || (pos.items && pos.items.length > 0)"
                                                   min="0"
                                                   step="10000"
                                                   placeholder="Belum diisi..."
                                                   :class="pos.pagu_amount === '' || pos.pagu_amount === null
                                                       ? 'border-amber-300 dark:border-[#E6B85C]/45 bg-amber-50/40 dark:bg-[#2E2514]/40'
                                                       : 'border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F]'"
                                                   class="w-40 text-right rounded-lg text-xs font-extrabold font-mono text-slate-900 dark:text-[#F3EFE6] py-1.5 px-2.5 focus:border-emerald-600 focus:ring-emerald-600 disabled:opacity-80">
                                        </div>
                                        <div x-show="pos.items && pos.items.length > 0"
                                             class="text-[10px] text-slate-400 dark:text-[#9E9587] mt-1">
                                            Otomatis dari rincian pos
                                        </div>
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <template x-if="pos.suggested_amount !== null && pos.suggested_amount > 0">
                                            <div class="inline-flex items-center gap-2">
                                                <span class="font-mono text-[11px] text-slate-600 dark:text-[#B5ADA0]"
                                                      x-text="formatRupiah(pos.suggested_amount)"></span>
                                                <button x-show="permissions.can_manage_budget && (!pos.items || pos.items.length === 0)"
                                                        type="button"
                                                        @click="applySuggestedAmount(pos)"
                                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-[#242C1A] hover:bg-emerald-100 dark:hover:bg-[#2E3822] text-emerald-800 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35 text-[11px] font-bold transition cursor-pointer">
                                                    Gunakan Saran
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="pos.suggested_amount === null || pos.suggested_amount <= 0">
                                            <span class="text-[11px] text-slate-400 dark:text-[#9E9587] italic">Pos baru (isi manual)</span>
                                        </template>
                                    </td>

                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div x-show="permissions.can_manage_budget" class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="savePositionAmounts(pos)"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold transition cursor-pointer">
                                                Simpan
                                            </button>
                                            <button type="button"
                                                    @click="deletePosition(pos)"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-[#38332C] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>

                        <tfoot x-show="posList.length > 0">
                            <tr class="bg-slate-50/90 dark:bg-[#26231F]/80 border-t border-slate-200 dark:border-[#38332C] font-bold text-slate-900 dark:text-[#F3EFE6]">
                                <td class="py-2.5 px-4 text-[11px] uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                                    Total Rancangan (<span x-text="posList.length"></span> Pos &bull; <span x-text="unfilledPosCount"></span> belum diisi)
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-sm whitespace-nowrap" x-text="formatRupiah(summary.total_pagu)"></td>
                                <td colspan="2" class="py-2.5 px-4 text-right">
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
        </div>

        <!-- =================================================================== -->
        <!-- TAB 2: BUKU BESAR & REALISASI PEMBAYARAN TIAP POS                   -->
        <!-- =================================================================== -->
        <div x-show="activeTab === 'buku_besar'" x-cloak class="space-y-6">

            <!-- Tabel Kontrol Pagu Disiapkan & Waktu Realisasi Pembayaran Tiap Pos -->
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 dark:border-[#38332C] space-y-4">
                <div class="border-b border-slate-100 dark:border-[#322E28] pb-3.5">
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Kendali Pagu &amp; Waktu Realisasi Tiap Pos</h3>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                        Memantau pagu yang disiapkan, waktu realisasi pembayaran terakhir, total realisasi, dan sisa pagu per pos/rincian.
                    </p>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-[#38332C] rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                                <th class="py-2.5 px-4">Pos / Item Anggaran</th>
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
                                    Belum ada pos anggaran pada periode ini. Tambahkan pos di tab <strong>1. Perancangan Pagu</strong>.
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
                                             x-text="'Bagian dari: ' + item.parent_name"></div>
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
                            Ikatkan pengeluaran ke pos/sub-pos terkait beserta waktu realisasi pembayarannya.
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
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Pos / Item Anggaran Terkait *</label>
                            <select x-model="ledgerForm.budget_item_key"
                                    :required="ledgerForm.type === 'expense'"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="">-- Pilih Pos / Sub-Pos --</option>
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
                                   placeholder="Contoh: Bayar tagihan listrik masjid periode berjalan"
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
                                Tersimpan di database dan memengaruhi sisa pagu pos/item terkait.
                            </p>
                        </div>
                        <select x-model="ledgerFilterPosKey"
                                class="rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                            <option value="">Semua Pos &amp; Pemasukan</option>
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

        <!-- Modal Tambah Pos Manual -->
        <div x-show="showAddPosModal"
             x-cloak
             @keydown.escape.window="closeAddPosModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.outside="closeAddPosModal()"
                 class="w-full max-w-lg bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tambah Pos Anggaran Manual</h3>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">Tambahkan pos baru ke rencana periode aktif.</p>
                    </div>
                    <button type="button"
                            @click="closeAddPosModal()"
                            class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-[#26231F] text-slate-500 dark:text-[#B5ADA0] text-sm font-bold cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="addManualPosition()" class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Nama Pos / Peruntukan *</label>
                        <input type="text"
                               x-model="newPos.name"
                               required
                               placeholder="Contoh: Event Jalan Sehat Warga"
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
                            <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Sumber Pos *</label>
                            <select x-model="newPos.origin"
                                    class="w-full rounded-xl border-slate-300 dark:border-[#38332C] dark:bg-[#26231F] dark:text-[#F3EFE6] text-xs">
                                <option value="resident_input">Masukan Warga</option>
                                <option value="board_proposal">Usulan Pengurus</option>
                                <option value="reference_previous">Referensi Periode Lalu</option>
                                <option value="manual">Manual</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-[#EAE4D7] mb-1">Keterangan Peruntukan</label>
                        <input type="text"
                               x-model="newPos.purpose"
                               placeholder="Contoh: Konsumsi, logistik lintasan, dan doorprize sederhana"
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
                            Simpan ke Tabel Pos
                        </button>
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
        treasuryMonth: currentMonthStr,
        activeTab: 'perancangan',
        showAddPosModal: false,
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
            origin: 'resident_input',
            purpose: ''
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

        originLabel(origin) {
            const map = {
                'reference_previous': 'Referensi Periode Lalu',
                'resident_input': 'Masukan Warga',
                'board_proposal': 'Usulan Pengurus',
                'manual': 'Manual'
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
                    this.notify(`Pos "${ref.name}" ditambahkan ke tabel.`);
                } else {
                    this.notify(json.message || 'Gagal menambahkan pos referensi.', 'error');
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
                    this.notify(`Nominal pos "${pos.name}" disimpan.`);
                } else {
                    this.notify(json.message || 'Gagal menyimpan nominal pos.', 'error');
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
                    this.notify(`Pos "${name}" ditambahkan.`);
                } else {
                    this.notify(json.message || 'Gagal menambah pos manual.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async deletePosition(pos) {
            if (this.busy) return;
            this.busy = true;
            try {
                const res = await fetch(`/api/v1/budget/positions/${pos.id}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    await this.loadOverview();
                    this.notify(`Pos "${pos.name}" dihapus.`);
                } else {
                    this.notify(json.message || 'Pos tidak dapat dihapus.', 'error');
                }
            } finally {
                this.busy = false;
            }
        },

        async establishPlan() {
            if (!this.plan?.id || this.busy) return;
            this.busy = true;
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
                    this.notify('Pilih pos atau item anggaran yang direalisasikan.', 'error');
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