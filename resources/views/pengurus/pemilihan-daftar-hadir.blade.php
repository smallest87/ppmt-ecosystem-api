@extends('layouts.app')

@section('title', 'Daftar Hadir Pemilihan — Panel Pengurus PPMT')
@section('subpage_title', 'Daftar Hadir Pemilihan')
@section('subpage_back_url', '/pengurus/pemilihan')

@section('content')
<div x-data="ppmtElectionAttendancePage()"
     x-init="init()"
     class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Toast Notifikasi -->
    <div x-show="toastMessage"
         x-cloak
         :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
         class="p-4 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between shadow-2xs">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
    </div>

    <!-- Header Halaman & Pemilihan Sesi -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="flex-1 space-y-1.5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                    Modul Absensi &amp; Daftar Hadir Pemilihan (Sumber: election_unit_voters)
                </div>
                <label for="attendanceElectionSelect" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600">
                    Sesi Pemilihan
                </label>
                <select id="attendanceElectionSelect"
                        x-model="selectedElectionId"
                        @change="onElectionChange()"
                        class="w-full max-w-xl rounded-xl border-slate-300 text-sm font-bold text-slate-900">
                    <template x-for="el in elections" :key="el.id">
                        <option :value="String(el.id)"
                                x-text="el.title + (el.status ? ' (' + String(el.status).toUpperCase() + ')' : '')"></option>
                    </template>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="refreshAll()"
                        :disabled="loadingRoster"
                        class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 disabled:opacity-50 text-xs font-bold text-slate-700 cursor-pointer transition">
                    ↻ Muat Ulang
                </button>

                <a href="/pengurus/pemilihan/dpt"
                   class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-900 transition">
                    Kelola DPT Kavling
                </a>

                <a href="/pengurus/pemilihan"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    ← Kembali ke Kelola Pemilihan
                </a>
            </div>
        </div>

        <!-- Ringkasan, Filter & Pencarian (Collapsible) -->
        <div class="px-4 sm:px-6 py-3 border-b border-slate-200 bg-white">
            <button type="button"
                    @click="topInfoOpen = !topInfoOpen"
                    :aria-expanded="topInfoOpen"
                    class="w-full flex items-center justify-between gap-2 text-left text-xs sm:text-sm font-bold text-slate-900 cursor-pointer py-0.5">
                <span>Ringkasan, Filter &amp; Pencarian</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                    <span x-text="topInfoOpen ? 'Sembunyikan' : 'Tampilkan'"></span>
                    <svg class="w-4 h-4 transition-transform duration-150"
                         :class="topInfoOpen ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </span>
            </button>

            <div x-show="topInfoOpen"
                 x-cloak
                 class="mt-3 pt-3 border-t border-slate-200/80 space-y-2.5">

                <!-- Baris 1: Kavling Terwakili & Belum Terwakili -->
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                Kavling Hadir / Terwakili
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-emerald-900 mt-0.5 leading-tight"
                                 x-text="representedUnitsCount"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">
                                Belum Hadir
                            </div>
                            <div class="text-2xl sm:text-3xl font-black text-amber-950 mt-0.5 leading-tight"
                                 x-text="Math.max(0, totalUnitsCount - representedUnitsCount)"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Baris 2: Kehadiran Pemilih & Distribusi Kanal Hak Suara -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                Pemilih Hadir
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5 leading-tight"
                                 x-text="checkedInResidentCount"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700">
                                Pemilih Belum Hadir
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5 leading-tight"
                                 x-text="Math.max(0, totalRosterResidentsCount - checkedInResidentCount)"></div>
                        </div>
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">
                                Kanal Luring
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-amber-950 mt-0.5 leading-tight"
                                 x-text="channelOnsiteCount"></div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-sky-800">
                                Kanal Daring
                            </div>
                            <div class="text-xl sm:text-2xl font-black text-sky-950 mt-0.5 leading-tight"
                                 x-text="channelOnlineCount"></div>
                        </div>
                    </div>
                </div>

                <!-- Tab Blok -->
                <div class="flex flex-wrap items-center gap-1.5 pt-0.5" role="tablist" aria-label="Filter Blok">
                    <button type="button"
                            @click="rosterBlockFilter = ''"
                            :class="rosterBlockFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition">
                        Semua Blok
                    </button>

                    <template x-for="blk in blockTabs" :key="blk">
                        <button type="button"
                                @click="rosterBlockFilter = blk"
                                :class="rosterBlockFilter === blk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            <span x-text="blk"></span>
                        </button>
                    </template>
                </div>

                <!-- Pencarian & Filter Status Hadir -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <div class="sm:col-span-7">
                        <input type="text"
                               x-model="rosterSearch"
                               placeholder="Cari nomor kavling (misal: A-1, B-2, C-21) atau nama pemilih..."
                               class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                    </div>

                    <div class="sm:col-span-5 flex items-center gap-1.5">
                        <button type="button"
                                @click="rosterPresenceFilter = 'all'"
                                :class="rosterPresenceFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Semua
                        </button>
                        <button type="button"
                                @click="rosterPresenceFilter = 'unmarked'"
                                :class="rosterPresenceFilter === 'unmarked' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-900'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Belum Hadir
                        </button>
                        <button type="button"
                                @click="rosterPresenceFilter = 'present'"
                                :class="rosterPresenceFilter === 'present' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                                class="flex-1 py-2 px-2.5 rounded-xl text-xs font-bold cursor-pointer transition">
                            Hadir
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Kavling & Pemilih Terdaftar (dari election_unit_voters) -->
        <div class="px-4 sm:px-6 py-4">
            <div x-show="loadingRoster" class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                Memuat daftar pemilih dari election_unit_voters...
            </div>

            <div x-show="!loadingRoster && filteredUnitGroups.length === 0"
                 class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                Tidak ada data pada tabel election_unit_voters untuk sesi ini yang cocok dengan filter.
            </div>

            <div x-show="!loadingRoster && filteredUnitGroups.length > 0"
                 class="divide-y divide-slate-200/80 border border-slate-200 rounded-xl overflow-hidden">
                <template x-for="unitGroup in filteredUnitGroups" :key="unitGroup.key">
                    <div :class="groupHasAnyPresent(unitGroup) ? 'bg-emerald-50/35' : 'bg-white'"
                         class="p-3 sm:px-4 flex flex-col md:flex-row md:items-start justify-between gap-2.5 md:gap-3 hover:bg-slate-50/80">

                        <!-- Kode Kavling -->
                        <div class="flex items-center gap-1.5 shrink-0 md:w-32 md:pt-1">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-extrabold"
                                  x-text="unitGroup.unit_label || '-'"></span>
                        </div>

                        <!-- Pemilih Terdaftar pada election_unit_voters -->
                        <div class="flex-1 flex flex-col gap-1.5 sm:gap-2 min-w-0">
                            <template x-for="person in (unitGroup.members || [])" :key="person.key">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 sm:py-1.5 sm:px-2.5 rounded-xl bg-slate-50/80 border border-slate-200/60">
                                    <!-- Baris Identitas Pemilih & Kanal Hak Suara -->
                                    <div class="w-full sm:w-auto sm:flex-1 min-w-0 flex flex-wrap sm:flex-nowrap items-center justify-between sm:justify-start gap-1.5 sm:gap-2">
                                        <template x-if="getOnlineWaUrl(person)">
                                            <a :href="getOnlineWaUrl(person)"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               :title="person.is_present
                                                   ? 'Kirim pengingat waktu pencoblosan via WhatsApp'
                                                   : 'Kirim konfirmasi kesiapan via WhatsApp'"
                                               class="text-sm font-extrabold text-sky-700 hover:text-sky-900 underline decoration-sky-400 underline-offset-2 break-words sm:truncate leading-snug inline-flex items-center gap-1">
                                                <span x-text="person.name"></span>
                                                <span class="text-[11px] no-underline shrink-0" aria-hidden="true">↗</span>
                                            </a>
                                        </template>
                                        <template x-if="!getOnlineWaUrl(person)">
                                            <span class="text-sm font-extrabold text-slate-900 break-words sm:truncate leading-snug"
                                                  x-text="person.name"></span>
                                        </template>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase shrink-0"
                                                  :class="(person.voting_mode || 'onsite') === 'online'
                                                      ? 'bg-sky-50 text-sky-700 border border-sky-200'
                                                      : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                                  x-text="(person.voting_mode || 'onsite') === 'online' ? 'Daring' : 'Luring'"></span>

                                            <span x-show="isPersonPresent(person)"
                                                  class="inline-flex px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold shrink-0"
                                                  :class="(person.voting_mode || 'onsite') === 'online'
                                                      ? 'bg-sky-50 text-sky-800 border border-sky-200'
                                                      : 'bg-emerald-50 text-emerald-800 border border-emerald-200'"
                                                  x-text="(person.voting_mode || 'onsite') === 'online' ? 'Siap Memilih' : 'Hadir'"></span>

                                            <span x-show="isPersonPresent(person) && person.attended_at"
                                                  class="hidden sm:inline text-[11px] text-slate-500 shrink-0"
                                                  x-text="person.attended_at ? ('Pukul ' + formatTimeOnly(person.attended_at)) : ''"></span>
                                        </div>
                                    </div>

                                    <!-- 2 Pilihan Cepat: Belum Hadir / Belum Respon | Hadir / Siap Memilih -->
                                    <div class="w-full sm:w-auto grid grid-cols-2 sm:inline-flex rounded-xl border border-slate-200 bg-white p-0.5 shrink-0">
                                        <button type="button"
                                                :disabled="busyPersonKey === person.key || (!person.is_present && person.has_voted)"
                                                @click="setVoterAttendance(person, 'absent')"
                                                :class="!person.is_present
                                                    ? 'bg-slate-700 text-white'
                                                    : 'text-slate-600 hover:bg-slate-100'"
                                                class="px-3 py-1.5 sm:py-1 rounded-lg text-[11px] font-bold text-center cursor-pointer transition disabled:opacity-40"
                                                x-text="(person.voting_mode || 'onsite') === 'online' ? 'Belum Respon' : 'Belum Hadir'">
                                        </button>
                                        <button type="button"
                                                :disabled="busyPersonKey === person.key"
                                                @click="setVoterAttendance(person, 'present')"
                                                :class="person.is_present
                                                    ? ((person.voting_mode || 'onsite') === 'online' ? 'bg-sky-600 text-white' : 'bg-emerald-600 text-white')
                                                    : ((person.voting_mode || 'onsite') === 'online' ? 'text-sky-800 hover:bg-sky-50' : 'text-emerald-800 hover:bg-emerald-50')"
                                                class="px-3 py-1.5 sm:py-1 rounded-lg text-[11px] font-bold text-center cursor-pointer transition disabled:opacity-40"
                                                x-text="(person.voting_mode || 'onsite') === 'online' ? 'Siap Memilih' : 'Hadir'">
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                    </div>
                </template>
            </div>
        </div>

    </section>
</div>

@push('scripts')
<script>
function ppmtElectionAttendancePage() {
    const params = new URLSearchParams(window.location.search);
    const initialElectionParam = params.get('election_id') || params.get('eventid') || '';

    return {
        token: localStorage.getItem('ppmt_token'),
        topInfoOpen: false,
        elections: [],
        selectedElectionId: initialElectionParam,
        unitGroups: [],
        loadingRoster: false,
        rosterSearch: '',
        rosterBlockFilter: '',
        rosterPresenceFilter: 'all',
        busyPersonKey: '',
        toastMessage: '',
        toastType: 'success',
        officerName: '',

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        notify(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
        },

        get activeElection() {
            return this.elections.find(e => String(e.id) === String(this.selectedElectionId)) || null;
        },

        normalizeWaDigits(rawPhone) {
            let digits = String(rawPhone || '').replace(/\D+/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            } else if (digits.startsWith('8')) {
                digits = '62' + digits;
            }
            return digits;
        },

        formatDeadlineDisplay(val) {
            if (!val) return 'belum ditentukan';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return String(val);
            return d.toLocaleString('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }) + ' WIB';
        },

        formatRemainingTime(endsAtVal) {
            if (!endsAtVal) return 'sebentar lagi';
            const end = new Date(endsAtVal);
            if (Number.isNaN(end.getTime())) return 'sebentar lagi';

            const diffMs = end.getTime() - Date.now();
            if (diffMs <= 0) return '0 menit (batas waktu telah berakhir)';

            const totalMinutes = Math.floor(diffMs / 60000);
            const days = Math.floor(totalMinutes / (60 * 24));
            const hours = Math.floor((totalMinutes % (60 * 24)) / 60);
            const minutes = totalMinutes % 60;

            const parts = [];
            if (days > 0) parts.push(`${days} hari`);
            if (hours > 0) parts.push(`${hours} jam`);
            if (minutes > 0 || parts.length === 0) parts.push(`${minutes} menit`);

            return parts.join(' ');
        },

        getOnlineWaUrl(person) {
            if (!person || (person.voting_mode || 'onsite') !== 'online' || person.has_voted) {
                return null;
            }

            const digits = this.normalizeWaDigits(person.phone);
            if (!digits) return null;

            const voterName = (person.name && person.name !== 'Belum ditetapkan')
                ? person.name.trim()
                : 'Warga';
            const electionTitle = this.activeElection?.title || 'pemilihan';
            const deadlineText = this.formatDeadlineDisplay(this.activeElection?.ends_at);
            const officerText = this.officerName
                ? `\n\nPetugas: ${this.officerName} (Tim Pemungutan Suara)`
                : `\n\nPetugas: Tim Pemungutan Suara`;

            let message = '';
            if (!person.is_present) {
                message = `Selamat malam Bapak/Ibu/Saudara *${voterName}*, maaf mengganggu aktivitasnya.\n\nKami dari Tim Pemungutan Suara belum mendapatkan konfirmasi kesiapan _njenengan_ untuk melakukan pencoblosan pada kegiatan *${electionTitle}*.\n\nMohon segera dilakukan konfirmasi bahwa njenengan sudah siap menggunakan hak pilih njenengan secara online, mengingat batas waktu pencoblosan berakhir pada *${deadlineText}*.${officerText}`;
            } else {
                const remainingText = this.formatRemainingTime(this.activeElection?.ends_at);
                message = `Selamat malam Bapak/Ibu/Saudara *${voterName}*.\n\nWaktu pencoblosan kurang *${remainingText}*, mohon segera digunakan hak pilihnya secara online melalui tautan yang sudah dikirimkan sebelumnya.${officerText}`;
            }

            return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await Promise.all([
                this.loadMe(),
                this.loadElections()
            ]);
            if (this.selectedElectionId) {
                await this.refreshAll();
            }
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) return;
                const json = await res.json().catch(() => ({}));
                this.officerName = json.data?.display_name || json.data?.name || '';
            } catch (e) {
                // Abaikan jika gagal mengambil nama petugas
            }
        },

        async loadElections() {
            const res = await fetch('/api/v1/elections/manage', { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json().catch(() => ({}));
            if (res.ok) {
                this.elections = json.data || [];
                if (!this.selectedElectionId && this.elections.length > 0) {
                    this.selectedElectionId = String(this.elections[0].id);
                }
            } else {
                this.notify(json.message || 'Gagal memuat sesi pemilihan.', 'error');
            }
        },

        async onElectionChange() {
            await this.refreshAll();
        },

        async refreshAll() {
            if (!this.selectedElectionId) return;
            await this.loadElectionUnitVoters();
        },

        /**
         * Memuat baris langsung dari election_unit_voters melalui endpoint /dpt
         */
        async loadElectionUnitVoters() {
            if (!this.selectedElectionId || this.loadingRoster) return;
            this.loadingRoster = true;
            try {
                const res = await fetch(`/api/v1/elections/manage/${this.selectedElectionId}/dpt`, {
                    headers: this.headers()
                });

                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.unitGroups = [];
                    this.notify(json.message || 'Gagal memuat daftar election_unit_voters.', 'error');
                    return;
                }

                const rawRows = Array.isArray(json.data) ? json.data : [];
                const mapByUnit = new Map();

                for (const row of rawRows) {
                    const unitCode = row.unit_code || '-';
                    const unitId = row.unit_id ?? row.id ?? unitCode;
                    const groupKey = `unit-${unitId}`;
                    const blockLabel = row.block ? `Blok ${row.block}` : (String(unitCode).split('-')[0] || '');

                    if (!mapByUnit.has(groupKey)) {
                        mapByUnit.set(groupKey, {
                            key: groupKey,
                            unit_id: row.unit_id ?? null,
                            unit_label: unitCode,
                            block_label: blockLabel,
                            members: []
                        });
                    }

                    const voterName = row.voter_name || 'Belum ditetapkan';
                    mapByUnit.get(groupKey).members.push({
                        key: `euv-${row.id || unitId}`,
                        election_unit_voter_id: row.id || null,
                        user_id: row.voter_user_id || null,
                        name: voterName,
                        phone: row.voter_phone || null,
                        unit_label: unitCode,
                        block_label: blockLabel,
                        voting_mode: row.voting_mode || 'onsite',
                        is_present: Boolean(row.is_present),
                        attended_at: row.attended_at || null,
                        has_voted: Boolean(row.has_voted)
                    });
                }

                this.unitGroups = this.sortGroupsByUnitId([...mapByUnit.values()]);
            } finally {
                this.loadingRoster = false;
            }
        },

        normalizeBlockLetter(groupOrPerson) {
            const rawBlock = String(groupOrPerson?.block_label || '').replace(/^blok\s+/i, '').trim();
            if (/^[A-Za-z]+$/.test(rawBlock)) {
                return rawBlock.toUpperCase();
            }
            const unitCode = String(groupOrPerson?.unit_label || '').trim();
            const match = unitCode.match(/^([A-Za-z]+)/);
            return match ? match[1].toUpperCase() : rawBlock.toUpperCase();
        },

        sortGroupsByUnitId(groups) {
            return [...groups].sort((a, b) => {
                const hasIdA = a?.unit_id !== null && a?.unit_id !== undefined && a?.unit_id !== '';
                const hasIdB = b?.unit_id !== null && b?.unit_id !== undefined && b?.unit_id !== '';

                if (hasIdA && hasIdB) {
                    const numA = Number(a.unit_id);
                    const numB = Number(b.unit_id);
                    if (!Number.isNaN(numA) && !Number.isNaN(numB) && numA !== numB) {
                        return numA - numB;
                    }
                } else if (hasIdA !== hasIdB) {
                    return hasIdA ? -1 : 1;
                }

                return String(a?.unit_label || '').localeCompare(String(b?.unit_label || ''), 'id');
            });
        },

        get blockTabs() {
            const baseBlocks = ['A', 'B', 'C', 'D'];
            const extras = new Set();
            for (const g of this.unitGroups) {
                const letter = this.normalizeBlockLetter(g);
                if (letter && !baseBlocks.includes(letter)) {
                    extras.add(letter);
                }
            }
            return [...baseBlocks, ...[...extras].sort((a, b) => a.localeCompare(b, 'id'))];
        },

        groupHasAnyPresent(unitGroup) {
            return (unitGroup?.members || []).some(p => this.isPersonPresent(p));
        },

        get totalUnitsCount() {
            return this.unitGroups.length;
        },

        get representedUnitsCount() {
            return this.unitGroups.filter(g => this.groupHasAnyPresent(g)).length;
        },

        get filteredUnitGroups() {
            const term = (this.rosterSearch || '').trim().toLowerCase();
            const filtered = this.unitGroups.filter(unitGroup => {
                if (this.rosterBlockFilter && this.normalizeBlockLetter(unitGroup) !== this.rosterBlockFilter) {
                    return false;
                }

                const members = unitGroup.members || [];
                if (this.rosterPresenceFilter === 'unmarked') {
                    const hasUnmarked = members.some(p => !this.isPersonPresent(p));
                    if (!hasUnmarked) return false;
                } else if (this.rosterPresenceFilter === 'present') {
                    const hasPresent = members.some(p => this.isPersonPresent(p));
                    if (!hasPresent) return false;
                }

                if (!term) return true;

                const unitMatch = [unitGroup.unit_label, unitGroup.block_label]
                    .filter(Boolean).join(' ').toLowerCase().includes(term);
                if (unitMatch) return true;

                return members.some(p =>
                    [p.name, p.unit_label, p.block_label]
                        .filter(Boolean).join(' ').toLowerCase().includes(term)
                );
            });

            return this.sortGroupsByUnitId(filtered);
        },

        get totalRosterResidentsCount() {
            return this.unitGroups.reduce((acc, g) => acc + (g.members || []).length, 0);
        },

        get checkedInResidentCount() {
            return this.unitGroups.reduce((acc, g) => {
                const presentInUnit = (g.members || []).filter(p => this.isPersonPresent(p)).length;
                return acc + presentInUnit;
            }, 0);
        },

        get channelOnsiteCount() {
            return this.unitGroups.reduce((acc, g) => {
                const count = (g.members || []).filter(p => (p.voting_mode || 'onsite') === 'onsite').length;
                return acc + count;
            }, 0);
        },

        get channelOnlineCount() {
            return this.unitGroups.reduce((acc, g) => {
                const count = (g.members || []).filter(p => p.voting_mode === 'online').length;
                return acc + count;
            }, 0);
        },

        isPersonPresent(person) {
            return Boolean(person && person.is_present);
        },

        formatTimeOnly(val) {
            if (!val) return '';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        async setVoterAttendance(person, attendanceStatus) {
            if (!this.selectedElectionId || !person || !person.election_unit_voter_id || this.busyPersonKey) return;
            this.busyPersonKey = person.key;
            try {
                const res = await fetch(
                    `/api/v1/elections/manage/${this.selectedElectionId}/voters/${person.election_unit_voter_id}/attendance`,
                    {
                        method: 'PATCH',
                        headers: this.headers(),
                        body: JSON.stringify({ attendance: attendanceStatus })
                    }
                );
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    const isOnline = (person.voting_mode || 'onsite') === 'online';
                    const defaultMsg = attendanceStatus === 'present'
                        ? (isOnline ? 'Pemilih daring ditandai Siap Memilih.' : 'Status kehadiran berhasil diperbarui.')
                        : (isOnline ? 'Status pemilih daring dikembalikan ke Belum Respon.' : 'Status kehadiran dikembalikan ke Belum Hadir.');
                    this.notify(json.message || defaultMsg, 'success');
                    await this.loadElectionUnitVoters();
                } else {
                    this.notify(json.message || 'Gagal memperbarui status kehadiran.', 'error');
                }
            } catch (e) {
                this.notify('Terjadi kesalahan jaringan saat menyimpan kehadiran.', 'error');
            } finally {
                this.busyPersonKey = '';
            }
        }
    };
}
</script>
@endpush
@endsection