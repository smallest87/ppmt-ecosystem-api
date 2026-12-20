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
            min-height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: {{ $pad }}px;
        }
        .pill {
            display: inline-flex;
            align-items: baseline;
            gap: 14px;
            padding: 12px 22px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.76);
            color: #ffffff;
            backdrop-filter: blur(6px);
        }
        .label {
            font-size: 18px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            opacity: 0.85;
        }
        .value {
            font-size: 56px;
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            display: inline-block;
        }
        .grid-suara {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .cand {
            min-width: 240px;
            padding: 14px 20px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.82);
            color: #ffffff;
        }
        .cand-name { font-size: 20px; font-weight: 700; margin-bottom: 6px; }
        .cand-votes { font-size: 48px; font-weight: 800; font-variant-numeric: tabular-nums; display: inline-block; }
        .summary {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
        }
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
    const candidateId = @json($candidateId ?? null);
    const candidateNumber = @json($candidateNumber ?? null);
    const app = document.getElementById('app');

    const endpoint = electionId
        ? `/api/v1/public/elections/${electionId}/live-stats`
        : '/api/v1/public/elections/live-stats';

    let latestData = null;
    let lastSignature = '';
    let prevValues = {};
    let serverOffsetMs = 0;
    let countdownValueEl = null;
    let countdownLabelEl = null;
    let countdownTimerId = null;

    const labelHtml = (text) => showLabel ? `<span class="label">${text}</span>` : '';

    function syncServerClock(data) {
        if (!data || !data.server_now) return;
        const serverMs = Date.parse(data.server_now);
        if (!Number.isNaN(serverMs)) {
            serverOffsetMs = serverMs - Date.now();
        }
    }

    function computeCountdownText(election) {
        if (!election) return '--:--:--';
        if (election.status === 'closed') return 'SELESAI';

        const targetIso = election.status === 'open' ? election.ends_at : election.starts_at;
        if (!targetIso) return election.status === 'open' ? 'BERLANGSUNG' : 'MENUNGGU';

        const targetMs = Date.parse(targetIso);
        if (Number.isNaN(targetMs)) return '--:--:--';

        const estimatedServerNow = Date.now() + serverOffsetMs;
        const diffSec = Math.max(0, Math.floor((targetMs - estimatedServerNow) / 1000));
        const h = String(Math.floor(diffSec / 3600)).padStart(2, '0');
        const m = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
        const s = String(diffSec % 60).padStart(2, '0');
        return `${h}:${m}:${s}`;
    }

    function getCountdownPrefix(election) {
        if (election?.status === 'closed') return 'Status';
        if (election?.status === 'open') return 'Sisa Waktu';
        return 'Mulai Dalam';
    }

    function updateCountdownDom(data) {
        const election = data?.election;
        const prefix = getCountdownPrefix(election);
        const showPrefix = showLabel && election?.status !== 'closed';

        if (!countdownValueEl || !app.contains(countdownValueEl)) {
            app.innerHTML = `
                <div class="pill">
                    ${showPrefix ? `<span class="label" data-countdown-label>${prefix}</span>` : ''}
                    <span class="value" data-countdown-value>--:--:--</span>
                </div>
            `;
            countdownValueEl = app.querySelector('[data-countdown-value]');
            countdownLabelEl = app.querySelector('[data-countdown-label]');
        } else if (countdownLabelEl) {
            if (!showPrefix) {
                countdownLabelEl.remove();
                countdownLabelEl = null;
            } else if (countdownLabelEl.textContent !== prefix) {
                countdownLabelEl.textContent = prefix;
            }
        } else if (showPrefix) {
            const pillEl = app.querySelector('.pill');
            if (pillEl) {
                const span = document.createElement('span');
                span.className = 'label';
                span.setAttribute('data-countdown-label', '');
                span.textContent = prefix;
                pillEl.prepend(span);
                countdownLabelEl = span;
            }
        }

        const nextText = computeCountdownText(election);
        if (countdownValueEl && countdownValueEl.textContent !== nextText) {
            countdownValueEl.textContent = nextText;
        }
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

    function findTargetCandidate(cands) {
        if (!Array.isArray(cands) || cands.length === 0) return null;
        if (candidateId !== null) {
            return cands.find(c => Number(c.id) === Number(candidateId)) || null;
        }
        if (candidateNumber !== null) {
            return cands.find(c => Number(c.number) === Number(candidateNumber)) || null;
        }
        return cands[0];
    }

    function render(data, force = false) {
        if (!data) return;

        if (scene === 'countdown') {
            updateCountdownDom(data);
            return;
        }

        const dptTotal = Number(data.dpt_total ?? 0);
        const dptOnline = Number(data.dpt_online ?? 0);
        const dptOffline = Number(data.dpt_offline ?? Math.max(0, dptTotal - dptOnline));

        const cands = Array.isArray(data.candidates) ? data.candidates : [];
        const candVotesSum = cands.reduce((acc, c) => acc + Number(c.votes ?? 0), 0);
        const validVotesTotal = Number(data.valid_votes_total ?? candVotesSum);
        const invalidVotes = Number(data.invalid_votes ?? 0);
        const incomingVotesTotal = Number(data.incoming_votes_total ?? (validVotesTotal + invalidVotes));

        const signature = JSON.stringify({
            scene,
            candidateId,
            candidateNumber,
            status: data.election?.status,
            dpt_total: dptTotal,
            dpt_online: dptOnline,
            dpt_offline: dptOffline,
            hadir_total: data.hadir_total,
            hadir_onsite: data.hadir_onsite,
            hadir_online: data.hadir_online,
            voted_total: data.voted_total,
            voted_online: data.voted_online,
            voted_offline: data.voted_offline,
            valid_votes_total: validVotesTotal,
            invalid_votes: invalidVotes,
            incoming_votes_total: incomingVotesTotal,
            participation_pct: data.participation_pct,
            results_locked: data.results_locked,
            candidates: data.candidates,
        });

        if (!force && signature === lastSignature) {
            return;
        }
        lastSignature = signature;

        const nextValues = {};

        if (scene === 'dpt') {
            nextValues.dpt = dptTotal;
            app.innerHTML = `<div class="pill">${labelHtml('Total DPT')}<span class="value" data-pop-key="dpt">${nextValues.dpt}</span></div>`;
        } else if (scene === 'dpt-luring' || scene === 'luring') {
            nextValues.dpt_luring = dptOffline;
            app.innerHTML = `<div class="pill">${labelHtml('DPT Luring')}<span class="value" data-pop-key="dpt_luring">${nextValues.dpt_luring}</span></div>`;
        } else if (scene === 'dpt-daring' || scene === 'daring') {
            nextValues.dpt_daring = dptOnline;
            app.innerHTML = `<div class="pill">${labelHtml('DPT Daring')}<span class="value" data-pop-key="dpt_daring">${nextValues.dpt_daring}</span></div>`;
        } else if (scene === 'hadir-total') {
            nextValues.hadir = data.hadir_total ?? 0;
            app.innerHTML = `<div class="pill">${labelHtml('Total Hadir')}<span class="value" data-pop-key="hadir">${nextValues.hadir}</span></div>`;
        } else if (scene === 'hadir-luring') {
            nextValues.onsite = data.hadir_onsite ?? 0;
            app.innerHTML = `<div class="pill">${labelHtml('Hadir Luring')}<span class="value" data-pop-key="onsite">${nextValues.onsite}</span></div>`;
        } else if (scene === 'hadir-daring') {
            nextValues.online = data.hadir_online ?? 0;
            app.innerHTML = `<div class="pill">${labelHtml('Hadir Daring')}<span class="value" data-pop-key="online">${nextValues.online}</span></div>`;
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
        } else if (scene === 'suara-masuk') {
            nextValues.incoming = incomingVotesTotal;
            app.innerHTML = `<div class="pill">${labelHtml('Total Suara Masuk')}<span class="value" data-pop-key="incoming">${nextValues.incoming}</span></div>`;
        } else if (scene === 'suara-sah') {
            nextValues.valid = validVotesTotal;
            app.innerHTML = `<div class="pill">${labelHtml('Total Suara Sah')}<span class="value" data-pop-key="valid">${nextValues.valid}</span></div>`;
        } else if (scene === 'suara-tidak-sah') {
            nextValues.invalid = invalidVotes;
            app.innerHTML = `<div class="pill">${labelHtml('Suara Tidak Sah')}<span class="value" data-pop-key="invalid">${nextValues.invalid}</span></div>`;
        } else if (scene === 'kandidat') {
            if (data.results_locked) {
                app.innerHTML = `<div class="pill">${labelHtml('Kandidat')}<span class="value" style="font-size:32px;">-</span></div>`;
            } else {
                const target = findTargetCandidate(cands);
                if (!target) {
                    app.innerHTML = `<div class="pill">${labelHtml('Kandidat')}<span class="value" style="font-size:32px;">-</span></div>`;
                } else {
                    const key = `cand_${target.id}`;
                    nextValues[key] = Number(target.votes ?? 0);
                    app.innerHTML = `
                        <div class="cand">
                            ${showLabel ? `<div class="cand-name">No. ${target.number} ${target.name}</div>` : ''}
                            <div class="cand-votes" data-pop-key="${key}">${nextValues[key]}</div>
                        </div>
                    `;
                }
            }
        } else if (scene === 'partisipasi') {
            nextValues.pct = `${data.participation_pct ?? 0}%`;
            app.innerHTML = `<div class="pill">${labelHtml('Partisipasi')}<span class="value" data-pop-key="pct">${nextValues.pct}</span></div>`;
        } else if (scene === 'penghitungan') {
            nextValues.incoming = incomingVotesTotal;
            nextValues.valid = validVotesTotal;
            nextValues.invalid = invalidVotes;

            const candCards = cands.map(c => {
                const key = `cand_${c.id}`;
                nextValues[key] = Number(c.votes ?? 0);
                return `
                    <div class="cand">
                        ${showLabel ? `<div class="cand-name">No. ${c.number} ${c.name}</div>` : ''}
                        <div class="cand-votes" data-pop-key="${key}">${nextValues[key]}</div>
                    </div>
                `;
            }).join('');

            app.innerHTML = `
                <div class="summary">
                    <div class="pill">${labelHtml('Total Suara Masuk')}<span class="value" data-pop-key="incoming">${nextValues.incoming}</span></div>
                    <div class="pill">${labelHtml('Sah')}<span class="value" data-pop-key="valid">${nextValues.valid}</span></div>
                    <div class="pill">${labelHtml('Tidak Sah')}<span class="value" data-pop-key="invalid">${nextValues.invalid}</span></div>
                </div>
                ${candCards ? `<div class="grid-suara" style="margin-top:14px;">${candCards}</div>` : ''}
            `;
        } else if (scene === 'suara') {
            if (data.results_locked) {
                app.innerHTML = `<div class="pill">${labelHtml('Perolehan Suara')}<span class="value" style="font-size:32px;">-</span></div>`;
            } else {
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
            nextValues.dpt = dptTotal;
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

    function scheduleCountdownTick() {
        if (countdownTimerId) clearTimeout(countdownTimerId);
        const delay = 1000 - (Date.now() % 1000) + 5;
        countdownTimerId = setTimeout(() => {
            if (latestData) updateCountdownDom(latestData);
            scheduleCountdownTick();
        }, delay);
    }

    async function tick() {
        try {
            const res = await fetch(endpoint, { cache: 'no-store' });
            if (!res.ok) return;
            latestData = await res.json();
            syncServerClock(latestData);
            render(latestData);
        } catch (_) {}
    }

    tick();
    setInterval(tick, intervalSec * 1000);
    if (scene === 'countdown') {
        scheduleCountdownTick();
    }
})();
</script>
</body>
</html>