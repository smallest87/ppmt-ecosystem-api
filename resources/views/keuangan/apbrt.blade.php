@extends('layouts.app')

@section('title', 'APBRT ' . $tahun . ' - RT.05B RW.02')

@section('content')
<div x-data="keuanganWargaGate()" x-init="init()" class="max-w-6xl mx-auto px-3 sm:px-4 py-4 sm:py-6 space-y-5 sm:space-y-6">
    <div x-show="loading" class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
        Memverifikasi akses warga PPMT...
    </div>

    <div x-show="!loading && authorized" x-cloak class="space-y-5 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 sm:gap-4">
            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">APBRT {{ $tahun }}</h1>
                <p class="text-xs sm:text-sm text-slate-600">
                    Estimasi pendapatan, pagu belanja, dan realisasi serapan per pos anggaran.
                    @if (!empty($handover_start))
                        <span class="block sm:inline text-slate-500">· Pencatatan sejak {{ $handover_start }}</span>
                    @endif
                </p>
            </div>
            <form method="GET" action="{{ route('keuangan.apbrt') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <select name="tahun" class="flex-1 sm:flex-initial min-h-[42px] rounded-lg border-slate-300 text-sm">
                    <option value="2027" @selected($tahun === 2027)>2027</option>
                    <option value="2026" @selected($tahun === 2026)>2026</option>
                </select>
                <button class="min-h-[42px] px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium shrink-0">
                    Terapkan
                </button>
            </form>
        </div>

        @include('keuangan.partials.nav')

        {{-- Ringkasan Postur --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">Estimasi Pendapatan vs Realisasi</div>
                <div class="text-base sm:text-lg font-bold text-slate-900 tabular-nums break-words">
                    Rp {{ number_format($realisasi_pendapatan, 0, ',', '.') }}
                    <span class="block sm:inline text-xs sm:text-sm font-normal text-slate-500">
                        / Rp {{ number_format($estimasi_pendapatan, 0, ',', '.') }}
                    </span>
                </div>
                @php $pctPend = $estimasi_pendapatan > 0 ? min(100, round(($realisasi_pendapatan / $estimasi_pendapatan) * 100)) : 0; @endphp
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-600" style="width: {{ $pctPend }}%"></div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">Pagu Belanja vs Realisasi</div>
                <div class="text-base sm:text-lg font-bold text-slate-900 tabular-nums break-words">
                    Rp {{ number_format($realisasi_belanja, 0, ',', '.') }}
                    <span class="block sm:inline text-xs sm:text-sm font-normal text-slate-500">
                        / Rp {{ number_format($pagu_belanja, 0, ',', '.') }}
                    </span>
                </div>
                @php $pctBel = $pagu_belanja > 0 ? min(100, round(($realisasi_belanja / $pagu_belanja) * 100)) : 0; @endphp
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-amber-500" style="width: {{ $pctBel }}%"></div>
                </div>
            </div>
        </div>

        {{-- Daftar Pos & Item (Read-only) --}}
        <div class="space-y-3 sm:space-y-4">
            @forelse ($pos_anggaran as $pos)
                @php $pct = $pos['pagu'] > 0 ? min(100, round(($pos['realisasi'] / $pos['pagu']) * 100)) : 0; @endphp
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 sm:py-4 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-200">
                        <div class="min-w-0">
                            <span class="text-xs font-mono text-slate-500">{{ $pos['kode'] }}</span>
                            <h2 class="text-sm sm:text-base font-semibold text-slate-900 break-words">{{ $pos['nama'] }}</h2>
                        </div>
                        <div class="sm:text-right text-xs sm:text-sm shrink-0">
                            <div class="font-semibold text-slate-900 tabular-nums">Realisasi {{ $pct }}%</div>
                            <div class="text-slate-500 tabular-nums">
                                Rp {{ number_format($pos['realisasi'], 0, ',', '.') }} / Rp {{ number_format($pos['pagu'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($pos['items'] as $item)
                            <div class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 text-xs sm:text-sm">
                                <span class="text-slate-700 break-words">{{ $item['nama'] }}</span>
                                <span class="text-slate-600 tabular-nums shrink-0">
                                    Rp {{ number_format($item['realisasi'], 0, ',', '.') }} / Rp {{ number_format($item['pagu'], 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
                    Belum ada data pos APBRT untuk tahun {{ $tahun }}.
                </div>
            @endforelse
        </div>

        {{-- Kontribusi Non-Kas / Donasi Warga (Terpisah dari Saldo Kas Riil) --}}
        <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 overflow-hidden">
            <div class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-indigo-100 bg-indigo-50/70">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-indigo-950">
                        Kontribusi Non-Kas / Donasi Warga
                    </h2>
                    <p class="text-xs text-indigo-700/80">
                        Valuasi barang, pembayaran langsung, atau fasilitas yang tidak menambah saldo kas tunai/rekening.
                    </p>
                </div>
                <div class="sm:text-right shrink-0">
                    <div class="text-sm sm:text-base font-bold text-indigo-900 tabular-nums">
                        Rp {{ number_format($in_kind_total ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="text-xs text-indigo-700/80">
                        {{ $in_kind_count ?? 0 }} catatan tercatat
                    </div>
                </div>
            </div>

            <div class="divide-y divide-indigo-100 bg-white">
                @forelse (($in_kind_entries ?? []) as $dk)
                    <div class="px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm">
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-medium text-slate-900">{{ $dk['donatur'] }}</span>
                                @if (!empty($dk['blok']))
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-medium">
                                        {{ $dk['blok'] }}
                                    </span>
                                @endif
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[11px] font-medium">
                                    {{ $dk['jenis'] }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $dk['tanggal'] }} · {{ $dk['pos'] }}@if(!empty($dk['item'])) — {{ $dk['item'] }}@endif
                            </div>
                            @if (!empty($dk['catatan']))
                                <div class="text-xs text-slate-600 break-words">{{ $dk['catatan'] }}</div>
                            @endif
                        </div>
                        <div class="font-semibold text-indigo-800 tabular-nums shrink-0 sm:text-right">
                            Rp {{ number_format($dk['nominal'], 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="px-4 sm:px-5 py-6 text-center text-sm text-slate-500">
                        Belum ada kontribusi non-kas / donasi warga pada tahun {{ $tahun }}.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function keuanganWargaGate() {
    const loginBaseUrl = @json(route('login'));

    return {
        loading: true,
        authorized: false,

        getIntendedTarget() {
            const raw = window.location.pathname + window.location.search;
            if (!raw.startsWith('/') || raw.startsWith('//')) {
                return '/keuangan/apbrt';
            }
            try {
                const url = new URL(raw, window.location.origin);
                url.searchParams.delete('login');
                const qs = url.searchParams.toString();
                return url.pathname + (qs ? '?' + qs : '');
            } catch (e) {
                return '/keuangan/apbrt';
            }
        },

        redirectToLogin() {
            const target = this.getIntendedTarget();
            try {
                localStorage.setItem('ppmt_intended_url', target);
            } catch (e) {}

            const sep = loginBaseUrl.includes('?') ? '&' : '?';
            window.location.href = loginBaseUrl + sep + 't=' + encodeURIComponent(target);
        },

        async init() {
            const token = localStorage.getItem('ppmt_token');
            if (!token) {
                this.redirectToLogin();
                return;
            }
            try {
                const res = await fetch('/api/v1/me', {
                    headers: {
                        'Authorization': 'Bearer ' + token,
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                const user = json.data || null;
                if (!user) throw new Error('Unauthorized');
                if (!user.is_verified && !user.has_admin_access) {
                    window.location.href = '/dashboard';
                    return;
                }
                this.authorized = true;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                this.redirectToLogin();
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
@endsection