<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Penghitungan Suara — {{ $election->title }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: #0f172a;
            color: #f8fafc;
            padding: 24px;
        }
        .container { max-width: 1040px; margin: 0 auto; }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }
        .title { font-size: 24px; font-weight: 800; }
        .meta { color: #94a3b8; font-size: 14px; }
        .note-banner {
            background: #172554;
            border: 1px solid #1d4ed8;
            color: #dbeafe;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 20px;
        }
        .obs-link {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 10px;
            background: #1e293b;
            color: #facc15;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #334155;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 16px 18px;
        }
        .stat-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; }
        .stat-value { font-size: 36px; font-weight: 800; margin-top: 6px; font-variant-numeric: tabular-nums; }
        .stat-value.accent { color: #facc15; }
        .stat-sub { font-size: 12px; color: #94a3b8; margin-top: 4px; }
        .section-title { font-size: 16px; font-weight: 700; margin-bottom: 12px; color: #e2e8f0; }
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .cand-num { font-size: 12px; font-weight: 700; color: #38bdf8; text-transform: uppercase; }
        .cand-name { font-size: 19px; font-weight: 700; margin-top: 2px; }
        .cand-votes { font-size: 44px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .actions { display: flex; gap: 10px; }
        button {
            cursor: pointer;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 16px;
            transition: opacity 0.15s ease, transform 0.08s ease;
        }
        button:active { transform: scale(0.98); }
        button:disabled { opacity: 0.45; cursor: not-allowed; }
        .btn-add { flex: 1; background: #16a34a; color: #ffffff; }
        .btn-undo { background: #334155; color: #e2e8f0; }
        .btn-invalid { background: #dc2626; color: #ffffff; flex: 1; }
        .invalid-box {
            background: #1e293b;
            border: 1px solid #7f1d1d;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0f172a;
            border: 1px solid #475569;
            color: #f8fafc;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            display: none;
            z-index: 50;
        }
        .toast.show { display: block; }
        .toast.error { border-color: #ef4444; color: #fecaca; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <div class="title">Penghitungan Suara — {{ $election->title }}</div>
            <div class="meta">ID Pemilihan: #{{ $election->id }} • Status: <span id="electionStatus">{{ strtoupper($election->status) }}</span></div>
        </div>
        <a class="obs-link" href="{{ url('/pemilihan/' . $election->id . '/obs-penghitungan?label=1') }}" target="_blank" rel="noopener">
            Buka Overlay OBS Penghitungan
        </a>
    </div>

    <div class="note-banner">
        <strong>Catatan Rekonsiliasi:</strong> <em>Total Suara Masuk</em> dihitung dari <code>election_ballots</code> (suara sah + rekap manual) ditambah <code>invalid_votes</code>.
        Penyerahan surat suara luring (<em>Hak Suara DPT Terpakai</em>) tidak otomatis menambah <code>election_ballots</code>, jadi surat suara fisik yang belum ter-tally perlu diinput lewat tombol <strong>+1 Suara Sah / Tidak Sah</strong>.
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Suara Masuk</div>
            <div class="stat-value accent" id="incomingVotesTotal">0</div>
            <div class="stat-sub" id="reconciliationNote">Menunggu sinkronisasi...</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Suara Sah</div>
            <div class="stat-value" id="validVotesTotal">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Suara Tidak Sah</div>
            <div class="stat-value" id="invalidVotesTotal">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Hak Suara DPT Terpakai</div>
            <div class="stat-value" id="votedDptTotal">0</div>
        </div>
    </div>

    <div class="section-title">Suara Sah per Kandidat</div>
    <div class="candidates-grid" id="candidatesGrid">
        @foreach($election->candidates->sortBy('number') as $candidate)
            <div class="card" data-candidate-id="{{ $candidate->id }}">
                <div>
                    <div class="cand-num">Nomor Urut {{ $candidate->number }}</div>
                    <div class="cand-name">{{ $candidate->name }}</div>
                </div>
                <div class="cand-votes" id="votes-{{ $candidate->id }}">0</div>
                <div class="actions">
                    <button type="button" class="btn-add" onclick="tallyCandidate({{ $candidate->id }}, 1)">+1 Suara Sah</button>
                    <button type="button" class="btn-undo" onclick="tallyCandidate({{ $candidate->id }}, -1)" title="Koreksi -1">-1</button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="section-title">Suara Tidak Sah</div>
    <div class="invalid-box">
        <div>
            <div class="meta">Akumulasi surat suara tidak sah / rusak</div>
            <div class="stat-value" id="invalidVotesBox">0</div>
        </div>
        <div class="actions">
            <button type="button" class="btn-invalid" onclick="tallyInvalid(1)">+1 Suara Tidak Sah</button>
            <button type="button" class="btn-undo" onclick="tallyInvalid(-1)" title="Koreksi -1">-1</button>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
(() => {
    const electionId = {{ (int) $election->id }};
    const statsUrl = `/api/v1/public/elections/${electionId}/live-stats`;
    const candidateTallyUrl = `/api/v1/elections/manage/${electionId}/tally/candidate`;
    const invalidTallyUrl = `/api/v1/elections/manage/${electionId}/tally/invalid`;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let busy = false;
    let toastTimer = null;

    function showToast(message, isError = false) {
        const el = document.getElementById('toast');
        el.textContent = message;
        el.className = 'toast show' + (isError ? ' error' : '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { el.className = 'toast'; }, 2800);
    }

    function authHeaders() {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        };
        const bearer = localStorage.getItem('auth_token') || localStorage.getItem('token');
        if (bearer) {
            headers['Authorization'] = `Bearer ${bearer}`;
        }
        return headers;
    }

    function applyStats(data) {
        if (!data) return;

        const candidates = Array.isArray(data.candidates) ? data.candidates : [];
        let validSum = 0;

        candidates.forEach((c) => {
            const votes = Number(c.votes ?? 0);
            validSum += votes;
            const el = document.getElementById(`votes-${c.id}`);
            if (el) el.textContent = String(votes);
        });

        const validTotal = Number(data.valid_votes_total ?? data.total_ballots ?? validSum);
        const invalidTotal = Number(data.invalid_votes ?? 0);
        const incomingTotal = Number(data.incoming_votes_total ?? (validTotal + invalidTotal));
        const votedDpt = Number(data.voted_total ?? 0);

        document.getElementById('validVotesTotal').textContent = String(validTotal);
        document.getElementById('invalidVotesTotal').textContent = String(invalidTotal);
        document.getElementById('invalidVotesBox').textContent = String(invalidTotal);
        document.getElementById('incomingVotesTotal').textContent = String(incomingTotal);
        document.getElementById('votedDptTotal').textContent = String(votedDpt);

        const diff = votedDpt - incomingTotal;
        const noteEl = document.getElementById('reconciliationNote');
        if (noteEl) {
            if (diff > 0) {
                noteEl.textContent = `Selisih ${diff} suara belum ter-tally vs DPT terpakai`;
            } else if (diff < 0) {
                noteEl.textContent = `Suara masuk melebihi DPT terpakai (${Math.abs(diff)})`;
            } else {
                noteEl.textContent = 'Selaras dengan DPT terpakai';
            }
        }

        if (data.election?.status) {
            document.getElementById('electionStatus').textContent = String(data.election.status).toUpperCase();
        }
    }

    async function fetchStats() {
        try {
            const res = await fetch(statsUrl, { cache: 'no-store' });
            if (!res.ok) return;
            applyStats(await res.json());
        } catch (_) {}
    }

    function setButtonsDisabled(disabled) {
        busy = disabled;
        document.querySelectorAll('button').forEach((btn) => { btn.disabled = disabled; });
    }

    window.tallyCandidate = async function (candidateId, delta) {
        if (busy) return;
        setButtonsDisabled(true);
        try {
            const res = await fetch(candidateTallyUrl, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ candidate_id: candidateId, delta, channel: 'manual_tally' }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                showToast(json.message || 'Gagal mencatat suara sah.', true);
                return;
            }
            showToast(json.message || 'Suara sah diperbarui.');
            await fetchStats();
        } catch (_) {
            showToast('Kesalahan jaringan saat menyimpan suara sah.', true);
        } finally {
            setButtonsDisabled(false);
        }
    };

    window.tallyInvalid = async function (delta) {
        if (busy) return;
        setButtonsDisabled(true);
        try {
            const res = await fetch(invalidTallyUrl, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ delta }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                showToast(json.message || 'Gagal mencatat suara tidak sah.', true);
                return;
            }
            showToast(json.message || 'Suara tidak sah diperbarui.');
            await fetchStats();
        } catch (_) {
            showToast('Kesalahan jaringan saat menyimpan suara tidak sah.', true);
        } finally {
            setButtonsDisabled(false);
        }
    };

    fetchStats();
    setInterval(fetchStats, 3000);
})();
</script>
</body>
</html>