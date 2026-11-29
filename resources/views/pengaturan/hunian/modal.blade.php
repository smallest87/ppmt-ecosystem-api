<!-- ===================================================================== -->
<!-- POPUP MODAL HUNIAN & KENDARAAN                                        -->
<!-- ===================================================================== -->
<div x-show="activeModal !== null"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="closeModal()"
            class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-slate-900 leading-snug"
                x-text="activeModal === 'vehicles' ? 'Kelola Kendaraan Terdaftar' : 'Atur Status Kepemilikan & Hunian Kavling'"></h3>
            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-700 text-sm p-1 cursor-pointer shrink-0">✕</button>
        </div>

        <form @submit.prevent="submitModal()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div x-show="modalError"
                    class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-medium"
                    x-text="modalError"></div>

            <!-- MODAL KENDARAAN -->
            <template x-if="activeModal === 'vehicles'">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-700">Daftar Kendaraan Kavling</span>
                        <button type="button" @click="vehiclesForm.push({ type: 'motor', plate: '' })"
                                class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">
                            + Tambah Baris
                        </button>
                    </div>

                    <div x-show="vehiclesForm.length === 0"
                            class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs text-slate-500">
                        Belum ada kendaraan. Klik <strong>+ Tambah Baris</strong> untuk mendaftarkan plat nomor.
                    </div>

                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        <template x-for="(v, idx) in vehiclesForm" :key="idx">
                            <div class="flex items-center gap-2">
                                <select x-model="v.type" class="rounded-xl border-slate-300 text-xs">
                                    <option value="mobil">Mobil</option>
                                    <option value="motor">Motor</option>
                                    <option value="sepeda">Sepeda</option>
                                </select>
                                <input type="text" x-model="v.plate" required placeholder="N 1234 AB"
                                        class="flex-1 rounded-xl border-slate-300 text-xs font-mono uppercase">
                                <button type="button" @click="vehiclesForm.splice(idx, 1)"
                                        class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- MODAL KEANGGOTAAN 2 DIMENSI: KEPEMILIKAN (NIB SHM) & HUNIAN -->
            <template x-if="activeModal === 'membership'">
                <div class="space-y-4">
                    <div class="p-3 rounded-xl bg-slate-900 text-white flex items-center justify-between text-xs">
                        <span class="font-extrabold"
                                x-text="'Kavling ' + membershipForm.unit_code + ' (' + membershipForm.zone + ')'"></span>
                        <span class="text-slate-300 text-[11px]">Dapat dicentang salah satu atau keduanya</span>
                    </div>

                    <!-- DIMENSI A: STATUS KEPEMILIKAN + PRIVASI + NIB SHM -->
                    <div :class="membershipForm.is_owner ? 'border-amber-400 bg-amber-50/40' : 'border-slate-200 bg-white'"
                            class="rounded-2xl border-2 p-4 space-y-3 transition">
                        <label class="flex items-start gap-3 cursor-pointer select-none">
                            <input type="checkbox"
                                    x-model="membershipForm.is_owner"
                                    class="mt-0.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-slate-900">Saya adalah Pemilik Kavling ini</div>
                                <div class="text-[11px] text-slate-600 leading-relaxed">
                                    Centang jika nama Anda (atau pasangan dalam satu keluarga inti) tercantum pada hak milik kavling ini.
                                </div>
                            </div>
                        </label>

                        <div x-show="membershipForm.is_owner" x-transition class="space-y-3 pt-2 border-t border-amber-200/80">
                            <!-- Kontrol Privasi Status Kepemilikan -->
                            <div @click="membershipForm.show_ownership = !membershipForm.show_ownership"
                                    class="p-3 rounded-xl border border-amber-200/90 bg-white flex items-center justify-between gap-3 cursor-pointer select-none">
                                <div class="space-y-0.5">
                                    <div class="text-xs font-bold text-slate-800"
                                            x-text="membershipForm.show_ownership ? 'Tampil ke Tetangga' : 'Privat (Disembunyikan)'"></div>
                                    <div class="text-[11px] text-slate-500 leading-relaxed"
                                            x-text="membershipForm.show_ownership
                                            ? 'Status pemilik kavling & tanda verifikasi SHM tampil di direktori warga.'
                                            : 'Status pemilik & SHM disembunyikan dari warga umum (status penghuni tetap tampil).'"></div>
                                </div>
                                <button type="button"
                                        role="switch"
                                        :aria-checked="membershipForm.show_ownership"
                                        :class="membershipForm.show_ownership ? '!bg-emerald-600' : '!bg-slate-300'"
                                        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-slate-300 border border-slate-300/80 transition-colors duration-200 focus:outline-none cursor-pointer">
                                    <span :class="membershipForm.show_ownership ? 'translate-x-5' : 'translate-x-0.5'"
                                            class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200"></span>
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Peran Kepemilikan</label>
                                <select x-model="membershipForm.owner_role" class="w-full rounded-xl border-slate-300 text-xs">
                                    <option value="primary_owner">Pemilik Utama</option>
                                    <option value="co_owner">Pemilik Bersama (Pasangan / Keluarga)</option>
                                </select>
                            </div>

                            <div class="p-3 rounded-xl border text-xs space-y-1.5"
                                    :class="membershipForm.ownership_verification_status === 'verified_shm'
                                    ? 'bg-emerald-50 border-emerald-300 text-emerald-950'
                                    : 'bg-amber-100/80 border-amber-300 text-amber-950'">
                                <div class="font-extrabold flex items-center gap-1.5">
                                    <span x-show="membershipForm.ownership_verification_status === 'verified_shm'">&#10003; Status: Klaim Terverifikasi dengan Bukti NIB SHM</span>
                                    <span x-show="membershipForm.ownership_verification_status !== 'verified_shm'">&#9888; Status: Klaim Sepihak Tanpa Bukti NIB SHM (Belum Terverifikasi)</span>
                                </div>
                                <p class="text-[11px] leading-relaxed opacity-90">
                                    Untuk mencegah klaim kepemilikan sepihak, status <strong>Pemilik Terverifikasi</strong> hanya aktif setelah Nomor NIB SHM dicocokkan dan disahkan oleh Pengurus / Koordinator Wilayah.
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Nomor Identifikasi Bidang (NIB) / Nomor SHM
                                    </label>
                                    <span x-show="membershipForm.has_nib_shm"
                                            class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                        &#128274; Tersimpan Terenkripsi
                                    </span>
                                </div>
                                <input type="text"
                                        x-model="membershipForm.nib_shm"
                                        :placeholder="membershipForm.has_nib_shm ? 'Isi hanya jika ingin memperbarui Nomor NIB SHM' : 'Contoh: 12.16.08.04.01234 / SHM No. 567'"
                                        class="w-full rounded-xl border-slate-300 text-xs font-mono uppercase focus:border-amber-600 focus:ring-amber-600">
                                <p class="text-[10px] text-slate-500 leading-relaxed">
                                    Nomor NIB SHM dienkripsi (AES-256) di server dan hanya dapat diperiksa oleh Pengurus Berwenang untuk pengesahan kepemilikan.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- DIMENSI B: STATUS MENGHUNI FISIK -->
                    <div :class="membershipForm.is_occupant ? 'border-emerald-500 bg-emerald-50/35' : 'border-slate-200 bg-white'"
                            class="rounded-2xl border-2 p-4 space-y-3 transition">
                        <label class="flex items-start gap-3 cursor-pointer select-none">
                            <input type="checkbox"
                                    x-model="membershipForm.is_occupant"
                                    class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-slate-900">Saya tinggal / menghuni di Kavling ini</div>
                                <div class="text-[11px] text-slate-600 leading-relaxed">
                                    Centang jika Anda berdomisili fisik di kavling ini. Kosongkan jika kavling masih kosong atau disewakan ke pihak lain.
                                </div>
                            </div>
                        </label>

                        <div x-show="membershipForm.is_occupant" x-transition class="space-y-3 pt-2 border-t border-emerald-200/80">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Peran Hunian di Kavling</label>
                                <select x-model="membershipForm.resident_role" class="w-full rounded-xl border-slate-300 text-xs">
                                    <option value="primary_resident">Penghuni Utama / Kepala Keluarga</option>
                                    <option value="family_member">Anggota Keluarga (Pasangan / Anak / Orang Tua)</option>
                                    <option value="co_resident">Penghuni Bersama</option>
                                    <option value="tenant" x-show="!membershipForm.is_owner">Penyewa / Kontrak</option>
                                    <option value="caretaker" x-show="!membershipForm.is_owner">Penjaga Rumah</option>
                                </select>
                            </div>

                            <div x-show="membershipForm.resident_role === 'tenant' && !membershipForm.is_owner">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Akhir Masa Sewa (Opsional)</label>
                                <input type="date" x-model="membershipForm.valid_until"
                                        class="w-full rounded-xl border-slate-300 text-xs">
                            </div>
                        </div>
                    </div>

                </div>
            </template>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" :disabled="savingModal"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <span x-show="!savingModal">Simpan Perubahan</span>
                    <span x-show="savingModal">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</div>