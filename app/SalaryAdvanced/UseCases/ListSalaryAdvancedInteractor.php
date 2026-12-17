<?php

namespace App\SalaryAdvanced\UseCases;

use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use Illuminate\Pagination\LengthAwarePaginator;

class ListSalaryAdvancedInteractor
{
    public function execute(?string $search = null, ?int $perPage = 15, ?int $employeeId = null): LengthAwarePaginator
    {
        $query = SalaryAdvanced::query()
            ->with(['employee', 'user.employee'])
            ->latest();

        if ($employeeId !== null) {
            $query->where('employee_id', $employeeId);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($empQuery) use ($search) {
                        $empQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('employee_id', 'like', "%{$search}%");
                    });
            });
        }

        $limit = $perPage !== null && $perPage > 0 ? $perPage : 15;

        return $query->paginate($limit);
    }
}
