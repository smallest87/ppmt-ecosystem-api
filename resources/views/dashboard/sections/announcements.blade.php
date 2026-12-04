<!-- Banner Ringkas: Pengumuman Warga (Tanpa Judul, Langsung Substansi) -->
<section x-show="Array.isArray(announcements) && announcements.length > 0"
         x-cloak
         class="w-full bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] border-l-4 border-l-rumah-amber px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-center gap-2.5 min-w-0">
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rumah-amber/25 dark:bg-[#E6B85C]/20 text-rumah-charcoal dark:text-[#F3EFE6] shrink-0"
              x-text="(Array.isArray(announcements) ? announcements.length : 0) + ' info'"></span>
        <button type="button"
                @click="copiedAnnouncement = false; selectedAnnouncement = announcements?.[0] || null"
                class="text-xs sm:text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] hover:text-rumah-sage dark:hover:text-[#B3CA8E] dark:text-[#9CB576] truncate text-left transition cursor-pointer"
                x-text="announcements?.[0]?.title || 'Informasi terbaru lingkungan warga'"></button>
    </div>

    <a href="/publikasi/pengumuman"
       class="px-3 py-1.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs font-extrabold inline-flex items-center justify-center gap-1 shrink-0 transition">
        <span>Lihat Pengumuman</span>
        <span aria-hidden="true">&rarr;</span>
    </a>
</section>
