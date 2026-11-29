<!-- ===================================================================== -->
<!-- TAMPILAN TAMU (BELUM LOGIN / BELUM TERVERIFIKASI)                     -->
<!-- ===================================================================== -->
<div x-show="!loading && !isVerifiedCitizen" x-cloak class="space-y-5">

    <!-- Kondisi 1: Tamu Membuka Link Item yang Dibagikan -->
    <template x-if="guestSharedItem">
        <div class="max-w-lg mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <!-- Banner Info Pratinjau -->
            <div class="px-4 py-2.5 bg-emerald-950 text-emerald-100 text-[11px] font-semibold flex items-center justify-between gap-2">
                <span>Pasar Tetangga PPMT &bull; Pratinjau Produk Warga</span>
                <span class="px-2 py-0.5 rounded bg-white/10 font-mono text-amber-300"
                        x-text="'Kav. ' + guestSharedItem.unitCode"></span>
            </div>

            <!-- Foto / Ilustrasi Produk -->
            <div :class="guestSharedItem.coverGradient"
                    class="relative aspect-square max-h-80 w-full flex items-center justify-center overflow-hidden border-b border-slate-200/80">
                <img x-show="guestSharedItem.imageUrl"
                        :src="guestSharedItem.imageUrl"
                        :alt="guestSharedItem.name"
                        x-on:error="guestSharedItem.imageUrl = ''"
                        class="w-full h-full object-cover">
                <div x-show="!guestSharedItem.imageUrl"
                        class="text-7xl select-none"
                        x-text="guestSharedItem.emoji"></div>

                <span :class="{
                        'bg-rose-600 text-white': guestSharedItem.isAvailable === false,
                        'bg-slate-700/95 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus === 'closed' && guestSharedItem.badgeType !== 'po',
                        'bg-emerald-600 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'ready',
                        'bg-amber-500 text-slate-950': guestSharedItem.isAvailable !== false && guestSharedItem.badgeType === 'po',
                        'bg-indigo-600 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'service',
                        'bg-teal-600 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'loan'
                        }"
                        class="absolute top-3 left-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold uppercase tracking-wide shadow-sm"
                        x-text="guestSharedItem.isAvailable === false
                            ? 'Stok Habis'
                            : (guestSharedItem.storeStatus === 'closed' && guestSharedItem.badgeType !== 'po' ? 'Sedang Tutup' : guestSharedItem.badgeLabel)"></span>
            </div>

            <!-- Detail Harga, Lapak & Deskripsi -->
            <div class="p-5 space-y-4">
                <div class="space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700"
                            x-text="guestSharedItem.categoryLabel"></div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug"
                        x-text="guestSharedItem.name"></h2>
                    <div class="flex flex-wrap items-baseline text-emerald-800 pt-0.5">
                        <span class="text-xl font-extrabold"
                                x-text="guestSharedItem.priceLabel"></span>
                        <span x-show="guestSharedItem.numericPrice > 0 && guestSharedItem.unitNote"
                                class="text-xs font-medium text-slate-500 ml-1.5"
                                x-text="'/ ' + String(guestSharedItem.unitNote || '').replace(/^(\/\s*|per\s+)/i, '')"></span>
                    </div>
                </div>

                <!-- Info Lapak -->
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate" x-text="guestSharedItem.storeName"></div>
                        <div class="text-slate-500"
                                x-text="'Kavling ' + guestSharedItem.unitCode + (guestSharedItem.operatingHours ? ' • Jam: ' + guestSharedItem.operatingHours : '')"></div>
                    </div>
                    <span :class="guestSharedItem.storeStatus === 'closed' ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800'"
                            class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                            x-text="guestSharedItem.storeStatus === 'closed' ? '○ Tutup' : '● Buka'">
                    </span>
                </div>

                <!-- Deskripsi -->
                <div x-show="guestSharedItem.description" class="space-y-1">
                    <div class="text-xs font-bold text-slate-700">Deskripsi &amp; Ketentuan</div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line"
                        x-text="guestSharedItem.description"></p>
                </div>

                <!-- Pengganti Form & Tombol Pesan: Login jika ingin memesan -->
                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    <p class="text-[11px] text-slate-500 text-center leading-relaxed">
                        Pemesanan dan kontak WhatsApp pelapak hanya tersedia bagi warga terverifikasi Perumahan Pesona Mandiri Turen.
                    </p>
                    <button type="button"
                            @click="redirectToLoginForOrder()"
                            class="w-full py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                        <span x-text="user && !user.is_verified ? 'Menunggu Verifikasi Akun Warga' : 'Login jika ingin memesan →'"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Kondisi 2: Tamu Membuka Link Item yang Sudah Tidak Tersedia / Dihapus -->
    <template x-if="!guestSharedItem">
        <div class="max-w-md mx-auto bg-white rounded-2xl p-8 text-center border border-slate-200 shadow-sm space-y-3">
            <div class="text-3xl">🏪</div>
            <h2 class="text-base font-extrabold text-slate-900">Produk Tidak Ditemukan atau Etalase Khusus Warga</h2>
            <p class="text-xs text-slate-600 leading-relaxed">
                Item yang Anda cari mungkin sudah dihapus oleh pelapak atau tautannya tidak valid. Silakan masuk sebagai warga PPMT untuk melihat seluruh katalog Pasar Tetangga.
            </p>
            <button type="button"
                    @click="redirectToLoginForOrder()"
                    class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                Login ke Portal Warga &rarr;
            </button>
        </div>
    </template>
</div>