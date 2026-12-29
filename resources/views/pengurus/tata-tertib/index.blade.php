{{-- resources/views/pengurus/tata-tertib/index.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel Pengurus — Tata Tertib RT.05B RW.02</title>
    <style>
        :root {
            --bg: #f3f4f6;
            --card: #ffffff;
            --ink: #111827;
            --muted: #4b5563;
            --line: #d1d5db;
            --accent: #14532d;
            --accent-soft: #dcfce7;
            --warn-bg: #fef3c7;
            --warn-ink: #92400e;
            --danger: #991b1b;
            --danger-soft: #fee2e2;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--card);
            border-bottom: 1px solid var(--line);
            padding: 12px 16px;
        }
        .topbar-inner {
            max-width: 1260px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--ink);
            text-decoration: none;
            cursor: pointer;
        }
        .btn-sm {
            font-size: 12px;
            padding: 5px 9px;
            border-radius: 7px;
        }
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .btn-danger {
            background: var(--danger-soft);
            border-color: #fca5a5;
            color: var(--danger);
        }
        .btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .wrap {
            max-width: 1260px;
            margin: 20px auto;
            padding: 0 16px 64px;
        }
        .grid {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 16px;
            align-items: start;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 14px;
        }
        .guide-banner {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
        }
        .doc-item {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            background: #fafafa;
        }
        .doc-item.active {
            border-color: var(--accent);
            background: var(--accent-soft);
        }
        .badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--warn-bg);
            color: var(--warn-ink);
        }
        .field { margin-bottom: 10px; }
        .field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 4px;
        }
        .field input, .field select, .field textarea {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            background: #fff;
        }
        .row-inline {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .status-control-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }
        .status-select {
            width: 100%;
            height: 38px;
            padding: 8px 34px 8px 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5 7.5L10 12.5L15 7.5' stroke='%23374151' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
        }
        .status-select:focus {
            outline: 2px solid rgba(20, 83, 45, 0.25);
            border-color: var(--accent);
        }
        /* Builder Visual */
        .bab-box {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            background: #f8fafc;
        }
        .bab-head {
            display: grid;
            grid-template-columns: 120px minmax(0, 1fr) auto;
            gap: 8px;
            align-items: center;
            margin-bottom: 10px;
        }
        .pasal-box {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            margin: 8px 0 10px 10px;
            background: #fff;
        }
        .pasal-head {
            display: grid;
            grid-template-columns: 120px minmax(0, 1fr) auto;
            gap: 8px;
            align-items: center;
            margin-bottom: 8px;
        }
        .ayat-box {
            border-left: 3px solid #94a3b8;
            padding-left: 10px;
            margin: 8px 0;
        }
        .ayat-head {
            display: grid;
            grid-template-columns: 78px minmax(0, 1fr) auto auto;
            gap: 6px;
            align-items: center;
        }
        .item-row {
            display: grid;
            grid-template-columns: 72px minmax(0, 1fr) auto;
            gap: 6px;
            align-items: center;
            margin: 6px 0 0 18px;
        }
        .amd-box {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            background: #fafafa;
        }
        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            font-size: 13px;
            margin-bottom: 14px;
        }
        .mono-textarea {
            width: 100%;
            min-height: 240px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
        }
        @media (max-width: 960px) {
            .grid { grid-template-columns: 1fr; }
            .bab-head, .pasal-head, .ayat-head, .item-row { grid-template-columns: 1fr; }
            .pasal-box { margin-left: 0; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div>
                <strong>Panel Pengurus — Tata Tertib &amp; Pra-Aturan</strong>
                <div style="font-size:12px;color:var(--muted);">RT.05B RW.02 Perumahan Pesona Mandiri</div>
            </div>
            <div class="row-inline">
                <a class="btn" href="{{ route('warga.tata-tertib.panduan') }}">Panduan &amp; FAQ</a>
                <a class="btn" href="{{ route('warga.tata-tertib.index') }}">Arsip Warga</a>
                <a class="btn" href="{{ route('pengurus.index') }}">Hub Pengurus</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <div id="statusAlert" class="alert">Memuat daftar peraturan dari <code>/api/v1/regulations</code>…</div>

        <section class="card guide-banner">
            <div>
                <strong style="font-size:14px;color:var(--accent);">Panduan Teknis &amp; FAQ Tata Tertib</strong>
                <div style="font-size:13px;color:var(--muted);">
                    Alur transisi status, moderasi amandemen, merge versi, aturan hapus draf, dan troubleshooting tersedia di halaman panduan terpisah.
                </div>
            </div>
            <a class="btn btn-primary" href="{{ route('warga.tata-tertib.panduan') }}">Buka Panduan &amp; FAQ</a>
        </section>

        <div class="grid">
            <div>
                <section class="card">
                    <h2 style="margin:0 0 10px;font-size:15px;">Dokumen Terdaftar</h2>
                    <div id="docList"></div>
                </section>

                <section class="card">
                    <h2 style="margin:0 0 10px;font-size:15px;">Buat Dokumen Baru</h2>
                    <form id="createDocForm">
                        <div class="field">
                            <label for="docTitle">Judul Dokumen</label>
                            <input id="docTitle" name="title" required placeholder="mis. Lampiran Tarif & Skema Iuran">
                        </div>
                        <div class="field">
                            <label for="docCode">Nomor Dokumen</label>
                            <input id="docCode" name="code" placeholder="02/LAMP-IURAN/RT05B/2027">
                        </div>
                        <div class="field">
                            <label for="docCategory">Kategori</label>
                            <select id="docCategory" name="category">
                                <option value="tata_tertib">Tata Tertib</option>
                                <option value="lampiran_iuran">Lampiran Iuran</option>
                                <option value="sk_keamanan">SK Keamanan</option>
                                <option value="pedoman">Pedoman</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="docSummary">Ringkasan</label>
                            <textarea id="docSummary" name="summary" rows="2"></textarea>
                        </div>
                        <div class="field">
                            <label for="docJson">Struktur <code>content_json</code></label>
                            <textarea id="docJson" name="content_json" rows="5">{"chapters":[{"code":"BAB I","title":"Ketentuan Umum","articles":[{"number":"Pasal 1","title":"Ruang Lingkup","paragraphs":[{"ayat":1,"text":"Ketentuan awal lampiran.","items":[]}]}]}]}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Draf Baru</button>
                    </form>
                </section>
            </div>

            <div>
                <section class="card" id="detailCard">
                    <div class="row-inline" style="justify-content:space-between;margin-bottom:10px;">
                        <div>
                            <h1 id="selectedTitle" style="margin:0;font-size:19px;">Pilih dokumen</h1>
                            <div id="selectedMeta" style="font-size:12.5px;color:var(--muted);">—</div>
                        </div>
                        <div class="row-inline" id="selectedLinks"></div>
                    </div>

                    <div class="status-control-row" style="margin-top:12px;">
                        <div style="flex:1;min-width:240px;">
                            <label for="transitionStatus" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">
                                Tahap / Status Dokumen
                            </label>
                            <select id="transitionStatus" class="status-select">
                                <option value="draft">Draft Internal (draft)</option>
                                <option value="in_review">Review Pengurus (in_review)</option>
                                <option value="public_consultation">Pembahasan Warga (public_consultation)</option>
                                <option value="deliberation">Musyawarah / Kunci (deliberation)</option>
                                <option value="published">Berlaku / Sah (published)</option>
                                <option value="archived">Arsip (archived)</option>
                            </select>
                        </div>
                        <button type="button" id="btnTransition" class="btn btn-primary" style="height:38px;">Ubah Status</button>
                        <button type="button" id="btnDeleteDraft" class="btn btn-danger" style="height:38px;" disabled>Hapus Draf</button>
                    </div>
                </section>

                {{-- Builder Visual Bab / Pasal / Ayat / Butir -> Snapshot Versi Baru --}}
                <section class="card" id="builderCard">
                    <div class="row-inline" style="justify-content:space-between;margin-bottom:10px;">
                        <div>
                            <h2 style="margin:0;font-size:16px;">Builder Naskah (Bab, Pasal, Ayat &amp; Butir)</h2>
                            <div style="font-size:12.5px;color:var(--muted);">
                                Setiap penyimpanan membuat snapshot versi baru (SHA-256) tanpa menimpa versi lama.
                            </div>
                        </div>
                        <div class="row-inline">
                            <button type="button" id="btnAddBab" class="btn btn-sm">+ Tambah Bab</button>
                            <button type="button" id="btnToggleJson" class="btn btn-sm">Mode Raw JSON</button>
                        </div>
                    </div>

                    <div id="builderVisual"></div>

                    <div id="builderRawWrap" style="display:none;margin-bottom:12px;">
                        <label for="builderRawJson" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">
                            JSON Naskah (<code>content_json</code>)
                        </label>
                        <textarea id="builderRawJson" class="mono-textarea"></textarea>
                        <div class="row-inline" style="margin-top:8px;">
                            <button type="button" id="btnApplyRawJson" class="btn btn-sm">Terapkan JSON ke Builder</button>
                        </div>
                    </div>

                    <form id="saveVersionForm" style="margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;">
                        <div class="row-inline" style="margin-bottom:10px;">
                            <div style="flex:1;min-width:200px;">
                                <label for="verLabel" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">
                                    Label Versi Baru
                                </label>
                                <input id="verLabel" required placeholder="mis. v1.1-revisi-pasal-4" style="width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:8px;font-size:13px;">
                            </div>
                            <div style="flex:2;min-width:240px;">
                                <label for="verNote" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">
                                    Catatan Perubahan (Changelog)
                                </label>
                                <input id="verNote" placeholder="mis. Menambah butir c pada Pasal 5 & merapikan BAB III" style="width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:8px;font-size:13px;">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Sebagai Versi Baru</button>
                    </form>
                </section>

                <section class="card">
                    <h2 style="margin:0 0 10px;font-size:16px;">Usulan Redaksi Pasal (Amendments)</h2>
                    <div id="amendmentsContainer"></div>

                    <form id="mergeForm" class="row-inline" style="margin-top:14px;padding-top:12px;border-top:1px solid #e5e7eb;">
                        <input type="text" id="mergeLabel" name="version_label" required placeholder="Label versi hasil merge (mis. v1.1-hasil-rapat)" style="flex:1;min-width:220px;padding:8px 10px;border:1px solid var(--line);border-radius:8px;font-size:13px;">
                        <button type="submit" class="btn btn-primary">Merge Usulan Diterima ke Versi Baru</button>
                    </form>
                </section>
            </div>
        </div>
    </main>

    <script>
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
            return localStorage.getItem('ppmt_token')
                || localStorage.getItem('auth_token')
                || localStorage.getItem('token')
                || '';
        }

        async function apiFetch(path, options = {}) {
            const token = getToken();
            const headers = Object.assign({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            }, options.headers || {});
            if (token) headers['Authorization'] = `Bearer ${token}`;

            const res = await fetch(`/api/v1${path}`, Object.assign({}, options, { headers }));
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
                builderVisual.innerHTML = '<p style="color:var(--muted);font-size:13px;">Belum ada bab. Klik <strong>+ Tambah Bab</strong> untuk mulai menyusun naskah.</p>';
            } else {
                builderVisual.innerHTML = chapters.map((ch, bi) => `
                    <div class="bab-box" data-bi="${bi}">
                        <div class="bab-head">
                            <input data-role="bab-code" value="${escapeHtml(ch.code)}" placeholder="BAB I">
                            <input data-role="bab-title" value="${escapeHtml(ch.title)}" placeholder="Judul Bab">
                            <div class="row-inline">
                                <button type="button" class="btn btn-sm" data-act="add-pasal">+ Pasal</button>
                                <button type="button" class="btn btn-sm btn-danger" data-act="del-bab">Hapus Bab</button>
                            </div>
                        </div>
                        ${(ch.articles || []).map((ar, ai) => `
                            <div class="pasal-box" data-ai="${ai}">
                                <div class="pasal-head">
                                    <input data-role="pasal-num" value="${escapeHtml(ar.number)}" placeholder="Pasal 1">
                                    <input data-role="pasal-title" value="${escapeHtml(ar.title)}" placeholder="Judul Pasal">
                                    <div class="row-inline">
                                        <button type="button" class="btn btn-sm" data-act="add-ayat">+ Ayat</button>
                                        <button type="button" class="btn btn-sm btn-danger" data-act="del-pasal">Hapus</button>
                                    </div>
                                </div>
                                ${(ar.paragraphs || []).map((p, pi) => `
                                    <div class="ayat-box" data-pi="${pi}">
                                        <div class="ayat-head">
                                            <input data-role="ayat-no" value="${escapeHtml(p.ayat)}" placeholder="1">
                                            <input data-role="ayat-text" value="${escapeHtml(p.text)}" placeholder="Isi ayat...">
                                            <label style="font-size:11.5px;display:flex;align-items:center;gap:4px;">
                                                <input type="checkbox" data-role="ayat-ph" ${p.is_placeholder ? 'checked' : ''}> Kosong
                                            </label>
                                            <div class="row-inline">
                                                <button type="button" class="btn btn-sm" data-act="add-item">+ Butir</button>
                                                <button type="button" class="btn btn-sm btn-danger" data-act="del-ayat">×</button>
                                            </div>
                                        </div>
                                        ${(p.items || []).map((it, ii) => `
                                            <div class="item-row" data-ii="${ii}">
                                                <input data-role="item-label" value="${escapeHtml(it.label)}" placeholder="a / 1">
                                                <input data-role="item-text" value="${escapeHtml(it.text)}" placeholder="Isi butir...">
                                                <button type="button" class="btn btn-sm btn-danger" data-act="del-item">×</button>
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

        // Sinkronisasi input builder ke draftContent
        builderVisual.addEventListener('input', (e) => {
            const target = e.target;
            const babEl = target.closest('.bab-box');
            if (!babEl) return;
            const bi = Number(babEl.dataset.bi);
            const ch = draftContent.chapters[bi];
            if (!ch) return;

            const role = target.dataset.role;
            if (role === 'bab-code') { ch.code = target.value; return; }
            if (role === 'bab-title') { ch.title = target.value; return; }

            const pasalEl = target.closest('.pasal-box');
            if (!pasalEl) return;
            const ai = Number(pasalEl.dataset.ai);
            const ar = ch.articles[ai];
            if (!ar) return;

            if (role === 'pasal-num') { ar.number = target.value; return; }
            if (role === 'pasal-title') { ar.title = target.value; return; }

            const ayatEl = target.closest('.ayat-box');
            if (!ayatEl) return;
            const pi = Number(ayatEl.dataset.pi);
            const p = ar.paragraphs[pi];
            if (!p) return;

            if (role === 'ayat-no') { p.ayat = target.value; return; }
            if (role === 'ayat-text') { p.text = target.value; return; }
            if (role === 'ayat-ph') { p.is_placeholder = target.checked; return; }

            const itemEl = target.closest('.item-row');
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
            const babEl = btn.closest('.bab-box');
            const bi = babEl ? Number(babEl.dataset.bi) : -1;
            const pasalEl = btn.closest('.pasal-box');
            const ai = pasalEl ? Number(pasalEl.dataset.ai) : -1;
            const ayatEl = btn.closest('.ayat-box');
            const pi = ayatEl ? Number(ayatEl.dataset.pi) : -1;
            const itemEl = btn.closest('.item-row');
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

            const payloadContent = rawMode ? normalizeContent(JSON.parse(builderRawJson.value)) : draftContent;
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
                docList.innerHTML = '<p style="color:var(--muted);font-size:13px;">Belum ada dokumen.</p>';
                return;
            }
            docList.innerHTML = regulations.map((r) => `
                <div class="doc-item ${r.slug === selectedSlug ? 'active' : ''}" data-slug="${escapeHtml(r.slug)}">
                    <div class="row-inline" style="justify-content:space-between;">
                        <span class="badge">${escapeHtml(r.status)}</span>
                        <span style="font-size:11px;color:var(--muted);">${escapeHtml(r.current_version?.version_label || 'v1.0')}</span>
                    </div>
                    <div style="font-weight:700;font-size:14px;margin-top:6px;">${escapeHtml(r.title)}</div>
                    <div style="font-size:12px;color:var(--muted);">${escapeHtml(r.code || r.slug)}</div>
                </div>
            `).join('');

            docList.querySelectorAll('.doc-item').forEach((el) => {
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
                <a class="btn" href="/warga/tata-tertib/${encodeURIComponent(doc.slug)}">Baca Naskah</a>
                <a class="btn" href="/warga/tata-tertib/${encodeURIComponent(doc.slug)}/diskusi">Diskusi</a>
            `;

            // Ambil detail penuh (termasuk current_version.content_json) + amendments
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
                    amendmentsContainer.innerHTML = '<p style="color:var(--muted);font-size:13px;">Belum ada usulan pasal untuk dokumen ini.</p>';
                    return;
                }
                amendmentsContainer.innerHTML = items.map((a) => `
                    <div class="amd-box" data-id="${a.id}">
                        <div class="row-inline" style="justify-content:space-between;">
                            <strong>${escapeHtml(a.target_path)}</strong>
                            <span class="badge">${escapeHtml(a.status)}</span>
                        </div>
                        <div style="font-size:13px;margin-top:6px;">${escapeHtml(a.proposed_text)}</div>
                        <div style="font-size:12px;color:var(--muted);margin-top:4px;">
                            Alasan: ${escapeHtml(a.rationale)} • Suara: 👍 ${Number(a.endorse_count || 0)} / 👎 ${Number(a.oppose_count || 0)}
                        </div>
                        <div class="row-inline" style="margin-top:8px;">
                            <button type="button" class="btn" data-review="accepted">Terima</button>
                            <button type="button" class="btn" data-review="partial">Sebagian</button>
                            <button type="button" class="btn" data-review="adopted_in_meeting">Adopsi Rapat</button>
                            <button type="button" class="btn" data-review="rejected">Tolak</button>
                        </div>
                    </div>
                `).join('');

                amendmentsContainer.querySelectorAll('.amd-box button[data-review]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const id = btn.closest('.amd-box').dataset.id;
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
                amendmentsContainer.innerHTML = `<p style="color:#991b1b;font-size:13px;">${escapeHtml(err.message)}</p>`;
            }
        }

        async function loadDocs() {
            if (!getToken()) {
                alertBox.textContent = 'Token API belum ditemukan di browser. Login terlebih dahulu untuk mengelola dokumen.';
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
</body>
</html>