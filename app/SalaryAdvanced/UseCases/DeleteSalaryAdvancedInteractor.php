<?php

namespace App\SalaryAdvanced\UseCases;

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;

class DeleteSalaryAdvancedInteractor
{
    public function execute(string $id, Employee $employee): void
    {
        $salaryAdvanced = SalaryAdvanced::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'Pending')
            ->findOrFail($id);

        $salaryAdvanced->delete();
    }
}
