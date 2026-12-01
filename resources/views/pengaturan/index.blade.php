@extends('layouts.app')

@section('title', 'Pengaturan — PPMT Digital')
@section('subpage_title', 'Pengaturan')
@section('subpage_back_url', '/dashboard')

@section('content')
<div x-data="ppmtSettingsHub()" x-init="init()" class="max-w-3xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading"
         class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-10 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Memuat ringkasan pengaturan Anda...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Kartu Ringkasan Profil Warga -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] flex items-center gap-4">
            <template x-if="user?.avatar_url">
                <img :src="user.avatar_url"
                     :alt="user.name"
                     class="w-14 h-14 rounded-full object-cover border border-rumah-pebble/25 dark:border-[#38332C] shrink-0">
            </template>
            <template x-if="!user?.avatar_url">
                <div class="w-14 h-14 rounded-full bg-rumah-sage text-white text-base font-extrabold flex items-center justify-center tracking-wider shrink-0 shadow-xs"
                     x-text="userInitials">
                </div>
            </template>

            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-extrabold text-rumah-charcoal dark:text-[#F3EFE6] truncate"
                        x-text="user?.display_name || user?.name"></h2>
                    <span x-show="unitCodesSummary"
                          x-text="unitCodesSummary"
                          class="px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/25 dark:border-[#38332C]">
                    </span>
                </div>
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] truncate" x-text="user?.name"></p>
                <div class="flex flex-wrap items-center gap-2 pt-0.5 text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">
                    <span x-show="user?.phone" class="font-mono" x-text="user?.phone"></span>
                    <span x-show="user?.phone && user?.username" class="opacity-40">&bull;</span>
                    <span x-show="user?.username" class="font-mono" x-text="'@' + user?.username"></span>
                </div>
            </div>
        </section>

        <!-- Daftar Menu Sub-Halaman Pengaturan -->
        <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] overflow-hidden divide-y divide-rumah-pebble/15 dark:divide-[#322E28]">

            <!-- Menu 1: Dengan Ikon -->
            <x-settings-item href="/pengaturan/akun"
                            iconTone="sage"
                            title="Akun, Privasi & Dokumen Sipil">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                    </svg>
                </x-slot:icon>
            </x-settings-item>

            <!-- Menu 2: Dengan Ikon -->
            <x-settings-item href="/pengaturan/hunian"
                            iconTone="amber"
                            title="Hunian, Kepemilikan & Kendaraan">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                    </svg>
                </x-slot:icon>
            </x-settings-item>

            <!-- Menu 3: Dengan Ikon -->
            <x-settings-item href="/pengaturan/lapak"
                            iconTone="indigo"
                            title="Lapak Usaha & Pasar Tetangga">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z" />
                    </svg>
                </x-slot:icon>
            </x-settings-item>

        </section>

    </div>
</div>

<script>
function ppmtSettingsHub() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,

        get userInitials() {
            const raw = (this.user?.display_name || this.user?.name || '').trim();
            if (!raw) return 'W';
            const parts = raw.split(/\s+/);
            if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        },

        get unitCodesSummary() {
            const list = Array.isArray(this.user?.memberships) ? this.user.memberships : [];
            const codes = list.map(m => m.unit?.code).filter(Boolean);
            return Array.from(new Set(codes)).join(', ');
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
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        }
    }
}
</script>
@endsection