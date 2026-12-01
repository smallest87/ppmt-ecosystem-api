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
            <a href="/dashboard" class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                &larr; Kembali ke Beranda Warga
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

        <div x-show="!accessDenied" class="ppmt-news-meta flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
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

    <!-- State Penolakan Akses (Akun Pending / Belum Terverifikasi 403) -->
    <div x-show="!loading && accessDenied" x-cloak class="ppmt-news-meta py-12 text-center space-y-3">
        <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="errorTitle"></h2>
        <p class="text-sm text-rumah-pebble dark:text-[#B5ADA0] max-w-lg mx-auto leading-relaxed" x-text="errorMessage"></p>
        <div class="pt-2">
            <a href="/dashboard" class="inline-block px-4 py-2 rounded-xl bg-rumah-sage text-white text-xs sm:text-sm font-bold">
                Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- State Kosong (Belum Ada Berita atau Tidak Cocok Filter) -->
    <template x-if="!loading && !accessDenied && filteredArticles.length === 0">
        <x-alert variant="info" class="ppmt-news-meta p-6 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
            <span x-text="articles.length === 0 ? 'Belum ada kabar warga yang diterbitkan oleh pengurus.' : 'Tidak ada kabar yang cocok dengan kata kunci atau rubrik yang dipilih.'"></span>
        </x-alert>
    </template>

    <!-- Konten Magazine Tanpa Card -->
    <div x-show="!loading && !accessDenied && filteredArticles.length > 0" x-cloak class="space-y-10">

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
        accessDenied: false,
        errorTitle: 'Akses Khusus Warga Terverifikasi',
        errorMessage: 'Akun Anda harus terverifikasi sebagai warga PPMT untuk membaca kabar internal lingkungan.',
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
            // Wajib login: jika belum ada token, langsung arahkan ke beranda login
            if (!this.token) {
                window.location.href = '/';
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
                    window.location.href = '/';
                    return;
                }

                const json = await res.json();

                if (res.status === 403) {
                    this.accessDenied = true;
                    this.errorMessage = json.message || this.errorMessage;
                    return;
                }

                if (res.ok) {
                    const rawList = Array.isArray(json.data) ? json.data : [];
                    this.articles = rawList.map((n, idx) => this.normalizeArticle(n, idx));
                }
            } catch (e) {
                this.accessDenied = true;
                this.errorTitle = 'Gagal Memuat Kabar Warga';
                this.errorMessage = 'Terjadi gangguan koneksi saat mengambil daftar berita internal.';
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush