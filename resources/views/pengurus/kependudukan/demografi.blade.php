@extends('layouts.pengurus')

@section('title', 'Demografi Warga & Kavling — Panel Pengurus PPMT')
@section('page_heading', 'Demografi Kependudukan')

@section('content')
<div x-data="ppmtDemographicsPanel()" x-init="init()" class="max-w-7xl mx-auto space-y-5">

    <div x-show="loading" class="bg-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200 dark:border-[#38332C]">
        Memuat statistik demografi...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-5">

        <!-- Filter Cakupan -->
        <div class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="space-y-0.5">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-[#F3EFE6]">Ringkasan Demografi Pengurus</h2>
                <p class="text-xs text-slate-500 dark:text-[#B5ADA0]"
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
            <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Keterisian Kavling</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-slate-900 dark:text-[#F3EFE6]" x-text="summary.occupancy_rate_pct + '%'"></span>
                    <span class="text-xs text-slate-500" x-text="summary.filled_units + '/' + summary.total_units + ' unit'"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Warga Unik Terdata</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-400" x-text="summary.unique_residents"></span>
                    <span class="text-xs text-slate-500" x-text="summary.occupants_unique + ' menghuni'"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Komposisi Gender</div>
                <div class="mt-1 flex items-center gap-3 text-sm font-extrabold">
                    <span class="text-sky-700" x-text="'♂ ' + gender.male"></span>
                    <span class="text-rose-600" x-text="'♀ ' + gender.female"></span>
                    <span class="text-slate-400 text-xs font-semibold" x-text="'? ' + gender.unknown"></span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">Akun Tanpa Kavling</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-extrabold text-amber-700 dark:text-amber-400" x-text="summary.unassigned_users ?? '-'"></span>
                    <span class="text-xs text-slate-500">akun</span>
                </div>
            </div>
        </div>

        <!-- GRAFIK DEMOGRAFI (3 MODE: PIRAMIDA 5-TAHUNAN, KESEHATAN, GENERASI BPS) -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 sm:p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-[#322E28] pb-3">
                <div class="space-y-1">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]" x-text="activeChartMeta.title"></h3>
                    <p class="text-xs text-slate-500" x-text="activeChartMeta.subtitle"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-[#26231F] p-1 text-xs font-bold">
                        <button type="button"
                                @click="chartMode = 'pyramid'"
                                :class="chartMode === 'pyramid' ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs' : 'text-slate-600 dark:text-[#B5ADA0]'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Piramida (5 Th)
                        </button>
                        <button type="button"
                                @click="chartMode = 'health'"
                                :class="chartMode === 'health' ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs' : 'text-slate-600 dark:text-[#B5ADA0]'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Kesehatan
                        </button>
                        <button type="button"
                                @click="chartMode = 'generation'"
                                :class="chartMode === 'generation' ? 'bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] shadow-2xs' : 'text-slate-600 dark:text-[#B5ADA0]'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Generasi (BPS)
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5 text-sky-700">
                    <span class="w-2.5 h-2.5 rounded-sm bg-sky-600"></span>
                    Laki-laki (<span x-text="activeTotals.male"></span>)
                </span>
                <span class="inline-flex items-center gap-1.5 text-rose-600">
                    <span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span>
                    Perempuan (<span x-text="activeTotals.female"></span>)
                </span>
                <span x-show="activeTotals.unknownGender > 0" class="inline-flex items-center gap-1.5 text-slate-500">
                    <span class="w-2.5 h-2.5 rounded-sm bg-slate-300"></span>
                    Gender ? (<span x-text="activeTotals.unknownGender"></span>)
                </span>
            </div>

            <div class="space-y-2">
                <template x-for="row in activeRows" :key="chartMode + '-' + row.key">
                    <div class="grid grid-cols-[1fr_7.5rem_1fr] sm:grid-cols-[1fr_10.5rem_1fr] items-center gap-2 sm:gap-3">
                        <div class="flex items-center justify-end gap-2">
                            <span class="text-[11px] font-mono font-bold text-sky-700 shrink-0" x-text="row.male"></span>
                            <div class="w-full h-6 bg-slate-100 rounded-l-lg overflow-hidden flex justify-end">
                                <div class="h-full bg-sky-600 rounded-l-lg transition-all duration-300"
                                     :style="'width: ' + activeBarPct(row.male) + '%'"
                                     :title="row.label + ' • Laki-laki: ' + row.male"></div>
                            </div>
                        </div>

                        <div class="text-center">
                            <div class="text-[11px] sm:text-xs font-extrabold text-slate-800 dark:text-[#F3EFE6] leading-tight" x-text="row.shortLabel"></div>
                            <div class="text-[10px] text-slate-400 font-mono leading-tight"
                                 x-text="row.unknown > 0 ? (row.total + ' jiwa (? ' + row.unknown + ')') : (row.total + ' jiwa')"></div>
                        </div>

                        <div class="flex items-center justify-start gap-2">
                            <div class="w-full h-6 bg-slate-100 rounded-r-lg overflow-hidden flex justify-start">
                                <div class="h-full bg-rose-500 rounded-r-lg transition-all duration-300"
                                     :style="'width: ' + activeBarPct(row.female) + '%'"
                                     :title="row.label + ' • Perempuan: ' + row.female"></div>
                            </div>
                            <span class="text-[11px] font-mono font-bold text-rose-600 shrink-0" x-text="row.female"></span>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="chartMode === 'health'"
                 class="pt-2 text-[11px] text-amber-700 dark:text-amber-400 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/70 dark:border-amber-900/40 rounded-xl px-3 py-2">
                Catatan program kesehatan: kategori <strong>Batita (0–2 th)</strong> juga tercakup dalam <strong>Balita (0–4 th)</strong>, sehingga total baris di mode ini tidak dijumlahkan lintas kategori.
            </div>

            <div x-show="activeUnknownAge.total > 0"
                 class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-slate-600">
                    Tanggal lahir belum diisi:
                    <strong class="text-amber-700" x-text="activeUnknownAge.total"></strong> warga
                </span>
                <div class="flex items-center gap-3 font-mono text-[11px] font-bold">
                    <span class="text-sky-700" x-text="'♂ ' + activeUnknownAge.male"></span>
                    <span class="text-rose-600" x-text="'♀ ' + activeUnknownAge.female"></span>
                    <span class="text-slate-400" x-text="'? ' + activeUnknownAge.unknown"></span>
                </div>
            </div>
        </section>

        <!-- Rincian Status Hunian, Peran & Kelengkapan Data -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">Status Kavling &amp; Tipe</h3>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Terdata (Occupied)</span><span class="font-bold text-emerald-700" x-text="unitsByStatus.occupied"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Disewakan (Rented)</span><span class="font-bold text-sky-700" x-text="unitsByStatus.rented"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Pending</span><span class="font-bold text-amber-700" x-text="unitsByStatus.pending"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Belum Terdata</span><span class="font-bold" x-text="unitsByStatus.unclaimed"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">Rumah / Ruko / Fasum</span><span class="font-mono font-bold" x-text="unitsByType.rumah + ' / ' + unitsByType.ruko + ' / ' + unitsByType.fasum"></span></div>
                </div>
            </section>

            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">Peran &amp; Status Menghuni</h3>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Pemilik Unik</span><span class="font-bold" x-text="summary.owners_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Penyewa (is_occupant=1)</span><span class="font-bold" x-text="roles.tenant"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Anggota Keluarga / Lainnya</span><span class="font-bold" x-text="(roles.family_member + roles.co_resident + roles.caretaker)"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Tidak Menghuni (0)</span><span class="font-bold" x-text="occupantFlags.non_occupant"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">SHM Terverifikasi / Klaim</span><span class="font-mono font-bold text-emerald-700" x-text="ownership.verified_shm + ' / ' + ownership.unverified_claim"></span></div>
                </div>
            </section>

            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6]">Audit Kelengkapan Data</h3>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Gender Belum Diisi</span><span class="font-bold text-rose-700" x-text="quality.gender_missing_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Status Menghuni Belum Ditentukan</span><span class="font-bold text-amber-700" x-text="quality.occupant_unspecified_unique"></span></div>
                    <div class="flex justify-between py-1 border-b border-slate-100 dark:border-[#322E28]"><span class="text-slate-600 dark:text-[#B5ADA0]">Klaim Pemilik Belum SHM</span><span class="font-bold text-amber-700" x-text="quality.unverified_owner_claims"></span></div>
                    <div class="flex justify-between pt-1"><span class="text-slate-500">Akun Terklaim / Terverifikasi</span><span class="font-mono font-bold" x-text="summary.claimed_residents + ' / ' + summary.verified_residents"></span></div>
                </div>
            </section>
        </div>

        <!-- Breakdown per Blok -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]">
                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Sebaran per Blok</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-4">Blok</th>
                            <th class="py-2.5 px-3">Unit</th>
                            <th class="py-2.5 px-3">Terisi / Sewa</th>
                            <th class="py-2.5 px-3">Kosong</th>
                            <th class="py-2.5 px-3">Warga Unik</th>
                            <th class="py-2.5 px-3">♂ / ♀ / ?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="row in byBlock" :key="'blk-' + row.key">
                            <tr class="hover:bg-slate-50 dark:hover:bg-[#26231F]/60">
                                <td class="py-2.5 px-4 font-mono font-bold" x-text="row.label"></td>
                                <td class="py-2.5 px-3 font-semibold" x-text="row.units_total"></td>
                                <td class="py-2.5 px-3 text-emerald-700 font-semibold" x-text="row.units_filled + ' / ' + row.units_rented"></td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="row.units_unclaimed"></td>
                                <td class="py-2.5 px-3 font-bold" x-text="row.unique_residents_count"></td>
                                <td class="py-2.5 px-3 font-mono text-xs" x-text="row.male_count + ' / ' + row.female_count + ' / ' + row.gender_missing_count"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Breakdown per Zona -->
        <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 dark:border-[#38332C] bg-slate-50/70 dark:bg-[#26231F]">
                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-[#F3EFE6]">Sebaran per Zona</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-[#38332C] bg-slate-50 dark:bg-[#26231F] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-4">Zona</th>
                            <th class="py-2.5 px-3">Unit</th>
                            <th class="py-2.5 px-3">Terisi / Sewa</th>
                            <th class="py-2.5 px-3">Kosong</th>
                            <th class="py-2.5 px-3">Warga Unik</th>
                            <th class="py-2.5 px-3">♂ / ♀ / ?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                        <template x-for="row in byZone" :key="'zn-' + row.key">
                            <tr class="hover:bg-slate-50 dark:hover:bg-[#26231F]/60">
                                <td class="py-2.5 px-4 font-mono font-bold" x-text="row.label"></td>
                                <td class="py-2.5 px-3 font-semibold" x-text="row.units_total"></td>
                                <td class="py-2.5 px-3 text-emerald-700 font-semibold" x-text="row.units_filled + ' / ' + row.units_rented"></td>
                                <td class="py-2.5 px-3 text-slate-600" x-text="row.units_unclaimed"></td>
                                <td class="py-2.5 px-3 font-bold" x-text="row.unique_residents_count"></td>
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
    const zeroBucket = () => ({ male: 0, female: 0, unknown: 0 });
    const mapBuckets = (raw, keys) => {
        const out = {};
        keys.forEach(k => {
            const r = (raw && raw[k]) || {};
            out[k] = { male: Number(r.male || 0), female: Number(r.female || 0), unknown: Number(r.unknown || 0) };
        });
        return out;
    };

    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        chartMode: 'pyramid',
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
        gender: zeroBucket(),
        pyramid5Yr: {},
        healthGroups: {},
        generationsBps: {},
        occupantFlags: { occupant: 0, non_occupant: 0, unspecified: 0 },
        roles: { primary_owner: 0, co_owner: 0, primary_resident: 0, family_member: 0, co_resident: 0, tenant: 0, caretaker: 0 },
        ownership: { verified_shm: 0, unverified_claim: 0, none: 0 },
        quality: { gender_missing_unique: 0, occupant_unspecified_unique: 0, unclaimed_units: 0, pending_units: 0, unverified_owner_claims: 0 },
        byBlock: [],
        byZone: [],

        get activeChartMeta() {
            if (this.chartMode === 'health') {
                return {
                    title: 'Kelompok Umur Program Kesehatan',
                    subtitle: 'Pemetaan warga unik untuk posyandu, imunisasi, remaja, usia produktif, dan lansia.',
                };
            }
            if (this.chartMode === 'generation') {
                return {
                    title: 'Distribusi Generasi (Standar BPS 2020)',
                    subtitle: 'Acuan komunikasi, kanal sosialisasi, dan kebijakan warga berdasarkan tahun lahir.',
                };
            }
            return {
                title: 'Piramida Penduduk (Interval 5 Tahunan)',
                subtitle: 'Distribusi warga unik berdasarkan kelompok usia 5-tahunan dan jenis kelamin.',
            };
        },

        get activeRows() {
            if (this.chartMode === 'health') {
                const defs = [
                    { key: 'lansia_60_plus', shortLabel: 'Lansia (60+)' },
                    { key: 'dewasa_18_59',   shortLabel: 'Dewasa (18–59)' },
                    { key: 'remaja_12_17',   shortLabel: 'Remaja (12–17)' },
                    { key: 'anak_5_11',      shortLabel: 'Anak (5–11)' },
                    { key: 'balita_0_4',     shortLabel: 'Balita (0–4)' },
                    { key: 'batita_0_2',     shortLabel: 'Batita (0–2)' },
                ];
                return defs.map(d => {
                    const g = this.healthGroups[d.key] || zeroBucket();
                    const male = Number(g.male || 0), female = Number(g.female || 0), unknown = Number(g.unknown || 0);
                    return { ...d, label: d.shortLabel, male, female, unknown, total: male + female + unknown };
                });
            }

            if (this.chartMode === 'generation') {
                const defs = [
                    { key: 'pre_boomer',  shortLabel: 'Pre-Boomer (<=45)' },
                    { key: 'baby_boomer', shortLabel: 'Baby Boomer (46–64)' },
                    { key: 'gen_x',       shortLabel: 'Gen X (65–80)' },
                    { key: 'milenial',    shortLabel: 'Milenial (81–96)' },
                    { key: 'gen_z',       shortLabel: 'Gen Z (97–12)' },
                    { key: 'post_gen_z',  shortLabel: 'Post Gen Z (13+)' },
                ];
                return defs.map(d => {
                    const g = this.generationsBps[d.key] || zeroBucket();
                    const male = Number(g.male || 0), female = Number(g.female || 0), unknown = Number(g.unknown || 0);
                    return { ...d, label: d.shortLabel, male, female, unknown, total: male + female + unknown };
                });
            }

            const defs = [
                { key: '75_plus', shortLabel: '75+ th' },
                { key: '70_74',   shortLabel: '70–74 th' },
                { key: '65_69',   shortLabel: '65–69 th' },
                { key: '60_64',   shortLabel: '60–64 th' },
                { key: '55_59',   shortLabel: '55–59 th' },
                { key: '50_54',   shortLabel: '50–54 th' },
                { key: '45_49',   shortLabel: '45–49 th' },
                { key: '40_44',   shortLabel: '40–44 th' },
                { key: '35_39',   shortLabel: '35–39 th' },
                { key: '30_34',   shortLabel: '30–34 th' },
                { key: '25_29',   shortLabel: '25–29 th' },
                { key: '20_24',   shortLabel: '20–24 th' },
                { key: '15_19',   shortLabel: '15–19 th' },
                { key: '10_14',   shortLabel: '10–14 th' },
                { key: '5_9',     shortLabel: '5–9 th' },
                { key: '0_4',     shortLabel: '0–4 th' },
            ];
            return defs.map(d => {
                const g = this.pyramid5Yr[d.key] || zeroBucket();
                const male = Number(g.male || 0), female = Number(g.female || 0), unknown = Number(g.unknown || 0);
                return { ...d, label: d.shortLabel, male, female, unknown, total: male + female + unknown };
            });
        },

        get activeUnknownAge() {
            const source = this.chartMode === 'health'
                ? this.healthGroups
                : (this.chartMode === 'generation' ? this.generationsBps : this.pyramid5Yr);
            const g = (source && source.unknown) || zeroBucket();
            const male = Number(g.male || 0), female = Number(g.female || 0), unknown = Number(g.unknown || 0);
            return { male, female, unknown, total: male + female + unknown };
        },

        get activeMaxValue() {
            let max = 0;
            this.activeRows.forEach(r => { if (r.male > max) max = r.male; if (r.female > max) max = r.female; });
            return max > 0 ? max : 1;
        },

        get activeTotals() {
            if (this.chartMode === 'health') {
                let male = 0, female = 0, unknownGender = 0;
                const base = ['lansia_60_plus', 'dewasa_18_59', 'remaja_12_17', 'anak_5_11', 'balita_0_4'];
                base.forEach(k => {
                    const g = this.healthGroups[k] || zeroBucket();
                    male += Number(g.male || 0);
                    female += Number(g.female || 0);
                    unknownGender += Number(g.unknown || 0);
                });
                return { male, female, unknownGender };
            }

            let male = 0, female = 0, unknownGender = 0;
            this.activeRows.forEach(r => { male += r.male; female += r.female; unknownGender += r.unknown; });
            return { male, female, unknownGender };
        },

        activeBarPct(value) {
            const v = Number(value || 0);
            return v <= 0 ? 0 : Math.min(100, Math.round((v / this.activeMaxValue) * 100));
        },

        headers() {
            return { 'Authorization': 'Bearer ' + this.token, 'Content-Type': 'application/json', 'Accept': 'application/json' };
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
            this.gender = Object.assign(zeroBucket(), d.gender_unique || {});
            this.pyramid5Yr = mapBuckets(d.pyramid_5yr, [
                '0_4', '5_9', '10_14', '15_19', '20_24', '25_29', '30_34',
                '35_39', '40_44', '45_49', '50_54', '55_59', '60_64', '65_69',
                '70_74', '75_plus', 'unknown',
            ]);
            this.healthGroups = mapBuckets(d.health_groups, [
                'batita_0_2', 'balita_0_4', 'anak_5_11', 'remaja_12_17',
                'dewasa_18_59', 'lansia_60_plus', 'unknown',
            ]);
            this.generationsBps = mapBuckets(d.generations_bps, [
                'pre_boomer', 'baby_boomer', 'gen_x', 'milenial',
                'gen_z', 'post_gen_z', 'unknown',
            ]);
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