<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveBalanceService
{
    public const MONTHLY_ACCRUAL_DAYS = 2.5;

    /**
     * Calculate how many leave days a request deducts from balance.
     * Only approved daily_leave and hourly_leave requests are deducted.
     */
    public function calculateDeductibleDays(LeaveRequest $leaveRequest): float
    {
        if ($leaveRequest->status !== 'approved') {
            return 0.0;
        }

        if ($leaveRequest->type === 'daily_leave') {
            $start = Carbon::parse($leaveRequest->start_date)->startOfDay();
            $end = Carbon::parse($leaveRequest->end_date)->startOfDay();

            if ($end->lt($start)) {
                return 0.0;
            }

            return (float) ($start->diffInDays($end) + 1);
        }

        if ($leaveRequest->type === 'hourly_leave') {
            if (! $leaveRequest->start_time || ! $leaveRequest->end_time) {
                return 0.0;
            }

            $minutes = max(
                0,
                (int) Carbon::parse($leaveRequest->start_time)->diffInMinutes(Carbon::parse($leaveRequest->end_time), false)
            );

            return round($minutes / 480, 2);
        }

        return 0.0;
    }

    /**
     * Apply a delta in used days for a user while preserving any manually recorded initial balance.
     */
    public function applyUsedDaysDelta(int $userId, float $deltaDays): void
    {
        if (abs($deltaDays) < 0.0001) {
            return;
        }

        DB::transaction(function () use ($userId, $deltaDays): void {
            $balance = LeaveBalance::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $balance) {
                $balance = LeaveBalance::create([
                    'user_id' => $userId,
                    'total_days' => 0,
                    'used_days' => 0,
                    'remaining_days' => 0,
                ]);
            }

            $newUsedDays = max(0.0, round((float) $balance->used_days + $deltaDays, 2));
            $balance->used_days = $newUsedDays;
            $balance->remaining_days = round((float) $balance->total_days - $newUsedDays, 2);
            $balance->save();
        });
    }

    /**
     * Sync balance changes when a leave request transitions between users or deductible states.
     */
    public function syncLeaveRequestTransition(int $oldUserId, float $oldDeductibleDays, int $newUserId, float $newDeductibleDays): void
    {
        if ($oldUserId === $newUserId) {
            $this->applyUsedDaysDelta($newUserId, round($newDeductibleDays - $oldDeductibleDays, 2));

            return;
        }

        if ($oldDeductibleDays > 0) {
            $this->applyUsedDaysDelta($oldUserId, -$oldDeductibleDays);
        }

        if ($newDeductibleDays > 0) {
            $this->applyUsedDaysDelta($newUserId, $newDeductibleDays);
        }
    }

    /**
     * Manually update a user's leave balance and recalculate remaining_days.
     */
    public function updateUserBalance(User $user, float $totalDays, float $usedDays, ?string $lastChecked): LeaveBalance
    {
        return DB::transaction(function () use ($user, $totalDays, $usedDays, $lastChecked): LeaveBalance {
            $balance = LeaveBalance::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $normalizedTotal = round($totalDays, 2);
            $normalizedUsed = max(0.0, round($usedDays, 2));
            $normalizedRemaining = round($normalizedTotal - $normalizedUsed, 2);

            if (! $balance) {
                return LeaveBalance::create([
                    'user_id' => $user->id,
                    'total_days' => $normalizedTotal,
                    'used_days' => $normalizedUsed,
                    'remaining_days' => $normalizedRemaining,
                    'last_checked' => $lastChecked ?: null,
                ]);
            }

            $balance->update([
                'total_days' => $normalizedTotal,
                'used_days' => $normalizedUsed,
                'remaining_days' => $normalizedRemaining,
                'last_checked' => $lastChecked ?: null,
            ]);

            return $balance;
        });
    }

    /**
     * Accrue monthly leave days (+2.5) for all users not yet checked for the current Jalali month.
     *
     * @return array{month: string, updated_count: int}
     */
    public function runMonthlyCheck(): array
    {
        $currentJalaliMonth = $this->getCurrentJalaliYearMonth();
        $updatedCount = 0;

        DB::transaction(function () use ($currentJalaliMonth, &$updatedCount): void {
            $users = User::query()->select('id')->get();

            foreach ($users as $user) {
                $balance = LeaveBalance::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $balance) {
                    $balance = LeaveBalance::create([
                        'user_id' => $user->id,
                        'total_days' => 0,
                        'used_days' => 0,
                        'remaining_days' => 0,
                        'last_checked' => null,
                    ]);
                }

                if ($balance->last_checked !== $currentJalaliMonth) {
                    $newTotal = round((float) $balance->total_days + self::MONTHLY_ACCRUAL_DAYS, 2);
                    $balance->total_days = $newTotal;
                    $balance->remaining_days = round($newTotal - (float) $balance->used_days, 2);
                    $balance->last_checked = $currentJalaliMonth;
                    $balance->save();
                    $updatedCount++;
                }
            }
        });

        return [
            'month' => $currentJalaliMonth,
            'updated_count' => $updatedCount,
        ];
    }

    /**
     * Get the current Jalali year and month in YYYY-MM format.
     */
    public function getCurrentJalaliYearMonth(?Carbon $date = null): string
    {
        $carbon = $date ?? Carbon::today();
        [$jy, $jm] = $this->gregorianToJalaliParts($carbon->year, $carbon->month, $carbon->day);

        return sprintf('%04d-%02d', $jy, $jm);
    }

    /**
     * Convert Gregorian year, month, day to Jalali [year, month, day].
     *
     * @return array{0: int, 1: int, 2: int}
     */
    private function gregorianToJalaliParts(int $gy, int $gm, int $gd): array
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

        return [$jy, $jm, $jd];
    }
}
