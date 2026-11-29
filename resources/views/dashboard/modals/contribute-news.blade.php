<!-- MODAL TERBITKAN KABAR & BERITA WARGA (KHUSUS PENGURUS) -->
<div x-show="showContributeModal && canPublishNews"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/55 backdrop-blur-[2px] overflow-y-auto">
    <div @click.away="showContributeModal = false"
         class="bg-white dark:bg-[#26231F] rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-base font-bold text-slate-900">Terbitkan Kabar &amp; Berita Warga</h3>
                <p class="text-xs text-slate-500 mt-0.5">Kabar yang diterbitkan langsung tayang ke Beranda Warga PPMT.</p>
            </div>
            <button type="button" @click="showContributeModal = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="submitNewsContribution()" class="p-5 sm:p-6 space-y-3.5 overflow-y-auto">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rubrik Kabar *</label>
                    <select x-model="newsDraft.category" class="w-full rounded-xl border-slate-300 text-xs">
                        <option value="Kegiatan Warga">Kegiatan Warga</option>
                        <option value="Fasilitas Umum">Fasilitas Umum</option>
                        <option value="Keamanan & Lingkungan">Keamanan &amp; Lingkungan</option>
                        <option value="Sosial & Kekeluargaan">Sosial &amp; Kekeluargaan</option>
                        <option value="Info UMKM">Info UMKM</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Posisi Tampilan</label>
                    <select x-model="newsDraft.layout" class="w-full rounded-xl border-slate-300 text-xs">
                        <option value="hero">Berita Utama (Hero)</option>
                        <option value="thumbnail">Kartu Foto (Thumbnail)</option>
                        <option value="grid">Grid 2 Kolom</option>
                        <option value="text">Kilas Kabar (Teks Saja)</option>
                    </select>
                </div>
            </div>

            <div x-show="approvedUnits.length > 1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Atas Nama Kavling</label>
                <select x-model="newsDraft.unit_id" class="w-full rounded-xl border-slate-300 text-xs">
                    <template x-for="m in approvedUnits" :key="m.id">
                        <option :value="m.unit_id" x-text="'Kavling ' + m.unit.code"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Berita (Min. 8 Karakter) *</label>
                <input type="text"
                       x-model="newsDraft.title"
                       required
                       minlength="8"
                       maxlength="180"
                       placeholder="Contoh: Pemasangan Lampu Jalan Blok C Rampung Swadaya"
                       class="w-full rounded-xl border-slate-300 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Dokumentasi (Opsional, Maks. 3 MB)</label>
                <input type="file"
                       x-ref="newsPhotoInput"
                       @change="handleNewsPhotoChange($event)"
                       accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-800 hover:file:bg-emerald-100 cursor-pointer">
                <div x-show="newsPhotoPreview" class="mt-2 relative rounded-xl overflow-hidden border border-slate-200 max-h-40">
                    <img :src="newsPhotoPreview" alt="Pratinjau foto" class="w-full h-36 object-cover">
                    <button type="button"
                            @click="clearNewsPhoto()"
                            class="absolute top-2 right-2 px-2 py-0.5 rounded-lg bg-slate-900/75 text-white text-[11px] font-bold cursor-pointer">
                        Hapus Foto
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Isi Laporan / Berita (Min. 20 Karakter) *</label>
                <textarea x-model="newsDraft.body"
                          rows="4"
                          required
                          minlength="20"
                          placeholder="Tuliskan kronologi, waktu, dan detail kegiatan atau informasi lingkungan..."
                          class="w-full rounded-xl border-slate-300 text-xs"></textarea>
            </div>

            <div class="pt-1 flex items-center justify-end gap-2">
                <button type="button" @click="showContributeModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="submittingNews"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold disabled:opacity-50 cursor-pointer">
                    <span x-show="!submittingNews">Terbitkan Kabar</span>
                    <span x-show="submittingNews">Menerbitkan...</span>
                </button>
            </div>
        </form>
    </div>
</div>