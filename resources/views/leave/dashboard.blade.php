<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>داشبورد | {{ config('app.name') }}</title>

    {{-- Vazirmatn Font --}}
    <link rel="icon" href="data:,">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">


    {{-- Jalali Datepicker CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">

    {{-- Project CSS via Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { font-family: 'Vazirmatn', sans-serif !important; }

        /* FullCalendar RTL overrides */
        .fc { direction: rtl; text-align: right; }
        .fc .fc-toolbar { direction: rtl; }
        .fc .fc-toolbar-title { font-size: 1rem; font-weight: 700; color: #111827; }
        .fc .fc-button { font-family: 'Vazirmatn', sans-serif !important; font-size: 0.8rem; }
        .fc .fc-button-primary { background-color: #3B82F6; border-color: #3B82F6; }
        .fc .fc-button-primary:hover { background-color: #2563EB; border-color: #2563EB; }
        .fc .fc-button-primary:not(:disabled).fc-button-active { background-color: #1D4ED8; border-color: #1D4ED8; }
        .fc .fc-daygrid-day-number { font-size: 0.8rem; color: #6B7280; }
        .fc .fc-col-header-cell-cushion { font-size: 0.8rem; font-weight: 600; color: #374151; }
        .fc .fc-event { border-radius: 6px; font-size: 0.75rem; padding: 1px 4px; border: none; cursor: pointer; }
        .fc .fc-event-pending { opacity: 0.6; border: 2px dashed currentColor !important; background: transparent !important; }
        .fc-event-pending .fc-event-title { color: #374151 !important; }
        .fc .fc-day-today { background-color: #EFF6FF !important; }
        .fc .fc-day-past { background-color: #F3F4F6 !important; opacity: 0.7; }
        .fc .fc-daygrid-day-frame { min-height: 80px; }
        .fc-event-rejected {opacity: 0.55 !important; text-decoration: line-through !important;}

        /* Datepicker override for RTL */
        .datepicker-plot-area { direction: rtl; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 3px; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" dir="rtl">

    @include('leave.partials.navigation')

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-transition
                 x-init="setTimeout(() => show = false, 4000)"
                 class="flex items-center gap-3 bg-green-50 border border-green-200 rounded-xl px-4 py-3 text-green-800 ">
                <svg class="h-5 w-5 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-sm font-medium flex-1">{{ session('success') }}</span>
                <button @click="show = false" class="ms-auto shrink-0 text-green-400 hover:text-green-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="flex items-start gap-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-red-800">
                <svg class="h-5 w-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-sm">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ==================== SECTION 1: TODAY'S STATUS ==================== --}}
        <section>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">وضعیت امروز</h2>
                    <p class="text-sm text-gray-500 mt-0.5">
                        {{ (new \IntlDateFormatter('fa_IR@calendar=persian', \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, 'Asia/Tehran', \IntlDateFormatter::TRADITIONAL, 'EEEE، d MMMM y'))->format(now()) }}
                    </p>
                </div>

                {{-- CTA Button (opens modal) --}}
                @include('leave.partials.submission-modal')
            </div>

            @include('leave.partials.today-status', ['todayRemote' => $todayRemote, 'todayLeave' => $todayLeave])
        </section>

        {{-- ==================== SECTION 2: MANAGER APPROVAL PANEL ==================== --}}
        @include('leave.partials.approval-panel', ['pendingRequests' => $pendingRequests])

        {{-- ==================== SECTION 3: TEAM CALENDAR ==================== --}}
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center gap-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900">تقویم حضور</h2>
                    <p class="text-xs text-gray-500 mt-0.5">برای ثبت وضعیت حضور روی یک روز کلیک کنید</p>
                </div>

                {{-- Filter Bar --}}
                <div class="sm:me-auto flex items-center gap-1 bg-gray-100 rounded-xl p-0" x-data="{ filter: 'all' }">
                    <!-- <button @click="filter = 'all'; window.teamCalendar && window.teamCalendar.refetchEvents()"
                            :class="filter === 'all' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all"
                            x-on:click="document.getElementById('calendarFilter').value = 'all'">
                        همه تیم
                    </button>
                    <button @click="filter = 'department'; window.teamCalendar && window.teamCalendar.refetchEvents()"
                            :class="filter === 'department' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all"
                            x-on:click="document.getElementById('calendarFilter').value = 'department'">
                        تیم من
                    </button>
                    <button @click="filter = 'mine'; window.teamCalendar && window.teamCalendar.refetchEvents()"
                            :class="filter === 'mine' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all"
                            x-on:click="document.getElementById('calendarFilter').value = 'mine'">
                        وضعیت‌های من
                    </button> -->
                    <input type="hidden" id="calendarFilter" value="all">
                </div>

                {{-- Legend --}}
                <div class="flex items-center gap-3 text-xs text-gray-500">
                    <span class="flex items-center gap-1">
                        <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span> دورکاری
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> مرخصی روزانه
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-2.5 w-2.5 rounded-full bg-purple-500"></span> ساعتی
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-2.5 w-2.5 rounded-full bg-teal-500"></span> استعلاجی
                    </span>
                </div>
            </div>

            {{-- Jalali Calendar Container --}}
            <div class="p-4 sm:p-6" x-data="jalaliCalendarComponent()">
                {{-- Month Navigation Bar --}}
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-1.5">
                        <button type="button"
                                @click="goToToday()"
                                class="px-3 py-1.5 rounded-xl border border-gray-200 hover:bg-gray-100 active:bg-gray-200 text-gray-700 text-xs font-semibold transition-colors">
                            امروز
                        </button>
                        <button type="button"
                                @click="prevMonth()"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-gray-200 hover:bg-gray-100 active:bg-gray-200 text-gray-700 text-xs font-medium transition-colors"
                                title="ماه قبل">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                            <span>ماه قبل</span>
                        </button>
                        <button type="button"
                                @click="nextMonth()"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-gray-200 hover:bg-gray-100 active:bg-gray-200 text-gray-700 text-xs font-medium transition-colors"
                                title="ماه بعد">
                            <span>ماه بعد</span>
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Current Persian Month & Year --}}
                    <div class="text-base sm:text-lg font-bold text-gray-900" x-text="monthTitle">
                    </div>

                    {{-- Loading Indicator / Spacer --}}
                    <div class="w-24 flex justify-end">
                        <span x-show="loading" class="text-xs text-blue-600 font-medium animate-pulse" style="display: none;">در حال بروزرسانی...</span>
                    </div>
                </div>

                {{-- True Jalali Grid (Saturday to Friday) --}}
                <div class="border border-gray-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                    {{-- 7 Columns Header --}}
                    <div class="grid grid-cols-7 border-b border-gray-200 bg-gray-50/80 text-center text-xs font-bold text-gray-700 py-2.5">
                        <div>شنبه</div>
                        <div>یکشنبه</div>
                        <div>دوشنبه</div>
                        <div>سه‌شنبه</div>
                        <div>چهارشنبه</div>
                        <div class="text-red-500">پنجشنبه</div>
                        <div class="text-red-500">جمعه</div>
                    </div>

                    {{-- Days Grid --}}
                    <div class="grid grid-cols-7 divide-x divide-y divide-gray-100 divide-x-reverse bg-gray-100/30">
                        {{-- Weekday Offset Empty Cells --}}
                        <template x-for="(_, i) in Array.from({ length: firstDayOffset })" :key="'blank-' + i">
                            <div class="bg-gray-50/50 min-h-24 sm:min-h-28 p-1.5"></div>
                        </template>

                        {{-- Month Day Cells --}}
                        <template x-for="day in days" :key="day.jalaliDateStr">
                            <div @click="openDay(day.gregorianDateStr)"
                                 :class="{
                                     'border-2 border-blue-500 bg-blue-50/50 shadow-xs': day.isToday,
                                     'bg-gray-100 opacity-70': day.isPast && !day.isToday,
                                     'bg-white hover:bg-gray-50/80': !day.isPast && !day.isToday
                                 }"
                                 class="min-h-24 sm:min-h-28 p-1.5 sm:p-2 transition-colors cursor-pointer flex flex-col justify-between group">

                                {{-- Day Number --}}
                                <div class="flex items-center justify-between mb-1">
                                    <span :class="day.isToday ? 'bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center font-bold text-xs' : 'text-xs font-semibold text-gray-700 group-hover:text-blue-600'"
                                          x-text="day.dayFa">
                                    </span>
                                </div>

                                {{-- Event Pills --}}
                                <div class="space-y-1 flex-1 flex flex-col justify-start overflow-hidden">
                                    <template x-for="ev in day.events.slice(0, 3)" :key="ev.id || (ev.title + ev.type)">
                                        <div class="text-[11px] leading-tight px-1.5 py-0.5 rounded-md truncate font-medium transition-all"
                                            :class="ev.isRejected ? 'line-through opacity-65' : ''"
                                            :style="ev.isRejected
                                                ? 'background-color: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5;'
                                                : (ev.isPending
                                                    ? 'border: 1.5px dashed ' + (typeColorsHex[ev.type] || '#9CA3AF') + '; color: #374151; background: transparent;'
                                                    : 'background-color: ' + (typeColorsHex[ev.type] || '#3B82F6') + '; color: #ffffff;')"
                                            :title="ev.title + (ev.isRejected ? ' (رد شده)' : '')"
                                            x-text="ev.title">
                                        </div>
                                    </template>

                                    {{-- +X بیشتر Badge --}}
                                    <template x-if="day.events.length > 3">
                                        <div class="text-[10px] text-gray-500 font-semibold px-1 hover:text-blue-600 pt-0.5"
                                             x-text="'+' + toFa(day.events.length - 3) + ' بیشتر'">
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        {{-- Day-Details Modal (Alpine-driven) --}}
        <div x-data="{
                show: false,
                date: '',
                events: [],
                isPast: false,
                typeColors: { remote: 'bg-blue-100 text-blue-800', daily_leave: 'bg-amber-100 text-amber-800', hourly_leave: 'bg-purple-100 text-purple-800', sick_leave: 'bg-teal-100 text-teal-800' },
                openCreate() {
                    this.show = false;
                    window.dispatchEvent(new CustomEvent('open-leave-modal-with-date', { detail: { date: this.date } }));
                }
             }"
             x-on:show-day-detail.window="date = $event.detail.date; events = $event.detail.events; isPast = $event.detail.isPast; show = true"
             x-show="show"
             x-transition.opacity
             @keydown.escape.window="show = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             style="display:none">

            {{-- Backdrop --}}
            <div class="absolute inset-0 bg-black/40" @click="show = false"></div>

            {{-- Panel --}}
            <div class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden" @click.stop>
                {{-- Header --}}
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">وضعیت تیم</h3>
                        <p class="text-xs text-gray-400 mt-0.5" x-text="date"></p>
                    </div>
                    <button @click="show = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Event List --}}
                <div class="divide-y divide-gray-50 max-h-80 overflow-y-auto">
                    <template x-if="events.length === 0">
                        <p class="text-center text-xs text-gray-400 py-8">هیچ وضعیتی برای این روز ثبت نشده</p>
                    </template>
                    <template x-for="ev in events" :key="ev.id || (ev.userName + ev.typeLabel)">
                        <div class="flex items-start justify-between gap-3 px-5 py-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-medium text-gray-900 truncate" x-text="ev.userName"></span>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                          :class="typeColors[ev.type] || 'bg-gray-100 text-gray-700'"
                                          x-text="ev.typeLabel"></span>
                                    <span x-show="ev.isPending" class="inline-flex items-center rounded-full bg-yellow-50 px-2 py-0.5 text-xs text-yellow-700">⏳ در انتظار</span>
                                    <span x-show="ev.isRejected" class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">رد شده</span>
                                </div>
                                <p x-show="ev.startTime || ev.endTime || ev.hours" class="text-xs text-gray-500 mt-0.5">
                                    <span x-show="ev.startTime && ev.endTime" x-text="'از ' + ev.startTime + ' تا ' + ev.endTime"></span>
                                    <span x-show="ev.hours" x-text="(ev.startTime && ev.endTime ? ' (' : '') + ev.hours + ' ساعت' + (ev.startTime && ev.endTime ? ')' : '')"></span>
                                </p>
                                <p x-show="ev.note" class="text-xs text-gray-400 mt-0.5 italic" x-text="ev.note"></p>
                            </div>
                            <div x-show="ev.canModify" class="flex items-center gap-1 shrink-0 pt-0.5">
                                {{-- Edit Button --}}
                                <button type="button"
                                        @click="show = false; window.dispatchEvent(new CustomEvent('open-edit-leave-modal', { detail: ev }))"
                                        title="ویرایش"
                                        class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                {{-- Delete Button / Form --}}
                                <form method="POST" :action="`/leave-requests/${ev.id}`" @submit="if (!confirm('آیا از حذف این مورد مطمئن هستید؟')) { $event.preventDefault(); }">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="حذف"
                                            class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div x-show="!isPast" class="px-5 py-3 border-t border-gray-100 bg-gray-50">
                    <button @click="openCreate()"
                            class="w-full flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        ثبت وضعیت جدید
                    </button>
                </div>
            </div>
        </div>

    </div>


    {{-- Persian Datepicker dependencies --}}
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

    <script>
        // ─── Jalali Calendar Component ─────────────────────────────────
        var typeLabels = {
            'remote': 'دورکاری',
            'daily_leave': 'مرخصی روزانه',
            'hourly_leave': 'مرخصی ساعتی',
            'sick_leave': 'استعلاجی',
        };

        window.currentCalendarEvents = [];

        window.jalaliCalendarComponent = function () {
            return {
                year: 1405,
                month: 9,
                monthNames: [
                    'فروردین', 'اردیبهشت', 'خرداد',
                    'تیر', 'مرداد', 'شهریور',
                    'مهر', 'آبان', 'آذر',
                    'دی', 'بهمن', 'اسفند'
                ],
                typeColorsHex: {
                    'remote': '#3B82F6',
                    'daily_leave': '#F59E0B',
                    'hourly_leave': '#8B5CF6',
                    'sick_leave': '#14B8A6'
                },
                firstDayOffset: 0,
                days: [],
                events: [],
                loading: false,

                get monthTitle() {
                    return this.monthNames[this.month - 1] + ' ' + this.toFa(this.year);
                },

                toFa(num) {
                    return String(num).replace(/\d/g, function (d) {
                        return '۰۱۲۳۴۵۶۷۸۹'[d];
                    });
                },

                init() {
                    var now = new persianDate();
                    this.year = now.year();
                    this.month = now.month();
                    this.renderCalendar();

                    window.jalaliCalendar = this;
                    window.teamCalendar = {
                        refetchEvents: () => { this.fetchEvents(); }
                    };

                    var filterInput = document.getElementById('calendarFilter');
                    if (filterInput) {
                        filterInput.addEventListener('change', () => { this.fetchEvents(); });
                    }
                },

                goToToday() {
                    var now = new persianDate();
                    this.year = now.year();
                    this.month = now.month();
                    this.renderCalendar();
                },

                prevMonth() {
                    if (this.month === 1) {
                        this.year--;
                        this.month = 12;
                    } else {
                        this.month--;
                    }
                    this.renderCalendar();
                },

                nextMonth() {
                    if (this.month === 12) {
                        this.year++;
                        this.month = 1;
                    } else {
                        this.month++;
                    }
                    this.renderCalendar();
                },

                getDaysInMonth(y, m) {
                    if (m <= 6) return 31;
                    if (m <= 11) return 30;
                    try {
                        var pd = new persianDate([y, m, 1]);
                        if (typeof pd.daysInMonth === 'function') {
                            return pd.daysInMonth();
                        }
                    } catch (e) {}
                    try {
                        return new persianDate([y, 1, 1]).isLeapYear() ? 30 : 29;
                    } catch (e) {
                        return 29;
                    }
                },

                getGregorianDate(y, m, d) {
                    var p = new persianDate([y, m, d]);
                    var g = p.toDate();
                    var gy = g.getFullYear();
                    var gm = String(g.getMonth() + 1).padStart(2, '0');
                    var gd = String(g.getDate()).padStart(2, '0');
                    return gy + '-' + gm + '-' + gd;
                },

                renderCalendar() {
                    var totalDays = this.getDaysInMonth(this.year, this.month);
                    var firstDayGDate = new persianDate([this.year, this.month, 1]).toDate();
                    // In JS Date: 0=Sun, 1=Mon, ..., 5=Fri, 6=Sat.
                    // Saturday offset is (getDay() + 1) % 7 -> Saturday = 0, Sunday = 1, ..., Friday = 6
                    this.firstDayOffset = (firstDayGDate.getDay() + 1) % 7;

                    var todayGStr = new Date().toLocaleDateString('en-CA');
                    var nowPd = new persianDate();
                    var curY = nowPd.year();
                    var curM = nowPd.month();
                    var curD = nowPd.date();

                    var daysList = [];
                    for (var d = 1; d <= totalDays; d++) {
                        var gStr = this.getGregorianDate(this.year, this.month, d);
                        var isToday = (this.year === curY && this.month === curM && d === curD);
                        var isPast = gStr < todayGStr;
                        var jalaliStr = this.year + '/' + String(this.month).padStart(2, '0') + '/' + String(d).padStart(2, '0');

                        daysList.push({
                            dayNumber: d,
                            dayFa: this.toFa(d),
                            gregorianDateStr: gStr,
                            jalaliDateStr: jalaliStr,
                            isToday: isToday,
                            isPast: isPast,
                            events: []
                        });
                    }

                    this.days = daysList;
                    this.fetchEvents();
                },

                fetchEvents() {
                    var totalDays = this.days.length;
                    if (totalDays === 0) return;

                    var startGStr = this.days[0].gregorianDateStr;
                    var lastGDate = new Date(this.days[totalDays - 1].gregorianDateStr);
                    lastGDate.setDate(lastGDate.getDate() + 1);
                    var endGStr = lastGDate.toLocaleDateString('en-CA');

                    var filter = 'all';
                    var filterEl = document.getElementById('calendarFilter');
                    if (filterEl && filterEl.value) {
                        filter = filterEl.value;
                    }

                    var url = '{{ route('leave.events') }}?start=' + encodeURIComponent(startGStr) + '&end=' + encodeURIComponent(endGStr) + '&filter=' + encodeURIComponent(filter);

                    this.loading = true;
                    fetch(url)
                        .then(res => res.json())
                        .then(data => {
                            this.loading = false;
                            this.events = data || [];
                            window.currentCalendarEvents = this.events;
                            this.mapEventsToDays();
                        })
                        .catch(err => {
                            this.loading = false;
                            console.error('Failed to load leave events:', err);
                        });
                },

                mapEventsToDays() {
                    this.days.forEach(day => {
                        day.events = this.events.filter(ev => {
                            var start = (ev.start || '').substring(0, 10);
                            var end   = (ev.end || '').substring(0, 10);
                            if (!end || end === start) {
                                return day.gregorianDateStr === start;
                            }
                            if (ev.allDay) {
                                return day.gregorianDateStr >= start && day.gregorianDateStr < end;
                            }
                            return day.gregorianDateStr >= start && day.gregorianDateStr <= end;
                        }).map(ev => {
                            var p = ev.extendedProps || {};
                            return {
                                id: ev.id,
                                title: ev.title || '',
                                type: p.type || '',
                                isPending: p.isPending || false,
                                isRejected: Boolean(p.isRejected || p.status === 'rejected'),
                                status: p.status || 'approved',
                                color: ev.color || ev.backgroundColor
                            };
                        });
                    });
                },

                openDay(gregorianDateStr) {
                    if (typeof window.openDayDetailModal === 'function') {
                        window.openDayDetailModal(gregorianDateStr);
                    }
                }
            };
        };

        function openDayDetailModal(gregorianDateStr) {
            var allEvents = window.currentCalendarEvents || [];
            var dayEvents = allEvents.filter(function (ev) {
                var start = (ev.start || '').substring(0, 10);
                var end   = (ev.end || '').substring(0, 10);
                if (!end || end === start) {
                    return gregorianDateStr === start;
                }
                if (ev.allDay) {
                    return gregorianDateStr >= start && gregorianDateStr < end;
                }
                return gregorianDateStr >= start && gregorianDateStr <= end;
            }).map(function (ev) {
                var p = ev.extendedProps || {};
                return {
                    id:          ev.id || p.id,
                    userId:      p.userId,
                    userName:    p.userName  || '',
                    typeLabel:   p.typeLabel || (typeLabels[p.type] || p.type),
                    type:        p.type      || '',
                    hours:       p.hours     || null,
                    note:        p.note      || '',
                    isPending:   p.isPending || false,
                    isRejected:  p.isRejected ?? (p.status === 'rejected'),
                    status:      p.status || 'approved',
                    canModify:   p.canModify || false,
                    jalaliStart: p.jalaliStart || '',
                    jalaliEnd:   p.jalaliEnd || '',
                    startTime:   p.startTime || '',
                    endTime:     p.endTime || '',
                };
            });

            // Convert to Jalali for display & pre-fill
            var jalaliStr = gregorianToJalali(gregorianDateStr);
            var todayStr = new Date().toLocaleDateString('en-CA');
            var isPast = gregorianDateStr < todayStr;

            window.dispatchEvent(new CustomEvent('show-day-detail', {
                detail: { date: jalaliStr, events: dayEvents, isPast: isPast }
            }));
        }
        window.openDayDetailModal = openDayDetailModal;

        // ─── Gregorian → Jalali conversion (Intl.DateTimeFormat) ───────
        function gregorianToJalali(dateStr) {
            if (!dateStr) return '';
            var parts = String(dateStr).split('T')[0].split('-').map(Number);
            var date = parts.length === 3 ? new Date(parts[0], parts[1] - 1, parts[2]) : new Date(dateStr);
            var formatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            });
            var formattedParts = formatter.formatToParts(date);
            var p2e = function (str) {
                return (str || '').replace(/[۰-۹]/g, function (d) {
                    return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d);
                });
            };
            var y = '', m = '', d = '';
            formattedParts.forEach(function (part) {
                if (part.type === 'year') y = p2e(part.value);
                if (part.type === 'month') m = p2e(part.value).padStart(2, '0');
                if (part.type === 'day') d = p2e(part.value).padStart(2, '0');
            });
            if (y && m && d) {
                return y + '/' + m + '/' + d;
            }
            var persianDigits = '۰۱۲۳۴۵۶۷۸۹';
            return formatter.format(date).replace(/[۰-۹]/g, function (ch) {
                return persianDigits.indexOf(ch);
            }).replace(/[^0-9/]/g, '');
        }

        document.addEventListener('DOMContentLoaded', function () {

            // ─── Jalali Datepicker ─────────────────────────────────────────
            function initDatepicker(inputId, alpineModel) {
                $('#' + inputId).persianDatepicker({
                    format: 'YYYY/MM/DD',
                    autoClose: true,
                    initialValue: false,
                    initialValueType: 'persian',
                    minDate: new persianDate().startOf('day').valueOf(),
                    calendar: { persian: { locale: 'fa' } },
                    onSelect: function (unix) {
                        var pd = new persianDate(unix);
                        var formatted = pd.year() + '/' +
                            String(pd.month()).padStart(2, '0') + '/' +
                            String(pd.date()).padStart(2, '0');
                        formatted = formatted.replace(/[۰-۹]/g, function (d) {
                            return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d);
                        });
                        var input = document.getElementById(inputId);
                        if (input) {
                            if (input._x_model) {
                                input._x_model.set(formatted);
                            }
                            input.value = formatted;
                            input.dispatchEvent(new Event('input'));
                        }
                    }
                });
            }

            // Initialize pickers after a small delay so Alpine has mounted
            setTimeout(function () {
                initDatepicker('modal_start_date', 'startDate');
                initDatepicker('modal_end_date', 'endDate');
            }, 300);

        });
    </script>

</body>
</html>
