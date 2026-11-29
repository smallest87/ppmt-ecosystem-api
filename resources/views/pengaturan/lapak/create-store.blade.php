<!-- ================================================================= -->
<!-- KONDISI A: BELUM MEMILIKI LAPAK (FORM BUKA LAPAK BARU)            -->
<!-- ================================================================= -->
<template x-if="!store">
    <div class="space-y-5">
        <section class="bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 text-white rounded-2xl p-5 sm:p-6 shadow-sm space-y-2">
            <div class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-200 text-[11px] font-bold">
                Etalase Ekonomi Warga PPMT
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold">Buka Lapak Usaha di Pasar Tetangga</h2>
            <p class="text-xs sm:text-sm text-emerald-100/90 leading-relaxed">
                Anda belum memiliki lapak terdaftar. Daftarkan usaha rumahan, kuliner, stok galon/gas, jasa keahlian, maupun peminjaman alat agar mudah ditemukan oleh tetangga satu perumahan.
            </p>
        </section>

        <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm">
            <form @submit.prevent="createStore()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kavling Lokasi Usaha *</label>
                        <select x-model="createForm.unit_code" required class="w-full rounded-xl border-slate-300 text-sm">
                            <template x-for="m in approvedMemberships" :key="m.id">
                                <option :value="m.unit.code" x-text="'Kavling ' + m.unit.code + ' (' + m.unit.zone + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kategori Utama Lapak *</label>
                        <select x-model="createForm.category" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="kuliner">Kuliner &amp; Minuman</option>
                            <option value="sembako">Sembako, Galon &amp; Gas</option>
                            <option value="jasa">Jasa &amp; Pertukangan</option>
                            <option value="pinjam_alat">Pinjam / Sewa Alat</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Nama Lapak / Usaha *</label>
                        <input type="text"
                                x-model="createForm.store_name"
                                required
                                maxlength="120"
                                placeholder="Contoh: Dapur Sarapan Bu Siti"
                                class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Nomor WhatsApp Pemesanan *</label>
                        <input type="text"
                                x-model="createForm.whatsapp_number"
                                required
                                maxlength="20"
                                placeholder="Contoh: 081234567890"
                                class="w-full rounded-xl border-slate-300 text-sm font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Jam Operasional <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text"
                            x-model="createForm.operating_hours"
                            maxlength="80"
                            placeholder="Contoh: 06.00 – 21.00 WIB (Minggu Libur)"
                            class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Deskripsi Singkat Layanan</label>
                    <textarea x-model="createForm.description"
                                rows="3"
                                maxlength="500"
                                placeholder="Contoh: Melayani pesanan sarapan pagi & camilan rumahan, siap antar ke seluruh blok PPMT."
                                class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end">
                    <button type="submit"
                            :disabled="saving || approvedMemberships.length === 0"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!saving">Buka Lapak Sekarang</span>
                        <span x-show="saving">Mendaftarkan Lapak...</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
</template>