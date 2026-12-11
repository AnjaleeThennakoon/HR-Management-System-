<?php

namespace App\Attendance\Entities\Models;

use App\Attendance\IO\Databases\Factory\AttendanceFactory;
use App\Employee\Entities\Models\Employee;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|mixed $late_minutes
 * @property int|mixed $ot_minutes
 */
#[UseFactory(AttendanceFactory::class)]
class Attendance extends Model
{
    use HasFactory;

    /**
     * @var int|mixed
     */
    protected $fillable = [
        'employee_frist_name',
        'employee_last_name',
        'employee_id',
        'date',
        'in_time',
        'out_time',
        'late_minutes',
        'ot_minutes',
        'nonWorkingDays',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
