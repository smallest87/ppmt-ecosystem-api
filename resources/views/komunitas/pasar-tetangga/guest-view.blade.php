<div x-show="!loading && !isVerifiedCitizen" x-cloak class="space-y-5">

    <!-- Kondisi 1: Tamu Membuka Link Item yang Dibagikan -->
    <template x-if="guestSharedItem">
        <div class="max-w-lg mx-auto bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-lg border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="px-4 py-2.5 bg-rumah-charcoal dark:bg-[#1A1815] text-rumah-sand text-[11px] font-semibold flex items-center justify-between gap-2 border-b border-white/10 dark:border-[#38332C]">
                <span>Pasar Tetangga PPMT &bull; Pratinjau Produk Warga</span>
                <span class="px-2 py-0.5 rounded bg-white/10 font-mono text-rumah-amber"
                        x-text="'Kav. ' + guestSharedItem.unitCode"></span>
            </div>

            <div :class="guestSharedItem.coverGradient"
                    class="relative aspect-square max-h-80 w-full flex items-center justify-center overflow-hidden border-b border-rumah-pebble/20 dark:border-[#38332C]">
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
                        'bg-rumah-sage text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'ready',
                        'bg-rumah-amber text-rumah-charcoal': guestSharedItem.isAvailable !== false && guestSharedItem.badgeType === 'po',
                        'bg-indigo-600 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'service',
                        'bg-teal-600 text-white': guestSharedItem.isAvailable !== false && guestSharedItem.storeStatus !== 'closed' && guestSharedItem.badgeType === 'loan'
                        }"
                        class="absolute top-3 left-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold uppercase tracking-wide shadow-sm"
                        x-text="guestSharedItem.isAvailable === false
                            ? 'Stok Habis'
                            : (guestSharedItem.storeStatus === 'closed' && guestSharedItem.badgeType !== 'po' ? 'Sedang Tutup' : guestSharedItem.badgeLabel)"></span>
            </div>

            <div class="p-5 space-y-4">
                <div class="space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]"
                            x-text="guestSharedItem.categoryLabel"></div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug"
                        x-text="guestSharedItem.name"></h2>
                    <div class="flex flex-wrap items-baseline text-rumah-charcoal dark:text-[#E6B85C] pt-0.5">
                        <span class="text-xl font-extrabold"
                                x-text="guestSharedItem.priceLabel"></span>
                        <span x-show="guestSharedItem.numericPrice > 0 && guestSharedItem.unitNote"
                                class="text-xs font-medium text-rumah-pebble dark:text-[#B5ADA0] ml-1.5"
                                x-text="'/ ' + String(guestSharedItem.unitNote || '').replace(/^(\/\s*|per\s+)/i, '')"></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6] truncate" x-text="guestSharedItem.storeName"></div>
                        <div class="text-rumah-pebble dark:text-[#B5ADA0]"
                                x-text="'Kavling ' + guestSharedItem.unitCode + (guestSharedItem.operatingHours ? ' • Jam: ' + guestSharedItem.operatingHours : '')"></div>
                    </div>
                    <span :class="guestSharedItem.storeStatus === 'closed' ? 'bg-rumah-sand text-rumah-charcoal' : 'bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E]'"
                            class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                            x-text="guestSharedItem.storeStatus === 'closed' ? '○ Tutup' : '● Buka'">
                    </span>
                </div>

                <div x-show="guestSharedItem.description" class="space-y-1">
                    <div class="text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7]">Deskripsi &amp; Ketentuan</div>
                    <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed whitespace-pre-line"
                        x-text="guestSharedItem.description"></p>
                </div>

                <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] space-y-2.5">
                    <p class="text-[11px] text-rumah-pebble dark:text-[#9E9587] text-center leading-relaxed">
                        Pemesanan dan kontak WhatsApp pelapak hanya tersedia bagi warga terverifikasi Perumahan Pesona Mandiri Turen.
                    </p>
                    <button type="button"
                            @click="redirectToLoginForOrder()"
                            class="w-full py-3 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                        <span x-text="user && !user.is_verified ? 'Menunggu Verifikasi Akun Warga' : 'Login jika ingin memesan →'"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Kondisi 2: Tamu Membuka Link Item yang Sudah Tidak Tersedia / Dihapus -->
    <template x-if="!guestSharedItem">
        <div class="max-w-md mx-auto bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-8 text-center border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-3">
            <div class="text-3xl">🏪</div>
            <h2 class="text-base font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Produk Tidak Ditemukan atau Etalase Khusus Warga</h2>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                Item yang Anda cari mungkin sudah dihapus oleh pelapak atau tautannya tidak valid. Silakan masuk sebagai warga PPMT untuk melihat seluruh katalog Pasar Tetangga.
            </p>
            <button type="button"
                    @click="redirectToLoginForOrder()"
                    class="w-full py-2.5 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                Login ke Portal Warga &rarr;
            </button>
        </div>
    </template>
</div>