@props([
    'marks' => [],
    'monthKey' => null,
    'selectedDate' => null,
    'showMonthInput' => true,
    'showResetButton' => true,
    'showMarkLabel' => false,
    'collapsible' => true,
    'collapsed' => true,
    'widgetId' => null,
])

<div
    x-data="ppmtCalendarWidget({
        customId: @js($widgetId),
        initialMarks: @js($marks),
        initialMonthKey: @js($monthKey),
        initialSelectedDate: @js($selectedDate),
        showMarkLabel: @js((bool) $showMarkLabel),
        initialCollapsed: @js((bool) $collapsed),
    })"
    x-init="init()"
    @calendar-set-marks.window="if ($event.detail?.targetId === widgetId) setMarks($event.detail.marks)"
    @calendar-set-month.window="if ($event.detail?.targetId === widgetId) setMonthKey($event.detail.monthKey)"
    @calendar-reset-date.window="if ($event.detail?.targetId === widgetId) clearSelectedDate()"
    @calendar-toggle-collapse.window="if ($event.detail?.targetId === widgetId) toggleCollapse()"
    {{ $attributes->merge(['class' => 'space-y-2.5']) }}
>
    <!-- Tombol Toggle Terpisah di Luar Kotak Kalender -->
    @if($collapsible)
        <div>
            <button type="button"
                    @click="toggleCollapse()"
                    :aria-expanded="(!collapsed).toString()"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-200 dark:border-[#38332C] bg-rumah-white dark:bg-[#1D1B18] hover:bg-rumah-sand/70 dark:hover:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6] inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                <span x-text="collapsed ? 'Tampilkan Kalender' : 'Sembunyikan Kalender'"></span>
                <svg class="w-3.5 h-3.5 transition-transform duration-150"
                     :class="collapsed ? '' : 'rotate-180'"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>
    @endif

    <!-- Kotak Kalender Terpisah di Bawah Tombol -->
    <div x-show="!collapsed"
         class="rounded-2xl border border-rumah-pebble/30 dark:border-[#38332C] bg-rumah-white dark:bg-[#1D1B18] p-3.5 sm:p-4 shadow-xs space-y-3">
        <!-- Header Navigasi Bulan -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <button type="button"
                        @click="changeMonth(-1)"
                        aria-label="Bulan sebelumnya"
                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#38332C] bg-rumah-sand/70 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#322E28] text-rumah-charcoal dark:text-[#F3EFE6] inline-flex items-center justify-center transition cursor-pointer">
                    &lsaquo;
                </button>

                <h2 class="px-1.5 text-sm font-extrabold text-rumah-charcoal dark:text-[#F3EFE6]"
                    x-text="activeMonthLabel"></h2>

                <button type="button"
                        @click="changeMonth(1)"
                        aria-label="Bulan berikutnya"
                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-[#38332C] bg-rumah-sand/70 dark:bg-[#26231F] hover:bg-slate-100 dark:hover:bg-[#322E28] text-rumah-charcoal dark:text-[#F3EFE6] inline-flex items-center justify-center transition cursor-pointer">
                    &rsaquo;
                </button>

                <button type="button"
                        @click="goToCurrentMonth()"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold border border-slate-200 dark:border-[#38332C] bg-rumah-sand/50 dark:bg-[#26231F] text-slate-700 dark:text-[#B5ADA0] hover:bg-slate-100 dark:hover:bg-[#322E28] transition cursor-pointer">
                    Bulan Ini
                </button>
            </div>

            <div class="flex items-center gap-1.5">
                @if($showMonthInput)
                    <label :for="'bulan-' + widgetId" class="sr-only">Pilih Bulan</label>
                    <input :id="'bulan-' + widgetId"
                           type="month"
                           x-model="monthKey"
                           @change="onMonthInputChange()"
                           class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 dark:border-[#38332C] bg-rumah-sand/60 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#F3EFE6]">
                @endif

                @if($showResetButton)
                    <button x-show="selectedDate"
                            x-cloak
                            type="button"
                            @click="clearSelectedDate()"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-100 dark:bg-[#2E2514] text-amber-900 dark:text-[#F3D28A] cursor-pointer">
                        Reset Tanggal
                    </button>
                @endif
            </div>
        </div>

        <!-- Nama Hari -->
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-[#8E8578]">
            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>

        <!-- Grid Tanggal -->
        <div class="grid grid-cols-7 gap-1">
            <template x-for="cell in calendarCells" :key="cell.key">
                <button type="button"
                        :disabled="!cell.inMonth"
                        :title="cell.label || ''"
                        @click="selectDay(cell)"
                        :class="[
                            !cell.inMonth ? 'opacity-25 cursor-default' : 'cursor-pointer',
                            cell.iso === selectedDate
                                ? 'bg-emerald-800 dark:bg-[#778C56] text-white dark:text-[#141311] font-extrabold ring-2 ring-emerald-500/30'
                                : cellClasses(cell)
                        ]"
                        class="h-10 sm:h-11 rounded-lg flex flex-col items-center justify-center transition relative px-1">
                    <span class="text-xs leading-none" x-text="cell.day"></span>

                    <span x-show="cell.count > 0"
                          class="mt-1 inline-flex items-center gap-0.5 text-[10px] font-extrabold leading-none max-w-full truncate"
                          :class="cell.iso === selectedDate ? 'text-white dark:text-[#141311]' : badgeTextClasses(cell)">
                        <span>&bull;</span>
                        <span x-text="cell.count"></span>
                        <template x-if="showMarkLabel && cell.label">
                            <span class="hidden sm:inline truncate ml-0.5 font-semibold" x-text="cell.label"></span>
                        </template>
                    </span>
                </button>
            </template>
        </div>
    </div>
</div>

@once
    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('ppmtCalendarWidget', ({
                customId = null,
                initialMarks = {},
                initialMonthKey = null,
                initialSelectedDate = null,
                showMarkLabel = false,
                initialCollapsed = false,
            }) => {
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const defaultMonthKey = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`;

                return {
                    widgetId: customId || ('cal-' + Math.random().toString(36).slice(2, 9)),
                    marks: initialMarks || {},
                    monthKey: initialMonthKey || defaultMonthKey,
                    selectedDate: initialSelectedDate || null,
                    showMarkLabel: Boolean(showMarkLabel),
                    collapsed: Boolean(initialCollapsed),

                    init() {
                        this.$el.dataset.widgetId = this.widgetId;
                        this.$dispatch('calendar-ready', {
                            widgetId: this.widgetId,
                            monthKey: this.monthKey,
                            selectedDate: this.selectedDate,
                            collapsed: this.collapsed,
                        });
                    },

                    get activeMonthParts() {
                        const [y, m] = (this.monthKey || defaultMonthKey).split('-').map(Number);
                        return {
                            year: y || now.getFullYear(),
                            monthIndex: (m || (now.getMonth() + 1)) - 1,
                        };
                    },

                    get activeMonthLabel() {
                        const { year, monthIndex } = this.activeMonthParts;
                        return new Date(year, monthIndex, 1).toLocaleDateString('id-ID', {
                            month: 'long',
                            year: 'numeric',
                        });
                    },

                    normalizeMark(raw) {
                        if (!raw) {
                            return { count: 0, label: '', color: 'amber', items: null };
                        }
                        if (typeof raw === 'number') {
                            return { count: raw, label: '', color: 'amber', items: null };
                        }
                        if (Array.isArray(raw)) {
                            return {
                                count: raw.length,
                                label: raw.filter(Boolean).join(', '),
                                color: 'amber',
                                items: raw,
                            };
                        }
                        if (typeof raw === 'object') {
                            const items = Array.isArray(raw.items) ? raw.items : null;
                            const count = typeof raw.count === 'number'
                                ? raw.count
                                : (items ? items.length : 1);
                            return {
                                count,
                                label: raw.label || (items ? items.filter(Boolean).join(', ') : ''),
                                color: raw.color || 'amber',
                                items,
                            };
                        }
                        return { count: 1, label: String(raw), color: 'amber', items: null };
                    },

                    cellClasses(cell) {
                        if (!cell.count || cell.count <= 0) {
                            return 'bg-rumah-sand/60 dark:bg-[#26231F] text-rumah-charcoal dark:text-[#B5ADA0] hover:bg-slate-100 dark:hover:bg-[#322E28]';
                        }
                        const palette = {
                            amber: 'bg-amber-50 dark:bg-[#2A2315] text-slate-900 dark:text-[#F3EFE6] font-bold border border-amber-200/80 dark:border-[#E6B85C]/30 hover:bg-amber-100/80',
                            emerald: 'bg-emerald-50 dark:bg-[#1E2920] text-slate-900 dark:text-[#F3EFE6] font-bold border border-emerald-200/80 dark:border-emerald-700/40 hover:bg-emerald-100/80',
                            rose: 'bg-rose-50 dark:bg-[#2C1D20] text-slate-900 dark:text-[#F3EFE6] font-bold border border-rose-200/80 dark:border-rose-700/40 hover:bg-rose-100/80',
                            blue: 'bg-sky-50 dark:bg-[#1B2530] text-slate-900 dark:text-[#F3EFE6] font-bold border border-sky-200/80 dark:border-sky-700/40 hover:bg-sky-100/80',
                        };
                        return palette[cell.color] || palette.amber;
                    },

                    badgeTextClasses(cell) {
                        const badges = {
                            amber: 'text-amber-700 dark:text-[#F3D28A]',
                            emerald: 'text-emerald-700 dark:text-[#C5DC9E]',
                            rose: 'text-rose-700 dark:text-rose-300',
                            blue: 'text-sky-700 dark:text-sky-300',
                        };
                        return badges[cell.color] || badges.amber;
                    },

                    toggleCollapse() {
                        this.collapsed = !this.collapsed;
                        this.$dispatch('calendar-collapse-changed', {
                            widgetId: this.widgetId,
                            collapsed: this.collapsed,
                        });
                    },

                    setMarks(newMarks) {
                        this.marks = newMarks || {};
                    },

                    setMonthKey(newMonthKey) {
                        if (!newMonthKey) return;
                        this.monthKey = newMonthKey;
                        this.selectedDate = null;
                        this.emitMonthChange();
                    },

                    onMonthInputChange() {
                        this.selectedDate = null;
                        this.emitMonthChange();
                    },

                    changeMonth(delta) {
                        const { year, monthIndex } = this.activeMonthParts;
                        const target = new Date(year, monthIndex + delta, 1);
                        this.monthKey = `${target.getFullYear()}-${pad(target.getMonth() + 1)}`;
                        this.selectedDate = null;
                        this.emitMonthChange();
                    },

                    goToCurrentMonth() {
                        this.monthKey = defaultMonthKey;
                        this.selectedDate = null;
                        this.emitMonthChange();
                    },

                    clearSelectedDate() {
                        this.selectedDate = null;
                        this.$dispatch('calendar-date-selected', {
                            widgetId: this.widgetId,
                            date: null,
                            monthKey: this.monthKey,
                            mark: null,
                        });
                    },

                    selectDay(cell) {
                        if (!cell.inMonth) return;
                        this.selectedDate = this.selectedDate === cell.iso ? null : cell.iso;
                        this.$dispatch('calendar-date-selected', {
                            widgetId: this.widgetId,
                            date: this.selectedDate,
                            monthKey: this.monthKey,
                            count: cell.count,
                            label: cell.label,
                            color: cell.color,
                            items: cell.items,
                        });
                    },

                    emitMonthChange() {
                        this.$dispatch('calendar-month-changed', {
                            widgetId: this.widgetId,
                            monthKey: this.monthKey,
                        });
                    },

                    get calendarCells() {
                        const { year, monthIndex } = this.activeMonthParts;
                        const firstDay = new Date(year, monthIndex, 1);
                        const lastDay = new Date(year, monthIndex + 1, 0);
                        const startWeekday = firstDay.getDay();
                        const totalDays = lastDay.getDate();

                        const cells = [];
                        for (let i = 0; i < startWeekday; i++) {
                            cells.push({
                                key: `pad-${i}`,
                                day: '',
                                iso: '',
                                inMonth: false,
                                count: 0,
                                label: '',
                                color: 'amber',
                                items: null,
                            });
                        }
                        for (let d = 1; d <= totalDays; d++) {
                            const iso = `${year}-${pad(monthIndex + 1)}-${pad(d)}`;
                            const meta = this.normalizeMark(this.marks?.[iso]);

                            cells.push({
                                key: iso,
                                day: d,
                                iso,
                                inMonth: true,
                                count: meta.count,
                                label: meta.label,
                                color: meta.color,
                                items: meta.items,
                            });
                        }
                        return cells;
                    },
                };
            });
        });
    </script>
    @endpush
@endonce