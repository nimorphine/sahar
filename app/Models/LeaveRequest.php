<?php

namespace App\Models;

use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'note',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            'remote' => 'دورکاری',
            'daily_leave' => 'مرخصی روزانه',
            'hourly_leave' => 'مرخصی ساعتی',
            'sick_leave' => 'استعلاجی',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeColors(): array
    {
        return [
            'remote' => '#3B82F6',
            'daily_leave' => '#F59E0B',
            'hourly_leave' => '#8B5CF6',
            'sick_leave' => '#EF4444',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    public function getTypeColorAttribute(): string
    {
        return self::typeColors()[$this->type] ?? '#6B7280';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'در انتظار تایید',
            'approved' => 'تایید شده',
            'rejected' => 'رد شده',
            default => $this->status,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', 'approved');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    public function scopeToday(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('start_date', '<=', $today)->where('end_date', '>=', $today);
    }

    public function scopeForUser(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId);
    }

    public function scopeForDepartment(Builder $query, string $department): void
    {
        $query->whereHas('user', fn (Builder $q) => $q->where('department', $department));
    }

    public function scopeRemote(Builder $query): void
    {
        $query->where('type', 'remote');
    }

    public function scopeLeave(Builder $query): void
    {
        $query->whereIn('type', ['daily_leave', 'hourly_leave', 'sick_leave']);
    }

    public function isRemote(): bool
    {
        return $this->type === 'remote';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
