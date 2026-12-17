<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'check_in',
        'check_out',
        'token',
        'status',
        'reason',
        'late_photo_path',
        'early_checkout_reason',
        'selfie_path',
        'absence_photo_path',
        'leave_start_date',
        'leave_end_date',
        'leave_days',
        'leave_status',
        'leave_approved_by',
        'leave_approved_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeLeaveBlocksAttendanceOnDate(Builder $query, string $date): Builder
    {
        return $query->where(function (Builder $leaveQuery) use ($date) {
            $leaveQuery->where(function (Builder $approvedLeaveQuery) use ($date) {
                $approvedLeaveQuery->where('status', 'cuti')
                    ->where('leave_status', 'approved')
                    ->whereDate('leave_start_date', '<=', $date)
                    ->whereDate('leave_end_date', '>=', $date);
            })->orWhere(function (Builder $recordedLeaveQuery) use ($date) {
                $recordedLeaveQuery->where('status', 'cuti')
                    ->where(function (Builder $dateQuery) use ($date) {
                        $dateQuery->where(function (Builder $rangeQuery) use ($date) {
                            $rangeQuery->whereNotNull('leave_start_date')
                                ->whereDate('leave_start_date', '<=', $date)
                                ->whereNotNull('leave_end_date')
                                ->whereDate('leave_end_date', '>=', $date);
                        })->orWhereDate('date', $date);
                    });
            });
        });
    }

    protected function casts(): array
    {
        return [
            'leave_start_date' => 'date',
            'leave_end_date' => 'date',
            'leave_days' => 'integer',
            'leave_approved_at' => 'datetime',
        ];
    }
}
