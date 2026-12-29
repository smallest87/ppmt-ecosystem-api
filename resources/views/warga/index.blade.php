@extends('layouts.app')

@section('title', 'Ruang Warga — PPMT Digital')

@section('content')
<div x-data="ppmtWargaHubMockup()" class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">
    <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 sm:p-6 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] mb-1.5">
                Milestone 1 &bull; Mockup Rute /warga
            </span>
            <h1 class="text-lg sm:text-xl font-bold text-rumah-charcoal dark:text-[#F3EFE6]">
                Ruang Detail &amp; Partisipasi Warga
            </h1>
            <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] mt-1">
                Ringkasan lintas domain ada di <a href="/dashboard" class="underline font-semibold text-rumah-sage dark:text-[#9CB576]">Beranda</a>; halaman di bawah <code class="font-mono">/warga</code> memuat rincian dan interaksi per entitas.
            </p>
        </div>
        <a href="/dashboard"
           class="px-4 py-2 rounded-xl border border-rumah-pebble/30 dark:border-[#38332C] text-xs font-bold text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/60 dark:hover:bg-[#26231F] transition self-start sm:self-center shrink-0">
            &larr; Kembali ke Beranda
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="item in modules" :key="item.slug">
            <div class="bg-rumah-white dark:bg-[#1D1B18] rounded-2xl p-5 border border-rumah-pebble/25 dark:border-[#38332C] shadow-sm flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]" x-text="item.tag"></span>
                        <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-rumah-sand dark:bg-[#26231F] text-rumah-pebble dark:text-[#B5ADA0]" x-text="item.badge"></span>
                    </div>
                    <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]" x-text="item.title"></h2>
                    <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-relaxed" x-text="item.summary"></p>
                </div>

                <div class="pt-2">
                    <a :href="item.href"
                       class="w-full py-2 px-4 rounded-xl bg-rumah-sage hover:bg-rumah-sage/90 text-white text-xs font-bold inline-flex items-center justify-center transition">
                        Buka Detail &rarr;
                    </a>
                </div>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
function ppmtWargaHubMockup() {
    return {
        modules: [
            {
                slug: 'tata-tertib',
                tag: 'Aturan Lingkungan',
                badge: 'Aktif',
                title: 'Tata Tertib & Pra-Aturan',
                summary: 'Baca naskah peraturan RT.05B RW.02, panduan, serta utas diskusi dan usulan pasal.',
                href: '/warga/tata-tertib'
            },
            {
                slug: 'keuangan',
                tag: 'Keuangan & Anggaran',
                badge: 'Mockup Aktif',
                title: 'Rincian Kas, Pagu & Musyawarah RAB',
                summary: 'Lihat pos anggaran disahkan, realisasi pengeluaran, serta draf rencana anggaran yang sedang dibuka untuk tanggapan warga.',
                href: '/warga/keuangan'
            },
            {
                slug: 'agenda',
                tag: 'Agenda Lingkungan',
                badge: 'Tahap Berikutnya',
                title: 'Jadwal & Notulensi Forum Warga',
                summary: 'Rincian kegiatan rutin, kerja bakti, dan forum musyawarah warga PPMT.',
                href: '/komunitas/agenda'
            },
            {
                slug: 'aspirasi',
                tag: 'Suara Warga',
                badge: 'Tahap Berikutnya',
                title: 'Aspirasi & Dukungan Kolektif',
                summary: 'Pantau usulan lingkungan dan progres tindak lanjutnya.',
                href: '/warga'
            }
        ]
    }
}
</script>
@endpush
@endsection