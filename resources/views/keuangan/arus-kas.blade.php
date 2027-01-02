@extends('layouts.app')

@section('title', 'Arus Kas - RT.05B RW.02')

@section('content')
<div x-data="keuanganWargaGate()" x-init="init()" class="max-w-6xl mx-auto px-3 sm:px-4 py-4 sm:py-6 space-y-5 sm:space-y-6">
    <div x-show="loading" class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
        Memverifikasi akses warga PPMT...
    </div>

    <div x-show="!loading && authorized" x-cloak class="space-y-5 sm:space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Arus Kas & Mutasi</h1>
            <p class="text-xs sm:text-sm text-slate-600">
                Catatan kas masuk dan keluar kronologis (tampilan transparansi warga).
            </p>
        </div>

        @include('keuangan.partials.nav')

        {{-- Filter Ringkas --}}
        <form method="GET" action="{{ route('keuangan.arus-kas') }}"
              class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 sm:gap-3 bg-white border border-slate-200 rounded-xl p-3.5 sm:p-4">
            <select name="tahun" class="min-h-[42px] rounded-lg border-slate-300 text-sm">
                <option value="2027" @selected($tahun === 2027)>2027</option>
                <option value="2026" @selected($tahun === 2026)>2026</option>
            </select>
            <select name="bulan" class="min-h-[42px] rounded-lg border-slate-300 text-sm">
                <option value="all" @selected($bulan === 'all')>Semua Bulan</option>
                @foreach (range(1, 12) as $m)
                    <option value="{{ sprintf('%02d', $m) }}" @selected($bulan === sprintf('%02d', $m))>Bulan {{ $m }}</option>
                @endforeach
            </select>
            <select name="tipe" class="col-span-2 sm:col-span-1 min-h-[42px] rounded-lg border-slate-300 text-sm">
                <option value="all" @selected($tipe === 'all')>Masuk & Keluar</option>
                <option value="masuk" @selected($tipe === 'masuk')>Pemasukan</option>
                <option value="keluar" @selected($tipe === 'keluar')>Pengeluaran</option>
            </select>
            <button class="col-span-2 sm:col-span-1 min-h-[42px] px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-medium">
                Filter
            </button>
        </form>

        {{-- Mobile Card List --}}
        <div class="md:hidden space-y-2.5">
            @forelse ($mutasi as $row)
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                        <span class="font-mono">{{ $row['kode'] }} · {{ $row['tanggal'] }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $row['pos'] }}</span>
                    </div>
                    <div class="text-sm font-medium text-slate-900 break-words">{{ $row['uraian'] }}</div>
                    <div class="pt-1 border-t border-slate-100 flex items-baseline justify-between gap-2">
                        <span class="text-xs text-slate-500">Saldo berjalan</span>
                        <div class="text-right">
                            <div class="text-sm font-bold tabular-nums {{ $row['tipe'] === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $row['tipe'] === 'masuk' ? '+' : '-' }}Rp {{ number_format($row['nominal'], 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-slate-600 tabular-nums">
                                Rp {{ number_format($row['saldo'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
                    Tidak ada mutasi sesuai filter.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block rounded-xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Pos</th>
                        <th class="px-4 py-3">Uraian</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3 text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($mutasi as $row)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $row['tanggal'] }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $row['kode'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $row['pos'] }}</td>
                            <td class="px-4 py-3 text-slate-800">{{ $row['uraian'] }}</td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums {{ $row['tipe'] === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $row['tipe'] === 'masuk' ? '+' : '-' }}Rp {{ number_format($row['nominal'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($row['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">
                                Tidak ada mutasi sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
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
                return '/keuangan/arus-kas';
            }
            try {
                const url = new URL(raw, window.location.origin);
                url.searchParams.delete('login');
                const qs = url.searchParams.toString();
                return url.pathname + (qs ? '?' + qs : '');
            } catch (e) {
                return '/keuangan/arus-kas';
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