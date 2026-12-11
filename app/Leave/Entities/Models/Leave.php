<?php

namespace App\Leave\Entities\Models;

use App\Department\Entities\Models\Department;
use App\Employee\Entities\Models\Employee;
use App\Leave\IO\Databases\Factory\LeaveFactory;
use App\User\Entities\Models\User;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HigherOrderCollectionProxy;

#[UseFactory(LeaveFactory::class)]
class Leave extends LeaveSupport
{
    use HasFactory;

    /**
     * @var HigherOrderCollectionProxy|mixed
     */
    public mixed $employee_last_name;

    /**
     * @var HigherOrderCollectionProxy|mixed
     */
    public mixed $employee_first_name;

    protected $fillable = [
        'date',
        'reason',
        'type',
        'start_date',
        'end_date',
        'status',
        'leave_type',
        'employee_id',
        'department_id',
        'day',
        'user_id',
        'remarks',
        'approved_user',
        'approved_at',

    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
