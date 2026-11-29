@extends('layouts.app')

@php
    $sharedItem = $sharedItem ?? null;
    $ogTitle = $sharedItem
        ? ($sharedItem['name'] . ' — ' . $sharedItem['storeName'] . ' (Pasar Tetangga PPMT)')
        : 'Pasar Tetangga PPMT — Katalog Produk & Jasa Warga';
    $ogPrice = $sharedItem
        ? (($sharedItem['numericPrice'] ?? 0) > 0
            ? 'Rp ' . number_format($sharedItem['numericPrice'], 0, ',', '.')
            : 'Gratis / Pinjam')
        : '';
    $ogDesc = $sharedItem
        ? trim($ogPrice . ($sharedItem['unitNote'] ? ' (' . $sharedItem['unitNote'] . ')' : '') . ' • Kav. ' . $sharedItem['unitCode'] . ($sharedItem['description'] ? ' — ' . \Illuminate\Support\Str::limit($sharedItem['description'], 130) : ''))
        : 'Belanja, pesan jasa, dan pinjam alat langsung dari tetangga di Perumahan Pesona Mandiri Turen.';
    $ogImage = (!empty($sharedItem['imageUrl'])) ? url($sharedItem['imageUrl']) : null;
@endphp

@section('title', $ogTitle)
@section('subpage_title', 'Pasar Tetangga PPMT')
@section('subpage_back_url', '/komunitas')

@push('meta')
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="PPMT Digital — Pasar Tetangga">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    @if($ogImage)
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
@endpush

@section('content')
<div x-data="ppmtMarketplace()"
     x-init="init()"
     @keydown.escape.window="if (cartModalOpen) { cartModalOpen = false; } else { closeItemDetail(); }"
     class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Loading State -->
    <div x-show="loading" class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-12 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0] border border-rumah-pebble/25 dark:border-[#38332C]">
        Memuat etalase Pasar Tetangga PPMT...
    </div>

    @include('komunitas.pasar-tetangga.guest-view')
    @include('komunitas.pasar-tetangga.catalog-view')
    @include('komunitas.pasar-tetangga.modals')

</div>
@endsection

@push('scripts')
    @include('komunitas.pasar-tetangga.scripts')
@endpush