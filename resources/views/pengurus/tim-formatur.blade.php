@extends('layouts.app')

@section('title', 'Susunan Tim Formatur — Panel Pengurus PPMT')
@section('subpage_title', 'Tim Formatur')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="timFormaturHub()" x-init="init()" class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-slate-500 border border-slate-200">
        Memuat susunan Tim Formatur PPMT...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Header Tim Formatur -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-emerald-800/80 text-emerald-200 text-[11px] font-bold">
                    <span>◆ Tim Formatur PPMT</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold">Struktur &amp; Susunan Tim Formatur</h1>
                <p class="text-xs text-emerald-200">
                    Dikelompokkan per <code class="px-1.5 py-0.5 rounded bg-emerald-900 text-emerald-100">role_code</code> berurutan sesuai <code class="px-1.5 py-0.5 rounded bg-emerald-900 text-emerald-100">governance_role_definitions.id</code>.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="toggleAllJobdesc()"
                        class="px-3.5 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-700 text-emerald-100 border border-emerald-700 text-xs font-bold transition cursor-pointer">
                    <span x-text="allJobdescOpen ? 'Sembunyikan Semua Jobdesc' : 'Lihat Semua Jobdesc'"></span>
                </button>
            </div>
        </section>

        <!-- Ringkasan -->
        <section class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Jabatan / Role</div>
                <div class="mt-1.5 text-2xl font-extrabold text-emerald-700" x-text="groups.length"></div>
                <div class="text-[11px] text-slate-500 mt-1">dikelompokkan per role_code</div>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Personel</div>
                <div class="mt-1.5 text-2xl font-extrabold text-slate-900" x-text="totalMandates"></div>
                <div class="text-[11px] text-slate-500 mt-1" x-text="totalActiveMandates + ' mandat aktif'"></div>
            </div>

            <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Urutan Struktur</div>
                <div class="mt-1.5 text-sm font-extrabold text-indigo-800">Urutan Definisi Role</div>
                <div class="text-[11px] text-slate-500 mt-1">berdasarkan governance_role_definitions.id</div>
            </div>
        </section>

        <!-- Daftar Card Per Role -->
        <div x-show="groups.length === 0"
             class="bg-white rounded-2xl p-8 text-center text-xs text-slate-500 border border-slate-200">
            Belum ada data pengurus dengan mandat <code class="px-1 py-0.5 rounded bg-slate-100">entity_type = 'formatur'</code>.
        </div>

        <div class="space-y-4">
            <template x-for="(group, gIdx) in groups" :key="group.role_code">
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                    <!-- Header Card Jabatan -->
                    <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-emerald-950 text-white text-xs font-bold flex items-center justify-center"
                                      x-text="gIdx + 1"></span>
                                <h2 class="text-sm sm:text-base font-extrabold text-slate-900" x-text="group.role_label"></h2>
                                <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-700 font-mono text-[11px]"
                                      x-text="group.role_code"></span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold"
                                      x-text="group.total_members + ' orang'"></span>
                            </div>
                        </div>

                        <!-- Kontrol Lihat Jobdesc / Permissions -->
                        <button type="button"
                                @click="toggleJobdesc(group.role_code)"
                                :class="isJobdescOpen(group.role_code)
                                    ? 'bg-emerald-700 text-white border-emerald-700'
                                    : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-xl border text-xs font-bold inline-flex items-center gap-1.5 self-start sm:self-center shrink-0 transition cursor-pointer">
                            <span>📋</span>
                            <span x-text="isJobdescOpen(group.role_code) ? 'Tutup Jobdesc' : 'Lihat Jobdesc (' + group.permissions.length + ')'"></span>
                        </button>
                    </div>

                    <!-- Panel Jobdesc / Permissions (Collapsible) -->
                    <div x-show="isJobdescOpen(group.role_code)"
                         x-transition
                         class="px-5 py-4 bg-emerald-50/60 border-b border-emerald-100 space-y-2">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-900">
                            Uraian Tugas / Jobdesc (Permissions)
                        </div>

                        <template x-if="group.permissions.length === 0">
                            <p class="text-xs text-slate-500 italic">Belum ada uraian jobdesc tercatat pada definisi jabatan ini.</p>
                        </template>

                        <ul x-show="group.permissions.length > 0" class="space-y-1.5 text-xs text-slate-800">
                            <template x-for="(perm, pIdx) in group.permissions" :key="pIdx">
                                <li class="flex items-start gap-2 leading-relaxed">
                                    <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-emerald-600 shrink-0"></span>
                                    <span x-text="perm"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- Daftar Nama Anggota dalam Card yang Sama -->
                    <div class="divide-y divide-slate-100">
                        <template x-for="(member, mIdx) in group.members" :key="member.id">
                            <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/60 transition">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-slate-400 w-5" x-text="(mIdx + 1) + '.'"></span>
                                    <span class="text-sm font-bold text-slate-900" x-text="member.member_name"></span>
                                    <span class="text-xs text-slate-500"
                                          x-text="'• ' + member.scope_type + (member.scope_value ? ' (' + member.scope_value + ')' : '')"></span>
                                </div>

                                <span :class="member.is_active ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                      class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold self-start sm:self-center shrink-0"
                                      x-text="member.is_active ? 'Aktif' : 'Nonaktif'">
                                </span>
                            </div>
                        </template>
                    </div>

                </section>
            </template>
        </div>

    </div>
</div>

@push('scripts')
<script>
function timFormaturHub() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        groups: @json($formaturGroups ?? []),
        totalMandates: @json($totalMandates ?? 0),
        totalActiveMandates: @json($totalActiveMandates ?? 0),
        openJobdescCodes: [],

        get allJobdescOpen() {
            return this.groups.length > 0 && this.openJobdescCodes.length === this.groups.length;
        },

        isJobdescOpen(roleCode) {
            return this.openJobdescCodes.includes(roleCode);
        },

        toggleJobdesc(roleCode) {
            if (this.isJobdescOpen(roleCode)) {
                this.openJobdescCodes = this.openJobdescCodes.filter(c => c !== roleCode);
            } else {
                this.openJobdescCodes.push(roleCode);
            }
        },

        toggleAllJobdesc() {
            if (this.allJobdescOpen) {
                this.openJobdescCodes = [];
            } else {
                this.openJobdescCodes = this.groups.map(g => g.role_code);
            }
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }

            try {
                const res = await fetch('/api/v1/me', {
                    headers: {
                        'Authorization': 'Bearer ' + this.token,
                        'Accept': 'application/json',
                    }
                });
                if (!res.ok) {
                    window.location.href = '/';
                    return;
                }
                const json = await res.json();
                this.user = json.data;

                if (!this.user?.has_admin_access) {
                    window.location.href = '/dashboard';
                    return;
                }
            } finally {
                this.loading = false;
            }
        }
    }
}
</script>
@endpush
@endsection