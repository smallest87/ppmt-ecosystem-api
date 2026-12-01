@props([
    'title' => '',
    'variant' => 'default', // default | dark
])

@php
    $cardClass = $variant === 'dark'
        ? 'bg-rumah-charcoal text-rumah-white rounded-2xl p-5 shadow-sm border border-rumah-charcoal flex flex-col justify-between gap-4 h-full'
        : 'bg-rumah-white dark:bg-[#1D1B18] rounded-2xl shadow-sm border border-rumah-pebble/25 dark:border-[#38332C] p-5 flex flex-col justify-between gap-4 h-full';
@endphp

<section {{ $attributes->merge(['class' => $cardClass]) }}>
    <div class="space-y-3">
        @if ($title !== '')
            <div class="flex items-center justify-between gap-2 border-b border-rumah-pebble/15 dark:border-[#322E28] pb-3">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-rumah-sage dark:text-[#9CB576]">
                    {{ $title }}
                </h2>
            </div>
        @endif

        {{ $slot }}
    </div>

    @isset($footer)
        <div class="pt-3 border-t border-rumah-pebble/15 dark:border-[#322E28] flex items-center justify-between text-xs">
            {{ $footer }}
        </div>
    @endisset
</section>