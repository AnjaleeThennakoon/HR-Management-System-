<?php

namespace App\Employee\Entities\Models;

use App\Attendance\Entities\Models\Attendance;
use App\Department\Entities\Models\Department;
use App\Designation\Entities\Models\Designation;
use App\Employee\IO\Databases\Factory\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(EmployeeFactory::class)]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'department_id',
        'designation_id',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'nic',
        'phone',
        'address',
        'salary',
        'shift_in',
        'shift_out',
        'email',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
