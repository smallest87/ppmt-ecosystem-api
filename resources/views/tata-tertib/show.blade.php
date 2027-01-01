{{-- resources/views/tata-tertib/show.blade.php --}}
@extends('layouts.app')

@php
    $version = $regulation?->currentVersion;
    $content = is_array($version?->content_json) ? $version->content_json : [];
    $docMeta = is_array($content['doc_meta'] ?? null) ? $content['doc_meta'] : [];
    $chapters = is_array($content['chapters'] ?? null) ? $content['chapters'] : [];

    $docTitle = $regulation?->title ?? 'Tata Tertib RT.05B RW.02';
    $docCode = $regulation?->code ?? ($docMeta['nomor_dokumen'] ?? 'DRAFT-FINAL/TATIB/RT05B-RW02/2027');
    $versionLabel = $version?->version_label ?? 'v1.0-final-draft';
    $status = $regulation?->status ?? 'deliberation';
    $amendmentsCount = (int) ($regulation?->amendments_count ?? 0);

    $statusLabels = [
        'published' => 'Berlaku',
        'public_consultation' => 'Pembahasan Warga',
        'deliberation' => 'Musyawarah / Kunci',
        'in_review' => 'Review Pengurus',
        'draft' => 'Draft Internal',
        'archived' => 'Arsip',
    ];
    $statusText = $statusLabels[$status] ?? strtoupper((string) $status);
    $firstBabId = ! empty($chapters) ? 'bab-1' : 'naskah-top';
@endphp

@section('title', $docTitle . ' — PPMT')
@section('subpage_title', $docTitle)
@section('subpage_back_url', route('warga.tata-tertib.index'))

@section('content')
<style>
    .tatib-shell .naskah-uu,
    .tatib-shell .naskah-uu p,
    .tatib-shell .naskah-uu div,
    .tatib-shell .naskah-uu span,
    .tatib-shell .naskah-uu h2 {
        font-family: "Times New Roman", Times, Georgia, serif !important;
    }
    .tatib-shell .naskah-uu .font-sans,
    .tatib-shell .naskah-uu .font-sans * {
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif !important;
    }
    .tatib-shell .naskah-uu {
        font-size: 12pt;
        line-height: 1.65;
    }
    .tatib-shell .naskah-uu .ayat-row {
        display: grid !important;
        grid-template-columns: 38px minmax(0, 1fr) !important;
        column-gap: 8px;
        text-align: justify;
        margin-bottom: 8px;
        align-items: start;
    }
    .tatib-shell .naskah-uu .huruf-row {
        display: grid !important;
        grid-template-columns: 24px minmax(0, 1fr) !important;
        column-gap: 8px;
        margin-left: 38px;
        text-align: justify;
        margin-bottom: 6px;
        align-items: start;
    }
    .tatib-shell .naskah-uu .angka-row {
        display: grid !important;
        grid-template-columns: 24px minmax(0, 1fr) !important;
        column-gap: 8px;
        margin-left: 62px;
        text-align: justify;
        margin-bottom: 6px;
        align-items: start;
    }
    .tatib-shell .naskah-uu .ayat-row > span:first-child,
    .tatib-shell .naskah-uu .huruf-row > span:first-child,
    .tatib-shell .naskah-uu .angka-row > span:first-child {
        font-variant-numeric: tabular-nums;
        user-select: none;
    }
    @media (max-width: 900px) {
        .tatib-shell .naskah-uu { font-size: 11pt; }
        .tatib-shell .naskah-uu .huruf-row { margin-left: 20px; }
        .tatib-shell .naskah-uu .angka-row { margin-left: 38px; }
    }
    @media print {
        body { background: #fff !important; }
        header, nav, .tatib-no-print { display: none !important; }
        .tatib-shell { display: block !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
        .tatib-shell .naskah-uu { border: none !important; box-shadow: none !important; padding: 0 !important; color: #000 !important; background: #fff !important; }
        .tatib-shell .pasal-block { border-top: none !important; padding: 14px 0 8px !important; break-inside: avoid; }
        .tatib-shell .pasal-header { border-bottom: none !important; padding-bottom: 0 !important; }
    }
</style>

<div class="max-w-6xl mx-auto px-4 py-5 sm:py-6 space-y-4 tatib-shell">

    <!-- Toolbar Naskah -->
    <div class="tatib-no-print bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35">
                {{ $statusText }} ({{ $versionLabel }})
            </span>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="#{{ $firstBabId }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 transition">
                Daftar Pasal
            </a>
            <a href="{{ route('warga.tata-tertib.diskusi', ['slug' => $regulation?->slug ?? $slug]) }}"
               class="js-tatib-discuss px-3 py-1.5 rounded-xl text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 transition">
                Diskusi &amp; Usulan ({{ $amendmentsCount }})
            </a>
            <button type="button" onclick="window.print()"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-rumah-sage text-white hover:opacity-90 cursor-pointer transition">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- TOC Mobile -->
    @if (! empty($chapters))
        <details class="tatib-no-print lg:hidden bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl px-4 py-3">
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Navigasi BAB &amp; Pasal</summary>
            <ul class="mt-2 space-y-1 text-xs">
                @foreach ($chapters as $bIdx => $chapter)
                    @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                    <li class="pt-2 font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                        <a href="#{{ $babAnchor }}" class="hover:text-rumah-sage">
                            {{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }} — {{ $chapter['title'] ?? '' }}
                        </a>
                    </li>
                    @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                        @php $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1); @endphp
                        <li>
                            <a href="#{{ $pasalAnchor }}" class="block pl-3 py-0.5 text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-sage">
                                {{ $article['number'] ?? ('Pasal ' . ($pIdx + 1)) }} — {{ $article['title'] ?? '' }}
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </details>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[260px_minmax(0,1fr)] gap-5 items-start">
        <!-- TOC Desktop -->
        <aside class="tatib-no-print hidden lg:block sticky top-20 bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-4 max-h-[calc(100vh-7rem)] overflow-y-auto shadow-sm" aria-label="Daftar Isi Peraturan">
            <p class="text-[11px] uppercase tracking-wider text-rumah-pebble dark:text-[#B5ADA0] font-bold mb-2">Struktur Naskah</p>
            @if (! empty($chapters))
                <ul class="space-y-0.5 text-xs">
                    @foreach ($chapters as $bIdx => $chapter)
                        @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                        <li class="pt-2.5 font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                            <a href="#{{ $babAnchor }}" class="hover:text-rumah-sage">
                                {{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }}
                            </a>
                        </li>
                        @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                            @php $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1); @endphp
                            <li>
                                <a href="#{{ $pasalAnchor }}" class="block pl-2.5 py-1 border-l-2 border-transparent text-rumah-pebble dark:text-[#B5ADA0] hover:text-rumah-charcoal dark:hover:text-[#F3EFE6] hover:border-rumah-sage transition">
                                    {{ $article['number'] ?? ('Pasal ' . ($pIdx + 1)) }} — {{ $article['title'] ?? '' }}
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @else
                <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0]">Belum ada struktur bab/pasal.</p>
            @endif
        </aside>

        <!-- Kertas Naskah Legal -->
        <main id="naskah-top" class="naskah-uu bg-white dark:bg-[#1D1B18] border border-rumah-pebble/30 dark:border-[#38332C] rounded-xl px-6 py-8 sm:px-12 sm:py-10 text-black dark:text-[#F3EFE6] shadow-sm">
            <div class="text-center mb-6">
                @if (! empty($docMeta['label_status']))
                    <p class="font-bold tracking-wider uppercase m-0">{{ $docMeta['label_status'] }}</p>
                @endif
                <p class="font-bold my-1.5">{{ $docCode }}</p>
                <p class="font-bold uppercase max-w-xl mx-auto m-0">
                    {{ $docTitle }}<br>
                    @if (! empty($docMeta['instansi_wilayah']))
                        <span class="font-normal normal-case">{{ $docMeta['instansi_wilayah'] }}</span>
                    @endif
                </p>
            </div>

            @if (! empty($docMeta['ringkasan_lampiran']))
                <div class="mb-5 p-3 border border-dashed border-gray-400 dark:border-[#433D35] bg-gray-50 dark:bg-[#26231F] font-sans text-xs text-gray-700 dark:text-[#B5ADA0]">
                    {{ $docMeta['ringkasan_lampiran'] }}
                </div>
            @endif

            @if (! $regulation || empty($chapters))
                <div class="mt-4 p-4 border-l-4 border-rumah-sage bg-gray-50 dark:bg-[#26231F] font-sans text-xs">
                    Naskah untuk slug <code>{{ $slug }}</code> belum tersedia di database. Pastikan seeder sudah dijalankan.
                </div>
            @else
                @foreach ($chapters as $bIdx => $chapter)
                    @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                    <section id="{{ $babAnchor }}" class="text-center mt-8 mb-3 scroll-mt-20">
                        <p class="font-bold m-0">{{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }}</p>
                        <p class="font-bold uppercase m-0">{{ $chapter['title'] ?? '' }}</p>
                    </section>

                    @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                        @php
                            $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1);
                            $pasalLabel = $article['number'] ?? ('Pasal ' . ($pIdx + 1));
                            $targetPath = $article['path'] ?? ('BAB.' . ($bIdx + 1) . '.PASAL.' . ($pIdx + 1));
                        @endphp
                        <article id="{{ $pasalAnchor }}" data-pasal-ref="{{ $targetPath }}" class="pasal-block py-4 border-t border-gray-200 dark:border-[#322E28] scroll-mt-20">
                            <div class="pasal-header flex flex-col items-center gap-1.5 mb-3 pb-2 border-b border-dashed border-gray-200 dark:border-[#322E28]">
                                <h2 class="font-bold m-0 text-center">{{ $pasalLabel }}</h2>
                                @if (! empty($article['title']))
                                    <p class="font-bold m-0 text-center text-[11.5pt]">{{ $article['title'] }}</p>
                                @endif
                                <div class="tatib-no-print flex flex-wrap justify-center gap-1.5 font-sans">
                                    <a class="js-tatib-discuss inline-flex items-center text-[11px] font-semibold px-2.5 py-0.5 rounded-full border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-sand/40 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:border-rumah-sage transition"
                                       href="{{ route('warga.tata-tertib.diskusi', ['slug' => $regulation->slug]) }}?target={{ urlencode($targetPath) }}">
                                        Diskusi / Usulan {{ $pasalLabel }}
                                    </a>
                                </div>
                            </div>

                            @foreach (($article['paragraphs'] ?? []) as $para)
                                @php
                                    $ayatNo = $para['ayat'] ?? '';
                                    $isPlaceholder = ! empty($para['is_placeholder']) || ($para['text'] ?? null) === null;
                                @endphp
                                <div class="ayat-row">
                                    <span>({{ $ayatNo }})</span>
                                    @if ($isPlaceholder)
                                        <span class="text-gray-500 dark:text-[#8E867A] italic">[Ayat kosong pada naskah sumber — dipertahankan untuk sinkronisasi penomoran]</span>
                                    @else
                                        <span>{{ $para['text'] }}</span>
                                    @endif
                                </div>

                                @foreach (($para['items'] ?? []) as $item)
                                    @php $label = (string) ($item['label'] ?? ''); @endphp
                                    <div class="{{ ctype_digit($label) ? 'angka-row' : 'huruf-row' }}">
                                        <span>{{ $label }}.</span>
                                        <span>{{ $item['text'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            @endforeach
                        </article>
                    @endforeach
                @endforeach

                <div class="tatib-no-print mt-7 p-3.5 border-l-4 border-rumah-sage bg-gray-50 dark:bg-[#26231F] font-sans text-xs text-gray-700 dark:text-[#B5ADA0]">
                    <strong>Versi Naskah:</strong> {{ $versionLabel }}
                    @if (! empty($version?->content_hash))
                        • SHA-256: <code class="font-mono">{{ substr($version->content_hash, 0, 16) }}…</code>
                    @endif
                </div>
            @endif
        </main>
    </div>
</div>

<script>
    (function () {
        function hasToken() {
            return Boolean(
                localStorage.getItem('ppmt_token')
                || localStorage.getItem('auth_token')
                || localStorage.getItem('token')
            );
        }

        document.querySelectorAll('.js-tatib-discuss').forEach((link) => {
            link.addEventListener('click', (e) => {
                if (hasToken()) return;
                e.preventDefault();
                const href = link.getAttribute('href');
                if (href) {
                    localStorage.setItem('ppmt_intended_url', href);
                }
                window.dispatchEvent(new CustomEvent('open-warga-modal', { detail: 'login' }));
            });
        });
    })();
</script>
@endsection