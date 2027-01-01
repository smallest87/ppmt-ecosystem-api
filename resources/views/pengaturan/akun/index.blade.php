@extends('layouts.app')

@section('title', 'Akun & Privasi — Pengaturan PPMT Digital')
@section('subpage_title', 'Akun, Privasi & Dokumen')
@section('subpage_back_url', '/pengaturan')

@section('content')
<div x-data="ppmtAccountSettings()" x-init="init()" @keydown.escape.window="closeModal()" class="max-w-3xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Memuat pengaturan akun Anda...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             :class="toastType === 'error'
                 ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-800 dark:text-rose-200 border-rose-200 dark:border-rose-800/70'
                 : 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button"
                    @click="toastMessage = ''"
                    class="text-xs opacity-70 hover:opacity-100 cursor-pointer"
                    aria-label="Tutup notifikasi">✕</button>
        </div>

        <!-- ========================================================= -->
        <!-- KARTU 1: AKUN & KEAMANAN LOGIN                            -->
        <!-- ========================================================= -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28]">
                <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">1. Akun &amp; Keamanan Login</h2>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Pengaturan nama panggilan di lingkungan, identitas masuk, dan kata sandi akun.</p>
            </div>

            <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28]">
                <button type="button" @click="openModal('display_name')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Nama Panggilan</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Tampil di direktori saat nama resmi disetel privat</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold text-right text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] transition"
                              x-text="user?.display_name || 'Belum diatur'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>

                <button type="button" @click="openModal('username')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Username</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">ID masuk alternatif selain nomor WhatsApp</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold font-mono text-right break-all"
                              :class="user?.username ? 'text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E]' : 'text-rumah-pebble/80 dark:text-[#8E867A] font-sans font-semibold'"
                              x-text="user?.username || 'Belum diatur'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>

                <button type="button" @click="openModal('phone')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Nomor WhatsApp</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Digunakan untuk login &amp; atur privasi kontak</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold font-mono text-right"
                              :class="user?.phone ? 'text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E]' : 'text-rumah-pebble/80 dark:text-[#8E867A] font-sans font-semibold'"
                              x-text="user?.phone || 'Belum diatur'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>

                <button type="button"
                        @click="!user?.is_impersonated && openModal('password')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-rumah-sand/30 dark:bg-[#221F1B]' : 'hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Kata Sandi</span>
                        <span x-show="user?.is_impersonated"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70 shrink-0">
                            Terkunci (Sesi Admin)
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold text-right text-rumah-charcoal dark:text-[#F3EFE6] tracking-widest">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                        <span x-show="!user?.is_impersonated" class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 2: BIODATA WARGA                                    -->
        <!-- ========================================================= -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28]">
                <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">2. Biodata Warga</h2>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Identitas diri riil untuk administrasi paguyuban dan rekap demografi agregat.</p>
            </div>

            <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28]">
                <button type="button" @click="openModal('name')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Nama Lengkap</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Sesuai identitas resmi &amp; opsi tampil ke tetangga</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold text-right text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] transition"
                              x-text="user?.name || '-'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>

                <button type="button" @click="openModal('birth_date')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Tanggal Lahir</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Dipakai untuk pemetaan kelompok usia warga</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold font-mono text-right"
                              :class="user?.birth_date ? 'text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E]' : 'text-rumah-pebble/80 dark:text-[#8E867A] font-sans font-semibold'"
                              x-text="formatBirthDate(user?.birth_date) || 'Belum diatur'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>

                <button type="button" @click="openModal('gender')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-medium text-rumah-charcoal dark:text-[#F3EFE6]">Jenis Kelamin</div>
                        <div class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Dipakai untuk statistik demografi lingkungan</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs sm:text-sm font-bold text-right"
                              :class="user?.gender ? 'text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E]' : 'text-rumah-pebble/80 dark:text-[#8E867A] font-semibold'"
                              x-text="formatGender(user?.gender) || 'Belum diatur'"></span>
                        <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-base">&rsaquo;</span>
                    </div>
                </button>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 3: DOKUMEN KEPENDUDUKAN TERENKRIPSI (AES-256)       -->
        <!-- ========================================================= -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">3. Dokumen Kependudukan Terenkripsi</h2>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">NIK dan Nomor KK dienkripsi penuh (AES-256) di server dan tidak pernah ditampilkan kembali dalam teks terbuka.</p>
                </div>
                <span x-show="user?.is_impersonated"
                      class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70">
                    Dikunci selama sesi bantuan Admin
                </span>
            </div>

            <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28]">
                <button type="button"
                        @click="!user?.is_impersonated && openModal('nik')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-rumah-sand/30 dark:bg-[#221F1B]' : 'hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-rumah-pebble dark:text-[#B5ADA0]">Nomor Induk Kependudukan (NIK • 16 Digit)</div>
                        <div class="flex items-center gap-2">
                            <span x-show="user?.has_nik"
                                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35">
                                &#10003; Tersimpan Terenkripsi (AES-256)
                            </span>
                            <span x-show="!user?.has_nik" class="text-sm font-medium text-rumah-pebble/80 dark:text-[#8E867A]">Belum diisi</span>
                        </div>
                    </div>
                    <span x-show="!user?.is_impersonated" class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button"
                        @click="!user?.is_impersonated && openModal('kk')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-rumah-sand/30 dark:bg-[#221F1B]' : 'hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-rumah-pebble dark:text-[#B5ADA0]">Nomor Kartu Keluarga (KK • 16 Digit)</div>
                        <div class="flex items-center gap-2">
                            <span x-show="user?.has_kk"
                                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35">
                                &#10003; Tersimpan Terenkripsi (AES-256)
                            </span>
                            <span x-show="!user?.has_kk" class="text-sm font-medium text-rumah-pebble/80 dark:text-[#8E867A]">Belum diisi</span>
                        </div>
                    </div>
                    <span x-show="!user?.is_impersonated" class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 4: RIWAYAT KEAMANAN & BANTUAN TEKNIS ADMIN          -->
        <!-- ========================================================= -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden">
            <div class="px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28] flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">4. Riwayat Keamanan &amp; Bantuan Teknis</h2>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Catatan permanen setiap pemulihan kata sandi dan sesi bantuan teknis Admin Sistem (tidak dapat dihapus).</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#433D35] shrink-0"
                      x-text="securityLogs.length + ' catatan'"></span>
            </div>

            <div x-show="securityLogs.length === 0" class="p-6 text-center text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                Belum ada catatan aktivitas pemulihan sandi atau sesi bantuan teknis pada akun Anda.
            </div>

            <div x-show="securityLogs.length > 0" class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28]">
                <template x-for="log in securityLogs" :key="log.id">
                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span :class="{
                                        'bg-rose-50 dark:bg-rose-950/50 text-rose-800 dark:text-rose-200 border-rose-200 dark:border-rose-800/70': log.action === 'impersonation_started',
                                        'bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/30 dark:border-[#433D35]': log.action === 'impersonation_ended',
                                        'bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border-amber-200 dark:border-[#E6B85C]/35': log.action === 'password_recovery_requested' || log.action === 'password_recovery_issued',
                                        'bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35': log.action === 'password_reset_completed'
                                      }"
                                      class="px-2 py-0.5 rounded-md font-bold border"
                                      x-text="formatSecurityAction(log.action)">
                                </span>
                                <span class="font-semibold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="'Pelaksana: ' + log.actor_name"></span>
                            </div>
                            <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="log.reason"></p>
                        </div>
                        <div class="text-[11px] font-mono text-rumah-pebble/80 dark:text-[#8E867A] shrink-0" x-text="log.created_at"></div>
                    </div>
                </template>
            </div>
        </section>
    </div>
    @include('pengaturan.akun.modal')
</div>

@include('pengaturan.akun.scripts')

@endsection