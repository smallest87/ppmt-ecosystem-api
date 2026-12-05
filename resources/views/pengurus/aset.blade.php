<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Aset Pengurus — PPMT</title>
    <script>
        (function () {
            const saved = localStorage.getItem('ppmt_theme_mode');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-stone-900 dark:bg-stone-950 dark:text-stone-100 antialiased" x-data="pengurusAssetsPage()" x-init="init()">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 dark:border-stone-800 pb-5">
            <div>
                <a href="{{ route('pengurus.index') }}" class="text-xs font-medium text-stone-500 hover:text-stone-800 dark:hover:text-stone-200">
                    ← Kembali ke Panel Pengurus
                </a>
                <h1 class="text-2xl font-bold tracking-tight mt-1">Rekap Aset (/pengurus/aset)</h1>
                <p class="text-sm text-stone-600 dark:text-stone-400 mt-0.5">
                    Sumber tabel <code class="text-xs">assets</code>: Aset Paguyuban, Aset Takmir, dan Aset Pihak Pengelola Utilitas (PDAM / PLN / WiFi).
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="toggleTheme()"
                    class="px-3 py-1.5 text-xs font-medium rounded-lg border border-stone-300 dark:border-stone-700 hover:bg-stone-100 dark:hover:bg-stone-800">
                    Tema
                </button>
                <button type="button" @click="openForm = !openForm"
                    class="px-3.5 py-1.5 text-xs font-semibold rounded-lg bg-emerald-700 text-white hover:bg-emerald-800">
                    + Catat Aset
                </button>
            </div>
        </div>

        {{-- Ringkasan 3 Ranah --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
            <button type="button" @click="activeDomain = 'paguyuban'"
                :class="activeDomain === 'paguyuban' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-stone-200 dark:border-stone-800'"
                class="text-left p-4 rounded-xl border bg-white dark:bg-stone-900 transition">
                <div class="text-xs uppercase tracking-wider text-stone-500">1. Aset Paguyuban</div>
                <div class="text-xl font-bold mt-1" x-text="paguyubanAssets.length + ' item'"></div>
                <div class="text-xs text-stone-500 mt-1" x-text="formatRupiah(sumValue(paguyubanAssets))"></div>
            </button>

            <button type="button" @click="activeDomain = 'takmir'"
                :class="activeDomain === 'takmir' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-stone-200 dark:border-stone-800'"
                class="text-left p-4 rounded-xl border bg-white dark:bg-stone-900 transition">
                <div class="text-xs uppercase tracking-wider text-stone-500">2. Aset Takmir</div>
                <div class="text-xl font-bold mt-1" x-text="takmirAssets.length + ' item'"></div>
                <div class="text-xs text-stone-500 mt-1" x-text="formatRupiah(sumValue(takmirAssets))"></div>
            </button>

            <button type="button" @click="activeDomain = 'utilitas'"
                :class="activeDomain === 'utilitas' ? 'border-emerald-600 ring-1 ring-emerald-600' : 'border-stone-200 dark:border-stone-800'"
                class="text-left p-4 rounded-xl border bg-white dark:bg-stone-900 transition">
                <div class="text-xs uppercase tracking-wider text-stone-500">3. Pengelola Utilitas (PDAM/PLN/WiFi)</div>
                <div class="text-xl font-bold mt-1" x-text="utilityAssets.length + ' item'"></div>
                <div class="text-xs text-stone-500 mt-1" x-text="formatRupiah(sumValue(utilityAssets))"></div>
            </button>
        </div>

        {{-- Form Tambah Aset --}}
        <form x-show="openForm" x-cloak @submit.prevent="createAsset()"
            class="mt-6 p-4 rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-medium mb-1">Kode Aset (Opsional)</label>
                <input type="text" x-model="form.asset_code" placeholder="AST-PAG-001"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Nama Aset</label>
                <input type="text" x-model="form.name" required placeholder="Contoh: Meteran Induk / Karpet / Router"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Ranah / Kepemilikan</label>
                <select x-model="form.domain_choice"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-3 py-1.5 text-sm">
                    <option value="paguyuban">Aset Paguyuban</option>
                    <option value="fasum_psu">Aset Paguyuban (Fasum/PSU)</option>
                    <option value="takmir">Aset Takmir (Mushola)</option>
                    <option value="utilitas_pdam">Pengelola Utilitas — PDAM</option>
                    <option value="utilitas_pln">Pengelola Utilitas — PLN</option>
                    <option value="utilitas_wifi">Pengelola Utilitas — WiFi / ISP</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Kategori</label>
                <select x-model="form.category"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-3 py-1.5 text-sm">
                    <template x-for="(label, key) in options.category" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Sumber Perolehan</label>
                <select x-model="form.acquisition_source"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-3 py-1.5 text-sm">
                    <template x-for="(label, key) in options.acquisition" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Kondisi</label>
                <select x-model="form.condition_status"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-3 py-1.5 text-sm">
                    <template x-for="(label, key) in options.condition" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Jumlah</label>
                <input type="number" min="1" x-model.number="form.quantity"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Nilai Taksiran (Rp)</label>
                <input type="number" min="0" x-model.number="form.estimated_value"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Tanggal Catat</label>
                <input type="date" x-model="form.recorded_at" required
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Penanggung Jawab (Manual)</label>
                <input type="text" x-model="form.custodian_name" placeholder="Nama pengurus / penanggung jawab"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Lokasi</label>
                <input type="text" x-model="form.location" placeholder="Pos Satpam / Mushola / Blok"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Keterangan / Detail</label>
                <input type="text" x-model="form.acquisition_detail" placeholder="No. pelanggan / merek / catatan"
                    class="w-full rounded-lg border border-stone-300 dark:border-stone-700 bg-transparent px-3 py-1.5 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-1">
                <button type="button" @click="openForm = false"
                    class="px-3 py-1.5 text-xs font-medium rounded-lg border border-stone-300 dark:border-stone-700">
                    Batal
                </button>
                <button type="submit" :disabled="saving"
                    class="px-4 py-1.5 text-xs font-semibold rounded-lg bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Aset'"></span>
                </button>
            </div>
        </form>

        {{-- Filter & Pencarian --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mt-6">
            <div class="flex items-center gap-1.5 text-xs">
                <button type="button" @click="activeDomain = 'all'"
                    :class="activeDomain === 'all' ? 'bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900' : 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300'"
                    class="px-3 py-1.5 rounded-lg font-medium">Semua</button>
                <button type="button" @click="activeDomain = 'paguyuban'"
                    :class="activeDomain === 'paguyuban' ? 'bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900' : 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300'"
                    class="px-3 py-1.5 rounded-lg font-medium">Paguyuban</button>
                <button type="button" @click="activeDomain = 'takmir'"
                    :class="activeDomain === 'takmir' ? 'bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900' : 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300'"
                    class="px-3 py-1.5 rounded-lg font-medium">Takmir</button>
                <button type="button" @click="activeDomain = 'utilitas'"
                    :class="activeDomain === 'utilitas' ? 'bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900' : 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300'"
                    class="px-3 py-1.5 rounded-lg font-medium">PDAM / PLN / WiFi</button>
            </div>

            <input type="search" x-model="search" placeholder="Cari nama, kode, lokasi, atau utilitas..."
                class="w-full sm:w-72 rounded-lg border border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 px-3 py-1.5 text-sm">
        </div>

        <p x-show="feedback" x-text="feedback" class="mt-3 text-sm text-emerald-700 dark:text-emerald-400"></p>
        <p x-show="errorMsg" x-text="errorMsg" class="mt-3 text-sm text-rose-600 dark:text-rose-400"></p>

        {{-- Tabel Data Sumber `assets` --}}
        <div class="mt-4 overflow-x-auto border-t border-b border-stone-200 dark:border-stone-800">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-stone-200 dark:border-stone-800 text-xs uppercase text-stone-500">
                        <th class="py-3 pr-4">Kode</th>
                        <th class="py-3 px-4">Nama Aset</th>
                        <th class="py-3 px-4">Ranah</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right">Qty</th>
                        <th class="py-3 px-4 text-right">Nilai</th>
                        <th class="py-3 px-4">Kondisi</th>
                        <th class="py-3 px-4">Penanggung Jawab</th>
                        <th class="py-3 pl-4">Lokasi & Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 dark:divide-stone-800/70">
                    <template x-if="loading">
                        <tr>
                            <td colspan="9" class="py-8 text-center text-stone-500">Memuat data aset...</td>
                        </tr>
                    </template>
                    <template x-if="!loading && filteredAssets.length === 0">
                        <tr>
                            <td colspan="9" class="py-8 text-center text-stone-500">Belum ada data aset pada filter ini.</td>
                        </tr>
                    </template>
                    <template x-for="item in filteredAssets" :key="item.id">
                        <tr class="hover:bg-stone-50/80 dark:hover:bg-stone-900/60">
                            <td class="py-3 pr-4 font-mono text-xs text-stone-500" x-text="item.asset_code || ('AST-' + item.id)"></td>
                            <td class="py-3 px-4 font-medium" x-text="item.name"></td>
                            <td class="py-3 px-4 text-xs" x-text="domainLabel(item)"></td>
                            <td class="py-3 px-4 text-xs text-stone-600 dark:text-stone-400" x-text="item.category_label || item.category || '-'"></td>
                            <td class="py-3 px-4 text-right tabular-nums" x-text="item.quantity ?? 1"></td>
                            <td class="py-3 px-4 text-right tabular-nums" x-text="formatRupiah(item.estimated_value)"></td>
                            <td class="py-3 px-4 text-xs" x-text="item.condition_label || item.condition_status || 'baik'"></td>
                            <td class="py-3 px-4 text-xs text-stone-600 dark:text-stone-400" x-text="item.custodian_display || item.custodian_name || '-'"></td>
                            <td class="py-3 pl-4 text-xs text-stone-600 dark:text-stone-400"
                                x-text="[item.location, item.acquisition_detail || item.acquisition_label].filter(Boolean).join(' • ') || '-'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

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

                toggleTheme() {
                    const isDark = document.documentElement.classList.toggle('dark');
                    localStorage.setItem('ppmt_theme_mode', isDark ? 'dark' : 'light');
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
</body>
</html>