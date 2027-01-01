{{-- resources/views/pengurus/aset/index.blade.php --}}
@extends('layouts.pengurus')

@section('title', 'Rekap Aset Pengurus — PPMT')
@section('page_heading', 'Rekap Aset (/pengurus/aset)')

@section('content')
<div x-data="pengurusAssetsPage()" x-init="init()" class="max-w-6xl mx-auto space-y-5">

    {{-- Header Aksi Konteks --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] px-4 py-3.5 sm:px-5 shadow-2xs">
        <p class="text-xs sm:text-sm text-slate-600 dark:text-[#B5ADA0]">
            Sumber tabel <code class="text-xs font-mono">assets</code>: Aset Paguyuban, Aset Takmir, dan Aset Pihak Pengelola Utilitas (PDAM / PLN / WiFi).
        </p>

        <button type="button"
                @click="openForm = !openForm"
                class="px-3.5 py-1.5 text-xs font-bold rounded-xl bg-emerald-800 text-white hover:bg-emerald-900 transition cursor-pointer shrink-0">
            + Catat Aset
        </button>
    </div>

    {{-- Ringkasan 3 Ranah --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <button type="button" @click="activeDomain = 'paguyuban'"
            :class="activeDomain === 'paguyuban' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-slate-200 dark:border-[#38332C]'"
            class="text-left p-4 rounded-2xl border bg-white dark:bg-[#1D1B18] transition cursor-pointer">
            <div class="text-xs uppercase tracking-wider text-slate-500 dark:text-[#9E9587]">1. Aset Paguyuban</div>
            <div class="text-xl font-bold mt-1 text-slate-900 dark:text-[#F3EFE6]" x-text="paguyubanAssets.length + ' item'"></div>
            <div class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-1 font-mono tabular-nums" x-text="formatRupiah(sumValue(paguyubanAssets))"></div>
        </button>

        <button type="button" @click="activeDomain = 'takmir'"
            :class="activeDomain === 'takmir' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-slate-200 dark:border-[#38332C]'"
            class="text-left p-4 rounded-2xl border bg-white dark:bg-[#1D1B18] transition cursor-pointer">
            <div class="text-xs uppercase tracking-wider text-slate-500 dark:text-[#9E9587]">2. Aset Takmir</div>
            <div class="text-xl font-bold mt-1 text-slate-900 dark:text-[#F3EFE6]" x-text="takmirAssets.length + ' item'"></div>
            <div class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-1 font-mono tabular-nums" x-text="formatRupiah(sumValue(takmirAssets))"></div>
        </button>

        <button type="button" @click="activeDomain = 'utilitas'"
            :class="activeDomain === 'utilitas' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-slate-200 dark:border-[#38332C]'"
            class="text-left p-4 rounded-2xl border bg-white dark:bg-[#1D1B18] transition cursor-pointer">
            <div class="text-xs uppercase tracking-wider text-slate-500 dark:text-[#9E9587]">3. Pengelola Utilitas (PDAM/PLN/WiFi)</div>
            <div class="text-xl font-bold mt-1 text-slate-900 dark:text-[#F3EFE6]" x-text="utilityAssets.length + ' item'"></div>
            <div class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-1 font-mono tabular-nums" x-text="formatRupiah(sumValue(utilityAssets))"></div>
        </button>
    </div>

    {{-- Form Tambah Aset --}}
    <form x-show="openForm" x-cloak @submit.prevent="createAsset()"
        class="p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 shadow-2xs">
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kode Aset (Opsional)</label>
            <input type="text" x-model="form.asset_code" placeholder="AST-PAG-001"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nama Aset</label>
            <input type="text" x-model="form.name" required placeholder="Contoh: Meteran Induk / Karpet / Router"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Ranah / Kepemilikan</label>
            <select x-model="form.domain_choice"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
                <option value="paguyuban">Aset Paguyuban</option>
                <option value="fasum_psu">Aset Paguyuban (Fasum/PSU)</option>
                <option value="takmir">Aset Takmir (Mushola)</option>
                <option value="utilitas_pdam">Pengelola Utilitas — PDAM</option>
                <option value="utilitas_pln">Pengelola Utilitas — PLN</option>
                <option value="utilitas_wifi">Pengelola Utilitas — WiFi / ISP</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kategori</label>
            <select x-model="form.category"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
                <template x-for="(label, key) in options.category" :key="key">
                    <option :value="key" x-text="label"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Sumber Perolehan</label>
            <select x-model="form.acquisition_source"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
                <template x-for="(label, key) in options.acquisition" :key="key">
                    <option :value="key" x-text="label"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Kondisi</label>
            <select x-model="form.condition_status"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
                <template x-for="(label, key) in options.condition" :key="key">
                    <option :value="key" x-text="label"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Jumlah</label>
            <input type="number" min="1" x-model.number="form.quantity"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Nilai Taksiran (Rp)</label>
            <input type="number" min="0" x-model.number="form.estimated_value"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Tanggal Catat</label>
            <input type="date" x-model="form.recorded_at" required
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Penanggung Jawab (Manual)</label>
            <input type="text" x-model="form.custodian_name" placeholder="Nama pengurus / penanggung jawab"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Lokasi</label>
            <input type="text" x-model="form.location" placeholder="Pos Satpam / Mushola / Blok"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1">Keterangan / Detail</label>
            <input type="text" x-model="form.acquisition_detail" placeholder="No. pelanggan / merek / catatan"
                class="w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
        </div>
        <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-1">
            <button type="button" @click="openForm = false"
                class="px-3 py-1.5 text-xs font-bold rounded-xl border border-slate-300 dark:border-[#38332C] text-slate-700 dark:text-[#EAE4D7] cursor-pointer">
                Batal
            </button>
            <button type="submit" :disabled="saving"
                class="px-4 py-1.5 text-xs font-bold rounded-xl bg-slate-900 text-white dark:bg-[#F3EFE6] dark:text-[#1D1B18] cursor-pointer disabled:opacity-50">
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Aset'"></span>
            </button>
        </div>
    </form>

    {{-- Filter & Pencarian --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" @click="activeDomain = 'all'"
                :class="activeDomain === 'all' ? 'bg-slate-900 text-white dark:bg-[#F3EFE6] dark:text-[#1D1B18]' : 'bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]'"
                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">Semua</button>
            <button type="button" @click="activeDomain = 'paguyuban'"
                :class="activeDomain === 'paguyuban' ? 'bg-slate-900 text-white dark:bg-[#F3EFE6] dark:text-[#1D1B18]' : 'bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]'"
                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">Paguyuban</button>
            <button type="button" @click="activeDomain = 'takmir'"
                :class="activeDomain === 'takmir' ? 'bg-slate-900 text-white dark:bg-[#F3EFE6] dark:text-[#1D1B18]' : 'bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]'"
                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">Takmir</button>
            <button type="button" @click="activeDomain = 'utilitas'"
                :class="activeDomain === 'utilitas' ? 'bg-slate-900 text-white dark:bg-[#F3EFE6] dark:text-[#1D1B18]' : 'bg-white dark:bg-[#1D1B18] text-slate-700 dark:text-[#B5ADA0] border border-slate-200 dark:border-[#38332C]'"
                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">PDAM / PLN / WiFi</button>
        </div>

        <input type="search" x-model="search" placeholder="Cari nama, kode, lokasi, atau utilitas..."
            class="w-full sm:w-72 rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] px-3 py-1.5 text-sm text-slate-900 dark:text-[#F3EFE6]">
    </div>

    <p x-show="feedback" x-cloak x-text="feedback" class="text-sm font-medium text-emerald-700 dark:text-[#C5DC9E]"></p>
    <p x-show="errorMsg" x-cloak x-text="errorMsg" class="text-sm font-medium text-rose-600 dark:text-rose-400"></p>

    {{-- Tabel Data Sumber `assets` --}}
    <div class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] overflow-x-auto shadow-2xs">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 dark:border-[#38332C] bg-slate-50/80 dark:bg-[#26231F] text-xs uppercase text-slate-500 dark:text-[#B5ADA0]">
                    <th class="py-3 pl-4 pr-3">Kode</th>
                    <th class="py-3 px-3">Nama Aset</th>
                    <th class="py-3 px-3">Ranah</th>
                    <th class="py-3 px-3">Kategori</th>
                    <th class="py-3 px-3 text-right">Qty</th>
                    <th class="py-3 px-3 text-right">Nilai</th>
                    <th class="py-3 px-3">Kondisi</th>
                    <th class="py-3 px-3">Penanggung Jawab</th>
                    <th class="py-3 pl-3 pr-4">Lokasi &amp; Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                <template x-if="loading">
                    <tr>
                        <td colspan="9" class="py-8 text-center text-slate-500 dark:text-[#B5ADA0]">Memuat data aset...</td>
                    </tr>
                </template>
                <template x-if="!loading && filteredAssets.length === 0">
                    <tr>
                        <td colspan="9" class="py-8 text-center text-slate-500 dark:text-[#B5ADA0]">Belum ada data aset pada filter ini.</td>
                    </tr>
                </template>
                <template x-for="item in filteredAssets" :key="item.id">
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-[#26231F]/60">
                        <td class="py-3 pl-4 pr-3 font-mono text-xs text-slate-500 dark:text-[#9E9587]" x-text="item.asset_code || ('AST-' + item.id)"></td>
                        <td class="py-3 px-3 font-medium text-slate-900 dark:text-[#F3EFE6]" x-text="item.name"></td>
                        <td class="py-3 px-3 text-xs text-slate-700 dark:text-[#EAE4D7]" x-text="domainLabel(item)"></td>
                        <td class="py-3 px-3 text-xs text-slate-600 dark:text-[#B5ADA0]" x-text="item.category_label || item.category || '-'"></td>
                        <td class="py-3 px-3 text-right tabular-nums" x-text="item.quantity ?? 1"></td>
                        <td class="py-3 px-3 text-right tabular-nums font-mono" x-text="formatRupiah(item.estimated_value)"></td>
                        <td class="py-3 px-3 text-xs text-slate-700 dark:text-[#EAE4D7]" x-text="item.condition_label || item.condition_status || 'baik'"></td>
                        <td class="py-3 px-3 text-xs text-slate-600 dark:text-[#B5ADA0]" x-text="item.custodian_display || item.custodian_name || '-'"></td>
                        <td class="py-3 pl-3 pr-4 text-xs text-slate-600 dark:text-[#B5ADA0]"
                            x-text="[item.location, item.acquisition_detail || item.acquisition_label].filter(Boolean).join(' • ') || '-'"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function pengurusAssetsPage() {
        return {
            assets: [],
            options: {
                category: {
                    perlengkapan_ibadah: 'Perlengkapan Ibadah',
                    audio_elektronik: 'Audio & Elektronik',
                    alat_kerja: 'Alat & Perlengkapan',
                    bangunan_fasilitas: 'Bangunan & Fasilitas',
                    lainnya: 'Lainnya',
                },
                condition: {
                    baik: 'Baik',
                    perlu_perbaikan: 'Perlu Perbaikan',
                    rusak_berat: 'Rusak Berat',
                    tidak_terpakai: 'Tidak Terpakai',
                },
                acquisition: {
                    kotak_amal: 'Kotak Amal',
                    bantuan_pengembang: 'Bantuan Pengembang',
                    kas_paguyuban: 'Kas Paguyuban',
                    wakaf_hibah: 'Wakaf / Hibah',
                    iuran_khusus: 'Iuran Khusus',
                    lainnya: 'Lainnya',
                },
            },
            loading: false,
            saving: false,
            openForm: false,
            activeDomain: 'all',
            search: '',
            feedback: '',
            errorMsg: '',
            form: {
                asset_code: '',
                name: '',
                domain_choice: 'paguyuban',
                category: 'lainnya',
                acquisition_source: 'kas_paguyuban',
                condition_status: 'baik',
                quantity: 1,
                estimated_value: 0,
                recorded_at: new Date().toISOString().slice(0, 10),
                custodian_name: '',
                location: '',
                acquisition_detail: '',
            },

            async init() {
                await this.fetchAssets();
            },

            authHeaders() {
                const token = localStorage.getItem('ppmt_token');
                return {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    ...(token ? { 'Authorization': 'Bearer ' + token } : {}),
                };
            },

            isUtilityAsset(item) {
                const text = [
                    item.name,
                    item.acquisition_detail,
                    item.location,
                    item.notes,
                ].filter(Boolean).join(' ').toLowerCase();

                return text.includes('pdam') || text.includes('pln') || text.includes('wifi') || text.includes('utilitas');
            },

            domainKey(item) {
                if (item.ownership_type === 'mushola') return 'takmir';
                if (this.isUtilityAsset(item)) return 'utilitas';
                return 'paguyuban';
            },

            domainLabel(item) {
                const key = this.domainKey(item);
                if (key === 'takmir') return item.ownership_label || 'Aset Takmir';
                if (key === 'utilitas') return 'Pengelola Utilitas';
                return item.ownership_label || (item.ownership_type === 'fasum_psu' ? 'Paguyuban (Fasum/PSU)' : 'Aset Paguyuban');
            },

            get paguyubanAssets() {
                return this.assets.filter((i) => this.domainKey(i) === 'paguyuban');
            },

            get takmirAssets() {
                return this.assets.filter((i) => this.domainKey(i) === 'takmir');
            },

            get utilityAssets() {
                return this.assets.filter((i) => this.domainKey(i) === 'utilitas');
            },

            get filteredAssets() {
                const q = this.search.trim().toLowerCase();
                return this.assets.filter((item) => {
                    if (this.activeDomain !== 'all' && this.domainKey(item) !== this.activeDomain) {
                        return false;
                    }
                    if (!q) return true;
                    const hay = [
                        item.asset_code,
                        item.name,
                        item.category_label,
                        item.category,
                        item.custodian_display,
                        item.custodian_name,
                        item.location,
                        item.acquisition_detail,
                        item.acquisition_label,
                        item.notes,
                        this.domainLabel(item),
                    ].filter(Boolean).join(' ').toLowerCase();
                    return hay.includes(q);
                });
            },

            sumValue(list) {
                return list.reduce((acc, i) => acc + (Number(i.estimated_value || 0) * Number(i.quantity || 1)), 0);
            },

            formatRupiah(num) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0,
                }).format(Number(num || 0));
            },

            async fetchAssets() {
                this.loading = true;
                this.errorMsg = '';
                try {
                    const res = await fetch('/api/v1/assets', { headers: this.authHeaders() });
                    if (res.status === 401) {
                        localStorage.removeItem('ppmt_token');
                        window.location.href = '/';
                        return;
                    }
                    const json = await res.json();
                    if (!res.ok) {
                        this.errorMsg = json.message || 'Gagal memuat daftar aset.';
                        return;
                    }
                    this.assets = Array.isArray(json.data) ? json.data : [];
                    if (json.meta) {
                        if (json.meta.category_options) this.options.category = json.meta.category_options;
                        if (json.meta.condition_options) this.options.condition = json.meta.condition_options;
                        if (json.meta.acquisition_options) this.options.acquisition = json.meta.acquisition_options;
                    }
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat memuat aset.';
                } finally {
                    this.loading = false;
                }
            },

            async createAsset() {
                this.saving = true;
                this.feedback = '';
                this.errorMsg = '';

                const mapChoice = {
                    paguyuban: { ownership_type: 'paguyuban', prefix: null },
                    fasum_psu: { ownership_type: 'fasum_psu', prefix: null },
                    takmir: { ownership_type: 'mushola', prefix: null },
                    utilitas_pdam: { ownership_type: 'fasum_psu', prefix: 'Pengelola Utilitas: PDAM' },
                    utilitas_pln: { ownership_type: 'fasum_psu', prefix: 'Pengelola Utilitas: PLN' },
                    utilitas_wifi: { ownership_type: 'fasum_psu', prefix: 'Pengelola Utilitas: WiFi / ISP' },
                };

                const chosen = mapChoice[this.form.domain_choice] || mapChoice.paguyuban;
                const detailParts = [chosen.prefix, this.form.acquisition_detail?.trim()].filter(Boolean);

                try {
                    const res = await fetch('/api/v1/assets', {
                        method: 'POST',
                        headers: this.authHeaders(),
                        body: JSON.stringify({
                            asset_code: this.form.asset_code?.trim() || null,
                            name: this.form.name.trim(),
                            ownership_type: chosen.ownership_type,
                            category: this.form.category,
                            acquisition_source: this.form.acquisition_source,
                            acquisition_detail: detailParts.length ? detailParts.join(' — ') : null,
                            condition_status: this.form.condition_status,
                            quantity: this.form.quantity || 1,
                            estimated_value: this.form.estimated_value || 0,
                            recorded_at: this.form.recorded_at || new Date().toISOString().slice(0, 10),
                            custodian_name: this.form.custodian_name?.trim() || null,
                            location: this.form.location?.trim() || null,
                        }),
                    });
                    if (res.status === 401) {
                        localStorage.removeItem('ppmt_token');
                        window.location.href = '/';
                        return;
                    }
                    const json = await res.json();
                    if (!res.ok) {
                        this.errorMsg = json.message || 'Gagal menyimpan aset.';
                        return;
                    }
                    this.feedback = json.message || 'Aset berhasil dicatat.';
                    this.form.asset_code = '';
                    this.form.name = '';
                    this.form.custodian_name = '';
                    this.form.location = '';
                    this.form.acquisition_detail = '';
                    this.form.estimated_value = 0;
                    this.form.quantity = 1;
                    this.openForm = false;
                    await this.fetchAssets();
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat menyimpan aset.';
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
@endpush