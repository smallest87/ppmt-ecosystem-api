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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $docTitle }} — PPMT</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        :root {
            --paper: #ffffff;
            --canvas: #f3f4f6;
            --ink: #111827;
            --muted: #4b5563;
            --line: #d1d5db;
            --accent: #1f2937;
            --badge-bg: #fef3c7;
            --badge-ink: #92400e;
            --font-legal: "Times New Roman", Times, Georgia, serif;
            --font-ui: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--canvas);
            color: var(--ink);
            font-family: var(--font-ui);
            line-height: 1.5;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .status-pill {
            font-size: 12px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            background: var(--badge-bg);
            color: var(--badge-ink);
            border: 1px solid #fcd34d;
        }

        .topbar-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            font-family: var(--font-ui);
            font-size: 13px;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 6px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .shell {
            max-width: 1240px;
            margin: 20px auto;
            padding: 0 16px 48px;
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .toc-card {
            position: sticky;
            top: 68px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px;
            max-height: calc(100vh - 88px);
            overflow-y: auto;
        }

        .toc-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted);
            margin: 0 0 10px;
            font-weight: 700;
        }

        .toc-list {
            list-style: none;
            margin: 0;
            padding: 0;
            font-size: 13px;
        }

        .toc-bab {
            font-weight: 700;
            margin-top: 10px;
            color: var(--ink);
        }

        .toc-link {
            display: block;
            padding: 3px 0 3px 10px;
            color: var(--muted);
            text-decoration: none;
            border-left: 2px solid transparent;
        }

        .toc-link:hover {
            color: var(--ink);
            border-left-color: var(--accent);
        }

        .naskah-uu {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 4px;
            padding: 44px 56px;
            font-family: var(--font-legal);
            font-size: 12pt;
            line-height: 1.65;
            color: #000;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .05);
        }

        .uu-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .uu-header .doc-kind {
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            margin: 0;
        }

        .uu-header .doc-meta {
            margin: 6px 0 14px;
            font-weight: 700;
        }

        .uu-header .doc-about {
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 auto;
            max-width: 580px;
        }

        .doc-note-strip {
            margin: 0 0 22px;
            padding: 10px 14px;
            border: 1px dashed #9ca3af;
            background: #f9fafb;
            font-family: var(--font-ui);
            font-size: 12.5px;
            color: #374151;
        }

        .uu-bab {
            text-align: center;
            margin: 30px 0 14px;
            scroll-margin-top: 76px;
        }

        .uu-bab .bab-no {
            font-weight: 700;
            margin: 0;
        }

        .uu-bab .bab-title {
            font-weight: 700;
            text-transform: uppercase;
            margin: 2px 0 0;
        }

        .pasal-block {
            margin: 0;
            padding: 18px 0 16px;
            border-top: 1px solid #e5e7eb;
            scroll-margin-top: 76px;
        }

        .uu-bab + .pasal-block {
            border-top: none;
            padding-top: 4px;
        }

        .pasal-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #e5e7eb;
        }

        .pasal-heading {
            text-align: center;
            font-weight: 700;
            margin: 0;
            font-size: 12pt;
        }

        .pasal-subtitle {
            text-align: center;
            font-weight: 700;
            margin: 0;
            font-size: 11.5pt;
        }

        .pasal-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
            font-family: var(--font-ui);
        }

        .pasal-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 9px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #1f2937;
            text-decoration: none;
        }

        .pasal-chip:hover {
            background: #eef2f7;
            border-color: #94a3b8;
        }

        .ayat-row, .huruf-row, .angka-row {
            display: grid;
            gap: 8px;
            text-align: justify;
            margin-bottom: 6px;
        }

        .ayat-row { grid-template-columns: 36px 1fr; }
        .huruf-row { grid-template-columns: 24px 1fr; margin-left: 36px; }
        .angka-row { grid-template-columns: 24px 1fr; margin-left: 60px; }

        .placeholder-ayat {
            color: #6b7280;
            font-style: italic;
        }

        .drawer-note {
            margin-top: 28px;
            padding: 14px 16px;
            border-left: 4px solid var(--accent);
            background: #f9fafb;
            font-family: var(--font-ui);
            font-size: 13px;
        }

        details.mobile-toc {
            display: none;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 10px 14px;
            margin: 12px 16px 0;
        }

        details.mobile-toc summary {
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }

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

        @media (max-width: 900px) {
            .shell { grid-template-columns: 1fr; margin-top: 12px; }
            .toc-card { display: none; }
            details.mobile-toc { display: block; }
            .naskah-uu { padding: 24px 18px; font-size: 11pt; }
            .huruf-row { margin-left: 20px; }
            .angka-row { margin-left: 38px; }
        }

        @media print {
            body { background: #fff; }
            .topbar, .shell > .toc-card, details.mobile-toc, .pasal-toolbar, .drawer-note, .ppmt-modal-backdrop {
                display: none !important;
            }
            .shell { display: block; max-width: none; margin: 0; padding: 0; }
            .naskah-uu { border: none; box-shadow: none; padding: 0; font-size: 12pt; }
            .pasal-block { border-top: none; padding: 14px 0 8px; break-inside: avoid; }
            .pasal-header { border-bottom: none; padding-bottom: 0; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-left">
            <a class="btn" href="{{ route('warga.tata-tertib.index') }}">Daftar Dokumen</a>
            <strong>{{ $docTitle }}</strong>
            <span class="status-pill">{{ $statusText }} ({{ $versionLabel }})</span>
        </div>
        <div class="topbar-actions">
            <a class="btn" href="#{{ $firstBabId }}">Daftar Pasal</a>
            <a class="btn" href="{{ route('warga.tata-tertib.diskusi', ['slug' => $regulation?->slug ?? $slug]) }}">
                Diskusi &amp; Usulan ({{ $amendmentsCount }})
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </header>

    @if (! empty($chapters))
        <details class="mobile-toc">
            <summary>Navigasi BAB &amp; Pasal</summary>
            <ul class="toc-list">
                @foreach ($chapters as $bIdx => $chapter)
                    @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                    <li class="toc-bab">
                        <a class="toc-link" style="padding-left:0;border:none;" href="#{{ $babAnchor }}">
                            {{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }} — {{ $chapter['title'] ?? '' }}
                        </a>
                    </li>
                    @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                        @php $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1); @endphp
                        <li>
                            <a class="toc-link" href="#{{ $pasalAnchor }}">
                                {{ $article['number'] ?? ('Pasal ' . ($pIdx + 1)) }} — {{ $article['title'] ?? '' }}
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </details>
    @endif

    <div class="shell">
        <aside class="toc-card" aria-label="Daftar Isi Peraturan">
            <p class="toc-title">Struktur Naskah</p>
            @if (! empty($chapters))
                <ul class="toc-list">
                    @foreach ($chapters as $bIdx => $chapter)
                        @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                        <li class="toc-bab">
                            <a class="toc-link" style="padding-left:0;border:none;" href="#{{ $babAnchor }}">
                                {{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }}
                            </a>
                        </li>
                        @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                            @php $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1); @endphp
                            <li>
                                <a class="toc-link" href="#{{ $pasalAnchor }}">
                                    {{ $article['number'] ?? ('Pasal ' . ($pIdx + 1)) }} — {{ $article['title'] ?? '' }}
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @else
                <p style="font-size:12.5px;color:var(--muted);margin:0;">Belum ada struktur bab/pasal.</p>
            @endif
        </aside>

        <main class="naskah-uu" id="naskah-top">
            <div class="uu-header">
                @if (! empty($docMeta['label_status']))
                    <p class="doc-kind">{{ $docMeta['label_status'] }}</p>
                @endif
                <p class="doc-meta">{{ $docCode }}</p>
                <p class="doc-about">
                    {{ $docTitle }}<br>
                    @if (! empty($docMeta['instansi_wilayah']))
                        <span style="font-weight:400;text-transform:none;">{{ $docMeta['instansi_wilayah'] }}</span>
                    @endif
                </p>
            </div>

            @if (! empty($docMeta['ringkasan_lampiran']))
                <div class="doc-note-strip">
                    {{ $docMeta['ringkasan_lampiran'] }}
                </div>
            @endif

            @if (! $regulation || empty($chapters))
                <div class="drawer-note">
                    Naskah untuk slug <code>{{ $slug }}</code> belum tersedia di database. Pastikan seeder sudah dijalankan.
                </div>
            @else
                @foreach ($chapters as $bIdx => $chapter)
                    @php $babAnchor = 'bab-' . ($bIdx + 1); @endphp
                    <section class="uu-bab" id="{{ $babAnchor }}">
                        <p class="bab-no">{{ $chapter['code'] ?? ('BAB ' . ($bIdx + 1)) }}</p>
                        <p class="bab-title">{{ $chapter['title'] ?? '' }}</p>
                    </section>

                    @foreach (($chapter['articles'] ?? []) as $pIdx => $article)
                        @php
                            $pasalAnchor = 'pasal-' . ($bIdx + 1) . '-' . ($pIdx + 1);
                            $pasalLabel = $article['number'] ?? ('Pasal ' . ($pIdx + 1));
                            $targetPath = $article['path'] ?? ('BAB.' . ($bIdx + 1) . '.PASAL.' . ($pIdx + 1));
                        @endphp
                        <article class="pasal-block" id="{{ $pasalAnchor }}" data-pasal-ref="{{ $targetPath }}">
                            <div class="pasal-header">
                                <h2 class="pasal-heading">{{ $pasalLabel }}</h2>
                                @if (! empty($article['title']))
                                    <p class="pasal-subtitle">{{ $article['title'] }}</p>
                                @endif
                                <div class="pasal-toolbar">
                                    <a class="pasal-chip" href="{{ route('warga.tata-tertib.diskusi', ['slug' => $regulation->slug]) }}?target={{ urlencode($targetPath) }}">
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
                                        <span class="placeholder-ayat">[Ayat kosong pada naskah sumber — dipertahankan untuk sinkronisasi penomoran]</span>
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

                <div class="drawer-note">
                    <strong>Versi Naskah:</strong> {{ $versionLabel }}
                    @if (! empty($version?->content_hash))
                        • SHA-256: <code>{{ substr($version->content_hash, 0, 16) }}…</code>
                    @endif
                </div>
            @endif
        </main>
    </div>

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
                    <button type="button" @click="modalOpen = false" class="btn">✕</button>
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

        (function () {
            function hasToken() {
                return Boolean(
                    localStorage.getItem('ppmt_token')
                    || localStorage.getItem('auth_token')
                    || localStorage.getItem('token')
                );
            }

            document.querySelectorAll('.topbar-actions a[href*="/diskusi"], .pasal-chip').forEach((link) => {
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
</body>
</html>