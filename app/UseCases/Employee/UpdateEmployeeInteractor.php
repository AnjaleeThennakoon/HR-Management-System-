<?php

namespace App\UseCases\Employee;

use App\Models\Employee;
use App\UseCases\Employee\Request\EmployeeRequest;

class UpdateEmployeeInteractor
{
    public function execute(EmployeeRequest $employeeRequest, Employee $employee, bool $isAdmin = true): Employee
    {
        $data = collect($employeeRequest->validated());

        $data = $isAdmin
            ? $data->except(['employee_id', 'nic'])
            : $data->only(['first_name', 'last_name', 'date_of_birth', 'gender', 'phone', 'address']);

        $employee->update($data->all());

        return $employee->fresh();
    }
}
