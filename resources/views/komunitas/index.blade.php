@extends('layouts.app')

@section('title', 'Komunitas, Aspirasi & Peta Kavling — PPMT Digital')

@section('content')
<div x-data="ppmtCommunity()" x-init="init()" @keydown.escape.window="selectedMinute = null; signModalAspiration = null; reviewModalAspiration = null" class="max-w-6xl mx-auto px-4 py-8 space-y-6">

    <!-- Header Halaman -->
    <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 sm:p-5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm">
        <h1 class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Komunitas &amp; Peta Lingkungan PPMT</h1>
        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Eksklusif bagi warga terverifikasi &bull; Aspirasi kolektif, transparansi kas, arsip musyawarah &amp; ekonomi tetangga.</p>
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

    <!-- Layout Sidebar Kiri (Desktop) / Tile Persegi Horizontal (Mobile) + Konten Kanan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- SIDEBAR KIRI / BARIS TILE MOBILE -->
        <aside class="lg:col-span-3 space-y-4 lg:sticky lg:top-6 min-w-0">
            <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-xl lg:rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm overflow-hidden">
                <div class="hidden lg:flex px-4 py-3 bg-rumah-sand/70 dark:bg-[#26231F] border-b border-rumah-pebble/20 dark:border-[#38332C] items-center gap-2">
                    <svg class="w-4 h-4 text-rumah-charcoal dark:text-[#F3EFE6] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" y1="6" x2="20" y2="6"></line>
                        <line x1="4" y1="12" x2="20" y2="12"></line>
                        <line x1="4" y1="18" x2="20" y2="18"></line>
                    </svg>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rumah-charcoal dark:text-[#F3EFE6]">Kanal &amp; Menu Komunitas</span>
                </div>

                <nav class="no-scrollbar p-1.5 lg:p-2 flex flex-row lg:flex-col items-stretch gap-1 overflow-x-auto lg:overflow-visible text-xs font-bold" aria-label="Navigasi Komunitas">
                    <!-- Grup Tautan Halaman Mandiri -->
                    <a href="/komunitas/pasar-tetangga"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg bg-rumah-sage/15 dark:bg-[#242C1A] lg:bg-transparent flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l1-5h16l1 5"></path>
                                    <path d="M5 9v11h14V9"></path>
                                    <path d="M9 20v-6h6v6"></path>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Pasar</span>
                        </span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/komunitas/agenda"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg bg-rumah-sage/15 dark:bg-[#242C1A] lg:bg-transparent flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Agenda</span>
                        </span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/peta-kavling"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg bg-rumah-sage/15 dark:bg-[#242C1A] lg:bg-transparent flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                                    <line x1="8" y1="2" x2="8" y2="18"></line>
                                    <line x1="16" y1="6" x2="16" y2="22"></line>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Peta Kavling</span>
                        </span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/publikasi/pengumuman"
                    class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg bg-rumah-sage/15 dark:bg-[#242C1A] lg:bg-transparent flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Pengumuman</span>
                        </span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <div class="hidden lg:block my-2 border-t border-rumah-pebble/15 dark:border-[#322E28]"></div>

                    <!-- Grup Tab Internal -->
                    <button type="button" @click="setTab('aspirasi')"
                            :class="tab === 'aspirasi' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span :class="tab === 'aspirasi' ? 'bg-white/15 dark:bg-black/10 lg:bg-transparent' : 'bg-rumah-sand/70 dark:bg-[#26231F] lg:bg-transparent'"
                                  class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Aspirasi</span>
                        </span>
                        <span x-show="openAspirationsCount > 0"
                              :class="tab === 'aspirasi' ? 'bg-rumah-amber text-rumah-charcoal' : 'bg-rumah-sage/25 text-rumah-charcoal dark:text-[#C5DC9E]'"
                              class="absolute top-1 right-1 lg:static px-1.5 py-0.2 rounded-full text-[9px] lg:text-[10px] font-extrabold shrink-0"
                              x-text="openAspirationsCount"></span>
                    </button>

                    <button type="button" @click="setTab('kas')"
                            :class="tab === 'kas' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span :class="tab === 'kas' ? 'bg-white/15 dark:bg-black/10 lg:bg-transparent' : 'bg-rumah-sand/70 dark:bg-[#26231F] lg:bg-transparent'"
                                  class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Kas &amp; Iuran</span>
                        </span>
                    </button>

                    <button type="button" @click="setTab('directory')"
                            :class="tab === 'directory' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span :class="tab === 'directory' ? 'bg-white/15 dark:bg-black/10 lg:bg-transparent' : 'bg-rumah-sand/70 dark:bg-[#26231F] lg:bg-transparent'"
                                  class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Direktori</span>
                        </span>
                    </button>

                    <button type="button" @click="setTab('minutes')"
                            :class="tab === 'minutes' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="flex flex-col lg:flex-row items-center gap-1 lg:gap-2.5 min-w-0 w-full">
                            <span :class="tab === 'minutes' ? 'bg-white/15 dark:bg-black/10 lg:bg-transparent' : 'bg-rumah-sand/70 dark:bg-[#26231F] lg:bg-transparent'"
                                  class="w-8 h-8 lg:w-auto lg:h-auto rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                            </span>
                            <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Notulensi</span>
                        </span>
                    </button>
                </nav>
            </div>
        </aside>

        <!-- KONTEN UTAMA KANAN -->
        <div class="lg:col-span-9 space-y-6 min-w-0">

            <!-- BAGIAN 1: ASPIRASI & PETISI KOLEKTIF WARGA -->
            <div x-show="tab === 'aspirasi'" x-cloak class="space-y-6">

                <!-- Banner Penjelasan Prinsip 1 Kavling = 1 Suara -->
                <div class="bg-rumah-charcoal dark:bg-[#26231F] text-white rounded-2xl p-5 sm:p-6 shadow-sm border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-rumah-amber/20 border border-rumah-amber/35 text-rumah-amber text-[11px] font-bold">
                            <span>Kanal Konsolidasi Warga &bull; 1 Kavling = 1 Dukungan Sah</span>
                        </div>
                        <h2 class="text-lg sm:text-xl font-extrabold">Aspirasi &amp; Petisi Kolektif Lingkungan PPMT</h2>
                        <p class="text-xs text-rumah-sand/85 leading-relaxed">
                            Himpun keluhan fasilitas umum, drainase, maupun kualitas garapan unit secara terukur. Dukungan dicatat per nomor kavling resmi sebagai dasar audiensi satu pintu bersama pengembang maupun pemangku wilayah.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 shrink-0">
                        <div class="bg-white/10 border border-white/15 rounded-xl px-4 py-3 text-center">
                            <div class="text-xl font-extrabold text-[#E6B85C]" x-text="aspirations.filter(a => ['open', 'submitted'].includes(a.status)).length"></div>
                            <div class="text-[11px] text-rumah-sand/85">Isu Dikawal</div>
                        </div>
                        <div class="bg-white/10 border border-white/15 rounded-xl px-4 py-3 text-center">
                            <div class="text-xl font-extrabold text-[#9CB576]" x-text="aspirations.filter(a => a.is_signed_by_me).length"></div>
                            <div class="text-[11px] text-rumah-sand/85">Didukung Kavlingmu</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                    <!-- Daftar Petisi & Aspirasi (8 Kolom) -->
                    <div class="xl:col-span-8 space-y-4">
                        <!-- Filter Bar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-rumah-white dark:bg-[#1D1B18] p-3.5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm">
                            <div class="flex flex-wrap gap-2">
                                <select x-model="filterAspirationStatus" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                                    <option value="">Semua Status</option>
                                    <option value="open">Sedang Digalang</option>
                                    <option value="submitted">Diajukan ke Pengembang</option>
                                    <option value="resolved">Selesai Ditangani</option>
                                    <option value="pending" x-show="me?.has_admin_access">Menunggu Kurasi</option>
                                </select>
                                <select x-model="filterAspirationCategory" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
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

                        <div x-show="filteredAspirations.length === 0"
                             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-xs text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
                            Belum ada daftar aspirasi warga pada filter yang dipilih.
                        </div>

                        <div class="space-y-4">
                            <template x-for="asp in filteredAspirations" :key="asp.id">
                                <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">

                                    <!-- Header Kartu: Kategori, Status, Tanggal -->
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
                                                  x-text="aspirationStatusLabel(asp.status)">
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-rumah-pebble dark:text-[#9E9587]"
                                              x-text="'Diajukan ' + asp.created_at + (asp.author_unit ? ' • Kav. ' + asp.author_unit : '')"></span>
                                    </div>

                                    <!-- Judul, Lokasi & Deskripsi -->
                                    <div class="space-y-2">
                                        <h3 class="text-base font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="asp.title"></h3>
                                        <div x-show="asp.location_scope" class="text-xs font-semibold text-rumah-sage dark:text-[#9CB576]">
                                            Lokasi / Cakupan: <span class="font-normal text-rumah-charcoal dark:text-[#EAE4D7]" x-text="asp.location_scope"></span>
                                        </div>
                                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed whitespace-pre-line" x-text="asp.description"></p>
                                    </div>

                                    <!-- Progress Bar Dukungan Kavling -->
                                    <div class="p-3.5 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-2.5">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                                                Dukungan Kolektif:
                                                <span class="text-rumah-sage dark:text-[#9CB576] text-sm font-extrabold" x-text="asp.signatures_count"></span>
                                                <span class="text-rumah-pebble dark:text-[#B5ADA0] font-normal" x-text="' / ' + asp.target_signatures + ' kavling target'"></span>
                                            </span>
                                            <span class="text-[11px] font-bold text-rumah-charcoal dark:text-[#EAE4D7]"
                                                  x-text="Math.min(100, Math.round((asp.signatures_count / Math.max(1, asp.target_signatures)) * 100)) + '%'"></span>
                                        </div>

                                        <div class="w-full h-2.5 rounded-full bg-rumah-pebble/20 dark:bg-[#38332C] overflow-hidden">
                                            <div class="h-full rounded-full bg-rumah-sage dark:bg-[#9CB576] transition-all duration-300"
                                                 :style="'width: ' + Math.min(100, Math.round((asp.signatures_count / Math.max(1, asp.target_signatures)) * 100)) + '%'">
                                            </div>
                                        </div>

                                        <!-- Daftar Kode Kavling Pendukung -->
                                        <div x-show="asp.signed_unit_codes.length > 0" class="pt-1 flex flex-wrap items-center gap-1">
                                            <span class="text-[10px] font-semibold text-rumah-pebble dark:text-[#B5ADA0] mr-1">Kavling pendukung:</span>
                                            <template x-for="code in asp.signed_unit_codes" :key="code">
                                                <span class="px-1.5 py-0.5 rounded bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] text-[10px] font-mono font-bold text-rumah-charcoal dark:text-[#EAE4D7]"
                                                      x-text="code"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Catatan Tindak Lanjut / Hasil Audiensi Pengembang -->
                                    <div x-show="asp.developer_response"
                                         class="p-3.5 rounded-xl bg-indigo-50/80 dark:bg-indigo-950/35 border border-indigo-200 dark:border-indigo-800/60 text-xs space-y-1">
                                        <div class="font-bold text-indigo-950 dark:text-indigo-200">Catatan Tindak Lanjut / Audiensi Pengembang:</div>
                                        <p class="text-indigo-900 dark:text-indigo-100/90 leading-relaxed whitespace-pre-line" x-text="asp.developer_response"></p>
                                    </div>

                                    <!-- Kesaksian Singkat Warga Terdampak -->
                                    <div x-show="asp.testimonials.length > 0" class="space-y-1.5">
                                        <div class="text-[11px] font-bold text-rumah-pebble dark:text-[#B5ADA0]">Kesaksian Lapangan Kavling (<span x-text="asp.testimonials.length"></span>):</div>
                                        <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                                            <template x-for="(t, idx) in asp.testimonials" :key="idx">
                                                <div class="px-3 py-2 rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50 text-[11px] text-rumah-charcoal dark:text-[#EAE4D7]">
                                                    <span class="font-mono font-bold text-amber-900 dark:text-amber-300" x-text="'[' + t.unit_code + '] '"></span>
                                                    <span x-text="t.note"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Tombol Aksi Warga & Kontrol Kurasi Pengurus -->
                                    <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <template x-if="['open', 'submitted'].includes(asp.status) && !asp.is_signed_by_me">
                                                <button type="button"
                                                        @click="openSignModal(asp)"
                                                        class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition cursor-pointer">
                                                    &#9997; Dukung Atas Nama Kavling
                                                </button>
                                            </template>

                                            <template x-if="asp.is_signed_by_me">
                                                <div class="flex items-center gap-2">
                                                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border border-rumah-sage/40 text-xs font-bold">
                                                        &#10003; Kavling Anda Mendukung
                                                    </span>
                                                    <button type="button"
                                                            @click="openSignModal(asp)"
                                                            class="text-[11px] font-semibold text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-charcoal dark:hover:text-white underline cursor-pointer">
                                                        + Tambah Kesaksian
                                                    </button>
                                                </div>
                                            </template>
                                        </div>

                                        <div x-show="me?.has_admin_access" class="flex flex-wrap items-center gap-1.5">
                                            <button type="button"
                                                    @click="copyAspirationBrief(asp)"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rumah-sand/70 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#EAE4D7] text-[11px] font-bold transition cursor-pointer"
                                                    title="Salin teks ringkasan untuk surat atau WhatsApp audiensi">
                                                Salin Rekap
                                            </button>
                                            <button type="button"
                                                    @click="openReviewModal(asp)"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rumah-white dark:bg-[#26231F] hover:bg-rumah-sand/70 dark:hover:bg-[#2F2B26] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#38332C] text-[11px] font-bold transition cursor-pointer">
                                                Kelola Status
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </div>

                    <!-- Form Ajukan Aspirasi Baru (4 Kolom) -->
                    <div class="xl:col-span-4 bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                        <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                            <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Ajukan Aspirasi Lingkungan</h3>
                            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Laporkan masalah fasum, drainase, atau garapan bangunan yang berdampak kolektif.</p>
                        </div>

                        <form @submit.prevent="createAspiration()" class="space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kavling Pengusul *</label>
                                <select x-model="aspirationForm.unit_id" required class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                                    <template x-for="m in (me?.memberships || [])" :key="m.id">
                                        <option :value="m.unit.id" x-text="'Kavling ' + m.unit.code"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kategori Isu *</label>
                                <select x-model="aspirationForm.category" required class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                                    <option value="Infrastruktur & Drainase">Infrastruktur &amp; Drainase</option>
                                    <option value="Kualitas Bangunan">Kualitas Bangunan</option>
                                    <option value="Lingkungan & Kebersihan">Lingkungan &amp; Kebersihan</option>
                                    <option value="Keamanan & Tata Tertib">Keamanan &amp; Tata Tertib</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Judul Aspirasi / Usulan *</label>
                                <input type="text" x-model="aspirationForm.title" required minlength="8"
                                       placeholder="Contoh: Perbaikan Saluran Air Blok C yang Meluap"
                                       class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Lokasi / Blok Terdampak</label>
                                <input type="text" x-model="aspirationForm.location_scope"
                                       placeholder="Contoh: Jalan Sisi Barat / Blok C-10 s/d C-20"
                                       class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Uraian Masalah &amp; Harapan Solusi *</label>
                                <textarea x-model="aspirationForm.description" rows="4" required minlength="20"
                                          placeholder="Jelaskan kronologi kondisi lapangan dan solusi yang diharapkan dari pengembang atau paguyuban..."
                                          class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                            </div>

                            <button type="submit" :disabled="submittingAspiration"
                                    class="w-full py-2.5 px-4 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer">
                                <span x-show="!submittingAspiration">Kirim Usulan Aspirasi</span>
                                <span x-show="submittingAspiration">Mengirim...</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: TRANSPARANSI KAS PAGUYUBAN & KARTU IURAN SAMPAH -->
            <div x-show="tab === 'kas'" x-cloak class="space-y-6">

                <div class="bg-rumah-charcoal dark:bg-[#26231F] text-white rounded-2xl p-5 sm:p-6 shadow-sm border border-rumah-pebble/20 dark:border-[#38332C] space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-white/10 pb-3">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-rumah-amber">Laporan Transparansi Keuangan Paguyuban</div>
                            <h2 class="text-lg font-extrabold">Kas Lingkungan &amp; Iuran Sampah (Rp 20.000 / Tgl 1)</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-xs text-rumah-sand font-semibold">Bulan Laporan:</label>
                            <input type="month"
                                   x-model="treasuryMonth"
                                   @change="loadTreasuryReport()"
                                   class="rounded-xl border-white/20 bg-white/10 text-white text-xs font-bold focus:border-rumah-amber focus:ring-rumah-amber">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-white/10 rounded-xl p-4 border border-white/15">
                            <div class="text-[11px] text-rumah-sand/85 font-semibold">Saldo Kas Paguyuban</div>
                            <div class="text-lg sm:text-xl font-extrabold text-[#E6B85C] mt-1"
                                 x-text="formatRupiah(treasuryReport?.summary?.current_balance ?? 0)"></div>
                            <div class="text-[11px] text-rumah-sand/75 mt-0.5">Total saldo bersih kas</div>
                        </div>

                        <div class="bg-white/10 rounded-xl p-4 border border-white/15">
                            <div class="text-[11px] text-rumah-sand/85 font-semibold" x-text="'Pemasukan (' + (treasuryReport?.period_label || '') + ')'"></div>
                            <div class="text-lg sm:text-xl font-extrabold text-white mt-1"
                                 x-text="formatRupiah(treasuryReport?.summary?.month_income ?? 0)"></div>
                            <div class="text-[11px] text-rumah-sand/75 mt-0.5">Iuran &amp; pemasukan kas</div>
                        </div>

                        <div class="bg-white/10 rounded-xl p-4 border border-white/15">
                            <div class="text-[11px] text-rumah-sand/85 font-semibold" x-text="'Pengeluaran (' + (treasuryReport?.period_label || '') + ')'"></div>
                            <div class="text-lg sm:text-xl font-extrabold text-rose-300 mt-1"
                                 x-text="formatRupiah(treasuryReport?.summary?.month_expense ?? 0)"></div>
                            <div class="text-[11px] text-rumah-sand/75 mt-0.5">Operasional lingkungan</div>
                        </div>

                        <div class="bg-white/10 rounded-xl p-4 border border-white/15">
                            <div class="text-[11px] text-rumah-sand/85 font-semibold">Partisipasi Iuran Sampah</div>
                            <div class="text-lg sm:text-xl font-extrabold text-[#9CB576] mt-1">
                                <span x-text="treasuryReport?.summary?.paid_units ?? 0"></span>
                                <span class="text-xs font-normal text-rumah-sand/80" x-text="'/ ' + (treasuryReport?.summary?.billable_units ?? 0) + ' rumah'"></span>
                            </div>
                            <div class="text-[11px] text-rumah-sand/75 mt-0.5">Sudah melunasi bulan ini</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                    <!-- Kartu Iuran Sampah Kavling Pribadi (5 Kolom) -->
                    <div class="xl:col-span-5 bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                        <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                            <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Kartu Iuran Sampah Kavling Anda</h3>
                            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Tagihan rutin <strong>Rp 20.000</strong> jatuh tempo setiap <strong>tanggal 1</strong>.</p>
                        </div>

                        <template x-for="uDues in (treasuryReport?.my_units_dues || [])" :key="uDues.unit_id">
                            <div class="p-4 rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/50 dark:bg-[#26231F] space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]"
                                          x-text="'Kavling ' + uDues.unit_code + ' (' + uDues.zone + ')'"></span>
                                    <span :class="{
                                            'bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border-rumah-sage/40': uDues.current?.status === 'paid',
                                            'bg-amber-50 dark:bg-amber-950/50 text-amber-900 dark:text-amber-200 border-amber-200 dark:border-amber-800/60': uDues.current?.status === 'unpaid',
                                            'bg-rumah-sand text-rumah-charcoal border-rumah-pebble/30': uDues.current?.status === 'exempt'
                                          }"
                                          class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                          x-text="uDues.current?.status === 'paid' ? 'Lunas' : (uDues.current?.status === 'exempt' ? 'Dibebaskan' : 'Belum Terbayar')">
                                    </span>
                                </div>

                                <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] bg-rumah-white dark:bg-[#1D1B18] rounded-xl border border-rumah-pebble/20 dark:border-[#38332C] overflow-hidden">
                                    <template x-for="h in uDues.history" :key="h.period_month">
                                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="h.period_label"></div>
                                                <div class="text-[11px] text-rumah-pebble dark:text-[#9E9587]" x-text="'Jatuh tempo: ' + h.due_date"></div>
                                            </div>
                                            <div class="text-right">
                                                <span :class="{
                                                        'text-rumah-sage dark:text-[#9CB576]': h.status === 'paid',
                                                        'text-amber-700 dark:text-amber-300': h.status === 'unpaid',
                                                        'text-rumah-pebble dark:text-[#B5ADA0]': h.status === 'exempt'
                                                      }"
                                                      class="font-bold block"
                                                      x-text="h.status === 'paid' ? '✓ Lunas (' + formatRupiah(h.amount) + ')' : (h.status === 'exempt' ? 'Dibebaskan' : 'Tagihan Rp 20.000')">
                                                </span>
                                                <span x-show="h.paid_at" class="text-[10px] text-rumah-pebble dark:text-[#9E9587]"
                                                      x-text="(h.payment_method === 'transfer' ? 'Transfer' : 'Tunai') + ' • ' + h.paid_at"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Rekap Pos & Mutasi Kas Bulanan (7 Kolom) -->
                    <div class="xl:col-span-7 bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-5">
                        <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                            <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]"
                                x-text="'Rekapitulasi & Mutasi Kas — ' + (treasuryReport?.period_label || '')"></h3>
                            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Rincian pemasukan dan penggunaan dana kas paguyuban per kategori.</p>
                        </div>

                        <div x-show="(treasuryReport?.expense_by_category?.length || 0) > 0" class="space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-rumah-pebble dark:text-[#B5ADA0]">Penggunaan Dana per Pos</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="exp in (treasuryReport?.expense_by_category || [])" :key="exp.category">
                                    <div class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/35 border border-rose-200 dark:border-rose-800/60 flex items-center justify-between text-xs">
                                        <span class="font-semibold text-rumah-charcoal dark:text-[#EAE4D7]" x-text="exp.label"></span>
                                        <span class="font-extrabold text-rose-700 dark:text-rose-300" x-text="formatRupiah(exp.total)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-rumah-pebble dark:text-[#B5ADA0]">Catatan Mutasi Kas Bulan Ini</div>

                            <div x-show="(treasuryReport?.recent_transactions?.length || 0) === 0"
                                 class="p-8 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-dashed border-rumah-pebble/30 dark:border-[#38332C] text-center text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                                Belum ada mutasi kas yang tercatat pada bulan ini.
                            </div>

                            <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] border border-rumah-pebble/25 dark:border-[#38332C] rounded-xl overflow-hidden"
                                 x-show="(treasuryReport?.recent_transactions?.length || 0) > 0">
                                <template x-for="tx in (treasuryReport?.recent_transactions || [])" :key="tx.id">
                                    <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                        <div class="space-y-0.5 min-w-0">
                                            <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="tx.description"></div>
                                            <div class="text-[11px] text-rumah-pebble dark:text-[#9E9587]"
                                                 x-text="tx.entry_date_formatted + ' • ' + tx.category_label + ' (' + (tx.payment_method === 'transfer' ? 'Transfer' : 'Tunai') + ')'">
                                            </div>
                                        </div>
                                        <span :class="tx.type === 'income' ? 'text-rumah-sage dark:text-[#9CB576]' : 'text-rose-600 dark:text-rose-300'"
                                              class="font-extrabold shrink-0"
                                              x-text="(tx.type === 'income' ? '+ ' : '- ') + formatRupiah(tx.amount)">
                                        </span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 3: DIREKTORI WARGA TERFILTER PRIVASI -->
            <div x-show="tab === 'directory'" x-cloak class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                    <h2 class="text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Direktori Warga Terverifikasi</h2>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Nomor WhatsApp dan status kepemilikan ditampilkan sesuai pengaturan privasi masing-masing warga (serta terbuka bagi pengurus wilayah pada blok binaannya).</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="resident in residents" :key="resident.id">
                        <div class="p-4 rounded-xl border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/50 dark:bg-[#26231F] space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6]" x-text="resident.name"></div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E]"
                                      x-text="resident.reputation_badge?.label"></span>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="u in resident.units" :key="u.unit_code">
                                    <span class="px-2 py-0.5 rounded bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] text-[11px] font-semibold text-rumah-charcoal dark:text-[#EAE4D7]"
                                          x-text="u.unit_code + ' (' + u.zone + ')' + (u.sub_role ? ' • ' + u.sub_role : '')">
                                    </span>
                                </template>
                            </div>

                            <div class="pt-1 text-xs">
                                <template x-if="resident.phone">
                                    <a :href="'https://wa.me/' + resident.phone.replace(/^0/, '62')" target="_blank"
                                       class="text-rumah-sage dark:text-[#9CB576] font-semibold hover:underline"
                                       x-text="'WA: ' + resident.phone"></a>
                                </template>
                                <template x-if="!resident.phone">
                                    <span class="text-rumah-pebble dark:text-[#9E9587] italic">Nomor WhatsApp disamarkan (Privat)</span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- BAGIAN 4: NOTULENSI MUSYAWARAH & TATA TERTIB PAGUYUBAN -->
            <div x-show="tab === 'minutes'" x-cloak class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-rumah-pebble/15 dark:border-[#322E28] pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Arsip Notulensi Rapat &amp; Tata Tertib Lingkungan</h2>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Dokumen kesepakatan musyawarah warga dan tata tertib yang berlaku di Perumahan Pesona Mandiri Turen.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="/komunitas/agenda"
                           class="px-3 py-2 rounded-xl bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border border-rumah-sage/40 hover:bg-rumah-sage/30 text-xs font-bold transition flex items-center gap-1">
                            <span>Jadwal &amp; Agenda</span>
                            <span class="text-[10px]">&nearr;</span>
                        </a>
                        <select x-model="filterMinuteCategory" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                            <option value="">Semua Dokumen</option>
                            <option value="musyawarah_warga">Musyawarah Warga</option>
                            <option value="tata_tertib">Tata Tertib Lingkungan</option>
                            <option value="rapat_pengurus">Rapat Pengurus</option>
                        </select>
                        <a x-show="me?.can_manage_announcements"
                           href="/pengurus"
                           class="px-3 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#38332C] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] text-xs font-bold transition">
                            + Catat
                        </a>
                    </div>
                </div>

                <div x-show="filteredMinutes.length === 0"
                     class="p-10 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-dashed border-rumah-pebble/30 dark:border-[#38332C] text-center text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                    Belum ada arsip notulensi musyawarah atau tata tertib pada kategori ini.
                </div>

                <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] border border-rumah-pebble/25 dark:border-[#38332C] rounded-xl overflow-hidden" x-show="filteredMinutes.length > 0">
                    <template x-for="m in filteredMinutes" :key="m.id">
                        <button type="button"
                                @click="selectedMinute = m"
                                class="w-full px-5 py-4 flex items-start justify-between gap-4 text-left hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] transition cursor-pointer group">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span :class="m.badgeClass"
                                          class="px-2 py-0.5 rounded-md text-[10px] font-bold border"
                                          x-text="m.category">
                                    </span>
                                    <span x-show="m.visibility === 'internal_pengurus'"
                                          class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border border-rumah-pebble/30 dark:border-[#38332C]">
                                        Internal Pengurus
                                    </span>
                                    <span class="text-[11px] text-rumah-pebble dark:text-[#9E9587] font-medium"
                                          x-text="m.meeting_date_formatted + (m.location ? ' • ' + m.location : '')">
                                    </span>
                                </div>
                                <div class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#9CB576] transition leading-snug"
                                     x-text="m.title">
                                </div>
                                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] line-clamp-2 leading-relaxed" x-text="m.excerpt"></p>
                            </div>
                            <span class="text-rumah-pebble dark:text-[#9E9587] group-hover:text-rumah-charcoal dark:group-hover:text-white group-hover:translate-x-0.5 transition text-lg font-medium shrink-0 mt-1">&rsaquo;</span>
                        </button>
                    </template>
                </div>
            </div>

        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: DUKUNG ASPIRASI ATAS NAMA KAVLING + KESAKSIAN SINGKAT         -->
    <!-- ===================================================================== -->
    <div x-show="signModalAspiration !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="signModalAspiration = null"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0 border-b border-white/10 dark:border-[#38332C]">
                <div>
                    <h3 class="text-sm font-extrabold">Dukungan Resmi Kavling</h3>
                    <p class="text-[11px] text-rumah-amber">1 Kavling = 1 Suara Sah dalam Rekap Audiensi</p>
                </div>
                <button type="button" @click="signModalAspiration = null" class="text-white/80 hover:text-white text-sm p-1 cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitSignature()" class="p-5 space-y-4 overflow-y-auto">
                <div class="p-3 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug"
                     x-text="signModalAspiration?.title"></div>

                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Pilih Kavling yang Mewakili *</label>
                    <select x-model="signForm.unit_id" required class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                        <template x-for="m in (me?.memberships || [])" :key="m.id">
                            <option :value="m.unit.id" x-text="'Kavling ' + m.unit.code"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">
                        Catatan Kesaksian Lapangan <span class="text-rumah-pebble dark:text-[#9E9587] font-normal">(Opsional)</span>
                    </label>
                    <textarea x-model="signForm.note" rows="3" maxlength="255"
                              placeholder="Contoh: Di kavling kami juga mengalami hal serupa di bagian plafon ruang belakang..."
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                    <p class="text-[10px] text-rumah-pebble dark:text-[#9E9587] mt-1">Kesaksian singkat akan dilampirkan bersama kode kavling Anda sebagai bukti lapangan.</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="signModalAspiration = null"
                            class="px-4 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="submittingSign"
                            class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!submittingSign">Simpan Dukungan Kavling</span>
                        <span x-show="submittingSign">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 2: KELOLA STATUS & PROGRES AUDIENSI (KHUSUS PENGURUS)           -->
    <!-- ===================================================================== -->
    <div x-show="reviewModalAspiration !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="reviewModalAspiration = null"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0 border-b border-white/10 dark:border-[#38332C]">
                <div>
                    <h3 class="text-sm font-extrabold">Kurasi &amp; Progres Tindak Lanjut</h3>
                    <p class="text-[11px] text-rumah-amber">Panel Pengurus Paguyuban PPMT</p>
                </div>
                <button type="button" @click="reviewModalAspiration = null" class="text-white/80 hover:text-white text-sm p-1 cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitAspirationReview()" class="p-5 space-y-4 overflow-y-auto">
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
                    <input type="number" x-model.number="reviewForm.target_signatures" min="5" max="91"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Catatan Hasil Audiensi / Respons Pengembang</label>
                    <textarea x-model="reviewForm.developer_response" rows="3"
                              placeholder="Catat perkembangan terbaru, jadwal survei teknis, atau kesepakatan dengan pengembang..."
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="reviewModalAspiration = null"
                            class="px-4 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="submittingReview"
                            class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!submittingReview">Simpan Perubahan</span>
                        <span x-show="submittingReview">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 3: BACA DETAIL NOTULENSI / TATA TERTIB                          -->
    <!-- ===================================================================== -->
    <div x-show="selectedMinute !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="selectedMinute = null"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-lg max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 sm:px-6 py-4 border-b border-rumah-pebble/15 dark:border-[#322E28] flex items-center justify-between gap-3 shrink-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span :class="selectedMinute?.badgeClass"
                          class="px-2 py-0.5 rounded-md text-[10px] font-bold border"
                          x-text="selectedMinute?.category"></span>
                    <span class="text-xs text-rumah-pebble dark:text-[#9E9587]" x-text="selectedMinute?.meeting_date_formatted"></span>
                </div>
                <button type="button" @click="selectedMinute = null" class="text-rumah-pebble dark:text-[#9E9587] hover:text-rumah-charcoal dark:hover:text-white text-sm p-1 cursor-pointer">✕</button>
            </div>
            <div class="p-5 sm:p-6 space-y-3 overflow-y-auto">
                <h3 class="text-base sm:text-lg font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug" x-text="selectedMinute?.title"></h3>
                <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0] space-y-0.5">
                    <div x-show="selectedMinute?.location" x-text="'Lokasi / Forum: ' + selectedMinute?.location"></div>
                    <div x-text="'Dicatat oleh: ' + (selectedMinute?.author || 'Sekretariat Paguyuban PPMT')"></div>
                </div>
                <p class="text-xs sm:text-sm text-rumah-charcoal dark:text-[#EAE4D7] leading-relaxed whitespace-pre-line pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28]"
                   x-text="selectedMinute?.decisions"></p>
            </div>
            <div class="px-5 sm:px-6 py-3.5 bg-rumah-sand/50 dark:bg-[#26231F] border-t border-rumah-pebble/15 dark:border-[#322E28] flex justify-end shrink-0">
                <button type="button" @click="selectedMinute = null"
                        class="px-4 py-2 rounded-xl bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal text-xs font-bold cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function ppmtCommunity() {
    const urlParams = new URLSearchParams(window.location.search);
    const requestedTab = urlParams.get('tab');

    if (requestedTab === 'umkm') {
        window.location.replace('/komunitas/pasar-tetangga');
    } else if (requestedTab === 'agenda') {
        window.location.replace('/komunitas/agenda');
    } else if (requestedTab === 'siteplan') {
        window.location.replace('/peta-kavling');
    }

    const validTabs = ['aspirasi', 'kas', 'directory', 'minutes'];
    const initialTab = validTabs.includes(requestedTab) ? requestedTab : 'aspirasi';
    const currentMonthStr = new Date().toISOString().slice(0, 7);

    return {
        token: localStorage.getItem('ppmt_token'),
        tab: initialTab,
        me: null,
        aspirations: [],
        residents: [],
        meetingMinutes: [],
        selectedMinute: null,
        treasuryMonth: currentMonthStr,
        treasuryReport: null,
        filterAspirationStatus: '',
        filterAspirationCategory: '',
        filterMinuteCategory: '',
        toastMessage: '',
        toastType: 'success',
        submittingAspiration: false,
        submittingSign: false,
        submittingReview: false,
        signModalAspiration: null,
        reviewModalAspiration: null,
        aspirationForm: {
            unit_id: '',
            category: 'Infrastruktur & Drainase',
            title: '',
            location_scope: '',
            description: ''
        },
        signForm: {
            unit_id: '',
            note: ''
        },
        reviewForm: {
            status: 'open',
            target_signatures: 30,
            developer_response: ''
        },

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

            if (!this.me.is_verified) {
                window.location.href = '/dashboard';
                return;
            }

            if (this.me.memberships?.length > 0) {
                this.aspirationForm.unit_id = this.me.memberships[0].unit.id;
                this.signForm.unit_id = this.me.memberships[0].unit.id;
            }

            await Promise.all([
                this.loadAspirations(),
                this.loadDirectory(),
                this.loadMeetingMinutes(),
                this.loadTreasuryReport()
            ]);
        },

        setTab(newTab) {
            this.tab = newTab;
            const url = new URL(window.location);
            url.searchParams.set('tab', newTab);
            window.history.replaceState({}, '', url);
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        },

        get openAspirationsCount() {
            return this.aspirations.filter(a => a.status === 'open' && !a.is_signed_by_me).length;
        },

        get filteredAspirations() {
            return this.aspirations.filter(a => {
                if (this.filterAspirationStatus && a.status !== this.filterAspirationStatus) return false;
                if (this.filterAspirationCategory && a.category !== this.filterAspirationCategory) return false;
                return true;
            });
        },

        aspirationStatusLabel(status) {
            const labels = {
                'pending': 'Menunggu Kurasi',
                'open': '● Penggalangan Dukungan',
                'submitted': 'Diajukan ke Pengembang',
                'resolved': '✓ Selesai Ditangani',
                'rejected': 'Ditolak / Digabung'
            };
            return labels[status] || status;
        },

        get filteredMinutes() {
            if (!this.filterMinuteCategory) return this.meetingMinutes;
            return this.meetingMinutes.filter(m => m.category_code === this.filterMinuteCategory);
        },

        async loadAspirations() {
            const res = await fetch('/api/v1/aspirations', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.aspirations = json.data || [];
            }
        },

        async createAspiration() {
            this.submittingAspiration = true;
            try {
                const res = await fetch('/api/v1/aspirations', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(this.aspirationForm)
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                    this.aspirationForm.title = '';
                    this.aspirationForm.location_scope = '';
                    this.aspirationForm.description = '';
                    await this.loadAspirations();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal mengirim aspirasi.';
                }
            } finally {
                this.submittingAspiration = false;
            }
        },

        openSignModal(asp) {
            this.signModalAspiration = asp;
            this.signForm.unit_id = this.me?.memberships?.[0]?.unit?.id || '';
            this.signForm.note = '';
        },

        async submitSignature() {
            if (!this.signModalAspiration) return;
            this.submittingSign = true;
            try {
                const res = await fetch(`/api/v1/aspirations/${this.signModalAspiration.id}/sign`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(this.signForm)
                });
                const json = await res.json();
                if (res.ok) {
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                    this.signModalAspiration = null;
                    await this.loadAspirations();
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal mencatat dukungan.';
                }
            } finally {
                this.submittingSign = false;
            }
        },

        openReviewModal(asp) {
            this.reviewModalAspiration = asp;
            this.reviewForm.status = asp.status;
            this.reviewForm.target_signatures = asp.target_signatures || 30;
            this.reviewForm.developer_response = asp.developer_response || '';
        },

        async submitAspirationReview() {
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
            const unitList = asp.signed_unit_codes.length > 0 ? asp.signed_unit_codes.join(', ') : '-';
            const lines = [
                `*REKAP ASPIRASI KOLEKTIF WARGA PPMT*`,
                `Kategori: ${asp.category}`,
                `Isu: ${asp.title}`,
                asp.location_scope ? `Lokasi: ${asp.location_scope}` : null,
                `Dukungan Sah: ${asp.signatures_count} Kavling (${unitList})`,
                ``,
                `Uraian:`,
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

        async loadTreasuryReport() {
            const params = new URLSearchParams({ month: this.treasuryMonth });
            const res = await fetch('/api/v1/treasury/public-report?' + params.toString(), { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.treasuryReport = json.data || null;
            }
        },

        async loadDirectory() {
            const res = await fetch('/api/v1/residents/directory', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.residents = json.data || [];
            }
        },

        async loadMeetingMinutes() {
            const res = await fetch('/api/v1/meeting-minutes', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.meetingMinutes = json.data || [];
            }
        }
    }
}
</script>
@endpush