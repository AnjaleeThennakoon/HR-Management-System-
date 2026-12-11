<?php

namespace App\Employee\UseCases;

use App\Employee\Entities\Models\Employee;

class DeleteEmployeeInteractor
{
    public function execute(string $id): bool
    {
        $employee = Employee::findOrFail($id);

        return $employee->delete();
    }
}
