@extends('layouts.app')

@section('title', 'Buku Induk Kavling & Tata Kelola — Panel Pengurus PPMT')
@section('subpage_title', 'Buku Induk & Tata Kelola')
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

        <!-- Navigasi Tab (Muncul jika Gubernur / Pengurus Pusat) -->
        <div x-show="user?.is_global_governor" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            <button type="button"
                    @click="activeTab = 'registry'"
                    :class="activeTab === 'registry' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer">
                Buku Induk Kavling (<span x-text="registryUnits.length"></span>)
            </button>
            <button type="button"
                    @click="activeTab = 'governance'"
                    :class="activeTab === 'governance' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer">
                Pendaftaran Tetangga &amp; Jabatan
            </button>
        </div>

        <!-- ================================================================= -->
        <!-- TAB 1: BUKU INDUK KAVLING (SIDEBAR KAVLING + PANEL DETAIL KANAN)   -->
        <!-- ================================================================= -->
        <section x-show="activeTab === 'registry'" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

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
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                    <input type="text"
                           x-model="registrySearch"
                           placeholder="Cari kavling / nama / kontak..."
                           class="col-span-2 sm:w-52 rounded-xl border-slate-300 text-xs sm:text-sm py-2 focus:border-emerald-600 focus:ring-emerald-600">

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

            <!-- KONTEN UTAMA: SIDEBAR KAVLING (KIRI) + DETAIL KAVLING (KANAN) -->
            <div x-show="filteredRegistryUnits.length > 0" class="grid grid-cols-1 lg:grid-cols-12 min-h-[520px]">

                <!-- MODE MOBILE (< lg): Selector + Strip Kavling Scroll Horizontal -->
                <div class="lg:hidden border-b border-slate-200 bg-slate-50/60 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label for="mobile-unit-select" class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Pilih Kavling (<span x-text="filteredRegistryUnits.length"></span>)
                        </label>
                        <select id="mobile-unit-select"
                                :value="selectedUnit?.id ?? ''"
                                @change="selectUnitById($event.target.value)"
                                class="rounded-lg border-slate-300 text-xs font-bold py-1.5 bg-white">
                            <template x-for="u in filteredRegistryUnits" :key="'mbsel-' + u.id">
                                <option :value="u.id"
                                        x-text="u.code + ' • ' + (u.zone || '-') + ' • ' + formatUnitStatusShort(u.occupancy_status)"></option>
                            </template>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 overflow-x-auto pb-1">
                        <template x-for="u in filteredRegistryUnits" :key="'mbchip-' + u.id">
                            <button type="button"
                                    @click="selectUnit(u)"
                                    :class="selectedUnit?.id === u.id
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-800 border-slate-200 hover:border-slate-300'"
                                    class="px-3 py-2 rounded-xl border text-left shrink-0 transition cursor-pointer min-w-[104px]">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-mono font-extrabold text-xs" x-text="u.code"></span>
                                    <span class="w-2 h-2 rounded-full shrink-0"
                                          :class="{
                                            'bg-emerald-400': u.occupancy_status === 'occupied',
                                            'bg-sky-400': u.occupancy_status === 'rented',
                                            'bg-amber-400': u.occupancy_status === 'pending',
                                            'bg-slate-300': u.occupancy_status === 'unclaimed'
                                          }"></span>
                                </div>
                                <div class="text-[10px] mt-0.5 truncate"
                                     :class="selectedUnit?.id === u.id ? 'text-slate-300' : 'text-slate-500'"
                                     x-text="formatUnitStatusShort(u.occupancy_status)"></div>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- MODE DESKTOP (lg ke atas): Sidebar Kiri Scrollable Berisi Seluruh Kavling -->
                <aside class="hidden lg:flex lg:col-span-4 xl:col-span-3 flex-col border-r border-slate-200 bg-slate-50/50">
                    <div class="px-4 py-2.5 border-b border-slate-200/80 bg-white/80 flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <span>Daftar Kavling</span>
                        <span class="font-mono text-slate-700" x-text="filteredRegistryUnits.length"></span>
                    </div>

                    <div class="divide-y divide-slate-100 max-h-[68vh] overflow-y-auto">
                        <template x-for="u in filteredRegistryUnits" :key="'sb-' + u.id">
                            <button type="button"
                                    @click="selectUnit(u)"
                                    :class="selectedUnit?.id === u.id
                                        ? 'bg-emerald-50/90 border-l-4 border-l-emerald-700'
                                        : 'bg-white/70 hover:bg-white border-l-4 border-l-transparent'"
                                    class="w-full px-4 py-3 text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-extrabold text-xs"
                                              x-text="u.code"></span>
                                        <span class="text-[11px] font-semibold text-slate-500"
                                              x-text="u.zone ? u.zone.replace('ZONA-', 'Z') : '-'"></span>
                                    </div>
                                    <div class="text-xs text-slate-600 truncate"
                                         x-text="(u.members && u.members.length > 0) ? u.members.map(m => m.name).join(', ') : 'Belum ada warga terdata'">
                                    </div>
                                </div>

                                <span :class="{
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': u.occupancy_status === 'occupied',
                                        'bg-sky-50 text-sky-700 border-sky-200': u.occupancy_status === 'rented',
                                        'bg-amber-50 text-amber-800 border-amber-300': u.occupancy_status === 'pending',
                                        'bg-slate-100 text-slate-500 border-slate-200': u.occupancy_status === 'unclaimed'
                                      }"
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                                      x-text="formatUnitStatusShort(u.occupancy_status)">
                                </span>
                            </button>
                        </template>
                    </div>
                </aside>

                <!-- SISI KANAN: Panel Detail Kavling Terpilih -->
                <div class="lg:col-span-8 xl:col-span-9 p-4 sm:p-6 bg-white">
                    <template x-if="selectedUnit">
                        <div class="space-y-5">

                            <!-- Header Detail Kavling -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono font-extrabold text-sm"
                                              x-text="selectedUnit.code"></span>
                                        <span :class="{
                                                'bg-emerald-50 text-emerald-700 border-emerald-200': selectedUnit.occupancy_status === 'occupied',
                                                'bg-sky-50 text-sky-700 border-sky-200': selectedUnit.occupancy_status === 'rented',
                                                'bg-amber-50 text-amber-800 border-amber-300': selectedUnit.occupancy_status === 'pending',
                                                'bg-slate-100 text-slate-600 border-slate-300': selectedUnit.occupancy_status === 'unclaimed'
                                              }"
                                              class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                              x-text="formatUnitStatusShort(selectedUnit.occupancy_status)">
                                        </span>
                                        <span class="text-xs font-semibold text-slate-500"
                                              x-text="'Blok ' + (selectedUnit.block || '-') + ' • ' + (selectedUnit.zone || '-')"></span>
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        Total warga terdata pada kavling: <strong class="text-slate-800" x-text="(selectedUnit.members || []).length"></strong> orang
                                    </p>
                                </div>

                                <a :href="'/pengurus/peta-kavling?unit=' + encodeURIComponent(selectedUnit.code)"
                                   class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold self-start sm:self-center shrink-0 transition">
                                    Lihat di Peta Kavling ↗
                                </a>
                            </div>

                            <!-- Jika Belum Ada Warga Terdata -->
                            <div x-show="!selectedUnit.members || selectedUnit.members.length === 0"
                                 class="p-8 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center space-y-2">
                                <div class="text-sm font-bold text-slate-700">Kavling <span x-text="selectedUnit.code"></span> Belum Memiliki Data Warga</div>
                                <p class="text-xs text-slate-500">Belum ada pemilik atau penghuni yang tercatat pada unit ini.</p>
                            </div>

                            <!-- Daftar Detail Seluruh Warga / Pemilik / Penghuni di Kavling -->
                            <div x-show="selectedUnit.members && selectedUnit.members.length > 0" class="space-y-3.5">
                                <template x-for="m in selectedUnit.members" :key="'detail-m-' + m.membership_id">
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

                                            <!-- Badge & Aksi SHM -->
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
                                                        @click="verifyUnitOwnership(selectedUnit.code, m, 'approve_shm')"
                                                        class="px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer">
                                                    Sahkan SHM
                                                </button>
                                                <button x-show="m.can_verify_ownership && m.is_endorsed_by_me"
                                                        type="button"
                                                        @click="verifyUnitOwnership(selectedUnit.code, m, 'revoke_shm')"
                                                        class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold transition cursor-pointer">
                                                    Cabut SHM
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Informasi Tambahan: Sewa, NIB/SHM, Pengesahan -->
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

                                        <!-- Tombol Aksi Warga: WA Pendataan Formatur, Pemulihan Sandi, & Akses Teknis -->
                                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                            <!-- Khusus Role Pendataan Tim Formatur: Link WA Verifikasi per Warga -->
                                            <template x-if="user?.can_manage_voter_registry">
                                                <div class="contents">
                                                    <a x-show="buildVoterVerificationWaUrl(selectedUnit, m)"
                                                       :href="buildVoterVerificationWaUrl(selectedUnit, m)"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition">
                                                        <span>💬 WA Verifikasi Pendataan</span>
                                                        <span aria-hidden="true">↗</span>
                                                    </a>
                                                    <span x-show="!buildVoterVerificationWaUrl(selectedUnit, m)"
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

                            <!-- ======================================================= -->
                            <!-- SECTION KHUSUS: PENDATAAN PEMILIH (TIM FORMATUR)        -->
                            <!-- Hanya muncul untuk role pendataan_pemilih_formatur      -->
                            <!-- ======================================================= -->
                            <section x-show="user?.can_manage_voter_registry && voterEditForm"
                                     class="mt-6 rounded-2xl border-2 border-emerald-300 bg-emerald-50/50 p-4 sm:p-5 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-emerald-200 pb-3">
                                    <div>
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-900 text-emerald-100 text-[10px] font-bold uppercase tracking-wider">
                                            ◆ Mandat Tim Formatur • Pendataan Pemilih
                                        </div>
                                        <h3 class="text-sm sm:text-base font-extrabold text-emerald-950 mt-1">
                                            Penyesuaian Data Pemilih &amp; Status Kavling <span x-text="selectedUnit.code"></span>
                                        </h3>
                                        <p class="text-xs text-emerald-800">
                                            Perbarui status hunian kavling, koreksi nama/kontak warga, peran kepemilikan/penghuni, serta penanda perwakilan suara (kontak utama).
                                        </p>
                                    </div>
                                </div>

                                <form @submit.prevent="saveVoterRegistryUnit()" class="space-y-4">
                                    <!-- Header Daftar Warga + Tombol Tambah Warga Baru -->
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

                                    <!-- Daftar Warga Eksisting yang Bisa Disesuaikan -->
                                    <div x-show="voterEditForm.members.length === 0 && voterEditForm.newMembers.length === 0"
                                         class="p-4 rounded-xl bg-white border border-emerald-200 text-xs text-slate-500 text-center">
                                        Belum ada warga tercatat pada kavling ini. Klik <strong>+ Tambah Warga Baru</strong> untuk mencatat penghuni/pemilik.
                                    </div>

                                    <div x-show="voterEditForm.members.length > 0" class="space-y-3">
                                        <template x-for="(em, eIdx) in voterEditForm.members" :key="'vf-' + em.membership_id">
                                            <div class="p-3.5 sm:p-4 rounded-xl bg-white border border-emerald-200 space-y-3 shadow-2xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                                    <span class="text-xs font-extrabold text-slate-700"
                                                          x-text="'Warga #' + (eIdx + 1)"></span>

                                                    <div class="flex flex-wrap items-center gap-3 text-xs">
                                                        <label class="inline-flex items-center gap-1.5 font-bold text-emerald-900 cursor-pointer">
                                                            <input type="checkbox"
                                                                   x-model="em.is_primary_contact"
                                                                   @change="if (em.is_primary_contact) setSinglePrimaryVoter('existing', eIdx)"
                                                                   class="rounded text-emerald-700 focus:ring-emerald-600">
                                                            <span>Pemegang Suara / Kontak Utama</span>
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

                                    <!-- Daftar Warga Baru (Pre-seeded) yang Ditambahkan -->
                                    <div x-show="voterEditForm.newMembers.length > 0" class="space-y-3">
                                        <template x-for="(nm, nIdx) in voterEditForm.newMembers" :key="nm.tempKey">
                                            <div class="p-3.5 sm:p-4 rounded-xl bg-white border-2 border-dashed border-emerald-400 space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 pb-2">
                                                    <div class="flex items-center gap-2">
                                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[10px] font-extrabold uppercase">
                                                            Baru (Pre-seeded)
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
                                                            <span>Pemegang Suara / Kontak Utama</span>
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
                                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Username <span class="text-slate-400 font-normal">(opsional jika ada WA)</span></label>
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
                                                    Akun baru dibuat dengan sandi awal <code class="font-mono bg-slate-100 px-1 rounded">ppmt12345</code> dan akan diarahkan klaim akun saat warga login pertama kali (atau otomatis tertaut jika WA/username sudah ada).
                                                </p>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-1">
                                        <button type="button"
                                                @click="buildVoterEditForm(selectedUnit)"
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
                    </template>
                </div>

            </div>
        </section>

        <!-- ================================================================= -->
        <!-- TAB 2: PENDAFTARAN TETANGGA & PENYEMATAN JABATAN (Gubernur)       -->
        <!-- ================================================================= -->
        <div x-show="user?.is_global_governor && activeTab === 'governance'"
             class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Kolom Kiri (5 Kolom): Pendaftaran Langsung Tetangga Terkenal -->
            <section id="assisted-register"
                     class="lg:col-span-5 bg-emerald-50/60 rounded-2xl p-5 sm:p-6 shadow-sm border border-emerald-200 space-y-4 dark:bg-[#1D1B18] dark:border-[#38332C]">
                <div class="border-b border-emerald-200/70 pb-3">
                    <h2 class="text-base sm:text-lg font-bold text-emerald-950 dark:text-[#9CB576]">Daftarkan Tetangga Terkenal</h2>
                    <p class="text-xs sm:text-sm text-emerald-800 mt-0.5 dark:text-[#F3EFE6]">Otomatis aktif sebagai <strong>Warga PPMT</strong> tanpa menunggu antrean verifikasi.</p>
                </div>

                <form @submit.prevent="submitAssistedRegister()" class="space-y-3.5">
                    <div class="space-y-3 p-3.5 rounded-xl bg-white/90 border border-emerald-200 dark:bg-[#1D1B18] dark:border-[#38332C]">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1 dark:text-[#F3EFE6]">Nomor WhatsApp</label>
                            <input type="tel" x-model="assistForm.phone" placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl border-slate-300 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Username <span class="text-slate-400 font-normal text-xs">(opsional jika isi WA)</span></label>
                            <input type="text"
                                   x-model="assistForm.username"
                                   @input="assistForm.username = (assistForm.username || '').toLowerCase().replace(/[^a-z0-9._]/g, '')"
                                   placeholder="paksugeng.b12a"
                                   class="w-full rounded-xl border-slate-300 text-sm font-mono lowercase">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kata Sandi Sementara (Min. 8 Karakter) *</label>
                        <input type="text" x-model="assistForm.password" required minlength="8" placeholder="ppmt12345"
                               class="w-full rounded-xl border-slate-300 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" x-model="assistForm.name" required placeholder="Ahmad Fauzi"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Kavling *</label>
                        <select x-model="assistForm.unit_code" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Pilih Kavling --</option>
                            <template x-for="u in allUnits" :key="u.id">
                                <option :value="u.code"
                                        x-text="u.code + ' (' + (u.zone || '-') + ') • ' + (u.occupancy_status ? formatUnitStatusShort(u.occupancy_status) : '-')">
                                </option>
                            </template>
                        </select>
                    </div>

                    <div class="space-y-3 p-3.5 rounded-xl bg-white/95 border border-emerald-200 text-sm">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" x-model="assistForm.is_owner" class="mt-1 rounded text-amber-600 focus:ring-amber-500">
                            <div class="flex-1 space-y-2">
                                <span class="font-semibold text-slate-900">Pemilik Kavling</span>
                                <div x-show="assistForm.is_owner" class="space-y-2">
                                    <select x-model="assistForm.owner_role" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="primary_owner">Pemilik Utama</option>
                                        <option value="co_owner">Pemilik Bersama</option>
                                    </select>
                                    <input type="text" x-model="assistForm.nib_shm"
                                           placeholder="Nomor NIB SHM (opsional)"
                                           class="w-full rounded-lg border-slate-300 text-sm font-mono uppercase">
                                </div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 cursor-pointer pt-2 border-t border-slate-100">
                            <input type="checkbox" x-model="assistForm.is_occupant" class="mt-1 rounded text-emerald-600 focus:ring-emerald-600">
                            <div class="flex-1 space-y-2">
                                <span class="font-semibold text-slate-900">Menghuni / Tinggal di Kavling</span>
                                <div x-show="assistForm.is_occupant">
                                    <select x-model="assistForm.resident_role" class="w-full rounded-lg border-slate-300 text-sm">
                                        <option value="primary_resident">Penghuni Utama</option>
                                        <option value="family_member">Anggota Keluarga</option>
                                        <option value="co_resident">Penghuni Bersama</option>
                                        <option value="tenant" x-show="!assistForm.is_owner">Penyewa / Kontrak</option>
                                        <option value="caretaker" x-show="!assistForm.is_owner">Penjaga Rumah</option>
                                    </select>
                                </div>
                            </div>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold transition cursor-pointer">
                        Daftarkan &amp; Aktifkan Warga
                    </button>
                </form>
            </section>

            <!-- Kolom Kanan (7 Kolom): Struktur Jabatan & Hak Akses -->
            <section class="lg:col-span-7 bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-200 space-y-5">
                <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Struktur Jabatan &amp; Hak Akses</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Pemisahan peran transisi <strong>Tim Formatur</strong> dan kepengurusan definitif <strong>Paguyuban</strong>.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold shrink-0"
                          x-text="governanceList.length + ' Jabatan Aktif'"></span>
                </div>

                <!-- Pemisahan 2 Kelompok Organisasi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Kelompok 1: Tim Formatur -->
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">◆ Tim Formatur (Transisi)</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold"
                                  x-text="formaturGovernanceList.length + ' aktif'"></span>
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                            <template x-for="gov in formaturGovernanceList" :key="gov.id">
                                <div class="p-2.5 rounded-lg bg-white border border-emerald-200 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="gov.user_name"></div>
                                        <div class="text-emerald-800 font-semibold" x-text="gov.display_label"></div>
                                        <div class="text-[11px] text-slate-500" x-text="gov.unit_codes ? 'Kavling ' + gov.unit_codes : 'Warga PPMT'"></div>
                                    </div>
                                    <button x-show="availableRoleOptions.length > 0 && gov.can_revoke !== false"
                                            type="button" @click="revokeGovernance(gov.id)"
                                            class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                                        Cabut
                                    </button>
                                </div>
                            </template>
                            <div x-show="formaturGovernanceList.length === 0" class="text-[11px] text-slate-500 italic py-2">
                                Belum ada anggota Tim Formatur yang ditetapkan.
                            </div>
                        </div>
                    </div>

                    <!-- Kelompok 2: Pengurus Paguyuban & Sistem -->
                    <div class="p-3.5 rounded-xl bg-amber-50/40 border border-amber-200 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-900">★ Paguyuban &amp; Sistem</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold"
                                  x-text="paguyubanGovernanceList.length + ' aktif'"></span>
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                            <template x-for="gov in paguyubanGovernanceList" :key="gov.id">
                                <div class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="gov.user_name"></div>
                                        <div class="text-amber-800 font-semibold" x-text="gov.display_label"></div>
                                        <div class="text-[11px] text-slate-500" x-text="gov.unit_codes ? 'Kavling ' + gov.unit_codes : 'Warga PPMT'"></div>
                                    </div>
                                    <button x-show="availableRoleOptions.length > 0 && gov.can_revoke !== false && !['admin', 'admin_sistem'].includes(gov.role_code)"
                                            type="button" @click="revokeGovernance(gov.id)"
                                            class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                                        Cabut
                                    </button>
                                </div>
                            </template>
                            <div x-show="paguyubanGovernanceList.length === 0" class="text-[11px] text-slate-500 italic py-2">
                                Struktur pengurus Paguyuban belum terbentuk.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Penetapan Jabatan -->
                <div x-show="availableRoleOptions.length > 0" class="pt-4 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">+ Tetapkan Jabatan Baru</h3>
                    <form @submit.prevent="assignGovernance()" class="space-y-3">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Pilih Warga Terverifikasi</label>
                            <select x-model="govForm.target_user_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="">-- Pilih Warga --</option>
                                <template x-for="u in verifiedResidents" :key="u.id">
                                    <option :value="u.id"
                                            x-text="(u.display_name || u.name) + ' (' + (Array.isArray(u.units) && u.units.length ? u.units.map(x => x.unit_code).join(', ') : (u.unit_codes || '-')) + ')'">
                                    </option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Jabatan / Peran</label>
                            <select x-model="govForm.role_code"
                                    @change="updateGovScopeDefault()"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-sm">
                                <optgroup label="Tim Formatur (Masa Transisi)" x-show="formaturRoleOptions.length > 0">
                                    <template x-for="opt in formaturRoleOptions" :key="opt.code">
                                        <option :value="opt.code" x-text="opt.label"></option>
                                    </template>
                                </optgroup>
                                <optgroup label="Pengurus Paguyuban &amp; Teknis Sistem" x-show="nonFormaturRoleOptions.length > 0">
                                    <template x-for="opt in nonFormaturRoleOptions" :key="opt.code">
                                        <option :value="opt.code" x-text="opt.label"></option>
                                    </template>
                                </optgroup>
                            </select>
                        </div>

                        <div x-show="govForm.scope_type === 'zone'">
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Cakupan Wilayah Zona</label>
                            <select x-model="govForm.scope_value" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="ZONA-1">ZONA-1</option>
                                <option value="ZONA-2">ZONA-2</option>
                                <option value="ZONA-3">ZONA-3</option>
                                <option value="ZONA-4">ZONA-4</option>
                            </select>
                        </div>

                        <div x-show="govForm.scope_type === 'block'">
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1">Cakupan Blok Spesifik</label>
                            <select x-model="govForm.scope_value" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="R">Blok R</option>
                                <option value="A">Blok A</option>
                                <option value="B">Blok B</option>
                                <option value="C">Blok C</option>
                                <option value="D">Blok D</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold transition cursor-pointer">
                            Tetapkan Jabatan
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtRegistryGovernancePanel() {
    const ALL_ROLE_OPTIONS = [
        { code: 'koordinator_formatur', label: 'Koordinator Tim Formatur', entity_type: 'formatur', scope_type: 'global' },
        { code: 'sekretaris_formatur', label: 'Sekretaris Tim Formatur', entity_type: 'formatur', scope_type: 'global' },
        { code: 'korzona_formatur', label: 'Koordinator Zona (Formatur)', entity_type: 'formatur', scope_type: 'zone' },
        { code: 'korblok_formatur', label: 'Koordinator Blok (Formatur)', entity_type: 'formatur', scope_type: 'block' },
        { code: 'admin_sistem', label: 'Admin Sistem', entity_type: 'system', scope_type: 'global' },
        { code: 'admin', label: 'Admin Sistem', entity_type: 'system', scope_type: 'global' },
        { code: 'operator_aplikasi', label: 'Operator Aplikasi', entity_type: 'system', scope_type: 'global' },
        { code: 'ketua_paguyuban', label: 'Ketua Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'sekretaris_paguyuban', label: 'Sekretaris Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'bendahara_paguyuban', label: 'Bendahara Paguyuban', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'seksi_ekonomi', label: 'Seksi Ekonomi & UMKM', entity_type: 'paguyuban', scope_type: 'global' },
        { code: 'koordinator_zona', label: 'Koordinator Zona', entity_type: 'paguyuban', scope_type: 'zone' },
        { code: 'koordinator_blok', label: 'Koordinator Blok', entity_type: 'paguyuban', scope_type: 'block' },
        { code: 'keamanan_lingkungan', label: 'Keamanan Lingkungan', entity_type: 'paguyuban', scope_type: 'global' }
    ];

    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        activeTab: 'registry',
        selectedUnit: null,
        voterEditForm: null,
        savingVoterRegistry: false,
        toastMessage: '',
        toastType: 'success',
        recoveryTickets: [],
        verifiedResidents: [],
        governanceList: [],
        allUnits: [],
        registryScopeIsCentral: false,
        registryUnits: [],
        registrySearch: '',
        registryFilterBlock: '',
        registryFilterZone: '',
        registryFilterStatus: '',
        govForm: {
            target_user_id: '',
            role_code: '',
            scope_type: 'global',
            scope_value: ''
        },
        assistForm: {
            unit_code: '',
            name: '',
            phone: '',
            username: '',
            is_owner: true,
            owner_role: 'primary_owner',
            is_occupant: true,
            resident_role: 'primary_resident',
            nib_shm: '',
            password: ''
        },

        get availableRoleOptions() {
            if (Array.isArray(this.user?.assignable_role_options) && this.user.assignable_role_options.length > 0) {
                return this.user.assignable_role_options;
            }

            const allowed = Array.isArray(this.user?.assignable_governance_roles)
                ? this.user.assignable_governance_roles
                : [];
            return ALL_ROLE_OPTIONS.filter(opt => allowed.includes(opt.code));
        },

        get formaturRoleOptions() {
            return this.availableRoleOptions.filter(o => o.entity_type === 'formatur' || String(o.code).includes('formatur'));
        },

        get nonFormaturRoleOptions() {
            return this.availableRoleOptions.filter(o => o.entity_type !== 'formatur' && !String(o.code).includes('formatur'));
        },

        get formaturGovernanceList() {
            return this.governanceList.filter(g => g.entity_type === 'formatur' || String(g.role_code).includes('formatur'));
        },

        get paguyubanGovernanceList() {
            return this.governanceList.filter(g => g.entity_type !== 'formatur' && !String(g.role_code).includes('formatur'));
        },

        get filteredRegistryUnits() {
            const q = (this.registrySearch || '').trim().toLowerCase();
            const blockOrder = { 'R': 1, 'A': 2, 'B': 3, 'C': 4, 'D': 5 };

            return this.registryUnits
                .filter(u => {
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

        normalizeWhatsappNumber(rawPhone) {
            const digits = String(rawPhone || '').replace(/\D/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) {
                return '62' + digits.slice(1);
            }
            if (digits.startsWith('8')) {
                return '62' + digits;
            }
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

            // Kecualikan warga bersangkutan dari daftar tembusan
            const otherMembers = unitMembers.filter(item => {
                if (member.membership_id && item.membership_id) {
                    return item.membership_id !== member.membership_id;
                }
                if (member.user_id && item.user_id) {
                    return item.user_id !== member.user_id;
                }
                return item !== member;
            });

            const ccLines = otherMembers.map(item => {
                const n = (item.raw_name || item.name || '-').trim();
                const p = (item.raw_phone || item.contact || 'Nomor belum terdata').trim();
                return `- ${n} (${p})`;
            });
            const ccSection = ccLines.length > 0
                ? ccLines.join('\n')
                : '-';

            // Data pemilik akun yang sedang login (dari GET /api/v1/me)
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

            const rawBlock = String(
                primaryMembership?.unit?.block ||
                primaryMembership?.unit?.blok ||
                primaryMembership?.block ||
                ''
            ).trim();

            const blockMatch = senderUnit.match(/^([A-Za-z]+)/);
            const senderBlock = rawBlock || (blockMatch ? blockMatch[1].toUpperCase() : '-');

            const rawRoles = Array.isArray(u.governance_roles) ? u.governance_roles : [];
            const roleLabels = rawRoles
                .map(r => {
                    if (typeof r === 'string') return r.trim();
                    return (r?.display_label || r?.label || r?.role_code || '').trim();
                })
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

        selectUnit(unit) {
            if (!unit) return;
            this.selectedUnit = unit;
            this.buildVoterEditForm(unit);
        },

        selectUnitById(id) {
            const found = this.filteredRegistryUnits.find(u => String(u.id) === String(id));
            if (found) {
                this.selectedUnit = found;
                this.buildVoterEditForm(found);
            }
        },

        syncSelectedUnit() {
            const list = this.filteredRegistryUnits;
            if (list.length === 0) {
                this.selectedUnit = null;
                this.voterEditForm = null;
                return;
            }
            if (!this.selectedUnit || !list.some(u => u.id === this.selectedUnit.id)) {
                this.selectedUnit = list[0];
            } else {
                this.selectedUnit = list.find(u => u.id === this.selectedUnit.id) || list[0];
            }
            this.buildVoterEditForm(this.selectedUnit);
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
            if (!this.voterEditForm || !this.selectedUnit) return;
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

                const res = await fetch(`/api/v1/governance/voter-registry/${encodeURIComponent(this.selectedUnit.code)}`, {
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

            this.$watch('registrySearch', () => this.syncSelectedUnit());
            this.$watch('registryFilterBlock', () => this.syncSelectedUnit());
            this.$watch('registryFilterZone', () => this.syncSelectedUnit());
            this.$watch('registryFilterStatus', () => this.syncSelectedUnit());

            await this.loadMe();
            if (!this.user?.has_admin_access) {
                window.location.href = '/dashboard';
                return;
            }
            if (this.availableRoleOptions.length > 0) {
                this.govForm.role_code = this.availableRoleOptions[0].code;
                this.updateGovScopeDefault();
            }

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('prefill_phone') || urlParams.has('prefill_name') || urlParams.has('prefill_unit')) {
                this.activeTab = 'governance';
                this.assistForm.phone = urlParams.get('prefill_phone') || '';
                this.assistForm.name = urlParams.get('prefill_name') || '';
                this.assistForm.unit_code = urlParams.get('prefill_unit') || '';
                this.toastType = 'success';
                this.toastMessage = 'Data kontak dari Grup WhatsApp telah diisikan ke formulir pendaftaran.';
                window.history.replaceState({}, '', '/pengurus/buku-induk#assisted-register');
            }

            const tasks = [this.loadOccupancyRegistry(), this.loadRecoveryTickets()];
            if (this.user?.is_global_governor) {
                tasks.push(this.loadGovernanceData());
            }
            await Promise.all(tasks);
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
                this.syncSelectedUnit();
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

        async loadGovernanceData() {
            const [govRes, dirRes, unitsRes] = await Promise.all([
                fetch('/api/v1/governance/roles', { headers: this.headers() }),
                fetch('/api/v1/residents/directory', { headers: this.headers() }),
                fetch('/api/v1/public/units')
            ]);
            if (govRes.ok) {
                const govJson = await govRes.json();
                this.governanceList = govJson.data || [];
            }
            if (dirRes.ok) {
                const dirJson = await dirRes.json();
                this.verifiedResidents = dirJson.data || [];
            }
            if (unitsRes.ok) {
                const unitsJson = await unitsRes.json();
                this.allUnits = (unitsJson.data || []).filter(u => u.unit_type !== 'fasum');
            }
        },

        updateGovScopeDefault() {
            const selected = this.availableRoleOptions.find(o => o.code === this.govForm.role_code);
            const scope = selected?.scope_type || (
                ['koordinator_zona', 'korzona_formatur'].includes(this.govForm.role_code) ? 'zone' :
                (['koordinator_blok', 'korblok_formatur'].includes(this.govForm.role_code) ? 'block' : 'global')
            );

            this.govForm.scope_type = scope;
            if (scope === 'zone') {
                this.govForm.scope_value = 'ZONA-1';
            } else if (scope === 'block') {
                this.govForm.scope_value = 'R';
            } else {
                this.govForm.scope_value = '';
            }
        },

        async assignGovernance() {
            const res = await fetch('/api/v1/governance/assign', {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify(this.govForm)
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await Promise.all([this.loadMe(), this.loadGovernanceData()]);
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal menyematkan jabatan.';
            }
        },

        async revokeGovernance(roleId) {
            const res = await fetch(`/api/v1/governance/roles/${roleId}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                await Promise.all([this.loadMe(), this.loadGovernanceData()]);
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal mencabut jabatan.';
            }
        },

        async submitAssistedRegister() {
            if (!this.assistForm.phone && !this.assistForm.username) {
                this.toastType = 'error';
                this.toastMessage = 'Isi minimal Nomor WhatsApp atau Username untuk warga tersebut.';
                return;
            }

            if (!this.assistForm.is_owner && !this.assistForm.is_occupant) {
                this.toastType = 'error';
                this.toastMessage = 'Centang minimal satu peran: Pemilik Kavling atau Penghuni Kavling.';
                return;
            }

            const payload = {
                unit_code: this.assistForm.unit_code,
                name: this.assistForm.name,
                phone: this.assistForm.phone || null,
                username: this.assistForm.username || null,
                is_owner: Boolean(this.assistForm.is_owner),
                owner_role: this.assistForm.is_owner ? this.assistForm.owner_role : null,
                is_occupant: Boolean(this.assistForm.is_occupant),
                resident_role: this.assistForm.is_occupant ? this.assistForm.resident_role : null,
                nib_shm: this.assistForm.is_owner && (this.assistForm.nib_shm || '').trim() !== ''
                    ? this.assistForm.nib_shm.trim()
                    : null,
                password: this.assistForm.password
            };

            const res = await fetch('/api/v1/governance/assisted-register', {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.toastType = 'success';
                this.toastMessage = json.message;
                this.assistForm.unit_code = '';
                this.assistForm.name = '';
                this.assistForm.phone = '';
                this.assistForm.username = '';
                this.assistForm.nib_shm = '';
                this.assistForm.password = '';

                const afterRegisterTasks = [this.loadGovernanceData(), this.loadOccupancyRegistry()];
                if (this.user?.is_operator_aplikasi) {
                    afterRegisterTasks.push(fetch('/api/v1/admin/wa-contacts/reconcile', {
                        method: 'POST',
                        headers: this.headers()
                    }));
                }
                await Promise.all(afterRegisterTasks);
            } else {
                this.toastType = 'error';
                this.toastMessage = json.message || 'Gagal mendaftarkan tetangga.';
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