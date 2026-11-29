<!-- Panel B: Status Iuran Sampah & Transparansi Vendor (Live API + Mockup Fallback) -->
<section x-data="{
             fallbackVendorInfo: {
                 status: 'paid',
                 vendor_name: 'Vendor Kebersihan & Angkut Sampah Lingkungan',
                 note: 'Sudah dibayarkan ke vendor untuk bulan ini'
             },
             get vendorTransparency() {
                 const apiVendor = this.treasuryReport?.vendor_payment
                     || this.treasuryReport?.waste_vendor
                     || this.treasuryReport?.vendor_settlement
                     || null;
                 if (apiVendor && typeof apiVendor === 'object') {
                     return {
                         isPaid: Boolean(apiVendor.is_paid ?? (apiVendor.status === 'paid') ?? true),
                         vendorName: apiVendor.vendor_name || apiVendor.name || this.fallbackVendorInfo.vendor_name,
                         note: apiVendor.note || apiVendor.status_label || (apiVendor.is_paid === false ? 'Menunggu pembayaran ke vendor bulan ini' : 'Sudah dibayarkan ke vendor untuk bulan ini')
                     };
                 }
                 return {
                     isPaid: true,
                     vendorName: this.fallbackVendorInfo.vendor_name,
                     note: this.fallbackVendorInfo.note
                 };
             }
         }"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-5 flex flex-col justify-between gap-4 h-full">
    <div class="space-y-3">
        <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3 flex items-start justify-between gap-2">
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Iuran Sampah Kavling</h2>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5"
                   x-text="'Periode ' + (treasuryReport?.period_label || 'Bulan Ini') + ' • Jatuh Tempo Tgl 1'"></p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rumah-sand dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/25 dark:border-[#38332C] shrink-0">
                Rp 20.000 / bln
            </span>
        </div>

        <div class="space-y-2.5">
            <template x-for="(uDues, idx) in (treasuryReport?.my_units_dues || [])"
                      :key="uDues?.unit_id ?? idx">
                <div class="p-3 rounded-xl bg-rumah-sand/45 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="'Kavling ' + (uDues?.unit_code || '-')"></div>
                        <div class="text-sm font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-0.5"
                             x-text="(uDues?.current?.status) === 'exempt' ? 'Rp 0' : formatRupiah(uDues?.current?.amount ?? 20000)"></div>
                    </div>
                    <div class="text-right space-y-1">
                        <span :class="{
                                'bg-rumah-sage/20 text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-sage/40': (uDues?.current?.status) === 'paid',
                                'bg-rumah-amber/25 dark:bg-[#E6B85C]/20 text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-amber': (uDues?.current?.status) === 'unpaid',
                                'bg-rumah-pebble/15 text-rumah-pebble dark:text-[#B5ADA0] border-rumah-pebble/30 dark:border-[#433D35]': (uDues?.current?.status) === 'exempt'
                              }"
                              class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                              x-text="(uDues?.current?.status) === 'paid' ? '✓ Lunas' : ((uDues?.current?.status) === 'exempt' ? 'Dibebaskan' : 'Belum Terbayar')">
                        </span>
                    </div>
                </div>
            </template>

            <!-- Transparansi Paguyuban ke Warga: Pembayaran ke Vendor Bulan Ini -->
            <div :class="vendorTransparency.isPaid
                    ? 'bg-rumah-sage/12 dark:bg-[#8FA66A]/15 border-rumah-sage/35 text-rumah-charcoal dark:text-[#F3EFE6]'
                    : 'bg-rumah-amber/20 dark:bg-[#E6B85C]/18 border-rumah-amber/50 text-rumah-charcoal dark:text-[#F3EFE6]'"
                 class="p-3 rounded-xl border space-y-1">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="font-bold" x-text="vendorTransparency.vendorName"></span>
                    <span :class="vendorTransparency.isPaid
                            ? 'bg-rumah-sage/25 text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-sage/40'
                            : 'bg-rumah-amber/30 text-rumah-charcoal dark:text-[#141311] border-rumah-amber'"
                          class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0"
                          x-text="vendorTransparency.isPaid ? '✓ Terbayar ke Vendor' : 'Pending Vendor'"></span>
                </div>
                <p class="text-[11px] leading-snug text-rumah-pebble dark:text-[#B5ADA0]"
                   x-text="vendorTransparency.note"></p>
            </div>

            <div x-show="treasuryReport !== null"
                 class="px-3.5 py-2.5 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] flex items-center justify-between text-xs">
                <span class="text-rumah-pebble dark:text-[#B5ADA0] font-medium">Saldo Kas Paguyuban:</span>
                <strong class="text-rumah-charcoal dark:text-[#F3EFE6] font-extrabold"
                        x-text="formatRupiah(treasuryReport?.summary?.current_balance ?? 0)"></strong>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2 pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28]">
        <button type="button"
                @click="showDuesModal = true"
                class="w-full py-2 px-3 rounded-xl border border-rumah-pebble/35 dark:border-[#433D35] hover:bg-rumah-sand/60 dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] text-xs font-semibold transition cursor-pointer">
            Riwayat 3 Bulan
        </button>
        <a href="/komunitas?tab=kas"
           class="w-full py-2 px-3 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs font-extrabold text-center transition">
            Laporan Kas &rarr;
        </a>
    </div>
</section>

<!-- Panel C: Peta 91 Kavling & Direktori Lingkungan -->
<section class="bg-rumah-charcoal text-rumah-white rounded-2xl p-5 shadow-sm border border-rumah-charcoal flex flex-col justify-between gap-4 h-full">
    <div class="space-y-1.5">
        <span class="inline-block px-2 py-0.5 rounded-md bg-rumah-sage/30 text-rumah-sand text-[10px] font-bold uppercase tracking-wider">
            Pemetaan Internal Warga
        </span>
        <h2 class="text-base font-extrabold leading-snug text-rumah-white">Peta 91 Kavling PPMT</h2>
        <p class="text-xs text-rumah-sand/85 leading-relaxed">
            Cek tata letak blok &amp; zona, status hunian, serta lapak Pasar Tetangga yang sedang buka.
        </p>
    </div>

    <div class="grid grid-cols-2 gap-2 pt-2">
        <a href="/peta-kavling"
           class="py-2 px-3 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal dark:text-[#141311] text-xs font-extrabold text-center transition shadow-xs">
            Buka Peta Kavling
        </a>
        <a x-show="Array.isArray(approvedUnits) && approvedUnits.length > 0"
           :href="'/peta-kavling?unit=' + encodeURIComponent(approvedUnits?.[0]?.unit?.code || '')"
           class="py-2 px-3 rounded-xl bg-rumah-white dark:bg-[#1D1B18]/10 hover:bg-rumah-white dark:bg-[#1D1B18]/20 border border-rumah-white/20 text-rumah-white text-xs font-bold text-center transition">
            Sorot <span x-text="approvedUnits?.[0]?.unit?.code || ''"></span> &rarr;
        </a>
    </div>
</section>

<!-- Panel D: Sorotan Aspirasi & Petisi Kolektif Warga -->
<section x-show="Array.isArray(aspirations) && aspirations.length > 0"
         x-cloak
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-5 flex flex-col justify-between gap-4 h-full">
    <div class="space-y-3">
        <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3 flex items-start justify-between gap-2">
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Aspirasi &amp; Petisi</h2>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Suara kolektif kavling warga.</p>
            </div>
            <span x-show="unsignedOpenAspirations.length > 0"
                  class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-rumah-amber/25 dark:bg-[#E6B85C]/20 text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-amber shrink-0"
                  x-text="unsignedOpenAspirations.length + ' Menunggu'">
            </span>
        </div>

        <div class="space-y-2.5">
            <template x-for="(asp, idx) in unsignedOpenAspirations.slice(0, 2)"
                      :key="asp?.id ?? idx">
                <a href="/komunitas?tab=aspirasi"
                   class="block p-3 rounded-xl bg-rumah-sand/45 dark:bg-[#26231F] hover:bg-rumah-sand/85 dark:hover:bg-[#2F2B26] border border-rumah-pebble/20 dark:border-[#38332C] transition space-y-1.5 group">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576] bg-rumah-sage/15 dark:bg-[#8FA66A]/20 px-2 py-0.5 rounded-lg"
                              x-text="asp?.category || 'Aspirasi'"></span>
                        <span class="text-[11px] font-bold text-rumah-pebble dark:text-[#B5ADA0]"
                              x-text="(asp?.signatures_count ?? 0) + '/' + (asp?.target_signatures ?? 1) + ' kavling'"></span>
                    </div>
                    <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] dark:hover:text-[#B3CA8E] dark:text-[#9CB576] leading-snug line-clamp-2"
                         x-text="asp?.title || ''"></div>
                </a>
            </template>
        </div>
    </div>

    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28]">
        <a href="/komunitas?tab=aspirasi"
           class="w-full py-2 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs font-extrabold flex items-center justify-center gap-1.5 transition">
            <span>Tinjau Aspirasi &rarr;</span>
        </a>
    </div>
</section>
