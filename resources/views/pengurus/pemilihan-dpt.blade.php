@extends('layouts.app')

@section('title', 'Seleksi DPT Kavling Rumah — Panel Pengurus PPMT')
@section('subpage_title', 'DPT Kavling Pemilihan')
@section('subpage_back_url', '/pengurus/pemilihan')

@section('content')
<style>
@media print {
    body.ppmt-printing > * {
        display: none !important;
    }
    body.ppmt-printing {
        display: block !important;
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    body.ppmt-printing #ppmtPrintPortal {
        display: block !important;
        position: static !important;
        inset: auto !important;
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    #ppmtPrintPortal [data-print-role="kop"] {
        text-align: center;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 10px;
        margin-bottom: 12px;
    }
    #ppmtPrintPortal h2 {
        font-size: 15px;
        font-weight: 800;
        margin: 4px 0;
        text-transform: uppercase;
        text-align: center;
    }
    #ppmtPrintPortal [data-print-role="meta"] {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
        border: 1px solid #94a3b8;
        border-radius: 6px;
        padding: 7px 10px;
        margin-bottom: 14px;
        font-size: 11px;
    }
    #ppmtPrintPortal [data-print-role="block"] {
        border: 1px solid #475569;
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 14px;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    #ppmtPrintPortal [data-print-role="block-header"] {
        background: #e2e8f0;
        border-bottom: 1px solid #475569;
        padding: 6px 10px;
        font-weight: bold;
        font-size: 11px;
        text-transform: uppercase;
        display: flex;
        justify-content: space-between;
    }
    #ppmtPrintPortal table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    #ppmtPrintPortal th,
    #ppmtPrintPortal td {
        border-bottom: 1px solid #cbd5e1;
        border-right: 1px solid #cbd5e1;
        padding: 5px 8px;
        text-align: left;
    }
    #ppmtPrintPortal th:last-child,
    #ppmtPrintPortal td:last-child {
        border-right: none;
    }
    #ppmtPrintPortal tr:last-child td {
        border-bottom: none;
    }
    #ppmtPrintPortal tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    #ppmtPrintPortal thead {
        display: table-header-group;
    }
    #ppmtPrintPortal th {
        background: #f8fafc;
        font-size: 10px;
        text-transform: uppercase;
    }
    #ppmtPrintPortal [data-print-role="footer"] {
        display: flex;
        justify-content: space-between;
        gap: 24px;
        margin-top: 18px;
        font-size: 11px;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    #ppmtPrintPortal [data-print-role="sign"] {
        text-align: center;
        min-width: 220px;
    }
    #ppmtPrintPortal [data-print-role="sign"] > div:last-child {
        margin-top: 48px;
        text-decoration: underline;
        font-weight: bold;
    }
}
</style>

<div x-data="ppmtElectionDptPanel()"
     x-init="init()"
     @click.outside="openMenuMembershipId = null"
     @keydown.escape.window="closeClearModal(); closePrintModal(); openMenuMembershipId = null"
     class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat seluruh unit rumah...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Toast -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Bar Pemilihan Sesi -->
        <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex-1 space-y-1.5">
                    <label for="electionSelect" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                        Sesi Pemilihan
                    </label>
                    <select id="electionSelect"
                            x-model="selectedElectionId"
                            @change="loadDptUnits()"
                            class="w-full max-w-xl rounded-xl border-slate-300 text-sm font-bold text-slate-900">
                        <template x-for="el in elections" :key="el.id">
                            <option :value="String(el.id)"
                                    x-text="el.title + ' (' + String(el.status || '').toUpperCase() + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">
                    <button type="button"
                            @click="openPrintModal('dpt')"
                            :disabled="dptApprovedRows.length === 0"
                            :title="dptApprovedRows.length === 0 ? 'Belum ada kavling yang masuk DPT' : 'Preview cetak atau unduh PDF daftar DPT'"
                            class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed text-xs font-bold text-white cursor-pointer">
                        🖨️ Preview Cetak / PDF
                    </button>

                    <button type="button"
                            @click="openPrintModal('absensi')"
                            :disabled="dptApprovedRows.length === 0"
                            :title="dptApprovedRows.length === 0 ? 'Belum ada kavling yang masuk DPT' : 'Preview cetak atau unduh PDF lembar absensi'"
                            class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 disabled:opacity-40 disabled:cursor-not-allowed text-xs font-bold text-emerald-900 cursor-pointer">
                        📋 Lembar Absensi
                    </button>

                    <button type="button"
                            @click="openClearModal()"
                            :disabled="!canClearAllDpt"
                            :title="clearAllDisabledReason"
                            class="px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 disabled:opacity-40 disabled:cursor-not-allowed text-xs font-bold text-rose-700 cursor-pointer">
                        🗑️ Hapus Semua DPT
                    </button>

                    <a href="/pengurus/pemilihan"
                       class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700">
                        ← Kembali ke Kelola Pemilihan
                    </a>
                </div>
            </div>

            <!-- Ringkasan Unit Rumah -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 pt-1">
                <div class="p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] font-bold text-slate-500 uppercase">Total Unit Rumah</div>
                    <div class="text-xl font-extrabold font-mono text-slate-900 mt-0.5" x-text="summary.total_rumah"></div>
                </div>
                <div class="p-3 sm:p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                    <div class="text-[11px] font-bold text-emerald-800 uppercase">Masuk DPT</div>
                    <div class="text-xl font-extrabold font-mono text-emerald-900 mt-0.5" x-text="summary.in_dpt"></div>
                </div>
                <div class="p-3 sm:p-3.5 rounded-xl bg-slate-100/80 border border-slate-200">
                    <div class="text-[11px] font-bold text-slate-600 uppercase">Belum Masuk DPT</div>
                    <div class="text-xl font-extrabold font-mono text-slate-800 mt-0.5" x-text="summary.not_in_dpt"></div>
                </div>
                <div class="p-3 sm:p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                    <div class="text-[11px] font-bold text-amber-900 uppercase">Kosong / Belum Bertuan</div>
                    <div class="text-xl font-extrabold font-mono text-amber-950 mt-0.5" x-text="summary.no_member"></div>
                </div>
            </div>
        </section>

        <!-- Filter & Daftar Unit Rumah -->
        <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="dptFilter = 'all'"
                            :class="dptFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer">
                        Semua (<span x-text="rows.length"></span>)
                    </button>
                    <button type="button"
                            @click="dptFilter = 'in'"
                            :class="dptFilter === 'in' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer">
                        Masuk DPT (<span x-text="rows.filter(r => r.in_dpt).length"></span>)
                    </button>
                    <button type="button"
                            @click="dptFilter = 'out'"
                            :class="dptFilter === 'out' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer">
                        Belum Masuk DPT (<span x-text="rows.filter(r => !r.in_dpt).length"></span>)
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <select x-model="occupancyFilter" class="rounded-xl border-slate-300 text-xs font-semibold text-slate-700">
                        <option value="ALL">Semua Status Hunian</option>
                        <option value="occupied">Dihuni (occupied)</option>
                        <option value="rented">Disewakan (rented)</option>
                        <option value="empty">Dibeli Tak Dihuni (empty)</option>
                        <option value="unclaimed">Belum Laku / Tidak Bertuan (unclaimed)</option>
                        <option value="pending">Pending</option>
                    </select>
                    <input type="text"
                           x-model="search"
                           placeholder="Cari kavling atau nama warga..."
                           class="w-full sm:w-64 rounded-xl border-slate-300 text-xs">
                </div>
            </div>

            <!-- Bar Legenda Ringkas (Status Hunian + Kanal Hak Suara) -->
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <span class="font-bold text-slate-500 uppercase text-[10px]">Status Kavling:</span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-flex items-center justify-center p-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                            <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                            </svg>
                        </span>
                        <span>Dihuni</span>
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-flex items-center justify-center p-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200/80">
                            <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8 7a5 5 0 113.61 4.804l-1.903 1.903A1 1 0 019 14H8v1a1 1 0 01-1 1H6v1a1 1 0 01-1 1H3a1 1 0 01-1-1v-2a1 1 0 01.293-.707L8.196 8.39A5.002 5.002 0 018 7zm5-3a.75.75 0 000 1.5A1.5 1.5 0 0114.5 7 .75.75 0 0016 7a3 3 0 00-3-3z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Disewakan</span>
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-flex items-center justify-center p-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/80">
                            <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Kosong</span>
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-flex items-center justify-center p-0.5 rounded bg-slate-100 text-slate-600 border border-slate-300/80">
                            <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.5 3A2.5 2.5 0 003 5.5v2.879a2.5 2.5 0 00.732 1.767l6.5 6.5a2.5 2.5 0 003.536 0l2.878-2.878a2.5 2.5 0 000-3.536l-6.5-6.5A2.5 2.5 0 008.38 3H5.5zM6 7a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Belum Laku</span>
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-flex items-center justify-center p-0.5 rounded bg-violet-50 text-violet-700 border border-violet-200/80">
                            <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <span>Pending</span>
                    </span>
                </div>

                <div class="inline-flex items-center gap-3 font-semibold">
                    <span class="font-bold text-slate-500 uppercase text-[10px]">Kanal:</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400 ring-1 ring-amber-600/30"></span>
                        <span>Luring</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-400 ring-1 ring-sky-600/30"></span>
                        <span>Daring</span>
                    </span>
                </div>
            </div>

            <div x-show="filteredRows.length === 0"
                 class="p-8 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                Tidak ada unit rumah yang cocok dengan filter.
            </div>

            <!-- Daftar Kavling Ringkas -->
            <div x-show="filteredRows.length > 0"
                 class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-visible">

                <!-- Header Kolom (Desktop) -->
                <div class="hidden sm:grid sm:grid-cols-12 gap-3 bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 text-[11px] font-bold uppercase text-slate-600 rounded-t-xl">
                    <div class="col-span-2">Kavling</div>
                    <div class="col-span-10">Warga Terdaftar (Pilih 1 Nama / Kavling)</div>
                </div>

                <template x-for="u in filteredRows" :key="u.unit_id">
                    <div class="px-3 py-2.5 sm:px-3.5 sm:py-2.5 flex flex-col sm:grid sm:grid-cols-12 sm:items-center gap-2 sm:gap-3 hover:bg-slate-50/70 transition">

                        <!-- Kolom 1: Kode Kavling + Ikon Status Hunian -->
                        <div class="sm:col-span-2 flex items-center gap-1.5">
                            <span class="font-mono font-extrabold text-sm text-slate-900" x-text="u.unit_code"></span>

                            <!-- Occupied: Rumah Solid Hijau -->
                            <span x-show="u.occupancy_status === 'occupied'"
                                  title="Dihuni"
                                  aria-label="Dihuni"
                                  class="inline-flex items-center justify-center p-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                                </svg>
                            </span>

                            <!-- Rented: Kunci Kontrak Biru -->
                            <span x-show="u.occupancy_status === 'rented'"
                                  title="Disewakan"
                                  aria-label="Disewakan"
                                  class="inline-flex items-center justify-center p-1 rounded-md bg-sky-50 text-sky-700 border border-sky-200/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M8 7a5 5 0 113.61 4.804l-1.903 1.903A1 1 0 019 14H8v1a1 1 0 01-1 1H6v1a1 1 0 01-1 1H3a1 1 0 01-1-1v-2a1 1 0 01.293-.707L8.196 8.39A5.002 5.002 0 018 7zm5-3a.75.75 0 000 1.5A1.5 1.5 0 0114.5 7 .75.75 0 0016 7a3 3 0 00-3-3z" clip-rule="evenodd" />
                                </svg>
                            </span>

                            <!-- Empty: Gembok Terkunci Kuning Kecokelatan -->
                            <span x-show="u.occupancy_status === 'empty'"
                                  title="Dibeli Tak Dihuni (Kosong)"
                                  aria-label="Dibeli Tak Dihuni (Kosong)"
                                  class="inline-flex items-center justify-center p-1 rounded-md bg-amber-50 text-amber-700 border border-amber-200/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                                </svg>
                            </span>

                            <!-- Unclaimed: Label Harga Abu-abu -->
                            <span x-show="u.occupancy_status === 'unclaimed'"
                                  title="Belum Laku / Tidak Bertuan"
                                  aria-label="Belum Laku / Tidak Bertuan"
                                  class="inline-flex items-center justify-center p-1 rounded-md bg-slate-100 text-slate-600 border border-slate-300/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.5 3A2.5 2.5 0 003 5.5v2.879a2.5 2.5 0 00.732 1.767l6.5 6.5a2.5 2.5 0 003.536 0l2.878-2.878a2.5 2.5 0 000-3.536l-6.5-6.5A2.5 2.5 0 008.38 3H5.5zM6 7a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                                </svg>
                            </span>

                            <!-- Pending: Jam Ungu -->
                            <span x-show="u.occupancy_status === 'pending'"
                                  title="Pending"
                                  aria-label="Pending"
                                  class="inline-flex items-center justify-center p-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </div>

                        <!-- Kolom 2: Pill Pilihan Warga -->
                        <div class="sm:col-span-10">
                            <template x-if="u.members.length > 0">
                                <div class="flex flex-wrap items-center gap-1.5" role="tablist" :aria-label="'Pilih DPT Kavling ' + u.unit_code">
                                    <template x-for="m in u.members" :key="m.membership_id">
                                        <div class="relative inline-flex items-stretch rounded-lg border transition max-w-full"
                                             :class="m.in_dpt
                                                 ? 'bg-emerald-700 text-white border-emerald-700 shadow-2xs ring-1 ring-emerald-300'
                                                 : 'bg-white text-slate-700 border-slate-300'">

                                            <button type="button"
                                                    role="tab"
                                                    :aria-selected="m.in_dpt ? 'true' : 'false'"
                                                    :disabled="busyUnitId === u.unit_id || m.has_voted || (!m.in_dpt && u.has_voted)"
                                                    @click="onSelectMember(u, m)"
                                                    :title="m.in_dpt ? ('Pemegang hak suara (' + unitVotingMode(u) + ')') : 'Klik untuk menetapkan sebagai pemegang hak suara'"
                                                    :class="[
                                                        m.in_dpt ? 'cursor-default' : 'hover:bg-slate-50 cursor-pointer',
                                                        !(hasPhone(m) || m.in_dpt) ? 'rounded-r-lg' : ''
                                                    ]"
                                                    class="px-2.5 py-1 text-xs font-bold flex items-center gap-1.5 rounded-l-lg disabled:opacity-50 text-left min-w-0 leading-tight">
                                                <span class="truncate" x-text="m.name"></span>

                                                <!-- 1. Ikon Kunci Kontak Utama (jika ada) -->
                                                <span x-show="m.is_primary_contact"
                                                      title="Kontak Utama Kavling"
                                                      aria-label="Kontak Utama Kavling"
                                                      :class="m.in_dpt ? 'bg-emerald-900/70 text-amber-200' : 'bg-amber-50 text-amber-700 border border-amber-200/80'"
                                                      class="inline-flex items-center justify-center p-0.5 rounded shrink-0">
                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M10 2a4 4 0 00-3.606 5.716l-3.98 3.979A1 1 0 002.12 12.4v3.6a1 1 0 001 1h3a1 1 0 001-1v-1h1a1 1 0 001-1v-1h1.284A4 4 0 1010 2zm0 3a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>

                                                <!-- 2. Ikon Kotak Suara (setelah kunci bila ada) -->
                                                <span x-show="m.in_dpt"
                                                      title="Nama ini mewakili suara kavling"
                                                      aria-label="Nama ini mewakili suara kavling"
                                                      class="inline-flex items-center justify-center p-0.5 rounded bg-emerald-900/70 text-emerald-100 shrink-0">
                                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path d="M5.75 3.5a.75.75 0 00-.53.22L3.22 5.72a.75.75 0 000 1.06l2 2a.75.75 0 001.06 0l4.5-4.5a.75.75 0 000-1.06l-2-2a.75.75 0 00-.53-.22H5.75z" />
                                                        <path fill-rule="evenodd" d="M2 10.5A1.5 1.5 0 013.5 9h1.19l1.03 1.03a2.25 2.25 0 003.18 0L9.93 9h6.57A1.5 1.5 0 0118 10.5v5A1.5 1.5 0 0116.5 17h-13A1.5 1.5 0 012 15.5v-5zm3 1.25a.75.75 0 01.75-.75h8.5a.75.75 0 010 1.5h-8.5a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>

                                                <!-- 3. Bulatan Warna Luring (Kuning/Amber) / Daring (Biru/Sky) -->
                                                <span x-show="m.in_dpt"
                                                      :title="'Kanal Suara: ' + unitVotingMode(u)"
                                                      :aria-label="'Kanal Suara: ' + unitVotingMode(u)"
                                                      :class="unitVotingMode(u) === 'Daring' ? 'bg-sky-400' : 'bg-amber-400'"
                                                      class="w-2.5 h-2.5 rounded-full ring-1 ring-white/80 shrink-0"></span>
                                            </button>

                                            <!-- Menu Titik Tiga: Ganti Luring/Daring, Kontak WA, & Keluarkan -->
                                            <template x-if="hasPhone(m) || m.in_dpt">
                                                <div class="relative flex items-stretch border-l"
                                                     :class="m.in_dpt ? 'border-emerald-600' : 'border-slate-200'">
                                                    <button type="button"
                                                            @click.stop="toggleMemberMenu(m.membership_id)"
                                                            :aria-expanded="openMenuMembershipId === m.membership_id"
                                                            title="Opsi"
                                                            :class="m.in_dpt ? 'hover:bg-emerald-800 text-emerald-100' : 'hover:bg-slate-100 text-slate-500'"
                                                            class="px-1.5 py-1 rounded-r-lg flex items-center justify-center cursor-pointer">
                                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                            <path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 5.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 5.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" />
                                                        </svg>
                                                    </button>

                                                    <div x-show="openMenuMembershipId === m.membership_id"
                                                         x-cloak
                                                         @click.outside="openMenuMembershipId = null"
                                                         class="absolute right-0 top-full mt-1 w-48 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 z-30 text-left text-slate-800">

                                                        <!-- Pengaturan Kanal Luring / Daring (khusus pemegang hak suara) -->
                                                        <template x-if="m.in_dpt">
                                                            <div class="pb-1 mb-1 border-b border-slate-100">
                                                                <div class="px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                                                    Kanal Hak Suara
                                                                </div>
                                                                <button type="button"
                                                                        @click="setUnitVotingMode(u, 'Luring'); openMenuMembershipId = null"
                                                                        class="w-full text-left flex items-center justify-between px-3 py-1.5 text-xs font-bold hover:bg-slate-50 cursor-pointer"
                                                                        :class="unitVotingMode(u) === 'Luring' ? 'text-amber-700 bg-amber-50/60' : 'text-slate-700'">
                                                                    <span class="inline-flex items-center gap-2">
                                                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400 ring-1 ring-amber-600/30"></span>
                                                                        <span>Luring</span>
                                                                    </span>
                                                                    <span x-show="unitVotingMode(u) === 'Luring'" class="text-[11px]">✓</span>
                                                                </button>
                                                                <button type="button"
                                                                        @click="setUnitVotingMode(u, 'Daring'); openMenuMembershipId = null"
                                                                        class="w-full text-left flex items-center justify-between px-3 py-1.5 text-xs font-bold hover:bg-slate-50 cursor-pointer"
                                                                        :class="unitVotingMode(u) === 'Daring' ? 'text-sky-700 bg-sky-50/60' : 'text-slate-700'">
                                                                    <span class="inline-flex items-center gap-2">
                                                                        <span class="w-2.5 h-2.5 rounded-full bg-sky-400 ring-1 ring-sky-600/30"></span>
                                                                        <span>Daring</span>
                                                                    </span>
                                                                    <span x-show="unitVotingMode(u) === 'Daring'" class="text-[11px]">✓</span>
                                                                </button>
                                                            </div>
                                                        </template>

                                                        <!-- Opsi Kontak WA (jika punya nomor HP) -->
                                                        <template x-if="hasPhone(m)">
                                                            <div>
                                                                <div class="px-3 py-1 border-b border-slate-100 text-[10px] font-mono text-slate-500"
                                                                     x-text="m.phone"></div>
                                                                <a :href="buildWaUrl(u, m)"
                                                                   target="_blank"
                                                                   rel="noopener noreferrer"
                                                                   @click="openMenuMembershipId = null"
                                                                   class="flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50">
                                                                    <span>💬 Kirim Pesan WA</span>
                                                                </a>
                                                                <button type="button"
                                                                        @click="copyPhone(m.phone); openMenuMembershipId = null"
                                                                        class="w-full text-left flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                                    <span>📋 Salin Nomor WA</span>
                                                                </button>
                                                            </div>
                                                        </template>

                                                        <!-- Opsi Keluarkan dari DPT -->
                                                        <template x-if="m.in_dpt">
                                                            <div class="pt-1 mt-1 border-t border-slate-100">
                                                                <button type="button"
                                                                        :disabled="busyUnitId === u.unit_id || u.has_voted"
                                                                        @click="openMenuMembershipId = null; toggleDpt(u.unit_id, null, false)"
                                                                        class="w-full text-left flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50 disabled:opacity-40 cursor-pointer">
                                                                    <span>✕ Keluarkan dari DPT</span>
                                                                </button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="u.members.length === 0">
                                <div class="flex flex-wrap items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 border border-dashed border-slate-300">
                                    <span class="text-[11px] text-slate-500 italic">
                                        Tidak ada warga terdaftar (kavling kosong / belum laku).
                                    </span>
                                    <button x-show="u.in_dpt"
                                            type="button"
                                            :disabled="busyUnitId === u.unit_id || u.has_voted"
                                            @click="toggleDpt(u.unit_id, null, false)"
                                            class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold disabled:opacity-50 cursor-pointer">
                                        Keluarkan dari DPT
                                    </button>
                                </div>
                            </template>
                        </div>

                    </div>
                </template>
            </div>
        </section>

    </div>

    <!-- Modal Preview Cetak & Unduh PDF (DPT & Lembar Absensi) -->
    <div x-show="showPrintModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-6 bg-slate-900/70 backdrop-blur-xs">
        <div class="w-full max-w-4xl max-h-[92vh] rounded-2xl bg-white border border-slate-200 shadow-2xl flex flex-col overflow-hidden">

            <!-- Toolbar Kontrol Preview -->
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex rounded-xl bg-slate-200/80 p-1">
                        <button type="button"
                                @click="printMode = 'dpt'"
                                :class="printMode === 'dpt' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                            📄 Lembar DPT
                        </button>
                        <button type="button"
                                @click="printMode = 'absensi'"
                                :class="printMode === 'absensi' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                            📋 Lembar Absensi
                        </button>
                    </div>

                    <label x-show="printMode === 'dpt'" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="printOptions.showStatusCol" class="rounded border-slate-300 text-emerald-700">
                        <span>Kolom Status</span>
                    </label>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            onclick="window.ppmtPrintActivePreview && window.ppmtPrintActivePreview()"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                        🖨️ Cetak / Simpan PDF
                    </button>
                    <button type="button"
                            @click="closePrintModal()"
                            class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>

            <!-- Pratinjau Visual di Layar -->
            <div class="overflow-y-auto p-5 sm:p-8 bg-slate-100/70 flex-1">
                <div id="dptPreviewDocument" class="bg-white mx-auto max-w-3xl p-6 sm:p-10 shadow-sm border border-slate-200 text-slate-900 space-y-6">

                    <!-- Kop Dokumen -->
                    <div data-print-role="kop" class="text-center border-b-2 border-slate-900 pb-4 space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-widest text-slate-600">
                            Tim Penjaringan dan Penyaringan • Panitia Pemilihan
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold uppercase tracking-wide text-slate-950"
                            x-text="printMode === 'dpt' ? 'DAFTAR PEMILIH TETAP (DPT) KAVLING RUMAH' : 'DAFTAR HADIR / LEMBAR ABSENSI PEMILIH'"></h2>
                        <div class="text-xs font-bold text-slate-800" x-text="activeElection?.title || '-'"></div>
                        <div class="text-[11px] text-slate-600">
                            Perumahan Pesona Mandiri • RT 5B RW 02, Desa Jeru, Kec. Turen, Kab. Malang
                        </div>
                    </div>

                    <!-- Metadata Ringkas -->
                    <div data-print-role="meta" class="flex flex-wrap items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2.5">
                        <div>
                            Total Kavling Terdaftar:
                            <strong class="font-mono" x-text="dptApprovedRows.length + ' Kavling'"></strong>
                            <span class="text-slate-500 ml-1" x-text="'(' + groupedDptByBlock.length + ' Blok)'"></span>
                        </div>
                        <div>
                            Tanggal Cetak:
                            <strong x-text="formattedPrintDate()"></strong>
                        </div>
                    </div>

                    <!-- Kelompok per Blok -->
                    <div class="space-y-6">
                        <template x-for="grp in groupedDptByBlock" :key="'preview-block-' + grp.block">
                            <div data-print-role="block" class="border border-slate-400 rounded-lg overflow-hidden">
                                <div data-print-role="block-header" class="bg-slate-200 border-b border-slate-400 px-3 py-2 flex items-center justify-between">
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-900"
                                          x-text="grp.label"></span>
                                    <span class="text-[11px] font-mono font-bold text-slate-700"
                                          x-text="grp.items.length + ' Kavling'"></span>
                                </div>

                                <div x-show="printMode === 'dpt'">
                                    <table class="w-full text-left border-collapse text-xs">
                                        <thead>
                                            <tr class="bg-slate-50 text-slate-900 font-bold uppercase text-[11px]">
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5 w-11 text-center">No</th>
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5 w-28">Kavling</th>
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5">Nama Pemegang Hak Suara</th>
                                                <th x-show="printOptions.showStatusCol"
                                                    class="border-b border-slate-400 py-1.5 px-2.5 w-28 text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(item, idx) in grp.items" :key="'preview-dpt-' + item.unit_id">
                                                <tr :class="idx < grp.items.length - 1 ? 'border-b border-slate-300' : ''">
                                                    <td class="border-r border-slate-300 py-1.5 px-2.5 text-center font-mono" x-text="idx + 1"></td>
                                                    <td class="border-r border-slate-300 py-1.5 px-2.5 font-mono font-bold" x-text="item.unit_code"></td>
                                                    <td class="border-r border-slate-300 py-1.5 px-2.5 font-semibold" x-text="item.dpt_voter_name || '-'"></td>
                                                    <td x-show="printOptions.showStatusCol"
                                                        class="py-1.5 px-2.5 text-center text-[11px]"
                                                        x-text="item.has_voted ? 'Sudah Memilih' : 'Terdaftar'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>

                                <div x-show="printMode === 'absensi'">
                                    <table class="w-full text-left border-collapse text-xs">
                                        <thead>
                                            <tr class="bg-slate-50 text-slate-900 font-bold uppercase text-[11px]">
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5 w-11 text-center">No</th>
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5 w-28">Kavling</th>
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5">Nama Pemilih Terdaftar</th>
                                                <th class="border-b border-r border-slate-400 py-1.5 px-2.5 w-24 text-center">Jam Hadir</th>
                                                <th class="border-b border-slate-400 py-1.5 px-2.5 w-36 text-center">Tanda Tangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(item, idx) in grp.items" :key="'preview-abs-' + item.unit_id">
                                                <tr :class="idx < grp.items.length - 1 ? 'border-b border-slate-300' : ''">
                                                    <td class="border-r border-slate-300 py-2.5 px-2.5 text-center font-mono" x-text="idx + 1"></td>
                                                    <td class="border-r border-slate-300 py-2.5 px-2.5 font-mono font-bold" x-text="item.unit_code"></td>
                                                    <td class="border-r border-slate-300 py-2.5 px-2.5 font-semibold" x-text="item.dpt_voter_name || '-'"></td>
                                                    <td class="border-r border-slate-300 py-2.5 px-2.5 text-center text-[11px] text-slate-500">..... : .....</td>
                                                    <td class="py-2.5 px-2.5 text-[10px] text-slate-400 align-bottom">
                                                        <span x-text="(idx + 1) + '. ........................'"></span>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Footer Tanda Tangan Panitia -->
                    <div data-print-role="footer" class="pt-4 grid grid-cols-2 gap-8 text-xs">
                        <div class="text-slate-600 text-[11px] space-y-1">
                            <p class="font-bold text-slate-800">Catatan Ketentuan:</p>
                            <p>1. Setiap kavling terdaftar memiliki 1 (satu) hak suara sah.</p>
                            <p>2. Dokumen dikelompokkan per blok kavling dan dicetak dari Sistem PPMT.</p>
                        </div>

                        <div data-print-role="sign" class="text-center space-y-14">
                            <div>
                                <div>Turen, <span x-text="formattedPrintDate()"></span></div>
                                <div class="font-bold">Ketua Tim Formatur</div>
                            </div>
                            <div class="font-bold underline">
                                ( ________________________ )
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Aman: Hapus Semua DPT -->
    <div x-show="showClearModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="closeClearModal()"
             class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 uppercase">
                        Tindakan Destruktif
                    </span>
                    <h3 class="text-base font-extrabold text-slate-900">
                        Hapus Semua DPT Sesi Ini?
                    </h3>
                </div>
                <button type="button"
                        @click="closeClearModal()"
                        class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1.5">
                <p>
                    Anda akan menghapus seluruh <strong x-text="summary.in_dpt"></strong> kavling terdaftar dari DPT pada sesi
                    <strong x-text="activeElection?.title || '-'"></strong>.
                </p>
                <p class="text-[11px] text-rose-700">
                    Tindakan ini akan mengosongkan tabel DPT dan dicatat di log audit pengurus. Anda harus memilih ulang perwakilan per kavling setelahnya.
                </p>
            </div>

            <div class="space-y-1.5">
                <label for="clearConfirmInput" class="block text-xs font-bold text-slate-700">
                    Ketik <span class="font-mono px-1.5 py-0.5 rounded bg-slate-100 text-rose-700 select-all">HAPUS SEMUA DPT</span> untuk melanjutkan:
                </label>
                <input id="clearConfirmInput"
                       type="text"
                       x-model="clearConfirmInput"
                       @keydown.enter.prevent="if (isClearPhraseValid && !clearingAll) confirmClearAllDpt()"
                       placeholder="HAPUS SEMUA DPT"
                       autocomplete="off"
                       class="w-full rounded-xl border-slate-300 font-mono text-sm uppercase focus:border-rose-500 focus:ring-rose-500">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        @click="closeClearModal()"
                        :disabled="clearingAll"
                        class="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        @click="confirmClearAllDpt()"
                        :disabled="!isClearPhraseValid || clearingAll"
                        class="px-4 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold cursor-pointer">
                    <span x-text="clearingAll ? 'Menghapus...' : 'Ya, Hapus Semua DPT'"></span>
                </button>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
window.ppmtPrintActivePreview = function () {
    const previewEl = document.getElementById('dptPreviewDocument');
    if (!previewEl) return;

    let portal = document.getElementById('ppmtPrintPortal');
    if (!portal) {
        portal = document.createElement('div');
        portal.id = 'ppmtPrintPortal';
        portal.style.display = 'none';
        document.body.appendChild(portal);
    }

    portal.innerHTML = '';
    const clonedDoc = previewEl.cloneNode(true);
    clonedDoc.removeAttribute('id');
    clonedDoc.style.maxWidth = '100%';
    clonedDoc.style.boxShadow = 'none';
    clonedDoc.style.border = 'none';
    clonedDoc.style.padding = '0';
    clonedDoc.style.margin = '0';
    portal.appendChild(clonedDoc);

    const cleanup = () => {
        document.body.classList.remove('ppmt-printing');
        if (portal) {
            portal.style.display = 'none';
            portal.innerHTML = '';
        }
        window.removeEventListener('afterprint', cleanup);
    };

    window.addEventListener('afterprint', cleanup);
    document.body.classList.add('ppmt-printing');
    portal.style.display = 'block';

    window.print();

    setTimeout(cleanup, 1000);
};

function ppmtElectionDptPanel() {
    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        busyUnitId: null,
        openMenuMembershipId: null,
        votingModesByUnit: {},
        showPrintModal: false,
        printMode: 'dpt',
        printOptions: {
            showStatusCol: true
        },
        showClearModal: false,
        clearConfirmInput: '',
        clearingAll: false,
        elections: [],
        selectedElectionId: '',
        rows: [],
        summary: {
            total_rumah: 0,
            in_dpt: 0,
            not_in_dpt: 0,
            no_member: 0,
            voted_count: 0
        },
        dptFilter: 'all',
        occupancyFilter: 'ALL',
        search: '',
        toastMessage: '',
        toastType: 'success',

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        notify(type, msg) {
            this.toastType = type;
            this.toastMessage = msg;
        },

        unitVotingMode(unit) {
            const key = String((unit && unit.unit_id) || '');
            return this.votingModesByUnit[key] || 'Luring';
        },

        async setUnitVotingMode(unit, mode) {
            if (!unit || !this.selectedElectionId || this.busyUnitId) return;
            const apiMode = mode === 'Daring' ? 'online' : 'onsite';
            const unitId = unit.unit_id;
            const key = String(unitId || '');
            const prevMode = this.votingModesByUnit[key] || 'Luring';

            this.votingModesByUnit[key] = mode;
            this.busyUnitId = unitId;

            try {
                const res = await fetch('/api/v1/elections/manage/' + this.selectedElectionId + '/dpt/voting-mode', {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_id: unitId,
                        voting_mode: apiMode
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message || ('Mode pemilihan Kavling ' + unit.unit_code + ' diperbarui menjadi ' + mode + '.'));
                    await this.loadDptUnits();
                } else {
                    this.votingModesByUnit[key] = prevMode;
                    this.notify('error', json.message || 'Gagal memperbarui mode pemilihan.');
                }
            } catch (e) {
                this.votingModesByUnit[key] = prevMode;
                this.notify('error', 'Terjadi kesalahan jaringan saat menyimpan mode pemilihan.');
            } finally {
                this.busyUnitId = null;
            }
        },

        get activeElection() {
            const selId = String(this.selectedElectionId);
            return this.elections.find(e => String(e.id) === selId) || null;
        },

        get dptApprovedRows() {
            return (this.rows || [])
                .filter(u => Boolean(u && u.in_dpt))
                .map(u => {
                    const selectedMember = (u.members || []).find(m => Boolean(m && m.in_dpt));
                    return Object.assign({}, u, {
                        dpt_voter_phone: selectedMember ? (selectedMember.phone || '') : ''
                    });
                })
                .sort((a, b) => Number(a.unit_id) - Number(b.unit_id));
        },

        extractBlockCode(unitCode) {
            const raw = String(unitCode || '').trim().toUpperCase();
            if (!raw) return 'LAINNYA';
            let letters = '';
            for (let i = 0; i < raw.length; i++) {
                const ch = raw.charAt(i);
                if (ch >= 'A' && ch <= 'Z') {
                    letters += ch;
                } else {
                    break;
                }
            }
            return letters || 'LAINNYA';
        },

        get groupedDptByBlock() {
            const groups = [];
            const indexMap = new Map();

            for (const row of this.dptApprovedRows) {
                const blockCode = this.extractBlockCode(row.unit_code);
                if (!indexMap.has(blockCode)) {
                    const groupObj = {
                        block: blockCode,
                        label: blockCode === 'LAINNYA' ? 'Kavling Lainnya' : 'Blok ' + blockCode,
                        items: []
                    };
                    indexMap.set(blockCode, groupObj);
                    groups.push(groupObj);
                }
                indexMap.get(blockCode).items.push(row);
            }

            return groups;
        },

        openPrintModal(mode) {
            if (this.dptApprovedRows.length === 0) return;
            this.printMode = mode === 'absensi' ? 'absensi' : 'dpt';
            this.showPrintModal = true;
        },

        closePrintModal() {
            this.showPrintModal = false;
        },

        triggerPrintPdf() {
            if (typeof window.ppmtPrintActivePreview === 'function') {
                window.ppmtPrintActivePreview();
            }
        },

        formattedPrintDate() {
            return new Date().toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        },

        get canClearAllDpt() {
            if (!this.selectedElectionId || this.clearingAll) return false;
            if (this.activeElection && this.activeElection.status === 'closed') return false;
            if (Number(this.summary.in_dpt || 0) === 0) return false;
            if (Number(this.summary.voted_count || 0) > 0) return false;
            return true;
        },

        get clearAllDisabledReason() {
            if (!this.selectedElectionId) return 'Pilih sesi pemilihan terlebih dahulu';
            if (this.activeElection && this.activeElection.status === 'closed') return 'Sesi pemilihan sudah ditutup';
            if (Number(this.summary.in_dpt || 0) === 0) return 'Belum ada data DPT untuk dihapus';
            if (Number(this.summary.voted_count || 0) > 0) return 'Tidak dapat menghapus DPT karena sudah ada suara masuk';
            return 'Hapus seluruh daftar DPT pada sesi pemilihan ini';
        },

        get isClearPhraseValid() {
            return (this.clearConfirmInput || '').trim().toUpperCase() === 'HAPUS SEMUA DPT';
        },

        openClearModal() {
            if (!this.canClearAllDpt) return;
            this.clearConfirmInput = '';
            this.showClearModal = true;
            this.$nextTick(() => {
                const el = document.getElementById('clearConfirmInput');
                if (el) el.focus();
            });
        },

        closeClearModal() {
            if (this.clearingAll) return;
            this.showClearModal = false;
            this.clearConfirmInput = '';
        },

        async confirmClearAllDpt() {
            if (!this.isClearPhraseValid || !this.selectedElectionId || this.clearingAll) return;
            this.clearingAll = true;
            try {
                const res = await fetch('/api/v1/elections/manage/' + this.selectedElectionId + '/dpt', {
                    method: 'DELETE',
                    headers: this.headers(),
                    body: JSON.stringify({
                        confirm_phrase: this.clearConfirmInput.trim().toUpperCase()
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.showClearModal = false;
                    this.clearConfirmInput = '';
                    this.notify('success', json.message);
                    await this.loadDptUnits();
                } else {
                    this.notify('error', json.message || 'Gagal menghapus seluruh DPT.');
                }
            } finally {
                this.clearingAll = false;
            }
        },

        occupancyLabel(status) {
            const map = {
                occupied: 'Dihuni',
                rented: 'Disewakan',
                empty: 'Kosong (Tak Dihuni)',
                unclaimed: 'Belum Laku / Tidak Bertuan',
                pending: 'Pending'
            };
            return map[status] || status || '-';
        },

        hasPhone(member) {
            const raw = String((member && member.phone) || '');
            let digits = '';
            for (let i = 0; i < raw.length; i++) {
                const ch = raw.charAt(i);
                if (ch >= '0' && ch <= '9') digits += ch;
            }
            return digits.length >= 8;
        },

        normalizeWaDigits(rawPhone) {
            const raw = String(rawPhone || '');
            let digits = '';
            for (let i = 0; i < raw.length; i++) {
                const ch = raw.charAt(i);
                if (ch >= '0' && ch <= '9') digits += ch;
            }
            if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            } else if (digits.startsWith('8')) {
                digits = '62' + digits;
            }
            return digits;
        },

        buildWaUrl(unit, member) {
            const digits = this.normalizeWaDigits(member && member.phone);
            if (!digits) return '#';

            const electionTitle = (this.activeElection && this.activeElection.title) ? this.activeElection.title : 'Pemilihan RT';
            const text = 'Assalamualaikum Bapak/Ibu ' + member.name + ' (Kavling ' + unit.unit_code + '), terkait pendataan DPT ' + electionTitle + '...';

            return 'https://wa.me/' + digits + '?text=' + encodeURIComponent(text);
        },

        toggleMemberMenu(membershipId) {
            this.openMenuMembershipId = this.openMenuMembershipId === membershipId ? null : membershipId;
        },

        async copyPhone(phone) {
            if (!phone) return;
            try {
                await navigator.clipboard.writeText(phone);
                this.notify('success', 'Nomor ' + phone + ' berhasil disalin.');
            } catch (e) {
                this.notify('error', 'Gagal menyalin nomor telepon.');
            }
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            const res = await fetch('/api/v1/elections/manage', { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json();
            if (res.ok) {
                this.elections = json.data || [];
                if (this.elections.length > 0) {
                    this.selectedElectionId = String(this.elections[0].id);
                    await this.loadDptUnits();
                }
            } else {
                this.notify('error', json.message || 'Gagal memuat sesi pemilihan.');
            }
            this.loading = false;
        },

        async loadDptUnits() {
            if (!this.selectedElectionId) return;
            const res = await fetch('/api/v1/elections/manage/' + this.selectedElectionId + '/dpt-candidates', {
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                const nextRows = json.data || [];
                this.rows = nextRows;
                const nextModes = {};
                for (const item of nextRows) {
                    if (item && item.unit_id !== undefined) {
                        nextModes[String(item.unit_id)] = item.voting_mode === 'online' ? 'Daring' : 'Luring';
                    }
                }
                this.votingModesByUnit = nextModes;
                this.summary = Object.assign({
                    total_rumah: 0,
                    in_dpt: 0,
                    not_in_dpt: 0,
                    no_member: 0,
                    voted_count: 0
                }, json.summary || {});
            } else {
                this.notify('error', json.message || 'Gagal memuat data unit rumah.');
            }
        },

        async onSelectMember(unit, member) {
            if (!unit || !member || member.in_dpt) return;
            this.openMenuMembershipId = null;
            await this.toggleDpt(unit.unit_id, member.user_id, true);
        },

        async toggleDpt(unitId, voterUserId, include) {
            if (!this.selectedElectionId || this.busyUnitId) return;
            this.busyUnitId = unitId;
            try {
                const res = await fetch('/api/v1/elections/manage/' + this.selectedElectionId + '/dpt-toggle', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_id: unitId,
                        voter_user_id: voterUserId,
                        include: include
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message);
                    await this.loadDptUnits();
                } else {
                    this.notify('error', json.message || 'Gagal memperbarui status DPT.');
                }
            } finally {
                this.busyUnitId = null;
            }
        },

        get filteredRows() {
            const q = (this.search || '').trim().toLowerCase();
            const dptFilter = this.dptFilter;
            const occupancyFilter = this.occupancyFilter;

            return (this.rows || [])
                .filter(u => {
                    if (dptFilter === 'in' && !u.in_dpt) return false;
                    if (dptFilter === 'out' && u.in_dpt) return false;
                    if (occupancyFilter !== 'ALL' && u.occupancy_status !== occupancyFilter) return false;

                    if (!q) return true;
                    const matchMember = (u.members || []).some(m =>
                        (m.name || '').toLowerCase().includes(q) ||
                        (m.phone || '').toLowerCase().includes(q)
                    );
                    return (u.unit_code || '').toLowerCase().includes(q) || matchMember;
                })
                .sort((a, b) => Number(a.unit_id) - Number(b.unit_id));
        }
    };
}
</script>
@endpush
@endsection