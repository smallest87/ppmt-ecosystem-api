@extends('layouts.app')

@section('title', 'Aset Mushola Baitus Sujud — Panel Pengurus PPMT')
@section('subpage_title', 'Aset Takmir Mushola')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtTakmirAssetsPage()"
     x-init="init()"
     x-effect="document.body.classList.toggle('overflow-hidden', modalOpen)"
     @keydown.escape.window="closeModal()"
     class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Header Halaman -->
    <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 sm:p-5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">
                <span>Ranah Takmir &bull; Mushola Baitus Sujud</span>
            </div>
            <h1 class="text-lg sm:text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-0.5">
                Inventaris &amp; Perlengkapan Mushola
            </h1>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">
                Pendataan perlengkapan ibadah, audio, dan kebutuhan operasional Mushola Baitus Sujud PPMT (contoh: mic, sajadah).
            </p>
        </div>

        <button type="button"
                @click="openCreateModal()"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 dark:bg-[#778C56] dark:hover:bg-[#8FA66A] text-white dark:text-[#141311] text-xs sm:text-sm font-bold shadow-xs transition shrink-0 cursor-pointer">
            <span>+ Tambah Aset Takmir</span>
        </button>
    </div>

    <!-- Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error'
             ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 border-rose-200 dark:border-rose-800/60'
             : 'bg-rumah-sage/15 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border-rumah-sage/40 dark:border-[#8FA66A]/35'"
         class="p-3.5 rounded-xl border text-xs font-medium flex items-center justify-between gap-3">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="opacity-70 hover:opacity-100 cursor-pointer">&times;</button>
    </div>

    <!-- Ringkasan Cepat -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-4 border border-rumah-pebble/25 dark:border-[#38332C] shadow-xs">
            <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Total Jenis Aset Tercatat</div>
            <div class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-1" x-text="items.length"></div>
        </div>
        <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-4 border border-rumah-pebble/25 dark:border-[#38332C] shadow-xs">
            <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Total Kuantitas Unit</div>
            <div class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-1" x-text="totalQuantity"></div>
        </div>
        <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-4 border border-rumah-pebble/25 dark:border-[#38332C] shadow-xs">
            <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Total Nilai Taksiran</div>
            <div class="text-lg sm:text-xl font-extrabold text-rumah-sage dark:text-[#9CB576] mt-1" x-text="formatRupiah(totalEstimatedValue)"></div>
        </div>
    </div>

    <!-- Filter & Daftar Aset Takmir -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm overflow-hidden">
        <div class="p-4 sm:px-6 border-b border-rumah-pebble/15 dark:border-[#322E28] bg-slate-50/70 dark:bg-[#26231F]/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                    Daftar Aset Mushola Baitus Sujud
                </h2>
                <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">
                    Kepemilikan: Mushola Baitus Sujud (dapat disaring berdasarkan kategori, kondisi, atau kata kunci).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="text"
                       x-model="filters.q"
                       @input.debounce.300ms="fetchAssets()"
                       placeholder="Cari mic, sajadah, PJ..."
                       class="rounded-xl bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs px-3 py-1.5">

                <select x-model="filters.category"
                        @change="fetchAssets()"
                        class="rounded-xl bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs py-1.5">
                    <option value="">Semua Kategori</option>
                    <template x-for="(label, key) in options.category" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>

                <select x-model="filters.condition_status"
                        @change="fetchAssets()"
                        class="rounded-xl bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs py-1.5">
                    <option value="">Semua Kondisi</option>
                    <template x-for="(label, key) in options.condition" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>
            </div>
        </div>

        <!-- Loading -->
        <div x-show="loading" class="p-10 text-center text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">
            Memuat data aset takmir mushola...
        </div>

        <!-- Kosong -->
        <div x-show="!loading && items.length === 0"
             x-cloak
             class="p-10 text-center text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">
            Belum ada aset Mushola Baitus Sujud yang tercatat. Klik <strong>+ Tambah Aset Takmir</strong> untuk mulai mencatat.
        </div>

        <!-- Tabel Desktop -->
        <div x-show="!loading && items.length > 0" x-cloak class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#26231F] border-b border-slate-200 dark:border-[#38332C] text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B5ADA0]">
                        <th class="py-3 px-4">Nama Aset</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3 text-center">Jml</th>
                        <th class="py-3 px-3">Penanggung Jawab</th>
                        <th class="py-3 px-3">Tgl Catat</th>
                        <th class="py-3 px-3">Kondisi</th>
                        <th class="py-3 px-3">Cara Dapat</th>
                        <th class="py-3 px-3 text-right">Nilai Taksiran</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#322E28]">
                    <template x-for="item in items" :key="item.id">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#26231F]/60 align-top">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="item.name"></div>
                                <div class="text-[11px] text-slate-500 dark:text-[#9E9587]" x-text="item.ownership_label + (item.location ? ' • ' + item.location : '')"></div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap text-xs text-slate-700 dark:text-[#EAE4D7]" x-text="item.category_label"></td>
                            <td class="py-3 px-3 text-center font-bold text-slate-800 dark:text-[#F3EFE6]" x-text="item.quantity"></td>
                            <td class="py-3 px-3 text-xs text-slate-700 dark:text-[#EAE4D7]" x-text="item.custodian_display"></td>
                            <td class="py-3 px-3 whitespace-nowrap text-xs text-slate-600 dark:text-[#B5ADA0]" x-text="item.recorded_at_formatted"></td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span :class="conditionBadgeClass(item.condition_status)"
                                      class="px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                      x-text="item.condition_label"></span>
                            </td>
                            <td class="py-3 px-3 text-xs text-slate-700 dark:text-[#EAE4D7]">
                                <div x-text="item.acquisition_label"></div>
                                <div x-show="item.acquisition_detail"
                                     class="text-[11px] text-slate-500 dark:text-[#9E9587]"
                                     x-text="item.acquisition_detail"></div>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap text-right font-bold text-slate-900 dark:text-[#F3EFE6]"
                                x-text="formatRupiah(item.estimated_value)"></td>
                            <td class="py-3 px-4 whitespace-nowrap text-right text-xs">
                                <button type="button"
                                        @click="openEditModal(item)"
                                        class="font-bold text-emerald-700 dark:text-[#C5DC9E] hover:underline mr-2 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button"
                                        @click="deleteAsset(item)"
                                        class="font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Daftar Mobile (< md) -->
        <div x-show="!loading && items.length > 0" x-cloak class="md:hidden divide-y divide-slate-100 dark:divide-[#322E28]">
            <template x-for="item in items" :key="'mb-' + item.id">
                <div class="p-4 space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-slate-900 dark:text-[#F3EFE6]" x-text="item.name"></div>
                            <div class="text-[11px] text-slate-500 dark:text-[#9E9587]" x-text="item.category_label + ' • ' + item.quantity + ' unit'"></div>
                        </div>
                        <span :class="conditionBadgeClass(item.condition_status)"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                              x-text="item.condition_label"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-1.5 text-[11px] text-slate-600 dark:text-[#B5ADA0] pt-1">
                        <div>PJ: <span class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="item.custodian_display"></span></div>
                        <div>Tgl: <span class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="item.recorded_at_formatted"></span></div>
                        <div>Asal: <span class="font-semibold text-slate-800 dark:text-[#EAE4D7]" x-text="item.acquisition_label"></span></div>
                        <div>Nilai: <span class="font-bold text-slate-900 dark:text-[#F3EFE6]" x-text="formatRupiah(item.estimated_value)"></span></div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-[#322E28]">
                        <button type="button"
                                @click="openEditModal(item)"
                                class="font-bold text-emerald-700 dark:text-[#C5DC9E] cursor-pointer">
                            Edit
                        </button>
                        <button type="button"
                                @click="deleteAsset(item)"
                                class="font-bold text-rose-600 dark:text-rose-400 cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </section>

    <!-- MODAL TAMBAH / EDIT ASET TAKMIR -->
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="closeModal()"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-xl max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0">
                <h3 class="text-sm font-extrabold" x-text="editingId ? 'Edit Aset Mushola' : 'Tambah Aset Mushola'"></h3>
                <button type="button" @click="closeModal()" class="text-white/80 hover:text-white text-sm p-1 cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="saveAsset()" class="p-5 space-y-4 overflow-y-auto text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nama Aset *</label>
                        <input type="text" x-model="form.name" required
                               placeholder="Contoh: Mic Wireless Shure / Sajadah Karpet"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kode Aset</label>
                        <input type="text" x-model="form.asset_code"
                               placeholder="MUSH-001"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kepemilikan *</label>
                        <select x-model="form.ownership_type" required
                                class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            <template x-for="(label, key) in options.ownership" :key="key">
                                <option :value="key" x-text="label"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kategori Aset *</label>
                        <select x-model="form.category" required
                                class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            <template x-for="(label, key) in options.category" :key="key">
                                <option :value="key" x-text="label"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Jumlah *</label>
                        <input type="number" x-model.number="form.quantity" min="1" required
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nilai Taksiran (Rp) *</label>
                        <input type="number" x-model.number="form.estimated_value" min="0" step="500" required
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Tanggal Pencatatan *</label>
                        <input type="date" x-model="form.recorded_at" required
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Penanggung Jawab (Manual)</label>
                        <input type="text" x-model="form.custodian_name"
                               placeholder="Nama PJ takmir / pengurus"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">ID User PJ (Opsional)</label>
                        <input type="number" x-model="form.custodian_user_id" min="1"
                               placeholder="Kosongkan jika manual"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kondisi *</label>
                        <select x-model="form.condition_status" required
                                class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            <template x-for="(label, key) in options.condition" :key="key">
                                <option :value="key" x-text="label"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Cara Mendapatnya *</label>
                        <select x-model="form.acquisition_source" required
                                class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            <template x-for="(label, key) in options.acquisition" :key="key">
                                <option :value="key" x-text="label"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Keterangan Cara Perolehan</label>
                        <input type="text" x-model="form.acquisition_detail"
                               placeholder="Contoh: Dana kotak amal Jumat / Bantuan pengembang"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>

                    <div>
                        <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Lokasi Penyimpanan</label>
                        <input type="text" x-model="form.location"
                               placeholder="Contoh: Lemari / Ruang Utama Mushola"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Catatan</label>
                    <textarea x-model="form.notes" rows="2"
                              placeholder="Catatan kondisi, merek, atau informasi tambahan..."
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="closeModal()"
                            class="px-4 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="saving"
                            class="px-4 py-2 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white font-bold shadow-xs disabled:opacity-50 cursor-pointer">
                        <span x-show="!saving">Simpan</span>
                        <span x-show="saving">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtTakmirAssetsPage() {
    const todayIso = new Date().toISOString().slice(0, 10);

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        saving: false,
        items: [],
        modalOpen: false,
        editingId: null,
        toastMessage: '',
        toastType: 'success',
        filters: {
            q: '',
            category: '',
            condition_status: '',
        },
        options: {
            ownership: {
                mushola: 'Mushola Baitus Sujud',
                paguyuban: 'Paguyuban PPMT',
                fasum_psu: 'Fasum / PSU Lingkungan',
            },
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
        form: {
            asset_code: '',
            name: '',
            ownership_type: 'mushola',
            category: 'perlengkapan_ibadah',
            quantity: 1,
            estimated_value: 0,
            custodian_user_id: '',
            custodian_name: '',
            recorded_at: todayIso,
            condition_status: 'baik',
            acquisition_source: 'kotak_amal',
            acquisition_detail: '',
            location: 'Mushola Baitus Sujud',
            notes: '',
        },

        async init() {
            await this.fetchAssets();
        },

        headers() {
            const h = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            };
            if (this.token) {
                h['Authorization'] = 'Bearer ' + this.token;
            }
            return h;
        },

        formatRupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        },

        get totalQuantity() {
            return this.items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        },

        get totalEstimatedValue() {
            return this.items.reduce((sum, item) => sum + Number(item.estimated_value || 0), 0);
        },

        conditionBadgeClass(status) {
            const map = {
                baik: 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35',
                perlu_perbaikan: 'bg-amber-50 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border-amber-200 dark:border-[#E6B85C]/35',
                rusak_berat: 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/60',
                tidak_terpakai: 'bg-slate-100 dark:bg-[#26231F] text-slate-600 dark:text-[#B5ADA0] border-slate-200 dark:border-[#38332C]',
            };
            return map[status] || map.baik;
        },

        async fetchAssets() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    ownership_type: 'mushola',
                });
                if (this.filters.q.trim()) params.set('q', this.filters.q.trim());
                if (this.filters.category) params.set('category', this.filters.category);
                if (this.filters.condition_status) params.set('condition_status', this.filters.condition_status);

                const res = await fetch('/api/v1/assets?' + params.toString(), {
                    headers: this.headers(),
                });
                if (res.ok) {
                    const json = await res.json();
                    this.items = Array.isArray(json.data) ? json.data : [];
                    if (json.meta) {
                        this.options.ownership = json.meta.ownership_options || this.options.ownership;
                        this.options.category = json.meta.category_options || this.options.category;
                        this.options.condition = json.meta.condition_options || this.options.condition;
                        this.options.acquisition = json.meta.acquisition_options || this.options.acquisition;
                    }
                }
            } catch (_) {
                this.items = [];
            } finally {
                this.loading = false;
            }
        },

        openCreateModal() {
            this.editingId = null;
            this.form = {
                asset_code: '',
                name: '',
                ownership_type: 'mushola',
                category: 'perlengkapan_ibadah',
                quantity: 1,
                estimated_value: 0,
                custodian_user_id: '',
                custodian_name: '',
                recorded_at: todayIso,
                condition_status: 'baik',
                acquisition_source: 'kotak_amal',
                acquisition_detail: '',
                location: 'Mushola Baitus Sujud',
                notes: '',
            };
            this.modalOpen = true;
        },

        openEditModal(item) {
            this.editingId = item.id;
            this.form = {
                asset_code: item.asset_code || '',
                name: item.name || '',
                ownership_type: item.ownership_type || 'mushola',
                category: item.category || 'perlengkapan_ibadah',
                quantity: item.quantity || 1,
                estimated_value: item.estimated_value || 0,
                custodian_user_id: item.custodian_user_id || '',
                custodian_name: item.custodian_name || '',
                recorded_at: item.recorded_at || todayIso,
                condition_status: item.condition_status || 'baik',
                acquisition_source: item.acquisition_source || 'kotak_amal',
                acquisition_detail: item.acquisition_detail || '',
                location: item.location || '',
                notes: item.notes || '',
            };
            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
            this.editingId = null;
        },

        async saveAsset() {
            this.saving = true;
            try {
                const payload = {
                    ...this.form,
                    custodian_user_id: this.form.custodian_user_id ? Number(this.form.custodian_user_id) : null,
                };
                const url = this.editingId ? `/api/v1/assets/${this.editingId}` : '/api/v1/assets';
                const method = this.editingId ? 'PATCH' : 'POST';

                const res = await fetch(url, {
                    method,
                    headers: this.headers(),
                    body: JSON.stringify(payload),
                });
                const json = await res.json();

                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Data aset tersimpan.';
                    this.closeModal();
                    await this.fetchAssets();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menyimpan data aset.';
                }
            } catch (_) {
                this.toastType = 'error';
                this.toastMessage = 'Terjadi kesalahan jaringan saat menyimpan aset.';
            } finally {
                this.saving = false;
            }
        },

        async deleteAsset(item) {
            if (!confirm(`Hapus aset "${item.name}"?`)) return;

            try {
                const res = await fetch(`/api/v1/assets/${item.id}`, {
                    method: 'DELETE',
                    headers: this.headers(),
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Aset dihapus.';
                    await this.fetchAssets();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menghapus aset.';
                }
            } catch (_) {
                this.toastType = 'error';
                this.toastMessage = 'Terjadi kesalahan jaringan saat menghapus aset.';
            }
        },
    };
}
</script>
@endpush