@extends('layouts.app')

@section('title', 'Hunian & Kepemilikan Kavling — Pengaturan PPMT Digital')
@section('subpage_title', 'Hunian, Kepemilikan & Kendaraan')
@section('subpage_back_url', '/pengaturan')

@section('content')
<div x-data="ppmtHousingSettings()" x-init="init()" @keydown.escape.window="closeModal()" class="max-w-3xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <p class="text-xs sm:text-sm text-slate-500">
        Kelola peran kepemilikan sertifikat (NIB SHM), visibilitas kepemilikan, status hunian fisik di kavling, serta kendaraan warga yang terdaftar di lingkungan.
    </p>

    <!-- Loading State -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-slate-500 border border-slate-200">
        Memuat data hunian &amp; kavling Anda...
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
        <!-- KARTU 1: KEPEMILIKAN & HUNIAN DI KAVLING (2 Dimensi)      -->
        <!-- ========================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">1. Status Kepemilikan &amp; Hunian di Kavling</h2>
                <p class="text-xs text-slate-500 mt-0.5">Klik pada kavling di bawah ini untuk mengatur status pemilik (beserta bukti NIB SHM &amp; privasi kepemilikan) dan/atau status penghuni.</p>
            </div>

            <div class="divide-y divide-slate-100">
                <div x-show="(user?.memberships || []).length === 0"
                     class="p-6 text-center text-xs text-slate-500">
                    Belum ada kavling yang terhubung dengan akun Anda.
                </div>

                <template x-for="m in (user?.memberships || [])" :key="m.id">
                    <button type="button" @click="openMembershipModal(m)"
                            class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900"
                                      x-text="'Kavling ' + m.unit?.code + ' (' + m.unit?.zone + ')'"></span>
                                <span :class="m.is_approved ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                      x-text="m.is_approved ? '✓ Warga Disahkan' : '⏳ Menunggu Pengesahan'">
                                </span>
                                <span x-show="isMemberOwner(m)"
                                      :class="user?.privacy_settings?.show_ownership
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : 'bg-slate-100 text-slate-600 border-slate-200'"
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                      x-text="user?.privacy_settings?.show_ownership ? 'Kepemilikan: Publik' : 'Kepemilikan: Privat'">
                                </span>
                            </div>

                            <!-- Ringkasan 2 Dimensi -->
                            <div class="text-xs text-slate-700 font-medium" x-text="formatMembershipSummary(m)"></div>

                            <!-- Badge Status Verifikasi Kepemilikan NIB SHM (Jika dicentang Pemilik) -->
                            <div x-show="isMemberOwner(m)" class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span x-show="m.ownership_verification_status === 'verified_shm'"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-900 border border-emerald-300 text-[11px] font-bold">
                                    &#10003; Klaim Terverifikasi dengan Bukti NIB SHM
                                </span>
                                <span x-show="m.ownership_verification_status !== 'verified_shm'"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-950 border border-amber-300 text-[11px] font-bold">
                                    &#9888; Klaim Sepihak Tanpa Bukti NIB SHM (Belum Terverifikasi)
                                </span>
                                <span x-show="m.has_nib_shm && m.ownership_verification_status !== 'verified_shm'"
                                      class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                    Nomor NIB SHM terenkripsi, menunggu cek pengurus
                                </span>
                            </div>

                            <div x-show="isMemberOccupant(m) && (m.resident_role || m.sub_role) === 'tenant' && m.valid_until"
                                 class="text-[11px] text-slate-500"
                                 x-text="'Batas masa sewa: ' + (m.valid_until ? m.valid_until.slice(0, 10) : '-')">
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                    </button>
                </template>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- KARTU 2: KENDARAAN TERDAFTAR DI KAVLING                   -->
        <!-- ========================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">2. Kendaraan Terdaftar di Kavling</h2>
                <p class="text-xs text-slate-500 mt-0.5">Data plat nomor kendaraan penghuni untuk memudahkan koordinasi parkir &amp; keamanan gerbang lingkungan.</p>
            </div>

            <div class="divide-y divide-slate-100">
                <button type="button" @click="openVehiclesModal()"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/90 transition cursor-pointer group">
                    <div class="space-y-1.5">
                        <div class="text-xs font-medium text-slate-500">Daftar Plat Nomor Kendaraan</div>
                        <div x-show="(user?.vehicles || []).length > 0" class="flex flex-wrap gap-1.5">
                            <template x-for="(v, idx) in (user?.vehicles || [])" :key="idx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-800">
                                    <span class="capitalize text-slate-500 font-medium" x-text="v.type + ':'"></span>
                                    <span class="font-mono uppercase" x-text="v.plate || '-'"></span>
                                </span>
                            </template>
                        </div>
                        <div x-show="(user?.vehicles || []).length === 0" class="text-sm font-medium text-slate-400">
                            Belum ada kendaraan terdaftar
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 group-hover:translate-x-0.5 transition text-lg font-medium shrink-0">&rsaquo;</span>
                </button>
            </div>
        </section>

    </div>
    @include('pengaturan.hunian.modal')
</div>

@include('pengaturan.hunian.scripts')
@endsection