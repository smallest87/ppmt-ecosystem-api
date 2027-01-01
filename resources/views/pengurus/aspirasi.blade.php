@extends('layouts.pengurus')

@section('title', 'Kurasi Aspirasi Warga — Panel Pengurus PPMT')
@section('title', 'Kurasi Aspirasi Warga — Panel Pengurus PPMT')
@section('page_heading', 'Buku Induk Kavling')

@section('content')
<div x-data="ppmtAspirasiAdmin()" x-init="init()" @keydown.escape.window="reviewModalAspiration = null" class="max-w-6xl mx-auto px-4 py-8 space-y-6">

    <!-- Header -->
    <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 sm:p-5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Kurasi &amp; Tindak Lanjut Aspirasi</h1>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Panel Pengurus &bull; Moderasi draft, atur target dukungan kavling, dan catat progres audiensi.</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="/komunitas/aspirasi" class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                Lihat Halaman Warga &nearr;
            </a>
            <a href="/pengurus" class="px-3 py-1.5 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-bold">
                &larr; Panel Pengurus
            </a>
        </div>
    </div>

    <!-- Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error'
             ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 border-rose-200 dark:border-rose-800/60'
             : 'bg-rumah-sage/15 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border-rumah-sage/40 dark:border-[#8FA66A]/35'"
         class="p-4 rounded-xl border text-xs font-medium flex justify-between items-center">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="cursor-pointer">✕</button>
    </div>

    <!-- Ringkasan Cepat -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C]">
            <div class="text-[11px] font-semibold text-rumah-pebble dark:text-[#B5ADA0]">Menunggu Kurasi</div>
            <div class="text-xl font-extrabold text-amber-600 dark:text-amber-400 mt-1" x-text="countByStatus('pending')"></div>
        </div>
        <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C]">
            <div class="text-[11px] font-semibold text-rumah-pebble dark:text-[#B5ADA0]">Sedang Digalang</div>
            <div class="text-xl font-extrabold text-rumah-sage dark:text-[#9CB576] mt-1" x-text="countByStatus('open')"></div>
        </div>
        <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C]">
            <div class="text-[11px] font-semibold text-rumah-pebble dark:text-[#B5ADA0]">Diajukan / Audiensi</div>
            <div class="text-xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1" x-text="countByStatus('submitted')"></div>
        </div>
        <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C]">
            <div class="text-[11px] font-semibold text-rumah-pebble dark:text-[#B5ADA0]">Selesai</div>
            <div class="text-xl font-extrabold text-teal-600 dark:text-teal-400 mt-1" x-text="countByStatus('resolved')"></div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2 bg-rumah-white dark:bg-[#1D1B18] p-3.5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm">
        <div class="flex flex-wrap gap-2">
            <select x-model="filterStatus" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu Kurasi (Draft)</option>
                <option value="open">Sedang Digalang</option>
                <option value="submitted">Diajukan ke Pengembang</option>
                <option value="resolved">Selesai Ditangani</option>
                <option value="rejected">Ditolak / Digabung</option>
            </select>
            <select x-model="filterCategory" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                <option value="">Semua Kategori Isu</option>
                <option value="Infrastruktur & Drainase">Infrastruktur &amp; Drainase</option>
                <option value="Kualitas Bangunan">Kualitas Bangunan</option>
                <option value="Lingkungan & Kebersihan">Lingkungan &amp; Kebersihan</option>
                <option value="Keamanan & Tata Tertib">Keamanan &amp; Tata Tertib</option>
            </select>
        </div>
        <span class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] font-medium"
              x-text="'Menampilkan ' + filteredAspirations.length + ' aspirasi'"></span>
    </div>

    <!-- Daftar Aspirasi -->
    <div x-show="filteredAspirations.length === 0"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-xs text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Tidak ada aspirasi pada filter yang dipilih.
    </div>

    <div class="space-y-4">
        <template x-for="asp in filteredAspirations" :key="asp.id">
            <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border border-rumah-pebble/25 dark:border-[#38332C]"
                              x-text="asp.category"></span>
                        <span :class="{
                                'bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border-rumah-sage/40': asp.status === 'open',
                                'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-900 dark:text-indigo-200 border-indigo-200 dark:border-indigo-800/60': asp.status === 'submitted',
                                'bg-teal-50 dark:bg-teal-950/50 text-teal-900 dark:text-teal-200 border-teal-200 dark:border-teal-800/60': asp.status === 'resolved',
                                'bg-amber-50 dark:bg-amber-950/50 text-amber-900 dark:text-amber-200 border-amber-200 dark:border-amber-800/60': asp.status === 'pending',
                                'bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 border-rose-200 dark:border-rose-800/60': asp.status === 'rejected'
                              }"
                              class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                              x-text="statusLabel(asp.status)">
                        </span>
                    </div>
                    <span class="text-[11px] text-rumah-pebble dark:text-[#9E9587]"
                          x-text="'Diajukan ' + asp.created_at + (asp.author_unit ? ' • Kav. ' + asp.author_unit : '')"></span>
                </div>

                <div>
                    <h2 class="text-base font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="asp.title"></h2>
                    <div x-show="asp.location_scope" class="text-xs text-rumah-sage dark:text-[#9CB576] mt-0.5"
                         x-text="'Lokasi: ' + asp.location_scope"></div>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed whitespace-pre-line mt-1.5" x-text="asp.description"></p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28]">
                    <div class="text-xs text-rumah-charcoal dark:text-[#EAE4D7]">
                        Dukungan: <strong x-text="asp.signatures_count"></strong> / <span x-text="asp.target_signatures"></span> kavling
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="copyAspirationBrief(asp)"
                                class="px-3 py-1.5 rounded-lg bg-rumah-sand/70 dark:bg-[#26231F] hover:bg-rumah-sand text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-bold cursor-pointer">
                            Salin Rekap
                        </button>
                        <button type="button"
                                @click="openReviewModal(asp)"
                                class="px-3 py-1.5 rounded-lg bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold cursor-pointer">
                            Kelola Status
                        </button>
                        <button type="button"
                                @click="deleteAspiration(asp)"
                                class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-xs font-bold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </article>
        </template>
    </div>

    <!-- Modal Kelola Status -->
    <div x-show="reviewModalAspiration !== null" x-cloak class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="reviewModalAspiration = null" class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0 border-b border-white/10 dark:border-[#38332C]">
                <div>
                    <h3 class="text-sm font-extrabold">Kurasi &amp; Progres Tindak Lanjut</h3>
                    <p class="text-[11px] text-rumah-amber">Panel Pengurus Paguyuban PPMT</p>
                </div>
                <button type="button" @click="reviewModalAspiration = null" class="text-white/80 hover:text-white text-sm p-1 cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitReview()" class="p-5 space-y-4 overflow-y-auto">
                <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="reviewModalAspiration?.title"></div>
                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Status Aspirasi *</label>
                    <select x-model="reviewForm.status" required class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                        <option value="pending">Menunggu Kurasi (Draft)</option>
                        <option value="open">Buka Penggalangan Dukungan Warga</option>
                        <option value="submitted">Diajukan / Agenda Audiensi Pengembang</option>
                        <option value="resolved">Selesai Ditangani</option>
                        <option value="rejected">Ditolak / Digabung ke Isu Serupa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Target Dukungan Kavling</label>
                    <input type="number" x-model.number="reviewForm.target_signatures" min="5" max="91" class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Catatan Hasil Audiensi / Respons Pengembang</label>
                    <textarea x-model="reviewForm.developer_response" rows="3" class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="reviewModalAspiration = null" class="px-4 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="submittingReview" class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!submittingReview">Simpan Perubahan</span>
                        <span x-show="submittingReview">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function ppmtAspirasiAdmin() {
    return {
        token: localStorage.getItem('ppmt_token'),
        me: null,
        aspirations: [],
        filterStatus: '',
        filterCategory: '',
        toastMessage: '',
        toastType: 'success',
        reviewModalAspiration: null,
        submittingReview: false,
        reviewForm: { status: 'open', target_signatures: 30, developer_response: '' },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            const meRes = await fetch('/api/v1/me', { headers: this.headers() });
            if (!meRes.ok) {
                window.location.href = '/';
                return;
            }
            const meJson = await meRes.json();
            this.me = meJson.data;

            if (!this.me.has_admin_access) {
                window.location.href = '/komunitas/aspirasi';
                return;
            }
            await this.loadAspirations();
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        countByStatus(status) {
            return this.aspirations.filter(a => a.status === status).length;
        },

        get filteredAspirations() {
            return this.aspirations.filter(a => {
                if (this.filterStatus && a.status !== this.filterStatus) return false;
                if (this.filterCategory && a.category !== this.filterCategory) return false;
                return true;
            });
        },

        statusLabel(status) {
            const labels = {
                'pending': 'Menunggu Kurasi',
                'open': '● Penggalangan Dukungan',
                'submitted': 'Diajukan ke Pengembang',
                'resolved': '✓ Selesai Ditangani',
                'rejected': 'Ditolak / Digabung'
            };
            return labels[status] || status;
        },

        async loadAspirations() {
            const res = await fetch('/api/v1/aspirations', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.aspirations = json.data || [];
            }
        },

        openReviewModal(asp) {
            this.reviewModalAspiration = asp;
            this.reviewForm.status = asp.status;
            this.reviewForm.target_signatures = asp.target_signatures || 30;
            this.reviewForm.developer_response = asp.developer_response || '';
        },

        async submitReview() {
            if (!this.reviewModalAspiration) return;
            this.submittingReview = true;
            try {
                const res = await fetch(`/api/v1/aspirations/${this.reviewModalAspiration.id}/status`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(this.reviewForm)
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                    this.reviewModalAspiration = null;
                    await this.loadAspirations();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal memperbarui status aspirasi.';
                }
            } finally {
                this.submittingReview = false;
            }
        },

        async copyAspirationBrief(asp) {
            const unitList = asp.signed_unit_codes?.length > 0 ? asp.signed_unit_codes.join(', ') : '-';
            const lines = [
                '*REKAP ASPIRASI KOLEKTIF WARGA PPMT*',
                `Kategori: ${asp.category}`,
                `Isu: ${asp.title}`,
                asp.location_scope ? `Lokasi: ${asp.location_scope}` : null,
                `Dukungan Sah: ${asp.signatures_count} Kavling (${unitList})`,
                '',
                'Uraian:',
                asp.description
            ].filter(line => line !== null).join('\n');

            try {
                await navigator.clipboard.writeText(lines);
                this.toastType = 'success';
                this.toastMessage = 'Rekap aspirasi & daftar kavling berhasil disalin ke clipboard.';
            } catch (e) {
                this.toastType = 'error';
                this.toastMessage = 'Gagal menyalin teks ke clipboard.';
            }
        },

        async deleteAspiration(asp) {
            if (!confirm(`Hapus aspirasi "${asp.title}"? Semua dukungan kavling pada isu ini ikut terhapus.`)) {
                return;
            }
            try {
                const res = await fetch(`/api/v1/aspirations/${asp.id}`, {
                    method: 'DELETE',
                    headers: this.headers(),
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Aspirasi berhasil dihapus.';
                    await this.loadAspirations();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menghapus aspirasi.';
                }
            } catch (e) {
                this.toastType = 'error';
                this.toastMessage = 'Terjadi kesalahan jaringan saat menghapus aspirasi.';
            }
        }
    }
}
</script>
@endpush