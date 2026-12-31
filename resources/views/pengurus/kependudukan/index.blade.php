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

        <!-- Navigasi Halaman Kependudukan -->
        <div x-show="user?.is_global_governor" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            <a href="/pengurus/kependudukan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-slate-900 text-white transition">
                Buku Induk Kavling (<span x-text="registryUnits.length"></span>)
            </a>
            <a href="/pengurus/kependudukan/pendaftaran-jabatan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Pendaftaran Tetangga &amp; Jabatan
            </a>
            <a href="/pengurus/kependudukan/demografi"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Demografi
            </a>
        </div>

        <!-- RINGKASAN KPI TIPIS -->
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

        <!-- TABEL COMPACT BUKU INDUK KAVLING -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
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

            <div x-show="filteredRegistryUnits.length === 0"
                 class="p-10 text-center text-sm text-slate-500">
                Tidak ada kavling yang sesuai dengan filter.
            </div>

            <!-- DESKTOP -->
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
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">
                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm0 2c-4.42 0-8 2-8 4.5V20h16v-1.5c0-2.5-3.58-4.5-8-4.5Z"/>
                                        </svg>
                                        <span x-text="u.members?.length || 0"></span>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div x-show="!u.members || u.members.length === 0"
                                         class="text-xs italic text-slate-400 py-0.5">
                                        Belum ada warga terdata pada kavling ini.
                                    </div>
                                    <div x-show="u.members && u.members.length > 0" class="flex flex-wrap gap-1.5">
                                        <template x-for="m in u.members" :key="'chip-' + m.membership_id">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900">
                                                <span x-text="m.name"></span>
                                                <template x-if="genderBadge(m)">
                                                    <span :class="genderBadge(m).classes"
                                                          :title="genderBadge(m).label"
                                                          :aria-label="genderBadge(m).label"
                                                          x-text="genderBadge(m).symbol"></span>
                                                </template>
                                            </span>
                                        </template>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button type="button"
                                            @click="openDrawer(u)"
                                            class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- MOBILE -->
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
                                Detail
                            </button>
                        </div>
                        <div x-show="!u.members || u.members.length === 0" class="text-xs italic text-slate-400">
                            Belum ada warga terdata.
                        </div>
                        <div x-show="u.members && u.members.length > 0" class="flex flex-wrap gap-1.5">
                            <template x-for="m in u.members" :key="'mchip-' + m.membership_id">
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900">
                                    <span x-text="m.name"></span>
                                    <template x-if="genderBadge(m)">
                                        <span :class="genderBadge(m).classes"
                                              :title="genderBadge(m).label"
                                              :aria-label="genderBadge(m).label"
                                              x-text="genderBadge(m).symbol"></span>
                                    </template>
                                </span>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- SECTION WARGA TANPA KAVLING -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 sm:px-5 border-b border-slate-200 bg-amber-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Warga Tanpa Kavling</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300"
                          x-text="unassignedResidents.length + ' akun'"></span>
                    <span class="text-xs text-slate-500">Akun tanpa keanggotaan unit tidak memiliki akses fitur warga PPMT.</span>
                </div>

                <div class="flex items-center gap-2">
                    <input type="text"
                           x-model="unassignedSearch"
                           @input.debounce.300ms="loadUnassignedResidents()"
                           placeholder="Cari nama / WA / username..."
                           class="w-full sm:w-60 rounded-xl border-slate-300 text-xs sm:text-sm py-2 focus:border-emerald-600 focus:ring-emerald-600">
                </div>
            </div>

            <div x-show="loadingUnassigned" class="p-8 text-center text-xs sm:text-sm text-slate-500">
                Memuat daftar warga tanpa kavling...
            </div>

            <div x-show="!loadingUnassigned && unassignedResidents.length === 0"
                 class="p-8 text-center text-xs sm:text-sm text-slate-500">
                Tidak ada warga tanpa kavling saat ini.
            </div>

            <div x-show="!loadingUnassigned && unassignedResidents.length > 0" class="divide-y divide-slate-100">
                <template x-for="r in unassignedResidents" :key="'unassigned-' + r.id">
                    <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-sm font-extrabold text-slate-900" x-text="r.name"></span>
                                <span x-show="r.has_governance_role"
                                      class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-[11px] font-bold text-indigo-800"
                                      x-text="(r.governance_roles || []).join(', ')"></span>
                                <span :class="r.is_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                      class="px-2 py-0.5 rounded-md border text-[11px] font-semibold"
                                      x-text="r.is_verified ? 'Terverifikasi' : 'Belum Verifikasi'"></span>
                            </div>
                            <div class="text-xs font-mono text-slate-600"
                                 x-text="(r.contact || '-') + ' • Terdaftar ' + (r.created_at || '-')"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="openAssignUnitModal(r)"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                Tetapkan Kavling
                            </button>
                            <button x-show="user?.is_global_governor && !r.has_governance_role && r.id !== user?.id"
                                    type="button"
                                    :disabled="deletingUserId === r.id"
                                    @click="deleteUnassignedResident(r)"
                                    class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition cursor-pointer disabled:opacity-50">
                                <span x-text="deletingUserId === r.id ? 'Menghapus...' : 'Hapus Akun'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>

    <!-- DRAWER DETAIL -->
    <div x-show="drawerOpen && drawerUnit"
         x-cloak
         class="fixed inset-0 z-50 flex items-end md:items-stretch justify-center md:justify-end"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeDrawer()">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity"
             @click="closeDrawer()"></div>

        <div x-show="drawerOpen && drawerUnit"
             :style="sheetDragOffset > 0 ? 'transform: translateY(' + sheetDragOffset + 'px);' : ''"
             class="relative z-10 w-full md:max-w-2xl bg-white rounded-t-3xl md:rounded-none max-h-[90dvh] md:max-h-none md:h-full shadow-2xl flex flex-col border-t md:border-t-0 md:border-l border-slate-200">

            <template x-if="drawerUnit">
                <div class="flex flex-col h-full min-h-0">

                    <!-- Header Drawer -->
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
                                          x-text="formatUnitStatusShort(drawerUnit.occupancy_status)"></span>
                                    <span class="text-xs font-semibold text-slate-500"
                                          x-text="'Blok ' + (drawerUnit.block || '-') + ' • ' + (drawerUnit.zone || '-')"></span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Total warga terdata: <strong class="text-slate-800" x-text="(drawerUnit.members || []).length"></strong> orang
                                    • <a :href="'/pengurus/peta-kavling?unit=' + encodeURIComponent(drawerUnit.code)"
                                         class="text-emerald-700 font-bold hover:underline">Lihat di Peta ↗</a>
                                </p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        @click="openKavlingModal(drawerUnit)"
                                        class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                    ✏️ Edit Kavling
                                </button>
                                <button type="button"
                                        @click="closeDrawer()"
                                        class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center cursor-pointer">
                                    ✕
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Isi Drawer -->
                    <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 pb-8 space-y-3.5">
                        <div x-show="!drawerUnit.members || drawerUnit.members.length === 0"
                             class="p-8 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-1.5">
                            <div class="text-sm font-bold text-slate-700">Kavling <span x-text="drawerUnit.code"></span> Belum Memiliki Data Warga</div>
                            <p class="text-xs text-slate-500">Belum ada pemilik atau penghuni yang tercatat pada unit ini.</p>
                        </div>

                        <template x-for="m in (drawerUnit.members || [])" :key="'detail-m-' + m.membership_id">
                            <div class="p-4 rounded-2xl border border-slate-200 bg-white space-y-3 shadow-2xs">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 text-sm sm:text-base font-extrabold text-slate-900">
                                                <span x-text="m.name"></span>
                                                <template x-if="genderBadge(m)">
                                                    <span :class="genderBadge(m).classes"
                                                          :title="genderBadge(m).label"
                                                          :aria-label="genderBadge(m).label"
                                                          x-text="genderBadge(m).symbol"></span>
                                                </template>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700"
                                                  x-text="m.sub_role_label"></span>
                                        </div>
                                        <div class="text-xs font-mono text-slate-600" x-text="m.contact || 'Kontak tidak tersedia'"></div>
                                        <div x-show="m.birth_date" class="text-[11px] text-slate-500">
                                            Lahir: <span class="font-mono" x-text="m.birth_date"></span>
                                            <span x-show="m.age_years !== null && m.age_years !== undefined"
                                                  x-text="' (' + m.age_years + ' th)'"></span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        <button type="button"
                                                @click="openResidentModal(drawerUnit, m)"
                                                class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-emerald-800 text-white text-[11px] font-bold transition cursor-pointer">
                                            ✏️ Edit Resident
                                        </button>

                                        <button type="button"
                                                :disabled="removingMembershipId === m.membership_id"
                                                @click="removeResidentFromUnit(drawerUnit, m)"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-bold transition cursor-pointer disabled:opacity-50">
                                            <span x-text="removingMembershipId === m.membership_id ? 'Mengeluarkan...' : 'Keluarkan'"></span>
                                        </button>

                                        <template x-if="m.is_owner">
                                            <div class="flex items-center gap-1.5">
                                                <span :class="m.ownership_verification_status === 'verified_shm'
                                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                        : 'bg-amber-50 text-amber-800 border-amber-200'"
                                                      class="px-2.5 py-1 rounded-lg border text-[11px] font-bold"
                                                      x-text="m.ownership_verification_status === 'verified_shm'
                                                        ? ('SHM ✓ (' + m.endorsement_count + ')')
                                                        : 'SHM Belum Disahkan'"></span>
                                                <button x-show="m.can_verify_ownership && !m.is_endorsed_by_me"
                                                        type="button"
                                                        @click="verifyUnitOwnership(drawerUnit.code, m, 'approve_shm')"
                                                        class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold cursor-pointer">
                                                    Sahkan SHM
                                                </button>
                                                <button x-show="m.can_verify_ownership && m.is_endorsed_by_me"
                                                        type="button"
                                                        @click="verifyUnitOwnership(drawerUnit.code, m, 'revoke_shm')"
                                                        class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-rose-50 text-rose-600 text-[11px] font-semibold cursor-pointer">
                                                    Cabut SHM
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div x-show="m.endorsed_by_sentence"
                                     class="text-xs text-emerald-800 font-medium bg-emerald-50/70 px-3 py-2 rounded-xl border border-emerald-200/80">
                                    <span x-text="m.endorsed_by_sentence"></span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-slate-100">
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
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL TETAPKAN KAVLING (WARGA TANPA KAVLING) -->
    <div x-show="assignUnitModalOpen && assignUnitForm"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeAssignUnitModal()">
        <div class="fixed inset-0 bg-slate-900/60" @click="closeAssignUnitModal()"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Tetapkan Kavling</h3>
                    <p class="text-xs text-slate-500" x-text="'Warga: ' + (assignUnitForm?.user_name || '')"></p>
                </div>
                <button type="button" @click="closeAssignUnitModal()" class="text-slate-500 hover:text-slate-800 font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-5 space-y-4 text-sm">
                <div x-show="assignUnitError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium" x-text="assignUnitError"></div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kavling Tujuan (Rumah / Ruko)</label>
                    <select x-model="assignUnitForm.unit_code"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="">-- Pilih Kavling --</option>
                        <template x-for="u in assignableUnits" :key="'assign-u-' + u.id">
                            <option :value="u.code" x-text="u.code + ' (Blok ' + (u.block || '-') + ' • ' + (u.unit_type || '-') + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl border border-slate-200 space-y-2">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" x-model="assignUnitForm.is_owner" class="rounded border-slate-300 text-emerald-700">
                            <span>Pemilik Kavling</span>
                        </label>
                        <select x-show="assignUnitForm.is_owner"
                                x-model="assignUnitForm.owner_role"
                                class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="primary_owner">Pemilik Utama</option>
                            <option value="co_owner">Pemilik Bersama</option>
                        </select>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 space-y-2">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" x-model="assignUnitForm.is_occupant" class="rounded border-slate-300 text-emerald-700">
                            <span>Penghuni Kavling</span>
                        </label>
                        <select x-show="assignUnitForm.is_occupant"
                                x-model="assignUnitForm.resident_role"
                                class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="primary_resident">Penghuni Utama</option>
                            <option value="family_member">Anggota Keluarga</option>
                            <option value="co_resident">Penghuni Bersama</option>
                            <option value="tenant">Penyewa / Kontrak</option>
                            <option value="caretaker">Penjaga Rumah</option>
                        </select>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="assignUnitForm.is_primary_contact" class="rounded border-slate-300 text-emerald-700">
                    <span>Jadikan wakil / kontak utama kavling tujuan</span>
                </label>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" @click="closeAssignUnitModal()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        :disabled="savingAssignUnit"
                        @click="saveAssignUnitModal()"
                        class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer disabled:opacity-50">
                    <span x-text="savingAssignUnit ? 'Menyimpan...' : 'Simpan Kavling'"></span>
                </button>
            </div>
        </div>
    </div>

    @include('pengurus.kependudukan.modal-edit-kavling')
    @include('pengurus.kependudukan.modal-edit-resident')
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

        // Modal Edit Kavling
        kavlingModalOpen: false,
        kavlingForm: null,
        kavlingCandidates: [],
        occupantTagQuery: '',
        occupantTagError: '',
        kavlingError: '',
        savingKavling: false,

        // Modal Edit Resident
        residentModalOpen: false,
        residentForm: null,
        residentError: '',
        savingResident: false,
        removingMembershipId: null,

        // Warga Tanpa Kavling
        unassignedResidents: [],
        unassignedSearch: '',
        loadingUnassigned: false,
        deletingUserId: null,
        assignUnitModalOpen: false,
        assignUnitForm: null,
        assignUnitError: '',
        savingAssignUnit: false,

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

        get assignableUnits() {
            return (this.registryUnits || []).filter(u => u.unit_type !== 'fasum');
        },

        genderBadge(member) {
            const g = member?.gender ?? member?.raw_gender ?? null;
            if (g === 'male') {
                return {
                    symbol: '♂',
                    label: 'Laki-laki',
                    classes: 'text-sky-700 font-extrabold leading-none',
                };
            }
            if (g === 'female') {
                return {
                    symbol: '♀',
                    label: 'Perempuan',
                    classes: 'text-rose-600 font-extrabold leading-none',
                };
            }
            return null;
        },

        normalizeOccupantFlag(value) {
            if (value === null || value === undefined || value === '') return null;
            if (typeof value === 'boolean') return value ? 1 : 0;
            const n = Number(value);
            if (n === 1) return 1;
            if (n === 0) return 0;
            return null;
        },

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

            return { totalUnits: units.length, totalMembers, multiMemberUnits, emptyUnits };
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
                    return (a.code || '').localeCompare(b.code || '', 'id', { numeric: true, sensitivity: 'base' });
                });
        },

        syncBodyScrollLock() {
            const anyOpen = this.drawerOpen || this.kavlingModalOpen || this.residentModalOpen || this.assignUnitModalOpen;
            if (anyOpen) document.body.classList.add('overflow-hidden');
            else document.body.classList.remove('overflow-hidden');
        },

        openDrawer(unit) {
            if (!unit) return;
            this.drawerUnit = unit;
            this.sheetDragOffset = 0;
            this.drawerOpen = true;
            this.syncBodyScrollLock();
        },

        closeDrawer() {
            this.drawerOpen = false;
            this.sheetDragOffset = 0;
            this.syncBodyScrollLock();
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
            if (this.sheetDragOffset > 120) this.closeDrawer();
            else this.sheetDragOffset = 0;
        },

        syncDrawerUnit() {
            if (!this.drawerUnit) return;
            const updated = this.registryUnits.find(u => u.id === this.drawerUnit.id);
            if (updated) this.drawerUnit = updated;
            else {
                this.closeDrawer();
                this.drawerUnit = null;
            }
        },

        // --- MODAL EDIT KAVLING ---
        openKavlingModal(unit) {
            if (!unit) return;
            const members = Array.isArray(unit.members) ? unit.members : [];
            const currentOwner = members.find(m => Boolean(m.is_owner));

            this.kavlingCandidates = members.map(m => ({
                membership_id: Number(m.membership_id),
                name: m.raw_name || m.name || '-',
                contact: m.contact || m.raw_phone || ''
            }));

            this.kavlingForm = {
                code: unit.code,
                unit_type: unit.unit_type || '',
                occupancy_status: unit.occupancy_status || 'unclaimed',
                owner_membership_id: currentOwner ? String(currentOwner.membership_id) : '',
                occupant_membership_ids: members
                    .filter(m => this.normalizeOccupantFlag(m.is_occupant) === 1)
                    .map(m => Number(m.membership_id))
            };

            this.occupantTagQuery = '';
            this.occupantTagError = '';
            this.kavlingError = '';
            this.kavlingModalOpen = true;
            this.syncBodyScrollLock();
        },

        closeKavlingModal() {
            this.kavlingModalOpen = false;
            this.kavlingError = '';
            this.occupantTagError = '';
            this.syncBodyScrollLock();
        },

        getCandidateName(membershipId) {
            const found = this.kavlingCandidates.find(c => Number(c.membership_id) === Number(membershipId));
            return found ? found.name : ('ID #' + membershipId);
        },

        get filteredOccupantCandidates() {
            const q = (this.occupantTagQuery || '').trim().toLowerCase();
            if (!q) return [];
            return this.kavlingCandidates.filter(c => {
                const alreadyAdded = this.kavlingForm?.occupant_membership_ids?.includes(Number(c.membership_id));
                if (alreadyAdded) return false;
                return c.name.toLowerCase().includes(q) || (c.contact || '').toLowerCase().includes(q);
            });
        },

        addOccupantTag(membershipId) {
            if (!this.kavlingForm) return;
            const id = Number(membershipId);
            const exists = this.kavlingCandidates.some(c => Number(c.membership_id) === id);
            if (!exists) {
                this.occupantTagError = 'Warga tidak terdaftar di database. Wajib ditolak.';
                return;
            }
            if (!this.kavlingForm.occupant_membership_ids.includes(id)) {
                this.kavlingForm.occupant_membership_ids.push(id);
            }
            this.occupantTagQuery = '';
            this.occupantTagError = '';
        },

        commitOccupantTagQuery() {
            const q = (this.occupantTagQuery || '').trim().toLowerCase();
            if (!q) return;
            const exact = this.kavlingCandidates.find(c => c.name.toLowerCase() === q);
            if (!exact) {
                this.occupantTagError = 'Nama tidak terdaftar di database. Pilih dari daftar warga terdaftar atau batalkan.';
                return;
            }
            this.addOccupantTag(exact.membership_id);
        },

        removeOccupantTag(membershipId) {
            if (!this.kavlingForm) return;
            this.kavlingForm.occupant_membership_ids = this.kavlingForm.occupant_membership_ids
                .filter(id => Number(id) !== Number(membershipId));
        },

        async saveKavlingModal() {
            if (!this.kavlingForm) return;
            this.savingKavling = true;
            this.kavlingError = '';

            try {
                const payload = {
                    unit_type: this.kavlingForm.unit_type || null,
                    occupancy_status: this.kavlingForm.occupancy_status,
                    owner_membership_id: this.kavlingForm.owner_membership_id ? Number(this.kavlingForm.owner_membership_id) : null,
                    occupant_membership_ids: this.kavlingForm.occupant_membership_ids.map(id => Number(id))
                };

                const res = await fetch(`/api/v1/governance/units/${encodeURIComponent(this.kavlingForm.code)}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Data kavling berhasil diperbarui.';
                    this.closeKavlingModal();
                    await this.loadOccupancyRegistry();
                } else {
                    this.kavlingError = json.message || 'Gagal menyimpan data kavling.';
                }
            } finally {
                this.savingKavling = false;
            }
        },

        // --- MODAL EDIT RESIDENT ---
        openResidentModal(unit, member) {
            if (!unit || !member) return;
            const rawGender = member.gender ?? member.raw_gender ?? null;
            const normalizedOccupant = this.normalizeOccupantFlag(member.is_occupant);

            this.residentForm = {
                unit_code: unit.code,
                membership_id: member.membership_id,
                name: member.raw_name || member.name || '',
                phone: member.raw_phone || '',
                gender: (rawGender === 'male' || rawGender === 'female') ? rawGender : null,
                birth_date: member.birth_date || null,
                is_owner: Boolean(member.is_owner),
                owner_role: member.owner_role || 'primary_owner',
                is_occupant: normalizedOccupant,
                resident_role: normalizedOccupant === 1 ? (member.resident_role || 'primary_resident') : null
            };
            this.residentError = '';
            this.residentModalOpen = true;
            this.syncBodyScrollLock();
        },

        closeResidentModal() {
            this.residentModalOpen = false;
            this.residentError = '';
            this.syncBodyScrollLock();
        },

        async saveResidentModal() {
            if (!this.residentForm) return;
            this.savingResident = true;
            this.residentError = '';

            const normalizedOccupant = this.normalizeOccupantFlag(this.residentForm.is_occupant);
            if (normalizedOccupant === null) {
                this.residentError = 'Pilih status menghuni kavling (Menghuni atau Tidak Menghuni).';
                this.savingResident = false;
                return;
            }

            try {
                const payload = {
                    name: (this.residentForm.name || '').trim(),
                    phone: (this.residentForm.phone || '').trim() || null,
                    gender: this.residentForm.gender || null,
                    birth_date: (this.residentForm.birth_date || '').trim() || null,
                    is_owner: Boolean(this.residentForm.is_owner),
                    owner_role: this.residentForm.is_owner ? this.residentForm.owner_role : null,
                    is_occupant: normalizedOccupant,
                    resident_role: normalizedOccupant === 1 ? this.residentForm.resident_role : null
                };

                const res = await fetch(`/api/v1/governance/memberships/${encodeURIComponent(this.residentForm.membership_id)}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Data resident berhasil diperbarui.';
                    this.closeResidentModal();
                    await this.loadOccupancyRegistry();
                } else {
                    this.residentError = json.message || 'Gagal menyimpan data resident.';
                }
            } finally {
                this.savingResident = false;
            }
        },

        async removeResidentFromUnit(unit, member) {
            if (!unit || !member) return;

            const warningText =
                `Keluarkan ${member.name} dari Kavling ${unit.code}?\n\n` +
                `Tindakan ini akan menghapus keanggotaan di kavling ini (termasuk SHM/penjamin terkait jika ada). ` +
                `Jika ini kavling terakhirnya, akun akan masuk ke "Warga Tanpa Kavling" dan akses PPMT-nya dicabut.`;

            if (!confirm(warningText)) return;

            this.removingMembershipId = member.membership_id;
            try {
                const res = await fetch(`/api/v1/governance/memberships/${encodeURIComponent(member.membership_id)}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Warga berhasil dikeluarkan dari kavling.';
                    await Promise.all([this.loadOccupancyRegistry(), this.loadUnassignedResidents()]);
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal mengeluarkan warga dari kavling.';
                }
            } finally {
                this.removingMembershipId = null;
            }
        },

        // --- WARGA TANPA KAVLING ---
        async loadUnassignedResidents() {
            this.loadingUnassigned = true;
            try {
                const params = new URLSearchParams();
                if ((this.unassignedSearch || '').trim()) {
                    params.set('q', this.unassignedSearch.trim());
                }
                const query = params.toString() ? `?${params.toString()}` : '';
                const res = await fetch(`/api/v1/governance/unassigned-residents${query}`, {
                    headers: this.headers()
                });
                if (res.ok) {
                    const json = await res.json();
                    this.unassignedResidents = json.data || [];
                }
            } finally {
                this.loadingUnassigned = false;
            }
        },

        openAssignUnitModal(resident) {
            const firstUnit = this.assignableUnits[0]?.code || '';
            this.assignUnitForm = {
                user_id: resident.id,
                user_name: resident.name,
                unit_code: firstUnit,
                is_owner: false,
                owner_role: 'primary_owner',
                is_occupant: 1,
                resident_role: 'primary_resident',
                is_primary_contact: false,
            };
            this.assignUnitError = '';
            this.assignUnitModalOpen = true;
            this.syncBodyScrollLock();
        },

        closeAssignUnitModal() {
            this.assignUnitModalOpen = false;
            this.assignUnitError = '';
            this.syncBodyScrollLock();
        },

        async saveAssignUnitModal() {
            if (!this.assignUnitForm) return;
            this.savingAssignUnit = true;
            this.assignUnitError = '';

            const normalizedOccupant = this.normalizeOccupantFlag(this.assignUnitForm.is_occupant) ?? 0;

            try {
                const payload = {
                    unit_code: this.assignUnitForm.unit_code,
                    is_owner: Boolean(this.assignUnitForm.is_owner),
                    owner_role: this.assignUnitForm.is_owner ? this.assignUnitForm.owner_role : null,
                    is_occupant: normalizedOccupant,
                    resident_role: normalizedOccupant === 1 ? this.assignUnitForm.resident_role : null,
                    is_primary_contact: Boolean(this.assignUnitForm.is_primary_contact),
                    is_approved: true,
                };

                const res = await fetch(`/api/v1/governance/unassigned-residents/${encodeURIComponent(this.assignUnitForm.user_id)}/assign-unit`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Kavling berhasil ditetapkan.';
                    this.closeAssignUnitModal();
                    await Promise.all([this.loadOccupancyRegistry(), this.loadUnassignedResidents()]);
                } else {
                    this.assignUnitError = json.message || 'Gagal menetapkan kavling.';
                }
            } finally {
                this.savingAssignUnit = false;
            }
        },

        async deleteUnassignedResident(resident) {
            if (!resident) return;
            const ok = confirm(
                `Hapus permanen akun "${resident.name}" (${resident.contact || '-'})?\n\n` +
                `Akun ini tidak memiliki kavling maupun jabatan pengurus aktif.`
            );
            if (!ok) return;

            this.deletingUserId = resident.id;
            try {
                const res = await fetch(`/api/v1/governance/unassigned-residents/${encodeURIComponent(resident.id)}`, {
                    method: 'DELETE',
                    headers: this.headers(),
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Akun berhasil dihapus.';
                    await this.loadUnassignedResidents();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menghapus akun.';
                }
            } finally {
                this.deletingUserId = null;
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

            await this.loadMe();
            if (!this.user?.has_admin_access) {
                window.location.href = '/dashboard';
                return;
            }

            await Promise.all([
                this.loadOccupancyRegistry(),
                this.loadRecoveryTickets(),
                this.loadUnassignedResidents(),
            ]);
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
            if (!confirm(`Terbitkan kode pemulihan sandi 6-digit (berlaku 15 menit) untuk ${member.name}?`)) return;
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
                } else if (!confirm(`Sahkan bukti kepemilikan NIB SHM untuk ${member.name} pada Kavling ${unitCode} atas nama jabatan Anda?`)) {
                    return;
                }
            } else if (!confirm(`Cabut pengesahan Anda atas klaim kepemilikan ${member.name} pada Kavling ${unitCode}?`)) {
                return;
            }

            const res = await fetch(`/api/v1/verifications/ownership/${member.membership_id}`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({ action: action, nib_shm: nibInput || null })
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