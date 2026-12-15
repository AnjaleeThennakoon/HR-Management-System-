<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Data\LeaveDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListLeaveInteractor
{
    public function execute(?string $search = null, ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = Leave::with(['employee', 'user.employee'])->latest();

        $user = request()->user();
        if ($user && ! $user->hasApplicationRole('admin')) {
            $query->where('employee_id', $user->employee?->id ?? 0);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('leave_type', 'like', "%{$search}%")
                    ->orWhere('start_date', 'like', "%{$search}%")
                    ->orWhere('end_date', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($q2) use ($search) {
                        $q2->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($perPage) {
            return $query->paginate($perPage)->through(
                fn (Leave $leave): array => LeaveDTO::fromModel($leave)->toArray()
            );
        }

        return $query->get()->map(
            fn (Leave $leave): array => LeaveDTO::fromModel($leave)->toArray()
        );
    }
}
