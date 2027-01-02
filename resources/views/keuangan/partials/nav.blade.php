@php
    $tabs = [
        ['route' => 'keuangan.index', 'label' => 'Ringkasan'],
        ['route' => 'keuangan.apbrt', 'label' => 'APBRT'],
        ['route' => 'keuangan.arus-kas', 'label' => 'Arus Kas'],
    ];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 mb-6">
    <div class="flex flex-wrap gap-2">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs($tab['route']); @endphp
            <a href="{{ route($tab['route']) }}"
               class="px-4 py-2 rounded-lg text-sm font-medium transition {{ $active ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
    <span class="text-xs text-slate-500">RT.05B RW.02 · Mode Mockup Transparansi</span>
</div>