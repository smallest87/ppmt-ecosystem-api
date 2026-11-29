@extends('layouts.app')

@section('title', 'Pengaturan Lapak Usaha — PPMT Digital')
@section('subpage_title', 'Lapak Usaha & Pasar Tetangga')
@section('subpage_back_url', '/pengaturan')

@section('content')
<div x-data="ppmtMyLapakSettings()"
     x-init="init()"
     @keydown.escape.window="if (!uploadingImage) { showItemModal = false; showEditStoreModal = false; }"
     class="max-w-3xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200">
        Memuat data lapak usaha Anda...
    </div>

    <div x-show="!loading && user" x-cloak class="space-y-6">

        <!-- Toast Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-3.5 rounded-xl border text-xs sm:text-sm font-medium flex justify-between items-center shadow-2xs">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>
        @include('pengaturan.lapak.create-store')
        @include('pengaturan.lapak.store-dashboard')

    </div>
    @include('pengaturan.lapak.modals')

</div>
@endsection

@push('scripts')
    @include('pengaturan.lapak.scripts')
@endpush