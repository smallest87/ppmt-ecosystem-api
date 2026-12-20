<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'Profil Kandidat Pemilihan — PPMT' }}</title>
    <meta property="og:title" content="{{ $ogTitle ?? 'Profil Kandidat Pemilihan Warga PPMT' }}">
    <meta property="og:description" content="{{ $ogDescription ?? '' }}">
    @if (!empty($ogImage))
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    @if (!empty($ogUrl))
        <meta property="og:url" content="{{ $ogUrl }}">
    @endif
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            padding: 24px 16px;
        }
        .container { max-width: 960px; margin: 0 auto; }
        .header {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 18px;
        }
        .header h1 { font-size: 22px; margin-bottom: 6px; }
        .meta { color: #475569; font-size: 14px; }
        .switcher { margin-top: 14px; display: flex; gap: 8px; flex-wrap: wrap; }
        .switcher a {
            text-decoration: none;
            font-size: 13px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            background: #f1f5f9;
        }
        .switcher a.active {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
        }
        .photo-wrap {
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 10px;
            overflow: hidden;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
            display: block;
        }
        .photo-placeholder {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }
        .badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            background: #e2e8f0;
            color: #0f172a;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .name { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .mission { font-size: 14px; color: #334155; line-height: 1.55; white-space: pre-line; }
        .empty {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 28px;
            text-align: center;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>{{ $pageTitle ?? 'Profil Kandidat Pemilihan' }}</h1>
        @if ($election)
            <div class="meta">
                Status: <strong>{{ strtoupper((string) $election->status) }}</strong>
                @if ($election->starts_at || $election->ends_at)
                    · Jadwal: {{ $election->starts_at ?? '-' }} s/d {{ $election->ends_at ?? '-' }}
                @endif
            </div>
        @endif

        @if (isset($elections) && $elections->isNotEmpty())
            <div class="switcher">
                @foreach ($elections as $item)
                    <a href="{{ route('pemilihan.kandidat', ['election_id' => $item->id]) }}"
                       class="{{ optional($election)->id === $item->id ? 'active' : '' }}">
                        {{ $item->title }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if (isset($candidates) && $candidates->isNotEmpty())
        <div class="grid">
            @foreach ($candidates as $cand)
                @php
                    $rawPhoto = $cand->photo_url
                        ?? $cand->photo_path
                        ?? $cand->photo
                        ?? $cand->image_url
                        ?? $cand->image
                        ?? null;

                    $photoSrc = null;
                    if (is_string($rawPhoto) && trim($rawPhoto) !== '') {
                        $trimmed = trim($rawPhoto);
                        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '/')) {
                            $photoSrc = $trimmed;
                        } else {
                            $photoSrc = asset('storage/' . ltrim($trimmed, '/'));
                        }
                    }
                @endphp
                <article class="card">
                    <div class="photo-wrap">
                        @if ($photoSrc)
                            <img src="{{ $photoSrc }}" alt="Foto {{ $cand->name }}" loading="lazy">
                        @else
                            <span class="photo-placeholder">Foto belum tersedia</span>
                        @endif
                    </div>
                    <div class="badge">Nomor Urut {{ $cand->number }}</div>
                    <div class="name">{{ $cand->name }}</div>
                    <div class="mission">{{ $cand->vision_mission ?? $cand->description ?? 'Profil visi-misi belum dicantumkan.' }}</div>
                </article>
            @endforeach
        </div>
    @else
        <div class="empty">Belum ada data kandidat untuk acara pemilihan ini.</div>
    @endif
</div>
</body>
</html>