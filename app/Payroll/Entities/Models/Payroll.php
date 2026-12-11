<?php

namespace App\Payroll\Entities\Models;

use App\Attendance\Entities\Models\MonthlyAttendanceFinalized;
use App\Employee\Entities\Models\Employee;
use App\Payroll\IO\Databases\Factory\PayrollFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(PayrollFactory::class)]
class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'basic_salary',
        'allowances',
        'deductions',
        'net_salary',
        'EPF',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function MonthlyAttendanceFinalized(): BelongsTo
    {
        return $this->belongsTo(MonthlyAttendanceFinalized::class, 'employee_id', 'employee_id')
            ->where('month', $this->month)
            ->where('year', $this->year);
    }
}
