<!-- Kartu Berita Warga: Simpel, Clean, List Bullet Ikon Kertas & Mockup Ringkas -->
<x-section-card title="Berita Warga"
                x-data="{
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
                            url: (n && n.slug)
                                ? (typeof this.newsUrl === 'function' ? this.newsUrl(n) : `/berita/${n.slug}`)
                                : '#'
                        }));
                        const targetMin = 4;
                        if (normalizedReal.length >= targetMin) {
                            return normalizedReal;
                        }
                        const needed = targetMin - normalizedReal.length;
                        return [...normalizedReal, ...this.fallbackNewsItems.slice(0, needed)];
                    }
                }">
    <ul class="space-y-2.5">
        <template x-for="(entry, idx) in displayNewsList" :key="entry?.id ?? idx">
            <li class="flex items-start gap-2.5 text-xs sm:text-sm text-rumah-charcoal dark:text-[#F3EFE6] leading-snug">
                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rumah-amber shrink-0" aria-hidden="true"></span>
                <x-icon-document class="w-4 h-4 mt-0.5 text-rumah-sage dark:text-[#9CB576]" />
                <template x-if="entry?.url">
                    <a :href="entry.url"
                       class="font-semibold text-rumah-charcoal dark:text-[#F3EFE6] hover:text-rumah-sage dark:hover:text-[#B3CA8E] transition"
                       x-text="entry?.title || 'Judul Berita Belum Tersedia'"></a>
                </template>
                <template x-if="!entry?.url">
                    <span class="font-medium text-rumah-charcoal dark:text-[#F3EFE6]"
                          x-text="entry?.title || 'Judul Berita Belum Tersedia'"></span>
                </template>
            </li>
        </template>
    </ul>

    <x-slot:footer>
        <a href="/publikasi/berita"
        class="inline-flex items-center gap-1.5 text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:text-rumah-charcoal dark:hover:text-white transition">
            <span>Berita selengkapnya</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </x-slot:footer>
</x-section-card>