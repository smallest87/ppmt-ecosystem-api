<!DOCTYPE html>
<html lang="id" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Pengurus — PPMT Digital')</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=1">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=1">
    <script>
        (function () {
            const storageKey = 'ppmt_theme_mode';
            let mode = 'light';
            try {
                const v = localStorage.getItem(storageKey);
                if (v === 'light' || v === 'dark') mode = v;
            } catch (e) {}
            const isDark = mode === 'dark';
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.dataset.themeMode = isDark ? 'dark' : 'light';
        })();
    </script>
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body x-data="pengurusShell()"
      x-init="init()"
      @keydown.escape.window="drawerOpen = false"
      @ppmt-refresh-badges.window="loadVerificationBadge()"
      class="bg-slate-100 dark:bg-[#141311] text-slate-900 dark:text-[#F3EFE6] antialiased min-h-screen flex flex-col overflow-x-hidden">

    {{-- Banner Sesi Bantuan Teknis (dipertahankan dari layouts/app.blade.php) --}}
    <div x-show="isImpersonated"
         x-cloak
         class="bg-rose-700 text-white px-4 py-2 text-xs font-medium sticky top-0 z-50 border-b border-rose-900">
        <div class="max-w-full flex flex-wrap items-center justify-between gap-2">
            <span>
                Sesi Bantuan Teknis aktif untuk <strong x-text="impersonatedName"></strong>.
            </span>
            <button type="button"
                    @click="stopImpersonation()"
                    class="px-2.5 py-1 rounded bg-white text-rose-800 font-bold text-xs cursor-pointer">
                Akhiri Sesi
            </button>
        </div>
    </div>

    <div class="flex-1 flex min-h-screen">
        {{-- Backdrop Mobile Drawer --}}
        <div x-show="drawerOpen"
             x-cloak
             @click="drawerOpen = false"
             class="fixed inset-0 bg-black/60 z-40 lg:hidden"></div>

        {{-- Sidebar Gelap Gaya WordPress Admin --}}
        <aside :class="drawerOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-[#1d2327] text-[#f0f0f1] border-r border-[#2c3338] flex flex-col transition-transform duration-150">
            <div class="h-14 px-4 flex items-center justify-between border-b border-[#2c3338]">
                <a href="{{ route('pengurus.index') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('favicon.png') }}?v=1"
                        alt="Logo PPMT Admin"
                        width="32"
                        height="32"
                        onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                        class="w-8 h-8 rounded object-contain shrink-0">
                    <span class="hidden w-8 h-8 rounded bg-[#2271b1] text-white font-extrabold text-xs items-center justify-center shrink-0">
                        PM
                    </span>
                    <div class="min-w-0">
                        <div class="text-sm font-bold leading-tight truncate">PPMT Admin</div>
                        <div class="text-[10px] text-[#a7aaad] truncate">RT.05B RW.02</div>
                    </div>
                </a>
                <button type="button"
                        @click="drawerOpen = false"
                        aria-label="Tutup menu"
                        class="lg:hidden p-1.5 rounded text-[#c3c4c7] hover:bg-[#2c3338] cursor-pointer">
                    ✕
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto py-3 text-sm" aria-label="Menu Pengurus">
                @include('layouts.partials.pengurus-sidebar')
            </nav>

            <div class="p-3 border-t border-[#2c3338] text-[11px] text-[#a7aaad] flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="hover:text-white transition">&larr; Beranda Warga</a>
                <button type="button"
                        @click="toggleTheme()"
                        class="px-2 py-1 rounded bg-[#2c3338] text-[#f0f0f1] hover:bg-[#3c434a] cursor-pointer">
                    <span x-text="themeMode === 'dark' ? 'Gelap' : 'Terang'"></span>
                </button>
            </div>
        </aside>

        {{-- Area Kerja Kanan --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-30 h-14 bg-white dark:bg-[#1D1B18] border-b border-slate-200 dark:border-[#38332C] px-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="drawerOpen = !drawerOpen"
                            aria-label="Buka menu pengurus"
                            class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 dark:border-[#38332C] flex items-center justify-center cursor-pointer shrink-0">
                        ☰
                    </button>
                    <h1 class="text-sm sm:text-base font-bold truncate">
                        @yield('page_heading', 'Panel Pengurus')
                    </h1>
                </div>

                <div class="flex items-center gap-2 shrink-0 text-xs">
                    <span class="hidden sm:inline font-semibold text-slate-600 dark:text-[#B5ADA0]"
                          x-text="userName"></span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
    function pengurusShell() {
        return {
            drawerOpen: false,
            themeMode: 'light',
            user: null,
            userName: '',
            pendingVerificationsCount: 0,
            isImpersonated: sessionStorage.getItem('ppmt_is_impersonated') === '1',
            impersonatedName: sessionStorage.getItem('ppmt_impersonated_name') || 'Warga',

            init() {
                try {
                    const saved = localStorage.getItem('ppmt_theme_mode');
                    if (saved === 'dark' || saved === 'light') this.themeMode = saved;
                } catch (e) {}

                if (localStorage.getItem('ppmt_token')) {
                    this.loadUser();
                    this.loadVerificationBadge();
                }
            },

            toggleTheme() {
                this.themeMode = this.themeMode === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem('ppmt_theme_mode', this.themeMode); } catch (e) {}
                const isDark = this.themeMode === 'dark';
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.dataset.themeMode = isDark ? 'dark' : 'light';
            },

            async loadUser() {
                const token = localStorage.getItem('ppmt_token');
                if (!token) return;
                try {
                    const res = await fetch('/api/v1/me', {
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const json = await res.json();
                    const u = json.data || {};
                    this.user = u;
                    this.userName = u.display_name || u.name || '';
                    this.isImpersonated = Boolean(u.is_impersonated);
                    if (this.isImpersonated) {
                        this.impersonatedName = this.userName || 'Warga';
                        sessionStorage.setItem('ppmt_is_impersonated', '1');
                        sessionStorage.setItem('ppmt_impersonated_name', this.impersonatedName);
                    } else {
                        sessionStorage.removeItem('ppmt_is_impersonated');
                        sessionStorage.removeItem('ppmt_impersonated_name');
                    }
                } catch (e) {}
            },

            async loadVerificationBadge() {
                const token = localStorage.getItem('ppmt_token');
                if (!token) return;
                const headers = { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' };
                try {
                    const [resA, resB] = await Promise.all([
                        fetch('/api/v1/verifications/pending', { headers }),
                        fetch('/api/v1/verifications/ownership-pending', { headers })
                    ]);
                    const a = resA.ok ? (await resA.json()).data || [] : [];
                    const b = resB.ok ? (await resB.json()).data || [] : [];
                    this.pendingVerificationsCount = a.length + b.length;
                } catch (e) {}
            },

            async stopImpersonation() {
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
                    window.location.href = '/pengurus/kependudukan';
                } else {
                    localStorage.removeItem('ppmt_token');
                    window.location.href = '/';
                }
            }
        }
    }
    </script>

    <x-login-modal />
    @stack('scripts')
</body>
</html>