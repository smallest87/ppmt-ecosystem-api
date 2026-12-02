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
    @keyframes ppmt-shimmer-sweep {
        0% {
            transform: translateX(-100%);
        }
        100% {
            transform: translateX(100%);
        }
    }
    .ppmt-shimmer {
        position: relative;
        overflow: hidden;
        background-color: rgba(95, 95, 95, 0.14);
    }
    .dark .ppmt-shimmer {
        background-color: rgba(181, 173, 160, 0.12);
    }
    .ppmt-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        transform: translateX(-100%);
        background: linear-gradient(
            90deg,
            transparent,
            rgba(255, 255, 255, 0.45),
            transparent
        );
        animation: ppmt-shimmer-sweep 1.6s ease-in-out infinite;
    }
    .dark .ppmt-shimmer::after {
        background: linear-gradient(
            90deg,
            transparent,
            rgba(243, 239, 230, 0.08),
            transparent
        );
    }
</style>

<div x-data="ppmtNewsReader('{{ $slug }}')"
     x-init="init()"
     class="max-w-2xl mx-auto px-5 sm:px-6 py-7 sm:py-12 space-y-10">

    <!-- Loading State -->
    <div x-show="loading" class="ppmt-news-meta py-12 text-center text-slate-500 dark:text-[#B5ADA0] text-sm">
        Memuat kabar warga PPMT...
    </div>

    <!-- Konten Artikel Utama (Sudah Login & Terverifikasi) -->
    <article x-show="!loading && article" x-cloak class="space-y-6">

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

        <!-- Isi Berita -->
        <div class="ppmt-news-editorial text-[19px] sm:text-[21px] font-normal text-[#1F1E1A] dark:text-[#EAE4D7] leading-[1.68] whitespace-pre-line"
             x-text="article?.body"></div>
    </article>

    <!-- Tampilan Khusus Pengunjung Non-Login: Judul Besar Terlihat + Shimmer Meta/Penulis/Konten + Dialog Informasi -->
    <div x-show="!loading && !article && gateMode === 'guest'" x-cloak class="space-y-8">
        <!-- Dialog Informasi Akses Warga -->
        <section class="rounded-2xl bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] border-l-4 border-l-rumah-amber p-5 sm:p-6 shadow-sm space-y-3.5">
            <div class="ppmt-news-meta flex items-center gap-2">
                <x-badge variant="amber" size="sm">Khusus Warga PPMT</x-badge>
            </div>

            <div class="space-y-1.5">
                <h2 class="ppmt-news-editorial text-xl sm:text-2xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-snug"
                    x-text="errorTitle"></h2>
                <p class="ppmt-news-meta text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                   x-text="errorMessage"></p>
            </div>

            <div class="ppmt-news-meta pt-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <button type="button"
                        @click="goToLogin()"
                        class="px-5 py-2.5 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs sm:text-sm font-extrabold text-center shadow-sm transition cursor-pointer">
                    Masuk sebagai Warga &rarr;
                </button>
                <a href="/register"
                   class="px-5 py-2.5 rounded-xl border border-rumah-pebble/30 dark:border-[#38332C] hover:bg-rumah-sand/50 dark:hover:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] text-xs sm:text-sm font-bold text-center transition">
                    Daftar / Klaim Kavling
                </a>
                <a href="/publikasi/berita"
                   class="px-3 py-2.5 text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline text-center sm:text-left">
                    Halaman Publikasi
                </a>
            </div>
        </section>

        <!-- Pratinjau Artikel: Judul Besar Jelas, Bagian Lain Berupa Shimmer -->
        <article class="space-y-6 opacity-90">
            <!-- Shimmer Kategori & Tanggal Publikasi -->
            <div class="ppmt-news-meta flex items-center gap-2.5">
                <span class="ppmt-shimmer h-3.5 w-24 rounded-md inline-block"></span>
                <span class="text-slate-300 dark:text-[#38332C]">&bull;</span>
                <span class="ppmt-shimmer h-3.5 w-28 rounded-md inline-block"></span>
            </div>

            <!-- Judul Besar Terlihat -->
            <h1 class="ppmt-news-editorial text-[30px] sm:text-[36px] lg:text-[40px] font-bold text-[#1E1D1A] dark:text-[#F5F0E6] leading-[1.24] tracking-[-0.01em]"
                x-text="previewTitle"></h1>

            <!-- Shimmer Penulis & Jabatan -->
            <div class="ppmt-news-meta flex items-center gap-2.5 pb-5 border-b border-slate-200/80 dark:border-[#38332C]">
                <div class="ppmt-shimmer w-8 h-8 rounded-full shrink-0"></div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="ppmt-shimmer h-3.5 w-28 rounded-md inline-block"></span>
                    <span class="ppmt-shimmer h-3 w-32 rounded-md inline-block"></span>
                </div>
            </div>

            <!-- Shimmer Gambar Utama -->
            <div class="ppmt-shimmer aspect-[16/9] w-full rounded-xl"></div>

            <!-- Shimmer Isi Berita -->
            <div class="space-y-3 pt-1">
                <div class="ppmt-shimmer h-5 w-full rounded-md"></div>
                <div class="ppmt-shimmer h-5 w-11/12 rounded-md"></div>
                <div class="ppmt-shimmer h-5 w-full rounded-md"></div>
                <div class="ppmt-shimmer h-5 w-4/5 rounded-md"></div>
                <div class="ppmt-shimmer h-5 w-full rounded-md pt-2"></div>
                <div class="ppmt-shimmer h-5 w-9/12 rounded-md"></div>
            </div>
        </article>
    </div>

    <!-- Fallback Jika Akun Belum Terverifikasi (pending) atau Artikel Tidak Ditemukan -->
    <section x-show="!loading && !article && gateMode !== 'guest'" x-cloak class="ppmt-news-meta py-6 sm:py-10">
        <div class="rounded-2xl bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] border-l-4 border-l-rumah-amber p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-2">
                <x-badge variant="amber" size="sm">
                    <span x-text="gateMode === 'pending' ? 'Menunggu Verifikasi' : 'Info Kabar Warga'"></span>
                </x-badge>
            </div>

            <div class="space-y-2">
                <h2 class="ppmt-news-editorial text-2xl sm:text-3xl font-bold text-rumah-charcoal dark:text-[#F5F0E6] leading-snug"
                    x-text="errorTitle"></h2>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                   x-text="errorMessage"></p>
            </div>

            <div x-show="gateMode === 'pending'" class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <a href="/dashboard"
                   class="px-5 py-2.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs sm:text-sm font-extrabold text-center shadow-sm transition">
                    Cek Status Verifikasi di Beranda &rarr;
                </a>
                <a href="/publikasi/berita"
                   class="px-4 py-2.5 rounded-xl border border-rumah-pebble/30 dark:border-[#38332C] text-rumah-charcoal dark:text-[#F3EFE6] text-xs sm:text-sm font-bold text-center transition">
                    Kembali ke Kabar Warga
                </a>
            </div>

            <div x-show="!gateMode" class="pt-2 flex flex-wrap items-center gap-3">
                <a :href="backUrl"
                   class="inline-block px-4 py-2.5 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs sm:text-sm font-bold transition">
                    &larr; <span x-text="backLabel"></span>
                </a>
            </div>
        </div>
    </section>

    <!-- Berita Lainnya -->
    <section x-show="!loading && relatedNews.length > 0" x-cloak class="pt-8 border-t border-slate-200/80 dark:border-[#38332C] space-y-4">
        <h2 class="ppmt-news-meta text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Kabar Warga Lainnya</h2>
        <div class="divide-y divide-slate-200/70 dark:divide-[#322E28]">
            <template x-for="rel in relatedNews" :key="rel.id">
                <a :href="`/berita/${rel.slug}${isFromPublikasi ? '?from=publikasi' : ''}`"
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
        gateMode: null, // null | 'guest' | 'pending'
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
        get previewTitle() {
            const cleanSlug = String(this.slug || '')
                .replace(/[-_]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim()
                .toLowerCase();
            if (!cleanSlug) return 'Kabar Internal Warga PPMT';

            const minorWords = new Set(['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'atau', 'dalam', 'atas']);
            const upperWords = new Set(['ppmt', 'umkm', 'rt', 'rw', 'kk', 'ktp', 'cctv', 'pos', 'siskamling']);

            return cleanSlug
                .split(' ')
                .map((word, index) => {
                    if (upperWords.has(word)) return word.toUpperCase();
                    if (index > 0 && minorWords.has(word)) return word;
                    return word.charAt(0).toUpperCase() + word.slice(1);
                })
                .join(' ');
        },

        setGuestGate() {
            this.gateMode = 'guest';
            this.article = null;
            this.relatedNews = [];
            this.errorTitle = 'Kabar Internal Khusus Warga PPMT';
            this.errorMessage = 'Demi menjaga privasi dan keamanan informasi lingkungan, artikel internal Perumahan Pesona Mandiri Turen hanya dapat dibaca oleh penghuni yang telah masuk ke akunnya.';
        },

        goToLogin() {
            localStorage.setItem('ppmt_intended_url', window.location.pathname + window.location.search);
            window.dispatchEvent(new CustomEvent('open-warga-modal', { detail: 'login' }));
        },

        async init() {
            if (!this.token) {
                this.setGuestGate();
                this.loading = false;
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
                    this.token = null;
                    this.setGuestGate();
                    return;
                }

                const json = await res.json();

                if (res.status === 403) {
                    this.gateMode = 'pending';
                    this.errorTitle = 'Akses Khusus Warga Terverifikasi';
                    this.errorMessage = json.message || 'Akun Anda harus terverifikasi sebagai warga PPMT untuk membaca kabar internal lingkungan.';
                    return;
                }

                if (res.ok && json.data?.article) {
                    this.gateMode = null;
                    this.article = json.data.article;
                    this.relatedNews = json.data.related || [];
                    document.title = `${this.article.title} — PPMT Digital`;
                }
            } catch (e) {
                this.gateMode = null;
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