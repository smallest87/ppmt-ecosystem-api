<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OBS Live Data</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: {{ $bg === 'dark' ? '#0f172a' : ($bg === 'light' ? '#f8fafc' : 'transparent') }};
            color: {{ $bg === 'light' ? '#0f172a' : '#ffffff' }};
        }
        .wrap {
            width: 100%;
            height: 100%;
            display: flex;
            padding: {{ $pad }}px;
            @if ($pos === 'top')
                align-items: flex-start; justify-content: center;
            @elseif ($pos === 'bottom')
                align-items: flex-end; justify-content: center;
            @elseif ($pos === 'left')
                align-items: center; justify-content: flex-start;
            @elseif ($pos === 'right')
                align-items: center; justify-content: flex-end;
            @else
                align-items: center; justify-content: center;
            @endif
        }
        .pill {
            display: inline-flex;
            align-items: baseline;
            gap: 14px;
            padding: 12px 22px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.78);
            color: #ffffff;
            backdrop-filter: blur(6px);
        }
        .label {
            font-size: clamp(14px, 2.2vw, 20px);
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            opacity: 0.85;
        }
        .value {
            font-size: clamp(32px, 8vw, 72px);
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            display: inline-block;
        }
        .grid-suara {
            width: 100%;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .cand {
            flex: 1 1 0;
            min-width: 0;
            max-width: 380px;
            padding: 14px 20px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.82);
            color: #ffffff;
            text-align: center;
        }
        .cand-name { font-size: clamp(15px, 2.4vw, 22px); font-weight: 700; margin-bottom: 6px; }
        .cand-votes {
            font-size: clamp(34px, 8.5vw, 72px);
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            display: inline-block;
        }
        .summary {
            width: 100%;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* Mode angka mentah untuk menempel langsung ke template OBS */
        .raw-mode .pill,
        .raw-mode .cand {
            background: transparent;
            backdrop-filter: none;
            padding: 0;
            border-radius: 0;
        }
        .raw-mode .value,
        .raw-mode .cand-votes {
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.65);
        }

        .is-stale { opacity: 0.55; transition: opacity 200ms ease; }
        .pop {
            animation: popScale 320ms cubic-bezier(0.2, 0.9, 0.3, 1.2);
        }
        @keyframes popScale {
            0% { transform: scale(1); color: #38bdf8; }
            50% { transform: scale(1.16); color: #facc15; }
            100% { transform: scale(1); color: inherit; }
        }
    </style>
</head>
<body class="{{ (! $showLabel && $bg === 'transparent') ? 'raw-mode' : '' }}">
<div class="wrap" id="app">Memuat...</div>

<script>
(() => {
    const scene = @json($scene);
    const showLabel = @json($showLabel);
    const intervalSec = @json($interval);
    const electionId = @json($electionId);
    const app = document.getElementById('app');

    const endpoint = electionId
        ? `/api/v1/public/elections/${electionId}/live-stats`
        : '/api/v1/public/elections/live-stats';

    let latestData = null;
    let lastSignature = '';
    let prevValues = {};

    const labelHtml = (text) => showLabel ? `<span class="label">${text}</span>` : '';

    function formatCountdown(election) {
        if (!election) return '--:--:--';
        if (election.status === 'closed') return 'SELESAI';

        const targetIso = election.status === 'open' ? election.ends_at : election.starts_at;
        if (!targetIso) return election.status === 'open' ? 'BERLANGSUNG' : 'MENUNGGU';

        const diffSec = Math.max(0, Math.floor((new Date(targetIso).getTime() - Date.now()) / 1000));
        const h = String(Math.floor(diffSec / 3600)).padStart(2, '0');
        const m = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
        const s = String(diffSec % 60).padStart(2, '0');
        return `${h}:${m}:${s}`;
    }

    function applyPopAnimations(nextValues) {
        app.querySelectorAll('[data-pop-key]').forEach((el) => {
            const key = el.getAttribute('data-pop-key');
            const nextVal = String(nextValues[key] ?? '');
            if (prevValues[key] !== undefined && prevValues[key] !== nextVal) {
                el.classList.remove('pop');
                void el.offsetWidth;
                el.classList.add('pop');
            }
        });
        prevValues = nextValues;
    }

    function render(data, force = false) {
        if (!data) return;

        const signature = JSON.stringify({
            scene,
            status: data.election?.status,
            dpt_total: data.dpt_total,
            hadir_total: data.hadir_total,
            hadir_onsite: data.hadir_onsite,
            hadir_online: data.hadir_online,
            voted_total: data.voted_total,
            participation_pct: data.participation_pct,
            results_locked: data.results_locked,
            candidates: data.candidates,
        });

        const isCountdown = scene === 'countdown';
        if (!force && !isCountdown && signature === lastSignature) {
            return;
        }
        lastSignature = signature;

        const nextValues = {};

        if (scene === 'dpt') {
            nextValues.dpt = data.dpt_total ?? 0;
            app.innerHTML = `<div class="pill">${labelHtml('Total DPT')}<span class="value" data-pop-key="dpt">${nextValues.dpt}</span></div>`;
        } else if (scene === 'hadir') {
            nextValues.hadir = data.hadir_total ?? 0;
            nextValues.onsite = data.hadir_onsite ?? 0;
            nextValues.online = data.hadir_online ?? 0;
            app.innerHTML = `
                <div class="summary">
                    <div class="pill">${labelHtml('Hadir')}<span class="value" data-pop-key="hadir">${nextValues.hadir}</span></div>
                    <div class="pill">${labelHtml('Luring')}<span class="value" data-pop-key="onsite">${nextValues.onsite}</span></div>
                    <div class="pill">${labelHtml('Daring')}<span class="value" data-pop-key="online">${nextValues.online}</span></div>
                </div>
            `;
        } else if (scene === 'partisipasi') {
            nextValues.pct = `${data.participation_pct ?? 0}%`;
            app.innerHTML = `<div class="pill">${labelHtml('Partisipasi')}<span class="value" data-pop-key="pct">${nextValues.pct}</span></div>`;
        } else if (isCountdown) {
            const prefix = data.election?.status === 'open' ? 'Sisa Waktu' : 'Mulai Dalam';
            const cd = formatCountdown(data.election);
            app.innerHTML = `<div class="pill">${labelHtml(prefix)}<span class="value">${cd}</span></div>`;
            return;
        } else if (scene === 'suara') {
            if (data.results_locked) {
                app.innerHTML = `<div class="pill">${labelHtml('Perolehan Suara')}<span class="value" style="font-size:32px;">TERKUNCI</span></div>`;
            } else {
                const cands = Array.isArray(data.candidates) ? data.candidates : [];
                app.innerHTML = `<div class="grid-suara">` + cands.map(c => {
                    const key = `cand_${c.id}`;
                    nextValues[key] = c.votes ?? 0;
                    return `
                        <div class="cand">
                            ${showLabel ? `<div class="cand-name">No. ${c.number} ${c.name}</div>` : ''}
                            <div class="cand-votes" data-pop-key="${key}">${nextValues[key]}</div>
                        </div>
                    `;
                }).join('') + `</div>`;
            }
        } else {
            nextValues.dpt = data.dpt_total ?? 0;
            nextValues.hadir = data.hadir_total ?? 0;
            nextValues.voted = data.voted_total ?? 0;
            nextValues.pct = `${data.participation_pct ?? 0}%`;
            app.innerHTML = `
                <div class="summary">
                    <div class="pill">${labelHtml('DPT')}<span class="value" data-pop-key="dpt">${nextValues.dpt}</span></div>
                    <div class="pill">${labelHtml('Hadir')}<span class="value" data-pop-key="hadir">${nextValues.hadir}</span></div>
                    <div class="pill">${labelHtml('Suara Masuk')}<span class="value" data-pop-key="voted">${nextValues.voted}</span></div>
                    <div class="pill">${labelHtml('Partisipasi')}<span class="value" data-pop-key="pct">${nextValues.pct}</span></div>
                </div>
            `;
        }

        applyPopAnimations(nextValues);
    }

    async function tick() {
        try {
            const res = await fetch(endpoint, { cache: 'no-store' });
            if (!res.ok) {
                app.classList.add('is-stale');
                return;
            }
            app.classList.remove('is-stale');
            latestData = await res.json();
            render(latestData);
        } catch (_) {
            app.classList.add('is-stale');
        }
    }

    tick();
    setInterval(tick, intervalSec * 1000);
    if (scene === 'countdown') {
        setInterval(() => {
            if (latestData) render(latestData, true);
        }, 1000);
    }
})();
</script>
</body>
</html>