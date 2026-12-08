<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>گزارش ساعتی | {{ config('app.name') }}</title>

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
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-base font-bold text-gray-900">گزارش مرخصی ساعتی ماهانه</h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ $jalaliMonths[(int) $summaryMonth] ?? '' }} {{ $toFa($summaryYear) }} — سقف مجاز ماهانه: {{ $toFa($monthlyCapHours) }} ساعت
                    </p>
                </div>

                <form method="GET" action="{{ route('leave.hourly-report') }}" class="flex flex-wrap items-center gap-2">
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

                    <!-- <select name="role"
                            onchange="this.form.submit()"
                            aria-label="فیلتر نقش"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        <option value="employee" @selected(($roleFilter ?? 'employee') === 'employee')>فقط کارمندان</option>
                        <option value="all" @selected(($roleFilter ?? 'employee') === 'all')>همه کاربران</option>
                        <option value="manager" @selected(($roleFilter ?? 'employee') === 'manager')>فقط مدیران</option>
                    </select> -->

                    <select name="summary_month"
                            onchange="this.form.submit()"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        @foreach($jalaliMonths as $monthNumber => $monthLabel)
                            <option value="{{ $monthNumber }}" @selected((int) $summaryMonth === $monthNumber)>
                                {{ $monthLabel }}
                            </option>
                        @endforeach
                    </select>

                    <input type="number"
                           name="summary_year"
                           value="{{ $summaryYear }}"
                           min="1300"
                           max="1500"
                           onchange="this.form.submit()"
                           aria-label="سال شمسی"
                           class="w-20 rounded-xl border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-medium text-gray-700 text-center focus:border-blue-500 focus:bg-white focus:outline-none">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                    <thead class="bg-gray-50/80 text-gray-600 border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 font-semibold">همکار</th>
                            <th class="px-4 py-3 font-semibold text-center">دفعات</th>
                            <th class="px-4 py-3 font-semibold text-center">مجموع ساعت</th>
                            <th class="px-4 py-3 font-semibold text-center">معادل روز (۸ ساعته)</th>
                            <th class="px-5 py-3 font-semibold min-w-52 text-center">وضعیت سقف ماهانه (۸ ساعت)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($hourlySummary as $row)
                            @php
                                $pct = (float) $row['percentage'];
                                $barWidth = min($pct, 100);
                                $barColor = $pct > 100
                                    ? 'bg-red-500'
                                    : ($pct >= 75 ? 'bg-amber-500' : 'bg-blue-500');
                            @endphp
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-5 py-3 font-medium text-gray-900 whitespace-nowrap">
                                    {{ $row['user_name'] }}
                                </td>
                                <td class="px-4 py-3 text-center text-gray-600 whitespace-nowrap">
                                    {{ $toFa($row['count']) }}
                                </td>
                                <td class="px-4 py-3 font-medium text-center text-gray-800 whitespace-nowrap">
                                    {{ $row['duration_label'] }}
                                </td>
                                <td class="px-4 py-3 text-center text-gray-600 whitespace-nowrap">
                                    {{ $toFa($row['equivalent_days']) }} روز
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-[11px] font-semibold {{ $pct > 100 ? 'text-red-600' : ($pct >= 75 ? 'text-amber-600' : 'text-gray-600') }}">
                                            {{ $toFa($pct) }}٪
                                        </span>
                                        @if($pct > 100)
                                            <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700 border border-red-200">
                                                بیش از سقف مجاز
                                            </span>
                                        @endif
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                                        <div class="{{ $barColor }} h-2 rounded-full transition-all"
                                             style="width: {{ $barWidth }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-gray-400">
                                    هیچ اطلاعاتی برای نمایش وجود ندارد.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($hourlySummary->hasPages())
                 <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $hourlySummary->withQueryString()->links('components.pagination') }}
                </div>
            @endif
        </section>
    </div>

</body>
</html>
