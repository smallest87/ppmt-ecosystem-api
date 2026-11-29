<!-- Kartu Agenda Lingkungan: Judul Lebih Besar di Atas, Ikon Mata + Visibilitas Keabuan di Bawah -->
<section x-data="{
             fallbackAgendas: [
                 { id: 'mock-ag-1', title: 'Kerja Bakti Rutin & Pembersihan Drainase Blok', visibility: 'public', visibility_label: 'Seluruh Warga', count: 1 },
                 { id: 'mock-ag-2', title: 'Rapat Koordinasi Keamanan & Portal Lingkungan', visibility: 'block', visibility_label: 'Khusus Blok', count: 1 },
                 { id: 'mock-ag-3', title: 'Musyawarah Terbatas Pengurus & Koordinator Zona', visibility: 'invite_only', visibility_label: 'Undangan Terbatas', count: 1 }
             ],
             get displayAgendaList() {
                 const realGroups = Array.isArray(this.groupedAgendaNotifications) ? this.groupedAgendaNotifications : [];
                 const normalizedReal = realGroups.map((g, i) => ({
                     id: g?.key ?? ('real-ag-' + i),
                     title: (g?.count ?? 0) + ' Agenda aktif untuk ' + (g?.label || 'Seluruh Warga'),
                     visibility: g?.visibility || 'public',
                     visibility_label: g?.label || 'Seluruh Warga',
                     count: g?.count ?? 0
                 }));
                 if (normalizedReal.length >= 3) {
                     return normalizedReal;
                 }
                 const needed = 3 - normalizedReal.length;
                 return [...normalizedReal, ...this.fallbackAgendas.slice(0, needed)];
             }
         }"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-5 flex flex-col justify-between gap-4 h-full">
    <div class="space-y-3">
        <div class="flex items-center justify-between gap-2 border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Agenda Lingkungan</h2>
            <a x-show="canPublishNews"
               href="/pengurus/publikasi#agenda"
               class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-rumah-sand dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#433D35] hover:bg-rumah-amber/25 dark:bg-[#E6B85C]/20 transition">
                + Kelola
            </a>
        </div>

        <div class="space-y-2.5">
            <template x-for="(ag, idx) in displayAgendaList" :key="ag?.id ?? idx">
                <a :href="'/komunitas/agenda?visibility=' + encodeURIComponent(ag?.visibility || 'public')"
                   :class="(ag?.visibility) === 'invite_only'
                       ? 'bg-rumah-sand/55 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] dark:bg-[#26231F] border-rumah-pebble/30 dark:border-[#433D35] border-l-4 border-l-rumah-pebble'
                       : ((ag?.visibility) === 'block'
                           ? 'bg-rumah-sand/65 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] dark:bg-[#26231F] border-rumah-amber/45 border-l-4 border-l-rumah-amber'
                           : 'bg-rumah-sand/45 dark:bg-[#26231F] hover:bg-rumah-sand/85 dark:hover:bg-[#2F2B26] border-rumah-sage/35 border-l-4 border-l-rumah-sage')"
                   class="flex items-center justify-between gap-3 p-3 rounded-xl border transition group">
                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="text-xs sm:text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] dark:hover:text-[#B3CA8E] dark:text-[#9CB576] leading-snug"
                           x-text="ag?.title || 'Agenda Lingkungan'"></p>

                        <div class="inline-flex items-center gap-1.5 text-[11px] font-medium text-rumah-pebble dark:text-[#B5ADA0]">
                            <svg class="w-3.5 h-3.5 text-rumah-pebble dark:text-[#B5ADA0] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span x-text="ag?.visibility_label || 'Seluruh Warga'"></span>
                        </div>
                    </div>

                    <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-charcoal dark:group-hover:text-white dark:hover:text-white dark:text-[#F3EFE6] text-sm font-bold shrink-0">&rsaquo;</span>
                </a>
            </template>
        </div>
    </div>

    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] flex items-center justify-between text-xs">
        <span class="text-rumah-pebble dark:text-[#B5ADA0]">Jadwal kegiatan warga</span>
        <a href="/komunitas/agenda" class="font-bold text-rumah-sage dark:text-[#9CB576] hover:text-rumah-charcoal dark:hover:text-white dark:text-[#F3EFE6]">Semua Agenda &rarr;</a>
    </div>
</section>
