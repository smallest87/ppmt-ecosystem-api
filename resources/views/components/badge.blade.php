@props([
    'variant' => 'neutral', // neutral | sage | amber | muted
    'size' => 'md',         // sm | md
])

@php
    $base = 'inline-flex items-center font-bold border shrink-0';

    $sizes = [
        'sm' => 'px-2 py-0.5 text-[10px] rounded-full',
        'md' => 'px-2.5 py-0.5 text-[11px] rounded-full',
    ];

    $variants = [
        'plain' => '',
        'neutral' => 'bg-rumah-sand/70 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/30 dark:border-[#433D35]',
        'sage' => 'bg-rumah-sage/20 dark:bg-[#8FA66A]/20 text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-sage/40',
        'amber' => 'bg-rumah-amber/25 dark:bg-[#E6B85C]/20 text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-amber',
        'muted' => 'bg-rumah-pebble/15 text-rumah-pebble dark:text-[#B5ADA0] border-rumah-pebble/30 dark:border-[#433D35]',
    ];

    $classes = $base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>