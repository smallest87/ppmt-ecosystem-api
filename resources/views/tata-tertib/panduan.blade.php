{{-- resources/views/tata-tertib/panduan.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panduan &amp; FAQ Fitur Tata Tertib — RT.05B RW.02 PPMT</title>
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
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.55;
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
            max-width: 1040px;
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
            max-width: 1040px;
            margin: 20px auto;
            padding: 0 16px 64px;
        }
        .hero, .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
        }
        .hero h1 { margin: 0 0 6px; font-size: 22px; }
        .hero p { margin: 0; color: var(--muted); font-size: 14px; }
        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 16px;
        }
        .tab-btn {
            padding: 8px 16px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .tab-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .steps {
            display: grid;
            gap: 12px;
            margin: 12px 0 0;
            padding: 0;
            list-style: none;
        }
        .step {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            background: #fafafa;
        }
        .step h3 { margin: 0 0 4px; font-size: 15px; }
        .step p, .step ul { margin: 0; font-size: 13.5px; color: var(--muted); }
        .step ul { padding-left: 18px; margin-top: 6px; display: grid; gap: 4px; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #f9fafb; font-weight: 700; }
        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--warn-bg);
            color: var(--warn-ink);
        }
        .badge-ok { background: var(--accent-soft); color: var(--accent); }
        .badge-info { background: var(--info-bg); color: var(--info-ink); }
        details.faq-item {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 10px;
            background: #fafafa;
        }
        details.faq-item summary {
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            color: var(--ink);
        }
        details.faq-item p {
            margin: 8px 0 0;
            font-size: 13.5px;
            color: var(--muted);
        }
        code {
            background: #eef2f7;
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 12.5px;
        }
        .hidden { display: none; }
        @media (max-width: 720px) {
            .hero h1 { font-size: 19px; }
            table { display: block; overflow-x: auto; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div>
                <strong>Panduan &amp; FAQ Tata Tertib</strong>
                <div style="font-size:12px;color:var(--muted);">RT.05B RW.02 Perumahan Pesona Mandiri, Desa Jeru, Turen</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a class="btn" href="{{ route('warga.tata-tertib.index') }}">Arsip Tata Tertib</a>
                <a class="btn btn-primary" href="{{ route('pengurus.tata-tertib') }}">Panel Pengurus</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <section class="hero">
            <h1>Panduan Teknis Fitur Tata Tertib &amp; Pra-Aturan</h1>
            <p>
                Halaman ini menjelaskan alur penggunaan portal Tata Tertib untuk <strong>Warga</strong> dan <strong>Pengurus</strong>,
                arti setiap status dokumen, serta jawaban atas kendala teknis yang paling sering ditemui.
            </p>
        </section>

        <div class="tabs" role="tablist">
            <button type="button" class="tab-btn active" data-panel="warga">Panduan Warga</button>
            <button type="button" class="tab-btn" data-panel="pengurus">Panduan Pengurus</button>
            <button type="button" class="tab-btn" data-panel="faq">FAQ &amp; Kendala Teknis</button>
        </div>

        {{-- TAB 1: WARGA --}}
        <section class="card" id="panel-warga">
            <h2 style="margin:0 0 6px;font-size:18px;">Panduan Penggunaan untuk Warga</h2>
            <p style="margin:0;color:var(--muted);font-size:13.5px;">
                Seluruh naskah peraturan resmi maupun draf pra-aturan dapat dibaca, dicetak, dan didiskusikan langsung melalui portal.
            </p>

            <ol class="steps">
                <li class="step">
                    <h3>1. Cari &amp; Filter Dokumen di <code>/warga/tata-tertib</code></h3>
                    <p>Gunakan chip filter status (<em>Semua</em>, <em>Berlaku</em>, <em>Pembahasan Warga</em>, <em>Review Pengurus</em>, <em>Arsip</em>) atau kolom pencarian untuk menemukan nomor dokumen, judul, atau kata kunci.</p>
                </li>
                <li class="step">
                    <h3>2. Baca Naskah &amp; Simpan PDF di <code>/warga/tata-tertib/{slug}</code></h3>
                    <ul>
                        <li>Di <strong>desktop</strong>, gunakan panel kiri <em>Struktur Naskah</em> untuk melompat ke BAB atau Pasal tertentu.</li>
                        <li>Di <strong>HP</strong>, buka menu <em>Navigasi BAB &amp; Pasal</em> di bagian atas.</li>
                        <li>Klik <strong>Cetak / Simpan PDF</strong> untuk mencetak atau menyimpan naskah bersih (tombol &amp; panel navigasi otomatis disembunyikan).</li>
                    </ul>
                </li>
                <li class="step">
                    <h3>3. Ikut Diskusi &amp; Usulan Redaksi di <code>/warga/tata-tertib/{slug}/diskusi</code></h3>
                    <ul>
                        <li>Klik tombol <strong>Diskusi / Usulan</strong> di pojok kanan atas pasal agar form otomatis mengarah ke <code>target_path</code> pasal tersebut.</li>
                        <li>Gunakan tab <strong>Utas Diskusi</strong> untuk bertanya, memberi saran, dukungan, atau keberatan.</li>
                        <li>Gunakan tab <strong>Usulan Redaksi Pasal</strong> untuk mengajukan perubahan (<em>edit</em>), klarifikasi, penambahan (<em>insert</em>), atau penghapusan (<em>delete</em>) beserta alasannya.</li>
                        <li>Berikan suara pada usulan warga lain dengan tombol <strong>Dukung</strong>, <strong>Netral</strong>, atau <strong>Keberatan</strong>.</li>
                    </ul>
                </li>
            </ol>
        </section>

        {{-- TAB 2: PENGURUS --}}
        <section class="card hidden" id="panel-pengurus">
            <h2 style="margin:0 0 6px;font-size:18px;">Panduan Teknis untuk Pengurus</h2>
            <p style="margin:0;color:var(--muted);font-size:13.5px;">
                Akses <code>/pengurus/tata-tertib</code> menggunakan akun yang sudah login dengan peran <em>SystemAdmin</em>, <em>Ketua</em>, <em>Sekretaris</em>, atau <em>Koordinator Formatur</em>.
            </p>

            <h3 style="margin:16px 0 6px;font-size:15px;">A. Arti Tahap / Status Dokumen</h3>
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Siapa yang Bisa Melihat</th>
                        <th>Fungsi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge">draft</span> Draft Internal</td>
                        <td>Pengurus saja</td>
                        <td>Penyusunan naskah awal sebelum ditinjau antar seksi.</td>
                    </tr>
                    <tr>
                        <td><span class="badge badge-info">in_review</span> Review Pengurus</td>
                        <td>Pengurus saja</td>
                        <td>Penyelarasan internal bersama Ketua, Sekretaris, dan Seksi terkait.</td>
                    </tr>
                    <tr>
                        <td><span class="badge">public_consultation</span> Pembahasan Warga</td>
                        <td>Warga &amp; Pengurus</td>
                        <td>Dibuka untuk komentar, utas diskusi, dan pengajuan usulan pasal.</td>
                    </tr>
                    <tr>
                        <td><span class="badge badge-info">deliberation</span> Musyawarah / Kunci</td>
                        <td>Warga &amp; Pengurus</td>
                        <td>Naskah dikunci sementara menjelang rapat/musyawarah warga.</td>
                    </tr>
                    <tr>
                        <td><span class="badge badge-ok">published</span> Berlaku / Sah</td>
                        <td>Warga &amp; Pengurus</td>
                        <td>Disahkan resmi sebagai aturan berlaku (hanya <strong>Ketua</strong> atau <strong>Admin</strong>).</td>
                    </tr>
                    <tr>
                        <td><span class="badge">archived</span> Arsip</td>
                        <td>Warga &amp; Pengurus</td>
                        <td>Dokumen historis yang sudah digantikan versi/aturan baru.</td>
                    </tr>
                </tbody>
            </table>

            <ol class="steps" style="margin-top:16px;">
                <li class="step">
                    <h3>B. Membuat Dokumen Baru</h3>
                    <p>Isi Judul, Nomor Dokumen, Kategori, Ringkasan, dan struktur <code>content_json</code> (format <code>chapters &rarr; articles &rarr; paragraphs</code>) di panel kiri, lalu klik <strong>Simpan Draf Baru</strong>.</p>
                </li>
                <li class="step">
                    <h3>C. Meninjau Usulan &amp; Merge ke Versi Baru</h3>
                    <ul>
                        <li>Di daftar <em>Usulan Redaksi Pasal</em>, beri status: <strong>Terima</strong>, <strong>Sebagian</strong>, <strong>Adopsi Rapat</strong>, atau <strong>Tolak</strong>.</li>
                        <li>Isi <em>Label versi hasil merge</em> (misal: <code>v1.1-hasil-rapat</code>), lalu klik <strong>Merge Usulan Diterima ke Versi Baru</strong>.</li>
                        <li>Sistem otomatis membuat snapshot versi baru dengan kode hash SHA-256 tanpa menghapus versi sebelumnya. Usulan yang sudah ter-merge tidak akan digabung ulang.</li>
                    </ul>
                </li>
            </ol>
        </section>

        {{-- TAB 3: FAQ --}}
        <section class="card hidden" id="panel-faq">
            <h2 style="margin:0 0 12px;font-size:18px;">Pertanyaan Umum (FAQ) &amp; Troubleshooting</h2>

            <details class="faq-item" open>
                <summary>Kenapa muncul pesan "Token API belum ditemukan di browser"?</summary>
                <p>Halaman daftar dokumen, diskusi, dan panel pengurus memanggil API terproteksi Sanctum. Pastikan Anda sudah login melalui portal utama sehingga token tersimpan di <code>localStorage</code> browser yang sama.</p>
            </details>

            <details class="faq-item">
                <summary>Kenapa saya tidak bisa mengirim usulan pasal baru?</summary>
                <p>Pengajuan usulan pasal oleh warga hanya dibuka ketika status dokumen adalah <strong>Pembahasan Warga</strong> (<code>public_consultation</code>). Jika statusnya sudah <em>Musyawarah / Kunci</em> atau <em>Berlaku</em>, form akan dikunci otomatis oleh sistem.</p>
            </details>

            <details class="faq-item">
                <summary>Kenapa tombol ubah status ke "Berlaku / Sah (published)" ditolak?</summary>
                <p>Sesuai kebijakan otorisasi (<code>RegulationPolicy</code>), pengesahan akhir ke status <code>published</code> hanya dapat dilakukan oleh akun <strong>Ketua Paguyuban/RT</strong> atau <strong>SystemAdmin</strong>. Sekretaris tetap dapat menyiapkan hingga tahap <code>deliberation</code>.</p>
            </details>

            <details class="faq-item">
                <summary>Apa arti tulisan "[Ayat kosong pada naskah sumber]" pada beberapa pasal?</summary>
                <p>Beberapa ayat (seperti Pasal 5 ayat 2, Pasal 9 ayat 3, Pasal 11 ayat 3, dan Pasal 14 ayat 2 pada <code>v1.0-final-draft</code>) sengaja dipertahankan sebagai penanda agar penomoran ayat berikutnya tidak bergeser diam-diam sebelum difinalisasi dalam rapat warga.</p>
            </details>

            <details class="faq-item">
                <summary>Apakah versi lama hilang setelah pengurus melakukan Merge?</summary>
                <p>Tidak. Setiap hasil <em>merge</em> maupun penyimpanan draf baru selalu menciptakan baris versi baru di tabel <code>regulation_versions</code> lengkap dengan sidik jari <code>SHA-256</code> untuk keperluan audit.</p>
            </details>
        </section>
    </main>

    <script>
        const tabBtns = document.querySelectorAll('.tab-btn');
        const panels = {
            warga: document.getElementById('panel-warga'),
            pengurus: document.getElementById('panel-pengurus'),
            faq: document.getElementById('panel-faq'),
        };

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                tabBtns.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                const target = btn.dataset.panel;
                Object.entries(panels).forEach(([key, el]) => {
                    el.classList.toggle('hidden', key !== target);
                });
            });
        });
    </script>
</body>
</html>