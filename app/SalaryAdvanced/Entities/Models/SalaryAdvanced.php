<?php

namespace App\SalaryAdvanced\Entities\Models;

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\IO\Databases\Factory\SalaryAdvancedFactory;
use App\User\Entities\Models\User;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(SalaryAdvancedFactory::class)]
class SalaryAdvanced extends Model
{
    use HasFactory;

    protected $table = 'salary_advances';

    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'reason',
        'approved_at',
        'approved_user',
        'status',
        'rejectReason',
        'amount',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    protected static function newFactory(): Factory
    {
        return SalaryAdvancedFactory::new();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_user');
    }
}
