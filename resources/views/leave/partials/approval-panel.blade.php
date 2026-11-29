{{-- Manager Approval Panel Partial --}}
{{-- Variables: $pendingRequests (Collection) --}}

@if(auth()->user()->isManager() && $pendingRequests->isNotEmpty())
<div class="bg-white rounded-2xl shadow-sm border border-amber-200 overflow-hidden">
    <div class="px-6 py-4 bg-amber-50 border-b border-amber-100 flex items-center gap-3">
        <div class="h-8 w-8 rounded-lg bg-amber-100 flex items-center justify-center">
            <svg class="h-4 w-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <div>
            <h3 class="font-bold text-amber-900 text-sm">درخواست‌های در انتظار تایید</h3>
            <p class="text-xs text-amber-700">{{ $pendingRequests->count() }} درخواست منتظر تصمیم شما است</p>
        </div>
    </div>

    <div class="divide-y divide-gray-100">
        @foreach($pendingRequests as $request)
            @php
                $typeColors = [
                    'daily_leave' => 'bg-amber-100 text-amber-700',
                    'hourly_leave' => 'bg-purple-100 text-purple-700',
                    'sick_leave' => 'bg-teal-100 text-teal-700',
                    'remote' => 'bg-blue-100 text-blue-700',
                ];
                $badgeColor = $typeColors[$request->type] ?? 'bg-gray-100 text-gray-700';
            @endphp
            <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center gap-4">
                {{-- User & Info --}}
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center font-bold text-gray-700 shrink-0">
                        {{ $request->user->initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-gray-900 text-sm">{{ $request->user->name }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badgeColor }}">
                                {{ $request->type_label }}
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            @if($request->start_date->equalTo($request->end_date))
                                {{ app(\App\Http\Controllers\LeaveRequestController::class)->toJalaliString($request->start_date->format('Y/m/d')) }}
                            @else
                                {{ app(\App\Http\Controllers\LeaveRequestController::class)->toJalaliString($request->start_date->format('Y/m/d')) }} تا {{ app(\App\Http\Controllers\LeaveRequestController::class)->toJalaliString($request->end_date->format('Y/m/d')) }}
                            @endif
                            @if($request->type === 'hourly_leave' && $request->start_time)
                                · {{ substr($request->start_time, 0, 5) }} تا {{ substr($request->end_time, 0, 5) }}
                            @endif
                            @if($request->note)
                                · {{ $request->note }}
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('leave.approve', $request) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-50 hover:bg-green-100 text-green-700 font-semibold rounded-lg text-sm transition-colors border border-green-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            تایید
                        </button>
                    </form>
                    <form method="POST" action="{{ route('leave.reject', $request) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-50 hover:bg-red-100 text-red-700 font-semibold rounded-lg text-sm transition-colors border border-red-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            رد
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
