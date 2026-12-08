<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>گزارش ماهانه و سالانه | {{ config('app.name') }}</title>

    {{-- Vazirmatn Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    {{-- Project CSS via Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { font-family: 'Vazirmatn', sans-serif !important; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" dir="rtl">

    @include('leave.partials.navigation')

    @php
        $jalaliMonths = [
            1 => 'فروردین',
            2 => 'اردیبهشت',
            3 => 'خرداد',
            4 => 'تیر',
            5 => 'مرداد',
            6 => 'شهریور',
            7 => 'مهر',
            8 => 'آبان',
            9 => 'آذر',
            10 => 'دی',
            11 => 'بهمن',
            12 => 'اسفند',
        ];
        $toFa = fn ($val) => strtr((string) $val, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
        $exportParams = array_filter([
            'mode' => $mode,
            'summary_year' => $summaryYear,
            'summary_month' => $mode === 'monthly' ? $summaryMonth : null,
            'user_id' => $selectedUserId,
            'status' => $status,
            'role' => $roleFilter ?? 'employee',
            'search' => ($search ?? '') !== '' ? $search : null,
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Summary KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-gray-500">مرخصی روزانه</div>
                    <div class="text-lg font-bold text-amber-600 mt-1">{{ $toFa($totals['daily_leave_days']) }} روز</div>
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $toFa($totals['daily_leave_count']) }} مورد</div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-gray-500">مرخصی ساعتی</div>
                    <div class="text-lg font-bold text-violet-600 mt-1">{{ $totals['hourly_leave_duration'] }}</div>
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $toFa($totals['hourly_leave_count']) }} مورد (معادل {{ $toFa($totals['hourly_leave_equivalent_days']) }} روز)</div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-gray-500">استعلاجی</div>
                    <div class="text-lg font-bold text-red-600 mt-1">{{ $toFa($totals['sick_leave_days']) }} روز</div>
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $toFa($totals['sick_leave_count']) }} مورد</div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-gray-500">دورکاری</div>
                    <div class="text-lg font-bold text-blue-600 mt-1">{{ $toFa($totals['remote_days']) }} روز</div>
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $toFa($totals['remote_count']) }} مورد</div>
                </div>
            </div>
        </section>

        {{-- Report Table & Filters --}}
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-base font-bold text-gray-900">گزارش ماهانه و سالانه مرخصی و دورکاری اعضا</h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        بازه: {{ $periodLabel }} — وضعیت: {{ $statusLabels[$status] ?? $status }}
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('leave.summary-report') }}"
                      x-data="{ mode: '{{ $mode }}' }"
                      x-ref="filterForm"
                      class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="mode" :value="mode">

                      {{-- Search Filter --}}
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="جستجوی نام کاربر..."
                           aria-label="جستجوی نام کاربر"
                           class="w-40 rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none">
                    <button type="submit"
                            class="rounded-xl border border-gray-200 bg-white hover:bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors">
                        جستجو
                    </button>

                    {{-- Mode Switcher --}}
                    <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-0.5">
                        <button type="button"
                                @click="mode = 'monthly'; $nextTick(() => $refs.filterForm.submit())"
                                :class="mode === 'monthly' ? 'bg-white text-blue-700 shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                                class="px-3 py-1 rounded-lg text-xs font-medium transition-colors">
                            ماهانه
                        </button>
                        <button type="button"
                                @click="mode = 'yearly'; $nextTick(() => $refs.filterForm.submit())"
                                :class="mode === 'yearly' ? 'bg-white text-blue-700 shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                                class="px-3 py-1 rounded-lg text-xs font-medium transition-colors">
                            سالانه
                        </button>
                    </div>

                    {{-- Jalali Month (Monthly mode only) --}}
                    <select name="summary_month"
                            x-show="mode === 'monthly'"
                            :disabled="mode !== 'monthly'"
                            onchange="this.form.submit()"
                            aria-label="ماه شمسی"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        @foreach($jalaliMonths as $monthNumber => $monthLabel)
                            <option value="{{ $monthNumber }}" @selected((int) $summaryMonth === $monthNumber)>
                                {{ $monthLabel }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Jalali Year --}}
                    <input type="number"
                           name="summary_year"
                           value="{{ $summaryYear }}"
                           min="1300"
                           max="1500"
                           onchange="this.form.submit()"
                           aria-label="سال شمسی"
                           class="w-20 rounded-xl border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-medium text-gray-700 text-center focus:border-blue-500 focus:bg-white focus:outline-none">

                    <!-- {{-- Role Filter --}}
                    <select name="role"
                            onchange="this.form.submit()"
                            aria-label="فیلتر نقش"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        <option value="employee" @selected(($roleFilter ?? 'employee') === 'employee')>فقط کارمندان</option>
                        <option value="all" @selected(($roleFilter ?? 'employee') === 'all')>همه کاربران</option>
                        <option value="manager" @selected(($roleFilter ?? 'employee') === 'manager')>فقط مدیران</option>
                    </select> -->

                    {{-- User Filter --}}
                    <!-- <select name="user_id"
                            onchange="this.form.submit()"
                            aria-label="فیلتر عضو"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        <option value="">همه اعضا</option>
                        @foreach($allUsers as $user)
                            <option value="{{ $user->id }}" @selected((int) $selectedUserId === $user->id)>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select> -->

                    {{-- Status Filter --}}
                    <select name="status"
                            onchange="this.form.submit()"
                            aria-label="فیلتر وضعیت"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        @foreach($statusLabels as $statusKey => $statusText)
                            <option value="{{ $statusKey }}" @selected($status === $statusKey)>
                                {{ $statusText }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Excel Export Button --}}
                    <a href="{{ route('leave.summary-report.export', $exportParams) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-1.5 text-xs font-medium text-white transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        خروجی اکسل
                    </a>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                    <thead class="bg-gray-50/80 text-gray-600 border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 font-semibold">عضو</th>
                            <th class="px-4 py-3 font-semibold text-center">مرخصی روزانه</th>
                            <th class="px-4 py-3 font-semibold text-center">مرخصی ساعتی</th>
                            <th class="px-4 py-3 font-semibold text-center">استعلاجی</th>
                            <th class="px-4 py-3 font-semibold text-center">دورکاری</th>
                            <th class="px-5 py-3 font-semibold text-center">مجموع روزها</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($memberSummary as $row)
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-5 py-3 font-medium text-gray-900 whitespace-nowrap">
                                    {{ $row['user_name'] }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="font-semibold text-amber-700">{{ $toFa($row['daily_leave']['days']) }} روز</span>
                                    <span class="text-[11px] text-gray-400 mr-1">({{ $toFa($row['daily_leave']['count']) }} مورد)</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <div class="font-semibold text-violet-700">{{ $row['hourly_leave']['duration_label'] }}</div>
                                    <div class="text-[11px] text-gray-400">
                                        {{ $toFa($row['hourly_leave']['count']) }} مورد — معادل {{ $toFa($row['hourly_leave']['equivalent_days']) }} روز
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="font-semibold text-red-700">{{ $toFa($row['sick_leave']['days']) }} روز</span>
                                    <span class="text-[11px] text-gray-400 mr-1">({{ $toFa($row['sick_leave']['count']) }} مورد)</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="font-semibold text-blue-700">{{ $toFa($row['remote']['days']) }} روز</span>
                                    <span class="text-[11px] text-gray-400 mr-1">({{ $toFa($row['remote']['count']) }} مورد)</span>
                                </td>
                                <td class="px-5 py-3 text-center font-bold text-gray-800 whitespace-nowrap">
                                    {{ $toFa($row['total_leave_days']) }} روز
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-gray-400">
                                    هیچ اطلاعاتی برای نمایش وجود ندارد.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <!-- @if($memberSummary->count() > 1)
                        <tfoot class="bg-gray-50 border-t border-gray-200 font-semibold text-gray-800">
                            <tr>
                                <td class="px-5 py-3 whitespace-nowrap">جمع کل</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap text-amber-700">
                                    {{ $toFa($totals['daily_leave_days']) }} روز
                                    <span class="text-[11px] text-gray-500 font-normal">({{ $toFa($totals['daily_leave_count']) }})</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap text-violet-700">
                                    {{ $totals['hourly_leave_duration'] }}
                                    <span class="text-[11px] text-gray-500 font-normal">({{ $toFa($totals['hourly_leave_count']) }})</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap text-red-700">
                                    {{ $toFa($totals['sick_leave_days']) }} روز
                                    <span class="text-[11px] text-gray-500 font-normal">({{ $toFa($totals['sick_leave_count']) }})</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap text-blue-700">
                                    {{ $toFa($totals['remote_days']) }} روز
                                    <span class="text-[11px] text-gray-500 font-normal">({{ $toFa($totals['remote_count']) }})</span>
                                </td>
                                <td class="px-5 py-3 text-center whitespace-nowrap">
                                    {{ $toFa($totals['total_leave_days']) }} روز
                                </td>
                            </tr>
                        </tfoot>
                    @endif -->
                </table>
            </div>

            @if($memberSummary->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $memberSummary->withQueryString()->links('components.pagination') }}
                </div>
            @endif
        </section>
    </div>

</body>
</html>
