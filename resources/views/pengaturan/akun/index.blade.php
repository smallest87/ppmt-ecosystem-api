@extends('layouts.app')

@section('title', 'Akun & Privasi — Pengaturan PPMT Digital')
@section('subpage_title', 'Akun, Privasi & Dokumen')
@section('subpage_back_url', '/pengaturan')

@section('content')
<div x-data="ppmtAccountSettings()" x-init="init()" @keydown.escape.window="closeModal()" class="max-w-3xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <p class="text-xs sm:text-sm text-slate-500">
        Kelola identitas tampilan publik, kredensial masuk akun, visibilitas data ke tetangga, dokumen kependudukan terenkripsi, serta catatan keamanan akun Anda.
    </p>

    <!-- Loading State -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-slate-500 border border-slate-200">
        Memuat pengaturan akun Anda...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- ========================================================= -->
        <!-- KARTU 1: IDENTITAS & KEAMANAN AKUN                        -->
        <!-- ========================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">1. Identitas &amp; Keamanan Akun</h2>
                <p class="text-xs text-slate-500 mt-0.5">Klik pada salah satu baris di bawah ini untuk memperbarui data beserta pengaturan privasinya.</p>
            </div>

            <div class="divide-y divide-slate-100">
                <button type="button" @click="openModal('display_name')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-slate-500">Nama Panggilan Lingkungan</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Selalu Publik
                            </span>
                        </div>
                        <div class="text-sm font-semibold text-slate-900"
                             x-text="user?.display_name || 'Belum diatur (menggunakan nama depan)'"></div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button" @click="openModal('name')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-slate-500">Nama Lengkap Resmi</span>
                            <span :class="user?.privacy_settings?.show_full_name
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-slate-100 text-slate-600 border-slate-200'"
                                  class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                  x-text="user?.privacy_settings?.show_full_name ? 'Tampil ke Tetangga' : 'Privat'">
                            </span>
                        </div>
                        <div class="text-sm font-semibold text-slate-900" x-text="user?.name"></div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button" @click="openModal('username')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                    <div class="space-y-0.5">
                        <div class="text-xs font-medium text-slate-500">Username (ID Masuk Alternatif)</div>
                        <div class="text-sm font-semibold font-mono"
                             :class="user?.username ? 'text-slate-900' : 'text-slate-400 font-sans font-medium'"
                             x-text="user?.username || 'Belum diatur (opsional)'"></div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button" @click="openModal('phone')"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-slate-500">Nomor WhatsApp Aktif (ID Masuk Akun)</span>
                            <span :class="user?.privacy_settings?.show_phone
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-slate-100 text-slate-600 border-slate-200'"
                                  class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                  x-text="user?.privacy_settings?.show_phone ? 'Tampil ke Tetangga' : 'Privat'">
                            </span>
                        </div>
                        <div class="text-sm font-semibold font-mono"
                             :class="user?.phone ? 'text-slate-900' : 'text-slate-400 font-sans font-medium'"
                             x-text="user?.phone || 'Belum diatur (opsional jika punya Username)'"></div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button"
                        @click="!user?.is_impersonated && openModal('password')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-slate-50/60' : 'hover:bg-slate-50/90 cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-slate-500">Kata Sandi Akun</span>
                            <span x-show="user?.is_impersonated"
                                  class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Dikunci saat sesi bantuan Admin
                            </span>
                        </div>
                        <div class="text-sm font-semibold text-slate-900 tracking-widest">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</div>
                    </div>
                    <span x-show="!user?.is_impersonated" class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 2: DOKUMEN KEPENDUDUKAN TERENKRIPSI (AES-256)       -->
        <!-- ========================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">2. Dokumen Kependudukan Terenkripsi</h2>
                    <p class="text-xs text-slate-500 mt-0.5">NIK dan Nomor KK dienkripsi penuh (AES-256) di server dan tidak pernah ditampilkan kembali dalam teks terbuka.</p>
                </div>
                <span x-show="user?.is_impersonated"
                      class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                    Dikunci selama sesi bantuan Admin
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                <button type="button"
                        @click="!user?.is_impersonated && openModal('nik')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-slate-50/60' : 'hover:bg-slate-50/90 cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-500">Nomor Induk Kependudukan (NIK • 16 Digit)</div>
                        <div class="flex items-center gap-2">
                            <span x-show="user?.has_nik"
                                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                &#10003; Tersimpan Terenkripsi (AES-256)
                            </span>
                            <span x-show="!user?.has_nik" class="text-sm font-medium text-slate-400">Belum diisi</span>
                        </div>
                    </div>
                    <span x-show="!user?.is_impersonated" class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>

                <button type="button"
                        @click="!user?.is_impersonated && openModal('kk')"
                        :disabled="user?.is_impersonated"
                        :class="user?.is_impersonated ? 'opacity-60 cursor-not-allowed bg-slate-50/60' : 'hover:bg-slate-50/90 cursor-pointer group'"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left transition">
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-500">Nomor Kartu Keluarga (KK • 16 Digit)</div>
                        <div class="flex items-center gap-2">
                            <span x-show="user?.has_kk"
                                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                &#10003; Tersimpan Terenkripsi (AES-256)
                            </span>
                            <span x-show="!user?.has_kk" class="text-sm font-medium text-slate-400">Belum diisi</span>
                        </div>
                    </div>
                    <span x-show="!user?.is_impersonated" class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 3: RIWAYAT KEAMANAN & BANTUAN TEKNIS ADMIN          -->
        <!-- ========================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">3. Riwayat Keamanan &amp; Bantuan Teknis</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Catatan permanen setiap pemulihan kata sandi dan sesi bantuan teknis Admin Sistem (tidak dapat dihapus).</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0"
                      x-text="securityLogs.length + ' catatan'"></span>
            </div>

            <div x-show="securityLogs.length === 0" class="p-6 text-center text-xs text-slate-500">
                Belum ada catatan aktivitas pemulihan sandi atau sesi bantuan teknis pada akun Anda.
            </div>

            <div x-show="securityLogs.length > 0" class="divide-y divide-slate-100">
                <template x-for="log in securityLogs" :key="log.id">
                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span :class="{
                                        'bg-rose-50 text-rose-800 border-rose-200': log.action === 'impersonation_started',
                                        'bg-slate-100 text-slate-700 border-slate-200': log.action === 'impersonation_ended',
                                        'bg-amber-50 text-amber-800 border-amber-200': log.action === 'password_recovery_requested' || log.action === 'password_recovery_issued',
                                        'bg-emerald-50 text-emerald-800 border-emerald-200': log.action === 'password_reset_completed'
                                      }"
                                      class="px-2 py-0.5 rounded-md font-bold border"
                                      x-text="formatSecurityAction(log.action)">
                                </span>
                                <span class="font-semibold text-slate-800" x-text="'Pelaksana: ' + log.actor_name"></span>
                            </div>
                            <p class="text-slate-600 leading-relaxed" x-text="log.reason"></p>
                        </div>
                        <div class="text-[11px] font-mono text-slate-400 shrink-0" x-text="log.created_at"></div>
                    </div>
                </template>
            </div>
        </section>
    </div>
    @include('pengaturan.akun.modal')
</div>

@include('pengaturan.akun.scripts')

@endsection