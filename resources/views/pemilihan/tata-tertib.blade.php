@extends('layouts.app')

@section('title', 'Tata Tertib Pemilihan Ketua RT 05B RW 02 — PPMT')
@section('subpage_title', 'Tata Tertib Pemilihan')
@section('subpage_back_url', '/pemilihan/kandidat')

@section('content')
<div x-data="ppmtPublicTatibPage()"
     class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

    <!-- Header Dokumen Tata Tertib -->
    <section class="bg-white rounded-2xl p-5 sm:p-7 border border-slate-200 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                Informasi Warga • Baca Saja
            </span>
            <span class="text-xs font-semibold text-slate-500" x-text="'Jadwal: ' + tatib.event_date_label"></span>
        </div>

        <div class="space-y-1 border-b border-slate-100 pb-4">
            <div class="text-[11px] font-extrabold uppercase tracking-widest text-slate-500"
                 x-text="tatib.subtitle + ' • ' + tatib.period"></div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight"
                x-text="tatib.title"></h1>
        </div>

        <!-- Pencarian Kata Kunci -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <input type="text"
                   x-model="search"
                   placeholder="Cari kata kunci pasal (misal: kuorum, daring, suara ganda, 20.30)..."
                   class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
            <button x-show="search.trim() !== ''"
                    x-cloak
                    type="button"
                    @click="search = ''"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 shrink-0 cursor-pointer">
                Reset
            </button>
        </div>

        <!-- Navigasi Cepat per Bab -->
        <div class="flex flex-wrap items-center gap-1.5 pt-1">
            <template x-for="ch in filteredChapters" :key="ch.code">
                <a :href="'#bab-' + slugify(ch.code)"
                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800 transition">
                    <span x-text="ch.code"></span>
                </a>
            </template>
        </div>
    </section>

    <!-- Jika Pencarian Tidak Menemukan Hasil -->
    <div x-show="filteredChapters.length === 0"
         x-cloak
         class="bg-white rounded-2xl p-8 text-center border border-slate-200 text-xs sm:text-sm text-slate-500">
        Tidak ada bab atau pasal yang cocok dengan kata kunci "<strong x-text="search"></strong>".
    </div>

    <!-- Isi Bab & Pasal -->
    <div class="space-y-6">
        <template x-for="ch in filteredChapters" :key="ch.code">
            <section :id="'bab-' + slugify(ch.code)"
                     class="bg-white rounded-2xl p-5 sm:p-7 border border-slate-200 shadow-2xs space-y-5 scroll-mt-20">

                <!-- Judul Bab -->
                <div class="border-b border-slate-200 pb-3 text-center sm:text-left">
                    <div class="text-xs font-extrabold uppercase tracking-widest text-emerald-700"
                         x-text="ch.code"></div>
                    <h2 class="text-base sm:text-lg font-black uppercase text-slate-900 mt-0.5"
                        x-text="ch.title"></h2>
                </div>

                <!-- Daftar Pasal -->
                <div class="space-y-6">
                    <template x-for="art in ch.articles" :key="art.number + '-' + art.title">
                        <article class="space-y-3">
                            <h3 class="text-sm sm:text-base font-extrabold text-slate-900">
                                <span x-text="art.number"></span>
                                <span x-show="art.title" x-text="': ' + art.title"></span>
                            </h3>

                            <div class="space-y-3.5 text-xs sm:text-sm text-slate-800 leading-relaxed">
                                <template x-for="(clause, cIdx) in art.clauses" :key="cIdx">
                                    <div class="flex items-start gap-2.5">
                                        <span class="font-mono font-extrabold text-slate-900 shrink-0 select-none"
                                              x-text="'(' + (cIdx + 1) + ')'"></span>

                                        <div class="flex-1 space-y-2">
                                            <p class="whitespace-pre-line"
                                               x-html="formatClauseHtml(typeof clause === 'string' ? clause : (clause.text || ''))"></p>

                                            <template x-if="typeof clause === 'object' && Array.isArray(clause.bullets) && clause.bullets.length > 0">
                                                <div class="space-y-1.5 pl-2 sm:pl-4">
                                                    <template x-for="(bullet, bIdx) in clause.bullets" :key="bIdx">
                                                        <div class="flex items-start gap-2">
                                                            <span class="font-semibold text-slate-800 shrink-0 select-none"
                                                                  x-text="toLetter(bIdx)"></span>
                                                            <span class="flex-1 whitespace-pre-line"
                                                                  x-html="formatClauseHtml(bullet)"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </article>
                    </template>
                </div>

            </section>
        </template>
    </div>

</div>

@push('scripts')
<script>
function ppmtPublicTatibPage() {
    const tatib = {
        "title": "TATA TERTIB PEMILIHAN KETUA RT 05B RW 02",
        "subtitle": "PERUMAHAN PESONA MANDIRI",
        "period": "Periode Kepengurusan Tahun 2026–2029",
        "event_date_label": "Sabtu, 19 Desember 2026",
        "status": "draft",
        "chapters": [
            {
                "code": "BAB I",
                "title": "KETENTUAN UMUM",
                "articles": [
                    {
                        "number": "Pasal 1",
                        "title": "",
                        "clauses": [
                            "Pemilihan Ketua RT 05B RW 02 Perumahan Pesona Mandiri dilaksanakan pada hari Sabtu, 19 Desember 2026, bertempat di samping Mushola Baitus Sujud Perumahan Pesona Mandiri, Desa Jeru, Kabupaten Malang.",
                            "Pemilihan dilaksanakan dengan metode campuran (hybrid), yaitu pemungutan suara secara langsung (luring) di Tempat Pemungutan Suara (TPS) dan pemungutan suara secara daring (e-voting) melalui laman resmi yang disediakan oleh Tim Formatur.",
                            "Penyelenggara, pengawas, sekaligus saksi dalam seluruh rangkaian pemungutan dan penghitungan suara adalah Tim Formatur yang telah dibentuk dan disepakati bersama."
                        ]
                    }
                ]
            },
            {
                "code": "BAB II",
                "title": "HAK PILIH DAN DAFTAR PEMILIH",
                "articles": [
                    {
                        "number": "Pasal 2",
                        "title": "",
                        "clauses": [
                            "Prinsip dasar pemungutan suara adalah 1 (satu) kavling berhak atas 1 (satu) hak suara.",
                            "Pemilik hak suara adalah warga yang secara nyata menghuni kavling di lingkungan Perumahan Pesona Mandiri — baik pemilik rumah maupun penyewa, keluarga/saudara, atau pihak lain yang menempati berdasarkan mandat/izin pemilik — sebagaimana tercatat dalam hasil pendataan resmi Tim Formatur.",
                            "Daftar pemilih yang mewakili masing-masing kavling telah ditetapkan oleh Tim Formatur sebelum hari pelaksanaan.",
                            "Apabila perwakilan kavling yang namanya tercantum dalam daftar pemilih berhalangan hadir di TPS, hak suara dapat digunakan oleh penghuni lain yang tinggal di kavling yang sama dengan melapor kepada petugas absensi.",
                            "Hak suara tidak dapat dialihkan atau diwakilkan kepada warga dari kavling lain."
                        ]
                    }
                ]
            },
            {
                "code": "BAB III",
                "title": "WAKTU DAN RANGKAIAN PELAKSANAAN",
                "articles": [
                    {
                        "number": "Pasal 3",
                        "title": "",
                        "clauses": [
                            {
                                "text": "Rangkaian acara pada hari Sabtu, 19 Desember 2026 diatur sebagai berikut:",
                                "bullets": [
                                    "19.00 – 19.30 WIB: Pengantar dari Tim Formatur dan penyampaian visi-misi Calon Ketua RT.",
                                    "19.30 – 20.30 WIB: Pemungutan suara (luring dan daring).",
                                    "20.30 WIB – selesai: Penghitungan suara dan penetapan hasil pemilihan."
                                ]
                            },
                            "Sesi acara pada pukul 19.00 – 19.30 WIB bersifat opsional bagi warga. Warga diperkenankan hadir kapan saja selama masa pemungutan suara berlangsung untuk langsung melakukan absensi, memberikan suara, dan meninggalkan lokasi.",
                            "Batas akhir pendaftaran (absensi) dan pemberian suara di TPS ditutup tepat pada pukul 20.30 WIB.",
                            "Apabila terjadi pergeseran waktu pada salah satu sesi acara akibat kebutuhan teknis, dinamika musyawarah, atau kondisi tertentu di lapangan, Tim Formatur berwenang melakukan penyesuaian jadwal secara proporsional dengan tetap menginformasikannya secara terbuka kepada peserta dan menyesuaikan batas akhir pemungutan suara serta waktu penghitungan suara."
                        ]
                    }
                ]
            },
            {
                "code": "BAB IV",
                "title": "MEKANISME PEMUNGUTAN SUARA LURING DAN DARING",
                "articles": [
                    {
                        "number": "Pasal 4",
                        "title": "Pemungutan Suara Luring (TPS)",
                        "clauses": [
                            "Pemilih yang hadir di TPS wajib mengisi daftar hadir/absensi sesuai nomor kavling untuk mendapatkan 1 (satu) lembar surat suara yang telah ditandatangani oleh Tim Formatur.",
                            "Pemberian suara dilakukan di bilik suara dengan cara mencoblos menggunakan alat coblos yang disediakan panitia.",
                            "Surat suara yang telah dicoblos dilipat kembali dan dimasukkan ke dalam kotak suara yang disediakan.",
                            "Apabila pemilih keliru dalam mencoblos atau mendapati surat suara dalam keadaan rusak sebelum dimasukkan ke kotak suara, pemilih dapat meminta surat suara pengganti kepada Tim Formatur maksimal 1 (satu) kali dengan menyerahkan surat suara yang rusak tersebut."
                        ]
                    },
                    {
                        "number": "Pasal 5",
                        "title": "Pemungutan Suara Daring (E-Voting)",
                        "clauses": [
                            "Pemungutan suara daring diperuntukkan khusus bagi penghuni kavling yang sedang bertugas di luar kota/piket kerja atau memiliki halangan mendesak sehingga tidak dapat hadir secara fisik di TPS.",
                            "Untuk menjaga ketertiban dan mencegah penyalahgunaan hak pilih, pendaftaran serta validasi akun/tautan pemilih daring dibuka oleh Tim Formatur mendekati waktu pemungutan suara (mulai pukul 18.00 WIB pada hari H) dan ditutup sebelum pemungutan suara berakhir.",
                            "Waktu akses pencoblosan daring dibuka dan ditutup bersamaan dengan jadwal pemungutan suara luring, yaitu pukul 19.30 – 20.30 WIB.",
                            "Sistem secara otomatis menolak suara daring yang masuk melewati pukul 20.30 WIB.",
                            "Tim Formatur melakukan verifikasi silang antara daftar hadir TPS dan data pemilih daring untuk memastikan tidak terjadi suara ganda (double voting) dari satu kavling yang sama. Apabila ditemukan suara ganda dari satu kavling, maka suara yang dianggap sah adalah suara luring di TPS."
                        ]
                    }
                ]
            },
            {
                "code": "BAB V",
                "title": "KRITERIA SURAT SUARA SAH DAN TIDAK SAH",
                "articles": [
                    {
                        "number": "Pasal 6",
                        "title": "",
                        "clauses": [
                            {
                                "text": "Surat suara luring dinyatakan SAH apabila:",
                                "bullets": [
                                    "Surat suara asli yang dikeluarkan dan disahkan oleh Tim Formatur;",
                                    "Terdapat bekas coblosan menggunakan alat coblos yang disediakan;",
                                    "Tanda coblos berada di dalam salah satu kotak calon (baik mengenai nomor urut, foto, maupun nama calon);",
                                    "Tanda coblos lebih dari satu kali selama masih berada di dalam satu kotak calon yang sama."
                                ]
                            },
                            {
                                "text": "Surat suara luring dinyatakan TIDAK SAH apabila:",
                                "bullets": [
                                    "Terdapat tanda coblos pada lebih dari satu kotak calon;",
                                    "Tanda coblos berada di luar seluruh kotak calon;",
                                    "Surat suara dicoblos menggunakan alat lain (misalnya disobek, atau dilubangi tidak wajar);",
                                    "Surat suara memuat tulisan, coretan, atau tanda pengenal apa pun;",
                                    "Surat suara tidak dicoblos sama sekali (kosong)."
                                ]
                            },
                            "Suara daring (e-voting) dinyatakan SAH apabila tercatat masuk ke dalam sistem resmi dalam rentang waktu pukul 19.30 – 20.30 WIB dan berasal dari kavling yang terverifikasi belum menggunakan hak pilihnya di TPS."
                        ]
                    }
                ]
            },
            {
                "code": "BAB VI",
                "title": "PENGHITUNGAN SUARA DAN PENETAPAN PEMENANG",
                "articles": [
                    {
                        "number": "Pasal 7",
                        "title": "",
                        "clauses": [
                            "Penghitungan suara dimulai tepat pada pukul 20.30 WIB tanpa mensyaratkan batas minimal kehadiran (kuorum) pemilih.",
                            "Penghitungan suara dilakukan secara terbuka di hadapan warga yang hadir oleh Tim Formatur, dengan menggabungkan perolehan suara luring dari kotak suara dan hasil rekapitulasi suara daring dari sistem.",
                            "Calon Ketua RT yang memperoleh suara sah terbanyak langsung ditetapkan sebagai Ketua RT 05B terpilih.",
                            "Apabila terdapat perolehan suara terbanyak yang sama persis (seri), penyelesaian dilakukan melalui mekanisme musyawarah mufakat antar calon yang dimediasi Tim Formatur.",
                            "Hasil penghitungan suara dituangkan ke dalam Berita Acara Pemilihan yang ditandatangani oleh seluruh anggota Tim Formatur dan disaksikan oleh warga yang hadir.",
                            "Agenda pengukuhan jabatan Ketua RT terpilih akan dijadwalkan pada pertemuan warga berikutnya bersama Pengurus RW 02."
                        ]
                    }
                ]
            },
            {
                "code": "BAB VII",
                "title": "PENUTUP",
                "articles": [
                    {
                        "number": "Pasal 8",
                        "title": "",
                        "clauses": [
                            "Seluruh warga diharapkan menjaga ketertiban, keamanan, dan kerukunan selama proses pemilihan berlangsung.",
                            "Hal-hal yang belum diatur dalam Tata Tertib ini akan diputuskan secara musyawarah oleh Tim Formatur demi kelancaran jalannya pemilihan."
                        ]
                    }
                ]
            }
        ]
    };

    // Daftar frasa yang ditebalkan (bold)
    const boldPhrases = [
        "Sabtu, 19 Desember 2026",
        "Mushola Baitus Sujud Perumahan Pesona Mandiri, Desa Jeru, Kabupaten Malang",
        "Tempat Pemungutan Suara (TPS)",
        "Tim Formatur",
        "1 (satu) kavling berhak atas 1 (satu) hak suara",
        "tidak dapat dialihkan atau diwakilkan kepada warga dari kavling lain",
        "19.00 – 19.30 WIB:",
        "19.30 – 20.30 WIB:",
        "20.30 WIB – selesai:",
        "19.00 – 19.30 WIB",
        "19.30 – 20.30 WIB",
        "18.00 WIB",
        "20.30 WIB",
        "1 (satu) lembar surat suara",
        "maksimal 1 (satu) kali",
        "suara ganda",
        "suara yang dianggap sah adalah suara luring di TPS",
        "TIDAK SAH",
        "SAH",
        "tanpa mensyaratkan batas minimal kehadiran (kuorum)",
        "suara sah terbanyak",
        "Ketua RT 05B terpilih",
        "musyawarah mufakat antar calon yang dimediasi Tim Formatur",
        "Berita Acara Pemilihan",
        "Pengurus RW 02"
    ];

    // Daftar istilah asing / khusus yang dimiringkan (italic)
    const italicPhrases = [
        "hybrid",
        "e-voting",
        "double voting"
    ];

    return {
        tatib,
        search: '',

        slugify(text) {
            return String(text || '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        },

        toLetter(index) {
            const idx = Number(index || 0);
            return String.fromCharCode(97 + idx) + '.';
        },

        escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        escapeRegex(str) {
            return String(str || '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        },

        formatClauseHtml(rawText) {
            let html = this.escapeHtml(rawText);

            // 1. Terapkan penebalan (bold) untuk kata/frasa kunci
            const sortedBold = [...boldPhrases].sort((a, b) => b.length - a.length);
            sortedBold.forEach(phrase => {
                const escaped = this.escapeHtml(phrase);
                const regex = new RegExp('(?<![A-Za-z0-9_])' + this.escapeRegex(escaped) + '(?![A-Za-z0-9_])', 'g');
                html = html.replace(regex, '<strong class="font-bold text-slate-950">$&</strong>');
            });

            // 2. Terapkan cetak miring (italic) untuk istilah asing
            const sortedItalic = [...italicPhrases].sort((a, b) => b.length - a.length);
            sortedItalic.forEach(term => {
                const escaped = this.escapeHtml(term);
                const regex = new RegExp('(?<![A-Za-z0-9_])' + this.escapeRegex(escaped) + '(?![A-Za-z0-9_])', 'gi');
                html = html.replace(regex, '<em class="italic font-medium text-slate-900">$&</em>');
            });

            // 3. Sorot hasil pencarian jika kotak cari sedang diisi
            const q = (this.search || '').trim();
            if (q.length >= 2) {
                const escapedQ = this.escapeHtml(q);
                const searchRegex = new RegExp('(' + this.escapeRegex(escapedQ) + ')(?![^<]*>)', 'gi');
                html = html.replace(searchRegex, '<mark class="bg-amber-200/80 text-slate-950 px-0.5 rounded">$1</mark>');
            }

            return html;
        },

        clauseToSearchText(clause) {
            if (typeof clause === 'string') return clause;
            if (clause && typeof clause === 'object') {
                const mainText = String(clause.text || '');
                const bulletsText = Array.isArray(clause.bullets) ? clause.bullets.join(' ') : '';
                return mainText + ' ' + bulletsText;
            }
            return '';
        },

        get filteredChapters() {
            const q = (this.search || '').trim().toLowerCase();
            const chapters = Array.isArray(this.tatib.chapters) ? this.tatib.chapters : [];
            if (!q) return chapters;

            return chapters
                .map(ch => {
                    const chMatch =
                        String(ch.code || '').toLowerCase().includes(q) ||
                        String(ch.title || '').toLowerCase().includes(q);

                    const matchingArticles = (ch.articles || []).filter(art => {
                        const inTitle =
                            String(art.number || '').toLowerCase().includes(q) ||
                            String(art.title || '').toLowerCase().includes(q);
                        const inClauses = (art.clauses || []).some(c =>
                            this.clauseToSearchText(c).toLowerCase().includes(q)
                        );
                        return inTitle || inClauses;
                    });

                    if (chMatch) return ch;
                    if (matchingArticles.length > 0) {
                        return Object.assign({}, ch, { articles: matchingArticles });
                    }
                    return null;
                })
                .filter(Boolean);
        }
    };
}
</script>
@endpush
@endsection