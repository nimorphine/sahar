<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>مدیریت مانده مرخصی | {{ config('app.name') }}</title>

    <link rel="icon" href="data:,">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { font-family: 'Vazirmatn', sans-serif !important; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" dir="rtl">

    @include('leave.partials.navigation')

    @php
        $formatDays = static function (float|int|string|null $value): string {
            $num = (float) ($value ?? 0);
            $formatted = number_format($num, 2, '.', '');
            return str_contains($formatted, '.') ? rtrim(rtrim($formatted, '0'), '.') : $formatted;
        };
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6"
         x-data="{
            editModalOpen: false,
            editAction: '',
            editUserName: '',
            editTotalDays: 0,
            editUsedDays: 0,
            editLastChecked: '',
            get editRemainingPreview() {
                const total = parseFloat(this.editTotalDays) || 0;
                const used = parseFloat(this.editUsedDays) || 0;
                return (Math.round((total - used) * 100) / 100).toString();
            },
            openEditModal(user) {
                this.editAction = user.updateUrl;
                this.editUserName = user.name;
                this.editTotalDays = user.totalDays;
                this.editUsedDays = user.usedDays;
                this.editLastChecked = user.lastChecked || '';
                this.editModalOpen = true;
            }
         }">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-transition
                 x-init="setTimeout(() => show = false, 5000)"
                 class="flex items-center gap-3 bg-green-50 border border-green-200 rounded-xl px-4 py-3 text-green-800">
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

        @if(session('info'))
            <div x-data="{ show: true }"
                 x-show="show"
                 x-transition
                 x-init="setTimeout(() => show = false, 5000)"
                 class="flex items-center gap-3 bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 text-blue-800">
                <svg class="h-5 w-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-sm font-medium flex-1">{{ session('info') }}</span>
                <button @click="show = false" class="ms-auto shrink-0 text-blue-400 hover:text-blue-600">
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

        {{-- Header & Monthly Check-up Action --}}
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-xl font-bold text-gray-900">مدیریت مانده مرخصی کاربران</h1>
                        <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            <span class="text-right ml-0.5">ماه جاری</span>
                            <span class="text-left">{{ $currentJalaliMonth }}</span>
                        </span>
                    </div>
                    <p class="text-sm text-gray-500 mt-1">
                        مشاهده و ویرایش دستی مانده مرخصی کاربران و اعمال شارژ ماهانه (۲.۵ روز برای هر کاربر)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('leave.balances.index') }}" class="flex items-center gap-2">
                        <input type="text"
                               name="search"
                               value="{{ $search ?? '' }}"
                               placeholder="جستجوی نام کاربر..."
                               aria-label="جستجوی نام کاربر"
                               class="w-44 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none">
                        <button type="submit"
                                class="rounded-xl border border-gray-200 bg-white hover:bg-gray-50 px-3 py-2 text-xs font-medium text-gray-700 transition-colors">
                            جستجو
                        </button>
                    </form>

                    <!-- <form method="GET" action="{{ route('leave.balances.index') }}" class="flex items-center gap-2">
                        <label for="role_filter" class="text-xs font-medium text-gray-600">فیلتر نقش:</label>
                        <select id="role_filter"
                                name="role"
                                onchange="this.form.submit()"
                                class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-medium text-gray-700 focus:border-blue-500 focus:bg-white focus:outline-none">
                            <option value="employee" @selected(($roleFilter ?? 'employee') === 'employee')>فقط کارمندان</option>
                            <option value="all" @selected(($roleFilter ?? 'employee') === 'all')>همه کاربران</option>
                            <option value="manager" @selected(($roleFilter ?? 'employee') === 'manager')>فقط مدیران</option>
                        </select>
                    </form> -->

                    <form method="POST" action="{{ route('leave.balances.monthly-check') }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-semibold px-5 py-2.5 shadow-sm transition-colors">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            چک‌آپ ماهانه
                        </button>
                    </form>
                </div>
            </div>
        </section>

        {{-- Users Leave Balances Table --}}
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/80">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 text-right">نام کاربر</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 texc-center">مرخصی‌های مجموع</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 texc-center">مرخصی‌های استفاده‌شده</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 texc-center">مرخصی‌های باقی‌مانده</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 texc-center">آخرین بررسی ماهانه</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-bold text-gray-600 text-center">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($users as $user)
                            @php
                                $balance = $user->leaveBalance;
                                $totalDays = (float) ($balance?->total_days ?? 0);
                                $usedDays = (float) ($balance?->used_days ?? 0);
                                $remainingDays = (float) ($balance?->remaining_days ?? 0);
                                $lastChecked = $balance?->last_checked;
                                $isCurrentMonthChecked = $lastChecked === $currentJalaliMonth;
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-xs shrink-0">
                                            {{ $user->initials }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $user->name }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ $user->isManager() ? 'مدیر' : ($user->department ?? 'کارمند') }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800 text-center">
                                    {{ $formatDays($totalDays) }} <span class="text-xs font-normal text-gray-500">روز</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-amber-700 text-center">
                                    {{ $formatDays($usedDays) }} <span class="text-xs font-normal text-gray-500">روز</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold
                                        {{ $remainingDays > 0 ? 'bg-green-50 text-green-700' : ($remainingDays < 0 ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-700') }}">
                                        {{ $formatDays($remainingDays) }} روز
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    @if($lastChecked)
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium
                                            {{ $isCurrentMonthChecked ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-700' }}">
                                            {{ $lastChecked }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">ثبت نشده</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <button type="button"
                                            @click="openEditModal({
                                                name: @js($user->name),
                                                totalDays: {{ $totalDays }},
                                                usedDays: {{ $usedDays }},
                                                lastChecked: @js($lastChecked ?? ''),
                                                updateUrl: @js(route('leave.balances.update', $user))
                                            })"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors">
                                        <svg class="h-3.5 w-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        ویرایش دستی
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-400">
                                    هیچ کاربری یافت نشد.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                 <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $users->withQueryString()->links('components.pagination') }}
                </div>
            @endif
        </section>

        {{-- Manual Edit Modal --}}
        <div x-show="editModalOpen"
             x-transition.opacity
             @keydown.escape.window="editModalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             style="display: none;">
            <div class="absolute inset-0 bg-black/40" @click="editModalOpen = false"></div>

            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden" @click.stop>
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">ویرایش دستی مانده مرخصی</h3>
                        <p class="text-xs text-gray-500 mt-0.5" x-text="editUserName"></p>
                    </div>
                    <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit_total_days" class="block text-sm font-medium text-gray-700 mb-1">
                            مرخصی‌های مجموع (روز)
                        </label>
                        <input id="edit_total_days"
                               name="total_days"
                               type="number"
                               step="0.01"
                               min="0"
                               required
                               x-model="editTotalDays"
                               class="w-full rounded-xl border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="edit_used_days" class="block text-sm font-medium text-gray-700 mb-1">
                            مرخصی‌های استفاده‌شده (روز)
                        </label>
                        <input id="edit_used_days"
                               name="used_days"
                               type="number"
                               step="0.01"
                               min="0"
                               required
                               x-model="editUsedDays"
                               class="w-full rounded-xl border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div class="rounded-xl bg-gray-50 border border-gray-200 px-4 py-3 flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-600">مرخصی‌های باقی‌مانده (محاسبه خودکار):</span>
                        <span class="text-sm font-bold text-gray-900" x-text="editRemainingPreview + ' روز'"></span>
                    </div>

                    <div>
                        <label for="edit_last_checked" class="block text-sm font-medium text-gray-700 mb-1">
                            آخرین بررسی ماهانه (فرمت YYYY-MM)
                        </label>
                        <input id="edit_last_checked"
                               name="last_checked"
                               type="text"
                               placeholder="مثلاً 1405-09"
                               dir="ltr"
                               x-model="editLastChecked"
                               class="w-full rounded-xl border-gray-300 text-sm text-left focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button"
                                @click="editModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            انصراف
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                            ذخیره تغییرات
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</body>
</html>
