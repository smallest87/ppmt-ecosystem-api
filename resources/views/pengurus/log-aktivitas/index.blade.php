@extends('layouts.pengurus')

@section('title', 'Log Aktivitas — Pengurus RT.05B RW.02')
@section('title', 'Log Aktivitas — Panel Pengurus PPMT')
@section('page_heading', 'Buku Induk Kavling')

@section('content')
<div
    x-data="activityLogViewer()"
    x-init="fetchLogs(1)"
    class="max-w-6xl mx-auto px-3 sm:px-6 py-4 space-y-4"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white">Log Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Jejak aksi domain (read-only) — terpisah dari audit akun.
            </p>
        </div>

        <button
            type="button"
            @click="filterOpen = !filterOpen"
            class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-medium rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200"
        >
            <span>Filter</span>
            <span x-text="filterOpen ? '▲' : '▼'"></span>
        </button>
    </div>

    {{-- Filter Collapsible --}}
    <div
        x-show="filterOpen"
        x-collapse
        class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3 sm:p-4"
    >
        <form @submit.prevent="fetchLogs(1)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Domain</label>
                <select x-model="filters.domain" class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
                    <option value="">Semua</option>
                    <option value="keuangan">keuangan</option>
                    <option value="tata_tertib">tata_tertib</option>
                    <option value="tata_kelola">tata_kelola</option>
                    <option value="kependudukan">kependudukan</option>
                    <option value="verifikasi">verifikasi</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Aksi</label>
                <input type="text" x-model="filters.action" placeholder="mis. ledger.update / regulation.transition"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Pelaku / Jabatan</label>
                <input type="text" x-model="filters.actor" placeholder="nama atau jabatan"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Kavling</label>
                <input type="text" x-model="filters.kavling_code" placeholder="mis. A-12A / C-21"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Dari</label>
                    <input type="date" x-model="filters.date_from"
                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Sampai</label>
                    <input type="date" x-model="filters.date_to"
                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-end gap-2 pt-1">
                <button type="button" @click="resetFilters()"
                    class="px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                    Reset
                </button>
                <button type="submit"
                    class="px-4 py-1.5 text-xs font-medium rounded-lg bg-emerald-700 text-white hover:bg-emerald-800">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Error State --}}
    <template x-if="error">
        <div class="rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3 text-xs" x-text="error"></div>
    </template>

    {{-- Tabel Ringkas --}}
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase text-slate-500">
                    <th class="py-2.5 px-3">Waktu</th>
                    <th class="py-2.5 px-3">Pelaku & Jabatan</th>
                    <th class="py-2.5 px-3 hidden md:table-cell">Domain / Aksi</th>
                    <th class="py-2.5 px-3">Ringkasan</th>
                    <th class="py-2.5 px-3 text-right">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <template x-if="loading">
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400">Memuat log...</td>
                    </tr>
                </template>

                <template x-if="!loading && logs.length === 0">
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400">Belum ada log yang cocok.</td>
                    </tr>
                </template>

                <template x-for="row in logs" :key="row.id">
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <td class="py-2.5 px-3 whitespace-nowrap text-slate-500" x-text="formatDate(row.created_at)"></td>
                        <td class="py-2.5 px-3">
                            <div class="font-medium text-slate-900 dark:text-slate-100" x-text="row.actor_name_snapshot || ('User #' + (row.actor_user_id ?? '-'))"></div>
                            <div class="text-[11px] text-slate-500">
                                <span x-text="row.actor_role_snapshot || '-'"></span>
                                <template x-if="row.kavling_code">
                                    <span> • <span x-text="row.kavling_code"></span></span>
                                </template>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 hidden md:table-cell">
                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] font-mono" x-text="row.domain + '.' + row.action"></span>
                        </td>
                        <td class="py-2.5 px-3 text-slate-700 dark:text-slate-300" x-text="row.summary"></td>
                        <td class="py-2.5 px-3 text-right">
                            <button type="button" @click="openDetail(row.id)"
                                class="px-2.5 py-1 rounded border border-slate-300 dark:border-slate-700 text-[11px] hover:bg-slate-100 dark:hover:bg-slate-800">
                                Lihat
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Paginasi --}}
    <div class="flex items-center justify-between text-xs text-slate-500">
        <div x-text="'Halaman ' + meta.current_page + ' dari ' + meta.last_page + ' (Total: ' + meta.total + ')'"></div>
        <div class="flex gap-2">
            <button type="button" :disabled="meta.current_page <= 1" @click="fetchLogs(meta.current_page - 1)"
                class="px-3 py-1.5 rounded border border-slate-300 dark:border-slate-700 disabled:opacity-40">Prev</button>
            <button type="button" :disabled="meta.current_page >= meta.last_page" @click="fetchLogs(meta.current_page + 1)"
                class="px-3 py-1.5 rounded border border-slate-300 dark:border-slate-700 disabled:opacity-40">Next</button>
        </div>
    </div>

    {{-- Drawer Detail --}}
    <div
        x-show="detailOpen"
        x-cloak
        @keydown.escape.window="detailOpen = false"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 p-0 sm:p-4"
    >
        <div @click.outside="detailOpen = false"
            class="w-full sm:max-w-2xl max-h-[85vh] overflow-y-auto rounded-t-2xl sm:rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-3">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-2.5">
                <div>
                    <div class="text-xs font-mono text-slate-500" x-text="(detail?.domain ?? '-') + ' / ' + (detail?.action ?? '-')"></div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white" x-text="detail?.summary ?? '-'"></h2>
                </div>
                <button type="button" @click="detailOpen = false" class="text-xs px-2 py-1 rounded border border-slate-300 dark:border-slate-700">Tutup</button>
            </div>

            <div class="grid grid-cols-2 gap-2 text-xs">
                <div><span class="text-slate-500">Pelaku:</span> <span class="font-medium" x-text="detail?.actor_name_snapshot || '-'"></span></div>
                <div><span class="text-slate-500">Jabatan:</span> <span class="font-medium" x-text="detail?.actor_role_snapshot || '-'"></span></div>
                <div><span class="text-slate-500">IP:</span> <span class="font-mono" x-text="detail?.ip_address || '-'"></span></div>
                <div><span class="text-slate-500">Waktu:</span> <span x-text="formatDate(detail?.created_at)"></span></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <div class="font-medium text-slate-600 dark:text-slate-300 mb-1">Before</div>
                    <pre class="p-2.5 rounded-lg bg-slate-100 dark:bg-slate-950 overflow-x-auto text-[11px]" x-text="JSON.stringify(detail?.before_json ?? null, null, 2)"></pre>
                </div>
                <div>
                    <div class="font-medium text-slate-600 dark:text-slate-300 mb-1">After</div>
                    <pre class="p-2.5 rounded-lg bg-slate-100 dark:bg-slate-950 overflow-x-auto text-[11px]" x-text="JSON.stringify(detail?.after_json ?? null, null, 2)"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function activityLogViewer() {
    return {
        filterOpen: true,
        loading: false,
        error: null,
        logs: [],
        detailOpen: false,
        detail: null,
        meta: { current_page: 1, last_page: 1, total: 0 },
        filters: { domain: '', action: '', actor: '', kavling_code: '', date_from: '', date_to: '' },

        getAuthHeaders() {
            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            if (csrf) {
                headers['X-CSRF-TOKEN'] = csrf;
            }

            const candidates = [
                window.__PPMT_TOKEN__,
                window.apiToken,
                localStorage.getItem('ppmt_token'),
                localStorage.getItem('auth_token'),
                localStorage.getItem('sanctum_token'),
                localStorage.getItem('token'),
                sessionStorage.getItem('ppmt_token'),
                sessionStorage.getItem('auth_token'),
                sessionStorage.getItem('token'),
                document.querySelector('meta[name="api-token"]')?.content,
            ];

            const rawToken = candidates.find((v) => typeof v === 'string' && v.trim() !== '');
            if (rawToken) {
                const token = rawToken.trim().replace(/^Bearer\s+/i, '');
                headers['Authorization'] = `Bearer ${token}`;
            }

            return headers;
        },

        async parseJsonSafe(res) {
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (_) {
                return { message: text || `HTTP ${res.status}` };
            }
        },

        resetFilters() {
            this.filters = { domain: '', action: '', actor: '', kavling_code: '', date_from: '', date_to: '' };
            this.fetchLogs(1);
        },

        async fetchLogs(page = 1) {
            this.loading = true;
            this.error = null;
            const params = new URLSearchParams({ page, per_page: 25 });
            Object.entries(this.filters).forEach(([k, v]) => {
                if (v) params.set(k, v);
            });

            try {
                const res = await fetch('/api/v1/activity-logs?' + params.toString(), {
                    headers: this.getAuthHeaders(),
                    credentials: 'same-origin',
                });
                const data = await this.parseJsonSafe(res);
                if (!res.ok) {
                    this.error = data.message || 'Gagal memuat log aktivitas.';
                    return;
                }
                this.logs = Array.isArray(data.data) ? data.data : [];
                this.meta = {
                    current_page: data.current_page || 1,
                    last_page: data.last_page || 1,
                    total: data.total || 0,
                };
            } catch (e) {
                this.error = 'Terjadi kesalahan jaringan saat memuat log.';
            } finally {
                this.loading = false;
            }
        },

        async openDetail(id) {
            this.error = null;
            try {
                const res = await fetch('/api/v1/activity-logs/' + id, {
                    headers: this.getAuthHeaders(),
                    credentials: 'same-origin',
                });
                const data = await this.parseJsonSafe(res);
                if (!res.ok) {
                    this.error = data.message || 'Gagal memuat detail log.';
                    return;
                }
                this.detail = data.data ?? data;
                this.detailOpen = true;
            } catch (e) {
                this.error = 'Gagal membuka detail log.';
            }
        },

        formatDate(value) {
            if (!value) return '-';
            const d = new Date(value);
            if (Number.isNaN(d.getTime())) return value;
            return d.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
        },
    };
}
</script>
@endsection