<?php

namespace App\Attendance\Entities\Models;

use App\Attendance\IO\Databases\Factory\MonthlyAttendanceFinalizedFactory;
use App\Employee\Entities\Models\Employee;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(MonthlyAttendanceFinalizedFactory::class)]
class MonthlyAttendanceFinalized extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'total_late_minutes',
        'total_ot_minutes',
        'total_no_pay_days',
        'attendance_hash',
        'finalized_by',
        'finalized_at',
    ];

    protected $casts = [
        'finalized_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
