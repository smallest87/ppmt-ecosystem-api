<div x-show="!loading && isVerifiedCitizen"
        x-cloak
        :class="cartTotalItems > 0 ? 'pb-24' : ''"
        class="space-y-5">

    <!-- Banner Storefront -->
    <section class="bg-rumah-charcoal dark:bg-[#26231F] text-white rounded-2xl p-5 sm:p-6 shadow-sm border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1.5 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-rumah-amber/20 border border-rumah-amber/35 text-rumah-amber text-[11px] font-bold">
                <span>Ekonomi Internal Warga &bull; Dari Tetangga untuk Tetangga</span>
            </div>
            <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight">Belanja, Pesan Jasa &amp; Pinjam Alat dari Tetangga Sendiri</h1>
            <p class="text-xs sm:text-sm text-rumah-sand/85 leading-relaxed">
                Dari sarapan pagi, isi ulang galon &amp; gas antar depan pintu, jasa tukang/servis AC, hingga pinjam tangga lipat antarblok di Perumahan Pesona Mandiri Turen.
            </p>
        </div>
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 shrink-0">
            <a href="/pengaturan/lapak"
                class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs sm:text-sm font-extrabold shadow-sm transition text-center">
                Kelola Lapak Saya &rarr;
            </a>
        </div>
    </section>

    <!-- Search Bar, Filter Status & Chip Kategori -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-rumah-pebble/25 dark:border-[#38332C] shadow-2xs space-y-3.5 sticky top-14 z-30">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-rumah-pebble dark:text-[#9E9587] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input type="text"
                        x-model="searchQuery"
                        placeholder="Cari nasi pecel, galon, gas 3kg, servis AC, bor, atau nama lapak..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm focus:border-rumah-sage focus:ring-rumah-sage">
            </div>

            <div class="flex items-center gap-2">
                <select x-model="selectedAvailability"
                        aria-label="Filter Ketersediaan"
                        class="flex-1 sm:flex-none rounded-xl bg-rumah-white dark:bg-[#26231F] border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#EAE4D7] focus:border-rumah-sage focus:ring-rumah-sage">
                    <option value="all">Semua Penawaran</option>
                    <option value="ready">Ready Stock (Buka)</option>
                    <option value="po">Open PO (Pre-Order)</option>
                    <option value="service">Jasa &amp; Pinjam Alat</option>
                </select>

                <select x-model="sortBy"
                        aria-label="Urutkan"
                        class="flex-1 sm:flex-none rounded-xl bg-rumah-white dark:bg-[#26231F] border-rumah-pebble/35 dark:border-[#38332C] text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#EAE4D7] focus:border-rumah-sage focus:ring-rumah-sage">
                    <option value="featured">Etalase Merata (Adil)</option>
                    <option value="price_asc">Harga Terendah</option>
                    <option value="price_desc">Harga Tertinggi</option>
                </select>
            </div>
        </div>

        <!-- Chip Kategori -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
            <template x-for="cat in categories" :key="cat.code">
                <button type="button"
                        @click="selectedCategory = cat.code"
                        :class="selectedCategory === cat.code
                            ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal border-rumah-charcoal dark:border-rumah-amber shadow-2xs'
                            : 'bg-rumah-sand/50 dark:bg-[#26231F] text-rumah-pebble dark:text-[#B5ADA0] border-rumah-pebble/25 dark:border-[#38332C] hover:bg-rumah-sand dark:hover:bg-[#2F2B26]'"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition whitespace-nowrap cursor-pointer inline-flex items-center gap-1.5">
                    <span x-text="cat.icon"></span>
                    <span x-text="cat.label"></span>
                </button>
            </template>
        </div>
    </section>

    <!-- Info Jumlah Hasil -->
    <div class="flex items-center justify-between text-xs text-rumah-pebble dark:text-[#B5ADA0] px-0.5">
        <span>
            Menampilkan <strong class="text-rumah-charcoal dark:text-[#F3EFE6]" x-text="visibleItems.length"></strong>
            <span x-show="filteredItems.length > visibleItems.length"
                    x-text="' dari ' + filteredItems.length"></span>
            produk &amp; jasa
            <span x-show="liveItemsCount > 0"
                    class="text-rumah-sage dark:text-[#9CB576] font-semibold"
                    x-text="'(' + liveItemsCount + ' item dari ' + activeStoresCount + ' lapak warga)'"></span>
        </span>
        <span class="hidden sm:inline text-rumah-pebble dark:text-[#9E9587]">Urutan dirotasi bergantian antar-lapak setiap jam</span>
    </div>

    <!-- Empty State -->
    <div x-show="filteredItems.length === 0"
            class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center border border-rumah-pebble/25 dark:border-[#38332C] space-y-2">
        <div class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Produk atau jasa tidak ditemukan</div>
        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Coba ubah kata kunci pencarian atau pilih kategori lainnya.</p>
        <button type="button"
                @click="searchQuery = ''; selectedCategory = 'all'; selectedAvailability = 'all'"
                class="mt-2 px-3.5 py-1.5 rounded-xl bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border border-rumah-sage/40 text-xs font-bold cursor-pointer">
            Reset Filter
        </button>
    </div>

    <!-- Grid Etalase Online Shop (2 Kolom HP, 3 Kolom Tablet, 4 Kolom Desktop) -->
    <section x-show="filteredItems.length > 0"
                class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        <template x-for="item in visibleItems" :key="item.id">
            @include('komunitas.pasar-tetangga.item-card')
        </template>
    </section>

    <!-- Sentinel & Indikator Ekspansi Vertikal Bertahap -->
    <div x-show="filteredItems.length > 0" class="pt-1 pb-4">
        <div x-ref="scrollSentinel" class="h-1 w-full" aria-hidden="true"></div>

        <div x-show="loadingMore"
                x-cloak
                class="flex items-center justify-center gap-2 py-4 text-xs font-semibold text-rumah-sage dark:text-[#9CB576]">
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>Memuat produk &amp; jasa berikutnya...</span>
        </div>

        <div x-show="hasMoreItems && !loadingMore"
                class="flex justify-center pt-2">
            <button type="button"
                    @click="loadNextPage()"
                    class="px-4 py-2 rounded-xl bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border border-rumah-pebble/30 dark:border-[#38332C] text-xs font-bold shadow-2xs transition cursor-pointer">
                Tampilkan Lebih Banyak (<span x-text="remainingItemsCount"></span> tersisa)
            </button>
        </div>

        <div x-show="!hasMoreItems && filteredItems.length > pageSize"
                class="text-center text-[11px] text-rumah-pebble dark:text-[#9E9587] pt-2">
            Semua <span x-text="filteredItems.length"></span> produk &amp; jasa telah ditampilkan
        </div>
    </div>

</div>