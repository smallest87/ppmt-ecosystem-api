@php
    $isDash = request()->routeIs('pengurus.index');
    $isKependudukan = request()->routeIs('pengurus.kependudukan.*') || request()->routeIs('pengurus.siteplan');
    $isKeuangan = request()->routeIs('pengurus.keuangan*');
    $isPemilihan = request()->routeIs('pengurus.pemilihan*');
    $isPublikasi = request()->routeIs('pengurus.publikasi*') || request()->routeIs('pengurus.tata-tertib') || request()->routeIs('pengurus.kegiatan') || request()->routeIs('pengurus.aspirasi');
    $isWadah = request()->routeIs('pengurus.paguyuban') || request()->routeIs('pengurus.tim-formatur') || request()->routeIs('pengurus.takmir*') || request()->routeIs('pengurus.aset') || request()->routeIs('pengurus.pasar-tetangga');
    $isSistem = request()->routeIs('pengurus.hak-akses') || request()->routeIs('pengurus.wa-contacts') || request()->routeIs('pengurus.log-aktivitas.*');
@endphp

<div class="space-y-0.5 text-[13px] font-medium select-none">

    {{-- Dasbor --}}
    <a href="{{ route('pengurus.index') }}"
       class="relative flex items-center gap-3 px-4 py-2.5 transition {{ $isDash ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
        <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-12h8V3h-8v6z"/>
        </svg>
        <span class="truncate">Dasbor</span>
        @if($isDash)
            <span class="absolute right-0 top-1/2 -translate-y-1/2 w-0 h-0 border-y-[7px] border-y-transparent border-r-[7px] border-r-slate-100 dark:border-r-[#141311]"></span>
        @endif
    </a>

    {{-- Kependudukan --}}
    <div x-data="{ open: {{ $isKependudukan ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isKependudukan ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-4a4 4 0 11-8 0 4 4 0 018 0zm6 3a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="truncate">Kependudukan</span>
            </span>
            <span class="flex items-center gap-2 shrink-0">
                <span x-show="pendingVerificationsCount > 0"
                      x-cloak
                      x-text="pendingVerificationsCount"
                      class="px-1.5 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-extrabold leading-none">
                </span>
                <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
            </span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a href="{{ route('pengurus.kependudukan.index') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.kependudukan.index') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Buku Induk Kavling
            </a>
            <a href="{{ route('pengurus.kependudukan.demografi') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.kependudukan.demografi') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Demografi Warga
            </a>
            <a href="{{ route('pengurus.kependudukan.pendaftaran-jabatan') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.kependudukan.pendaftaran-jabatan') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Pendaftaran &amp; Jabatan
            </a>
            <a href="{{ route('pengurus.siteplan') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.siteplan') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Peta Kavling
            </a>
        </div>
    </div>

    {{-- Keuangan (khusus Bendahara / Ketua / punya akses) --}}
    <div x-show="user?.can_view_treasury" x-cloak x-data="{ open: {{ $isKeuangan ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isKeuangan ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75"/>
                </svg>
                <span class="truncate">Keuangan</span>
            </span>
            <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a href="{{ route('pengurus.keuangan') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.keuangan') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Ringkasan Kas
            </a>
            <a href="{{ route('pengurus.keuangan.pagu-anggaran') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.keuangan.pagu-anggaran') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Pagu Anggaran
            </a>
            <a href="{{ route('pengurus.keuangan.buku-besar') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.keuangan.buku-besar') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Buku Besar
            </a>
            <a href="{{ route('pengurus.keuangan.postur-anggaran') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.keuangan.postur-anggaran') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Postur Anggaran
            </a>
            <a href="{{ route('pengurus.keuangan.iuran-blok') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.keuangan.iuran-blok') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Iuran Blok
            </a>
        </div>
    </div>

    {{-- Pemilihan --}}
    <div x-data="{ open: {{ $isPemilihan ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isPemilihan ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="truncate">Pemilihan</span>
            </span>
            <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a href="{{ route('pengurus.pemilihan') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.pemilihan') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Kelola Pemilihan
            </a>
            <a href="{{ route('pengurus.pemilihan.dpt') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.pemilihan.dpt') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                DPT
            </a>
            <a href="/pengurus/pemilihan/daftar-hadir"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->is('pengurus/pemilihan/daftar-hadir') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Daftar Hadir
            </a>
        </div>
    </div>

    {{-- Publikasi & Aturan --}}
    <div x-data="{ open: {{ $isPublikasi ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isPublikasi ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13"/>
                </svg>
                <span class="truncate">Publikasi &amp; Aturan</span>
            </span>
            <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a x-show="user?.can_manage_announcements || user?.is_global_governor" x-cloak
               href="{{ route('pengurus.publikasi') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.publikasi') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Publikasi &amp; Notulensi
            </a>
            <a x-show="user?.can_manage_announcements || user?.is_global_governor" x-cloak
               href="{{ route('pengurus.publikasi.berita') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.publikasi.berita') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Berita Warga
            </a>
            <a href="{{ route('pengurus.tata-tertib') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.tata-tertib') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Tata Tertib
            </a>
            <a href="{{ route('pengurus.kegiatan') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.kegiatan') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Kegiatan &amp; Tugas
            </a>
            <a href="{{ route('pengurus.aspirasi') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.aspirasi') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Aspirasi Warga
            </a>
        </div>
    </div>

    {{-- Wadah & Aset --}}
    <div x-data="{ open: {{ $isWadah ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isWadah ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18"/>
                </svg>
                <span class="truncate">Wadah &amp; Aset</span>
            </span>
            <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a href="{{ route('pengurus.paguyuban') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.paguyuban') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Paguyuban PPMT
            </a>
            <a href="{{ route('pengurus.tim-formatur') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.tim-formatur') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Tim Formatur
            </a>
            <a href="{{ route('pengurus.takmir') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.takmir') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Takmir Mushola
            </a>
            <a href="{{ route('pengurus.aset') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.aset') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Inventaris Aset
            </a>
            <a x-show="user?.can_manage_marketplace" x-cloak
               href="{{ route('pengurus.pasar-tetangga') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.pasar-tetangga') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Pasar Tetangga
            </a>
        </div>
    </div>

    {{-- Sistem & Audit (Admin Sistem) --}}
    <div x-show="user?.is_operator_aplikasi" x-cloak x-data="{ open: {{ $isSistem ? 'true' : 'false' }} }" class="pt-2 mt-2 border-t border-[#2c3338]">
        <button type="button"
                @click="open = !open"
                class="w-full relative flex items-center justify-between gap-2 px-4 py-2.5 transition cursor-pointer {{ $isSistem ? 'bg-[#2271b1] text-white font-semibold' : 'text-[#f0f0f1] hover:bg-[#191e23] hover:text-[#72aee6]' }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623"/>
                </svg>
                <span class="truncate">Sistem &amp; Audit</span>
            </span>
            <span class="text-[10px] opacity-80 transition-transform" :class="open ? 'rotate-90' : ''">&#9654;</span>
        </button>
        <div x-show="open" x-cloak class="bg-[#2c3338] py-1.5 space-y-0.5 text-[12.5px]">
            <a href="{{ route('pengurus.hak-akses') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.hak-akses') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Hak Akses &amp; Role
            </a>
            <a href="{{ route('pengurus.wa-contacts') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.wa-contacts') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Kontak Grup WA
            </a>
            <a href="{{ route('pengurus.log-aktivitas.index') }}"
               class="block pl-11 pr-4 py-1.5 transition {{ request()->routeIs('pengurus.log-aktivitas.*') ? 'text-white font-bold' : 'text-[#c3c4c7] hover:text-[#72aee6]' }}">
                Log Aktivitas
            </a>
        </div>
    </div>

</div>