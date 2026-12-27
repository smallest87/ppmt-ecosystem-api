<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet — Warga Pesona Mandiri</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --surface-2: #f8fafc;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;

            --hero-top: #064e3b;
            --hero-mid: #022c22;
            --hero-box: rgba(6, 78, 59, 0.72);
            --hero-border: rgba(16, 185, 129, 0.35);
            --accent: #047857;
            --accent-hover: #065f46;
            --amber: #f59e0b;
            --amber-text: #09090b;

            --badge-ok-bg: #d1fae5;
            --badge-ok-text: #065f46;
            --badge-warn-bg: #fef3c7;
            --badge-warn-text: #92400e;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #141210;
                --surface: #1d1b18;
                --surface-2: #26231f;
                --border: #38332c;
                --text: #f3efe6;
                --muted: #b5ada0;
                --badge-ok-bg: rgba(6, 78, 59, 0.7);
                --badge-ok-text: #a7f3d0;
                --badge-warn-bg: rgba(120, 53, 15, 0.55);
                --badge-warn-text: #fde68a;
            }
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            display: flex;
            justify-content: center;
        }

        .phone-shell {
            width: 100%;
            max-width: 440px;
            min-height: 100dvh;
            background: var(--bg);
            position: relative;
            padding-bottom: 96px;
        }

        .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }

        /* Header / Hero */
        .hero {
            background: linear-gradient(170deg, var(--hero-top) 0%, var(--hero-mid) 100%);
            color: #ffffff;
            padding: 16px 16px 18px;
            border-bottom-left-radius: 16px;
            border-bottom-right-radius: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }

        .hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid rgba(16, 185, 129, 0.25);
        }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--hero-box);
            border: 1px solid var(--hero-border);
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            color: #ecfdf5;
            text-decoration: none;
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(245, 158, 11, 0.2);
            border: 1px solid rgba(251, 191, 36, 0.45);
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            color: #fde68a;
            white-space: nowrap;
        }

        .help-btn {
            width: 28px;
            height: 28px;
            border-radius: 10px;
            border: 1px solid var(--hero-border);
            background: var(--hero-box);
            color: #ecfdf5;
            font-weight: 800;
            cursor: pointer;
            flex-shrink: 0;
        }

        .hero-main {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .balance-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.42rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .eye-btn {
            background: transparent;
            border: none;
            color: #a7f3d0;
            font-size: 0.95rem;
            cursor: pointer;
            padding: 2px 4px;
        }

        .points-line {
            margin-top: 6px;
            font-size: 0.78rem;
            color: #a7f3d0;
            font-weight: 600;
        }

        .pending-pill {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.18);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: #fde68a;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
        }

        .promo-line {
            margin-top: 10px;
            font-size: 0.76rem;
            color: #fef3c7;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
        }

        .hero-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 108px;
        }

        .hero-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid var(--hero-border);
            background: var(--hero-box);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .hero-btn.primary {
            background: var(--amber);
            border-color: var(--amber);
            color: var(--amber-text);
            font-weight: 800;
        }

        .quick-pills {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            margin-top: 14px;
            padding-bottom: 2px;
            scrollbar-width: none;
        }
        .quick-pills::-webkit-scrollbar { display: none; }

        .q-pill {
            flex: 0 0 auto;
            background: var(--hero-box);
            border: 1px solid var(--hero-border);
            color: #ecfdf5;
            border-radius: 12px;
            padding: 6px 11px;
            font-size: 0.74rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
        }
        .q-pill.active {
            background: var(--amber);
            border-color: var(--amber);
            color: var(--amber-text);
            font-weight: 800;
        }

        /* Konten */
        .body-wrap { padding: 14px; display: flex; flex-direction: column; gap: 14px; }

        .panel, .track-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .track-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .track-title { font-size: 0.84rem; font-weight: 800; }
        .track-meta { font-size: 0.7rem; color: var(--muted); margin-top: 2px; }

        .st-badge {
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 0.66rem;
            font-weight: 800;
            white-space: nowrap;
        }
        .st-submitted { background: #e2e8f0; color: #334155; }
        .st-held { background: #fef3c7; color: #92400e; }
        .st-verified { background: #d1fae5; color: #065f46; }
        .st-rejected { background: #ffe4e6; color: #9f1239; }

        .stepper {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
        }
        .step { text-align: center; padding-top: 2px; }
        .step-dot {
            width: 22px;
            height: 22px;
            margin: 0 auto 4px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            font-size: 0.68rem;
            font-weight: 800;
            border: 2px solid var(--border);
            background: var(--surface-2);
            color: var(--muted);
        }
        .step.done .step-dot { background: var(--accent); border-color: var(--accent); color: #fff; }
        .step.active .step-dot { background: var(--amber); border-color: var(--amber); color: var(--amber-text); }
        .step.skip .step-dot { border-style: dashed; opacity: 0.65; }
        .step.rejected .step-dot { background: #e11d48; border-color: #e11d48; color: #fff; }
        .step-label { font-size: 0.66rem; font-weight: 700; line-height: 1.15; }
        .step-sub { font-size: 0.6rem; color: var(--muted); margin-top: 2px; }

        /* Bagian Tagihan (?s=tagihan) */
        .bill-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .bill-head h2 { margin: 0; font-size: 0.96rem; font-weight: 800; }
        .bill-summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 12px;
        }
        .bill-stat {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px;
        }
        .bill-stat-label { font-size: 0.68rem; color: var(--muted); font-weight: 600; }
        .bill-stat-val { font-size: 0.98rem; font-weight: 800; margin-top: 2px; }
        .filter-row { display: flex; gap: 6px; margin-bottom: 10px; flex-wrap: wrap; }
        .chip-btn {
            border: 1px solid var(--border);
            background: var(--surface-2);
            color: var(--text);
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
        }
        .chip-btn.active {
            background: var(--hero-top);
            border-color: var(--hero-top);
            color: #ecfdf5;
        }
        .bill-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--surface-2);
            margin-bottom: 8px;
        }
        .bill-item:last-child { margin-bottom: 0; }
        .bill-title { font-size: 0.82rem; font-weight: 800; }
        .bill-sub { font-size: 0.7rem; color: var(--muted); margin-top: 2px; }
        .bill-right { text-align: right; flex-shrink: 0; }
        .bill-amount { font-size: 0.84rem; font-weight: 800; }
        .pay-btn {
            margin-top: 5px;
            padding: 5px 9px;
            border-radius: 8px;
            border: none;
            background: var(--amber);
            color: var(--amber-text);
            font-size: 0.68rem;
            font-weight: 800;
            cursor: pointer;
        }
        .pay-btn.paid {
            background: var(--badge-ok-bg);
            color: var(--badge-ok-text);
            cursor: default;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px 8px;
        }

        .menu-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 6px;
            background: transparent;
            border: none;
            color: var(--text);
            cursor: pointer;
            padding: 0;
            text-decoration: none;
        }

        .menu-icon-wrap {
            position: relative;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            display: grid;
            place-items: center;
            font-size: 1.2rem;
        }

        .menu-badge {
            position: absolute;
            bottom: -5px;
            padding: 1px 5px;
            border-radius: 999px;
            font-size: 0.56rem;
            font-weight: 800;
            white-space: nowrap;
        }
        .b-ok { background: var(--badge-ok-bg); color: var(--badge-ok-text); }
        .b-warn { background: var(--badge-warn-bg); color: var(--badge-warn-text); }

        .menu-label {
            font-size: 0.72rem;
            line-height: 1.2;
            font-weight: 600;
            color: var(--text);
            margin-top: 2px;
        }

        .social-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .social-card h3 { margin: 0 0 3px; font-size: 0.9rem; font-weight: 800; }
        .social-card p { margin: 0; font-size: 0.76rem; color: var(--muted); line-height: 1.35; }
        .social-btn {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--accent);
            border-radius: 10px;
            padding: 8px 11px;
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
        }

        .section-title { margin: 2px 0 8px; font-size: 0.92rem; font-weight: 800; }

        .promo-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .promo-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .promo-kicker { font-size: 0.68rem; color: var(--muted); font-weight: 600; }
        .promo-title { font-size: 0.84rem; font-weight: 800; margin-top: 2px; line-height: 1.25; }
        .promo-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            display: grid;
            place-items: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        /* Bottom Nav + QRIS */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 440px;
            background: var(--surface);
            border-top: 1px solid var(--border);
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            align-items: end;
            padding: 8px 6px 10px;
            z-index: 20;
        }

        .nav-btn {
            background: transparent;
            border: none;
            color: var(--muted);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            font-size: 0.68rem;
            font-weight: 600;
            cursor: pointer;
            padding: 2px 0;
            text-decoration: none;
        }
        .nav-btn.active { color: var(--accent); font-weight: 800; }

        .qris-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: translateY(-18px);
        }
        .qris-btn {
            width: 54px;
            height: 54px;
            border-radius: 999px;
            border: 3px solid var(--bg);
            background: var(--accent);
            color: #ffffff;
            font-size: 1.3rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(6, 78, 59, 0.32);
        }
        .qris-label { font-size: 0.68rem; color: var(--text); margin-top: 4px; font-weight: 700; }

        /* Sheet Verifikasi */
        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 44, 34, 0.62);
            display: none;
            align-items: flex-end;
            justify-content: center;
            z-index: 40;
        }
        .sheet-backdrop.open { display: flex; }

        .sheet {
            width: 100%;
            max-width: 440px;
            background: var(--surface);
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
            border: 1px solid var(--border);
            padding: 16px;
            max-height: 85dvh;
            overflow-y: auto;
        }

        .role-switch { display: flex; gap: 6px; margin: 10px 0 12px; }
        .role-btn {
            flex: 1;
            padding: 6px 8px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--surface-2);
            color: var(--text);
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
        }
        .role-btn.active { background: var(--hero-top); border-color: var(--hero-top); color: #ecfdf5; }

        .queue-item {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 11px;
            margin-bottom: 10px;
            background: var(--surface-2);
        }
        .queue-actions { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }
        .act-sm {
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid var(--border);
            font-size: 0.7rem;
            font-weight: 800;
            cursor: pointer;
            background: var(--surface);
            color: var(--text);
        }
        .act-sm.ok { background: var(--accent); border-color: var(--accent); color: #fff; }
        .act-sm.warn { background: var(--amber); border-color: var(--amber); color: var(--amber-text); }
        .act-sm.no { background: #ffe4e6; border-color: #fda4af; color: #9f1239; }

        .toast {
            position: fixed;
            bottom: 94px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--hero-top);
            color: #ecfdf5;
            border: 1px solid var(--hero-border);
            font-weight: 700;
            font-size: 0.78rem;
            padding: 8px 14px;
            border-radius: 12px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
            z-index: 50;
            white-space: nowrap;
        }
        .toast.show { opacity: 1; }
        .hidden { display: none !important; }
    </style>
</head>
<body>
<div class="phone-shell">
    <header class="hero">
        <div class="hero-top">
            <a class="brand-pill" href="/pengurus/wallet" data-view-link="beranda">Wallet RT.05B</a>
            <div class="status-chip" id="modeBadge">Draf / Kas Terverifikasi</div>
            <button type="button" class="help-btn" data-toast="Panduan Wallet RT.05B RW.02">?</button>
        </div>

        <div class="hero-main">
            <div>
                <div class="balance-row">
                    <span id="balanceText" class="font-mono">Rp 12.450.000</span>
                    <button type="button" class="eye-btn" id="toggleBalance" aria-label="Sembunyikan saldo">👁</button>
                </div>
                <div class="points-line" id="pointsText">1.250 Poin Gotong Royong</div>
                <button type="button" class="pending-pill" id="openQueueBtn">
                    ⏳ Menunggu Verifikasi: <span id="pendingTotal" class="font-mono">Rp 650.000</span> ›
                </button>
                <a class="promo-line" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">
                    <span>◈</span>
                    <span>Cek Tagihan Rutin &amp; Iuran Blok</span>
                    <span>›</span>
                </a>
            </div>

            <div class="hero-actions">
                <button type="button" class="hero-btn primary" id="openTopupSheetBtn">⊕ Top up</button>
                <a class="hero-btn" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">🧾 Tagihan</a>
            </div>
        </div>

        <div class="quick-pills">
            <a class="q-pill" href="/pengurus/wallet" data-view-link="beranda">🏦 Beranda Wallet</a>
            <a class="q-pill" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">🧾 Tagihan RT ›</a>
            <button type="button" class="q-pill" data-toast="Petty Cash Bendahara ›">💵 Kas Tunai ›</button>
            <button type="button" class="q-pill" data-toast="Tabungan Balai RT ›">🏛️ Dana Balai ›</button>
        </div>
    </header>

    <main class="body-wrap">
        <!-- Halaman Tagihan (?s=tagihan) -->
        <section class="panel hidden" id="billsSection" aria-label="Halaman Tagihan">
            <div class="bill-head">
                <h2>Tagihan Warga &amp; Balai RT</h2>
                <a class="chip-btn" href="/pengurus/wallet" data-view-link="beranda" style="text-decoration:none;">← Wallet</a>
            </div>

            <div class="bill-summary">
                <div class="bill-stat">
                    <div class="bill-stat-label">Belum Dibayar</div>
                    <div class="bill-stat-val font-mono" id="billsUnpaidTotal">Rp 0</div>
                </div>
                <div class="bill-stat">
                    <div class="bill-stat-label">Terbayar Bulan Ini</div>
                    <div class="bill-stat-val font-mono" id="billsPaidTotal">Rp 0</div>
                </div>
            </div>

            <div class="filter-row" id="billFilters">
                <button type="button" class="chip-btn active" data-filter="all">Semua</button>
                <button type="button" class="chip-btn" data-filter="unpaid">Belum Bayar</button>
                <button type="button" class="chip-btn" data-filter="paid">Lunas</button>
            </div>

            <div id="billsList"></div>
        </section>

        <!-- Dashboard Beranda Wallet -->
        <div id="homeSections" style="display:flex;flex-direction:column;gap:14px;">
            <section class="track-card" id="activeTrackerCard" aria-live="polite">
                <div class="track-head">
                    <div>
                        <div class="track-title" id="trackerTitle">Top-up Blok C-21 • Rp 250.000</div>
                        <div class="track-meta" id="trackerMeta">Jalur Koordinator Blok C • Ref #TOP-019</div>
                    </div>
                    <span class="st-badge st-held" id="trackerBadge">Dipegang Blok</span>
                </div>
                <div class="stepper" id="trackerStepper"></div>
            </section>

            <section class="panel">
                <div class="menu-grid">
                    <button type="button" class="menu-item" data-toast="Transfer antar kantong / warga">
                        <span class="menu-icon-wrap">✈️<span class="menu-badge b-ok">GRATIS</span></span>
                        <span class="menu-label">Transfer</span>
                    </button>
                    <a class="menu-item" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">
                        <span class="menu-icon-wrap">🧾<span class="menu-badge b-ok">RUTIN</span></span>
                        <span class="menu-label">Tagihan</span>
                    </a>
                    <a class="menu-item" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">
                        <span class="menu-icon-wrap">💧<span class="menu-badge b-ok">AKTIF</span></span>
                        <span class="menu-label">PDAM</span>
                    </a>
                    <a class="menu-item" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan">
                        <span class="menu-icon-wrap">⚡<span class="menu-badge b-warn">CEK</span></span>
                        <span class="menu-label">PLN</span>
                    </a>
                    <button type="button" class="menu-item" data-toast="Donasi bibit & penghijauan Blok C">
                        <span class="menu-icon-wrap">🌱<span class="menu-badge b-ok">BARU</span></span>
                        <span class="menu-label">Green Kas</span>
                    </button>
                    <button type="button" class="menu-item" data-toast="Belanja kebutuhan Pasar Tetangga">
                        <span class="menu-icon-wrap">🛍️<span class="menu-badge b-ok">LOKAL</span></span>
                        <span class="menu-label">Pasar RT</span>
                    </button>
                    <button type="button" class="menu-item" data-toast="Konsumsi rapat & kegiatan warga">
                        <span class="menu-icon-wrap">🍽️<span class="menu-badge b-ok">LPJ</span></span>
                        <span class="menu-label">Konsumsi</span>
                    </button>
                    <button type="button" class="menu-item" data-toast="Daftar lengkap fitur Wallet RT.05B">
                        <span class="menu-icon-wrap">::</span>
                        <span class="menu-label">Lihat semua</span>
                    </button>
                </div>
            </section>

            <section class="panel social-card">
                <div>
                    <h3>Mulai catat penerima rutin</h3>
                    <p>Blok, koordinator seksi, dan rekening giro yang sering dipakai akan muncul di sini.</p>
                </div>
                <button type="button" class="social-btn" data-toast="Buku penerima / kontak RT">💬 Penerima</button>
            </section>

            <section>
                <div class="section-title">Info &amp; Program Warga</div>
                <div class="promo-grid">
                    <div class="promo-card" data-toast="Detail transparansi kas bulanan">
                        <div>
                            <div class="promo-kicker">Transparansi</div>
                            <div class="promo-title">Laporan Kas<br>Des 2026</div>
                        </div>
                        <div class="promo-icon">📊</div>
                    </div>
                    <div class="promo-card" data-toast="Program patungan fasilitas umum">
                        <div>
                            <div class="promo-kicker">Gotong Royong</div>
                            <div class="promo-title">Dana Fasum<br>&amp; Balai RT</div>
                        </div>
                        <div class="promo-icon">🏡</div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <nav class="bottom-nav" aria-label="Navigasi Wallet">
        <a class="nav-btn" href="/pengurus/wallet" data-view-link="beranda" id="navBeranda">🏠<span>Beranda</span></a>
        <a class="nav-btn" href="/pengurus/wallet?s=tagihan" data-view-link="tagihan" id="navTagihan">🧾<span>Tagihan</span></a>
        <div class="qris-wrap">
            <button type="button" class="qris-btn" data-toast="Scan QRIS / Bukti Bayar">⛶</button>
            <span class="qris-label">QRIS</span>
        </div>
        <a class="nav-btn" href="/pengurus/keuangan/buku-besar">💼<span>Buku Kas</span></a>
        <a class="nav-btn" href="/pengurus/keuangan/pagu-anggaran">📊<span>Pagu</span></a>
    </nav>

    <div class="sheet-backdrop" id="verifySheet" role="dialog" aria-modal="true" aria-label="Verifikasi Top-up">
        <div class="sheet">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <div>
                    <div style="font-size:0.95rem;font-weight:800;">Verifikasi &amp; Batch Top-up</div>
                    <div style="font-size:0.72rem;color:var(--muted);">Saldo aktif hanya naik saat Bendahara memverifikasi masuk Kas RT</div>
                </div>
                <button type="button" class="act-sm" id="closeSheetBtn">✕</button>
            </div>

            <div class="role-switch" id="roleSwitch">
                <button type="button" class="role-btn active" data-role="warga">Warga</button>
                <button type="button" class="role-btn" data-role="koordinator">Koordinator Blok</button>
                <button type="button" class="role-btn" data-role="bendahara">Bendahara</button>
            </div>

            <div id="queueContainer"></div>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    const toast = document.getElementById('toast');
    const balanceEl = document.getElementById('balanceText');
    const pointsEl = document.getElementById('pointsText');
    const toggleBtn = document.getElementById('toggleBalance');
    const sheet = document.getElementById('verifySheet');
    let toastTimer;
    let balanceHidden = false;
    let activeRole = 'warga';
    let billFilter = 'all';
    const baseVerifiedBalance = 12450000;

    const topups = [
        {
            id: 'TOP-019',
            warga: 'Blok C-21 (Titipan)',
            channel: 'coordinator',
            channelLabel: 'Koordinator Blok C',
            amount: 250000,
            status: 'held_by_coordinator',
            actorTime: 'Dipegang Koord. C • 13:10'
        },
        {
            id: 'TOP-020',
            warga: 'Blok A-12A',
            channel: 'direct',
            channelLabel: 'Langsung Bendahara',
            amount: 400000,
            status: 'submitted',
            actorTime: 'Diajukan warga • 13:22'
        }
    ];

    const bills = [
        { id: 'INV-101', title: 'Iuran Kebersihan & Keamanan', meta: 'Blok C-21 • Jatuh tempo 30 Des 2026', amount: 150000, status: 'unpaid' },
        { id: 'INV-102', title: 'PDAM Kab. Malang (Balai RT)', meta: 'Meteran Des 2026 • Jatuh tempo 28 Des 2026', amount: 85000, status: 'unpaid' },
        { id: 'INV-103', title: 'Token PLN Pos Keamanan', meta: 'Referensi #PLN-8841 • Lunas 18 Des 2026', amount: 200000, status: 'paid' }
    ];

    const statusMeta = {
        submitted: { label: 'Diajukan', cls: 'st-submitted', step: 1 },
        held_by_coordinator: { label: 'Dipegang Blok', cls: 'st-held', step: 2 },
        verified_by_treasurer: { label: 'Kas RT Sah', cls: 'st-verified', step: 3 },
        rejected: { label: 'Ditolak', cls: 'st-rejected', step: 0 }
    };

    const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function showToast(msg) {
        toast.textContent = msg;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 2100);
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function getSubpageMode() {
        const s = new URLSearchParams(window.location.search).get('s');
        return s === 'tagihan' ? 'tagihan' : 'beranda';
    }

    function setSubpageMode(mode, push = true) {
        const url = new URL(window.location.href);
        if (mode === 'tagihan') {
            url.searchParams.set('s', 'tagihan');
        } else {
            url.searchParams.delete('s');
        }
        if (push) {
            window.history.pushState({ mode }, '', url.toString());
        } else {
            window.history.replaceState({ mode }, '', url.toString());
        }
        applyModeUI();
    }

    function applyModeUI() {
        const mode = getSubpageMode();
        const isBills = mode === 'tagihan';
        document.getElementById('billsSection').classList.toggle('hidden', !isBills);
        document.getElementById('homeSections').classList.toggle('hidden', isBills);
        document.getElementById('modeBadge').textContent = isBills ? 'Mode Tagihan (?s=tagihan)' : 'Draf / Kas Terverifikasi';
        document.getElementById('navBeranda').classList.toggle('active', !isBills);
        document.getElementById('navTagihan').classList.toggle('active', isBills);
        document.querySelectorAll('[data-view-link="tagihan"]').forEach(el => {
            if (el.classList.contains('q-pill')) el.classList.toggle('active', isBills);
        });
        renderBills();
    }

    function renderBills() {
        const unpaidSum = bills.filter(b => b.status === 'unpaid').reduce((s, b) => s + b.amount, 0);
        const paidSum = bills.filter(b => b.status === 'paid').reduce((s, b) => s + b.amount, 0);
        document.getElementById('billsUnpaidTotal').textContent = fmtRp(unpaidSum);
        document.getElementById('billsPaidTotal').textContent = fmtRp(paidSum);

        const filtered = bills.filter(b => billFilter === 'all' || b.status === billFilter);
        document.getElementById('billsList').innerHTML = filtered.map(b => `
            <div class="bill-item">
                <div>
                    <div class="bill-title">${escapeHtml(b.title)}</div>
                    <div class="bill-sub">${escapeHtml(b.id)} • ${escapeHtml(b.meta)}</div>
                </div>
                <div class="bill-right">
                    <div class="bill-amount font-mono">${fmtRp(b.amount)}</div>
                    <button type="button" class="pay-btn ${b.status === 'paid' ? 'paid' : ''}" onclick="payBill('${b.id}')">
                        ${b.status === 'paid' ? 'Lunas' : 'Catat Bayar'}
                    </button>
                </div>
            </div>
        `).join('') || '<div class="bill-sub">Tidak ada tagihan pada filter ini.</div>';
    }

    window.payBill = (id) => {
        const bill = bills.find(b => b.id === id);
        if (!bill || bill.status === 'paid') return;
        bill.status = 'paid';
        renderBills();
        showToast(`${bill.id} ditandai lunas (mockup)`);
    };

    function renderWalletState() {
        const pendingItems = topups.filter(t => t.status === 'submitted' || t.status === 'held_by_coordinator');
        const pendingSum = pendingItems.reduce((s, t) => s + t.amount, 0);
        const verifiedSum = topups.filter(t => t.status === 'verified_by_treasurer').reduce((s, t) => s + t.amount, 0);

        document.getElementById('pendingTotal').textContent = fmtRp(pendingSum);
        balanceEl.textContent = balanceHidden ? 'Rp ••••••••' : fmtRp(baseVerifiedBalance + verifiedSum);
        pointsEl.textContent = balanceHidden ? '•••• Poin Gotong Royong' : '1.250 Poin Gotong Royong';
        toggleBtn.textContent = balanceHidden ? '🙈' : '👁';

        const focus = pendingItems[0] || topups[0];
        if (focus) {
            const meta = statusMeta[focus.status];
            document.getElementById('trackerTitle').textContent = `Top-up ${focus.warga} • ${fmtRp(focus.amount)}`;
            document.getElementById('trackerMeta').textContent = `Jalur ${focus.channelLabel} • ${focus.actorTime}`;

            const badge = document.getElementById('trackerBadge');
            badge.textContent = meta.label;
            badge.className = 'st-badge ' + meta.cls;

            const isDirect = focus.channel === 'direct';
            const steps = [
                { title: '1. Diajukan', sub: 'Form warga', state: focus.status === 'rejected' ? 'done' : (meta.step > 1 ? 'done' : 'active') },
                {
                    title: isDirect ? '2. Dilewati' : '2. Dipegang Blok',
                    sub: isDirect ? 'Ke Bendahara' : 'Titipan blok',
                    state: isDirect ? 'skip' : (focus.status === 'rejected' ? 'skip' : (meta.step === 2 ? 'active' : (meta.step > 2 ? 'done' : '')))
                },
                {
                    title: focus.status === 'rejected' ? '3. Ditolak' : '3. Kas RT Sah',
                    sub: focus.status === 'rejected' ? 'Cek bukti' : 'Masuk Ledger',
                    state: focus.status === 'rejected' ? 'rejected' : (meta.step === 3 ? 'done' : '')
                }
            ];

            document.getElementById('trackerStepper').innerHTML = steps.map((s, i) => `
                <div class="step ${s.state}">
                    <div class="step-dot">${s.state === 'done' ? '✓' : (s.state === 'rejected' ? '✕' : (i + 1))}</div>
                    <div class="step-label">${s.title}</div>
                    <div class="step-sub">${s.sub}</div>
                </div>
            `).join('');
        }

        renderQueueSheet(pendingItems);
    }

    function renderQueueSheet(pendingItems) {
        const container = document.getElementById('queueContainer');
        const batchCoordinator = pendingItems.filter(t => t.channel === 'coordinator' && t.status === 'held_by_coordinator');

        let html = '';
        if (activeRole === 'bendahara' && batchCoordinator.length > 0) {
            const batchSum = batchCoordinator.reduce((s, t) => s + t.amount, 0);
            html += `
                <div class="queue-item" style="border-style:dashed;">
                    <div style="font-size:0.78rem;font-weight:800;">Batch Setoran Koordinator Blok (${batchCoordinator.length} item)</div>
                    <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;">Total fisik: <span class="font-mono">${fmtRp(batchSum)}</span></div>
                    <div class="queue-actions">
                        <button type="button" class="act-sm ok" onclick="approveBatch()">Terima Batch &amp; Posting Kas RT</button>
                    </div>
                </div>
            `;
        }

        html += topups.map(t => {
            const m = statusMeta[t.status];
            let btns = '';
            if (activeRole === 'koordinator' && t.channel === 'coordinator' && t.status === 'submitted') {
                btns += `<button type="button" class="act-sm warn" onclick="setTopupStatus('${t.id}','held_by_coordinator','Dipegang Koord. Blok')">Konfirmasi Terima Titipan</button>`;
            }
            if (activeRole === 'bendahara' && t.status !== 'verified_by_treasurer' && t.status !== 'rejected') {
                btns += `<button type="button" class="act-sm ok" onclick="setTopupStatus('${t.id}','verified_by_treasurer','Kas RT sah (Bendahara)')">Verifikasi Masuk Kas RT</button>`;
                btns += `<button type="button" class="act-sm no" onclick="setTopupStatus('${t.id}','rejected','Ditolak Bendahara')">Tolak</button>`;
            }
            return `
                <div class="queue-item">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                        <strong style="font-size:0.8rem;">${escapeHtml(t.id)} • ${escapeHtml(t.warga)}</strong>
                        <span class="st-badge ${m.cls}">${m.label}</span>
                    </div>
                    <div style="font-size:0.72rem;color:var(--muted);margin-top:3px;">
                        <span class="font-mono" style="font-weight:700;color:var(--text);">${fmtRp(t.amount)}</span> • ${escapeHtml(t.channelLabel)} • ${escapeHtml(t.actorTime)}
                    </div>
                    ${btns ? `<div class="queue-actions">${btns}</div>` : ''}
                </div>
            `;
        }).join('');

        container.innerHTML = html;
    }

    window.setTopupStatus = (id, status, note) => {
        const item = topups.find(t => t.id === id);
        if (!item) return;
        item.status = status;
        item.actorTime = `${note} • barusan`;
        renderWalletState();
        showToast(`${id}: ${statusMeta[status].label}`);
    };

    window.approveBatch = () => {
        let count = 0;
        topups.forEach(t => {
            if (t.channel === 'coordinator' && t.status === 'held_by_coordinator') {
                t.status = 'verified_by_treasurer';
                t.actorTime = 'Batch diterima Bendahara • barusan';
                count++;
            }
        });
        renderWalletState();
        showToast(count > 0 ? `${count} titipan diposting ke Kas RT` : 'Tidak ada batch siap verifikasi');
    };

    document.querySelectorAll('[data-view-link]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            setSubpageMode(link.dataset.viewLink, true);
        });
    });

    window.addEventListener('popstate', applyModeUI);

    document.querySelectorAll('#billFilters .chip-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#billFilters .chip-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            billFilter = btn.dataset.filter;
            renderBills();
        });
    });

    document.querySelectorAll('[data-toast]').forEach(el => {
        el.addEventListener('click', () => showToast(el.dataset.toast));
    });

    toggleBtn.addEventListener('click', () => {
        balanceHidden = !balanceHidden;
        renderWalletState();
    });

    document.getElementById('openQueueBtn').addEventListener('click', () => sheet.classList.add('open'));
    document.getElementById('openTopupSheetBtn').addEventListener('click', () => {
        activeRole = 'warga';
        document.querySelectorAll('#roleSwitch .role-btn').forEach(b => b.classList.toggle('active', b.dataset.role === 'warga'));
        renderWalletState();
        sheet.classList.add('open');
        showToast('Pilih jalur Top-up di antrean (tahap form berikutnya)');
    });
    document.getElementById('closeSheetBtn').addEventListener('click', () => sheet.classList.remove('open'));
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.classList.remove('open'); });

    document.querySelectorAll('#roleSwitch .role-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#roleSwitch .role-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeRole = btn.dataset.role;
            renderWalletState();
        });
    });

    applyModeUI();
    renderWalletState();
</script>
</body>
</html>