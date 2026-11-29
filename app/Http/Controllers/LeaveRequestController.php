<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeaveRequestRequest;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    /**
     * Display dashboard with today's status and calendar.
     */
    public function index(Request $request): View
    {
        $todayApproved = LeaveRequest::with('user')
            ->approved()
            ->today()
            ->get();

        $todayRemote = $todayApproved->where('type', 'remote');
        $todayLeave = $todayApproved->whereIn('type', ['daily_leave', 'hourly_leave', 'sick_leave']);

        $pendingRequests = collect();
        if (auth()->user()->isManager()) {
            $pendingRequests = LeaveRequest::with('user')
                ->pending()
                ->latest()
                ->get();
        }

        $users = auth()->user()->role === 'manager'
            ? User::select('id', 'name')->orderBy('name')->get()
            : collect();

        return view('leave.dashboard', compact('todayRemote', 'todayLeave', 'pendingRequests', 'users'));
    }

    /**
     * Display monthly hourly leave summary report for managers.
     */
    public function hourlyReport(Request $request): View
    {
        abort_unless(auth()->user()->role === 'manager', 403);

        [$currentJalaliYear, $currentJalaliMonth] = array_map('intval', explode('/', $this->toJalaliString(Carbon::today())));

        $summaryYear = (int) ($request->input('summary_year') ?: $currentJalaliYear);
        if ($summaryYear < 1300 || $summaryYear > 1500) {
            $summaryYear = $currentJalaliYear;
        }

        $summaryMonth = (int) ($request->input('summary_month') ?: $currentJalaliMonth);
        if ($summaryMonth < 1 || $summaryMonth > 12) {
            $summaryMonth = $currentJalaliMonth;
        }

        $monthStart = $this->jalaliToGregorian(sprintf('%04d/%02d/01', $summaryYear, $summaryMonth));
        if ($summaryMonth <= 6) {
            $daysInMonth = 31;
        } elseif ($summaryMonth <= 11) {
            $daysInMonth = 30;
        } else {
            $esfand30 = $this->jalaliToGregorian(sprintf('%04d/12/30', $summaryYear));
            $daysInMonth = $this->toJalaliString($esfand30) === sprintf('%04d/12/30', $summaryYear) ? 30 : 29;
        }
        $monthEnd = $this->jalaliToGregorian(sprintf('%04d/%02d/%02d', $summaryYear, $summaryMonth, $daysInMonth));

        $monthlyCapHours = 8;
        $capMinutes = $monthlyCapHours * 60;

        $users = User::select('id', 'name')->orderBy('name')->get();

        $hourlyRequestsByUser = LeaveRequest::query()
            ->where('type', 'hourly_leave')
            ->where('status', 'approved')
            ->whereBetween('start_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['user_id', 'start_time', 'end_time'])
            ->groupBy('user_id');

        $hourlySummary = $users->map(function (User $user) use ($hourlyRequestsByUser, $capMinutes): array {
            $requests = $hourlyRequestsByUser->get($user->id, collect());

            $totalMinutes = $requests->sum(function (LeaveRequest $item): int {
                if (! $item->start_time || ! $item->end_time) {
                    return 0;
                }

                return max(0, (int) Carbon::parse($item->start_time)->diffInMinutes(Carbon::parse($item->end_time), false));
            });

            $equivalentDays = round($totalMinutes / 480, 1);
            $percentage = $capMinutes > 0 ? round(($totalMinutes / $capMinutes) * 100, 1) : 0.0;

            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'count' => $requests->count(),
                'total_minutes' => $totalMinutes,
                'duration_label' => $this->formatPersianDuration($totalMinutes),
                'equivalent_days' => $equivalentDays,
                'percentage' => $percentage,
            ];
        })
            ->sortByDesc('total_minutes')
            ->values();

        return view('leave.hourly-report', compact(
            'hourlySummary',
            'summaryYear',
            'summaryMonth',
            'monthlyCapHours'
        ));
    }

    /**
     * Store a new leave request.
     */
    public function store(StoreLeaveRequestRequest $request): RedirectResponse
    {
        $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated = $request->validated();

        $startDate = $this->jalaliToGregorian($validated['jalali_start_date']);
        $endDate = $this->jalaliToGregorian($validated['jalali_end_date']);

        if ($startDate->copy()->startOfDay()->lt(Carbon::today())) {
            throw ValidationException::withMessages([
                'jalali_start_date' => ['تاریخ شروع نمیتواند قبل از امروز باشد'],
            ]);
        }

        $targetUserId = (auth()->user()->role === 'manager' && $request->filled('user_id')) ? $request->integer('user_id') : auth()->id();

        $overlapExists = LeaveRequest::where('user_id', $targetUserId)
            ->where('status', '!=', 'rejected')
            ->where('start_date', '<=', $endDate->toDateString())
            ->where('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'jalali_start_date' => ['شما برای این بازه زمانی قبلاً درخواست داده‌اید'],
            ]);
        }

        $status = 'pending';

        $approvedBy = $validated['type'] === 'remote' ? auth()->id() : null;
        $approvedAt = $validated['type'] === 'remote' ? now() : null;

        LeaveRequest::create([
            'user_id' => $targetUserId,
            'type' => $validated['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'note' => $validated['note'] ?? null,
            'status' => $status,
            'approved_by' => $approvedBy,
            'approved_at' => $approvedAt,
        ]);

        $message = $validated['type'] === 'remote'
            ? 'درخواست دورکاری با موفقیت ثبت و تایید شد.'
            : 'درخواست مرخصی با موفقیت ثبت شد و در انتظار تایید مدیر می‌باشد.';

        return redirect()->route('leave.dashboard')->with('success', $message);
    }

    /**
     * Update an existing leave request.
     */
    /**
     * Update an existing leave request.
     */
    public function update(StoreLeaveRequestRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        // 1. اصلاح start_date به جای start_at
        abort_unless(($leaveRequest->user_id === auth()->id() || auth()->user()->role === 'manager') && Carbon::parse($leaveRequest->start_date)->startOfDay()->gte(Carbon::today()), 403);

        // 2. اعتبارسنجی user_id ارسالی از فرم
        $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated = $request->validated();

        $startDate = $this->jalaliToGregorian($validated['jalali_start_date']);
        $endDate = $this->jalaliToGregorian($validated['jalali_end_date']);

        if ($startDate->copy()->startOfDay()->lt(Carbon::today())) {
            throw ValidationException::withMessages([
                'jalali_start_date' => ['تاریخ شروع نمیتواند قبل از امروز باشد'],
            ]);
        }

        // 3. تعیین کاربر هدف: اگر مدیر بود و همکار دیگری انتخاب کرد، همان را بگذار؛ وگرنه صاحب فعلی رکورد بماند
        $targetUserId = (auth()->user()->role === 'manager' && $request->filled('user_id'))
            ? $request->integer('user_id')
            : $leaveRequest->user_id;

        // 4. بررسی تداخل تاریخ برای کاربر هدف (به جز خود همین رکورد)
        $overlapExists = LeaveRequest::where('user_id', $targetUserId)
            ->where('status', '!=', 'rejected')
            ->where('id', '!=', $leaveRequest->id)
            ->where('start_date', '<=', $endDate->toDateString())
            ->where('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'jalali_start_date' => ['شما برای این بازه زمانی قبلاً درخواست داده‌اید'],
            ]);
        }

        $status = 'pending';
        $approvedBy = $validated['type'] === 'remote' ? auth()->id() : null;
        $approvedAt = $validated['type'] === 'remote' ? now() : null;
        $isHourly = $validated['type'] === 'hourly_leave';

        // 5. ذخیره user_id جدید در آپدیت
        $leaveRequest->update([
            'user_id' => $targetUserId,
            'type' => $validated['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $isHourly ? ($validated['start_time'] ?? null) : null,
            'end_time' => $isHourly ? ($validated['end_time'] ?? null) : null,
            'note' => $validated['note'] ?? null,
            'status' => $status,
            'approved_by' => $approvedBy,
            'approved_at' => $approvedAt,
        ]);

        $message = $validated['type'] === 'remote'
            ? 'درخواست دورکاری با موفقیت ویرایش و تایید شد.'
            : 'درخواست مرخصی با موفقیت ویرایش شد و در انتظار تایید مدیر می‌باشد.';

        return redirect()->route('leave.dashboard')->with('success', $message);
    }

    /**
     * Delete an existing leave request.
     */
    public function destroy(LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless(($leaveRequest->user_id === auth()->id() || auth()->user()->role === 'manager') && Carbon::parse($leaveRequest->start_date)->startOfDay()->gte(Carbon::today()), 403);

        $leaveRequest->delete();

        return redirect()->route('leave.dashboard')->with('success', 'درخواست با موفقیت حذف شد.');
    }

    /**
     * Approve a leave request (managers only).
     */
    public function approve(LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('leave.dashboard')->with('success', 'درخواست مرخصی تایید شد.');
    }

    /**
     * Reject a leave request (managers only).
     */
    public function reject(LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);

        $leaveRequest->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('leave.dashboard')->with('success', 'درخواست مرخصی رد شد.');
    }

    /**
     * Return calendar events as JSON for FullCalendar.
     *
     * Queries overlapping leave requests (start_date <= $end and end_date >= $start)
     * and returns FullCalendar-compatible event objects.
     */
    public function events(Request $request): JsonResponse
    {
        $filter = $request->input('filter', 'all');
        $user = auth()->user();

        $startInput = $request->input('start') ?? $request->input('start_at');
        $endInput = $request->input('end') ?? $request->input('end_at');

        $startDate = $this->parseDateInput($startInput);
        $endDate = $this->parseDateInput($endInput);

        $query = LeaveRequest::with('user')
            ->when($endDate, fn ($q) => $q->where('start_date', '<=', $endDate))
            ->when($startDate, fn ($q) => $q->where('end_date', '>=', $startDate));

        if ($filter === 'mine' && $user) {
            $query->forUser($user->id);
        } elseif ($filter === 'department' && $user?->department) {
            $query->forDepartment($user->department);
        }

        $events = $query->get()->map(function (LeaveRequest $leaveRequest) {
            $color = $leaveRequest->type_color;
            $isPending = $leaveRequest->isPending();
            $isRejected = $leaveRequest->status === 'rejected';
            $userName = $leaveRequest->user?->name ?? 'کاربر';

            $title = $userName.' - '.$leaveRequest->type_label;
            if ($leaveRequest->type === 'hourly_leave' && $leaveRequest->start_time) {
                $title .= ' ('.substr($leaveRequest->start_time, 0, 5).' - '.substr($leaveRequest->end_time, 0, 5).')';
            }

            $startDate = Carbon::parse($leaveRequest->start_date);
            $endDate = Carbon::parse($leaveRequest->end_date);

            $hours = null;
            if ($leaveRequest->type === 'hourly_leave' && $leaveRequest->start_time && $leaveRequest->end_time) {
                $diffMinutes = Carbon::parse($leaveRequest->start_time)->diffInMinutes(Carbon::parse($leaveRequest->end_time));
                $hours = $diffMinutes % 60 === 0 ? (int) ($diffMinutes / 60) : round($diffMinutes / 60, 1);
            }

            $isHourly = $leaveRequest->type === 'hourly_leave' && $leaveRequest->start_time;

            if ($isHourly) {
                $start = $startDate->setTimeFromTimeString($leaveRequest->start_time)->format('Y-m-d\TH:i:s');
                $end = $leaveRequest->end_time
                    ? $endDate->setTimeFromTimeString($leaveRequest->end_time)->format('Y-m-d\TH:i:s')
                    : $startDate->copy()->addHour()->format('Y-m-d\TH:i:s');
            } else {
                $start = $startDate->format('Y-m-d');
                // FullCalendar end-date is exclusive for all-day events — add 1 day for correct rendering
                $end = $endDate->copy()->addDay()->format('Y-m-d');
            }

            if ($isRejected) {
                $bgColor = '#EF4444';
            } elseif ($isPending) {
                $bgColor = '#9CA3AF';
            } else {
                $bgColor = $color;
            }

            $startAt = $leaveRequest->start_at ?? $leaveRequest->start_date;
            $canModify = ($leaveRequest->user_id === auth()->id() || auth()->user()?->role === 'manager')
                && \Carbon\Carbon::parse($startAt)->startOfDay()->gte(\Carbon\Carbon::today());

            return [
                'id' => $leaveRequest->id,
                'title' => $title,
                'start' => $start,
                'end' => $end,
                'allDay' => ! $isHourly,
                'color' => $bgColor,
                'backgroundColor' => $bgColor,
                'borderColor' => $color,
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'id' => $leaveRequest->id,
                    'userId' => $leaveRequest->user_id,
                    'userName' => $userName,
                    'type' => $leaveRequest->type,
                    'typeLabel' => $leaveRequest->type_label,
                    'hours' => $hours,
                    'note' => $leaveRequest->note,
                    'isPending' => $isPending,
                    'isRejected' => $isRejected,
                    'status' => $leaveRequest->status,
                    'jalaliStart' => $this->toJalaliString($leaveRequest->start_date),
                    'jalaliEnd' => $this->toJalaliString($leaveRequest->end_date),
                    'startTime' => $leaveRequest->start_time ? substr($leaveRequest->start_time, 0, 5) : null,
                    'endTime' => $leaveRequest->end_time ? substr($leaveRequest->end_time, 0, 5) : null,
                    'canModify' => $canModify,
                ],
                'classNames' => array_values(array_filter([
                    $isPending ? 'fc-event-pending' : null,
                    $isRejected ? 'fc-event-rejected' : null,
                ])),
            ];
        });

        return response()->json($events);
    }

    /**
     * Format a total number of minutes as a Persian duration string.
     */
    private function formatPersianDuration(int $totalMinutes): string
    {
        if ($totalMinutes <= 0) {
            return '۰ ساعت';
        }

        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return $this->toPersianDigits($hours).' ساعت و '.$this->toPersianDigits($minutes).' دقیقه';
        }

        if ($hours > 0) {
            return $this->toPersianDigits($hours).' ساعت';
        }

        return $this->toPersianDigits($minutes).' دقیقه';
    }

    /**
     * Convert Latin digits in a value to Persian digits.
     */
    private function toPersianDigits(string|int|float $value): string
    {
        return strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /**
     * Convert a Gregorian date to Jalali string (YYYY/MM/DD).
     */
    private function toJalaliString(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $this->gregorianToJalali($carbon->year, $carbon->month, $carbon->day);
    }

    /**
     * Algorithm to convert Gregorian date integers (year, month, day) to Jalali string YYYY/MM/DD.
     */
    private function gregorianToJalali(int $gy, int $gm, int $gd): string
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int) (($gy2 + 3) / 4)) - ((int) (($gy2 + 99) / 100)) + ((int) (($gy2 + 399) / 400)) + $gd + $gdm[$gm - 1];
        $jy = -1595 + (33 * ((int) ($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int) ($days / 1461));
        $days %= 1461;

        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + (int) ($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    /**
     * Parse an incoming date string (Jalali YYYY/MM/DD, ISO Gregorian, etc.) into Y-m-d format.
     */
    private function parseDateInput(?string $dateInput): ?string
    {
        if (! $dateInput) {
            return null;
        }

        $dateInput = strtr(trim($dateInput), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (preg_match('/^1[34]\d{2}[\/\-]\d{1,2}[\/\-]\d{1,2}/', $dateInput, $matches)) {
            return $this->jalaliToGregorian($matches[0])->format('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $dateInput, $matches)) {
            return $matches[0];
        }

        try {
            return Carbon::parse(str_replace(' ', '+', $dateInput))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Convert a Jalali date string (YYYY/MM/DD or YYYY-MM-DD) to a Gregorian Carbon date.
     */
    private function jalaliToGregorian(string $jalaliDate): Carbon
    {
        $jalaliDate = strtr(trim($jalaliDate), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        [$jy, $jm, $jd] = array_map('intval', preg_split('~[/\\-]~', $jalaliDate));

        if ($jy > 979) {
            $gy = 1600;
            $jy -= 979;
        } else {
            $gy = 621;
        }

        $days = (365 * $jy) + (((int) ($jy / 33)) * 8) + ((int) ((($jy % 33) + 3) / 4)) + 78 + $jd + (($jm < 7) ? ($jm - 1) * 31 : ((($jm - 7) * 30) + 186));

        $gy += 400 * ((int) ($days / 146097));
        $days %= 146097;

        if ($days > 36524) {
            $gy += 100 * ((int) (--$days / 36524));
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * ((int) ($days / 1461));
        $days %= 1461;

        if ($days > 364) {
            $gy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;

        $sal_a = [0, 31, ((($gy % 4 == 0) && ($gy % 100 != 0)) || ($gy % 400 == 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        for ($gm = 0; ($gm < 13) && ($gd > $sal_a[$gm]); $gm++) {
            $gd -= $sal_a[$gm];
        }

        return Carbon::create($gy, $gm, $gd, 0, 0, 0);
    }

    /**
     * Export leave requests as an Excel-compatible UTF-8 CSV file.
     */
    public function export(Request $request)
    {
        abort_unless(auth()->user()->role === 'manager', 403);

        $startDate = $this->parseDateInput($request->input('start'));
        $endDate = $this->parseDateInput($request->input('end'));
        $userId = $request->input('user_id');
        $status = $request->input('status');

        $query = LeaveRequest::with('user')
            ->when($startDate, fn ($q) => $q->where('end_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->where('start_date', '<=', $endDate))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('start_date', 'desc');

        $records = $query->get();

        $statusLabels = [
            'approved' => 'تایید شده',
            'pending'  => 'در انتظار تایید',
            'rejected' => 'رد شده',
        ];

        $fileName = 'leave-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($records, $statusLabels) {
            $handle = fopen('php://output', 'w');

            // افزودن UTF-8 BOM برای نمایش صحیح حروف فارسی در اکسل ویندوز
            fwrite($handle, "\xEF\xBB\xBF");

            // ردیف سرستون‌ها دقیقاً طبق درخواست شما
            fputcsv($handle, [
                'نام سرباز',
                'دلیل عدم حضور',
                'توضیحات',
                'وضعیت تایید',
                'تاریخ شروع',
                'تاریخ پایان',
            ]);

            foreach ($records as $item) {
                $startFormatted = $this->toJalaliString($item->start_date);
                $endFormatted = $this->toJalaliString($item->end_date);

                if ($item->type === 'hourly_leave') {
                    if ($item->start_time) {
                        $startFormatted .= ' - ' . substr($item->start_time, 0, 5);
                    }
                    if ($item->end_time) {
                        $endFormatted .= ' - ' . substr($item->end_time, 0, 5);
                    }
                }

                fputcsv($handle, [
                    $item->user?->name ?? 'کاربر حذف شده',
                    $item->type_label,
                    $item->note ?? 'بدون توضیح',
                    $statusLabels[$item->status] ?? $item->status,
                    $startFormatted,
                    $endFormatted,
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

}
