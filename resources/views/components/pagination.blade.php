@if ($paginator->hasPages())
    <nav dir="rtl" role="navigation" aria-label="صفحه‌بندی" class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4">
        {{-- نمایش بازه نتایج --}}
        <p class="text-xs text-zinc-400">
            نمایش
            <span class="font-semibold">{{ $paginator->firstItem() }}</span>
            تا
            <span class="font-semibold">{{ $paginator->lastItem() }}</span>
            از
            <span class="font-semibold">{{ $paginator->total() }}</span>
            رکورد
        </p>

        {{-- دکمه‌های صفحات --}}
        <div class="inline-flex items-center gap-1 rounded-xl bg-zinc-800/90 p-1.5 border border-zinc-700/80 shadow-sm">
            {{-- صفحه قبلی --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 cursor-not-allowed select-none">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>قبلی</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 hover:text-white transition">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>قبلی</span>
                </a>
            @endif

            {{-- شماره صفحات --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 py-1.5 text-xs text-zinc-400 select-none">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2.5 rounded-lg bg-zinc-200 text-xs font-bold text-zinc-900 shadow-sm">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2.5 rounded-lg text-xs font-medium text-zinc-300 hover:bg-zinc-700 hover:text-white transition">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- صفحه بعدی --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-200 hover:bg-zinc-700 hover:text-white transition">
                    <span>بعدی</span>
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @else
                <span class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 cursor-not-allowed select-none">
                    <span>بعدی</span>
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif