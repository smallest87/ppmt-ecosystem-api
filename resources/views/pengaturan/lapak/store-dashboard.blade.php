<!-- ================================================================= -->
<!-- KONDISI B: SUDAH MEMILIKI LAPAK (KELOLA LAPAK + PRODUK & JASA)    -->
<!-- ================================================================= -->
<template x-if="store">
    <div class="space-y-6">

        <!-- Banner Status Kurasi Seksi Ekonomi (Jika Ditangguhkan / Sorotan / Ada Catatan) -->
        <div x-show="store.is_suspended"
                class="p-4 sm:p-5 rounded-2xl bg-rose-50 border-2 border-rose-300 text-rose-950 space-y-1.5 shadow-2xs">
            <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-rose-700">
                <span>&#9888; Lapak Ditangguhkan Sementara oleh Seksi Ekonomi</span>
            </div>
            <p class="text-xs sm:text-sm leading-relaxed">
                Untuk sementara waktu, produk dan profil lapak Anda disembunyikan dari etalase publik Pasar Tetangga. Silakan lakukan penyesuaian data lapak lalu hubungi Seksi Ekonomi atau Ketua Paguyuban untuk pengaktifan kembali.
            </p>
            <div x-show="store.moderation_note"
                    class="p-3 rounded-xl bg-white border border-rose-200 text-xs text-rose-900">
                <strong>Catatan Seksi Ekonomi:</strong> <span x-text="store.moderation_note"></span>
            </div>
        </div>

        <div x-show="!store.is_suspended && store.is_currently_featured"
                class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-2xs">
            <div class="space-y-0.5">
                <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">
                    &#9733; Lapak Anda Terpilih sebagai Sorotan Pekan Ini
                </div>
                <p class="text-xs text-amber-900/90">
                    Produk Anda ditampilkan di barisan teratas Pasar Tetangga dengan pita emas <strong>Sorotan</strong>. Pastikan status buka dan stok selalu diperbarui!
                </p>
            </div>
            <span x-show="store.featured_until"
                    class="px-2.5 py-1 rounded-lg bg-amber-200/80 text-amber-950 text-[11px] font-bold shrink-0"
                    x-text="'Hingga ' + formatDateId(store.featured_until)"></span>
        </div>

        <div x-show="!store.is_suspended && store.moderation_note"
                class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-950 text-xs space-y-1">
            <div class="font-extrabold text-sky-900">Catatan Pembinaan dari Seksi Ekonomi:</div>
            <p class="leading-relaxed" x-text="store.moderation_note"></p>
        </div>

        <!-- Kartu Header & Kontrol Status Lapak -->
        <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-extrabold text-slate-900" x-text="store.store_name"></h2>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-slate-100 text-slate-800 border border-slate-200"
                                x-text="'Kav. ' + (store.unit?.code || '')"></span>
                        <span x-show="!store.is_suspended && store.is_currently_featured"
                                class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-400 text-slate-950">
                            &#9733; Sorotan
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed"
                        x-text="store.description || 'Lapak usaha warga internal PPMT.'"></p>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-500 pt-0.5">
                        <span>WA Pesanan: <span class="font-mono font-semibold text-slate-700" x-text="store.whatsapp_number"></span></span>
                        <span x-show="store.operating_hours">&bull; Jam Layanan: <strong class="text-slate-700" x-text="store.operating_hours"></strong></span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a x-show="!store.is_suspended"
                        href="/komunitas/pasar-tetangga"
                        class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition">
                        Lihat Etalase &nearr;
                    </a>
                    <button type="button"
                            @click="openEditStoreModal()"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                        Edit Lapak
                    </button>
                </div>
            </div>

            <!-- Pemilih Status Operasional Lapak (Buka vs Tutup / Istirahat) -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-slate-700">Status Operasional Saat Ini:</span>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                        <button type="button"
                                @click="changeStatus('open')"
                                :class="store.status !== 'closed' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            ● Buka (Aktif Melayani)
                        </button>
                        <button type="button"
                                @click="changeStatus('closed')"
                                :class="store.status === 'closed' ? 'bg-slate-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            ○ Tutup / Istirahat
                        </button>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 leading-relaxed"
                    x-text="store.status === 'closed'
                        ? 'Lapak ditandai sedang tutup/istirahat. Tetangga tetap dapat melihat katalog Anda dan menitipkan pesan WhatsApp untuk diproses besok saat lapak buka kembali.'
                        : 'Lapak sedang aktif melayani pesanan. Jika ada menu khusus yang perlu dipesan sebelumnya, atur pada pilihan Open PO di masing-masing item katalog.'"></p>
            </div>
        </section>

        <!-- Daftar Katalog Produk & Jasa Lapak -->
        <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Katalog Produk &amp; Jasa (<span x-text="catalogItems.length"></span>)
                    </h3>
                    <p class="text-xs text-slate-500">Item yang ditambahkan akan tampil di etalase Pasar Tetangga PPMT.</p>
                </div>
                <button type="button"
                        @click="openNewItemModal()"
                        class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition cursor-pointer shrink-0">
                    + Tambah Produk / Jasa
                </button>
            </div>

            <!-- Empty State Katalog -->
            <div x-show="catalogItems.length === 0"
                    class="p-8 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center space-y-2">
                <div class="text-sm font-bold text-slate-700">Etalase lapak Anda masih kosong</div>
                <p class="text-xs text-slate-500">Tambahkan menu makanan, stok galon/gas, layanan jasa, atau alat yang bisa dipinjam tetangga.</p>
                <button type="button"
                        @click="openNewItemModal()"
                        class="mt-1 px-4 py-2 rounded-xl bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                    + Tambah Item Pertama
                </button>
            </div>

            <!-- List Produk / Jasa -->
            <div x-show="catalogItems.length > 0" class="divide-y divide-slate-100">
                <template x-for="(item, idx) in catalogItems" :key="item.id || idx">
                    <div class="py-4 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-xl shrink-0 overflow-hidden">
                                <img x-show="item.image_url"
                                        :src="item.image_url"
                                        :alt="item.name"
                                        x-on:error="item.image_url = ''"
                                        class="w-full h-full object-cover">
                                <span x-show="!item.image_url" x-text="categoryEmoji(item.category)"></span>
                            </div>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-sm text-slate-900" x-text="item.name"></span>
                                    <span :class="{
                                            'bg-emerald-50 text-emerald-800 border-emerald-200': item.badge_type === 'ready',
                                            'bg-amber-50 text-amber-800 border-amber-200': item.badge_type === 'po',
                                            'bg-indigo-50 text-indigo-800 border-indigo-200': item.badge_type === 'service',
                                            'bg-teal-50 text-teal-800 border-teal-200': item.badge_type === 'loan'
                                            }"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold border"
                                            x-text="badgeLabel(item.badge_type)"></span>
                                    <span x-show="item.is_available === false"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Stok Habis
                                    </span>
                                </div>
                                <div class="text-xs font-extrabold text-emerald-800"
                                        x-text="Number(item.price || 0) > 0 ? formatRupiah(item.price) + (item.unit_note ? ' / ' + String(item.unit_note).replace(/^(\/\s*|per\s+)/i, '') : '') : ('Gratis / Pinjam' + (item.unit_note ? ' • ' + item.unit_note : ''))"></div>
                                <p x-show="item.description"
                                    class="text-xs text-slate-500 line-clamp-2"
                                    x-text="item.description"></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                            <button type="button"
                                    @click="toggleItemAvailability(idx)"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-[11px] font-semibold text-slate-700 cursor-pointer"
                                    x-text="item.is_available === false ? 'Aktifkan' : 'Tandai Habis'">
                            </button>
                            <button type="button"
                                    @click="openEditItemModal(idx)"
                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-[11px] font-bold cursor-pointer">
                                Edit
                            </button>
                            <button type="button"
                                    @click="removeCatalogItem(idx)"
                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

    </div>
</template>