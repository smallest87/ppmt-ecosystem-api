<!-- ===================================================================== -->
<!-- MODAL TAMBAH / EDIT PRODUK ATAU JASA                                  -->
<!-- ===================================================================== -->
<div x-show="showItemModal"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/55 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="if (!uploadingImage) showItemModal = false"
            class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-slate-900"
                x-text="editingItemIndex !== null ? 'Edit Produk / Jasa' : 'Tambah Produk / Jasa Baru'"></h3>
            <button type="button" @click="if (!uploadingImage) showItemModal = false" class="text-slate-400 hover:text-slate-700 text-sm p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="saveCatalogItem()" class="p-5 space-y-3.5 overflow-y-auto">
            <!-- Unggah Foto Produk / Jasa -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Produk / Jasa <span class="font-normal text-slate-400">(Opsional, otomatis disesuaikan ke rasio kotak)</span></label>
                <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                        <img x-show="itemForm.image_url"
                                :src="itemForm.image_url"
                                alt="Pratinjau foto"
                                class="w-full h-full object-cover">
                        <span x-show="!itemForm.image_url" class="text-2xl" x-text="categoryEmoji(itemForm.category)"></span>
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <label :class="uploadingImage ? 'opacity-60 pointer-events-none' : ''"
                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-bold cursor-pointer transition">
                                <span x-text="uploadingImage ? 'Mengompresi & Mengunggah...' : (itemForm.image_url ? 'Ganti Foto' : 'Pilih Foto')"></span>
                                <input type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        :disabled="uploadingImage"
                                        @change="handleItemImageSelected($event)"
                                        class="hidden">
                            </label>
                            <button type="button"
                                    x-show="itemForm.image_url && !uploadingImage"
                                    @click="itemForm.image_url = ''"
                                    class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Hapus Foto
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-500">JPG, PNG, atau WebP (maks. 5 MB). Otomatis dikompres agar hemat kuota.</p>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Produk atau Jasa *</label>
                <input type="text" x-model="itemForm.name" required maxlength="120"
                        placeholder="Contoh: Pisang Krispi / Nasi Pecel / Jasa Cuci AC"
                        class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select x-model="itemForm.category"
                            @change="onItemCategoryChange()"
                            class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="kuliner">Kuliner &amp; Minuman</option>
                        <option value="sembako">Sembako, Galon &amp; Gas</option>
                        <option value="jasa">Jasa &amp; Pertukangan</option>
                        <option value="pinjam_alat">Pinjam / Sewa Alat</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sifat Penawaran Item *</label>
                    <select x-model="itemForm.badge_type" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="ready">Ready Stock (Siap Hari Ini)</option>
                        <option value="po">Open PO (Pesan Terjadwal)</option>
                        <option value="service">Layanan Jasa</option>
                        <option value="loan">Pinjam / Sewa Alat</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp) * <span class="font-normal text-slate-400">(isi 0 jika gratis / pinjam)</span></label>
                <input type="number" x-model.number="itemForm.price" required min="0" step="500"
                        class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <!-- Pilihan Satuan (Toggle Buttons) -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Satuan / Keterangan Harga</label>
                    <span x-show="itemForm.unit_note"
                            class="text-[11px] font-semibold text-emerald-700"
                            x-text="itemForm.unit_note"></span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="unit in availableUnitOptions" :key="unit">
                        <button type="button"
                                @click="toggleUnitOption(unit)"
                                :aria-pressed="itemForm.unit_note === unit"
                                :class="itemForm.unit_note === unit
                                    ? 'bg-emerald-700 text-white border-emerald-700 shadow-2xs'
                                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition cursor-pointer">
                            <span x-text="unit"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Info Pengantaran / Jadwal PO</label>
                <input type="text" x-model="itemForm.delivery_tag" maxlength="100"
                        placeholder="Contoh: Gratis antar blok PPMT / Ready tiap sore"
                        class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Lengkap</label>
                <textarea x-model="itemForm.description" rows="3" maxlength="500"
                            placeholder="Tuliskan rincian menu, jadwal PO, spesifikasi jasa, atau ketentuan peminjaman..."
                            class="w-full rounded-xl border-slate-300 text-sm"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" @click="if (!uploadingImage) showItemModal = false"
                        :disabled="uploadingImage"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold disabled:opacity-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" :disabled="saving || uploadingImage"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer">
                    <span x-show="!saving">Simpan ke Etalase</span>
                    <span x-show="saving">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL EDIT PROFIL LAPAK                                               -->
<!-- ===================================================================== -->
<div x-show="showEditStoreModal"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/55 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="showEditStoreModal = false"
            class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-slate-900">Edit Profil Lapak</h3>
            <button type="button" @click="showEditStoreModal = false" class="text-slate-400 hover:text-slate-700 text-sm p-1 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="updateStoreProfile()" class="p-5 space-y-3.5 overflow-y-auto">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lapak / Usaha *</label>
                <input type="text" x-model="editStoreForm.store_name" required maxlength="120"
                        class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Utama *</label>
                    <select x-model="editStoreForm.category" class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="kuliner">Kuliner &amp; Minuman</option>
                        <option value="sembako">Sembako, Galon &amp; Gas</option>
                        <option value="jasa">Jasa &amp; Pertukangan</option>
                        <option value="pinjam_alat">Pinjam / Sewa Alat</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp *</label>
                    <input type="text" x-model="editStoreForm.whatsapp_number" required maxlength="20"
                            class="w-full rounded-xl border-slate-300 text-sm font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Operasional <span class="font-normal text-slate-400">(Opsional)</span></label>
                <input type="text" x-model="editStoreForm.operating_hours" maxlength="80"
                        placeholder="Contoh: 06.00 – 21.00 WIB"
                        class="w-full rounded-xl border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Layanan</label>
                <textarea x-model="editStoreForm.description" rows="3" maxlength="500"
                            class="w-full rounded-xl border-slate-300 text-sm"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" @click="showEditStoreModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" :disabled="saving"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>