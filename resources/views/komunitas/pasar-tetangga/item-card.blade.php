<article @click="openItemDetail(item)"
         :class="item.isAvailable === false ? 'opacity-70' : ''"
         class="group bg-rumah-white dark:bg-[#1D1B18] rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] hover:border-rumah-amber shadow-2xs hover:shadow-md overflow-hidden flex flex-col justify-between transition cursor-pointer">

    <div>
        <!-- Area Visual Produk (Aspect Square) -->
        <div :class="item.coverGradient"
             class="relative aspect-square w-full flex flex-col items-center justify-center p-4 overflow-hidden select-none">

            <img x-show="item.imageUrl"
                 :src="item.imageUrl"
                 :alt="item.name"
                 loading="lazy"
                 x-on:error="item.imageUrl = ''"
                 class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">

            <div x-show="item.imageUrl"
                 class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-black/25 pointer-events-none"></div>

            <span :class="{
                    'bg-rose-600 text-white': item.isAvailable === false,
                    'bg-slate-700/95 text-white': item.isAvailable !== false && item.storeStatus === 'closed' && item.badgeType !== 'po',
                    'bg-rumah-sage text-white': item.isAvailable !== false && item.storeStatus !== 'closed' && item.badgeType === 'ready',
                    'bg-rumah-amber text-rumah-charcoal': item.isAvailable !== false && item.badgeType === 'po',
                    'bg-indigo-600 text-white': item.isAvailable !== false && item.storeStatus !== 'closed' && item.badgeType === 'service',
                    'bg-teal-600 text-white': item.isAvailable !== false && item.storeStatus !== 'closed' && item.badgeType === 'loan'
                  }"
                  class="z-10 absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide shadow-sm"
                  x-text="item.isAvailable === false
                      ? 'Stok Habis'
                      : (item.storeStatus === 'closed' && item.badgeType !== 'po' ? 'Sedang Tutup' : item.badgeLabel)"></span>

            <span x-show="item.isFeatured"
                  class="z-10 absolute top-9 left-2.5 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rumah-amber text-rumah-charcoal shadow-sm">
                &#9733; Sorotan
            </span>

            <span class="z-10 absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-rumah-white/95 text-rumah-charcoal border border-rumah-pebble/25 shadow-sm"
                  x-text="item.unitCode"></span>

            <div x-show="!item.imageUrl"
                 class="text-5xl sm:text-6xl group-hover:scale-110 transition-transform duration-200 drop-shadow-xs"
                 x-text="item.emoji"></div>

            <div x-show="item.deliveryTag || item.isMockup"
                 class="z-10 absolute bottom-2 inset-x-2.5 flex justify-center">
                <span :class="item.isMockup ? 'bg-slate-900/85 text-rumah-amber' : 'bg-slate-900/80 text-white'"
                      class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold backdrop-blur-[1px] truncate max-w-full shadow-2xs"
                      x-text="item.isMockup ? 'Contoh Etalase' : item.deliveryTag"></span>
            </div>
        </div>

        <!-- Info Produk -->
        <div class="p-2.5">
            <h2 class="text-xs sm:text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#9CB576] leading-snug line-clamp-2"
                x-text="item.name"></h2>

            <div class="mt-1">
                <template x-if="item.numericPrice > 0 && !String(item.priceLabel || '').includes('–')">
                    <div class="flex flex-wrap items-baseline leading-tight">
                        <span class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] mr-0.5">Rp</span>
                        <span class="text-lg font-extrabold tracking-tight text-rumah-charcoal dark:text-[#E6B85C]"
                              x-text="Number(item.numericPrice).toLocaleString('id-ID')"></span>
                        <span x-show="item.unitNote"
                              class="text-xs font-medium text-rumah-pebble dark:text-[#B5ADA0] ml-1"
                              x-text="'/ ' + String(item.unitNote || '').replace(/^(\/\s*|per\s+)/i, '')"></span>
                    </div>
                </template>

                <template x-if="!(item.numericPrice > 0 && !String(item.priceLabel || '').includes('–'))">
                    <div class="space-y-0.5">
                        <div class="text-sm sm:text-base font-extrabold text-rumah-charcoal dark:text-[#E6B85C] leading-tight"
                             x-text="item.priceLabel"></div>
                        <div x-show="item.unitNote"
                             class="text-xs font-medium text-rumah-pebble dark:text-[#B5ADA0] truncate"
                             x-text="item.unitNote"></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Footer Kartu: Nama Lapak & Status Buka/Tutup -->
    <div class="px-2.5 pb-2.5 pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28]">
        <div class="flex items-center justify-between gap-1.5 text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">
            <span class="truncate font-medium text-rumah-charcoal dark:text-[#EAE4D7]" x-text="item.storeName"></span>
            <span :class="item.storeStatus === 'closed' ? 'text-rumah-pebble dark:text-[#9E9587]' : 'text-rumah-sage dark:text-[#9CB576]'"
                  class="inline-flex items-center gap-1 shrink-0 text-[10px] font-bold">
                <span :class="item.storeStatus === 'closed' ? 'bg-slate-400' : 'bg-rumah-sage'"
                      class="w-1.5 h-1.5 rounded-full"></span>
                <span x-text="item.storeStatus === 'closed' ? 'Tutup' : 'Buka'"></span>
            </span>
        </div>
    </div>
</article>