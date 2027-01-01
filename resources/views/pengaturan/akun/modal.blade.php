<!-- ===================================================================== -->
<!-- POPUP MODAL TERFOKUS AKUN & DOKUMEN                                   -->
<!-- ===================================================================== -->
<div x-show="activeModal !== null"
     x-cloak
     class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/55 dark:bg-black/75 backdrop-blur-[1px] overflow-y-auto">
    <div @click.away="closeModal()"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">

        <div class="px-5 sm:px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28] flex items-center justify-between gap-3 shrink-0">
            <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="modalTitle"></h3>
            <button type="button"
                    @click="closeModal()"
                    class="text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-charcoal dark:hover:text-[#F3EFE6] text-sm p-1 cursor-pointer shrink-0">✕</button>
        </div>

        <form @submit.prevent="submitModal()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <div x-show="modalError"
                 class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/70 text-xs text-rose-800 dark:text-rose-200 font-medium"
                 x-text="modalError"></div>

            <template x-if="activeModal === 'display_name'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Nama Panggilan Lingkungan</label>
                    <input type="text"
                           x-model="modalForm.display_name"
                           placeholder="Contoh: Pak Julian / Mas Budi"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"
                           autofocus>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Nama akrab ini ditampilkan kepada tetangga di Direktori Warga &amp; Pasar Tetangga saat Nama Lengkap Resmi disetel Privat.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'name'">
                <div class="space-y-3">
                    <!-- Kontrol Privasi Nama Lengkap Resmi -->
                    <div @click="modalForm.show_full_name = !modalForm.show_full_name"
                         class="p-3.5 rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/45 dark:bg-[#26231F] flex items-center justify-between gap-3 cursor-pointer select-none">
                        <div class="space-y-0.5">
                            <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6]"
                                 x-text="modalForm.show_full_name ? 'Tampil ke Tetangga' : 'Privat (Disembunyikan)'"></div>
                            <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                                 x-text="modalForm.show_full_name
                                 ? 'Nama lengkap resmi Anda dapat dilihat sesama warga di direktori.'
                                 : 'Tetangga hanya melihat Nama Panggilan Lingkungan Anda.'"></div>
                        </div>
                        <button type="button"
                                role="switch"
                                :aria-checked="modalForm.show_full_name"
                                :class="modalForm.show_full_name ? '!bg-rumah-sage' : '!bg-rumah-pebble/40 dark:!bg-[#433D35]'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-rumah-pebble/40 dark:bg-[#433D35] border border-rumah-pebble/30 dark:border-[#4E473E] transition-colors duration-200 focus:outline-none cursor-pointer">
                            <span :class="modalForm.show_full_name ? 'translate-x-5' : 'translate-x-0.5'"
                                  class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200"></span>
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Nama Lengkap Resmi *</label>
                        <input type="text"
                               x-model="modalForm.name"
                               required
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"
                               autofocus>
                        <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Gunakan nama asli sesuai identitas resmi untuk keperluan administrasi paguyuban.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'birth_date'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Tanggal Lahir</label>
                    <input type="date"
                           x-model="modalForm.birth_date"
                           :max="todayIso()"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm font-mono focus:border-rumah-sage focus:ring-rumah-sage"
                           autofocus>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Digunakan untuk rekap demografi kelompok usia warga (agregat) dan tidak boleh melebihi hari ini. Kosongkan jika ingin menghapus.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'gender'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Jenis Kelamin</label>
                    <select x-model="modalForm.gender"
                            class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"
                            autofocus>
                        <option value="">Belum diatur</option>
                        <option value="male">Laki-laki</option>
                        <option value="female">Perempuan</option>
                    </select>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Digunakan untuk rekap demografi warga (agregat). Pilih "Belum diatur" untuk mengosongkan nilai.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'username'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Username (ID Masuk Alternatif)</label>
                    <input type="text"
                           x-model="modalForm.username"
                           @input="modalForm.username = (modalForm.username || '').toLowerCase().replace(/[^a-z0-9._]/g, '')"
                           placeholder="Contoh: julian.c21"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm font-mono lowercase focus:border-rumah-sage focus:ring-rumah-sage"
                           autofocus>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Minimal 3 karakter, wajib mengandung huruf, dan hanya boleh huruf kecil, angka, titik (.), atau garis bawah (_). Dapat digunakan untuk masuk selain Nomor WhatsApp.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'phone'">
                <div class="space-y-3">
                    <!-- Kontrol Privasi Nomor WhatsApp -->
                    <div @click="modalForm.show_phone = !modalForm.show_phone"
                         class="p-3.5 rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/45 dark:bg-[#26231F] flex items-center justify-between gap-3 cursor-pointer select-none">
                        <div class="space-y-0.5">
                            <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6]"
                                 x-text="modalForm.show_phone ? 'Tampil ke Tetangga' : 'Privat (Disembunyikan)'"></div>
                            <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                                 x-text="modalForm.show_phone
                                 ? 'Sesama warga terverifikasi dapat melihat dan menghubungi nomor WA Anda di direktori.'
                                 : 'Nomor WhatsApp Anda disembunyikan dari direktori warga umum.'"></div>
                        </div>
                        <button type="button"
                                role="switch"
                                :aria-checked="modalForm.show_phone"
                                :class="modalForm.show_phone ? '!bg-rumah-sage' : '!bg-rumah-pebble/40 dark:!bg-[#433D35]'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-rumah-pebble/40 dark:bg-[#433D35] border border-rumah-pebble/30 dark:border-[#4E473E] transition-colors duration-200 focus:outline-none cursor-pointer">
                            <span :class="modalForm.show_phone ? 'translate-x-5' : 'translate-x-0.5'"
                                  class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200"></span>
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Nomor WhatsApp Aktif</label>
                        <input type="tel"
                               x-model="modalForm.phone"
                               placeholder="0812xxxxxxxx"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm font-mono focus:border-rumah-sage focus:ring-rumah-sage"
                               autofocus>
                        <p class="text-[11px] text-amber-800 dark:text-[#F3D28A] bg-amber-50 dark:bg-[#2E2514] p-2.5 rounded-lg border border-amber-200 dark:border-[#E6B85C]/35 leading-relaxed">
                            Perhatian: Nomor ini juga digunakan sebagai identitas masuk (login) akun Anda. Kosongkan hanya jika akun Anda sudah memiliki Username.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'password'">
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6] mb-1">Kata Sandi Saat Ini *</label>
                        <input type="password"
                               x-model="modalForm.current_password"
                               required
                               placeholder="••••••••"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"
                               autofocus>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6] mb-1">Kata Sandi Baru (Min. 8 Karakter) *</label>
                        <input type="password"
                               x-model="modalForm.new_password"
                               required
                               minlength="8"
                               placeholder="••••••••"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6] mb-1">Ulangi Kata Sandi Baru *</label>
                        <input type="password"
                               x-model="modalForm.new_password_confirmation"
                               required
                               minlength="8"
                               placeholder="••••••••"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                    </div>
                </div>
            </template>

            <template x-if="activeModal === 'nik'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">NIK Baru (16 Digit Angka) *</label>
                    <input type="text"
                           x-model="modalForm.nik"
                           required
                           minlength="16"
                           maxlength="16"
                           inputmode="numeric"
                           pattern="[0-9]{16}"
                           placeholder="3507xxxxxxxxxxxx"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm font-mono focus:border-rumah-sage focus:ring-rumah-sage"
                           autofocus>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Demi keamanan privasi, NIK yang sudah tersimpan tidak pernah ditampilkan kembali.
                    </p>
                </div>
            </template>

            <template x-if="activeModal === 'kk'">
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#F3EFE6]">Nomor KK Baru (16 Digit Angka) *</label>
                    <input type="text"
                           x-model="modalForm.kk"
                           required
                           minlength="16"
                           maxlength="16"
                           inputmode="numeric"
                           pattern="[0-9]{16}"
                           placeholder="3507xxxxxxxxxxxx"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] placeholder:text-rumah-pebble/70 dark:placeholder:text-[#8E867A] border-rumah-pebble/35 dark:border-[#433D35] text-sm font-mono focus:border-rumah-sage focus:ring-rumah-sage"
                           autofocus>
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                        Nomor Kartu Keluarga dienkripsi dengan standar AES-256.
                    </p>
                </div>
            </template>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-rumah-pebble/15 dark:border-[#322E28]">
                <button type="button"
                        @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-rumah-pebble/35 dark:border-[#433D35] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/60 dark:hover:bg-[#2F2B26] text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="savingModal"
                        class="px-5 py-2 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <span x-show="!savingModal">Simpan Perubahan</span>
                    <span x-show="savingModal">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</div>