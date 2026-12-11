<?php

namespace App\Employee\UseCases;

use App\Employee\Entities\Models\Employee;

class StoreEmployeeInteractor
{
    public function execute(array $employee): Employee
    {
        return Employee::create($employee);
    }
}
