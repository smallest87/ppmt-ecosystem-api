<!-- MODAL TAMBAH PENGUMUMAN PAGUYUBAN -->
<div x-show="showCreateAnnouncement"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 dark:bg-black/70 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="showCreateAnnouncement = false"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-slate-200 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between gap-3 shrink-0">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Terbitkan Pengumuman Paguyuban</h3>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Pengumuman akan langsung tampil di Beranda Warga.</p>
            </div>
            <button type="button" @click="showCreateAnnouncement = false" class="text-slate-400 dark:text-[#B5ADA0] hover:text-slate-700 dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="createAnnouncement()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Judul Pengumuman *</label>
                <input type="text"
                       x-model="announcementForm.title"
                       required
                       maxlength="180"
                       placeholder="Contoh: Jadwal Kerja Bakti Drainase Blok A–D"
                       class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Kategori / Label *</label>
                <select x-model="announcementForm.category"
                        class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="info">Info Lingkungan</option>
                    <option value="penting">Penting / Mendesak</option>
                    <option value="kerja_bakti">Kegiatan Warga / Kerja Bakti</option>
                    <option value="musyawarah">Musyawarah Warga</option>
                </select>
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Isi Pengumuman Lengkap *</label>
                <textarea x-model="announcementForm.body"
                          required
                          rows="5"
                          placeholder="Tuliskan detail waktu, tempat, dan informasi penting bagi warga PPMT..."
                          class="w-full rounded-xl border-slate-300 text-sm"></textarea>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50/70 dark:bg-[#2E2514] border border-amber-200 dark:border-[#E6B85C]/35 text-xs sm:text-sm text-slate-700 dark:text-[#F3EFE6] cursor-pointer select-none">
                <input type="checkbox" x-model="announcementForm.is_pinned" class="rounded text-emerald-700 focus:ring-emerald-600">
                <span>Sematkan (<strong>Pin</strong>) di urutan paling atas papan pengumuman</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#38332C]">
                <button type="button"
                        @click="showCreateAnnouncement = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] text-xs sm:text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingAnnouncement"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer">
                    <span x-show="!savingAnnouncement">Terbitkan Pengumuman</span>
                    <span x-show="savingAnnouncement">Menerbitkan...</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH AGENDA & JADWAL LINGKUNGAN -->
<div x-show="showCreateAgenda"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 dark:bg-black/70 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="showCreateAgenda = false"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-slate-200 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between gap-3 shrink-0">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Tambah Agenda &amp; Jadwal Lingkungan</h3>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Jadwal yang akan datang tampil di kartu Agenda Warga pada Beranda.</p>
            </div>
            <button type="button" @click="showCreateAgenda = false" class="text-slate-400 dark:text-[#B5ADA0] hover:text-slate-700 dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="createAgenda()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Nama Kegiatan / Jadwal *</label>
                <input type="text"
                       x-model="agendaForm.title"
                       required
                       maxlength="180"
                       placeholder="Contoh: Kerja Bakti Drainase & Perapian Taman Fasum"
                       class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Tanggal Kegiatan *</label>
                    <input type="date"
                           x-model="agendaForm.event_date"
                           required
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Kategori Jadwal *</label>
                    <select x-model="agendaForm.category"
                            class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="kegiatan">Kegiatan Warga</option>
                        <option value="kebersihan">Kebersihan &amp; Sampah</option>
                        <option value="keamanan">Keamanan &amp; Ronda</option>
                        <option value="pemeliharaan">Pemeliharaan Fasum</option>
                        <option value="musyawarah">Musyawarah / Rapat</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Waktu / Jam *</label>
                    <input type="text"
                           x-model="agendaForm.time_label"
                           required
                           maxlength="80"
                           placeholder="Contoh: 06.30 – 09.30 WIB"
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Lokasi Kegiatan *</label>
                    <input type="text"
                           x-model="agendaForm.location"
                           required
                           maxlength="140"
                           placeholder="Contoh: Fasum Tengah PPMT"
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>
            </div>

            <!-- Visibilitas / Sasaran Penerima Agenda -->
            <div class="space-y-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-[#26231F] border border-slate-200 dark:border-[#38332C]">
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6]">Sasaran / Visibilitas Agenda *</label>
                <select x-model="agendaForm.visibility"
                        class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="public">Seluruh Warga PPMT</option>
                    <option value="block">Blok Tertentu Saja</option>
                    <option value="invite_only">Undangan Warga Tertentu</option>
                </select>

                <!-- Pilihan Blok -->
                <div x-show="agendaForm.visibility === 'block'" x-cloak class="pt-1 space-y-1.5">
                    <div class="text-xs font-medium text-slate-600 dark:text-[#B5ADA0]">Pilih Blok Kavling:</div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="blk in ['R', 'A', 'B', 'C', 'D']" :key="blk">
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-[#1D1B18] border border-slate-300 dark:border-[#38332C] text-xs font-bold text-slate-700 dark:text-[#F3EFE6] cursor-pointer select-none">
                                <input type="checkbox"
                                       :value="blk"
                                       x-model="agendaForm.target_blocks"
                                       class="rounded text-emerald-700 focus:ring-emerald-600">
                                <span x-text="'Blok ' + blk"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <!-- Pilihan Warga Diundang -->
                <div x-show="agendaForm.visibility === 'invite_only'" x-cloak class="pt-1 space-y-2">
                    <input type="text"
                           x-model="agendaInviteSearch"
                           placeholder="Cari nama warga atau nomor kavling..."
                           class="w-full rounded-xl border-slate-300 text-xs">
                    <div class="max-h-36 overflow-y-auto rounded-xl bg-white dark:bg-[#1D1B18] border border-slate-200 dark:border-[#38332C] divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="res in filteredResidentOptions(agendaInviteSearch)" :key="res.id">
                            <label class="px-3 py-2 flex items-center justify-between gap-2 text-xs hover:bg-slate-50 dark:hover:bg-[#26231F] cursor-pointer">
                                <div class="flex items-center gap-2 min-w-0">
                                    <input type="checkbox"
                                           :value="String(res.id)"
                                           x-model="agendaForm.invited_user_ids"
                                           class="rounded text-emerald-700 focus:ring-emerald-600">
                                    <span class="font-semibold text-slate-800 dark:text-[#F3EFE6] truncate" x-text="res.name"></span>
                                </div>
                                <span x-show="res.unit_codes"
                                      x-text="res.unit_codes"
                                      class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#26231F] font-mono text-[10px] font-bold text-slate-700 dark:text-[#B5ADA0] shrink-0"></span>
                            </label>
                        </template>
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-[#B5ADA0]"
                         x-text="agendaForm.invited_user_ids.length + ' warga dipilih'"></div>
                </div>
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Catatan Tambahan (Opsional)</label>
                <textarea x-model="agendaForm.notes"
                          rows="2"
                          placeholder="Contoh: Dimohon warga membawa alat kebersihan masing-masing."
                          class="w-full rounded-xl border-slate-300 text-sm"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#38332C]">
                <button type="button"
                        @click="showCreateAgenda = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] text-xs sm:text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingAgenda"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer">
                    <span x-show="!savingAgenda">Simpan Agenda</span>
                    <span x-show="savingAgenda">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH NOTULENSI RAPAT & TATA TERTIB -->
<div x-show="showCreateMinute"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 dark:bg-black/70 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="showCreateMinute = false"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-slate-200 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between gap-3 shrink-0">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Catat Notulensi Rapat &amp; Tata Tertib</h3>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Dokumentasikan keputusan musyawarah warga atau aturan lingkungan.</p>
            </div>
            <button type="button" @click="showCreateMinute = false" class="text-slate-400 dark:text-[#B5ADA0] hover:text-slate-700 dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="createMinute()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Judul Agenda / Dokumen *</label>
                <input type="text"
                       x-model="minuteForm.title"
                       required
                       maxlength="180"
                       placeholder="Contoh: Kesepakatan Musyawarah Keamanan & Iuran Bulanan"
                       class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Tanggal Rapat / Penetapan *</label>
                    <input type="date"
                           x-model="minuteForm.meeting_date"
                           required
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Kategori Dokumen *</label>
                    <select x-model="minuteForm.category"
                            class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="musyawarah_warga">Musyawarah Warga</option>
                        <option value="tata_tertib">Tata Tertib Lingkungan</option>
                        <option value="rapat_pengurus">Rapat Pengurus</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Lokasi / Forum Pertemuan (Opsional)</label>
                <input type="text"
                       x-model="minuteForm.location"
                       maxlength="120"
                       placeholder="Contoh: Fasum Tengah / Pos Utama PPMT"
                       class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Poin Kesepakatan &amp; Isi Lengkap *</label>
                <textarea x-model="minuteForm.decisions"
                          required
                          rows="5"
                          placeholder="Tuliskan poin-poin keputusan musyawarah, aturan yang disepakati, atau tindak lanjut pengurus..."
                          class="w-full rounded-xl border-slate-300 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-[#F3EFE6] mb-1">Visibilitas Dokumen *</label>
                <select x-model="minuteForm.visibility"
                        class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="public_residents">Terbuka untuk Semua Warga PPMT (Tampil di Komunitas)</option>
                    <option value="internal_pengurus">Internal Pengurus Saja</option>
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-[#38332C]">
                <button type="button"
                        @click="showCreateMinute = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F] text-xs sm:text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingMinute"
                        class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-rumah-amber dark:hover:bg-rumah-amber/85 text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer">
                    <span x-show="!savingMinute">Simpan ke Arsip Notulensi</span>
                    <span x-show="savingMinute">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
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
                       placeholder="Contoh: Dari Teras Kavling Genesis: Kenapa Kita Mulai Butuh Ruang Obrolan Bersama?"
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