{{-- resources/views/tata-tertib/diskusi.blade.php --}}
@extends('layouts.app')

@php
    $slug = $slug ?? request()->route('slug') ?? 'tata-tertib-lingkungan-rt-05b-rw-02';
    $docTitle = $regulation?->title ?? 'Tata Tertib Lingkungan RT 05B RW 02';
    $docStatus = $regulation?->status ?? 'deliberation';
    $targetFromQuery = (string) request()->query('target', 'GENERAL');
@endphp

@section('title', 'Diskusi & Usulan Pasal — ' . $docTitle)
@section('subpage_title', 'Diskusi & Usulan Pasal')
@section('subpage_back_url', route('warga.tata-tertib.show', ['slug' => $slug]))

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-5">

    <!-- Header Status -->
    <section class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35">
                    {{ strtoupper($docStatus) }}
                </span>
                <span>Slug: <code class="font-mono text-rumah-charcoal dark:text-[#F3EFE6]">{{ $slug }}</code></span>
                <span>Target awal: <code id="activeTargetLabel" class="font-mono text-rumah-charcoal dark:text-[#F3EFE6]">{{ $targetFromQuery }}</code></span>
            </div>
            <a href="{{ route('warga.tata-tertib.index') }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 transition">
                Arsip Dokumen
            </a>
        </div>
        <div id="statusAlert"
             class="px-3.5 py-2.5 rounded-xl text-xs sm:text-sm border border-rumah-pebble/25 dark:border-[#38332C] bg-rumah-sand/40 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6]">
            Memuat data diskusi &amp; usulan dari API…
        </div>
    </section>

    <!-- Tab -->
    <div class="flex flex-wrap gap-2">
        <button type="button" class="tab-btn active px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border border-rumah-sage bg-rumah-sage text-white cursor-pointer transition" data-tab="discussions">
            Utas Diskusi
        </button>
        <button type="button" class="tab-btn px-4 py-2 rounded-full text-xs sm:text-sm font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-pebble dark:text-[#B5ADA0] cursor-pointer transition" data-tab="amendments">
            Usulan Redaksi Pasal
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1.15fr_0.85fr] gap-5 items-start">
        <section id="listPanel" class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 shadow-sm">
            <div id="discussionsList" class="space-y-3"></div>
            <div id="amendmentsList" class="space-y-3 hidden"></div>
        </section>

        <aside class="bg-rumah-white dark:bg-[#1D1B18] border border-rumah-pebble/25 dark:border-[#38332C] rounded-2xl p-5 shadow-sm">
            <form id="discussionForm" class="space-y-3">
                <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Buka Utas Diskusi Baru</h2>
                <div>
                    <label for="discTarget" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Target Pasal / Path</label>
                    <input id="discTarget" name="target_path" value="{{ $targetFromQuery }}" placeholder="mis. BAB.I.PASAL.1.AYAT.2 atau GENERAL"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                </div>
                <div>
                    <label for="discStance" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Sikap / Kategori</label>
                    <select id="discStance" name="stance"
                            class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                        <option value="suggestion">Saran</option>
                        <option value="question">Pertanyaan</option>
                        <option value="support">Dukungan</option>
                        <option value="objection">Keberatan</option>
                    </select>
                </div>
                <div>
                    <label for="discVisibility" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Visibilitas</label>
                    <select id="discVisibility" name="visibility"
                            class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                        <option value="residents">Warga &amp; Pengurus</option>
                        <option value="pengurus_only">Internal Pengurus</option>
                    </select>
                </div>
                <div>
                    <label for="discTitle" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Judul Singkat (opsional)</label>
                    <input id="discTitle" name="title" placeholder="Ringkasan topik"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                </div>
                <div>
                    <label for="discBody" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Isi Komentar</label>
                    <textarea id="discBody" name="body" rows="4" required placeholder="Tuliskan masukan konstruktif..."
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"></textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl text-sm font-semibold bg-rumah-sage text-white hover:opacity-90 cursor-pointer transition">
                    Kirim Diskusi
                </button>
            </form>

            <form id="amendmentForm" class="space-y-3 hidden">
                <h2 class="text-base font-bold text-rumah-charcoal dark:text-[#F3EFE6]">Ajukan Usulan Redaksi</h2>
                <div>
                    <label for="amdTarget" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Target Path Pasal/Ayat</label>
                    <input id="amdTarget" name="target_path" value="{{ $targetFromQuery }}" required placeholder="BAB.II.PASAL.5.AYAT.1"
                           class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                </div>
                <div>
                    <label for="amdType" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Jenis Perubahan</label>
                    <select id="amdType" name="change_type"
                            class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage">
                        <option value="edit">Perubahan Redaksi (edit)</option>
                        <option value="clarification">Klarifikasi (clarification)</option>
                        <option value="insert">Penambahan (insert)</option>
                        <option value="delete">Penghapusan (delete)</option>
                    </select>
                </div>
                <div>
                    <label for="amdOriginal" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Teks Asli (opsional)</label>
                    <textarea id="amdOriginal" name="original_text" rows="2"
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"></textarea>
                </div>
                <div>
                    <label for="amdProposed" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Teks Usulan Baru</label>
                    <textarea id="amdProposed" name="proposed_text" rows="3" required
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"></textarea>
                </div>
                <div>
                    <label for="amdRationale" class="block text-xs font-semibold text-rumah-pebble dark:text-[#B5ADA0] mb-1">Alasan / Pertimbangan</label>
                    <textarea id="amdRationale" name="rationale" rows="3" required
                              class="w-full rounded-xl bg-rumah-white dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] border-rumah-pebble/35 dark:border-[#433D35] text-sm focus:border-rumah-sage focus:ring-rumah-sage"></textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl text-sm font-semibold bg-rumah-sage text-white hover:opacity-90 cursor-pointer transition">
                    Kirim Usulan Pasal
                </button>
            </form>
        </aside>
    </div>
</div>

<script>
    (function () {
        const slug = @json($slug);
        const alertBox = document.getElementById('statusAlert');
        const discussionsList = document.getElementById('discussionsList');
        const amendmentsList = document.getElementById('amendmentsList');
        const discussionForm = document.getElementById('discussionForm');
        const amendmentForm = document.getElementById('amendmentForm');

        function escapeHtml(v) {
            return String(v ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function getToken() {
            return localStorage.getItem('ppmt_token')
                || localStorage.getItem('auth_token')
                || localStorage.getItem('token')
                || '';
        }

        async function apiFetch(path, options = {}) {
            const token = getToken();
            const headers = Object.assign({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            }, options.headers || {});
            if (token) headers['Authorization'] = `Bearer ${token}`;

            const res = await fetch(`/api/v1${path}`, Object.assign({}, options, { headers }));
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || `HTTP ${res.status}`);
            return data;
        }

        function renderDiscussions(items) {
            if (!items.length) {
                discussionsList.innerHTML = '<p class="text-sm text-rumah-pebble dark:text-[#B5ADA0]">Belum ada utas diskusi.</p>';
                return;
            }
            discussionsList.innerHTML = items.map((d) => `
                <article class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-4 bg-rumah-sand/25 dark:bg-[#26231F]/60">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-rumah-pebble dark:text-[#B5ADA0] mb-1.5">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35">${escapeHtml(d.visibility || 'residents')}</span>
                        <code class="font-mono text-rumah-charcoal dark:text-[#F3EFE6]">${escapeHtml(d.target_path || 'GENERAL')}</code>
                        <span>oleh ${escapeHtml(d.creator?.name || 'Warga')}</span>
                    </div>
                    ${d.title ? `<h3 class="text-sm font-bold text-rumah-charcoal dark:text-[#F3EFE6] mb-1">${escapeHtml(d.title)}</h3>` : ''}
                    ${(d.comments || []).map((c) => `
                        <div class="border-t border-rumah-pebble/15 dark:border-[#38332C] pt-2 mt-2 text-xs sm:text-sm text-rumah-charcoal dark:text-[#F3EFE6]">
                            <strong>${escapeHtml(c.author?.name || 'Warga')}</strong>
                            <span class="text-[11px] text-rumah-pebble dark:text-[#B5ADA0]">• ${escapeHtml(c.stance || 'suggestion')}</span>
                            <div class="mt-0.5">${escapeHtml(c.body)}</div>
                        </div>
                    `).join('')}
                    <form class="reply-form mt-3 flex gap-2" data-discussion-id="${d.id}">
                        <input type="text" name="body" required placeholder="Balas utas ini..."
                               class="flex-1 px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] border border-rumah-pebble/30 dark:border-[#433D35]">
                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] hover:bg-rumah-sand/50 cursor-pointer">Balas</button>
                    </form>
                </article>
            `).join('');

            discussionsList.querySelectorAll('.reply-form').forEach((form) => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const id = form.dataset.discussionId;
                    const body = form.querySelector('input[name="body"]').value.trim();
                    if (!body) return;
                    try {
                        await apiFetch(`/regulations/discussions/${id}/comments`, {
                            method: 'POST',
                            body: JSON.stringify({ body }),
                        });
                        form.reset();
                        await loadAll();
                    } catch (err) {
                        alertBox.textContent = err.message;
                    }
                });
            });
        }

        function renderAmendments(items) {
            if (!items.length) {
                amendmentsList.innerHTML = '<p class="text-sm text-rumah-pebble dark:text-[#B5ADA0]">Belum ada usulan redaksi pasal.</p>';
                return;
            }
            amendmentsList.innerHTML = items.map((a) => `
                <article class="border border-rumah-pebble/20 dark:border-[#38332C] rounded-xl p-4 bg-rumah-sand/25 dark:bg-[#26231F]/60 space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-rumah-pebble dark:text-[#B5ADA0]">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-[#2E2514] text-amber-800 dark:text-[#F3D28A] border border-amber-200 dark:border-[#E6B85C]/35">${escapeHtml(a.status)}</span>
                        <code class="font-mono text-rumah-charcoal dark:text-[#F3EFE6]">${escapeHtml(a.target_path)}</code>
                        <span>${escapeHtml(a.change_type)}</span>
                        <span>oleh ${escapeHtml(a.proposer?.name || 'Warga')}</span>
                    </div>
                    <div class="text-xs sm:text-sm text-rumah-charcoal dark:text-[#F3EFE6]"><strong>Usulan:</strong> ${escapeHtml(a.proposed_text)}</div>
                    <div class="text-xs text-rumah-pebble dark:text-[#B5ADA0]"><strong>Alasan:</strong> ${escapeHtml(a.rationale)}</div>
                    <div class="vote-row flex flex-wrap gap-1.5 pt-1" data-amendment-id="${a.id}">
                        <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] hover:border-rumah-sage cursor-pointer" data-vote="endorse">Dukung (${Number(a.endorse_count || 0)})</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] hover:border-rumah-sage cursor-pointer" data-vote="neutral">Netral (${Number(a.neutral_count || 0)})</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-rumah-pebble/30 dark:border-[#433D35] bg-rumah-white dark:bg-[#1D1B18] text-rumah-charcoal dark:text-[#F3EFE6] hover:border-rumah-sage cursor-pointer" data-vote="oppose">Keberatan (${Number(a.oppose_count || 0)})</button>
                    </div>
                </article>
            `).join('');

            amendmentsList.querySelectorAll('.vote-row button').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.parentElement.dataset.amendmentId;
                    try {
                        await apiFetch(`/regulations/amendments/${id}/vote`, {
                            method: 'POST',
                            body: JSON.stringify({ vote: btn.dataset.vote }),
                        });
                        await loadAll();
                    } catch (err) {
                        alertBox.textContent = err.message;
                    }
                });
            });
        }

        async function loadAll() {
            if (!getToken()) {
                alertBox.textContent = 'Token API belum ditemukan di browser. Login terlebih dahulu agar diskusi & usulan tersinkronisasi.';
                return;
            }
            try {
                const [discRes, amdRes] = await Promise.all([
                    apiFetch(`/regulations/${encodeURIComponent(slug)}/discussions`),
                    apiFetch(`/regulations/${encodeURIComponent(slug)}/amendments`),
                ]);
                renderDiscussions(discRes.data || []);
                renderAmendments(amdRes.data || []);
                alertBox.textContent = `Sinkron: ${(discRes.data || []).length} utas diskusi, ${(amdRes.data || []).length} usulan pasal.`;
            } catch (err) {
                alertBox.textContent = `Gagal memuat API: ${err.message}`;
            }
        }

        const tabBtns = document.querySelectorAll('.tab-btn');
        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                tabBtns.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-rumah-sage', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('border-rumah-sage', active);
                    b.classList.toggle('bg-rumah-white', !active);
                    b.classList.toggle('dark:bg-[#1D1B18]', !active);
                    b.classList.toggle('text-rumah-pebble', !active);
                    b.classList.toggle('dark:text-[#B5ADA0]', !active);
                    b.classList.toggle('border-rumah-pebble/30', !active);
                    b.classList.toggle('dark:border-[#433D35]', !active);
                });
                const isAmd = btn.dataset.tab === 'amendments';
                discussionsList.classList.toggle('hidden', isAmd);
                amendmentsList.classList.toggle('hidden', !isAmd);
                discussionForm.classList.toggle('hidden', isAmd);
                amendmentForm.classList.toggle('hidden', !isAmd);
            });
        });

        discussionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(discussionForm);
            try {
                await apiFetch(`/regulations/${encodeURIComponent(slug)}/discussions`, {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd.entries())),
                });
                discussionForm.querySelector('textarea[name="body"]').value = '';
                await loadAll();
            } catch (err) {
                alertBox.textContent = err.message;
            }
        });

        amendmentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(amendmentForm);
            try {
                await apiFetch(`/regulations/${encodeURIComponent(slug)}/amendments`, {
                    method: 'POST',
                    body: JSON.stringify(Object.fromEntries(fd.entries())),
                });
                amendmentForm.reset();
                await loadAll();
            } catch (err) {
                alertBox.textContent = err.message;
            }
        });

        loadAll();
    })();
</script>
@endsection