@extends('layouts.app')

@section('title', 'Keuangan & Pembahasan Anggaran Warga — PPMT Digital')

@section('content')
<div x-data="ppmtWargaKeuanganMockup()" class="max-w-6xl mx-auto px-4 py-8 space-y-6">

    <!-- Header Halaman (Gaya Seragam Komunitas) -->
    <div class="bg-rumah-white dark:bg-[#1D1B18] p-4 sm:p-5 rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]">Keuangan &amp; Pembahasan Anggaran Warga</h1>
            <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Mockup alur pagu anggaran Paguyuban &bull; Terhubung dengan Agenda, Notulensi, Tatib, Pengumuman &amp; keterlibatan warga.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="/warga"
               class="px-3 py-1.5 rounded-xl bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border border-rumah-pebble/30 dark:border-[#38332C] text-xs font-bold transition">
                &larr; Hub Warga
            </a>
            <a href="/dashboard"
               class="px-3 py-1.5 rounded-xl bg-rumah-sage/20 dark:bg-[#242C1A] text-rumah-charcoal dark:text-[#C5DC9E] border border-rumah-sage/40 text-xs font-bold transition">
                Beranda
            </a>
        </div>
    </div>

    <!-- Layout Grid 12 Kolom (Sidebar Kiri + Konten Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- SIDEBAR KIRI / BARIS TILE MOBILE -->
        <aside class="lg:col-span-3 space-y-4 lg:sticky lg:top-6 min-w-0">
            <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-xl lg:rounded-2xl border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm overflow-hidden">
                <div class="hidden lg:flex px-4 py-3 bg-rumah-sand/70 dark:bg-[#26231F] border-b border-rumah-pebble/20 dark:border-[#38332C] items-center gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rumah-charcoal dark:text-[#F3EFE6]">Navigasi Pembahasan</span>
                </div>

                <nav class="no-scrollbar p-1.5 lg:p-2 flex flex-row lg:flex-col items-stretch gap-1 overflow-x-auto lg:overflow-visible text-xs font-bold" aria-label="Navigasi Keuangan Warga">
                    <button type="button"
                            @click="section = 'pembahasan'"
                            :class="section === 'pembahasan' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[76px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-tight truncate w-full">Pagu &amp; Pos</span>
                        <span class="hidden lg:inline text-[11px] opacity-70">&rsaquo;</span>
                    </button>

                    <button type="button"
                            @click="section = 'keterlibatan'"
                            :class="section === 'keterlibatan' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[76px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-tight truncate w-full">Suara Warga</span>
                        <span class="hidden lg:inline text-[11px] opacity-70">&rsaquo;</span>
                    </button>

                    <button type="button"
                            @click="section = 'rujukan'"
                            :class="section === 'rujukan' ? 'bg-rumah-charcoal dark:bg-rumah-amber text-white dark:text-rumah-charcoal shadow-xs' : 'text-rumah-pebble dark:text-[#B5ADA0] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] hover:text-rumah-charcoal dark:hover:text-white'"
                            class="relative w-[76px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition cursor-pointer flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-tight truncate w-full">Jejak Rapat</span>
                        <span class="hidden lg:inline text-[11px] opacity-70">&rsaquo;</span>
                    </button>

                    <div class="hidden lg:block my-2 border-t border-rumah-pebble/15 dark:border-[#322E28]"></div>

                    <a href="/komunitas/agenda"
                       class="relative w-[76px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-tight truncate w-full">Agenda</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>

                    <a href="/komunitas?tab=minutes"
                       class="relative w-[76px] h-[68px] lg:w-full lg:h-auto shrink-0 p-1 lg:px-3 lg:py-2 rounded-lg lg:rounded-xl transition flex flex-col lg:flex-row items-center justify-center lg:justify-between gap-1 lg:gap-2 text-center lg:text-left text-rumah-charcoal dark:text-[#C5DC9E] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] lg:bg-rumah-sage/15 lg:dark:bg-[#242C1A]/70 lg:border lg:border-rumah-sage/30">
                        <span class="text-[10px] lg:text-xs font-semibold lg:font-bold leading-tight truncate w-full">Notulensi</span>
                        <span class="hidden lg:inline text-[11px] shrink-0">&nearr;</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- KONTEN UTAMA KANAN (9 KOLOM) -->
        <div class="lg:col-span-9 space-y-6 min-w-0">

            <!-- Banner Gelap Ringkasan (Gaya Seragam Komunitas) -->
            <div class="bg-rumah-charcoal dark:bg-[#26231F] text-white rounded-2xl p-5 sm:p-6 shadow-sm border border-rumah-pebble/20 dark:border-[#38332C] flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-rumah-amber/20 border border-rumah-amber/35 text-rumah-amber text-[11px] font-bold">
                        <span x-text="activeDiscussion.stageLabel + ' • ' + activeDiscussion.modeLabel"></span>
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold" x-text="activeDiscussion.title"></h2>
                    <p class="text-xs text-rumah-sand/85 leading-relaxed" x-text="activeDiscussion.summary"></p>
                </div>
                <div class="grid grid-cols-2 gap-3 shrink-0">
                    <div class="bg-white/10 border border-white/15 rounded-xl px-4 py-3 text-center">
                        <div class="text-sm sm:text-base font-extrabold text-[#E6B85C]" x-text="summary.pagu"></div>
                        <div class="text-[11px] text-rumah-sand/85">Pagu Dibahas</div>
                    </div>
                    <div class="bg-white/10 border border-white/15 rounded-xl px-4 py-3 text-center">
                        <div class="text-sm sm:text-base font-extrabold text-[#9CB576]" x-text="summary.saldo"></div>
                        <div class="text-[11px] text-rumah-sand/85">Saldo Kas</div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 1: PAGU & POS ANGGARAN -->
            <section x-show="section === 'pembahasan'" x-cloak class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                    <div>
                        <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Rincian Pos Pagu Anggaran (Mockup)</h3>
                        <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Realisasi terpakai saat ini: <strong class="text-rumah-sage dark:text-[#9CB576]" x-text="summary.realisasi"></strong></p>
                    </div>
                    <span class="text-xs font-mono text-rumah-pebble dark:text-[#B5ADA0]" x-text="activeDiscussion.period"></span>
                </div>

                <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] border border-rumah-pebble/25 dark:border-[#38332C] rounded-xl overflow-hidden">
                    <template x-for="pos in activeDiscussion.items" :key="pos.name">
                        <div class="px-4 py-3.5 bg-rumah-sand/35 dark:bg-[#26231F]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="pos.name"></div>
                                <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0]" x-text="pos.note"></div>
                            </div>
                            <div class="text-sm font-extrabold font-mono text-rumah-charcoal dark:text-[#F3EFE6] shrink-0" x-text="pos.amount"></div>
                        </div>
                    </template>
                </div>
            </section>

            <!-- BAGIAN 2: KETERLIBATAN WARGA (OFFLINE VS ONLINE) -->
            <section x-show="section === 'keterlibatan'" x-cloak class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                    <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Keterlibatan Warga: Rapat Offline vs. Diskusi Online</h3>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Menghimpun dinamika tatap muka dan catatan online dalam satu pembahasan yang sama.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1">
                        <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Rapat Tatap Muka (Offline)</div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="activeDiscussion.participation.offlineNote"></p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1">
                        <div class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Keterlibatan Online</div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="activeDiscussion.participation.onlineNote"></p>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Catatan &amp; Tanggapan Warga (Mockup)</div>
                    <div class="divide-y divide-rumah-pebble/15 dark:divide-[#322E28] border border-rumah-pebble/25 dark:border-[#38332C] rounded-xl overflow-hidden">
                        <template x-for="note in activeDiscussion.participation.notes" :key="note.id">
                            <div class="px-4 py-3 space-y-1 bg-rumah-sand/30 dark:bg-[#26231F]/50">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="note.author + ' • ' + note.unit"></span>
                                    <span class="px-2 py-0.5 rounded bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] text-[10px] font-bold text-rumah-pebble dark:text-[#B5ADA0]" x-text="note.channel"></span>
                                </div>
                                <p class="text-xs text-rumah-charcoal dark:text-[#EAE4D7] leading-relaxed" x-text="note.message"></p>
                            </div>
                        </template>
                    </div>
                </div>

                <form @submit.prevent="addMockNote()" class="pt-2 flex flex-col sm:flex-row gap-2">
                    <input type="text"
                           x-model="draftNote"
                           placeholder="Tulis catatan / pertanyaan online warga (simulasi mockup)..."
                           class="flex-1 rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#EAE4D7] border-rumah-pebble/35 dark:border-[#38332C] text-xs">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rumah-amber hover:bg-rumah-amber/90 text-rumah-charcoal text-xs font-extrabold transition cursor-pointer shrink-0">
                        Kirim Catatan
                    </button>
                </form>
            </section>

            <!-- BAGIAN 3: JEJAK ENTITAS TERKAIT (AGENDA, NOTULENSI, TATIB, PENGUMUMAN) -->
            <section x-show="section === 'rujukan'" x-cloak class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm space-y-4">
                <div class="border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                    <h3 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Entitas Terkait Pembahasan Anggaran</h3>
                    <p class="text-xs text-rumah-pebble dark:text-[#B5ADA0] mt-0.5">Menghubungkan pagu anggaran dengan agenda rapat, notulensi, tata tertib, dan pengumuman.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                    <div class="p-4 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1.5">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Agenda Rapat</div>
                        <div class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6]" x-text="activeDiscussion.agenda.title"></div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0]" x-text="activeDiscussion.agenda.schedule + ' • ' + activeDiscussion.agenda.location"></p>
                    </div>

                    <div class="p-4 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1.5">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Notulensi Rapat</div>
                        <div class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6]" x-text="activeDiscussion.notulensi.title"></div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="activeDiscussion.notulensi.excerpt"></p>
                    </div>

                    <div class="p-4 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1.5">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Tata Tertib (Tatib)</div>
                        <div class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6]" x-text="activeDiscussion.tatib.title"></div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="activeDiscussion.tatib.summary"></p>
                    </div>

                    <div class="p-4 rounded-xl bg-rumah-sand/50 dark:bg-[#26231F] border border-rumah-pebble/20 dark:border-[#38332C] space-y-1.5">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">Pengumuman Terkait</div>
                        <div class="font-bold text-sm text-rumah-charcoal dark:text-[#F3EFE6]" x-text="activeDiscussion.pengumuman.title"></div>
                        <p class="text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="activeDiscussion.pengumuman.summary"></p>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>

@push('scripts')
<script>
function ppmtWargaKeuanganMockup() {
    return {
        section: 'pembahasan',
        draftNote: '',
        summary: {
            saldo: 'Rp 14.250.000',
            pagu: 'Rp 24.000.000',
            realisasi: 'Rp 9.750.000 (40,6%)'
        },
        activeDiscussion: {
            title: 'Pembahasan & Penerimaan Pagu Anggaran Kas Lingkungan PPMT',
            period: 'Periode Des 2026',
            stageLabel: 'Diterima Paguyuban',
            modeLabel: 'Offline + Online',
            summary: 'Pagu anggaran hasil rapat yang diterima Paguyuban PPMT dan dapat dicermati serta ditanggapi warga berdasarkan Agenda, Notulensi, dan Tatib.',
            items: [
                {
                    name: 'Operasional Lingkungan',
                    note: 'Kebutuhan administrasi, koordinasi rutin, dan pendukung kegiatan paguyuban.',
                    amount: 'Rp 6.000.000'
                },
                {
                    name: 'Pemeliharaan Fasilitas, Keamanan & Kebersihan',
                    note: 'Perawatan lampu/fasos, dukungan keamanan lingkungan, dan kebersihan bersama.',
                    amount: 'Rp 13.500.000'
                },
                {
                    name: 'Cadangan Tak Terduga',
                    note: 'Dana penyangga kebutuhan mendesak lingkungan sesuai ketentuan TATIB.',
                    amount: 'Rp 4.500.000'
                }
            ],
            agenda: {
                title: 'Musyawarah Warga & Pembahasan Pagu Anggaran Kas Lingkungan PPMT',
                schedule: '06 Des 2026 • 19.30 – 21.00 WIB',
                location: 'Balai / Fasos Perumahan Pesona Mandiri Turen (PPMT)'
            },
            notulensi: {
                title: 'Hasil Musyawarah Warga — Pembahasan Pagu Anggaran Kas Lingkungan PPMT',
                excerpt: 'Mencatat kehadiran warga, dinamika tanggapan pos anggaran, serta kesepakatan pagu untuk diterima Paguyuban.'
            },
            tatib: {
                title: 'Tatib Musyawarah Warga & Pengelolaan Keuangan Paguyuban PPMT',
                summary: 'Mengatur alur pembahasan, batas kewenangan pagu, serta transparansi pencatatan realisasi.'
            },
            pengumuman: {
                title: 'Undangan Musyawarah Warga: Pembahasan Pagu Anggaran Kas Lingkungan PPMT',
                summary: 'Menyiarkan panggilan diskusi dan informasi hasil ketetapan pagu kepada warga.'
            },
            participation: {
                offlineNote: 'Warga hadir di Balai / Fasos PPMT sesuai jadwal agenda; kesepakatan forum dicatat di NOTULENSI.',
                onlineNote: 'Warga dapat menyampaikan catatan/pertanyaan tertulis untuk dirangkum dalam pembahasan.',
                notes: [
                    {
                        id: 1,
                        author: 'Warga Blok A',
                        unit: 'A-04',
                        channel: 'Catatan Online',
                        message: 'Mohon prioritas pemeliharaan penerangan titik gelap dan kejelasan batas pos cadangan tak terduga.'
                    },
                    {
                        id: 2,
                        author: 'Warga Blok B',
                        unit: 'B-11',
                        channel: 'Forum Offline (06 Des 2026)',
                        message: 'Sepakat pagu dijalankan Paguyuban dengan rekap realisasi rutin yang mudah dipantau.'
                    }
                ]
            }
        },
        addMockNote() {
            const text = (this.draftNote || '').trim();
            if (!text) return;
            this.activeDiscussion.participation.notes.unshift({
                id: Date.now(),
                author: 'Anda (Pratinjau Warga)',
                unit: 'PPMT',
                channel: 'Catatan Online (Mockup)',
                message: text
            });
            this.draftNote = '';
        }
    }
}
</script>
@endpush
@endsection