@extends('layouts.app')

@section('title', 'Kelola Pemilihan & Token Daring — Panel Pengurus PPMT')
@section('subpage_title', 'Kelola Pemilihan Daring')
@section('subpage_back_url', '/pengurus')

@section('content')
<div x-data="ppmtElectionManagePanel()" x-init="init()" class="max-w-7xl mx-auto px-4 py-6 sm:py-8 space-y-6">

    <!-- Loading -->
    <div x-show="loading" class="bg-white rounded-2xl p-12 text-center text-sm text-slate-500 border border-slate-200">
        Memuat data pengelolaan pemilihan...
    </div>

    <div x-show="!loading" x-cloak class="space-y-6">

        <!-- Toast -->
        <div x-show="toastMessage"
             x-cloak
             :class="toastType === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
             class="p-4 rounded-xl border text-sm font-medium flex justify-between items-center shadow-sm">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
        </div>

        <!-- Modal Hasil Token / Link Ajaib Terbit (Siap Kirim Manual via WA) -->
        <div x-show="issuedTokenInfo"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div @click.outside="issuedTokenInfo = null"
                 :class="issuedTokenInfo?.token_type === 'magic_link'
                     ? 'border-amber-300'
                     : 'border-emerald-300'"
                 class="bg-white border-2 rounded-2xl p-5 sm:p-6 w-full max-w-xl space-y-4 shadow-2xl">
                <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold mb-1"
                              :class="issuedTokenInfo?.token_type === 'magic_link'
                                  ? 'bg-amber-100 text-amber-900'
                                  : 'bg-emerald-100 text-emerald-800'"
                              x-text="issuedTokenInfo?.token_type === 'magic_link' ? '⚡ Jurus Pamungkas (Tanpa Login)' : '🎟️ Token Akun Daring (6 Digit)'"></span>
                        <h3 class="text-base font-extrabold text-slate-950">
                            Akses Diterbitkan — Kavling <span class="font-mono" x-text="issuedTokenInfo?.unit_code"></span>
                        </h3>
                    </div>
                    <button type="button" @click="issuedTokenInfo = null" class="text-sm text-slate-500 hover:text-slate-900 font-bold cursor-pointer">✕</button>
                </div>

                <div class="space-y-2 text-xs text-slate-800 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div>Pemegang Suara: <strong x-text="issuedTokenInfo?.voter_name"></strong></div>
                    <div x-show="issuedTokenInfo?.plain_token">
                        Kode Token: <strong class="px-2.5 py-1 rounded bg-slate-900 text-amber-300 font-mono text-sm tracking-widest" x-text="issuedTokenInfo?.plain_token"></strong>
                    </div>
                    <div x-show="issuedTokenInfo?.magic_url" class="break-all">
                        Tautan Undangan:
                        <a :href="issuedTokenInfo?.magic_url"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="block mt-1 px-2.5 py-1.5 rounded-lg bg-slate-900 text-amber-200 hover:text-white font-mono text-[11px] underline"
                           x-text="issuedTokenInfo?.magic_url"></a>
                    </div>
                    <div>Berlaku s/d: <strong x-text="issuedTokenInfo?.expires_at"></strong></div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Draf Pesan WhatsApp Siap Kirim:</label>
                    <textarea readonly rows="7"
                              class="w-full rounded-xl border-slate-300 bg-slate-50 text-xs font-mono text-slate-800"
                              x-text="issuedTokenInfo?.wa_message || ''"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="issuedTokenInfo = null"
                            class="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                        Tutup
                    </button>
                    <button type="button"
                            @click="copyWaMessage()"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                        Salin Teks WA
                    </button>
                    <a x-show="issuedTokenInfo?.wa_url"
                       :href="issuedTokenInfo?.wa_url"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        Buka WhatsApp (wa.me) ↗
                    </a>
                </div>
            </div>
        </div>

        <!-- Bagian Atas: Buat Sesi Baru + Daftar Sesi -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Form Buat Sesi Pemilihan Baru (5 Kolom) -->
            <section class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                    + Buat Sesi Pemilihan Baru
                </h2>

                <form @submit.prevent="createElection()" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pemilihan *</label>
                        <input type="text" x-model="createForm.title" required
                               placeholder="Pemilihan Ketua RT.5B RW.02"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Tatib Singkat</label>
                        <textarea x-model="createForm.description" rows="2"
                                  placeholder="1 kavling = 1 suara melalui perwakilan kontak utama."
                                  class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Mulai</label>
                            <input type="datetime-local" x-model="createForm.starts_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Selesai</label>
                            <input type="datetime-local" x-model="createForm.ends_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="createForm.allow_online" class="rounded border-slate-300 text-emerald-700">
                        <span>Izinkan pemungutan suara daring (hybrid/online)</span>
                    </label>

                    <button type="submit"
                            :disabled="creatingElection"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-sm font-bold cursor-pointer">
                        <span x-text="creatingElection ? 'Menyimpan...' : 'Simpan & Sinkronkan DPT Kavling'"></span>
                    </button>
                </form>
            </section>

            <!-- Daftar Sesi Pemilihan (7 Kolom) -->
            <section class="lg:col-span-7 bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <h2 class="text-base font-extrabold text-slate-900">
                        Daftar Sesi Pemilihan (<span x-text="elections.length"></span>)
                    </h2>
                    <span class="text-[11px] text-slate-500">Klik acara untuk membuka pengelolaan</span>
                </div>

                <div x-show="elections.length === 0" class="p-6 text-center text-xs text-slate-500">
                    Belum ada sesi pemilihan.
                </div>

                <div class="space-y-3">
                    <template x-for="el in elections" :key="el.id">
                        <div @click="selectElection(el)"
                             :class="activeElection?.id === el.id
                                 ? 'border-emerald-600 bg-emerald-50/50 ring-2 ring-emerald-500/15'
                                 : 'border-slate-200 hover:bg-slate-50'"
                             class="p-4 rounded-xl border transition cursor-pointer space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[11px] font-bold shrink-0"
                                          x-text="'#' + el.id"></span>
                                    <div class="font-extrabold text-sm text-slate-900 truncate" x-text="el.title"></div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span x-show="activeElection?.id === el.id"
                                          class="px-2 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-bold">
                                        Aktif Dikelola
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase"
                                          :class="{
                                              'bg-emerald-100 text-emerald-800': el.status === 'open',
                                              'bg-amber-100 text-amber-900': el.status === 'draft',
                                              'bg-slate-200 text-slate-700': el.status === 'closed'
                                          }"
                                          x-text="el.status"></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span>Kandidat: <strong x-text="(el.candidates || []).length"></strong></span>
                                    <span>Kavling Berhak: <strong x-text="el.eligible_units_count ?? 0"></strong></span>
                                    <span>Sudah Memilih: <strong x-text="el.voted_units_count ?? 0"></strong></span>
                                </div>

                                <div @click.stop class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEditModal(el)"
                                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-bold text-slate-700 cursor-pointer">
                                        ✎ Edit
                                    </button>
                                    <button x-show="canDeleteElection(el)"
                                            type="button"
                                            :disabled="deletingElectionId === el.id"
                                            @click="deleteElection(el)"
                                            class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 disabled:opacity-50 text-[11px] font-bold text-rose-700 cursor-pointer">
                                        <span x-text="deletingElectionId === el.id ? 'Menghapus...' : '🗑 Hapus'"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <!-- Modal / Panel Edit Sesi Pemilihan -->
        <div x-show="editingElectionId !== null"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="closeEditModal()"
                 class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                            Edit Acara Pemilihan #<span x-text="editingElectionId"></span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">Perbarui Detail &amp; Jadwal Acara</h3>
                    </div>
                    <button type="button" @click="closeEditModal()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="submitEditElection()" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pemilihan *</label>
                        <input type="text" x-model="editForm.title" required
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Tatib Singkat</label>
                        <textarea x-model="editForm.description" rows="2"
                                  class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Mulai</label>
                            <input type="datetime-local" x-model="editForm.starts_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Selesai</label>
                            <input type="datetime-local" x-model="editForm.ends_at"
                                   class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Sesi</label>
                            <select x-model="editForm.status" class="w-full rounded-xl border-slate-300 text-xs font-semibold">
                                <option value="draft">DRAFT (Persiapan)</option>
                                <option value="open">OPEN (Dibuka Hari-H)</option>
                                <option value="closed">CLOSED (Ditutup)</option>
                            </select>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-4 cursor-pointer">
                            <input type="checkbox" x-model="editForm.allow_online" class="rounded border-slate-300 text-emerald-700">
                            <span>Izinkan Voting Daring</span>
                        </label>
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button"
                                @click="closeEditModal()"
                                class="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="savingEdit"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                            <span x-text="savingEdit ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kandidat -->
        <div x-show="editingCandidateId !== null"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
            <div @click.outside="closeEditCandidateModal()"
                 class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl p-5 sm:p-6 space-y-4 my-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                            Edit Kandidat #<span x-text="editingCandidateId"></span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">Perbarui Data, Visi, Misi &amp; Foto Kandidat</h3>
                    </div>
                    <button type="button" @click="closeEditCandidateModal()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="submitEditCandidate()" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Urut *</label>
                            <input type="number" min="1" x-model="editCandForm.number" required
                                   class="w-full rounded-xl border-slate-300 text-sm font-mono">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kandidat *</label>
                            <input type="text" x-model="editCandForm.name" required
                                   class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Visi (1 paragraf atau lebih)</label>
                            <textarea x-model="editCandForm.vision" rows="5"
                                      placeholder="Tuliskan visi kandidat (tiap baris baru terdeteksi sebagai item/paragraf terpisah)..."
                                      class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Misi (1 paragraf atau lebih)</label>
                            <textarea x-model="editCandForm.mission" rows="5"
                                      placeholder="Tuliskan misi kandidat (tiap baris baru terdeteksi sebagai item/paragraf misi)..."
                                      class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <label class="block text-xs font-bold text-slate-700">Foto Representasi Kandidat (Opsional, Maks. 2 MB)</label>

                        <div class="flex items-center gap-3">
                            <template x-if="editCandPreviewUrl || (editCandForm.existing_photo_path && !editCandForm.remove_photo)">
                                <img :src="editCandPreviewUrl || editCandForm.existing_photo_path"
                                     :alt="editCandForm.name"
                                     class="w-16 h-16 rounded-xl object-cover border border-slate-300 bg-white shrink-0">
                            </template>
                            <template x-if="!editCandPreviewUrl && (!editCandForm.existing_photo_path || editCandForm.remove_photo)">
                                <div class="w-16 h-16 rounded-xl bg-slate-200 text-slate-700 font-extrabold text-sm flex items-center justify-center shrink-0"
                                     x-text="getCandidateInitials(editCandForm.name)"></div>
                            </template>

                            <div class="flex-1 min-w-0 space-y-1.5">
                                <input type="file"
                                       x-ref="editCandPhotoInput"
                                       @change="onEditCandidatePhotoChange($event)"
                                       accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer">
                                <p class="text-[11px] text-slate-500">Format JPG, PNG, atau WEBP. Kosongkan jika tidak ingin mengganti foto.</p>
                            </div>
                        </div>

                        <label x-show="editCandForm.existing_photo_path && !editCandPreviewUrl"
                               class="inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer pt-1">
                            <input type="checkbox" x-model="editCandForm.remove_photo" class="rounded border-slate-300 text-rose-600">
                            <span>Hapus foto representasi saat ini</span>
                        </label>
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button"
                                @click="closeEditCandidateModal()"
                                class="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="savingCandidateEdit"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                            <span x-text="savingCandidateEdit ? 'Menyimpan...' : 'Simpan Kandidat'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Detail Sesi Terpilih: Kontrol Status, Kandidat, Rekapitulasi, & Daftar Kehadiran -->
        <template x-if="activeElection">
            <div class="space-y-6">

                <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-6">

                    <!-- Header Sesi + Tombol Kontrol -->
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 border-b border-slate-100 pb-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Sesi Terpilih</span>
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[11px] font-bold"
                                      x-text="'ID #' + activeElection.id"></span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase"
                                      :class="{
                                          'bg-emerald-100 text-emerald-800': activeElection.status === 'open',
                                          'bg-amber-100 text-amber-900': activeElection.status === 'draft',
                                          'bg-slate-200 text-slate-700': activeElection.status === 'closed'
                                      }"
                                      x-text="activeElection.status"></span>
                            </div>

                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900" x-text="activeElection.title"></h2>

                            <p x-show="activeElection.description"
                               class="text-xs text-slate-600"
                               x-text="activeElection.description"></p>

                            <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 pt-0.5">
                                <span>Mulai: <strong class="text-slate-700" x-text="formatDisplayDate(activeElection.starts_at)"></strong></span>
                                <span>Selesai: <strong class="text-slate-700" x-text="formatDisplayDate(activeElection.ends_at)"></strong></span>
                                <span>Mode Daring: <strong class="text-slate-700" x-text="activeElection.allow_online ? 'Aktif' : 'Nonaktif'"></strong></span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a :href="'/pemilihan/kandidat?election_id=' + activeElection.id"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-900">
                                👥 Profil Kandidat ↗
                            </a>
                            <a :href="'/pengurus/pemilihan/dpt?election_id=' + activeElection.id"
                               class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-800">
                                📋 Kelola DPT
                            </a>
                            <a :href="'/pengurus/pemilihan/daftar-hadir?election_id=' + activeElection.id"
                               class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-800">
                                ✓ Daftar Hadir Hari-H
                            </a>
                            <button type="button"
                                    @click="openEditModal(activeElection)"
                                    class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-800 cursor-pointer">
                                ✎ Edit Acara
                            </button>
                            <button type="button"
                                    @click="syncVoters()"
                                    class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-800 cursor-pointer">
                                ↻ Sinkron DPT (is_primary_contact)
                            </button>
                            <button x-show="activeElection.status !== 'open'"
                                    type="button"
                                    @click="changeStatus('open')"
                                    class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                                Buka Pemilihan (Open)
                            </button>
                            <button x-show="activeElection.status === 'open'"
                                    type="button"
                                    @click="changeStatus('closed')"
                                    class="px-3.5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer">
                                Tutup Pemilihan (Closed)
                            </button>
                            <button x-show="activeElection.status === 'closed'"
                                    type="button"
                                    @click="loadResults()"
                                    class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                                Lihat Rekapitulasi
                            </button>
                            <button x-show="canDeleteElection(activeElection)"
                                    type="button"
                                    :disabled="deletingElectionId === activeElection.id"
                                    @click="deleteElection(activeElection)"
                                    class="px-3 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 disabled:opacity-50 text-xs font-bold text-rose-700 cursor-pointer">
                                <span x-text="deletingElectionId === activeElection.id ? 'Menghapus...' : '🗑 Hapus Acara'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Rekapitulasi Jika Sudah Closed -->
                    <div x-show="resultsData" class="p-4 rounded-2xl bg-slate-900 text-white space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-extrabold">Rekapitulasi Suara Masuk</h3>
                            <span class="text-xs font-mono text-amber-300" x-text="'Total Suara: ' + (resultsData?.total_ballots ?? 0)"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                            <template x-for="r in (resultsData?.candidates || [])" :key="r.id">
                                <div class="p-3 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-between">
                                    <div>
                                        <div class="text-[11px] text-slate-400" x-text="'No. ' + r.number"></div>
                                        <div class="text-sm font-bold" x-text="r.name"></div>
                                    </div>
                                    <div class="text-xl font-extrabold font-mono text-emerald-400" x-text="r.votes"></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Setup Kandidat: Form Tambah + Daftar Kandidat Terdaftar -->
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                Kandidat Terdaftar (<span x-text="(activeElection.candidates || []).length"></span>)
                            </h3>
                            <span x-show="activeElection.status === 'closed'"
                                  class="text-[11px] font-semibold text-slate-500">
                                Sesi ditutup — data kandidat terkunci
                            </span>
                        </div>

                        <!-- Form Tambah Kandidat (2 Textarea Terpisah: Visi & Misi) -->
                        <form x-show="activeElection.status !== 'closed'"
                              @submit.prevent="addCandidate()"
                              class="p-4 rounded-xl bg-white border border-slate-200 space-y-3.5">
                            <div class="text-xs font-extrabold text-slate-800">+ Tambah Kandidat Baru</div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">No. Urut *</label>
                                    <input type="number" min="1" x-model="candForm.number" required
                                           class="w-full rounded-xl border-slate-300 bg-white text-sm font-mono">
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Kandidat *</label>
                                    <input type="text" x-model="candForm.name" required
                                           placeholder="Nama lengkap kandidat"
                                           class="w-full rounded-xl border-slate-300 bg-white text-sm">
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Foto Representasi (Opsional)</label>
                                    <div class="flex items-center gap-2.5">
                                        <template x-if="candPhotoPreviewUrl">
                                            <img :src="candPhotoPreviewUrl"
                                                 alt="Pratinjau foto kandidat"
                                                 class="w-10 h-10 rounded-lg object-cover border border-slate-300 shrink-0">
                                        </template>
                                        <input type="file"
                                               x-ref="candPhotoInput"
                                               @change="onAddCandidatePhotoChange($event)"
                                               accept="image/jpeg,image/png,image/webp"
                                               class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-800 hover:file:bg-slate-200 cursor-pointer">
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Visi (1 paragraf atau lebih)</label>
                                    <textarea x-model="candForm.vision" rows="4"
                                              placeholder="Contoh:&#10;Terwujudnya lingkungan yang rukun, aman, dan transparan.&#10;Warga saling mendukung dalam kegiatan sosial."
                                              class="w-full rounded-xl border-slate-300 bg-white text-sm"></textarea>
                                    <p class="text-[11px] text-slate-500 mt-1">Setiap baris baru terdeteksi sebagai item/paragraf visi.</p>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Misi (1 paragraf atau lebih)</label>
                                    <textarea x-model="candForm.mission" rows="4"
                                              placeholder="Contoh:&#10;Menertibkan data warga dan administrasi RT.&#10;Mengaktifkan ronda dan gotong royong rutin.&#10;Mempublikasikan laporan keuangan secara berkala."
                                              class="w-full rounded-xl border-slate-300 bg-white text-sm"></textarea>
                                    <p class="text-[11px] text-slate-500 mt-1">Setiap baris baru terdeteksi sebagai item/paragraf misi.</p>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        :disabled="addingCandidate"
                                        class="w-full sm:w-auto py-2.5 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                                    <span x-text="addingCandidate ? 'Menyimpan...' : '+ Tambah Kandidat'"></span>
                                </button>
                            </div>
                        </form>

                        <!-- Daftar Kandidat Yang Sudah Tersimpan -->
                        <div x-show="(activeElection.candidates || []).length === 0"
                             class="p-4 rounded-xl border border-dashed border-slate-300 bg-white text-center text-xs text-slate-500">
                            Belum ada kandidat yang ditambahkan pada sesi pemilihan ini.
                        </div>

                        <div x-show="(activeElection.candidates || []).length > 0"
                             class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <template x-for="cand in sortedCandidates" :key="cand.id">
                                <div class="p-3.5 rounded-xl bg-white border border-slate-200 flex items-start gap-3">
                                    <template x-if="cand.photo_path">
                                        <img :src="cand.photo_path"
                                             :alt="cand.name"
                                             class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                                    </template>
                                    <template x-if="!cand.photo_path">
                                        <div class="w-14 h-14 rounded-xl bg-slate-900 text-white font-extrabold text-sm flex items-center justify-center shrink-0"
                                             x-text="getCandidateInitials(cand.name)"></div>
                                    </template>

                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="inline-block px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 font-mono text-[10px] font-extrabold">
                                                    No. Urut <span x-text="cand.number"></span>
                                                </span>
                                                <h4 class="text-sm font-extrabold text-slate-900 mt-1 break-words"
                                                    x-text="cand.name"></h4>
                                            </div>

                                            <div x-show="activeElection.status !== 'closed'"
                                                 class="flex items-center gap-1 shrink-0">
                                                <button type="button"
                                                        @click="openEditCandidateModal(cand)"
                                                        class="px-2.5 py-1 rounded-lg border border-slate-300 hover:bg-slate-50 text-[11px] font-bold text-slate-700 cursor-pointer">
                                                    ✎ Edit
                                                </button>
                                                <button type="button"
                                                        :disabled="deletingCandidateId === cand.id"
                                                        @click="deleteCandidate(cand)"
                                                        class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 disabled:opacity-50 text-[11px] font-bold text-rose-700 cursor-pointer">
                                                    <span x-text="deletingCandidateId === cand.id ? '...' : '🗑'"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <p x-show="cand.vision_mission"
                                           class="text-xs text-slate-600 whitespace-pre-line break-words"
                                           x-text="cand.vision_mission"></p>
                                        <p x-show="!cand.vision_mission"
                                           class="text-[11px] italic text-slate-400">
                                            Visi / misi belum diisi.
                                        </p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Filter Pencarian Bersama untuk Kedua Section -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                        <span class="text-xs font-semibold text-slate-600">
                            Pencarian cepat daftar hadir / pemilih:
                        </span>
                        <input type="text"
                               x-model="voterSearch"
                               placeholder="Cari kavling / nama pemilih..."
                               class="w-full sm:w-72 rounded-xl border-slate-300 text-xs">
                    </div>

                </section>

                <!-- Container Terpisah: Atas-Bawah di Mobile, Berdampingan Kanan-Kiri di Desktop -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">

                    <!-- SECTION 1: DPT Yang Hadir -->
                    <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">
                                    DPT Yang Hadir (<span x-text="filteredVoters.length"></span>)
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Menampilkan DPT kavling yang tercatat hadir (<span class="font-mono">is_present</span>) pada <span class="font-mono">election_unit_voters</span> sesi ini.
                                </p>
                            </div>
                            <button type="button"
                                    @click="refreshAttendance(true)"
                                    :disabled="refreshingAttendance"
                                    class="px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 disabled:opacity-50 text-xs font-bold text-slate-700 shrink-0 cursor-pointer">
                                <span x-text="refreshingAttendance ? '↻ Memperbarui...' : '↻ Perbarui Absensi'"></span>
                            </button>
                        </div>

                        <div x-show="filteredVoters.length === 0"
                             class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
                            Belum ada DPT kavling yang tercatat hadir pada sesi pemilihan ini.
                        </div>

                        <!-- MODE MOBILE (< md): Compact List + Collapse/Expand Detail -->
                        <div x-show="filteredVoters.length > 0"
                             class="md:hidden divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <template x-for="v in filteredVoters" :key="'mob-' + v.id">
                                <div class="p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button"
                                                @click="toggleVoterExpand(v.id)"
                                                class="min-w-0 flex-1 flex items-center gap-2 text-left cursor-pointer">
                                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-extrabold text-xs shrink-0"
                                                  x-text="v.unit_code || '-'"></span>
                                            <span class="text-xs font-bold text-slate-900 truncate"
                                                  x-text="v.voter_name || 'Belum ditetapkan'"></span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase shrink-0"
                                                  :class="(v.voting_mode || 'onsite') === 'online'
                                                      ? 'bg-sky-100 text-sky-800 border border-sky-200'
                                                      : 'bg-amber-100 text-amber-900 border border-amber-200'"
                                                  x-text="(v.voting_mode || 'onsite') === 'online' ? 'Daring • Tidak di Lokasi' : 'Luring'"></span>
                                        </button>

                                        <button type="button"
                                                @click="toggleVoterExpand(v.id)"
                                                :aria-expanded="isVoterExpanded(v.id)"
                                                class="px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[10px] font-bold text-slate-700 cursor-pointer shrink-0">
                                            <span x-text="isVoterExpanded(v.id) ? 'Tutup ▲' : 'Detail ▼'"></span>
                                        </button>
                                    </div>

                                    <!-- Aksi Penyerahan Surat Suara Khusus Pemilih LURING (Mobile) -->
                                    <template x-if="(v.voting_mode || 'onsite') !== 'online'">
                                        <div class="flex items-center justify-between gap-2 pt-1">
                                            <span x-show="v.has_voted"
                                                class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">
                                                ✓ Surat Suara Diserahkan
                                            </span>
                                            <button x-show="!v.has_voted && activeElection?.status === 'open'"
                                                    type="button"
                                                    :disabled="handingOverVoterId === v.id"
                                                    @click.stop="handOverBallot(v)"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-[10px] font-bold cursor-pointer">
                                                <span x-text="handingOverVoterId === v.id ? '...' : 'Serahkan Surat Suara'"></span>
                                            </button>
                                        </div>
                                    </template>

                                    <div x-show="isVoterExpanded(v.id)"
                                         x-cloak
                                         class="pt-2 border-t border-slate-100 space-y-1.5 text-xs bg-slate-50/70 -mx-3 px-3 pb-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Kavling:</span>
                                            <span class="font-mono font-bold text-slate-900"
                                                  x-text="v.unit_code || '-'"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Pemegang Suara:</span>
                                            <span class="font-bold text-slate-900 text-right"
                                                  x-text="v.voter_name || 'Belum ditetapkan'"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Kanal Hak Suara:</span>
                                            <span class="font-bold text-right"
                                                  :class="(v.voting_mode || 'onsite') === 'online' ? 'text-sky-700' : 'text-amber-800'"
                                                  x-text="(v.voting_mode || 'onsite') === 'online' ? 'Daring (Tidak di lokasi)' : 'Luring (Di lokasi)'"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Waktu Hadir:</span>
                                            <span class="font-mono text-[11px] text-emerald-700"
                                                  x-text="v.attended_at || v.checked_in_at || '-'"></span>
                                        </div>
                                        <div x-show="(v.voting_mode || 'onsite') !== 'online' && v.has_voted && v.voted_at"
                                            class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500">Waktu Diserahkan:</span>
                                            <span class="font-mono text-[11px] font-semibold text-emerald-700"
                                                x-text="v.voted_at"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- MODE DESKTOP (>= md): Tabel Setengah Layar (2 Kolom) -->
                        <div x-show="filteredVoters.length > 0"
                            class="hidden md:block overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                                    <tr>
                                        <th class="py-2.5 px-3">Kavling</th>
                                        <th class="py-2.5 px-3">Pemegang Suara</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="v in filteredVoters" :key="'desk-' + v.id">
                                        <tr class="hover:bg-slate-50/60">
                                            <td class="py-2.5 px-3 font-mono font-extrabold text-slate-900"
                                                x-text="v.unit_code || '-'"></td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                                        <span class="font-bold text-slate-800"
                                                            x-text="v.voter_name || 'Belum ditetapkan'"></span>
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase"
                                                            :class="(v.voting_mode || 'onsite') === 'online'
                                                                ? 'bg-sky-100 text-sky-800 border border-sky-200'
                                                                : 'bg-amber-100 text-amber-900 border border-amber-200'"
                                                            x-text="(v.voting_mode || 'onsite') === 'online' ? 'Daring • Tidak di Lokasi' : 'Luring'"></span>
                                                    </div>

                                                    <template x-if="(v.voting_mode || 'onsite') !== 'online'">
                                                        <div class="flex items-center gap-1.5 shrink-0" @click.stop>
                                                            <span x-show="v.has_voted"
                                                                class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">
                                                                ✓ Surat Suara Diserahkan
                                                            </span>
                                                            <button x-show="!v.has_voted && activeElection?.status === 'open'"
                                                                    type="button"
                                                                    :disabled="handingOverVoterId === v.id"
                                                                    @click="handOverBallot(v)"
                                                                    class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white text-[10px] font-bold cursor-pointer">
                                                                <span x-text="handingOverVoterId === v.id ? '...' : 'Serahkan Surat Suara'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>

                                                <div class="text-[11px] text-slate-500 font-mono mt-0.5"
                                                    x-text="'Hadir: ' + (v.attended_at || v.checked_in_at || '-')"></div>
                                                <div x-show="(v.voting_mode || 'onsite') !== 'online' && v.has_voted && v.voted_at"
                                                    class="text-[11px] text-emerald-700 font-mono font-semibold mt-0.5"
                                                    x-text="'Diserahkan: ' + v.voted_at"></div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- SECTION 2: Pemilih Daring, Token & Link Ajaib -->
                    <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">
                                    Pemilih Daring (<span x-text="filteredOnlineVoters.length"></span>)
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    Menampilkan DPT ber-mode <span class="font-mono">online</span>. Gunakan <strong>Token WA</strong> untuk akun standar atau <strong>Link Ajaib</strong> saat sesi <span class="font-mono">open</span> bila terkendala akun menjelang batas waktu.
                                </p>
                            </div>
                            <button type="button"
                                    @click="refreshAttendance(true)"
                                    :disabled="refreshingAttendance"
                                    class="px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 disabled:opacity-50 text-xs font-bold text-slate-700 shrink-0 cursor-pointer">
                                <span x-text="refreshingAttendance ? '↻ Memperbarui...' : '↻ Perbarui'"></span>
                            </button>
                        </div>

                        <div x-show="filteredOnlineVoters.length === 0"
                             class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
                            Belum ada DPT kavling yang terdata menggunakan mode daring (<span class="font-mono">online</span>) pada sesi ini.
                        </div>

                        <!-- Satu Baris Ringkas + Collapsible Detail -->
                        <div x-show="filteredOnlineVoters.length > 0"
                             class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <template x-for="ov in filteredOnlineVoters" :key="'online-voter-' + ov.id">
                                <div class="px-3 py-2.5 text-xs space-y-2">
                                    <!-- Baris Tunggal Ringkas -->
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button"
                                                @click="toggleOnlineVoterExpand(ov.id)"
                                                class="min-w-0 flex-1 flex items-center gap-1.5 text-left cursor-pointer">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-900 text-white font-mono font-bold text-[10px] shrink-0"
                                                  x-text="ov.attendance_block_info || ov.unit_code || '-'"></span>
                                            <span class="font-bold text-slate-900 truncate"
                                                  x-text="ov.attendance_name || ov.voter_name || '-'"></span>
                                        </button>

                                        <div class="flex items-center gap-1 shrink-0">
                                            <!-- Status Token / Link Singkat -->
                                            <span x-show="(ov.has_active_token || ov.has_active_magic_link) && !ov.has_voted"
                                                  class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px] leading-none">
                                                🎟️ Aktif
                                            </span>

                                            <!-- Status Suara Singkat -->
                                            <span x-show="ov.has_voted"
                                                  class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px] leading-none">
                                                ✓ Terpakai
                                            </span>
                                            <span x-show="!ov.has_voted"
                                                  class="px-1.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold text-[10px] leading-none">
                                                Belum
                                            </span>

                                            <!-- Tombol Terbitkan Token 6-Digit WA -->
                                            <button x-show="!ov.has_voted && ov.voter_user_id && activeElection?.status !== 'closed'"
                                                    type="button"
                                                    :disabled="issuingTokenId === ('otp-' + ov.id)"
                                                    @click.stop="issueToken(ov)"
                                                    class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold text-[10px] leading-none cursor-pointer">
                                                <span x-text="issuingTokenId === ('otp-' + ov.id) ? '...' : 'Token WA'"></span>
                                            </button>

                                            <!-- Tombol Terbitkan Link Ajaib (Hanya saat sesi OPEN & belum memilih) -->
                                            <button x-show="activeElection?.status === 'open' && !ov.has_voted && ov.voter_user_id"
                                                    type="button"
                                                    :disabled="issuingTokenId === ('magic-' + ov.id)"
                                                    @click.stop="issueMagicLink(ov)"
                                                    title="Terbitkan Link Ajaib tanpa login (sekali pakai saat sesi OPEN)"
                                                    class="px-2 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-slate-950 font-extrabold text-[10px] leading-none cursor-pointer">
                                                <span x-text="issuingTokenId === ('magic-' + ov.id) ? '...' : '⚡ Link'"></span>
                                            </button>

                                            <!-- Toggle Detail Collapse -->
                                            <button type="button"
                                                    @click="toggleOnlineVoterExpand(ov.id)"
                                                    :aria-expanded="isOnlineVoterExpanded(ov.id)"
                                                    class="px-1.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[10px] font-bold text-slate-700 leading-none cursor-pointer">
                                                <span x-text="isOnlineVoterExpanded(ov.id) ? '▲' : '▼'"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Bagian Detail Ter-collapse -->
                                    <div x-show="isOnlineVoterExpanded(ov.id)"
                                         x-cloak
                                         class="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] bg-slate-50/80 -mx-3 px-3 pb-1 text-slate-700">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Kavling / Pemegang DPT:</span>
                                            <span class="font-mono font-bold text-slate-900"
                                                  x-text="(ov.unit_code || '-') + ' • ' + (ov.voter_name || 'Belum ada kontak utama')"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Mode / Kehadiran:</span>
                                            <span class="font-semibold text-slate-800"
                                                  x-text="(ov.voting_mode || 'online').toUpperCase() + ' • ' + (ov.is_present ? ('Hadir' + (ov.checked_in_at ? ' (' + ov.checked_in_at + ')' : '')) : 'Belum Hadir')"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Token 6-Digit:</span>
                                            <span class="font-semibold"
                                                  x-text="ov.has_voted ? 'Hangus / Terpakai' : (ov.has_active_token ? ('Aktif' + (ov.token_expires_at ? ' s/d ' + ov.token_expires_at : '')) : 'Belum Diterbitkan')"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">Link Ajaib:</span>
                                            <span class="font-semibold"
                                                  x-text="ov.has_voted ? 'Hangus / Terpakai' : (ov.has_active_magic_link ? ('Aktif' + (ov.magic_link_expires_at ? ' s/d ' + ov.magic_link_expires_at : '')) : 'Belum Diterbitkan')"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500">No. WhatsApp:</span>
                                            <span class="font-mono text-slate-800" x-text="ov.voter_phone || '-'"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                </div>

            </div>
        </template>

    </div>
</div>

@push('scripts')
<script>
function ppmtElectionManagePanel() {
    const BLOCK_ORDER = { 'R': 1, 'A': 2, 'B': 3, 'C': 4, 'D': 5 };

    return {
        token: localStorage.getItem('ppmt_token'),
        loading: true,
        creatingElection: false,
        savingEdit: false,
        deletingElectionId: null,
        editingElectionId: null,
        addingCandidate: false,
        savingCandidateEdit: false,
        deletingCandidateId: null,
        editingCandidateId: null,
        candPhotoFile: null,
        candPhotoPreviewUrl: '',
        editCandPhotoFile: null,
        editCandPreviewUrl: '',
        refreshingAttendance: false,
        issuingTokenId: null,
        handingOverVoterId: null,
        elections: [],
        activeElection: null,
        voters: [],
        onlineVoters: [],
        selectedOnlineActivityId: '',
        expandedVoterIds: [],
        expandedOnlineVoterIds: [],
        voterSearch: '',
        resultsData: null,
        issuedTokenInfo: null,
        toastMessage: '',
        toastType: 'success',
        createForm: {
            title: '',
            description: '',
            starts_at: '',
            ends_at: '',
            allow_online: true
        },
        editForm: {
            title: '',
            description: '',
            starts_at: '',
            ends_at: '',
            status: 'draft',
            allow_online: true
        },
        candForm: {
            number: 1,
            name: '',
            vision: '',
            mission: ''
        },
        editCandForm: {
            number: 1,
            name: '',
            vision: '',
            mission: '',
            existing_photo_path: '',
            remove_photo: false
        },

        get sortedCandidates() {
            const list = Array.isArray(this.activeElection?.candidates) ? [...this.activeElection.candidates] : [];
            return list.sort((a, b) => Number(a.number ?? 0) - Number(b.number ?? 0));
        },

        getCandidateInitials(name) {
            const raw = String(name || '').trim();
            if (!raw) return 'K';
            const parts = raw.split(/\s+/);
            if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        },

        composeVisionMission(visionRaw, missionRaw) {
            const normalizeLines = (val) => String(val || '')
                .replace(/\r\n/g, '\n')
                .replace(/\r/g, '\n')
                .split('\n')
                .map(line => line.trim())
                .filter(line => line.length > 0);

            const visionLines = normalizeLines(visionRaw);
            const missionLines = normalizeLines(missionRaw);

            const sections = [];
            if (visionLines.length > 0) {
                sections.push('VISI:\n' + visionLines.join('\n'));
            }
            if (missionLines.length > 0) {
                sections.push('MISI:\n' + missionLines.join('\n'));
            }

            return sections.join('\n\n');
        },

        splitVisionMission(rawText) {
            const text = String(rawText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();
            if (!text) {
                return { vision: '', mission: '' };
            }

            const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);
            const visionLines = [];
            const missionLines = [];
            let mode = null;

            for (const line of lines) {
                if (/^visi\s*[:\-–—]?$/i.test(line)) {
                    mode = 'vision';
                    continue;
                }
                const inlineVision = line.match(/^visi\s*[:\-–—]\s*(.+)$/i);
                if (inlineVision) {
                    mode = 'vision';
                    visionLines.push(inlineVision[1].trim());
                    continue;
                }

                if (/^misi\s*[:\-–—]?$/i.test(line)) {
                    mode = 'mission';
                    continue;
                }
                const inlineMission = line.match(/^misi\s*[:\-–—]\s*(.+)$/i);
                if (inlineMission) {
                    mode = 'mission';
                    missionLines.push(inlineMission[1].trim().replace(/^([\-\*•]+|\d+[\.\)])\s*/u, ''));
                    continue;
                }

                if (mode === 'vision') {
                    visionLines.push(line);
                } else if (mode === 'mission') {
                    missionLines.push(line.replace(/^([\-\*•]+|\d+[\.\)])\s*/u, ''));
                } else {
                    visionLines.push(line);
                }
            }

            return {
                vision: visionLines.join('\n'),
                mission: missionLines.join('\n'),
            };
        },

        canDeleteElection(el) {
            if (!el) return false;
            return Number(el.voted_units_count ?? 0) === 0 && Number(el.ballots_count ?? 0) === 0;
        },

        toDatetimeLocal(value) {
            if (!value) return '';
            const d = new Date(value);
            if (!Number.isNaN(d.getTime())) {
                const parts = new Intl.DateTimeFormat('sv-SE', {
                    timeZone: 'Asia/Jakarta',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                }).formatToParts(d);

                const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
                return `${map.year}-${map.month}-${map.day}T${map.hour}:${map.minute}`;
            }

            const raw = String(value).trim();
            if (raw.includes('T')) return raw.slice(0, 16);
            if (raw.includes(' ')) return raw.replace(' ', 'T').slice(0, 16);
            return '';
        },

        formatDisplayDate(value) {
            if (!value) return 'Tidak dibatasi';
            const d = new Date(value);
            if (Number.isNaN(d.getTime())) return String(value);
            return d.toLocaleString('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }) + ' WIB';
        },

        syncUrlElectionId(id) {
            if (!id || typeof window === 'undefined') return;
            const url = new URL(window.location.href);
            url.searchParams.set('election_id', String(id));
            window.history.replaceState({}, '', url.toString());
        },

        toggleVoterExpand(id) {
            const idx = this.expandedVoterIds.indexOf(id);
            if (idx >= 0) {
                this.expandedVoterIds.splice(idx, 1);
            } else {
                this.expandedVoterIds.push(id);
            }
        },

        isVoterExpanded(id) {
            return this.expandedVoterIds.includes(id);
        },

        toggleOnlineVoterExpand(id) {
            const idx = this.expandedOnlineVoterIds.indexOf(id);
            if (idx >= 0) {
                this.expandedOnlineVoterIds.splice(idx, 1);
            } else {
                this.expandedOnlineVoterIds.push(id);
            }
        },

        isOnlineVoterExpanded(id) {
            return this.expandedOnlineVoterIds.includes(id);
        },

        resolveBlockLetter(voter) {
            const rawBlock = String(voter?.block || '').trim().toUpperCase();
            if (rawBlock && BLOCK_ORDER[rawBlock] !== undefined) {
                return rawBlock;
            }
            const code = String(voter?.unit_code || voter?.attendance_block_info || '').trim().toUpperCase();
            const match = code.match(/^([A-Z]+)/);
            return match ? match[1] : rawBlock;
        },

        compareVoterUnits(a, b) {
            const blockA = this.resolveBlockLetter(a);
            const blockB = this.resolveBlockLetter(b);
            const orderA = BLOCK_ORDER[blockA] ?? 99;
            const orderB = BLOCK_ORDER[blockB] ?? 99;

            if (orderA !== orderB) {
                return orderA - orderB;
            }

            if (blockA !== blockB) {
                return blockA.localeCompare(blockB, 'id', { sensitivity: 'base' });
            }

            const codeA = String(a?.unit_code || a?.attendance_block_info || '');
            const codeB = String(b?.unit_code || b?.attendance_block_info || '');

            return codeA.localeCompare(codeB, 'id', {
                numeric: true,
                sensitivity: 'base'
            });
        },

        filterAndSortList(sourceList) {
            const q = (this.voterSearch || '').trim().toLowerCase();
            const list = !q
                ? [...sourceList]
                : sourceList.filter(v =>
                    (v.unit_code || v.attendance_block_info || '').toLowerCase().includes(q) ||
                    (v.voter_name || v.attendance_name || '').toLowerCase().includes(q) ||
                    (v.attended_at || v.checked_in_at || '').toLowerCase().includes(q)
                );

            return list.sort((a, b) => this.compareVoterUnits(a, b));
        },

        get filteredVoters() {
            return this.filterAndSortList(this.voters);
        },

        get filteredOnlineVoters() {
            return this.filterAndSortList(this.onlineVoters);
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        uploadHeaders() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Accept': 'application/json'
            };
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            const params = new URLSearchParams(window.location.search);
            const preferredId = Number(params.get('election_id') || 0) || null;
            await this.loadElections(preferredId);
            this.loading = false;
        },

        notify(type, msg) {
            this.toastType = type;
            this.toastMessage = msg;
        },

        async loadElections(preferredElectionId = null) {
            const res = await fetch('/api/v1/elections/manage', { headers: this.headers() });
            if (res.status === 401) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
                return;
            }
            const json = await res.json();
            if (res.ok) {
                this.elections = json.data || [];
                if (this.elections.length > 0) {
                    const desiredId = preferredElectionId || this.activeElection?.id || null;
                    const target = (desiredId ? this.elections.find(e => e.id === desiredId) : null)
                        || this.elections.find(e => e.status === 'open')
                        || this.elections[0];
                    await this.selectElection(target);
                } else {
                    this.activeElection = null;
                    this.voters = [];
                    this.onlineVoters = [];
                    this.resultsData = null;
                }
            } else {
                this.notify('error', json.message || 'Gagal memuat daftar pemilihan.');
            }
        },

        async selectElection(el) {
            this.activeElection = el;
            this.syncUrlElectionId(el.id);
            this.resultsData = null;
            const existingNumbers = (el.candidates || []).map(c => Number(c.number || 0));
            const maxNumber = existingNumbers.length > 0 ? Math.max(...existingNumbers) : 0;
            this.candForm.number = maxNumber + 1;
            await this.loadVoters();
            if (el.status === 'closed') {
                await this.loadResults();
            }
        },

        openEditModal(el) {
            if (!el) return;
            this.editingElectionId = el.id;
            this.editForm = {
                title: el.title || '',
                description: el.description || '',
                starts_at: this.toDatetimeLocal(el.starts_at),
                ends_at: this.toDatetimeLocal(el.ends_at),
                status: el.status || 'draft',
                allow_online: Boolean(el.allow_online)
            };
        },

        closeEditModal() {
            this.editingElectionId = null;
        },

        async submitEditElection() {
            if (!this.editingElectionId || this.savingEdit) return;
            this.savingEdit = true;
            const targetId = this.editingElectionId;
            try {
                const res = await fetch(`/api/v1/elections/manage/${targetId}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({
                        title: this.editForm.title,
                        description: this.editForm.description || null,
                        starts_at: this.editForm.starts_at || null,
                        ends_at: this.editForm.ends_at || null,
                        status: this.editForm.status,
                        allow_online: Boolean(this.editForm.allow_online)
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message || 'Acara pemilihan berhasil diperbarui.');
                    this.closeEditModal();
                    await this.loadElections(targetId);
                } else {
                    this.notify('error', json.message || 'Gagal memperbarui acara pemilihan.');
                }
            } finally {
                this.savingEdit = false;
            }
        },

        async deleteElection(el) {
            if (!el || this.deletingElectionId) return;
            if (!this.canDeleteElection(el)) {
                this.notify('error', 'Acara yang sudah memiliki suara masuk tidak dapat dihapus.');
                return;
            }
            if (!confirm(`Hapus permanen acara pemilihan "${el.title}" (#${el.id}) beserta daftar kandidat dan DPT-nya? Tindakan ini tidak bisa dibatalkan.`)) {
                return;
            }

            this.deletingElectionId = el.id;
            try {
                const res = await fetch(`/api/v1/elections/manage/${el.id}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message || 'Acara pemilihan berhasil dihapus.');
                    if (this.activeElection?.id === el.id) {
                        this.activeElection = null;
                    }
                    await this.loadElections();
                } else {
                    this.notify('error', json.message || 'Gagal menghapus acara pemilihan.');
                }
            } finally {
                this.deletingElectionId = null;
            }
        },

        async refreshAttendance(showToast = false) {
            if (!this.activeElection || this.refreshingAttendance) return;
            this.refreshingAttendance = true;
            try {
                const ok = await this.loadVoters();
                if (showToast && ok) {
                    this.notify('success', 'Data tabel absensi berhasil diperbarui.');
                }
            } finally {
                this.refreshingAttendance = false;
            }
        },

        async loadVoters() {
            if (!this.activeElection) return false;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/voters`, {
                headers: this.headers()
            });
            if (res.ok) {
                const json = await res.json();
                this.voters = json.data || [];
                this.onlineVoters = json.online_voters || [];
                return true;
            }
            return false;
        },

        async createElection() {
            if (this.creatingElection) return;
            this.creatingElection = true;
            try {
                const res = await fetch('/api/v1/elections/manage', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        title: this.createForm.title,
                        description: this.createForm.description || null,
                        starts_at: this.createForm.starts_at || null,
                        ends_at: this.createForm.ends_at || null,
                        allow_online: Boolean(this.createForm.allow_online)
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message);
                    this.createForm = {
                        title: '',
                        description: '',
                        starts_at: '',
                        ends_at: '',
                        allow_online: true
                    };
                    const createdId = json.data?.id || null;
                    await this.loadElections(createdId);
                } else {
                    this.notify('error', json.message || 'Gagal membuat sesi pemilihan.');
                }
            } finally {
                this.creatingElection = false;
            }
        },

        onAddCandidatePhotoChange(event) {
            const file = event?.target?.files?.[0] || null;
            if (this.candPhotoPreviewUrl) {
                URL.revokeObjectURL(this.candPhotoPreviewUrl);
            }
            this.candPhotoFile = file;
            this.candPhotoPreviewUrl = file ? URL.createObjectURL(file) : '';
        },

        resetAddCandidatePhoto() {
            if (this.candPhotoPreviewUrl) {
                URL.revokeObjectURL(this.candPhotoPreviewUrl);
            }
            this.candPhotoFile = null;
            this.candPhotoPreviewUrl = '';
            if (this.$refs.candPhotoInput) {
                this.$refs.candPhotoInput.value = '';
            }
        },

        async addCandidate() {
            if (!this.activeElection || this.addingCandidate) return;
            this.addingCandidate = true;
            try {
                const combinedVisionMission = this.composeVisionMission(
                    this.candForm.vision,
                    this.candForm.mission
                );

                const formData = new FormData();
                formData.append('number', String(this.candForm.number ?? 1));
                formData.append('name', this.candForm.name ?? '');
                formData.append('vision_mission', combinedVisionMission);
                if (this.candPhotoFile) {
                    formData.append('photo', this.candPhotoFile);
                }

                const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/candidates`, {
                    method: 'POST',
                    headers: this.uploadHeaders(),
                    body: formData
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message);
                    this.candForm = {
                        number: Number(this.candForm.number || 1) + 1,
                        name: '',
                        vision: '',
                        mission: ''
                    };
                    this.resetAddCandidatePhoto();
                    await this.loadElections(this.activeElection.id);
                } else {
                    this.notify('error', json.message || 'Gagal menambah kandidat.');
                }
            } finally {
                this.addingCandidate = false;
            }
        },

        openEditCandidateModal(cand) {
            if (!cand) return;
            if (this.editCandPreviewUrl) {
                URL.revokeObjectURL(this.editCandPreviewUrl);
            }
            this.editCandPhotoFile = null;
            this.editCandPreviewUrl = '';
            this.editingCandidateId = cand.id;

            const parsed = this.splitVisionMission(cand.vision_mission || '');
            this.editCandForm = {
                number: cand.number ?? 1,
                name: cand.name || '',
                vision: parsed.vision,
                mission: parsed.mission,
                existing_photo_path: cand.photo_path || '',
                remove_photo: false
            };
            if (this.$refs.editCandPhotoInput) {
                this.$refs.editCandPhotoInput.value = '';
            }
        },

        closeEditCandidateModal() {
            if (this.editCandPreviewUrl) {
                URL.revokeObjectURL(this.editCandPreviewUrl);
            }
            this.editCandPhotoFile = null;
            this.editCandPreviewUrl = '';
            this.editingCandidateId = null;
        },

        onEditCandidatePhotoChange(event) {
            const file = event?.target?.files?.[0] || null;
            if (this.editCandPreviewUrl) {
                URL.revokeObjectURL(this.editCandPreviewUrl);
            }
            this.editCandPhotoFile = file;
            this.editCandPreviewUrl = file ? URL.createObjectURL(file) : '';
            if (file) {
                this.editCandForm.remove_photo = false;
            }
        },

        async submitEditCandidate() {
            if (!this.activeElection || !this.editingCandidateId || this.savingCandidateEdit) return;
            this.savingCandidateEdit = true;
            const candId = this.editingCandidateId;
            try {
                const combinedVisionMission = this.composeVisionMission(
                    this.editCandForm.vision,
                    this.editCandForm.mission
                );

                const formData = new FormData();
                formData.append('_method', 'PATCH');
                formData.append('number', String(this.editCandForm.number ?? 1));
                formData.append('name', this.editCandForm.name ?? '');
                formData.append('vision_mission', combinedVisionMission);
                formData.append('remove_photo', this.editCandForm.remove_photo ? '1' : '0');
                if (this.editCandPhotoFile) {
                    formData.append('photo', this.editCandPhotoFile);
                }

                const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/candidates/${candId}`, {
                    method: 'POST',
                    headers: this.uploadHeaders(),
                    body: formData
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message || 'Data kandidat berhasil diperbarui.');
                    this.closeEditCandidateModal();
                    await this.loadElections(this.activeElection.id);
                } else {
                    this.notify('error', json.message || 'Gagal memperbarui data kandidat.');
                }
            } finally {
                this.savingCandidateEdit = false;
            }
        },

        async deleteCandidate(cand) {
            if (!this.activeElection || !cand || this.deletingCandidateId) return;
            if (!confirm(`Hapus kandidat No. ${cand.number} — ${cand.name}?`)) {
                return;
            }

            this.deletingCandidateId = cand.id;
            try {
                const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/candidates/${cand.id}`, {
                    method: 'DELETE',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    this.notify('success', json.message || 'Kandidat berhasil dihapus.');
                    await this.loadElections(this.activeElection.id);
                } else {
                    this.notify('error', json.message || 'Gagal menghapus kandidat.');
                }
            } finally {
                this.deletingCandidateId = null;
            }
        },

        async syncVoters() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/sync-voters`, {
                method: 'POST',
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                const conflicts = json.data?.primary_conflicts?.length || 0;
                const extra = conflicts > 0 ? ` (Peringatan: ${conflicts} kavling memiliki >1 kontak utama)` : '';
                this.notify('success', json.message + extra);
                await this.loadElections(this.activeElection.id);
            } else {
                this.notify('error', json.message || 'Gagal menyinkronkan DPT.');
            }
        },

        async changeStatus(newStatus) {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/status`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status: newStatus })
            });
            const json = await res.json();
            if (res.ok) {
                this.notify('success', json.message);
                await this.loadElections(this.activeElection.id);
            } else {
                this.notify('error', json.message || 'Gagal mengubah status sesi.');
            }
        },

        async handOverBallot(voterRow) {
            if (!this.activeElection || !voterRow || this.handingOverVoterId) return;
            this.handingOverVoterId = voterRow.id;
            try {
                const res = await fetch(
                    `/api/v1/elections/manage/${this.activeElection.id}/voters/${voterRow.id}/handover-ballot`,
                    {
                        method: 'PATCH',
                        headers: this.headers()
                    }
                );
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.notify('success', json.message || 'Surat suara berhasil diserahkan.');
                    await this.loadElections(this.activeElection.id);
                } else {
                    this.notify('error', json.message || 'Gagal mencatat penyerahan surat suara.');
                }
            } finally {
                this.handingOverVoterId = null;
            }
        },

        async issueToken(voterRow) {
            if (!this.activeElection || this.issuingTokenId) return;
            this.issuingTokenId = 'otp-' + voterRow.id;
            try {
                const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/voters/${voterRow.id}/token`, {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({
                        online_activity_id: this.selectedOnlineActivityId ? Number(this.selectedOnlineActivityId) : null
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.issuedTokenInfo = json.data;
                    this.notify('success', json.message);
                    await this.loadVoters();
                } else {
                    this.notify('error', json.message || 'Gagal menerbitkan token.');
                }
            } finally {
                this.issuingTokenId = null;
            }
        },

        async issueMagicLink(voterRow) {
            if (!this.activeElection || this.issuingTokenId) return;
            this.issuingTokenId = 'magic-' + voterRow.id;
            try {
                const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/voters/${voterRow.id}/magic-link`, {
                    method: 'POST',
                    headers: this.headers()
                });
                const json = await res.json();
                if (res.ok) {
                    this.issuedTokenInfo = json.data;
                    this.notify('success', json.message);
                    await this.loadVoters();
                } else {
                    this.notify('error', json.message || 'Gagal menerbitkan Link Ajaib.');
                }
            } finally {
                this.issuingTokenId = null;
            }
        },

        async loadResults() {
            if (!this.activeElection) return;
            const res = await fetch(`/api/v1/elections/manage/${this.activeElection.id}/results`, {
                headers: this.headers()
            });
            const json = await res.json();
            if (res.ok) {
                this.resultsData = json.data;
            } else {
                this.notify('error', json.message || 'Gagal memuat rekapitulasi.');
            }
        },

        async copyWaMessage() {
            const text = this.issuedTokenInfo?.wa_message || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                this.notify('success', 'Teks pesan WhatsApp berhasil disalin ke clipboard.');
            } catch (e) {
                this.notify('error', 'Gagal menyalin otomatis, silakan salin manual dari kotak teks.');
            }
        }
    }
}
</script>
@endpush
@endsection