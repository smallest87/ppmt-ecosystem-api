{{-- resources/views/tata-tertib/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Tata Tertib & Pra-Aturan — RT.05B RW.02 PPMT')
@section('subpage_title', 'Arsip Tata Tertib & Pra-Aturan')
@section('subpage_back_url', '/')

@php
    $initialList = collect($initialRegulations ?? [])->map(function ($r) {
        return [
            'slug' => $r->slug,
            'code' => $r->code,
            'title' => $r->title,
            'summary' => $r->summary,
            'status' => $r->status,
            'amendments_count' => (int) ($r->amendments_count ?? 0),
            'discussions_count' => (int) ($r->discussions_count ?? 0),
            'current_version' => [
                'version_label' => $r->currentVersion?->version_label ?? 'v1.0-draft',
            ],
        ];
    })->values();
@endphp

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Header Ringkas -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] p-5 sm:p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rumah-sage/15 text-rumah-sage dark:bg-[#242C1A] dark:text-[#C5DC9E] border border-rumah-sage/30">
                    JDIH RT.05B RW.02 Perumahan Pesona Mandiri
                </span>
                <h1 class="text-xl sm:text-2xl font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                    Dokumen Tata Tertib &amp; Pra-Aturan Lingkungan
                </h1>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                    Pusat naskah peraturan resmi yang berlaku serta rancangan pra-aturan yang sedang dibahas bersama pengurus dan warga. Pengajuan diskusi dan usulan pasal memerlukan akun warga terverifikasi.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('warga.tata-tertib.panduan') }}"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 dark:hover:bg-[#302C27] transition">
                    Panduan &amp; FAQ
                </a>
                <a href="/pemilihan/tata-tertib"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 dark:hover:bg-[#302C27] transition">
                    Tata Tertib Pemilihan
                </a>
                <a href="/pengurus/tata-tertib"
                   class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-rumah-sage text-white hover:opacity-90 transition">
                    Panel Pengurus
                </a>
            </div>
        </div>
    </section>

    <!-- Filter & Pencarian -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter status dokumen">
            <button type="button" class="chip-tatib active px-3.5 py-1.5 rounded-full text-xs font-semibold border border-rumah-sage bg-rumah-sage text-white cursor-pointer transition" data-filter="all">Semua</button>
            <button type="button" class="chip-tatib px-3.5 py-1.5 rounded-full text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-filter="published">Berlaku</button>
            <button type="button" class="chip-tatib px-3.5 py-1.5 rounded-full text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-filter="public_consultation">Pembahasan Warga</button>
            <button type="button" class="chip-tatib px-3.5 py-1.5 rounded-full text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-filter="in_review">Review Pengurus</button>
            <button type="button" class="chip-tatib px-3.5 py-1.5 rounded-full text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-filter="archived">Arsip</button>
        </div>
        <input type="search" id="docSearch" placeholder="Cari nomor, judul, atau pasal..."
               class="w-full sm:w-64 px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#433D35] focus:border-rumah-sage focus:ring-rumah-sage">
    </div>

    <!-- Daftar Dokumen -->
    <section id="docGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></section>

    <div id="integrationNotice"
         class="bg-rumah-white dark:bg-[#1D1B18] border-l-4 border-rumah-sage rounded-xl px-4 py-3 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] shadow-sm">
        Menampilkan daftar peraturan RT.05B RW.02.
    </div>
</div>

<script>
    (function () {
        const INITIAL_REGULATIONS = @json($initialList);
        const docGrid = document.getElementById('docGrid');
        const chips = document.querySelectorAll('.chip-tatib');
        const search = document.getElementById('docSearch');
        const notice = document.getElementById('integrationNotice');

        let activeStatus = 'all';
        let regulationsCache = Array.isArray(INITIAL_REGULATIONS) ? INITIAL_REGULATIONS : [];

        const STATUS_META = {
            published: { label: 'Berlaku', cls: 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35' },
            public_consultation: { label: 'Pembahasan Warga', cls: 'bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border-amber-200 dark:border-[#E6B85C]/35' },
            deliberation: { label: 'Musyawarah / Kunci', cls: 'bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200 border-sky-200 dark:border-sky-800/60' },
            in_review: { label: 'Review Pengurus', cls: 'bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200 border-sky-200 dark:border-sky-800/60' },
            draft: { label: 'Draft Internal', cls: 'bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/30 dark:border-[#433D35]' },
            archived: { label: 'Arsip', cls: 'bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/30 dark:border-[#433D35]' },
        };

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function getAuthToken() {
            return localStorage.getItem('ppmt_token')
                || localStorage.getItem('auth_token')
                || localStorage.getItem('token')
                || '';
        }

        function guardDiscussLink(e, href) {
            if (getAuthToken()) return;
            e.preventDefault();
            localStorage.setItem('ppmt_intended_url', href);
            window.dispatchEvent(new CustomEvent('open-warga-modal', { detail: 'login' }));
        }

        function setChipStyles(activeChip) {
            chips.forEach((c) => {
                const isActive = c === activeChip;
                c.classList.toggle('bg-rumah-sage', isActive);
                c.classList.toggle('text-white', isActive);
                c.classList.toggle('border-rumah-sage', isActive);
                c.classList.toggle('bg-rumah-white', !isActive);
                c.classList.toggle('dark:bg-[#1D1B18]', !isActive);
                c.classList.toggle('text-rumah-pebble', !isActive);
                c.classList.toggle('dark:text-[#B5ADA0]', !isActive);
                c.classList.toggle('border-rumah-pebble/30', !isActive);
                c.classList.toggle('dark:border-[#433D35]', !isActive);
            });
        }

        function renderRegulations(items) {
            const q = (search.value || '').trim().toLowerCase();
            const filtered = items.filter((item) => {
                const matchStatus = activeStatus === 'all' || item.status === activeStatus;
                const hay = `${item.code ?? ''} ${item.title ?? ''} ${item.summary ?? ''} ${item.slug ?? ''}`.toLowerCase();
                return matchStatus && (!q || hay.includes(q));
            });

            if (!filtered.length) {
                docGrid.innerHTML = `
                    <article class="md:col-span-2 bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-8 text-center text-sm text-rumah-pebble dark:text-[#B5ADA0]">
                        Tidak ada dokumen tata tertib yang cocok dengan filter saat ini.
                    </article>`;
                return;
            }

            docGrid.innerHTML = filtered.map((item) => {
                const meta = STATUS_META[item.status] || STATUS_META.draft;
                const currentVer = item.current_version || item.currentVersion || {};
                const versionLabel = currentVer.version_label || 'v1.0-draft';
                const slug = encodeURIComponent(item.slug);
                const discussHref = `/warga/tata-tertib/${slug}/diskusi`;
                const canDiscuss = ['public_consultation', 'deliberation', 'in_review', 'draft'].includes(item.status);

                return `
                    <article class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide border ${meta.cls}">${escapeHtml(meta.label)}</span>
                                <span class="text-[11px] font-mono text-rumah-pebble dark:text-[#B5ADA0]">${escapeHtml(item.code || item.slug)}</span>
                            </div>
                            <h2 class="text-base sm:text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">${escapeHtml(item.title)}</h2>
                            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">${escapeHtml(item.summary || 'Dokumen peraturan lingkungan RT.05B RW.02.')}</p>
                        </div>
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-3 text-xs text-rumah-pebble dark:text-[#B5ADA0] border-t border-rumah-pebble/15 dark:border-[#322E28] pt-3">
                                <span>Versi: <strong class="text-rumah-charcoal dark:text-[#F3EFE6]">${escapeHtml(versionLabel)}</strong></span>
                                <span>Usulan pasal: <strong class="text-rumah-charcoal dark:text-[#F3EFE6]">${Number(item.amendments_count || 0)}</strong></span>
                                <span>Diskusi: <strong class="text-rumah-charcoal dark:text-[#F3EFE6]">${Number(item.discussions_count || 0)}</strong></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rumah-sage text-white hover:opacity-90 transition" href="/warga/tata-tertib/${slug}">Baca Naskah</a>
                                ${canDiscuss ? `<a class="js-discuss-link px-3.5 py-2 rounded-xl text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 dark:hover:bg-[#302C27] transition" href="${discussHref}">Diskusi &amp; Usulan</a>` : ''}
                            </div>
                        </div>
                    </article>`;
            }).join('');

            docGrid.querySelectorAll('.js-discuss-link').forEach((link) => {
                link.addEventListener('click', (e) => guardDiscussLink(e, link.getAttribute('href')));
            });
        }

        async function loadRegulations() {
            renderRegulations(regulationsCache);
            const token = getAuthToken();
            if (!token) {
                notice.textContent = 'Mode baca publik: masuk akun warga untuk membuka diskusi & usulan.';
                return;
            }
            try {
                const res = await fetch('/api/v1/regulations', {
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token}`,
                    },
                });
                if (!res.ok) return;
                const payload = await res.json();
                if (Array.isArray(payload.data)) {
                    regulationsCache = payload.data;
                    notice.textContent = `Terhubung ke arsip peraturan (${regulationsCache.length} dokumen).`;
                    renderRegulations(regulationsCache);
                }
            } catch (_) {}
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                setChipStyles(chip);
                activeStatus = chip.dataset.filter;
                renderRegulations(regulationsCache);
            });
        });

        search.addEventListener('input', () => renderRegulations(regulationsCache));
        loadRegulations();
    })();
</script>
@endsection