@extends('layouts.app')

@section('title', 'Kegiatan, Tim, Tugas & Kebutuhan Acara — Panel Pengurus PPMT')
@section('subpage_title', 'Kegiatan & Kebutuhan Acara')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtActivityResourcesPanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200">
        Memuat data kegiatan, tim, tugas &amp; kebutuhan acara...
    </div>

    <div x-show="!loading" x-cloak class="space-y-5">

        <!-- Notifikasi -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-sm opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- ===================================================================== -->
        <!-- MODE DAFTAR KEGIATAN (Tampil saat belum memilih / membuka eventid)    -->
        <!-- ===================================================================== -->
        <div x-show="!currentActivity" class="space-y-5">

            <!-- Bar Buat Kegiatan Baru -->
            <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Daftar Kegiatan &amp; Acara</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Klik salah satu kegiatan untuk membuka halaman detail, kebutuhan, tugas, tim, dan absensi.</p>
                    </div>

                    <button type="button"
                            @click="showNewActivityForm = !showNewActivityForm"
                            class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold self-start sm:self-auto cursor-pointer transition">
                        <span x-text="showNewActivityForm ? 'Tutup Form Acara' : '+ Kegiatan / Acara Baru'"></span>
                    </button>
                </div>

                <!-- Form Buat Kegiatan Baru -->
                <form x-show="showNewActivityForm"
                      @submit.prevent="createActivity()"
                      class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Kegiatan / Acara *</label>
                        <input type="text" x-model="newActivity.title" required
                               placeholder="Pemungutan Suara Pemilihan Ketua RT.5B"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis</label>
                        <select x-model="newActivity.activity_type" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="event">Acara (Event)</option>
                            <option value="program">Program Kerja</option>
                            <option value="routine">Kegiatan Rutin</option>
                            <option value="ad_hoc">Insidental</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi</label>
                        <input type="text" x-model="newActivity.location"
                               placeholder="Balai / Area RT.5B"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mulai</label>
                        <input type="datetime-local" x-model="newActivity.starts_at"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Selesai</label>
                        <input type="datetime-local" x-model="newActivity.ends_at"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex items-end justify-end">
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                            Simpan Kegiatan
                        </button>
                    </div>
                </form>
            </section>

            <!-- Kalender Kegiatan Terpisah di Luar Card Daftar -->
            <section aria-label="Kalender Kegiatan Bulanan"
                     @calendar-ready="if ($event.detail?.widgetId === 'kegiatan-calendar') { selectedMonthKey = $event.detail.monthKey; selectedDayIso = $event.detail.date; syncCalendarMarks(); }"
                     @calendar-date-selected="if ($event.detail?.widgetId === 'kegiatan-calendar') { selectedDayIso = $event.detail.date; activityPage = 1; }"
                     @calendar-month-changed="if ($event.detail?.widgetId === 'kegiatan-calendar') { selectedMonthKey = $event.detail.monthKey; selectedDayIso = null; activityPage = 1; }">
                <x-calendar-widget widget-id="kegiatan-calendar" :collapsed="true" />
            </section>

            <!-- Daftar Kegiatan Terfilter (Paginasi 5 Item, Terbaru di Atas) -->
            <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">Semua Kegiatan</h3>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-semibold"
                              x-text="activeFilterLabel"></span>
                        <template x-if="selectedDayIso">
                            <button type="button"
                                    @click="clearCalendarDayFilter()"
                                    class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold cursor-pointer">
                                Reset Tanggal &times;
                            </button>
                        </template>
                    </div>
                    <span class="text-xs text-slate-500"
                          x-text="filteredActivities.length + ' kegiatan'"></span>
                </div>

                <div x-show="paginatedActivities.length === 0"
                     class="p-6 text-center text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    Tidak ada kegiatan pada periode/tanggal yang dipilih.
                </div>

                <div x-show="paginatedActivities.length > 0" class="divide-y divide-slate-100">
                    <template x-for="act in paginatedActivities" :key="act.id">
                        <button type="button"
                                @click="openActivityDetail(act.id)"
                                class="w-full py-3.5 px-3 text-left flex items-center justify-between gap-3 hover:bg-slate-50 rounded-lg transition cursor-pointer group">
                            <div class="min-w-0">
                                <div class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-emerald-800 transition truncate"
                                     x-text="act.title"></div>
                                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2">
                                    <span x-text="formatActivityDate(act.starts_at || act.created_at)"></span>
                                    <span>&bull;</span>
                                    <span x-text="formatActivityStatus(act.status)"></span>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-slate-400 group-hover:text-emerald-700 shrink-0">
                                Buka &rarr;
                            </span>
                        </button>
                    </template>
                </div>

                <div x-show="totalActivityPages > 1"
                     class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <button type="button"
                            @click="prevActivityPage()"
                            :disabled="activityPage <= 1"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 font-bold text-slate-700 disabled:opacity-40 cursor-pointer">
                        Sebelumnya
                    </button>

                    <span class="text-slate-600 font-semibold">
                        Halaman <strong x-text="activityPage"></strong> dari <strong x-text="totalActivityPages"></strong>
                    </span>

                    <button type="button"
                            @click="nextActivityPage()"
                            :disabled="activityPage >= totalActivityPages"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 font-bold text-slate-700 disabled:opacity-40 cursor-pointer">
                        Berikutnya
                    </button>
                </div>
            </section>
        </div>

        <!-- ===================================================================== -->
        <!-- MODE DETAIL KEGIATAN (Tampil saat item diklik / URL punya ?eventid=)  -->
        <!-- ===================================================================== -->
        <template x-if="currentActivity">
            <div class="space-y-5">

                <!-- Bar Kembali ke Daftar + Info Singkat Acara + Aksi Pengurus -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <button type="button"
                                    @click="backToActivityList()"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-800 hover:text-emerald-950 cursor-pointer">
                                &larr; Kembali ke Daftar Kegiatan
                            </button>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 truncate"
                                x-text="currentActivity.title"></h2>
                            <div class="text-xs text-slate-500 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                <span x-text="formatActivityStatus(currentActivity.status)"></span>
                                <span x-show="currentActivity.location">&bull; <span x-text="currentActivity.location"></span></span>
                                <span x-show="currentActivity.starts_at">&bull; <span x-text="formatDateTime(currentActivity.starts_at)"></span></span>
                            </div>
                        </div>

                        <!-- Tombol Aksi Pengurus: Edit & Hapus Kegiatan -->
                        <div x-show="canManageActivity" class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="toggleEditActivity()"
                                    class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs sm:text-sm font-bold cursor-pointer transition">
                                <span x-text="showEditActivityForm ? 'Tutup Edit' : 'Edit Kegiatan'"></span>
                            </button>
                            <button type="button"
                                    @click="openDeleteActivityGuard()"
                                    class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs sm:text-sm font-bold cursor-pointer transition">
                                Hapus Kegiatan
                            </button>
                        </div>
                    </div>

                    <!-- Form Edit Kegiatan -->
                    <div x-show="canManageActivity && showEditActivityForm"
                         x-cloak
                         class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">
                                Ubah Data Kegiatan #<span x-text="currentActivity.id"></span>
                            </h3>
                            <button type="button"
                                    @click="showEditActivityForm = false"
                                    class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">
                                Batal
                            </button>
                        </div>

                        <form @submit.prevent="submitEditActivity()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Kegiatan / Acara *</label>
                                <input type="text" x-model="editActivityForm.title" required
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis</label>
                                <select x-model="editActivityForm.activity_type" class="w-full rounded-xl border-slate-300 text-sm">
                                    <option value="event">Acara (Event)</option>
                                    <option value="program">Program Kerja</option>
                                    <option value="routine">Kegiatan Rutin</option>
                                    <option value="ad_hoc">Insidental</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                                <select x-model="editActivityForm.status" class="w-full rounded-xl border-slate-300 text-sm">
                                    <option value="planned">Rencana</option>
                                    <option value="active">Berjalan</option>
                                    <option value="completed">Selesai</option>
                                    <option value="cancelled">Batal</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi</label>
                                <input type="text" x-model="editActivityForm.location"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mulai</label>
                                <input type="datetime-local" x-model="editActivityForm.starts_at"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Selesai</label>
                                <input type="datetime-local" x-model="editActivityForm.ends_at"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div class="flex items-end">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" x-model="editActivityConfirmChecked" class="rounded border-slate-300">
                                    <span>Saya yakin menyimpan perubahan data kegiatan</span>
                                </label>
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-1">
                                <button type="button"
                                        @click="showEditActivityForm = false"
                                        class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs sm:text-sm font-bold cursor-pointer transition">
                                    Batal
                                </button>
                                <button type="submit"
                                        :disabled="savingActivity || !editActivityConfirmChecked || !editActivityForm.title.trim()"
                                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                                    <span x-text="savingActivity ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Panel Konfirmasi Keamanan Penghapusan Kegiatan -->
                    <div x-show="canManageActivity && showDeleteActivityGuard"
                         x-cloak
                         class="p-4 rounded-xl bg-rose-50/90 border border-rose-200 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-extrabold text-rose-900">
                                    Konfirmasi Penghapusan Kegiatan
                                </h3>
                                <p class="text-xs text-rose-800 mt-0.5">
                                    Menghapus kegiatan <strong x-text="currentActivity.title"></strong> akan berdampak pada data terkait (item kebutuhan, tugas, tim, dan absensi). Ketik ulang judul kegiatan di bawah untuk membuka tombol hapus permanen.
                                </p>
                            </div>
                            <button type="button"
                                    @click="closeDeleteActivityGuard()"
                                    class="text-xs font-bold text-rose-700 hover:text-rose-950 cursor-pointer">
                                Tutup
                            </button>
                        </div>

                        <div class="space-y-2 max-w-xl">
                            <label class="block text-xs font-bold text-rose-900">
                                Ketik judul persis: <span class="font-mono underline" x-text="currentActivity.title"></span>
                            </label>
                            <input type="text"
                                   x-model="deleteConfirmationInput"
                                   :placeholder="currentActivity.title"
                                   class="w-full rounded-xl border-rose-300 bg-white text-sm">

                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-900 cursor-pointer pt-1">
                                <input type="checkbox" x-model="deleteAckChecked" class="rounded border-rose-300 text-rose-700">
                                <span>Saya memahami tindakan ini menghapus kegiatan dan tidak dapat dibatalkan dengan mudah</span>
                            </label>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button type="button"
                                    @click="closeDeleteActivityGuard()"
                                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-xs sm:text-sm font-bold cursor-pointer transition">
                                Batal
                            </button>
                            <button type="button"
                                    @click="confirmDeleteActivity()"
                                    :disabled="!canConfirmDeleteActivity || deletingActivity"
                                    class="px-4 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 disabled:opacity-40 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                                <span x-text="deletingActivity ? 'Menghapus...' : 'Hapus Permanen Kegiatan'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Angka (Sumber Daya + Tim & Tugas) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
                        <div class="text-xs font-semibold text-slate-500">Total Item Tercatat</div>
                        <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="summary.total_resources ?? 0"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Sumbangan: <strong x-text="summary.donations_count ?? 0"></strong>
                        </div>
                    </div>
                    <div class="bg-amber-50/70 rounded-2xl p-4 border border-amber-200 shadow-2xs">
                        <div class="text-xs font-semibold text-amber-900">Pinjaman / Sewa Belum Kembali</div>
                        <div class="text-2xl font-extrabold text-amber-950 mt-1" x-text="summary.pending_returns_count ?? 0"></div>
                        <div class="text-[11px] text-amber-800 mt-0.5">Wajib pantau pengembalian</div>
                    </div>
                    <div class="bg-sky-50/70 rounded-2xl p-4 border border-sky-200 shadow-2xs">
                        <div class="text-xs font-semibold text-sky-900">Tim &amp; Tugas Aktif</div>
                        <div class="text-2xl font-extrabold text-sky-950 mt-1" x-text="summary.open_tasks_count ?? 0"></div>
                        <div class="text-[11px] text-sky-800 mt-0.5">
                            Dari <strong x-text="summary.total_tasks ?? 0"></strong> tugas • <strong x-text="summary.total_teams ?? 0"></strong> tim
                        </div>
                    </div>
                    <div :class="(summary.overdue_tasks_count ?? 0) > 0 ? 'bg-rose-50/80 border-rose-200' : 'bg-emerald-50/70 border-emerald-200'"
                         class="rounded-2xl p-4 border shadow-2xs">
                        <div :class="(summary.overdue_tasks_count ?? 0) > 0 ? 'text-rose-800' : 'text-emerald-800'"
                             class="text-xs font-semibold">Tugas Lewat Tenggat</div>
                        <div :class="(summary.overdue_tasks_count ?? 0) > 0 ? 'text-rose-950' : 'text-emerald-950'"
                             class="text-2xl font-extrabold mt-1" x-text="summary.overdue_tasks_count ?? 0"></div>
                        <div :class="(summary.overdue_tasks_count ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700'"
                             class="text-[11px] mt-0.5"
                             x-text="(summary.overdue_tasks_count ?? 0) > 0 ? 'Segera tindak lanjuti' : 'Semua tenggat aman'"></div>
                    </div>
                </div>

                <!-- Ringkasan Kehadiran / Absensi -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="bg-emerald-50/70 rounded-2xl p-4 border border-emerald-200 shadow-2xs">
                        <div class="text-xs font-semibold text-emerald-800">Warga / Peserta Hadir</div>
                        <div class="text-2xl font-extrabold text-emerald-950 mt-1" x-text="attendanceSummary.present_count ?? 0"></div>
                        <div class="text-[11px] text-emerald-700 mt-0.5">
                            Dari <strong x-text="attendanceSummary.total_recorded ?? (attendances || []).length"></strong> tercatat
                            <span x-show="residentRoster.length > 0">
                                • <strong x-text="residentRoster.length"></strong> list warga
                            </span>
                        </div>
                    </div>

                    <div class="bg-amber-50/70 rounded-2xl p-4 border border-amber-200 shadow-2xs">
                        <div class="text-xs font-semibold text-amber-900">Izin &amp; Sakit</div>
                        <div class="text-2xl font-extrabold text-amber-950 mt-1"
                            x-text="(attendanceSummary.permission_count ?? 0) + (attendanceSummary.sick_count ?? 0)"></div>
                        <div class="text-[11px] text-amber-800 mt-0.5">
                            Izin: <strong x-text="attendanceSummary.permission_count ?? 0"></strong> •
                            Sakit: <strong x-text="attendanceSummary.sick_count ?? 0"></strong>
                        </div>
                    </div>

                    <div class="bg-rose-50/70 rounded-2xl p-4 border border-rose-200 shadow-2xs">
                        <div class="text-xs font-semibold text-rose-800">Tidak Hadir</div>
                        <div class="text-2xl font-extrabold text-rose-950 mt-1" x-text="attendanceSummary.absent_count ?? 0"></div>
                        <div class="text-[11px] text-rose-700 mt-0.5">Tercatat absen / tanpa keterangan</div>
                    </div>

                    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs">
                        <div class="text-xs font-semibold text-slate-500">Belum Tercatat (List Warga)</div>
                        <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="unrecordedRosterCount"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5"
                            x-text="residentRoster.length > 0 ? ('Persentase hadir: ' + attendanceRatePercent + '%') : 'Buka tab Absensi untuk memuat list'"></div>
                    </div>
                </div>

                <!-- Navigasi Tab Utama -->
                <div class="bg-white rounded-2xl p-2 border border-slate-200 shadow-sm flex flex-wrap gap-2">
                    <button type="button"
                            @click="activeTab = 'resources'"
                            :class="activeTab === 'resources' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer transition">
                        Kebutuhan, Sumbangan &amp; Pinjaman (<span x-text="(currentActivity.resources || []).length"></span>)
                    </button>
                    <button type="button"
                            @click="activeTab = 'tasks'"
                            :class="activeTab === 'tasks' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer transition">
                        Task List &amp; Tenggat (<span x-text="(currentActivity.tasks || []).length"></span>)
                    </button>
                    <button type="button"
                            @click="activeTab = 'teams'"
                            :class="activeTab === 'teams' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer transition">
                        Tim / Seksi Kerja (<span x-text="(currentActivity.teams || []).length"></span>)
                    </button>
                    <button type="button"
                            @click="activeTab = 'attendances'"
                            :class="activeTab === 'attendances' ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer transition">
                        Absensi / Daftar Hadir (<span x-text="attendanceSummary.present_count ?? 0"></span>/<span x-text="attendanceSummary.total_recorded ?? (attendances || []).length"></span>)
                    </button>
                </div>

                <!-- TAB 1: KEBUTUHAN, SUMBANGAN & PINJAMAN -->
                <div x-show="activeTab === 'resources'" class="space-y-4">

                    <!-- Input Cepat Kebutuhan Saat Rapat -->
                    <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
                        <div class="border-b border-slate-100 pb-2.5">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Catat Kebutuhan Awal Rapat</h2>
                            <p class="text-xs text-slate-500">
                                Tulis nama item yang dibutuhkan untuk <strong x-text="currentActivity.title"></strong> (bisa beberapa item sekaligus, pisahkan dengan koma atau baris baru—misalnya: <span class="font-mono text-slate-700">tenda, sound system, karpet</span>). Kuantitas &amp; detail bisa dilengkapi di tabel.
                            </p>
                        </div>

                        <form @submit.prevent="addQuickResources()" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                            <div class="lg:col-span-6">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Item Kebutuhan *</label>
                                <input type="text" x-model="quickResource.names_input" required
                                       placeholder="Contoh: tenda, sound system, karpet"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kuantitas (Opsional)</label>
                                <input type="number" step="0.01" min="0" x-model="quickResource.quantity"
                                       placeholder="Belum tahu"
                                       class="w-full rounded-xl border-slate-300 text-sm font-mono">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Unit / Satuan</label>
                                <input type="text" x-model="quickResource.unit"
                                       placeholder="unit, set, lembar"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-2">
                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold cursor-pointer transition">
                                    + Masukkan Item
                                </button>
                            </div>
                        </form>
                    </section>

                    <!-- Tabel Daftar Item + Edit Rincian -->
                    <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">Tabel Kebutuhan, Sumbangan &amp; Pinjaman</h2>
                                <p class="text-xs text-slate-500">Sesuaikan kuantitas, unit, cara perolehan, asal, dan status langsung pada tiap baris.</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="resourceFilterMode = 'all'"
                                        :class="resourceFilterMode === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Semua
                                </button>
                                <button type="button" @click="resourceFilterMode = 'donation'"
                                        :class="resourceFilterMode === 'donation' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Sumbangan
                                </button>
                                <button type="button" @click="resourceFilterMode = 'pending_return'"
                                        :class="resourceFilterMode === 'pending_return' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-900'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Belum Kembali
                                </button>
                            </div>
                        </div>

                        <div x-show="filteredResources.length === 0"
                             class="p-8 text-center text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada item kebutuhan yang tercatat. Ketik nama item di kolom atas (misalnya: <span class="font-mono">tenda, sound system, karpet</span>) untuk mulai menyusun daftar.
                        </div>

                        <div x-show="filteredResources.length > 0" class="overflow-x-auto">
                            <table class="w-full text-left border-collapse min-w-[780px]">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/80">
                                        <th class="py-2.5 px-3 rounded-tl-xl">Item Kebutuhan</th>
                                        <th class="py-2.5 px-3">Kuantitas</th>
                                        <th class="py-2.5 px-3">Unit</th>
                                        <th class="py-2.5 px-3">Perolehan &amp; Asal</th>
                                        <th class="py-2.5 px-3">Tim / Tugas</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3 text-right rounded-tr-xl">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                                    <template x-for="item in filteredResources" :key="item.id">
                                        <tr class="hover:bg-slate-50/70 align-top">
                                            <td class="py-3 px-3">
                                                <div class="font-extrabold text-slate-900" x-text="item.name"></div>
                                                <div class="text-[11px] text-slate-500 mt-0.5">
                                                    <span x-text="formatCategory(item.resource_category)"></span>
                                                    <span x-show="item.notes"> • <span x-text="item.notes"></span></span>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 font-mono font-bold text-slate-800 whitespace-nowrap"
                                                x-text="item.quantity !== null && item.quantity !== undefined ? item.quantity : '-'"></td>
                                            <td class="py-3 px-3 text-slate-700 whitespace-nowrap"
                                                x-text="item.unit || '-'"></td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-bold text-slate-700"
                                                      x-text="formatAcquisition(item.acquisition_type)"></span>
                                                <div class="text-xs text-slate-600 mt-1"
                                                     x-text="item.source_user?.name || item.source_name || 'Belum ditentukan'"></div>
                                            </td>
                                            <td class="py-3 px-3 text-xs text-slate-600">
                                                <div x-show="item.team?.name" class="text-sky-900 font-semibold">
                                                    Tim: <span x-text="item.team?.name"></span>
                                                </div>
                                                <div x-show="item.task?.title" class="text-indigo-900 font-semibold mt-0.5">
                                                    Tugas: <span x-text="item.task?.title"></span>
                                                </div>
                                                <div x-show="!item.team?.name && !item.task?.title" class="text-slate-400">-</div>
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <select :value="item.status"
                                                        @change="updateResourceStatus(item.id, $event.target.value)"
                                                        :class="statusBadgeClass(item.status)"
                                                        class="rounded-xl text-xs font-bold py-1.5 px-2.5 border cursor-pointer">
                                                    <option value="planned">Rencana</option>
                                                    <option value="confirmed">Terkonfirmasi</option>
                                                    <option value="received">Diterima</option>
                                                    <option value="in_use">Dipakai</option>
                                                    <option value="consumed">Habis / Terbagi</option>
                                                    <option value="returned">Dikembalikan</option>
                                                    <option value="cancelled">Batal</option>
                                                </select>
                                            </td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button"
                                                            @click="startEditResource(item)"
                                                            class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer transition">
                                                        Lengkapi / Edit
                                                    </button>
                                                    <button type="button"
                                                            @click="deleteResource(item.id)"
                                                            class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer transition">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Panel Edit Rincian Item Terpilih -->
                        <div x-show="editingResourceId !== null"
                             x-cloak
                             class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">
                                    Lengkapi / Ubah Rincian Item: <span class="text-emerald-700" x-text="editResourceForm.name"></span>
                                </h3>
                                <button type="button" @click="cancelEditResource()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">
                                    Batal
                                </button>
                            </div>

                            <form @submit.prevent="saveEditResource()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Item *</label>
                                    <input type="text" x-model="editResourceForm.name" required class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kuantitas</label>
                                    <input type="number" step="0.01" min="0" x-model="editResourceForm.quantity"
                                           placeholder="Contoh: 2" class="w-full rounded-xl border-slate-300 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Unit / Satuan</label>
                                    <input type="text" x-model="editResourceForm.unit"
                                           placeholder="unit, set, roll, paket" class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                                    <select x-model="editResourceForm.resource_category" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="equipment">Perlengkapan / Barang</option>
                                        <option value="consumable">Konsumsi / Habis Pakai</option>
                                        <option value="facility">Fasilitas / Sarana</option>
                                        <option value="document_print">Cetak / Dokumen</option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Cara Perolehan</label>
                                    <select x-model="editResourceForm.acquisition_type" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="loan">Pinjam</option>
                                        <option value="donation">Sumbangan</option>
                                        <option value="rental">Sewa</option>
                                        <option value="purchase">Beli</option>
                                        <option value="internal_asset">Milik Sendiri</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Asal / Penyedia</label>
                                    <input type="text" x-model="editResourceForm.source_name"
                                           placeholder="Warga / Mushola / Sewa" class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tim Terkait</label>
                                    <select x-model="editResourceForm.team_id" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="">-- Tanpa Tim --</option>
                                        <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                            <option :value="tm.id" x-text="tm.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                                    <select x-model="editResourceForm.status" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="planned">Rencana</option>
                                        <option value="confirmed">Terkonfirmasi</option>
                                        <option value="received">Diterima</option>
                                        <option value="in_use">Dipakai</option>
                                        <option value="consumed">Habis / Terbagi</option>
                                        <option value="returned">Dikembalikan</option>
                                        <option value="cancelled">Batal</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2 lg:col-span-3">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                                    <input type="text" x-model="editResourceForm.notes"
                                           placeholder="Ukuran, spesifikasi, atau catatan koordinasi..." class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div class="flex items-end justify-end gap-2">
                                    <button type="submit"
                                            class="w-full py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                                        Simpan Rincian
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>

                <!-- TAB 2: TASK LIST & BREAKDOWN TUGAS TIM -->
                <div x-show="activeTab === 'tasks'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- Form Breakdown / Tambah Tugas -->
                    <section class="lg:col-span-4 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3.5">
                        <div class="border-b border-slate-100 pb-2.5">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Breakdown Tugas Tim</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pecah kebutuhan acara menjadi langkah kerja bertahap untuk tiap tim dan tenggat waktunya.
                            </p>
                        </div>

                        <form @submit.prevent="addTask()" class="space-y-3">
                            <div x-show="(currentActivity.resources || []).length > 0">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Acuan Item Kebutuhan (Opsional)</label>
                                <select x-model="selectedResourceSeedId"
                                        @change="applyResourceSeedToTask()"
                                        class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                    <option value="">-- Pilih Item untuk Dibuatkan Langkah Tugas --</option>
                                    <template x-for="resItem in (currentActivity.resources || [])" :key="resItem.id">
                                        <option :value="resItem.id"
                                                x-text="resItem.name + (resItem.quantity ? ' (' + resItem.quantity + (resItem.unit ? ' ' + resItem.unit : '') + ')' : '')"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Langkah / Judul Tugas *</label>
                                <input type="text" x-model="taskForm.title" required
                                       placeholder="Contoh: Pastikan warga/vendor peminjam tenda"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tim / Kelompok Kerja</label>
                                <select x-model="taskForm.team_id" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                    <option value="">-- Umum / Lintas Tim --</option>
                                    <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                        <option :value="tm.id" x-text="tm.name"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tenggat Waktu (Due Date)</label>
                                <input type="datetime-local" x-model="taskForm.due_at"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Prioritas</label>
                                    <select x-model="taskForm.priority" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                        <option value="low">Rendah</option>
                                        <option value="normal">Normal</option>
                                        <option value="high">Tinggi</option>
                                        <option value="urgent">Mendesak</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Awal</label>
                                    <select x-model="taskForm.status" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                        <option value="todo">Belum Dikerjakan</option>
                                        <option value="in_progress">Sedang Dikerjakan</option>
                                        <option value="done">Selesai</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Rincian / Tahapan Pelaksanaan</label>
                                <textarea x-model="taskForm.description" rows="2"
                                          placeholder="Contoh: Paling lambat 12 Des sudah dapat kepastian; 19 Des pagi ambil & pasang bersama Tim Perlengkapan."
                                          class="w-full rounded-xl border-slate-300 text-xs sm:text-sm"></textarea>
                            </div>

                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold cursor-pointer transition">
                                + Simpan Tugas Breakdown
                            </button>
                        </form>
                    </section>

                    <!-- Daftar Tugas & Tenggat -->
                    <section class="lg:col-span-8 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">Daftar Breakdown Tugas &amp; Tenggat Waktu</h2>
                                <p class="text-xs text-slate-500">Diurutkan berdasarkan tenggat waktu terdekat agar alur persiapan acara mudah dipantau.</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="taskFilterMode = 'all'"
                                        :class="taskFilterMode === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Semua
                                </button>
                                <button type="button" @click="taskFilterMode = 'open'"
                                        :class="taskFilterMode === 'open' ? 'bg-sky-700 text-white' : 'bg-sky-50 text-sky-800'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Aktif
                                </button>
                                <button type="button" @click="taskFilterMode = 'overdue'"
                                        :class="taskFilterMode === 'overdue' ? 'bg-rose-700 text-white' : 'bg-rose-50 text-rose-800'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Lewat Tenggat
                                </button>
                                <button type="button" @click="taskFilterMode = 'done'"
                                        :class="taskFilterMode === 'done' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                    Selesai
                                </button>
                            </div>
                        </div>

                        <div x-show="filteredTasks.length === 0"
                             class="p-8 text-center text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada tugas yang tercatat. Mulai pecah kebutuhan acara menjadi langkah kerja bertahap untuk tiap tim.
                        </div>

                        <div class="space-y-3">
                            <template x-for="task in filteredTasks" :key="task.id">
                                <div :class="isTaskOverdue(task) ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/40'"
                                     class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span :class="task.status === 'done' ? 'line-through text-slate-400' : 'text-slate-900'"
                                                  class="text-sm font-extrabold" x-text="task.title"></span>
                                            <span :class="priorityBadgeClass(task.priority)"
                                                  class="px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                                  x-text="formatPriority(task.priority)"></span>
                                            <span :class="taskStatusBadgeClass(task.status)"
                                                  class="px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                                  x-text="formatTaskStatus(task.status)"></span>
                                            <span x-show="isTaskOverdue(task)"
                                                  class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-extrabold">
                                                Lewat Tenggat
                                            </span>
                                        </div>

                                        <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <span>
                                                Tim: <strong class="text-sky-900" x-text="task.team?.name || 'Umum / Lintas Tim'"></strong>
                                            </span>
                                            <span x-show="task.due_at" :class="isTaskOverdue(task) ? 'text-rose-700 font-bold' : ''">
                                                Tenggat: <strong x-text="formatDateTime(task.due_at)"></strong>
                                            </span>
                                            <span x-show="task.completed_at" class="text-emerald-700 font-semibold">
                                                Selesai: <span x-text="formatDateTime(task.completed_at)"></span>
                                            </span>
                                        </div>

                                        <p x-show="task.description" class="text-xs text-slate-600 whitespace-pre-line" x-text="task.description"></p>
                                    </div>

                                    <!-- Aksi Edit, Status & Hapus -->
                                    <div class="flex items-center gap-2 shrink-0">
                                        <select :value="task.status"
                                                @change="updateTaskStatus(task.id, $event.target.value)"
                                                class="rounded-xl border-slate-300 text-xs font-bold bg-white py-1.5">
                                            <option value="todo">Belum Dikerjakan</option>
                                            <option value="in_progress">Sedang Dikerjakan</option>
                                            <option value="done">Selesai</option>
                                            <option value="cancelled">Batal</option>
                                        </select>

                                        <button type="button"
                                                @click="startEditTask(task)"
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer transition">
                                            Edit
                                        </button>

                                        <button type="button"
                                                @click="deleteTask(task.id)"
                                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer transition">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Panel Edit Tugas Terpilih -->
                        <div x-show="editingTaskId !== null"
                             x-cloak
                             class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">
                                    Edit Tugas: <span class="text-sky-700" x-text="editTaskForm.title"></span>
                                </h3>
                                <button type="button" @click="cancelEditTask()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">
                                    Batal
                                </button>
                            </div>

                            <form @submit.prevent="saveEditTask()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Langkah / Judul Tugas *</label>
                                    <input type="text" x-model="editTaskForm.title" required class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tim / Kelompok Kerja</label>
                                    <select x-model="editTaskForm.team_id" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="">-- Umum / Lintas Tim --</option>
                                        <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                            <option :value="tm.id" x-text="tm.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tenggat Waktu (Due Date)</label>
                                    <input type="datetime-local" x-model="editTaskForm.due_at" class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Prioritas</label>
                                    <select x-model="editTaskForm.priority" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="low">Rendah</option>
                                        <option value="normal">Normal</option>
                                        <option value="high">Tinggi</option>
                                        <option value="urgent">Mendesak</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                                    <select x-model="editTaskForm.status" class="w-full rounded-xl border-slate-300 text-sm">
                                        <option value="todo">Belum Dikerjakan</option>
                                        <option value="in_progress">Sedang Dikerjakan</option>
                                        <option value="done">Selesai</option>
                                        <option value="cancelled">Batal</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Rincian / Tahapan Pelaksanaan</label>
                                    <input type="text" x-model="editTaskForm.description"
                                           placeholder="Rincian langkah kerja atau koordinasi..."
                                           class="w-full rounded-xl border-slate-300 text-sm">
                                </div>
                                <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2">
                                    <button type="button" @click="cancelEditTask()"
                                            class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs sm:text-sm font-bold cursor-pointer transition">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                                        Simpan Perubahan Tugas
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>

                <!-- TAB 3: TIM / KELOMPOK PERAN -->
                <div x-show="activeTab === 'teams'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- Form Tambah Tim -->
                    <section class="lg:col-span-4 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3.5">
                        <div class="border-b border-slate-100 pb-2.5">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Tambah Tim / Seksi Kerja</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Ambil dari kelompok peran aktif atau buat tim khusus kegiatan.</p>
                        </div>

                        <form @submit.prevent="addTeam()" class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Ambil dari Kelompok Peran Aktif</label>
                                <select x-model="selectedRoleGroupKey"
                                        @change="applyRoleGroupToTeamForm()"
                                        class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                    <option value="">-- Pilih Kelompok Peran (Opsional) --</option>
                                    <template x-for="rg in roleGroups" :key="rg.group_key">
                                        <option :value="rg.group_key" x-text="rg.option_label"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tim / Seksi *</label>
                                <input type="text" x-model="teamForm.name" required
                                       placeholder="Contoh: Tim Logistik / Tim Perlengkapan"
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Anggota / Catatan Cakupan Tim</label>
                                <textarea x-model="teamForm.scope_notes" rows="3"
                                          placeholder="Daftar anggota tim atau uraian cakupan kerja..."
                                          class="w-full rounded-xl border-slate-300 text-xs sm:text-sm"></textarea>
                            </div>

                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl bg-sky-700 hover:bg-sky-800 text-white text-sm font-bold cursor-pointer transition">
                                + Tambahkan Tim
                            </button>
                        </form>
                    </section>

                    <!-- Daftar Tim -->
                    <section class="lg:col-span-8 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                        <div class="border-b border-slate-100 pb-3">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Daftar Tim pada Kegiatan</h2>
                            <p class="text-xs text-slate-500">Menampilkan susunan anggota/cakupan, jumlah tugas, dan item logistik tiap tim.</p>
                        </div>

                        <div x-show="(currentActivity.teams || []).length === 0"
                             class="p-8 text-center text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada tim yang dibuat untuk kegiatan ini.
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/40 flex flex-col justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="text-sm font-extrabold text-slate-900" x-text="tm.name"></h3>
                                            <button type="button"
                                                    @click="deleteTeam(tm.id)"
                                                    class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer transition">
                                                Hapus
                                            </button>
                                        </div>
                                        <p x-show="tm.scope_notes" class="text-xs text-slate-600 whitespace-pre-line" x-text="tm.scope_notes"></p>
                                    </div>

                                    <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between text-xs font-semibold text-slate-600">
                                        <span>Tugas: <strong class="text-slate-900" x-text="tm.tasks_count ?? 0"></strong></span>
                                        <span>Item Logistik: <strong class="text-slate-900" x-text="tm.resources_count ?? 0"></strong></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>
                </div>

                <!-- TAB 4: ABSENSI / DAFTAR HADIR (1-KLIK WARGA + TAMU MANUAL + REKAP) -->
                <div x-show="activeTab === 'attendances'" class="space-y-5">

                    <!-- Panel Utama: Checklist Cepat Warga Per Blok / Kavling (1-Klik Hadir) -->
                    <section class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">
                                    Daftar Warga per Blok / Kavling (1-Klik Hadir)
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Pilih warga / pemilih dari daftar blok lalu klik <strong class="text-emerald-800">Hadir</strong> untuk mencatat kehadiran secara cepat pada <strong x-text="currentActivity.title"></strong>.
                                </p>
                            </div>

                            <div class="text-xs font-semibold text-slate-600 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200 shrink-0">
                                Sudah Hadir: <strong class="text-emerald-800" x-text="checkedInResidentCount"></strong> / <strong class="text-slate-900" x-text="residentRoster.length"></strong> warga
                            </div>
                        </div>

                        <!-- Filter Blok, Status & Pencarian Cepat -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                            <div class="lg:col-span-5">
                                <input type="text"
                                       x-model="rosterSearch"
                                       placeholder="Cari nama warga, blok, atau kavling (misal: C-21, Blok C, Budi)..."
                                       class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                            </div>

                            <div class="lg:col-span-3">
                                <select x-model="rosterBlockFilter"
                                        class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                    <option value="">-- Semua Blok / Kavling --</option>
                                    <template x-for="blk in rosterBlocks" :key="blk">
                                        <option :value="blk" x-text="blk"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="lg:col-span-4 flex items-center gap-1.5">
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

                        <div x-show="loadingRoster" class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-slate-200">
                            Memuat daftar warga &amp; blok/kavling...
                        </div>

                        <div x-show="!loadingRoster && filteredRoster.length === 0"
                             class="p-6 text-center text-xs sm:text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Tidak ada data warga yang cocok dengan filter blok atau kata kunci saat ini.
                        </div>

                        <!-- Daftar Baris Warga 1-Klik Hadir -->
                        <div x-show="!loadingRoster && filteredRoster.length > 0"
                             class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden max-h-[460px] overflow-y-auto">
                            <template x-for="person in filteredRoster" :key="person.key">
                                <div :class="personAttendance(person)?.status === 'present' ? 'bg-emerald-50/40' : 'bg-white'"
                                     class="p-3 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50/80 transition">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono text-xs font-bold"
                                                  x-text="person.unit_label || '-'"></span>
                                            <span class="text-sm font-extrabold text-slate-900"
                                                  x-text="person.name"></span>
                                            <span x-show="person.role_label"
                                                  class="text-[11px] text-slate-500"
                                                  x-text="'(' + person.role_label + ')'"></span>
                                        </div>

                                        <div class="text-xs flex flex-wrap items-center gap-2">
                                            <template x-if="personAttendance(person)">
                                                <span :class="attendanceStatusBadgeClass(personAttendance(person).status)"
                                                      class="px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                                      x-text="formatAttendanceStatus(personAttendance(person).status)"></span>
                                            </template>
                                            <template x-if="!personAttendance(person)">
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                                    Belum Tercatat
                                                </span>
                                            </template>
                                            <span x-show="personAttendance(person)?.checked_in_at"
                                                  class="text-[11px] text-slate-500"
                                                  x-text="'Pukul ' + formatTimeOnly(personAttendance(person).checked_in_at)"></span>
                                        </div>
                                    </div>

                                    <!-- Aksi 1-Klik Hadir + Status Alternatif -->
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button"
                                                :disabled="busyPersonKey === person.key"
                                                @click="quickMarkResident(person, 'present')"
                                                :class="personAttendance(person)?.status === 'present'
                                                    ? 'bg-emerald-700 text-white'
                                                    : 'bg-emerald-600 hover:bg-emerald-700 text-white'"
                                                class="px-3.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer disabled:opacity-50 transition">
                                            <span x-text="personAttendance(person)?.status === 'present' ? '✓ Hadir' : 'Hadir'"></span>
                                        </button>

                                        <select :disabled="busyPersonKey === person.key"
                                                :value="personAttendance(person)?.status || ''"
                                                @change="if ($event.target.value) quickMarkResident(person, $event.target.value)"
                                                aria-label="Pilih status lain"
                                                class="rounded-xl border-slate-300 text-xs font-semibold py-1.5 px-2 bg-white cursor-pointer">
                                            <option value="">Status lain...</option>
                                            <option value="permission">Izin</option>
                                            <option value="sick">Sakit</option>
                                            <option value="absent">Tidak Hadir</option>
                                        </select>

                                        <button x-show="personAttendance(person)"
                                                type="button"
                                                :disabled="busyPersonKey === person.key"
                                                @click="deleteAttendance(personAttendance(person).id)"
                                                title="Batalkan catatan hadir"
                                                class="px-2 py-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-500 text-xs font-bold cursor-pointer transition">
                                            &times;
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                    <!-- Bagian Bawah: Form Tamu / Input Manual & Tabel Rekap Kehadiran -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                        <!-- Form Catat Tamu / Input Manual -->
                        <section class="lg:col-span-4 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3.5">
                            <div class="border-b border-slate-100 pb-2.5">
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">Input Manual / Tamu</h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Gunakan form ini untuk tamu luar, panitia, atau warga yang belum tercantum di daftar blok.
                                </p>
                            </div>

                            <form @submit.prevent="addAttendance()" class="space-y-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Peserta / Tamu *</label>
                                    <input type="text" x-model="attendanceForm.attendee_name" required
                                           placeholder="Contoh: Tamu Undangan / Pak RT Tetangga"
                                           class="w-full rounded-xl border-slate-300 text-sm">
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Blok / Keterangan</label>
                                        <input type="text" x-model="attendanceForm.block_info"
                                               placeholder="Contoh: C-21 / Tamu"
                                               class="w-full rounded-xl border-slate-300 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Kehadiran</label>
                                        <select x-model="attendanceForm.status" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                            <option value="present">Hadir</option>
                                            <option value="permission">Izin</option>
                                            <option value="sick">Sakit</option>
                                            <option value="absent">Tidak Hadir</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tim / Seksi Kerja (Opsional)</label>
                                    <select x-model="attendanceForm.team_id" class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                                        <option value="">-- Umum / Peserta Kegiatan --</option>
                                        <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                            <option :value="tm.id" x-text="tm.name"></option>
                                        </template>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Hadir (Opsional)</label>
                                    <input type="datetime-local" x-model="attendanceForm.checked_in_at"
                                           class="w-full rounded-xl border-slate-300 text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                                    <input type="text" x-model="attendanceForm.notes"
                                           placeholder="Contoh: Perwakilan / datang awal"
                                           class="w-full rounded-xl border-slate-300 text-sm">
                                </div>

                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold cursor-pointer transition">
                                    + Simpan Kehadiran
                                </button>
                            </form>
                        </section>

                        <!-- Daftar Hadir & Rekap -->
                        <section class="lg:col-span-8 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div>
                                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Rekap Kehadiran Tercatat</h2>
                                    <p class="text-xs text-slate-500">
                                        Hadir: <strong class="text-emerald-800" x-text="attendanceSummary.present_count ?? 0"></strong> &bull;
                                        Izin: <strong class="text-amber-800" x-text="attendanceSummary.permission_count ?? 0"></strong> &bull;
                                        Sakit: <strong class="text-sky-800" x-text="attendanceSummary.sick_count ?? 0"></strong> &bull;
                                        Tidak Hadir: <strong class="text-rose-800" x-text="attendanceSummary.absent_count ?? 0"></strong> &bull;
                                        Total: <strong class="text-slate-900" x-text="attendanceSummary.total_recorded ?? (attendances || []).length"></strong>
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="attendanceFilterMode = 'all'"
                                            :class="attendanceFilterMode === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                        Semua
                                    </button>
                                    <button type="button" @click="attendanceFilterMode = 'present'"
                                            :class="attendanceFilterMode === 'present' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800'"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                        Hadir
                                    </button>
                                    <button type="button" @click="attendanceFilterMode = 'permission'"
                                            :class="attendanceFilterMode === 'permission' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-900'"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                        Izin
                                    </button>
                                    <button type="button" @click="attendanceFilterMode = 'sick'"
                                            :class="attendanceFilterMode === 'sick' ? 'bg-sky-700 text-white' : 'bg-sky-50 text-sky-800'"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                        Sakit
                                    </button>
                                    <button type="button" @click="attendanceFilterMode = 'absent'"
                                            :class="attendanceFilterMode === 'absent' ? 'bg-rose-700 text-white' : 'bg-rose-50 text-rose-800'"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer">
                                        Tidak Hadir
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <input type="text" x-model="attendanceSearch"
                                       placeholder="Cari nama peserta, blok, atau catatan..."
                                       class="w-full rounded-xl border-slate-300 text-xs sm:text-sm">
                            </div>

                            <div x-show="filteredAttendances.length === 0"
                                 class="p-8 text-center text-sm text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                                Belum ada catatan kehadiran yang sesuai dengan filter saat ini.
                            </div>

                            <div x-show="filteredAttendances.length > 0" class="overflow-x-auto">
                                <table class="w-full text-left border-collapse min-w-[680px]">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/80">
                                            <th class="py-2.5 px-3 rounded-tl-xl">Nama &amp; Blok</th>
                                            <th class="py-2.5 px-3">Tim</th>
                                            <th class="py-2.5 px-3">Waktu Hadir</th>
                                            <th class="py-2.5 px-3">Status</th>
                                            <th class="py-2.5 px-3 text-right rounded-tr-xl">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                                        <template x-for="att in filteredAttendances" :key="att.id">
                                            <tr class="hover:bg-slate-50/70 align-top">
                                                <td class="py-3 px-3">
                                                    <div class="font-extrabold text-slate-900" x-text="att.attendee_name"></div>
                                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2">
                                                        <span x-show="att.block_info" class="font-semibold text-slate-700" x-text="att.block_info"></span>
                                                        <span x-show="att.notes" x-text="att.notes"></span>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 text-xs text-slate-600">
                                                    <span x-text="att.team?.name || '-'"></span>
                                                </td>
                                                <td class="py-3 px-3 text-xs text-slate-600 whitespace-nowrap"
                                                    x-text="att.checked_in_at ? formatDateTime(att.checked_in_at) : '-'"></td>
                                                <td class="py-3 px-3 whitespace-nowrap">
                                                    <select :value="att.status"
                                                            @change="updateAttendanceStatus(att.id, $event.target.value)"
                                                            :class="attendanceStatusBadgeClass(att.status)"
                                                            class="rounded-xl text-xs font-bold py-1.5 px-2.5 border cursor-pointer">
                                                        <option value="present">Hadir</option>
                                                        <option value="permission">Izin</option>
                                                        <option value="sick">Sakit</option>
                                                        <option value="absent">Tidak Hadir</option>
                                                    </select>
                                                </td>
                                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <button type="button"
                                                                @click="startEditAttendance(att)"
                                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer transition">
                                                            Edit
                                                        </button>
                                                        <button type="button"
                                                                @click="deleteAttendance(att.id)"
                                                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer transition">
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Panel Edit Catatan Kehadiran -->
                            <div x-show="editingAttendanceId !== null"
                                 x-cloak
                                 class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">
                                        Edit Kehadiran: <span class="text-emerald-700" x-text="editAttendanceForm.attendee_name"></span>
                                    </h3>
                                    <button type="button" @click="cancelEditAttendance()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">
                                        Batal
                                    </button>
                                </div>

                                <form @submit.prevent="saveEditAttendance()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Peserta / Warga *</label>
                                        <input type="text" x-model="editAttendanceForm.attendee_name" required class="w-full rounded-xl border-slate-300 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Blok / Keterangan</label>
                                        <input type="text" x-model="editAttendanceForm.block_info" class="w-full rounded-xl border-slate-300 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tim / Seksi Kerja</label>
                                        <select x-model="editAttendanceForm.team_id" class="w-full rounded-xl border-slate-300 text-sm">
                                            <option value="">-- Umum / Peserta Kegiatan --</option>
                                            <template x-for="tm in (currentActivity.teams || [])" :key="tm.id">
                                                <option :value="tm.id" x-text="tm.name"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                                        <select x-model="editAttendanceForm.status" class="w-full rounded-xl border-slate-300 text-sm">
                                            <option value="present">Hadir</option>
                                            <option value="permission">Izin</option>
                                            <option value="sick">Sakit</option>
                                            <option value="absent">Tidak Hadir</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Hadir</label>
                                        <input type="datetime-local" x-model="editAttendanceForm.checked_in_at" class="w-full rounded-xl border-slate-300 text-sm">
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                                        <input type="text" x-model="editAttendanceForm.notes" class="w-full rounded-xl border-slate-300 text-sm">
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2">
                                        <button type="button" @click="cancelEditAttendance()"
                                                class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs sm:text-sm font-bold cursor-pointer transition">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold cursor-pointer transition">
                                            Simpan Perubahan Kehadiran
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </section>
                    </div>

                </div>

            </div>
        </template>

    </div>
</div>

@push('scripts')
<script>
function ppmtActivityResourcesPanel() {
    const defaultPageTitle = 'Kegiatan, Tim, Tugas & Kebutuhan Acara — Panel Pengurus PPMT';
    const defaultSubpageTitle = 'Kegiatan & Kebutuhan Acara';
    const now = new Date();
    const defaultMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        activities: [],
        roleGroups: [],
        selectedRoleGroupKey: '',
        selectedResourceSeedId: '',
        selectedActivityId: '',
        currentActivity: null,
        summary: {},
        activeTab: 'resources',
        resourceFilterMode: 'all',
        taskFilterMode: 'all',
        attendances: [],
        attendanceSummary: {
            total_recorded: 0,
            present_count: 0,
            permission_count: 0,
            sick_count: 0,
            absent_count: 0
        },
        attendanceFilterMode: 'all',
        attendanceSearch: '',
        editingAttendanceId: null,
        residentRoster: [],
        loadingRoster: false,
        rosterLoaded: false,
        rosterSearch: '',
        rosterBlockFilter: '',
        rosterPresenceFilter: 'all',
        busyPersonKey: '',
        attendanceForm: {
            attendee_name: '',
            block_info: '',
            team_id: '',
            status: 'present',
            checked_in_at: '',
            notes: ''
        },
        editAttendanceForm: {
            attendee_name: '',
            block_info: '',
            team_id: '',
            status: 'present',
            checked_in_at: '',
            notes: ''
        },
        showNewActivityForm: false,
        toastMessage: '',
        toastType: 'success',
        activityPage: 1,
        activityPerPage: 5,
        selectedMonthKey: defaultMonth,
        selectedDayIso: null,
        showEditActivityForm: false,
        savingActivity: false,
        editActivityConfirmChecked: false,
        editActivityForm: {
            title: '',
            activity_type: 'event',
            status: 'planned',
            location: '',
            starts_at: '',
            ends_at: ''
        },
        showDeleteActivityGuard: false,
        deletingActivity: false,
        deleteConfirmationInput: '',
        deleteAckChecked: false,
        editingTaskId: null,
        editTaskForm: {
            title: '',
            team_id: '',
            priority: 'normal',
            status: 'todo',
            due_at: '',
            description: ''
        },
        newActivity: {
            title: '',
            activity_type: 'event',
            location: '',
            starts_at: '',
            ends_at: ''
        },
        quickResource: {
            names_input: '',
            quantity: '',
            unit: ''
        },
        editingResourceId: null,
        editResourceForm: {
            name: '',
            quantity: '',
            unit: '',
            resource_category: 'equipment',
            acquisition_type: 'loan',
            source_name: '',
            team_id: '',
            status: 'planned',
            notes: ''
        },
        teamForm: {
            name: '',
            scope_notes: ''
        },
        taskForm: {
            title: '',
            team_id: '',
            priority: 'normal',
            status: 'todo',
            due_at: '',
            description: ''
        },

        get canManageActivity() {
            if (!this.token) return false;
            try {
                const rawUser = localStorage.getItem('ppmt_user');
                if (!rawUser) return true;
                const user = JSON.parse(rawUser);
                const role = String(user?.role || user?.user_type || '').toLowerCase();
                if (!role) return true;
                return ['pengurus', 'admin', 'superadmin', 'ketua', 'sekretaris', 'bendahara', 'formatur'].some(r => role.includes(r));
            } catch (_) {
                return true;
            }
        },

        get canConfirmDeleteActivity() {
            if (!this.currentActivity?.title) return false;
            return this.deleteAckChecked &&
                this.deleteConfirmationInput.trim() === String(this.currentActivity.title).trim();
        },

        get rosterBlocks() {
            const set = new Set();
            for (const p of (this.residentRoster || [])) {
                if (p.block_label) set.add(p.block_label);
                else if (p.unit_label) set.add(p.unit_label);
            }
            return [...set].sort((a, b) => a.localeCompare(b, 'id'));
        },

        get filteredRoster() {
            const term = (this.rosterSearch || '').trim().toLowerCase();
            return (this.residentRoster || []).filter(person => {
                const blockVal = person.block_label || person.unit_label || '';
                if (this.rosterBlockFilter && blockVal !== this.rosterBlockFilter && person.unit_label !== this.rosterBlockFilter) {
                    return false;
                }

                const rec = this.personAttendance(person);
                if (this.rosterPresenceFilter === 'unmarked' && rec) {
                    return false;
                }
                if (this.rosterPresenceFilter === 'present' && rec?.status !== 'present') {
                    return false;
                }

                if (!term) return true;
                const hay = [person.name, person.unit_label, person.block_label, person.role_label]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                return hay.includes(term);
            });
        },

        get checkedInResidentCount() {
            return (this.residentRoster || []).filter(p => this.personAttendance(p)?.status === 'present').length;
        },

        personAttendance(person) {
            if (!person) return null;
            const list = this.attendances || [];
            if (person.user_id) {
                const byUser = list.find(a => Number(a.user_id) === Number(person.user_id));
                if (byUser) return byUser;
            }
            const normName = (person.name || '').trim().toLowerCase();
            const normUnit = (person.unit_label || '').trim().toLowerCase();
            return list.find(a =>
                (a.attendee_name || '').trim().toLowerCase() === normName &&
                (!normUnit || (a.block_info || '').trim().toLowerCase().includes(normUnit))
            ) || null;
        },

        formatAttendanceStatus(s) {
            return ({
                present: 'Hadir',
                permission: 'Izin',
                sick: 'Sakit',
                absent: 'Tidak Hadir'
            })[s] || s;
        },

        formatTimeOnly(val) {
            if (!val) return '';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        async loadResidentRoster() {
            if (this.loadingRoster) return;
            this.loadingRoster = true;
            try {
                const regRes = await fetch('/api/v1/governance/occupancy-registry', { headers: this.headers() });
                if (regRes.ok) {
                    const regJson = await regRes.json();
                    const units = regJson.data?.units || [];
                    const rows = [];
                    for (const unit of units) {
                        const unitCode = unit.code || '';
                        const blockLabel = unit.block ? `Blok ${unit.block}` : (unitCode.split('-')[0] || '');
                        const unitLabel = unitCode ? `${unitCode}` : blockLabel;
                        for (const m of (unit.members || [])) {
                            const displayName = m.raw_name || m.name || 'Warga';
                            rows.push({
                                key: `u-${unit.id || unitCode}-m-${m.membership_id || m.user_id || displayName}`,
                                user_id: m.user_id || null,
                                name: displayName,
                                unit_label: unitLabel,
                                block_label: blockLabel,
                                role_label: m.sub_role_label || ''
                            });
                        }
                    }
                    this.residentRoster = rows;
                    this.rosterLoaded = true;
                    return;
                }

                const dirRes = await fetch('/api/v1/residents/directory', { headers: this.headers() });
                if (dirRes.ok) {
                    const dirJson = await dirRes.json();
                    const residents = dirJson.data || [];
                    const rows = [];
                    for (const r of residents) {
                        const units = Array.isArray(r.units) && r.units.length > 0 ? r.units : [null];
                        for (const u of units) {
                            const unitCode = u?.unit_code || '';
                            const blockLabel = unitCode ? `Blok ${unitCode.split('-')[0]}` : (u?.zone || '');
                            rows.push({
                                key: `d-${r.id}-${unitCode || 'general'}`,
                                user_id: r.id || null,
                                name: r.name || r.display_name || 'Warga',
                                unit_label: unitCode,
                                block_label: blockLabel,
                                role_label: u?.sub_role || ''
                            });
                        }
                    }
                    this.residentRoster = rows;
                    this.rosterLoaded = true;
                }
            } finally {
                this.loadingRoster = false;
            }
        },

        async quickMarkResident(person, status) {
            if (!this.currentActivity?.id || !person) return;
            this.busyPersonKey = person.key;
            try {
                const existing = this.personAttendance(person);
                const payload = {
                    user_id: person.user_id || null,
                    attendee_name: person.name,
                    block_info: person.unit_label || person.block_label || null,
                    status: status,
                    checked_in_at: status === 'present' ? new Date().toISOString() : (existing?.checked_in_at || null)
                };

                const url = existing
                    ? `/api/v1/activity-attendances/${existing.id}`
                    : `/api/v1/activities/${this.currentActivity.id}/attendances`;
                const method = existing ? 'PATCH' : 'POST';

                const res = await fetch(url, {
                    method,
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok) {
                    this.showToast(`${person.name} (${person.unit_label || '-'}) dicatat: ${this.formatAttendanceStatus(status)}.`);
                    await this.loadAttendances(this.currentActivity.id);
                } else {
                    this.showToast(json.message || 'Gagal mencatat kehadiran warga.', 'error');
                }
            } finally {
                this.busyPersonKey = '';
            }
        },

        toggleEditActivity() {
            this.showDeleteActivityGuard = false;
            this.showEditActivityForm = !this.showEditActivityForm;
            if (this.showEditActivityForm && this.currentActivity) {
                this.editActivityConfirmChecked = false;
                this.editActivityForm = {
                    title: this.currentActivity.title || '',
                    activity_type: this.currentActivity.activity_type || 'event',
                    status: this.currentActivity.status || 'planned',
                    location: this.currentActivity.location || '',
                    starts_at: this.toDatetimeLocalInput(this.currentActivity.starts_at),
                    ends_at: this.toDatetimeLocalInput(this.currentActivity.ends_at)
                };
            }
        },

        async submitEditActivity() {
            if (!this.currentActivity?.id || !this.canManageActivity) return;
            if (!this.editActivityConfirmChecked || !this.editActivityForm.title.trim()) return;

            this.savingActivity = true;
            try {
                const payload = {
                    title: this.editActivityForm.title.trim(),
                    activity_type: this.editActivityForm.activity_type,
                    status: this.editActivityForm.status,
                    location: this.editActivityForm.location ? this.editActivityForm.location.trim() : null,
                    starts_at: this.editActivityForm.starts_at || null,
                    ends_at: this.editActivityForm.ends_at || null
                };

                const res = await fetch(`/api/v1/activities/${this.currentActivity.id}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (res.ok) {
                    this.showToast(json.message || 'Data kegiatan berhasil diperbarui.');
                    this.showEditActivityForm = false;
                    this.editActivityConfirmChecked = false;
                    await Promise.all([
                        this.loadActivityDetail(this.currentActivity.id),
                        this.loadActivities()
                    ]);
                } else {
                    this.showToast(json.message || 'Gagal memperbarui data kegiatan.', 'error');
                }
            } finally {
                this.savingActivity = false;
            }
        },

        openDeleteActivityGuard() {
            if (!this.canManageActivity) return;
            this.showEditActivityForm = false;
            this.deleteConfirmationInput = '';
            this.deleteAckChecked = false;
            this.showDeleteActivityGuard = true;
        },

        closeDeleteActivityGuard() {
            this.showDeleteActivityGuard = false;
            this.deleteConfirmationInput = '';
            this.deleteAckChecked = false;
        },

        async confirmDeleteActivity() {
            if (!this.currentActivity?.id || !this.canManageActivity || !this.canConfirmDeleteActivity) return;

            this.deletingActivity = true;
            try {
                const deletedId = this.currentActivity.id;
                const res = await fetch(`/api/v1/activities/${deletedId}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.showDeleteActivityGuard = false;
                    this.deleteConfirmationInput = '';
                    this.deleteAckChecked = false;
                    this.backToActivityList();
                    await this.loadActivities();
                    this.showToast(json.message || 'Kegiatan berhasil dihapus.');
                } else {
                    this.showToast(json.message || 'Gagal menghapus kegiatan.', 'error');
                }
            } finally {
                this.deletingActivity = false;
            }
        },

        applyPageTitle(activityTitle = '') {
            if (activityTitle) {
                document.title = `${activityTitle} — ${defaultSubpageTitle}`;
                const headerH1 = document.querySelector('header h1');
                if (headerH1) headerH1.textContent = activityTitle;
            } else {
                document.title = defaultPageTitle;
                const headerH1 = document.querySelector('header h1');
                if (headerH1) headerH1.textContent = defaultSubpageTitle;
            }
        },

        activityToIsoDate(act) {
            const raw = act?.starts_at || act?.created_at;
            if (!raw) return '';
            const d = new Date(raw);
            if (Number.isNaN(d.getTime())) return String(raw).slice(0, 10);
            const pad = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        },

        get calendarMarks() {
            const map = {};
            for (const act of (this.activities || [])) {
                const iso = this.activityToIsoDate(act);
                if (!iso) continue;
                map[iso] = (map[iso] || 0) + 1;
            }
            return map;
        },

        syncCalendarMarks() {
            this.$dispatch('calendar-set-marks', {
                targetId: 'kegiatan-calendar',
                marks: this.calendarMarks,
            });
        },

        clearCalendarDayFilter() {
            this.selectedDayIso = null;
            this.activityPage = 1;
            this.$dispatch('calendar-reset-date', {
                targetId: 'kegiatan-calendar',
            });
        },

        get activeFilterLabel() {
            if (this.selectedDayIso) {
                return `Tanggal ${this.selectedDayIso}`;
            }
            if (this.selectedMonthKey) {
                const [y, m] = this.selectedMonthKey.split('-').map(Number);
                if (y && m) {
                    return new Date(y, m - 1, 1).toLocaleDateString('id-ID', {
                        month: 'long',
                        year: 'numeric',
                    });
                }
            }
            return 'Semua Bulan';
        },

        get sortedActivities() {
            return [...(this.activities || [])].sort((a, b) => Number(b.id) - Number(a.id));
        },

        get filteredActivities() {
            return this.sortedActivities.filter(act => {
                const iso = this.activityToIsoDate(act);
                if (this.selectedDayIso) {
                    return iso === this.selectedDayIso;
                }
                if (this.selectedMonthKey) {
                    return iso.startsWith(this.selectedMonthKey);
                }
                return true;
            });
        },

        get totalActivityPages() {
            return Math.max(1, Math.ceil(this.filteredActivities.length / this.activityPerPage));
        },

        get paginatedActivities() {
            const start = (this.activityPage - 1) * this.activityPerPage;
            return this.filteredActivities.slice(start, start + this.activityPerPage);
        },

        prevActivityPage() {
            if (this.activityPage > 1) {
                this.activityPage--;
            }
        },

        nextActivityPage() {
            if (this.activityPage < this.totalActivityPages) {
                this.activityPage++;
            }
        },

        formatActivityDate(val) {
            if (!val) return '-';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return val;
            return d.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        },

        getEventIdFromUrl() {
            const raw = new URLSearchParams(window.location.search).get('eventid');
            return raw ? String(raw).trim() : '';
        },

        setEventIdInUrl(eventId) {
            const url = new URL(window.location.href);
            if (eventId) {
                url.searchParams.set('eventid', String(eventId));
            } else {
                url.searchParams.delete('eventid');
            }
            window.history.replaceState({}, '', url.toString());
        },

        async openActivityDetail(activityId) {
            if (!activityId) return;
            this.selectedActivityId = String(activityId);
            this.setEventIdInUrl(activityId);
            await this.loadActivityDetail(this.selectedActivityId);
        },

        backToActivityList() {
            this.selectedActivityId = '';
            this.currentActivity = null;
            this.summary = {};
            this.attendances = [];
            this.attendanceSummary = {
                total_recorded: 0,
                present_count: 0,
                permission_count: 0,
                sick_count: 0,
                absent_count: 0
            };
            this.attendanceFilterMode = 'all';
            this.attendanceSearch = '';
            this.rosterSearch = '';
            this.rosterBlockFilter = '';
            this.rosterPresenceFilter = 'all';
            this.editingAttendanceId = null;
            this.editingTaskId = null;
            this.editingResourceId = null;
            this.showEditActivityForm = false;
            this.editActivityConfirmChecked = false;
            this.showDeleteActivityGuard = false;
            this.deleteConfirmationInput = '';
            this.deleteAckChecked = false;
            this.setEventIdInUrl('');
            this.applyPageTitle('');
            this.$nextTick(() => this.syncCalendarMarks());
        },

        toDatetimeLocalInput(val) {
            if (!val) return '';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return '';
            const pad = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },

        startEditTask(task) {
            this.editingTaskId = task.id;
            this.editTaskForm = {
                title: task.title || '',
                team_id: task.team_id ? String(task.team_id) : '',
                priority: task.priority || 'normal',
                status: task.status || 'todo',
                due_at: this.toDatetimeLocalInput(task.due_at),
                description: task.description || ''
            };
        },

        cancelEditTask() {
            this.editingTaskId = null;
        },

        async saveEditTask() {
            if (!this.editingTaskId) return;
            const payload = {
                title: this.editTaskForm.title,
                team_id: this.editTaskForm.team_id ? Number(this.editTaskForm.team_id) : null,
                priority: this.editTaskForm.priority,
                status: this.editTaskForm.status,
                due_at: this.editTaskForm.due_at || null,
                description: this.editTaskForm.description || null
            };

            const res = await fetch(`/api/v1/activity-tasks/${this.editingTaskId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast('Tugas berhasil diperbarui.');
                this.editingTaskId = null;
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal memperbarui tugas.', 'error');
            }
        },

        get filteredResources() {
            const list = this.currentActivity?.resources || [];
            if (this.resourceFilterMode === 'donation') {
                return list.filter(i => i.acquisition_type === 'donation');
            }
            if (this.resourceFilterMode === 'pending_return') {
                return list.filter(i => ['loan', 'rental'].includes(i.acquisition_type) && !['returned', 'cancelled'].includes(i.status));
            }
            return list;
        },

        get filteredTasks() {
            const list = this.currentActivity?.tasks || [];
            if (this.taskFilterMode === 'open') {
                return list.filter(t => !['done', 'cancelled'].includes(t.status));
            }
            if (this.taskFilterMode === 'overdue') {
                return list.filter(t => this.isTaskOverdue(t));
            }
            if (this.taskFilterMode === 'done') {
                return list.filter(t => t.status === 'done');
            }
            return list;
        },

        get filteredAttendances() {
            const list = this.attendances || [];
            const term = (this.attendanceSearch || '').trim().toLowerCase();

            return list.filter(item => {
                if (this.attendanceFilterMode !== 'all' && item.status !== this.attendanceFilterMode) {
                    return false;
                }
                if (!term) return true;

                const hay = [
                    item.attendee_name,
                    item.block_info,
                    item.notes,
                    item.team?.name
                ]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();

                return hay.includes(term);
            });
        },

        attendanceStatusBadgeClass(s) {
            if (s === 'present') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
            if (s === 'permission') return 'bg-amber-50 text-amber-900 border-amber-200';
            if (s === 'sick') return 'bg-sky-50 text-sky-800 border-sky-200';
            return 'bg-rose-50 text-rose-700 border-rose-200';
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        showToast(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
        },

        applyRoleGroupToTeamForm() {
            const group = this.roleGroups.find(g => g.group_key === this.selectedRoleGroupKey);
            if (!group) return;
            this.teamForm.name = group.role_label;
            const anggotaText = (group.member_names || []).length > 0
                ? 'Anggota (' + group.members_count + '): ' + group.member_names.join(', ')
                : '';
            this.teamForm.scope_notes = anggotaText;
        },

        applyResourceSeedToTask() {
            const item = (this.currentActivity?.resources || []).find(r => String(r.id) === String(this.selectedResourceSeedId));
            if (!item) return;
            if (!this.taskForm.title) {
                this.taskForm.title = 'Penyiapan ' + item.name;
            }
            if (item.team_id && !this.taskForm.team_id) {
                this.taskForm.team_id = String(item.team_id);
            }
        },

        formatDateTime(val) {
            if (!val) return '-';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return val;
            return d.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        },

        isTaskOverdue(task) {
            if (!task?.due_at) return false;
            if (['done', 'cancelled'].includes(task.status)) return false;
            const due = new Date(task.due_at);
            return !Number.isNaN(due.getTime()) && due.getTime() < Date.now();
        },

        formatActivityStatus(s) {
            return ({ planned: 'Rencana', active: 'Berjalan', completed: 'Selesai', cancelled: 'Batal' })[s] || s;
        },

        formatCategory(c) {
            return ({ consumable: 'Konsumsi', equipment: 'Perlengkapan', facility: 'Fasilitas', document_print: 'Dokumen/Cetak', other: 'Lainnya' })[c] || c;
        },

        formatAcquisition(a) {
            return ({ donation: 'Sumbangan', loan: 'Pinjam', rental: 'Sewa', purchase: 'Beli', internal_asset: 'Milik Sendiri' })[a] || a;
        },

        formatResourceStatus(s) {
            return ({
                planned: 'Rencana',
                confirmed: 'Terkonfirmasi',
                received: 'Diterima',
                in_use: 'Dipakai',
                consumed: 'Habis / Terbagi',
                returned: 'Dikembalikan',
                cancelled: 'Batal'
            })[s] || s;
        },

        formatPriority(p) {
            return ({ low: 'Rendah', normal: 'Normal', high: 'Tinggi', urgent: 'Mendesak' })[p] || p;
        },

        formatTaskStatus(s) {
            return ({ todo: 'Belum Dikerjakan', in_progress: 'Sedang Dikerjakan', done: 'Selesai', cancelled: 'Batal' })[s] || s;
        },

        statusBadgeClass(s) {
            if (['received', 'returned', 'consumed'].includes(s)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
            if (['confirmed', 'in_use'].includes(s)) return 'bg-sky-50 text-sky-800 border-sky-200';
            if (s === 'cancelled') return 'bg-rose-50 text-rose-700 border-rose-200';
            return 'bg-amber-50 text-amber-900 border-amber-200';
        },

        priorityBadgeClass(p) {
            if (p === 'urgent') return 'bg-rose-50 text-rose-800 border-rose-200';
            if (p === 'high') return 'bg-amber-50 text-amber-900 border-amber-200';
            if (p === 'low') return 'bg-slate-100 text-slate-600 border-slate-200';
            return 'bg-sky-50 text-sky-800 border-sky-200';
        },

        taskStatusBadgeClass(s) {
            if (s === 'done') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
            if (s === 'in_progress') return 'bg-sky-50 text-sky-800 border-sky-200';
            if (s === 'cancelled') return 'bg-slate-100 text-slate-600 border-slate-200';
            return 'bg-amber-50 text-amber-900 border-amber-200';
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            this.$watch('activeTab', (tab) => {
                if (tab === 'attendances' && !this.rosterLoaded) {
                    this.loadResidentRoster();
                }
            });
            try {
                await Promise.all([this.loadActivities(), this.loadAssignees()]);
            } finally {
                this.loading = false;
            }
        },

        async loadAssignees() {
            const res = await fetch('/api/v1/activities/assignees', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.roleGroups = json.data?.role_groups || [];
            }
        },

        async loadActivities() {
            const res = await fetch('/api/v1/activities', { headers: this.headers() });
            if (!res.ok) {
                this.showToast('Gagal memuat daftar kegiatan.', 'error');
                return;
            }

            const json = await res.json();
            this.activities = json.data || [];
            this.syncCalendarMarks();

            const urlEventId = this.getEventIdFromUrl();
            if (!urlEventId) {
                this.backToActivityList();
                return;
            }

            const matched = this.activities.find(a => String(a.id) === urlEventId);
            if (matched) {
                this.selectedActivityId = String(matched.id);
                const idx = this.sortedActivities.findIndex(a => String(a.id) === String(matched.id));
                if (idx >= 0) {
                    this.activityPage = Math.floor(idx / this.activityPerPage) + 1;
                }
                await this.loadActivityDetail(this.selectedActivityId);
            } else {
                this.backToActivityList();
                this.showToast(`Kegiatan dengan ID #${urlEventId} tidak ditemukan.`, 'error');
            }
        },

        async loadActivityDetail(id) {
            this.editingTaskId = null;
            this.editingResourceId = null;
            this.editingAttendanceId = null;
            this.showEditActivityForm = false;
            this.showDeleteActivityGuard = false;
            if (!id) {
                this.backToActivityList();
                return;
            }
            const res = await fetch(`/api/v1/activities/${id}`, { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.currentActivity = json.data;
                this.summary = json.summary || {};
                this.applyPageTitle(this.currentActivity?.title || '');
                await this.loadAttendances(this.currentActivity.id);
                if (this.activeTab === 'attendances' && !this.rosterLoaded) {
                    await this.loadResidentRoster();
                }
            } else {
                this.backToActivityList();
                this.showToast('Gagal memuat detail kegiatan.', 'error');
            }
        },

        async loadAttendances(activityId) {
            if (!activityId) {
                this.attendances = [];
                this.attendanceSummary = {
                    total_recorded: 0,
                    present_count: 0,
                    permission_count: 0,
                    sick_count: 0,
                    absent_count: 0
                };
                return;
            }

            const res = await fetch(`/api/v1/activities/${activityId}/attendances`, {
                headers: this.headers()
            });
            if (res.ok) {
                const json = await res.json();
                this.attendances = json.data || [];
                this.attendanceSummary = json.summary || {
                    total_recorded: this.attendances.length,
                    present_count: this.attendances.filter(a => a.status === 'present').length,
                    permission_count: this.attendances.filter(a => a.status === 'permission').length,
                    sick_count: this.attendances.filter(a => a.status === 'sick').length,
                    absent_count: this.attendances.filter(a => a.status === 'absent').length
                };
            }
        },

        async addAttendance() {
            if (!this.currentActivity?.id) return;

            const payload = {
                attendee_name: this.attendanceForm.attendee_name.trim(),
                block_info: this.attendanceForm.block_info ? this.attendanceForm.block_info.trim() : null,
                team_id: this.attendanceForm.team_id ? Number(this.attendanceForm.team_id) : null,
                status: this.attendanceForm.status || 'present',
                checked_in_at: this.attendanceForm.checked_in_at || null,
                notes: this.attendanceForm.notes ? this.attendanceForm.notes.trim() : null
            };

            const res = await fetch(`/api/v1/activities/${this.currentActivity.id}/attendances`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Catatan kehadiran berhasil disimpan.');
                this.attendanceForm = {
                    attendee_name: '',
                    block_info: '',
                    team_id: '',
                    status: 'present',
                    checked_in_at: '',
                    notes: ''
                };
                await this.loadAttendances(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal menyimpan catatan kehadiran.', 'error');
            }
        },

        startEditAttendance(att) {
            this.editingAttendanceId = att.id;
            this.editAttendanceForm = {
                attendee_name: att.attendee_name || '',
                block_info: att.block_info || '',
                team_id: att.team_id ? String(att.team_id) : '',
                status: att.status || 'present',
                checked_in_at: this.toDatetimeLocalInput(att.checked_in_at),
                notes: att.notes || ''
            };
        },

        cancelEditAttendance() {
            this.editingAttendanceId = null;
        },

        async saveEditAttendance() {
            if (!this.editingAttendanceId) return;

            const payload = {
                attendee_name: this.editAttendanceForm.attendee_name.trim(),
                block_info: this.editAttendanceForm.block_info ? this.editAttendanceForm.block_info.trim() : null,
                team_id: this.editAttendanceForm.team_id ? Number(this.editAttendanceForm.team_id) : null,
                status: this.editAttendanceForm.status,
                checked_in_at: this.editAttendanceForm.checked_in_at || null,
                notes: this.editAttendanceForm.notes ? this.editAttendanceForm.notes.trim() : null
            };

            const res = await fetch(`/api/v1/activity-attendances/${this.editingAttendanceId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Catatan kehadiran diperbarui.');
                this.editingAttendanceId = null;
                await this.loadAttendances(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal memperbarui catatan kehadiran.', 'error');
            }
        },

        async updateAttendanceStatus(attendanceId, status) {
            const res = await fetch(`/api/v1/activity-attendances/${attendanceId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status })
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast('Status kehadiran diperbarui.');
                await this.loadAttendances(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal memperbarui status kehadiran.', 'error');
            }
        },

        async deleteAttendance(attendanceId) {
            if (!confirm('Hapus catatan kehadiran ini?')) return;

            const res = await fetch(`/api/v1/activity-attendances/${attendanceId}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Catatan kehadiran dihapus.');
                if (this.editingAttendanceId === attendanceId) {
                    this.editingAttendanceId = null;
                }
                await this.loadAttendances(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal menghapus catatan kehadiran.', 'error');
            }
        },

        async createActivity() {
            const res = await fetch('/api/v1/activities', {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    ...this.newActivity,
                    starts_at: this.newActivity.starts_at || null,
                    ends_at: this.newActivity.ends_at || null
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Kegiatan dibuat.');
                this.newActivity = { title: '', activity_type: 'event', location: '', starts_at: '', ends_at: '' };
                this.showNewActivityForm = false;
                await this.loadActivities();
                if (json.data?.id) {
                    await this.openActivityDetail(json.data.id);
                }
            } else {
                this.showToast(json.message || 'Gagal membuat kegiatan.', 'error');
            }
        },

        async addQuickResources() {
            if (!this.currentActivity) return;
            const rawItems = (this.quickResource.names_input || '')
                .split(/[\n,]+/)
                .map(s => s.trim())
                .filter(Boolean);

            if (rawItems.length === 0) return;

            const qty = this.quickResource.quantity !== '' ? Number(this.quickResource.quantity) : null;
            const unit = this.quickResource.unit ? this.quickResource.unit.trim() : null;

            let successCount = 0;
            for (const itemName of rawItems) {
                const res = await fetch(`/api/v1/activities/${this.currentActivity.id}/resources`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        name: itemName,
                        resource_category: 'equipment',
                        acquisition_type: 'loan',
                        quantity: qty,
                        unit: unit,
                        status: 'planned'
                    })
                });
                if (res.ok) successCount++;
            }

            if (successCount > 0) {
                this.showToast(`${successCount} item kebutuhan ditambahkan ke tabel.`);
                this.quickResource = { names_input: '', quantity: '', unit: '' };
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast('Gagal menambahkan item kebutuhan.', 'error');
            }
        },

        startEditResource(item) {
            this.editingResourceId = item.id;
            this.editResourceForm = {
                name: item.name || '',
                quantity: item.quantity !== null && item.quantity !== undefined ? String(item.quantity) : '',
                unit: item.unit || '',
                resource_category: item.resource_category || 'equipment',
                acquisition_type: item.acquisition_type || 'loan',
                source_name: item.source_name || '',
                team_id: item.team_id ? String(item.team_id) : '',
                status: item.status || 'planned',
                notes: item.notes || ''
            };
        },

        cancelEditResource() {
            this.editingResourceId = null;
        },

        async saveEditResource() {
            if (!this.editingResourceId) return;
            const payload = {
                name: this.editResourceForm.name,
                quantity: this.editResourceForm.quantity !== '' ? Number(this.editResourceForm.quantity) : null,
                unit: this.editResourceForm.unit || null,
                resource_category: this.editResourceForm.resource_category,
                acquisition_type: this.editResourceForm.acquisition_type,
                source_name: this.editResourceForm.source_name || null,
                team_id: this.editResourceForm.team_id ? Number(this.editResourceForm.team_id) : null,
                status: this.editResourceForm.status,
                notes: this.editResourceForm.notes || null
            };

            const res = await fetch(`/api/v1/activity-resources/${this.editingResourceId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast('Rincian item diperbarui.');
                this.editingResourceId = null;
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal memperbarui rincian item.', 'error');
            }
        },

        async updateResourceStatus(resourceId, status) {
            const res = await fetch(`/api/v1/activity-resources/${resourceId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status })
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast('Status item diperbarui.');
                await this.loadActivityDetail(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal memperbarui status.', 'error');
            }
        },

        async deleteResource(resourceId) {
            if (!confirm('Hapus item ini dari daftar?')) return;
            const res = await fetch(`/api/v1/activity-resources/${resourceId}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Item dihapus.');
                if (this.editingResourceId === resourceId) {
                    this.editingResourceId = null;
                }
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal menghapus item.', 'error');
            }
        },

        async addTeam() {
            if (!this.currentActivity) return;
            const res = await fetch(`/api/v1/activities/${this.currentActivity.id}/teams`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify({
                    name: this.teamForm.name,
                    scope_notes: this.teamForm.scope_notes || null
                })
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Tim ditambahkan.');
                this.selectedRoleGroupKey = '';
                this.teamForm = { name: '', scope_notes: '' };
                await this.loadActivityDetail(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal menambah tim.', 'error');
            }
        },

        async deleteTeam(teamId) {
            if (!confirm('Hapus tim ini dari kegiatan?')) return;
            const res = await fetch(`/api/v1/activity-teams/${teamId}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Tim dihapus.');
                await this.loadActivityDetail(this.currentActivity.id);
            } else {
                this.showToast(json.message || 'Gagal menghapus tim.', 'error');
            }
        },

        async addTask() {
            if (!this.currentActivity) return;
            const payload = {
                title: this.taskForm.title,
                team_id: this.taskForm.team_id ? Number(this.taskForm.team_id) : null,
                priority: this.taskForm.priority,
                status: this.taskForm.status,
                due_at: this.taskForm.due_at || null,
                description: this.taskForm.description || null
            };

            const res = await fetch(`/api/v1/activities/${this.currentActivity.id}/tasks`, {
                method: 'POST',
                headers: this.headers(),
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Tugas ditambahkan.');
                this.selectedResourceSeedId = '';
                this.taskForm.title = '';
                this.taskForm.due_at = '';
                this.taskForm.description = '';
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal menambah tugas.', 'error');
            }
        },

        async updateTaskStatus(taskId, status) {
            const res = await fetch(`/api/v1/activity-tasks/${taskId}`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status })
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast('Status tugas diperbarui.');
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal memperbarui status tugas.', 'error');
            }
        },

        async deleteTask(taskId) {
            if (!confirm('Hapus tugas ini?')) return;
            const res = await fetch(`/api/v1/activity-tasks/${taskId}`, {
                method: 'DELETE',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.showToast(json.message || 'Tugas dihapus.');
                if (this.editingTaskId === taskId) {
                    this.editingTaskId = null;
                }
                await Promise.all([this.loadActivityDetail(this.currentActivity.id), this.loadActivities()]);
            } else {
                this.showToast(json.message || 'Gagal menghapus tugas.', 'error');
            }
        }
    }
}
</script>
@endpush
@endsection