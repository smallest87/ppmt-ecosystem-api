<!DOCTYPE html>
<html lang="id" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Paguyuban Warga PPMT — Perumahan Pesona Mandiri Turen')</title>
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        (function () {
            const storageKey = 'ppmt_theme_mode';
            function getSavedMode() {
                try {
                    const v = localStorage.getItem(storageKey);
                    return (v === 'light' || v === 'dark') ? v : 'light';
                } catch (e) {
                    return 'light';
                }
            }
            function applyTheme(mode) {
                const resolved = (mode === 'dark') ? 'dark' : 'light';
                document.documentElement.classList.toggle('dark', resolved === 'dark');
                document.documentElement.dataset.themeMode = resolved;
            }
            applyTheme(getSavedMode());
        })();
    </script>
</head>
<body class="bg-rumah-sand dark:bg-[#141311] text-rumah-charcoal dark:text-[#F3EFE6] antialiased min-h-screen flex flex-col overflow-x-hidden">

    <!-- BANNER PERINGATAN PERSISTEN SAAT SESI PINJAM AKUN (AUDITED IMPERSONATION) AKTIF -->
    <div x-data="{
            isImpersonated: sessionStorage.getItem('ppmt_is_impersonated') === '1',
            targetName: sessionStorage.getItem('ppmt_impersonated_name') || 'Warga',
            stopping: false,
            async verifySession() {
                const token = localStorage.getItem('ppmt_token');
                if (!token) {
                    this.isImpersonated = false;
                    sessionStorage.removeItem('ppmt_is_impersonated');
                    return;
                }
                try {
                    const res = await fetch('/api/v1/me', {
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const json = await res.json();
                        const data = json.data || {};
                        const active = Boolean(data.is_impersonated);
                        this.isImpersonated = active;
                        this.targetName = data.display_name || data.name || 'Warga';
                        sessionStorage.setItem('ppmt_is_impersonated', active ? '1' : '0');
                        if (active) {
                            sessionStorage.setItem('ppmt_impersonated_name', this.targetName);
                        } else {
                            sessionStorage.removeItem('ppmt_impersonated_name');
                        }
                    }
                } catch (e) {}
            },
            async stopSession() {
                this.stopping = true;
                const token = localStorage.getItem('ppmt_token');
                try {
                    await fetch('/api/v1/auth/stop-impersonation', {
                        method: 'POST',
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    });
                } catch (e) {}
                const restoreToken = sessionStorage.getItem('ppmt_admin_restore_token');
                sessionStorage.removeItem('ppmt_is_impersonated');
                sessionStorage.removeItem('ppmt_impersonated_name');
                sessionStorage.removeItem('ppmt_admin_restore_token');
                sessionStorage.removeItem('ppmt_nav_profile');
                if (restoreToken) {
                    localStorage.setItem('ppmt_token', restoreToken);
                    window.location.href = '/pengurus/buku-induk';
                } else {
                    localStorage.removeItem('ppmt_token');
                    window.location.href = '/';
                }
            }
         }"
         x-init="verifySession()"
         @ppmt-impersonation-state.window="isImpersonated = $event.detail.active; targetName = $event.detail.name || 'Warga'"
         x-show="isImpersonated"
         x-cloak
         class="bg-rose-700 text-white px-4 py-2.5 text-xs sm:text-sm font-medium shadow-md z-50 border-b border-rose-900">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-rose-950/60 text-[11px] font-extrabold uppercase tracking-wider">Sesi Bantuan Teknis</span>
                <span>Anda sedang mengakses sementara akun <strong x-text="targetName"></strong> (tercatat di log keamanan warga).</span>
            </div>
            <button type="button"
                    @click="stopSession()"
                    :disabled="stopping"
                    class="px-3 py-1 rounded-lg bg-white dark:bg-[#1D1B18] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-800 dark:text-rose-300 font-extrabold text-xs shadow-sm transition cursor-pointer">
                <span x-show="!stopping">Akhiri Sesi Bantuan &rarr;</span>
                <span x-show="stopping">Mengakhiri...</span>
            </button>
        </div>
    </div>

    @hasSection('subpage_title')
        <!-- Sub-Page Header (Layar Penuh Terfokus tanpa Navbar Utama) -->
        <header class="bg-white dark:bg-[#1D1B18] text-slate-900 dark:text-[#F3EFE6] border-b border-slate-200 dark:border-[#38332C] sticky top-0 z-40">
            <div class="max-w-6xl mx-auto px-4 h-14 flex items-center gap-3">
                <button type="button"
                        onclick="if (document.referrer && document.referrer.indexOf(window.location.origin) === 0) { window.history.back(); } else if (!localStorage.getItem('ppmt_token')) { window.location.href = '/'; } else { window.location.href = '{{ View::yieldContent('subpage_back_url', '/dashboard') }}'; }"
                        aria-label="Kembali"
                        title="Kembali"
                        class="w-9 h-9 -ml-1.5 rounded-xl flex items-center justify-center text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#26231F] active:bg-slate-200 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 dark:text-[#F3EFE6] tracking-tight truncate">
                        @yield('subpage_title')
                    </h1>
                </div>
            </div>
        </header>
    @else
        <!-- Navbar Utama -->
        <header class="bg-rumah-charcoal dark:bg-[#1A1815] text-white dark:border-b dark:border-[#38332C] shadow-md sticky top-0 z-40"
                x-data="ppmtNavbar()"
                x-init="init()"
                @keydown.escape.window="mobileMenuOpen = false; accountMenuOpen = false">
            <div class="max-w-6xl mx-auto px-4 py-3.5 flex items-center justify-between gap-3">
                <!-- Brand / Logo -->
                <a href="/" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-rumah-sage text-white flex items-center justify-center font-bold shadow shrink-0">
                        PM
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-base leading-tight tracking-wide truncate">PPMT Digital</div>
                        <div class="text-[11px] text-rumah-amber truncate">Perumahan Pesona Mandiri Turen</div>
                    </div>
                </a>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <!-- Navigasi Belum Login (Desktop & Mobile) -->
                    <template x-if="!hasToken">
                        <nav class="flex items-center gap-3 text-sm font-medium shrink-0">
                            <a href="#kegiatan-warga" class="hidden md:inline-block px-3 py-1.5 rounded-lg text-rumah-sand hover:bg-white/10 transition">
                                Kegiatan Warga
                            </a>
                            <a href="#lingkungan" class="hidden md:inline-block px-3 py-1.5 rounded-lg text-rumah-sand hover:bg-white/10 transition">
                                Profil Lingkungan
                            </a>
                            <button type="button"
                                    @click="window.dispatchEvent(new CustomEvent('open-warga-modal', { detail: 'login' }))"
                                    class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs sm:text-sm font-bold transition shadow-sm cursor-pointer">
                                Masuk
                            </button>
                        </nav>
                    </template>

                    <!-- Navigasi Sudah Login: Desktop (md ke atas) -->
                    <template x-if="hasToken">
                        <div class="hidden md:flex items-center gap-3 shrink-0">
                            <nav class="flex items-center gap-1.5 text-sm font-medium">
                                <a href="/dashboard"
                                   class="px-3 py-1.5 rounded-lg hover:bg-white/10 transition {{ request()->is('dashboard') ? 'bg-white/15 text-white font-semibold' : 'text-rumah-sand' }}">
                                    Beranda
                                </a>
                                <a href="/komunitas"
                                   class="px-3 py-1.5 rounded-lg hover:bg-white/10 transition {{ request()->is('komunitas') ? 'bg-white/15 text-white font-semibold' : 'text-rumah-sand' }}">
                                    Komunitas
                                </a>
                            </nav>

                            <!-- Mockup Tombol Notifikasi (Ikon Bel di Sebelah Kiri Menu Akun) -->
                            <div class="relative" x-data="{ notifOpen: false }" @click.away="notifOpen = false">
                                <button type="button"
                                        @click="notifOpen = !notifOpen"
                                        aria-label="Notifikasi"
                                        title="Notifikasi (Mockup)"
                                        class="relative w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 border border-white/15 text-rumah-sand hover:text-white flex items-center justify-center transition cursor-pointer focus:outline-none">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                    </svg>
                                    <!-- Badge Angka Mockup -->
                                    <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none flex items-center justify-center shadow">
                                        3
                                    </span>
                                </button>

                                <!-- Dropdown Mockup Notifikasi -->
                                <div x-show="notifOpen"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="ppmt-account-drawer absolute right-0 mt-2 w-72 rounded-2xl shadow-2xl border border-slate-200 dark:border-[#38332C] overflow-hidden z-50">
                                    <div class="px-4 py-2.5 border-b border-slate-100 dark:border-[#38332C] flex items-center justify-between">
                                        <span class="text-xs font-extrabold text-slate-900 dark:text-[#F3EFE6]">Notifikasi</span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A]">Mockup</span>
                                    </div>
                                    <div class="divide-y divide-slate-100 dark:divide-[#322E28] text-xs">
                                        <div class="px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-[#26231F] transition">
                                            <p class="font-semibold text-slate-800 dark:text-[#F3EFE6]">Info iuran &amp; kegiatan warga terbaru</p>
                                            <p class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-0.5">Baru saja &bull; Pratinjau UI</p>
                                        </div>
                                        <div class="px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-[#26231F] transition">
                                            <p class="font-semibold text-slate-800 dark:text-[#F3EFE6]">Balasan diskusi di Komunitas PPMT</p>
                                            <p class="text-[11px] text-slate-500 dark:text-[#9E9587] mt-0.5">15 menit lalu &bull; Pratinjau UI</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Menu Akun Desktop (Paling Kanan) -->
                            <div class="relative" @click.away="accountMenuOpen = false">
                                <button type="button"
                                        @click="accountMenuOpen = !accountMenuOpen"
                                        aria-label="Menu Akun"
                                        title="Menu Akun"
                                        class="relative w-9 h-9 rounded-full flex items-center justify-center hover:brightness-105 active:scale-95 transition cursor-pointer focus:outline-none">
                                    <template x-if="profile.avatar_url">
                                        <img :src="profile.avatar_url"
                                             :alt="profile.name"
                                             class="w-9 h-9 rounded-full object-cover border border-white/25 shadow-sm">
                                    </template>
                                    <template x-if="!profile.avatar_url">
                                        <span class="w-9 h-9 rounded-full bg-rumah-sage text-white text-xs font-extrabold flex items-center justify-center tracking-wider border border-white/20 shadow-sm"
                                              x-text="userInitials">
                                        </span>
                                    </template>

                                    <!-- Badge Panah Kecil Pojok Kanan Bawah -->
                                    <span class="absolute -bottom-0.5 -right-0.5 w-4 h-4 rounded-full bg-rumah-charcoal dark:bg-[#2A2622] text-white border border-white/25 dark:border-[#38332C] shadow flex items-center justify-center transition-transform duration-150"
                                          :class="accountMenuOpen ? 'rotate-180' : ''">
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </span>
                                </button>

                                <!-- Dropdown Menu Akun Desktop -->
                                <div x-show="accountMenuOpen"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="ppmt-account-drawer absolute right-0 mt-2 w-72 rounded-2xl shadow-2xl border border-slate-200 dark:border-[#38332C] overflow-hidden z-50">

                                    <!-- Identitas: Nama Akun + Nomor Kavling, Level Warga, & Jabatan -->
                                    <div class="ppmt-account-drawer-header px-4 py-3.5 border-b border-slate-100 dark:border-[#38332C] flex items-center gap-3">
                                        <template x-if="profile.avatar_url">
                                            <img :src="profile.avatar_url"
                                                 :alt="profile.name"
                                                 class="w-10 h-10 rounded-full object-cover border border-slate-200 dark:border-[#38332C] shrink-0">
                                        </template>
                                        <template x-if="!profile.avatar_url">
                                            <span class="w-10 h-10 rounded-full bg-rumah-sage text-white text-xs font-extrabold flex items-center justify-center tracking-wider shrink-0"
                                                  x-text="userInitials">
                                            </span>
                                        </template>
                                        <div class="min-w-0 flex-1 space-y-1.5">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="text-xl font-bold text-slate-900 dark:text-[#F3EFE6] leading-snug truncate"
                                                      x-text="profile.name || 'Warga PPMT'"></span>
                                                <span x-show="profile.unit_codes"
                                                      x-text="profile.unit_codes"
                                                      class="px-2 py-0.5 rounded-md text-[14px] font-bold font-mono bg-slate-200/80 dark:bg-[#1D1B18] text-slate-800 dark:text-[#F3EFE6] border border-slate-300/80 dark:border-[#38332C] shrink-0">
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35"
                                                      x-text="'Lv. ' + profile.level + (profile.level_label ? ' • ' + profile.level_label : '')">
                                                </span>
                                                <!-- Badge Terpisah: Tim Formatur vs Paguyuban vs Admin Sistem -->
                                                <template x-for="g in profile.governance_badges" :key="g.label">
                                                    <span :class="{
                                                              'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800': g.entity_type === 'formatur',
                                                              'bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border-amber-300/80 dark:border-[#E6B85C]/35': g.entity_type === 'paguyuban',
                                                              'bg-rose-100 dark:bg-rose-950/60 text-rose-900 dark:text-rose-300 border-rose-300 dark:border-rose-800': g.entity_type === 'system'
                                                          }"
                                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold border">
                                                        <span x-text="g.entity_type === 'formatur' ? '◆' : (g.entity_type === 'system' ? '⚙' : '★')"></span>
                                                        <span x-text="g.label"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Item Menu Akun -->
                                    <div class="py-1.5 text-xs font-semibold divide-y divide-slate-100 dark:divide-[#322E28] border-b border-slate-100 dark:border-[#322E28]">
                                        <a href="/pengaturan"
                                           class="px-4 py-2.5 flex items-center justify-between transition {{ request()->is('pengaturan*') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                                            <span>Pengaturan</span>
                                            <span class="text-slate-400 dark:text-[#9E9587] text-sm">&rsaquo;</span>
                                        </a>

                                        <!-- Theme Switcher (Light / Dark) Setelah Pengaturan -->
                                        <div x-data="{
                                                mode: (function () {
                                                    try {
                                                        const m = localStorage.getItem('ppmt_theme_mode');
                                                        return m === 'dark' ? 'dark' : 'light';
                                                    } catch (e) { return 'light'; }
                                                })(),
                                                toggleMode() {
                                                    const next = this.mode === 'dark' ? 'light' : 'dark';
                                                    this.mode = next;
                                                    try { localStorage.setItem('ppmt_theme_mode', next); } catch (e) {}
                                                    document.documentElement.classList.toggle('dark', next === 'dark');
                                                    document.documentElement.dataset.themeMode = next;
                                                }
                                             }"
                                             class="px-4 py-2.5 flex items-center justify-between text-slate-800 dark:text-[#F3EFE6]">
                                            <span>Tema</span>
                                            <button type="button"
                                                    @click="toggleMode()"
                                                    :aria-label="'Tema saat ini: ' + (mode === 'dark' ? 'Gelap' : 'Terang') + '. Klik untuk mengganti.'"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-[#2A2622] hover:bg-slate-200/80 dark:hover:bg-[#34302B] text-[11px] font-bold text-slate-800 dark:text-[#F3EFE6] border border-slate-200 dark:border-[#38332C] transition cursor-pointer">
                                                <svg x-show="mode === 'light'" x-cloak class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                                                </svg>
                                                <svg x-show="mode === 'dark'" x-cloak class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                                                </svg>
                                                <span x-text="mode === 'dark' ? 'Gelap' : 'Terang'"></span>
                                            </button>
                                        </div>

                                        <button type="button"
                                                x-show="profile.unit_codes"
                                                x-cloak
                                                @click="openInviteFromDrawer()"
                                                class="w-full px-4 py-2.5 flex items-center justify-between text-left transition bg-transparent text-slate-800 dark:text-white hover:bg-slate-50 dark:hover:bg-[#26231F] cursor-pointer">
                                            <span class="inline-flex items-center gap-2">
                                                <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                                                </svg>
                                                <span>Undang Keluarga / Penyewa</span>
                                            </span>
                                            <span class="text-slate-400 dark:text-[#9E9587] text-sm">&rsaquo;</span>
                                        </button>
                                        <a x-show="hasAdminAccess"
                                           x-cloak
                                           href="/pengurus"
                                           class="px-4 py-2.5 flex items-center justify-between transition {{ request()->is('pengurus') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                                            <span>Panel Pengurus</span>
                                            <span class="text-slate-400 dark:text-[#9E9587] text-sm">&rsaquo;</span>
                                        </a>
                                    </div>

                                    <!-- Tombol Keluar (Rata Kanan + Ikon) -->
                                    <div class="ppmt-account-drawer-footer p-2">
                                        <button type="button"
                                                @click="logout()"
                                                class="w-full px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition flex items-center justify-end gap-2 cursor-pointer">
                                            <span>Keluar</span>
                                            <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Tombol Hamburger Tunggal: Mobile (< md) saat Sudah Login -->
                    <template x-if="hasToken">
                        <button type="button"
                                @click="mobileMenuOpen = !mobileMenuOpen"
                                aria-label="Buka Menu Navigasi & Akun"
                                class="md:hidden p-2 rounded-lg bg-white/10 hover:bg-white/15 text-rumah-sand border border-white/15 cursor-pointer shrink-0">
                            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Backdrop Redup saat Menu Mobile Terbuka -->
            <div x-show="hasToken && mobileMenuOpen"
                 x-cloak
                 @click="mobileMenuOpen = false"
                 x-transition.opacity.duration.150ms
                 class="md:hidden fixed inset-0 top-[64px] bg-black/50 backdrop-blur-[1px] z-30">
            </div>

            <!-- Drawer Menu Terpadu Mobile (< md): Floating Overlay Sheet -->
            <div x-show="hasToken && mobileMenuOpen"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="ppmt-account-drawer md:hidden absolute inset-x-0 top-full shadow-2xl border-b border-slate-200 dark:border-[#38332C] z-40 divide-y divide-slate-100 dark:divide-[#322E28]">

                <!-- Bagian Menu Akun: Foto/Inisial, Nama Lengkap + Kavling, Level Warga, & Jabatan -->
                <div class="ppmt-account-drawer-header px-5 py-4 flex items-center gap-3.5">
                    <template x-if="profile.avatar_url">
                        <img :src="profile.avatar_url"
                             :alt="profile.name"
                             class="w-11 h-11 rounded-full object-cover border border-slate-200 dark:border-[#38332C] shrink-0">
                    </template>
                    <template x-if="!profile.avatar_url">
                        <span class="w-11 h-11 rounded-full bg-rumah-sage text-white text-sm font-extrabold flex items-center justify-center tracking-wider shrink-0 shadow-sm"
                              x-text="userInitials">
                        </span>
                    </template>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-xl font-bold text-slate-900 dark:text-[#F3EFE6] leading-snug truncate"
                                  x-text="profile.name || 'Warga PPMT'"></span>
                            <span x-show="profile.unit_codes"
                                  x-text="profile.unit_codes"
                                  class="px-2 py-0.5 rounded-md text-[14px] font-bold font-mono bg-slate-200/80 dark:bg-[#1D1B18] text-slate-800 dark:text-[#F3EFE6] border border-slate-300/80 dark:border-[#38332C] shrink-0">
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 dark:bg-[#242C1A] text-emerald-900 dark:text-[#C5DC9E] border border-emerald-200 dark:border-[#8FA66A]/35"
                                  x-text="'Lv. ' + profile.level + (profile.level_label ? ' • ' + profile.level_label : '')">
                            </span>
                            <!-- Badge Terpisah Mobile -->
                            <template x-for="g in profile.governance_badges" :key="g.label">
                                <span :class="{
                                          'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800': g.entity_type === 'formatur',
                                          'bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] border-amber-300/80 dark:border-[#E6B85C]/35': g.entity_type === 'paguyuban',
                                          'bg-rose-100 dark:bg-rose-950/60 text-rose-900 dark:text-rose-300 border-rose-300 dark:border-rose-800': g.entity_type === 'system'
                                      }"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold border">
                                    <span x-text="g.entity_type === 'formatur' ? '◆' : (g.entity_type === 'system' ? '⚙' : '★')"></span>
                                    <span x-text="g.label"></span>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Tautan Navigasi Utama -->
                <div class="py-1.5 text-sm font-semibold">
                    <a href="/dashboard"
                       class="px-5 py-3 flex items-center justify-between transition {{ request()->is('dashboard') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border-l-4 border-rumah-amber' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                        <span>Beranda</span>
                        <span class="text-slate-400 dark:text-[#9E9587] text-base">&rsaquo;</span>
                    </a>
                    <a href="/komunitas"
                       class="px-5 py-3 flex items-center justify-between transition {{ request()->is('komunitas') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border-l-4 border-rumah-amber' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                        <span>Komunitas</span>
                        <span class="text-slate-400 dark:text-[#9E9587] text-base">&rsaquo;</span>
                    </a>
                    <a href="/pengaturan"
                       class="px-5 py-3 flex items-center justify-between transition {{ request()->is('pengaturan*') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border-l-4 border-rumah-amber' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                        <span>Pengaturan</span>
                        <span class="text-slate-400 dark:text-[#9E9587] text-base">&rsaquo;</span>
                    </a>

                    <!-- Theme Switcher (Light / Dark) Setelah Pengaturan (Mobile) -->
                    <div x-data="{
                            mode: (function () {
                                try {
                                    const m = localStorage.getItem('ppmt_theme_mode');
                                    return m === 'dark' ? 'dark' : 'light';
                                } catch (e) { return 'light'; }
                            })(),
                            toggleMode() {
                                const next = this.mode === 'dark' ? 'light' : 'dark';
                                this.mode = next;
                                try { localStorage.setItem('ppmt_theme_mode', next); } catch (e) {}
                                document.documentElement.classList.toggle('dark', next === 'dark');
                                document.documentElement.dataset.themeMode = next;
                            }
                         }"
                         class="px-5 py-3 flex items-center justify-between text-slate-800 dark:text-[#F3EFE6]">
                        <span>Tema</span>
                        <button type="button"
                                @click="toggleMode()"
                                :aria-label="'Tema saat ini: ' + (mode === 'dark' ? 'Gelap' : 'Terang') + '. Klik untuk mengganti.'"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 dark:bg-[#2A2622] hover:bg-slate-200/80 dark:hover:bg-[#34302B] text-xs font-bold text-slate-800 dark:text-[#F3EFE6] border border-slate-200 dark:border-[#38332C] transition cursor-pointer">
                            <svg x-show="mode === 'light'" x-cloak class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            </svg>
                            <svg x-show="mode === 'dark'" x-cloak class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                            </svg>
                            <span x-text="mode === 'dark' ? 'Gelap' : 'Terang'"></span>
                        </button>
                    </div>

                    <button type="button"
                            x-show="profile.unit_codes"
                            x-cloak
                            @click="openInviteFromDrawer()"
                            class="w-full px-5 py-3 flex items-center justify-between text-left transition bg-transparent text-slate-800 dark:text-white hover:bg-slate-50 dark:hover:bg-[#26231F] cursor-pointer">
                        <span class="inline-flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-rumah-sage dark:text-[#9CB576] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                            </svg>
                            <span>Undang Keluarga / Penyewa</span>
                        </span>
                        <span class="text-slate-400 dark:text-[#9E9587] text-base">&rsaquo;</span>
                    </button>
                </div>

                <!-- Panel Pengurus -->
                <div x-show="hasAdminAccess" x-cloak class="py-1.5 text-sm font-semibold">
                    <a href="/pengurus"
                       class="px-5 py-3 flex items-center justify-between transition {{ request()->is('pengurus') ? 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border-l-4 border-rumah-amber' : 'text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-50 dark:hover:bg-[#26231F]' }}">
                        <span>Panel Pengurus</span>
                        <span class="text-slate-400 dark:text-[#9E9587] text-base">&rsaquo;</span>
                    </a>
                </div>

                <!-- Tombol Keluar (Rata Kanan + Ikon) -->
                <div class="ppmt-account-drawer-footer py-1.5">
                    <button type="button"
                            @click="logout()"
                            class="w-full px-5 py-3 text-sm font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition flex items-center justify-end gap-2 cursor-pointer">
                        <span>Keluar</span>
                        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>
    @endif

    <!-- Konten Halaman -->
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-rumah-charcoal dark:bg-[#1A1815] text-rumah-sand/75 dark:text-[#9E9587] border-t border-white/10 dark:border-[#38332C] text-xs py-6 mt-12">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row justify-between items-center gap-2 text-center sm:text-left">
            <div>&copy; {{ date('Y') }} Paguyuban Warga Perumahan Pesona Mandiri Turen (PPMT).</div>
            <div>Poncokusumo &bull; Turen, Kabupaten Malang</div>
        </div>
    </footer>

    <!-- ===================================================================== -->
    <!-- MODAL WAJIB AKTIVASI HUNIAN (KLAIM AKUN LOGIN PERTAMA ppmt12345)      -->
    <!-- ===================================================================== -->
    <div x-data="ppmtAccountClaimModal()"
         x-init="init()"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">
        <div class="bg-rumah-white dark:bg-[#1D1B18] w-full max-w-lg rounded-2xl shadow-2xl border-2 border-rumah-amber overflow-hidden my-auto">
            <div class="bg-rumah-charcoal dark:bg-[#1A1815] text-white px-5 sm:px-6 py-4 border-b border-white/10">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-rumah-amber text-rumah-charcoal text-[10px] font-extrabold uppercase tracking-wider mb-1">
                    Aktivasi Keamanan Akun Warga
                </span>
                <h3 class="font-bold text-base sm:text-lg">Selamat Datang, <span x-text="userName"></span>!</h3>
                <p class="text-xs text-rumah-sand/85 mt-0.5">
                    Anda masuk menggunakan kata sandi bawaan sistem. Demi privasi &amp; keamanan data lingkungan, silakan lengkapi aktivasi akun Anda sekarang.
                </p>
            </div>

            <form @submit.prevent="submitClaim()" class="p-5 sm:p-6 space-y-4">
                <div x-show="errorMessage"
                     class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200 font-medium"
                     x-text="errorMessage"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nama Lengkap Sesuai KTP *</label>
                        <input type="text" x-model="form.name" required class="w-full rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nama Panggilan Sehari-hari *</label>
                        <input type="text" x-model="form.nickname" required placeholder="Contoh: Pak Budi / Mas Andi" class="w-full rounded-xl text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Nomor WhatsApp Aktif (Wajib) *</label>
                    <input type="text" x-model="form.phone" required placeholder="0812xxxxxxxx" class="w-full rounded-xl text-sm font-mono">
                    <p class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0] mt-1">Digunakan untuk login berikutnya dan koordinasi resmi warga.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 border-t border-rumah-pebble/15 dark:border-[#322E28]">
                    <div>
                        <label class="block text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Kata Sandi Baru (Min. 8 Karakter) *</label>
                        <input type="password" x-model="form.new_password" required minlength="8" placeholder="••••••••" class="w-full rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-rumah-charcoal dark:text-[#EAE4D7] mb-1">Ulangi Kata Sandi Baru *</label>
                        <input type="password" x-model="form.new_password_confirmation" required minlength="8" placeholder="••••••••" class="w-full rounded-xl text-sm">
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-between gap-3">
                    <button type="button"
                            @click="logoutNow()"
                            class="px-3.5 py-2.5 rounded-xl border border-rumah-pebble/30 text-xs font-semibold text-rumah-pebble hover:text-rumah-charcoal dark:hover:text-white cursor-pointer">
                        Keluar Dulu
                    </button>
                    <button type="submit"
                            :disabled="submitting"
                            class="flex-1 py-2.5 px-4 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white font-extrabold text-sm shadow transition disabled:opacity-50 cursor-pointer">
                        <span x-show="!submitting">Simpan &amp; Aktifkan Akun Saya &rarr;</span>
                        <span x-show="submitting">Menyimpan Aktivasi...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function ppmtAccountClaimModal() {
        return {
            open: false,
            submitting: false,
            errorMessage: '',
            userName: '',
            form: {
                name: '',
                nickname: '',
                phone: '',
                new_password: '',
                new_password_confirmation: ''
            },
            init() {
                window.addEventListener('ppmt-require-claim', (e) => {
                    const u = e.detail || {};
                    this.userName = u.name || 'Warga PPMT';
                    this.form.name = u.name || '';
                    this.form.nickname = u.nickname || '';
                    this.form.phone = u.phone || '';
                    this.open = true;
                });
            },
            async submitClaim() {
                this.submitting = true;
                this.errorMessage = '';
                const token = localStorage.getItem('ppmt_token');
                try {
                    const res = await fetch('/api/v1/auth/claim-account', {
                        method: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.form)
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json.errors ? Object.values(json.errors)[0]?.[0] : null;
                        this.errorMessage = firstErr || json.message || 'Gagal mengaktifkan akun.';
                        return;
                    }
                    sessionStorage.removeItem('ppmt_nav_profile');
                    this.open = false;
                    window.location.reload();
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi ke server.';
                } finally {
                    this.submitting = false;
                }
            },
            logoutNow() {
                localStorage.removeItem('ppmt_token');
                sessionStorage.clear();
                window.location.href = '/';
            }
        }
    }

    function ppmtNavbar() {
        var cached = {};
        try {
            cached = JSON.parse(sessionStorage.getItem('ppmt_nav_profile') || '{}') || {};
        } catch (e) {
            cached = {};
        }

        return {
            hasToken: !!localStorage.getItem('ppmt_token'),
            hasAdminAccess: sessionStorage.getItem('ppmt_has_admin') === '1',
            mobileMenuOpen: false,
            accountMenuOpen: false,
            profile: {
                name: cached.name || '',
                level: typeof cached.level === 'number' ? cached.level : 0,
                level_label: cached.level_label || '',
                avatar_url: cached.avatar_url || null,
                unit_codes: cached.unit_codes || '',
                governance_badges: Array.isArray(cached.governance_badges) ? cached.governance_badges : []
            },

            get userInitials() {
                var raw = (this.profile.name || '').trim();
                if (!raw) return 'W';
                var parts = raw.split(/\s+/);
                if (parts.length === 1) {
                    return parts[0].slice(0, 2).toUpperCase();
                }
                return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
            },

            async init() {
                var token = localStorage.getItem('ppmt_token');
                if (!token) {
                    this.hasToken = false;
                    return;
                }

                try {
                    var res = await fetch('/api/v1/me', {
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Accept': 'application/json'
                        }
                    });

                    if (res.status === 401) {
                        localStorage.removeItem('ppmt_token');
                        sessionStorage.removeItem('ppmt_has_admin');
                        sessionStorage.removeItem('ppmt_nav_profile');
                        sessionStorage.removeItem('ppmt_is_impersonated');
                        this.hasToken = false;
                        return;
                    }

                    if (res.ok) {
                        var json = await res.json();
                        var data = json.data || {};

                        // Trigger wajib aktivasi hunian jika masih memakai password default
                        if (data.requires_account_claim && !data.is_impersonated) {
                            window.dispatchEvent(new CustomEvent('ppmt-require-claim', { detail: data }));
                        }

                        var memberships = Array.isArray(data.memberships) ? data.memberships : [];
                        var codes = memberships
                            .map(function (m) { return m.unit && m.unit.code ? m.unit.code : null; })
                            .filter(Boolean);

                        var govRoles = Array.isArray(data.governance_roles) ? data.governance_roles : [];
                        var govBadges = govRoles.map(function (g) {
                            return {
                                label: g.display_label || '',
                                entity_type: g.entity_type || (g.role_code === 'admin_sistem' ? 'system' : 'paguyuban')
                            };
                        }).filter(function (g) { return Boolean(g.label); });

                        var badge = data.reputation_badge || {};

                        this.hasAdminAccess = Boolean(data.has_admin_access);
                        this.profile = {
                            name: data.display_name || data.name || '',
                            level: typeof badge.level === 'number' ? badge.level : 0,
                            level_label: badge.label || '',
                            avatar_url: data.avatar_url || null,
                            unit_codes: Array.from(new Set(codes)).join(', '),
                            governance_badges: govBadges
                        };

                        const isImp = Boolean(data.is_impersonated);
                        sessionStorage.setItem('ppmt_is_impersonated', isImp ? '1' : '0');
                        if (isImp) {
                            sessionStorage.setItem('ppmt_impersonated_name', this.profile.name || 'Warga');
                        } else {
                            sessionStorage.removeItem('ppmt_impersonated_name');
                        }
                        window.dispatchEvent(new CustomEvent('ppmt-impersonation-state', {
                            detail: { active: isImp, name: this.profile.name }
                        }));

                        sessionStorage.setItem('ppmt_has_admin', this.hasAdminAccess ? '1' : '0');
                        sessionStorage.setItem('ppmt_nav_profile', JSON.stringify(this.profile));
                    }
                } catch (e) {}
            },

            openInviteFromDrawer() {
                this.accountMenuOpen = false;
                this.mobileMenuOpen = false;
                if (window.location.pathname === '/dashboard') {
                    window.dispatchEvent(new CustomEvent('ppmt-open-invite-modal'));
                } else {
                    window.location.href = '/dashboard?invite=1';
                }
            },

            logout() {
                localStorage.removeItem('ppmt_token');
                sessionStorage.removeItem('ppmt_has_admin');
                sessionStorage.removeItem('ppmt_nav_profile');
                sessionStorage.removeItem('ppmt_is_impersonated');
                sessionStorage.removeItem('ppmt_impersonated_name');
                sessionStorage.removeItem('ppmt_admin_restore_token');
                window.location.href = '/';
            }
        }
    }
    </script>

    @stack('scripts')
</body>
</html>