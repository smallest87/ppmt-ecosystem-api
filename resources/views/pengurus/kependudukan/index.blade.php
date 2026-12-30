@extends('layouts.app')

@section('title', 'Kependudukan & Buku Induk Kavling — Panel Pengurus PPMT')
@section('subpage_title', 'Kependudukan & Buku Induk')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtRegistryGovernancePanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat buku induk kavling...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-5">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-sm opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- ANTREAN PERMINTAAN PEMULIHAN SANDI WARGA -->
        <div x-show="recoveryTickets.length > 0"
             x-cloak
             class="bg-amber-50 border border-amber-300 rounded-2xl p-4 sm:p-5 space-y-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold text-amber-950">🔑 Permintaan Pemulihan Kata Sandi Aktif</h3>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-200 text-amber-950"
                      x-text="recoveryTickets.length + ' tiket'"></span>
            </div>
            <p class="text-xs text-amber-900">
                Pastikan identitas pemohon valid secara langsung atau via chat WhatsApp pribadi sebelum menyerahkan 6-digit kode berikut:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <template x-for="t in recoveryTickets" :key="t.id">
                    <div class="bg-white rounded-xl p-3 border border-amber-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 truncate" x-text="t.user_name + ' (' + (t.unit_code || '-') + ')'"></div>
                            <div class="text-xs text-slate-500 font-mono" x-text="t.contact + ' • Sisa ' + t.expires_in_minutes + ' mnt'"></div>
                        </div>
                        <div class="px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 font-mono font-extrabold text-base tracking-widest shrink-0"
                             x-text="t.recovery_code"></div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Navigasi Halaman Kependudukan (Muncul jika Gubernur / Pengurus Pusat) -->
        <div x-show="user?.is_global_governor" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            <a href="/pengurus/kependudukan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-slate-900 text-white transition">
                Buku Induk Kavling (<span x-text="registryUnits.length"></span>)
            </a>
            <a href="/pengurus/kependudukan/pendaftaran-jabatan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Pendaftaran Tetangga &amp; Jabatan
            </a>
        </div>

        <!-- RINGKASAN KPI TIPIS (KLIK UNTUK FILTER CEPAT) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <button type="button"
                    @click="registryQuickFilter = 'all'"
                    :class="registryQuickFilter === 'all' ? 'border-slate-900 ring-1 ring-slate-900 bg-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                    class="rounded-2xl border p-3.5 text-left transition cursor-pointer">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Kavling</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-slate-900" x-text="registryStats.totalUnits"></span>
                    <span class="text-xs text-slate-500">unit</span>
                </div>
            </button>

            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 text-left">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Warga Terdata</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-emerald-700" x-text="registryStats.totalMembers"></span>
                    <span class="text-xs text-slate-500">orang</span>
                </div>
            </div>

            <button type="button"
                    @click="registryQuickFilter = (registryQuickFilter === 'multi' ? 'all' : 'multi')"
                    :class="registryQuickFilter === 'multi' ? 'border-indigo-600 ring-1 ring-indigo-600 bg-indigo-50/40' : 'border-slate-200 bg-white hover:border-indigo-300'"
                    class="rounded-2xl border p-3.5 text-left transition cursor-pointer">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Multi-Penghuni</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-indigo-700" x-text="registryStats.multiMemberUnits"></span>
                    <span class="text-xs text-slate-500">kavling (2+)</span>
                </div>
            </button>

            <button type="button"
                    @click="registryQuickFilter = (registryQuickFilter === 'empty' ? 'all' : 'empty')"
                    :class="registryQuickFilter === 'empty' ? 'border-amber-500 ring-1 ring-amber-500 bg-amber-50/50' : 'border-slate-200 bg-white hover:border-amber-300'"
                    class="rounded-2xl border p-3.5 text-left transition cursor-pointer">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Belum Ada Warga</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-amber-700" x-text="registryStats.emptyUnits"></span>
                    <span class="text-xs text-slate-500">kavling</span>
                </div>
            </button>
        </div>

        <!-- ================================================================= -->
        <!-- TABEL COMPACT BUKU INDUK KAVLING                                  -->
        <!-- ================================================================= -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

            <!-- Bilah Header & Filter Kompak -->
            <div class="p-4 sm:px-5 border-b border-slate-200 bg-slate-50/70 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Buku Induk Kavling</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"
                          x-text="filteredRegistryUnits.length + ' unit'"></span>
                    <a href="/pengurus/peta-kavling"
                       class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition">
                        Peta ↗
                    </a>
                    <button x-show="hasActiveFilters"
                            type="button"
                            @click="resetFilters()"
                            class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200/80 hover:bg-slate-300 text-slate-700 transition cursor-pointer">
                        Reset Filter
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                    <input type="text"
                           x-model="registrySearch"
                           placeholder="Cari kavling / nama / kontak..."
                           class="col-span-2 sm:w-56 rounded-xl border-slate-300 text-xs sm:text-sm py-2 focus:border-emerald-600 focus:ring-emerald-600">

                    <select x-model="registryFilterBlock" class="rounded-xl border-slate-300 text-xs sm:text-sm py-2">
                        <option value="">Semua Blok</option>
                        <option value="R">Blok R</option>
                        <option value="A">Blok A</option>
                        <option value="B">Blok B</option>
                        <option value="C">Blok C</option>
                        <option value="D">Blok D</option>
                    </select>

                    <select x-model="registryFilterZone" class="rounded-xl border-slate-300 text-xs sm:text-sm py-2">
                        <option value="">Semua Zona</option>
                        <option value="ZONA-1">ZONA-1</option>
                        <option value="ZONA-2">ZONA-2</option>
                        <option value="ZONA-3">ZONA-3</option>
                        <option value="ZONA-4">ZONA-4</option>
                    </select>

                    <select x-model="registryFilterStatus" class="col-span-2 sm:col-span-1 rounded-xl border-slate-300 text-xs sm:text-sm py-2">
                        <option value="">Semua Status</option>
                        <option value="occupied">Terdata</option>
                        <option value="rented">Disewakan</option>
                        <option value="pending">Pending</option>
                        <option value="unclaimed">Belum Terdata</option>
                    </select>
                </div>
            </div>

            <!-- State Kosong -->
            <div x-show="filteredRegistryUnits.length === 0"
                 class="p-10 text-center text-sm text-slate-500">
                Tidak ada kavling yang sesuai dengan filter.
            </div>

            <!-- MODE DESKTOP (md ke atas): Tabel Compact -->
            <div x-show="filteredRegistryUnits.length > 0" class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-32">Kavling</th>
                            <th class="py-3 px-3 w-24">Jiwa</th>
                            <th class="py-3 px-4">Penghuni &amp; Pemilik</th>
                            <th class="py-3 px-4 w-32 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <template x-for="u in filteredRegistryUnits" :key="'row-' + u.id">
                            <tr class="hover:bg-slate-50/80 transition align-middle"
                                :class="drawerUnit?.id === u.id ? 'bg-emerald-50/40' : ''">
                                <!-- Kolom 1: Kavling (warna sesuai blok peta / abu-abu jika tak berpenghuni) -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md font-mono font-extrabold text-xs"
                                              :class="blockBadgeClass(u)"
                                              x-text="u.code"></span>
                                        <a :href="'/pengurus/peta-kavling?unit=' + encodeURIComponent(u.code)"
                                           title="Lihat di Peta Kavling"
                                           class="text-xs font-bold text-emerald-700 hover:text-emerald-900">↗</a>
                                    </div>
                                    <div class="text-[11px] font-semibold text-slate-500 mt-1"
                                         x-text="'Blok ' + (u.block || '-')"></div>
                                </td>

                                <!-- Kolom 2: Ikon Orang + Jumlah -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold"
                                          :title="(u.members?.length || 0) + ' orang terdata'">
                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm0 2c-4.42 0-8 2-8 4.5V20h16v-1.5c0-2.5-3.58-4.5-8-4.5Z"/>
                                        </svg>
                                        <span x-text="u.members?.length || 0"></span>
                                    </span>
                                </td>

                                <!-- Kolom 3: Nama Penghuni & Pemilik -->
                                <td class="py-3 px-4">
                                    <div x-show="!u.members || u.members.length === 0"
                                         class="text-xs italic text-slate-400 py-0.5">
                                        Belum ada warga terdata pada kavling ini.
                                    </div>

                                    <div x-show="u.members && u.members.length > 0" class="flex flex-wrap gap-1.5">
                                        <template x-for="m in u.members" :key="'chip-' + m.membership_id">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900"
                                                  x-text="m.name">
                                            </span>
                                        </template>
                                    </div>
                                </td>

                                <!-- Kolom 4: Aksi -->
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="openDrawer(u)"
                                            class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                        <span x-text="user?.can_manage_voter_registry ? 'Detail / Edit' : 'Detail'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- MODE MOBILE (< md): Kartu Kompak Bertumpuk -->
            <div x-show="filteredRegistryUnits.length > 0" class="md:hidden divide-y divide-slate-200">
                <template x-for="u in filteredRegistryUnits" :key="'card-' + u.id">
                    <div class="p-4 space-y-2.5 bg-white">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md font-mono font-extrabold text-xs"
                                      :class="blockBadgeClass(u)"
                                      x-text="u.code"></span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold">
                                    <svg class="w-3 h-3 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm0 2c-4.42 0-8 2-8 4.5V20h16v-1.5c0-2.5-3.58-4.5-8-4.5Z"/>
                                    </svg>
                                    <span x-text="u.members?.length || 0"></span>
                                </span>
                            </div>

                            <button type="button"
                                    @click="openDrawer(u)"
                                    class="px-3 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold shrink-0 cursor-pointer">
                                <span x-text="user?.can_manage_voter_registry ? 'Detail / Edit' : 'Detail'"></span>
                            </button>
                        </div>

                        <div x-show="!u.members || u.members.length === 0"
                             class="text-xs italic text-slate-400">
                            Belum ada warga terdata.
                        </div>

                        <div x-show="u.members && u.members.length > 0" class="flex flex-wrap gap-1.5">
                            <template x-for="m in u.members" :key="'mchip-' + m.membership_id">
                                <span class="inline-flex items-center px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900"
                                      x-text="m.name">
                                </span>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>

    <!-- ===================================================================== -->
    <!-- MOBILE: BOTTOM SHEET (SWIPE-DOWN DI HANDLE) | DESKTOP: SLIDE-OVER     -->
    <!-- ===================================================================== -->
    <div x-show="drawerOpen && drawerUnit"
         x-cloak
         class="fixed inset-0 z-50 flex items-end md:items-stretch justify-center md:justify-end"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeDrawer()">

        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity"
             @click="closeDrawer()"></div>

        <!-- Panel -->
        <div x-show="drawerOpen && drawerUnit"
             x-transition:enter="transform transition duration-200 ease-out"
             x-transition:enter-start="translate-y-full md:translate-y-0 md:translate-x-full"
             x-transition:enter-end="translate-y-0 md:translate-x-0"
             x-transition:leave="transform transition duration-150 ease-in"
             x-transition:leave-start="translate-y-0 md:translate-x-0"
             x-transition:leave-end="translate-y-full md:translate-y-0 md:translate-x-full"
             :style="sheetDragOffset > 0 ? 'transform: translateY(' + sheetDragOffset + 'px);' : ''"
             class="relative z-10 w-full md:max-w-2xl bg-white rounded-t-3xl md:rounded-none max-h-[90dvh] md:max-h-none md:h-full shadow-2xl flex flex-col border-t md:border-t-0 md:border-l border-slate-200">

            <template x-if="drawerUnit">
                <div class="flex flex-col h-full min-h-0">

                    <!-- Drag Handle & Header -->
                    <div @touchstart.passive="onSheetTouchStart($event)"
                         @touchmove.passive="onSheetTouchMove($event)"
                         @touchend="onSheetTouchEnd()"
                         class="px-5 pt-2.5 pb-3.5 md:py-4 border-b border-slate-200 bg-slate-50/80 rounded-t-3xl md:rounded-none shrink-0 select-none touch-none md:touch-auto">

                        <div class="flex justify-center pb-2 md:hidden">
                            <span class="w-10 h-1.5 rounded-full bg-slate-300"></span>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-3 py-1 rounded-lg font-mono font-extrabold text-sm"
                                          :class="blockBadgeClass(drawerUnit)"
                                          x-text="drawerUnit.code"></span>
                                    <span :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': drawerUnit.occupancy_status === 'occupied',
                                            'bg-sky-50 text-sky-700 border-sky-200': drawerUnit.occupancy_status === 'rented',
                                            'bg-amber-50 text-amber-800 border-amber-300': drawerUnit.occupancy_status === 'pending',
                                            'bg-slate-100 text-slate-600 border-slate-300': drawerUnit.occupancy_status === 'unclaimed'
                                          }"
                                          class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                          x-text="formatUnitStatusShort(drawerUnit.occupancy_status)">
                                    </span>
                                    <span class="text-xs font-semibold text-slate-500"
                                          x-text="'Blok ' + (drawerUnit.block || '-') + ' • ' + (drawerUnit.zone || '-')"></span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Total warga terdata: <strong class="text-slate-800" x-text="(drawerUnit.members || []).length"></strong> orang
                                    • <a :href="'/pengurus/peta-kavling?unit=' + encodeURIComponent(drawerUnit.code)"
                                         class="text-emerald-700 font-bold hover:underline">Lihat di Peta ↗</a>
                                </p>
                            </div>

                            <button type="button"
                                    @click="closeDrawer()"
                                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center shrink-0 cursor-pointer">
                                ✕
                            </button>
                        </div>
                    </div>

                    <!-- Isi Panel -->
                    <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 pb-8 space-y-5">

                        <div x-show="!drawerUnit.members || drawerUnit.members.length === 0"
                             class="p-8 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-1.5">
                            <div class="text-sm font-bold text-slate-700">Kavling <span x-text="drawerUnit.code"></span> Belum Memiliki Data Warga</div>
                            <p class="text-xs text-slate-500">Belum ada pemilik atau penghuni yang tercatat pada unit ini.</p>
                        </div>

                        <div x-show="drawerUnit.members && drawerUnit.members.length > 0" class="space-y-3.5">
                            <template x-for="m in drawerUnit.members" :key="'detail-m-' + m.membership_id">
                                <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                        <div class="space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm sm:text-base font-extrabold text-slate-900" x-text="m.name"></span>
                                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-xs font-semibold text-slate-700"
                                                      x-text="m.sub_role_label"></span>
                                                <span x-show="m.is_primary_contact"
                                                      class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-900 text-[11px] font-bold">
                                                    Kontak Utama / Suara
                                                </span>
                                                <span x-show="!m.is_approved"
                                                      class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-xs font-bold">
                                                    Pending Verifikasi
                                                </span>
                                            </div>
                                            <div class="text-xs font-mono text-slate-600" x-text="m.contact || 'Kontak tidak tersedia'"></div>
                                        </div>

                                        <div x-show="m.is_owner" class="flex flex-wrap items-center gap-1.5 shrink-0">
                                            <span x-show="m.ownership_verification_status === 'verified_shm'"
                                                  class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold"
                                                  x-text="'SHM ✓ (' + m.endorsement_count + ')'">
                                            </span>
                                            <span x-show="m.ownership_verification_status !== 'verified_shm'"
                                                  class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold">
                                                SHM Belum Disahkan
                                            </span>

                                            <button x-show="m.can_verify_ownership && !m.is_endorsed_by_me"
                                                    type="button"
                                                    @click="verifyUnitOwnership(drawerUnit.code, m, 'approve_shm')"
                                                    class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                                Sahkan SHM
                                            </button>
                                            <button x-show="m.can_verify_ownership && m.is_endorsed_by_me"
                                                    type="button"
                                                    @click="verifyUnitOwnership(drawerUnit.code, m, 'revoke_shm')"
                                                    class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold transition cursor-pointer">
                                                Cabut SHM
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-200/80">
                                        <div>
                                            <span class="text-slate-400">Masa Sewa:</span>
                                            <strong class="ml-1" :class="m.valid_until ? 'text-sky-700' : 'text-slate-500'"
                                                    x-text="m.valid_until ? ('s/d ' + m.valid_until) : '—'"></strong>
                                        </div>
                                        <div>
                                            <span class="text-slate-400">NIB / SHM:</span>
                                            <strong class="ml-1 font-mono text-slate-900"
                                                    x-text="m.has_nib_shm ? (m.can_see_raw_nib ? m.nib_shm_plain : m.nib_shm_masked) : '—'"></strong>
                                        </div>
                                        <div x-show="m.endorsed_by_sentence" class="sm:col-span-2 text-emerald-700 font-medium">
                                            <span x-text="m.endorsed_by_sentence"></span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                        <template x-if="user?.can_manage_voter_registry">
                                            <div class="contents">
                                                <a x-show="buildVoterVerificationWaUrl(drawerUnit, m)"
                                                   :href="buildVoterVerificationWaUrl(drawerUnit, m)"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition">
                                                    <span>💬 WA Verifikasi Pendataan</span>
                                                    <span aria-hidden="true">↗</span>
                                                </a>
                                                <span x-show="!buildVoterVerificationWaUrl(drawerUnit, m)"
                                                      class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 border border-slate-200 text-xs font-semibold">
                                                    💬 Nomor WA Belum Tersedia
                                                </span>
                                            </div>
                                        </template>

                                        <button type="button"
                                                @click="issuePasswordRecoveryTicket(m)"
                                                class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold transition cursor-pointer">
                                            🔑 Terbitkan Kode Reset Sandi
                                        </button>
                                        <button x-show="user?.is_pure_system_admin && m.user_id !== user?.id"
                                                type="button"
                                                @click="startAuditedImpersonation(m)"
                                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition cursor-pointer">
                                            🛡️ Bantu Akses (15 Menit)
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- SECTION KHUSUS: PENDATAAN PEMILIH (TIM FORMATUR) -->
                        <section x-show="user?.can_manage_voter_registry && voterEditForm"
                                 class="rounded-2xl border-2 border-emerald-300 bg-emerald-50/50 p-4 sm:p-5 space-y-4">
                            <div class="border-b border-emerald-200 pb-3">
                                <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-900 text-emerald-100 text-[10px] font-bold uppercase tracking-wider">
                                    ◆ Mandat Tim Formatur • Pendataan Pemilih
                                </div>
                                <h3 class="text-sm sm:text-base font-extrabold text-emerald-950 mt-1">
                                    Penyesuaian Data Pemilih &amp; Status Kavling <span x-text="drawerUnit.code"></span>
                                </h3>
                                <p class="text-xs text-emerald-800">
                                    Perbarui status hunian kavling, koreksi nama/kontak warga, peran kepemilikan/penghuni, serta penanda perwakilan suara (kontak utama).
                                </p>
                            </div>

                            <form @submit.prevent="saveVoterRegistryUnit()" class="space-y-4">
                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-950">
                                        Daftar Warga Kavling (<span x-text="voterEditForm.members.length + voterEditForm.newMembers.length"></span>)
                                    </span>
                                    <button type="button"
                                            @click="addNewVoterRow()"
                                            class="px-3 py-1.5 rounded-xl bg-emerald-900 hover:bg-emerald-950 text-white text-xs font-bold transition cursor-pointer">
                                        + Tambah Warga Baru
                                    </button>
                                </div>

                                <div x-show="voterEditForm.members.length === 0 && voterEditForm.newMembers.length === 0"
                                     class="p-4 rounded-xl bg-white border border-emerald-200 text-xs text-slate-500 text-center">
                                    Belum ada warga tercatat pada kavling ini. Klik <strong>+ Tambah Warga Baru</strong> untuk mencatat penghuni/pemilik.
                                </div>

                                <div x-show="voterEditForm.members.length > 0" class="space-y-3">
                                    <template x-for="(em, eIdx) in voterEditForm.members" :key="'vf-' + em.membership_id">
                                        <div class="p-3.5 rounded-xl bg-white border border-emerald-200 space-y-3 shadow-2xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                                <span class="text-xs font-extrabold text-slate-700"
                                                      x-text="'Warga #' + (eIdx + 1)"></span>

                                                <div class="flex flex-wrap items-center gap-3 text-xs">
                                                    <label class="inline-flex items-center gap-1.5 font-bold text-emerald-900 cursor-pointer">
                                                        <input type="checkbox"
                                                               x-model="em.is_primary_contact"
                                                               @change="if (em.is_primary_contact) setSinglePrimaryVoter('existing', eIdx)"
                                                               class="rounded text-emerald-700 focus:ring-emerald-600">
                                                        <span>Pemegang Suara</span>
                                                    </label>

                                                    <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer">
                                                        <input type="checkbox"
                                                               x-model="em.is_approved"
                                                               class="rounded text-emerald-700 focus:ring-emerald-600">
                                                        <span>Terverifikasi DPT</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap Warga *</label>
                                                    <input type="text"
                                                           x-model="em.name"
                                                           required
                                                           class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor WhatsApp / Kontak</label>
                                                    <input type="tel"
                                                           x-model="em.phone"
                                                           placeholder="0812xxxxxxxx"
                                                           class="w-full rounded-xl border-slate-300 text-xs sm:text-sm font-mono">
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-2">
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                                        <input type="checkbox" x-model="em.is_owner" class="rounded text-amber-600">
                                                        <span>Status Pemilik Kavling</span>
                                                    </label>
                                                    <select x-show="em.is_owner"
                                                            x-model="em.owner_role"
                                                            class="w-full rounded-lg border-slate-300 text-xs">
                                                        <option value="primary_owner">Pemilik Utama</option>
                                                        <option value="co_owner">Pemilik Bersama</option>
                                                    </select>
                                                </div>

                                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-2">
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                                        <input type="checkbox" x-model="em.is_occupant" class="rounded text-emerald-600">
                                                        <span>Menghuni Kavling</span>
                                                    </label>
                                                    <select x-show="em.is_occupant"
                                                            x-model="em.resident_role"
                                                            class="w-full rounded-lg border-slate-300 text-xs">
                                                        <option value="primary_resident">Penghuni Utama</option>
                                                        <option value="family_member">Anggota Keluarga</option>
                                                        <option value="co_resident">Penghuni Bersama</option>
                                                        <option value="tenant" x-show="!em.is_owner">Penyewa / Kontrak</option>
                                                        <option value="caretaker" x-show="!em.is_owner">Penjaga Rumah</option>
                                                    </select>
                                                    <div x-show="em.is_occupant && em.resident_role === 'tenant'">
                                                        <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Masa Sewa s/d</label>
                                                        <input type="date"
                                                               x-model="em.valid_until"
                                                               class="w-full rounded-lg border-slate-300 text-xs">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div x-show="voterEditForm.newMembers.length > 0" class="space-y-3">
                                    <template x-for="(nm, nIdx) in voterEditForm.newMembers" :key="nm.tempKey">
                                        <div class="p-3.5 rounded-xl bg-white border-2 border-dashed border-emerald-400 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 pb-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[10px] font-extrabold uppercase">
                                                        Baru
                                                    </span>
                                                    <span class="text-xs font-extrabold text-slate-800"
                                                          x-text="'Calon Warga #' + (nIdx + 1)"></span>
                                                </div>

                                                <div class="flex flex-wrap items-center gap-3 text-xs">
                                                    <label class="inline-flex items-center gap-1.5 font-bold text-emerald-900 cursor-pointer">
                                                        <input type="checkbox"
                                                               x-model="nm.is_primary_contact"
                                                               @change="if (nm.is_primary_contact) setSinglePrimaryVoter('new', nIdx)"
                                                               class="rounded text-emerald-700 focus:ring-emerald-600">
                                                        <span>Pemegang Suara</span>
                                                    </label>

                                                    <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer">
                                                        <input type="checkbox"
                                                               x-model="nm.is_approved"
                                                               class="rounded text-emerald-700 focus:ring-emerald-600">
                                                        <span>Terverifikasi DPT</span>
                                                    </label>

                                                    <button type="button"
                                                            @click="removeNewVoterRow(nIdx)"
                                                            class="px-2 py-0.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap *</label>
                                                    <input type="text"
                                                           x-model="nm.name"
                                                           required
                                                           placeholder="Nama lengkap warga"
                                                           class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor WhatsApp</label>
                                                    <input type="tel"
                                                           x-model="nm.phone"
                                                           placeholder="0812xxxxxxxx"
                                                           class="w-full rounded-xl border-slate-300 text-xs sm:text-sm font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Username <span class="text-slate-400 font-normal">(opsional)</span></label>
                                                    <input type="text"
                                                           x-model="nm.username"
                                                           @input="nm.username = (nm.username || '').toLowerCase().replace(/[^a-z0-9._]/g, '')"
                                                           placeholder="warga.a01"
                                                           class="w-full rounded-xl border-slate-300 text-xs sm:text-sm font-mono lowercase">
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-2">
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                                        <input type="checkbox" x-model="nm.is_owner" class="rounded text-amber-600">
                                                        <span>Status Pemilik Kavling</span>
                                                    </label>
                                                    <select x-show="nm.is_owner"
                                                            x-model="nm.owner_role"
                                                            class="w-full rounded-lg border-slate-300 text-xs">
                                                        <option value="primary_owner">Pemilik Utama</option>
                                                        <option value="co_owner">Pemilik Bersama</option>
                                                    </select>
                                                </div>

                                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-2">
                                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                                        <input type="checkbox" x-model="nm.is_occupant" class="rounded text-emerald-600">
                                                        <span>Menghuni Kavling</span>
                                                    </label>
                                                    <select x-show="nm.is_occupant"
                                                            x-model="nm.resident_role"
                                                            class="w-full rounded-lg border-slate-300 text-xs">
                                                        <option value="primary_resident">Penghuni Utama</option>
                                                        <option value="family_member">Anggota Keluarga</option>
                                                        <option value="co_resident">Penghuni Bersama</option>
                                                        <option value="tenant" x-show="!nm.is_owner">Penyewa / Kontrak</option>
                                                        <option value="caretaker" x-show="!nm.is_owner">Penjaga Rumah</option>
                                                    </select>
                                                    <div x-show="nm.is_occupant && nm.resident_role === 'tenant'">
                                                        <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Masa Sewa s/d</label>
                                                        <input type="date"
                                                               x-model="nm.valid_until"
                                                               class="w-full rounded-lg border-slate-300 text-xs">
                                                    </div>
                                                </div>
                                            </div>

                                            <p class="text-[11px] text-slate-500">
                                                Akun baru dibuat dengan sandi awal <code class="font-mono bg-slate-100 px-1 rounded">ppmt12345</code> dan akan diarahkan klaim akun saat login pertama kali.
                                            </p>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button type="button"
                                            @click="buildVoterEditForm(drawerUnit)"
                                            class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition cursor-pointer">
                                        Reset Perubahan
                                    </button>
                                    <button type="submit"
                                            :disabled="savingVoterRegistry"
                                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                                        <span x-text="savingVoterRegistry ? 'Menyimpan...' : 'Simpan Data Pemilih Kavling'"></span>
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtRegistryGovernancePanel() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        drawerOpen: false,
        drawerUnit: null,
        sheetTouchStartY: 0,
        sheetDragOffset: 0,
        voterEditForm: null,
        savingVoterRegistry: false,
        toastMessage: '',
        toastType: 'success',
        recoveryTickets: [],
        registryScopeIsCentral: false,
        registryUnits: [],
        registrySearch: '',
        registryFilterBlock: '',
        registryFilterZone: '',
        registryFilterStatus: '',
        registryQuickFilter: 'all',

        isUnitUnoccupied(unit) {
            if (!unit) return true;
            const count = Array.isArray(unit.members) ? unit.members.length : 0;
            return unit.occupancy_status === 'unclaimed' || count === 0;
        },

        blockBadgeClass(unit) {
            if (this.isUnitUnoccupied(unit)) {
                return 'bg-slate-200 text-slate-700 border border-slate-300';
            }
            const map = {
                'A': 'bg-[#F2A6B3] text-slate-950 border border-[#DF8B9A]',
                'B': 'bg-[#9EA8E8] text-slate-950 border border-[#8490D8]',
                'C': 'bg-[#8AC4EB] text-slate-950 border border-[#6BAEDB]',
                'D': 'bg-[#9CE0B4] text-slate-950 border border-[#78CB95]',
                'R': 'bg-slate-300 text-slate-900 border border-slate-400',
            };
            return map[unit?.block] || 'bg-slate-200 text-slate-800 border border-slate-300';
        },

        get hasActiveFilters() {
            return Boolean(
                (this.registrySearch || '').trim() ||
                this.registryFilterBlock ||
                this.registryFilterZone ||
                this.registryFilterStatus ||
                this.registryQuickFilter !== 'all'
            );
        },

        resetFilters() {
            this.registrySearch = '';
            this.registryFilterBlock = '';
            this.registryFilterZone = '';
            this.registryFilterStatus = '';
            this.registryQuickFilter = 'all';
        },

        get registryStats() {
            const units = this.registryUnits || [];
            let totalMembers = 0;
            let multiMemberUnits = 0;
            let emptyUnits = 0;

            units.forEach(u => {
                const count = Array.isArray(u.members) ? u.members.length : 0;
                totalMembers += count;
                if (count >= 2) multiMemberUnits++;
                if (count === 0) emptyUnits++;
            });

            return {
                totalUnits: units.length,
                totalMembers,
                multiMemberUnits,
                emptyUnits
            };
        },

        get filteredRegistryUnits() {
            const q = (this.registrySearch || '').trim().toLowerCase();
            const blockOrder = { 'R': 1, 'A': 2, 'B': 3, 'C': 4, 'D': 5 };

            return this.registryUnits
                .filter(u => {
                    const memberCount = Array.isArray(u.members) ? u.members.length : 0;
                    if (this.registryQuickFilter === 'multi' && memberCount < 2) return false;
                    if (this.registryQuickFilter === 'empty' && memberCount > 0) return false;
                    if (this.registryFilterBlock && u.block !== this.registryFilterBlock) return false;
                    if (this.registryFilterZone && u.zone !== this.registryFilterZone) return false;
                    if (this.registryFilterStatus && u.occupancy_status !== this.registryFilterStatus) return false;
                    if (q) {
                        const matchCode = (u.code || '').toLowerCase().includes(q);
                        const matchMember = (u.members || []).some(m =>
                            (m.name || '').toLowerCase().includes(q) ||
                            (m.contact || '').toLowerCase().includes(q)
                        );
                        if (!matchCode && !matchMember) return false;
                    }
                    return true;
                })
                .sort((a, b) => {
                    const orderA = blockOrder[a.block] ?? 99;
                    const orderB = blockOrder[b.block] ?? 99;
                    if (orderA !== orderB) return orderA - orderB;

                    return (a.code || '').localeCompare(b.code || '', 'id', {
                        numeric: true,
                        sensitivity: 'base'
                    });
                });
        },

        openDrawer(unit) {
            if (!unit) return;
            this.drawerUnit = unit;
            this.sheetDragOffset = 0;
            this.buildVoterEditForm(unit);
            this.drawerOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeDrawer() {
            this.drawerOpen = false;
            this.sheetDragOffset = 0;
            document.body.classList.remove('overflow-hidden');
        },

        onSheetTouchStart(event) {
            if (window.innerWidth >= 768) return;
            const touch = event.touches && event.touches[0];
            if (!touch) return;
            this.sheetTouchStartY = touch.clientY;
            this.sheetDragOffset = 0;
        },

        onSheetTouchMove(event) {
            if (window.innerWidth >= 768) return;
            const touch = event.touches && event.touches[0];
            if (!touch) return;
            const deltaY = touch.clientY - this.sheetTouchStartY;
            this.sheetDragOffset = deltaY > 0 ? deltaY : 0;
        },

        onSheetTouchEnd() {
            if (window.innerWidth >= 768) {
                this.sheetDragOffset = 0;
                return;
            }
            if (this.sheetDragOffset > 120) {
                this.closeDrawer();
            } else {
                this.sheetDragOffset = 0;
            }
        },

        syncDrawerUnit() {
            if (!this.drawerUnit) return;
            const updated = this.registryUnits.find(u => u.id === this.drawerUnit.id);
            if (updated) {
                this.drawerUnit = updated;
                this.buildVoterEditForm(updated);
            } else {
                this.closeDrawer();
                this.drawerUnit = null;
                this.voterEditForm = null;
            }
        },

        normalizeWhatsappNumber(rawPhone) {
            const digits = String(rawPhone || '').replace(/\D/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) return '62' + digits.slice(1);
            if (digits.startsWith('8')) return '62' + digits;
            return digits;
        },

        buildVoterVerificationWaUrl(unit, member) {
            if (!unit || !member) return '';

            const rawPhone = (member.raw_phone || member.contact || '').trim();
            const waNumber = this.normalizeWhatsappNumber(rawPhone);
            if (!waNumber) return '';

            const targetName = (member.raw_name || member.name || '-').trim();
            const displayPhone = rawPhone || ('+' + waNumber);
            const unitCode = (unit.code || '-').trim();
            const unitMembers = Array.isArray(unit.members) ? unit.members : [];

            const occupantList = unitMembers
                .filter(item => Boolean(item.is_occupant))
                .map(item => (item.raw_name || item.name || '').trim())
                .filter(Boolean);

            const fallbackResidentList = unitMembers
                .map(item => (item.raw_name || item.name || '').trim())
                .filter(Boolean);

            const sameUnitResidentsText = (occupantList.length > 0 ? occupantList : fallbackResidentList).join(', ') || targetName;

            const otherMembers = unitMembers.filter(item => {
                if (member.membership_id && item.membership_id) return item.membership_id !== member.membership_id;
                if (member.user_id && item.user_id) return item.user_id !== member.user_id;
                return item !== member;
            });

            const ccLines = otherMembers.map(item => {
                const n = (item.raw_name || item.name || '-').trim();
                const p = (item.raw_phone || item.contact || 'Nomor belum terdata').trim();
                return `- ${n} (${p})`;
            });
            const ccSection = ccLines.length > 0 ? ccLines.join('\n') : '-';

            const u = this.user || {};
            const senderName = (u.display_name || u.name || 'Pengurus').trim();

            const memberships = Array.isArray(u.memberships) ? u.memberships : [];
            const primaryMembership =
                memberships.find(item => Boolean(item?.is_primary_contact)) ||
                memberships[0] ||
                null;

            const senderUnit = String(
                primaryMembership?.unit?.code ||
                primaryMembership?.unit?.unit_code ||
                primaryMembership?.unit_code ||
                '-'
            ).trim();

            const rawRoles = Array.isArray(u.governance_roles) ? u.governance_roles : [];
            const roleLabels = rawRoles
                .map(r => (typeof r === 'string' ? r.trim() : (r?.display_label || r?.label || r?.role_code || '').trim()))
                .filter(Boolean);

            const senderRolesText = roleLabels.length > 0
                ? roleLabels.join(', ')
                : (u.global_role || 'Tim Formatur');

            const message = [
                '_Assalamualaikum warahmatullahi wabarakatuh, salam sejahtera._',
                '',
                'Saya:',
                `- Nama: *${senderName}*`,
                `- Blok: *${senderUnit}*`,
                `- Selaku: *${senderRolesText}*`,
                'yang menjalankan tugas bagian pendataan sesuai penunjukan forum pada *Sabtu, 5 Desember 2026 malam*, izin menghubungi Bapak/Ibu/Saudara melalui nomor yang tercatat di *Grup Warga buatan Bapak Supriyanto Adi / Pak Pri (B-16) selaku Ketua Tim Formatur*.',
                '',
                'Pendataan ini dilakukan jelang Pemilihan (bakal wilayah) *RT.5B RW.02 (Perumahan Pesona Mandiri Turen)*, Desa Jeru, Kecamatan Turen. Jadwal pemungutan suara akan diinformasikan melalui undangan resmi pada *Desember 2026*.',
                '',
                'Data yang perlu dikonfirmasi dari nomor ini:',
                `*- Nomor ini: ${displayPhone}*`,
                `*- Nama Pemilik Nomor: ${targetName}*`,
                `*- Kavling Pemilik Nomor: ${unitCode}*`,
                `*- Penghuni lain di kavling yang sama: ${sameUnitResidentsText}*`,
                '',
                'Mohon balas *TELAH SESUAI* jika data sudah benar, atau cantumkan koreksi jika ada bagian yang perlu diperbarui. Jika data *TELAH SESUAI*, mohon informasikan pula _*nama yang ditunjuk*_ untuk _*mewakili satu suara kavling*_.',
                '',
                'Apabila diperlukan diskusi lebih lanjut, kami siap melakukan pertemuan atau kunjungan ke kavling terkait agar data lebih akurat. Terima kasih.',
                '',
                'Tembusan:',
                ccSection
            ].join('\n');

            return `https://wa.me/${waNumber}?text=${encodeURIComponent(message)}`;
        },

        buildVoterEditForm(unit) {
            if (!unit) {
                this.voterEditForm = null;
                return;
            }
            const hasExistingMembers = Array.isArray(unit.members) && unit.members.length > 0;
            this.voterEditForm = {
                unit_code: unit.code,
                occupancy_status: unit.occupancy_status || 'unclaimed',
                members: (unit.members || []).map(m => ({
                    membership_id: m.membership_id,
                    name: m.raw_name || m.name || '',
                    phone: m.raw_phone || '',
                    is_owner: Boolean(m.is_owner),
                    owner_role: m.owner_role || 'primary_owner',
                    is_occupant: Boolean(m.is_occupant),
                    resident_role: m.resident_role || 'primary_resident',
                    is_primary_contact: Boolean(m.is_primary_contact),
                    is_approved: Boolean(m.is_approved),
                    valid_until: m.valid_until_iso || ''
                })),
                newMembers: []
            };

            if (!hasExistingMembers && unit.occupancy_status === 'unclaimed') {
                this.voterEditForm.occupancy_status = 'occupied';
            }
        },

        addNewVoterRow() {
            if (!this.voterEditForm) return;
            const noPrimaryYet =
                !this.voterEditForm.members.some(m => m.is_primary_contact) &&
                !this.voterEditForm.newMembers.some(m => m.is_primary_contact);

            this.voterEditForm.newMembers.push({
                tempKey: 'new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                name: '',
                phone: '',
                username: '',
                is_owner: true,
                owner_role: 'primary_owner',
                is_occupant: true,
                resident_role: 'primary_resident',
                is_primary_contact: noPrimaryYet,
                is_approved: true,
                valid_until: ''
            });

            if (this.voterEditForm.occupancy_status === 'unclaimed') {
                this.voterEditForm.occupancy_status = 'occupied';
            }
        },

        removeNewVoterRow(idx) {
            if (!this.voterEditForm) return;
            this.voterEditForm.newMembers.splice(idx, 1);
        },

        setSinglePrimaryVoter(group, selectedIdx) {
            if (!this.voterEditForm) return;
            this.voterEditForm.members.forEach((m, idx) => {
                m.is_primary_contact = (group === 'existing' && idx === selectedIdx);
            });
            this.voterEditForm.newMembers.forEach((m, idx) => {
                m.is_primary_contact = (group === 'new' && idx === selectedIdx);
            });
        },

        async saveVoterRegistryUnit() {
            if (!this.voterEditForm || !this.drawerUnit) return;
            this.savingVoterRegistry = true;

            try {
                const payload = {
                    occupancy_status: this.voterEditForm.occupancy_status,
                    members: this.voterEditForm.members.map(m => ({
                        membership_id: m.membership_id,
                        name: (m.name || '').trim(),
                        phone: (m.phone || '').trim() || null,
                        is_owner: Boolean(m.is_owner),
                        owner_role: m.is_owner ? m.owner_role : null,
                        is_occupant: Boolean(m.is_occupant),
                        resident_role: m.is_occupant ? m.resident_role : null,
                        is_primary_contact: Boolean(m.is_primary_contact),
                        is_approved: Boolean(m.is_approved),
                        valid_until: m.is_occupant && m.valid_until ? m.valid_until : null
                    })),
                    new_members: (this.voterEditForm.newMembers || []).map(m => ({
                        name: (m.name || '').trim(),
                        phone: (m.phone || '').trim() || null,
                        username: (m.username || '').trim().toLowerCase() || null,
                        is_owner: Boolean(m.is_owner),
                        owner_role: m.is_owner ? m.owner_role : null,
                        is_occupant: Boolean(m.is_occupant),
                        resident_role: m.is_occupant ? m.resident_role : null,
                        is_primary_contact: Boolean(m.is_primary_contact),
                        is_approved: Boolean(m.is_approved),
                        valid_until: m.is_occupant && m.valid_until ? m.valid_until : null
                    }))
                };

                const res = await fetch(`/api/v1/governance/voter-registry/${encodeURIComponent(this.drawerUnit.code)}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                    await this.loadOccupancyRegistry();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menyimpan data pendataan pemilih.';
                }
            } finally {
                this.savingVoterRegistry = false;
            }
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }

            window.addEventListener('pagehide', () => {
                document.body.classList.remove('overflow-hidden');
            }, { once: true });

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('prefill_phone') || urlParams.has('prefill_name') || urlParams.has('prefill_unit')) {
                const targetUrl = '/pengurus/kependudukan/pendaftaran-jabatan?' + urlParams.toString() + '#assisted-register';
                window.location.replace(targetUrl);
                return;
            }

            await this.loadMe();
            if (!this.user?.has_admin_access) {
                window.location.href = '/dashboard';
                return;
            }

            await Promise.all([this.loadOccupancyRegistry(), this.loadRecoveryTickets()]);
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        formatUnitStatusShort(status) {
            const labels = {
                'unclaimed': 'Belum Terdata',
                'pending': 'Pending',
                'occupied': 'Terdata',
                'rented': 'Disewakan'
            };
            return labels[status] || status;
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                this.user = json.data;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        },

        async loadOccupancyRegistry() {
            const res = await fetch('/api/v1/governance/occupancy-registry', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                const data = json.data || {};
                this.registryScopeIsCentral = Boolean(data.scope_is_central);
                this.registryUnits = data.units || [];
                this.syncDrawerUnit();
            }
        },

        async loadRecoveryTickets() {
            const res = await fetch('/api/v1/governance/recovery-tickets', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.recoveryTickets = json.data || [];
            }
        },

        async issuePasswordRecoveryTicket(member) {
            if (!confirm(`Terbitkan kode pemulihan sandi 6-digit (berlaku 15 menit) untuk ${member.name}?`)) {
                return;
            }
            const res = await fetch(`/api/v1/governance/recovery-tickets/${member.user_id}`, {
                method: 'POST',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = `Kode pemulihan untuk ${member.name}: ${json.data.recovery_code} (berlaku 15 menit).`;
                await this.loadRecoveryTickets();
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal menerbitkan kode pemulihan.';
            }
        },

        async startAuditedImpersonation(member) {
            const reason = prompt(
                `Masukkan alasan teknis mengakses sementara akun ${member.name} (minimal 15 karakter — tercatat permanen di log keamanan warga):`
            );
            if (!reason || reason.trim().length < 15) {
                if (reason !== null) {
                    this.toastType = 'error';
                    this.toastMessage = 'Alasan bantuan teknis wajib diisi minimal 15 karakter.';
                }
                return;
            }

            const res = await fetch(`/api/v1/governance/impersonate/${member.user_id}`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ reason: reason.trim() })
            });
            const json = await res.json();
            if (res.ok && json.impersonation_token) {
                document.body.classList.remove('overflow-hidden');
                sessionStorage.setItem('ppmt_admin_restore_token', this.token);
                sessionStorage.setItem('ppmt_is_impersonated', '1');
                sessionStorage.setItem('ppmt_impersonated_name', member.name);
                sessionStorage.removeItem('ppmt_nav_profile');
                localStorage.setItem('ppmt_token', json.impersonation_token);
                window.location.href = '/dashboard';
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal memulai sesi bantuan teknis.';
            }
        },

        async verifyUnitOwnership(unitCode, member, action) {
            let nibInput = '';

            if (action === 'approve_shm') {
                if (member.can_see_raw_nib) {
                    const entered = prompt(
                        `Konfirmasi / masukkan Nomor NIB SHM untuk ${member.name} (Kavling ${unitCode}):`,
                        member.nib_shm_plain || ''
                    );
                    if (entered === null) return;
                    nibInput = entered.trim();
                } else {
                    if (!confirm(`Sahkan bukti kepemilikan NIB SHM untuk ${member.name} pada Kavling ${unitCode} atas nama jabatan Anda?`)) {
                        return;
                    }
                }
            } else {
                if (!confirm(`Cabut pengesahan Anda atas klaim kepemilikan ${member.name} pada Kavling ${unitCode}?`)) {
                    return;
                }
            }

            const res = await fetch(`/api/v1/verifications/ownership/${member.membership_id}`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    action: action,
                    nib_shm: nibInput || null
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await this.loadOccupancyRegistry();
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal memproses pengesahan NIB SHM.';
            }
        }
    }
}
</script>
@endpush
@endsection