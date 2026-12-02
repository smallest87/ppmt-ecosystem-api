<div x-data="ppmtSharedLoginModal()"
     x-init="init()"
     @open-warga-modal.window="handleOpenEvent($event.detail)"
     @keydown.escape.window="modalOpen = false">

    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">

        <div @click.away="modalOpen = false"
             class="bg-rumah-white dark:bg-[#1D1B18] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col rounded-2xl shadow-2xl border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden my-auto">

            <!-- Header Modal -->
            <div class="bg-rumah-charcoal dark:bg-[#1A1815] text-white px-5 sm:px-6 py-4 flex items-center justify-between shrink-0 border-b border-white/10 dark:border-[#38332C]">
                <div>
                    <h3 class="font-bold text-base" x-text="modalMode === 'login' ? 'Masuk ke Portal Warga' : 'Pemulihan Kata Sandi'"></h3>
                    <p class="text-[11px] text-rumah-amber">Perumahan Pesona Mandiri Turen</p>
                </div>
                <button type="button" @click="modalOpen = false"
                        class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-sm cursor-pointer">
                    ✕
                </button>
            </div>

            <div class="p-5 sm:p-6 space-y-5 overflow-y-auto">

                <!-- Notifikasi Error / Sukses -->
                <div x-show="alertMessage"
                     :class="alertType === 'error' ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 border-rose-200 dark:border-rose-800/60' : 'bg-rumah-sage/15 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border-rumah-sage/40 dark:border-[#8FA66A]/35'"
                     class="p-3.5 rounded-xl border text-xs leading-relaxed"
                     x-text="alertMessage">
                </div>

                <!-- MODE 1: FORM MASUK -->
                <div x-show="modalMode === 'login'" class="space-y-4">
                    <form @submit.prevent="submitLogin()" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nomor WhatsApp atau Username</label>
                            <input type="text"
                                   x-model="loginForm.login_id"
                                   @input="loginForm.login_id = (loginForm.login_id || '').toLowerCase().replace(/[^a-z0-9._+]/g, '')"
                                   autocapitalize="none"
                                   autocorrect="off"
                                   spellcheck="false"
                                   required
                                   placeholder="0812xxxxxxxx atau username"
                                   class="w-full rounded-xl text-sm lowercase">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7]">Kata Sandi</label>
                                <button type="button"
                                        @click="switchToForgot()"
                                        class="text-xs font-semibold text-rumah-sage dark:text-[#9CB576] hover:underline cursor-pointer">
                                    Lupa kata sandi?
                                </button>
                            </div>
                            <input type="password" x-model="loginForm.password" required placeholder="••••••••"
                                   class="w-full rounded-xl text-sm">
                        </div>

                        <button type="submit" :disabled="submitting"
                                class="w-full py-2.5 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow transition disabled:opacity-50 cursor-pointer">
                            <span x-show="!submitting">Masuk</span>
                            <span x-show="submitting">Memverifikasi...</span>
                        </button>
                    </form>

                    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] text-center text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                        Belum punya akun warga?
                        <a href="/register"
                           class="font-bold text-rumah-sage dark:text-[#9CB576] hover:underline ml-0.5">
                            Ajukan pendaftaran di sini
                        </a>
                    </div>
                </div>

                <!-- MODE 2: LUPA KATA SANDI (2 TAHAP OTP PENGURUS / PEMILIK UTAMA) -->
                <div x-show="modalMode === 'forgot'" class="space-y-4">
                    <div class="flex rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] p-1 text-xs font-bold border border-rumah-pebble/20 dark:border-[#38332C]">
                        <button type="button"
                                @click="recoveryStep = 1; alertMessage = ''"
                                :class="recoveryStep === 1 ? 'bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0]'"
                                class="flex-1 py-1.5 rounded-lg transition cursor-pointer">
                            1. Minta Kode OTP
                        </button>
                        <button type="button"
                                @click="recoveryStep = 2; alertMessage = ''"
                                :class="recoveryStep === 2 ? 'bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0]'"
                                class="flex-1 py-1.5 rounded-lg transition cursor-pointer">
                            2. Sudah Punya Kode
                        </button>
                    </div>

                    <form x-show="recoveryStep === 1" @submit.prevent="submitForgotPassword()" class="space-y-3.5">
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Masukkan Nomor WhatsApp/Username dan Kode Kavling Anda. Sistem akan menerbitkan <strong>6-digit Kode Pemulihan</strong> (berlaku 15 menit) yang dapat Anda minta kepada <strong>Koordinator Blok/Zona</strong>, <strong>Admin Sistem</strong>, atau <strong>Pemilik Utama Kavling</strong> Anda.
                        </p>

                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nomor WhatsApp atau Username *</label>
                            <input type="text"
                                   x-model="recoveryForm.login_id"
                                   @input="recoveryForm.login_id = (recoveryForm.login_id || '').toLowerCase().replace(/[^a-z0-9._+]/g, '')"
                                   required
                                   placeholder="0812xxxxxxxx atau username"
                                   class="w-full rounded-xl text-sm lowercase">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kode Kavling *</label>
                            <input type="text"
                                   x-model="recoveryForm.unit_code"
                                   @input="recoveryForm.unit_code = (recoveryForm.unit_code || '').toUpperCase().replace(/[^A-Z0-9-]/g, '')"
                                   required
                                   placeholder="Contoh: C-21"
                                   class="w-full rounded-xl text-sm font-mono uppercase">
                        </div>

                        <button type="submit" :disabled="submitting"
                                class="w-full py-2.5 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow transition disabled:opacity-50 cursor-pointer">
                            <span x-show="!submitting">Kirim Permintaan Pemulihan</span>
                            <span x-show="submitting">Memproses...</span>
                        </button>
                    </form>

                    <form x-show="recoveryStep === 2" @submit.prevent="submitResetPassword()" class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nomor WhatsApp atau Username *</label>
                            <input type="text"
                                   x-model="recoveryForm.login_id"
                                   @input="recoveryForm.login_id = (recoveryForm.login_id || '').toLowerCase().replace(/[^a-z0-9._+]/g, '')"
                                   required
                                   placeholder="0812xxxxxxxx atau username"
                                   class="w-full rounded-xl text-sm lowercase">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kode Pemulihan 6-Digit dari Pengurus *</label>
                            <input type="text"
                                   x-model="recoveryForm.recovery_code"
                                   @input="recoveryForm.recovery_code = (recoveryForm.recovery_code || '').replace(/[^0-9]/g, '').slice(0, 6)"
                                   required
                                   maxlength="6"
                                   inputmode="numeric"
                                   placeholder="000000"
                                   class="w-full rounded-xl text-center text-lg font-mono font-extrabold tracking-[0.35em]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kata Sandi Baru (Min. 8 Karakter) *</label>
                            <input type="password" x-model="recoveryForm.password" required minlength="8" placeholder="••••••••"
                                   class="w-full rounded-xl text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Ulangi Kata Sandi Baru *</label>
                            <input type="password" x-model="recoveryForm.password_confirmation" required minlength="8" placeholder="••••••••"
                                   class="w-full rounded-xl text-sm">
                        </div>

                        <button type="submit" :disabled="submitting"
                                class="w-full py-2.5 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow transition disabled:opacity-50 cursor-pointer">
                            <span x-show="!submitting">Simpan Sandi Baru &amp; Masuk</span>
                            <span x-show="submitting">Menyimpan...</span>
                        </button>
                    </form>

                    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] text-center">
                        <button type="button"
                                @click="modalMode = 'login'; alertMessage = ''"
                                class="text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-charcoal dark:hover:text-white cursor-pointer">
                            &larr; Kembali ke form Masuk
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function ppmtSharedLoginModal() {
    return {
        modalOpen: false,
        modalMode: 'login',
        recoveryStep: 1,
        submitting: false,
        alertMessage: '',
        alertType: 'success',
        loginForm: {
            login_id: '',
            password: ''
        },
        recoveryForm: {
            login_id: '',
            unit_code: '',
            recovery_code: '',
            password: '',
            password_confirmation: ''
        },

        init() {
            const params = new URLSearchParams(window.location.search);
            if (params.get('login') === '1' && !localStorage.getItem('ppmt_token')) {
                this.openModal('login');
            }
        },

        handleOpenEvent(detail) {
            if (detail === 'register') {
                window.location.href = '/register';
                return;
            }
            this.openModal('login');
        },

        openModal(mode = 'login') {
            this.modalMode = mode;
            this.recoveryStep = 1;
            this.alertMessage = '';
            this.modalOpen = true;
        },

        switchToForgot() {
            this.modalMode = 'forgot';
            this.recoveryStep = 1;
            this.recoveryForm.login_id = this.loginForm.login_id || '';
            this.alertMessage = '';
        },

        completeAuth(token) {
            sessionStorage.removeItem('ppmt_is_impersonated');
            sessionStorage.removeItem('ppmt_impersonated_name');
            sessionStorage.removeItem('ppmt_admin_restore_token');
            sessionStorage.removeItem('ppmt_nav_profile');
            localStorage.setItem('ppmt_token', token);

            const intended = localStorage.getItem('ppmt_intended_url');
            localStorage.removeItem('ppmt_intended_url');

            if (intended && intended.startsWith('/') && !intended.startsWith('//')) {
                try {
                    const url = new URL(intended, window.location.origin);
                    url.searchParams.delete('login');
                    const cleanSearch = url.searchParams.toString();
                    const target = url.pathname + (cleanSearch ? '?' + cleanSearch : '');
                    const current = window.location.pathname + window.location.search;
                    if (target !== current) {
                        window.location.href = target;
                        return;
                    }
                } catch (e) {}
            }

            window.location.reload();
        },

        async submitLogin() {
            this.submitting = true;
            this.alertMessage = '';
            try {
                const res = await fetch('/api/v1/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(this.loginForm)
                });
                const json = await res.json();

                if (!res.ok) {
                    this.alertType = 'error';
                    this.alertMessage = json.message || 'Gagal masuk ke akun.';
                    return;
                }

                this.completeAuth(json.token);
            } catch (e) {
                this.alertType = 'error';
                this.alertMessage = 'Terjadi gangguan koneksi ke server.';
            } finally {
                this.submitting = false;
            }
        },

        async submitForgotPassword() {
            this.submitting = true;
            this.alertMessage = '';
            try {
                const res = await fetch('/api/v1/auth/forgot-password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        login_id: this.recoveryForm.login_id,
                        unit_code: this.recoveryForm.unit_code
                    })
                });
                const json = await res.json();

                if (!res.ok) {
                    this.alertType = 'error';
                    this.alertMessage = json.message || 'Gagal mengajukan pemulihan sandi.';
                    return;
                }

                this.alertType = 'success';
                this.alertMessage = json.message;
                this.recoveryStep = 2;
            } catch (e) {
                this.alertType = 'error';
                this.alertMessage = 'Terjadi gangguan koneksi ke server.';
            } finally {
                this.submitting = false;
            }
        },

        async submitResetPassword() {
            this.submitting = true;
            this.alertMessage = '';
            try {
                const res = await fetch('/api/v1/auth/reset-password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(this.recoveryForm)
                });
                const json = await res.json();

                if (!res.ok) {
                    this.alertType = 'error';
                    this.alertMessage = json.message || 'Kode pemulihan salah atau sudah kedaluwarsa.';
                    return;
                }

                this.completeAuth(json.token);
            } catch (e) {
                this.alertType = 'error';
                this.alertMessage = 'Terjadi gangguan koneksi ke server.';
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>