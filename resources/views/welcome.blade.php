@extends('layouts.app')

@section('content')
<div x-data="ppmtPublicHome()" x-init="init()">

    <!-- HERO SECTION PUBLIK & SEMANGAT PESTA DEMOKRASI -->
    <section class="bg-rumah-sand dark:bg-[#1A1815] text-rumah-charcoal dark:text-white border-b border-rumah-pebble/25 dark:border-[#38332C]">
        <div class="max-w-6xl mx-auto px-4 py-12 sm:py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-7 space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rumah-white dark:bg-white/10 border border-rumah-pebble/25 dark:border-white/15 text-rumah-charcoal dark:text-rumah-sand text-xs font-semibold tracking-wide">
                        <span class="w-2 h-2 rounded-full bg-rumah-amber"></span>
                        Paguyuban Resmi Lingkungan &bull; Turen, Malang
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rumah-amber/25 dark:bg-[#2E2514] border border-rumah-amber/50 dark:border-[#E6B85C]/40 text-rumah-charcoal dark:text-[#F3D28A] text-xs font-extrabold tracking-wide">
                        <span>Sabtu, 19 Desember 2026 &bull; Hybrid (TPS + E-Voting)</span>
                    </span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight text-rumah-charcoal dark:text-white">
                    Guyub Rukun, Aman, dan Mandiri Bersama Warga PPMT
                </h1>
                <p class="text-rumah-pebble dark:text-rumah-sand/90 text-sm sm:text-base leading-relaxed max-w-xl">
                    Selamat datang di portal informasi resmi <strong>Warga Perumahan Pesona Mandiri Turen (PPMT)</strong>. Mari sukseskan pesta demokrasi pemilihan Ketua RT.05B RW.02 pada <strong>Sabtu, 19 Desember 2026</strong> melalui sistem <strong>Hybrid (TPS Luring &amp; E-Voting Daring)</strong>—satu suara setiap kavling untuk masa depan bersama.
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

                    <a href="#timeline-demokrasi"
                       class="px-5 py-3.5 rounded-xl bg-rumah-white dark:bg-white/10 hover:bg-rumah-white/80 dark:hover:bg-white/15 border border-rumah-pebble/30 dark:border-white/15 text-rumah-charcoal dark:text-white font-semibold text-sm transition">
                        Timeline Pemilihan
                    </a>
                </div>
            </div>

            <!-- Ilustrasi Vektor Pesta Demokrasi Hybrid (Desktop & Mobile) -->
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 sm:p-5 shadow-xs">
                    <svg viewBox="0 0 420 225" class="w-full h-auto block" role="img" aria-label="Ilustrasi pesta demokrasi hybrid TPS dan e-voting warga PPMT">
                        <!-- Latar Belakang & Dekorasi Pesta Demokrasi -->
                        <rect x="0" y="0" width="420" height="225" rx="16" class="fill-[#F6F1E7] dark:fill-[#1D1B18]" />
                        <circle cx="66" cy="48" r="24" class="fill-[#E6B85C]/25" />
                        <circle cx="364" cy="178" r="32" class="fill-[#6B8249]/20" />

                        <!-- Pita Semarak Demokrasi -->
                        <path d="M24 30 Q115 54 210 30 T396 30" fill="none" stroke="#D99B26" stroke-width="2.5" stroke-dasharray="5 5" opacity="0.75" />
                        <rect x="48" y="34" width="12" height="16" rx="2" class="fill-[#E6B85C]" />
                        <rect x="128" y="38" width="12" height="16" rx="2" class="fill-[#6B8249]" />
                        <rect x="278" y="38" width="12" height="16" rx="2" class="fill-[#E6B85C]" />
                        <rect x="352" y="32" width="12" height="16" rx="2" class="fill-[#3A352F] dark:fill-[#F3EFE6]" />

                        <!-- Jalur Kiri: TPS Luring -->
                        <rect x="26" y="72" width="118" height="102" rx="12" class="fill-white dark:fill-[#26231F] stroke-[#D5CEC2] dark:stroke-[#38332C]" stroke-width="1.5" />
                        <rect x="40" y="84" width="58" height="18" rx="9" class="fill-[#E6B85C]/30" />
                        <text x="69" y="96" text-anchor="middle" font-size="9" font-weight="800" class="fill-[#3A352F] dark:fill-[#F3D28A]">TPS LURING</text>
                        <rect x="40" y="110" width="90" height="7" rx="3.5" class="fill-[#C5BEB2] dark:fill-[#4B453C]" />
                        <rect x="40" y="123" width="74" height="7" rx="3.5" class="fill-[#C5BEB2] dark:fill-[#4B453C]" />
                        <circle cx="52" cy="151" r="10" class="fill-[#6B8249]/25" />
                        <path d="M48 151 L51 154 L57 147" fill="none" stroke="#6B8249" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                        <rect x="68" y="147" width="60" height="8" rx="4" class="fill-[#3A352F]/80 dark:fill-[#EAE4D7]" />

                        <!-- Kotak Suara Terpadu di Tengah -->
                        <path d="M186 68 L234 68 L226 102 L194 102 Z" class="fill-[#E6B85C]" />
                        <path d="M210 74 L210 95 M203 88 L210 95 L217 88" fill="none" stroke="#2C2824" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <rect x="164" y="100" width="92" height="74" rx="12" class="fill-[#2C2824] dark:fill-[#141311]" />
                        <rect x="184" y="100" width="52" height="6" rx="3" class="fill-[#E6B85C]" />
                        <circle cx="210" cy="136" r="18" class="fill-[#6B8249]" />
                        <path d="M203 136 L208 141 L218 131" fill="none" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                        <text x="210" y="165" text-anchor="middle" font-size="8.5" font-weight="700" class="fill-[#F3D28A]">HYBRID</text>

                        <!-- Jalur Kanan: E-Voting Daring -->
                        <rect x="276" y="72" width="118" height="102" rx="12" class="fill-white dark:fill-[#26231F] stroke-[#D5CEC2] dark:stroke-[#38332C]" stroke-width="1.5" />
                        <rect x="290" y="84" width="76" height="18" rx="9" class="fill-[#6B8249]/25" />
                        <text x="328" y="96" text-anchor="middle" font-size="9" font-weight="800" class="fill-[#3A352F] dark:fill-[#C5DC9E]">E-VOTING</text>
                        <!-- Ikon Layar HP / Tablet -->
                        <rect x="319" y="110" width="32" height="46" rx="6" class="fill-[#2C2824] dark:fill-[#141311]" />
                        <rect x="323" y="115" width="24" height="33" rx="3" class="fill-[#F6F1E7] dark:fill-[#2A2622]" />
                        <path d="M330 132 L334 136 L341 128" fill="none" stroke="#6B8249" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="335" cy="152" r="1.8" class="fill-[#E6B85C]" />

                        <!-- Teks Label Bawah Vektor -->
                        <text x="210" y="201" text-anchor="middle" font-size="11" font-weight="800" class="fill-[#3A352F] dark:fill-[#F3EFE6]">
                            Sabtu, 19 Desember 2026 &bull; 1 Kavling = 1 Suara
                        </text>
                    </svg>
                </div>

                <!-- Kartu Ringkasan Makro (Non-Sensitif) -->
                <div class="grid grid-cols-2 gap-3 sm:gap-4">
                    <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 sm:p-5 space-y-1 shadow-xs">
                        <div class="text-xl sm:text-2xl font-extrabold text-rumah-charcoal dark:text-[#E6B85C]">19 Des 2026</div>
                        <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Hari Pemilihan</div>
                        <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Sabtu &bull; Pemilihan RT.05B RW.02</div>
                    </div>
                    <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 sm:p-5 space-y-1 shadow-xs">
                        <div class="text-xl sm:text-2xl font-extrabold text-rumah-sage dark:text-[#9CB576]">Hybrid</div>
                        <div class="text-sm font-bold text-rumah-charcoal dark:text-white">TPS + E-Voting</div>
                        <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Hadir langsung atau daring terverifikasi</div>
                    </div>
                    <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 sm:p-5 space-y-1 shadow-xs">
                        <div class="text-2xl sm:text-3xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">91</div>
                        <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Unit Kavling</div>
                        <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Prinsip adil 1 kavling = 1 hak suara</div>
                    </div>
                    <div class="bg-rumah-white dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 sm:p-5 space-y-1 shadow-xs">
                        <div class="text-2xl sm:text-3xl font-extrabold text-rumah-sage dark:text-white">UMKM</div>
                        <div class="text-sm font-bold text-rumah-charcoal dark:text-white">Pasar Tetangga</div>
                        <div class="text-xs text-rumah-pebble dark:text-rumah-sand/80">Jual-beli kebutuhan harian antar-warga</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SOROTAN PESTA DEMOKRASI WARGA -->
    <section id="pesta-demokrasi" class="max-w-6xl mx-auto px-4 pt-12">
        <div class="bg-rumah-charcoal dark:bg-[#24211D] text-white rounded-2xl p-6 sm:p-8 border border-white/10 dark:border-[#38332C] shadow-sm grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-8 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rumah-amber/20 text-rumah-amber text-xs font-extrabold uppercase tracking-wider">
                        Sabtu, 19 Desember 2026
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 text-rumah-sand text-xs font-bold">
                        Sistem Hybrid: TPS Luring &amp; E-Voting Daring
                    </span>
                </div>
                <h2 class="text-xl sm:text-3xl font-extrabold leading-snug">
                    Pesta Demokrasi Warga PPMT: Fleksibel, Tertib &amp; Bermartabat
                </h2>
                <p class="text-xs sm:text-sm text-rumah-sand/85 leading-relaxed max-w-2xl">
                    Untuk memudahkan seluruh pemegang hak suara kavling berpartisipasi pada <strong>Sabtu, 19 Desember 2026</strong>, pemungutan suara diselenggarakan secara <strong>Hybrid</strong>—warga dapat mencoblos langsung di <strong>TPS</strong> lingkungan atau memberikan suara melalui <strong>E-Voting</strong> terverifikasi dengan satu sistem rekapitulasi terpadu.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 text-xs">
                    <div class="bg-white/5 rounded-xl p-3 border border-white/10">
                        <div class="font-bold text-rumah-amber">1. Jalur TPS (Luring)</div>
                        <div class="text-rumah-sand/80 mt-0.5">Hadir langsung ke lokasi pemilihan dengan daftar hadir DPT kavling.</div>
                    </div>
                    <div class="bg-white/5 rounded-xl p-3 border border-white/10">
                        <div class="font-bold text-rumah-amber">2. Jalur E-Voting (Daring)</div>
                        <div class="text-rumah-sand/80 mt-0.5">Akses surat suara digital bagi perwakilan kavling berhalangan hadir.</div>
                    </div>
                    <div class="bg-white/5 rounded-xl p-3 border border-white/10">
                        <div class="font-bold text-rumah-amber">3. Satu Kavling Satu Suara</div>
                        <div class="text-rumah-sand/80 mt-0.5">Terkunci otomatis di kedua jalur untuk mencegah suara ganda.</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4 flex justify-center">
                <svg viewBox="0 0 240 165" class="w-full max-w-[260px] h-auto" role="img" aria-label="Ilustrasi semarak pemilihan hybrid 19 Desember 2026">
                    <rect x="8" y="8" width="224" height="149" rx="16" class="fill-white/5 stroke-white/15" stroke-width="1.5" />
                    <!-- Kalender Mini 19 Des -->
                    <rect x="82" y="24" width="76" height="68" rx="12" class="fill-[#2C2824] stroke-[#E6B85C]" stroke-width="1.8" />
                    <rect x="82" y="24" width="76" height="20" rx="10" class="fill-[#E6B85C]" />
                    <text x="120" y="37" text-anchor="middle" font-size="9.5" font-weight="800" class="fill-[#2C2824]">DES 2026</text>
                    <text x="120" y="67" text-anchor="middle" font-size="24" font-weight="800" class="fill-white">19</text>
                    <text x="120" y="82" text-anchor="middle" font-size="8.5" font-weight="700" class="fill-[#9CB576]">SABTU</text>

                    <!-- Bintang & Aksen Meriah -->
                    <path d="M46 44 L49 50 L55 50 L50 54 L52 60 L46 56 L40 60 L42 54 L37 50 L43 50 Z" class="fill-[#E6B85C]" />
                    <path d="M194 42 L196 47 L201 47 L197 50 L198 55 L194 52 L190 55 L191 50 L187 47 L192 47 Z" class="fill-[#9CB576]" />

                    <text x="120" y="114" text-anchor="middle" font-size="10.5" font-weight="800" class="fill-[#F3D28A]">
                        TPS Luring + E-Voting
                    </text>
                    <text x="120" y="132" text-anchor="middle" font-size="10" font-weight="600" class="fill-[#F3EFE6]/90">
                        Suara Warga, Harapan Bersama
                    </text>
                </svg>
            </div>
        </div>
    </section>

    <!-- TIMELINE PROSES JELANG PEMUNGUTAN SUARA RT.05B RW.02 -->
    <section id="timeline-demokrasi" class="max-w-6xl mx-auto px-4 pt-12">
        <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-6 sm:p-8 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 border-b border-rumah-pebble/20 dark:border-[#322E28] pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Tahapan Resmi</span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] mt-1">
                        Timeline Proses Jelang Pemungutan Suara RT.05B RW.02
                    </h2>
                </div>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                    Rangkaian bersejarah pasca serah terima lingkungan hingga pemungutan suara hybrid.
                </p>
            </div>

            <!-- Grid Timeline: Vertikal di Mobile, 5 Kolom Sejajar di Desktop -->
            <ol class="relative border-l-2 border-rumah-amber/60 dark:border-[#E6B85C]/40 ml-3 lg:ml-0 lg:border-l-0 lg:grid lg:grid-cols-5 lg:gap-4 space-y-6 lg:space-y-0">

                <!-- Tahap 1 -->
                <li class="relative pl-6 lg:pl-0">
                    <span class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full bg-rumah-sage border-2 border-rumah-white dark:border-[#1D1B18] lg:hidden"></span>
                    <div class="h-full bg-rumah-sand/50 dark:bg-[#26231F] rounded-2xl p-4 border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] text-[11px] font-extrabold">
                                    Tahap 1 &bull; Selesai
                                </span>
                                <span class="font-mono text-xs font-extrabold text-rumah-pebble dark:text-[#9E9587]">01</span>
                            </div>
                            <div class="text-xs font-extrabold text-rumah-sage dark:text-[#9CB576]">4 Desember 2026</div>
                            <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug">
                                Serah Terima Perumahan + Fasum dari Pengembang
                            </h3>
                        </div>
                        <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Tonggak kemandirian pengelolaan lingkungan dan fasilitas umum bersama warga PPMT.
                        </p>
                    </div>
                </li>

                <!-- Tahap 2 -->
                <li class="relative pl-6 lg:pl-0">
                    <span class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full bg-rumah-sage border-2 border-rumah-white dark:border-[#1D1B18] lg:hidden"></span>
                    <div class="h-full bg-rumah-sand/50 dark:bg-[#26231F] rounded-2xl p-4 border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] text-[11px] font-extrabold">
                                    Tahap 2 &bull; Selesai
                                </span>
                                <span class="font-mono text-xs font-extrabold text-rumah-pebble dark:text-[#9E9587]">02</span>
                            </div>
                            <div class="text-xs font-extrabold text-rumah-sage dark:text-[#9CB576]">5 Desember 2026</div>
                            <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug">
                                Pembentukan Tim Formatur Pemungutan Suara Pemilihan RT.05B RW.02
                            </h3>
                        </div>
                        <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Mandat warga membentuk panitia pelaksana dan pendataan pemilih (DPT) yang independen.
                        </p>
                    </div>
                </li>

                <!-- Tahap 3 -->
                <li class="relative pl-6 lg:pl-0">
                    <span class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full bg-rumah-sage border-2 border-rumah-white dark:border-[#1D1B18] lg:hidden"></span>
                    <div class="h-full bg-rumah-sand/50 dark:bg-[#26231F] rounded-2xl p-4 border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] text-[11px] font-extrabold">
                                    Tahap 3 &bull; Selesai
                                </span>
                                <span class="font-mono text-xs font-extrabold text-rumah-pebble dark:text-[#9E9587]">03</span>
                            </div>
                            <div class="text-xs font-extrabold text-rumah-sage dark:text-[#9CB576]">6–13 Desember 2026</div>
                            <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug">
                                Penjaringan Bacalon Ketua RT
                            </h3>
                        </div>
                        <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                            Pendaftaran dan penjaringan bakal calon Ketua RT.05B RW.02 dari perwakilan warga.
                        </p>
                    </div>
                </li>

                <!-- Tahap 4 (Hari Ini: 15 Desember 2026) -->
                <li class="relative pl-6 lg:pl-0">
                    <span class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full bg-rumah-amber ring-4 ring-rumah-amber/25 border-2 border-rumah-white dark:border-[#1D1B18] lg:hidden"></span>
                    <div class="h-full bg-rumah-amber/15 dark:bg-[#2E2514] rounded-2xl p-4 border-2 border-rumah-amber/70 dark:border-[#E6B85C]/60 flex flex-col justify-between space-y-3 shadow-xs">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-rumah-amber text-rumah-charcoal text-[11px] font-extrabold">
                                    Tahap 4 &bull; Hari Ini
                                </span>
                                <span class="font-mono text-xs font-extrabold text-rumah-charcoal dark:text-[#F3D28A]">04</span>
                            </div>
                            <div class="text-xs font-extrabold text-rumah-charcoal dark:text-[#F3D28A]">15 Desember 2026</div>
                            <h3 class="text-sm font-extrabold text-rumah-charcoal dark:text-white leading-snug">
                                Penetapan Calon Ketua RT
                            </h3>
                        </div>
                        <p class="text-[11px] text-rumah-charcoal/85 dark:text-[#EAE4D7] leading-relaxed">
                            Pengumuman resmi daftar calon tetap beserta nomor urut yang siap dipilih warga.
                        </p>
                    </div>
                </li>

                <!-- Tahap 5 (Puncak Acara: 19 Desember 2026) -->
                <li class="relative pl-6 lg:pl-0">
                    <span class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full bg-rumah-charcoal dark:bg-[#F3EFE6] border-2 border-rumah-white dark:border-[#1D1B18] lg:hidden"></span>
                    <div class="h-full bg-rumah-charcoal dark:bg-[#24211D] text-white rounded-2xl p-4 border border-rumah-charcoal dark:border-[#E6B85C]/40 flex flex-col justify-between space-y-3 shadow-sm">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-rumah-amber/25 text-rumah-amber text-[11px] font-extrabold">
                                    Puncak Acara
                                </span>
                                <span class="font-mono text-xs font-extrabold text-rumah-amber">05</span>
                            </div>
                            <div class="text-xs font-extrabold text-rumah-amber">Sabtu, 19 Desember 2026</div>
                            <h3 class="text-sm font-extrabold text-white leading-snug">
                                Penyampaian Visi Misi Secara Langsung + Pemungutan Suara
                            </h3>
                        </div>
                        <p class="text-[11px] text-rumah-sand/85 leading-relaxed">
                            Pemaparan program kerja kandidat dilanjutkan pemungutan suara Hybrid (TPS + E-Voting).
                        </p>
                    </div>
                </li>

            </ol>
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
                <div class="h-40 bg-rumah-sage dark:bg-[#262D1C] p-4 flex items-center justify-between text-white border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <div class="flex flex-col justify-between h-full">
                        <span class="self-start px-3 py-1 rounded-full bg-black/25 text-[11px] font-bold">Kerja Bakti Rutin</span>
                        <div class="text-xs text-rumah-sand">Minggu Pagi &bull; Fasum &amp; Blok</div>
                    </div>
                    <svg viewBox="0 0 88 88" class="w-20 h-20 shrink-0" role="img" aria-label="Ilustrasi gotong royong">
                        <circle cx="44" cy="44" r="36" class="fill-white/15" />
                        <path d="M26 56 Q44 44 62 56" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" />
                        <circle cx="34" cy="36" r="6" class="fill-[#F3D28A]" />
                        <circle cx="54" cy="36" r="6" class="fill-white" />
                        <path d="M44 22 L44 30 M40 26 L44 22 L48 26" fill="none" stroke="#F3D28A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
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
                <div class="h-40 bg-rumah-amber dark:bg-[#2E2514] p-4 flex items-center justify-between text-rumah-charcoal dark:text-[#F3EFE6] border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <div class="flex flex-col justify-between h-full">
                        <span class="self-start px-3 py-1 rounded-full bg-black/15 dark:bg-white/10 text-[11px] font-bold">Musyawarah Warga</span>
                        <div class="text-xs font-semibold opacity-90">Malam Minggu &bull; Balai Warga</div>
                    </div>
                    <svg viewBox="0 0 88 88" class="w-20 h-20 shrink-0" role="img" aria-label="Ilustrasi musyawarah warga">
                        <circle cx="44" cy="44" r="36" class="fill-black/10 dark:fill-white/10" />
                        <rect x="25" y="28" width="38" height="30" rx="6" class="fill-white dark:fill-[#1D1B18]" />
                        <line x1="32" y1="38" x2="56" y2="38" stroke="#6B8249" stroke-width="2.5" stroke-linecap="round" />
                        <line x1="32" y1="47" x2="49" y2="47" stroke="#3A352F" stroke-width="2.5" stroke-linecap="round" class="dark:stroke-[#F3EFE6]" />
                    </svg>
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
                <div class="h-40 bg-rumah-charcoal dark:bg-[#26231F] p-4 flex items-center justify-between text-white border-b border-rumah-pebble/15 dark:border-[#38332C]">
                    <div class="flex flex-col justify-between h-full">
                        <span class="self-start px-3 py-1 rounded-full bg-rumah-amber/25 text-rumah-amber text-[11px] font-bold">Sosial &amp; Keluarga</span>
                        <div class="text-xs text-rumah-sand/85">Akhir Pekan &bull; Lingkungan PPMT</div>
                    </div>
                    <svg viewBox="0 0 88 88" class="w-20 h-20 shrink-0" role="img" aria-label="Ilustrasi kebersamaan warga">
                        <circle cx="44" cy="44" r="36" class="fill-white/10" />
                        <circle cx="33" cy="42" r="9" class="fill-[#E6B85C]" />
                        <circle cx="55" cy="42" r="9" class="fill-[#9CB576]" />
                        <path d="M24 60 Q44 50 64 60" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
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
                            Masuk ke portal untuk mengecek kesiapan hak suara pemilihan <strong>19 Desember 2026</strong>, mengakses peta kavling internal, direktori warga, dan Pasar Tetangga UMKM—atau ajukan pendaftaran jika Anda warga baru.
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
                            Cek status hak suara kavling Anda untuk pemilihan <strong>Sabtu, 19 Desember 2026 (Hybrid)</strong>, pantau pengumuman paguyuban, serta akses direktori tetangga melalui ruang kerja warga.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <a href="/warga/pemilihan"
                               class="flex-1 py-3 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal font-extrabold text-xs sm:text-sm text-center shadow transition">
                                Panel Pemilihan Warga
                            </a>
                            <a href="/dashboard"
                               class="py-3 px-4 rounded-xl bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand/70 dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/35 dark:border-[#433D35] font-semibold text-xs sm:text-sm text-center transition">
                                Beranda Warga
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