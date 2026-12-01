@extends('layouts.app')

@section('title', 'Kabar Warga — PPMT Digital')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400..700;1,6..72,400..600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

<style>
    .ppmt-news-editorial {
        font-family: 'Newsreader', Georgia, 'Times New Roman', serif;
    }
    .ppmt-news-meta {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
</style>

<div x-data="ppmtNewsReader('{{ $slug }}')"
     x-init="init()"
     class="max-w-2xl mx-auto px-5 sm:px-6 py-7 sm:py-12 space-y-10">

    <!-- Loading State -->
    <div x-show="loading" class="ppmt-news-meta py-12 text-center text-slate-500 dark:text-[#B5ADA0] text-sm">
        Memuat kabar warga PPMT...
    </div>

    <!-- Konten Artikel Utama -->
    <article x-show="!loading && article" class="space-y-6">

        <!-- Navigasi Kembali Dinamis -->
        <div class="ppmt-news-meta">
            <a :href="backUrl"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                <span aria-hidden="true">&larr;</span>
                <span x-text="backLabel"></span>
            </a>
        </div>

        <!-- Kategori, Tanggal Terbit & Salin Tautan -->
        <div class="ppmt-news-meta flex items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="font-bold uppercase tracking-wider text-emerald-700 dark:text-[#9CB576]"
                      x-text="article?.category"></span>
                <span class="text-slate-300 dark:text-[#38332C]">&bull;</span>
                <time class="text-slate-600 dark:text-[#B5ADA0]"
                      x-text="article?.published_date_id"></time>
            </div>

            <button type="button"
                    @click="copyShareLink()"
                    class="inline-flex items-center gap-1 font-semibold text-slate-600 dark:text-[#B5ADA0] hover:text-emerald-700 dark:hover:text-[#9CB576] transition cursor-pointer shrink-0">
                <span x-text="copied ? '✓ Tersalin' : 'Salin Tautan'"></span>
            </button>
        </div>

        <!-- Judul Berita -->
        <h1 class="ppmt-news-editorial text-[30px] sm:text-[36px] lg:text-[40px] font-bold text-[#1E1D1A] dark:text-[#F5F0E6] leading-[1.24] tracking-[-0.01em]"
            x-text="article?.title"></h1>

        <!-- Info Pengurus Penulis -->
        <div class="ppmt-news-meta flex items-center gap-2.5 pb-5 border-b border-slate-200/80 dark:border-[#38332C]">
            <div class="w-8 h-8 rounded-full bg-emerald-700/10 dark:bg-[#778C56]/20 text-emerald-800 dark:text-[#C5DC9E] font-extrabold text-xs flex items-center justify-center shrink-0"
                 x-text="(article?.author || 'P').charAt(0).toUpperCase()"></div>
            <div class="text-xs leading-snug">
                <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="article?.author"></span>
                <span class="text-slate-400 dark:text-[#6E665B] mx-1">&bull;</span>
                <span class="text-slate-500 dark:text-[#B5ADA0]" x-text="article?.author_role || 'Pengurus Paguyuban'"></span>
            </div>
        </div>

        <!-- Gambar Utama (Jika Ada) -->
        <figure x-show="article?.thumbnail" class="aspect-[16/9] w-full rounded-xl overflow-hidden bg-slate-100 dark:bg-[#26231F]">
            <img :src="article?.thumbnail" :alt="article?.title" class="w-full h-full object-cover">
        </figure>

        <!-- Isi Berita: Ukuran lebih besar (19px mobile / 21px desktop) & spasi baris lega -->
        <div class="ppmt-news-editorial text-[19px] sm:text-[21px] font-normal text-[#1F1E1A] dark:text-[#EAE4D7] leading-[1.68] whitespace-pre-line"
             x-text="article?.body"></div>
    </article>

    <!-- Fallback Jika Tidak Ditemukan / Akun Belum Terverifikasi -->
    <div x-show="!loading && !article" class="ppmt-news-meta py-12 text-center space-y-3">
        <h2 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="errorTitle"></h2>
        <p class="text-sm text-slate-500 dark:text-[#B5ADA0]" x-text="errorMessage"></p>
        <div class="pt-2">
            <a href="/publikasi/berita" class="inline-block px-4 py-2 rounded-xl bg-emerald-700 dark:bg-[#778C56] text-white dark:text-[#141311] text-xs sm:text-sm font-bold">
                Kembali ke Kabar Warga
            </a>
        </div>
    </div>

    <!-- Berita Lainnya -->
    <section x-show="!loading && relatedNews.length > 0" class="pt-8 border-t border-slate-200/80 dark:border-[#38332C] space-y-4">
        <h2 class="ppmt-news-meta text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Kabar Warga Lainnya</h2>
        <div class="divide-y divide-slate-200/70 dark:divide-[#322E28]">
            <template x-for="rel in relatedNews" :key="rel.id">
                <a :href="`/berita/${rel.slug}`"
                   class="py-4 first:pt-0 last:pb-0 flex items-center justify-between gap-4 group">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="ppmt-news-meta text-xs font-bold text-emerald-700 dark:text-[#9CB576]" x-text="rel.category"></div>
                        <div class="ppmt-news-editorial text-lg sm:text-xl font-bold text-slate-900 dark:text-[#F3EFE6] group-hover:text-emerald-700 dark:group-hover:text-[#9CB576] transition line-clamp-2 leading-snug"
                             x-text="rel.title"></div>
                        <div class="ppmt-news-meta text-xs text-slate-500 dark:text-[#B5ADA0]" x-text="`${rel.author} • ${rel.author_role}`"></div>
                    </div>
                    <span class="text-slate-400 dark:text-[#8E8578] group-hover:text-emerald-700 dark:group-hover:text-[#9CB576] text-lg font-bold">&rsaquo;</span>
                </a>
            </template>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
function ppmtNewsReader(slug) {
    return {
        token: localStorage.getItem('ppmt_token'),
        slug,
        loading: true,
        copied: false,
        article: null,
        relatedNews: [],
        errorTitle: 'Artikel Tidak Ditemukan',
        errorMessage: 'Tautan berita mungkin sudah diperbarui atau dihapus oleh pengurus.',

        get isFromPublikasi() {
            const fromParam = new URLSearchParams(window.location.search).get('from') === 'publikasi';
            const fromRef = document.referrer && new URL(document.referrer).pathname === '/publikasi/berita';
            return Boolean(fromParam || fromRef);
        },
        get backUrl() {
            return this.isFromPublikasi ? '/publikasi/berita' : '/dashboard';
        },
        get backLabel() {
            return this.isFromPublikasi ? 'Kembali ke Kabar Warga' : 'Kembali ke Beranda Warga';
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }

            try {
                const res = await fetch(`/api/v1/news/${this.slug}`, {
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
                    this.errorTitle = 'Akses Khusus Warga Terverifikasi';
                    this.errorMessage = json.message || 'Akun Anda harus terverifikasi sebagai warga PPMT untuk membaca kabar internal lingkungan.';
                    return;
                }

                if (res.ok && json.data?.article) {
                    this.article = json.data.article;
                    this.relatedNews = json.data.related || [];
                    document.title = `${this.article.title} — PPMT Digital`;
                }
            } catch (e) {
                this.errorTitle = 'Gagal Memuat Berita';
                this.errorMessage = 'Terjadi gangguan jaringan saat mengambil artikel.';
            } finally {
                this.loading = false;
            }
        },

        async copyShareLink() {
            await navigator.clipboard.writeText(window.location.href);
            this.copied = true;
            setTimeout(() => { this.copied = false; }, 2000);
        }
    };
}
</script>
@endpush