<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use Illuminate\Contracts\Auth\Authenticatable;

class GetPendingLeaveCountInteractor
{
    public function execute(?Authenticatable $user): int
    {
        $query = Leave::query()->where('status', 'pending');

        if ($user && method_exists($user, 'hasApplicationRole') && ! $user->hasApplicationRole('admin')) {
            $query->where('employee_id', $user->employee?->id ?? 0);
        }

        return $query->count();
    }
}
