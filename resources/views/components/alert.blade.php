@props([
    'variant' => 'info', // info | warning | error | success
    'dismissible' => false,
    'accentBorder' => false,
])

@php
    $variants = [
        'info' => 'bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-sage/40 dark:border-[#38332C]',
        'warning' => 'bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-amber/70 dark:border-[#E6B85C]/40',
        'error' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 border-rose-200 dark:border-rose-800',
        'success' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-900 dark:text-emerald-200 border-emerald-200 dark:border-emerald-800',
    ];

    $borderStyle = $accentBorder
        ? 'border-l-4 rounded-r-2xl'
        : 'border rounded-xl';

    $classes = ($variants[$variant] ?? $variants['info']) . ' ' . $borderStyle;
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>