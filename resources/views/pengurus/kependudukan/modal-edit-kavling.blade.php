<div x-show="kavlingModalOpen && kavlingForm"
     x-cloak
     class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4"
     role="dialog"
     aria-modal="true"
     @keydown.escape.window="closeKavlingModal()">

    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-[1px]"
         @click="closeKavlingModal()"></div>

    <!-- Modal Panel -->
    <div class="relative z-10 w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90dvh]">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Buku Induk • Data Unit</div>
                <h3 class="text-base font-extrabold text-slate-900">
                    Edit Kavling <span class="font-mono text-emerald-700" x-text="kavlingForm?.code || ''"></span>
                </h3>
            </div>
            <button type="button"
                    @click="closeKavlingModal()"
                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center cursor-pointer">
                ✕
            </button>
        </div>

        <form @submit.prevent="saveKavlingModal()" class="p-5 overflow-y-auto space-y-4">
            <!-- Error validasi modal -->
            <div x-show="kavlingError"
                 x-cloak
                 class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800"
                 x-text="kavlingError"></div>

            <!-- Tipe Kavling (units.unit_type) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Kavling</label>
                <select x-model="kavlingForm.unit_type"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">-- Pilih Tipe Kavling --</option>
                    <option value="rumah">Rumah</option>
                    <option value="ruko">Ruko</option>
                    <option value="fasum">Fasum</option>
                </select>
            </div>

            <!-- Status Hunian -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Hunian</label>
                <select x-model="kavlingForm.occupancy_status"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="occupied">Terdata</option>
                    <option value="rented">Disewakan</option>
                    <option value="pending">Pending</option>
                    <option value="unclaimed">Belum Terdata</option>
                </select>
            </div>

            <!-- Dropdown Pemilik (unit_memberships.is_owner) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pemilik Kavling</label>
                <select x-model="kavlingForm.owner_membership_id"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">Belum ditentukan</option>
                    <template x-for="cand in kavlingCandidates" :key="'owner-' + cand.membership_id">
                        <option :value="String(cand.membership_id)"
                                x-text="cand.name + (cand.contact ? ' (' + cand.contact + ')' : '')"></option>
                    </template>
                </select>
                <p class="mt-1 text-[11px] text-slate-500">
                    Mengatur penanda <code class="font-mono">is_owner</code> pada <code class="font-mono">unit_memberships</code> untuk kavling ini.
                </p>
            </div>

            <!-- Tags Penghuni (unit_memberships.is_occupant - wajib terdaftar di DB) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">Penghuni Kavling (Tags Terdaftar)</label>
                    <span class="text-[11px] font-semibold text-slate-500"
                          x-text="kavlingForm.occupant_membership_ids.length + ' penghuni'"></span>
                </div>

                <!-- Daftar Tag Aktif -->
                <div class="min-h-[44px] p-2.5 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap gap-1.5">
                    <template x-for="occId in kavlingForm.occupant_membership_ids" :key="'tag-' + occId">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-950 border border-emerald-200 text-xs font-bold">
                            <span x-text="getCandidateName(occId)"></span>
                            <button type="button"
                                    @click="removeOccupantTag(occId)"
                                    class="text-emerald-800 hover:text-rose-700 font-extrabold cursor-pointer"
                                    title="Lepas penghuni">✕</button>
                        </span>
                    </template>
                    <span x-show="kavlingForm.occupant_membership_ids.length === 0"
                          class="text-xs italic text-slate-400 self-center">
                        Belum ada tag penghuni aktif.
                    </span>
                </div>

                <!-- Input Pencarian Tag (Wajib Cocok dengan Database) -->
                <div class="relative">
                    <input type="text"
                           x-model="occupantTagQuery"
                           @keydown.enter.prevent="commitOccupantTagQuery()"
                           @keydown.,\.prevent="commitOccupantTagQuery()"
                           placeholder="Ketik nama warga terdaftar lalu Enter / pilih..."
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">

                    <!-- Saran Kandidat Terdaftar -->
                    <div x-show="occupantTagQuery.trim().length > 0"
                         x-cloak
                         class="mt-1.5 rounded-xl border border-slate-200 bg-white shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100">
                        <template x-for="cand in filteredOccupantCandidates" :key="'sug-' + cand.membership_id">
                            <button type="button"
                                    @click="addOccupantTag(cand.membership_id)"
                                    class="w-full px-3 py-2 text-left text-xs hover:bg-emerald-50 flex items-center justify-between gap-2 cursor-pointer">
                                <span class="font-bold text-slate-900" x-text="cand.name"></span>
                                <span class="font-mono text-slate-500" x-text="cand.contact || 'Terdaftar'"></span>
                            </button>
                        </template>
                        <div x-show="filteredOccupantCandidates.length === 0"
                             class="px-3 py-2 text-xs text-rose-700 font-semibold bg-rose-50/70">
                            Tidak ditemukan di database. Wajib terdaftar dulu.
                        </div>
                    </div>
                </div>

                <p x-show="occupantTagError"
                   x-cloak
                   class="text-xs font-semibold text-rose-700"
                   x-text="occupantTagError"></p>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button"
                        @click="closeKavlingModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingKavling"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-800 disabled:opacity-50 text-white text-xs sm:text-sm font-bold cursor-pointer">
                    <span x-text="savingKavling ? 'Menyimpan...' : 'Simpan Kavling'"></span>
                </button>
            </div>
        </form>
    </div>
</div>