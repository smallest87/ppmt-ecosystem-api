{{-- resources/views/tata-tertib/panduan.blade.php --}}
@extends('layouts.app')

@section('title', 'Panduan & FAQ Fitur Tata Tertib — RT.05B RW.02 PPMT')
@section('subpage_title', 'Panduan & FAQ Tata Tertib')
@section('subpage_back_url', route('warga.tata-tertib.index'))

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <section class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 sm:p-6 shadow-sm flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5 max-w-2xl">
            <h1 class="text-xl sm:text-2xl font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Panduan Teknis Fitur Tata Tertib &amp; Pra-Aturan</h1>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed">
                Halaman ini menjelaskan alur penggunaan portal Tata Tertib untuk <strong>Warga</strong> dan <strong>Pengurus</strong>, arti setiap status dokumen, serta jawaban atas kendala teknis yang paling sering ditemui.
            </p>
        </div>
        <a href="{{ route('pengurus.tata-tertib') }}"
           class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-rumah-sage text-white hover:opacity-90 transition">
            Panel Pengurus
        </a>
    </section>

    <div class="flex flex-wrap gap-2" role="tablist">
        <button type="button" class="tab-guide active px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border border-rumah-sage bg-rumah-sage text-white cursor-pointer transition" data-panel="warga">Panduan Warga</button>
        <button type="button" class="tab-guide px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-panel="pengurus">Panduan Pengurus</button>
        <button type="button" class="tab-guide px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-panel="faq">FAQ &amp; Kendala Teknis</button>
    </div>

    {{-- TAB 1: WARGA --}}
    <section id="panel-warga" class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Panduan Penggunaan untuk Warga</h2>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Seluruh naskah peraturan resmi maupun draf pra-aturan dapat dibaca, dicetak, dan didiskusikan langsung melalui portal.</p>
        </div>

        <ol class="space-y-3">
            <li class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-4 bg-rumah-sand/25 dark:bg-[#26231F]/60">
                <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]">1. Cari &amp; Filter Dokumen di <code class="font-mono text-xs">/warga/tata-tertib</code></h3>
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-1">Gunakan chip filter status (<em>Semua</em>, <em>Berlaku</em>, <em>Pembahasan Warga</em>, <em>Review Pengurus</em>, <em>Arsip</em>) atau kolom pencarian untuk menemukan nomor dokumen, judul, atau kata kunci.</p>
            </li>
            <li class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-4 bg-rumah-sand/25 dark:bg-[#26231F]/60">
                <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]">2. Baca Naskah &amp; Simpan PDF di <code class="font-mono text-xs">/warga/tata-tertib/{slug}</code></h3>
                <ul class="list-disc pl-5 mt-1.5 space-y-1 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">
                    <li>Di <strong>desktop</strong>, gunakan panel kiri <em>Struktur Naskah</em> untuk melompat ke BAB atau Pasal tertentu.</li>
                    <li>Di <strong>HP</strong>, buka menu <em>Navigasi BAB &amp; Pasal</em> di bagian atas.</li>
                    <li>Klik <strong>Cetak / Simpan PDF</strong> untuk mencetak atau menyimpan naskah bersih (tombol &amp; panel navigasi otomatis disembunyikan).</li>
                </ul>
            </li>
            <li class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-4 bg-rumah-sand/25 dark:bg-[#26231F]/60">
                <h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]">3. Ikut Diskusi &amp; Usulan Redaksi di <code class="font-mono text-xs">/warga/tata-tertib/{slug}/diskusi</code></h3>
                <ul class="list-disc pl-5 mt-1.5 space-y-1 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">
                    <li>Klik tombol <strong>Diskusi / Usulan</strong> di bagian atas pasal agar form otomatis mengarah ke <code>target_path</code> pasal tersebut.</li>
                    <li>Gunakan tab <strong>Utas Diskusi</strong> untuk bertanya, memberi saran, dukungan, atau keberatan.</li>
                    <li>Gunakan tab <strong>Usulan Redaksi Pasal</strong> untuk mengajukan perubahan (<em>edit</em>), klarifikasi, penambahan (<em>insert</em>), atau penghapusan (<em>delete</em>) beserta alasannya.</li>
                    <li>Berikan suara pada usulan warga lain dengan tombol <strong>Dukung</strong>, <strong>Netral</strong>, atau <strong>Keberatan</strong>.</li>
                </ul>
            </li>
        </ol>
    </section>

    {{-- TAB 2: PENGURUS --}}
    <section id="panel-pengurus" class="hidden bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Panduan Teknis untuk Pengurus</h2>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Akses <code class="font-mono text-xs">/pengurus/tata-tertib</code> menggunakan akun yang sudah login dengan peran <em>SystemAdmin</em>, <em>Ketua</em>, <em>Sekretaris</em>, atau <em>Koordinator Formatur</em>.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs sm:text-sm border-collapse">
                <thead>
                    <tr class="bg-rumah-sand/50 dark:bg-[#26231F] text-left text-rumah-charcoal dark:text-[#F3EFE6]">
                        <th class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2 font-bold">Status</th>
                        <th class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2 font-bold">Siapa yang Bisa Melihat</th>
                        <th class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2 font-bold">Fungsi</th>
                    </tr>
                </thead>
                <tbody class="text-rumah-pebble dark:text-[#B5ADA0]">
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A]">draft</span> Draft Internal</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Pengurus saja</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Penyusunan naskah awal sebelum ditinjau antar seksi.</td>
                    </tr>
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200">in_review</span> Review Pengurus</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Pengurus saja</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Penyelarasan internal bersama Ketua, Sekretaris, dan Seksi terkait.</td>
                    </tr>
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A]">public_consultation</span> Pembahasan Warga</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Warga &amp; Pengurus</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Dibuka untuk komentar, utas diskusi, dan pengajuan usulan pasal.</td>
                    </tr>
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200">deliberation</span> Musyawarah / Kunci</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Warga &amp; Pengurus</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Naskah dikunci sementara menjelang rapat/musyawarah warga.</td>
                    </tr>
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-[#242C1A] text-emerald-800 dark:text-[#C5DC9E]">published</span> Berlaku / Sah</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Warga &amp; Pengurus</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Disahkan resmi sebagai aturan berlaku (hanya <strong>Ketua</strong> atau <strong>Admin</strong>).</td>
                    </tr>
                    <tr>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6]">archived</span> Arsip</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Warga &amp; Pengurus</td>
                        <td class="border border-rumah-pebble/25 dark:border-[#38332C] px-3 py-2">Dokumen historis yang sudah digantikan versi/aturan baru.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- TAB 3: FAQ --}}
    <section id="panel-faq" class="hidden bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 sm:p-6 shadow-sm space-y-3">
        <h2 class="text-lg font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Pertanyaan Umum (FAQ) &amp; Troubleshooting</h2>

        <details class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-3.5 bg-rumah-sand/25 dark:bg-[#26231F]/60" open>
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Kenapa muncul pesan "Token API belum ditemukan di browser"?</summary>
            <p class="mt-2 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Halaman daftar dokumen, diskusi, dan panel pengurus memanggil API terproteksi Sanctum. Pastikan Anda sudah login melalui portal utama sehingga token tersimpan di <code>localStorage</code> browser yang sama.</p>
        </details>

        <details class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-3.5 bg-rumah-sand/25 dark:bg-[#26231F]/60">
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Kenapa saya tidak bisa mengirim usulan pasal baru?</summary>
            <p class="mt-2 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Pengajuan usulan pasal oleh warga hanya dibuka ketika status dokumen adalah <strong>Pembahasan Warga</strong> (<code>public_consultation</code>). Jika statusnya sudah <em>Musyawarah / Kunci</em> atau <em>Berlaku</em>, form akan dikunci otomatis oleh sistem.</p>
        </details>

        <details class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-3.5 bg-rumah-sand/25 dark:bg-[#26231F]/60">
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Kenapa tombol ubah status ke "Berlaku / Sah (published)" ditolak?</summary>
            <p class="mt-2 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Sesuai kebijakan otorisasi (<code>RegulationPolicy</code>), pengesahan akhir ke status <code>published</code> hanya dapat dilakukan oleh akun <strong>Ketua Paguyuban/RT</strong> atau <strong>SystemAdmin</strong>. Sekretaris tetap dapat menyiapkan hingga tahap <code>deliberation</code>.</p>
        </details>

        <details class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-3.5 bg-rumah-sand/25 dark:bg-[#26231F]/60">
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Apa arti tulisan "[Ayat kosong pada naskah sumber]" pada beberapa pasal?</summary>
            <p class="mt-2 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Beberapa ayat (seperti Pasal 5 ayat 2, Pasal 9 ayat 3, Pasal 11 ayat 3, dan Pasal 14 ayat 2 pada <code>v1.0-final-draft</code>) sengaja dipertahankan sebagai penanda agar penomoran ayat berikutnya tidak bergeser diam-diam sebelum difinalisasi dalam rapat warga.</p>
        </details>

        <details class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-3.5 bg-rumah-sand/25 dark:bg-[#26231F]/60">
            <summary class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6] cursor-pointer">Apakah versi lama hilang setelah pengurus melakukan Merge?</summary>
            <p class="mt-2 text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0]">Tidak. Setiap hasil <em>merge</em> maupun penyimpanan draf baru selalu menciptakan baris versi baru di tabel <code>regulation_versions</code> lengkap dengan sidik jari <code>SHA-256</code> untuk keperluan audit.</p>
        </details>
    </section>
</div>

<script>
    (function () {
        const tabBtns = document.querySelectorAll('.tab-guide');
        const panels = {
            warga: document.getElementById('panel-warga'),
            pengurus: document.getElementById('panel-pengurus'),
            faq: document.getElementById('panel-faq'),
        };

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                tabBtns.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-rumah-sage', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('border-rumah-sage', active);
                    b.classList.toggle('bg-rumah-white', !active);
                    b.classList.toggle('dark:bg-[#1D1B18]', !active);
                    b.classList.toggle('text-rumah-pebble', !active);
                    b.classList.toggle('dark:text-[#B5ADA0]', !active);
                    b.classList.toggle('border-rumah-pebble/30', !active);
                    b.classList.toggle('dark:border-[#433D35]', !active);
                });
                const target = btn.dataset.panel;
                Object.entries(panels).forEach(([key, el]) => {
                    el.classList.toggle('hidden', key !== target);
                });
            });
        });
    })();
</script>
@endsection