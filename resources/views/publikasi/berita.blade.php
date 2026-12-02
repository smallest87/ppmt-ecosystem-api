@extends('layouts.app')

@section('title', 'Kabar Warga — PPMT Digital')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400..700;1,6..72,400..600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
    .ppmt-news-editorial {
        font-family: 'Newsreader', Georgia, 'Times New Roman', serif;
    }
    .ppmt-news-meta {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
</style>

<div x-data="ppmtNewsMagazine()"
     x-init="init()"
     class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-10">

    <!-- Bagian 1: Header Editorial, Pencarian & Filter Rubrik -->
    <header class="pb-6 border-b border-rumah-pebble/25 dark:border-[#38332C] space-y-5">
        <div class="ppmt-news-meta flex flex-wrap items-center justify-between gap-2">
            <x-badge variant="sage" size="sm">Kabar Internal Warga</x-badge>
            <a :href="gateMode === 'guest' ? '/' : '/dashboard'"
               class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                <span x-text="gateMode === 'guest' ? '← Ke Halaman Utama' : '← Kembali ke Beranda Warga'"></span>
            </a>
        </div>

        <div class="space-y-1.5">
            <h1 class="ppmt-news-editorial text-3xl sm:text-4xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] tracking-[-0.01em]">
                Kabar Warga PPMT
            </h1>
            <p class="ppmt-news-meta text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] max-w-2xl leading-relaxed">
                Informasi resmi kegiatan lingkungan, fasilitas umum, keamanan, dan perkembangan Perumahan Pesona Mandiri Turen.
            </p>
        </div>

        <div x-show="!loading && !gateMode" x-cloak class="ppmt-news-meta flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
            <input type="search"
                   x-model="searchQuery"
                   placeholder="Cari judul atau isi kabar warga..."
                   class="w-full sm:max-w-sm rounded-xl text-sm">

            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 sm:pb-0">
                <template x-for="cat in categories" :key="cat">
                    <button type="button"
                            @click="selectedCategory = cat"
                            :class="selectedCategory === cat
                                ? 'bg-rumah-sage text-white border-rumah-sage'
                                : 'bg-transparent text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/30 dark:border-[#38332C] hover:bg-rumah-white/70 dark:hover:bg-[#1D1B18]'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border whitespace-nowrap transition cursor-pointer shrink-0"
                            x-text="cat">
                    </button>
                </template>
            </div>
        </div>
    </header>

    <!-- Loading State -->
    <div x-show="loading"
         class="ppmt-news-meta py-14 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
        Memuat kabar warga PPMT...
    </div>

    <!-- Soft-Wall: Informasi Sopan untuk Pengunjung Belum Login / Belum Terverifikasi -->
    <section x-show="!loading && gateMode"
             x-cloak
             class="py-6 sm:py-10">
        <div class="max-w-2xl mx-auto rounded-2xl bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] border-l-4 border-l-rumah-amber p-6 sm:p-8 shadow-sm space-y-5">
            <div class="ppmt-news-meta flex items-center gap-2">
                <x-badge variant="amber" size="sm">
                    <span x-text="gateMode === 'guest' ? 'Khusus Warga PPMT' : (gateMode === 'pending' ? 'Menunggu Verifikasi' : 'Gangguan Koneksi')"></span>
                </x-badge>
            </div>

            <div class="space-y-2.5">
                <h2 class="ppmt-news-editorial text-2xl sm:text-3xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-snug"
                    x-text="gateTitle"></h2>
                <p class="ppmt-news-meta text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                   x-text="gateMessage"></p>
            </div>

            <!-- Aksi untuk Pengunjung Belum Login (guest) -->
            <div x-show="gateMode === 'guest'" class="ppmt-news-meta pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <button type="button"
                        @click="goToLogin()"
                        class="px-5 py-2.5 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs sm:text-sm font-extrabold text-center shadow-sm transition cursor-pointer">
                    Masuk sebagai Warga &rarr;
                </button>
                <a href="/register"
                   class="px-5 py-2.5 rounded-xl border border-rumah-pebble/30 dark:border-[#38332C] hover:bg-rumah-sand/50 dark:hover:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] text-xs sm:text-sm font-bold text-center transition">
                    Daftar / Klaim Kavling
                </a>
            </div>

            <!-- Aksi untuk Akun Pending Verifikasi (pending) -->
            <div x-show="gateMode === 'pending'" class="ppmt-news-meta pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <a href="/dashboard"
                   class="px-5 py-2.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs sm:text-sm font-extrabold text-center shadow-sm transition">
                    Cek Status Verifikasi di Beranda &rarr;
                </a>
            </div>

            <!-- Aksi Coba Lagi jika Gangguan Jaringan (error) -->
            <div x-show="gateMode === 'error'" class="ppmt-news-meta pt-2">
                <button type="button"
                        @click="window.location.reload()"
                        class="px-5 py-2.5 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                    Muat Ulang Halaman
                </button>
            </div>
        </div>
    </section>

    <!-- State Kosong (Belum Ada Berita atau Tidak Cocok Filter) -->
    <template x-if="!loading && !gateMode && filteredArticles.length === 0">
        <x-alert variant="info" class="ppmt-news-meta p-6 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
            <span x-text="articles.length === 0 ? 'Belum ada kabar warga yang diterbitkan oleh pengurus.' : 'Tidak ada kabar yang cocok dengan kata kunci atau rubrik yang dipilih.'"></span>
        </x-alert>
    </template>

    <!-- Konten Magazine Tanpa Card -->
    <div x-show="!loading && !gateMode && filteredArticles.length > 0" x-cloak class="space-y-10">

        <!-- Bagian 2: HERO (Berita Utama) -->
        <template x-if="heroArticle">
            <article class="pb-8 border-b border-rumah-pebble/25 dark:border-[#38332C] space-y-4">
                <template x-if="heroArticle.thumbnail">
                    <a :href="heroArticle.url" class="block overflow-hidden rounded-2xl border border-rumah-pebble/20 dark:border-[#38332C]">
                        <img :src="heroArticle.thumbnail"
                             :alt="heroArticle.title"
                             class="w-full h-56 sm:h-80 object-cover hover:scale-[1.01] transition duration-300">
                    </a>
                </template>

                <div class="space-y-2.5 pt-1">
                    <div class="ppmt-news-meta flex flex-wrap items-center gap-2.5 text-xs">
                        <span class="font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]"
                              x-text="heroArticle.category"></span>
                        <span class="text-rumah-pebble/40 dark:text-[#38332C]">&bull;</span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0]"
                              x-text="heroArticle.published_date_id"></span>
                    </div>

                    <h2 class="ppmt-news-editorial text-2xl sm:text-3xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-[1.25] tracking-[-0.01em]">
                        <a :href="heroArticle.url"
                           class="hover:text-rumah-sage dark:hover:text-[#9CB576] transition"
                           x-text="heroArticle.title"></a>
                    </h2>

                    <p class="ppmt-news-editorial text-base sm:text-lg text-rumah-pebble dark:text-[#D5CEC2] leading-relaxed max-w-3xl"
                       x-text="heroArticle.excerpt"></p>
                </div>

                <div class="ppmt-news-meta flex items-center justify-between text-xs pt-1">
                    <div class="text-rumah-pebble dark:text-[#B5ADA0]">
                        <span class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="heroArticle.author"></span>
                        <span x-show="heroArticle.author_role" x-text="' • ' + heroArticle.author_role"></span>
                    </div>
                    <a :href="heroArticle.url"
                       class="font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                        Baca selengkapnya &rarr;
                    </a>
                </div>
            </article>
        </template>

        <!-- Bagian 3: DENGAN THUMBNAIL & TANPA THUMBNAIL -->
        <section x-show="thumbnailArticles.length > 0 || textOnlyArticles.length > 0"
                 class="pb-8 border-b border-rumah-pebble/25 dark:border-[#38332C] space-y-6">
            <h2 class="ppmt-news-meta text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">
                Sorotan &amp; Kabar Rubrik
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
                <!-- Item Dengan Thumbnail -->
                <template x-for="item in thumbnailArticles" :key="item.id">
                    <article class="flex flex-col sm:flex-row gap-4 items-start">
                        <a x-show="item.thumbnail"
                           :href="item.url"
                           class="w-full sm:w-32 h-36 sm:h-24 rounded-xl overflow-hidden bg-rumah-white/75 dark:bg-[#1D1B18] border border-rumah-pebble/20 dark:border-[#38332C] shrink-0">
                            <img :src="item.thumbnail"
                                 :alt="item.title"
                                 class="w-full h-full object-cover">
                        </a>

                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="ppmt-news-meta flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]"
                                      x-text="item.category"></span>
                                <span class="text-rumah-pebble/40 dark:text-[#38332C]">&bull;</span>
                                <span class="text-rumah-pebble dark:text-[#B5ADA0]"
                                      x-text="item.published_date_id"></span>
                            </div>
                            <h3 class="ppmt-news-editorial text-lg sm:text-xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-snug">
                                <a :href="item.url"
                                   class="hover:text-rumah-sage dark:hover:text-[#9CB576] transition"
                                   x-text="item.title"></a>
                            </h3>
                            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] line-clamp-3 leading-relaxed"
                               x-text="item.excerpt"></p>
                            <div class="ppmt-news-meta pt-1 flex items-center justify-between text-xs">
                                <span class="text-rumah-pebble dark:text-[#B5ADA0]" x-text="item.author"></span>
                                <a :href="item.url" class="font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                                    Baca &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                </template>

                <!-- Item Tanpa Thumbnail -->
                <template x-for="item in textOnlyArticles" :key="item.id">
                    <article class="space-y-1.5 py-0.5">
                        <div class="ppmt-news-meta flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]"
                                  x-text="item.category"></span>
                            <span class="text-rumah-pebble/40 dark:text-[#38332C]">&bull;</span>
                            <span class="text-rumah-pebble dark:text-[#B5ADA0]"
                                  x-text="item.published_date_id"></span>
                        </div>
                        <h3 class="ppmt-news-editorial text-lg sm:text-xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-snug">
                            <a :href="item.url"
                               class="hover:text-rumah-sage dark:hover:text-[#9CB576] transition"
                               x-text="item.title"></a>
                        </h3>
                        <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] line-clamp-3 leading-relaxed"
                           x-text="item.excerpt"></p>
                        <div class="ppmt-news-meta pt-1 flex items-center justify-between text-xs">
                            <span class="text-rumah-pebble dark:text-[#B5ADA0]" x-text="item.author"></span>
                            <a :href="item.url" class="font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                                Baca &rarr;
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        <!-- Bagian 4: LIST ITEM (Ringkas per Baris) -->
        <section class="space-y-4" x-show="listArticles.length > 0">
            <div class="ppmt-news-meta flex items-center justify-between gap-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">
                    Indeks Kabar Lainnya
                </h2>
                <a href="/komunitas" class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                    Ruang Komunitas &rarr;
                </a>
            </div>

            <ul class="divide-y divide-rumah-pebble/20 dark:divide-[#38332C] border-t border-b border-rumah-pebble/20 dark:border-[#38332C]">
                <template x-for="row in listArticles" :key="row.id">
                    <li class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                            <span class="mt-2 sm:mt-0 w-1.5 h-1.5 rounded-full bg-rumah-amber shrink-0" aria-hidden="true"></span>
                            <span class="ppmt-news-meta text-[11px] font-bold text-rumah-sage dark:text-[#9CB576] shrink-0"
                                  x-text="row.category"></span>
                            <a :href="row.url"
                               class="ppmt-news-editorial text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F5F0E6] hover:text-rumah-sage dark:hover:text-[#9CB576] transition truncate"
                               x-text="row.title"></a>
                        </div>
                        <div class="ppmt-news-meta flex items-center gap-3 shrink-0 text-xs">
                            <span class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]"
                                  x-text="row.published_date_id"></span>
                            <a :href="row.url"
                               class="font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                                Baca &rarr;
                            </a>
                        </div>
                    </li>
                </template>
            </ul>
        </section>

    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtNewsMagazine() {
    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        gateMode: null, // null | 'guest' | 'pending' | 'error'
        gateTitle: '',
        gateMessage: '',
        searchQuery: '',
        selectedCategory: 'Semua',
        categories: [
            'Semua',
            'Kegiatan Warga',
            'Fasilitas Umum',
            'Keamanan & Lingkungan',
            'Sosial & Kekeluargaan',
            'Info UMKM'
        ],
        articles: [],

        setGuestGate() {
            this.gateMode = 'guest';
            this.gateTitle = 'Kabar Internal Khusus Warga PPMT';
            this.gateMessage = 'Demi menjaga privasi dan keamanan informasi lingkungan, kabar warga Perumahan Pesona Mandiri Turen hanya dapat diakses oleh penghuni yang telah masuk ke akunnya.';
        },

        goToLogin() {
            localStorage.setItem('ppmt_intended_url', window.location.pathname + window.location.search);
            window.location.href = '/?login=1';
        },

        normalizeArticle(n, idx) {
            const rawBody = String(n?.excerpt || n?.summary || n?.body || '').trim();
            const excerpt = rawBody.length > 200 ? rawBody.slice(0, 197) + '...' : rawBody;
            return {
                id: n?.id ?? n?.slug ?? ('news-' + idx),
                layout: n?.layout || (idx === 0 ? 'hero' : (n?.thumbnail ? 'thumbnail' : 'text')),
                thumbnail: n?.thumbnail || n?.photo_url || null,
                title: n?.title || 'Judul Berita Belum Tersedia',
                category: n?.category || 'Kegiatan Warga',
                excerpt,
                body: n?.body || '',
                author: n?.author || 'Pengurus Paguyuban',
                author_role: n?.author_role || 'Pengurus Paguyuban',
                published_date_id: n?.published_date_id || n?.published_at || '',
                url: n?.slug ? `/berita/${n.slug}?from=publikasi` : '/dashboard'
            };
        },

        get filteredArticles() {
            const q = (this.searchQuery || '').trim().toLowerCase();
            return this.articles.filter((item) => {
                const matchCat = this.selectedCategory === 'Semua' || item.category === this.selectedCategory;
                if (!matchCat) return false;
                if (!q) return true;
                const hay = `${item.title || ''} ${item.excerpt || ''} ${item.body || ''}`.toLowerCase();
                return hay.includes(q);
            });
        },

        get heroArticle() {
            return this.filteredArticles.find(a => a.layout === 'hero') || this.filteredArticles[0] || null;
        },

        get thumbnailArticles() {
            const hero = this.heroArticle;
            return this.filteredArticles.filter(a => a !== hero && (a.layout === 'thumbnail' || a.layout === 'grid'));
        },

        get textOnlyArticles() {
            const hero = this.heroArticle;
            const thumbs = new Set(this.thumbnailArticles);
            return this.filteredArticles.filter(a => a !== hero && !thumbs.has(a) && a.layout === 'text');
        },

        get listArticles() {
            const hero = this.heroArticle;
            const used = new Set([hero, ...this.thumbnailArticles, ...this.textOnlyArticles]);
            return this.filteredArticles.filter(a => !used.has(a));
        },

        async init() {
            if (!this.token) {
                this.setGuestGate();
                this.loading = false;
                return;
            }

            try {
                const res = await fetch('/api/v1/news', {
                    headers: {
                        'Authorization': 'Bearer ' + this.token,
                        'Accept': 'application/json'
                    }
                });

                if (res.status === 401) {
                    localStorage.removeItem('ppmt_token');
                    this.token = null;
                    this.setGuestGate();
                    return;
                }

                const json = await res.json();

                if (res.status === 403) {
                    this.gateMode = 'pending';
                    this.gateTitle = 'Akun Menunggu Verifikasi Sosial Tetangga';
                    this.gateMessage = json.message || 'Akun Anda sudah terdaftar, namun akses Kabar Warga baru terbuka setelah klaim kavling disahkan oleh Koordinator Blok atau Pemilik Utama unit Anda.';
                    return;
                }

                if (res.ok) {
                    const rawList = Array.isArray(json.data) ? json.data : [];
                    this.articles = rawList.map((n, idx) => this.normalizeArticle(n, idx));
                }
            } catch (e) {
                this.gateMode = 'error';
                this.gateTitle = 'Gagal Memuat Kabar Warga';
                this.gateMessage = 'Terjadi gangguan koneksi saat mengambil daftar berita internal.';
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush