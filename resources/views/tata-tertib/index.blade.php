{{-- resources/views/tata-tertib/index.blade.php --}}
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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tata Tertib &amp; Pra-Aturan — RT.05B RW.02 PPMT</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
            --info-bg: #e0f2fe;
            --info-ink: #075985;
            --arch-bg: #f3f4f6;
            --arch-ink: #374151;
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
            gap: 12px;
            align-items: center;
            justify-content: space-between;
        }
        .brand-sub { font-size: 12px; color: var(--muted); display: block; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--ink);
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .wrap { max-width: 1120px; margin: 20px auto; padding: 0 16px 56px; }
        .hero {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 18px;
        }
        .hero h1 { margin: 8px 0 6px; font-size: 22px; }
        .hero p { margin: 0; color: var(--muted); font-size: 14px; }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 16px 0;
            align-items: center;
            justify-content: space-between;
        }
        .filters { display: flex; flex-wrap: wrap; gap: 6px; }
        .chip {
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            cursor: pointer;
        }
        .chip.active { background: var(--accent); border-color: var(--accent); color: #fff; }
        .search {
            min-width: 220px;
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--card);
            font-size: 13px;
        }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .doc-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
        }
        .doc-top { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; justify-content: space-between; }
        .badge {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .b-published { background: var(--accent-soft); color: var(--accent); }
        .b-consult { background: var(--warn-bg); color: var(--warn-ink); }
        .b-review { background: var(--info-bg); color: var(--info-ink); }
        .b-archived { background: var(--arch-bg); color: var(--arch-ink); }
        .doc-code { font-size: 12px; color: var(--muted); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .doc-title { margin: 6px 0 4px; font-size: 17px; }
        .doc-summary { margin: 0; font-size: 13px; color: var(--muted); }
        .meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 12px;
            color: var(--muted);
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .card-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .notice {
            margin-top: 18px;
            background: #fff;
            border-left: 4px solid var(--accent);
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 13px;
            color: var(--muted);
        }
        /* Gaya fallback modal login bila halaman tidak memakai utilitas Tailwind */
        .ppmt-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, .65);
            padding: 16px;
        }
        .ppmt-modal-panel {
            width: 100%;
            max-width: 440px;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .3);
            border: 1px solid var(--line);
        }
        .ppmt-modal-head {
            background: #18181b;
            color: #fff;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .ppmt-modal-body { padding: 20px; }
        .ppmt-field { margin-bottom: 12px; }
        .ppmt-field label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px; }
        .ppmt-field input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--line);
            border-radius: 10px;
            font-size: 13px;
        }
        .ppmt-alert {
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 12px;
            margin-bottom: 12px;
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }
        .ppmt-alert.ok { border-color: #bbf7d0; background: #f0fdf4; color: #166534; }
        [x-cloak] { display: none !important; }
        @media (max-width: 780px) {
            .grid { grid-template-columns: 1fr; }
            .search { width: 100%; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div>
                <strong>JDIH / Arsip Tata Tertib</strong>
                <span class="brand-sub">RT.05B RW.02 Perumahan Pesona Mandiri, Desa Jeru, Turen</span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a class="btn" href="/pemilihan/tata-tertib">Tata Tertib Pemilihan</a>
                <a class="btn btn-primary" href="/pengurus/tata-tertib">Panel Pengurus</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <section class="hero">
            <a class="btn" href="{{ route('warga.tata-tertib.panduan') }}">Panduan &amp; FAQ</a>
            <h1>Dokumen Tata Tertib &amp; Pra-Aturan Lingkungan</h1>
            <p>
                Pusat naskah peraturan resmi yang berlaku serta rancangan pra-aturan yang sedang dibahas bersama pengurus dan warga.
                Pengajuan diskusi dan usulan pasal memerlukan akun warga terverifikasi.
            </p>
        </section>

        <div class="toolbar">
            <div class="filters" role="tablist" aria-label="Filter status dokumen">
                <button type="button" class="chip active" data-filter="all">Semua</button>
                <button type="button" class="chip" data-filter="published">Berlaku</button>
                <button type="button" class="chip" data-filter="public_consultation">Pembahasan Warga</button>
                <button type="button" class="chip" data-filter="in_review">Review Pengurus</button>
                <button type="button" class="chip" data-filter="archived">Arsip</button>
            </div>
            <input type="search" id="docSearch" class="search" placeholder="Cari nomor, judul, atau pasal...">
        </div>

        <section class="grid" id="docGrid"></section>

        <div class="notice" id="integrationNotice">
            Menampilkan daftar peraturan RT.05B RW.02.
        </div>
    </main>

    {{-- Modal Login Warga (ppmtSharedLoginModal) --}}
    <div x-data="ppmtSharedLoginModal()"
         x-init="init()"
         @open-warga-modal.window="handleOpenEvent($event.detail)"
         @keydown.escape.window="modalOpen = false">
        <div x-show="modalOpen" x-cloak class="ppmt-modal-backdrop">
            <div @click.away="modalOpen = false" class="ppmt-modal-panel">
                <div class="ppmt-modal-head">
                    <div>
                        <strong x-text="modalMode === 'login' ? 'Masuk ke Portal Warga' : 'Pemulihan Kata Sandi'"></strong>
                        <div style="font-size:11px;color:#fbbf24;">Perumahan Pesona Mandiri Turen</div>
                    </div>
                    <button type="button" @click="modalOpen = false" class="btn btn-sm">✕</button>
                </div>
                <div class="ppmt-modal-body">
                    <div x-show="alertMessage"
                         :class="alertType === 'error' ? 'ppmt-alert' : 'ppmt-alert ok'"
                         x-text="alertMessage"></div>

                    <div x-show="modalMode === 'login'">
                        <form @submit.prevent="submitLogin()">
                            <div class="ppmt-field">
                                <label>Nomor WhatsApp atau Username</label>
                                <input type="text" x-model="loginForm.login_id" required placeholder="0812xxxxxxxx atau username">
                            </div>
                            <div class="ppmt-field">
                                <label>Kata Sandi</label>
                                <input type="password" x-model="loginForm.password" required placeholder="••••••••">
                            </div>
                            <button type="submit" :disabled="submitting" class="btn btn-primary" style="width:100%;justify-content:center;">
                                <span x-show="!submitting">Masuk</span>
                                <span x-show="submitting">Memverifikasi...</span>
                            </button>
                        </form>
                        <div style="margin-top:12px;display:flex;justify-content:space-between;font-size:12px;">
                            <button type="button" @click="switchToForgot()" style="background:none;border:none;color:#14532d;font-weight:700;cursor:pointer;">Lupa kata sandi?</button>
                            <a href="/register" style="color:#14532d;font-weight:700;text-decoration:none;">Daftar akun warga</a>
                        </div>
                    </div>

                    <div x-show="modalMode === 'forgot'">
                        <form x-show="recoveryStep === 1" @submit.prevent="submitForgotPassword()">
                            <div class="ppmt-field">
                                <label>Nomor WhatsApp atau Username *</label>
                                <input type="text" x-model="recoveryForm.login_id" required>
                            </div>
                            <div class="ppmt-field">
                                <label>Kode Kavling *</label>
                                <input type="text" x-model="recoveryForm.unit_code" required placeholder="Contoh: C-21">
                            </div>
                            <button type="submit" :disabled="submitting" class="btn btn-primary" style="width:100%;justify-content:center;">Kirim Permintaan Pemulihan</button>
                        </form>
                        <form x-show="recoveryStep === 2" @submit.prevent="submitResetPassword()">
                            <div class="ppmt-field">
                                <label>Kode Pemulihan 6-Digit *</label>
                                <input type="text" x-model="recoveryForm.recovery_code" maxlength="6" required>
                            </div>
                            <div class="ppmt-field">
                                <label>Kata Sandi Baru *</label>
                                <input type="password" x-model="recoveryForm.password" minlength="8" required>
                            </div>
                            <div class="ppmt-field">
                                <label>Ulangi Kata Sandi Baru *</label>
                                <input type="password" x-model="recoveryForm.password_confirmation" minlength="8" required>
                            </div>
                            <button type="submit" :disabled="submitting" class="btn btn-primary" style="width:100%;justify-content:center;">Simpan Sandi Baru &amp; Masuk</button>
                        </form>
                        <div style="margin-top:12px;text-align:center;">
                            <button type="button" @click="modalMode = 'login'; alertMessage = ''" style="background:none;border:none;font-size:12px;cursor:pointer;">&larr; Kembali ke Masuk</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function ppmtSharedLoginModal() {
            return {
                modalOpen: false,
                modalMode: 'login',
                recoveryStep: 1,
                submitting: false,
                alertMessage: '',
                alertType: 'success',
                loginForm: { login_id: '', password: '' },
                recoveryForm: { login_id: '', unit_code: '', recovery_code: '', password: '', password_confirmation: '' },
                init() {
                    const params = new URLSearchParams(window.location.search);
                    if (params.get('login') === '1' && !localStorage.getItem('ppmt_token')) {
                        this.openModal('login');
                    }
                },
                handleOpenEvent(detail) {
                    if (detail === 'register') { window.location.href = '/register'; return; }
                    this.openModal('login');
                },
                openModal(mode = 'login') {
                    this.modalMode = mode;
                    this.recoveryStep = 1;
                    this.alertMessage = '';
                    this.modalOpen = true;
                },
                switchToForgot() {
                    this.modalMode = 'forgot';
                    this.recoveryStep = 1;
                    this.recoveryForm.login_id = this.loginForm.login_id || '';
                    this.alertMessage = '';
                },
                completeAuth(token) {
                    sessionStorage.removeItem('ppmt_is_impersonated');
                    sessionStorage.removeItem('ppmt_impersonated_name');
                    sessionStorage.removeItem('ppmt_admin_restore_token');
                    sessionStorage.removeItem('ppmt_nav_profile');
                    localStorage.setItem('ppmt_token', token);
                    const intended = localStorage.getItem('ppmt_intended_url');
                    localStorage.removeItem('ppmt_intended_url');
                    if (intended && intended.startsWith('/') && !intended.startsWith('//')) {
                        try {
                            const url = new URL(intended, window.location.origin);
                            url.searchParams.delete('login');
                            const cleanSearch = url.searchParams.toString();
                            const target = url.pathname + (cleanSearch ? '?' + cleanSearch : '');
                            if (target !== (window.location.pathname + window.location.search)) {
                                window.location.href = target;
                                return;
                            }
                        } catch (e) {}
                    }
                    window.location.reload();
                },
                async submitLogin() {
                    this.submitting = true;
                    this.alertMessage = '';
                    try {
                        const res = await fetch('/api/v1/auth/login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(this.loginForm)
                        });
                        const json = await res.json();
                        if (!res.ok) { this.alertType = 'error'; this.alertMessage = json.message || 'Gagal masuk ke akun.'; return; }
                        this.completeAuth(json.token);
                    } catch (e) {
                        this.alertType = 'error';
                        this.alertMessage = 'Terjadi gangguan koneksi ke server.';
                    } finally { this.submitting = false; }
                },
                async submitForgotPassword() {
                    this.submitting = true;
                    this.alertMessage = '';
                    try {
                        const res = await fetch('/api/v1/auth/forgot-password', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ login_id: this.recoveryForm.login_id, unit_code: this.recoveryForm.unit_code })
                        });
                        const json = await res.json();
                        if (!res.ok) { this.alertType = 'error'; this.alertMessage = json.message || 'Gagal mengajukan pemulihan sandi.'; return; }
                        this.alertType = 'success';
                        this.alertMessage = json.message;
                        this.recoveryStep = 2;
                    } catch (e) {
                        this.alertType = 'error';
                        this.alertMessage = 'Terjadi gangguan koneksi ke server.';
                    } finally { this.submitting = false; }
                },
                async submitResetPassword() {
                    this.submitting = true;
                    this.alertMessage = '';
                    try {
                        const res = await fetch('/api/v1/auth/reset-password', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(this.recoveryForm)
                        });
                        const json = await res.json();
                        if (!res.ok) { this.alertType = 'error'; this.alertMessage = json.message || 'Kode pemulihan salah atau sudah kedaluwarsa.'; return; }
                        this.completeAuth(json.token);
                    } catch (e) {
                        this.alertType = 'error';
                        this.alertMessage = 'Terjadi gangguan koneksi ke server.';
                    } finally { this.submitting = false; }
                }
            };
        }

        const INITIAL_REGULATIONS = @json($initialList);
        const docGrid = document.getElementById('docGrid');
        const chips = document.querySelectorAll('.chip');
        const search = document.getElementById('docSearch');
        const notice = document.getElementById('integrationNotice');

        let activeStatus = 'all';
        let regulationsCache = Array.isArray(INITIAL_REGULATIONS) ? INITIAL_REGULATIONS : [];

        const STATUS_META = {
            published: { label: 'Berlaku', cls: 'b-published' },
            public_consultation: { label: 'Pembahasan Warga', cls: 'b-consult' },
            deliberation: { label: 'Musyawarah / Kunci', cls: 'b-review' },
            in_review: { label: 'Review Pengurus', cls: 'b-review' },
            draft: { label: 'Draft Internal', cls: 'b-archived' },
            archived: { label: 'Arsip', cls: 'b-archived' },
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

        function renderRegulations(items) {
            const q = (search.value || '').trim().toLowerCase();
            const filtered = items.filter((item) => {
                const matchStatus = activeStatus === 'all' || item.status === activeStatus;
                const hay = `${item.code ?? ''} ${item.title ?? ''} ${item.summary ?? ''} ${item.slug ?? ''}`.toLowerCase();
                return matchStatus && (!q || hay.includes(q));
            });

            if (!filtered.length) {
                docGrid.innerHTML = `
                    <article class="doc-card" style="grid-column:1/-1;">
                        <p class="doc-summary">Tidak ada dokumen tata tertib yang cocok dengan filter saat ini.</p>
                    </article>`;
                return;
            }

            docGrid.innerHTML = filtered.map((item) => {
                const meta = STATUS_META[item.status] || { label: item.status || 'Draft', cls: 'b-archived' };
                const currentVer = item.current_version || item.currentVersion || {};
                const versionLabel = currentVer.version_label || 'v1.0-draft';
                const slug = encodeURIComponent(item.slug);
                const discussHref = `/warga/tata-tertib/${slug}/diskusi`;
                const canDiscuss = ['public_consultation', 'deliberation', 'in_review', 'draft'].includes(item.status);

                return `
                    <article class="doc-card">
                        <div>
                            <div class="doc-top">
                                <span class="badge ${meta.cls}">${escapeHtml(meta.label)}</span>
                                <span class="doc-code">${escapeHtml(item.code || item.slug)}</span>
                            </div>
                            <h2 class="doc-title">${escapeHtml(item.title)}</h2>
                            <p class="doc-summary">${escapeHtml(item.summary || 'Dokumen peraturan lingkungan RT.05B RW.02.')}</p>
                        </div>
                        <div>
                            <div class="meta-row">
                                <span>Versi: <strong>${escapeHtml(versionLabel)}</strong></span>
                                <span>Usulan pasal: <strong>${Number(item.amendments_count || 0)}</strong></span>
                                <span>Diskusi: <strong>${Number(item.discussions_count || 0)}</strong></span>
                            </div>
                            <div class="card-actions" style="margin-top:12px;">
                                <a class="btn btn-primary" href="/warga/tata-tertib/${slug}">Baca Naskah</a>
                                ${canDiscuss ? `<a class="btn js-discuss-link" href="${discussHref}">Diskusi &amp; Usulan</a>` : ''}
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
                chips.forEach((c) => c.classList.remove('active'));
                chip.classList.add('active');
                activeStatus = chip.dataset.filter;
                renderRegulations(regulationsCache);
            });
        });

        search.addEventListener('input', () => renderRegulations(regulationsCache));
        loadRegulations();
    </script>
</body>
</html>