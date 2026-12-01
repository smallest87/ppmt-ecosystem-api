<div x-show="activeTab === 'publikasi'" class="space-y-6">

    <!-- TABEL 1A: PAPAN PENGUMUMAN PAGUYUBAN -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C]">
        <div class="p-4 sm:px-6 border-b border-rumah-pebble/20 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]/60 rounded-t-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Papan Pengumuman Paguyuban</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C] text-xs font-bold"
                          x-text="announcements.length + ' Total'"></span>
                </div>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Pengumuman aktif otomatis tampil di Beranda Warga.</p>
            </div>

            <button type="button"
                    @click="openCreateAnnouncementModal()"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-xs transition shrink-0 cursor-pointer">
                <span>+ Tambahkan Pengumuman</span>
            </button>
        </div>

        <div x-show="announcements.length === 0"
             class="p-10 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
            Belum ada pengumuman yang diterbitkan. Klik tombol <strong>+ Tambahkan Pengumuman</strong> di atas untuk membuat pengumuman pertama.
        </div>

        <!-- Tabel Desktop -->
        <div x-show="announcements.length > 0" class="hidden md:block">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                        <th class="py-3 px-5">Judul Pengumuman</th>
                        <th class="py-3 px-4 w-40">Kategori</th>
                        <th class="py-3 px-4 w-28">Status</th>
                        <th class="py-3 px-4 w-36">Tanggal</th>
                        <th class="py-3 px-5 w-16 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                    <template x-for="item in announcements" :key="'dt-ann-' + item.id">
                        <tr :class="item.is_published ? 'hover:bg-slate-50/80 dark:hover:bg-[#26231F]/60' : 'bg-slate-50/80 dark:bg-[#181613]/70 hover:bg-slate-100/70 dark:hover:bg-[#26231F]/50'" class="align-middle">
                            <td class="py-3 px-5">
                                <div class="flex items-center gap-2">
                                    <span x-show="item.is_pinned"
                                          class="px-2 py-0.5 rounded text-xs font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border border-amber-300 dark:border-[#E6B85C]/35 shrink-0">
                                        &#128204; Pin
                                    </span>
                                    <span :class="item.is_published ? 'text-slate-900 dark:text-[#F3EFE6]' : 'text-slate-500 dark:text-[#9E9587]'"
                                          class="font-bold"
                                          x-text="item.title"></span>
                                </div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span :class="item.badgeClass"
                                      class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                      x-text="item.category"></span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span :class="item.is_published ? 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35' : 'bg-slate-200 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0] border-slate-300 dark:border-[#38332C]'"
                                      class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                      x-text="item.is_published ? 'Tayang' : 'Arsip'"></span>
                            </td>
                            <td :class="item.is_published ? 'text-slate-600 dark:text-[#B5ADA0]' : 'text-slate-400 dark:text-[#8E8578]'"
                                class="py-3 px-4 text-xs font-medium whitespace-nowrap"
                                x-text="item.date"></td>
                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                <div :class="openMenuKey === 'dt-ann-' + item.id ? 'z-40' : ''"
                                     class="relative inline-block text-left"
                                     @click.away="closeMenu('dt-ann-' + item.id)">
                                    <button type="button"
                                            @click.stop="toggleMenu('dt-ann-' + item.id)"
                                            aria-label="Menu Aksi Pengumuman"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" />
                                        </svg>
                                    </button>

                                    <div x-show="openMenuKey === 'dt-ann-' + item.id"
                                         x-cloak
                                         class="ppmt-account-drawer absolute right-0 top-full mt-1 w-40 rounded-xl shadow-xl border border-slate-200 dark:border-[#38332C] py-1.5 z-50 text-xs text-left">
                                        <button type="button"
                                                @click="openMenuKey = null; toggleAnnouncementPin(item)"
                                                class="w-full px-3.5 py-2 text-left font-semibold text-slate-700 dark:text-[#F3EFE6] hover:bg-amber-50 dark:hover:bg-[#2A2315] hover:text-amber-900 dark:hover:text-[#F3D28A] flex items-center gap-2 cursor-pointer">
                                            <span x-text="item.is_pinned ? 'Lepas Pin' : 'Sematkan (Pin)'"></span>
                                        </button>
                                        <button type="button"
                                                @click="openMenuKey = null; openEditAnnouncement(item)"
                                                class="w-full px-3.5 py-2 text-left font-semibold text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] flex items-center gap-2 cursor-pointer">
                                            <span>Edit</span>
                                        </button>
                                        <button type="button"
                                                @click="openMenuKey = null; toggleAnnouncementPublish(item)"
                                                class="w-full px-3.5 py-2 text-left font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 flex items-center gap-2 cursor-pointer">
                                            <span x-text="item.is_published ? 'Arsipkan' : 'Tayangkan'"></span>
                                        </button>
                                        <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                        <button type="button"
                                                @click="openMenuKey = null; deleteAnnouncement(item)"
                                                class="w-full px-3.5 py-2 text-left font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 flex items-center gap-2 cursor-pointer">
                                            <span>Hapus</span>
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
        <div x-show="announcements.length > 0" class="md:hidden divide-y divide-slate-100 dark:divide-[#322E28]">
            <template x-for="item in announcements" :key="'mb-ann-' + item.id">
                <div :class="item.is_published ? 'bg-rumah-white dark:bg-[#1D1B18]' : 'bg-slate-50/90 dark:bg-[#181613]/70'" class="p-4 space-y-2 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                            <span x-show="item.is_pinned"
                                  class="px-2 py-0.5 rounded text-xs font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border border-amber-300 dark:border-[#E6B85C]/35">
                                &#128204; Pin
                            </span>
                            <span :class="item.badgeClass"
                                  class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                  x-text="item.category"></span>
                            <span :class="item.is_published ? 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35' : 'bg-slate-200 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0] border-slate-300 dark:border-[#38332C]'"
                                  class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                  x-text="item.is_published ? 'Tayang' : 'Arsip'"></span>
                        </div>

                        <div :class="openMenuKey === 'mb-ann-' + item.id ? 'z-40' : ''"
                             class="relative shrink-0 -mr-1 -mt-1"
                             @click.away="closeMenu('mb-ann-' + item.id)">
                            <button type="button"
                                    @click.stop="toggleMenu('mb-ann-' + item.id)"
                                    aria-label="Menu Aksi Pengumuman"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-[#B5ADA0] hover:text-slate-900 dark:hover:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#26231F] transition cursor-pointer">
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" />
                                </svg>
                            </button>

                            <div x-show="openMenuKey === 'mb-ann-' + item.id"
                                 x-cloak
                                 class="ppmt-account-drawer absolute right-0 top-full mt-1 w-40 rounded-xl shadow-xl border border-slate-200 dark:border-[#38332C] py-1.5 z-50 text-xs text-left">
                                <button type="button"
                                        @click="openMenuKey = null; toggleAnnouncementPin(item)"
                                        class="w-full px-3.5 py-2 text-left font-semibold text-slate-700 dark:text-[#F3EFE6] hover:bg-amber-50 dark:hover:bg-[#2A2315] hover:text-amber-900 dark:hover:text-[#F3D28A] cursor-pointer"
                                        x-text="item.is_pinned ? 'Lepas Pin' : 'Sematkan (Pin)'"></button>
                                <button type="button"
                                        @click="openMenuKey = null; openEditAnnouncement(item)"
                                        class="w-full px-3.5 py-2 text-left font-semibold text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] cursor-pointer">Edit</button>
                                <button type="button"
                                        @click="openMenuKey = null; toggleAnnouncementPublish(item)"
                                        class="w-full px-3.5 py-2 text-left font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 cursor-pointer"
                                        x-text="item.is_published ? 'Arsipkan' : 'Tayangkan'"></button>
                                <div class="my-1 border-t border-slate-100 dark:border-[#322E28]"></div>
                                <button type="button"
                                        @click="openMenuKey = null; deleteAnnouncement(item)"
                                        class="w-full px-3.5 py-2 text-left font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">Hapus</button>
                            </div>
                        </div>
                    </div>

                    <div :class="item.is_published ? 'text-slate-900 dark:text-[#F3EFE6]' : 'text-slate-500 dark:text-[#9E9587]'"
                         class="font-bold leading-snug"
                         x-text="item.title"></div>
                    <div class="text-xs text-slate-400 dark:text-[#8E8578]" x-text="item.date"></div>
                </div>
            </template>
        </div>
    </section>

    <!-- RINGKASAN KABAR & BERITA WARGA (MENUJU HALAMAN KHUSUS) -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Kabar &amp; Berita Warga</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C] text-xs font-bold"
                      x-text="newsArticles.length + ' Berita'"></span>
            </div>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">
                Kelola artikel berita, tanggal publikasi, dan tata letak tampilannya di halaman khusus berita.
            </p>
        </div>

        <a href="/pengurus/publikasi/berita"
           class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-rumah-amber dark:hover:bg-rumah-amber/85 text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-xs transition shrink-0">
            <span>Kelola Berita</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </section>
</div>