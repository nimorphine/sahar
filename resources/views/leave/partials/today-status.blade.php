{{-- Today's Status Widget Partial --}}
{{-- Variables: $todayRemote (Collection), $todayLeave (Collection) --}}

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    {{-- Remote Workers Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2 mb-4">
            <span class="text-2xl">🏠</span>
            <div>
                <h3 class="font-bold text-gray-900 text-sm">دورکارهای امروز</h3>
                <p class="text-xs text-gray-500">{{ $todayRemote->count() }} نفر</p>
            </div>
        </div>

        @if($todayRemote->isEmpty())
            <p class="text-sm text-gray-400 text-center py-4">کسی امروز دورکار نیست</p>
        @else
            <div class="space-y-2">
                @foreach($todayRemote as $request)
                    <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-blue-50 transition-colors">
                        <div class="h-9 w-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm shrink-0">
                            {{ $request->user->initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $request->user->name }}</p>
                            @if($request->note)
                                <p class="text-xs text-gray-500 truncate">{{ $request->note }}</p>
                            @endif
                        </div>
                        <span class="me-auto shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                            دورکاری
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- On Leave Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2 mb-4">
            <span class="text-2xl text-[#6495ED]" style="color: royalblue;">🏖</span>
            <div>
                <h3 class="font-bold text-gray-900 text-sm">مرخصی‌های امروز</h3>
                <p class="text-xs text-gray-500">{{ $todayLeave->count() }} نفر</p>
            </div>
        </div>

        @if($todayLeave->isEmpty())
            <p class="text-sm text-gray-400 text-center py-4">کسی امروز مرخصی ندارد</p>
        @else
            <div class="space-y-2">
                @foreach($todayLeave as $request)
                    @php
                        $badgeColors = [
                            'daily_leave' => 'bg-amber-100 text-amber-700',
                            'hourly_leave' => 'bg-purple-100 text-purple-700',
                            'sick_leave' => 'bg-teal-100 text-teal-700',
                        ];
                        $avatarColors = [
                            'daily_leave' => 'bg-amber-100 text-amber-700',
                            'hourly_leave' => 'bg-purple-100 text-purple-700',
                            'sick_leave' => 'bg-teal-100 text-teal-700',
                        ];
                        $badgeColor = $badgeColors[$request->type] ?? 'bg-gray-100 text-gray-700';
                        $avatarColor = $avatarColors[$request->type] ?? 'bg-gray-100 text-gray-700';
                    @endphp
                    <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-gray-50 transition-colors">
                        <div class="h-9 w-9 rounded-full {{ $avatarColor }} flex items-center justify-center font-bold text-sm shrink-0">
                            {{ $request->user->initials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $request->user->name }}</p>
                            @if($request->type === 'hourly_leave' && $request->start_time)
                                <p class="text-xs text-gray-500">
                                    {{ substr($request->start_time, 0, 5) }} تا {{ substr($request->end_time, 0, 5) }}
                                </p>
                            @elseif($request->note)
                                <p class="text-xs text-gray-500 truncate">{{ $request->note }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badgeColor }}">
                            {{ $request->type_label }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
