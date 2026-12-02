@extends('layouts.app')

@section('content')
<div x-data="ppmtPublicHome()" x-init="init()">

    <!-- HERO SECTION PUBLIK -->
    <section class="bg-rumah-sand dark:bg-[#1A1815] text-rumah-charcoal dark:text-white border-b border-rumah-pebble/25 dark:border-[#38332C]">
        <div class="max-w-6xl mx-auto px-4 py-14 sm:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-5">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rumah-white dark:bg-white/10 border border-rumah-pebble/25 dark:border-white/15 text-rumah-charcoal dark:text-rumah-sand text-xs font-semibold tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-rumah-amber"></span>
                    Paguyuban Resmi Lingkungan &bull; Turen, Malang
                </span>
                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight text-rumah-charcoal dark:text-white">
                    Guyub Rukun, Aman, dan Mandiri Bersama Warga PPMT
                </h1>
                <p class="text-rumah-pebble dark:text-rumah-sand/90 text-sm sm:text-base leading-relaxed max-w-xl">
                    Selamat datang di portal informasi resmi <strong>Perumahan Pesona Mandiri Turen (PPMT)</strong>. Wadah komunikasi paguyuban, informasi kegiatan sosial warga, dan penguatan ekonomi lokal antar-tetangga.
                </p>

                <!-- Tombol Aksi Kontekstual (Tamu vs Warga Sudah Login) -->
                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <template x-if="!hasToken">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" @click="openLoginModal()"
                                    class="px-6 py-3.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow-lg transition cursor-pointer">
                                Masuk &rarr;
                            </button>
                            <a href="/register"
                               class="px-5 py-3.5 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white font-bold text-sm shadow-sm transition">
                                Daftar Warga Baru
                            </a>
                        </div>
                    </template>

                    <template x-if="hasToken">
                        <a href="/dashboard"
                           class="px-6 py-3.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow-lg transition inline-flex items-center gap-2">
                            <span>Masuk ke Beranda Warga</span>
                            <span>&rarr;</span>
                        </a>
                    </template>

                    <a href="#kegiatan-warga"
                       class="px-5 py-3.5 rounded-xl bg-rumah-white dark:bg-white/10 hover:bg-rumah-white/80 dark:hover:bg-white/15 border border-rumah-pebble/30 dark:border-white/15 text-rumah-charcoal dark:text-white font-semibold text-sm transition">
                        Lihat Kegiatan Warga
                    </a>
                </div>
            </div>

            <!-- Kartu Ringkasan Makro (Non-Sensitif) -->
            <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 space-y-1 shadow-xs">
                    <div class="text-3xl font-extrabold text-rumah-charcoal dark:text-[#E6B85C]">91</div>
                    <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Unit Kavling</div>
                    <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Terbagi dalam 4 zona koordinasi lingkungan</div>
                </div>
                <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 space-y-1 shadow-xs">
                    <div class="text-3xl font-extrabold text-rumah-sage dark:text-[#9CB576]">24 Jam</div>
                    <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Keamanan Terpadu</div>
                    <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Sistem satu pintu &amp; ronda swadaya warga</div>
                </div>
                <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 space-y-1 shadow-xs">
                    <div class="text-3xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">UMKM</div>
                    <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Pasar Tetangga</div>
                    <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Jual-beli kebutuhan harian langsung antar-warga</div>
                </div>
                <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 space-y-1 shadow-xs">
                    <div class="text-3xl font-extrabold text-rumah-sage dark:text-white">Guyub</div>
                    <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Tata Kelola Mandiri</div>
                    <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Musyawarah paguyuban &amp; transparansi blok</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CUPLIKAN KEGIATAN WARGA (MOCKUP BERITA & AGENDA PUBLIK) -->
    <section id="kegiatan-warga" class="max-w-6xl mx-auto px-4 py-14 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 border-b border-rumah-pebble/25 dark:border-[#38332C] pb-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Kabar Lingkungan</span>
                <h2 class="text-2xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-1">Cuplikan Kegiatan Warga PPMT</h2>
            </div>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Dokumentasi kegiatan sosial yang terbuka untuk informasi masyarakat umum.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Kartu Kegiatan 1 -->
            <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden shadow-sm flex flex-col">
                <div class="h-40 bg-rumah-sage dark:bg-[#262D1C] p-5 flex flex-col justify-between text-white border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <span class="self-start px-3 py-1 rounded-full bg-black/25 text-[11px] font-bold">Kerja Bakti Rutin</span>
                    <div class="text-xs text-rumah-sand">Minggu Pagi &bull; Area Fasum &amp; Drainase</div>
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                    <div class="space-y-2">
                        <h3 class="font-bold text-base text-rumah-charcoal dark:text-[#F3EFE6]">Gotong Royong Pembersihan Saluran Air &amp; Penghijauan</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Warga dari seluruh blok bahu-membahu membersihkan saluran drainase menjelang musim penghujan serta menanam tanaman peneduh di area fasilitas umum perumahan.
                        </p>
                    </div>
                    <div class="pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28] text-[11px] text-rumah-pebble dark:text-[#9E9587]">
                        Paguyuban PPMT &bull; Bidang Kebersihan &amp; Lingkungan
                    </div>
                </div>
            </article>

            <!-- Kartu Kegiatan 2 -->
            <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden shadow-sm flex flex-col">
                <div class="h-40 bg-rumah-amber dark:bg-[#2E2514] p-5 flex flex-col justify-between text-rumah-charcoal dark:text-[#F3EFE6] border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <span class="self-start px-3 py-1 rounded-full bg-black/15 dark:bg-white/10 text-[11px] font-bold">Musyawarah Warga</span>
                    <div class="text-xs font-semibold opacity-90">Malam Minggu &bull; Musholla / Balai Warga</div>
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                    <div class="space-y-2">
                        <h3 class="font-bold text-base text-rumah-charcoal dark:text-[#F3EFE6]">Rapat Koordinasi Keamanan &amp; Tata Tertib Lingkungan</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Pertemuan pengurus paguyuban bersama koordinator zona membahas jadwal ronda akhir pekan, penertiban parkir tamu, serta aktivasi pendataan warga terverifikasi.
                        </p>
                    </div>
                    <div class="pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28] text-[11px] text-rumah-pebble dark:text-[#9E9587]">
                        Paguyuban PPMT &bull; Bidang Keamanan &amp; Ketertiban
                    </div>
                </div>
            </article>

            <!-- Kartu Kegiatan 3 -->
            <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden shadow-sm flex flex-col">
                <div class="h-40 bg-rumah-charcoal dark:bg-[#26231F] p-5 flex flex-col justify-between text-white border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <span class="self-start px-3 py-1 rounded-full bg-rumah-amber/25 text-rumah-amber text-[11px] font-bold">Sosial &amp; Keluarga</span>
                    <div class="text-xs text-rumah-sand/85">Akhir Pekan &bull; Lingkungan PPMT</div>
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                    <div class="space-y-2">
                        <h3 class="font-bold text-base text-rumah-charcoal dark:text-[#F3EFE6]">Senam Sehat Bersama &amp; Bazar Kuliner Ibu-Ibu PPMT</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Mempererat silaturahmi antar-keluarga penghuni perumahan sekaligus mendukung produk kuliner rumahan dan usaha mikro warga sekitar.
                        </p>
                    </div>
                    <div class="pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28] text-[11px] text-rumah-pebble dark:text-[#9E9587]">
                        Paguyuban PPMT &bull; PKK &amp; Pemberdayaan UMKM
                    </div>
                </div>
            </article>
        </div>
    </section>

    <!-- INFORMASI FASILITAS & TATA TERTIB TAMU (AMAN UNTUK PUBLIK) -->
    <section id="lingkungan" class="max-w-6xl mx-auto px-4 pb-8">
        <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-6 sm:p-8 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
            <div class="space-y-3">
                <span class="text-xs font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Informasi Pengunjung &amp; Tamu</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Komitmen Privasi &amp; Kenyamanan Lingkungan</h2>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                    Demi menjaga keamanan dan privasi seluruh penghuni, data detail kavling, direktori warga, dan saluran komunikasi internal hanya dapat diakses oleh pemilik maupun penghuni terverifikasi melalui Portal Warga.
                </p>
                <ul class="space-y-2 text-xs text-rumah-charcoal dark:text-[#EAE4D7] pt-1">
                    <li>&#10003; Tamu maupun kurir paket dimohon melapor pada pos keamanan atau menghubungi tuan rumah secara langsung.</li>
                    <li>&#10003; Kecepatan kendaraan di dalam area blok perumahan maksimal 15 km/jam.</li>
                    <li>&#10003; Fasilitas ibadah lingkungan terbuka bagi warga dan tamu yang berkunjung.</li>
                </ul>
            </div>

            <!-- Kotak Akses Kontekstual (Tamu vs Warga Sudah Login) -->
            <div class="bg-rumah-sand/55 dark:bg-[#26231F] rounded-2xl p-6 border border-rumah-pebble/25 dark:border-[#38332C] space-y-4">
                <template x-if="!hasToken">
                    <div class="space-y-4">
                        <h3 class="font-bold text-base text-rumah-charcoal dark:text-[#F3EFE6]">Apakah Anda Pemilik atau Penghuni PPMT?</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Masuk ke portal untuk mengakses peta kavling internal, direktori warga, pengaturan privasi, dan Pasar Tetangga UMKM—atau ajukan pendaftaran jika Anda warga baru yang belum terdaftar.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button type="button" @click="openLoginModal()"
                                    class="w-full py-3 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-sm shadow transition cursor-pointer">
                                Masuk
                            </button>
                            <a href="/register"
                               class="w-full py-3 px-4 rounded-xl bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand/70 dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/35 dark:border-[#433D35] font-bold text-sm text-center transition">
                                Daftar Warga Baru
                            </a>
                        </div>
                    </div>
                </template>

                <template x-if="hasToken">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border border-rumah-sage/40 dark:border-[#8FA66A]/35">
                            <span>&#10003; Sesi Warga Aktif</span>
                        </div>
                        <h3 class="font-bold text-base text-rumah-charcoal dark:text-[#F3EFE6]">Anda Sudah Terhubung ke Portal Warga</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Akses langsung pengumuman paguyuban, jadwal ronda, direktori tetangga, serta peta kavling internal melalui ruang kerja warga Anda.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <a href="/dashboard"
                               class="flex-1 py-3 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-xs sm:text-sm text-center shadow transition">
                                Buka Beranda Warga
                            </a>
                            <a href="/komunitas"
                               class="py-3 px-4 rounded-xl bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand/70 dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/35 dark:border-[#433D35] font-semibold text-xs sm:text-sm text-center transition">
                                Komunitas &amp; Peta
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function ppmtPublicHome() {
    return {
        hasToken: !!localStorage.getItem('ppmt_token'),

        init() {
            const params = new URLSearchParams(window.location.search);

            if (params.get('invite')) {
                window.location.href = '/register' + window.location.search;
                return;
            }

            if (params.get('login') === '1' && !this.hasToken) {
                this.openLoginModal();
            }
        },

        openLoginModal() {
            if (this.hasToken) {
                const intended = localStorage.getItem('ppmt_intended_url');
                localStorage.removeItem('ppmt_intended_url');
                if (intended && intended.startsWith('/') && !intended.startsWith('//')) {
                    window.location.href = intended;
                    return;
                }
                window.location.href = '/dashboard';
                return;
            }

            window.dispatchEvent(new CustomEvent('open-warga-modal', { detail: 'login' }));
        }
    }
}
</script>
@endpush