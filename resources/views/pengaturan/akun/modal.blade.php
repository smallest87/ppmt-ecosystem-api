<!-- ===================================================================== -->
<!-- POPUP MODAL TERFOKUS AKUN & DOKUMEN                                   -->
<!-- ===================================================================== -->
<div x-show="activeModal !== null"
        x-cloak
        class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="closeModal()"
            class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-slate-900 leading-snug" x-text="modalTitle"></h3>
            <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-700 text-sm p-1 cursor-pointer shrink-0">✕</button>
        </div>

        <form @submit.prevent="submitModal()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div x-show="modalError"
                    class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-medium"
                    x-text="modalError"></div>

            <template x-if="activeModal === 'display_name'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Nama Panggilan Lingkungan</label>
                    <input type="text" x-model="modalForm.display_name" placeholder="Contoh: Pak Julian / Mas Budi"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Nama akrab ini ditampilkan kepada tetangga di Direktori Warga &amp; Pasar Tetangga saat Nama Lengkap Resmi disetel Privat.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'name'">
                <div class="space-y-3">
                    <!-- Kontrol Privasi Nama Lengkap Resmi -->
                    <div @click="modalForm.show_full_name = !modalForm.show_full_name"
                            class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/80 flex items-center justify-between gap-3 cursor-pointer select-none">
                        <div class="space-y-0.5">
                            <div class="text-xs font-bold text-slate-800"
                                    x-text="modalForm.show_full_name ? 'Tampil ke Tetangga' : 'Privat (Disembunyikan)'"></div>
                            <div class="text-[11px] text-slate-500 leading-relaxed"
                                    x-text="modalForm.show_full_name
                                    ? 'Nama lengkap resmi Anda dapat dilihat sesama warga di direktori.'
                                    : 'Tetangga hanya melihat Nama Panggilan Lingkungan Anda.'"></div>
                        </div>
                        <button type="button"
                                role="switch"
                                :aria-checked="modalForm.show_full_name"
                                :class="modalForm.show_full_name ? '!bg-emerald-600' : '!bg-slate-300'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-slate-300 border border-slate-300/80 transition-colors duration-200 focus:outline-none cursor-pointer">
                            <span :class="modalForm.show_full_name ? 'translate-x-5' : 'translate-x-0.5'"
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200"></span>
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Nama Lengkap Resmi *</label>
                        <input type="text" x-model="modalForm.name" required
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Gunakan nama asli sesuai identitas resmi untuk keperluan administrasi paguyuban.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'username'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Username (ID Masuk Alternatif)</label>
                    <input type="text"
                            x-model="modalForm.username"
                            @input="modalForm.username = (modalForm.username || '').toLowerCase().replace(/[^a-z0-9._]/g, '')"
                            placeholder="Contoh: julian.c21"
                            class="w-full rounded-xl border-slate-300 text-sm font-mono lowercase focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Minimal 3 karakter, wajib mengandung huruf, dan hanya boleh huruf kecil, angka, titik (.), atau garis bawah (_). Dapat digunakan untuk masuk selain Nomor WhatsApp.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'phone'">
                <div class="space-y-3">
                    <!-- Kontrol Privasi Nomor WhatsApp -->
                    <div @click="modalForm.show_phone = !modalForm.show_phone"
                            class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/80 flex items-center justify-between gap-3 cursor-pointer select-none">
                        <div class="space-y-0.5">
                            <div class="text-xs font-bold text-slate-800"
                                    x-text="modalForm.show_phone ? 'Tampil ke Tetangga' : 'Privat (Disembunyikan)'"></div>
                            <div class="text-[11px] text-slate-500 leading-relaxed"
                                    x-text="modalForm.show_phone
                                    ? 'Sesama warga terverifikasi dapat melihat dan menghubungi nomor WA Anda di direktori.'
                                    : 'Nomor WhatsApp Anda disembunyikan dari direktori warga umum.'"></div>
                        </div>
                        <button type="button"
                                role="switch"
                                :aria-checked="modalForm.show_phone"
                                :class="modalForm.show_phone ? '!bg-emerald-600' : '!bg-slate-300'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-slate-300 border border-slate-300/80 transition-colors duration-200 focus:outline-none cursor-pointer">
                            <span :class="modalForm.show_phone ? 'translate-x-5' : 'translate-x-0.5'"
                                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200"></span>
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Nomor WhatsApp Aktif</label>
                        <input type="tel" x-model="modalForm.phone" placeholder="0812xxxxxxxx"
                                class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                        <p class="text-[11px] text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200 leading-relaxed">
                            Perhatian: Nomor ini juga digunakan sebagai identitas masuk (login) akun Anda. Kosongkan hanya jika akun Anda sudah memiliki Username.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'password'">
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini *</label>
                        <input type="password" x-model="modalForm.current_password" required placeholder="••••••••"
                                class="w-full rounded-xl border-slate-300 text-sm" autofocus>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Min. 8 Karakter) *</label>
                        <input type="password" x-model="modalForm.new_password" required minlength="8" placeholder="••••••••"
                                class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ulangi Kata Sandi Baru *</label>
                        <input type="password" x-model="modalForm.new_password_confirmation" required minlength="8" placeholder="••••••••"
                                class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'nik'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">NIK Baru (16 Digit Angka) *</label>
                    <input type="text" x-model="modalForm.nik" required minlength="16" maxlength="16"
                            inputmode="numeric" pattern="[0-9]{16}" placeholder="3507xxxxxxxxxxxx"
                            class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Demi keamanan privasi, NIK yang sudah tersimpan tidak pernah ditampilkan kembali.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'kk'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Nomor KK Baru (16 Digit Angka) *</label>
                    <input type="text" x-model="modalForm.kk" required minlength="16" maxlength="16"
                            inputmode="numeric" pattern="[0-9]{16}" placeholder="3507xxxxxxxxxxxx"
                            class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-emerald-600 focus:ring-emerald-600" autofocus>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Nomor Kartu Keluarga dienkripsi dengan standar AES-256.
                    </p>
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