<!-- MODAL BACA PENGUMUMAN LENGKAP -->
<div x-show="selectedAnnouncement !== null"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/55 backdrop-blur-[2px] overflow-y-auto">
    <div @click.away="selectedAnnouncement = null"
         class="bg-white dark:bg-[#26231F] rounded-2xl shadow-2xl border border-slate-200/90 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[88dvh] flex flex-col overflow-hidden my-auto">

        <!-- Header Modal -->
        <div class="px-5 sm:px-6 py-3.5 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0 bg-slate-50/60">
            <div class="flex flex-wrap items-center gap-2">
                <span x-show="selectedAnnouncement?.is_pinned"
                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300/80">
                    <svg class="w-2.5 h-2.5 text-amber-700" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M16 3a1 1 0 0 1 .707.293l4 4a1 1 0 0 1-.493 1.686l-3.437.687-2.61 2.61.556 3.337a1 1 0 0 1-1.693.88L9.5 12.963l-4.793 4.794a1 1 0 0 1-1.414-1.414L8.086 11.55 4.557 8.02a1 1 0 0 1 .88-1.693l3.337.556 2.61-2.61.687-3.437A1 1 0 0 1 13.757.343L16 3Z"/>
                    </svg>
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
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Konten Utama Pengumuman -->
        <div class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div class="space-y-2">
                <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug tracking-tight"
                    x-text="selectedAnnouncement?.title"></h3>

                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px] inline-flex items-center justify-center shrink-0"
                          x-text="(selectedAnnouncement?.author || 'P').charAt(0).toUpperCase()"></span>
                    <span x-text="selectedAnnouncement?.author || 'Pengurus Paguyuban PPMT'"></span>
                </div>
            </div>

            <div class="pt-3.5 border-t border-slate-100 text-[13.5px] sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line"
                 x-text="selectedAnnouncement?.body"></div>
        </div>

        <!-- Footer Modal -->
        <div class="px-5 sm:px-6 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <button type="button"
                    @click="copyAnnouncementText(selectedAnnouncement)"
                    :class="copiedAnnouncement
                        ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                        : 'border-slate-200 bg-white dark:bg-[#26231F] hover:bg-emerald-50 hover:border-emerald-300 text-slate-700 hover:text-emerald-800'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-semibold transition cursor-pointer">
                <svg x-show="!copiedAnnouncement" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <svg x-show="copiedAnnouncement" x-cloak class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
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