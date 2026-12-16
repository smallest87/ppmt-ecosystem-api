@extends('layouts.app')

@section('title', 'Daftar Pemilih Tetap (DPT) — Pengumuman Pemilihan Warga')
@section('subpage_title', 'Daftar Pemilih Tetap')
@section('subpage_back_url', '/pemilihan')

@section('content')
@php
    $electionsPayload = $elections->map(fn ($e) => [
        'id' => $e->id,
        'title' => $e->title,
        'status' => $e->status,
    ])->values();
@endphp

<div x-data="ppmtPublicDptPage({
        initialElectionId: @js($election?->id ? (string) $election->id : ''),
        elections: @js($electionsPayload),
        initialEntries: @js($dptEntries)
     })"
     class="max-w-5xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Header Pengumuman Warga -->
    <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                Pengumuman Resmi Warga • Baca Saja
            </span>
            <span class="text-xs font-semibold text-slate-500">
                Jadwal Pemilihan: 19 Desember 2026
            </span>
        </div>

        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                Daftar Pemilih Tetap (DPT) Kavling Rumah
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Daftar resmi pemegang hak suara per unit kavling (1 kavling = 1 hak suara sah). Gunakan kolom pencarian atau filter blok untuk mengecek data Anda.
            </p>
        </div>

        <!-- Pilihan Sesi Pemilihan -->
        <div x-show="elections.length > 0" class="pt-1">
            <label for="electionSessionSelect" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">
                Sesi Pemilihan
            </label>
            <select id="electionSessionSelect"
                    x-model="selectedElectionId"
                    @change="onElectionChange()"
                    class="w-full max-w-xl rounded-xl border-slate-300 text-sm font-bold text-slate-900">
                <template x-for="el in elections" :key="el.id">
                    <option :value="String(el.id)" x-text="el.title"></option>
                </template>
            </select>
        </div>

        <!-- Ringkasan Singkat -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-1">
            <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                <div class="text-[11px] font-bold text-emerald-800 uppercase">Total Kavling DPT</div>
                <div class="text-xl font-extrabold font-mono text-emerald-950 mt-0.5" x-text="entries.length"></div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-[11px] font-bold text-slate-600 uppercase">Jumlah Blok</div>
                <div class="text-xl font-extrabold font-mono text-slate-900 mt-0.5" x-text="groupedByBlock.length"></div>
            </div>
            <div class="col-span-2 sm:col-span-1 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-[11px] font-bold text-slate-600 uppercase">Ditampilkan</div>
                <div class="text-xl font-extrabold font-mono text-slate-900 mt-0.5" x-text="filteredEntries.length"></div>
            </div>
        </div>
    </section>

    <!-- Filter Blok, Pencarian & Tabel Pengumuman -->
    <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="selectedBlock"
                        class="rounded-xl border-slate-300 text-xs sm:text-sm font-semibold text-slate-700">
                    <option value="ALL">Semua Blok</option>
                    <template x-for="grp in groupedByBlock" :key="'blk-' + grp.block">
                        <option :value="grp.block" x-text="grp.label + ' (' + grp.items.length + ')'"></option>
                    </template>
                </select>

                <button type="button"
                        @click="groupView = !groupView"
                        class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                    <span x-text="groupView ? 'Tampilan: Per Blok' : 'Tampilan: Satu Tabel'"></span>
                </button>
            </div>

            <input type="text"
                   x-model="search"
                   placeholder="Cari kavling atau nama warga..."
                   class="w-full sm:w-72 rounded-xl border-slate-300 text-xs sm:text-sm">
        </div>

        <!-- Kosong -->
        <div x-show="filteredEntries.length === 0"
             x-cloak
             class="p-8 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
            Belum ada data DPT yang sesuai dengan pencarian atau sesi yang dipilih.
        </div>

        <!-- Mode Satu Tabel -->
        <div x-show="filteredEntries.length > 0 && !groupView"
             x-cloak
             class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-600">
                        <th class="py-2.5 px-3 w-12 text-center">No</th>
                        <th class="py-2.5 px-3 w-28">Kavling</th>
                        <th class="py-2.5 px-3">Pemegang Hak Suara</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="(item, idx) in filteredEntries" :key="item.unit_id + '-' + idx">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 text-center font-mono text-slate-500" x-text="idx + 1"></td>
                            <td class="py-2.5 px-3 font-mono font-extrabold text-slate-900" x-text="item.unit_code"></td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="item.voter_name"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Mode Dikelompokkan Per Blok -->
        <div x-show="filteredEntries.length > 0 && groupView"
             x-cloak
             class="space-y-4">
            <template x-for="grp in filteredGroupsByBlock" :key="'grp-' + grp.block">
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800" x-text="grp.label"></span>
                        <span class="text-[11px] font-mono font-bold text-slate-600" x-text="grp.items.length + ' Kavling'"></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="bg-white border-b border-slate-200 text-[11px] font-bold uppercase text-slate-500">
                                    <th class="py-2 px-3 w-12 text-center">No</th>
                                    <th class="py-2 px-3 w-28">Kavling</th>
                                    <th class="py-2 px-3">Pemegang Hak Suara</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <template x-for="(item, idx) in grp.items" :key="item.unit_id + '-' + idx">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-2 px-3 text-center font-mono text-slate-500" x-text="idx + 1"></td>
                                        <td class="py-2 px-3 font-mono font-extrabold text-slate-900" x-text="item.unit_code"></td>
                                        <td class="py-2 px-3 font-semibold text-slate-800" x-text="item.voter_name"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </section>

</div>

@push('scripts')
<script>
function ppmtPublicDptPage(config) {
    return {
        elections: config.elections || [],
        selectedElectionId: config.initialElectionId || '',
        entries: config.initialEntries || [],
        selectedBlock: 'ALL',
        groupView: true,
        search: '',

        onElectionChange() {
            const params = new URLSearchParams(window.location.search);
            if (this.selectedElectionId) {
                params.set('election_id', this.selectedElectionId);
            } else {
                params.delete('election_id');
            }
            const qs = params.toString();
            window.location.href = window.location.pathname + (qs ? '?' + qs : '');
        },

        resolveBlock(item) {
            const explicit = String((item && item.block) || '').trim().toUpperCase();
            if (explicit) return explicit;

            const raw = String((item && item.unit_code) || '').trim().toUpperCase();
            if (!raw) return 'LAINNYA';
            let letters = '';
            for (let i = 0; i < raw.length; i++) {
                const ch = raw.charAt(i);
                if (ch >= 'A' && ch <= 'Z') {
                    letters += ch;
                } else {
                    break;
                }
            }
            return letters || 'LAINNYA';
        },

        buildGroups(list) {
            const groups = [];
            const map = new Map();
            for (const item of list) {
                const code = this.resolveBlock(item);
                if (!map.has(code)) {
                    const grp = {
                        block: code,
                        label: code === 'LAINNYA' ? 'Kavling Lainnya' : 'Blok ' + code,
                        items: []
                    };
                    map.set(code, grp);
                    groups.push(grp);
                }
                map.get(code).items.push(item);
            }
            return groups;
        },

        get groupedByBlock() {
            return this.buildGroups(this.entries || []);
        },

        get filteredEntries() {
            const q = (this.search || '').trim().toLowerCase();
            return (this.entries || [])
                .filter(item => {
                    if (this.selectedBlock !== 'ALL' && this.resolveBlock(item) !== this.selectedBlock) {
                        return false;
                    }
                    if (!q) return true;
                    const code = String(item.unit_code || '').toLowerCase();
                    const name = String(item.voter_name || '').toLowerCase();
                    return code.includes(q) || name.includes(q);
                })
                .sort((a, b) => Number(a.unit_id || 0) - Number(b.unit_id || 0));
        },

        get filteredGroupsByBlock() {
            return this.buildGroups(this.filteredEntries)
                .sort((a, b) => {
                    const minA = Math.min(...a.items.map(i => Number(i.unit_id || 0)));
                    const minB = Math.min(...b.items.map(i => Number(i.unit_id || 0)));
                    return minA - minB;
                });
        }
    };
}
</script>
@endpush
@endsection