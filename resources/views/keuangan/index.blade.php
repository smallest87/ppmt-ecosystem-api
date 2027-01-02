@extends('layouts.app')

@section('title', 'Keuangan RT.05B RW.02')

@section('content')
<div x-data="keuanganWargaGate()" x-init="init()" class="max-w-6xl mx-auto px-3 sm:px-4 py-4 sm:py-6 space-y-5 sm:space-y-6">
    <div x-show="loading" class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
        Memverifikasi akses warga PPMT...
    </div>

    <div x-show="!loading && authorized" x-cloak class="space-y-5 sm:space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-tight">Transparansi Keuangan RT.05B RW.02</h1>
            <p class="text-xs sm:text-sm text-slate-600">
                Ringkasan kas, arah APBRT {{ $periode }}, dan mutasi terbaru warga.
                @if (!empty($handover_start))
                    <span class="block sm:inline text-slate-500">· Pencatatan sejak {{ $handover_start }}</span>
                @endif
            </p>
        </div>

        @include('keuangan.partials.nav')

        {{-- Kartu Metrik --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4">
                <div class="text-[11px] sm:text-xs text-slate-500">Saldo Kas Saat Ini</div>
                <div class="mt-1 text-base sm:text-xl font-bold text-emerald-700 tabular-nums break-words">
                    Rp {{ number_format($ringkasan['saldo_kas'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4">
                <div class="text-[11px] sm:text-xs text-slate-500">Pemasukan Bulan Ini</div>
                <div class="mt-1 text-base sm:text-xl font-bold text-slate-900 tabular-nums break-words">
                    Rp {{ number_format($ringkasan['masuk_bulan_ini'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4">
                <div class="text-[11px] sm:text-xs text-slate-500">Pengeluaran Bulan Ini</div>
                <div class="mt-1 text-base sm:text-xl font-bold text-rose-700 tabular-nums break-words">
                    Rp {{ number_format($ringkasan['keluar_bulan_ini'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4">
                <div class="text-[11px] sm:text-xs text-slate-500">Serapan APBRT</div>
                <div class="mt-1 text-base sm:text-xl font-bold text-slate-900 tabular-nums">
                    {{ $ringkasan['serapan_apbrt_persen'] }}%
                </div>
            </div>
        </div>

        {{-- Grafik Tren Bulanan --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900">Grafik Naik-Turun Pemasukan vs Pengeluaran</h2>
                    <p class="text-xs text-slate-500">Rekap bulanan sejak serah terima perumahan.</p>
                </div>
                <div class="flex items-center gap-4 text-xs shrink-0">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Masuk</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>Keluar</span>
                </div>
            </div>

            @php
                $labels = $trend['labels'] ?? [];
                $masuk = $trend['masuk'] ?? [];
                $keluar = $trend['keluar'] ?? [];
                $saldo = $trend['saldo'] ?? [];
                $colCount = max(1, count($labels));
                $maxVal = max(array_merge($masuk, $keluar, [1]));
            @endphp

            {{-- Mobile: Horizontal Bar (tanpa scroll samping) --}}
            <div class="sm:hidden space-y-3">
                @foreach ($labels as $i => $label)
                    @php
                        $mVal = (int) ($masuk[$i] ?? 0);
                        $kVal = (int) ($keluar[$i] ?? 0);
                        $sVal = (int) ($saldo[$i] ?? 0);
                        $selisih = $mVal - $kVal;
                        $mPct = min(100, round(($mVal / $maxVal) * 100));
                        $kPct = min(100, round(($kVal / $maxVal) * 100));
                    @endphp
                    <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-800">
                            <span>{{ $label }}</span>
                            <span class="tabular-nums {{ $selisih >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $selisih >= 0 ? '+' : '' }}Rp {{ number_format($selisih, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="space-y-1.5 text-[11px]">
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-emerald-700 font-medium shrink-0">Masuk</span>
                                <div class="flex-1 h-2 bg-emerald-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $mPct }}%"></div>
                                </div>
                                <span class="tabular-nums text-slate-700 shrink-0">{{ number_format($mVal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-rose-700 font-medium shrink-0">Keluar</span>
                                <div class="flex-1 h-2 bg-rose-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-rose-500 rounded-full" style="width: {{ $kPct }}%"></div>
                                </div>
                                <span class="tabular-nums text-slate-700 shrink-0">{{ number_format($kVal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="pt-1 border-t border-slate-200/70 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Saldo berjalan</span>
                            <span class="font-medium text-slate-700 tabular-nums">Rp {{ number_format($sVal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Desktop / Tablet: Batang Vertikal --}}
            <div class="hidden sm:grid items-end gap-3 h-44 pt-4 border-b border-slate-100"
                 style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                @foreach ($labels as $i => $label)
                    @php
                        $hMasuk = round((($masuk[$i] ?? 0) / $maxVal) * 100);
                        $hKeluar = round((($keluar[$i] ?? 0) / $maxVal) * 100);
                    @endphp
                    <div class="flex flex-col items-center gap-1 h-full justify-end">
                        <div class="flex items-end gap-1 h-32 w-full justify-center">
                            <div class="w-4 bg-emerald-600 rounded-t"
                                 style="height: {{ $hMasuk }}%"
                                 title="Masuk: Rp {{ number_format($masuk[$i] ?? 0, 0, ',', '.') }}"></div>
                            <div class="w-4 bg-rose-500 rounded-t"
                                 style="height: {{ $hKeluar }}%"
                                 title="Keluar: Rp {{ number_format($keluar[$i] ?? 0, 0, ',', '.') }}"></div>
                        </div>
                        <span class="text-xs text-slate-600 whitespace-nowrap">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Cuplikan Mutasi --}}
        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Mutasi Terakhir</h2>
                <a href="{{ route('keuangan.arus-kas') }}" class="text-xs font-medium text-emerald-700 hover:underline whitespace-nowrap">
                    Lihat semua →
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($transaksi_terbaru as $item)
                    <div class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 sm:gap-4 text-sm">
                        <div class="min-w-0">
                            <div class="font-medium text-slate-800 break-words">{{ $item['uraian'] }}</div>
                            <div class="text-xs text-slate-500">{{ $item['tanggal'] }}</div>
                        </div>
                        <div class="font-semibold tabular-nums shrink-0 {{ $item['tipe'] === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $item['tipe'] === 'masuk' ? '+' : '-' }}Rp {{ number_format($item['nominal'], 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="px-4 sm:px-5 py-6 text-center text-sm text-slate-500">
                        Belum ada mutasi tercatat sejak serah terima.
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
                return '/keuangan';
            }
            try {
                const url = new URL(raw, window.location.origin);
                url.searchParams.delete('login');
                const qs = url.searchParams.toString();
                return url.pathname + (qs ? '?' + qs : '');
            } catch (e) {
                return '/keuangan';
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