<?php

namespace App\Payroll\UseCases;

use App\Payroll\Entities\Models\Payroll;
use App\Payroll\UseCases\Data\PayrollDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPayrollInteractor
{
    public function execute(
        ?string $search = null,
        ?int $perPage = 10,
        ?int $userEmployeeId = null,
        ?int $month = null,
        ?int $year = null
    ): LengthAwarePaginator {
        $query = Payroll::with(['employee.department', 'employee.designation']);

        if ($userEmployeeId !== null) {
            $query->where('employee_id', $userEmployeeId);
        }

        if ($month) {
            $query->where('month', $month);
        }

        if ($year) {
            $query->where('year', $year);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('month', 'like', "%{$search}%")
                    ->orWhere('year', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($eq) use ($search) {
                        $eq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('employee_id', 'like', "%{$search}%");
                    });
            });
        }

        return $query->latest('year')
            ->latest('month')
            ->latest('id')
            ->paginate($perPage)
            ->through(fn (Payroll $payroll): array => PayrollDTO::fromModel($payroll)->toArray());
    }
}
