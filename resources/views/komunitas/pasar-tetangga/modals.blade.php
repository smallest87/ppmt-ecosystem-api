<!-- Toast Notifikasi Keranjang -->
<div x-show="cartToastMessage"
        x-cloak
        x-transition.opacity.duration.150ms
        class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-full bg-rumah-charcoal text-white text-xs font-bold shadow-lg flex items-center gap-2 whitespace-nowrap border border-white/15">
    <span class="w-2 h-2 rounded-full bg-rumah-amber"></span>
    <span x-text="cartToastMessage"></span>
</div>

<!-- Floating Bar Keranjang Terkelompok Per Lapak -->
<div x-show="isVerifiedCitizen && cartTotalItems > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="fixed inset-x-0 bottom-4 z-40 px-4 pointer-events-none">
    <div class="max-w-2xl mx-auto pointer-events-auto">
        <button type="button"
                @click="cartModalOpen = true"
                class="w-full px-4 py-3 rounded-2xl bg-rumah-charcoal dark:bg-[#26231F] hover:opacity-95 text-white shadow-xl border border-white/15 dark:border-[#38332C] flex items-center justify-between gap-3 transition cursor-pointer">
            <div class="flex items-center gap-3 min-w-0 text-left">
                <div class="w-9 h-9 rounded-xl bg-rumah-amber text-rumah-charcoal font-extrabold text-sm flex items-center justify-center shrink-0"
                        x-text="cartTotalItems"></div>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold truncate">
                        Keranjang Belanja (<span x-text="cartStoreGroups.length"></span> Lapak)
                    </div>
                    <div class="text-[11px] text-rumah-sand/85 truncate">
                        <span x-text="cartEstimatedTotal > 0 ? 'Estimasi ' + formatRupiah(cartEstimatedTotal) : 'Siap dikirim via WhatsApp'"></span>
                        &bull; Terkelompok otomatis per lapak
                    </div>
                </div>
            </div>
            <span class="px-3 py-1.5 rounded-xl bg-rumah-amber text-rumah-charcoal text-xs font-extrabold shrink-0">
                Lihat &amp; Pesan &rarr;
            </span>
        </button>
    </div>
</div>

<!-- Modal Detail Produk / Jasa & Checkout WhatsApp / Keranjang -->
<div x-show="selectedItem !== null && isVerifiedCitizen"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
    <div @click.away="closeItemDetail()"
            class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-2xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div :class="selectedItem?.coverGradient || 'bg-rumah-sand'"
                class="relative px-5 py-6 flex items-center gap-4 border-b border-rumah-pebble/25 dark:border-[#38332C] shrink-0">
            <div class="absolute top-3 right-3 flex items-center gap-1.5">
                <button x-show="selectedItem && !selectedItem.isMockup"
                        type="button"
                        @click="shareCurrentItem()"
                        title="Bagikan link produk ini"
                        class="h-8 px-2.5 rounded-full bg-rumah-white/95 hover:bg-white text-rumah-charcoal border border-rumah-pebble/30 flex items-center gap-1 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z" />
                    </svg>
                    <span x-text="shareCopied ? 'Link Tersalin!' : 'Bagikan'"></span>
                </button>

                <button type="button"
                        @click="closeItemDetail()"
                        aria-label="Tutup"
                        class="w-8 h-8 rounded-full bg-rumah-white/90 hover:bg-white text-rumah-charcoal flex items-center justify-center text-sm font-bold shadow-2xs cursor-pointer">
                    ✕
                </button>
            </div>

            <div class="w-20 h-20 rounded-2xl bg-white/90 border border-white shadow-xs flex items-center justify-center text-4xl shrink-0 overflow-hidden">
                <img x-show="selectedItem?.imageUrl"
                        :src="selectedItem?.imageUrl"
                        :alt="selectedItem?.name"
                        x-on:error="if (selectedItem) selectedItem.imageUrl = ''"
                        class="w-full h-full object-cover">
                <span x-show="!selectedItem?.imageUrl" x-text="selectedItem?.emoji"></span>
            </div>

            <div class="min-w-0 flex-1 pr-20 space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-white/95 text-rumah-charcoal"
                            x-text="selectedItem?.badgeLabel"></span>
                    <span x-show="selectedItem?.isFeatured"
                            class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rumah-amber text-rumah-charcoal">
                        &#9733; Sorotan Seksi Ekonomi
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-rumah-charcoal text-white"
                            x-text="'Kav. ' + selectedItem?.unitCode"></span>
                </div>
                <h3 class="text-base sm:text-lg font-extrabold text-rumah-charcoal leading-snug"
                    x-text="selectedItem?.name"></h3>
                <div class="flex flex-wrap items-baseline text-rumah-charcoal leading-tight">
                    <span class="text-base font-extrabold"
                            x-text="selectedItem?.priceLabel"></span>
                    <span x-show="selectedItem?.numericPrice > 0 && selectedItem?.unitNote && !String(selectedItem?.priceLabel || '').includes('–')"
                            class="text-xs font-medium text-rumah-pebble ml-1"
                            x-text="'/ ' + String(selectedItem?.unitNote || '').replace(/^(\/\s*|per\s+)/i, '')"></span>
                </div>
            </div>
        </div>

        <div class="p-5 space-y-4 overflow-y-auto">
            <div x-show="selectedItem?.isMockup"
                    class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-950 dark:text-amber-200">
                Ini adalah contoh katalog etalase. Anda dapat mendaftarkan produk atau jasa asli Anda melalui menu <a href="/pengaturan/lapak" class="font-bold underline">Pengaturan &rarr; Lapak Usaha</a>.
            </div>

            <div x-show="selectedItem?.storeStatus === 'closed'"
                    class="p-3 rounded-xl bg-rumah-sand/60 dark:bg-[#26231F] border border-rumah-pebble/30 dark:border-[#38332C] text-xs text-rumah-charcoal dark:text-[#EAE4D7] space-y-1">
                <div class="font-bold">
                    &#128337; Lapak Sedang Tutup / Di Luar Jam Operasional
                </div>
                <p class="leading-relaxed text-rumah-pebble dark:text-[#B5ADA0]"
                    x-text="(selectedItem?.operatingHours ? 'Jam layanan lapak: ' + selectedItem.operatingHours + '. ' : '') + 'Anda tetap dapat menitipkan pesan WhatsApp sekarang; pelapak akan memprosesnya saat lapak buka kembali.'"></p>
            </div>

            <div class="p-3 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] flex items-center justify-between gap-2 text-xs">
                <div class="min-w-0">
                    <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6] truncate" x-text="selectedItem?.storeName"></div>
                    <div class="text-rumah-pebble dark:text-[#B5ADA0]"
                            x-text="'Dikelola oleh ' + selectedItem?.ownerName + (selectedItem?.operatingHours ? ' • Jam: ' + selectedItem.operatingHours : '')"></div>
                </div>
                <span :class="selectedItem?.storeStatus === 'closed' ? 'bg-rumah-sand text-rumah-charcoal' : 'bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E]'"
                        class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                        x-text="selectedItem?.storeStatus === 'closed' ? '○ Tutup' : '● Buka'">
                </span>
            </div>

            <div class="space-y-1">
                <div class="text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7]">Deskripsi &amp; Ketentuan</div>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed whitespace-pre-line"
                    x-text="selectedItem?.description || 'Layanan usaha internal warga Perumahan Pesona Mandiri Turen.'"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28]">
                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Jumlah / Kuantitas</label>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="orderQty = Math.max(1, orderQty - 1)"
                                class="w-9 h-9 rounded-xl border border-rumah-pebble/35 dark:border-[#38332C] bg-rumah-sand/55 dark:bg-[#26231F] font-bold text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">
                            -
                        </button>
                        <input type="number"
                                x-model.number="orderQty"
                                min="1"
                                max="50"
                                class="w-16 text-center rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-sm font-bold">
                        <button type="button"
                                @click="orderQty = Math.min(50, orderQty + 1)"
                                class="w-9 h-9 rounded-xl border border-rumah-pebble/35 dark:border-[#38332C] bg-rumah-sand/55 dark:bg-[#26231F] font-bold text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">
                            +
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Metode Pengambilan</label>
                    <select x-model="orderDelivery"
                            class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm">
                        <option value="Antar ke Kavling Saya">Antar ke Kavling Saya</option>
                        <option value="Ambil Sendiri di Lapak">Ambil Sendiri di Lapak</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Catatan Tambahan (Opsional)</label>
                <input type="text"
                        x-model="orderNote"
                        :placeholder="selectedItem?.storeStatus === 'closed' ? 'Contoh: Untuk besok pagi jam 07.00 ya...' : 'Contoh: Sambal dipisah, atau antar jam 4 sore...'"
                        class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm">
            </div>

            <div x-show="sameStoreOtherItems.length > 0"
                    class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7]"
                            x-text="'Sekalian pesan dari ' + selectedItem?.storeName + '?'"></span>
                    <span class="text-[11px] text-rumah-pebble dark:text-[#9E9587]">Tambah ke keranjang</span>
                </div>

                <div class="space-y-1.5">
                    <template x-for="other in sameStoreOtherItems" :key="other.id">
                        <div class="p-2.5 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] flex items-center justify-center text-base shrink-0 overflow-hidden">
                                    <img x-show="other.imageUrl" :src="other.imageUrl" :alt="other.name" class="w-full h-full object-cover">
                                    <span x-show="!other.imageUrl" x-text="other.emoji"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] truncate" x-text="other.name"></div>
                                    <div class="text-[11px] font-semibold text-rumah-sage dark:text-[#9CB576]" x-text="other.priceLabel"></div>
                                </div>
                            </div>

                            <button type="button"
                                    @click="quickAddSiblingToCart(other)"
                                    class="px-2.5 py-1.5 rounded-lg bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#38332C] text-[11px] font-extrabold shrink-0 cursor-pointer transition">
                                <span x-text="getCartItemQty(other.id) > 0 ? '+ Tambah (' + getCartItemQty(other.id) + ')' : '+ Keranjang'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="px-4 sm:px-5 py-3.5 bg-rumah-sand/50 dark:bg-[#26231F] border-t border-rumah-pebble/20 dark:border-[#38332C] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shrink-0">
            <div class="text-xs flex items-center justify-between sm:block">
                <span class="text-rumah-pebble dark:text-[#B5ADA0] sm:block">Estimasi Total:</span>
                <span class="text-sm sm:text-base font-extrabold text-rumah-charcoal dark:text-[#E6B85C]"
                        x-text="selectedItem?.numericPrice > 0 ? formatRupiah(selectedItem.numericPrice * orderQty) : selectedItem?.priceLabel"></span>
            </div>

            <div class="flex items-center gap-2">
                <button x-show="selectedItem && !selectedItem.isMockup"
                        type="button"
                        @click="addCurrentModalItemToCart()"
                        class="flex-1 sm:flex-none px-3.5 py-2.5 rounded-xl bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm font-extrabold transition cursor-pointer">
                    + Keranjang
                </button>

                <a :href="buildOrderWhatsappUrl()"
                    target="_blank"
                    class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs sm:text-sm font-extrabold shadow-sm transition inline-flex items-center justify-center gap-1.5 shrink-0">
                    <span x-text="selectedItem?.storeStatus === 'closed' ? 'Titip Besok (WA)' : (selectedItem?.badgeType === 'po' ? 'Ikut PO (WA)' : 'Pesan via WA')"></span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Keranjang Belanja (Terkelompok Per Lapak) -->
<div x-show="cartModalOpen && isVerifiedCitizen"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
    <div @click.away="cartModalOpen = false"
            class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-2xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-xl max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0 border-b border-white/10 dark:border-[#38332C]">
            <div>
                <h3 class="text-base font-extrabold">Keranjang Pasar Tetangga</h3>
                <p class="text-[11px] text-rumah-amber">
                    Pesanan otomatis dikelompokkan per lapak agar mudah dikirim lewat WhatsApp
                </p>
            </div>
            <button type="button"
                    @click="cartModalOpen = false"
                    aria-label="Tutup Keranjang"
                    class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-4 sm:p-5 space-y-4 overflow-y-auto">
            <template x-if="cartStoreGroups.length === 0">
                <div class="py-10 text-center space-y-2">
                    <div class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Keranjang belanja masih kosong</div>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Pilih produk atau jasa dari katalog lalu tekan tombol "+ Keranjang".</p>
                </div>
            </template>

            <template x-for="group in cartStoreGroups" :key="group.storeKey">
                <div class="rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/50 dark:bg-[#26231F] overflow-hidden">
                    <div class="px-4 py-3 bg-rumah-white dark:bg-[#1D1B18] border-b border-rumah-pebble/20 dark:border-[#38332C] flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-extrabold text-sm text-rumah-charcoal dark:text-[#F3EFE6] truncate" x-text="group.storeName"></span>
                                <span class="px-1.5 py-0.5 rounded bg-rumah-charcoal text-white font-mono text-[10px] font-bold shrink-0"
                                        x-text="'Kav. ' + group.unitCode"></span>
                            </div>
                            <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]"
                                    x-text="group.items.length + ' jenis item' + (group.operatingHours ? ' • Jam: ' + group.operatingHours : '')"></div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span :class="group.storeStatus === 'closed' ? 'bg-rumah-sand text-rumah-charcoal' : 'bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E]'"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    x-text="group.storeStatus === 'closed' ? '○ Tutup' : '● Buka'"></span>
                            <button type="button"
                                    @click="clearStoreFromCart(group.storeKey)"
                                    title="Hapus semua pesanan di lapak ini"
                                    class="text-[11px] font-semibold text-rose-600 dark:text-rose-300 hover:underline cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </div>

                    <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] bg-rumah-white dark:bg-[#1D1B18]">
                        <template x-for="entry in group.items" :key="entry.itemId">
                            <div class="px-4 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <div class="text-xs sm:text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="entry.name"></div>
                                    <div class="text-xs font-semibold text-rumah-sage dark:text-[#9CB576]"
                                            x-text="entry.numericPrice > 0 ? formatRupiah(entry.numericPrice) + ' × ' + entry.qty + ' = ' + formatRupiah(entry.numericPrice * entry.qty) : entry.priceLabel"></div>
                                    <div x-show="entry.note"
                                            class="text-[11px] text-rumah-pebble dark:text-[#9E9587] italic"
                                            x-text="'Catatan: ' + entry.note"></div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button"
                                            @click="updateCartItemQty(entry.itemId, entry.qty - 1)"
                                            class="w-7 h-7 rounded-lg border border-rumah-pebble/35 dark:border-[#38332C] bg-rumah-sand/55 dark:bg-[#26231F] font-bold text-xs text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">
                                        -
                                    </button>
                                    <span class="w-6 text-center text-xs font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="entry.qty"></span>
                                    <button type="button"
                                            @click="updateCartItemQty(entry.itemId, entry.qty + 1)"
                                            class="w-7 h-7 rounded-lg border border-rumah-pebble/35 dark:border-[#38332C] bg-rumah-sand/55 dark:bg-[#26231F] font-bold text-xs text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">
                                        +
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="p-3.5 bg-rumah-sand/50 dark:bg-[#26231F] border-t border-rumah-pebble/20 dark:border-[#38332C] space-y-2.5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <select x-model="storeDeliveryPrefs[group.storeKey]"
                                    @change="persistCart()"
                                    aria-label="Metode Pengambilan Lapak"
                                    class="rounded-xl bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                                <option value="Antar ke Kavling Saya">Antar ke Kavling Saya</option>
                                <option value="Ambil Sendiri di Lapak">Ambil Sendiri di Lapak</option>
                            </select>

                            <input type="text"
                                    x-model="storeNotes[group.storeKey]"
                                    @input="persistCart()"
                                    placeholder="Catatan tambahan untuk lapak..."
                                    class="rounded-xl bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <div class="text-xs">
                                <span class="text-rumah-pebble dark:text-[#B5ADA0] block">Subtotal Lapak:</span>
                                <span class="text-sm font-extrabold text-rumah-charcoal dark:text-[#E6B85C]"
                                        x-text="group.subtotal > 0 ? formatRupiah(group.subtotal) : 'Tanya / Pinjam'"></span>
                            </div>

                            <a :href="buildStoreCartWhatsappUrl(group)"
                                @click="markStoreCartSent(group.storeKey)"
                                target="_blank"
                                class="px-4 py-2.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
                                <span x-text="group.storeStatus === 'closed' ? 'Titip ' + group.totalQty + ' Item (WA)' : 'Pesan ' + group.totalQty + ' Item via WA'"></span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>