<!-- MODAL RIWAYAT IURAN SAMPAH KAVLING (LIVE API) -->
<div x-show="showDuesModal"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="showDuesModal = false"
         class="bg-white dark:bg-[#26231F] rounded-2xl shadow-xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col overflow-hidden my-auto">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-slate-900">Riwayat Iuran Sampah Kavling</h3>
            <button type="button" @click="showDuesModal = false" class="text-slate-400 hover:text-slate-700 text-sm p-1 cursor-pointer">✕</button>
        </div>
        <div class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <template x-for="uDues in (treasuryReport?.my_units_dues || [])" :key="uDues.unit_id">
                <div class="space-y-2">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-slate-500"
                         x-text="'Kavling ' + uDues.unit_code + ' (' + uDues.zone + ')'"></div>
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                        <template x-for="row in uDues.history" :key="row.period_month">
                            <div class="px-4 py-3 flex items-center justify-between text-xs bg-white dark:bg-[#26231F]">
                                <div>
                                    <div class="font-bold text-slate-900" x-text="row.period_label"></div>
                                    <div class="text-slate-500 mt-0.5"
                                         x-text="row.paid_at ? ('Dibayar ' + row.paid_at + ' (' + (row.payment_method === 'transfer' ? 'Transfer' : 'Tunai') + ')') : ('Jatuh tempo ' + row.due_date)"></div>
                                </div>
                                <div class="text-right">
                                    <div class="font-bold text-slate-800"
                                         x-text="row.status === 'exempt' ? 'Rp 0' : formatRupiah(row.amount)"></div>
                                    <span :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': row.status === 'paid',
                                            'bg-amber-50 text-amber-800 border-amber-200': row.status === 'unpaid',
                                            'bg-slate-100 text-slate-600 border-slate-200': row.status === 'exempt'
                                          }"
                                          class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                          x-text="row.status === 'paid' ? 'Lunas' : (row.status === 'exempt' ? 'Dibebaskan' : 'Belum Bayar')">
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
        <div class="px-5 sm:px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between shrink-0">
            <a href="/komunitas?tab=kas" class="text-xs font-bold text-emerald-700 hover:underline">
                Buka Laporan Kas Lengkap &rarr;
            </a>
            <button type="button" @click="showDuesModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>