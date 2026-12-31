@extends('layouts.app')

@section('title', 'Demografi Warga & Kavling — Panel Pengurus PPMT')
@section('subpage_title', 'Demografi Kependudukan')
@section('subpage_back_url', '/pengurus/kependudukan')

@section('content')
<div x-data="ppmtDemographicsPanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat statistik demografi...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-5">

        <!-- Navigasi Halaman Kependudukan -->
        <div x-show="user?.is_global_governor" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            <a href="/pengurus/kependudukan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Buku Induk Kavling
            </a>
            <a href="/pengurus/kependudukan/pendaftaran-jabatan"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                Pendaftaran Tetangga &amp; Jabatan
            </a>
            <a href="/pengurus/kependudukan/demografi"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-slate-900 text-white transition">
                Demografi
            </a>
        </div>

        <!-- Filter Cakupan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="space-y-0.5">
                <h1 class="text-base sm:text-lg font-extrabold text-slate-900">Ringkasan Demografi Pengurus</h1>
                <p class="text-xs text-slate-500"
                   x-text="scopeIsCentral ? 'Cakupan seluruh kawasan Perumahan Pesona Mandiri.' : 'Cakupan terbatas sesuai wilayah tugas Anda.'"></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="filterBlock" @change="loadDemographics()" class="rounded-xl border-slate-300 text-xs sm:text-sm py-2">
                    <option value="">Semua Blok</option>
                    <option value="R">Blok R</option>
                    <option value="A">Blok A</option>
                    <option value="B">Blok B</option>
                    <option value="C">Blok C</option>
                    <option value="D">Blok D</option>
                </select>
                <select x-model="filterZone" @change="loadDemographics()" class="rounded-xl border-slate-300 text-xs sm:text-sm py-2">
                    <option value="">Semua Zona</option>
                    <option value="ZONA-1">ZONA-1</option>
                    <option value="ZONA-2">ZONA-2</option>
                    <option value="ZONA-3">ZONA-3</option>
                    <option value="ZONA-4">ZONA-4</option>
                </select>
                <button x-show="filterBlock || filterZone"
                        type="button"
                        @click="filterBlock = ''; filterZone = ''; loadDemographics();"
                        class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Reset
                </button>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Keterisian Kavling</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-slate-900" x-text="summary.occupancy_rate_pct + '%'"></span>
                    <span class="text-xs text-slate-500" x-text="summary.filled_units + '/' + summary.total_units + ' unit'"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Warga Unik Terdata</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-emerald-700" x-text="summary.unique_residents"></span>
                    <span class="text-xs text-slate-500" x-text="summary.occupants_unique + ' menghuni'"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Komposisi Gender</div>
                <div class="mt-1 flex items-center gap-3 text-sm font-extrabold">
                    <span class="text-sky-700" x-text="'♂ ' + gender.male"></span>
                    <span class="text-rose-600" x-text="'♀ ' + gender.female"></span>
                    <span class="text-slate-400 text-xs font-semibold" x-text="'? ' + gender.unknown"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akun Tanpa Kavling</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-amber-700" x-text="summary.unassigned_users ?? '-'"></span>
                    <span class="text-xs text-slate-500">akun</span>
                </div>
            </div>
        </div>

        <!-- GRAFIK PIRAMIDA PENDUDUK (USIA x GENDER) -->
        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Piramida Usia &amp; Jenis Kelamin</h2>
                    <p class="text-xs text-slate-500">Distribusi warga unik berdasarkan kelompok usia dan gender.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-bold">
                    <span class="inline-flex items-center gap-1.5 text-sky-700">
                        <span class="w-2.5 h-2.5 rounded-sm bg-sky-600"></span>
                        Laki-laki (<span x-text="pyramidTotals.male"></span>)
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-rose-600">
                        <span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span>
                        Perempuan (<span x-text="pyramidTotals.female"></span>)
                    </span>
                    <span x-show="pyramidTotals.unknownGender > 0" class="inline-flex items-center gap-1.5 text-slate-500">
                        <span class="w-2.5 h-2.5 rounded-sm bg-slate-300"></span>
                        Gender ? (<span x-text="pyramidTotals.unknownGender"></span>)
                    </span>
                </div>
            </div>

            <div class="space-y-2.5">
                <template x-for="row in pyramidRows" :key="row.key">
                    <div class="grid grid-cols-[1fr_5.5rem_1fr] sm:grid-cols-[1fr_7.5rem_1fr] items-center gap-2 sm:gap-3">
                        <!-- Sisi Kiri: Laki-laki -->
                        <div class="flex items-center justify-end gap-2">
                            <span class="text-[11px] font-mono font-bold text-sky-700 shrink-0" x-text="row.male"></span>
                            <div class="w-full h-6 bg-slate-100 rounded-l-lg overflow-hidden flex justify-end">
                                <div class="h-full bg-sky-600 rounded-l-lg transition-all duration-300"
                                     :style="'width: ' + pyramidBarPct(row.male) + '%'"
                                     :title="row.label + ' • Laki-laki: ' + row.male"></div>
                            </div>
                        </div>

                        <!-- Label Tengah: Rentang Usia -->
                        <div class="text-center">
                            <div class="text-[11px] sm:text-xs font-extrabold text-slate-800 leading-tight" x-text="row.shortLabel"></div>
                            <div class="text-[10px] text-slate-400 font-mono leading-tight"
                                 x-text="row.unknown > 0 ? ('? ' + row.unknown) : row.total + ' jiwa'"></div>
                        </div>

                        <!-- Sisi Kanan: Perempuan -->
                        <div class="flex items-center justify-start gap-2">
                            <div class="w-full h-6 bg-slate-100 rounded-r-lg overflow-hidden flex justify-start">
                                <div class="h-full bg-rose-500 rounded-r-lg transition-all duration-300"
                                     :style="'width: ' + pyramidBarPct(row.female) + '%'"
                                     :title="row.label + ' • Perempuan: ' + row.female"></div>
                            </div>
                            <span class="text-[11px] font-mono font-bold text-rose-600 shrink-0" x-text="row.female"></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Baris Usia Belum Diisi -->
            <div x-show="pyramidUnknownAge.total > 0"
                 class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-slate-600">
                    Tanggal lahir belum diisi:
                    <strong class="text-amber-700" x-text="pyramidUnknownAge.total"></strong> warga
                </span>
                <div class="flex items-center gap-3 font-mono text-[11px] font-bold">
                    <span class="text-sky-700" x-text="'♂ ' + pyramidUnknownAge.male"></span>
                    <span class="text-rose-600" x-text="'♀ ' + pyramidUnknownAge.female"></span>
                    <span class="text-slate-400" x-text="'? ' + pyramidUnknownAge.unknown"></span>
                </div>
            </div>
        </section>

        <!-- Rincian Status Hunian, Peran & Kelengkapan Data -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">Status Kavling &amp; Tipe</h2>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Terdata (Occupied)</span><span class="font-bold text-emerald-700" x-text="unitsByStatus.occupied"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Disewakan (Rented)</span><span class="font-bold text-sky-700" x-text="unitsByStatus.rented"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Pending</span><span class="font-bold text-amber-700" x-text="unitsByStatus.pending"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Belum Terdata</span><span class="font-bold text-slate-700" x-text="unitsByStatus.unclaimed"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">Rumah / Ruko / Fasum</span><span class="font-mono font-bold text-slate-800" x-text="unitsByType.rumah + ' / ' + unitsByType.ruko + ' / ' + unitsByType.fasum"></span></div>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">Peran &amp; Status Menghuni</h2>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Pemilik Unik</span><span class="font-bold text-slate-900" x-text="summary.owners_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Penyewa (is_occupant=1)</span><span class="font-bold text-slate-900" x-text="roles.tenant"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Anggota Keluarga / Lainnya</span><span class="font-bold text-slate-900" x-text="(roles.family_member + roles.co_resident + roles.caretaker)"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Tidak Menghuni (0)</span><span class="font-bold text-slate-700" x-text="occupantFlags.non_occupant"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">SHM Terverifikasi / Klaim</span><span class="font-mono font-bold text-emerald-700" x-text="ownership.verified_shm + ' / ' + ownership.unverified_claim"></span></div>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">Audit Kelengkapan Data</h2>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Gender Belum Diisi</span><span class="font-bold text-rose-700" x-text="quality.gender_missing_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Status Menghuni Belum Ditentukan</span><span class="font-bold text-amber-700" x-text="quality.occupant_unspecified_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100"><span class="text-slate-600">Klaim Pemilik Belum SHM</span><span class="font-bold text-amber-700" x-text="quality.unverified_owner_claims"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">Akun Terklaim / Terverifikasi</span><span class="font-mono font-bold text-slate-800" x-text="summary.claimed_residents + ' / ' + summary.verified_residents"></span></div>
                </div>
            </section>
        </div>

        <!-- Breakdown per Blok -->
        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Sebaran per Blok</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-4">Blok</th>
                            <th class="py-2.5 px-3">Unit</th>
                            <th class="py-2.5 px-3">Terisi / Sewa</th>
                            <th class="py-2.5 px-3">Kosong</th>
                            <th class="py-2.5 px-3">Warga Unik</th>
                            <th class="py-2.5 px-3">♂ / ♀ / ?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="row in byBlock" :key="'blk-' + row.key">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-mono font-bold text-slate-900" x-text="row.label"></td>
                                <td class="py-2.5 px-3 font-semibold" x-text="row.units_total"></td>
                                <td class="py-2.5 px-3 text-emerald-700 font-semibold" x-text="row.units_filled + ' / ' + row.units_rented"></td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="row.units_unclaimed"></td>
                                <td class="py-2.5 px-3 font-bold text-slate-900" x-text="row.unique_residents_count"></td>
                                <td class="py-2.5 px-3 font-mono text-xs" x-text="row.male_count + ' / ' + row.female_count + ' / ' + row.gender_missing_count"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Breakdown per Zona -->
        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Sebaran per Zona</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-4">Zona</th>
                            <th class="py-2.5 px-3">Unit</th>
                            <th class="py-2.5 px-3">Terisi / Sewa</th>
                            <th class="py-2.5 px-3">Kosong</th>
                            <th class="py-2.5 px-3">Warga Unik</th>
                            <th class="py-2.5 px-3">♂ / ♀ / ?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="row in byZone" :key="'zn-' + row.key">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-mono font-bold text-slate-900" x-text="row.label"></td>
                                <td class="py-2.5 px-3 font-semibold" x-text="row.units_total"></td>
                                <td class="py-2.5 px-3 text-emerald-700 font-semibold" x-text="row.units_filled + ' / ' + row.units_rented"></td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="row.units_unclaimed"></td>
                                <td class="py-2.5 px-3 font-bold text-slate-900" x-text="row.unique_residents_count"></td>
                                <td class="py-2.5 px-3 font-mono text-xs" x-text="row.male_count + ' / ' + row.female_count + ' / ' + row.gender_missing_count"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>

@push('scripts')
<script>
function ppmtDemographicsPanel() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        scopeIsCentral: false,
        filterBlock: '',
        filterZone: '',
        summary: {
            total_units: 0, filled_units: 0, occupancy_rate_pct: 0,
            unique_residents: 0, verified_residents: 0, claimed_residents: 0,
            owners_unique: 0, occupants_unique: 0, unassigned_users: null,
        },
        unitsByStatus: { occupied: 0, rented: 0, pending: 0, unclaimed: 0 },
        unitsByType: { rumah: 0, ruko: 0, fasum: 0 },
        gender: { male: 0, female: 0, unknown: 0 },
        ageGender: {
            balita_0_4:     { male: 0, female: 0, unknown: 0 },
            anak_5_11:      { male: 0, female: 0, unknown: 0 },
            remaja_12_17:   { male: 0, female: 0, unknown: 0 },
            dewasa_18_59:   { male: 0, female: 0, unknown: 0 },
            lansia_60_plus: { male: 0, female: 0, unknown: 0 },
            unknown:        { male: 0, female: 0, unknown: 0 },
        },
        occupantFlags: { occupant: 0, non_occupant: 0, unspecified: 0 },
        roles: { primary_owner: 0, co_owner: 0, primary_resident: 0, family_member: 0, co_resident: 0, tenant: 0, caretaker: 0 },
        ownership: { verified_shm: 0, unverified_claim: 0, none: 0 },
        quality: { gender_missing_unique: 0, occupant_unspecified_unique: 0, unclaimed_units: 0, pending_units: 0, unverified_owner_claims: 0 },
        byBlock: [],
        byZone: [],

        get pyramidRows() {
            const defs = [
                { key: 'lansia_60_plus', label: 'Lansia (60+ th)', shortLabel: '60+ th' },
                { key: 'dewasa_18_59',   label: 'Dewasa (18–59 th)', shortLabel: '18–59 th' },
                { key: 'remaja_12_17',   label: 'Remaja (12–17 th)', shortLabel: '12–17 th' },
                { key: 'anak_5_11',      label: 'Anak (5–11 th)', shortLabel: '5–11 th' },
                { key: 'balita_0_4',     label: 'Balita (0–4 th)', shortLabel: '0–4 th' },
            ];

            return defs.map(d => {
                const g = this.ageGender[d.key] || { male: 0, female: 0, unknown: 0 };
                const male = Number(g.male || 0);
                const female = Number(g.female || 0);
                const unknown = Number(g.unknown || 0);
                return {
                    ...d,
                    male,
                    female,
                    unknown,
                    total: male + female + unknown,
                };
            });
        },

        get pyramidUnknownAge() {
            const g = this.ageGender.unknown || { male: 0, female: 0, unknown: 0 };
            const male = Number(g.male || 0);
            const female = Number(g.female || 0);
            const unknown = Number(g.unknown || 0);
            return { male, female, unknown, total: male + female + unknown };
        },

        get pyramidMaxValue() {
            let max = 0;
            this.pyramidRows.forEach(r => {
                if (r.male > max) max = r.male;
                if (r.female > max) max = r.female;
            });
            return max > 0 ? max : 1;
        },

        get pyramidTotals() {
            let male = 0, female = 0, unknownGender = 0;
            this.pyramidRows.forEach(r => {
                male += r.male;
                female += r.female;
                unknownGender += r.unknown;
            });
            return { male, female, unknownGender };
        },

        pyramidBarPct(value) {
            const v = Number(value || 0);
            if (v <= 0) return 0;
            return Math.min(100, Math.round((v / this.pyramidMaxValue) * 100));
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            };
        },

        async init() {
            if (!this.token) { window.location.href = '/'; return; }
            const meRes = await fetch('/api/v1/me', { headers: this.headers() });
            if (!meRes.ok) { localStorage.removeItem('ppmt_token'); window.location.href = '/'; return; }
            this.user = (await meRes.json()).data;
            if (!this.user?.has_admin_access) { window.location.href = '/dashboard'; return; }
            await this.loadDemographics();
            this.loading = false;
        },

        async loadDemographics() {
            const params = new URLSearchParams();
            if (this.filterBlock) params.set('block', this.filterBlock);
            if (this.filterZone) params.set('zone', this.filterZone);
            const qs = params.toString() ? '?' + params.toString() : '';

            const res = await fetch('/api/v1/governance/demographics' + qs, { headers: this.headers() });
            if (!res.ok) return;
            const d = (await res.json()).data || {};
            this.scopeIsCentral = Boolean(d.scope_is_central);
            this.summary = Object.assign(this.summary, d.summary || {});
            this.unitsByStatus = Object.assign(this.unitsByStatus, d.units_by_status || {});
            this.unitsByType = Object.assign(this.unitsByType, d.units_by_type || {});
            this.gender = Object.assign(this.gender, d.gender_unique || {});
            this.ageGender = Object.assign({
                balita_0_4:     { male: 0, female: 0, unknown: 0 },
                anak_5_11:      { male: 0, female: 0, unknown: 0 },
                remaja_12_17:   { male: 0, female: 0, unknown: 0 },
                dewasa_18_59:   { male: 0, female: 0, unknown: 0 },
                lansia_60_plus: { male: 0, female: 0, unknown: 0 },
                unknown:        { male: 0, female: 0, unknown: 0 },
            }, d.age_gender_unique || {});
            this.occupantFlags = Object.assign(this.occupantFlags, d.occupant_flags || {});
            this.roles = Object.assign(this.roles, d.roles || {});
            this.ownership = Object.assign(this.ownership, d.ownership_verification || {});
            this.quality = Object.assign(this.quality, d.data_quality || {});
            this.byBlock = d.by_block || [];
            this.byZone = d.by_zone || [];
        },
    };
}
</script>
@endpush
@endsection