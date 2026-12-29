@php
    $slug = $slug ?? request()->route('slug') ?? 'tata-tertib-lingkungan-rt-05b-rw-02';
    $docTitle = $regulation?->title ?? 'Tata Tertib Lingkungan RT 05B RW 02';
    $docStatus = $regulation?->status ?? 'deliberation';
    $targetFromQuery = (string) request()->query('target', 'GENERAL');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diskusi &amp; Usulan Pasal — {{ $docTitle }}</title>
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
            max-width: 1120px;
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
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .wrap {
            max-width: 1120px;
            margin: 20px auto;
            padding: 0 16px 56px;
        }
        .head-card, .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 16px;
        }
        .grid {
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            gap: 16px;
            align-items: start;
        }
        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .tab-btn {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: var(--card);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .tab-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .field {
            margin-bottom: 12px;
        }
        .field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--muted);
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
        .item-box {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            background: #fafafa;
        }
        .meta {
            font-size: 12px;
            color: var(--muted);
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 6px;
        }
        .badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--warn-bg);
            color: var(--warn-ink);
        }
        .comment-item {
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            margin-top: 8px;
            font-size: 13px;
        }
        .alert {
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
            border: 1px solid var(--line);
            background: #f9fafb;
        }
        .vote-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
        }
        @media (max-width: 880px) {
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div>
                <strong>Diskusi &amp; Usulan Pasal</strong>
                <div style="font-size:12px;color:var(--muted);">{{ $docTitle }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a class="btn" href="{{ route('warga.tata-tertib.show', ['slug' => $slug]) }}">Kembali ke Naskah</a>
                <a class="btn" href="{{ route('warga.tata-tertib.index') }}">Arsip</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <section class="head-card">
            <div class="meta">
                <span class="badge" id="statusBadge">{{ strtoupper($docStatus) }}</span>
                <span>Slug: <code>{{ $slug }}</code></span>
                <span>Target awal: <code id="activeTargetLabel">{{ $targetFromQuery }}</code></span>
            </div>
            <div id="statusAlert" class="alert">Memuat data diskusi &amp; usulan dari API…</div>
        </section>

        <div class="tabs">
            <button type="button" class="tab-btn active" data-tab="discussions">Utas Diskusi</button>
            <button type="button" class="tab-btn" data-tab="amendments">Usulan Redaksi Pasal</button>
        </div>

        <div class="grid">
            <section class="card" id="listPanel">
                <div id="discussionsList"></div>
                <div id="amendmentsList" style="display:none;"></div>
            </section>

            <aside class="card">
                <form id="discussionForm">
                    <h2 style="margin:0 0 10px;font-size:16px;">Buka Utas Diskusi Baru</h2>
                    <div class="field">
                        <label for="discTarget">Target Pasal / Path</label>
                        <input id="discTarget" name="target_path" value="{{ $targetFromQuery }}" placeholder="mis. BAB.I.PASAL.1.AYAT.2 atau GENERAL">
                    </div>
                    <div class="field">
                        <label for="discStance">Sikap / Kategori</label>
                        <select id="discStance" name="stance">
                            <option value="suggestion">Saran</option>
                            <option value="question">Pertanyaan</option>
                            <option value="support">Dukungan</option>
                            <option value="objection">Keberatan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="discVisibility">Visibilitas</label>
                        <select id="discVisibility" name="visibility">
                            <option value="residents">Warga &amp; Pengurus</option>
                            <option value="pengurus_only">Internal Pengurus</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="discTitle">Judul Singkat (opsional)</label>
                        <input id="discTitle" name="title" placeholder="Ringkasan topik">
                    </div>
                    <div class="field">
                        <label for="discBody">Isi Komentar</label>
                        <textarea id="discBody" name="body" rows="4" required placeholder="Tuliskan masukan konstruktif..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Kirim Diskusi</button>
                </form>

                <form id="amendmentForm" style="display:none;">
                    <h2 style="margin:0 0 10px;font-size:16px;">Ajukan Usulan Redaksi</h2>
                    <div class="field">
                        <label for="amdTarget">Target Path Pasal/Ayat</label>
                        <input id="amdTarget" name="target_path" value="{{ $targetFromQuery }}" required placeholder="BAB.II.PASAL.5.AYAT.1">
                    </div>
                    <div class="field">
                        <label for="amdType">Jenis Perubahan</label>
                        <select id="amdType" name="change_type">
                            <option value="edit">Perubahan Redaksi (edit)</option>
                            <option value="clarification">Klarifikasi (clarification)</option>
                            <option value="insert">Penambahan (insert)</option>
                            <option value="delete">Penghapusan (delete)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="amdOriginal">Teks Asli (opsional)</label>
                        <textarea id="amdOriginal" name="original_text" rows="2"></textarea>
                    </div>
                    <div class="field">
                        <label for="amdProposed">Teks Usulan Baru</label>
                        <textarea id="amdProposed" name="proposed_text" rows="3" required></textarea>
                    </div>
                    <div class="field">
                        <label for="amdRationale">Alasan / Pertimbangan</label>
                        <textarea id="amdRationale" name="rationale" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Kirim Usulan Pasal</button>
                </form>
            </aside>
        </div>
    </main>

    <script>
        const slug = @json($slug);
        const alertBox = document.getElementById('statusAlert');
        const discussionsList = document.getElementById('discussionsList');
        const amendmentsList = document.getElementById('amendmentsList');
        const discussionForm = document.getElementById('discussionForm');
        const amendmentForm = document.getElementById('amendmentForm');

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
            if (!res.ok) {
                throw new Error(data.message || `HTTP ${res.status}`);
            }
            return data;
        }

        function renderDiscussions(items) {
            if (!items.length) {
                discussionsList.innerHTML = '<p style="color:var(--muted);">Belum ada utas diskusi.</p>';
                return;
            }
            discussionsList.innerHTML = items.map((d) => `
                <article class="item-box">
                    <div class="meta">
                        <span class="badge">${escapeHtml(d.visibility || 'residents')}</span>
                        <code>${escapeHtml(d.target_path || 'GENERAL')}</code>
                        <span>oleh ${escapeHtml(d.creator?.name || 'Warga')}</span>
                    </div>
                    ${d.title ? `<h3 style="margin:4px 0 6px;font-size:15px;">${escapeHtml(d.title)}</h3>` : ''}
                    ${(d.comments || []).map((c) => `
                        <div class="comment-item">
                            <strong>${escapeHtml(c.author?.name || 'Warga')}</strong>
                            <span style="color:var(--muted);font-size:11px;">• ${escapeHtml(c.stance || 'suggestion')}</span>
                            <div>${escapeHtml(c.body)}</div>
                        </div>
                    `).join('')}
                    <form class="reply-form" data-discussion-id="${d.id}" style="margin-top:10px;display:flex;gap:8px;">
                        <input type="text" name="body" required placeholder="Balas utas ini..." style="flex:1;padding:7px 10px;border:1px solid var(--line);border-radius:8px;font-size:13px;">
                        <button type="submit" class="btn">Balas</button>
                    </form>
                </article>
            `).join('');

            discussionsList.querySelectorAll('.reply-form').forEach((form) => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const id = form.dataset.discussionId;
                    const body = form.querySelector('input[name="body"]').value.trim();
                    if (!body) return;
                    try {
                        await apiFetch(`/regulations/discussions/${id}/comments`, {
                            method: 'POST',
                            body: JSON.stringify({ body }),
                        });
                        form.reset();
                        await loadAll();
                    } catch (err) {
                        alertBox.textContent = err.message;
                    }
                });
            });
        }

        function renderAmendments(items) {
            if (!items.length) {
                amendmentsList.innerHTML = '<p style="color:var(--muted);">Belum ada usulan redaksi pasal.</p>';
                return;
            }
            amendmentsList.innerHTML = items.map((a) => `
                <article class="item-box">
                    <div class="meta">
                        <span class="badge">${escapeHtml(a.status)}</span>
                        <code>${escapeHtml(a.target_path)}</code>
                        <span>${escapeHtml(a.change_type)}</span>
                        <span>oleh ${escapeHtml(a.proposer?.name || 'Warga')}</span>
                    </div>
                    <div style="font-size:13px;"><strong>Usulan:</strong> ${escapeHtml(a.proposed_text)}</div>
                    <div style="font-size:12.5px;color:var(--muted);margin-top:4px;"><strong>Alasan:</strong> ${escapeHtml(a.rationale)}</div>
                    <div class="vote-row" data-amendment-id="${a.id}">
                        <button type="button" class="btn" data-vote="endorse">Dukung (${Number(a.endorse_count || 0)})</button>
                        <button type="button" class="btn" data-vote="neutral">Netral (${Number(a.neutral_count || 0)})</button>
                        <button type="button" class="btn" data-vote="oppose">Keberatan (${Number(a.oppose_count || 0)})</button>
                    </div>
                </article>
            `).join('');

            amendmentsList.querySelectorAll('.vote-row button').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.parentElement.dataset.amendmentId;
                    try {
                        await apiFetch(`/regulations/amendments/${id}/vote`, {
                            method: 'POST',
                            body: JSON.stringify({ vote: btn.dataset.vote }),
                        });
                        await loadAll();
                    } catch (err) {
                        alertBox.textContent = err.message;
                    }
                });
            });
        }

        async function loadAll() {
            if (!getToken()) {
                alertBox.textContent = 'Token API belum ditemukan di browser. Login terlebih dahulu agar diskusi & usulan tersinkronisasi.';
                return;
            }
            try {
                const [discRes, amdRes] = await Promise.all([
                    apiFetch(`/regulations/${encodeURIComponent(slug)}/discussions`),
                    apiFetch(`/regulations/${encodeURIComponent(slug)}/amendments`),
                ]);
                renderDiscussions(discRes.data || []);
                renderAmendments(amdRes.data || []);
                alertBox.textContent = `Sinkron: ${(discRes.data || []).length} utas diskusi, ${(amdRes.data || []).length} usulan pasal.`;
            } catch (err) {
                alertBox.textContent = `Gagal memuat API: ${err.message}`;
            }
        }

        document.querySelectorAll('.tab-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                const isAmd = btn.dataset.tab === 'amendments';
                discussionsList.style.display = isAmd ? 'none' : '';
                amendmentsList.style.display = isAmd ? '' : 'none';
                discussionForm.style.display = isAmd ? 'none' : '';
                amendmentForm.style.display = isAmd ? '' : 'none';
            });
        });

        discussionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(discussionForm);
            try {
                await apiFetch(`/regulations/${encodeURIComponent(slug)}/discussions`, {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd.entries())),
                });
                discussionForm.querySelector('textarea[name="body"]').value = '';
                await loadAll();
            } catch (err) {
                alertBox.textContent = err.message;
            }
        });

        amendmentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(amendmentForm);
            try {
                await apiFetch(`/regulations/${encodeURIComponent(slug)}/amendments`, {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd.entries())),
                });
                amendmentForm.reset();
                await loadAll();
            } catch (err) {
                alertBox.textContent = err.message;
            }
        });

        loadAll();
    </script>
</body>
</html>