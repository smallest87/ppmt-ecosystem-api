@extends('layouts.app')

@section('title', 'Beranda Warga — PPMT Digital')

@section('content')
<div x-data="ppmtFamilyRoom()"
    x-init="init()"
    x-effect="document.body.classList.toggle('overflow-hidden', Boolean(selectedAnnouncement || showDuesModal || showContributeModal || showInviteModal))"
    @keydown.escape.window="selectedAnnouncement = null; showDuesModal = false; showContributeModal = false; showInviteModal = false"
    class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading State -->
    <div x-show="loading" class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Memuat beranda warga PPMT...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Notifikasi Global -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-900 border-rose-200' : 'bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-sage/40'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Banner Peringatan Akun Pending -->
        <div x-show="!user?.is_verified"
             x-cloak
             class="bg-rumah-white dark:bg-[#1D1B18] border-l-4 border-rumah-amber p-5 rounded-r-2xl shadow-sm space-y-1">
            <h2 class="font-bold text-rumah-charcoal dark:text-[#F3EFE6] text-base">⏳ Akun Anda Menunggu Verifikasi Sosial Tetangga</h2>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                Demi keamanan lingkungan PPMT, akses ke Direktori Warga, Peta Kavling, dan Pasar Tetangga baru dibuka setelah klaim kavling Anda disahkan oleh <strong>Koordinator Zona/Blok</strong> terkait atau <strong>Pemilik Utama</strong> unit Anda.
            </p>
        </div>

        <!-- Area Notifikasi & Baris Aksi Cepat di Atas Grid (Hanya aktif jika sudah terverifikasi) -->
        <div x-show="user?.is_verified" x-cloak class="space-y-3">
            @include('dashboard.sections.announcements')

            <!-- Banner Ringkas: Antrean Verifikasi Sosial (Tanpa Judul, Langsung Substansi) -->
            <section x-show="Array.isArray(pendingApprovals) && pendingApprovals.length > 0"
                     x-cloak
                     class="w-full bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-amber/60 border-l-4 border-l-rumah-amber px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="px-2.5 py-0.5 rounded-full bg-rumah-amber text-rumah-charcoal dark:text-[#141311] text-[10px] font-extrabold shrink-0"
                          x-text="(Array.isArray(pendingApprovals) ? pendingApprovals.length : 0) + ' antre'"></span>
                    <p class="text-xs sm:text-sm font-semibold text-rumah-charcoal dark:text-[#F3EFE6] truncate"
                       x-text="(pendingApprovals?.[0]?.name || 'Warga') + ' • Unit ' + (pendingApprovals?.[0]?.unit_code || '-') + ' menunggu verifikasi penghuni.'"></p>
                </div>

                <a href="/pengurus/buku-induk"
                   class="px-3 py-1.5 rounded-xl bg-rumah-amber hover:bg-rumah-amber/85 text-rumah-charcoal dark:text-[#141311] text-xs font-extrabold inline-flex items-center justify-center gap-1 shrink-0 transition">
                    <span>Verifikasi</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </section>

        </div>

        <!-- Layout Grid Utama Seragam (Hanya aktif jika sudah terverifikasi) -->
        <div x-show="user?.is_verified"
             x-cloak
             class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
            @include('dashboard.sections.agendas')
            @include('dashboard.sections.news-feed')
            @include('dashboard.sections.sidebar-actions')
        </div>
    </div>

    <!-- Modal Interaktif Beranda Warga -->
    @include('dashboard.modals.announcement-detail')
    @include('dashboard.modals.dues-history')
    @include('dashboard.modals.contribute-news')
    @include('dashboard.modals.invite-resident')

</div>
@endsection

@push('scripts')
    @include('dashboard.scripts')
@endpush
