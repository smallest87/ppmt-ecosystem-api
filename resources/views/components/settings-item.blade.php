@props([
    'href' => '#',
    'title' => '',
    'subtitle' => '',
    'iconTone' => 'sage', // sage | amber | indigo | slate
])

@php
    $tones = [
        'sage' => 'bg-emerald-50 dark:bg-[#242C1A] text-emerald-700 dark:text-[#C5DC9E] border-emerald-200 dark:border-[#8FA66A]/35',
        'amber' => 'bg-amber-50 dark:bg-[#2E2514] text-amber-700 dark:text-[#F3D28A] border-amber-200 dark:border-[#E6B85C]/35',
        'indigo' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800/70',
        'slate' => 'bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/25 dark:border-[#38332C]',
    ];

    $iconBoxClass = $tones[$iconTone] ?? $tones['sage'];
@endphp

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'px-4 py-3.5 sm:px-5 sm:py-4 flex items-center justify-between gap-3.5 hover:bg-rumah-sand/45 dark:hover:bg-[#26231F] active:bg-rumah-sand/70 dark:active:bg-[#2E2A25] transition group']) }}>
    <div class="flex items-center gap-3.5 min-w-0 flex-1">
        @isset($icon)
            <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $iconBoxClass }}">
                {{ $icon }}
            </div>
        @endisset

        <div class="min-w-0 flex-1">
            <div class="text-base sm:text-[17px] font-bold text-rumah-charcoal dark:text-[#F3EFE6] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] leading-snug transition">
                {{ $title !== '' ? $title : $slot }}
            </div>

            @if ($subtitle !== '')
                <p class="text-xs sm:text-sm text-rumah-pebble dark:text-[#B5ADA0] leading-normal mt-0.5">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    </div>

    <span class="text-rumah-pebble dark:text-[#B5ADA0] group-hover:text-rumah-sage dark:group-hover:text-[#B3CA8E] group-hover:translate-x-0.5 transition text-2xl font-medium leading-none shrink-0"
          aria-hidden="true">&rsaquo;</span>
</a>