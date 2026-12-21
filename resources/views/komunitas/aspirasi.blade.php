@extends('layouts.app')

@section('title', 'Aspirasi & Petisi Kolektif — Komunitas PPMT Digital')

@section('content')
<div x-data="ppmtAspirasiPage()" x-init="init()" @keydown.escape.window="signModalAspiration = null" class="max-w-6xl mx-auto px-4 py-8 space-y-6">

    <!-- Header Halaman -->
    <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 sm:p-5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Aspirasi &amp; Petisi Kolektif PPMT</h1>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Kanal konsolidasi warga terverifikasi &bull; 1 Kavling = 1 dukungan sah untuk audiensi terukur &bull; Identitas pengirim dirahasiakan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a x-show="me?.has_admin_access"
               x-cloak
               href="/pengurus/aspirasi"
               class="px-3 py-1.5 rounded-xl bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal text-xs font-bold transition">
                Kurasi Pengurus &nearr;
            </a>
            <a href="/komunitas" class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline">
                &larr; Kembali ke Komunitas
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
                    <a href="/komunitas/pasar-tetangga"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Pasar</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/komunitas/agenda"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Agenda</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/peta-kavling"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Peta Kavling</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/publikasi/pengumuman"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:hover:bg-rumah-sage/25 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Pengumuman</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <div class="hidden lg:block my-2 border-t border-rumah-pebble/15 dark:border-[#322E28]"></div>

                    <a href="/komunitas/aspirasi"
                       aria-current="page"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Aspirasi</span>
                        <span x-show="openAspirationsCount > 0"
                              class="absolute top-1 right-1 lg:static px-1.5 py-0.5 rounded-full text-[9px] lg:text-[10px] font-extrabold bg-rumah-amber text-rumah-charcoal shrink-0"
                              x-text="openAspirationsCount"></span>
                    </a>

                    <a href="/komunitas?tab=kas"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Kas &amp; Iuran</span>
                    </a>

                    <a href="/komunitas?tab=directory"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Direktori</span>
                    </a>

                    <a href="/komunitas?tab=minutes"
                       class="relative w-[68px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-none truncate w-full">Notulensi</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- KONTEN UTAMA KANAN (SATU KOLOM: BANNER -> COMPOSER ALA FACEBOOK -> FILTER -> FEED) -->
        <div class="lg:col-span-9 space-y-5 min-w-0">

            <!-- Banner Ringkas Prinsip 1 Kavling = 1 Suara -->
            <div class="bg-rumah-charcoal dark:bg-[#26231F] text-white rounded-2xl p-4 sm:p-5 shadow-sm border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-rumah-amber/20 border border-rumah-amber/35 text-rumah-amber text-[11px] font-bold">
                        <span>1 Kavling = 1 Dukungan Sah &bull; Mode Anonim</span>
                    </div>
                    <h2 class="text-base sm:text-lg font-extrabold">Aspirasi &amp; Petisi Kolektif Lingkungan PPMT</h2>
                    <p class="text-xs text-rumah-sand/85 leading-relaxed">
                        Identitas pengusul dan daftar kavling pendukung tidak ditampilkan di halaman publik untuk melindungi privasi pelapor.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-2.5 shrink-0">
                    <div class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2.5 text-center">
                        <div class="text-lg font-extrabold text-[#E6B85C]" x-text="aspirations.filter(a => ['open', 'submitted'].includes(a.status)).length"></div>
                        <div class="text-[10px] text-rumah-sand/85">Isu Dikawal</div>
                    </div>
                    <div class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2.5 text-center">
                        <div class="text-lg font-extrabold text-[#9CB576]" x-text="aspirations.filter(a => a.is_signed_by_me).length"></div>
                        <div class="text-[10px] text-rumah-sand/85">Didukung Kavlingmu</div>
                    </div>
                </div>
            </div>

            <!-- COMPOSER ALA FACEBOOK (PALING ATAS) -->
            <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-4 sm:p-5 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-sage dark:text-[#9CB576] flex items-center justify-center font-extrabold text-xs shrink-0">
                        AN
                    </div>
                    <button type="button"
                            @click="composerExpanded = true"
                            class="flex-1 text-left px-4 py-2.5 rounded-full bg-rumah-sand/65 dark:bg-[#26231F] hover:bg-rumah-sand dark:hover:bg-[#2F2B26] text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] transition cursor-pointer">
                        Ada keluhan fasum, drainase, atau garapan? Tulis judul aspirasi di sini...
                    </button>
                </div>

                <!-- Baris Kontrol Cepat ala Facebook -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-rumah-pebble/15 dark:border-[#322E28]">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                @click="composerExpanded = true; showLocationField = true"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-rumah-sand/55 dark:bg-[#26231F] hover:bg-rumah-sand text-rumah-charcoal dark:text-[#EAE4D7] transition cursor-pointer">
                            📍 Lokasi
                        </button>
                        <button type="button"
                                @click="composerExpanded = true; showUnitField = true"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-rumah-sand/55 dark:bg-[#26231F] hover:bg-rumah-sand text-rumah-charcoal dark:text-[#EAE4D7] transition cursor-pointer">
                            🏡 Kavling (Internal)
                        </button>
                        <select x-model="aspirationForm.category"
                                @focus="composerExpanded = true"
                                class="rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/25 dark:border-[#38332C] text-xs font-bold py-1.5">
                            <option value="Infrastruktur & Drainase">Infrastruktur &amp; Drainase</option>
                            <option value="Kualitas Bangunan">Kualitas Bangunan</option>
                            <option value="Lingkungan & Kebersihan">Lingkungan &amp; Kebersihan</option>
                            <option value="Keamanan & Tata Tertib">Keamanan &amp; Tata Tertib</option>
                        </select>
                    </div>

                    <button type="button"
                            @click="composerExpanded = !composerExpanded"
                            class="text-xs font-bold text-rumah-sage dark:text-[#9CB576] hover:underline cursor-pointer"
                            x-text="composerExpanded ? 'Tutup Form' : 'Buka Form'"></button>
                </div>

                <!-- Panel Form Terbuka -->
                <form x-show="composerExpanded"
                      x-cloak
                      @submit.prevent="createAspiration()"
                      class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] space-y-3">

                    <div>
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Judul Aspirasi / Usulan *</label>
                        <input type="text" x-model="aspirationForm.title" required minlength="8"
                               placeholder="Contoh: Perbaikan Saluran Air Blok C yang Meluap"
                               class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div x-show="showLocationField">
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Lokasi / Blok Terdampak</label>
                            <input type="text" x-model="aspirationForm.location_scope"
                                   placeholder="Contoh: Jalan Sisi Barat / Blok C-10 s/d C-20"
                                   class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                        </div>

                        <div x-show="showUnitField">
                            <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kavling Pengusul (Internal / Tersembunyi) *</label>
                            <select x-model="aspirationForm.unit_id" required class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                                <template x-for="m in (me?.memberships || [])" :key="m.id">
                                    <option :value="m.unit.id" x-text="'Kavling ' + m.unit.code"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Uraian Masalah &amp; Harapan Solusi *</label>
                        <textarea x-model="aspirationForm.description" rows="3" required minlength="20"
                                  placeholder="Jelaskan kronologi kondisi lapangan dan solusi yang diharapkan..."
                                  class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#38332C] text-xs"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <span class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">Dipublikasikan secara anonim setelah lolos kurasi singkat.</span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="resetComposer()"
                                    class="px-3.5 py-2 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] text-xs font-bold cursor-pointer">
                                Reset
                            </button>
                            <button type="submit" :disabled="submittingAspiration"
                                    class="px-5 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold shadow-sm transition disabled:opacity-50 cursor-pointer">
                                <span x-show="!submittingAspiration">Kirim Aspirasi</span>
                                <span x-show="submittingAspiration">Mengirim...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Filter Bar -->
            <div class="flex flex-wrap items-center justify-between gap-2 bg-rumah-white dark:bg-[#1D1B18] p-3.5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm">
                <div class="flex flex-wrap gap-2">
                    <select x-model="filterAspirationStatus" class="rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                        <option value="">Semua Status</option>
                        <option value="open">Sedang Digalang</option>
                        <option value="submitted">Diajukan ke Pengembang</option>
                        <option value="resolved">Selesai Ditangani</option>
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

            <!-- Daftar Aspirasi (Judul Dominan + Excerpt) -->
            <div x-show="filteredAspirations.length === 0"
                 class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-xs text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
                Belum ada daftar aspirasi warga pada filter yang dipilih.
            </div>

            <div class="space-y-4">
                <template x-for="asp in filteredAspirations" :key="asp.id">
                    <article class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-3.5">

                        <!-- Meta Ringkas -->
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
                                  x-text="'Diajukan ' + asp.created_at + ' • Anonim'"></span>
                        </div>

                        <!-- Judul Menonjol + Excerpt -->
                        <div class="space-y-1.5">
                            <h3 class="text-lg sm:text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug tracking-tight"
                                x-text="asp.title"></h3>
                            <div x-show="asp.location_scope" class="text-[11px] font-semibold text-rumah-sage dark:text-[#9CB576]">
                                📍 <span x-text="asp.location_scope"></span>
                            </div>
                            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed"
                               :class="expandedIds.includes(asp.id) ? 'whitespace-pre-line' : 'line-clamp-2'"
                               x-text="asp.description"></p>
                            <button type="button"
                                    x-show="(asp.description || '').length > 140"
                                    @click="toggleExpand(asp.id)"
                                    class="text-[11px] font-bold text-rumah-sage dark:text-[#9CB576] hover:underline cursor-pointer"
                                    x-text="expandedIds.includes(asp.id) ? 'Ringkas uraian' : 'Baca selengkapnya'"></button>
                        </div>

                        <!-- Progress Dukungan Kolektif -->
                        <div class="p-3 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                                    Dukungan Kolektif:
                                    <span class="text-rumah-sage dark:text-[#9CB576] text-sm font-extrabold" x-text="asp.signatures_count"></span>
                                    <span class="text-rumah-pebble dark:text-[#B5ADA0] font-normal" x-text="' / ' + asp.target_signatures + ' kavling target'"></span>
                                </span>
                                <span class="text-[11px] font-bold text-rumah-charcoal dark:text-[#EAE4D7]"
                                      x-text="Math.min(100, Math.round((asp.signatures_count / Math.max(1, asp.target_signatures)) * 100)) + '%'"></span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-rumah-pebble/20 dark:bg-[#38332C] overflow-hidden">
                                <div class="h-full rounded-full bg-rumah-sage dark:bg-[#9CB576] transition-all duration-300"
                                     :style="'width: ' + Math.min(100, Math.round((asp.signatures_count / Math.max(1, asp.target_signatures)) * 100)) + '%'">
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Tindak Lanjut Pengembang (Excerpt / Expandable) -->
                        <div x-show="asp.developer_response"
                             class="p-3 rounded-xl bg-indigo-50/80 dark:bg-indigo-950/35 border border-indigo-200 dark:border-indigo-800/60 text-xs space-y-1">
                            <div class="font-bold text-indigo-950 dark:text-indigo-200">Catatan Tindak Lanjut / Audiensi:</div>
                            <p class="text-indigo-900 dark:text-indigo-100/90 leading-relaxed line-clamp-2"
                               x-text="asp.developer_response"></p>
                        </div>

                        <!-- Kesaksian Lapangan Anonim -->
                        <div x-show="asp.testimonials?.length > 0" class="space-y-1.5">
                            <div class="text-[11px] font-bold text-rumah-pebble dark:text-[#B5ADA0]">Kesaksian Lapangan Anonim (<span x-text="asp.testimonials.length"></span>):</div>
                            <div class="space-y-1.5 max-h-32 overflow-y-auto pr-1">
                                <template x-for="(t, idx) in asp.testimonials" :key="idx">
                                    <div class="px-3 py-1.5 rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/50 text-[11px] text-rumah-charcoal dark:text-[#EAE4D7]">
                                        <span class="font-mono font-bold text-amber-900 dark:text-amber-300" x-text="'[Warga #' + (idx + 1) + '] '"></span>
                                        <span x-text="t.note"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Aksi Warga -->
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

                            <a x-show="me?.has_admin_access"
                               x-cloak
                               href="/pengurus/aspirasi"
                               class="text-[11px] font-bold text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-charcoal dark:hover:text-white">
                                Kelola di Panel Pengurus &nearr;
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </div>
    </div>

    <!-- Modal Dukung Aspirasi -->
    <div x-show="signModalAspiration !== null"
         x-cloak
         class="fixed inset-0 z-50 !mt-0 flex items-center justify-center p-3 sm:p-4 bg-black/70 backdrop-blur-xs overflow-y-auto">
        <div @click.away="signModalAspiration = null"
             class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-xl border border-rumah-pebble/25 dark:border-[#38332C] w-full max-w-[calc(100vw-1.5rem)] sm:max-w-md max-h-[90dvh] flex flex-col overflow-hidden my-auto">
            <div class="px-5 py-4 bg-rumah-charcoal dark:bg-[#1A1815] text-white flex items-center justify-between gap-3 shrink-0 border-b border-white/10 dark:border-[#38332C]">
                <div>
                    <h3 class="text-sm font-extrabold">Dukungan Resmi Kavling</h3>
                    <p class="text-[11px] text-rumah-amber">1 Kavling = 1 Suara Sah &bull; Identitas Tidak Ditampilkan</p>
                </div>
                <button type="button" @click="signModalAspiration = null" class="text-white/80 hover:text-white text-sm p-1 cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitSignature()" class="p-5 space-y-4 overflow-y-auto">
                <div class="p-3 rounded-xl bg-rumah-sand/55 dark:bg-[#26231F] border border-rumah-pebble/25 dark:border-[#38332C] text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] leading-snug"
                     x-text="signModalAspiration?.title"></div>

                <div>
                    <label class="block text-xs font-semibold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Pilih Kavling yang Mewakili (Internal) *</label>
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

</div>
@endsection

@push('scripts')
<script>
function ppmtAspirasiPage() {
    return {
        token: localStorage.getItem('ppmt_token'),
        me: null,
        aspirations: [],
        expandedIds: [],
        composerExpanded: false,
        showLocationField: true,
        showUnitField: true,
        filterAspirationStatus: '',
        filterAspirationCategory: '',
        toastMessage: '',
        toastType: 'success',
        submittingAspiration: false,
        submittingSign: false,
        signModalAspiration: null,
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

            await this.loadAspirations();
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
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

        toggleExpand(id) {
            if (this.expandedIds.includes(id)) {
                this.expandedIds = this.expandedIds.filter(x => x !== id);
            } else {
                this.expandedIds.push(id);
            }
        },

        resetComposer() {
            this.aspirationForm.title = '';
            this.aspirationForm.location_scope = '';
            this.aspirationForm.description = '';
            this.composerExpanded = false;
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
                    this.resetComposer();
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
        }
    }
}
</script>
@endpush