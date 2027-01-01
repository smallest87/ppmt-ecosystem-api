{{-- resources/views/pengurus/tata-tertib/index.blade.php --}}
@extends('layouts.pengurus')

@section('title', 'Tata Tertib & Pra-Aturan — Panel Pengurus PPMT')
@section('page_heading', 'Tata Tertib & Pra-Aturan')

@push('meta')
<style>
    .tt-builder-wrap {
        --tt-line: #cbd5e1;
        --tt-accent: #14532d;
        --tt-accent-soft: #dcfce7;
    }
    html.dark .tt-builder-wrap {
        --tt-line: #38332C;
        --tt-accent: #9CB576;
        --tt-accent-soft: #242C1A;
    }
    .tt-doc-item {
        border: 1px solid var(--tt-line);
        border-radius: 0.75rem;
        padding: 0.75rem;
        margin-bottom: 0.625rem;
        cursor: pointer;
    }
    .tt-doc-item.active {
        border-color: var(--tt-accent);
        background: var(--tt-accent-soft);
    }
    .tt-status-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5 7.5L10 12.5L15 7.5' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.625rem center;
    }
    .tt-bab-box {
        border: 1px solid var(--tt-line);
        border-radius: 0.75rem;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }
    .tt-bab-head,
    .tt-pasal-head {
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr) auto;
        gap: 0.5rem;
        align-items: center;
        margin-bottom: 0.625rem;
    }
    .tt-pasal-box {
        border: 1px solid var(--tt-line);
        border-radius: 0.625rem;
        padding: 0.625rem;
        margin: 0.5rem 0 0.625rem 0.625rem;
    }
    .tt-ayat-box {
        border-left: 3px solid var(--tt-line);
        padding-left: 0.625rem;
        margin: 0.5rem 0;
    }
    .tt-ayat-head {
        display: grid;
        grid-template-columns: 4.875rem minmax(0, 1fr) auto auto;
        gap: 0.375rem;
        align-items: center;
    }
    .tt-item-row {
        display: grid;
        grid-template-columns: 4.5rem minmax(0, 1fr) auto;
        gap: 0.375rem;
        align-items: center;
        margin: 0.375rem 0 0 1.125rem;
    }
    .tt-amd-box {
        border: 1px solid var(--tt-line);
        border-radius: 0.75rem;
        padding: 0.75rem;
        margin-bottom: 0.625rem;
    }
    @media (max-width: 960px) {
        .tt-bab-head, .tt-pasal-head, .tt-ayat-head, .tt-item-row {
            grid-template-columns: 1fr;
        }
        .tt-pasal-box { margin-left: 0; }
    }
</style>
@endpush

@section('content')
@php
    $btnBase = 'inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-1.5 text-xs font-bold text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#2F2B26] transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
    $btnSm = 'inline-flex items-center gap-1 rounded-lg border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-2.5 py-1 text-[11.5px] font-bold text-slate-800 dark:text-[#F3EFE6] hover:bg-slate-100 dark:hover:bg-[#2F2B26] transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
    $btnPrimary = 'inline-flex items-center gap-1.5 rounded-xl border border-emerald-800 bg-emerald-800 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-900 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
    $btnDanger = 'inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/40 px-2.5 py-1 text-[11.5px] font-bold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-950/70 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
    $fieldCls = 'w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] px-3 py-2 text-xs sm:text-[13px] text-slate-900 dark:text-[#F3EFE6] focus:outline-none focus:ring-2 focus:ring-emerald-600/30';
    $labelCls = 'block text-xs font-bold text-slate-600 dark:text-[#B5ADA0] mb-1';
    $badgeCls = 'px-2 py-0.5 rounded-full text-[10.5px] font-extrabold bg-amber-50 dark:bg-[#2E2514]/80 text-amber-900 dark:text-[#F3D28A] border border-amber-200/80 dark:border-[#E6B85C]/35';
@endphp

<div class="tt-builder-wrap max-w-7xl mx-auto space-y-5">

    {{-- Status Alert --}}
    <div id="statusAlert"
         class="p-3.5 rounded-xl border border-slate-200 dark:border-[#38332C] bg-white dark:bg-[#1D1B18] text-xs sm:text-sm font-medium text-slate-700 dark:text-[#EAE4D7] shadow-2xs">
        Memuat daftar peraturan dari <code class="font-mono text-xs">/api/v1/regulations</code>…
    </div>

    {{-- Banner Panduan & Tautan Arsip --}}
    <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-0.5">
            <h2 class="text-sm font-extrabold text-emerald-900 dark:text-[#C5DC9E]">
                Panduan Teknis &amp; FAQ Tata Tertib
            </h2>
            <p class="text-xs text-slate-500 dark:text-[#B5ADA0]">
                Alur transisi status, moderasi amandemen, merge versi, aturan hapus draf, dan troubleshooting tersedia di halaman panduan terpisah.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a class="{{ $btnBase }}" href="{{ route('warga.tata-tertib.index') }}">Arsip Warga</a>
            <a class="{{ $btnPrimary }}" href="{{ route('warga.tata-tertib.panduan') }}">Buka Panduan &amp; FAQ</a>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-4 items-start">

        {{-- Kolom Kiri: Daftar & Form Draf Baru --}}
        <div class="space-y-4">
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6] mb-3">Dokumen Terdaftar</h2>
                <div id="docList"></div>
            </section>

            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 shadow-2xs">
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F3EFE6] mb-3">Buat Dokumen Baru</h2>
                <form id="createDocForm" class="space-y-3">
                    <div>
                        <label for="docTitle" class="{{ $labelCls }}">Judul Dokumen</label>
                        <input id="docTitle" name="title" required class="{{ $fieldCls }}" placeholder="mis. Lampiran Tarif & Skema Iuran">
                    </div>
                    <div>
                        <label for="docCode" class="{{ $labelCls }}">Nomor Dokumen</label>
                        <input id="docCode" name="code" class="{{ $fieldCls }}" placeholder="02/LAMP-IURAN/RT05B/2027">
                    </div>
                    <div>
                        <label for="docCategory" class="{{ $labelCls }}">Kategori</label>
                        <select id="docCategory" name="category" class="{{ $fieldCls }}">
                            <option value="tata_tertib">Tata Tertib</option>
                            <option value="lampiran_iuran">Lampiran Iuran</option>
                            <option value="sk_keamanan">SK Keamanan</option>
                            <option value="pedoman">Pedoman</option>
                        </select>
                    </div>
                    <div>
                        <label for="docSummary" class="{{ $labelCls }}">Ringkasan</label>
                        <textarea id="docSummary" name="summary" rows="2" class="{{ $fieldCls }}"></textarea>
                    </div>
                    <div>
                        <label for="docJson" class="{{ $labelCls }}">Struktur <code class="font-mono">content_json</code></label>
                        <textarea id="docJson" name="content_json" rows="5" class="{{ $fieldCls }} font-mono text-xs">{"chapters":[{"code":"BAB I","title":"Ketentuan Umum","articles":[{"number":"Pasal 1","title":"Ruang Lingkup","paragraphs":[{"ayat":1,"text":"Ketentuan awal lampiran.","items":[]}]}]}]}</textarea>
                    </div>
                    <button type="submit" class="{{ $btnPrimary }} w-full justify-center">Simpan Draf Baru</button>
                </form>
            </section>
        </div>

        {{-- Kolom Kanan: Detail, Builder & Amandemen --}}
        <div class="space-y-4 min-w-0">

            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 sm:p-5 shadow-2xs space-y-3" id="detailCard">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="selectedTitle" class="text-lg font-extrabold text-slate-900 dark:text-[#F3EFE6]">Pilih dokumen</h2>
                        <div id="selectedMeta" class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">—</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2" id="selectedLinks"></div>
                </div>

                <div class="flex flex-wrap items-end gap-2.5 pt-2 border-t border-slate-100 dark:border-[#322E28]">
                    <div class="flex-1 min-w-[220px]">
                        <label for="transitionStatus" class="{{ $labelCls }}">
                            Tahap / Status Dokumen
                        </label>
                        <select id="transitionStatus" class="tt-status-select h-[38px] w-full rounded-xl border border-slate-300 dark:border-[#38332C] bg-white dark:bg-[#26231F] pl-3 pr-9 text-xs sm:text-[13px] font-semibold text-slate-900 dark:text-[#F3EFE6]">
                            <option value="draft">Draft Internal (draft)</option>
                            <option value="in_review">Review Pengurus (in_review)</option>
                            <option value="public_consultation">Pembahasan Warga (public_consultation)</option>
                            <option value="deliberation">Musyawarah / Kunci (deliberation)</option>
                            <option value="published">Berlaku / Sah (published)</option>
                            <option value="archived">Arsip (archived)</option>
                        </select>
                    </div>
                    <button type="button" id="btnTransition" class="{{ $btnPrimary }} h-[38px]">Ubah Status</button>
                    <button type="button" id="btnDeleteDraft" class="{{ $btnDanger }} h-[38px] px-3" disabled>Hapus Draf</button>
                </div>
            </section>

            {{-- Builder Visual Bab / Pasal / Ayat / Butir -> Snapshot Versi Baru --}}
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 sm:p-5 shadow-2xs space-y-3" id="builderCard">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">Builder Naskah (Bab, Pasal, Ayat &amp; Butir)</h2>
                        <p class="text-xs text-slate-500 dark:text-[#B5ADA0] mt-0.5">
                            Setiap penyimpanan membuat snapshot versi baru (SHA-256) tanpa menimpa versi lama.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btnAddBab" class="{{ $btnSm }}">+ Tambah Bab</button>
                        <button type="button" id="btnToggleJson" class="{{ $btnSm }}">Mode Raw JSON</button>
                    </div>
                </div>

                <div id="builderVisual"></div>

                <div id="builderRawWrap" style="display:none;" class="space-y-2">
                    <label for="builderRawJson" class="{{ $labelCls }}">
                        JSON Naskah (<code class="font-mono">content_json</code>)
                    </label>
                    <textarea id="builderRawJson" class="{{ $fieldCls }} min-h-[240px] font-mono text-xs"></textarea>
                    <button type="button" id="btnApplyRawJson" class="{{ $btnSm }}">Terapkan JSON ke Builder</button>
                </div>

                <form id="saveVersionForm" class="pt-3 border-t border-slate-200 dark:border-[#38332C] space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="verLabel" class="{{ $labelCls }}">
                                Label Versi Baru
                            </label>
                            <input id="verLabel" required class="{{ $fieldCls }}" placeholder="mis. v1.1-revisi-pasal-4">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="verNote" class="{{ $labelCls }}">
                                Catatan Perubahan (Changelog)
                            </label>
                            <input id="verNote" class="{{ $fieldCls }}" placeholder="mis. Menambah butir c pada Pasal 5 & merapikan BAB III">
                        </div>
                    </div>
                    <button type="submit" class="{{ $btnPrimary }}">Simpan Sebagai Versi Baru</button>
                </form>
            </section>

            {{-- Usulan Redaksi Pasal (Amendments) --}}
            <section class="bg-white dark:bg-[#1D1B18] rounded-2xl border border-slate-200 dark:border-[#38332C] p-4 sm:p-5 shadow-2xs space-y-3">
                <h2 class="text-base font-extrabold text-slate-900 dark:text-[#F3EFE6]">Usulan Redaksi Pasal (Amendments)</h2>
                <div id="amendmentsContainer"></div>

                <form id="mergeForm" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-200 dark:border-[#38332C]">
                    <input type="text" id="mergeLabel" name="version_label" required class="{{ $fieldCls }} flex-1 min-w-[220px]" placeholder="Label versi hasil merge (mis. v1.1-hasil-rapat)">
                    <button type="submit" class="{{ $btnPrimary }}">Merge Usulan Diterima ke Versi Baru</button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const TT_UI = {
        input: @json($fieldCls),
        btnSm: @json($btnSm),
        btnDanger: @json($btnDanger),
        badge: @json($badgeCls),
    };

    const alertBox = document.getElementById('statusAlert');
    const docList = document.getElementById('docList');
    const amendmentsContainer = document.getElementById('amendmentsContainer');
    const selectedTitle = document.getElementById('selectedTitle');
    const selectedMeta = document.getElementById('selectedMeta');
    const selectedLinks = document.getElementById('selectedLinks');
    const transitionStatus = document.getElementById('transitionStatus');
    const btnDeleteDraft = document.getElementById('btnDeleteDraft');
    const builderVisual = document.getElementById('builderVisual');
    const builderRawWrap = document.getElementById('builderRawWrap');
    const builderRawJson = document.getElementById('builderRawJson');

    let regulations = [];
    let selectedSlug = null;
    let draftContent = { doc_meta: {}, chapters: [] };
    let rawMode = false;

    function escapeHtml(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function getToken() {
        return localStorage.getItem('ppmt_token') || '';
    }

    async function apiFetch(path, options = {}) {
        const token = getToken();
        const headers = Object.assign({
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        }, options.headers || {});
        if (token) headers['Authorization'] = `Bearer ${token}`;

        const res = await fetch(`/api/v1${path}`, Object.assign({}, options, { headers }));
        if (res.status === 401) {
            localStorage.removeItem('ppmt_token');
            window.location.href = '/';
            throw new Error('Sesi berakhir, silakan login ulang.');
        }
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || `HTTP ${res.status}`);
        return data;
    }

    function normalizeContent(raw) {
        const base = (raw && typeof raw === 'object') ? JSON.parse(JSON.stringify(raw)) : {};
        if (!base.doc_meta || typeof base.doc_meta !== 'object') base.doc_meta = {};
        if (!Array.isArray(base.chapters)) base.chapters = [];
        base.chapters = base.chapters.map((ch, bi) => ({
            code: ch?.code ?? `BAB ${bi + 1}`,
            title: ch?.title ?? '',
            articles: Array.isArray(ch?.articles) ? ch.articles.map((ar, ai) => ({
                number: ar?.number ?? `Pasal ${ai + 1}`,
                title: ar?.title ?? '',
                path: ar?.path ?? `BAB.${bi + 1}.PASAL.${ai + 1}`,
                paragraphs: Array.isArray(ar?.paragraphs) ? ar.paragraphs.map((p, pi) => ({
                    ayat: p?.ayat ?? (pi + 1),
                    text: p?.text ?? '',
                    is_placeholder: Boolean(p?.is_placeholder),
                    items: Array.isArray(p?.items) ? p.items.map((it) => ({
                        label: String(it?.label ?? 'a'),
                        text: it?.text ?? '',
                    })) : [],
                })) : [],
            })) : [],
        }));
        return base;
    }

    function renderBuilder() {
        const chapters = draftContent.chapters || [];
        if (!chapters.length) {
            builderVisual.innerHTML = '<p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Belum ada bab. Klik <strong>+ Tambah Bab</strong> untuk mulai menyusun naskah.</p>';
        } else {
            builderVisual.innerHTML = chapters.map((ch, bi) => `
                <div class="tt-bab-box bg-slate-50/80 dark:bg-[#26231F]/70" data-bi="${bi}">
                    <div class="tt-bab-head">
                        <input class="${TT_UI.input}" data-role="bab-code" value="${escapeHtml(ch.code)}" placeholder="BAB I">
                        <input class="${TT_UI.input}" data-role="bab-title" value="${escapeHtml(ch.title)}" placeholder="Judul Bab">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" class="${TT_UI.btnSm}" data-act="add-pasal">+ Pasal</button>
                            <button type="button" class="${TT_UI.btnDanger}" data-act="del-bab">Hapus Bab</button>
                        </div>
                    </div>
                    ${(ch.articles || []).map((ar, ai) => `
                        <div class="tt-pasal-box bg-white dark:bg-[#1D1B18]" data-ai="${ai}">
                            <div class="tt-pasal-head">
                                <input class="${TT_UI.input}" data-role="pasal-num" value="${escapeHtml(ar.number)}" placeholder="Pasal 1">
                                <input class="${TT_UI.input}" data-role="pasal-title" value="${escapeHtml(ar.title)}" placeholder="Judul Pasal">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" class="${TT_UI.btnSm}" data-act="add-ayat">+ Ayat</button>
                                    <button type="button" class="${TT_UI.btnDanger}" data-act="del-pasal">Hapus</button>
                                </div>
                            </div>
                            ${(ar.paragraphs || []).map((p, pi) => `
                                <div class="tt-ayat-box" data-pi="${pi}">
                                    <div class="tt-ayat-head">
                                        <input class="${TT_UI.input}" data-role="ayat-no" value="${escapeHtml(p.ayat)}" placeholder="1">
                                        <input class="${TT_UI.input}" data-role="ayat-text" value="${escapeHtml(p.text)}" placeholder="Isi ayat...">
                                        <label class="text-[11.5px] flex items-center gap-1 text-slate-600 dark:text-[#B5ADA0]">
                                            <input type="checkbox" class="rounded border-slate-300 dark:border-[#38332C]" data-role="ayat-ph" ${p.is_placeholder ? 'checked' : ''}> Kosong
                                        </label>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" class="${TT_UI.btnSm}" data-act="add-item">+ Butir</button>
                                            <button type="button" class="${TT_UI.btnDanger}" data-act="del-ayat">×</button>
                                        </div>
                                    </div>
                                    ${(p.items || []).map((it, ii) => `
                                        <div class="tt-item-row" data-ii="${ii}">
                                            <input class="${TT_UI.input}" data-role="item-label" value="${escapeHtml(it.label)}" placeholder="a / 1">
                                            <input class="${TT_UI.input}" data-role="item-text" value="${escapeHtml(it.text)}" placeholder="Isi butir...">
                                            <button type="button" class="${TT_UI.btnDanger}" data-act="del-item">×</button>
                                        </div>
                                    `).join('')}
                                </div>
                            `).join('')}
                        </div>
                    `).join('')}
                </div>
            `).join('');
        }

        if (rawMode) {
            builderRawJson.value = JSON.stringify(draftContent, null, 2);
        }
    }

    builderVisual.addEventListener('input', (e) => {
        const target = e.target;
        const babEl = target.closest('.tt-bab-box');
        if (!babEl) return;
        const bi = Number(babEl.dataset.bi);
        const ch = draftContent.chapters[bi];
        if (!ch) return;

        const role = target.dataset.role;
        if (role === 'bab-code') { ch.code = target.value; return; }
        if (role === 'bab-title') { ch.title = target.value; return; }

        const pasalEl = target.closest('.tt-pasal-box');
        if (!pasalEl) return;
        const ai = Number(pasalEl.dataset.ai);
        const ar = ch.articles[ai];
        if (!ar) return;

        if (role === 'pasal-num') { ar.number = target.value; return; }
        if (role === 'pasal-title') { ar.title = target.value; return; }

        const ayatEl = target.closest('.tt-ayat-box');
        if (!ayatEl) return;
        const pi = Number(ayatEl.dataset.pi);
        const p = ar.paragraphs[pi];
        if (!p) return;

        if (role === 'ayat-no') { p.ayat = target.value; return; }
        if (role === 'ayat-text') { p.text = target.value; return; }
        if (role === 'ayat-ph') { p.is_placeholder = target.checked; return; }

        const itemEl = target.closest('.tt-item-row');
        if (!itemEl) return;
        const ii = Number(itemEl.dataset.ii);
        const it = p.items[ii];
        if (!it) return;

        if (role === 'item-label') { it.label = target.value; return; }
        if (role === 'item-text') { it.text = target.value; return; }
    });

    builderVisual.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-act]');
        if (!btn) return;
        const act = btn.dataset.act;
        const babEl = btn.closest('.tt-bab-box');
        const bi = babEl ? Number(babEl.dataset.bi) : -1;
        const pasalEl = btn.closest('.tt-pasal-box');
        const ai = pasalEl ? Number(pasalEl.dataset.ai) : -1;
        const ayatEl = btn.closest('.tt-ayat-box');
        const pi = ayatEl ? Number(ayatEl.dataset.pi) : -1;
        const itemEl = btn.closest('.tt-item-row');
        const ii = itemEl ? Number(itemEl.dataset.ii) : -1;

        if (act === 'del-bab') draftContent.chapters.splice(bi, 1);
        if (act === 'add-pasal') {
            const nextIdx = (draftContent.chapters[bi].articles?.length || 0) + 1;
            draftContent.chapters[bi].articles.push({
                number: `Pasal ${nextIdx}`,
                title: '',
                path: `BAB.${bi + 1}.PASAL.${nextIdx}`,
                paragraphs: [{ ayat: 1, text: '', is_placeholder: false, items: [] }],
            });
        }
        if (act === 'del-pasal') draftContent.chapters[bi].articles.splice(ai, 1);
        if (act === 'add-ayat') {
            const nextAyat = (draftContent.chapters[bi].articles[ai].paragraphs?.length || 0) + 1;
            draftContent.chapters[bi].articles[ai].paragraphs.push({
                ayat: nextAyat, text: '', is_placeholder: false, items: [],
            });
        }
        if (act === 'del-ayat') draftContent.chapters[bi].articles[ai].paragraphs.splice(pi, 1);
        if (act === 'add-item') {
            const items = draftContent.chapters[bi].articles[ai].paragraphs[pi].items;
            const nextLabel = String.fromCharCode(97 + (items.length % 26));
            items.push({ label: nextLabel, text: '' });
        }
        if (act === 'del-item') draftContent.chapters[bi].articles[ai].paragraphs[pi].items.splice(ii, 1);

        renderBuilder();
    });

    document.getElementById('btnAddBab').addEventListener('click', () => {
        const nextBab = draftContent.chapters.length + 1;
        draftContent.chapters.push({
            code: `BAB ${nextBab}`,
            title: '',
            articles: [{
                number: 'Pasal 1',
                title: '',
                path: `BAB.${nextBab}.PASAL.1`,
                paragraphs: [{ ayat: 1, text: '', is_placeholder: false, items: [] }],
            }],
        });
        renderBuilder();
    });

    document.getElementById('btnToggleJson').addEventListener('click', () => {
        rawMode = !rawMode;
        builderRawWrap.style.display = rawMode ? '' : 'none';
        if (rawMode) builderRawJson.value = JSON.stringify(draftContent, null, 2);
    });

    document.getElementById('btnApplyRawJson').addEventListener('click', () => {
        try {
            const parsed = JSON.parse(builderRawJson.value);
            draftContent = normalizeContent(parsed);
            renderBuilder();
            alertBox.textContent = 'JSON berhasil diterapkan ke Builder Visual.';
        } catch (_) {
            alertBox.textContent = 'JSON tidak valid; periksa tanda kutip atau koma.';
        }
    });

    document.getElementById('saveVersionForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!selectedSlug) return;
        const label = document.getElementById('verLabel').value.trim();
        const note = document.getElementById('verNote').value.trim();
        if (!label) return;

        let payloadContent;
        try {
            payloadContent = rawMode ? normalizeContent(JSON.parse(builderRawJson.value)) : draftContent;
        } catch (_) {
            alertBox.textContent = 'JSON tidak valid; perbaiki sebelum menyimpan versi baru.';
            return;
        }

        try {
            await apiFetch(`/regulations/${encodeURIComponent(selectedSlug)}/versions`, {
                method: 'POST',
                body: JSON.stringify({
                    version_label: label,
                    changelog_note: note || null,
                    content_json: payloadContent,
                    set_as_current: true,
                }),
            });
            document.getElementById('verLabel').value = '';
            document.getElementById('verNote').value = '';
            await loadDocs();
            alertBox.textContent = `Versi baru "${label}" berhasil disimpan.`;
        } catch (err) {
            alertBox.textContent = `Gagal menyimpan versi: ${err.message}`;
        }
    });

    function renderDocList() {
        if (!regulations.length) {
            docList.innerHTML = '<p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Belum ada dokumen.</p>';
            return;
        }
        docList.innerHTML = regulations.map((r) => `
            <div class="tt-doc-item bg-slate-50/80 dark:bg-[#26231F]/60 ${r.slug === selectedSlug ? 'active' : ''}" data-slug="${escapeHtml(r.slug)}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="${TT_UI.badge}">${escapeHtml(r.status)}</span>
                    <span class="text-[11px] text-slate-500 dark:text-[#9E9587]">${escapeHtml(r.current_version?.version_label || 'v1.0')}</span>
                </div>
                <div class="font-bold text-[13.5px] mt-1.5 text-slate-900 dark:text-[#F3EFE6]">${escapeHtml(r.title)}</div>
                <div class="text-[11.5px] text-slate-500 dark:text-[#9E9587]">${escapeHtml(r.code || r.slug)}</div>
            </div>
        `).join('');

        docList.querySelectorAll('.tt-doc-item').forEach((el) => {
            el.addEventListener('click', () => selectRegulation(el.dataset.slug));
        });
    }

    async function selectRegulation(slug) {
        selectedSlug = slug;
        renderDocList();

        const doc = regulations.find((r) => r.slug === slug);
        if (!doc) {
            selectedTitle.textContent = 'Pilih dokumen';
            selectedMeta.textContent = '—';
            selectedLinks.innerHTML = '';
            btnDeleteDraft.disabled = true;
            amendmentsContainer.innerHTML = '';
            draftContent = normalizeContent({});
            renderBuilder();
            return;
        }

        selectedTitle.textContent = doc.title;
        selectedMeta.textContent = `${doc.code || doc.slug} • Status: ${doc.status} • Versi: ${doc.current_version?.version_label || '-'}`;
        transitionStatus.value = doc.status;
        btnDeleteDraft.disabled = doc.status !== 'draft';
        selectedLinks.innerHTML = `
            <a class="${TT_UI.btnSm}" href="/warga/tata-tertib/${encodeURIComponent(doc.slug)}">Baca Naskah</a>
            <a class="${TT_UI.btnSm}" href="/warga/tata-tertib/${encodeURIComponent(doc.slug)}/diskusi">Diskusi</a>
        `;

        try {
            const [detailRes, amdRes] = await Promise.all([
                apiFetch(`/regulations/${encodeURIComponent(slug)}`),
                apiFetch(`/regulations/${encodeURIComponent(slug)}/amendments`),
            ]);
            const fullDoc = detailRes.data || doc;
            const verJson = fullDoc.current_version?.content_json || fullDoc.currentVersion?.content_json || {};
            draftContent = normalizeContent(verJson);
            renderBuilder();

            const items = amdRes.data || [];
            if (!items.length) {
                amendmentsContainer.innerHTML = '<p class="text-xs text-slate-500 dark:text-[#B5ADA0]">Belum ada usulan pasal untuk dokumen ini.</p>';
                return;
            }
            amendmentsContainer.innerHTML = items.map((a) => `
                <div class="tt-amd-box bg-slate-50/80 dark:bg-[#26231F]/60" data-id="${a.id}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="text-[13px] text-slate-900 dark:text-[#F3EFE6]">${escapeHtml(a.target_path)}</strong>
                        <span class="${TT_UI.badge}">${escapeHtml(a.status)}</span>
                    </div>
                    <div class="text-[13px] mt-1.5 text-slate-800 dark:text-[#EAE4D7]">${escapeHtml(a.proposed_text)}</div>
                    <div class="text-xs text-slate-500 dark:text-[#9E9587] mt-1">
                        Alasan: ${escapeHtml(a.rationale)} • Suara: 👍 ${Number(a.endorse_count || 0)} / 👎 ${Number(a.oppose_count || 0)}
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <button type="button" class="${TT_UI.btnSm}" data-review="accepted">Terima</button>
                        <button type="button" class="${TT_UI.btnSm}" data-review="partial">Sebagian</button>
                        <button type="button" class="${TT_UI.btnSm}" data-review="adopted_in_meeting">Adopsi Rapat</button>
                        <button type="button" class="${TT_UI.btnDanger}" data-review="rejected">Tolak</button>
                    </div>
                </div>
            `).join('');

            amendmentsContainer.querySelectorAll('.tt-amd-box button[data-review]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.closest('.tt-amd-box').dataset.id;
                    try {
                        await apiFetch(`/regulations/amendments/${id}/review`, {
                            method: 'PATCH',
                            body: JSON.stringify({ status: btn.dataset.review }),
                        });
                        await selectRegulation(selectedSlug);
                    } catch (err) {
                        alertBox.textContent = err.message;
                    }
                });
            });
        } catch (err) {
            amendmentsContainer.innerHTML = `<p class="text-xs text-rose-700 dark:text-rose-300">${escapeHtml(err.message)}</p>`;
        }
    }

    async function loadDocs() {
        if (!getToken()) {
            window.location.href = '/';
            return;
        }
        try {
            const res = await apiFetch('/regulations');
            regulations = res.data || [];
            alertBox.textContent = `Terhubung ke /api/v1/regulations (${regulations.length} dokumen).`;
            renderDocList();
            if (regulations.length) {
                const exists = regulations.some((r) => r.slug === selectedSlug);
                await selectRegulation(exists ? selectedSlug : regulations[0].slug);
            } else {
                selectedSlug = null;
                await selectRegulation(null);
            }
        } catch (err) {
            alertBox.textContent = `Gagal memuat dokumen: ${err.message}`;
        }
    }

    document.getElementById('btnTransition').addEventListener('click', async () => {
        if (!selectedSlug) return;
        try {
            await apiFetch(`/regulations/${encodeURIComponent(selectedSlug)}/transition`, {
                method: 'POST',
                body: JSON.stringify({ status: transitionStatus.value }),
            });
            await loadDocs();
        } catch (err) {
            alertBox.textContent = err.message;
        }
    });

    btnDeleteDraft.addEventListener('click', async () => {
        if (!selectedSlug) return;
        const doc = regulations.find((r) => r.slug === selectedSlug);
        if (!doc || doc.status !== 'draft') return;

        const ok = window.confirm(
            `Hapus draf "${doc.title}" (${doc.slug})?\nTindakan ini melakukan soft delete, menutup diskusi terkait, dan mencatat audit log.`
        );
        if (!ok) return;

        try {
            const res = await apiFetch(`/regulations/${encodeURIComponent(selectedSlug)}`, {
                method: 'DELETE',
            });
            selectedSlug = null;
            await loadDocs();
            alertBox.textContent = res.message || 'Draf berhasil dihapus.';
        } catch (err) {
            alertBox.textContent = `Gagal menghapus draf: ${err.message}`;
        }
    });

    document.getElementById('createDocForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        let parsedJson;
        try {
            parsedJson = JSON.parse(String(fd.get('content_json') || '{}'));
        } catch (_) {
            alertBox.textContent = 'Format content_json tidak valid.';
            return;
        }
        try {
            const created = await apiFetch('/regulations', {
                method: 'POST',
                body: JSON.stringify({
                    title: fd.get('title'),
                    code: fd.get('code') || null,
                    category: fd.get('category'),
                    summary: fd.get('summary') || null,
                    content_json: parsedJson,
                }),
            });
            selectedSlug = created.data?.slug || selectedSlug;
            e.target.reset();
            await loadDocs();
        } catch (err) {
            alertBox.textContent = err.message;
        }
    });

    document.getElementById('mergeForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!selectedSlug) return;
        const label = document.getElementById('mergeLabel').value.trim();
        if (!label) return;
        try {
            await apiFetch(`/regulations/${encodeURIComponent(selectedSlug)}/amendments/merge-draft`, {
                method: 'POST',
                body: JSON.stringify({ version_label: label }),
            });
            document.getElementById('mergeLabel').value = '';
            await loadDocs();
        } catch (err) {
            alertBox.textContent = err.message;
        }
    });

    loadDocs();
</script>
@endpush