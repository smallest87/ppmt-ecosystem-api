<!-- Kartu Agenda Lingkungan: Judul Lebih Besar di Atas, Ikon Mata + Visibilitas Keabuan di Bawah -->
<x-section-card title="Agenda Lingkungan"
                x-data="{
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
                }">
    <div class="space-y-2.5">
        <template x-for="(ag, idx) in displayAgendaList" :key="ag?.id ?? idx">
            <a :href="'/komunitas/agenda?visibility=' + encodeURIComponent(ag?.visibility || 'public')"
               :class="(ag?.visibility) === 'invite_only'
                   ? 'bg-rumah-sand/55 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] border-rumah-pebble/30 dark:border-[#433D35] border-l-4 border-l-rumah-pebble'
                   : ((ag?.visibility) === 'block'
                       ? 'bg-rumah-sand/65 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] border-rumah-amber/45 border-l-4 border-l-rumah-amber'
                       : 'bg-rumah-sand/45 dark:bg-[#26231F] hover:bg-rumah-sand/85 dark:hover:bg-[#2F2B26] border-rumah-sage/35 border-l-4 border-l-rumah-sage')"
               class="flex items-center justify-between gap-3 p-3 rounded-xl border transition group">
                <div class="min-w-0 flex-1 space-y-1">
                    <p class="text-xs sm:text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] leading-snug"
                       x-text="ag?.title || 'Agenda Lingkungan'"></p>

                    <div class="inline-flex items-center gap-1.5 text-[11px] font-medium text-rumah-pebble dark:text-[#B5ADA0]">
                        <x-icon-eye class="w-3.5 h-3.5 text-rumah-pebble dark:text-[#B5ADA0]" />
                        <span x-text="ag?.visibility_label || 'Seluruh Warga'"></span>
                    </div>
                </div>

                <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-charcoal dark:group-hover:text-white text-sm font-bold shrink-0">&rsaquo;</span>
            </a>
        </template>
    </div>

    <x-slot:footer>
        <span class="text-rumah-pebble dark:text-[#B5ADA0]">Jadwal kegiatan warga</span>
        <a href="/komunitas/agenda" class="font-bold text-rumah-sage dark:text-[#9CB576] hover:text-rumah-charcoal dark:hover:text-white">Semua Agenda &rarr;</a>
    </x-slot:footer>
</x-section-card>