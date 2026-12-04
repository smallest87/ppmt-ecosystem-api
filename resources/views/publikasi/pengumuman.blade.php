@extends('layouts.app')

@section('title', 'Pengumuman Warga — PPMT')
@section('subpage_title', 'Pengumuman Warga')
@section('subpage_back_url', '/dashboard')

@section('content')
<div x-data="ppmtAnnouncementsPage()"
     x-init="init()"
     x-effect="document.body.classList.toggle('overflow-hidden', selectedAnnouncement !== null)"
     @keydown.escape.window="selectedAnnouncement = null"
     class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Header Ringkas -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] tracking-tight">
                Pengumuman Lingkungan
            </h1>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">
                Pilih bulan pada kalender untuk menelusuri pengumuman warga PPMT.
            </p>
        </div>
        <span class="self-start sm:self-auto px-3 py-1 rounded-full text-xs font-bold bg-rumah-amber/20 dark:bg-[#E6B85C]/20 text-rumah-charcoal dark:text-[#F3EFE6]"
              x-text="filteredAnnouncements.length + ' pengumuman tampil'"></span>
    </div>

    <!-- BAGIAN 1: WIDGET KALENDER BULANAN -->
    <section aria-label="Kalender Pengumuman Bulanan"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button"
                        @click="changeMonth(-1)"
                        aria-label="Bulan sebelumnya"
                        class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#322E28] text-slate-700 dark:text-[#F3EFE6] inline-flex items-center justify-center transition cursor-pointer">
                    &lsaquo;
                </button>

                <div class="px-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]"
                        x-text="activeMonthLabel"></h2>
                </div>

                <button type="button"
                        @click="changeMonth(1)"
                        aria-label="Bulan berikutnya"
                        class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#322E28] text-slate-700 dark:text-[#F3EFE6] inline-flex items-center justify-center transition cursor-pointer">
                    &rsaquo;
                </button>

                <button type="button"
                        @click="goToCurrentMonth()"
                        class="ml-1 px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 dark:border-[#38332C] text-slate-600 dark:text-[#B5ADA0] hover:bg-slate-50 dark:hover:bg-[#26231F] transition cursor-pointer">
                    Bulan Ini
                </button>
            </div>

            <div class="flex items-center gap-2">
                <label for="bulan-pengumuman" class="sr-only">Pilih Bulan</label>
                <input id="bulan-pengumuman"
                       type="month"
                       x-model="selectedMonthKey"
                       @change="selectedDayIso = null"
                       class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#26231F] text-slate-800 dark:text-[#F3EFE6]">

                <button x-show="selectedDayIso"
                        x-cloak
                        type="button"
                        @click="selectedDayIso = null"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] cursor-pointer">
                    Reset Tanggal
                </button>
            </div>
        </div>

        <!-- Nama Hari -->
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#8E8578]">
            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>

        <!-- Grid Tanggal -->
        <div class="grid grid-cols-7 gap-1.5">
            <template x-for="cell in calendarCells" :key="cell.key">
                <button type="button"
                        :disabled="!cell.inMonth"
                        @click="selectDay(cell)"
                        :class="[
                            !cell.inMonth ? 'opacity-25 cursor-default' : 'cursor-pointer',
                            cell.iso === selectedDayIso
                                ? 'bg-emerald-800 dark:bg-[#778C56] text-white dark:text-[#141311] font-extrabold ring-2 ring-emerald-500/30'
                                : cell.count > 0
                                    ? 'bg-amber-50/90 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border border-amber-200/80 dark:border-[#E6B85C]/30 hover:bg-amber-100/80'
                                    : 'bg-slate-50/70 dark:bg-[#26231F]/60 text-slate-700 dark:text-[#B5ADA0] hover:bg-slate-100 dark:hover:bg-[#26231F]'
                        ]"
                        class="h-11 sm:h-12 rounded-xl flex flex-col items-center justify-center transition relative">
                    <span class="text-xs sm:text-sm leading-none" x-text="cell.day"></span>
                    <span x-show="cell.count > 0"
                          class="mt-1 inline-flex items-center gap-0.5 text-[10px] font-extrabold leading-none"
                          :class="cell.iso === selectedDayIso ? 'text-white dark:text-[#141311]' : 'text-amber-700 dark:text-[#F3D28A]'">
                        &bull; <span x-text="cell.count"></span>
                    </span>
                </button>
            </template>
        </div>
    </section>

    <!-- BAGIAN 2: DAFTAR KARTU PENGUMUMAN KOMPAK -->
    <section aria-label="Daftar Pengumuman" class="space-y-3">
        <!-- Loading -->
        <div x-show="loading"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] p-8 text-center text-sm text-slate-500 dark:text-[#B5ADA0]">
            Memuat daftar pengumuman...
        </div>

        <!-- Kosong -->
        <div x-show="!loading && filteredAnnouncements.length === 0"
             x-cloak
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] p-8 text-center text-sm text-slate-500 dark:text-[#B5ADA0]">
            Tidak ada pengumuman pada periode yang dipilih.
        </div>

        <!-- Kartu Kompak -->
        <div x-show="!loading && filteredAnnouncements.length > 0"
             x-cloak
             class="space-y-2.5">
            <template x-for="item in filteredAnnouncements" :key="item.id">
                <article @click="openDetail(item)"
                         role="button"
                         tabindex="0"
                         @keydown.enter.prevent="openDetail(item)"
                         class="group bg-rumah-white dark:bg-[#1D1B18] hover:bg-slate-50/90 dark:hover:bg-[#26231F]/80 rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] p-3.5 sm:p-4 transition cursor-pointer flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span x-show="item.is_pinned"
                                  class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border border-amber-300/80 dark:border-[#E6B85C]/35">
                                Pin
                            </span>
                            <span :class="item.badgeClass"
                                  class="px-2 py-0.5 rounded-md text-[10px] font-bold border"
                                  x-text="item.category"></span>
                            <span class="text-[11px] text-slate-400 dark:text-[#8E8578]" x-text="item.date"></span>
                        </div>

                        <h3 class="text-sm sm:text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-emerald-800 dark:group-hover:text-[#C5DC9E] transition truncate"
                            x-text="item.title"></h3>

                        <p class="text-xs text-slate-600 dark:text-[#B5ADA0] line-clamp-2"
                           x-text="item.excerpt"></p>
                    </div>

                    <span class="text-xs font-bold text-slate-400 group-hover:text-emerald-700 dark:group-hover:text-[#C5DC9E] shrink-0 pt-1">
                        Baca &rarr;
                    </span>
                </article>
            </template>
        </div>
    </section>

    <!-- MODAL DETAIL PENGUMUMAN -->
    <div x-show="selectedAnnouncement !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/55 backdrop-blur-[2px] overflow-y-auto">
        <div @click.away="selectedAnnouncement = null"
             class="bg-white dark:bg-[#26231F] rounded-2xl shadow-2xl border border-slate-200/90 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[88dvh] flex flex-col overflow-hidden my-auto">

            <div class="px-5 sm:px-6 py-3.5 border-b border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-3 shrink-0 bg-slate-50/60 dark:bg-[#1D1B18]">
                <div class="flex flex-wrap items-center gap-2">
                    <span x-show="selectedAnnouncement?.is_pinned"
                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300/80">
                        Disematkan
                    </span>
                    <span :class="selectedAnnouncement?.badgeClass"
                          class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border"
                          x-text="selectedAnnouncement?.category"></span>
                    <span class="text-xs font-medium text-slate-400" x-text="selectedAnnouncement?.date"></span>
                </div>
                <button type="button"
                        @click="selectedAnnouncement = null"
                        aria-label="Tutup modal"
                        class="w-7 h-7 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer shrink-0">
                    &times;
                </button>
            </div>

            <div class="p-5 sm:p-6 space-y-4 overflow-y-auto">
                <div class="space-y-2">
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-[#F3EFE6] leading-snug tracking-tight"
                        x-text="selectedAnnouncement?.title"></h3>
                    <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-[#B5ADA0]">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px] inline-flex items-center justify-center shrink-0"
                              x-text="(selectedAnnouncement?.author || 'P').charAt(0).toUpperCase()"></span>
                        <span x-text="selectedAnnouncement?.author || 'Pengurus Paguyuban PPMT'"></span>
                    </div>
                </div>

                <div class="pt-3.5 border-t border-slate-100 dark:border-[#322E28] text-[13.5px] sm:text-sm text-slate-700 dark:text-[#E2DBD0] leading-relaxed whitespace-pre-line"
                     x-text="selectedAnnouncement?.body"></div>
            </div>

            <div class="px-5 sm:px-6 py-3.5 bg-slate-50/80 dark:bg-[#1D1B18] border-t border-slate-100 dark:border-[#322E28] flex items-center justify-between gap-3 shrink-0">
                <button type="button"
                        @click="copyAnnouncementText(selectedAnnouncement)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#26231F] text-slate-700 dark:text-[#F3EFE6] text-xs font-semibold hover:bg-emerald-50 transition cursor-pointer">
                    <span x-text="copiedAnnouncement ? 'Tersalin' : 'Salin Isi'"></span>
                </button>

                <button type="button"
                        @click="selectedAnnouncement = null"
                        class="px-5 py-2 rounded-xl bg-emerald-900 hover:bg-emerald-950 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtAnnouncementsPage() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    const currentMonthKey = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`;

    return {
        loading: true,
        announcements: [],
        selectedMonthKey: currentMonthKey,
        selectedDayIso: null,
        selectedAnnouncement: null,
        copiedAnnouncement: false,

        async init() {
            await this.fetchAnnouncements();
        },

        async fetchAnnouncements() {
            this.loading = true;
            try {
                const token = localStorage.getItem('ppmt_token') || '';
                const headers = { 'Accept': 'application/json' };
                if (token) headers['Authorization'] = `Bearer ${token}`;

                const res = await fetch('/api/v1/announcements', { headers });
                if (res.ok) {
                    const json = await res.json();
                    this.announcements = Array.isArray(json.data) ? json.data : [];
                }
            } catch (_) {
                this.announcements = [];
            } finally {
                this.loading = false;
            }
        },

        get activeMonthParts() {
            const [y, m] = (this.selectedMonthKey || currentMonthKey).split('-').map(Number);
            return { year: y || now.getFullYear(), monthIndex: (m || (now.getMonth() + 1)) - 1 };
        },

        get activeMonthLabel() {
            const { year, monthIndex } = this.activeMonthParts;
            return new Date(year, monthIndex, 1).toLocaleDateString('id-ID', {
                month: 'long',
                year: 'numeric',
            });
        },

        changeMonth(delta) {
            const { year, monthIndex } = this.activeMonthParts;
            const target = new Date(year, monthIndex + delta, 1);
            this.selectedMonthKey = `${target.getFullYear()}-${pad(target.getMonth() + 1)}`;
            this.selectedDayIso = null;
        },

        goToCurrentMonth() {
            this.selectedMonthKey = currentMonthKey;
            this.selectedDayIso = null;
        },

        get calendarCells() {
            const { year, monthIndex } = this.activeMonthParts;
            const firstDay = new Date(year, monthIndex, 1);
            const lastDay = new Date(year, monthIndex + 1, 0);
            const startWeekday = firstDay.getDay(); // 0 = Min
            const totalDays = lastDay.getDate();

            const countByIso = {};
            for (const item of this.announcements) {
                const iso = item.date_iso || '';
                if (iso) countByIso[iso] = (countByIso[iso] || 0) + 1;
            }

            const cells = [];
            for (let i = 0; i < startWeekday; i++) {
                cells.push({ key: `pad-${i}`, day: '', iso: '', inMonth: false, count: 0 });
            }
            for (let d = 1; d <= totalDays; d++) {
                const iso = `${year}-${pad(monthIndex + 1)}-${pad(d)}`;
                cells.push({
                    key: iso,
                    day: d,
                    iso,
                    inMonth: true,
                    count: countByIso[iso] || 0,
                });
            }
            return cells;
        },

        selectDay(cell) {
            if (!cell.inMonth) return;
            this.selectedDayIso = this.selectedDayIso === cell.iso ? null : cell.iso;
        },

        get filteredAnnouncements() {
            return this.announcements.filter((item) => {
                if (this.selectedDayIso) {
                    return item.date_iso === this.selectedDayIso;
                }
                if (this.selectedMonthKey && item.month_key) {
                    return item.month_key === this.selectedMonthKey;
                }
                return true;
            });
        },

        openDetail(item) {
            this.copiedAnnouncement = false;
            this.selectedAnnouncement = item;
        },

        async copyAnnouncementText(item) {
            if (!item) return;
            const text = `${item.title}\n(${item.date || ''})\n\n${item.body || ''}`;
            try {
                await navigator.clipboard.writeText(text);
                this.copiedAnnouncement = true;
                setTimeout(() => { this.copiedAnnouncement = false; }, 1800);
            } catch (_) {}
        },
    };
}
</script>
@endpush
@endsection