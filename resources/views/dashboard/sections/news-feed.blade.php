<!-- Kartu Berita Warga: Simpel, Clean, List Bullet Ikon Kertas & Mockup Ringkas -->
<section x-data="{
             fallbackNewsItems: [
                 { id: 'mock-news-1', title: 'Jadwal Kerja Bakti Pembersihan Saluran Air & Taman Blok', url: null },
                 { id: 'mock-news-2', title: 'Pengaturan Jam Operasional Pos Keamanan & Akses Tamu', url: null },
                 { id: 'mock-news-3', title: 'Pendaftaran Lapak Usaha Warga di Etalase Pasar Tetangga', url: null },
                 { id: 'mock-news-4', title: 'Laporan Transparansi Kas Paguyuban & Rekap Iuran Bulanan', url: null }
             ],
             get displayNewsList() {
                 const realList = Array.isArray(this.newsArticles) ? this.newsArticles : [];
                 const normalizedReal = realList.map((n, i) => ({
                     id: n?.id ?? n?.slug ?? ('real-' + i),
                     title: n?.title || 'Judul Berita Belum Tersedia',
                     url: (n && n.date_path && n.slug) ? this.newsUrl(n) : '#'
                 }));
                 const targetMin = 4;
                 if (normalizedReal.length >= targetMin) {
                     return normalizedReal;
                 }
                 const needed = targetMin - normalizedReal.length;
                 return [...normalizedReal, ...this.fallbackNewsItems.slice(0, needed)];
             }
         }"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-5 flex flex-col justify-between gap-4 h-full">
    <div class="space-y-3.5">
        <div class="flex items-center justify-between gap-2 border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Berita Warga</h2>
            <button type="button"
                    x-show="canPublishNews"
                    @click="showContributeModal = true"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-extrabold bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] transition cursor-pointer shrink-0">
                <span>+ Terbitkan</span>
            </button>
        </div>

        <ul class="space-y-2.5">
            <template x-for="(entry, idx) in displayNewsList" :key="entry?.id ?? idx">
                <li class="flex items-start gap-2.5 text-xs sm:text-sm text-rumah-charcoal dark:text-[#F3EFE6] leading-snug">
                    <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rumah-amber shrink-0" aria-hidden="true"></span>
                    <svg class="w-4 h-4 mt-0.5 text-rumah-sage dark:text-[#9CB576] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <template x-if="entry?.url">
                        <a :href="entry.url"
                           class="font-semibold text-rumah-charcoal dark:text-[#F3EFE6] hover:text-rumah-sage dark:hover:text-[#B3CA8E] dark:text-[#9CB576] transition"
                           x-text="entry?.title || 'Judul Berita Belum Tersedia'"></a>
                    </template>
                    <template x-if="!entry?.url">
                        <span class="font-medium text-rumah-charcoal dark:text-[#F3EFE6]"
                              x-text="entry?.title || 'Judul Berita Belum Tersedia'"></span>
                    </template>
                </li>
            </template>
        </ul>
    </div>

    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28]">
        <a href="/komunitas"
           class="inline-flex items-center gap-1.5 text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:text-rumah-charcoal dark:hover:text-white dark:text-[#F3EFE6] transition">
            <span>Berita selengkapnya</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</section>
