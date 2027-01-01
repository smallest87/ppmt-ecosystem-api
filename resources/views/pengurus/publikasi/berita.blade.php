@extends('layouts.pengurus')

@section('title', 'Kelola Kabar & Berita Warga — Panel Pengurus PPMT')
@section('title', 'Kelola Kabar & Berita Warga — Panel Pengurus PPMT')
@section('page_heading', 'Buku Induk Kavling')

@section('content')
<div x-data="ppmtNewsManager()"
     x-init="init()"
     x-effect="document.body.classList.toggle('overflow-hidden', Boolean(showCreateNews || editingNews))"
     @keydown.escape.window="closeAllModals(); openMenuKey = null"
     class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Memuat daftar kabar &amp; berita warga...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-sm opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Bar Aksi Massal (Saat Ada Item Tercetak / Terpilih) -->
        <div x-show="selectedIds.length > 0"
             x-cloak
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-xl border border-slate-200 dark:border-[#38332C] px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm shadow-xs">
            <div class="font-semibold text-slate-700 dark:text-[#F3EFE6]">
                <span x-text="selectedIds.length"></span> berita dipilih
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        @click="bulkDeleteNews()"
                        :disabled="bulkDeleting"
                        class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition disabled:opacity-50 cursor-pointer">
                    <span x-show="!bulkDeleting">Hapus Terpilih</span>
                    <span x-show="bulkDeleting">Menghapus...</span>
                </button>
                <button type="button"
                        @click="selectedIds = []"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-[#38332C] text-slate-600 dark:text-[#B5ADA0] text-xs font-semibold cursor-pointer">
                    Batal
                </button>
            </div>
        </div>

        <!-- Kartu Utama Daftar Berita -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="p-4 sm:px-6 border-b border-rumah-pebble/20 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Kabar &amp; Berita Warga</h1>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C] text-xs font-bold"
                              x-text="newsArticles.length + ' Berita'"></span>
                    </div>
                    <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Kelola artikel berita, penulis, rubrik, tata letak, dan tanggal publikasi.</p>
                </div>

                <button type="button"
                        @click="openCreateNewsModal()"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-xs transition shrink-0 cursor-pointer">
                    <span>+ Tambahkan Kabar Warga</span>
                </button>
            </div>

            <div x-show="newsArticles.length === 0"
                 class="p-10 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
                Belum ada berita warga yang diterbitkan. Klik tombol <strong>+ Tambahkan Kabar Warga</strong> untuk membuat berita baru.
            </div>

            <!-- TABEL DESKTOP (>= md) -->
            <div x-show="newsArticles.length > 0" class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-xs font-semibold text-slate-700 dark:text-[#F3EFE6]">
                            <th class="py-3 pl-5 pr-2 w-10">
                                <input type="checkbox"
                                       :checked="allSelected"
                                       @change="toggleSelectAll($event.target.checked)"
                                       aria-label="Pilih semua berita"
                                       class="rounded border-slate-300 dark:border-[#4A433A] text-emerald-700 focus:ring-emerald-600 cursor-pointer">
                            </th>
                            <th class="py-3 px-3">
                                <button type="button" @click="sortBy('title')" class="inline-flex items-center gap-1 hover:text-emerald-700 dark:hover:text-[#9CB576] cursor-pointer">
                                    <span>Judul</span>
                                    <span class="text-[10px] text-slate-400" x-text="sortIndicator('title')"></span>
                                </button>
                            </th>
                            <th class="py-3 px-3 w-40">
                                <button type="button" @click="sortBy('author')" class="inline-flex items-center gap-1 hover:text-emerald-700 dark:hover:text-[#9CB576] cursor-pointer">
                                    <span>Penulis</span>
                                    <span class="text-[10px] text-slate-400" x-text="sortIndicator('author')"></span>
                                </button>
                            </th>
                            <th class="py-3 px-3 w-44">
                                <button type="button" @click="sortBy('category')" class="inline-flex items-center gap-1 hover:text-emerald-700 dark:hover:text-[#9CB576] cursor-pointer">
                                    <span>Kategori</span>
                                    <span class="text-[10px] text-slate-400" x-text="sortIndicator('category')"></span>
                                </button>
                            </th>
                            <th class="py-3 px-3 w-36">Tata Letak</th>
                            <th class="py-3 px-3 w-44">
                                <button type="button" @click="sortBy('published_at')" class="inline-flex items-center gap-1 hover:text-emerald-700 dark:hover:text-[#9CB576] cursor-pointer">
                                    <span>Tanggal</span>
                                    <span class="text-[10px] text-slate-400" x-text="sortIndicator('published_at')"></span>
                                </button>
                            </th>
                            <th class="py-3 pl-2 pr-5 w-14 text-right" aria-label="Aksi"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-[#322E28]">
                        <template x-for="art in sortedArticles" :key="'dt-news-' + art.id">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/50 align-top">
                                <td class="py-3.5 pl-5 pr-2">
                                    <input type="checkbox"
                                           :value="art.id"
                                           x-model="selectedIds"
                                           aria-label="Pilih berita"
                                           class="mt-0.5 rounded border-slate-300 dark:border-[#4A433A] text-emerald-700 focus:ring-emerald-600 cursor-pointer">
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="flex items-start gap-2.5">
                                        <template x-if="art.thumbnail">
                                            <img :src="art.thumbnail" :alt="art.title"
                                                 class="w-11 h-8 rounded object-cover border border-slate-200 dark:border-[#38332C] shrink-0 mt-0.5 bg-slate-100 dark:bg-[#26231F]">
                                        </template>
                                        <div class="space-y-1 min-w-0">
                                            <a :href="'/berita/' + art.slug"
                                               target="_blank"
                                               class="font-semibold text-emerald-800 dark:text-[#9CB576] hover:underline leading-snug block"
                                               x-text="art.title"></a>
                                            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-[#B5ADA0]">
                                                <button type="button"
                                                        @click="openNewsEditModal(art)"
                                                        class="hover:text-emerald-700 dark:hover:text-[#9CB576] font-medium cursor-pointer">
                                                    Sunting
                                                </button>
                                                <span>&bull;</span>
                                                <button type="button"
                                                        @click="deleteNewsArticle(art)"
                                                        class="text-rose-600 dark:text-rose-400 hover:underline font-medium cursor-pointer">
                                                    Buang
                                                </button>
                                                <span>&bull;</span>
                                                <a :href="'/berita/' + art.slug"
                                                   target="_blank"
                                                   class="hover:text-emerald-700 dark:hover:text-[#9CB576] font-medium">
                                                    Lihat
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-xs text-emerald-800 dark:text-[#9CB576] font-medium"
                                    x-text="art.author || 'Pengurus PPMT'"></td>
                                <td class="py-3.5 px-3 text-xs text-emerald-800 dark:text-[#9CB576] font-medium"
                                    x-text="art.category"></td>
                                <td class="py-3.5 px-3 text-xs text-slate-700 dark:text-[#E5DFD3]"
                                    x-text="formatNewsLayout(art.layout)"></td>
                                <td class="py-3.5 px-3 text-xs leading-relaxed">
                                    <div class="text-slate-500 dark:text-[#B5ADA0]"
                                         x-text="art.status === 'published' ? 'Telah Terbit' : 'Draf'"></div>
                                    <div class="text-slate-700 dark:text-[#E5DFD3] font-medium"
                                         x-text="art.published_date_id || art.published_at"></div>
                                </td>
                                <td class="py-3.5 pl-2 pr-5 text-right">
                                    <div :class="openMenuKey === 'dt-news-' + art.id ? 'z-40' : ''"
                                         class="relative inline-block text-left"
                                         @click.away="closeMenu('dt-news-' + art.id)">
                                        <button type="button"
                                                @click.stop="toggleMenu('dt-news-' + art.id)"
                                                aria-label="Menu Aksi Berita"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                            <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" />
                                            </svg>
                                        </button>

                                        <div x-show="openMenuKey === 'dt-news-' + art.id"
                                             x-cloak
                                             class="ppmt-account-drawer absolute right-0 top-full mt-1 w-40 rounded-xl shadow-xl border border-slate-200 dark:border-[#38332C] py-1.5 z-50 text-xs text-left">
                                            <a :href="'/berita/' + art.slug"
                                               target="_blank"
                                               @click="openMenuKey = null"
                                               class="block w-full px-3.5 py-2 text-left font-semibold text-emerald-700 dark:text-[#C5DC9E] hover:bg-emerald-50 dark:hover:bg-[#242C1A]">
                                                Lihat Berita ↗
                                            </a>
                                            <button type="button"
                                                    @click="openMenuKey = null; openNewsEditModal(art)"
                                                    class="w-full px-3.5 py-2 text-left font-semibold text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] cursor-pointer">
                                                Edit
                                            </button>
                                            <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                            <button type="button"
                                                    @click="openMenuKey = null; deleteNewsArticle(art)"
                                                    class="w-full px-3.5 py-2 text-left font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- DAFTAR AKORDION MOBILE (< md) -->
            <div x-show="newsArticles.length > 0" class="md:hidden">
                <!-- Header Baris Judul Mobile -->
                <div class="px-4 py-3 bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] flex items-center gap-3 text-xs font-semibold text-slate-700 dark:text-[#F3EFE6]">
                    <input type="checkbox"
                           :checked="allSelected"
                           @change="toggleSelectAll($event.target.checked)"
                           aria-label="Pilih semua berita"
                           class="w-4 h-4 rounded border-slate-300 dark:border-[#4A433A] text-emerald-700 focus:ring-emerald-600 cursor-pointer shrink-0">
                    <button type="button"
                            @click="sortBy('title')"
                            class="inline-flex items-center gap-1 hover:text-emerald-700 dark:hover:text-[#9CB576] cursor-pointer">
                        <span>Judul</span>
                        <span class="text-[10px] text-slate-400" x-text="sortIndicator('title')"></span>
                    </button>
                </div>

                <div class="divide-y divide-slate-200/80 dark:divide-[#322E28]">
                    <template x-for="art in sortedArticles" :key="'mb-news-' + art.id">
                        <div class="bg-rumah-white dark:bg-[#1D1B18]">
                            <!-- Baris Utama Akordion -->
                            <div class="px-4 py-3.5 flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <input type="checkbox"
                                           :value="art.id"
                                           x-model="selectedIds"
                                           aria-label="Pilih berita"
                                           class="mt-1 w-4 h-4 rounded border-slate-300 dark:border-[#4A433A] text-emerald-700 focus:ring-emerald-600 cursor-pointer shrink-0">
                                    <button type="button"
                                            @click="toggleAccordion(art.id)"
                                            class="text-left font-semibold text-sm sm:text-base text-emerald-800 dark:text-[#9CB576] leading-snug cursor-pointer flex-1">
                                        <span x-text="art.title"></span>
                                    </button>
                                </div>

                                <button type="button"
                                        @click="toggleAccordion(art.id)"
                                        :aria-expanded="isExpanded(art.id)"
                                        aria-label="Buka atau tutup detail berita"
                                        class="w-7 h-7 rounded-full flex items-center justify-center text-emerald-800 dark:text-[#9CB576] hover:bg-slate-100 dark:hover:bg-[#26231F] shrink-0 transition cursor-pointer">
                                    <span class="text-[11px] leading-none" x-text="isExpanded(art.id) ? '▲' : '▼'"></span>
                                </button>
                            </div>

                            <!-- Panel Detail Akordion Saat Terbuka -->
                            <div x-show="isExpanded(art.id)"
                                 x-cloak
                                 class="px-4 pb-4 pl-11 space-y-3 text-xs sm:text-sm">
                                <!-- Aksi Cepat -->
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium">
                                    <button type="button"
                                            @click="openNewsEditModal(art)"
                                            class="text-emerald-800 dark:text-[#9CB576] hover:underline cursor-pointer">
                                        Sunting
                                    </button>
                                    <button type="button"
                                            @click="deleteNewsArticle(art)"
                                            class="text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                        Buang
                                    </button>
                                    <a :href="'/berita/' + art.slug"
                                       target="_blank"
                                       class="text-emerald-800 dark:text-[#9CB576] hover:underline">
                                        Lihat
                                    </a>
                                </div>

                                <!-- Rincian Kolom -->
                                <dl class="grid grid-cols-[6.5rem_1fr] gap-y-2 gap-x-2 text-xs">
                                    <dt class="text-slate-500 dark:text-[#B5ADA0]">Penulis</dt>
                                    <dd class="text-emerald-800 dark:text-[#9CB576] font-medium"
                                        x-text="art.author || 'Pengurus PPMT'"></dd>

                                    <dt class="text-slate-500 dark:text-[#B5ADA0]">Kategori</dt>
                                    <dd class="text-emerald-800 dark:text-[#9CB576] font-medium"
                                        x-text="art.category"></dd>

                                    <dt class="text-slate-500 dark:text-[#B5ADA0]">Tata Letak</dt>
                                    <dd class="text-slate-700 dark:text-[#E5DFD3]"
                                        x-text="formatNewsLayout(art.layout)"></dd>

                                    <dt class="text-slate-500 dark:text-[#B5ADA0]">Tanggal</dt>
                                    <dd class="text-slate-700 dark:text-[#E5DFD3] leading-relaxed">
                                        <div x-text="art.status === 'published' ? 'Telah Terbit' : 'Draf'"></div>
                                        <div x-text="art.published_date_id || art.published_at"></div>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </div>

    <!-- MODAL TAMBAH KABAR & BERITA WARGA -->
    <div x-show="showCreateNews"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 dark:bg-black/70 backdrop-blur-[1px] overflow-y-auto">
        <div @click.away="showCreateNews = false"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-slate-200 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-2xl max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Terbitkan Kabar &amp; Berita Warga</h3>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Artikel akan tersimpan dan tampil sesuai tata letak yang dipilih.</p>
                </div>
                <button type="button" @click="showCreateNews = false" class="text-slate-400 dark:text-[#B5ADA0] hover:text-slate-700 dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer">✕</button>
            </div>

            <form @submit.prevent="createNews()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Judul Berita *</label>
                    <input type="text"
                           x-model="newsForm.title"
                           required
                           minlength="8"
                           maxlength="180"
                           placeholder="Contoh: Klarifikasi Kejadian Vario Merah dan Ban Serep di PPMT"
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Rubrik / Kategori *</label>
                        <select x-model="newsForm.category"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="Kegiatan Warga">Kegiatan Warga</option>
                            <option value="Keamanan & Lingkungan">Keamanan &amp; Lingkungan</option>
                            <option value="Fasilitas Umum">Fasilitas Umum</option>
                            <option value="Sosial & Kekeluargaan">Sosial &amp; Kekeluargaan</option>
                            <option value="Info UMKM">Info UMKM</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Posisi Tampilan di Beranda *</label>
                        <select x-model="newsForm.layout"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="hero">Berita Utama (Hero Headline)</option>
                            <option value="thumbnail">Kartu Foto (Thumbnail)</option>
                            <option value="grid">Grid 2 Kolom</option>
                            <option value="text">Daftar Berita Teks</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">
                        Tanggal Publikasi *
                    </label>
                    <input type="date"
                           x-model="newsForm.published_at"
                           required
                           class="w-full rounded-xl border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] text-sm">
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-[#B5ADA0]">
                        Otomatis terisi tanggal hari ini. Ubah jika menerbitkan arsip kejadian yang sudah berlalu.
                    </p>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Isi Lengkap Berita *</label>
                    <textarea x-model="newsForm.body"
                              required
                              minlength="20"
                              rows="7"
                              placeholder="Tuliskan isi kabar warga di sini..."
                              class="w-full rounded-xl border-slate-300 text-sm leading-relaxed"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#38332C]">
                    <button type="button"
                            @click="showCreateNews = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] text-xs sm:text-sm font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="savingNews"
                            class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!savingNews">Terbitkan Berita</span>
                        <span x-show="savingNews">Menerbitkan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT KABAR & BERITA WARGA -->
    <div x-show="editingNews !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 dark:bg-black/70 backdrop-blur-[1px] overflow-y-auto">
        <div @click.away="editingNews = null"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-slate-200 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-2xl max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Edit Kabar &amp; Berita Warga</h3>
                    <p class="text-xs text-slate-500 dark:text-[#B5ADA0]"
                       x-text="editingNews ? ('Penulis: ' + editingNews.author + ' • Kavling ' + editingNews.unit) : ''"></p>
                </div>
                <button type="button" @click="editingNews = null" class="text-slate-400 dark:text-[#B5ADA0] hover:text-slate-700 dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer">✕</button>
            </div>

            <form @submit.prevent="saveEditedNews()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
                <template x-if="editingNews?.thumbnail">
                    <div class="rounded-xl overflow-hidden border border-slate-200 dark:border-[#38332C] bg-slate-100 dark:bg-[#26231F] max-h-52">
                        <img :src="editingNews.thumbnail" :alt="editNewsForm.title" class="w-full h-48 object-cover">
                    </div>
                </template>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Judul Berita *</label>
                    <input type="text" x-model="editNewsForm.title" required minlength="8" maxlength="180"
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Rubrik / Kategori *</label>
                        <select x-model="editNewsForm.category"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="Kegiatan Warga">Kegiatan Warga</option>
                            <option value="Keamanan & Lingkungan">Keamanan &amp; Lingkungan</option>
                            <option value="Fasilitas Umum">Fasilitas Umum</option>
                            <option value="Sosial & Kekeluargaan">Sosial &amp; Kekeluargaan</option>
                            <option value="Info UMKM">Info UMKM</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Posisi Tampilan di Beranda *</label>
                        <select x-model="editNewsForm.layout"
                                class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="hero">Berita Utama (Hero Headline)</option>
                            <option value="thumbnail">Kartu Foto (Thumbnail)</option>
                            <option value="grid">Grid 2 Kolom</option>
                            <option value="text">Daftar Berita Teks</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">
                        Tanggal Publikasi *
                    </label>
                    <input type="date"
                           x-model="editNewsForm.published_at"
                           required
                           class="w-full rounded-xl border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] text-sm">
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Isi Lengkap Berita *</label>
                    <textarea x-model="editNewsForm.body" required minlength="20" rows="7"
                              class="w-full rounded-xl border-slate-300 text-sm leading-relaxed"></textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#38332C]">
                    <button type="button"
                            @click="editingNews = null"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] text-xs sm:text-sm font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="savingNews"
                            class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-sm cursor-pointer">
                        <span x-show="!savingNews">Simpan Perubahan</span>
                        <span x-show="savingNews">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ppmtNewsManager() {
    function localTodayStr() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    const todayStr = localTodayStr();

    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        openMenuKey: null,
        expandedIds: [],
        selectedIds: [],
        bulkDeleting: false,
        sortField: 'published_at',
        sortDirection: 'desc',
        toastMessage: '',
        toastType: 'success',
        newsArticles: [],
        showCreateNews: false,
        savingNews: false,
        editingNews: null,
        newsForm: {
            title: '',
            category: 'Kegiatan Warga',
            layout: 'thumbnail',
            published_at: todayStr,
            body: ''
        },
        editNewsForm: {
            id: null,
            title: '',
            category: 'Kegiatan Warga',
            layout: 'thumbnail',
            published_at: todayStr,
            body: ''
        },

        get sortedArticles() {
            const items = [...this.newsArticles];
            const dir = this.sortDirection === 'asc' ? 1 : -1;
            const field = this.sortField;

            return items.sort((a, b) => {
                if (field === 'published_at') {
                    const da = a.published_date_iso || '';
                    const db = b.published_date_iso || '';
                    if (da !== db) return da.localeCompare(db) * dir;
                    return (a.id - b.id) * dir;
                }
                const va = String(a[field] || '').toLowerCase();
                const vb = String(b[field] || '').toLowerCase();
                return va.localeCompare(vb, 'id') * dir;
            });
        },

        get allSelected() {
            return this.newsArticles.length > 0 && this.selectedIds.length === this.newsArticles.length;
        },

        sortBy(field) {
            if (this.sortField === field) {
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortField = field;
                this.sortDirection = field === 'published_at' ? 'desc' : 'asc';
            }
        },

        sortIndicator(field) {
            if (this.sortField !== field) return '⇅';
            return this.sortDirection === 'asc' ? '▲' : '▼';
        },

        isExpanded(id) {
            return this.expandedIds.includes(id);
        },

        toggleAccordion(id) {
            if (this.expandedIds.includes(id)) {
                this.expandedIds = this.expandedIds.filter(item => item !== id);
            } else {
                this.expandedIds = [...this.expandedIds, id];
            }
        },

        toggleSelectAll(checked) {
            this.selectedIds = checked ? this.newsArticles.map(art => art.id) : [];
        },

        toggleMenu(key) {
            this.openMenuKey = this.openMenuKey === key ? null : key;
        },

        closeMenu(key) {
            if (this.openMenuKey === key) {
                this.openMenuKey = null;
            }
        },

        closeAllModals() {
            this.showCreateNews = false;
            this.editingNews = null;
        },

        openCreateNewsModal() {
            this.openMenuKey = null;
            this.newsForm = {
                title: '',
                category: 'Kegiatan Warga',
                layout: 'text',
                published_at: localTodayStr(),
                body: ''
            };
            this.showCreateNews = true;
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }

            await this.loadMe();
            const canManage = Boolean(this.user?.can_manage_announcements || this.user?.is_global_governor);
            if (!this.user?.has_admin_access || !canManage) {
                window.location.href = '/pengurus';
                return;
            }

            await this.loadNewsArticles();
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        formatNewsLayout(layout) {
            const labels = {
                'hero': 'Hero Utama',
                'thumbnail': 'Kartu Foto',
                'grid': 'Grid 2 Kolom',
                'text': 'Daftar Teks'
            };
            return labels[layout] || layout;
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                this.user = json.data;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        },

        async loadNewsArticles() {
            const res = await fetch('/api/v1/admin/news', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.newsArticles = json.data || [];
                const validIds = new Set(this.newsArticles.map(a => a.id));
                this.selectedIds = this.selectedIds.filter(id => validIds.has(id));
                this.expandedIds = this.expandedIds.filter(id => validIds.has(id));
            }
        },

        async createNews() {
            this.savingNews = true;
            try {
                const payload = {
                    ...this.newsForm,
                    published_at: this.newsForm.published_at || localTodayStr()
                };
                const res = await fetch('/api/v1/news', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok) {
                    this.showCreateNews = false;
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Berita warga berhasil diterbitkan.';
                    this.newsForm = {
                        title: '',
                        category: 'Kegiatan Warga',
                        layout: 'text',
                        published_at: localTodayStr(),
                        body: ''
                    };
                    await this.loadNewsArticles();
                } else {
                    const firstError = json.errors ? Object.values(json.errors)[0]?.[0] : null;
                    this.toastType = 'error';
                    this.toastMessage = firstError || json.message || 'Gagal menerbitkan berita.';
                }
            } finally {
                this.savingNews = false;
            }
        },

        openNewsEditModal(art) {
            this.editNewsForm = {
                id: art.id,
                title: art.title,
                category: art.category,
                layout: art.layout,
                published_at: art.published_date_iso || localTodayStr(),
                body: art.body || ''
            };
            this.editingNews = art;
        },

        async saveEditedNews() {
            if (!this.editNewsForm.id) return;
            this.savingNews = true;
            try {
                const res = await fetch(`/api/v1/admin/news/${this.editNewsForm.id}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({
                        title: this.editNewsForm.title,
                        category: this.editNewsForm.category,
                        layout: this.editNewsForm.layout,
                        published_at: this.editNewsForm.published_at || localTodayStr(),
                        body: this.editNewsForm.body
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.editingNews = null;
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                    await this.loadNewsArticles();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menyimpan perubahan berita.';
                }
            } finally {
                this.savingNews = false;
            }
        },

        async deleteNewsArticle(art) {
            if (!confirm(`Hapus berita "${art.title}"?`)) return;
            const res = await fetch(`/api/v1/admin/news/${art.id}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await this.loadNewsArticles();
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal menghapus berita.';
            }
        },

        async bulkDeleteNews() {
            if (this.selectedIds.length === 0) return;
            if (!confirm(`Hapus ${this.selectedIds.length} berita terpilih?`)) return;

            this.bulkDeleting = true;
            try {
                for (const id of this.selectedIds) {
                    await fetch(`/api/v1/admin/news/${id}`, {
                        method: 'DELETE',
                        headers: this.headers()
                    });
                }
                this.toastType = 'success';
                this.toastMessage = `${this.selectedIds.length} berita berhasil dihapus.`;
                this.selectedIds = [];
                await this.loadNewsArticles();
            } catch (e) {
                this.toastType = 'error';
                this.toastMessage = 'Sebagian berita gagal dihapus.';
            } finally {
                this.bulkDeleting = false;
            }
        }
    };
}
</script>
@endpush