@props([
    'activityId' => null,
    'activityTitle' => 'Kegiatan',
    'teams' => [],
    'buttonLabel' => 'Absensi',
])

<div x-data="ppmtAttendanceModalComponent({
        initialActivityId: @js($activityId),
        initialTitle: @js($activityTitle),
        initialTeams: @js($teams),
     })"
     @open-attendance-modal.window="handleOpenEvent($event.detail)"
     class="inline-block">

    <!-- Tombol Pemicu di Halaman Pemanggil -->
    <button type="button"
            @click="openModal()"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition shadow-2xs">
        <span>{{ $buttonLabel }}</span>
        <span x-show="summary.total_recorded > 0"
              class="px-2 py-0.5 rounded-full bg-emerald-950/30 text-[11px] font-mono"
              x-text="(summary.present_count ?? 0) + '/' + (summary.total_recorded ?? 0)"></span>
    </button>

    <!-- Backdrop & Modal -->
    <div x-show="isOpen"
         x-cloak
         @keydown.escape.window="closeModal()"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-[1px]">

        <div @click.stop
             class="w-full max-w-4xl h-[90vh] max-h-[90vh] bg-white rounded-xl border border-slate-200 shadow-2xl flex flex-col overflow-hidden text-left">

            <!-- Header Modal (Statis) -->
            <div class="px-4 sm:px-6 py-3.5 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50/70 shrink-0">
                <div class="min-w-0 flex-1 pr-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                        Modul Absensi &amp; Daftar Hadir
                    </div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 break-words leading-snug mt-0.5"
                        x-text="activeTitle || 'Absensi Kegiatan'"></h2>
                </div>

                <button type="button"
                        @click="closeModal()"
                        title="Tutup"
                        aria-label="Tutup modal"
                        class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 hover:text-rose-700 border border-rose-200 inline-flex items-center justify-center cursor-pointer transition shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Alert / Toast Lokal Modal (Tetap Tampil, Tidak Ikut Ter-collapse) -->
            <div x-show="localToast"
                 x-cloak
                 :class="localToastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
                 class="mx-4 sm:mx-6 mt-3 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between shrink-0">
                <span x-text="localToast"></span>
                <button type="button" @click="localToast = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
            </div>

            <!-- Informasi Atas + Filter + Search (Collapsed Secara Default, Menempel pada Modal) -->
            <div class="px-4 sm:px-6 py-2.5 border-b border-slate-200 bg-white shrink-0">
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

                    <!-- Baris 1 (Prioritas Utama): Kavling Terwakili & Belum Terwakili -->
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                    Kavling Terwakili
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
                                    Belum Terwakili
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

                    <!-- Baris 2 (Prioritas Kedua - Basis Individu): Hadir & Tidak Hadir -->
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/90 px-3.5 py-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                    Hadir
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
                                    Tidak Hadir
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
                    </div>

                    <!-- Navigasi Tab Blok -->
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

                    <!-- Pencarian Cepat & Filter Status Hadir -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="sm:col-span-7">
                            <input type="text"
                                   x-model="rosterSearch"
                                   placeholder="Cari nomor kavling (misal: A-1, B-2, C-21) atau nama warga..."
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

            <!-- Area Scroll Khusus List Kavling & Nama -->
            <div class="px-4 sm:px-6 py-3.5 overflow-y-auto flex-1 min-h-0">
                <div x-show="loadingRoster" class="p-5 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                    Memuat daftar kavling &amp; warga...
                </div>

                <div x-show="!loadingRoster && filteredUnitGroups.length === 0"
                     class="p-5 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    Tidak ada kavling tipe rumah yang sesuai dengan filter.
                </div>

                <!-- 1 Baris per Kavling -->
                <div x-show="!loadingRoster && filteredUnitGroups.length > 0"
                     class="divide-y divide-slate-200/80 border border-slate-200 rounded-xl overflow-hidden">
                    <template x-for="unitGroup in filteredUnitGroups" :key="unitGroup.key">
                        <div :class="groupHasAnyPresent(unitGroup) ? 'bg-emerald-50/35' : 'bg-white'"
                             class="p-3 sm:px-4 flex flex-col md:flex-row md:items-start justify-between gap-2.5 md:gap-3 hover:bg-slate-50/80">

                            <!-- Nomor Kavling + Ikon Grup Orang di Sebelahnya jika Penghuni > 1 -->
                            <div class="flex items-center gap-1.5 shrink-0 md:w-32 md:pt-1">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-extrabold"
                                      x-text="unitGroup.unit_label || '-'"></span>

                                <button x-show="(unitGroup.members || []).length > 1"
                                        type="button"
                                        @click="toggleUnitExpand(unitGroup.key)"
                                        :title="isUnitExpanded(unitGroup.key) ? 'Sembunyikan penghuni lainnya' : 'Tampilkan semua penghuni kavling'"
                                        :aria-label="isUnitExpanded(unitGroup.key) ? 'Sembunyikan penghuni lainnya' : 'Tampilkan semua penghuni kavling'"
                                        :class="isUnitExpanded(unitGroup.key) ? 'bg-slate-800 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                                        class="w-7 h-7 rounded-lg inline-flex items-center justify-center cursor-pointer transition shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Daftar Warga & Toggle Kehadiran dalam 1 Baris Kavling -->
                            <div class="flex-1 flex flex-col gap-1.5 sm:gap-2 min-w-0">
                                <template x-if="(unitGroup.members || []).length === 0">
                                    <div class="text-xs text-slate-400 italic py-1">
                                        Belum ada data penghuni tercatat pada kavling ini.
                                    </div>
                                </template>

                                <template x-for="person in visibleMembersForGroup(unitGroup)" :key="person.key">
                                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 py-1.5 px-2.5 rounded-xl bg-slate-50/80 border border-slate-200/60">
                                        <div class="min-w-0 flex-1 flex items-center gap-1.5 sm:gap-2">
                                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" x-text="person.name"></span>

                                            <span x-show="isRepresentativeMember(unitGroup, person)"
                                                  title="Wakil Kavling"
                                                  aria-label="Wakil Kavling"
                                                  class="inline-flex items-center justify-center text-amber-500 shrink-0">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            </span>

                                            <span x-show="isPersonPresent(person)"
                                                  class="hidden sm:inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold shrink-0">
                                                Hadir
                                            </span>

                                            <span x-show="isPersonPresent(person) && personAttendance(person)?.checked_in_at"
                                                  class="hidden sm:inline text-[11px] text-slate-500 shrink-0"
                                                  x-text="personAttendance(person)?.checked_in_at ? ('Pukul ' + formatTimeOnly(personAttendance(person).checked_in_at)) : ''"></span>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <!-- Tombol Tukar Wakil Kavling (Hanya Muncul Jika Penghuni > 1 & Belum Menjadi Wakil) -->
                                            <button x-show="(unitGroup.members || []).length > 1 && !isRepresentativeMember(unitGroup, person)"
                                                    type="button"
                                                    :disabled="busyRepKey === person.key"
                                                    @click="setUnitRepresentative(unitGroup, person)"
                                                    class="px-2 py-1 rounded-lg bg-white hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-300 hover:border-amber-300 text-[11px] font-bold cursor-pointer transition disabled:opacity-50 shrink-0">
                                                <span x-text="busyRepKey === person.key ? 'Menyimpan...' : 'Jadikan wakil kavling'"></span>
                                            </button>

                                            <!-- Toggle Button Hadir / Tidak Hadir -->
                                            <button type="button"
                                                    role="switch"
                                                    :aria-checked="isPersonPresent(person)"
                                                    :disabled="busyPersonKey === person.key"
                                                    @click="togglePersonAttendance(person)"
                                                    :class="isPersonPresent(person)
                                                        ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-700'
                                                        : 'bg-slate-200 hover:bg-slate-300 text-slate-700 border-slate-300'"
                                                    class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full border text-[11px] sm:text-xs font-bold cursor-pointer transition disabled:opacity-50 shrink-0">
                                                <span :class="isPersonPresent(person) ? 'bg-white' : 'bg-slate-500'"
                                                      class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full transition"></span>
                                                <span x-text="isPersonPresent(person) ? 'Hadir' : 'Tidak Hadir'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Footer Modal: Input Manual / Tamu (Default Collapsed) -->
            <div class="px-4 sm:px-6 py-3 border-t border-slate-200 bg-slate-50/80 shrink-0">
                <button type="button"
                        @click="manualInputOpen = !manualInputOpen"
                        :aria-expanded="manualInputOpen"
                        class="w-full flex items-center justify-between gap-2 text-left text-xs sm:text-sm font-bold text-slate-900 cursor-pointer py-0.5">
                    <span>Input Manual / Tamu</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                        <span x-text="manualInputOpen ? 'Tutup Form' : 'Buka Form'"></span>
                        <svg class="w-4 h-4 transition-transform duration-150"
                             :class="manualInputOpen ? 'rotate-180' : ''"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                    </span>
                </button>

                <div x-show="manualInputOpen"
                     x-cloak
                     class="mt-3 pt-3 border-t border-slate-200/80 max-h-52 overflow-y-auto">
                    <form @submit.prevent="addAttendance()" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Peserta / Tamu *</label>
                            <input type="text" x-model="form.attendee_name" required
                                   placeholder="Contoh: Tamu Undangan"
                                   class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Blok / Ket.</label>
                            <input type="text" x-model="form.block_info"
                                   placeholder="C-21 / Tamu"
                                   class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                            <select x-model="form.status" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                <option value="present">Hadir</option>
                                <option value="permission">Izin</option>
                                <option value="sick">Sakit</option>
                                <option value="absent">Tidak Hadir</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2" x-show="teams.length > 0">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tim</label>
                            <select x-model="form.team_id" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                <option value="">-- Umum --</option>
                                <template x-for="tm in teams" :key="tm.id">
                                    <option :value="tm.id" x-text="tm.name"></option>
                                </template>
                            </select>
                        </div>
                        <div :class="teams.length > 0 ? 'sm:col-span-2' : 'sm:col-span-4'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                            <input type="text" x-model="form.notes"
                                   placeholder="Keterangan"
                                   class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                        </div>
                        <div class="sm:col-span-12 flex justify-end">
                            <button type="submit"
                                    class="w-full sm:w-auto py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer">
                                + Simpan Kehadiran
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

@once
@push('scripts')
<script>
function ppmtAttendanceModalComponent(config = {}) {
    const urlEventId = new URLSearchParams(window.location.search).get('eventid');

    return {
        token: localStorage.getItem('ppmt_token'),
        isOpen: false,
        topInfoOpen: false,
        manualInputOpen: false,
        activeId: config.initialActivityId || (urlEventId ? Number(urlEventId) : null),
        activeTitle: config.initialTitle || 'Absensi Kegiatan',
        teams: Array.isArray(config.initialTeams) ? config.initialTeams : [],
        attendances: [],
        summary: {
            total_recorded: 0,
            present_count: 0,
            permission_count: 0,
            sick_count: 0,
            absent_count: 0
        },
        unitGroups: [],
        expandedUnitKeys: [],
        loadingRoster: false,
        rosterLoaded: false,
        rosterSearch: '',
        rosterBlockFilter: '',
        rosterPresenceFilter: 'all',
        busyPersonKey: '',
        busyRepKey: '',
        localToast: '',
        localToastType: 'success',
        form: {
            attendee_name: '',
            block_info: '',
            team_id: '',
            status: 'present',
            notes: ''
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        notify(msg, type = 'success') {
            this.localToast = msg;
            this.localToastType = type;
        },

        syncContextFromHost() {
            const hostEl = this.$el.closest('[x-data]');
            const hostData = hostEl && window.Alpine ? Alpine.$data(hostEl) : null;
            const act = hostData?.currentActivity;

            if (act?.id) {
                this.activeId = act.id;
            } else if (!this.activeId) {
                const qId = new URLSearchParams(window.location.search).get('eventid');
                if (qId) this.activeId = Number(qId) || qId;
            }

            if (act?.title) {
                this.activeTitle = act.title;
            }
            if (Array.isArray(act?.teams)) {
                this.teams = act.teams;
            }
        },

        handleOpenEvent(detail = {}) {
            if (detail.activityId) this.activeId = detail.activityId;
            if (detail.activityTitle) this.activeTitle = detail.activityTitle;
            if (Array.isArray(detail.teams)) this.teams = detail.teams;
            this.openModal();
        },

        async openModal() {
            this.syncContextFromHost();
            this.localToast = '';

            if (!this.activeId) {
                this.notify('ID kegiatan belum ditentukan.', 'error');
                this.isOpen = true;
                return;
            }
            this.isOpen = true;
            await this.loadAttendances();
            if (!this.rosterLoaded) {
                await this.loadResidentRoster();
            }
        },

        closeModal() {
            this.isOpen = false;
            this.localToast = '';
        },

        isHouseUnitType(val) {
            return String(val || '').trim().toLowerCase() === 'rumah';
        },

        isPrimaryContactValue(val) {
            return val === 1 || val === true || val === '1';
        },

        isRepresentativeMember(unitGroup, person) {
            const members = unitGroup?.members || [];
            if (members.length === 1) {
                return members[0]?.key === person?.key;
            }
            return this.isPrimaryContactValue(person?.is_primary_contact);
        },

        applyLocalRepresentative(unitGroup, targetPerson) {
            if (!unitGroup || !targetPerson) return;
            unitGroup.members = (unitGroup.members || []).map(m => ({
                ...m,
                is_primary_contact: m.key === targetPerson.key ? 1 : 0
            }));
        },

        async setUnitRepresentative(unitGroup, targetPerson) {
            if (!unitGroup || !targetPerson || (unitGroup.members || []).length <= 1) return;
            if (this.isRepresentativeMember(unitGroup, targetPerson)) return;

            if (!targetPerson.membership_id) {
                this.notify('ID keanggotaan (membership_id) tidak ditemukan untuk penghuni ini.', 'error');
                return;
            }

            this.busyRepKey = targetPerson.key;
            try {
                const res = await fetch(`/api/v1/governance/unit-memberships/${targetPerson.membership_id}/primary-contact`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({
                        unit_id: unitGroup.unit_id || null,
                        user_id: targetPerson.user_id || null,
                        is_primary_contact: true
                    })
                });

                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notify(json.message || 'Gagal memperbarui wakil kavling.', 'error');
                    return;
                }

                this.applyLocalRepresentative(unitGroup, targetPerson);
                this.notify(json.message || `${targetPerson.name} ditetapkan sebagai wakil kavling ${unitGroup.unit_label || '-'}.`);
            } finally {
                this.busyRepKey = '';
            }
        },

        isUnitExpanded(unitKey) {
            return this.expandedUnitKeys.includes(unitKey);
        },

        toggleUnitExpand(unitKey) {
            if (this.isUnitExpanded(unitKey)) {
                this.expandedUnitKeys = this.expandedUnitKeys.filter(k => k !== unitKey);
            } else {
                this.expandedUnitKeys = [...this.expandedUnitKeys, unitKey];
            }
        },

        visibleMembersForGroup(unitGroup) {
            const members = unitGroup?.members || [];
            if (members.length <= 1) return members;
            if (this.isUnitExpanded(unitGroup.key)) return members;

            const primaries = members.filter(m => this.isPrimaryContactValue(m.is_primary_contact));
            if (primaries.length > 0) return primaries;

            return [members[0]];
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
                    [p.name, p.unit_label, p.block_label, p.role_label]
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

        personAttendance(person) {
            if (!person) return null;
            if (person.user_id) {
                const byUser = this.attendances.find(a => Number(a.user_id) === Number(person.user_id));
                if (byUser) return byUser;
            }
            const normName = (person.name || '').trim().toLowerCase();
            const normUnit = (person.unit_label || '').trim().toLowerCase();
            return this.attendances.find(a =>
                (a.attendee_name || '').trim().toLowerCase() === normName &&
                (!normUnit || (a.block_info || '').trim().toLowerCase().includes(normUnit))
            ) || null;
        },

        isPersonPresent(person) {
            return this.personAttendance(person)?.status === 'present';
        },

        formatTimeOnly(val) {
            if (!val) return '';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        emitUpdated() {
            this.$dispatch('attendance-updated', {
                activityId: this.activeId,
                attendances: this.attendances,
                summary: this.summary
            });
        },

        async loadAttendances() {
            if (!this.activeId) return;
            const res = await fetch(`/api/v1/activities/${this.activeId}/attendances`, { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.attendances = json.data || [];
                this.summary = json.summary || {
                    total_recorded: this.attendances.length,
                    present_count: this.attendances.filter(a => a.status === 'present').length,
                    permission_count: this.attendances.filter(a => a.status === 'permission').length,
                    sick_count: this.attendances.filter(a => a.status === 'sick').length,
                    absent_count: this.attendances.filter(a => a.status === 'absent').length
                };
                this.emitUpdated();
            }
        },

        async loadResidentRoster() {
            if (this.loadingRoster) return;
            this.loadingRoster = true;
            try {
                const regRes = await fetch('/api/v1/governance/occupancy-registry', { headers: this.headers() });
                if (regRes.ok) {
                    const regJson = await regRes.json();
                    const groups = [];
                    for (const unit of (regJson.data?.units || [])) {
                        if (!this.isHouseUnitType(unit.unit_type)) continue;

                        const unitCode = unit.code || '';
                        const blockLabel = unit.block ? `Blok ${unit.block}` : (unitCode.split('-')[0] || '');
                        const members = (unit.members || []).map(m => {
                            const displayName = m.raw_name || m.name || 'Warga';
                            return {
                                key: `u-${unit.id || unitCode}-m-${m.membership_id || m.user_id || displayName}`,
                                membership_id: m.membership_id || m.id || null,
                                user_id: m.user_id || null,
                                name: displayName,
                                unit_label: unitCode || blockLabel,
                                block_label: blockLabel,
                                role_label: m.sub_role_label || '',
                                is_primary_contact: m.is_primary_contact ?? 0
                            };
                        });

                        groups.push({
                            key: `unit-${unit.id || unitCode}`,
                            unit_id: unit.id ?? null,
                            unit_label: unitCode || blockLabel || '-',
                            block_label: blockLabel,
                            members
                        });
                    }
                    this.unitGroups = this.sortGroupsByUnitId(groups);
                    this.rosterLoaded = true;
                    return;
                }

                const dirRes = await fetch('/api/v1/residents/directory', { headers: this.headers() });
                if (dirRes.ok) {
                    const dirJson = await dirRes.json();
                    const mapByUnit = new Map();
                    for (const r of (dirJson.data || [])) {
                        const units = Array.isArray(r.units) && r.units.length > 0 ? r.units : [];
                        for (const u of units) {
                            if (!this.isHouseUnitType(u?.unit_type)) continue;

                            const unitCode = u?.unit_code || 'Tanpa Kavling';
                            const unitId = u?.unit_id ?? u?.id ?? null;
                            const blockLabel = u?.unit_code ? `Blok ${u.unit_code.split('-')[0]}` : (u?.zone || '');
                            const groupKey = unitId !== null ? `id-${unitId}` : `code-${unitCode}`;

                            if (!mapByUnit.has(groupKey)) {
                                mapByUnit.set(groupKey, {
                                    key: groupKey,
                                    unit_id: unitId,
                                    unit_label: unitCode,
                                    block_label: blockLabel,
                                    members: []
                                });
                            }

                            mapByUnit.get(groupKey).members.push({
                                key: `d-${r.id}-${unitCode}`,
                                membership_id: u?.membership_id || null,
                                user_id: r.id || null,
                                name: r.name || r.display_name || 'Warga',
                                unit_label: u?.unit_code || '',
                                block_label: blockLabel,
                                role_label: u?.sub_role || '',
                                is_primary_contact: u?.is_primary_contact ?? 0
                            });
                        }
                    }
                    this.unitGroups = this.sortGroupsByUnitId([...mapByUnit.values()]);
                    this.rosterLoaded = true;
                }
            } finally {
                this.loadingRoster = false;
            }
        },

        async togglePersonAttendance(person) {
            if (!this.activeId || !person) return;
            this.busyPersonKey = person.key;
            try {
                const existing = this.personAttendance(person);
                if (existing && existing.status === 'present') {
                    const res = await fetch(`/api/v1/activity-attendances/${existing.id}`, {
                        method: 'DELETE',
                        headers: this.headers()
                    });
                    if (res.ok) {
                        this.notify(`Catatan hadir ${person.name} (${person.unit_label || '-'}) dihapus.`);
                        await this.loadAttendances();
                    } else {
                        const json = await res.json().catch(() => ({}));
                        this.notify(json.message || 'Gagal menghapus catatan kehadiran.', 'error');
                    }
                    return;
                }

                const payload = {
                    user_id: person.user_id || null,
                    attendee_name: person.name,
                    block_info: person.unit_label || person.block_label || null,
                    status: 'present'
                };
                const res = await fetch(
                    existing ? `/api/v1/activity-attendances/${existing.id}` : `/api/v1/activities/${this.activeId}/attendances`,
                    { method: existing ? 'PATCH' : 'POST', headers: this.headers(), body: JSON.stringify(payload) }
                );
                const json = await res.json();
                if (res.ok) {
                    this.notify(`${person.name} (${person.unit_label || '-'}) dicatat Hadir.`);
                    await this.loadAttendances();
                } else {
                    this.notify(json.message || 'Gagal mencatat kehadiran.', 'error');
                }
            } finally {
                this.busyPersonKey = '';
            }
        },

        async addAttendance() {
            if (!this.activeId) return;
            const res = await fetch(`/api/v1/activities/${this.activeId}/attendances`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    attendee_name: this.form.attendee_name.trim(),
                    block_info: this.form.block_info ? this.form.block_info.trim() : null,
                    team_id: this.form.team_id ? Number(this.form.team_id) : null,
                    status: this.form.status || 'present',
                    notes: this.form.notes ? this.form.notes.trim() : null
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.notify(json.message || 'Kehadiran disimpan.');
                this.form = { attendee_name: '', block_info: '', team_id: '', status: 'present', notes: '' };
                await this.loadAttendances();
            } else {
                this.notify(json.message || 'Gagal menyimpan kehadiran.', 'error');
            }
        }
    }
}
</script>
@endpush
@endonce