<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function __construct(
        private readonly LeaveBalanceService $leaveBalanceService
    ) {}

    /**
     * Display the leave balances management page for managers.
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->isManager(), 403);

        $roleFilter = $request->input('role', 'employee');
        if (! in_array($roleFilter, ['employee', 'manager', 'all'], true)) {
            $roleFilter = 'employee';
        }

        $search = trim((string) $request->input('search', ''));

        $users = User::with('leaveBalance')
            ->when($roleFilter === 'employee', fn ($q) => $q->where('role', 'employee'))
            ->when($roleFilter === 'manager', fn ($q) => $q->whereIn('role', ['manager', 'admin']))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $currentJalaliMonth = $this->leaveBalanceService->getCurrentJalaliYearMonth();

        return view('leave.balances', compact('users', 'currentJalaliMonth', 'roleFilter', 'search'));
    }

    /**
     * Manually update a user's leave balance.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);

        if ($request->filled('last_checked')) {
            $normalizedLastChecked = strtr(trim((string) $request->input('last_checked')), [
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ]);
            $request->merge(['last_checked' => $normalizedLastChecked]);
        }

        $validated = $request->validate([
            'total_days' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'used_days' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'last_checked' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ], [
            'total_days.required' => 'مقدار مرخصی‌های مجموع الزامی است.',
            'total_days.numeric' => 'مرخصی‌های مجموع باید عدد باشد.',
            'total_days.min' => 'مرخصی‌های مجموع نمی‌تواند منفی باشد.',
            'used_days.required' => 'مقدار مرخصی‌های استفاده‌شده الزامی است.',
            'used_days.numeric' => 'مرخصی‌های استفاده‌شده باید عدد باشد.',
            'used_days.min' => 'مرخصی‌های استفاده‌شده نمی‌تواند منفی باشد.',
            'last_checked.regex' => 'فرمت آخرین بررسی ماهانه باید به صورت YYYY-MM (مثلاً 1405-09) باشد.',
        ]);

        $this->leaveBalanceService->updateUserBalance(
            $user,
            (float) $validated['total_days'],
            (float) $validated['used_days'],
            $validated['last_checked'] ?? null
        );

        return redirect()
            ->route('leave.balances.index')
            ->with('success', "مانده مرخصی {$user->name} با موفقیت به‌روزرسانی شد.");
    }

    /**
     * Trigger monthly accrual (+2.5 days) for users not yet checked in the current Jalali month.
     */
    public function monthlyCheck(): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);

        $result = $this->leaveBalanceService->runMonthlyCheck();

        if ($result['updated_count'] > 0) {
            return redirect()
                ->route('leave.balances.index')
                ->with(
                    'success',
                    "چک‌آپ ماهانه برای {$result['updated_count']} کاربر در ماه {$result['month']} با موفقیت انجام شد و ۲.۵ روز به مرخصی مجموع اضافه گردید."
                );
        }

        return redirect()
            ->route('leave.balances.index')
            ->with(
                'info',
                "شارژ ماهانه برای ماه {$result['month']} قبلاً برای همه کاربران انجام شده است."
            );
    }
}
