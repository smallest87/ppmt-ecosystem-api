@extends('layouts.app')

@section('title', 'Ruang Kerja Paguyuban PPMT — PPMT Digital')
@section('subpage_title', 'Ruang Kerja Paguyuban')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtPaguyubanWorkspace()" x-init="init()" class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-slate-500 border border-slate-200">
        Memuat ruang kerja Paguyuban PPMT...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Header Ruang Kerja Paguyuban -->
        <section class="bg-emerald-950 text-white rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-800/90 text-emerald-200 border border-emerald-700">
                        /pengurus/paguyuban
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-400 text-slate-950">
                        Fase Transisi Pasca-Serah Terima (4 Des 2026)
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold">
                    Wadah Kerja Pengurus Paguyuban PPMT
                </h1>
                <p class="text-xs text-emerald-100/90 max-w-2xl">
                    Disiapkan sebagai beranda operasional bagi pengurus definitif yang akan menjabat, sekaligus menampung catatan transisi awal tanpa mencampur domain Takmir Mushola Baitus Sujud maupun Tim Formatur.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="/pengurus"
                   class="px-3.5 py-2 rounded-xl bg-emerald-900 hover:bg-emerald-800 border border-emerald-700 text-xs font-bold transition">
                    &larr; Panel Pengurus
                </a>
                <a href="/pengurus/keuangan"
                   class="px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold transition">
                    Kas &amp; Pagu &rarr;
                </a>
            </div>
        </section>

        <!-- Ringkasan Kesiapan & Batas Domain -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Status Kepengurusan</div>
                <div class="text-base font-extrabold text-slate-900">Masa Transisi Awal</div>
                <p class="text-xs text-slate-500">
                    Pengurus definitif dalam proses pembentukan; berita acara &amp; mandat berjalan dicatat sebagai arsip transisi.
                </p>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Kas Awal Serah Terima</div>
                <div class="text-base font-extrabold text-slate-900 font-mono tabular-nums">Rp 1.000.000</div>
                <p class="text-xs text-slate-500">
                    Dipegang bendahara sementara Pak Santoso Ilham (Blok A-12A) dari serah terima Pak Lukman.
                </p>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Batas Domain</div>
                <div class="text-base font-extrabold text-slate-900">Paguyuban vs. Mushola</div>
                <p class="text-xs text-slate-500">
                    Sarana &amp; perlengkapan Mushola Baitus Sujud serta utilitas PDAM/PLN dipisahkan dari inventaris paguyuban.
                </p>
            </div>
        </section>

        <!-- Modul Operasional & Pintasan Kerja Pengurus Definitif -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900">Pintasan Modul Operasional Paguyuban</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Akses langsung ke modul yang menopang kerja pengurus harian maupun pengurus definitif mendatang.
                </p>
            </div>

            <div class="divide-y divide-slate-100">
                <a x-show="user?.can_view_treasury"
                   x-cloak
                   href="/pengurus/keuangan"
                   class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-slate-50 transition group">
                    <div>
                        <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-800">
                            Perancangan Pagu Anggaran
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Penyusunan kategori &amp; nominal pagu melalui musyawarah warga.
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 text-lg font-bold">&rsaquo;</span>
                </a>

                <a x-show="user?.can_view_treasury"
                   x-cloak
                   href="/pengurus/keuangan/buku-besar"
                   class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-slate-50 transition group">
                    <div>
                        <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-800">
                            Buku Besar Kas Paguyuban
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Pencatatan aliran kas masuk &amp; keluar serta penyaluran dana lingkungan.
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-emerald-700 text-lg font-bold">&rsaquo;</span>
                </a>

                <a x-show="canManageEditorial"
                   x-cloak
                   href="/pengurus/publikasi"
                   class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-slate-50 transition group">
                    <div>
                        <div class="text-sm font-bold text-slate-900 group-hover:text-amber-800">
                            Publikasi, Agenda &amp; Arsip Notulensi
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Pengumuman warga, jadwal kegiatan/musyawarah, serta notulensi &amp; aturan bersama.
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-amber-700 text-lg font-bold">&rsaquo;</span>
                </a>

                <a href="/pengurus/buku-induk"
                   class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-slate-50 transition group">
                    <div>
                        <div class="text-sm font-bold text-slate-900 group-hover:text-sky-800">
                            Buku Induk Kavling &amp; Jabatan
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Pendataan hunian, warga terverifikasi, dan penetapan mandat kepengurusan.
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-sky-700 text-lg font-bold">&rsaquo;</span>
                </a>
            </div>
        </section>

        <!-- Catatan Transisi & Kesiapan Serah Terima ke Pengurus Definitif -->
        <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900">Pokok Catatan Transisi untuk Pengurus Definitif</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Ringkasan acuan awal hasil serah terima di Jeru, Turen (RT 5 RW 2) agar tidak terlewat saat pengurus definitif mulai bertugas.
                </p>
            </div>

            <ul class="space-y-2.5 text-xs text-slate-700 list-disc pl-5">
                <li>
                    <strong>Kelembagaan &amp; Wilayah:</strong> Koordinasi administratif dengan Carik Jeru Turen pada RT 5 RW 2 (55 warga lama, ~88 rumah memenuhi kriteria pembentukan RT baru menunggu pilihan warga).
                </li>
                <li>
                    <strong>PSU, Sarana &amp; Utilitas:</strong> Lahan rumput fasum, petugas keamanan, kantor pemasaran depan sebagai balai pertemuan (berita acara menunggu kepengurusan), jalur irigasi sisi selatan (lahan Gus Tomi 20x10 m &amp; plot tambahan), serta pemisahan layanan PDAM/PLN dan sarana Mushola Baitus Sujud.
                </li>
                <li>
                    <strong>Kavling Belum Terjual &amp; Legalitas SHM:</strong> Pemantauan unit belum terjual (Blok D-09, Blok B-01, dan dua ruko) serta tindak lanjut SHM bersama notaris/pengembang (sebagian progres awal pada 20 unit pertama).
                </li>
            </ul>
        </section>

    </div>
</div>

@push('scripts')
<script>
function ppmtPaguyubanWorkspace() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,

        get canManageEditorial() {
            return Boolean(this.user?.can_manage_announcements || this.user?.is_global_governor);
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
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                this.user = json.data;

                if (!this.user?.has_admin_access) {
                    window.location.href = '/dashboard';
                    return;
                }
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
@endsection