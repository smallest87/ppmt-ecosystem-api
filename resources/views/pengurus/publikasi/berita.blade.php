@extends('layouts.app')

@section('title', 'Kelola Kabar & Berita Warga — Panel Pengurus PPMT')
@section('subpage_title', 'Kabar & Berita Warga')
@section('subpage_back_url', '/pengurus/publikasi')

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

        <!-- Kartu Manajemen Kabar & Berita Warga -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C]">
            <div class="p-4 sm:px-6 border-b border-rumah-pebble/20 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]/60 rounded-t-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Kabar &amp; Berita Warga</h1>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C] text-xs font-bold"
                              x-text="newsArticles.length + ' Berita'"></span>
                    </div>
                    <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Atur tanggal terbit, tata letak di Beranda Warga, atau sunting isi berita.</p>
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

            <!-- Tabel Desktop -->
            <div x-show="newsArticles.length > 0" class="hidden md:block">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                            <th class="py-3 px-5">Judul Berita</th>
                            <th class="py-3 px-4 w-44">Rubrik</th>
                            <th class="py-3 px-4 w-36">Tata Letak</th>
                            <th class="py-3 px-4 w-36">Tanggal Terbit</th>
                            <th class="py-3 px-5 w-16 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="art in newsArticles" :key="'dt-news-' + art.id">
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-[#26231F]/60 align-middle">
                                <td class="py-3 px-5">
                                    <div class="flex items-center gap-3">
                                        <template x-if="art.thumbnail">
                                            <img :src="art.thumbnail" :alt="art.title"
                                                 class="w-12 h-9 rounded-lg object-cover border border-slate-200 dark:border-[#38332C] shrink-0 bg-slate-100 dark:bg-[#26231F]">
                                        </template>
                                        <div class="font-bold text-slate-900 dark:text-[#F3EFE6] line-clamp-2" x-text="art.title"></div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35"
                                          x-text="art.category"></span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700/40"
                                          x-text="formatNewsLayout(art.layout)"></span>
                                </td>
                                <td class="py-3 px-4 text-xs font-medium text-slate-600 dark:text-[#B5ADA0] whitespace-nowrap" x-text="art.published_at"></td>
                                <td class="py-3 px-5 text-right whitespace-nowrap">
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

            <!-- Daftar Mobile (< md) -->
            <div x-show="newsArticles.length > 0" class="md:hidden divide-y divide-slate-100 dark:divide-[#322E28]">
                <template x-for="art in newsArticles" :key="'mb-news-' + art.id">
                    <div class="p-4 space-y-2 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35"
                                      x-text="art.category"></span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700/40"
                                      x-text="formatNewsLayout(art.layout)"></span>
                            </div>

                            <div :class="openMenuKey === 'mb-news-' + art.id ? 'z-40' : ''"
                                 class="relative shrink-0 -mr-1 -mt-1"
                                 @click.away="closeMenu('mb-news-' + art.id)">
                                <button type="button"
                                        @click.stop="toggleMenu('mb-news-' + art.id)"
                                        aria-label="Menu Aksi Berita"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" />
                                    </svg>
                                </button>

                                <div x-show="openMenuKey === 'mb-news-' + art.id"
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
                        </div>

                        <div class="flex items-center gap-3">
                            <template x-if="art.thumbnail">
                                <img :src="art.thumbnail" :alt="art.title"
                                     class="w-14 h-11 rounded-lg object-cover border border-slate-200 dark:border-[#38332C] shrink-0 bg-slate-100 dark:bg-[#26231F]">
                            </template>
                            <div class="font-bold text-slate-900 dark:text-[#F3EFE6] leading-snug" x-text="art.title"></div>
                        </div>

                        <div class="text-xs text-slate-500 dark:text-[#B5ADA0]" x-text="art.published_at"></div>
                    </div>
                </template>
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
        }
    };
}
</script>
@endpush