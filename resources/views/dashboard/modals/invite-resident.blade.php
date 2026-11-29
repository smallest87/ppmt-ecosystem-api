<!-- Modal: Undang Anggota Keluarga / Penyewa -->
<div x-show="showInviteModal"
     x-cloak
     @click.self="showInviteModal = false"
     class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-[#26231F] rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-900">Undang Keluarga / Penyewa</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Tautan berlaku 48 jam agar penghuni serumah langsung aktif.</p>
            </div>
            <button type="button"
                    @click="showInviteModal = false"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-5 space-y-4">
            <form @submit.prevent="generateInvite()" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Kavling Anda</label>
                    <select x-model="inviteForm.unit_code" required class="w-full rounded-xl border-slate-300 text-xs">
                        <template x-for="(m, idx) in (Array.isArray(manageableUnits) ? manageableUnits : [])" :key="m?.id ?? idx">
                            <option :value="m?.unit?.code || ''" x-text="'Kavling ' + (m?.unit?.code || '-')"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Entitas</label>
                        <select x-model="inviteForm.entity_type" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="resident">Penghuni</option>
                            <option value="owner">Pemilik Bersama</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                        <select x-model="inviteForm.sub_role" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="family_member">Anggota Keluarga</option>
                            <option value="primary_resident">Penghuni Utama</option>
                            <option value="tenant">Penyewa / Kontrak</option>
                            <option value="co_owner">Pemilik Bersama</option>
                            <option value="caretaker">Penjaga Rumah</option>
                        </select>
                    </div>
                </div>

                <div x-show="inviteForm.sub_role === 'tenant'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Masa Sewa *</label>
                    <input type="date"
                           x-model="inviteForm.member_valid_until"
                           :required="inviteForm.sub_role === 'tenant'"
                           class="w-full rounded-xl border-slate-300 text-xs">
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                    Buat Tautan Undangan
                </button>
            </form>

            <div x-show="generatedInviteUrl" x-cloak class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                <div class="text-[11px] font-bold text-emerald-900">Tautan Undangan Siap Dikirim via WhatsApp:</div>
                <input type="text"
                       readonly
                       :value="generatedInviteUrl"
                       class="w-full rounded-lg bg-white dark:bg-[#26231F] border-emerald-300 text-[11px] font-mono text-slate-700">
                <button type="button"
                        @click="copyInviteUrl()"
                        class="w-full py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                    Salin Tautan Undangan
                </button>
            </div>
        </div>
    </div>
</div>
