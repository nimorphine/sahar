<nav x-data="{ open: false, profileOpen: false }" class="bg-white border-b border-gray-200 shadow-sm" dir="rtl">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            {{-- Logo & Nav Links --}}
            <div class="flex items-center gap-6">
                <a href="{{ route('leave.dashboard') }}" class="flex items-center gap-2 text-blue-600 font-bold text-lg">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>سحر</span>
                </a>

                <div class="hidden sm:flex items-center gap-1">
                    <a href="{{ route('leave.dashboard') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('leave.dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        داشبورد
                    </a>
                    @if(auth()->user()->isManager())
                        <a href="{{ route('users.index') }}"
                           class="px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            مدیریت کاربران
                        </a>
                        <a href="{{ route('leave.summary-report') }}"
                           class="px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('leave.summary-report') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            مجموع مرخصی‌ها
                        </a>
                        <a href="{{ route('leave.hourly-report') }}"
                           class="px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('leave.hourly-report') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            مرخصی‌های ساعتی
                        </a>
                        <a href="{{ route('leave.balances.index') }}"
                           class="px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('leave.balances.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            مانده مرخصی‌ها
                        </a>
                    @endif
                    <!-- <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition-colors">
                        خانه
                    </a> -->
                </div>
            </div>

            {{-- User Menu --}}
            <div class="hidden sm:flex items-center">
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open"
                            class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-100 transition-colors">
                        <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm">
                            {{ auth()->user()->initials }}
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-medium text-gray-800">{{ auth()->user()->name }}</div>
                            @if(auth()->user()->isManager())
                                <div class="text-xs text-blue-600">مدیر</div>
                            @else
                                <div class="text-xs text-gray-500">{{ auth()->user()->department ?? 'کارمند' }}</div>
                            @endif
                        </div>
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" @click.away="open = false"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute left-0 mt-2 w-48 rounded-xl bg-white shadow-lg ring-1 ring-black/5 z-50 py-1"
                         style="display: none;">
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            پروفایل
                        </a>
                        <div class="border-t border-gray-100 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                خروج
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Mobile Hamburger --}}
            <div class="flex items-center sm:hidden">
                <button @click="open = !open"
                        class="p-2 rounded-lg text-gray-400 hover:bg-gray-100">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': !open}" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path :class="{'hidden': !open, 'inline-flex': open}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Menu --}}
    <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden border-t border-gray-200 bg-white">
        <div class="p-4 space-y-1">
            <a href="{{ route('leave.dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('leave.dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">داشبورد</a>
            @if(auth()->user()->role === 'manager')
                <a href="{{ route('leave.hourly-report') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('leave.hourly-report') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">گزارش ساعتی</a>
                <a href="{{ route('leave.summary-report') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('leave.summary-report') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">گزارش ماهانه و سالانه</a>
            @endif
            @if(auth()->user()->isManager())
                <a href="{{ route('leave.balances.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('leave.balances.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">مانده مرخصی</a>
                <a href="{{ route('users.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('users.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">مدیریت کاربران</a>
            @endif
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100">خانه</a>
        </div>
        <div class="p-4 border-t border-gray-200">
            <div class="text-sm font-medium text-gray-800">{{ auth()->user()->name }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="text-sm text-red-600">خروج از سیستم</button>
            </form>
        </div>
    </div>
</nav>
