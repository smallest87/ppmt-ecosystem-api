@extends('layouts.app')

@section('title', ($pageTitle ?? 'Profil Kandidat Pemilihan') . ' — PPMT')

@push('meta')
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="PPMT Digital">
    <meta property="og:title" content="{{ $ogTitle ?? 'Profil Kandidat Pemilihan — PPMT' }}">
    <meta property="og:description" content="{{ $ogDescription ?? 'Daftar calon tetap, nomor urut, dan visi-misi pemilihan warga PPMT.' }}">
    <meta property="og:image" content="{{ $ogImage ?? url('/images/pemilihan-kandidat-banner.png') }}">
    <meta property="og:image:secure_url" content="{{ $ogImage ?? url('/images/pemilihan-kandidat-banner.png') }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1280">
    <meta property="og:image:height" content="720">
    <meta property="og:url" content="{{ $ogUrl ?? url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle ?? 'Profil Kandidat Pemilihan — PPMT' }}">
    <meta name="twitter:description" content="{{ $ogDescription ?? 'Daftar calon tetap, nomor urut, dan visi-misi pemilihan warga PPMT.' }}">
    <meta name="twitter:image" content="{{ $ogImage ?? url('/images/pemilihan-kandidat-banner.png') }}">
@endpush

@php
    $parseVisionMission = static function (?string $raw): array {
        $text = trim((string) $raw);
        if ($text === '') {
            return [
                'has_structured' => false,
                'visions' => [],
                'missions' => [],
                'raw' => '',
            ];
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $normalized)), fn ($l) => $l !== ''));

        $visionItems = [];
        $missionItems = [];
        $mode = null;

        foreach ($lines as $line) {
            if (preg_match('/^(visi)\s*[:\-–—]?$/i', $line)) {
                $mode = 'vision';
                continue;
            }
            if (preg_match('/^(visi)\s*[:\-–—]\s*(.+)$/i', $line, $m)) {
                $mode = 'vision';
                $cleaned = preg_replace('/^([\-\*•]+|\d+[\.\)])\s*/u', '', trim($m[2]));
                if ($cleaned !== '') {
                    $visionItems[] = $cleaned;
                }
                continue;
            }
            if (preg_match('/^(misi)\s*[:\-–—]?$/i', $line)) {
                $mode = 'mission';
                continue;
            }
            if (preg_match('/^(misi)\s*[:\-–—]\s*(.+)$/i', $line, $m)) {
                $mode = 'mission';
                $cleaned = preg_replace('/^([\-\*•]+|\d+[\.\)])\s*/u', '', trim($m[2]));
                if ($cleaned !== '') {
                    $missionItems[] = $cleaned;
                }
                continue;
            }

            $cleanedLine = preg_replace('/^([\-\*•]+|\d+[\.\)])\s*/u', '', $line);
            if ($cleanedLine === '') {
                continue;
            }

            if ($mode === 'vision') {
                $visionItems[] = $cleanedLine;
            } elseif ($mode === 'mission') {
                $missionItems[] = $cleanedLine;
            } else {
                $visionItems[] = $cleanedLine;
            }
        }

        $hasStructured = (count($visionItems) > 0 || count($missionItems) > 0);

        return [
            'has_structured' => $hasStructured,
            'visions' => $visionItems,
            'missions' => $missionItems,
            'raw' => $normalized,
        ];
    };

    $candidatesPayload = $candidates->map(function ($cand) use ($parseVisionMission) {
        $words = preg_split('/\s+/', trim((string) $cand->name), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) === 0) {
            $initials = 'K';
        } elseif (count($words) === 1) {
            $initials = mb_strtoupper(mb_substr($words[0], 0, 2));
        } else {
            $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[count($words) - 1], 0, 1));
        }

        $parsed = $parseVisionMission($cand->vision_mission);

        return [
            'id' => (int) $cand->id,
            'number' => (int) $cand->number,
            'name' => (string) $cand->name,
            'photo_path' => $cand->photo_path ? (string) $cand->photo_path : null,
            'initials' => $initials,
            'has_vision_mission' => filled($cand->vision_mission),
            'has_structured' => $parsed['has_structured'],
            'visions' => $parsed['visions'],
            'missions' => $parsed['missions'],
            'raw_vision_mission' => $parsed['raw'],
        ];
    })->values();
@endphp

@section('content')
<div x-data="ppmtPublicCandidatesPage(@js($candidatesPayload))" class="max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-8 space-y-7">

    @if (! $election || $candidates->isEmpty())
        <section class="py-12 text-center">
            <p class="text-base sm:text-lg font-semibold text-stone-600 dark:text-[#B5ADA0]">
                Belum ada kandidat yang ditampilkan.
            </p>
        </section>
    @else
        <!-- Baris Foto Kandidat Sejajar Horizontal & Sticky Saat Di-Scroll -->
        <section aria-label="Foto Kandidat"
                 class="sticky top-14 z-30 -mx-4 sm:-mx-6 px-3 sm:px-6 py-2.5 sm:py-3 bg-rumah-sand/95 dark:bg-[#141311]/95 backdrop-blur-md border-b border-stone-200 dark:border-[#38332C] transition-all duration-300">
            <div class="max-w-5xl mx-auto">
                <div class="flex items-start justify-center gap-2.5 sm:gap-5">
                    <template x-for="cand in candidates" :key="cand.id">
                        <button type="button"
                                @click="toggleCandidate(cand.id)"
                                :aria-expanded="selectedCandidateId === cand.id"
                                :class="selectedCandidateId === cand.id
                                    ? 'flex-[1.25] sm:flex-[1.2] bg-white/95 dark:bg-[#1E1C18] border-stone-900 dark:border-[#F3EFE6] shadow-sm'
                                    : (selectedCandidateId !== null
                                        ? 'flex-[0.75] sm:flex-[0.8] bg-transparent border-stone-200/80 dark:border-[#2E2A25] opacity-75 hover:opacity-100'
                                        : 'flex-1 bg-white/75 dark:bg-[#1D1B18]/80 border-stone-200 dark:border-[#38332C] hover:border-stone-500')"
                                class="min-w-0 rounded-2xl border p-0 overflow-hidden transition-all duration-300 ease-out cursor-pointer text-center flex flex-col items-center">

                            <!-- Foto Kandidat Kotak (1:1) Sesuai Aslinya -->
                            <div class="aspect-square w-full overflow-hidden bg-stone-100 dark:bg-[#26231F] transition-all duration-300 ease-out shrink-0 relative">
                                <span :class="selectedCandidateId === cand.id
                                        ? 'bg-stone-900 text-white dark:bg-[#F3EFE6] dark:text-stone-950 text-xs sm:text-sm px-2.5 py-0.5'
                                        : 'bg-stone-900/80 text-white dark:bg-[#141311]/85 dark:text-[#F3EFE6] text-[11px] sm:text-xs px-2 py-0.5'"
                                      class="absolute top-1.5 left-1.5 z-10 rounded-md font-mono font-black transition-all duration-300"
                                      x-text="'NO. ' + cand.number"></span>

                                <template x-if="cand.photo_path">
                                    <img :src="cand.photo_path"
                                         :alt="'Foto ' + cand.name"
                                         class="w-full h-full object-cover object-center transition-transform duration-500 ease-out">
                                </template>
                                <template x-if="!cand.photo_path">
                                    <div :class="selectedCandidateId === cand.id ? 'text-2xl sm:text-4xl' : 'text-lg sm:text-2xl'"
                                         class="w-full h-full bg-stone-200 dark:bg-[#2A2622] text-stone-800 dark:text-[#EAE4D7] font-black flex items-center justify-center transition-all duration-300"
                                         x-text="cand.initials"></div>
                                </template>
                            </div>

                            <!-- Nama Kandidat -->
                            <div class="w-full min-w-0 px-1.5 py-2 sm:px-2.5 sm:py-2.5">
                                <div :class="selectedCandidateId === cand.id
                                        ? 'text-sm sm:text-lg font-black text-stone-950 dark:text-[#F3EFE6]'
                                        : 'text-xs sm:text-sm font-extrabold text-stone-800 dark:text-[#EAE4D7]'"
                                     class="leading-snug break-words transition-all duration-300"
                                     x-text="cand.name"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        <!-- Ilustrasi & Ajakan Saat Belum Ada Kandidat Yang Dipilih -->
        <template x-if="!activeCandidate">
            <section x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0 translate-y-3"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="py-8 sm:py-12 px-2 flex flex-col items-center text-center space-y-5">

                <!-- Ilustrasi SVG: Lembar Visi-Misi & Suara Warga PPMT -->
                <div class="w-full max-w-xs sm:max-w-sm text-stone-700 dark:text-[#CFC7B8]" aria-hidden="true">
                    <svg viewBox="0 0 360 210" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">
                        <!-- Latar Lingkaran Lembut -->
                        <circle cx="180" cy="108" r="78" class="fill-stone-200/60 dark:fill-[#221F1B]" />
                        <circle cx="102" cy="74" r="14" class="fill-stone-200/80 dark:fill-[#27241F]" />
                        <circle cx="264" cy="136" r="18" class="fill-stone-200/70 dark:fill-[#27241F]" />

                        <!-- Panah Penunjuk Halus Ke Atas (Ke Foto Kandidat) -->
                        <path d="M180 34V14M180 14L172 22M180 14L188 22"
                              stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.55" />

                        <!-- Lembar Profil Kiri (Miring Halus) -->
                        <g transform="rotate(-7 132 115)">
                            <rect x="86" y="58" width="84" height="106" rx="14"
                                  class="fill-white dark:fill-[#1D1B18] stroke-stone-300 dark:stroke-[#3D372F]" stroke-width="2" />
                            <circle cx="128" cy="88" r="14" class="fill-stone-200 dark:fill-[#2D2924]" />
                            <path d="M110 113C110 105.5 118 101 128 101C138 101 146 105.5 146 113"
                                  class="stroke-stone-400 dark:stroke-[#6E6659]" stroke-width="2.2" stroke-linecap="round" />
                            <line x1="104" y1="128" x2="152" y2="128" class="stroke-stone-300 dark:stroke-[#463F36]" stroke-width="3" stroke-linecap="round" />
                            <line x1="110" y1="140" x2="146" y2="140" class="stroke-stone-200 dark:stroke-[#353029]" stroke-width="3" stroke-linecap="round" />
                        </g>

                        <!-- Lembar Profil Kanan (Miring Halus) -->
                        <g transform="rotate(7 228 115)">
                            <rect x="190" y="58" width="84" height="106" rx="14"
                                  class="fill-white dark:fill-[#1D1B18] stroke-stone-300 dark:stroke-[#3D372F]" stroke-width="2" />
                            <circle cx="232" cy="88" r="14" class="fill-stone-200 dark:fill-[#2D2924]" />
                            <path d="M214 113C214 105.5 222 101 232 101C242 101 250 105.5 250 113"
                                  class="stroke-stone-400 dark:stroke-[#6E6659]" stroke-width="2.2" stroke-linecap="round" />
                            <line x1="208" y1="128" x2="256" y2="128" class="stroke-stone-300 dark:stroke-[#463F36]" stroke-width="3" stroke-linecap="round" />
                            <line x1="214" y1="140" x2="250" y2="140" class="stroke-stone-200 dark:stroke-[#353029]" stroke-width="3" stroke-linecap="round" />
                        </g>

                        <!-- Lembar Utama Tengah: Visi & Misi -->
                        <rect x="131" y="48" width="98" height="124" rx="16"
                              class="fill-white dark:fill-[#23201C] stroke-stone-800 dark:stroke-[#D9D1C3]" stroke-width="2.4" />
                        <!-- Lencana Centang / Gagasan -->
                        <circle cx="180" cy="77" r="16" class="fill-stone-900 dark:fill-[#F3EFE6]" />
                        <path d="M173 77.5L177.8 82L187.5 72.5"
                              class="stroke-white dark:stroke-stone-950" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />

                        <!-- Garis Teks Visi & Misi -->
                        <line x1="152" y1="108" x2="208" y2="108" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" />
                        <line x1="148" y1="122" x2="212" y2="122" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.65" />
                        <line x1="154" y1="135" x2="206" y2="135" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.45" />
                        <line x1="162" y1="148" x2="198" y2="148" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.3" />

                        <!-- Garis Dasar -->
                        <line x1="74" y1="184" x2="286" y2="184" class="stroke-stone-300 dark:stroke-[#38332C]" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <!-- Teks Relevan Untuk Warga -->
                <div class="max-w-md space-y-2">
                    <h3 class="text-lg sm:text-xl font-black text-stone-900 dark:text-[#F3EFE6] tracking-tight">
                        Kenali Gagasan Tiap Calon
                    </h3>
                    <p class="text-sm sm:text-base text-stone-600 dark:text-[#B5ADA0] leading-relaxed">
                        Ketuk salah satu foto kandidat di atas untuk membaca <strong class="text-stone-900 dark:text-[#F3EFE6]">Visi &amp; Misi</strong> secara lengkap sebelum menentukan pilihan warga.
                    </p>
                </div>
            </section>
        </template>

        <!-- Area Teks Visi & Misi Dengan Animasi Halus -->
        <template x-if="activeCandidate">
            <section :key="activeCandidate.id"
                     x-data="{ revealed: false }"
                     x-init="$nextTick(() => { requestAnimationFrame(() => { revealed = true; }); })"
                     x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     class="pt-2 pb-10 border-b border-stone-200 dark:border-[#38332C] space-y-7">

                <!-- Nama & Nomor Urut Kandidat Terpilih -->
                <div :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3'"
                     class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-stone-200/80 dark:border-[#322E28] transition-all duration-500 ease-out">
                    <div class="space-y-1 min-w-0">
                        <span class="inline-block px-3 py-1 rounded-full bg-stone-900 dark:bg-[#F3EFE6] text-white dark:text-stone-950 font-mono text-xs sm:text-sm font-black"
                              x-text="'Nomor Urut ' + activeCandidate.number"></span>
                        <h3 class="text-2xl sm:text-3xl font-black text-stone-950 dark:text-[#F3EFE6] leading-tight break-words"
                            x-text="activeCandidate.name"></h3>
                    </div>

                    <button type="button"
                            @click="selectedCandidateId = null"
                            class="px-4 py-2.5 rounded-xl border border-stone-300 dark:border-[#38332C] bg-transparent hover:bg-stone-100 dark:hover:bg-[#24211D] text-xs sm:text-sm font-extrabold text-stone-800 dark:text-[#F3EFE6] transition duration-200 cursor-pointer shrink-0">
                        Tutup ✕
                    </button>
                </div>

                <!-- Isi Visi & Misi -->
                <template x-if="!activeCandidate.has_vision_mission">
                    <p :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3'"
                       class="py-4 text-base sm:text-lg italic text-stone-500 dark:text-[#9E9587] transition-all duration-500 delay-100 ease-out">
                        Visi dan misi belum dicantumkan.
                    </p>
                </template>

                <template x-if="activeCandidate.has_vision_mission && activeCandidate.has_structured">
                    <div class="space-y-8">
                        <!-- Sub-Header VISI -->
                        <template x-if="activeCandidate.visions && activeCandidate.visions.length > 0">
                            <div :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                                 class="space-y-4 transition-all duration-500 delay-100 ease-out">
                                <div class="flex items-center gap-3">
                                    <h4 class="text-sm sm:text-base font-black uppercase tracking-widest text-stone-900 dark:text-[#F3EFE6]">
                                        VISI
                                    </h4>
                                    <span class="h-px flex-1 bg-stone-300 dark:bg-[#38332C]"></span>
                                </div>

                                <div class="pl-4 sm:pl-6 border-l-2 border-stone-400 dark:border-[#575046] space-y-3.5">
                                    <template x-for="(visionItem, vIdx) in activeCandidate.visions" :key="vIdx">
                                        <p :style="revealed ? `transition-delay: ${140 + (vIdx * 70)}ms` : 'transition-delay: 0ms'"
                                           :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3'"
                                           class="text-lg sm:text-xl font-extrabold text-stone-950 dark:text-[#F3EFE6] leading-relaxed break-words transition-all duration-500 ease-out"
                                           x-text="visionItem"></p>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Sub-Header MISI -->
                        <template x-if="activeCandidate.missions && activeCandidate.missions.length > 0">
                            <div :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                                 class="space-y-4 transition-all duration-500 delay-200 ease-out">
                                <div class="flex items-center gap-3">
                                    <h4 class="text-sm sm:text-base font-black uppercase tracking-widest text-stone-900 dark:text-[#F3EFE6]">
                                        MISI
                                    </h4>
                                    <span class="h-px flex-1 bg-stone-300 dark:bg-[#38332C]"></span>
                                </div>

                                <div class="space-y-4">
                                    <template x-for="(missionText, mIdx) in activeCandidate.missions" :key="mIdx">
                                        <div :style="revealed ? `transition-delay: ${220 + (mIdx * 75)}ms` : 'transition-delay: 0ms'"
                                             :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3'"
                                             class="py-2 flex items-start gap-4 border-b border-stone-200/70 dark:border-[#2E2A25] last:border-b-0 transition-all duration-500 ease-out">
                                            <span class="w-8 h-8 rounded-full bg-stone-200 dark:bg-[#2A2622] text-stone-900 dark:text-[#F3EFE6] font-mono text-xs sm:text-sm font-black flex items-center justify-center shrink-0 mt-0.5"
                                                  x-text="mIdx + 1"></span>
                                            <p class="text-base sm:text-[18px] font-medium text-stone-800 dark:text-[#F3EFE6] leading-relaxed break-words"
                                               x-text="missionText"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="activeCandidate.has_vision_mission && !activeCandidate.has_structured">
                    <div :class="revealed ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                         class="space-y-3 transition-all duration-500 delay-100 ease-out">
                        <div class="flex items-center gap-3">
                            <h4 class="text-sm sm:text-base font-black uppercase tracking-widest text-stone-900 dark:text-[#F3EFE6]">
                                VISI &amp; MISI
                            </h4>
                            <span class="h-px flex-1 bg-stone-300 dark:bg-[#38332C]"></span>
                        </div>
                        <div class="pl-4 sm:pl-6 border-l-2 border-stone-300 dark:border-[#4A433A] text-base sm:text-[18px] font-medium text-stone-800 dark:text-[#F3EFE6] whitespace-pre-line leading-relaxed break-words"
                             x-text="activeCandidate.raw_vision_mission"></div>
                    </div>
                </template>
            </section>
        </template>
    @endif

</div>

@push('scripts')
<script>
function ppmtPublicCandidatesPage(initialCandidates) {
    return {
        candidates: Array.isArray(initialCandidates) ? initialCandidates : [],
        selectedCandidateId: null,

        get activeCandidate() {
            if (this.selectedCandidateId === null) return null;
            return this.candidates.find(c => Number(c.id) === Number(this.selectedCandidateId)) || null;
        },

        toggleCandidate(id) {
            const numericId = Number(id);
            if (Number(this.selectedCandidateId) === numericId) {
                this.selectedCandidateId = null;
            } else {
                this.selectedCandidateId = numericId;
            }
        }
    }
}
</script>
@endpush
@endsection