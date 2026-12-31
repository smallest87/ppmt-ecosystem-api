<div x-show="residentModalOpen && residentForm"
     x-cloak
     class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4"
     role="dialog"
     aria-modal="true"
     @keydown.escape.window="closeResidentModal()">

    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-[1px]"
         @click="closeResidentModal()"></div>

    <!-- Modal Panel -->
    <div class="relative z-10 w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90dvh]">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Buku Induk • Data Warga</div>
                <h3 class="text-base font-extrabold text-slate-900">
                    Edit Resident — <span class="text-emerald-700" x-text="residentForm?.name || ''"></span>
                </h3>
            </div>
            <button type="button"
                    @click="closeResidentModal()"
                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center cursor-pointer">
                ✕
            </button>
        </div>

        <form @submit.prevent="saveResidentModal()" class="p-5 overflow-y-auto space-y-4">
            <div x-show="residentError"
                 x-cloak
                 class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800"
                 x-text="residentError"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text"
                           x-model="residentForm.name"
                           required
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / Kontak</label>
                    <input type="tel"
                           x-model="residentForm.phone"
                           placeholder="0812xxxxxxxx"
                           class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-emerald-600 focus:ring-emerald-600">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-800 cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50">
                            <input type="radio"
                                   name="resident_gender"
                                   value="male"
                                   x-model="residentForm.gender"
                                   class="text-emerald-700 focus:ring-emerald-600">
                            <span>Laki-laki</span>
                        </label>

                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-800 cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50">
                            <input type="radio"
                                   name="resident_gender"
                                   value="female"
                                   x-model="residentForm.gender"
                                   class="text-emerald-700 focus:ring-emerald-600">
                            <span>Perempuan</span>
                        </label>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="resident-birth-date" class="block text-xs font-bold text-slate-700">Tanggal Lahir</label>
                        <button x-show="residentForm.birth_date"
                                type="button"
                                @click="residentForm.birth_date = null"
                                class="text-[11px] font-semibold text-slate-500 hover:text-rose-700 cursor-pointer">
                            Kosongkan
                        </button>
                    </div>
                    <input id="resident-birth-date"
                           type="date"
                           x-model="residentForm.birth_date"
                           :max="new Date().toISOString().slice(0, 10)"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <p class="mt-1 text-[11px] text-slate-500">Digunakan untuk agregasi kelompok usia demografi.</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Menghuni Kavling</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-800 cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50">
                        <input type="radio"
                               name="resident_is_occupant"
                               value="1"
                               :checked="residentForm.is_occupant === 1 || residentForm.is_occupant === '1'"
                               @change="residentForm.is_occupant = 1"
                               class="text-emerald-700 focus:ring-emerald-600">
                        <span>Menghuni</span>
                    </label>

                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-800 cursor-pointer has-[:checked]:border-amber-600 has-[:checked]:bg-amber-50">
                        <input type="radio"
                               name="resident_is_occupant"
                               value="0"
                               :checked="residentForm.is_occupant === 0 || residentForm.is_occupant === '0'"
                               @change="residentForm.is_occupant = 0; residentForm.resident_role = null"
                               class="text-amber-700 focus:ring-amber-600">
                        <span>Tidak Menghuni</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" x-model="residentForm.is_owner" class="rounded text-amber-600">
                        <span>Pemilik Kavling</span>
                    </label>
                    <select x-show="residentForm.is_owner"
                            x-model="residentForm.owner_role"
                            class="w-full rounded-lg border-slate-300 text-xs">
                        <option value="primary_owner">Pemilik Utama</option>
                        <option value="co_owner">Pemilik Bersama</option>
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="text-xs font-bold text-slate-800">Peran Penghuni</div>
                    <select x-show="residentForm.is_occupant === 1 || residentForm.is_occupant === '1'"
                            x-model="residentForm.resident_role"
                            class="w-full rounded-lg border-slate-300 text-xs">
                        <option value="primary_resident">Penghuni Utama</option>
                        <option value="family_member">Anggota Keluarga</option>
                        <option value="co_resident">Penghuni Bersama</option>
                        <option value="tenant" x-show="!residentForm.is_owner">Penyewa / Kontrak</option>
                        <option value="caretaker" x-show="!residentForm.is_owner">Penjaga Rumah</option>
                    </select>
                    <div x-show="residentForm.is_occupant !== 1 && residentForm.is_occupant !== '1'"
                         class="text-[11px] text-slate-500 italic">
                        <span x-show="residentForm.is_occupant === 0 || residentForm.is_occupant === '0'">
                            Tidak menghuni kavling (peran penghuni dinonaktifkan).
                        </span>
                        <span x-show="residentForm.is_occupant === null || residentForm.is_occupant === undefined">
                            Status menghuni belum ditentukan.
                        </span>
                    </div>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button"
                        @click="closeResidentModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingResident"
                        class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-xs sm:text-sm font-bold cursor-pointer">
                    <span x-text="savingResident ? 'Menyimpan...' : 'Simpan Resident'"></span>
                </button>
            </div>
        </form>
    </div>
</div>